<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\BackupService;
use Illuminate\Http\Request;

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

    public function download(Request $request, BackupService $backup)
    {
        $file = $request->query('file');
        abort_unless($file, 400);
        $path = $backup->path($file);
        abort_unless($path, 404);
        AuditLog::record('backup.downloaded', null, [], ['file' => $file]);

        return response()->streamDownload(function () use ($path) {
            $handle = fopen($path, 'rb');
            while (! feof($handle)) {
                echo fread($handle, 8192);
                flush();
            }
            fclose($handle);
        }, $file, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="'.$file.'"',
        ]);
    }
}
