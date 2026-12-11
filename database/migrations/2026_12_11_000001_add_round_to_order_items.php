<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Langkah 9a (rancangan ala Olsera): bill terbuka dengan ronde pesanan.
 * Hanya MENAMBAH kolom (aman untuk data lama): item lama otomatis ronde 1.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedSmallInteger('round')->default(1)->after('order_id');
            $table->timestamp('sent_at')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['round', 'sent_at']);
        });
    }
};
