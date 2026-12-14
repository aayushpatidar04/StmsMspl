<?php

namespace App\Observers;

use App\Models\PendingAction;
use App\Jobs\SyncPendingActionToSheets;
use App\Jobs\DeletePendingActionFromSheets;
use App\Support\Settings;

class PendingActionObserver
{
    public function saved(PendingAction $pending): void
    {
        if (Settings::bool('google_sheets_enabled')) {
            SyncPendingActionToSheets::dispatch($pending->id);
        }
    }

    public function deleted(PendingAction $pending): void
    {
        if (Settings::bool('google_sheets_enabled')) {
            DeletePendingActionFromSheets::dispatch($pending->id);
        }
    }
}