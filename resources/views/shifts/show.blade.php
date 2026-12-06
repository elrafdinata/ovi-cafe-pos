@extends('layouts.app')
@section('title', 'Rincian Shift — OVI CAFE POS')

@section('content')
@php
    $rp = fn ($n) => \App\Support\Fmt::rp($n);
    $d  = (int) $shift->difference;
@endphp

<div class="flex items-center justify-between mb-3">
    <a href="{{ route('shifts') }}" class="text-sm text-espresso underline">← Kas &amp; shift</a>
    <span class="text-xs rounded px-2 py-0.5 {{ $shift->isOpen() ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">{{ $shift->isOpen() ? 'Terbuka' : 'Ditutup' }}</span>
</div>

<div class="bg-white border border-cream rounded-xl p-4 mb-3 text-sm space-y-1">
    <div class="font-bold text-base">{{ $shift->opened_at->format('d/m/Y H:i') }} @if ($shift->closed_at) → {{ $shift->closed_at->format('d/m/Y H:i') }} @endif</div>
    <div class="text-espresso">Dibuka oleh {{ $shift->opener?->name ?? '-' }}@if ($shift->closer) · ditutup oleh {{ $shift->closer->name }} @endif</div>
    @if ($shift->notes) <div>Catatan: {{ $shift->notes }}</div> @endif
</div>

<div class="bg-cream rounded-xl p-4 mb-3 text-sm space-y-1">
    <div class="flex justify-between"><span>Kas awal</span><span>{{ $rp($shift->opening_cash) }}</span></div>
    <div class="flex justify-between"><span>Penjualan tunai</span><span>+ {{ $rp($sum['cash_sales']) }}</span></div>
    <div class="flex justify-between"><span>Kas masuk lain</span><span>+ {{ $rp($sum['cash_in']) }}</span></div>
    <div class="flex justify-between"><span>Kas keluar</span><span>− {{ $rp($sum['cash_out']) }}</span></div>
    <div class="flex justify-between font-bold border-t border-white pt-1"><span>Seharusnya di laci</span><span>{{ $rp($sum['expected']) }}</span></div>
    @unless ($shift->isOpen())
        <div class="flex justify-between"><span>Uang di laci (dihitung)</span><span>{{ $rp($shift->counted_cash) }}</span></div>
        <div class="flex justify-between font-bold {{ $d === 0 ? 'text-green-700' : ($d < 0 ? 'text-red-700' : 'text-orange-700') }}">
            <span>Selisih</span><span>{{ $d === 0 ? 'Pas' : ($d < 0 ? 'Kurang ' : 'Lebih ') . $rp(abs($d)) }}</span>
        </div>
    @endunless
</div>

<div class="bg-white border border-cream rounded-xl p-4 mb-3 text-sm space-y-1">
    <div class="font-medium mb-1">Pembayaran selama shift ({{ $sum['orders'] }})</div>
    <div class="flex justify-between"><span>Tunai</span><span>{{ $rp($sum['cash_sales']) }}</span></div>
    <div class="flex justify-between"><span>QRIS</span><span>{{ $rp($sum['qris']) }}</span></div>
    <div class="flex justify-between"><span>Transfer</span><span>{{ $rp($sum['transfer']) }}</span></div>
</div>

<div class="bg-white border border-cream rounded-xl p-4 mb-3">
    <div class="font-medium mb-2 text-sm">Kas masuk / keluar</div>
    @forelse ($shift->movements as $m)
        <div class="flex justify-between gap-3 py-1 text-sm border-b border-cream last:border-0">
            <div class="min-w-0">
                <div class="truncate">{{ $m->note }}</div>
                <div class="text-xs text-espresso">{{ $m->created_at->format('H:i') }}@if ($m->user) · {{ $m->user->name }} @endif</div>
            </div>
            <div class="font-semibold shrink-0 {{ $m->type === 'IN' ? 'text-green-700' : 'text-red-700' }}">
                {{ $m->type === 'IN' ? '+' : '−' }} {{ $rp($m->amount) }}
            </div>
        </div>
    @empty
        <div class="text-xs text-espresso">Tidak ada.</div>
    @endforelse
</div>
@endsection
