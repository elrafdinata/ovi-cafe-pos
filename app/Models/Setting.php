<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];

    /** Langkah 15: semua pengaturan dimuat SEKALI per permintaan (sebelumnya satu query per pemanggilan). */
    protected static ?array $memo = null;

    public static function get(string $key, $default = null)
    {
        if (static::$memo === null) {
            try {
                static::$memo = static::query()->pluck('value', 'key')->all();
            } catch (\Throwable $e) {
                return $default;   // tabel belum ada (mis. saat migrate pertama)
            }
        }

        return array_key_exists($key, static::$memo) ? static::$memo[$key] : $default;
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        static::$memo = null;
    }
}
