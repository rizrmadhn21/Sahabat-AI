<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user || $user->account_status !== 'ACTIVE' || ($user->user_type === 'STUDENT' && $user->consent_status !== 'GRANTED') || !$user->roles()->exists()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['error' => 'Akun tidak aktif atau tidak memiliki persetujuan yang berlaku.'], 401)
                : redirect()->route('login');
        }

        return $next($request);
    }
}
