<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Di server produksi, akun yang masuk dengan password bawaan seeder (ditandai saat login)
 * harus mengganti password dulu sebelum membuka halaman lain.
 */
class ForcePasswordChange
{
    public function handle(Request $request, Closure $next)
    {
        if (session('must_change_password') && ! $request->routeIs('account', 'account.update', 'account.email', 'notifications')) {
            return redirect()->route('account')
                ->with('error', 'Demi keamanan, ganti password bawaan dulu sebelum memakai aplikasi.');
        }

        return $next($request);
    }
}
