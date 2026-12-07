<?php

namespace App\Services;

use App\Models\PendingAction;
use App\Models\ServiceVisit;
use App\Models\TicketAssignment;
use App\Support\Settings;
use App\Support\TicketStatus as S;

/**
 * Operational reminders: engineer acceptance pending, attendance delay, FSR pending and overdue pending actions.
 * Each reminder is de-duplicated through notification_logs.dedupe_key.
 */
class ReminderService
{
    public function __construct(
        protected WorkingHoursCalculator $calc,
        protected NotificationService $notify,
        protected EngineerLinkService $links,
    ) {}

    public function run(): void
    {
        $this->acceptancePending();
        $this->attendanceDelay();
        $this->fsrPending();
        $this->pendingOverdue();
    }

    protected function acceptancePending(): void
    {
        $mins = (int) Settings::get('acceptance_reminder_minutes', 30);
        $rows = TicketAssignment::with('ticket.branch', 'engineer')->where('status', 'active')
            ->where('assigned_at', '<=', now()->subMinutes($mins))->get();
        foreach ($rows as $a) {
            if (! $a->ticket || $a->ticket->status !== S::ASSIGNED || ! $this->calc->isWorkingTime($a->ticket->branch)) {
                continue;
            }
            $vars = ['engineer_name' => $a->engineer->name, 'engineer_link' => 'the link sent earlier on WhatsApp'];
            $this->notify->whatsapp('acceptance_pending', $a->ticket, $a->engineer->whatsappNumber(), $a->engineer->name, $vars, ['dedupe' => "accpend:{$a->id}:eng"]);
            foreach ($a->ticket->branch->escalationAuthorities(1) as $u) {
                $this->notify->whatsapp('acceptance_pending', $a->ticket, $u->whatsappNumber(), $u->name, $vars, ['dedupe' => "accpend:{$a->id}:u{$u->id}"]);
            }
        }
    }

    protected function attendanceDelay(): void
    {
        $mins = (int) Settings::get('attendance_delay_minutes', 30);
        $rows = TicketAssignment::with('ticket.branch', 'engineer', 'visit')->where('status', 'accepted')
            ->where('planned_date', '<=', today())->get();
        foreach ($rows as $a) {
            $planned = $a->plannedAt();
            if (! $planned || $planned->copy()->addMinutes($mins)->isFuture() || ($a->visit && $a->visit->started_at)) {
                continue;
            }
            if (! $a->ticket || ! $this->calc->isWorkingTime($a->ticket->branch)) {
                continue;
            }
            $vars = ['engineer_name' => $a->engineer->name];
            $this->notify->whatsapp('attendance_delay', $a->ticket, $a->engineer->whatsappNumber(), $a->engineer->name, $vars, ['dedupe' => "attdelay:{$a->id}:eng"]);
            foreach ($a->ticket->branch->escalationAuthorities(1) as $u) {
                if ($this->notify->whatsapp('attendance_delay', $a->ticket, $u->whatsappNumber(), $u->name, $vars, ['dedupe' => "attdelay:{$a->id}:u{$u->id}"])) {
                    $this->notify->dashboard('attendance_delay', $a->ticket, $u, 'Attendance delay – '.$a->ticket->ticket_no, $a->engineer->name.' scheduled '.fmt_dt($planned), 'warning');
                }
            }
        }
    }

    protected function fsrPending(): void
    {
        $hours = (int) Settings::get('fsr_pending_hours', 4);
        $rows = ServiceVisit::with('ticket.branch', 'engineer', 'assignment')->whereNotNull('ended_at')->whereNull('submitted_at')
            ->where('ended_at', '<=', now()->subHours($hours))->get();
        foreach ($rows as $v) {
            if (! $v->ticket || ! $v->ticket->isOpen() || ! $this->calc->isWorkingTime($v->ticket->branch)) {
                continue;
            }
            $vars = ['engineer_name' => $v->engineer->name, 'engineer_link' => 'the service ticket link sent earlier on WhatsApp'];
            $this->notify->whatsapp('fsr_pending', $v->ticket, $v->engineer->whatsappNumber(), $v->engineer->name, $vars, ['dedupe' => "fsrpend:{$v->id}:".today()->format('Ymd')]);
        }
    }

    protected function pendingOverdue(): void
    {
        $hours = (int) Settings::get('pending_reminder_hours', 24);
        $rows = PendingAction::with('ticket.branch', 'reason')->where('is_open', true)
            ->whereDate('expected_resolution_date', '<', today())
            ->where(fn ($q) => $q->whereNull('last_reminded_at')->orWhere('last_reminded_at', '<=', now()->subHours($hours)))
            ->get();
        foreach ($rows as $pa) {
            $t = $pa->ticket;
            if (! $t || ! $t->isOpen() || ! $this->calc->isWorkingTime($t->branch)) {
                continue;
            }
            $vars = ['responsible_person' => $pa->responsible_person];
            $key = "pendover:{$pa->id}:".now()->format('YmdH');
            $this->notify->email('pending_overdue', $t, $pa->responsible_email, $pa->responsible_person, $vars, ['dedupe' => $key.':e']);
            $this->notify->whatsapp('pending_overdue', $t, $pa->responsible_whatsapp, $pa->responsible_person, $vars, ['dedupe' => $key.':w']);
            foreach ($t->branch->escalationAuthorities(1) as $u) {
                $this->notify->dashboard('pending_overdue', $t, $u, 'Pending action overdue – '.$t->ticket_no, $pa->next_action, 'warning');
            }
            $pa->update(['last_reminded_at' => now()]);
        }
    }
}
