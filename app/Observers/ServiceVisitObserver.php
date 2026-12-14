<?php

namespace App\Observers;

use App\Models\ServiceVisit;
use App\Jobs\SyncVisitToSheets;
use App\Jobs\DeleteVisitFromSheets;
use App\Support\Settings;

class ServiceVisitObserver
{
    public function saved(ServiceVisit $visit): void
    {
        if (Settings::bool('google_sheets_enabled')) {
            SyncVisitToSheets::dispatch($visit->id);
        }
    }

    public function deleted(ServiceVisit $visit): void
    {
        if (Settings::bool('google_sheets_enabled')) {
            DeleteVisitFromSheets::dispatch($visit->id);
        }
    }
}