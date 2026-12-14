<?php

namespace App\Jobs;

use App\Models\ServiceTicket;
use App\Services\GoogleSheetsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncTicketToSheets implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $ticketId) {}

    public function handle(GoogleSheetsService $sheets): void
    {
        if (! $sheets->isConfigured()) {
            return;
        }

        $ticket = ServiceTicket::with(['branch', 'assignments.engineer', 'pendingActions'])
            ->find($this->ticketId);

        if (! $ticket) {
            Log::warning('SyncTicketToSheets: Ticket not found', ['id' => $this->ticketId]);
            return;
        }

        try {
            $sheets->upsertTicket($ticket);
            Log::info('Synced ticket to Google Sheets', ['ticket_id' => $this->ticketId]);
        } catch (\Throwable $e) {
            Log::error('Failed to sync ticket to Google Sheets', [
                'ticket_id' => $this->ticketId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}