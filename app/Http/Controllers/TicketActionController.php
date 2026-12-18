<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Engineer;
use App\Models\ServiceTicket;
use App\Http\Requests\TicketRequest;
use App\Services\EngineerLinkService;
use App\Services\NotificationService;
use App\Services\TicketService;
use App\Support\TicketStatus as S;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Coordinator / manager actions on a service ticket.
 */
class TicketActionController extends Controller
{
    public function __construct(protected TicketService $service) {}

    public function acknowledge(Request $request, ServiceTicket $ticket)
    {
        $this->authorizeTicket($ticket);
        $data = $request->validate([
            'customer_name' => 'required|string|max:200',
            'contact_person' => 'required|string|max:150',
            'contact_number' => ['required', 'regex:/^\+?[\d\s\-]{10,16}$/'],
            'contact_email' => 'required|email',
            'product_make' => 'nullable|string|max:100',
            'product_model' => 'nullable|string|max:100',
            'product_capacity' => 'nullable|string|max:60',
            'serial_number' => 'nullable|string|max:100',
            ...TicketRequest::productRules(),
            'problem_description' => 'required|string|max:5000',
            'category_id' => 'required|exists:lookups,id',
            'coverage_id' => 'required|exists:lookups,id',
            'priority_id' => 'required|exists:lookups,id',
            'expected_next_update_at' => 'required|date|after:now',
            'verified' => 'accepted',
        ], ['verified.accepted' => 'Please confirm you have verified the customer, product and complaint details.']);
        $data['contact_number'] = preg_replace('/[^\d+]/', '', $data['contact_number']);
        $this->service->acknowledge($ticket, $request->user(), $data);

        return back()->with('success', 'Service request acknowledged. Customer and salesperson notified.');
    }

    public function communication(Request $request, ServiceTicket $ticket)
    {
        $this->authorizeTicket($ticket);
        $data = $request->validate([
            'channel' => ['required', Rule::in(array_keys(config('stms.communication_channels')))],
            'note' => 'required|string|max:3000',
        ]);
        $ticket->communications()->create($data + ['user_id' => $request->user()->id]);

        return back()->with('success', 'Communication recorded.');
    }

    public function attach(Request $request, ServiceTicket $ticket)
    {
        $this->authorizeTicket($ticket);
        $request->validate(['files' => 'required|array|max:10', 'files.*' => $this->uploadRule()]);
        foreach ($request->file('files') as $f) {
            $this->service->storeTicketAttachment($ticket, $f, $request->user()->name);
        }

        return back()->with('success', 'Attachment(s) uploaded.');
    }

    public function updateDetails(Request $request, ServiceTicket $ticket)
    {
        $this->authorizeTicket($ticket);
        abort_unless($ticket->isOpen(), 422, 'Closed tickets cannot be edited.');
        $data = $request->validate([
            'site_address' => 'required|string|max:1000', 'city' => 'required|string|max:100', 'pin_code' => ['nullable', 'regex:/^\d{6}$/'],
            'product_make' => 'nullable|string|max:100', 'product_model' => 'nullable|string|max:100',
            'product_capacity' => 'nullable|string|max:60', 'serial_number' => 'nullable|string|max:100',
            ...TicketRequest::productRules(),
            'category_id' => 'nullable|exists:lookups,id', 'coverage_id' => 'nullable|exists:lookups,id', 'priority_id' => 'nullable|exists:lookups,id',
            'salesperson_id' => 'nullable|exists:salespersons,id', 'extra_recipients' => 'nullable|string|max:1000',
            'principal_ref' => 'nullable|string|max:100', 'pm_due_date' => 'nullable|date',
        ]);
        $productsSubmitted = array_key_exists('products', $data);
        $products = $data['products'] ?? [];
        if (! $productsSubmitted && array_intersect(['product_make', 'product_model', 'product_capacity', 'serial_number'], array_keys($data))) {
            $productsSubmitted = true;
            $products = [array_intersect_key($data, array_flip(['product_make', 'product_model', 'product_capacity', 'serial_number']))];
        }
        unset($data['products']);
        $old = $ticket->only(array_keys($data));
        $auditData = $data;
        if ($productsSubmitted) {
            $old['products'] = $ticket->products()->get()->map(fn ($product) => $product->only([
                'product_make', 'product_model', 'product_capacity', 'serial_number',
            ]))->all();
            $auditData['products'] = $products;
        }
        DB::transaction(function () use ($ticket, $data, $productsSubmitted, $products) {
            $ticket->update($data);
            if ($productsSubmitted) {
                $this->service->syncProducts($ticket, $products);
            }
        });
        AuditLog::record('ticket.details_updated', $ticket, $old, $auditData);

        return back()->with('success', 'Ticket details updated.');
    }

    public function assign(Request $request, ServiceTicket $ticket)
    {
        $this->authorizeTicket($ticket);
        $branchEngineers = Engineer::active()->where('branch_id', $ticket->branch_id)->pluck('id')->all();
        $data = $request->validate([
            'engineer_id' => ['required', Rule::in($branchEngineers)],
            'support_engineer_id' => ['nullable', 'different:engineer_id', Rule::in(Engineer::active()->pluck('id')->all())],
            'planned_date' => 'required|date|after_or_equal:today',
            'planned_time' => 'nullable|date_format:H:i',
            'expected_completion_at' => 'nullable|date|after:now',
            'instructions' => 'nullable|string|max:2000',
            'tools_spares' => 'nullable|string|max:1000',
            'kind' => ['nullable', Rule::in(['initial', 'reassignment', 'reschedule', 'next_visit'])],
            'change_reason' => 'nullable|string|max:1000',
        ], ['engineer_id.in' => 'Select an active engineer of this branch.']);
        $this->service->assign($ticket, $request->user(), $data);

        return back()->with('success', 'Engineer assigned. WhatsApp sent to engineer; customer and salesperson emailed.');
    }

    public function regenerateLink(ServiceTicket $ticket, EngineerLinkService $links, NotificationService $notify)
    {
        $this->authorizeTicket($ticket);
        $asg = $ticket->assignments()->whereIn('status', ['active', 'accepted', 'completed'])->latest('id')->first();
        abort_unless($asg && $ticket->isOpen(), 422, 'No current engineer assignment.');
        $asg->loadMissing('engineer');
        $link = $links->issue($asg);
        $notify->whatsapp('engineer_assignment', $ticket->refresh(), $asg->engineer->whatsappNumber(), $asg->engineer->name, [
            'engineer_name' => $asg->engineer->name,
            'engineer_link' => $link,
        ]);
        AuditLog::record('engineer_link.regenerated', $ticket);

        return back()->with('engineer_link', $link)->with('success', 'A new secure link was generated and shared with the engineer via WhatsApp. Share it with the engineer manually if WhatsApp is unavailable.');
    }

    public function pending(Request $request, ServiceTicket $ticket)
    {
        $this->authorizeTicket($ticket);
        $data = $request->validate([
            'reason_id' => 'required|exists:lookups,id',
            'next_action' => 'required|string|max:1000',
            'responsible_person' => 'required|string|max:150',
            'responsible_email' => 'nullable|email',
            'responsible_whatsapp' => 'nullable|string|max:20',
            'expected_resolution_date' => 'required|date|after_or_equal:today',
            'next_customer_update_date' => 'required|date|after_or_equal:today',
            'remarks' => 'nullable|string|max:2000',
        ]);
        $this->service->setPending($ticket, $request->user(), $data);

        return back()->with('success', 'Pending action recorded.');
    }

    public function remoteResolve(Request $request, ServiceTicket $ticket)
    {
        $this->authorizeTicket($ticket);
        $data = $request->validate(['details' => 'required|string|min:10|max:3000']);
        $this->service->remoteResolve($ticket, $request->user(), $data['details']);

        return back()->with('success', 'Marked as remotely resolved. Record customer confirmation to proceed to closure.');
    }

    public function confirmation(Request $request, ServiceTicket $ticket)
    {
        $this->authorizeTicket($ticket);
        $data = $request->validate([
            'confirmation_method' => ['required', Rule::in(array_keys(config('stms.confirmation_methods')))],
            'confirmation_details' => 'required|string|max:2000',
            'evidence' => 'nullable|'.$this->uploadRule(),
        ]);
        $this->service->recordConfirmation($ticket, $request->user(), $data, $request->file('evidence'));

        return back()->with('success', 'Customer confirmation recorded.');
    }

    public function close(Request $request, ServiceTicket $ticket)
    {
        $this->authorizeTicket($ticket);
        $data = $request->validate([
            'spares_consumed' => 'nullable|string|max:2000', 'material_return' => 'nullable|string|max:2000',
            'dra_reference' => 'nullable|string|max:100', 'billing_handover' => 'nullable|boolean',
            'principal_claim_handover' => 'nullable|boolean', 'new_business_opportunity' => 'nullable|string|max:2000',
            'crm_reference' => 'nullable|string|max:100', 'closure_remarks' => 'nullable|string|max:2000',
            'pm_due_date' => 'nullable|date',
        ]);
        $this->service->close($ticket, $request->user(), $data);

        return back()->with('success', 'Ticket closed. Customer and salesperson notified.');
    }

    public function reopen(Request $request, ServiceTicket $ticket)
    {
        $this->authorizeTicket($ticket);
        $data = $request->validate(['reason' => 'required|string|min:5|max:1000']);
        $this->service->reopen($ticket, $request->user(), $data['reason']);

        return back()->with('success', 'Ticket reopened.');
    }

    public function cancel(Request $request, ServiceTicket $ticket)
    {
        $this->authorizeTicket($ticket);
        $data = $request->validate(['reason' => 'required|string|min:5|max:1000']);
        $this->service->cancel($ticket, $request->user(), $data['reason']);

        return back()->with('success', 'Ticket cancelled.');
    }

    public function correctTime(Request $request, ServiceTicket $ticket)
    {
        $this->authorizeTicket($ticket);
        $data = $request->validate(['received_at' => 'required|date|before_or_equal:now', 'reason' => 'required|string|min:5|max:1000']);
        abort_if($ticket->status === S::CANCELLED, 422);
        $this->service->correctReceivedAt($ticket, $request->user(), Carbon::parse($data['received_at']), $data['reason']);

        return back()->with('success', 'Request receipt time corrected. The change is recorded in the audit trail.');
    }
}
