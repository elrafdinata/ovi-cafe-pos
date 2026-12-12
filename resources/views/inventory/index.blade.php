@extends('layouts.app')
@section('title', 'Stok — OVI CAFE POS')

@section('content')
@php
    $canManage = auth()->user()->can_do('inventory.manage');
    $input = 'w-full rounded-lg border border-cream bg-white px-3 py-2';
@endphp

<div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold">Stok bahan</h2>
    <div class="flex gap-2 text-sm">
        @if (auth()->user()->can_do('purchases.view'))
            <a href="{{ route('purchases') }}" class="bg-cream text-espresso px-3 py-2 rounded-lg">🧾 Pembelian</a>
            <a href="{{ route('suppliers') }}" class="bg-cream text-espresso px-3 py-2 rounded-lg">🚚 Supplier</a>
        @endif
    </div>
</div>

<div data-live-target="stats" class="grid grid-cols-3 gap-2 mb-4">
    <div class="bg-cream rounded-xl p-3 text-center">
        <div class="text-xs text-espresso">Bahan aktif</div>
        <div class="text-xl font-bold text-espresso">{{ $ingredients->where('is_active', true)->count() }}</div>
    </div>
    <div class="rounded-xl p-3 text-center {{ $lowCount ? 'bg-orange-100' : 'bg-cream' }}">
        <div class="text-xs text-espresso">Menipis</div>
        <div class="text-xl font-bold text-espresso">{{ $lowCount }}</div>
    </div>
    <div class="bg-cream rounded-xl p-3 text-center">
        <div class="text-xs text-espresso">Nilai stok</div>
        <div class="text-sm font-bold text-espresso">{{ \App\Support\Fmt::rp($stockValue) }}</div>
    </div>
</div>

@if ($canManage)
    <details class="bg-cream rounded-xl p-3 mb-4" {{ $errors->any() ? 'open' : '' }}>
        <summary class="font-medium cursor-pointer">+ Tambah bahan</summary>
        <form method="POST" action="{{ route('inventory.store') }}" class="space-y-2 mt-3">
            @csrf
            <input type="text" name="name" value="{{ old('name') }}" placeholder="Nama bahan (mis. Biji kopi)" required maxlength="80" class="{{ $input }}">
            <div class="grid grid-cols-2 gap-2">
                <div class="col-span-2" x-data="{ unit: @js(old('unit', '')) }">
                    <input type="text" name="unit" x-model="unit" placeholder="Satuan (g, ml, pcs)" required maxlength="10" autocomplete="off" class="{{ $input }}">
                    <div class="flex flex-wrap gap-1.5 mt-2">
                        @foreach (['g', 'ml', 'pcs', 'kg', 'liter', 'pack'] as $u)
                            <button type="button" x-on:click="unit = '{{ $u }}'"
                                    x-bind:class="unit === '{{ $u }}' ? 'bg-espresso text-cream' : 'bg-white text-espresso border border-cream'"
                                    class="ovi-plain px-3.5 h-9 rounded-full text-sm font-medium">{{ $u }}</button>
                        @endforeach
                    </div>
                    <p class="text-[11px] text-espresso/70 mt-1">Pilih satuan di atas, atau ketik sendiri.</p>
                </div>
                <input type="number" name="initial_stock" value="{{ old('initial_stock') }}" placeholder="Stok awal" min="0" step="any" class="{{ $input }}">
                <input type="number" name="min_stock" value="{{ old('min_stock') }}" placeholder="Stok minimum" min="0" step="any" class="{{ $input }}">
                <input type="number" name="cost_per_unit" value="{{ old('cost_per_unit') }}" placeholder="Harga per satuan (Rp)" min="0" step="any" class="{{ $input }}">
            </div>
            <select name="supplier_id" class="{{ $input }}">
                <option value="">Supplier (opsional)</option>
                @foreach ($suppliers as $s)
                    <option value="{{ $s->id }}" @selected((string) old('supplier_id') === (string) $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>
            <p class="text-xs text-espresso">Contoh: biji kopi, satuan <b>g</b>, harga per gram <b>Rp 180</b> (Rp 180.000 per kg ÷ 1.000). Satuan sama dengan yang dipakai di resep.</p>
            <button class="w-full bg-caramel text-white font-semibold rounded-lg py-2">Simpan bahan</button>
        </form>
    </details>
@endif

<form method="GET" action="{{ route('inventory') }}" data-live class="flex gap-2 mb-3">
    <input type="text" name="q" value="{{ $q }}" placeholder="Cari bahan…" autocomplete="off" enterkeyhint="search" class="flex-1 min-w-0 {{ $input }}">
    <button type="submit" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden">Cari</button>
</form>

<div data-live-target="list">
@forelse ($ingredients as $i)
    <a href="{{ route('inventory.show', $i) }}"
       class="block bg-white border rounded-xl p-3 mb-2 {{ $i->isLow() && $i->is_active ? 'border-orange-300' : 'border-cream' }} {{ $i->is_active ? '' : 'opacity-60' }}">
        <div class="flex justify-between items-start gap-2">
            <div class="min-w-0">
                <div class="font-semibold truncate">{{ $i->name }}</div>
                <div class="text-xs text-espresso">
                    {{ \App\Support\Fmt::unitCost($i->cost_per_unit) }} / {{ $i->unit }}
                    @if ($i->supplier) · {{ $i->supplier->name }} @endif
                </div>
            </div>
            <div class="text-right shrink-0">
                <div class="font-bold {{ (float) $i->stock <= 0 ? 'text-red-700' : 'text-espresso' }}">
                    {{ \App\Support\Fmt::qty($i->stock) }} {{ $i->unit }}
                </div>
                @if ($i->isLow() && $i->is_active)
                    <span class="text-xs rounded px-2 py-0.5 bg-orange-100 text-orange-800">Menipis (min {{ \App\Support\Fmt::qty($i->min_stock) }})</span>
                @endif
                @unless ($i->is_active)
                    <span class="text-xs rounded px-2 py-0.5 bg-red-100 text-red-700">Nonaktif</span>
                @endunless
            </div>
        </div>
    </a>
@empty
    <div class="bg-cream rounded-xl p-6 text-center text-espresso">
        <div class="text-4xl mb-2">📦</div>
        Belum ada bahan. Tambahkan bahan lalu buat resep tiap produk.
    </div>
@endforelse
</div>
@endsection
