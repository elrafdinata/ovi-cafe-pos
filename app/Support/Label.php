<?php

namespace App\Support;

/** Teks Indonesia dan warna label untuk status pesanan, pembayaran, dan layanan. */
class Label
{
    public static function status(string $s): string
    {
        return [
            'PENDING'   => 'Menunggu',
            'CONFIRMED' => 'Dikonfirmasi',
            'PREPARING' => 'Diproses',
            'READY'     => 'Siap',
            'COMPLETED' => 'Selesai',
            'CANCELLED' => 'Dibatalkan',
        ][$s] ?? $s;
    }

    public static function statusClass(string $s): string
    {
        return [
            'PENDING'   => 'bg-yellow-100 text-yellow-800',
            'CONFIRMED' => 'bg-blue-100 text-blue-800',
            'PREPARING' => 'bg-orange-100 text-orange-800',
            'READY'     => 'bg-green-100 text-green-800',
            'COMPLETED' => 'bg-gray-200 text-gray-700',
            'CANCELLED' => 'bg-red-100 text-red-700',
        ][$s] ?? 'bg-gray-100 text-gray-700';
    }

    public static function payment(string $s): string
    {
        return [
            'UNPAID'   => 'Belum bayar',
            'PARTIAL'  => 'Dibayar sebagian',
            'PAID'     => 'Lunas',
            'REFUNDED' => 'Dikembalikan',
        ][$s] ?? $s;
    }

    public static function paymentClass(string $s): string
    {
        return [
            'UNPAID'   => 'bg-red-100 text-red-700',
            'PARTIAL'  => 'bg-amber-100 text-amber-800',
            'PAID'     => 'bg-green-100 text-green-800',
            'REFUNDED' => 'bg-gray-200 text-gray-700',
        ][$s] ?? 'bg-gray-100 text-gray-700';
    }

    public static function service(string $s): string
    {
        return [
            'DINE_IN'  => 'Makan di tempat',
            'TAKEAWAY' => 'Bawa pulang',
            'DELIVERY' => 'Antar',
        ][$s] ?? $s;
    }

    public static function method(string $s): string
    {
        return [
            'CASH'     => 'Tunai',
            'QRIS'     => 'QRIS',
            'TRANSFER' => 'Transfer',
        ][$s] ?? $s;
    }

    /** Teks tombol untuk berpindah ke status berikutnya. */
    public static function action(string $to): string
    {
        return [
            'CONFIRMED' => 'Konfirmasi pesanan',
            'PREPARING' => 'Mulai proses',
            'READY'     => 'Tandai siap',
            'COMPLETED' => 'Selesaikan pesanan',
        ][$to] ?? $to;
    }
}
