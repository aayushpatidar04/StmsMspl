<?php

namespace App\Jobs;

use App\Services\GoogleSheetsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class DeletePendingActionFromSheets implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $pendingActionId) {}

    public function handle(GoogleSheetsService $sheets): void
    {
        if (! $sheets->isConfigured()) {
            return;
        }

        try {
            $sheets->deletePendingAction($this->pendingActionId);
            Log::info('Deleted pending action from Google Sheets', ['pending_action_id' => $this->pendingActionId]);
        } catch (\Throwable $e) {
            Log::error('Failed to delete pending action from Google Sheets', [
                'pending_action_id' => $this->pendingActionId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}