<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CleanTestData extends Command
{
    protected $signature = 'ovi:bersihkan-data-uji
                            {--reset-stok : Setel juga stok semua bahan menjadi 0}
                            {--yes : Lewati ketik konfirmasi (hanya untuk skrip)}';

    protected $description = 'Hapus SEMUA data transaksi (pesanan, kas, pengeluaran, pembelian, riwayat stok, riwayat perubahan). Produk, bahan, resep, akun, dan pengaturan TETAP.';

    /** Urutan bebas karena pemeriksaan foreign key dimatikan sementara. */
    private const TABLES = [
        'payments', 'order_status_histories', 'order_item_modifiers', 'order_items', 'print_jobs',
        'orders', 'order_number_sequences', 'stock_movements',
        'purchase_payments', 'purchase_order_items', 'purchase_orders',
        'cash_movements', 'cash_shifts', 'expenses', 'capital_entries', 'owner_withdrawals',
        'audit_logs', 'backup_records',
    ];

    public function handle(): int
    {
        $this->newLine();
        $this->warn('PERINGATAN: perintah ini MENGHAPUS PERMANEN data transaksi berikut:');
        $this->newLine();

        $rows = [];
        foreach (self::TABLES as $t) {
            if (Schema::hasTable($t)) {
                $rows[] = [$t, DB::table($t)->count()];
            }
        }
        $this->table(['Tabel', 'Jumlah baris'], $rows);

        $this->line('TETAP AMAN: produk, kategori, topping, meja, bahan (stok TIDAK diubah kecuali --reset-stok), resep, supplier, voucher (pemakaian di-nol-kan), akun, pengaturan.');
        if (app()->environment('production')) {
            $this->error('Anda sedang di lingkungan PRODUKSI (server). Pastikan ini benar-benar yang Anda inginkan.');
        }
        $this->line('Disarankan: buat BACKUP dulu (menu Pengaturan → Backup).');
        $this->newLine();

        if (! $this->option('yes')) {
            $typed = $this->ask('Ketik persis  HAPUS DATA UJI  untuk melanjutkan (selain itu = batal)');
            if (trim((string) $typed) !== 'HAPUS DATA UJI') {
                $this->info('Dibatalkan. Tidak ada data yang diubah.');

                return self::SUCCESS;
            }
        }

        Schema::disableForeignKeyConstraints();
        foreach (self::TABLES as $t) {
            if (Schema::hasTable($t)) {
                DB::table($t)->truncate();
            }
        }
        Schema::enableForeignKeyConstraints();

        if (Schema::hasTable('vouchers')) {
            DB::table('vouchers')->update(['used_count' => 0]);
        }
        DB::table('dining_tables')->update(['status' => 'AVAILABLE']);

        if ($this->option('reset-stok') && Schema::hasTable('ingredients')) {
            DB::table('ingredients')->update(['stock' => 0]);
            $this->line('Stok semua bahan disetel ke 0.');
        } elseif (Schema::hasTable('ingredients')) {
            $this->line('Stok bahan TIDAK diubah. Lakukan opname di menu Stok agar angka sesuai kondisi nyata.');
        }

        if (Schema::hasTable('audit_logs')) {
            AuditLog::create([
                'user_id'     => null,
                'action'      => 'system.cleanup',
                'description' => 'Data transaksi uji dibersihkan lewat perintah terminal.',
            ]);
        }

        $this->newLine();
        $this->info('Selesai. Nomor pesanan akan mulai dari 0001 lagi.');

        return self::SUCCESS;
    }
}
