<?php
/**
 * Langkah 23: "Ubah pesanan" dan "Pisah bill" terbuka DI DALAM panel kanan (bukan layar penuh).
 * Aman diulang. Semua atau tidak sama sekali. Hasil benar: TERPASANG atau SUDAH.
 */
$root = dirname(__DIR__);
$paths = [
    'show'  => $root . '/resources/views/orders/show.blade.php',
    'edit'  => $root . '/resources/views/orders/edit.blade.php',
    'split' => $root . '/resources/views/orders/split.blade.php',
    'ctrl'  => $root . '/app/Http/Controllers/OrderController.php',
];
$src = $crlf = [];
foreach ($paths as $k => $p) {
    if (! is_file($p)) { echo "pasang-panel: GAGAL ($p tidak ada)\n"; exit(1); }
    $raw = file_get_contents($p);
    $crlf[$k] = strpos($raw, "\r\n") !== false;
    $src[$k] = str_replace("\r\n", "\n", $raw);
}
if (strpos($src['ctrl'], 'di_panel') !== false) { echo "pasang-panel: SUDAH\n"; exit(0); }

$gagal = [];
$ganti = function (string $k, string $cari, string $baru, string $nama) use (&$src, &$gagal) {
    if (substr_count($src[$k], $cari) !== 1) { $gagal[] = $nama; return; }
    $src[$k] = str_replace($cari, $baru, $src[$k]);
};

foreach (['edit', 'split'] as $r) {
    $ganti('show', "route('orders.$r', \$order) }}\" target=\"_top\"", "route('orders.$r', \$order) }}\"", "tombol $r");
    $ganti($r, "@section('content')\n",
        "@section('content')\n<script>if (window.top !== window.self) { document.documentElement.classList.add('ovi-embed'); }</script>\n",
        "halaman $r");
}

// Tautan ke Kasir tetap membuka layar penuh
$ganti('edit', "href=\"{{ route('pos') }}\"", "href=\"{{ route('pos') }}\" target=\"_top\"", 'tautan kasir');

// Sesudah pisah bill di dalam panel: tetap di panel (detail bill asal)
$ganti('split', "action=\"{{ route('orders.split.store', \$order) }}\" x-on:submit=\"busy = true\">\n",
    "action=\"{{ route('orders.split.store', \$order) }}\" x-on:submit=\"busy = true\">\n"
    . "        <input type=\"hidden\" name=\"di_panel\" id=\"di-panel\" value=\"0\">\n"
    . "        <script>if (window.top !== window.self) { document.getElementById('di-panel').value = '1'; }</script>\n",
    'formulir pisah');

$ganti('ctrl', "        return redirect()->route('orders', ['pay' => 'unpaid'])\n",
    "        if (\$request->boolean('di_panel')) {\n"
    . "            return redirect()->route('orders.show', \$o)\n"
    . "                ->with('success', 'Bill dipisah. Bill baru: ' . \$new->order_number . '. Keduanya belum dibayar.');\n"
    . "        }\n\n"
    . "        return redirect()->route('orders', ['pay' => 'unpaid'])\n",
    'pengalihan pisah');

if ($gagal) {
    echo 'pasang-panel: GAGAL, tidak ada berkas diubah (' . implode(', ', $gagal) . ")\n";
    exit(1);
}
foreach ($paths as $k => $p) {
    file_put_contents($p, $crlf[$k] ? str_replace("\n", "\r\n", $src[$k]) : $src[$k]);
}
echo "pasang-panel: TERPASANG\n";
