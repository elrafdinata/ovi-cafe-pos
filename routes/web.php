<?php

use App\Http\Controllers\AuthController;
use App\Http\Middleware\EnsureOwner;
use App\Http\Middleware\EnsurePermission;
use App\Models\Order;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

// ---------- Login ----------
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ---------- Area aplikasi (harus login) ----------
Route::middleware('auth')->prefix('app')->group(function () {

    Route::get('/', function () {
        $today = Order::whereDate('created_at', today())->where('status', '!=', 'CANCELLED');
        return view('dashboard', [
            'salesToday'  => (clone $today)->sum('total'),
            'ordersToday' => (clone $today)->count(),
            'activeOrders'=> Order::whereIn('status', ['PENDING', 'CONFIRMED', 'PREPARING', 'READY'])->count(),
        ]);
    })->middleware(EnsurePermission::class . ':dashboard.view')->name('dashboard');

    // Halaman sementara — akan diganti halaman asli di langkah berikutnya
    $pages = [
        ['pos',      'Kasir',      'S6', 'pos.use'],
        ['orders',   'Pesanan',    'S7', 'orders.view'],
        ['products', 'Produk',     'S5', 'products.view'],
        ['tables',   'Meja',       'S8', 'tables.view'],
        ['reports',  'Laporan',    'S8', 'reports.sales.view'],
        ['settings', 'Pengaturan', 'S8', 'OWNER'],
        ['staff',    'Karyawan',   'S8', 'OWNER'],
    ];

    foreach ($pages as [$name, $title, $step, $perm]) {
        $middleware = $perm === 'OWNER'
            ? EnsureOwner::class
            : EnsurePermission::class . ':' . $perm;

        Route::get('/' . $name, fn () => view('placeholder', ['title' => $title, 'step' => $step]))
            ->middleware($middleware)
            ->name($name);
    }
});
