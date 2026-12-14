<?php

namespace App\Jobs;

use App\Models\TicketAssignment;
use App\Services\GoogleSheetsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncAssignmentToSheets implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $assignmentId) {}

    public function handle(GoogleSheetsService $sheets): void
    {
        if (! $sheets->isConfigured()) {
            return;
        }

        $assignment = TicketAssignment::with(['ticket', 'engineer'])
            ->find($this->assignmentId);

        if (! $assignment) {
            Log::warning('SyncAssignmentToSheets: Assignment not found', ['id' => $this->assignmentId]);
            return;
        }

        try {
            $sheets->upsertAssignment($assignment);
            Log::info('Synced assignment to Google Sheets', ['assignment_id' => $this->assignmentId]);
        } catch (\Throwable $e) {
            Log::error('Failed to sync assignment to Google Sheets', [
                'assignment_id' => $this->assignmentId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}