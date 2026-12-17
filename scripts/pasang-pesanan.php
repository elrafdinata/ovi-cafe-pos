<?php
/**
 * Langkah 20: merapikan halaman Pesanan di tablet/laptop (>= 1024 px) TANPA menimpa berkasnya.
 * Aman diulang. Hasil benar: TERPASANG atau SUDAH.
 */
$file = dirname(__DIR__) . '/resources/views/orders/index.blade.php';

if (! is_file($file)) {
    echo "pasang-pesanan: GAGAL (orders/index.blade.php tidak ditemukan)\n";
    exit(0);
}
$src = file_get_contents($file);
if (strpos($src, 'pesanan-20') !== false) {
    echo "pasang-pesanan: SUDAH\n";
    exit(0);
}
$pos = strrpos($src, '@endsection');
if ($pos === false) {
    echo "pasang-pesanan: GAGAL (@endsection tidak ditemukan)\n";
    exit(0);
}

$tag = <<<'HTML'
{{-- pesanan-20: daftar jadi kotak setinggi panel detail, tanpa tombol Layar penuh --}}
<style>
@media (min-width: 1024px) {
    .f13-wrap .f13-left {
        box-sizing: border-box;
        height: calc(100vh - var(--topbar-h, 60px) - 3.25rem);
        height: calc(100dvh - var(--topbar-h, 60px) - 3.25rem);
        min-height: 18rem;
        overflow-y: auto;
        overflow-x: hidden;
        overscroll-behavior: contain;
        padding: .75rem;
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 1rem;
        box-shadow: var(--shadow-soft);
        scrollbar-width: thin;
    }
    .f13-right .f13-ph-a a.f13-btn { display: none !important; }
}
</style>
<script>
// Ingat posisi gulir daftar saat halaman diperbarui otomatis
(function () {
    if (window.__pesanan20) return;
    window.__pesanan20 = true;
    var y = 0, el = document.querySelector('.f13-left');
    document.addEventListener('scroll', function (e) {
        if (e.target.classList && e.target.classList.contains('f13-left')) { el = e.target; y = el.scrollTop; }
    }, true);
    new MutationObserver(function () {
        var now = document.querySelector('.f13-left');
        if (now && now !== el) { el = now; el.scrollTop = y; }
    }).observe(document.body, { childList: true, subtree: true });
})();
</script>

HTML;

file_put_contents($file, substr($src, 0, $pos) . $tag . substr($src, $pos));
echo "pasang-pesanan: TERPASANG\n";
exit(0);
