<?php

namespace App\Jobs;

use App\Models\PendingAction;
use App\Services\GoogleSheetsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncPendingActionToSheets implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $pendingActionId) {}

    public function handle(GoogleSheetsService $sheets): void
    {
        if (! $sheets->isConfigured()) {
            return;
        }

        $pending = PendingAction::with(['ticket'])
            ->find($this->pendingActionId);

        if (! $pending) {
            Log::warning('SyncPendingActionToSheets: Pending action not found', ['id' => $this->pendingActionId]);
            return;
        }

        try {
            $sheets->upsertPendingAction($pending);
            Log::info('Synced pending action to Google Sheets', ['pending_action_id' => $this->pendingActionId]);
        } catch (\Throwable $e) {
            Log::error('Failed to sync pending action to Google Sheets', [
                'pending_action_id' => $this->pendingActionId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}