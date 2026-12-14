<?php

namespace App\Observers;

use App\Models\ServiceTicket;
use App\Jobs\SyncTicketToSheets;
use App\Jobs\DeleteTicketFromSheets;
use App\Support\Settings;

class ServiceTicketObserver
{
    public function saved(ServiceTicket $ticket): void
    {
        if (Settings::bool('google_sheets_enabled')) {
            SyncTicketToSheets::dispatch($ticket->id);
        }
    }

    public function deleted(ServiceTicket $ticket): void
    {
        if (Settings::bool('google_sheets_enabled')) {
            DeleteTicketFromSheets::dispatch($ticket->id);
        }
    }
}