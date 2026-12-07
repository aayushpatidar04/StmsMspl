<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\BackupService;

class BackupController extends Controller
{
    public function index(BackupService $backup)
    {
        return view('admin.backups', ['files' => $backup->list()]);
    }

    public function run(BackupService $backup)
    {
        try {
            $files = $backup->run();
            AuditLog::record('backup.manual');

            return back()->with('success', 'Backup created: '.implode(', ', $files));
        } catch (\Throwable $e) {
            return back()->with('error', 'Backup failed: '.$e->getMessage());
        }
    }

    public function download(string $file, BackupService $backup)
    {
        $path = $backup->path($file);
        abort_unless($path, 404);
        AuditLog::record('backup.downloaded', null, [], ['file' => $file]);

        return response()->download($path);
    }
}
