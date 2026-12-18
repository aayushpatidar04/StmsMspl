<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\EscalationHistory;
use App\Models\Lookup;
use App\Models\PendingAction;
use App\Models\ServiceTicket;
use App\Models\ServiceVisit;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketStatusHistory;
use App\Models\TimestampCorrection;
use App\Models\User;
use App\Support\TicketStatus as S;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TicketService
{
    public function __construct(
        protected TicketNumberGenerator $numbers,
        protected NotificationService $notify,
        protected EngineerLinkService $links,
    ) {}

    /* ------------------------------------------------------------------ Registration */

    /**
     * @param  UploadedFile[]  $files
     */
    public function register(array $data, ?User $by, bool $public, array $files = []): ServiceTicket
    {
        $branch = Branch::findOrFail($data['branch_id']);
        $products = $this->normalizeProducts($data);
        $now = now();
        $received = ! $public && ! empty($data['received_at']) ? Carbon::parse($data['received_at']) : $now;
        if ($received->gt($now)) {
            $received = $now;
        }

        $ticket = DB::transaction(function () use ($data, $products, $by, $public, $branch, $now, $received, $files) {
            $ticket = ServiceTicket::create([
                'ticket_no' => $this->numbers->next($branch, $received),
                'branch_id' => $branch->id,
                'customer_name' => $data['customer_name'],
                'contact_person' => $data['contact_person'],
                'contact_number' => $data['contact_number'],
                'contact_email' => $data['contact_email'],
                'site_address' => $data['site_address'],
                'city' => $data['city'],
                'pin_code' => $data['pin_code'] ?? null,
                'product_make' => $products[0]['product_make'] ?? null,
                'product_model' => $products[0]['product_model'] ?? null,
                'product_capacity' => $products[0]['product_capacity'] ?? null,
                'serial_number' => $products[0]['serial_number'] ?? null,
                'problem_description' => $data['problem_description'],
                'source_id' => $data['source_id'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'priority_id' => $data['priority_id'] ?? Lookup::idFor('priority', 'normal'),
                'coverage_id' => $data['coverage_id'] ?? null,
                'salesperson_id' => $data['salesperson_id'] ?? null,
                'extra_recipients' => $data['extra_recipients'] ?? null,
                'requester_name' => $data['requester_name'] ?? null,
                'requester_email' => $data['requester_email'] ?? null,
                'principal_ref' => $data['principal_ref'] ?? null,
                'extra_fields' => array_filter($data['extra_fields'] ?? []) ?: null,
                'pm_due_date' => $data['pm_due_date'] ?? null,
                'registered_publicly' => $public,
                'status' => S::NEW,
                'received_at' => $received,
                'registered_at' => $now,
                'registered_by' => $by?->id,
                'escalation_level' => 1,
            ]);
            $this->syncProducts($ticket, $products);
            $ticket->load('products');
            $this->history($ticket, null, S::NEW, $by, $public ? 'Registered via public web form' : 'Registered internally',
                $public ? ($data['requester_name'] ?? $data['contact_person']).' (web form)' : null);
            foreach ($files as $file) {
                $this->storeTicketAttachment($ticket, $file, $public ? 'Requester' : $by?->name);
            }
            EscalationHistory::create([
                'service_ticket_id' => $ticket->id, 'level' => 1, 'type' => 'acknowledgement', 'escalated_at' => $now,
                'recipients' => collect($branch->escalationAuthorities(1))->pluck('name')->implode(', '),
            ]);

            return $ticket;
        });

        // Notifications: coordinator (Level 1), customer receipt, salesperson
        foreach ($branch->escalationAuthorities(1) as $u) {
            $this->notify->user('new_request', $ticket, $u, [], [
                'title' => 'New service request '.$ticket->ticket_no, 'body' => $ticket->customer_name.' – '.$ticket->city, 'level' => 'warning',
            ]);
        }
        $this->notify->email('registration_receipt', $ticket, $ticket->contact_email, $ticket->contact_person);
        if ($ticket->requester_email && strcasecmp($ticket->requester_email, $ticket->contact_email) !== 0) {
            $this->notify->email('registration_receipt', $ticket, $ticket->requester_email, $ticket->requester_name);
        }
        $this->notify->salesUpdate($ticket, 'New Service Ticket registered');
        AuditLog::record('ticket.registered', $ticket, [], ['ticket_no' => $ticket->ticket_no], $by?->name ?? 'Public form');

        return $ticket;
    }

    /**
     * @param  array<int, array<string, mixed>>  $products
     */
    public function syncProducts(ServiceTicket $ticket, array $products): void
    {
        $products = $this->normalizeProducts(['products' => $products]);
        $ticket->products()->delete();
        foreach ($products as $product) {
            $ticket->products()->create($product);
        }

        $first = $products[0] ?? [];
        $ticket->forceFill([
            'product_make' => $first['product_make'] ?? null,
            'product_model' => $first['product_model'] ?? null,
            'product_capacity' => $first['product_capacity'] ?? null,
            'serial_number' => $first['serial_number'] ?? null,
        ])->save();
        $ticket->unsetRelation('products');
    }

    /**
     * @return array<int, array{product_make: ?string, product_model: ?string, product_capacity: ?string, serial_number: ?string}>
     */
    protected function normalizeProducts(array $data): array
    {
        $products = $data['products'] ?? [[
            'product_make' => $data['product_make'] ?? null,
            'product_model' => $data['product_model'] ?? null,
            'product_capacity' => $data['product_capacity'] ?? null,
            'serial_number' => $data['serial_number'] ?? null,
        ]];

        return collect($products)
            ->filter(fn ($product) => is_array($product) && collect($product)->contains(fn ($value) => filled($value)))
            ->map(fn (array $product) => [
                'product_make' => $product['product_make'] ?? null,
                'product_model' => $product['product_model'] ?? null,
                'product_capacity' => $product['product_capacity'] ?? null,
                'serial_number' => $product['serial_number'] ?? null,
            ])
            ->values()
            ->all();
    }

    public function storeTicketAttachment(ServiceTicket $ticket, UploadedFile $file, ?string $by): TicketAttachment
    {
        $path = $file->store('tickets/'.$ticket->id, 'local');

        return $ticket->attachments()->create([
            'path' => $path, 'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
            'mime' => $file->getMimeType(), 'size' => $file->getSize(), 'uploaded_by_label' => $by,
        ]);
    }

    /** Possible duplicate open tickets (warning only – never auto-populates). */
    public function findDuplicates(array $d, ?int $exceptId = null): Collection
    {
        $q = ServiceTicket::open()->with(['branch', 'products'])->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId));
        $serials = collect($d['serial_numbers'] ?? [$d['serial_number'] ?? null])->filter()->unique()->values();
        $q->where(function ($w) use ($d, $serials) {
            $any = false;
            if (! empty($d['contact_number'])) {
                $w->orWhere('contact_number', preg_replace('/\s+/', '', $d['contact_number']));
                $any = true;
            }
            if ($serials->isNotEmpty()) {
                $w->orWhereIn('serial_number', $serials)
                    ->orWhereHas('products', fn ($products) => $products->whereIn('serial_number', $serials->all()));
                $any = true;
            }
            if (! empty($d['customer_name']) && mb_strlen($d['customer_name']) >= 4) {
                $w->orWhere('customer_name', 'like', '%'.$d['customer_name'].'%');
                $any = true;
            }
            if (! $any) {
                $w->whereRaw('1 = 0');
            }
        });

        return $q->latest('id')->limit(10)->get();
    }

    /* ------------------------------------------------------------------ Status helpers */

    public function history(ServiceTicket $t, ?string $from, string $to, ?User $by = null, ?string $remarks = null, ?string $actor = null): void
    {
        TicketStatusHistory::create([
            'service_ticket_id' => $t->id, 'from_status' => $from, 'to_status' => $to,
            'user_id' => $by?->id, 'actor_label' => $actor ?? $by?->name ?? 'System', 'remarks' => $remarks,
        ]);
    }

    public function setStatus(ServiceTicket $t, string $to, ?User $by = null, ?string $remarks = null, ?string $actor = null): void
    {
        $from = $t->status;
        if ($from === $to) {
            if ($remarks) {
                $this->history($t, $from, $to, $by, $remarks, $actor);
            }

            return;
        }
        $t->status = $to;
        $t->save();
        $this->history($t, $from, $to, $by, $remarks, $actor);
    }

    protected function ensure(bool $cond, string $message): void
    {
        if (! $cond) {
            throw ValidationException::withMessages(['action' => $message]);
        }
    }

    /* ------------------------------------------------------------------ Coordinator actions */

    public function acknowledge(ServiceTicket $t, User $user, array $data): void
    {
        $this->ensure($t->status === S::NEW, 'Only new tickets can be acknowledged.');
        DB::transaction(function () use ($t, $user, $data) {
            $t->fill([
                'customer_name' => $data['customer_name'], 'contact_person' => $data['contact_person'],
                'contact_number' => $data['contact_number'], 'contact_email' => $data['contact_email'],
                'problem_description' => $data['problem_description'],
                'category_id' => $data['category_id'], 'coverage_id' => $data['coverage_id'], 'priority_id' => $data['priority_id'],
                'expected_next_update_at' => $data['expected_next_update_at'],
                'acknowledged_at' => now(), 'acknowledged_by' => $user->id,
            ]);
            if (array_key_exists('products', $data)) {
                $this->syncProducts($t, $data['products']);
            } else {
                $products = $t->products()->get()->map(fn ($product) => $product->only([
                    'product_make', 'product_model', 'product_capacity', 'serial_number',
                ]))->all() ?: [[]];
                $products[0] = array_replace($products[0], array_intersect_key($data, array_flip([
                    'product_make', 'product_model', 'product_capacity', 'serial_number',
                ])));
                $this->syncProducts($t, $products);
            }
            $this->setStatus($t, S::ACKNOWLEDGED, $user, 'Service request acknowledged');
        });
        $t->refresh();
        $this->notify->email('acknowledgement', $t, $t->contact_email, $t->customer_name);
        $this->notify->salesUpdate($t, 'Service Acknowledgement', ['reason' => 'Acknowledged by '.$user->name.' at '.fmt_dt($t->acknowledged_at)]);
        AuditLog::record('ticket.acknowledged', $t);
    }

    public function assign(ServiceTicket $t, User $user, array $data): TicketAssignment
    {
        $this->ensure(in_array($t->status, S::ASSIGNABLE, true), 'Engineer cannot be assigned in the current status ('.S::label($t->status).'). Acknowledge the ticket first.');
        $current = $t->currentAssignment;
        $hasVisits = $t->visits()->exists();
        $kind = $data['kind'] ?? null;
        if (! $kind) {
            $kind = $current ? ($current->engineer_id == $data['engineer_id'] ? 'reschedule' : 'reassignment') : ($hasVisits ? 'next_visit' : 'initial');
        }
        if ($kind !== 'initial') {
            $this->ensure(! empty($data['change_reason']), 'A reason is required for reassignment, rescheduling or a further visit.');
        }
        if ($current && $current->visit && $current->visit->started_at && ! $current->visit->submitted_at) {
            $this->ensure(false, 'The current visit is in progress. It must be submitted by the engineer before reassignment.');
        }

        $asg = DB::transaction(function () use ($t, $user, $data, $current, $kind) {
            if ($current) {
                $current->update(['status' => 'superseded']);
            }
            $asg = TicketAssignment::create([
                'service_ticket_id' => $t->id,
                'engineer_id' => $data['engineer_id'],
                'support_engineer_id' => $data['support_engineer_id'] ?? null,
                'assigned_by' => $user->id,
                'assigned_at' => now(),
                'planned_date' => $data['planned_date'],
                'planned_time' => $data['planned_time'] ?? null,
                'expected_completion_at' => $data['expected_completion_at'] ?? null,
                'instructions' => $data['instructions'] ?? null,
                'tools_spares' => $data['tools_spares'] ?? null,
                'kind' => $kind,
                'change_reason' => $data['change_reason'] ?? null,
                'status' => 'active',
            ]);
            // Any open pending action stays open until the ticket is resolved.
            $this->setStatus($t, S::ASSIGNED, $user, TicketAssignment::KINDS[$kind].': '.$asg->engineer->name.($asg->change_reason ? ' – '.$asg->change_reason : ''));

            return $asg;
        });

        $asg->load('engineer', 'supportEngineer');
        $t->refresh();
        $link = $this->links->issue($asg);
        $this->notify->whatsapp('engineer_assignment', $t, $asg->engineer->whatsappNumber(), $asg->engineer->name,
            ['engineer_name' => $asg->engineer->name, 'engineer_link' => $link]);
        if ($asg->supportEngineer) {
            $this->notify->whatsapp('engineer_assignment', $t, $asg->supportEngineer->whatsappNumber(), $asg->supportEngineer->name,
                ['engineer_name' => $asg->supportEngineer->name, 'engineer_link' => $t->ticket_no.' (supporting '.$asg->engineer->name.')']);
        }
        $this->notify->email('schedule_confirmation', $t, $t->contact_email, $t->contact_person);
        $this->notify->salesUpdate($t, 'Engineer Assignment');
        AuditLog::record('ticket.assigned', $t, [], ['engineer' => $asg->engineer->name, 'kind' => $kind]);
        session()->flash('engineer_link', $link);

        return $asg;
    }

    public function setPending(ServiceTicket $t, User $user, array $data): PendingAction
    {
        $this->ensure($t->isOpen() && $t->status !== S::NEW, 'Ticket must be acknowledged and open.');
        $pa = DB::transaction(function () use ($t, $user, $data) {
            $t->pendingActions()->where('is_open', true)->update(['is_open' => false, 'closed_at' => now()]);
            $pa = $t->pendingActions()->create($data + ['created_by' => $user->id, 'is_open' => true]);
            $this->setStatus($t, S::PENDING, $user, 'Pending: '.($pa->reason?->name ?? '').' – '.$pa->next_action);

            return $pa;
        });
        $t->refresh();
        $this->notify->salesUpdate($t, 'Service Call Pending');

        return $pa;
    }

    public function closePendingActions(ServiceTicket $t): void
    {
        $t->pendingActions()->where('is_open', true)->update(['is_open' => false, 'closed_at' => now()]);
    }

    public function remoteResolve(ServiceTicket $t, User $user, string $details): void
    {
        $this->ensure($t->isOpen() && ! in_array($t->status, [S::NEW, S::IN_PROGRESS], true), 'Ticket must be acknowledged and not in progress.');
        DB::transaction(function () use ($t, $user, $details) {
            $t->update(['remote_resolution' => true, 'remote_resolution_details' => $details, 'resolved_at' => now()]);
            $this->closePendingActions($t);
            if ($a = $t->currentAssignment) {
                $a->update(['status' => 'completed']);
            }
            $this->links->revokeForTicket($t->id);
            $this->setStatus($t, S::AWAITING_CUSTOMER_CONFIRMATION, $user, 'Resolved remotely: '.$details);
        });
        $this->notify->salesUpdate($t->refresh(), 'Service Call Resolved (remote)', ['reason' => $details]);
    }

    public function verifyFsr(ServiceVisit $visit, User $user, ?string $remarks): void
    {
        $this->ensure($visit->fsr_status === 'submitted', 'No FSR awaiting verification for this visit.');
        $t = $visit->ticket;
        DB::transaction(function () use ($visit, $user, $remarks, $t) {
            $visit->fsrs()->where('status', 'submitted')->update(['status' => 'verified', 'reviewed_by' => $user->id, 'reviewed_at' => now(), 'review_remarks' => $remarks]);
            $visit->update(['fsr_status' => 'verified']);
            if ($t->status === S::AWAITING_FSR_VERIFICATION) {
                // $this->setStatus($t, S::AWAITING_CUSTOMER_CONFIRMATION, $user, 'FSR verified for visit #'.$visit->visit_no);
                // Client confirmation step skipped - jump straight to final closure
                $ready = $this->closureBlockers($t->refresh()) === [];
                $this->setStatus($t, $ready ? S::READY_FOR_CLOSURE : $t->status, $user, 'FSR verified for visit #'.$visit->visit_no.'; customer confirmation step skipped.');
            } else {
                $this->history($t, $t->status, $t->status, $user, 'FSR verified for visit #'.$visit->visit_no);
            }
        });
        AuditLog::record('fsr.verified', $visit);
    }

    public function rejectFsr(ServiceVisit $visit, User $user, string $remarks): void
    {
        $this->ensure($visit->fsr_status === 'submitted', 'No FSR awaiting verification for this visit.');
        $t = $visit->ticket;
        DB::transaction(function () use ($visit, $user, $remarks, $t) {
            $visit->fsrs()->where('status', 'submitted')->update(['status' => 'rejected', 'reviewed_by' => $user->id, 'reviewed_at' => now(), 'review_remarks' => $remarks]);
            $visit->update(['fsr_status' => 'rejected']);
            $this->history($t, $t->status, $t->status, $user, 'FSR rejected for visit #'.$visit->visit_no.': '.$remarks);
        });
        // Re-issue a link so the engineer can resubmit (previous link may have been revoked)
        $asg = $visit->assignment;
        $link = $this->links->issue($asg);
        $this->notify->whatsapp('fsr_rejected', $t, $visit->engineer->whatsappNumber(), $visit->engineer->name,
            ['engineer_name' => $visit->engineer->name, 'engineer_link' => $link, 'reason' => $remarks]);
        AuditLog::record('fsr.rejected', $visit, [], ['remarks' => $remarks]);
    }

    public function recordConfirmation(ServiceTicket $t, User $user, array $data, ?UploadedFile $file): void
    {
        $this->ensure(in_array($t->status, [S::AWAITING_CUSTOMER_CONFIRMATION, S::RESOLVED, S::AWAITING_FSR_VERIFICATION], true),
            'Customer confirmation can be recorded only after technical resolution.');
        $path = $file?->store('tickets/'.$t->id.'/confirmation', 'local');
        $t->update([
            'confirmation_method' => $data['confirmation_method'],
            'confirmation_details' => $data['confirmation_details'],
            'confirmation_attachment' => $path ?? $t->confirmation_attachment,
            'customer_confirmed_at' => now(),
            'confirmed_by' => $user->id,
        ]);
        $ready = $this->closureBlockers($t->refresh()) === [];
        $this->setStatus($t, $ready ? S::READY_FOR_CLOSURE : $t->status, $user,
            'Customer confirmation recorded via '.config('stms.confirmation_methods.'.$data['confirmation_method']));
    }

    /** Reasons the ticket cannot be closed yet. Empty array = can close. */
    public function closureBlockers(ServiceTicket $t): array
    {
        $b = [];
        if (! $t->isOpen() || $t->status === S::NEW) {
            $b[] = 'Ticket is not in a closable status.';
        }
        if ($t->remote_resolution) {
            if (! $t->remote_resolution_details) {
                $b[] = 'Remote resolution details are missing.';
            }
        } elseif ($t->requiresSiteVisit()) {
            $visits = $t->visits()->get();
            if ($visits->isEmpty()) {
                $b[] = 'No service visit has been recorded.';
            }
            foreach ($visits as $v) {
                if (! $v->submitted_at) {
                    $b[] = "Visit #{$v->visit_no} has not been submitted by the engineer.";
                }
                if ($v->fsr_status !== 'verified') {
                    $b[] = "FSR for visit #{$v->visit_no} is not verified.";
                }
            }
            $last = $visits->last();
            if ($last && $last->outcome !== 'resolved') {
                $b[] = 'The latest visit outcome is not "Resolved".';
            }
        }
        // if (! $t->customer_confirmed_at) {
        //     $b[] = 'Customer satisfactory completion confirmation is not recorded.';
        // }
        if ($t->openPendingAction) {
            $b[] = 'There is an open pending action.';
        }

        return $b;
    }

    public function close(ServiceTicket $t, User $user, array $data): void
    {
        $blockers = $this->closureBlockers($t);
        $this->ensure($blockers === [], implode(' ', $blockers));
        DB::transaction(function () use ($t, $user, $data) {
            $t->update([
                'spares_consumed' => $data['spares_consumed'] ?? null,
                'material_return' => $data['material_return'] ?? null,
                'dra_reference' => $data['dra_reference'] ?? null,
                'billing_handover' => ! empty($data['billing_handover']),
                'principal_claim_handover' => ! empty($data['principal_claim_handover']),
                'new_business_opportunity' => $data['new_business_opportunity'] ?? null,
                'crm_reference' => $data['crm_reference'] ?? null,
                'closure_remarks' => $data['closure_remarks'] ?? null,
                'pm_due_date' => $data['pm_due_date'] ?? $t->pm_due_date,
                'resolved_at' => $t->resolved_at ?? now(),
                'closed_at' => now(),
                'closed_by' => $user->id,
            ]);
            if ($a = $t->currentAssignment) {
                $a->update(['status' => 'completed']);
            }
            $this->links->revokeForTicket($t->id);
            $this->setStatus($t, S::CLOSED, $user, $data['closure_remarks'] ?? 'Ticket closed');
        });
        $t->refresh();
        $this->notify->email('ticket_closed', $t, $t->contact_email, $t->contact_person);
        $this->notify->salesUpdate($t, 'Service Ticket Closed', ['reason' => 'Closed on '.fmt_dt($t->closed_at).'. '.($t->closure_remarks ?? '')]);
        AuditLog::record('ticket.closed', $t);
    }

    public function reopen(ServiceTicket $t, User $user, string $reason): void
    {
        $this->ensure(in_array($t->status, [S::CLOSED, S::READY_FOR_CLOSURE, S::AWAITING_CUSTOMER_CONFIRMATION], true), 'Only closed or resolved tickets can be reopened.');
        DB::transaction(function () use ($t, $user, $reason) {
            $t->update([
                'closed_at' => null, 'closed_by' => null, 'customer_confirmed_at' => null, 'resolved_at' => null,
                'remote_resolution' => false, 'reopen_count' => $t->reopen_count + 1,
            ]);
            $this->setStatus($t, S::REOPENED, $user, 'Reopened: '.$reason);
        });
        $this->notify->salesUpdate($t->refresh(), 'Service Ticket Reopened', ['reason' => $reason]);
        AuditLog::record('ticket.reopened', $t, [], ['reason' => $reason]);
    }

    public function cancel(ServiceTicket $t, User $user, string $reason): void
    {
        $this->ensure($t->isOpen() && $t->status !== S::IN_PROGRESS, 'This ticket cannot be cancelled in its current status.');
        DB::transaction(function () use ($t, $user, $reason) {
            $t->update(['cancel_reason' => $reason]);
            $this->closePendingActions($t);
            $t->assignments()->whereIn('status', ['active', 'accepted'])->update(['status' => 'superseded']);
            $this->links->revokeForTicket($t->id);
            $this->setStatus($t, S::CANCELLED, $user, 'Cancelled: '.$reason);
        });
        AuditLog::record('ticket.cancelled', $t, [], ['reason' => $reason]);
    }

    public function correctReceivedAt(ServiceTicket $t, User $user, Carbon $new, string $reason): void
    {
        $this->ensure($new->lte($t->registered_at), 'Request receipt time cannot be after the registration time.');
        DB::transaction(function () use ($t, $user, $new, $reason) {
            TimestampCorrection::create([
                'service_ticket_id' => $t->id, 'field' => 'received_at', 'old_value' => $t->received_at,
                'new_value' => $new, 'reason' => $reason, 'user_id' => $user->id,
            ]);
            $old = $t->received_at;
            $t->update(['received_at' => $new]);
            AuditLog::record('ticket.received_at_corrected', $t, ['received_at' => (string) $old], ['received_at' => (string) $new, 'reason' => $reason]);
        });
    }
}
