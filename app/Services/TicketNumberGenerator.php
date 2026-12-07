<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\TicketSequence;
use Illuminate\Support\Facades\DB;

/**
 * Generates unique numbers like STMS-MUM-2026-00001. Uses a row lock on the per-branch/year
 * sequence so simultaneous registrations never produce duplicates. Must run inside a transaction.
 */
class TicketNumberGenerator
{
    public function next(Branch $branch, ?int $year = null): string
    {
        $year ??= (int) now()->format('Y');

        return DB::transaction(function () use ($branch, $year) {
            TicketSequence::query()->insertOrIgnore(['branch_id' => $branch->id, 'year' => $year, 'last_number' => 0]);
            $seq = TicketSequence::where('branch_id', $branch->id)->where('year', $year)->lockForUpdate()->firstOrFail();
            $seq->increment('last_number');

            return sprintf('%s-%s-%d-%05d', config('stms.ticket_prefix'), strtoupper($branch->code), $year, $seq->last_number);
        });
    }
}
