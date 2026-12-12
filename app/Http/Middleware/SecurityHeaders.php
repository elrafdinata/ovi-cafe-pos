<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Header keamanan untuk semua halaman web.
 * Sengaja TIDAK memasang Content-Security-Policy ketat (script/style) karena aplikasi memakai skrip inline dan Alpine;
 * yang dipasang hanya bagian yang aman dan efektif (anti-clickjacking, anti-tebak tipe berkas, dsb).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        // Langkah 15: ukur waktu server dan jumlah query (terlihat di DevTools > Network > Timing > Server Timing).
        $t0 = defined('LARAVEL_START') ? LARAVEL_START : microtime(true);
        $q  = 0;
        $qm = 0.0;
        DB::listen(function ($e) use (&$q, &$qm) { $q++; $qm += $e->time; });

        $response = $next($request);
        $h = $response->headers;
        $h->set('Server-Timing', sprintf('app;dur=%.0f, db;dur=%.0f;desc="%d query"', (microtime(true) - $t0) * 1000, $qm, $q));

        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $h->set('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'");

        // HSTS hanya bila halaman memang dibuka lewat HTTPS (jangan dipasang di http://localhost).
        $https = $request->isSecure() || strtolower((string) $request->header('X-Forwarded-Proto')) === 'https';
        if ($https) {
            $h->set('Strict-Transport-Security', 'max-age=15552000');
        }

        // Halaman internal jangan dimasukkan mesin pencari.
        if ($request->is('app', 'app/*', 'login', 't/*', 'track')) {
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
