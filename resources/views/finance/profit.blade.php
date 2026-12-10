@extends('layouts.app')
@section('title', 'Laba Rugi — OVI CAFE POS')

@section('content')
@php
    $rp = fn ($n) => \App\Support\Fmt::rp($n);
    $same = $from->isSameDay($to);
    $trend = function (int $cur, int $prev, bool $upGood = true) {
        if ($cur === $prev) { return ['sama', 'text-espresso/70']; }
        $pct = \App\Services\ReportExport::pct($cur, $prev);
        $up = $cur > $prev;
        return [($up ? 'naik' : 'turun') . ($pct === null ? '' : ' ' . abs($pct) . '%'), $up === $upGood ? 'text-green-700' : 'text-red-700'];
    };
    $cmpRows = [
        ['Penjualan bersih', $r['net_sales'], $prev['net_sales'], true],
        ['Laba kotor', $r['gross'], $prev['gross'], true],
        ['Biaya operasional', $r['opex'], $prev['opex'], false],
        ['Laba bersih', $r['net_profit'], $prev['net_profit'], true],
    ];
@endphp

<div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold">Laba rugi</h2>
</div>

<div class="flex gap-2 overflow-x-auto mb-3 text-sm">
    @foreach ($quick as $label => [$f, $t])
        <a href="{{ route('finance.profit', ['from' => $f, 'to' => $t]) }}"
           class="px-4 py-2 rounded-full whitespace-nowrap {{ ($from->toDateString() === $f && $to->toDateString() === $t) ? 'bg-espresso text-cream' : 'bg-cream text-espresso' }}">{{ $label }}</a>
    @endforeach
</div>

<form method="GET" action="{{ route('finance.profit') }}" class="flex gap-2 items-center mb-3 text-sm">
    <input type="date" name="from" value="{{ $from->toDateString() }}" class="flex-1 min-w-0 rounded-lg border border-cream bg-white px-2 py-2">
    <span>s/d</span>
    <input type="date" name="to" value="{{ $to->toDateString() }}" class="flex-1 min-w-0 rounded-lg border border-cream bg-white px-2 py-2">
    <button class="bg-espresso text-cream px-4 py-2 rounded-lg">Tampilkan</button>
</form>

<p class="text-xs text-espresso mb-3">Periode: <b>{{ $from->format('d/m/Y') }}{{ $same ? '' : ' – ' . $to->format('d/m/Y') }}</b></p>

<div class="bg-white border border-cream rounded-2xl p-3 mb-3">
    <div class="text-xs text-espresso mb-2">Unduh laba rugi periode ini</div>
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
</div>

<div class="bg-white border border-cream rounded-xl p-4 mb-3 text-sm space-y-1">
    <div class="font-medium mb-1">Pendapatan</div>
    <div class="flex justify-between"><span>Subtotal penjualan lunas ({{ $r['orders'] }} pesanan)</span><span>{{ $rp($r['subtotal']) }}</span></div>
    <div class="flex justify-between"><span>Diskon</span><span>− {{ $rp($r['discount']) }}</span></div>
    <div class="flex justify-between font-bold border-t border-cream pt-1"><span>Penjualan bersih</span><span>{{ $rp($r['net_sales']) }}</span></div>
    <div class="flex justify-between"><span>HPP (biaya bahan terjual)</span><span>− {{ $rp($r['hpp']) }}</span></div>
    <div class="flex justify-between font-bold border-t border-cream pt-1">
        <span>Laba kotor <span class="text-xs font-normal text-espresso">({{ $r['gross_pct'] }}%)</span></span><span>{{ $rp($r['gross']) }}</span>
    </div>
</div>

<div class="bg-white border border-cream rounded-xl p-4 mb-3 text-sm space-y-1">
    <div class="font-medium mb-1">Biaya operasional</div>
    @forelse ($r['expenses'] as $e)
        <div class="flex justify-between"><span>{{ $e->name }}</span><span>{{ $rp($e->total) }}</span></div>
    @empty
        <div class="text-xs text-espresso">Tidak ada pengeluaran tercatat.</div>
    @endforelse
    @if ($r['waste'] > 0)
        <div class="flex justify-between"><span>Bahan terbuang / rusak</span><span>{{ $rp($r['waste']) }}</span></div>
    @endif
    <div class="flex justify-between font-bold border-t border-cream pt-1"><span>Total biaya operasional</span><span>− {{ $rp($r['opex']) }}</span></div>
</div>

<div class="rounded-xl p-4 mb-4 flex justify-between items-center {{ $r['net_profit'] < 0 ? 'bg-red-100' : 'bg-green-100' }}">
    <span class="font-bold">Laba bersih</span>
    <span class="text-xl font-bold {{ $r['net_profit'] < 0 ? 'text-red-700' : 'text-green-800' }}">{{ $rp($r['net_profit']) }}</span>
</div>

<div class="bg-white border border-cream rounded-xl p-4 mb-3 text-sm">
    <div class="font-medium">Dibanding periode sebelumnya</div>
    <div class="text-xs text-espresso mb-1">{{ $prevFrom->format('d/m/Y') }}{{ $prevFrom->isSameDay($prevTo) ? '' : ' – ' . $prevTo->format('d/m/Y') }} (lama hari sama)</div>
    @foreach ($cmpRows as [$label, $now, $before, $upGood])
        @php [$txt, $cls] = $trend((int) $now, (int) $before, $upGood); @endphp
        <div class="py-2 border-t border-cream">
            <div class="flex justify-between"><span>{{ $label }}</span><b>{{ $rp($now) }}</b></div>
            <div class="flex justify-between text-xs"><span class="text-espresso/70">Sebelumnya {{ $rp($before) }}</span><span class="font-semibold {{ $cls }}">{{ $txt }}</span></div>
        </div>
    @endforeach
</div>

<div class="bg-cream rounded-xl p-4 mb-3 text-sm space-y-1">
    <div class="font-medium mb-1">Catatan (tidak dihitung sebagai pendapatan/biaya)</div>
    <div class="flex justify-between"><span>Pajak terkumpul</span><span>{{ $rp($r['tax']) }}</span></div>
    <div class="flex justify-between"><span>Service charge terkumpul</span><span>{{ $rp($r['service']) }}</span></div>
    <div class="flex justify-between"><span>Pembelian bahan diterima</span><span>{{ $rp($r['purchased']) }}</span></div>
    <div class="flex justify-between"><span>Modal masuk</span><span>{{ $rp($r['capital']) }}</span></div>
    <div class="flex justify-between"><span>Penarikan Owner</span><span>{{ $rp($r['withdrawals']) }}</span></div>
    <div class="flex justify-between"><span>Utang ke supplier (saat ini)</span><span>{{ $rp($r['supplier_debt']) }}</span></div>
</div>

<div class="bg-yellow-100 text-yellow-900 text-xs rounded-lg p-3 space-y-1">
    <div><b>Cara membaca:</b> HPP hanya mencakup produk yang punya <b>resep</b>; produk tanpa resep dianggap tanpa biaya bahan, sehingga laba bisa tampak terlalu besar.</div>
    <div>HPP dihitung dari harga rata-rata bahan saat stok keluar (pesanan dikonfirmasi). Pesanan sebelum fitur stok aktif tidak punya HPP.</div>
    <div>Pembelian bahan tidak dianggap biaya langsung karena sudah terhitung lewat HPP saat bahan dipakai.</div>
</div>
@endsection
