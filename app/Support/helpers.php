<?php

use App\Support\Settings;
use Carbon\CarbonInterface;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Settings::get($key, $default);
    }
}

if (! function_exists('fmt_dt')) {
    function fmt_dt(?CarbonInterface $dt, string $format = 'd-M-Y h:i A'): string
    {
        return $dt ? $dt->timezone(config('app.timezone'))->format($format) : '—';
    }
}

if (! function_exists('fmt_minutes')) {
    /** Human readable duration from minutes: "2d 3h 15m" */
    function fmt_minutes(?int $minutes): string
    {
        if ($minutes === null) {
            return '—';
        }
        $neg = $minutes < 0;
        $minutes = abs($minutes);
        $d = intdiv($minutes, 1440);
        $h = intdiv($minutes % 1440, 60);
        $m = $minutes % 60;
        $out = trim(($d ? "{$d}d " : '').($h ? "{$h}h " : '').(($m || (! $d && ! $h)) ? "{$m}m" : ''));

        return ($neg ? '-' : '').$out;
    }
}
