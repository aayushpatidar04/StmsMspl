<?php

namespace App\Services;

use App\Models\SalesReportSchedule;
use App\Models\Salesperson;
use App\Models\ServiceTicket;
use App\Support\TicketQuery;
use App\Support\TicketStatus as S;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Scheduled Sales Team dashboard summaries by email. Each salesperson receives only tickets linked to them.
 */
class SalesSummaryService
{
    public function __construct(protected NotificationService $notify, protected ExcelExporter $excel) {}

    public function isDue(SalesReportSchedule $s, ?Carbon $now = null): bool
    {
        $now ??= now();
        if (! $s->is_active) {
            return false;
        }
        $slot = $now->copy()->setTimeFromTimeString($s->send_time);
        if ($now->lt($slot)) {
            return false;
        }
        if ($s->frequency === 'weekly' && $now->dayOfWeek !== (int) ($s->weekday ?? 1)) {
            return false;
        }
        if ($s->frequency === 'monthly' && $now->day !== min((int) ($s->month_day ?? 1), $now->daysInMonth)) {
            return false;
        }

        return ! $s->last_sent_at || $s->last_sent_at->lt($slot);
    }

    public function periodStart(SalesReportSchedule $s, Carbon $now): Carbon
    {
        return match ($s->frequency) {
            'weekly' => $now->copy()->subWeek()->startOfDay(),
            'monthly' => $now->copy()->subMonth()->startOfDay(),
            default => $now->copy()->subDay()->startOfDay(),
        };
    }

    public function runDue(): int
    {
        $sent = 0;
        foreach (SalesReportSchedule::where('is_active', true)->get() as $s) {
            if ($this->isDue($s)) {
                $sent += $this->send($s);
                $s->update(['last_sent_at' => now()]);
            }
        }

        return $sent;
    }

    /** Tickets linked to the given salesperson IDs that are open or were active in the period. */
    public function tickets(array $salespersonIds, Carbon $from, ?int $branchId = null): Collection
    {
        return ServiceTicket::with(['currentAssignment.engineer', 'openPendingAction.reason', 'latestVisit', 'salesperson'])
            ->whereIn('salesperson_id', $salespersonIds ?: [0])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where(fn ($q) => $q->whereIn('status', S::OPEN)->orWhere('updated_at', '>=', $from))
            ->orderBy('received_at')->get();
    }

    public function summarise(Collection $tickets, Carbon $from): array
    {
        $ids = $tickets->pluck('id')->all();
        $base = fn () => ServiceTicket::whereIn('id', $ids ?: [0]);
        $c = TicketQuery::counts($base());

        return [
            'Total service requests received' => $tickets->where('received_at', '>=', $from)->count(),
            'New service requests' => $c['new'],
            'Unacknowledged requests' => $c['new'],
            'Engineer assignment pending' => $c['assignment_pending'],
            'Scheduled service calls' => $c['scheduled'] + $c['acceptance_pending'],
            'Service calls in progress' => $c['in_progress'],
            'Pending service calls' => $c['pending'],
            'Resolved service calls' => $c['resolved'] + $c['fsr_pending'] + $c['confirmation_pending'],
            'Closed service calls' => $tickets->where('status', S::CLOSED)->where('closed_at', '>=', $from)->count(),
            'Overdue service calls' => $c['overdue'],
            'Escalated service calls' => $c['escalated'],
        ];
    }

    public function rows(Collection $tickets): array
    {
        return $tickets->map(function (ServiceTicket $t) {
            $pa = $t->openPendingAction;

            return [
                $t->ticket_no, $t->customer_name, $t->productSummary(), mb_strimwidth($t->problem_description, 0, 80, '…'),
                $t->currentAssignment?->engineer?->name ?? '—', S::label($t->status),
                $t->status === S::PENDING && $pa ? fmt_dt($pa->created_at, 'd-M-Y') : '—',
                $pa?->next_action ?? '—',
                $pa?->expected_resolution_date?->format('d-M-Y') ?? ($t->currentAssignment?->expected_completion_at ? fmt_dt($t->currentAssignment->expected_completion_at, 'd-M-Y') : '—'),
            ];
        })->all();
    }

    public const HEADERS = ['Ticket No.', 'Customer', 'Product', 'Complaint', 'Engineer', 'Current Status', 'Pending Since', 'Next Action', 'Expected Closure'];

    protected function deliver(SalesReportSchedule $s, string $email, string $name, Collection $tickets, Carbon $from): void
    {
        $period = ucfirst($s->frequency).' – '.$from->format('d M Y').' to '.now()->format('d M Y');
        $summary = $this->summarise($tickets, $from);
        $rows = $this->rows($tickets);
        $html = view('emails.sales-summary', compact('name', 'period', 'summary', 'rows') + ['headers' => self::HEADERS])->render();
        $attachment = null;
        if ($s->attach_excel && $tickets->isNotEmpty()) {
            $attachment = $this->excel->save('reports/tmp/summary-'.md5($email.microtime()).'.xlsx', 'Service Tickets', self::HEADERS, $rows);
        }
        $this->notify->email('sales_summary', null, $email, $name, ['period' => $period, 'salesperson_name' => $name], [
            'subject' => 'Service Ticket Summary – '.$period, 'body' => strip_tags($html), 'html' => $html, 'attachment' => $attachment,
            'dedupe' => 'sum:'.$s->id.':'.md5($email).':'.now()->format('YmdHi'),
        ]);
    }

    public function send(SalesReportSchedule $s): int
    {
        $now = now();
        $from = $this->periodStart($s, $now);
        $count = 0;
        $sps = Salesperson::active()->when($s->branch_id, fn ($q) => $q->where('branch_id', $s->branch_id))->get();

        if ($s->send_to_salespersons) {
            foreach ($sps->where('receive_summary', true) as $sp) {
                $tickets = $this->tickets([$sp->id], $from, $s->branch_id);
                if ($tickets->isEmpty()) {
                    continue;
                }
                $this->deliver($s, $sp->email, $sp->name, $tickets, $from);
                $count++;
            }
        }
        if ($s->send_to_managers) {
            foreach ($sps->whereNotNull('reporting_manager_email')->groupBy('reporting_manager_email') as $email => $group) {
                $tickets = $this->tickets($group->pluck('id')->all(), $from, $s->branch_id);
                if ($tickets->isNotEmpty()) {
                    $this->deliver($s, $email, $group->first()->reporting_manager_name ?: $email, $tickets, $from);
                    $count++;
                }
            }
        }
        foreach (preg_split('/[\s,;]+/', (string) $s->extra_recipients, -1, PREG_SPLIT_NO_EMPTY) as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $tickets = $this->tickets($sps->pluck('id')->all(), $from, $s->branch_id);
                $this->deliver($s, $email, $email, $tickets, $from);
                $count++;
            }
        }

        return $count;
    }
}
