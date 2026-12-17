<?php
/**
 * Langkah 19: memasang skrip "cetak tanpa pindah halaman" ke halaman Kasir
 * (resources/views/pos/index.blade.php) TANPA menimpa berkas itu.
 * Aman diulang (idempoten). Tidak pernah menggagalkan rantai perintah (selalu exit 0).
 * Hasil yang benar: tertulis TERPASANG (pertama kali) atau SUDAH (bila sudah terpasang).
 */
$root = dirname(__DIR__);
$file = $root . '/resources/views/pos/index.blade.php';

if (! is_file($root . '/public/js/ovi-kasir-print.js')) {
    echo "pasang-cetak-kasir: GAGAL (public/js/ovi-kasir-print.js tidak ada; ekstrak ZIP langkah dulu)\n";
    exit(0);
}
if (! is_file($file)) {
    echo "pasang-cetak-kasir: GAGAL (pos/index.blade.php tidak ditemukan)\n";
    exit(0);
}

$src = file_get_contents($file);

if (strpos($src, 'ovi-kasir-print') !== false) {
    echo "pasang-cetak-kasir: SUDAH\n";
    exit(0);
}

$tag = "\n{{-- kasir-print-19: cetak struk/KOT/label tanpa pindah halaman --}}\n"
     . "<script src=\"{{ asset('js/ovi-kasir-print.js') }}?v={{ @filemtime(public_path('js/ovi-kasir-print.js')) }}\"></script>\n";

// Titik pasang: tepat sebelum @endsection TERAKHIR (akhir @section('content')).
$pos = strrpos($src, '@endsection');
if ($pos === false) {
    echo "pasang-cetak-kasir: GAGAL (@endsection tidak ditemukan; kirim berkas pos/index.blade.php ke Claude)\n";
    exit(0);
}

file_put_contents($file, substr($src, 0, $pos) . ltrim($tag, "\n") . substr($src, $pos));

echo "pasang-cetak-kasir: TERPASANG\n";
exit(0);
