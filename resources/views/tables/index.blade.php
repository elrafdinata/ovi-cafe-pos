@extends('layouts.app')
@section('title', 'Meja — OVI CAFE POS')

@section('content')
@php
    $canManage = auth()->user()->can_do('tables.manage');
    $input = 'rounded-lg border border-cream bg-white px-3 py-2';
    $statusLabel = ['AVAILABLE' => 'Kosong', 'OCCUPIED' => 'Terisi', 'CLEANING' => 'Dibersihkan'];
    $statusClass = [
        'AVAILABLE' => 'bg-green-100 text-green-800',
        'OCCUPIED'  => 'bg-red-100 text-red-700',
        'CLEANING'  => 'bg-yellow-100 text-yellow-800',
    ];
@endphp

<div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold">Meja</h2>
    @if ($canManage)
        <a href="{{ route('tables.qr') }}" class="text-sm bg-cream text-espresso px-3 py-2 rounded-lg">▦ Cetak QR meja</a>
    @endif
</div>

@if ($canManage)
    <form method="POST" action="{{ route('tables.store') }}" class="bg-cream rounded-xl p-3 mb-4 flex gap-2">
        @csrf
        <input type="text" name="label" placeholder="Nama meja baru (mis. Meja 9)" required maxlength="30" class="flex-1 min-w-0 {{ $input }}">
        <button class="bg-caramel text-white font-semibold px-4 rounded-lg">Tambah</button>
    </form>
@endif

<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
@forelse ($tables as $t)
    <div class="bg-white border border-cream rounded-xl p-3 {{ $t->is_active ? '' : 'opacity-60' }}">
        <div class="flex items-center justify-between mb-1">
            <div class="font-bold text-lg">{{ $t->label }}</div>
            <span class="text-xs rounded px-2 py-0.5 {{ $statusClass[$t->status] ?? 'bg-gray-100 text-gray-700' }}">
                {{ $statusLabel[$t->status] ?? $t->status }}
            </span>
        </div>

        @unless ($t->is_active)
            <div class="text-xs text-red-700 mb-1">Nonaktif (tidak muncul di kasir)</div>
        @endunless

        @if ($t->orders->count())
            <div class="text-xs text-espresso mb-2">
                Pesanan aktif:
                @foreach ($t->orders as $o)
                    <a href="{{ route('orders.show', $o) }}" class="underline">{{ $o->order_number }}</a>@unless ($loop->last), @endunless
                @endforeach
            </div>
        @else
            <div class="text-xs text-espresso mb-2">Tidak ada pesanan aktif.</div>
        @endif

        @if ($canManage)
            <div class="grid grid-cols-3 gap-1 mb-2 text-xs">
                @foreach (['AVAILABLE' => 'Kosong', 'OCCUPIED' => 'Terisi', 'CLEANING' => 'Dibersihkan'] as $st => $lbl)
                    <form method="POST" action="{{ route('tables.status', $t) }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ $st }}">
                        <button class="w-full rounded-lg py-2 {{ $t->status === $st ? 'bg-espresso text-cream' : 'bg-cream text-espresso' }}">{{ $lbl }}</button>
                    </form>
                @endforeach
            </div>

            <form method="POST" action="{{ route('tables.update', $t) }}" class="flex gap-2 mb-2">
                @csrf @method('PUT')
                <input type="text" name="label" value="{{ $t->label }}" required maxlength="30" class="flex-1 min-w-0 {{ $input }} text-sm">
                <button class="bg-espresso text-cream px-3 rounded-lg text-sm">Simpan</button>
            </form>

            <div class="flex gap-2 text-sm">
                <form method="POST" action="{{ route('tables.toggle', $t) }}" class="flex-1">
                    @csrf
                    <button class="w-full bg-deep text-cream rounded-lg py-1">{{ $t->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                </form>
                <form method="POST" action="{{ route('tables.destroy', $t) }}" class="flex-1" onsubmit="return confirm('Hapus meja ini?')">
                    @csrf @method('DELETE')
                    <button class="w-full bg-red-100 text-red-700 rounded-lg py-1">Hapus</button>
                </form>
            </div>
        @endif
    </div>
@empty
    <div class="bg-cream rounded-xl p-6 text-center text-espresso sm:col-span-2">
        <div class="text-4xl mb-2">🪑</div>
        Belum ada meja.
    </div>
@endforelse
</div>
@endsection
