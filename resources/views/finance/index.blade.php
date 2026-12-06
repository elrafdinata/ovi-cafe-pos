@extends('layouts.app')
@section('title', 'Keuangan — OVI CAFE POS')

@section('content')
@php $rp = fn ($n) => \App\Support\Fmt::rp($n); @endphp

<h2 class="text-xl font-bold mb-1">Keuangan</h2>
<p class="text-xs text-espresso mb-3">Ringkasan bulan {{ now()->translatedFormat('F Y') }} (hanya Owner)</p>

<div class="grid grid-cols-2 gap-3 mb-4">
    <div class="bg-cream rounded-xl p-4">
        <div class="text-xs text-espresso">Penjualan bersih</div>
        <div class="text-lg font-bold text-espresso">{{ $rp($r['net_sales']) }}</div>
    </div>
    <div class="bg-cream rounded-xl p-4">
        <div class="text-xs text-espresso">Laba kotor</div>
        <div class="text-lg font-bold text-espresso">{{ $rp($r['gross']) }}</div>
    </div>
    <div class="bg-cream rounded-xl p-4">
        <div class="text-xs text-espresso">Biaya operasional</div>
        <div class="text-lg font-bold text-espresso">{{ $rp($r['opex']) }}</div>
    </div>
    <div class="rounded-xl p-4 {{ $r['net_profit'] < 0 ? 'bg-red-100' : 'bg-green-100' }}">
        <div class="text-xs text-espresso">Laba bersih</div>
        <div class="text-lg font-bold {{ $r['net_profit'] < 0 ? 'text-red-700' : 'text-green-800' }}">{{ $rp($r['net_profit']) }}</div>
    </div>
</div>

<div class="space-y-2">
    <a href="{{ route('finance.profit') }}" class="block bg-white border border-cream rounded-xl p-4">
        <div class="font-semibold">📈 Laporan laba rugi</div>
        <div class="text-xs text-espresso">Pilih periode, lihat rincian penjualan, HPP, biaya, dan laba.</div>
    </a>
    <a href="{{ route('finance.expenses') }}" class="block bg-white border border-cream rounded-xl p-4">
        <div class="font-semibold">🧾 Pengeluaran</div>
        <div class="text-xs text-espresso">Catat biaya operasional (sewa, listrik, gaji, dll.).</div>
    </a>
    <a href="{{ route('finance.capital') }}" class="block bg-white border border-cream rounded-xl p-4">
        <div class="font-semibold">🏦 Modal &amp; penarikan Owner</div>
        <div class="text-xs text-espresso">Modal masuk dan uang yang Owner ambil dari usaha.</div>
    </a>
    <a href="{{ route('shifts') }}" class="block bg-white border border-cream rounded-xl p-4">
        <div class="font-semibold">💵 Kas &amp; shift</div>
        <div class="text-xs text-espresso">Buka/tutup shift dan cek selisih kas laci.</div>
    </a>
    <a href="{{ route('purchases', ['status' => 'DEBT']) }}" class="block bg-white border border-cream rounded-xl p-4">
        <div class="font-semibold">🚚 Utang ke supplier</div>
        <div class="text-xs text-espresso">Saat ini: <b>{{ $rp($r['supplier_debt']) }}</b></div>
    </a>
</div>
@endsection
