<?php

namespace App\Services;

use App\Models\AccessToken;
use App\Models\AuditLog;
use App\Models\FsrAttachment;
use App\Models\ServiceVisit;
use App\Models\TicketAssignment;
use App\Models\VisitParticipant;
use App\Models\VisitUpdate;
use App\Support\TicketStatus as S;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Actions performed by a Service Engineer through the secure WhatsApp link.
 */
class EngineerVisitService
{
    public function __construct(protected TicketService $tickets, protected NotificationService $notify) {}

    protected function ensure(bool $cond, string $msg): void
    {
        if (! $cond) {
            throw ValidationException::withMessages(['action' => $msg]);
        }
    }

    protected function actor(AccessToken $tok): string
    {
        return $tok->engineer->name.' (Engineer)';
    }

    /** Current visit stage, used to decide which action buttons to show. */
    public function stage(TicketAssignment $asg, ?ServiceVisit $visit): string
    {
        if (in_array($asg->status, ['declined', 'superseded'], true)) {
            return 'closed';
        }
        if ($asg->status === 'active') {
            return 'awaiting_acceptance';
        }
        if (! $visit || ! $visit->started_at) {
            return 'accepted';
        }
        if (! $visit->ended_at) {
            return 'in_progress';
        }
        if (! $visit->submitted_at) {
            return 'ended';
        }
        if ($visit->fsr_status === 'rejected') {
            return 'fsr_rejected';
        }

        return 'submitted';
    }

    public function accept(AccessToken $tok): void
    {
        $asg = $tok->assignment;
        $this->ensure($asg->status === 'active', 'This assignment is no longer awaiting acceptance.');
        $t = $tok->ticket;
        DB::transaction(function () use ($asg, $t, $tok) {
            $asg->update(['status' => 'accepted', 'accepted_at' => now()]);
            $to = $asg->planned_date->isAfter(today()) ? S::SCHEDULED : S::ACCEPTED;
            $this->tickets->setStatus($t, $to, null, 'Engineer accepted the service call', $this->actor($tok));
        });
        $this->notify->salesUpdate($t->refresh(), 'Engineer Acceptance', ['reason' => $tok->engineer->name.' accepted the service call at '.fmt_dt(now())]);
    }

    public function decline(AccessToken $tok, string $reason): void
    {
        $asg = $tok->assignment;
        $this->ensure($asg->status === 'active', 'This assignment is no longer awaiting acceptance.');
        $t = $tok->ticket;
        DB::transaction(function () use ($asg, $t, $tok, $reason) {
            $asg->update(['status' => 'declined', 'declined_at' => now(), 'decline_reason' => $reason]);
            $tok->update(['revoked_at' => now()]);
            $this->tickets->setStatus($t, S::AWAITING_ASSIGNMENT, null, 'Engineer unable to accept: '.$reason, $this->actor($tok));
        });
        $vars = ['engineer_name' => $tok->engineer->name, 'reason' => $reason];
        foreach ($t->branch->escalationAuthorities(1) as $u) {
            $this->notify->whatsapp('engineer_declined', $t, $u->whatsappNumber(), $u->name, $vars);
            $this->notify->dashboard('engineer_declined', $t, $u, $tok->engineer->name.' unable to accept '.$t->ticket_no, $reason, 'danger');
        }
    }

    protected function visitFor(AccessToken $tok, bool $create = true): ?ServiceVisit
    {
        $asg = $tok->assignment;
        $visit = $asg->visit;
        if (! $visit && $create) {
            $visit = DB::transaction(function () use ($asg) {
                $no = (int) ServiceVisit::where('service_ticket_id', $asg->service_ticket_id)->lockForUpdate()->max('visit_no') + 1;

                return ServiceVisit::create([
                    'service_ticket_id' => $asg->service_ticket_id, 'ticket_assignment_id' => $asg->id,
                    'engineer_id' => $asg->engineer_id, 'visit_no' => $no,
                ]);
            });
            $asg->setRelation('visit', $visit);
        }

        return $visit;
    }

    public function startTravel(AccessToken $tok): void
    {
        $this->ensure($tok->assignment->status === 'accepted', 'Please accept the service call first.');
        $visit = $this->visitFor($tok);
        $this->ensure(! $visit->started_at, 'Service call already started.');
        $visit->update(['travel_started_at' => $visit->travel_started_at ?? now()]);
    }

    public function startVisit(AccessToken $tok, ?float $lat, ?float $lng): void
    {
        $this->ensure($tok->assignment->status === 'accepted', 'Please accept the service call first.');
        $visit = $this->visitFor($tok);
        $this->ensure(! $visit->started_at, 'Service call already started.');
        $t = $tok->ticket;
        DB::transaction(function () use ($visit, $tok, $lat, $lng, $t) {
            $visit->update(['started_at' => now(), 'start_lat' => $lat, 'start_lng' => $lng]);
            VisitParticipant::firstOrCreate(['service_visit_id' => $visit->id, 'engineer_id' => $tok->assignment->engineer_id], ['role' => 'primary']);
            if ($tok->assignment->support_engineer_id) {
                VisitParticipant::firstOrCreate(['service_visit_id' => $visit->id, 'engineer_id' => $tok->assignment->support_engineer_id], ['role' => 'support']);
            }
            $this->tickets->setStatus($t, S::IN_PROGRESS, null, "Service visit #{$visit->visit_no} started at site", $this->actor($tok));
        });
        foreach ($t->branch->escalationAuthorities(1) as $u) {
            $this->notify->dashboard('service_started', $t, $u, 'Service started: '.$t->ticket_no, $tok->engineer->name.' reached site');
        }
        $this->notify->salesUpdate($t->refresh(), 'Service Call Started', ['reason' => 'Actual attendance: '.fmt_dt($visit->started_at)]);
    }

    public function statusUpdate(AccessToken $tok, string $note, string $type = 'status_update'): void
    {
        $visit = $this->visitFor($tok, false);
        $this->ensure($visit && $visit->started_at, 'Start the service call first.');
        VisitUpdate::create(['service_visit_id' => $visit->id, 'type' => $type, 'note' => $note]);
        $t = $tok->ticket;
        $this->tickets->history($t, $t->status, $t->status, null, ($type === 'tech_support' ? 'Technical support requested: ' : 'Engineer update: ').$note, $this->actor($tok));
        if ($type === 'tech_support') {
            $vars = ['engineer_name' => $tok->engineer->name, 'reason' => $note];
            foreach ($t->branch->escalationAuthorities(1) as $u) {
                $this->notify->whatsapp('tech_support', $t, $u->whatsappNumber(), $u->name, $vars);
                $this->notify->dashboard('tech_support', $t, $u, 'Technical support requested – '.$t->ticket_no, $note, 'warning');
            }
        } else {
            $this->notify->salesUpdate($t, 'Service Status Updated', ['reason' => $note]);
        }
    }

    public function endVisit(AccessToken $tok, array $data): void
    {
        $visit = $this->visitFor($tok, false);
        $this->ensure($visit && $visit->started_at && ! $visit->ended_at, 'The service call is not in progress.');
        $visit->update([
            'ended_at' => now(), 'outcome' => $data['outcome'], 'pending_reason_id' => $data['pending_reason_id'] ?? null,
            'remarks' => $data['remarks'] ?? null, 'end_lat' => $data['lat'] ?? null, 'end_lng' => $data['lng'] ?? null,
        ]);
        $t = $tok->ticket;
        if ($data['outcome'] === 'resolved') {
            $t->update(['resolved_at' => now()]);
            $this->tickets->closePendingActions($t);
            $this->tickets->setStatus($t, S::RESOLVED, null, "Visit #{$visit->visit_no} ended – resolved", $this->actor($tok));
        } else {
            $coord = $t->branch->coordinator;
            $t->pendingActions()->where('is_open', true)->update(['is_open' => false, 'closed_at' => now()]);
            $t->pendingActions()->create([
                'reason_id' => $data['pending_reason_id'] ?? null,
                'next_action' => $data['remarks'] ?: 'Review engineer visit outcome and plan next action',
                'responsible_person' => $coord?->name ?? 'Service Coordinator',
                'responsible_email' => $coord?->email,
                'responsible_whatsapp' => $coord?->whatsappNumber(),
                'expected_resolution_date' => today()->addDays(2),
                'remarks' => 'Created from engineer visit #'.$visit->visit_no,
            ]);
            $this->tickets->setStatus($t, S::PENDING, null, "Visit #{$visit->visit_no} ended – ".config('stms.visit_outcomes.'.$data['outcome']), $this->actor($tok));
        }
    }

    /**
     * @param  UploadedFile[]  $files
     */
    public function uploadFsr(AccessToken $tok, array $files, string $source): int
    {
        $visit = $this->visitFor($tok, false);
        $this->ensure($visit && $visit->started_at, 'Start the service call before uploading the FSR.');
        $this->ensure(! in_array($visit->fsr_status, ['verified', 'submitted'], true) || ! $visit->submitted_at,
            'The FSR for this visit is already submitted.');
        $version = $visit->fsr_status === 'rejected'
            ? (int) $visit->fsrs()->where('status', 'rejected')->max('version') + 1
            : max(1, (int) $visit->fsrs()->max('version'));
        foreach ($files as $file) {
            $path = $file->store('fsr/'.$visit->service_ticket_id.'/visit-'.$visit->visit_no, 'local');
            FsrAttachment::create([
                'service_visit_id' => $visit->id, 'service_ticket_id' => $visit->service_ticket_id, 'version' => $version,
                'path' => $path, 'original_name' => mb_substr($file->getClientOriginalName(), 0, 250), 'mime' => $file->getMimeType(),
                'size' => $file->getSize(), 'source' => $source, 'engineer_id' => $tok->engineer_id, 'status' => 'submitted',
            ]);
        }
        if (! $visit->fsr_first_uploaded_at) {
            $visit->update(['fsr_first_uploaded_at' => now()]);
        }

        return count($files);
    }

    public function removeFsr(AccessToken $tok, FsrAttachment $fsr): void
    {
        $visit = $this->visitFor($tok, false);
        $this->ensure($visit && (int) $fsr->service_visit_id === (int) $visit->id && $fsr->status === 'submitted'
            && (! $visit->submitted_at || $visit->fsr_status === 'rejected'), 'This page can no longer be removed.');
        $fsr->update(['status' => 'superseded']);
    }

    public function submitVisit(AccessToken $tok): void
    {
        $visit = $this->visitFor($tok, false);
        $this->ensure($visit && $visit->ended_at, 'End the service call before submitting.');
        $pendingFsr = $visit->fsrs()->where('status', 'submitted')->count();
        $this->ensure($pendingFsr > 0, 'Upload or capture the Field Service Report before submitting the visit.');
        $t = $tok->ticket;
        $resubmission = (bool) $visit->submitted_at;
        DB::transaction(function () use ($visit, $tok, $t, $resubmission) {
            $visit->update(['submitted_at' => $visit->submitted_at ?? now(), 'fsr_status' => 'submitted']);
            $tok->assignment->update(['status' => 'completed']);
            if ($visit->outcome === 'resolved' && in_array($t->status, [S::RESOLVED, S::AWAITING_FSR_VERIFICATION, S::AWAITING_CUSTOMER_CONFIRMATION, S::READY_FOR_CLOSURE], true)) {
                $this->tickets->setStatus($t, S::AWAITING_FSR_VERIFICATION, null, ($resubmission ? 'FSR resubmitted' : 'Visit submitted with FSR')." (visit #{$visit->visit_no})", $this->actor($tok));
            } else {
                $this->tickets->history($t, $t->status, $t->status, null, ($resubmission ? 'FSR resubmitted' : 'Visit submitted with FSR')." (visit #{$visit->visit_no})", $this->actor($tok));
            }
        });
        $vars = ['engineer_name' => $tok->engineer->name, 'visit_outcome' => $visit->outcomeLabel(), 'reason' => $visit->remarks ?: '—'];
        foreach ($t->branch->escalationAuthorities(1) as $u) {
            $this->notify->email('visit_completed', $t, $u->email, $u->name, $vars);
            $this->notify->dashboard('visit_completed', $t, $u, 'FSR to verify – '.$t->ticket_no, $tok->engineer->name.': '.$visit->outcomeLabel(), 'info');
        }
        if (! $resubmission) {
            $this->notify->salesUpdate($t->refresh(), $visit->outcome === 'resolved' ? 'Service Call Resolved' : 'Service Call Pending',
                ['reason' => $visit->outcomeLabel().($visit->remarks ? ' – '.$visit->remarks : '')]);
        }
        AuditLog::record('visit.submitted', $visit, [], [], $this->actor($tok));
    }
}
