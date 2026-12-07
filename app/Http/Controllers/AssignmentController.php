<?php

namespace App\Http\Controllers;

use App\Models\Engineer;
use App\Models\ServiceTicket;
use App\Support\TicketStatus as S;
use Illuminate\Http\Request;

/**
 * Engineer assignment board: tickets awaiting assignment plus a branch-wise engineer reference list.
 * The engineer list is for reference only – the system never selects or recommends an engineer.
 */
class AssignmentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $branches = $this->visibleBranches();
        $branchId = $request->integer('branch_id') ?: null;
        if ($branchId && ! $user->canAccessBranch($branchId)) {
            abort(403);
        }

        $awaiting = ServiceTicket::visibleTo($user)
            ->whereIn('status', [S::ACKNOWLEDGED, S::AWAITING_ASSIGNMENT, S::REOPENED, S::PENDING])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->with('branch', 'priority', 'category', 'openPendingAction.reason')
            ->orderBy('received_at')->get();

        $ids = $user->accessibleBranchIds();
        $engineers = Engineer::active()->with('branch')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when(! $branchId && $ids !== null, fn ($q) => $q->whereIn('branch_id', $ids ?: [0]))
            ->with(['openAssignments' => fn ($q) => $q->with('ticket:id,ticket_no,customer_name,city,status', 'visit')->orderBy('planned_date')])
            ->orderBy('branch_id')->orderBy('name')->get();

        return view('assignments.index', compact('awaiting', 'engineers', 'branches', 'branchId'));
    }
}
