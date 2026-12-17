<?php
/**
 * Langkah 22: pesanan LUNAS otomatis SELESAI, tombol Mulai proses/Selesaikan dan Cetak keduanya
 * dihapus, tampilan Atur printer/Batal diperbarui. Aman diulang. Hasil benar: TERPASANG atau SUDAH.
 * Semua atau tidak sama sekali: bila satu bagian tidak cocok, tidak ada berkas yang diubah.
 */
$root = dirname(__DIR__);
$paths = [
    'model' => $root . '/app/Models/Order.php',
    'alur'  => $root . '/app/Services/OrderWorkflow.php',
    'view'  => $root . '/resources/views/orders/show.blade.php',
];
$src = $crlf = [];
foreach ($paths as $k => $p) {
    if (! is_file($p)) { echo "pasang-lunas: GAGAL ($p tidak ada)\n"; exit(1); }
    $raw = file_get_contents($p);
    $crlf[$k] = strpos($raw, "\r\n") !== false;
    $src[$k] = str_replace("\r\n", "\n", $raw);
}
if (strpos($src['model'], 'selesaikanOtomatis') !== false) { echo "pasang-lunas: SUDAH\n"; exit(0); }

$gagal = [];
$ganti = function (string $k, string $pola, string $baru, string $nama) use (&$src, &$gagal) {
    $hasil = preg_replace_callback($pola, fn () => $baru, $src[$k], 1, $n);
    if ($hasil === null || $n !== 1) { $gagal[] = $nama; return; }
    $src[$k] = $hasil;
};

// 1. Model: aturan otomatis selesai
if (strpos($src['model'], 'function booted') !== false) {
    $gagal[] = 'model (booted sudah ada)';
} else {
    $kode = <<<'CODE'

    /** Langkah 22: pesanan yang sudah lunas otomatis selesai (setelah transaksi database tuntas). */
    protected static function booted(): void
    {
        static::saved(function (Order $o) {
            if ($o->payment_status === 'PAID' && in_array($o->status, ['CONFIRMED', 'PREPARING', 'READY'], true)) {
                \Illuminate\Support\Facades\DB::afterCommit(fn () => $o->selesaikanOtomatis());
            }
        });
    }

    public function selesaikanOtomatis(): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () {
            $o = static::lockForUpdate()->find($this->id);
            if (! $o || $o->payment_status !== 'PAID' || ! in_array($o->status, ['CONFIRMED', 'PREPARING', 'READY'], true)) {
                return;
            }

            $dari = $o->status;
            $o->status = 'COMPLETED';
            $o->completed_at = now();
            $o->save();

            OrderStatusHistory::create([
                'order_id'    => $o->id,
                'from_status' => $dari,
                'to_status'   => 'COMPLETED',
                'reason'      => 'Otomatis: sudah dibayar',
                'user_id'     => auth()->id(),
            ]);

            $masihAktif = $o->dining_table_id && static::where('dining_table_id', $o->dining_table_id)
                ->whereIn('status', ['PENDING', 'CONFIRMED', 'PREPARING', 'READY'])
                ->exists();
            if ($o->dining_table_id && ! $masihAktif) {
                DiningTable::where('id', $o->dining_table_id)->update(['status' => 'AVAILABLE']);
            }
        });
    }

    /** Pesanan selesai yang dibayar di shift yang masih terbuka tetap boleh dibatalkan (salah input). */
    public function canVoid(): bool
    {
        if ($this->status !== 'COMPLETED' || $this->payment_status !== 'PAID') {
            return false;
        }
        $shift = CashShift::where('status', 'OPEN')->latest('id')->first();
        $bayar = $this->payments()->latest('id')->first();

        return $shift && $bayar && $bayar->created_at >= $shift->opened_at;
    }
CODE;
    $src['model'] = preg_replace_callback('/\n\}\s*$/', fn () => "\n" . $kode . "\n}\n", $src['model'], 1);
}

// 2. Alur: izinkan batal untuk pesanan selesai di shift berjalan
$ganti('alur', '/if \(! in_array\(\$o->status, self::ACTIVE, true\)\) \{(?=\s*throw new OrderException\(\'Pesanan ini tidak dapat dibatalkan)/',
    'if (! in_array($o->status, self::ACTIVE, true) && ! $o->canVoid()) {', 'alur batal');

// 3. Tampilan detail
$ganti('view', '/@if \(count\(\$next\)\)/', "@if (in_array('CONFIRMED', \$next, true))", 'blok status');
$ganti('view', '/@foreach \(\$next as \$to\)/', "@foreach (['CONFIRMED'] as \$to)", 'daftar status');
$ganti('view', '/@if \(\$isActive\)/', '@if ($isActive || $order->canVoid())', 'form batal');
$ganti('view', '/[ \t]*<button type="button" x-on:click="go\(\[\'RECEIPT\',\'KOT\'\], \'both\'\)"[^>]*>Cetak keduanya<\/button>\n/', '', 'cetak keduanya');

$tombol = <<<'HTML'
<div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin-top:.75rem;padding-top:.75rem;border-top:1px solid rgba(75,46,32,.14)">
                    <a href="{{ route('printers') }}" target="_top"
                       style="display:flex;align-items:center;justify-content:center;gap:.45rem;min-height:46px;border-radius:.75rem;background:#F3E9DC;color:#4B2E20;font-weight:700;font-size:.875rem">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></svg>
                        Atur printer
                    </a>
                    <button type="button" x-on:click="dlg = false" class="ovi-plain"
                            style="display:flex;align-items:center;justify-content:center;gap:.45rem;min-height:46px;border-radius:.75rem;border:1.5px solid #4B2E20;background:#fff;color:#4B2E20;font-weight:700;font-size:.875rem">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                        Batal
                    </button>
                </div>
HTML;
$ganti('view', '/<a href="\{\{ route\(\'printers\'\) \}\}"[^\n]*>Atur printer<\/a>\s*<button type="button" x-on:click="dlg = false"[^>]*>Batal<\/button>/', $tombol, 'tombol printer/batal');

if ($gagal) {
    echo 'pasang-lunas: GAGAL, tidak ada berkas diubah (' . implode(', ', $gagal) . ")\n";
    exit(1);
}
foreach ($paths as $k => $p) {
    file_put_contents($p, $crlf[$k] ? str_replace("\n", "\r\n", $src[$k]) : $src[$k]);
}
echo "pasang-lunas: TERPASANG\n";
