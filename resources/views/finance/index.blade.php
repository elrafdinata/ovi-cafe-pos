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

@php
    $menu = [
        ['finance.profit',   [],                    'finance', 'Laporan laba rugi',        'Pilih periode, lihat rincian penjualan, HPP, biaya, dan laba.'],
        ['finance.expenses', [],                    'pos',     'Pengeluaran',             'Catat biaya operasional (sewa, listrik, gaji, dll.).'],
        ['finance.capital',  [],                    'cash',    'Modal & penarikan Owner', 'Modal masuk dan uang yang Owner ambil dari usaha.'],
        ['shifts',           [],                    'clock',   'Kas & shift',             'Buka/tutup shift dan cek selisih kas laci.'],
        ['purchases',        ['status' => 'DEBT'],  'stock',   'Utang ke supplier',       null],
    ];
@endphp
<div class="space-y-2">
    @foreach ($menu as [$rt, $prm, $ic, $judul, $ket])
        <a href="{{ route($rt, $prm) }}" class="flex items-center gap-3 bg-white border border-cream rounded-xl p-4">
            <span class="shrink-0 w-10 h-10 rounded-xl bg-cream text-espresso flex items-center justify-center">{!! \App\Support\Icon::svg($ic, 'w-5 h-5') !!}</span>
            <span class="min-w-0 flex-1">
                <span class="block font-semibold">{{ $judul }}</span>
                <span class="block text-xs text-espresso">@if ($ket) {{ $ket }} @else Saat ini: <b>{{ $rp($r['supplier_debt']) }}</b> @endif</span>
            </span>
            <span class="shrink-0 text-espresso/60">{!! \App\Support\Icon::svg('chevron', 'w-5 h-5') !!}</span>
        </a>
    @endforeach
</div>
@endsection
