<?php
/**
 * Langkah 21: memperkecil daftar Pesanan dan memindahkan bilah Satukan ke dalam kotak (>= 1024 px) TANPA menimpa berkasnya.
 * Aman diulang. Hasil benar: TERPASANG atau SUDAH.
 */
$file = dirname(__DIR__) . '/resources/views/orders/index.blade.php';

if (! is_file($file)) {
    echo "pasang-pesanan-21: GAGAL (orders/index.blade.php tidak ditemukan)\n";
    exit(0);
}
$src = file_get_contents($file);
if (strpos($src, 'pesanan-21') !== false) {
    echo "pasang-pesanan-21: SUDAH\n";
    exit(0);
}
$pos = strrpos($src, '@endsection');
if ($pos === false) {
    echo "pasang-pesanan-21: GAGAL (@endsection tidak ditemukan)\n";
    exit(0);
}

$tag = <<<'HTML'
{{-- pesanan-21: daftar lebih kecil, saringan tidak terpotong, bilah Satukan di dalam kotak --}}
<style>
@media (min-width: 1024px) {
    .f13-left h2 { font-size: 1rem; }
    .f13-left [data-live-target="title"] { margin-bottom: .4rem; }
    .f13-left [data-live-target="title"] button { min-height: 32px !important; padding: .25rem .8rem; font-size: .75rem; }

    .f13-left [data-live-target="filters"] > div { flex-wrap: wrap; overflow: visible; gap: .3rem; margin-bottom: .4rem; font-size: .75rem; }
    .f13-left [data-live-target="filters"] a { padding: .3rem .65rem; }

    .f13-left form[data-live] { margin-bottom: .5rem; }
    .f13-left form[data-live] input:not([type=hidden]) { min-height: 36px !important; padding-top: .3rem; padding-bottom: .3rem; font-size: .8125rem; }

    .f13-left [data-live-target="list"] div[style*="grid-template-columns"] { gap: .35rem !important; }
    .f13-left [data-live-target="list"] a.block { padding: .45rem .65rem; line-height: 1.3; }
    .f13-left [data-live-target="list"] a.block .font-bold { font-size: .8125rem; }
    .f13-left [data-live-target="list"] a.block .text-xs { font-size: .6875rem; line-height: 1.35; }
    .f13-left [data-live-target="list"] a.block .mt-1 { margin-top: .1rem; }
    .f13-left [data-live-target="list"] a.block .mt-2 { margin-top: .25rem; }

    /* Bilah Batal/Satukan: menempel di dasar kotak daftar, tidak menutupi menu samping */
    .f13-left > div.fixed.bottom-0 {
        position: sticky;
        bottom: -.75rem;
        left: auto;
        right: auto;
        margin: 0 -.75rem -.75rem;
        padding-left: 0 !important;
    }
    .f13-left > div.fixed.bottom-0 > div { padding: .5rem .65rem !important; }
    .f13-left > div.fixed.bottom-0 button { min-height: 36px !important; padding-top: .35rem; padding-bottom: .35rem; font-size: .8125rem; }
    .f13-left > div[style*="9rem"] { display: none !important; }
}
</style>

HTML;

file_put_contents($file, substr($src, 0, $pos) . $tag . substr($src, $pos));
echo "pasang-pesanan-21: TERPASANG\n";
exit(0);
