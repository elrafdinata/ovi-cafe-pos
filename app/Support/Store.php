<?php

namespace App\Support;

use App\Models\Setting;

/** Data toko untuk website publik (nama, alamat, jam buka, telepon, tautan WhatsApp). */
class Store
{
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
        ];
    }
}
