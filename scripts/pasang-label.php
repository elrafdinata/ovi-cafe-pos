<?php
/**
 * Langkah 14b: memasang tombol "Cetak label minuman" ke jendela sukses Kasir
 * (resources/views/pos/index.blade.php) TANPA menimpa berkas itu.
 * Aman diulang (idempoten). Tidak pernah menggagalkan rantai perintah (selalu exit 0).
 * Hasil yang benar: tertulis TERPASANG (pertama kali) atau SUDAH (bila sudah terpasang).
 */
$file = __DIR__ . '/../resources/views/pos/index.blade.php';

if (! is_file($file)) {
    echo "pasang-label: GAGAL (pos/index.blade.php tidak ditemukan)\n";
    exit(0);
}

$src = file_get_contents($file);

if (strpos($src, 'label-14b') !== false) {
    echo "pasang-label: SUDAH\n";
    exit(0);
}

$button = <<<'BLADE'

            {{-- label-14b: tombol label stiker minuman di jendela sukses --}}
            <a x-bind:href="done ? (cfg.ordersUrl + '/' + done.id + '?label=1' + (done.appended ? '&dari=' + done.first_new_item : '')) : '#'"
               class="block w-full bg-deep text-cream text-center font-semibold rounded-lg py-3 mt-2"
               x-text="done && done.appended ? '🏷 Cetak label tambahan' : '🏷 Cetak label minuman'">🏷 Cetak label minuman</a>
BLADE;

// Titik pasang: tepat sesudah tautan "Cetak struk / KOT" (elemen <a ...>...</a> pertama yang memuat teks itu).
$pattern = '#(<a\b(?:(?!</a>).)*?Cetak struk / KOT</a>)#us';

if (! preg_match($pattern, $src, $m, PREG_OFFSET_CAPTURE)) {
    echo "pasang-label: GAGAL (tautan \"Cetak struk / KOT\" tidak ditemukan; kirim berkas pos/index.blade.php ke Claude)\n";
    exit(0);
}

$end = $m[0][1] + strlen($m[0][0]);
$new = substr($src, 0, $end) . $button . substr($src, $end);

file_put_contents($file, $new);

echo "pasang-label: TERPASANG\n";
exit(0);
