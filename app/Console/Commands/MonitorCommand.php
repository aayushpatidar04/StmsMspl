<?php

namespace App\Console\Commands;

use App\Services\EscalationService;
use App\Services\NotificationService;
use App\Services\ReminderService;
use Illuminate\Console\Command;

class MonitorCommand extends Command
{
    protected $signature = 'stms:monitor';

    protected $description = 'Run escalation checks, operational reminders and retry failed notifications (every minute).';

    public function handle(EscalationService $esc, ReminderService $reminders, NotificationService $notify): int
    {
        $raised = $esc->run();
        $reminders->run();
        $notify->flush();
        $retried = $notify->retryPending();
        $this->info("Escalations raised: {$raised}; notifications retried: {$retried}");

        return self::SUCCESS;
    }
}
