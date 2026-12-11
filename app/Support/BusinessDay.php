<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\Carbon;

/**
 * HARI OPERASIONAL (Langkah 8r).
 *
 * Kafe buka siang sampai lewat tengah malam, jadi laporan tidak boleh dipotong pukul 00.00.
 * Satu hari operasional berjalan dari JAM BATAS (bawaan 09.00, diubah di Pengaturan)
 * sampai satu detik sebelum jam batas keesokan harinya.
 *   Contoh: buka Senin 10.00, tutup Selasa 02.00 -> tercatat SENIN.
 *           Transaksi Selasa 09.00 ke atas       -> tercatat SELASA.
 * Pergantian hari murni mengikuti jam (bukan status shift), jadi shift yang lupa ditutup
 * tidak merusak laporan.
 *
 * Yang memakai jam batas: pesanan (created_at) dan pergerakan stok untuk HPP.
 * Yang TIDAK: tabel yang punya kolom tanggal sendiri (pengeluaran, modal, penarikan).
 */
class BusinessDay
{
    public const DEFAULT_START = '09:00';

    /** @return array{0:int,1:int} jam, menit jam batas */
    public static function startParts(): array
    {
        $v = (string) Setting::get('business_day_start', self::DEFAULT_START);
        if (! preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $v, $m)) {
            $v = self::DEFAULT_START;
            preg_match('/^(\d+):(\d+)$/', $v, $m);
        }

        return [(int) $m[1], (int) $m[2]];
    }

    /** Jam batas sebagai teks HH:MM. */
    public static function startLabel(): string
    {
        [$h, $mnt] = self::startParts();

        return sprintf('%02d:%02d', $h, $mnt);
    }

    /** Tanggal hari operasional SEKARANG (pukul 00.00 tanggal itu). */
    public static function today(?Carbon $at = null): Carbon
    {
        return Carbon::parse(self::dateOf($at ?? now()))->startOfDay();
    }

    /** Awal hari operasional yang sedang berjalan (tanggal hari ini operasional + jam batas). */
    public static function currentStart(?Carbon $at = null): Carbon
    {
        [$h, $m] = self::startParts();

        return self::today($at)->setTime($h, $m, 0);
    }

    /** Tanggal operasional (Y-m-d) dari sebuah waktu. */
    public static function dateOf($time): string
    {
        [$h, $m] = self::startParts();

        return Carbon::parse($time)->subHours($h)->subMinutes($m)->toDateString();
    }

    /**
     * Rentang waktu nyata untuk tanggal operasional $fromDate s.d. $toDate (keduanya tanggal, jam diabaikan).
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function window(Carbon $fromDate, Carbon $toDate): array
    {
        [$h, $m] = self::startParts();

        $a = $fromDate->copy()->startOfDay()->setTime($h, $m, 0);
        $b = $toDate->copy()->startOfDay()->addDay()->setTime($h, $m, 0)->subSecond();

        return [$a, $b];
    }
}
