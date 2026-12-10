<?php

namespace App\Services;

use App\Models\BackupRecord;
use App\Models\DiningTable;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Daftar periksa kesiapan sebelum dipakai berjualan sungguhan.
 * level: ok | warn | fail
 */
class ReadinessService
{
    public static function checks(): array
    {
        $rows = [];
        $add = function (string $title, string $level, string $detail, ?string $url = null, ?string $linkText = null) use (&$rows) {
            $rows[] = compact('title', 'level', 'detail', 'url', 'linkText');
        };

        $production = app()->environment('production');

        // 1. Password bawaan
        $weak = User::where('is_active', true)->get()
            ->filter(fn ($u) => Hash::check('Owner123!', $u->password) || Hash::check('Kasir123!', $u->password));
        if ($weak->isEmpty()) {
            $add('Password bawaan sudah diganti', 'ok', 'Tidak ada akun aktif yang memakai password bawaan.');
        } else {
            $add('Password bawaan masih dipakai', 'fail',
                'Akun: ' . $weak->pluck('email')->implode(', ') . '. Ganti sekarang (Owner lewat tombol "Akun"; karyawan lewat menu Karyawan).',
                route('account'), 'Ganti password');
        }

        // 1b. Keamanan server (dibaca dari konfigurasi .env)
        $debug = (bool) config('app.debug');
        $add('Mode debug (APP_DEBUG)', $debug ? ($production ? 'fail' : 'warn') : 'ok',
            $debug ? 'APP_DEBUG masih true. Di server publik WAJIB false (kalau tidak, pesan error menampilkan isi konfigurasi/kata sandi).' : 'APP_DEBUG false (aman).');
        $https = str_starts_with((string) config('app.url'), 'https://');
        $add('Alamat situs memakai HTTPS', $https ? 'ok' : ($production ? 'fail' : 'warn'),
            $https ? 'APP_URL memakai https://.' : 'APP_URL belum https://. Pasang SSL di hosting lalu isi APP_URL=https://domain-anda. (Di komputer sendiri/LAN, http:// tidak masalah.)');
        $secureCookie = (bool) config('session.secure');
        $add('Cookie sesi hanya lewat HTTPS', $secureCookie ? 'ok' : ($production ? 'fail' : 'warn'),
            $secureCookie ? 'SESSION_SECURE_COOKIE=true.' : 'Tambahkan SESSION_SECURE_COOKIE=true di .env setelah HTTPS aktif (di komputer lokal tanpa HTTPS biarkan kosong).');
        $add('Lingkungan aplikasi (APP_ENV)', $production ? 'ok' : 'warn',
            $production ? 'APP_ENV=production.' : 'APP_ENV bukan production (' . app()->environment() . '). Di server publik harus production.');

        // 2. Akun contoh
        $sample = User::where('is_active', true)->where('email', 'like', '%@ovicafe.local')->get();
        if ($sample->isEmpty()) {
            $add('Tidak ada akun contoh aktif', 'ok', 'Semua akun aktif memakai email asli.');
        } else {
            $add('Masih ada akun contoh aktif', 'warn',
                $sample->pluck('email')->implode(', ') . '. Buat akun karyawan asli lalu nonaktifkan akun contoh. (Akun Owner contoh sebaiknya diganti emailnya lewat perintah terminal atau dibuat ulang.)',
                route('staff'), 'Kelola karyawan');
        }

        // 3. Data toko
        $labels = [
            'store_name' => 'Nama toko', 'store_address' => 'Alamat', 'store_phone' => 'Telepon',
            'opening_hours' => 'Jam buka', 'qris_note' => 'Catatan QRIS', 'transfer_note' => 'Catatan transfer',
        ];
        $missing = [];
        foreach ($labels as $key => $label) {
            $v = (string) Setting::get($key, '');
            if ($v === '' || str_contains($v, 'TBD_OWNER')) {
                $missing[] = $label;
            }
        }
        if (! $missing) {
            $add('Data toko sudah diisi', 'ok', 'Nama, alamat, telepon, jam buka, dan catatan pembayaran sudah terisi.');
        } else {
            $add('Data toko belum lengkap', 'warn', 'Belum diisi: ' . implode(', ', $missing) . '.', route('settings'), 'Buka Pengaturan');
        }

        // 4. Pajak dan service
        $tax = (float) Setting::get('tax_percent', 0);
        $svc = (float) Setting::get('service_percent', 0);
        $add('Pajak dan service charge', $tax == 0 && $svc == 0 ? 'warn' : 'ok',
            'Pajak ' . rtrim(rtrim(number_format($tax, 2, ',', ''), '0'), ',') . '%, service ' . rtrim(rtrim(number_format($svc, 2, ',', ''), '0'), ',')
            . '%. ' . ($tax == 0 && $svc == 0 ? 'Keduanya 0 — pastikan memang sesuai kebijakan kafe.' : 'Pastikan sesuai kebijakan kafe.'),
            route('settings'), 'Buka Pengaturan');

        // 5. Produk contoh
        $dummy = Product::where('name', 'like', '%[DUMMY]%')->count();
        if ($dummy === 0) {
            $add('Tidak ada produk contoh', 'ok', 'Daftar produk sudah memakai menu asli.');
        } else {
            $add('Masih ada produk contoh', 'warn', $dummy . ' produk bertanda [DUMMY]. Ganti dengan menu dan harga asli (ubah nama/harga, atau nonaktifkan).',
                route('products'), 'Buka Produk');
        }

        // 6. Meja
        $tables = DiningTable::where('is_active', true)->count();
        $add('Meja', $tables > 0 ? 'ok' : 'warn',
            $tables > 0 ? $tables . ' meja aktif. Pastikan jumlah dan namanya sesuai kafe.' : 'Belum ada meja aktif (abaikan jika tidak memakai sistem meja).',
            route('tables'), 'Buka Meja');

        // 7. Resep (hanya bila stok dipakai)
        if (Ingredient::count() > 0) {
            $noRecipe = Product::where('is_active', true)->doesntHave('recipeItems')->count();
            $add('Resep produk', $noRecipe === 0 ? 'ok' : 'warn',
                $noRecipe === 0 ? 'Semua produk aktif sudah punya resep.' : $noRecipe . ' produk aktif belum punya resep (stok tidak berkurang dan HPP-nya 0, sehingga laba tampak lebih besar).',
                route('products'), 'Buka Produk');
        }

        // 8. Karyawan
        $staff = User::where('role', 'EMPLOYEE')->where('is_active', true)->count();
        $add('Akun karyawan', $staff > 0 ? 'ok' : 'warn',
            $staff > 0 ? $staff . ' karyawan aktif. Periksa izin akses tiap orang.' : 'Belum ada karyawan aktif (abaikan jika Owner sendiri yang memakai kasir).',
            route('staff'), 'Kelola karyawan');

        // 9. Backup
        $last = BackupRecord::latest('id')->first();
        if ($last && $last->created_at->gte(now()->subDays(7))) {
            $add('Backup database', 'ok', 'Backup terakhir ' . $last->created_at->diffForHumans() . '.', route('backup'), 'Buka Backup');
        } else {
            $add('Backup database', 'warn', $last ? 'Backup terakhir sudah lebih dari 7 hari lalu.' : 'Belum pernah backup.', route('backup'), 'Buat backup');
        }

        // 10. Data uji
        $orders = Order::count();
        $add('Data pesanan uji', $orders === 0 ? 'ok' : 'warn',
            $orders === 0 ? 'Database transaksi bersih.' : $orders . ' pesanan tercatat. Jika semuanya hanya percobaan, bersihkan sebelum berjualan: jalankan perintah `php artisan ovi:bersihkan-data-uji` di terminal (lakukan backup dulu).');

        // 11. Printer (tidak bisa dicek dari server)
        $add('Printer struk dan KOT', 'warn',
            'Tidak bisa diperiksa dari server (pilihan printer tersimpan di HP). Di HP kasir: Pesanan → Atur printer → pilih printer → Tes.',
            route('printers'), 'Atur printer');

        // 12. Mode produksi
        $debug = (bool) config('app.debug');
        if ($production) {
            $add('Mode debug dimatikan', $debug ? 'fail' : 'ok', $debug ? 'APP_DEBUG masih true di server produksi. Ubah menjadi false di file .env.' : 'APP_DEBUG = false.');
        } else {
            $add('Mode debug (APP_DEBUG)', 'warn', 'Saat ini mode pengembangan (normal di laptop). Di hosting WAJIB: APP_ENV=production dan APP_DEBUG=false.');
        }

        // 13. HTTPS
        $secure = request()->isSecure();
        if ($secure) {
            $add('Koneksi HTTPS', 'ok', 'Aplikasi diakses lewat HTTPS.');
        } else {
            $add('Koneksi HTTPS', $production ? 'fail' : 'warn', $production
                ? 'Diakses tanpa HTTPS di server produksi. Aktifkan SSL di hosting.'
                : 'Belum HTTPS (normal di laptop). Di hosting wajib HTTPS agar password dan data pelanggan aman.');
        }

        return $rows;
    }
}
