<?php

namespace App\Support;

use App\Support\TicketStatus as S;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Shared dashboard-card definitions and filters for ticket lists, dashboards and summaries.
 */
final class TicketQuery
{
    public const CARDS = [
        'total' => ['Total Service Requests', 'bi-collection', 'primary'],
        'new' => ['New and Unacknowledged', 'bi-bell', 'danger'],
        'acknowledged' => ['Acknowledged', 'bi-check2-circle', 'info'],
        'assignment_pending' => ['Assignment Pending', 'bi-person-plus', 'warning'],
        'acceptance_pending' => ['Engineer Acceptance Pending', 'bi-hourglass-split', 'warning'],
        'scheduled' => ['Scheduled Calls', 'bi-calendar-check', 'primary'],
        'in_progress' => ['Calls in Progress', 'bi-tools', 'indigo'],
        'pending' => ['Pending Calls', 'bi-pause-circle', 'orange'],
        'resolved' => ['Resolved Calls', 'bi-check-circle', 'teal'],
        'fsr_pending' => ['FSR Verification Pending', 'bi-file-earmark-check', 'purple'],
        'confirmation_pending' => ['Customer Confirmation Pending', 'bi-telephone', 'purple'],
        'closed' => ['Closed Calls', 'bi-archive', 'secondary'],
        'overdue' => ['Overdue Calls', 'bi-exclamation-triangle', 'danger'],
        'escalated' => ['Escalated Calls', 'bi-graph-up-arrow', 'danger'],
    ];

    public static function applyCard(Builder $q, ?string $card): Builder
    {
        return match ($card) {
            'new' => $q->where('status', S::NEW),
            'acknowledged' => $q->whereNotNull('acknowledged_at')->whereIn('status', S::OPEN),
            'assignment_pending' => $q->whereIn('status', [S::ACKNOWLEDGED, S::AWAITING_ASSIGNMENT, S::REOPENED]),
            'acceptance_pending' => $q->where('status', S::ASSIGNED),
            'scheduled' => $q->whereIn('status', [S::ACCEPTED, S::SCHEDULED]),
            'in_progress' => $q->where('status', S::IN_PROGRESS),
            'pending' => $q->where('status', S::PENDING),
            'resolved' => $q->where('status', S::RESOLVED),
            'fsr_pending' => $q->where('status', S::AWAITING_FSR_VERIFICATION),
            'confirmation_pending' => $q->whereIn('status', [S::AWAITING_CUSTOMER_CONFIRMATION, S::READY_FOR_CLOSURE]),
            'closed' => $q->where('status', S::CLOSED),
            'open' => $q->whereIn('status', S::OPEN),
            'overdue' => self::overdue($q),
            'escalated' => $q->where('escalation_level', '>', 1)->whereIn('status', S::OPEN),
            default => $q,
        };
    }

    public static function overdue(Builder $q): Builder
    {
        $today = today()->toDateString();
        $nowTime = now()->format('H:i:s');

        return $q->whereIn('status', S::OPEN)->where(function ($w) use ($today, $nowTime) {
            $w->whereHas('pendingActions', fn ($p) => $p->where('is_open', true)->where('expected_resolution_date', '<', $today))
                ->orWhereHas('assignments', function ($a) use ($today, $nowTime) {
                    $a->whereIn('status', ['active', 'accepted'])
                        ->where(fn ($d) => $d->where('planned_date', '<', $today)
                            ->orWhere(fn ($x) => $x->where('planned_date', $today)->where('planned_time', '<', $nowTime)))
                        ->whereDoesntHave('visit', fn ($v) => $v->whereNotNull('started_at'));
                })
                ->orWhere(fn ($n) => $n->where('status', S::NEW)->where('escalation_level', '>', 1));
        });
    }

    public static function counts(Builder $base): array
    {
        $out = [];
        foreach (array_keys(self::CARDS) as $card) {
            $out[$card] = self::applyCard(clone $base, $card)->count();
        }

        return $out;
    }

    /** Apply common list filters from the request. */
    public static function filter(Builder $q, Request $r): Builder
    {
        $dateField = $r->input('date_field', 'received_at');
        if (! in_array($dateField, ['received_at', 'registered_at', 'closed_at', 'resolved_at'], true)) {
            $dateField = 'received_at';
        }

        return $q
            ->when($r->filled('from'), fn ($q) => $q->where($dateField, '>=', $r->date('from')->startOfDay()))
            ->when($r->filled('to'), fn ($q) => $q->where($dateField, '<=', $r->date('to')->endOfDay()))
            ->when($r->filled('branch_id'), fn ($q) => $q->where('branch_id', $r->integer('branch_id')))
            ->when($r->filled('status'), fn ($q) => $q->whereIn('status', (array) $r->input('status')))
            ->when($r->filled('category_id'), fn ($q) => $q->where('category_id', $r->integer('category_id')))
            ->when($r->filled('priority_id'), fn ($q) => $q->where('priority_id', $r->integer('priority_id')))
            ->when($r->filled('salesperson_id'), fn ($q) => $q->where('salesperson_id', $r->integer('salesperson_id')))
            ->when($r->filled('coordinator_id'), fn ($q) => $q->where(fn ($w) => $w->where('acknowledged_by', $r->integer('coordinator_id'))
                ->orWhereHas('branch', fn ($b) => $b->where('coordinator_id', $r->integer('coordinator_id')))))
            ->when($r->filled('manager_id'), fn ($q) => $q->whereHas('branch', fn ($b) => $b->where('manager_id', $r->integer('manager_id'))))
            ->when($r->filled('engineer_id'), fn ($q) => $q->whereHas('assignments', fn ($a) => $a->where('engineer_id', $r->integer('engineer_id'))
                ->orWhere('support_engineer_id', $r->integer('engineer_id'))))
            ->when($r->filled('customer'), fn ($q) => $q->where('customer_name', 'like', '%'.$r->input('customer').'%'))
            ->when($r->filled('q'), function ($q) use ($r) {
                $term = '%'.trim($r->input('q')).'%';
                $q->where(fn ($w) => $w->where('ticket_no', 'like', $term)->orWhere('customer_name', 'like', $term)
                    ->orWhere('contact_number', 'like', $term)->orWhere('serial_number', 'like', $term)
                    ->orWhere('product_model', 'like', $term)->orWhere('product_make', 'like', $term)
                    ->orWhereHas('products', fn ($products) => $products->where('serial_number', 'like', $term)
                        ->orWhere('product_model', 'like', $term)->orWhere('product_make', 'like', $term))
                    ->orWhere('contact_person', 'like', $term)->orWhere('city', 'like', $term)
                    ->orWhere('principal_ref', 'like', $term));
            })
            ->when($r->filled('card'), fn ($q) => self::applyCard($q, $r->input('card')));
    }
}
