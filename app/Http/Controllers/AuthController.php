<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak benar.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Batas percobaan per akun + alamat IP (di luar batas per IP di rute): 5 kali gagal, tunggu 1 menit.
        $limitKey = 'login:' . Str::lower($credentials['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($limitKey, 5)) {
            $sec = RateLimiter::availableIn($limitKey);

            return back()
                ->withErrors(['email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$sec} detik."])
                ->onlyInput('email');
        }

        $remember = $request->boolean('remember');

        if (Auth::attempt(array_merge($credentials, ['is_active' => true]), $remember)) {
            RateLimiter::clear($limitKey);
            $request->session()->regenerate();

            // Di server produksi, akun dengan password bawaan wajib menggantinya (lihat ForcePasswordChange).
            if (app()->environment('production')) {
                $pw = Auth::user()->password;
                if (Hash::check('Owner123!', $pw) || Hash::check('Kasir123!', $pw)) {
                    session(['must_change_password' => true]);

                    return redirect()->route('account');
                }
            }

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($limitKey, 60);

        return back()
            ->withErrors(['email' => 'Email atau password salah (atau akun tidak aktif).'])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
