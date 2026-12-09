<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Langkah 5: teks "Tentang kafe" untuk beranda website (bisa diubah di Pengaturan). */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('settings')->where('key', 'about_text')->exists()) {
            DB::table('settings')->insert([
                'key'        => 'about_text',
                'value'      => 'Selamat datang di OVI CAFE. Kami menyajikan minuman dan makanan untuk menemani waktu santai Anda. Pesan langsung dari meja lewat QR, atau dari rumah lewat website ini.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
