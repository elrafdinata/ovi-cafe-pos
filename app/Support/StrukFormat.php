<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Format tanggal struk gaya Indonesia, contoh: 07 Des 2026 00:23 */
class StrukFormat
{
    private const BULAN = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public static function waktu(CarbonInterface $d): string
    {
        return $d->format('d') . ' ' . self::BULAN[(int) $d->format('n')] . ' ' . $d->format('Y H:i');
    }
}
