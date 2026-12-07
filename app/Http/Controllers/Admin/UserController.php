<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', ['users' => User::with('branches')->orderBy('role')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['is_active' => true]), 'branches' => Branch::orderBy('name')->get()]);
    }

    public function edit(User $user)
    {
        return view('admin.users.form', ['user' => $user->load('branches'), 'branches' => Branch::orderBy('name')->get()]);
    }

    protected function save(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'mobile' => ['nullable', 'regex:/^\+?\d{10,13}$/'],
            'whatsapp' => ['nullable', 'regex:/^\+?\d{10,13}$/'],
            'role' => ['required', Rule::in(array_keys(config('stms.roles')))],
            'password' => [$user->exists ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
            'branches' => 'nullable|array', 'branches.*' => 'exists:branches,id',
        ]);
        if ($user->exists && $user->id === auth()->id() && (! $request->boolean('is_active') || $data['role'] !== $user->role)) {
            return back()->withErrors(['role' => 'You cannot deactivate yourself or change your own role.']);
        }
        $old = $user->exists ? $user->only(['name', 'email', 'role', 'is_active']) : [];
        $user->fill(collect($data)->except(['password', 'branches'])->all());
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->is_active = $request->boolean('is_active');
        $user->save();
        $user->branches()->sync($data['branches'] ?? []);
        AuditLog::record($old ? 'user.updated' : 'user.created', $user, $old, $user->only(['name', 'email', 'role', 'is_active']));

        return redirect()->route('admin.users.index')->with('success', 'User saved.');
    }

    public function store(Request $request)
    {
        return $this->save($request, new User);
    }

    public function update(Request $request, User $user)
    {
        return $this->save($request, $user);
    }
}
