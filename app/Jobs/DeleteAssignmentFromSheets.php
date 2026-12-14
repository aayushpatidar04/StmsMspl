<?php

namespace App\Jobs;

use App\Services\GoogleSheetsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class DeleteAssignmentFromSheets implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $assignmentId) {}

    public function handle(GoogleSheetsService $sheets): void
    {
        if (! $sheets->isConfigured()) {
            return;
        }

        try {
            $sheets->deleteAssignment($this->assignmentId);
            Log::info('Deleted assignment from Google Sheets', ['assignment_id' => $this->assignmentId]);
        } catch (\Throwable $e) {
            Log::error('Failed to delete assignment from Google Sheets', [
                'assignment_id' => $this->assignmentId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}