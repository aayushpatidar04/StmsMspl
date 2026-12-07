<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    public function edit()
    {
        return view('admin.permissions', ['matrix' => User::permissionMatrix()]);
    }

    public function update(Request $request)
    {
        $abilities = array_keys(config('stms.abilities'));
        $matrix = ['system_admin' => ['*']]; // administrator always keeps full access
        foreach (array_keys(config('stms.roles')) as $role) {
            if ($role === 'system_admin') {
                continue;
            }
            $matrix[$role] = array_values(array_intersect($abilities, (array) $request->input("perm.{$role}", [])));
        }
        $old = User::permissionMatrix();
        Settings::set('permissions', $matrix);
        AuditLog::record('permissions.updated', null, $old, $matrix);

        return back()->with('success', 'Permissions updated.');
    }
}
