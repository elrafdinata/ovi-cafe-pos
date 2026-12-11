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

@php $canManage = auth()->user()->can_do('orders.manage'); @endphp

@if ($canManage)
    <script src="{{ asset('js/ovi-pay.js') }}?v={{ filemtime(public_path('js/ovi-pay.js')) }}"></script>
@endif

@forelse ($orders as $o)
    @php $canPayHere = $canManage && $o->payment_status === 'UNPAID' && $o->status !== 'CANCELLED'; @endphp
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
        @if ($canPayHere)
            {{-- Data tombol dibuat lewat @php + json_encode, bukan direktif json bawaan Blade (memecah isi pada koma = ParseError). --}}
            @php $payData = ['total' => (int) $o->total, 'number' => $o->order_number, 'action' => route('orders.pay', $o)]; @endphp
            <button type="button"
                    data-pay="{{ json_encode($payData) }}"
                    onclick="window.dispatchEvent(new CustomEvent('ovi-pay', {detail: JSON.parse(this.dataset.pay)}))"
                    class="w-full bg-caramel text-white font-semibold text-sm py-2.5">Bayar · Rp {{ number_format($o->total, 0, ',', '.') }}</button>
        @endif
    </div>
@empty
    <div class="bg-cream rounded-xl p-6 text-center text-espresso">
        <div class="text-4xl mb-2">📋</div>
        Tidak ada pesanan.
    </div>
@endforelse

@if ($canManage)
{{-- Lembar bayar (sama dengan kasir). Dibuat hanya saat dibuka (x-if) agar pembaruan otomatis daftar tidak tertahan. --}}
<div x-data="oviPay(@js(['qris' => (string) \App\Models\Setting::get('qris_note', ''), 'transfer' => (string) \App\Models\Setting::get('transfer_note', '')]))"
     x-on:ovi-pay.window="start($event.detail)" x-on:keydown.escape.window="close()">
    <template x-if="open">
        <div class="fixed inset-0 z-50 bg-black/50 flex items-end md:items-center justify-center" x-on:click.self="close()">
            <form method="POST" x-bind:action="action" x-on:submit="submit($event)"
                  class="bg-white w-full max-w-md rounded-t-2xl md:rounded-2xl p-4 max-h-[92vh] overflow-y-auto">
                @csrf
                <div class="flex items-start justify-between mb-3">
                    <div>
                        <div class="font-bold text-lg">Bayar pesanan</div>
                        <div class="text-sm text-espresso" x-text="number"></div>
                    </div>
                    <button type="button" x-on:click="close()" class="text-espresso text-2xl leading-none px-2" aria-label="Tutup">&times;</button>
                </div>
                @include('orders._pay-fields')
            </form>
        </div>
    </template>
</div>
@endif

@if ($tab === 'active' && $q === '')
    <script>
        // Tab "Aktif": diperbarui otomatis tiap 10 detik (senyap lewat ovi-fast.js, tanpa berkedip)
        // agar pesanan online baru muncul dan pesanan yang sudah selesai/dibatalkan langsung hilang dari daftar.
        setTimeout(function () { window.location.reload(); }, 10000);
    </script>
@endif
@endsection
