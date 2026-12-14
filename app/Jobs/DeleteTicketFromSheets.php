<?php

namespace App\Jobs;

use App\Services\GoogleSheetsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class DeleteTicketFromSheets implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $ticketId) {}

    public function handle(GoogleSheetsService $sheets): void
    {
        if (! $sheets->isConfigured()) {
            return;
        }

        try {
            $sheets->deleteTicket($this->ticketId);
            Log::info('Deleted ticket from Google Sheets', ['ticket_id' => $this->ticketId]);
        } catch (\Throwable $e) {
            Log::error('Failed to delete ticket from Google Sheets', [
                'ticket_id' => $this->ticketId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}