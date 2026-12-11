<?php

namespace App\Support;

use App\Models\Setting;

/** Data toko untuk website publik (nama, alamat, jam buka, telepon, tautan WhatsApp, media sosial). */
class Store
{
    /** Media sosial kafe (Langkah 8p). Bisa ditimpa lewat setting `instagram_url` / `tiktok_url` bila nanti berubah. */
    public const INSTAGRAM = 'https://www.instagram.com/ovi_cafe/';
    public const TIKTOK    = 'https://www.tiktok.com/@ovi.cafe';

    /** Daftar media sosial: [['key' => 'instagram', 'label' => 'Instagram', 'handle' => '@ovi_cafe', 'url' => '...'], ...]. */
    public static function social(): array
    {
        $out = [];
        $ig = trim((string) Setting::get('instagram_url', self::INSTAGRAM));
        if ($ig !== '' && preg_match('~instagram\.com/([A-Za-z0-9._]+)~', $ig, $m)) {
            $out[] = ['key' => 'instagram', 'label' => 'Instagram', 'handle' => '@' . $m[1], 'url' => $ig];
        }
        $tt = trim((string) Setting::get('tiktok_url', self::TIKTOK));
        if ($tt !== '' && preg_match('~tiktok\.com/@([A-Za-z0-9._]+)~', $tt, $m)) {
            $out[] = ['key' => 'tiktok', 'label' => 'TikTok', 'handle' => '@' . $m[1], 'url' => $tt];
        }

        return $out;
    }

    public static function info(): array
    {
        $phone  = (string) Setting::get('store_phone', '');
        $digits = preg_replace('/\D/', '', $phone);
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        $address = (string) Setting::get('store_address', '');

        return [
            'name'    => (string) Setting::get('store_name', 'OVI CAFE'),
            'phone'   => $phone,
            'address' => (string) Setting::get('store_address', ''),
            'hours'   => (string) Setting::get('opening_hours', ''),
            'maps'    => ($address !== '' && ! str_contains($address, 'TBD'))
                ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($address)
                : null,
            'wa'      => (strlen($digits) >= 10 && ! str_contains($phone, 'TBD')) ? 'https://wa.me/' . $digits : null,
            'social'  => self::social(),
        ];
    }
}
