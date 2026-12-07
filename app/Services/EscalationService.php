<?php

namespace App\Services;

use App\Models\EscalationHistory;
use App\Models\ServiceTicket;
use App\Support\TicketStatus as S;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;

/**
 * Four-level acknowledgement escalation based strictly on accumulated official working hours,
 * measured from the original request receipt time. The clock is never reset between levels.
 */
class EscalationService
{
    public function __construct(protected WorkingHoursCalculator $calc, protected NotificationService $notify) {}

    /** Escalation timing details for display. */
    public function status(ServiceTicket $t, ?Carbon $now = null): array
    {
        $now ??= now();
        $branch = $t->branch;
        $end = $t->acknowledged_at ?? $now;
        $working = $this->calc->workingMinutesBetween($branch, $t->received_at, $end);
        $elapsed = (int) $t->received_at->diffInMinutes($end);
        $next = null;
        $nextLevel = null;
        if ($t->status === S::NEW) {
            foreach ($branch->escalationHours() as $level => $hours) {
                if ($level > $t->escalation_level) {
                    $nextLevel = $level;
                    $next = $this->calc->addWorkingMinutes($branch, $t->received_at, (int) round($hours * 60));
                    break;
                }
            }
        }

        return [
            'working_minutes' => $working,
            'elapsed_minutes' => $elapsed,
            'next_level' => $nextLevel,
            'next_at' => $next,
            'clock_started_at' => $this->calc->nextWorkingStart($branch, $t->received_at),
            'responsible' => collect($branch->escalationAuthorities($t->escalation_level))->pluck('name')->implode(', ') ?: '—',
        ];
    }

    /** Run once per minute from the scheduler. Returns number of escalations raised. */
    public function run(): int
    {
        $count = 0;
        $tickets = ServiceTicket::where('status', S::NEW)->whereNull('acknowledged_at')
            ->with('branch.manager', 'branch.head', 'branch.director', 'branch.altManager', 'branch.altHead', 'branch.altDirector')
            ->get();

        foreach ($tickets as $t) {
            $branch = $t->branch;
            // Escalation notifications are sent only during official working hours
            if (! $branch || ! $this->calc->isWorkingTime($branch)) {
                continue;
            }
            $working = $this->calc->workingMinutesBetween($branch, $t->received_at, now());
            $elapsed = (int) $t->received_at->diffInMinutes(now());

            foreach ($branch->escalationHours() as $level => $hours) {
                if ($level <= $t->escalation_level || $working < $hours * 60) {
                    continue;
                }
                $authorities = $branch->escalationAuthorities($level);
                try {
                    EscalationHistory::create([
                        'service_ticket_id' => $t->id, 'level' => $level, 'type' => 'acknowledgement',
                        'escalated_at' => now(), 'working_minutes' => $working, 'elapsed_minutes' => $elapsed,
                        'recipients' => collect($authorities)->pluck('name')->implode(', '),
                    ]);
                } catch (QueryException) {
                    continue; // already escalated at this level (duplicate prevention)
                }
                $t->escalation_level = $level;
                $t->save();

                $vars = [
                    'escalation_level' => $level,
                    'elapsed_time' => fmt_minutes($elapsed),
                    'working_time' => fmt_minutes($working),
                    'responsible_person' => collect($branch->escalationAuthorities(1))->pluck('name')->implode(', ') ?: 'Service Coordinator',
                ];
                foreach ($authorities as $u) {
                    $this->notify->user('escalation', $t, $u, $vars, [
                        'dedupe' => "esc:{$t->id}:{$level}",
                        'title' => "Level {$level} escalation: {$t->ticket_no}",
                        'body' => "Not acknowledged after ".fmt_minutes($working).' working time',
                        'level' => 'danger',
                    ]);
                }
                $count++;
            }
        }

        return $count;
    }
}
