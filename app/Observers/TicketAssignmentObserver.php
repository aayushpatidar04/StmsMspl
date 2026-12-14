<?php

namespace App\Observers;

use App\Models\TicketAssignment;
use App\Jobs\SyncAssignmentToSheets;
use App\Jobs\DeleteAssignmentFromSheets;
use App\Support\Settings;

class TicketAssignmentObserver
{
    public function saved(TicketAssignment $assignment): void
    {
        if (Settings::bool('google_sheets_enabled')) {
            SyncAssignmentToSheets::dispatch($assignment->id);
        }
    }

    public function deleted(TicketAssignment $assignment): void
    {
        if (Settings::bool('google_sheets_enabled')) {
            DeleteAssignmentFromSheets::dispatch($assignment->id);
        }
    }
}