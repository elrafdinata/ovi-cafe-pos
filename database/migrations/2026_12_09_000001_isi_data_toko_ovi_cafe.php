<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Langkah 4: mengisi nama, alamat, dan HP kafe di Pengaturan.
 * Hanya mengisi bila nilainya masih kosong atau masih berisi TBD_OWNER,
 * jadi data yang sudah Anda ubah sendiri TIDAK ditimpa.
 */
return new class extends Migration
{
    public function up(): void
    {
        $isi = [
            'store_name'    => 'OVI CAFE',
            'store_address' => 'Kp. Mampelem, Ds. Matagara, Tigaraksa, Kab. Tangerang, Banten',
            'store_phone'   => '085691403881',
        ];

        foreach ($isi as $key => $nilai) {
            $row = DB::table('settings')->where('key', $key)->first();
            $now = now();

            if (! $row) {
                DB::table('settings')->insert([
                    'key' => $key, 'value' => $nilai, 'created_at' => $now, 'updated_at' => $now,
                ]);
            } elseif (trim((string) $row->value) === '' || str_contains((string) $row->value, 'TBD_OWNER')) {
                DB::table('settings')->where('key', $key)->update(['value' => $nilai, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        // Tidak ada yang dibatalkan: data toko dibiarkan.
    }
};
