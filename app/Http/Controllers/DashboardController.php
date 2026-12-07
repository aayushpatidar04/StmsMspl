<?php

namespace App\Http\Controllers;

use App\Models\Engineer;
use App\Models\Lookup;
use App\Models\Salesperson;
use App\Models\ServiceTicket;
use App\Models\User;
use App\Services\EscalationService;
use App\Support\TicketQuery;
use App\Support\TicketStatus as S;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request, EscalationService $esc)
    {
        $user = $request->user();
        $base = TicketQuery::filter(ServiceTicket::query()->visibleTo($user), $request->merge(['card' => null]));
        $counts = TicketQuery::counts(clone $base);

        $byStatus = (clone $base)->select('status', DB::raw('count(*) as c'))->groupBy('status')->pluck('c', 'status');
        $byBranch = (clone $base)->open()->join('branches', 'branches.id', '=', 'service_tickets.branch_id')
            ->select('branches.name', DB::raw('count(*) as c'))->groupBy('branches.name')->pluck('c', 'name');
        $from = today()->subDays(13);
        $daily = (clone $base)->where('received_at', '>=', $from)
            ->select(DB::raw('DATE(received_at) as d'), DB::raw('count(*) as c'))->groupBy('d')->pluck('c', 'd');
        $days = collect(range(0, 13))->mapWithKeys(fn ($i) => [$from->copy()->addDays($i)->format('d M') => (int) ($daily[$from->copy()->addDays($i)->toDateString()] ?? 0)]);

        $unacknowledged = (clone $base)->where('status', S::NEW)->with('branch')->orderBy('received_at')->limit(10)->get()
            ->map(fn ($t) => [$t, $esc->status($t)]);
        $fsrPending = (clone $base)->where('status', S::AWAITING_FSR_VERIFICATION)->with('latestVisit.engineer')->limit(10)->get();

        $ids = $user->accessibleBranchIds();

        return view('dashboard', [
            'counts' => $counts,
            'chart' => [
                'status' => ['labels' => $byStatus->keys()->map(fn ($s) => S::label($s))->values(), 'data' => $byStatus->values()],
                'branch' => ['labels' => $byBranch->keys(), 'data' => $byBranch->values()],
                'daily' => ['labels' => $days->keys(), 'data' => $days->values()],
            ],
            'unacknowledged' => $unacknowledged,
            'fsrPending' => $fsrPending,
            'branches' => $this->visibleBranches(),
            'coordinators' => User::where('role', 'service_coordinator')->active()->orderBy('name')->get(),
            'managers' => User::where('role', 'service_manager')->active()->orderBy('name')->get(),
            'engineers' => Engineer::active()->when($ids !== null, fn ($q) => $q->whereIn('branch_id', $ids ?: [0]))->orderBy('name')->get(),
            'salespersons' => Salesperson::orderBy('name')->get(),
            'categories' => Lookup::options('category'),
            'priorities' => Lookup::options('priority'),
        ]);
    }
}
