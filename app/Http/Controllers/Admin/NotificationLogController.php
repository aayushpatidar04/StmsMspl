<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class NotificationLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = NotificationLog::with('ticket:id,ticket_no')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('channel'), fn ($q) => $q->where('channel', $request->input('channel')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('recipient', 'like', '%'.$request->input('q').'%')
                ->orWhereHas('ticket', fn ($t) => $t->where('ticket_no', 'like', '%'.$request->input('q').'%'))))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.notifications', compact('logs'));
    }

    public function retry(NotificationLog $log, NotificationService $notify)
    {
        $ok = $notify->deliver($log);

        return back()->with($ok ? 'success' : 'error', $ok ? 'Message delivered.' : 'Delivery failed: '.$log->error);
    }
}
