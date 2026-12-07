<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\ServiceTicket;
use App\Support\Settings;

abstract class Controller
{
    /** Branch-wise data access restriction. */
    protected function authorizeTicket(ServiceTicket $ticket): void
    {
        abort_unless(auth()->user()->canAccessBranch($ticket->branch_id), 403, 'You are not authorised to access this branch.');
    }

    protected function visibleBranches()
    {
        $ids = auth()->user()->accessibleBranchIds();

        return Branch::active()->when($ids !== null, fn ($q) => $q->whereIn('id', $ids ?: [0]))->orderBy('name')->get();
    }

    protected function uploadRule(bool $imagesOnly = false): string
    {
        $kb = (int) Settings::get('max_upload_mb', 10) * 1024;
        $mimes = $imagesOnly ? 'jpg,jpeg,png,pdf' : 'jpg,jpeg,png,pdf,doc,docx,xls,xlsx,txt,eml,msg';

        return "file|mimes:{$mimes}|max:{$kb}";
    }
}
