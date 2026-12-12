@extends('layouts.app')
@section('title', 'Laporan — OVI CAFE POS')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $methodLabel = ['CASH' => 'Tunai', 'QRIS' => 'QRIS', 'TRANSFER' => 'Transfer'];
    $serviceLabel = ['DINE_IN' => 'Makan di tempat', 'TAKEAWAY' => 'Bawa pulang', 'DELIVERY' => 'Antar'];
    $same = $from->isSameDay($to);
@endphp

<div class="d13-head">
    <div class="min-w-0">
        <h2 class="text-xl font-bold mb-1">Laporan penjualan</h2>
        <p class="text-xs text-espresso/70">Satu hari = pukul {{ $dayStart }} sampai {{ $dayStart }} esok harinya. Penjualan lewat tengah malam masuk ke hari buka.</p>
    </div>
    <div class="d13-export" title="Excel berisi ringkasan, produk, per hari, dan daftar semua pesanan. File tersimpan di folder Unduhan HP.">
        <a href="{{ $xlsxUrl }}" class="d13-btn"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0l-4-4m4 4l4-4M5 21h14"/></svg> Excel</a>
        <a href="{{ $pdfUrl }}" class="d13-btn"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0l-4-4m4 4l4-4M5 21h14"/></svg> PDF</a>
    </div>
</div>

<div class="d13-filter">
    <div class="flex gap-2 overflow-x-auto text-sm">
        @foreach ($quick as $label => [$f, $t])
            <a href="{{ route('reports', ['from' => $f, 'to' => $t]) }}"
               class="px-4 py-2 rounded-full whitespace-nowrap {{ ($from->toDateString() === $f && $to->toDateString() === $t) ? 'bg-espresso text-cream' : 'bg-cream text-espresso' }}">{{ $label }}</a>
        @endforeach
    </div>
    <form method="GET" action="{{ route('reports') }}" class="d13-dates flex gap-2 items-center text-sm">
        <input type="date" name="from" value="{{ $from->toDateString() }}" class="flex-1 min-w-0 rounded-lg border border-cream bg-white px-2 py-2">
        <span>s/d</span>
        <input type="date" name="to" value="{{ $to->toDateString() }}" class="flex-1 min-w-0 rounded-lg border border-cream bg-white px-2 py-2">
        <button class="bg-espresso text-cream px-4 py-2 rounded-lg">Tampilkan</button>
    </form>
</div>

<p class="text-xs text-espresso mb-3">
    Periode: <b>{{ $from->format('d/m/Y') }}{{ $same ? '' : ' – ' . $to->format('d/m/Y') }}</b>.
    Penjualan = pesanan <b>lunas</b> yang tidak dibatalkan, dihitung menurut tanggal pesanan.
    @if ($r['cancelled_count'] > 0) Dibatalkan: <b>{{ $r['cancelled_count'] }} pesanan</b>. @endif
</p>

<div class="d13-kpis">
    <div class="d13-kpi is-main">
        <div class="k-l">Total penjualan (lunas)</div>
        <div class="k-v">{{ $rp($r['paid_total']) }}</div>
    </div>
    <div class="d13-kpi">
        <div class="k-l">Pesanan lunas</div>
        <div class="k-v">{{ $r['paid_count'] }}</div>
    </div>
    <div class="d13-kpi">
        <div class="k-l">Rata-rata per pesanan</div>
        <div class="k-v">{{ $rp($r['average']) }}</div>
    </div>
    <div class="d13-kpi">
        <div class="k-l">Belum dibayar</div>
        <div class="k-v">{{ $rp($r['unpaid_total']) }}</div>
        <div class="k-s">{{ $r['unpaid_count'] }} pesanan</div>
    </div>
</div>

<div class="d13-cols">
<div class="d13-stack">
<div class="bg-white border border-cream rounded-xl p-4 mb-4 text-sm space-y-1">
    <div class="font-medium mb-1">Rincian penjualan lunas</div>
    <div class="flex justify-between"><span>Subtotal</span><span>{{ $rp($r['paid_subtotal']) }}</span></div>
    <div class="flex justify-between"><span>Diskon</span><span>− {{ $rp($r['paid_discount']) }}</span></div>
    <div class="flex justify-between"><span>Service</span><span>{{ $rp($r['paid_service']) }}</span></div>
    <div class="flex justify-between"><span>Pajak</span><span>{{ $rp($r['paid_tax']) }}</span></div>
    <div class="flex justify-between font-bold border-t border-cream pt-1"><span>Total</span><span>{{ $rp($r['paid_total']) }}</span></div>
</div>

<div class="bg-white border border-cream rounded-xl p-4 mb-4 text-sm">
    <div class="font-medium mb-2">Per metode pembayaran</div>
    @php $methodMax = max(1, (int) $r['by_method']->max('total')); @endphp
    @forelse ($r['by_method'] as $m)
        <div class="py-1.5">
            <div class="flex justify-between">
                <span>{{ $methodLabel[$m->method] ?? $m->method }} <span class="text-xs text-espresso">({{ $m->n }}×)</span></span>
                <span class="font-semibold">{{ $rp($m->total) }}</span>
            </div>
            <div class="h-1.5 rounded-full bg-cream mt-1 overflow-hidden"><div class="h-full rounded-full bg-caramel" style="width: {{ round(((int) $m->total / $methodMax) * 100) }}%"></div></div>
        </div>
    @empty
        <div class="text-espresso text-xs">Belum ada pembayaran.</div>
    @endforelse
</div>

<div class="bg-white border border-cream rounded-xl p-4 mb-4 text-sm">
    <div class="font-medium mb-2">Per jenis layanan</div>
    @forelse ($r['by_service'] as $m)
        <div class="flex justify-between py-1">
            <span>{{ $serviceLabel[$m->service_type] ?? $m->service_type }} <span class="text-xs text-espresso">({{ $m->n }}×)</span></span>
            <span class="font-semibold">{{ $rp($m->total) }}</span>
        </div>
    @empty
        <div class="text-espresso text-xs">Belum ada data.</div>
    @endforelse
</div>

</div>

<div class="d13-stack">
<div class="bg-white border border-cream rounded-xl p-4 mb-4 text-sm">
    <div class="font-medium mb-2">Produk terlaris (10 teratas)</div>
    @forelse ($r['top_products'] as $i => $p)
        <div class="flex justify-between py-1 gap-3">
            <span class="min-w-0"><span class="text-espresso">{{ $i + 1 }}.</span> {{ $p->name }}</span>
            <span class="shrink-0 text-right"><b>{{ (int) $p->qty }}</b> terjual<br><span class="text-xs text-espresso">{{ $rp($p->total) }}</span></span>
        </div>
    @empty
        <div class="text-espresso text-xs">Belum ada penjualan.</div>
    @endforelse
</div>
</div>

@if (! $same)
@php
    // ---- Grafik penjualan per hari (Langkah 13e) ----
    $hariNama = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $short = function (int $n): string {
        if ($n >= 1000000) { $v = $n / 1000000; $t = number_format($v, $v < 10 ? 1 : 0, ',', '.'); $u = ' jt'; }
        elseif ($n >= 1000) { $v = $n / 1000; $t = number_format($v, $v < 10 ? 1 : 0, ',', '.'); $u = ' rb'; }
        else { return (string) $n; }
        if (str_contains($t, ',')) { $t = rtrim(rtrim($t, '0'), ','); }
        return $t . $u;
    };

    $perHari = [];
    foreach ($r['by_day'] as $d) {
        $perHari[\Carbon\Carbon::parse($d->d)->toDateString()] = ['n' => (int) $d->n, 'total' => (int) $d->total];
    }
    $days = [];
    $cur = $from->copy()->startOfDay();
    $end = $to->copy()->startOfDay();
    while ($cur->lte($end)) {
        $k = $cur->toDateString();
        $days[] = ['a' => $cur->copy(), 'b' => $cur->copy(), 'n' => $perHari[$k]['n'] ?? 0, 'total' => $perHari[$k]['total'] ?? 0];
        $cur->addDay();
    }
    $weekly = count($days) > 31;
    $bars = [];
    if ($weekly) {
        foreach (array_chunk($days, 7) as $ch) {
            $bars[] = ['a' => $ch[0]['a'], 'b' => end($ch)['b'], 'n' => array_sum(array_column($ch, 'n')), 'total' => array_sum(array_column($ch, 'total'))];
        }
    } else {
        $bars = $days;
    }
    $nBars = count($bars);
    $dayCount = max(1, count($days));
    $maxVal = 0; $topIdx = 0;
    foreach ($bars as $i => $b) { if ($b['total'] > $maxVal) { $maxVal = $b['total']; $topIdx = $i; } }

    // Batas atas sumbu: angka bulat (1, 2, 4, 6, 8 x 10^n) sehingga garis tengahnya juga bulat.
    $niceMax = 1;
    if ($maxVal > 0) {
        $target = $maxVal / 0.85; // batang tertinggi maks. 85% tinggi, sisanya ruang label
        $p = 10 ** (int) floor(log10($target));
        foreach ([1, 2, 4, 6, 8, 10] as $m) { if ($m * $p >= $target) { $niceMax = $m * $p; break; } }
    }
    $every = $weekly ? max(1, (int) ceil($nBars / 8)) : ($nBars <= 14 ? 1 : ($nBars <= 21 ? 2 : 3));
    $showVal = $nBars <= 10;
    $gap = $nBars <= 10 ? '.6rem' : ($nBars <= 21 ? '.3rem' : '2px');
    $rangeText = function (array $b) use ($hariNama, $weekly) {
        if ($weekly) {
            return $b['a']->format('d/m') . ' – ' . $b['b']->format('d/m/Y');
        }
        return $hariNama[$b['a']->dayOfWeek] . ', ' . $b['a']->format('d/m/Y');
    };
@endphp
    <div class="d13-wide lc-card bg-white border border-cream rounded-xl p-4 mb-4 text-sm" x-data="{ sel: null }">
        <div class="font-medium">Penjualan per {{ $weekly ? 'minggu' : 'hari' }}</div>

        @if ($maxVal > 0)
            <div class="lc-sum" aria-live="polite">
                <p x-show="sel === null">
                    Tertinggi <b>{{ $rangeText($bars[$topIdx]) }}</b> ({{ $rp($maxVal) }}). Rata-rata <b>{{ $rp((int) round($r['paid_total'] / $dayCount)) }}</b> per hari.
                </p>
                @foreach ($bars as $i => $b)
                    <p x-show="sel === {{ $i }}" style="display:none">
                        <b>{{ $rangeText($b) }}</b> · {{ $b['n'] }} pesanan · {{ $b['total'] > 0 ? $rp($b['total']) : 'tidak ada penjualan' }}
                    </p>
                @endforeach
            </div>

            <div class="lc-plot" data-many="{{ $nBars > 7 ? 1 : 0 }}" style="--gap: {{ $gap }}" role="group" aria-label="Grafik penjualan per {{ $weekly ? 'minggu' : 'hari' }}">
                <div class="lc-area">
                    <div class="lc-grid is-top"><span>{{ $short($niceMax) }}</span></div>
                    <div class="lc-grid is-mid"><span>{{ $short((int) ($niceMax / 2)) }}</span></div>
                    <div class="lc-grid is-base"><span>0</span></div>
                    <div class="lc-bars">
                        @foreach ($bars as $i => $b)
                            @php $h = $b['total'] > 0 ? max(1.5, round($b['total'] / $niceMax * 100, 1)) : 0; @endphp
                            <button type="button" class="lc-col {{ $i === $topIdx ? 'is-top' : '' }} {{ $b['total'] > 0 ? '' : 'is-zero' }}"
                                    :class="{ 'is-sel': sel === {{ $i }} }"
                                    :aria-pressed="sel === {{ $i }} ? 'true' : 'false'"
                                    x-on:click="sel = (sel === {{ $i }}) ? null : {{ $i }}"
                                    aria-label="{{ $rangeText($b) }}: {{ $b['n'] }} pesanan, {{ $rp($b['total']) }}"
                                    style="--h: {{ $h }}%">
                                @if ($b['total'] > 0 && ($showVal || $i === $topIdx))
                                    <span class="lc-val {{ $i === $topIdx ? 'is-topval' : '' }}">{{ $short($b['total']) }}</span>
                                @endif
                                <span class="lc-bar"></span>
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="lc-x">
                    @foreach ($bars as $i => $b)
                        <div class="lc-xl {{ $i % $every === 0 ? '' : 'is-skip' }}">
                            @if ($weekly)
                                <span>{{ $b['a']->format('d/m') }}</span>
                            @else
                                @if ($nBars <= 14)<small>{{ mb_substr($hariNama[$b['a']->dayOfWeek], 0, 3) }}</small>@endif
                                <span>{{ $b['a']->format('d') }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
            <p class="lc-hint">Ketuk batang untuk melihat rincian. Angka lengkap per hari ada di Excel dan PDF.</p>
        @else
            <div class="d13-empty">Belum ada penjualan pada periode ini.</div>
        @endif
    </div>
@endif
</div>
@endsection
