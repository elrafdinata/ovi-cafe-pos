<?php

namespace App\Providers;

use App\Http\Controllers\BackupController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\ReportController;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Header keamanan untuk semua halaman web.
        $this->app->make(Router::class)->pushMiddlewareToGroup('web', SecurityHeaders::class);

        // Di server produksi semua tautan yang dibuat aplikasi memakai https.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Unduhan laporan (Excel/PDF). Tidak butuh login karena dijaga tanda tangan URL
        // (tautan dibuat hanya di halaman Laporan dan berlaku 15 menit).
        // Catatan hosting: bila memakai "php artisan route:cache", pindahkan rute ini ke routes/web.php.
        Route::middleware(['web', 'signed'])
            ->get('/app/reports/unduh/{format}', [ReportController::class, 'download'])
            ->whereIn('format', ['xlsx', 'pdf'])
            ->name('reports.download');

        // Unduhan laba rugi (Owner). Path memuat "/reports/unduh/" agar APK membukanya di peramban HP.
        Route::middleware(['web', 'signed'])
            ->get('/app/reports/unduh/laba-rugi/{format}', [FinanceController::class, 'download'])
            ->whereIn('format', ['xlsx', 'pdf'])
            ->name('finance.profit.download');

        // Unduhan backup database (Owner). Dijaga tanda tangan URL (berlaku 3 menit) + pemilik tautan harus Owner aktif.
        Route::middleware(['web', 'signed'])
            ->get('/app/reports/unduh/backup', [BackupController::class, 'file'])
            ->name('backup.file');
    }
}
