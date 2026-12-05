<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ModifierController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PrinterController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\TableController;
use App\Http\Controllers\ProductController;
use App\Http\Middleware\EnsureOwner;
use App\Http\Middleware\EnsurePermission;
use App\Models\Order;
use App\Services\SalesReport;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// ---------- Website pelanggan (publik) ----------
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/menu', [PublicController::class, 'menu'])->name('menu');
Route::get('/t/{token}', [PublicController::class, 'tableLanding'])->where('token', '[A-Za-z0-9]+')->name('table.landing');
Route::post('/order', [PublicController::class, 'order'])->middleware('throttle:10,1')->name('web.order');
Route::match(['get', 'post'], '/track', [PublicController::class, 'track'])->middleware('throttle:30,1')->name('track');
Route::get('/privasi', [PublicController::class, 'privacy'])->name('privacy');

// ---------- Gambar produk (publik; tanpa perlu `storage:link`) ----------
Route::get('/media/products/{file}', function (string $file) {
    $path = 'products/' . basename($file);
    abort_unless(Storage::disk('public')->exists($path), 404);
    return response()->file(Storage::disk('public')->path($path), [
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('file', '[A-Za-z0-9._-]+')->name('media.product');

// ---------- Login ----------
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ---------- Area aplikasi (harus login) ----------
Route::middleware('auth')->prefix('app')->group(function () {

    Route::get('/', function () {
        $sum = SalesReport::summary(now()->startOfDay(), now()->endOfDay());
        $user = auth()->user();

        return view('dashboard', [
            'salesToday'   => $sum['paid_total'],
            'ordersToday'  => $sum['paid_count'] + $sum['unpaid_count'],
            'unpaidToday'  => $sum['unpaid_total'],
            'activeOrders' => Order::whereIn('status', ['PENDING', 'CONFIRMED', 'PREPARING', 'READY'])->count(),
            'pendingCount' => Order::where('status', 'PENDING')->count(),
            'weakPassword' => Hash::check('Owner123!', $user->password) || Hash::check('Kasir123!', $user->password),
        ]);
    })->middleware(EnsurePermission::class . ':dashboard.view')->name('dashboard');

    // ----- Akun saya (semua pengguna): ganti password -----
    Route::get('/account', [AccountController::class, 'edit'])->name('account');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');

    // ----- Pesanan: LIHAT + CETAK -----
    Route::middleware(EnsurePermission::class . ':orders.view')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/print/{doc}', [OrderController::class, 'print'])->name('orders.print');
        Route::post('/orders/{order}/print-log', [OrderController::class, 'printLog'])->name('orders.print.log');
        Route::get('/orders/{order}/escpos/{doc}', [OrderController::class, 'escpos'])->name('orders.escpos');

        // Atur printer di HP (data printer tersimpan di HP; ukuran kertas di server)
        Route::get('/printers', [PrinterController::class, 'index'])->name('printers');
        Route::get('/printers/test/{kind}', [PrinterController::class, 'test'])->name('printers.test');
    });

    // ----- Pesanan: UBAH STATUS / BATAL / LUNAS -----
    Route::middleware(EnsurePermission::class . ':orders.manage')->group(function () {
        Route::post('/orders/{order}/status', [OrderController::class, 'status'])->name('orders.status');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/pay', [OrderController::class, 'pay'])->name('orders.pay');
    });

    // Ukuran kertas (Owner)
    Route::post('/printers/paper', [PrinterController::class, 'paper'])->middleware(EnsureOwner::class)->name('printers.paper');

    // ----- Kasir (POS) -----
    Route::middleware(EnsurePermission::class . ':pos.use')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos');
        Route::post('/pos/orders', [PosController::class, 'store'])->name('pos.orders.store');
    });

    // ----- Produk, kategori, topping: LIHAT -----
    Route::middleware(EnsurePermission::class . ':products.view')->group(function () {
        Route::get('/products', [ProductController::class, 'index'])->name('products');
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories');
        Route::get('/modifiers', [ModifierController::class, 'index'])->name('modifiers');
    });

    // ----- Produk, kategori, topping: UBAH -----
    Route::middleware(EnsurePermission::class . ':products.manage')->group(function () {
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::post('/products/{product}/toggle', [ProductController::class, 'toggle'])->name('products.toggle');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::post('/categories/{category}/toggle', [CategoryController::class, 'toggle'])->name('categories.toggle');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::post('/modifiers', [ModifierController::class, 'store'])->name('modifiers.store');
        Route::put('/modifiers/{group}', [ModifierController::class, 'update'])->name('modifiers.update');
        Route::delete('/modifiers/{group}', [ModifierController::class, 'destroy'])->name('modifiers.destroy');
    });

    // ----- Meja -----
    Route::get('/tables', [TableController::class, 'index'])
        ->middleware(EnsurePermission::class . ':tables.view')->name('tables');

    Route::middleware(EnsurePermission::class . ':tables.manage')->group(function () {
        Route::get('/tables/qr', [TableController::class, 'qr'])->name('tables.qr');
        Route::post('/tables', [TableController::class, 'store'])->name('tables.store');
        Route::put('/tables/{table}', [TableController::class, 'update'])->name('tables.update');
        Route::post('/tables/{table}/status', [TableController::class, 'status'])->name('tables.status');
        Route::post('/tables/{table}/toggle', [TableController::class, 'toggle'])->name('tables.toggle');
        Route::delete('/tables/{table}', [TableController::class, 'destroy'])->name('tables.destroy');
    });

    // ----- Laporan penjualan -----
    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware(EnsurePermission::class . ':reports.sales.view')->name('reports');

    // ----- Khusus Owner: pengaturan dan karyawan -----
    Route::middleware(EnsureOwner::class)->group(function () {
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

        Route::get('/staff', [StaffController::class, 'index'])->name('staff');
        Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::get('/staff/{user}/edit', [StaffController::class, 'edit'])->name('staff.edit');
        Route::put('/staff/{user}', [StaffController::class, 'update'])->name('staff.update');
        Route::post('/staff/{user}/toggle', [StaffController::class, 'toggle'])->name('staff.toggle');
    });
});
