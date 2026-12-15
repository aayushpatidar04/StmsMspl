<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\TicketSequence;
use Illuminate\Support\Facades\DB;

/**
 * Generates unique numbers like STMS-MUM-151226-00001. Uses a row lock on the per-branch/date
 * sequence so simultaneous registrations never produce duplicates. Must run inside a transaction.
 */
class TicketNumberGenerator
{
    public function next(Branch $branch, ?\Illuminate\Support\Carbon $received = null): string
    {
        $received ??= now();
        $dateKey = $received->format('dmy'); // ddmmyy format for sequence grouping
        return DB::transaction(function () use ($branch, $received, $dateKey) {
            TicketSequence::query()->insertOrIgnore(['branch_id' => $branch->id, 'date_key' => $dateKey, 'last_number' => 0]);
            $seq = TicketSequence::where('branch_id', $branch->id)->where('date_key', $dateKey)->lockForUpdate()->firstOrFail();
            $seq->increment('last_number');

            return sprintf('%s-%s-%s-%05d', config('stms.ticket_prefix'), strtoupper($branch->code), $received->format('dmy'), $seq->last_number);
        });
    }
}
