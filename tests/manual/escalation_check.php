<?php
// Escalation & working-hours self-check. RUN ONLY ON A DISPOSABLE TEST DATABASE seeded with DemoDataSeeder:
//   php artisan migrate:fresh && php artisan db:seed --class=DemoDataSeeder && php tests/manual/escalation_check.php
// It inserts test holidays, tickets and ticket numbers.
// Working-hours and escalation checks with a simulated clock. Run from the project root.
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Branch;
use App\Models\EscalationHistory;
use App\Models\Holiday;
use App\Models\NotificationLog;
use App\Models\ServiceTicket;
use App\Services\EscalationService;
use App\Services\TicketService;
use App\Services\WorkingHoursCalculator;
use Illuminate\Support\Carbon;

$fail = 0;
function check($label, $actual, $expected) {
    global $fail;
    $ok = $actual == $expected;
    if (! $ok) $fail++;
    echo ($ok ? 'PASS ' : 'FAIL ')."$label: got ".var_export($actual, true).($ok ? '' : ' expected '.var_export($expected, true))."\n";
}

$b = Branch::where('code', 'PUN')->first(); // untouched demo branch: Mon-Fri 09:30-18:00, Sat 09:30-14:00, Sun off
$calc = new WorkingHoursCalculator;
$tz = 'Asia/Kolkata';
// 2026-12-04 is a Friday
check('Fri 17:00 -> Mon 10:30 working minutes', $calc->workingMinutesBetween($b, Carbon::parse('2026-12-04 17:00', $tz), Carbon::parse('2026-12-07 10:30', $tz)), 60 + 270 + 60);
check('8h after Fri 17:00 lands', $calc->addWorkingMinutes($b, Carbon::parse('2026-12-04 17:00', $tz), 480)->format('D Y-m-d H:i'), 'Mon 2026-12-07 12:00');
check('Sat 20:00 clock starts', $calc->nextWorkingStart($b, Carbon::parse('2026-12-05 20:00', $tz))->format('D H:i'), 'Mon 09:30');
check('Sunday not working', $calc->isWorkingTime($b, Carbon::parse('2026-12-06 11:00', $tz)), false);
check('Sat 13:59 working', $calc->isWorkingTime($b, Carbon::parse('2026-12-05 13:59', $tz)), true);
check('Sat 14:00 not working (half day)', $calc->isWorkingTime($b, Carbon::parse('2026-12-05 14:00', $tz)), false);

Holiday::create(['date' => '2026-12-07', 'name' => 'Test holiday', 'branch_id' => null, 'type' => 'holiday']);
Holiday::create(['date' => '2026-12-13', 'name' => 'Special Sunday', 'branch_id' => $b->id, 'type' => 'special_working', 'start_time' => '10:00', 'end_time' => '13:00']);
$calc = new WorkingHoursCalculator;
check('Mon holiday skipped: 2h after Sat 13:00', $calc->addWorkingMinutes($b, Carbon::parse('2026-12-05 13:00', $tz), 120)->format('D Y-m-d H:i'), 'Tue 2026-12-08 10:30');
check('Special working Sunday counted', $calc->workingMinutesBetween($b, Carbon::parse('2026-12-13 00:00', $tz), Carbon::parse('2026-12-13 23:59', $tz)), 180);

// --- Escalation run: ticket received Fri 17:00, check levels at different simulated times
$svc = app(TicketService::class);
Carbon::setTestNow(Carbon::parse('2026-12-04 17:00', $tz));
$t = $svc->register([
    'branch_id' => $b->id, 'customer_name' => 'Escalation Test Co', 'contact_person' => 'X', 'contact_number' => '9000000001',
    'contact_email' => 'x@example.com', 'site_address' => 'A', 'city' => 'Pune', 'problem_description' => 'Test',
], null, true);
$esc = app(EscalationService::class);
$run = function ($when) use ($esc, $tz, $t) {
    Carbon::setTestNow(Carbon::parse($when, $tz));
    app()->forgetInstance(WorkingHoursCalculator::class);
    $n = app(EscalationService::class)->run();
    return [$n, $t->fresh()->escalation_level];
};
check('Fri 18:30 (after hours) no escalation', $run('2026-12-04 18:30'), [0, 1]);
check('Sat 10:29 (1h59m worked) no escalation', $run('2026-12-05 10:29'), [0, 1]);
check('Sat 10:31 -> L2', $run('2026-12-05 10:31'), [1, 2]);
check('Sat 10:32 repeat run -> no duplicate', $run('2026-12-05 10:32'), [0, 2]);
check('Sun (non-working) no escalation', $run('2026-12-06 12:00'), [0, 2]);
// Fri 1h + Sat 4.5h = 5.5h; Mon is holiday; Tue 09:30 + 2.5h = 12:00 reaches 8h
check('Tue 11:59 still L2', $run('2026-12-08 11:59')[1], 2);
check('Tue 12:01 -> L3', $run('2026-12-08 12:01')[1], 3);
check('L2 + L3 history rows', EscalationHistory::where('service_ticket_id', $t->id)->where('level', '>', 1)->count(), 2);
check('L2 notification dedupe keys unique', NotificationLog::where('service_ticket_id', $t->id)->where('event', 'escalation')->whereNotNull('dedupe_key')->distinct()->count('dedupe_key') === NotificationLog::where('service_ticket_id', $t->id)->where('event', 'escalation')->count(), true);
$s = $esc->status($t->fresh());
check('next escalation L4 computed', $s['next_level'], 4);

// Acknowledge stops escalation
$coord = $b->coordinator;
$t->refresh();
$svc->acknowledge($t, $coord, $t->only(['customer_name', 'contact_person', 'contact_number', 'contact_email', 'problem_description']) + [
    'category_id' => App\Models\Lookup::idFor('category', 'breakdown_service'), 'coverage_id' => App\Models\Lookup::idFor('coverage', 'warranty'),
    'priority_id' => App\Models\Lookup::idFor('priority', 'high'), 'expected_next_update_at' => now()->addHours(2),
]);
check('After ack, much later: level unchanged', $run('2026-12-20 12:00')[1], 3);

// Ticket number uniqueness under sequential generation
$nums = [];
$testDate = \Illuminate\Support\Carbon::parse('2027-12-15');
foreach (range(1, 20) as $i) $nums[] = app(App\Services\TicketNumberGenerator::class)->next($b, $testDate);
check('20 sequential numbers unique', count(array_unique($nums)), 20);
check('format', $nums[0], 'STMS-PUN-151227-00001');

// Sales summary due logic
$sched = App\Models\SalesReportSchedule::first();
$sched->update(['last_sent_at' => null, 'send_time' => '09:15:00']);
$sum = app(App\Services\SalesSummaryService::class);
check('summary not due before time', $sum->isDue($sched->fresh(), Carbon::parse('2026-12-08 09:00', $tz)), false);
check('summary due after time', $sum->isDue($sched->fresh(), Carbon::parse('2026-12-08 09:20', $tz)), true);
$sched->update(['last_sent_at' => Carbon::parse('2026-12-08 09:16', $tz)]);
check('summary not resent same day', $sum->isDue($sched->fresh(), Carbon::parse('2026-12-08 15:00', $tz)), false);

Carbon::setTestNow();
echo $fail ? "\n$fail FAILED\n" : "\nALL ESCALATION/WORKING-HOUR CHECKS PASSED\n";
