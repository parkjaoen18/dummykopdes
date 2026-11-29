<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Akun nonaktif langsung dikeluarkan di request berikutnya (design.md 3.3). */
class EnsureUserActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && ! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['code' => 'FORBIDDEN', 'message' => 'Akun dinonaktifkan.'], 403)
                : redirect()->route('login')->withErrors(['username' => 'Akun Anda dinonaktifkan.']);
        }

        return $next($request);
    }
}
