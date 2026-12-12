<?php
/*
 * Memasang tambahan ke tata letak aplikasi (staf), website (pelanggan), dan halaman login:
 *   1. public/js/ovi-picker.js   — pilihan/tanggal bergaya aplikasi (Langkah 7f)
 *   2. public/css/ovi-fast.css   — CSS kelancaran, tanpa blur (Langkah 7g)
 *   3. public/js/ovi-fast.js     — pembaruan senyap menggantikan muat ulang penuh (Langkah 7g)
 *   4. public/css/tw.css         — Tailwind statis menggantikan CDN, HANYA dipakai bila berkasnya ada (Langkah 7g)
 *   5. public/js/ovi-live.js     — pencarian langsung tanpa tombol Cari, hanya layout staf (Langkah 9)
 * Aman dijalankan berulang kali: bagian yang sudah terpasang dilewati ("SUDAH").
 * Cara pakai (dari folder proyek):  php scripts/pasang-picker.php
 */
$root = dirname(__DIR__);

foreach (['public/js/ovi-picker.js', 'public/js/ovi-fast.js', 'public/css/ovi-fast.css', 'public/js/ovi-live.js'] as $f) {
    if (! is_file("$root/$f")) { fwrite(STDERR, "GAGAL: $f tidak ada. Ekstrak ZIP langkah dulu.\n"); exit(1); }
}

$ver = fn (string $rel) => "{{ @filemtime(public_path('$rel')) }}";
$tagPicker = "    <script defer src=\"{{ asset('js/ovi-picker.js') }}?v=" . $ver('js/ovi-picker.js') . "\"></script>\n";
$tagLive = "    <script defer src=\"{{ asset('js/ovi-live.js') }}?v=" . $ver('js/ovi-live.js') . "\"></script>\n";
$tagFastJs = "    <script src=\"{{ asset('js/ovi-fast.js') }}?v=" . $ver('js/ovi-fast.js') . "\"></script>\n";
$tagFastCss = "\n    <link rel=\"stylesheet\" href=\"{{ asset('css/ovi-fast.css') }}?v=" . $ver('css/ovi-fast.css') . "\">";

$files = [
    'resources/views/layouts/app.blade.php'    => ['picker', 'fastjs', 'fastcss', 'tw', 'live'],
    'resources/views/layouts/public.blade.php' => ['picker', 'fastjs', 'fastcss', 'tw'],
    'resources/views/auth/login.blade.php'     => ['tw'],
];

$gagal = 0;
foreach ($files as $f => $langkah) {
    $path = "$root/$f";
    if (! is_file($path)) { echo "LEWAT    $f (berkas tidak ada)\n"; continue; }
    $isi = file_get_contents($path);
    $asli = $isi;
    $lapor = [];

    foreach ($langkah as $k) {
        switch ($k) {
            case 'picker':
                if (strpos($isi, 'ovi-picker.js') !== false) { $lapor[] = 'picker=SUDAH'; break; }
                $pos = strripos($isi, '</body>');
                if ($pos === false) { $lapor[] = 'picker=GAGAL(tanpa </body>)'; $gagal++; break; }
                $isi = substr($isi, 0, $pos) . $tagPicker . substr($isi, $pos);
                $lapor[] = 'picker=TERPASANG';
                break;

            case 'live':
                if (strpos($isi, 'ovi-live.js') !== false) { $lapor[] = 'live=SUDAH'; break; }
                $pos = strripos($isi, '</body>');
                if ($pos === false) { $lapor[] = 'live=GAGAL(tanpa </body>)'; $gagal++; break; }
                $isi = substr($isi, 0, $pos) . $tagLive . substr($isi, $pos);
                $lapor[] = 'live=TERPASANG';
                break;

            case 'fastjs':
                if (strpos($isi, 'ovi-fast.js') !== false) { $lapor[] = 'fastjs=SUDAH'; break; }
                $pos = stripos($isi, '</head>');
                if ($pos === false) { $lapor[] = 'fastjs=GAGAL(tanpa </head>)'; $gagal++; break; }
                $isi = substr($isi, 0, $pos) . $tagFastJs . substr($isi, $pos);
                $lapor[] = 'fastjs=TERPASANG';
                break;

            case 'fastcss':
                if (strpos($isi, 'ovi-fast.css') !== false) { $lapor[] = 'fastcss=SUDAH'; break; }
                $n = 0;
                $isi = preg_replace('~(<link[^>]*css/ovi\.css[^>]*>)~', '$1' . str_replace('$', '\$', $tagFastCss), $isi, 1, $n);
                if (! $n) { $lapor[] = 'fastcss=GAGAL(tautan ovi.css tidak ditemukan)'; $gagal++; break; }
                $lapor[] = 'fastcss=TERPASANG';
                break;

            case 'tw':
                if (strpos($isi, 'css/tw.css') !== false) { $lapor[] = 'tailwind=SUDAH'; break; }
                $pola = '~[ \t]*<script src="https://cdn\.tailwindcss\.com"></script>\s*<script>\s*tailwind\.config\s*=.*?\}\s*</script>~s';
                if (! preg_match($pola, $isi, $m)) { $lapor[] = 'tailwind=LEWAT(blok CDN tidak ditemukan)'; break; }
                $baru = "@if (file_exists(public_path('css/tw.css')))\n"
                      . "    <link rel=\"stylesheet\" href=\"{{ asset('css/tw.css') }}?v={{ filemtime(public_path('css/tw.css')) }}\">\n"
                      . "@else\n" . $m[0] . "\n@endif";
                $isi = str_replace($m[0], $baru, $isi);
                $lapor[] = 'tailwind=TERPASANG';
                break;
        }
    }

    if ($isi !== $asli) { file_put_contents($path, $isi); }
    echo str_pad($isi !== $asli ? 'DIUBAH' : 'TETAP', 8) . " $f  [" . implode(', ', $lapor) . "]\n";
}
exit($gagal ? 1 : 0);
