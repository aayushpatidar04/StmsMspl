<?php

namespace App\Http\Controllers;

use App\Models\EscalationHistory;
use App\Models\NotificationLog;
use App\Models\ServiceTicket;
use App\Services\EscalationService;
use App\Support\TicketStatus as S;
use Illuminate\Http\Request;

class EscalationController extends Controller
{
    public function index(Request $request, EscalationService $esc)
    {
        $user = $request->user();
        $unack = ServiceTicket::visibleTo($user)->where('status', S::NEW)->with('branch')->orderBy('received_at')->get()
            ->map(function ($t) use ($esc) {
                $s = $esc->status($t);
                $s['approaching'] = $s['next_at'] && $s['next_at']->diffInMinutes(now(), true) <= 30 && $s['next_at']->isFuture();
                $s['delivery'] = NotificationLog::where('service_ticket_id', $t->id)->where('event', 'escalation')
                    ->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');

                return [$t, $s];
            });

        $levels = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        foreach ($unack as [$t]) {
            $levels[$t->escalation_level] = ($levels[$t->escalation_level] ?? 0) + 1;
        }

        $history = EscalationHistory::with('ticket.branch')->where('level', '>', 1)
            ->whereHas('ticket', fn ($q) => $q->visibleTo($user))
            ->latest('escalated_at')->paginate(25);

        return view('escalations.index', [
            'unack' => $unack, 'levels' => $levels, 'history' => $history,
            'approaching' => $unack->filter(fn ($r) => $r[1]['approaching'])->count(),
        ]);
    }
}
