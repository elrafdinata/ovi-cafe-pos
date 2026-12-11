@extends('layouts.app')
@section('title', 'Laporan — OVI CAFE POS')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $methodLabel = ['CASH' => 'Tunai', 'QRIS' => 'QRIS', 'TRANSFER' => 'Transfer'];
    $serviceLabel = ['DINE_IN' => 'Makan di tempat', 'TAKEAWAY' => 'Bawa pulang', 'DELIVERY' => 'Antar'];
    $same = $from->isSameDay($to);
@endphp

<h2 class="text-xl font-bold mb-1">Laporan penjualan</h2>
<p class="text-xs text-espresso/70 mb-3">Satu hari = pukul {{ $dayStart }} sampai {{ $dayStart }} esok harinya. Penjualan lewat tengah malam masuk ke hari buka.</p>

<div class="flex gap-2 overflow-x-auto mb-3 text-sm">
    @foreach ($quick as $label => [$f, $t])
        <a href="{{ route('reports', ['from' => $f, 'to' => $t]) }}"
           class="px-4 py-2 rounded-full whitespace-nowrap {{ ($from->toDateString() === $f && $to->toDateString() === $t) ? 'bg-espresso text-cream' : 'bg-cream text-espresso' }}">{{ $label }}</a>
    @endforeach
</div>

<form method="GET" action="{{ route('reports') }}" class="flex gap-2 items-center mb-4 text-sm">
    <input type="date" name="from" value="{{ $from->toDateString() }}" class="flex-1 min-w-0 rounded-lg border border-cream bg-white px-2 py-2">
    <span>s/d</span>
    <input type="date" name="to" value="{{ $to->toDateString() }}" class="flex-1 min-w-0 rounded-lg border border-cream bg-white px-2 py-2">
    <button class="bg-espresso text-cream px-4 py-2 rounded-lg">Tampilkan</button>
</form>

<div class="bg-white border border-cream rounded-2xl p-3 mb-4">
    <div class="text-xs text-espresso mb-2">Unduh laporan periode ini</div>
    <div class="grid grid-cols-2 gap-2">
        <a href="{{ $xlsxUrl }}" class="h-11 flex items-center justify-center gap-2 rounded-xl bg-green-700 text-white text-sm font-semibold">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0l-4-4m4 4l4-4M5 21h14"/></svg>
            Excel (.xlsx)
        </a>
        <a href="{{ $pdfUrl }}" class="h-11 flex items-center justify-center gap-2 rounded-xl bg-red-700 text-white text-sm font-semibold">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0l-4-4m4 4l4-4M5 21h14"/></svg>
            PDF
        </a>
    </div>
    <p class="text-[11px] text-espresso/70 mt-2">Excel berisi ringkasan, produk, per hari, dan daftar semua pesanan. File tersimpan di folder Unduhan HP.</p>
</div>

<p class="text-xs text-espresso mb-3">
    Periode: <b>{{ $from->format('d/m/Y') }}{{ $same ? '' : ' – ' . $to->format('d/m/Y') }}</b>.
    Penjualan = pesanan <b>lunas</b> yang tidak dibatalkan, dihitung menurut tanggal pesanan.
</p>

<div class="grid grid-cols-2 gap-3 mb-4">
    <div class="bg-cream rounded-xl p-4 col-span-2">
        <div class="text-xs text-espresso">Total penjualan (lunas)</div>
        <div class="text-2xl font-bold text-espresso">{{ $rp($r['paid_total']) }}</div>
    </div>
    <div class="bg-cream rounded-xl p-4">
        <div class="text-xs text-espresso">Pesanan lunas</div>
        <div class="text-2xl font-bold text-espresso">{{ $r['paid_count'] }}</div>
    </div>
    <div class="bg-cream rounded-xl p-4">
        <div class="text-xs text-espresso">Rata-rata per pesanan</div>
        <div class="text-lg font-bold text-espresso">{{ $rp($r['average']) }}</div>
    </div>
    <div class="bg-white border border-cream rounded-xl p-4">
        <div class="text-xs text-espresso">Belum dibayar</div>
        <div class="font-bold text-espresso">{{ $rp($r['unpaid_total']) }}</div>
        <div class="text-xs text-espresso">{{ $r['unpaid_count'] }} pesanan</div>
    </div>
    <div class="bg-white border border-cream rounded-xl p-4">
        <div class="text-xs text-espresso">Dibatalkan</div>
        <div class="font-bold text-espresso">{{ $r['cancelled_count'] }} pesanan</div>
    </div>
</div>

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

@if (! $same)
    <div class="bg-white border border-cream rounded-xl p-4 mb-4 text-sm">
        <div class="font-medium mb-2">Per hari</div>
        @php $dayMax = max(1, (int) $r['by_day']->max('total')); @endphp
        @forelse ($r['by_day'] as $d)
            <div class="py-1.5">
                <div class="flex justify-between">
                    <span>{{ \Carbon\Carbon::parse($d->d)->format('d/m/Y') }} <span class="text-xs text-espresso">({{ $d->n }}×)</span></span>
                    <span class="font-semibold">{{ $rp($d->total) }}</span>
                </div>
                <div class="h-1.5 rounded-full bg-cream mt-1 overflow-hidden"><div class="h-full rounded-full bg-caramel" style="width: {{ round(((int) $d->total / $dayMax) * 100) }}%"></div></div>
            </div>
        @empty
            <div class="text-espresso text-xs">Belum ada data.</div>
        @endforelse
    </div>
@endif
@endsection
