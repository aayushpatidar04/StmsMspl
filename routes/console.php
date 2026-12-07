<?php

use Illuminate\Support\Facades\Schedule;

/*
| A single server cron entry runs the Laravel scheduler every minute:
|   * * * * * cd /path/to/stms && php artisan schedule:run >> /dev/null 2>&1
| These tasks therefore run even when no user is logged in.
*/

// Escalations, reminders and notification retries – every minute
Schedule::command('stms:monitor')->everyMinute()->withoutOverlapping(5);

// Sales Team dashboard summary emails (each schedule's own time/frequency is checked inside)
Schedule::command('stms:sales-summary')->everyFiveMinutes()->withoutOverlapping(10);

// Nightly database + attachment backup
Schedule::command('stms:backup')->dailyAt('01:30')->withoutOverlapping(60);

// Housekeeping
Schedule::command('stms:cleanup')->dailyAt('02:30');
