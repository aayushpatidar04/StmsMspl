<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Holiday;
use App\Models\WorkingSchedule;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Calculates accumulated official working time for a branch, excluding non-working hours,
 * weekly holidays and declared company / branch holidays. Supports half days and special working days.
 */
class WorkingHoursCalculator
{
    private const MAX_DAYS = 400;

    /** @var array<int, array<int, WorkingSchedule>> */
    protected array $schedules = [];

    /** @var array<int, array<string, Holiday>> */
    protected array $holidays = [];

    protected array $periodCache = [];

    protected function load(Branch $branch): void
    {
        if (isset($this->schedules[$branch->id])) {
            return;
        }
        $this->schedules[$branch->id] = WorkingSchedule::where('branch_id', $branch->id)->get()->keyBy('weekday')->all();

        // Branch-specific rows override company-wide rows for the same date
        $rows = Holiday::where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $branch->id))
            ->orderByRaw('branch_id IS NULL DESC')->get();
        $map = [];
        foreach ($rows as $h) {
            $map[$h->date->toDateString()] = $h;
        }
        $this->holidays[$branch->id] = $map;
    }

    /**
     * Working period [start, end] for a calendar date, or null if non-working.
     *
     * @return array{0: Carbon, 1: Carbon}|null
     */
    public function periodFor(Branch $branch, CarbonInterface $date): ?array
    {
        $this->load($branch);
        $key = $branch->id.'|'.$date->toDateString();
        if (array_key_exists($key, $this->periodCache)) {
            return $this->periodCache[$key];
        }

        $day = Carbon::parse($date->toDateString(), config('app.timezone'));
        $sched = $this->schedules[$branch->id][$day->dayOfWeek] ?? null;
        $holiday = $this->holidays[$branch->id][$day->toDateString()] ?? null;

        $start = $sched?->start_time ?: '09:30:00';
        $end = $sched?->end_time ?: '18:00:00';
        $working = $sched ? $sched->is_working : ($day->dayOfWeek !== Carbon::SUNDAY);

        if ($holiday) {
            if ($holiday->type === 'holiday') {
                $working = false;
            } else { // half_day or special_working
                $working = true;
                $start = $holiday->start_time ?: $start;
                $end = $holiday->end_time ?: $end;
            }
        }

        if (! $working) {
            return $this->periodCache[$key] = null;
        }
        $s = $day->copy()->setTimeFromTimeString($start);
        $e = $day->copy()->setTimeFromTimeString($end);

        return $this->periodCache[$key] = $e->gt($s) ? [$s, $e] : null;
    }

    public function isWorkingTime(Branch $branch, ?CarbonInterface $at = null): bool
    {
        $at = Carbon::instance($at ?? now());
        $p = $this->periodFor($branch, $at);

        return $p && $at->gte($p[0]) && $at->lt($p[1]);
    }

    /** Accumulated working minutes between two instants. */
    public function workingMinutesBetween(Branch $branch, CarbonInterface $from, CarbonInterface $to): int
    {
        $from = Carbon::instance($from)->timezone(config('app.timezone'));
        $to = Carbon::instance($to)->timezone(config('app.timezone'));
        if ($to->lte($from)) {
            return 0;
        }
        $total = 0;
        $day = $from->copy()->startOfDay();
        for ($i = 0; $i < self::MAX_DAYS && $day->lte($to); $i++, $day->addDay()) {
            $p = $this->periodFor($branch, $day);
            if (! $p) {
                continue;
            }
            $s = $p[0]->max($from);
            $e = $p[1]->min($to);
            if ($e->gt($s)) {
                $total += (int) floor($s->diffInSeconds($e) / 60);
            }
        }

        return $total;
    }

    /** The instant at which $minutes of working time will have accumulated after $from. */
    public function addWorkingMinutes(Branch $branch, CarbonInterface $from, int $minutes): ?Carbon
    {
        $from = Carbon::instance($from)->timezone(config('app.timezone'));
        $remaining = $minutes;
        $day = $from->copy()->startOfDay();
        for ($i = 0; $i < self::MAX_DAYS; $i++, $day->addDay()) {
            $p = $this->periodFor($branch, $day);
            if (! $p) {
                continue;
            }
            $s = $p[0]->max($from);
            if ($s->gte($p[1])) {
                continue;
            }
            $available = (int) floor($s->diffInSeconds($p[1]) / 60);
            if ($available >= $remaining) {
                return $s->copy()->addMinutes($remaining);
            }
            $remaining -= $available;
        }

        return null;
    }

    /** Start of the next working period at or after $from (clock start for out-of-hours requests). */
    public function nextWorkingStart(Branch $branch, CarbonInterface $from): ?Carbon
    {
        return $this->addWorkingMinutes($branch, $from, 0);
    }
}
