<?php

namespace App\Support;

/** Format angka dan label untuk halaman stok. */
class Fmt
{
    /** 1250.5 → "1.250,5" ; 1000 → "1.000" */
    public static function qty($v): string
    {
        $s = number_format((float) $v, 3, ',', '.');

        return rtrim(rtrim($s, '0'), ',');
    }

    public static function rp($n): string
    {
        return 'Rp ' . number_format((int) round((float) $n), 0, ',', '.');
    }

    /** Biaya per satuan (boleh pecahan kecil), mis. "Rp 85,5". */
    public static function unitCost($v): string
    {
        $s = number_format((float) $v, 2, ',', '.');

        return 'Rp ' . rtrim(rtrim($s, '0'), ',');
    }

    public static function movement(string $t): string
    {
        return [
            'IN_PURCHASE' => 'Pembelian',
            'OUT_SALE'    => 'Penjualan',
            'RETURN_SALE' => 'Pesanan dibatalkan',
            'SPLIT_OUT'   => 'Pisah bill (pindah keluar)',
            'SPLIT_IN'    => 'Pisah bill (pindah masuk)',
            'ADJUST'      => 'Penyesuaian (opname)',
            'WASTE'       => 'Terbuang / rusak',
            'IN_MANUAL'   => 'Tambah manual',
        ][$t] ?? $t;
    }

    public static function purchaseStatus(string $s): string
    {
        return ['ORDERED' => 'Dipesan', 'RECEIVED' => 'Diterima', 'CANCELLED' => 'Dibatalkan'][$s] ?? $s;
    }

    public static function purchaseClass(string $s): string
    {
        return [
            'ORDERED'   => 'bg-yellow-100 text-yellow-800',
            'RECEIVED'  => 'bg-green-100 text-green-800',
            'CANCELLED' => 'bg-red-100 text-red-700',
        ][$s] ?? 'bg-gray-100 text-gray-700';
    }
}
