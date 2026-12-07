<?php

namespace App\Console\Commands;

use App\Services\NotificationService;
use App\Services\SalesSummaryService;
use Illuminate\Console\Command;

class SalesSummaryCommand extends Command
{
    protected $signature = 'stms:sales-summary';

    protected $description = 'Send Sales Team dashboard summary emails for schedules that are due.';

    public function handle(SalesSummaryService $svc, NotificationService $notify): int
    {
        $n = $svc->runDue();
        $notify->flush();
        $this->info("Summary emails queued: {$n}");

        return self::SUCCESS;
    }
}
