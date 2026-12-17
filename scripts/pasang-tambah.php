<?php
/**
 * Langkah 24: tombol "Tambah pesanan" di detail pesanan. Membuka Kasir dengan pesanan itu
 * sudah terpilih untuk ditambah. Aman diulang. Semua atau tidak sama sekali.
 */
$root = dirname(__DIR__);
$paths = [
    'show' => $root . '/resources/views/orders/show.blade.php',
    'pos'  => $root . '/resources/views/pos/index.blade.php',
];
$src = $crlf = [];
foreach ($paths as $k => $p) {
    if (! is_file($p)) { echo "pasang-tambah: GAGAL ($p tidak ada)\n"; exit(1); }
    $raw = file_get_contents($p);
    $crlf[$k] = strpos($raw, "\r\n") !== false;
    $src[$k] = str_replace("\r\n", "\n", $raw);
}
if (strpos($src['show'], 'tambah-24') !== false) { echo "pasang-tambah: SUDAH\n"; exit(0); }

$cari  = "<a href=\"{{ route('orders.edit', \$order) }}\"";
$akhir = strrpos($src['pos'], '@endsection');
if (substr_count($src['show'], $cari) !== 1 || $akhir === false) {
    echo "pasang-tambah: GAGAL, tidak ada berkas diubah (titik pasang tidak cocok)\n";
    exit(1);
}

$tombol = <<<'HTML'
{{-- tambah-24 --}}
            @if (auth()->user()->can_do('pos.use'))
                <a href="{{ route('pos') }}?tambah={{ $order->id }}" target="_top" class="bg-caramel text-white font-semibold text-sm px-4 py-2 rounded-lg"
                   style="border:2px solid transparent">➕ Tambah pesanan</a>
            @endif

HTML;
$src['show'] = str_replace($cari, $tombol . '            ' . $cari, $src['show']);
$src['show'] = str_replace('<div class="flex items-center justify-end gap-2 mb-2">',
    '<div class="flex items-center justify-end gap-2 mb-2" style="flex-wrap:wrap">', $src['show']);

$skrip = <<<'HTML'
{{-- tambah-24: /app/pos?tambah=ID langsung memilih pesanan yang mau ditambah --}}
<script>
(function () {
    var id = Number(new URLSearchParams(location.search).get('tambah'));
    if (!id) return;
    var coba = 0;
    var tunggu = setInterval(function () {
        var el = document.querySelector('.pos-root');
        if (++coba > 100) { clearInterval(tunggu); return; }
        if (!window.Alpine || !el || !el._x_dataStack) return;
        clearInterval(tunggu);
        setTimeout(function () {
            var d = window.Alpine.$data(el);
            var o = d.unpaid.find(function (x) { return x.id === id; });
            if (o && o.can_add) { d.startAdd(o); }
            else { d.error = 'Pesanan itu tidak bisa ditambah. Buka tombol "Belum dibayar" untuk memilih.'; }
            history.replaceState(null, '', location.pathname);
        }, 50);
    }, 100);
})();
</script>

HTML;
$src['pos'] = substr($src['pos'], 0, $akhir) . $skrip . substr($src['pos'], $akhir);

foreach ($paths as $k => $p) {
    file_put_contents($p, $crlf[$k] ? str_replace("\n", "\r\n", $src[$k]) : $src[$k]);
}
echo "pasang-tambah: TERPASANG\n";
