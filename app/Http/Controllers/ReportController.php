<?php

namespace App\Http\Controllers;

use App\Models\Engineer;
use App\Models\EscalationHistory;
use App\Models\ServiceTicket;
use App\Models\ServiceVisit;
use App\Models\TicketAssignment;
use App\Services\ExcelExporter;
use App\Support\Settings;
use App\Support\TicketStatus as S;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public const REPORTS = [
        'daily' => 'Daily Service Call Report',
        'branch' => 'Branch-wise Service Call Report',
        'engineer-daily' => 'Engineer-wise Daily Activity Report',
        'engineer-performance' => 'Engineer Performance Report',
        'pending' => 'Pending Service Call Report',
        'escalation' => 'Escalation Report',
        'fsr-compliance' => 'Field Service Report Compliance Report',
        'customer-history' => 'Customer-wise Service History',
        'serial-history' => 'Product and Serial Number-wise Service History',
        'repeat' => 'Repeat Complaint Report',
        'salesperson' => 'Salesperson-wise Service Ticket Report',
        'pm-due' => 'Preventive Maintenance Due Report',
        'billing' => 'Chargeable Service and Billing Handover Report',
        'opportunity' => 'New Business Opportunity Report',
        'engineer-rejection' => 'Engineer Rejection Report',
    ];

    public function index()
    {
        return view('reports.index', ['reports' => self::REPORTS]);
    }

    public function show(Request $request, string $report, ExcelExporter $excel)
    {
        abort_unless(isset(self::REPORTS[$report]), 404);
        $from = $request->filled('from') ? Carbon::parse($request->input('from'))->startOfDay() : today()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->input('to'))->endOfDay() : today()->endOfDay();
        if ($report === 'daily' || $report === 'engineer-daily') {
            $from = $request->filled('date') ? Carbon::parse($request->input('date'))->startOfDay() : today()->startOfDay();
            $to = $from->copy()->endOfDay();
        }
        $branchId = $request->integer('branch_id') ?: null;
        if ($branchId) {
            abort_unless($request->user()->canAccessBranch($branchId), 403);
        }
        $method = 'r'.str_replace('-', '', ucwords($report, '-'));
        [$headers, $rows, $summary] = $this->{$method}($request, $from, $to, $branchId) + [2 => null];

        if (in_array($request->input('export'), ['xlsx', 'csv'], true)) {
            return $excel->download($report.'-'.now()->format('Ymd-His'), self::REPORTS[$report], $headers, $rows, $request->input('export'));
        }

        return view('reports.show', [
            'report' => $report, 'title' => self::REPORTS[$report], 'headers' => $headers, 'rows' => $rows, 'summary' => $summary,
            'from' => $from, 'to' => $to, 'branches' => $this->visibleBranches(), 'branchId' => $branchId,
        ]);
    }

    protected function tickets(Request $r, ?int $branchId)
    {
        return ServiceTicket::visibleTo($r->user())->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
    }

    protected function ticketRow(ServiceTicket $t): array
    {
        return [
            $t->ticket_no, $t->branch?->name, $t->customer_name, $t->city, $t->productSummary(), $t->serialSummary(),
            mb_strimwidth($t->problem_description, 0, 100, '…'), $t->category?->name, fmt_dt($t->received_at),
            $t->currentAssignment?->engineer?->name ?? $t->latestVisit?->engineer?->name, S::label($t->status), fmt_dt($t->closed_at),
        ];
    }

    protected const TICKET_HEADERS = ['Ticket No', 'Branch', 'Customer', 'City', 'Product', 'Serial No', 'Complaint', 'Category', 'Received', 'Engineer', 'Status', 'Closed'];

    protected function withTicketRelations($q)
    {
        return $q->with('branch', 'category', 'currentAssignment.engineer', 'latestVisit.engineer', 'products');
    }

    protected function rDaily(Request $r, Carbon $from, Carbon $to, ?int $b): array
    {
        $q = $this->withTicketRelations($this->tickets($r, $b))->where(fn ($w) => $w->whereBetween('received_at', [$from, $to])
            ->orWhereBetween('closed_at', [$from, $to])->orWhereHas('visits', fn ($v) => $v->whereBetween('started_at', [$from, $to])));
        $rows = $q->orderBy('received_at')->get();
        $summary = [
            'Received' => $rows->filter(fn ($t) => $t->received_at->between($from, $to))->count(),
            'Closed' => $rows->filter(fn ($t) => $t->closed_at && $t->closed_at->between($from, $to))->count(),
            'Open (all dates)' => $this->tickets($r, $b)->open()->count(),
        ];

        return [self::TICKET_HEADERS, $rows->map(fn ($t) => $this->ticketRow($t))->all(), $summary];
    }

    protected function rBranch(Request $r, Carbon $from, Carbon $to, ?int $b): array
    {
        $rows = $this->tickets($r, $b)->whereBetween('received_at', [$from, $to])
            ->join('branches', 'branches.id', '=', 'service_tickets.branch_id')
            ->groupBy('branches.name')->orderBy('branches.name')
            ->selectRaw("branches.name,
                count(*) as total,
                sum(service_tickets.status = 'new') as unack,
                sum(service_tickets.status in ('acknowledged','awaiting_assignment','reopened')) as assign_pending,
                sum(service_tickets.status in ('assigned','accepted','scheduled','in_progress')) as active,
                sum(service_tickets.status = 'pending') as pending,
                sum(service_tickets.status in ('resolved','awaiting_fsr_verification','awaiting_customer_confirmation','ready_for_closure')) as resolved,
                sum(service_tickets.status = 'closed') as closed,
                sum(service_tickets.status = 'cancelled') as cancelled,
                sum(service_tickets.escalation_level > 1) as escalated")
            ->get()->map(fn ($x) => [$x->name, $x->total, $x->unack, $x->assign_pending, $x->active, $x->pending, $x->resolved, $x->closed, $x->cancelled, $x->escalated])->all();

        return [['Branch', 'Total', 'Unacknowledged', 'Assignment Pending', 'Assigned / In Progress', 'Pending', 'Resolved (not closed)', 'Closed', 'Cancelled', 'Escalated'], $rows];
    }

    protected function rEngineerDaily(Request $r, Carbon $from, Carbon $to, ?int $b): array
    {
        $visits = ServiceVisit::with('ticket', 'engineer', 'assignment')
            ->whereHas('ticket', fn ($q) => $q->visibleTo($r->user())->when($b, fn ($w) => $w->where('branch_id', $b)))
            ->where(fn ($q) => $q->whereBetween('started_at', [$from, $to])->orWhereBetween('travel_started_at', [$from, $to]))
            ->orderBy('engineer_id')->orderBy('started_at')->get();

        return [
            ['Engineer', 'Ticket No', 'Customer', 'City', 'Visit #', 'Scheduled', 'Travel Start', 'Service Start', 'Service End', 'Time at Site', 'Outcome', 'FSR'],
            $visits->map(fn ($v) => [
                $v->engineer->name, $v->ticket->ticket_no, $v->ticket->customer_name, $v->ticket->city, $v->visit_no,
                fmt_dt($v->assignment?->plannedAt()), fmt_dt($v->travel_started_at), fmt_dt($v->started_at), fmt_dt($v->ended_at),
                fmt_minutes($v->siteMinutes()), $v->outcomeLabel(), ucfirst($v->fsr_status),
            ])->all(),
        ];
    }

    protected function rEngineerPerformance(Request $r, Carbon $from, Carbon $to, ?int $b): array
    {
        $ids = $r->user()->accessibleBranchIds();
        $engineers = Engineer::when($b, fn ($q) => $q->where('branch_id', $b))
            ->when(! $b && $ids !== null, fn ($q) => $q->whereIn('branch_id', $ids ?: [0]))->with('branch')->orderBy('name')->get();
        $grace = (int) Settings::get('attendance_delay_minutes', 30);
        $rows = [];
        $totals = ['tickets' => [], 'visits' => 0];
        foreach ($engineers as $e) {
            $asg = TicketAssignment::where('engineer_id', $e->id)->whereBetween('assigned_at', [$from, $to])->get();
            $visits = ServiceVisit::with('assignment')->whereBetween('started_at', [$from, $to])
                ->whereHas('participants', fn ($p) => $p->where('engineer_id', $e->id))->get();
            $primary = $visits->where('engineer_id', $e->id);
            $ended = $primary->whereNotNull('ended_at');
            $planned = $primary->filter(fn ($v) => $v->assignment?->plannedAt());
            $onTime = $planned->filter(fn ($v) => $v->attendanceDelayMinutes() <= $grace)->count();
            $firstVisits = $primary->where('visit_no', 1)->whereNotNull('outcome');
            $accMins = $asg->whereNotNull('accepted_at')->map(fn ($a) => $a->assigned_at->diffInMinutes($a->accepted_at));
            $siteMins = $ended->map(fn ($v) => $v->siteMinutes())->filter(fn ($m) => $m !== null);
            $fsrDelays = $ended->map(fn ($v) => $v->fsrDelayMinutes())->filter(fn ($m) => $m !== null);
            $pendingCalls = ServiceTicket::open()->whereHas('currentAssignment', fn ($q) => $q->where('engineer_id', $e->id))->count();
            $totals['tickets'] = array_merge($totals['tickets'], $visits->pluck('service_ticket_id')->all());
            $totals['visits'] += $visits->count();

            $pct = fn ($n, $d) => $d ? round($n * 100 / $d, 1).'%' : '—';
            $rows[] = [
                $e->name, $e->branch?->code, $asg->count(), $asg->whereNotNull('accepted_at')->count(),
                $visits->pluck('service_ticket_id')->unique()->count(), $visits->count(),
                $primary->where('outcome', 'resolved')->pluck('service_ticket_id')->unique()->count(), $pendingCalls,
                $pct($onTime, $planned->count()),
                $accMins->count() ? fmt_minutes((int) $accMins->avg()) : '—',
                $siteMins->count() ? fmt_minutes((int) $siteMins->avg()) : '—',
                $pct($firstVisits->where('outcome', 'resolved')->count(), $firstVisits->count()),
                $primary->where('visit_no', '>', 1)->count(),
                $pct($ended->whereNotNull('fsr_first_uploaded_at')->count(), $ended->count()),
                $fsrDelays->count() ? fmt_minutes((int) $fsrDelays->avg()) : '—',
                'Phase 2',
            ];
        }
        $summary = [
            'Distinct tickets attended (joint visits counted once)' => count(array_unique($totals['tickets'])),
            'Engineer visit participations' => $totals['visits'],
        ];

        return [['Engineer', 'Branch', 'Assigned', 'Accepted', 'Attended Calls', 'Site Visits', 'Resolved', 'Pending', 'On-Time Attendance',
            'Avg Acceptance Time', 'Avg Service Duration', 'First-Visit Resolution', 'Repeat Visits', 'FSR Compliance', 'Avg FSR Delay', 'Customer Satisfaction'], $rows, $summary];
    }

    protected function rPending(Request $r, Carbon $from, Carbon $to, ?int $b): array
    {
        $rows = $this->tickets($r, $b)->where('status', S::PENDING)->with('branch', 'openPendingAction.reason', 'currentAssignment.engineer')
            ->orderBy('received_at')->get()->map(fn ($t) => [
                $t->ticket_no, $t->branch?->name, $t->customer_name, $t->productSummary(), $t->openPendingAction?->reason?->name,
                $t->openPendingAction?->next_action, $t->openPendingAction?->responsible_person,
                $t->openPendingAction?->expected_resolution_date?->format('d-M-Y'), $t->openPendingAction?->next_customer_update_date?->format('d-M-Y'),
                fmt_dt($t->openPendingAction?->created_at), fmt_minutes((int) $t->received_at->diffInMinutes(now())),
                $t->openPendingAction?->isOverdue() ? 'Yes' : 'No',
            ])->all();

        return [['Ticket No', 'Branch', 'Customer', 'Product', 'Pending Reason', 'Next Action', 'Responsible', 'Expected Resolution', 'Next Customer Update', 'Pending Since', 'Age', 'Overdue'], $rows];
    }

    protected function rEscalation(Request $r, Carbon $from, Carbon $to, ?int $b): array
    {
        $rows = EscalationHistory::with('ticket.branch')->where('level', '>', 1)->whereBetween('escalated_at', [$from, $to])
            ->whereHas('ticket', fn ($q) => $q->visibleTo($r->user())->when($b, fn ($w) => $w->where('branch_id', $b)))
            ->orderBy('escalated_at')->get()->map(fn ($e) => [
                $e->ticket->ticket_no, $e->ticket->branch?->name, $e->ticket->customer_name, 'Level '.$e->level, fmt_dt($e->ticket->received_at),
                fmt_dt($e->escalated_at), fmt_minutes($e->elapsed_minutes), fmt_minutes($e->working_minutes), $e->recipients,
                fmt_dt($e->ticket->acknowledged_at), S::label($e->ticket->status),
            ])->all();

        return [['Ticket No', 'Branch', 'Customer', 'Level', 'Request Received', 'Escalated At', 'Elapsed Time', 'Working Time', 'Notified', 'Acknowledged At', 'Current Status'], $rows];
    }

    protected function rFsrCompliance(Request $r, Carbon $from, Carbon $to, ?int $b): array
    {
        $visits = ServiceVisit::with('ticket.branch', 'engineer', 'fsrs')->whereNotNull('ended_at')->whereBetween('ended_at', [$from, $to])
            ->whereHas('ticket', fn ($q) => $q->visibleTo($r->user())->when($b, fn ($w) => $w->where('branch_id', $b)))->orderBy('ended_at')->get();
        $summary = [
            'Visits ended' => $visits->count(),
            'FSR uploaded' => $visits->whereNotNull('fsr_first_uploaded_at')->count(),
            'FSR verified' => $visits->where('fsr_status', 'verified')->count(),
            'FSR rejected (current)' => $visits->where('fsr_status', 'rejected')->count(),
        ];

        return [['Ticket No', 'Branch', 'Engineer', 'Visit #', 'Visit End', 'FSR First Upload', 'FSR Delay', 'Versions', 'FSR Status', 'Rejections'],
            $visits->map(fn ($v) => [
                $v->ticket->ticket_no, $v->ticket->branch?->name, $v->engineer->name, $v->visit_no, fmt_dt($v->ended_at),
                fmt_dt($v->fsr_first_uploaded_at), fmt_minutes($v->fsrDelayMinutes()), $v->fsrs->max('version') ?? 0,
                ucfirst($v->fsr_status), $v->fsrs->where('status', 'rejected')->pluck('version')->unique()->count(),
            ])->all(), $summary];
    }

    protected function rCustomerHistory(Request $r, Carbon $from, Carbon $to, ?int $b): array
    {
        $term = trim((string) $r->input('q'));
        $rows = $term === '' ? collect() : $this->withTicketRelations($this->tickets($r, $b))
            ->where(fn ($w) => $w->where('customer_name', 'like', "%{$term}%")->orWhere('contact_number', 'like', "%{$term}%"))
            ->orderBy('received_at', 'desc')->limit(500)->get();

        return [self::TICKET_HEADERS, $rows->map(fn ($t) => $this->ticketRow($t))->all(), ['Search' => $term ?: 'Enter customer name or contact number']];
    }

    protected function rSerialHistory(Request $r, Carbon $from, Carbon $to, ?int $b): array
    {
        $term = trim((string) $r->input('q'));
        $rows = $term === '' ? collect() : $this->withTicketRelations($this->tickets($r, $b))
            ->where(fn ($w) => $w->where('serial_number', 'like', "%{$term}%")->orWhere('product_model', 'like', "%{$term}%")
                ->orWhere('product_make', 'like', "%{$term}%")
                ->orWhereHas('products', fn ($products) => $products->where('serial_number', 'like', "%{$term}%")
                    ->orWhere('product_model', 'like', "%{$term}%")->orWhere('product_make', 'like', "%{$term}%")))
            ->orderBy('received_at', 'desc')->limit(500)->get();

        return [self::TICKET_HEADERS, $rows->map(fn ($t) => $this->ticketRow($t))->all(), ['Search' => $term ?: 'Enter serial number, make or model']];
    }

    protected function rRepeat(Request $r, Carbon $from, Carbon $to, ?int $b): array
    {
        $branchIds = $r->user()->accessibleBranchIds();
        $scope = fn ($query) => $query->whereBetween('t.received_at', [$from, $to])
            ->when($b, fn ($q) => $q->where('t.branch_id', $b))
            ->when($branchIds !== null, fn ($q) => $q->whereIn('t.branch_id', $branchIds ?: [0]))
            ->whereNull('t.deleted_at');
        $legacy = $scope(DB::table('service_tickets as t'))
            ->whereNotNull('t.serial_number')->where('t.serial_number', '!=', '')
            ->selectRaw('t.id as ticket_id, t.serial_number, t.customer_name, t.product_model, t.ticket_no, t.received_at');
        $additional = $scope(DB::table('service_ticket_products as p')->join('service_tickets as t', 't.id', '=', 'p.service_ticket_id'))
            ->whereNotNull('p.serial_number')->where('p.serial_number', '!=', '')
            ->selectRaw('t.id as ticket_id, p.serial_number, t.customer_name, p.product_model, t.ticket_no, t.received_at');
        $productRows = $legacy->union($additional);
        $perTicket = DB::query()->fromSub($productRows, 'product_rows')
            ->select('ticket_id', 'serial_number')
            ->selectRaw('min(customer_name) as customer, min(product_model) as model, min(ticket_no) as ticket_no, min(received_at) as received_at')
            ->groupBy('ticket_id', 'serial_number');
        $ticketList = DB::getDriverName() === 'mysql'
            ? 'group_concat(ticket_no order by received_at separator ", ") as tickets'
            : "group_concat(ticket_no, ', ') as tickets";
        $groups = DB::query()->fromSub($perTicket, 'ticket_products')
            ->select('serial_number')
            ->selectRaw('count(*) as c, min(customer) as customer, min(model) as model, '.$ticketList)
            ->groupBy('serial_number')->havingRaw('count(*) > 1')->orderByDesc('c')->get();

        return [['Serial No', 'Customer', 'Model', 'Complaints', 'Tickets'], $groups->map(fn ($g) => [$g->serial_number, $g->customer, $g->model, $g->c, $g->tickets])->all()];
    }

    protected function rSalesperson(Request $r, Carbon $from, Carbon $to, ?int $b): array
    {
        $rows = $this->tickets($r, $b)->whereBetween('received_at', [$from, $to])->whereNotNull('salesperson_id')
            ->with('salesperson', 'branch', 'currentAssignment.engineer', 'openPendingAction', 'products')->orderBy('salesperson_id')->orderBy('received_at')->get()
            ->map(fn ($t) => [$t->salesperson?->name, $t->ticket_no, $t->branch?->name, $t->customer_name, $t->productSummary(),
                $t->currentAssignment?->engineer?->name, S::label($t->status), $t->openPendingAction?->next_action, fmt_dt($t->received_at), fmt_dt($t->closed_at)])->all();

        return [['Salesperson', 'Ticket No', 'Branch', 'Customer', 'Product', 'Engineer', 'Status', 'Next Action', 'Received', 'Closed'], $rows];
    }

    protected function rPmDue(Request $r, Carbon $from, Carbon $to, ?int $b): array
    {
        $rows = $this->tickets($r, $b)->whereNotNull('pm_due_date')->whereBetween('pm_due_date', [$from->toDateString(), $to->toDateString()])
            ->with('branch', 'products')->orderBy('pm_due_date')->get()
            ->map(fn ($t) => [$t->pm_due_date->format('d-M-Y'), $t->customer_name, $t->city, $t->productSummary(), $t->serialSummary(), $t->ticket_no, $t->branch?->name])->all();

        return [['PM Due Date', 'Customer', 'City', 'Product', 'Serial No', 'Reference Ticket', 'Branch'], $rows];
    }

    protected function rBilling(Request $r, Carbon $from, Carbon $to, ?int $b): array
    {
        $rows = $this->tickets($r, $b)->whereBetween('closed_at', [$from, $to])
            ->where(fn ($q) => $q->where('billing_handover', true)->orWhere('principal_claim_handover', true)
                ->orWhereHas('coverage', fn ($c) => $c->whereIn('code', ['chargeable', 'out_of_warranty'])))
            ->with('branch', 'coverage')->orderBy('closed_at')->get()
            ->map(fn ($t) => [$t->ticket_no, $t->branch?->name, $t->customer_name, $t->productSummary(), $t->coverage?->name,
                $t->billing_handover ? 'Yes' : 'No', $t->principal_claim_handover ? 'Yes' : 'No', $t->spares_consumed, $t->dra_reference, $t->crm_reference, fmt_dt($t->closed_at)])->all();

        return [['Ticket No', 'Branch', 'Customer', 'Product', 'Coverage', 'Billing Handover', 'Principal Claim', 'Spares Consumed', 'DRA Ref', 'CRM Ref', 'Closed'], $rows];
    }

    protected function rOpportunity(Request $r, Carbon $from, Carbon $to, ?int $b): array
    {
        $rows = $this->tickets($r, $b)->whereBetween('closed_at', [$from, $to])->whereNotNull('new_business_opportunity')->where('new_business_opportunity', '!=', '')
            ->with('branch', 'salesperson')->orderBy('closed_at')->get()
            ->map(fn ($t) => [$t->ticket_no, $t->branch?->name, $t->customer_name, $t->contact_person, $t->contact_number, $t->productSummary(),
                $t->new_business_opportunity, $t->salesperson?->name, fmt_dt($t->closed_at)])->all();

        return [['Ticket No', 'Branch', 'Customer', 'Contact', 'Phone', 'Product', 'Opportunity', 'Salesperson', 'Closed'], $rows];
    }

    protected function rEngineerRejection(Request $r, Carbon $from, Carbon $to, ?int $b): array
    {
        $rows = TicketAssignment::with('ticket.branch', 'engineer')
            ->whereNotNull('declined_at')
            ->whereBetween('declined_at', [$from, $to])
            ->when($b, fn ($q) => $q->whereHas('ticket', fn ($t) => $t->where('branch_id', $b)))
            ->orderByDesc('declined_at')
            ->get()
            ->map(fn ($a) => [
                $a->ticket?->ticket_no,
                $a->ticket?->branch?->name,
                $a->engineer?->name,
                $a->kind,
                $a->declined_at ? $a->declined_at->format('d-M-Y h:i A') : '—',
                $a->decline_reason ?: '—',
                $a->ticket?->customer_name,
                $a->ticket?->city,
                $a->ticket?->productSummary(),
            ])->all();

        $summary = [
            'Total Rejections' => count($rows),
            'Unique Engineers' => collect($rows)->pluck(2)->unique()->count(),
        ];

        return [['Ticket No', 'Branch', 'Engineer', 'Assignment Kind', 'Declined At', 'Decline Reason', 'Customer', 'City', 'Product'], $rows, $summary];
    }
}
