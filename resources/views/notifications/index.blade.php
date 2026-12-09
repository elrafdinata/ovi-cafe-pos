@extends('layouts.app')
@section('title', 'Pemberitahuan')

@section('content')
<div class="mb-4">
    <h2 class="text-xl font-bold">Pemberitahuan</h2>
    <p class="text-sm text-espresso/70">Hal-hal yang perlu Anda ketahui atau kerjakan.</p>
</div>

@php
    $urgent = collect($notices)->where('level', 'urgent')->values();
    $info   = collect($notices)->where('level', 'info')->values();
    $cls    = fn ($lvl) => $lvl === 'urgent' ? 'bg-red-50 text-red-800 border-red-200' : 'bg-white text-espresso border-cream';
@endphp

@if ($urgent->isEmpty())
    <div class="bg-white border border-cream rounded-2xl p-6 text-center mb-4">
        <div class="mx-auto w-12 h-12 rounded-full bg-green-100 text-green-700 flex items-center justify-center mb-2">{!! \App\Support\Icon::svg('check', 'w-6 h-6') !!}</div>
        <div class="font-semibold">Semua aman</div>
        <div class="text-sm text-espresso/70">Tidak ada pemberitahuan yang perlu ditindaklanjuti.</div>
    </div>
@else
    <section class="space-y-2 mb-4">
        @foreach ($urgent as $n)
            <a href="{{ $n['url'] }}" class="flex items-start gap-3 border rounded-2xl px-4 py-3 {{ $cls($n['level']) }}">
                <span class="mt-0.5">{!! \App\Support\Icon::svg($n['icon'], 'w-5 h-5 shrink-0') !!}</span>
                <span class="flex-1 min-w-0">
                    <span class="block font-semibold text-sm">{{ $n['title'] }}</span>
                    <span class="block text-sm opacity-80">{{ $n['text'] }}</span>
                </span>
                <span class="text-xs font-bold underline shrink-0 mt-1">{{ $n['cta'] }}</span>
            </a>
        @endforeach
    </section>
@endif

@if ($pendingOrders->count())
    <div class="text-sm font-bold mb-2 px-1">Pesanan menunggu konfirmasi</div>
    <section class="space-y-2 mb-4">
        @foreach ($pendingOrders as $o)
            <a href="{{ route('orders.show', $o) }}" class="flex items-center gap-3 bg-white border border-cream rounded-2xl px-4 py-3">
                <span class="flex-1 min-w-0">
                    <span class="block font-bold text-sm">{{ $o->order_number }}</span>
                    <span class="block text-xs text-espresso/70 truncate">
                        {{ \App\Support\Label::service($o->service_type) }}@if ($o->customer_name) · {{ $o->customer_name }}@endif
                        · {{ $o->created_at->diffForHumans() }}
                    </span>
                </span>
                <span class="font-bold text-sm shrink-0">Rp {{ number_format($o->total, 0, ',', '.') }}</span>
            </a>
        @endforeach
    </section>
@endif

@if ($info->count())
    <div class="text-sm font-bold mb-2 px-1">Info</div>
    <section class="space-y-2">
        @foreach ($info as $n)
            <a href="{{ $n['url'] }}" class="flex items-start gap-3 border rounded-2xl px-4 py-3 {{ $cls($n['level']) }}">
                <span class="mt-0.5 text-caramel">{!! \App\Support\Icon::svg($n['icon'], 'w-5 h-5 shrink-0') !!}</span>
                <span class="flex-1 min-w-0">
                    <span class="block font-semibold text-sm">{{ $n['title'] }}</span>
                    <span class="block text-sm opacity-80">{{ $n['text'] }}</span>
                </span>
                <span class="text-xs font-bold underline shrink-0 mt-1">{{ $n['cta'] }}</span>
            </a>
        @endforeach
    </section>
@endif
@endsection
