@extends('layouts.public')
@section('title', 'Lacak Pesanan — ' . \App\Models\Setting::get('store_name', 'OVI CAFE'))

@section('content')
@php
    $input = 'w-full rounded-lg border border-cream bg-white px-3 py-3';
    $steps = ['PENDING' => 'Menunggu konfirmasi', 'CONFIRMED' => 'Dikonfirmasi', 'PREPARING' => 'Sedang disiapkan', 'READY' => 'Siap', 'COMPLETED' => 'Selesai'];
    $keys = array_keys($steps);
@endphp

<div class="mb-4">
    <h1 class="pub-title">Lacak pesanan</h1>
    <p class="pub-sub">Masukkan kode pesanan dan nomor HP yang Anda pakai saat memesan.</p>
</div>

<form method="POST" action="{{ route('track') }}" class="pub-panel space-y-3 mb-4">
    @csrf
    @if ($errors->any())
        <div class="pub-note pub-note-warn">{{ $errors->first() }}</div>
    @endif
    @if ($error)
        <div class="pub-note pub-note-warn">{{ $error }}</div>
    @endif
    <div>
        <label class="pub-label">Kode pesanan</label>
        <input type="text" name="code" value="{{ old('code', $code ?: request('code')) }}" required placeholder="mis. OVI-261205-0001" class="{{ $input }}">
    </div>
    <div>
        <label class="pub-label">Nomor HP saat memesan</label>
        <input type="tel" name="phone" value="{{ old('phone', $phone) }}" required inputmode="tel" class="{{ $input }}">
    </div>
    <button class="w-full bg-caramel text-white font-semibold rounded-xl py-3.5">Cari pesanan</button>
</form>

@if ($order)
    <div class="pub-panel space-y-4">
        <div class="flex justify-between items-start gap-3">
            <div class="text-lg font-extrabold tracking-tight">{{ $order->order_number }}</div>
            <div class="text-xs text-espresso/70 shrink-0 pt-1">{{ $order->created_at->format('d/m/Y H:i') }}</div>
        </div>

        @if ($order->status === 'CANCELLED')
            <div class="pub-note pub-note-warn">
                Pesanan dibatalkan.@if ($order->cancel_reason) Alasan: {{ $order->cancel_reason }}@endif
            </div>
        @else
            @php $current = array_search($order->status, $keys, true); @endphp
            <ol class="pub-steps">
                @foreach ($steps as $k => $label)
                    @php $idx = array_search($k, $keys, true); $st = $idx < $current ? 'done' : ($idx === $current ? 'now' : 'next'); @endphp
                    <li class="pub-step is-{{ $st }}">
                        <span class="pub-dot">@if ($st === 'done') {!! \App\Support\Icon::svg('check', 'w-3.5 h-3.5') !!} @endif</span>
                        <span class="pub-step-text">{{ $label }}</span>
                    </li>
                @endforeach
            </ol>
        @endif

        <div class="text-sm text-espresso/80 leading-relaxed">
            {{ \App\Support\Label::service($order->service_type) }}@if ($order->table) · {{ $order->table->label }} @endif ·
            Pembayaran: <b>{{ \App\Support\Label::payment($order->payment_status) }}</b>
        </div>

        <div class="divide-y divide-cream border border-cream rounded-xl overflow-hidden bg-warm">
            @foreach ($order->items as $it)
                <div class="p-3 flex justify-between gap-3 text-sm">
                    <div class="min-w-0">
                        {{ $it->qty }} × {{ $it->name_snapshot }}
                        @if ($it->variant_snapshot) <span class="text-xs text-espresso">({{ $it->variant_snapshot }})</span> @endif
                        @if ($it->modifiers->count()) <div class="text-xs text-espresso">+ {{ $it->modifiers->pluck('name_snapshot')->implode(', ') }}</div> @endif
                    </div>
                    <div class="shrink-0">Rp {{ number_format($it->line_total, 0, ',', '.') }}</div>
                </div>
            @endforeach
        </div>

        <div class="flex justify-between font-extrabold text-lg"><span>Total</span><span>Rp {{ number_format($order->total, 0, ',', '.') }}</span></div>

        <form method="POST" action="{{ route('track') }}">
            @csrf
            <input type="hidden" name="code" value="{{ $order->order_number }}">
            <input type="hidden" name="phone" value="{{ $phone }}">
            <button class="w-full bg-cream text-espresso font-semibold rounded-xl py-3 text-sm">Segarkan status</button>
        </form>
    </div>
@endif
@endsection
