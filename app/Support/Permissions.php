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
}
