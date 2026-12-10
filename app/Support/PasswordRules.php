<?php

namespace App\Support;

/** Aturan password: minimal 8 karakter, ada huruf dan angka, bukan password yang umum/bawaan. */
class PasswordRules
{
    private const WEAK = [
        'owner123!', 'kasir123!', 'password', 'password1', 'password123', '12345678', '123456789', '1234567890',
        'qwerty123', 'admin123', 'ovicafe123', 'ovicafe1', 'owner123', 'kasir123',
    ];

    public static function rule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            $v = (string) $value;
            if (mb_strlen($v) < 8) {
                $fail('Password minimal 8 karakter.');
            } elseif (! preg_match('/[A-Za-z]/', $v) || ! preg_match('/\d/', $v)) {
                $fail('Password harus berisi huruf dan angka.');
            } elseif (in_array(mb_strtolower($v), self::WEAK, true)) {
                $fail('Password terlalu mudah ditebak. Pilih yang lain.');
            }
        };
    }
}
