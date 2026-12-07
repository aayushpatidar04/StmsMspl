<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\IntegrationLog;
use App\Models\LoginHistory;
use Illuminate\Http\Request;

class LogController extends Controller
{
    public function index(Request $request, string $type)
    {
        [$title, $query, $cols] = match ($type) {
            'audit' => ['Audit Log', AuditLog::query()->latest('id'), ['created_at' => 'Time', 'actor_label' => 'User', 'action' => 'Action', 'auditable_type' => 'Record', 'auditable_id' => 'ID', 'ip_address' => 'IP', 'changes' => 'Details']],
            'logins' => ['Login History', LoginHistory::query()->latest('id'), ['created_at' => 'Time', 'email' => 'Email', 'success' => 'Success', 'ip_address' => 'IP', 'user_agent' => 'Browser']],
            'integrations' => ['Integration Log', IntegrationLog::query()->latest('id'), ['created_at' => 'Time', 'service' => 'Service', 'action' => 'Action', 'success' => 'Success', 'message' => 'Message']],
            default => abort(404),
        };
        if ($request->filled('q')) {
            $q = '%'.$request->input('q').'%';
            $query->where(fn ($w) => match ($type) {
                'audit' => $w->where('action', 'like', $q)->orWhere('actor_label', 'like', $q),
                'logins' => $w->where('email', 'like', $q)->orWhere('ip_address', 'like', $q),
                default => $w->where('service', 'like', $q)->orWhere('message', 'like', $q),
            });
        }

        return view('admin.logs', ['title' => $title, 'rows' => $query->paginate(50)->withQueryString(), 'cols' => $cols, 'type' => $type]);
    }
}
