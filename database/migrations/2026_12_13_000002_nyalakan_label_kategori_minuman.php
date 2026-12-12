<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Langkah 14b: menyalakan "Cetak label stiker" untuk kategori MINUMAN yang namanya tidak dikenali migration 14a
 * (mis. "Kopi", "Non-Kopi" pada data contoh). Hanya MENYALAKAN, tidak pernah mematikan pilihan Owner.
 * Kategori makanan (Makanan, Snack, Dessert, Roti, Dimsum, ...) tidak disentuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('categories', 'print_label')) {
            return;
        }

        $drink = ['kopi', 'coffee', 'coffe', 'minum', 'drink', 'teh', 'tea', 'jus', 'juice', 'soda', 'latte',
                  'frappe', 'smoothie', 'signature', 'fresh', 'cheese', 'susu', 'milk', 'es '];
        $food  = ['makan', 'food', 'snack', 'dessert', 'roti', 'dimsum', 'nasi', 'mie', 'menyala', 'seleraku'];

        foreach (DB::table('categories')->where('print_label', false)->get(['id', 'name']) as $c) {
            $n = ' ' . mb_strtolower((string) $c->name) . ' ';

            $isFood = false;
            foreach ($food as $w) {
                if (str_contains($n, $w)) {
                    $isFood = true;
                    break;
                }
            }
            if ($isFood) {
                continue;
            }

            foreach ($drink as $w) {
                if (str_contains($n, $w)) {
                    DB::table('categories')->where('id', $c->id)->update(['print_label' => true]);
                    break;
                }
            }
        }
    }

    public function down(): void
    {
        // Tidak ada yang dibatalkan: pilihan label pada kategori tetap.
    }
};
