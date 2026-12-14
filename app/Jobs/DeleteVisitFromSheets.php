<?php

namespace App\Jobs;

use App\Services\GoogleSheetsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class DeleteVisitFromSheets implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $visitId) {}

    public function handle(GoogleSheetsService $sheets): void
    {
        if (! $sheets->isConfigured()) {
            return;
        }

        try {
            $sheets->deleteVisit($this->visitId);
            Log::info('Deleted visit from Google Sheets', ['visit_id' => $this->visitId]);
        } catch (\Throwable $e) {
            Log::error('Failed to delete visit from Google Sheets', [
                'visit_id' => $this->visitId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}