<?php

namespace App\Jobs;

use App\Models\ServiceVisit;
use App\Services\GoogleSheetsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncVisitToSheets implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $visitId) {}

    public function handle(GoogleSheetsService $sheets): void
    {
        if (! $sheets->isConfigured()) {
            return;
        }

        $visit = ServiceVisit::with(['ticket', 'engineer', 'participants.engineer'])
            ->find($this->visitId);

        if (! $visit) {
            Log::warning('SyncVisitToSheets: Visit not found', ['id' => $this->visitId]);
            return;
        }

        try {
            $sheets->upsertVisit($visit);
            Log::info('Synced visit to Google Sheets', ['visit_id' => $this->visitId]);
        } catch (\Throwable $e) {
            Log::error('Failed to sync visit to Google Sheets', [
                'visit_id' => $this->visitId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}