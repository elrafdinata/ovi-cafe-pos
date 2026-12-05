@extends('layouts.public')
@section('title', 'Lacak Pesanan — ' . \App\Models\Setting::get('store_name', 'OVI CAFE'))

@section('content')
@php
    $input = 'w-full rounded-lg border border-cream bg-white px-3 py-3';
    $steps = ['PENDING' => 'Menunggu konfirmasi', 'CONFIRMED' => 'Dikonfirmasi', 'PREPARING' => 'Sedang disiapkan', 'READY' => 'Siap', 'COMPLETED' => 'Selesai'];
    $keys = array_keys($steps);
@endphp

<h1 class="text-2xl font-bold mb-3">Lacak pesanan</h1>

<form method="POST" action="{{ route('track') }}" class="bg-white border border-cream rounded-xl p-4 space-y-3 mb-4">
    @csrf
    @if ($errors->any())
        <div class="bg-red-100 text-red-800 text-sm rounded-lg p-3">{{ $errors->first() }}</div>
    @endif
    @if ($error)
        <div class="bg-red-100 text-red-800 text-sm rounded-lg p-3">{{ $error }}</div>
    @endif
    <div>
        <label class="block text-sm mb-1">Kode pesanan</label>
        <input type="text" name="code" value="{{ old('code', $code ?: request('code')) }}" required placeholder="mis. OVI-261205-0001" class="{{ $input }}">
    </div>
    <div>
        <label class="block text-sm mb-1">Nomor HP saat memesan</label>
        <input type="tel" name="phone" value="{{ old('phone', $phone) }}" required inputmode="tel" class="{{ $input }}">
    </div>
    <button class="w-full bg-caramel text-white font-semibold rounded-lg py-3">Cari pesanan</button>
</form>

@if ($order)
    <div class="bg-white border border-cream rounded-xl p-4 space-y-3">
        <div class="flex justify-between items-start">
            <div class="text-lg font-bold">{{ $order->order_number }}</div>
            <div class="text-xs text-espresso">{{ $order->created_at->format('d/m/Y H:i') }}</div>
        </div>

        @if ($order->status === 'CANCELLED')
            <div class="bg-red-100 text-red-800 rounded-lg p-3 text-sm">
                Pesanan dibatalkan.@if ($order->cancel_reason) Alasan: {{ $order->cancel_reason }}@endif
            </div>
        @else
            @php $current = array_search($order->status, $keys, true); @endphp
            <ol class="space-y-1">
                @foreach ($steps as $k => $label)
                    @php $idx = array_search($k, $keys, true); @endphp
                    <li class="flex items-center gap-2 text-sm {{ $idx <= $current ? 'font-semibold text-espresso' : 'text-gray-400' }}">
                        <span>{{ $idx < $current ? '✅' : ($idx === $current ? '🔵' : '⚪') }}</span>{{ $label }}
                    </li>
                @endforeach
            </ol>
        @endif

        <div class="text-sm text-espresso">
            {{ \App\Support\Label::service($order->service_type) }}@if ($order->table) · {{ $order->table->label }} @endif ·
            Pembayaran: <b>{{ \App\Support\Label::payment($order->payment_status) }}</b>
        </div>

        <div class="divide-y divide-cream border border-cream rounded-lg">
            @foreach ($order->items as $it)
                <div class="p-2 flex justify-between gap-3 text-sm">
                    <div class="min-w-0">
                        {{ $it->qty }} × {{ $it->name_snapshot }}
                        @if ($it->variant_snapshot) <span class="text-xs text-espresso">({{ $it->variant_snapshot }})</span> @endif
                        @if ($it->modifiers->count()) <div class="text-xs text-espresso">+ {{ $it->modifiers->pluck('name_snapshot')->implode(', ') }}</div> @endif
                    </div>
                    <div class="shrink-0">Rp {{ number_format($it->line_total, 0, ',', '.') }}</div>
                </div>
            @endforeach
        </div>

        <div class="flex justify-between font-bold text-lg"><span>Total</span><span>Rp {{ number_format($order->total, 0, ',', '.') }}</span></div>

        <form method="POST" action="{{ route('track') }}">
            @csrf
            <input type="hidden" name="code" value="{{ $order->order_number }}">
            <input type="hidden" name="phone" value="{{ $phone }}">
            <button class="w-full bg-cream text-espresso rounded-lg py-2 text-sm">🔄 Segarkan status</button>
        </form>
    </div>
@endif
@endsection
