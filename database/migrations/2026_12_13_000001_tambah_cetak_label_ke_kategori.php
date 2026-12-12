<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Langkah 14a: penanda "Cetak label stiker" pada kategori (produk di kategori ini dicetak satu label per gelas). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('categories', 'print_label')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->boolean('print_label')->default(false)->after('is_active');
            });
        }

        // Kategori minuman bawaan menu OVI CAFE dinyalakan otomatis; Owner bisa mengubahnya di halaman Kategori.
        DB::table('categories')
            ->whereIn(DB::raw('LOWER(name)'), ['coffee', 'non coffee', 'fresh drinks', 'cheese drink', 'signature', 'fresh'])
            ->update(['print_label' => true]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('categories', 'print_label')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->dropColumn('print_label');
            });
        }
    }
};
