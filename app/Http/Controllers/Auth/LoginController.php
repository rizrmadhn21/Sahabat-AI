<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $key = Str::lower($credentials['username']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['username' => 'Terlalu banyak percobaan. Coba lagi dalam satu menit.'])->onlyInput('username');
        }

        $user = User::query()->where('username', $credentials['username'])->first();
        $validPassword = $user && Hash::check($credentials['password'], $user->password_hash);
        $eligible = $user
            && $user->account_status === 'ACTIVE'
            && ($user->user_type !== 'STUDENT' || $user->consent_status === 'GRANTED')
            && $user->roles()->exists();

        if (!$validPassword || !$eligible) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['username' => 'Akun atau kata sandi tidak cocok, atau akun belum dapat digunakan.'])->onlyInput('username');
        }

        RateLimiter::clear($key);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
