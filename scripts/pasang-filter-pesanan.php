<?php
/**
 * Langkah 25: filter halaman Pesanan dirapikan. Dua baris tombol (7 tombol) menjadi SATU baris
 * 4 tombol: Aktif | Belum bayar (lencana) | Selesai | Dibatalkan.
 * Dibuang: Per tanggal, Semua, Sudah dibayar (pesanan lunas otomatis Selesai sejak Langkah 22).
 * Aman diulang. Semua atau tidak sama sekali. Hasil benar: TERPASANG atau SUDAH.
 */
$root = dirname(__DIR__);
$p = $root . '/resources/views/orders/index.blade.php';
if (! is_file($p)) { echo "pasang-filter: GAGAL ($p tidak ada)\n"; exit(1); }
$raw = file_get_contents($p);
$crlf = strpos($raw, "\r\n") !== false;
$src = str_replace("\r\n", "\n", $raw);
if (strpos($src, 'filter-25') !== false) { echo "pasang-filter: SUDAH\n"; exit(0); }

$awal  = '<div data-live-target="filters">';
$akhir = '<form method="GET" action="{{ route(\'orders\') }}" data-live';
$a = strpos($src, $awal);
$b = $a === false ? false : strpos($src, $akhir, $a);
if ($a === false || $b === false || substr_count($src, $awal) !== 1) {
    echo "pasang-filter: GAGAL, tidak ada berkas diubah (titik pasang tidak cocok)\n"; exit(1);
}
$lama = substr($src, $a, $b - $a);
if (strpos($lama, '$tabs as $key') === false || strpos($lama, '$pays as $key') === false) {
    echo "pasang-filter: GAGAL, tidak ada berkas diubah (isi filter lama tidak dikenali)\n"; exit(1);
}

$baru = <<<'BLADE'
{{-- filter-25 --}}
<style>
.of-bar{display:flex;gap:.4rem;overflow-x:auto;margin-bottom:.75rem;padding:.25rem;background:#F5EBDD;border-radius:9999px;scrollbar-width:none}
.of-bar::-webkit-scrollbar{display:none}
.of-pill{flex:1 1 auto;display:inline-flex;align-items:center;justify-content:center;gap:.35rem;white-space:nowrap;
  padding:.5rem .8rem;border-radius:9999px;font-size:.8125rem;font-weight:600;color:#4B2E20;text-decoration:none;min-height:40px;transition:background .15s,color .15s}
.of-pill.is-on{background:#4B2E20;color:#fff;box-shadow:0 1px 3px rgba(42,24,16,.3)}
.of-badge{min-width:20px;height:20px;padding:0 5px;border-radius:9999px;background:#dc2626;color:#fff;font-size:.72rem;font-weight:700;display:inline-flex;align-items:center;justify-content:center}
</style>
@php
    $of_belum = \App\Models\Order::whereIn('status', \App\Services\OrderWorkflow::ACTIVE)->where('payment_status', 'UNPAID')->count();
    $of_cari  = $q !== '';
    $of_pills = [
        ['Aktif',        route('orders'),                                          ! $of_cari && $tab === 'active' && $pay !== 'unpaid', 0],
        ['Belum bayar',  route('orders', ['tab' => 'active', 'pay' => 'unpaid']),  ! $of_cari && $tab === 'active' && $pay === 'unpaid', $of_belum],
        ['Selesai',      route('orders', ['tab' => 'done', 'date' => $date]),      ! $of_cari && $tab === 'done', 0],
        ['Dibatalkan',   route('orders', ['tab' => 'cancelled', 'date' => $date]), ! $of_cari && $tab === 'cancelled', 0],
    ];
@endphp
<div data-live-target="filters">
<div class="of-bar" role="tablist">
    @foreach ($of_pills as [$of_label, $of_url, $of_on, $of_n])
        <a href="{{ $of_url }}" class="of-pill {{ $of_on ? 'is-on' : '' }}">{{ $of_label }}@if ($of_n > 0)<span class="of-badge">{{ $of_n }}</span>@endif</a>
    @endforeach
</div>
</div>

BLADE;

$src = substr($src, 0, $a) . $baru . substr($src, $b);
file_put_contents($p, $crlf ? str_replace("\n", "\r\n", $src) : $src);
echo "pasang-filter: TERPASANG\n";
