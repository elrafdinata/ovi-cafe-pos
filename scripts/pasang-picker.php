<?php
/*
 * Memasang berkas public/js/ovi-picker.js ke tata letak aplikasi (staf) dan website (pelanggan).
 * Aman dijalankan berulang kali: bila sudah terpasang, tidak mengubah apa pun.
 * Cara pakai (dari folder proyek):  php scripts/pasang-picker.php
 */
$root  = dirname(__DIR__);
$files = [
    'resources/views/layouts/app.blade.php',
    'resources/views/layouts/public.blade.php',
];
$tag = "    <script defer src=\"{{ asset('js/ovi-picker.js') }}?v={{ @filemtime(public_path('js/ovi-picker.js')) }}\"></script>\n";

if (! is_file($root . '/public/js/ovi-picker.js')) {
    fwrite(STDERR, "GAGAL: public/js/ovi-picker.js tidak ada. Ekstrak ZIP langkah 7f dulu.\n");
    exit(1);
}

$gagal = 0;
foreach ($files as $f) {
    $path = $root . '/' . $f;
    if (! is_file($path)) { echo "LEWAT   $f (berkas tidak ada)\n"; continue; }
    $isi = file_get_contents($path);
    if (strpos($isi, 'ovi-picker.js') !== false) { echo "SUDAH   $f\n"; continue; }
    $pos = strripos($isi, '</body>');
    if ($pos === false) { echo "GAGAL   $f (tidak ada </body>)\n"; $gagal++; continue; }
    file_put_contents($path, substr($isi, 0, $pos) . $tag . substr($isi, $pos));
    echo "TERPASANG $f\n";
}
exit($gagal ? 1 : 0);
