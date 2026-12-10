<?php

namespace App\Support;

/** Daftar izin yang bisa diberikan Owner ke karyawan (hanya yang fiturnya sudah ada). */
class Permissions
{
    public static function active(): array
    {
        return [
            'dashboard.view'     => 'Melihat beranda',
            'pos.use'            => 'Memakai kasir',
            'pos.discount'       => 'Memberi diskon di kasir',
            'orders.view'        => 'Melihat pesanan dan mencetak struk/KOT',
            'orders.manage'      => 'Mengubah status, membatalkan, dan melunasi pesanan',
            'tables.view'        => 'Melihat meja',
            'tables.manage'      => 'Mengelola meja dan QR meja',
            'products.view'      => 'Melihat produk',
            'products.manage'    => 'Mengelola produk, kategori, dan topping',
            'inventory.view'     => 'Melihat stok bahan dan resep',
            'inventory.manage'   => 'Mengelola bahan, resep, dan koreksi stok',
            'purchases.view'     => 'Melihat supplier dan pembelian',
            'purchases.manage'   => 'Mengelola supplier, pembelian, dan pembayaran utang',
            'reports.sales.view' => 'Melihat laporan penjualan',
            'cash_shift.open'    => 'Membuka shift, melihat kas, mencatat kas masuk/keluar',
            'cash_shift.close'   => 'Menutup shift kasir',
        ];
    }

    /** Izin awal untuk karyawan baru (kasir biasa). */
    public static function cashierDefault(): array
    {
        return ['dashboard.view', 'pos.use', 'orders.view', 'orders.manage', 'tables.view', 'products.view', 'cash_shift.open', 'cash_shift.close'];
    }

    /** Izin yang selalu aktif untuk semua karyawan (tanpa ini halaman utama tidak bisa dibuka setelah masuk). */
    public static function alwaysOn(): array
    {
        return ['dashboard.view'];
    }

    /** Izin "turunan" -> izin yang wajib ada lebih dulu (mengelola butuh melihat, dst.). */
    public static function requires(): array
    {
        return [
            'pos.discount'     => ['pos.use'],
            'orders.manage'    => ['orders.view'],
            'tables.manage'    => ['tables.view'],
            'products.manage'  => ['products.view'],
            'inventory.manage' => ['inventory.view'],
            'purchases.manage' => ['purchases.view'],
            'cash_shift.close' => ['cash_shift.open'],
        ];
    }

    /** Pengelompokan tampilan form: bagian -> fitur -> daftar kunci izin. */
    public static function groups(): array
    {
        return [
            'Operasional' => [
                ['title' => 'Beranda',      'desc' => 'Halaman utama setelah masuk', 'keys' => ['dashboard.view']],
                ['title' => 'Kasir',        'desc' => 'Membuat pesanan dan menerima bayaran', 'keys' => ['pos.use', 'pos.discount']],
                ['title' => 'Pesanan',      'desc' => 'Pesanan masuk, status, dan struk', 'keys' => ['orders.view', 'orders.manage']],
                ['title' => 'Meja',         'desc' => 'Daftar meja dan QR meja', 'keys' => ['tables.view', 'tables.manage']],
                ['title' => 'Kas dan shift', 'desc' => 'Buka dan tutup shift, kas laci', 'keys' => ['cash_shift.open', 'cash_shift.close']],
            ],
            'Katalog dan stok' => [
                ['title' => 'Produk',       'desc' => 'Menu, kategori, dan topping', 'keys' => ['products.view', 'products.manage']],
                ['title' => 'Stok bahan',   'desc' => 'Bahan, resep, dan koreksi stok', 'keys' => ['inventory.view', 'inventory.manage']],
                ['title' => 'Pembelian',    'desc' => 'Supplier, pembelian, dan utang', 'keys' => ['purchases.view', 'purchases.manage']],
            ],
            'Bisnis' => [
                ['title' => 'Laporan',      'desc' => 'Laporan penjualan', 'keys' => ['reports.sales.view']],
            ],
        ];
    }

    /** Buang izin yang tidak dikenal, tambahkan izin wajib dan izin prasyarat, rapikan urutan. */
    public static function normalize(array $perms): array
    {
        $valid = array_keys(self::active());
        $set   = array_values(array_intersect(array_unique(array_merge($perms, self::alwaysOn())), $valid));

        $changed = true;
        while ($changed) {
            $changed = false;
            foreach (self::requires() as $key => $needs) {
                if (in_array($key, $set, true)) {
                    foreach ($needs as $n) {
                        if (! in_array($n, $set, true)) {
                            $set[] = $n;
                            $changed = true;
                        }
                    }
                }
            }
        }

        // urutan mengikuti daftar resmi
        return array_values(array_intersect($valid, $set));
    }
}
