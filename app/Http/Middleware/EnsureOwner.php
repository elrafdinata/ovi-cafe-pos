<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Halaman khusus Owner (pengaturan, karyawan, keuangan, dll). */
class EnsureOwner
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['email' => 'Akun tidak aktif atau sesi berakhir.']);
        }

        if (! $user->isOwner()) {
            abort(403, 'Halaman ini hanya untuk Owner.');
        }

        return $next($request);
    }
}
