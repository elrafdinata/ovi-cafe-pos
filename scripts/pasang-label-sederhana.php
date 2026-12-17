<?php
// Langkah 26: tampilan cetak label (browser) disederhanakan seperti foto stiker contoh Owner.
// Mengubah resources/views/orders/print.blade.php. Aman diulang. Selalu exit 0.
// Jalankan dari folder proyek:  php scripts/pasang-label-sederhana.php

$file = __DIR__ . '/../resources/views/orders/print.blade.php';
if (! is_file($file)) { echo "GAGAL: orders/print.blade.php tidak ditemukan\n"; exit(0); }
$src = file_get_contents($file);
if (strpos($src, 'l26-head') !== false) { echo "SUDAH\n"; exit(0); }

// 1) cari blok @if ($doc === 'label') ... @endif (seimbang)
if (! preg_match('/@if\s*\(\s*\$doc\s*===\s*\'label\'\s*\)/', $src, $m, PREG_OFFSET_CAPTURE)) {
    echo "GAGAL: blok label tidak ditemukan (kirim resources/views/orders/print.blade.php)\n"; exit(0);
}
$start = $m[0][1];
$depth = 0; $end = null;
preg_match_all('/@if\b|@endif\b/', $src, $tk, PREG_OFFSET_CAPTURE);
foreach ($tk[0] as $t) {
    if ($t[1] < $start) { continue; }
    $depth += ($t[0] === '@if') ? 1 : -1;
    if ($depth === 0) { $end = $t[1] + strlen('@endif'); break; }
}
if ($end === null) { echo "GAGAL: @endif blok label tidak seimbang\n"; exit(0); }

$blok = <<<'BLADE'
@if ($doc === 'label')
        {{-- Langkah 26: label sederhana (tanpa logo), mengikuti foto stiker contoh Owner --}}
        @forelse ($labels as $u)
            @php
                $vals = [];
                foreach (($u['rows'] ?? []) as $r) {
                    if (trim((string) ($r[1] ?? '')) !== '') { $vals[] = (string) $r[1]; }
                }
                $when  = $u['tgl'] ?? ($u['datetime'] ?? $u['time']);
                $where = ($u['table'] ?? '') !== '' ? 'Meja ' . $u['table'] : '';
            @endphp
            <div class="paper l26 {{ $loop->last ? '' : 'pb' }}">
                <div class="l26-head"><b>{{ $u['short'] }}</b>@if ($u['total'] > 1)<span>{{ $u['idx'] }}/{{ $u['total'] }}</span>@endif</div>
                <div class="l26-item">{{ $u['item'] }}</div>
                @if ($vals) <div class="l26-vals">{{ implode(', ', $vals) }}</div> @endif
                <div class="l26-sep"></div>
                @if (($u['customer'] ?? '') !== '') <div class="l26-cust">{{ $u['customer'] }}</div> @endif
                <div class="l26-foot"><span>{{ $when }}</span>@if ($where !== '')<span>{{ $where }}</span>@endif</div>
            </div>
        @empty
            <div class="paper"><div class="c b">Tidak ada minuman yang perlu label.</div>
            <div class="c">Centang “Cetak label stiker” pada kategori minuman di halaman Kategori (menu Produk &gt; Kategori).</div></div>
        @endforelse
    @endif
BLADE;

$css = <<<'CSS'
        /* Label sederhana (Langkah 26) */
        .l26 { font-family: Arial, Helvetica, sans-serif; padding: 2.5mm; line-height: 1.25; }
        .l26-head { display: flex; justify-content: space-between; align-items: baseline; }
        .l26-head b { font-size: 32px; font-weight: 800; }
        .l26-head span { font-size: 13px; }
        .l26-item { font-size: 19px; font-weight: 700; word-break: break-word; }
        .l26-vals { font-size: 13px; word-break: break-word; }
        .l26-sep { border-top: 1px solid #000; margin: 2mm 0 1.5mm; }
        .l26-cust { font-size: 18px; font-weight: 800; text-transform: uppercase; word-break: break-word; }
        .l26-foot { display: flex; justify-content: space-between; gap: 6px; font-size: 11px; }

CSS;

$new = substr($src, 0, $start) . $blok . substr($src, $end);
$p = strpos($new, '</style>');
if ($p === false) { echo "GAGAL: </style> tidak ditemukan\n"; exit(0); }
$new = substr($new, 0, $p) . $css . '    ' . substr($new, $p);

copy($file, $file . '.bak26');
file_put_contents($file, $new);
echo "TERPASANG\n";
exit(0);
