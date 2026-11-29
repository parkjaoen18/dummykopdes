<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['username' => 'required|string', 'password' => 'required|string']);
        $user = User::where('username', $data['username'])->first();

        if ($user && $user->status !== 'active' && Hash::check($data['password'], $user->password)) {
            AuditService::log('auth.login_inactive', $user, actor: $user);

            return back()->withInput($request->only('username'))->withErrors(['username' => 'Akun Anda dinonaktifkan. Hubungi Superadmin.']);
        }

        if (! Auth::attempt(['username' => $data['username'], 'password' => $data['password'], 'status' => 'active'])) {
            AuditService::log('auth.login_failed', null, null, ['username' => $data['username']], null, null, 'User', $data['username']);

            return back()->withInput($request->only('username'))->withErrors(['username' => 'Username atau kata sandi salah.']);
        }

        $request->session()->regenerate();
        $user = $this->user();
        $user->forceFill(['last_login_at' => now()])->save();
        AuditService::log('auth.login', $user, actor: $user);

        return redirect()->intended(route($user->homeRoute()));
    }

    public function logout(Request $request)
    {
        AuditService::log('auth.logout', $this->user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
