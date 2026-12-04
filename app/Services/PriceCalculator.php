<?php

namespace App\Services;

/**
 * Rumus total (SEMUA angka bulat Rupiah):
 *   dasar   = subtotal - diskon
 *   service = dasar x service%
 *   pajak   = (dasar + service) x pajak%
 *   total   = dasar + service + pajak
 * Rumus yang sama dipakai di tampilan kasir (hanya untuk tampilan; server yang menentukan).
 */
class PriceCalculator
{
    public static function totals(int $subtotal, int $discount, float $servicePct, float $taxPct): array
    {
        $base    = max(0, $subtotal - $discount);
        $service = (int) round($base * $servicePct / 100);
        $tax     = (int) round(($base + $service) * $taxPct / 100);

        return [
            'subtotal'       => $subtotal,
            'discount'       => $discount,
            'service_charge' => $service,
            'tax'            => $tax,
            'total'          => $base + $service + $tax,
        ];
    }
}
