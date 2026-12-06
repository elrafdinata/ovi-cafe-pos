<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_category_id')->constrained('expense_categories');
            $table->unsignedBigInteger('amount');
            $table->date('expense_date');
            $table->string('note')->nullable();
            $table->string('source', 10)->default('OTHER');    // DRAWER = diambil dari kas laci; OTHER = lainnya
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('expense_date');
        });

        Schema::create('cash_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('opened_at');
            $table->unsignedBigInteger('opening_cash')->default(0);
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->bigInteger('expected_cash')->nullable();
            $table->unsignedBigInteger('counted_cash')->nullable();
            $table->bigInteger('difference')->nullable();
            $table->string('status', 10)->default('OPEN');     // OPEN | CLOSED
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_shift_id')->constrained('cash_shifts')->cascadeOnDelete();
            $table->string('type', 10);                        // IN | OUT
            $table->unsignedBigInteger('amount');
            $table->string('note');
            $table->foreignId('expense_id')->nullable()->constrained('expenses')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('capital_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('amount');
            $table->date('entry_date');
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('owner_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('amount');
            $table->date('withdrawal_date');
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Kategori biaya bawaan (Owner bisa menambah/menonaktifkan)
        $now = now();
        foreach (['Sewa tempat', 'Listrik & air', 'Gaji / upah', 'Gas / BBM', 'Kebersihan', 'Pemasaran', 'Perawatan alat', 'Lain-lain'] as $name) {
            DB::table('expense_categories')->insert(['name' => $name, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_withdrawals');
        Schema::dropIfExists('capital_entries');
        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('cash_shifts');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
    }
};
