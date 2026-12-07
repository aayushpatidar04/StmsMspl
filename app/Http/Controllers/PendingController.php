<?php

namespace App\Http\Controllers;

use App\Models\ServiceTicket;
use App\Support\TicketStatus as S;
use Illuminate\Http\Request;

class PendingController extends Controller
{
    public const AGEING = [
        '0-2h' => [0, 120], '2-8h' => [120, 480], '8-24h' => [480, 1440], '24-48h' => [1440, 2880],
        '48-72h' => [2880, 4320], '72h-7d' => [4320, 10080], '7d+' => [10080, PHP_INT_MAX],
    ];

    public function index(Request $request)
    {
        $tickets = ServiceTicket::visibleTo($request->user())->open()->where('status', '!=', S::NEW)
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when($request->boolean('only_pending'), fn ($q) => $q->where('status', S::PENDING))
            ->with('branch', 'priority', 'currentAssignment.engineer', 'openPendingAction.reason')
            ->orderBy('received_at')->get();

        $ageing = array_fill_keys(array_keys(self::AGEING), 0);
        foreach ($tickets as $t) {
            $mins = (int) $t->received_at->diffInMinutes(now());
            foreach (self::AGEING as $k => [$lo, $hi]) {
                if ($mins >= $lo && $mins < $hi) {
                    $t->ageing = $k;
                    $ageing[$k]++;
                    break;
                }
            }
        }
        if ($request->filled('age')) {
            $tickets = $tickets->where('ageing', $request->input('age'));
        }

        return view('pending.index', ['tickets' => $tickets, 'ageing' => $ageing, 'branches' => $this->visibleBranches()]);
    }
}
