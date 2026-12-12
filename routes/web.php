<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CapitalController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ModifierController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PrinterController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\ReadinessController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\VoucherCheckController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\TableController;
use App\Http\Controllers\ProductController;
use App\Http\Middleware\EnsureOwner;
use App\Http\Middleware\ForcePasswordChange;
use App\Http\Middleware\EnsurePermission;
use App\Models\BackupRecord;
use App\Models\CashShift;
use App\Models\Ingredient;
use App\Models\Order;
use App\Services\SalesReport;
use App\Support\BusinessDay;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// ---------- Website pelanggan (publik) ----------
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/menu', [PublicController::class, 'menu'])->name('menu');
Route::get('/t/{token}', [PublicController::class, 'tableLanding'])->where('token', '[A-Za-z0-9]+')->name('table.landing');
Route::post('/order', [PublicController::class, 'order'])->middleware('throttle:10,1')->name('web.order');
Route::match(['get', 'post'], '/track', [PublicController::class, 'track'])->middleware('throttle:15,1')->name('track');
Route::get('/privasi', [PublicController::class, 'privacy'])->name('privacy');
Route::post('/voucher', [VoucherCheckController::class, 'check'])->middleware('throttle:20,1')->name('web.voucher');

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
Route::middleware(['auth', ForcePasswordChange::class])->prefix('app')->group(function () {

    Route::get('/', function () {
        $bd = BusinessDay::today(); // hari operasional (batas jam di Pengaturan), bukan pukul 00.00
        $sum = SalesReport::summary($bd->copy(), $bd->copy()->endOfDay());
        $weekRows = SalesReport::summary($bd->copy()->subDays(6), $bd->copy()->endOfDay())['by_day']->keyBy('d');
        $user = auth()->user();

        return view('dashboard', [
            'salesToday'   => $sum['paid_total'],
            'ordersToday'  => $sum['paid_count'] + $sum['unpaid_count'],
            'unpaidToday'  => $sum['unpaid_total'],
            'activeOrders' => Order::whereIn('status', ['PENDING', 'CONFIRMED', 'PREPARING', 'READY'])->count(),
            'activeList'   => Order::with('table')->whereIn('status', ['PENDING', 'CONFIRMED', 'PREPARING', 'READY'])->orderByDesc('id')->limit(5)->get(),
            'pendingCount' => Order::where('status', 'PENDING')->count(),
            'shift'        => CashShift::where('status', 'OPEN')->latest('id')->first(),
            'lastBackup'   => $user->isOwner() ? BackupRecord::latest('id')->first() : null,
            'week'         => collect(range(6, 0))->map(function ($i) use ($weekRows, $bd) {
                $d   = $bd->copy()->subDays($i);
                $row = $weekRows->get($d->toDateString());

                return ['label' => $d->translatedFormat('D'), 'date' => $d->format('d/m'), 'total' => (int) ($row->total ?? 0), 'today' => $i === 0];
            })->values(),
            'lowStock'     => Ingredient::where('is_active', true)->where('min_stock', '>', 0)->whereColumn('stock', '<=', 'min_stock')->count(),
            'weakPassword' => Hash::check('Owner123!', $user->password) || Hash::check('Kasir123!', $user->password),
        ]);
    })->middleware(EnsurePermission::class . ':dashboard.view')->name('dashboard');

    // ----- Pemberitahuan (lonceng) -----
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');

    // ----- Akun saya (semua pengguna): ganti password -----
    Route::get('/account', [AccountController::class, 'edit'])->name('account');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::put('/account/email', [AccountController::class, 'updateEmail'])->middleware('throttle:6,1')->name('account.email');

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
        // Langkah 11: ubah isi pesanan (jumlah, hapus, catatan) selama belum dibayar
        Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::post('/orders/{order}/edit', [OrderController::class, 'update'])->name('orders.update');
        // Langkah 12: pisah bill (hanya pesanan belum dibayar)
        Route::get('/orders/{order}/split', [OrderController::class, 'split'])->name('orders.split');
        Route::post('/orders/{order}/split', [OrderController::class, 'splitStore'])->name('orders.split.store');
    });

    // Ukuran kertas (Owner)
    Route::post('/printers/paper', [PrinterController::class, 'paper'])->middleware(EnsureOwner::class)->name('printers.paper');

    // ----- Kasir (POS) -----
    Route::middleware(EnsurePermission::class . ':pos.use')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos');
        Route::post('/pos/orders', [PosController::class, 'store'])->name('pos.orders.store');
        Route::post('/pos/voucher', [VoucherCheckController::class, 'check'])->name('pos.voucher');
        // Langkah 8t: pesanan belum dibayar + tambah item
        Route::get('/pos/unpaid', [PosController::class, 'unpaid'])->name('pos.unpaid');
        Route::post('/pos/products/{product}/sold-out', [PosController::class, 'soldOut'])->name('pos.soldout');
        Route::post('/pos/orders/{order}/append', [PosController::class, 'append'])->name('pos.orders.append');
        // Langkah 8z: satukan beberapa pesanan belum dibayar jadi satu
        Route::post('/pos/orders/merge', [PosController::class, 'merge'])->name('pos.orders.merge');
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

    // ----- Stok bahan dan resep -----
    Route::middleware(EnsurePermission::class . ':inventory.view')->group(function () {
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory');
        Route::get('/inventory/{ingredient}', [InventoryController::class, 'show'])->whereNumber('ingredient')->name('inventory.show');
        Route::get('/products/{product}/recipe', [RecipeController::class, 'show'])->whereNumber('product')->name('products.recipe');
    });

    Route::middleware(EnsurePermission::class . ':inventory.manage')->group(function () {
        Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
        Route::put('/inventory/{ingredient}', [InventoryController::class, 'update'])->name('inventory.update');
        Route::post('/inventory/{ingredient}/toggle', [InventoryController::class, 'toggle'])->name('inventory.toggle');
        Route::post('/inventory/{ingredient}/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');
        Route::put('/products/{product}/recipe', [RecipeController::class, 'update'])->name('products.recipe.update');
    });

    // ----- Supplier dan pembelian -----
    Route::middleware(EnsurePermission::class . ':purchases.manage')->group(function () {
        Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::post('/purchases/{purchase}/receive', [PurchaseController::class, 'receive'])->name('purchases.receive');
        Route::post('/purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])->name('purchases.cancel');
        Route::post('/purchases/{purchase}/pay', [PurchaseController::class, 'pay'])->name('purchases.pay');

        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::post('/suppliers/{supplier}/toggle', [SupplierController::class, 'toggle'])->name('suppliers.toggle');
    });

    Route::middleware(EnsurePermission::class . ':purchases.view')->group(function () {
        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers');
        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases');
        Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->whereNumber('purchase')->name('purchases.show');
    });

    // ----- Shift kasir -----
    Route::middleware(EnsurePermission::class . ':cash_shift.open')->group(function () {
        Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts');
        Route::post('/shifts', [ShiftController::class, 'open'])->name('shifts.open');
        Route::get('/shifts/{shift}', [ShiftController::class, 'show'])->whereNumber('shift')->name('shifts.show');
        Route::post('/shifts/{shift}/movements', [ShiftController::class, 'movement'])->name('shifts.movement');
    });
    Route::post('/shifts/{shift}/close', [ShiftController::class, 'close'])
        ->middleware(EnsurePermission::class . ':cash_shift.close')->name('shifts.close');

    // ----- Laporan penjualan -----
    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware(EnsurePermission::class . ':reports.sales.view')->name('reports');

    // ----- Khusus Owner: keuangan, pengaturan, karyawan -----
    Route::middleware(EnsureOwner::class)->group(function () {
        Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers');
        Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
        Route::put('/vouchers/{voucher}', [VoucherController::class, 'update'])->name('vouchers.update');
        Route::post('/vouchers/{voucher}/toggle', [VoucherController::class, 'toggle'])->name('vouchers.toggle');

        Route::get('/audit', [AuditController::class, 'index'])->name('audit');
        Route::get('/readiness', [ReadinessController::class, 'index'])->name('readiness');

        Route::get('/backup', [BackupController::class, 'index'])->name('backup');
        Route::post('/backup/download', [BackupController::class, 'download'])->name('backup.download');

        Route::get('/finance', [FinanceController::class, 'index'])->name('finance');
        Route::get('/finance/profit', [FinanceController::class, 'profit'])->name('finance.profit');

        Route::get('/finance/expenses', [ExpenseController::class, 'index'])->name('finance.expenses');
        Route::post('/finance/expenses', [ExpenseController::class, 'store'])->name('finance.expenses.store');
        Route::delete('/finance/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('finance.expenses.destroy');
        Route::post('/finance/expense-categories', [ExpenseController::class, 'storeCategory'])->name('finance.categories.store');
        Route::post('/finance/expense-categories/{category}/toggle', [ExpenseController::class, 'toggleCategory'])->name('finance.categories.toggle');

        Route::get('/finance/capital', [CapitalController::class, 'index'])->name('finance.capital');
        Route::post('/finance/capital', [CapitalController::class, 'storeCapital'])->name('finance.capital.store');
        Route::delete('/finance/capital/{entry}', [CapitalController::class, 'destroyCapital'])->name('finance.capital.destroy');
        Route::post('/finance/withdrawals', [CapitalController::class, 'storeWithdrawal'])->name('finance.withdrawals.store');
        Route::delete('/finance/withdrawals/{withdrawal}', [CapitalController::class, 'destroyWithdrawal'])->name('finance.withdrawals.destroy');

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
