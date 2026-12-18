<?php

namespace App\Http\Controllers;

use App\Http\Requests\TicketRequest;
use App\Models\Engineer;
use App\Models\Lookup;
use App\Models\Salesperson;
use App\Models\SlaConfig;
use App\Models\ServiceTicket;
use App\Services\EscalationService;
use App\Services\ExcelExporter;
use App\Services\TicketService;
use App\Services\WorkingHoursCalculator;
use App\Support\TicketQuery;
use App\Support\TicketStatus as S;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    protected function listQuery(Request $request)
    {
        return TicketQuery::filter(ServiceTicket::query()->visibleTo($request->user()), $request)
            ->with(['branch', 'priority', 'category', 'currentAssignment.engineer', 'salesperson', 'products']);
    }

    public function index(Request $request)
    {
        $sort = in_array($request->input('sort'), ['received_at', 'ticket_no', 'customer_name', 'status', 'updated_at'], true) ? $request->input('sort') : 'received_at';
        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';
        $tickets = $this->listQuery($request)->orderBy($sort, $dir)->paginate(25)->withQueryString();
        $ids = $request->user()->accessibleBranchIds();

        return view('tickets.index', [
            'tickets' => $tickets,
            'branches' => $this->visibleBranches(),
            'categories' => Lookup::options('category'),
            'priorities' => Lookup::options('priority'),
            'salespersons' => Salesperson::orderBy('name')->get(),
            'engineers' => Engineer::when($ids !== null, fn ($q) => $q->whereIn('branch_id', $ids ?: [0]))->orderBy('name')->get(),
            'cardLabel' => TicketQuery::CARDS[$request->input('card')][0] ?? null,
        ]);
    }

    public function export(Request $request, ExcelExporter $excel)
    {
        $rows = $this->listQuery($request)->with(['source', 'coverage', 'acknowledgedBy', 'openPendingAction.reason', 'latestVisit'])
            ->orderBy('received_at')->limit(20000)->get()->map(fn (ServiceTicket $t) => [
                $t->ticket_no, $t->branch?->name, $t->customer_name, $t->contact_person, $t->contact_number, $t->contact_email,
                $t->city, $t->productSummary(), $t->serialSummary(), $t->problem_description,
                $t->source?->name, $t->category?->name, $t->coverage?->name, $t->priority?->name, $t->salesperson?->name,
                fmt_dt($t->received_at), fmt_dt($t->registered_at), fmt_dt($t->acknowledged_at), $t->acknowledgedBy?->name,
                $t->currentAssignment?->engineer?->name, $t->currentAssignment ? fmt_dt($t->currentAssignment->plannedAt()) : '',
                fmt_dt($t->latestVisit?->started_at), $t->latestVisit?->outcomeLabel(), $t->openPendingAction?->reason?->name,
                fmt_dt($t->resolved_at), fmt_dt($t->closed_at), S::label($t->status), $t->escalation_level,
            ]);

        return $excel->download('service-tickets-'.now()->format('Ymd-His'), 'Service Tickets', [
            'Ticket No', 'Branch', 'Customer', 'Contact Person', 'Contact Number', 'Email', 'City', 'Product(s)',
            'Serial No(s)', 'Complaint', 'Source', 'Category', 'Coverage', 'Priority', 'Salesperson', 'Received', 'Registered',
            'Acknowledged', 'Acknowledged By', 'Engineer', 'Scheduled', 'Actual Attendance', 'Visit Outcome', 'Pending Reason',
            'Resolved', 'Closed', 'Status', 'Escalation Level',
        ], $rows, $request->input('format', 'xlsx'));
    }

    public function create()
    {
        return view('tickets.create', $this->formData());
    }

    protected function formData(): array
    {
        return [
            'branches' => $this->visibleBranches(),
            'sources' => Lookup::options('source'),
            'categories' => Lookup::options('category'),
            'priorities' => Lookup::options('priority'),
            'coverages' => Lookup::options('coverage'),
            'salespersons' => Salesperson::active()->orderBy('name')->get(),
        ];
    }

    public function store(TicketRequest $request, TicketService $service)
    {
        $data = $request->validated();
        abort_unless($request->user()->canAccessBranch((int) $data['branch_id']), 403);
        $ticket = $service->register($data, $request->user(), false, $request->file('attachments', []));

        return redirect()->route('tickets.show', $ticket)->with('success', "Service ticket {$ticket->ticket_no} registered.");
    }

    public function duplicates(Request $request, TicketService $service)
    {
        $data = $request->validate([
            'customer_name' => 'nullable|string|max:200',
            'contact_number' => ['nullable', 'regex:/^\+?[\d\s\-]{10,16}$/'],
            'serial_numbers' => 'nullable|array',
            'serial_numbers.*' => 'string|max:100',
        ]);
        $dups = $service->findDuplicates($data)
            ->filter(fn ($t) => $request->user()->canAccessBranch($t->branch_id));

        return response()->json($dups->map(fn ($t) => [
            'ticket_no' => $t->ticket_no, 'customer' => $t->customer_name, 'contact' => $t->contact_number,
            'serial' => $t->serialSummary(), 'complaint' => mb_strimwidth($t->problem_description, 0, 80, '…'),
            'status' => S::label($t->status), 'url' => route('tickets.show', $t), 'received' => fmt_dt($t->received_at),
        ])->values());
    }

    public function show(ServiceTicket $ticket, EscalationService $esc, TicketService $service, WorkingHoursCalculator $calc)
    {
        $this->authorizeTicket($ticket);
        $ticket->load([
            'branch', 'source', 'category', 'priority', 'coverage', 'salesperson', 'registeredBy', 'acknowledgedBy', 'closedBy',
            'products', 'attachments', 'communications.user', 'statusHistory', 'assignments.engineer', 'assignments.supportEngineer',
            'assignments.assignedBy', 'visits.engineer', 'visits.fsrs', 'visits.updates', 'visits.participants.engineer',
            'visits.assignment', 'pendingActions.reason', 'escalations', 'notificationLogs', 'timestampCorrections.user',
            'currentAssignment.engineer', 'openPendingAction',
        ]);
        $engineers = Engineer::active()->where('branch_id', $ticket->branch_id)
            ->withCount('openAssignments')->orderBy('name')->get();
        $serials = $ticket->products->pluck('serial_number')->filter()->all();
        if (! $serials && $ticket->serial_number) {
            $serials[] = $ticket->serial_number;
        }
        $previous = ServiceTicket::where('id', '!=', $ticket->id)->where(function ($q) use ($ticket, $serials) {
            $q->where('contact_number', $ticket->contact_number);
            if ($serials) {
                $q->orWhereIn('serial_number', $serials)
                    ->orWhereHas('products', fn ($products) => $products->whereIn('serial_number', $serials));
            }
        })->with('products')->latest('received_at')->limit(10)->get();

        return view('tickets.show', $this->formData() + [
            'ticket' => $ticket,
            'esc' => $esc->status($ticket),
            'engineers' => $engineers,
            'pendingReasons' => Lookup::options('pending_reason'),
            'previous' => $previous,
            'duplicates' => $ticket->status === S::NEW ? $service->findDuplicates([
                'customer_name' => $ticket->customer_name,
                'contact_number' => $ticket->contact_number,
                'serial_numbers' => $serials,
            ], $ticket->id) : collect(),
            'closureBlockers' => $ticket->isOpen() ? $service->closureBlockers($ticket) : [],
            'sla' => $this->slaStatus($ticket, $calc),
        ]);
    }

    /** SLA due times (working hours from request receipt) and their status. Actual elapsed time is shown separately. */
    protected function slaStatus(ServiceTicket $t, WorkingHoursCalculator $calc): array
    {
        $done = [
            'acknowledgement' => $t->acknowledged_at,
            'assignment' => $t->assignments->first()?->assigned_at,
            'acceptance' => $t->assignments->whereNotNull('accepted_at')->first()?->accepted_at,
            'attendance' => $t->visits->whereNotNull('started_at')->first()?->started_at,
            'resolution' => $t->resolved_at,
            'fsr_submission' => $t->visits->whereNotNull('submitted_at')->first()?->submitted_at,
            'closure' => $t->closed_at,
        ];
        $rows = [];
        foreach (SlaConfig::METRICS as $metric => $label) {
            $hours = SlaConfig::hoursFor($t, $metric);
            if ($hours === null) {
                continue;
            }
            $due = $calc->addWorkingMinutes($t->branch, $t->received_at, (int) round($hours * 60));
            $at = $done[$metric];
            $state = $at ? ($due && $at->lte($due) ? 'met' : 'breached') : ($due && $due->isPast() ? 'overdue' : (! $t->isOpen() ? 'n/a' : 'due'));
            $rows[] = ['label' => $label, 'hours' => $hours, 'due' => $due, 'done' => $at, 'state' => $state];
        }

        return $rows;
    }

    public function print(ServiceTicket $ticket)
    {
        $this->authorizeTicket($ticket);
        $ticket->load(['branch', 'category', 'priority', 'coverage', 'source', 'salesperson', 'products', 'visits.engineer', 'statusHistory', 'assignments.engineer']);

        return view('tickets.print', compact('ticket'));
    }
}
