<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Sejak Langkah 17c daftar menu hanya punya SATU sumber: MenuAsliSeeder (sama dengan database asli di server).
 * Seeder ini dipertahankan agar perintah lama tetap jalan, dan hanya meneruskan ke MenuAsliSeeder.
 *
 * Jalankan:  php artisan db:seed --class=MenuOviSeeder --force
 */
class MenuOviSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MenuAsliSeeder::class);
    }
}
