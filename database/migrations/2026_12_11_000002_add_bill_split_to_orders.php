<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Langkah 9b: tagihan sementara dan pisah bill.
 * Hanya MENAMBAH kolom (aman untuk data lama). Tanpa foreign key agar aman di SQLite maupun MySQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('bill_printed_at')->nullable()->after('completed_at');
            $table->unsignedBigInteger('parent_order_id')->nullable()->after('bill_printed_at')->index();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['parent_order_id']);
            $table->dropColumn(['bill_printed_at', 'parent_order_id']);
        });
    }
};
