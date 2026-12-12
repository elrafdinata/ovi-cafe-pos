@extends('layouts.app')
@section('title', 'Meja — OVI CAFE POS')

@section('content')
@php
    $canManage = auth()->user()->can_do('tables.manage');
    $input = 'rounded-lg border border-cream bg-white px-3 py-2';
    $statusLabel = ['AVAILABLE' => 'Kosong', 'OCCUPIED' => 'Terisi', 'CLEANING' => 'Dibersihkan'];
    $statusClass = ['AVAILABLE' => 'is-free', 'OCCUPIED' => 'is-busy', 'CLEANING' => 'is-clean'];
    $activeTables = $tables->where('is_active', true);
    $count = fn ($st) => $activeTables->where('status', $st)->count();
@endphp

<div class="flex items-center justify-between gap-3 mb-3">
    <h2 class="text-xl font-bold">Meja</h2>
    @if ($canManage)
        <a href="{{ route('tables.qr') }}" class="text-sm bg-cream text-espresso px-3 py-2 rounded-lg whitespace-nowrap">▦ Cetak QR meja</a>
    @endif
</div>

{{-- Ringkasan status (Langkah 13c) --}}
<div class="tbl-summary mb-3">
    <span class="tbl-chip is-free"><i></i>Kosong <b>{{ $count('AVAILABLE') }}</b></span>
    <span class="tbl-chip is-busy"><i></i>Terisi <b>{{ $count('OCCUPIED') }}</b></span>
    <span class="tbl-chip is-clean"><i></i>Dibersihkan <b>{{ $count('CLEANING') }}</b></span>
</div>

@if ($canManage)
    <div x-data="{ add: {{ $errors->has('label') ? 'true' : 'false' }} }" class="mb-4">
        <button type="button" x-show="!add" x-on:click="add = true"
                class="bg-cream text-espresso font-semibold px-4 py-2 rounded-xl text-sm">+ Tambah meja</button>
        <form x-show="add" x-cloak method="POST" action="{{ route('tables.store') }}" class="bg-cream rounded-xl p-3 flex gap-2">
            @csrf
            <input type="text" name="label" placeholder="Nama meja baru (mis. Meja 9)" required maxlength="30" class="flex-1 min-w-0 {{ $input }}">
            <button class="bg-caramel text-white font-semibold px-4 rounded-lg">Tambah</button>
            <button type="button" x-on:click="add = false" class="bg-white text-espresso px-3 rounded-lg">Batal</button>
        </form>
    </div>
@endif

<div class="tbl-grid">
@forelse ($tables as $t)
    <div x-data="{ manage: false }" class="tbl-card {{ $statusClass[$t->status] ?? '' }} {{ $t->is_active ? '' : 'is-off' }}">
        <div class="flex items-start justify-between gap-2">
            <div class="tbl-name">{{ $t->label }}</div>
            <span class="tbl-pill">{{ $statusLabel[$t->status] ?? $t->status }}</span>
        </div>

        @unless ($t->is_active)
            <div class="text-xs text-red-700 mt-1">Nonaktif (tidak muncul di kasir)</div>
        @endunless

        <div class="tbl-orders">
            @if ($t->orders->count())
                @foreach ($t->orders as $o)
                    <a href="{{ route('orders.show', $o) }}" class="tbl-order">{{ $o->order_number }}</a>
                @endforeach
            @else
                <span class="text-xs text-espresso/70">Tidak ada pesanan aktif.</span>
            @endif
        </div>

        @if ($canManage)
            <div class="tbl-status">
                @foreach (['AVAILABLE' => 'Kosong', 'OCCUPIED' => 'Terisi', 'CLEANING' => 'Dibersihkan'] as $st => $lbl)
                    <form method="POST" action="{{ route('tables.status', $t) }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ $st }}">
                        <button class="{{ $t->status === $st ? 'is-on' : '' }}">{{ $lbl }}</button>
                    </form>
                @endforeach
            </div>

            <button type="button" x-on:click="manage = !manage" class="tbl-manage-btn">
                <span x-text="manage ? 'Tutup' : 'Kelola'">Kelola</span>
                <span style="transition: transform .2s" x-bind:style="manage ? 'transform: rotate(180deg)' : ''">⌄</span>
            </button>

            <div x-show="manage" x-cloak class="tbl-manage">
                <form method="POST" action="{{ route('tables.update', $t) }}" class="flex gap-2">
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
            </div>
        @endif
    </div>
@empty
    <div class="bg-cream rounded-xl p-6 text-center text-espresso" style="grid-column: 1 / -1">
        <div class="text-4xl mb-2">🪑</div>
        Belum ada meja.
    </div>
@endforelse
</div>
@endsection
