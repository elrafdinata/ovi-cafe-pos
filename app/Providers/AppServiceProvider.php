<?php

namespace App\Providers;

use App\Http\Controllers\BackupController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;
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

        // Unduhan backup database (Owner). Dijaga tanda tangan URL (berlaku 10 menit) + pemilik tautan harus Owner aktif.
        Route::middleware(['web', 'signed'])
            ->get('/app/reports/unduh/backup', [BackupController::class, 'file'])
            ->name('backup.file');
    }
}
