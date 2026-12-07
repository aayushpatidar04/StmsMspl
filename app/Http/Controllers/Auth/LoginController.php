<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', $cred['email'])->first();
        $ok = $user && $user->is_active && Auth::attempt($cred, $request->boolean('remember'));

        LoginHistory::create([
            'user_id' => $user?->id, 'email' => $cred['email'], 'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500), 'success' => $ok,
        ]);

        if (! $ok) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => $user && ! $user->is_active ? 'Your account is inactive.' : 'Invalid email or password.']);
        }
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended($user->hasAbility('dashboard.view') ? route('dashboard') : route('tickets.index'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
