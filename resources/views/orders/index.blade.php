@extends('layouts.app')
@section('title', 'Pesanan — OVI CAFE POS')

@section('content')
@php
    $tabs = ['active' => 'Aktif', 'today' => 'Per tanggal', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan'];
@endphp

<div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold">Pesanan</h2>
</div>

<div class="flex gap-2 overflow-x-auto mb-3 text-sm">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('orders', ['tab' => $key, 'date' => $date]) }}"
           class="px-4 py-2 rounded-full whitespace-nowrap {{ ($tab === $key && $q === '') ? 'bg-espresso text-cream' : 'bg-cream text-espresso' }}">{{ $label }}</a>
    @endforeach
</div>

<form method="GET" action="{{ route('orders') }}" class="flex gap-2 mb-4">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <input type="text" name="q" value="{{ $q }}" placeholder="Cari nomor / nama / HP…"
           class="flex-1 min-w-0 rounded-lg border border-cream bg-white px-3 py-2">
    @if ($tab !== 'active')
        <input type="date" name="date" value="{{ $date }}" class="rounded-lg border border-cream bg-white px-2 py-2">
    @endif
    <button class="bg-espresso text-cream px-4 rounded-lg">Cari</button>
</form>

@if ($q !== '')
    <p class="text-xs text-espresso mb-2">Hasil pencarian "{{ $q }}" (semua tanggal dan status).</p>
@endif

@forelse ($orders as $o)
    <div class="bg-white border border-cream rounded-xl mb-2 overflow-hidden">
        <a href="{{ route('orders.show', $o) }}" class="block p-3">
            <div class="flex justify-between items-start">
                <div class="font-bold">{{ $o->order_number }}</div>
                <div class="text-xs text-espresso">{{ $o->created_at->format('d/m H:i') }}</div>
            </div>
            <div class="text-xs text-espresso mt-1">
                {{ \App\Support\Label::service($o->service_type) }}
                @if ($o->table) · {{ $o->table->label }} @endif
                @if ($o->customer_name) · {{ $o->customer_name }} @endif
                · {{ $o->items_count }} item
            </div>
            <div class="flex justify-between items-center mt-2">
                <div class="flex gap-1">
                    <span class="text-xs rounded px-2 py-0.5 {{ \App\Support\Label::statusClass($o->status) }}">{{ \App\Support\Label::status($o->status) }}</span>
                    <span class="text-xs rounded px-2 py-0.5 {{ \App\Support\Label::paymentClass($o->payment_status) }}">{{ \App\Support\Label::payment($o->payment_status) }}</span>
                </div>
                <div class="font-bold text-espresso">Rp {{ number_format($o->total, 0, ',', '.') }}</div>
            </div>
        </a>
    </div>
@empty
    <div class="bg-cream rounded-xl p-6 text-center text-espresso">
        <div class="text-4xl mb-2">📋</div>
        Tidak ada pesanan.
    </div>
@endforelse

@if ($tab === 'active' && $q === '')
    <script>
        // Tab "Aktif": diperbarui otomatis tiap 10 detik (senyap lewat ovi-fast.js, tanpa berkedip)
        // agar pesanan online baru muncul dan pesanan yang sudah selesai/dibatalkan langsung hilang dari daftar.
        setTimeout(function () { window.location.reload(); }, 10000);
    </script>
@endif
@endsection
