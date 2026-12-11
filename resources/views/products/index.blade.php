@extends('layouts.app')
@section('title', 'Produk — OVI CAFE POS')

@section('content')
@php $canManage = auth()->user()->can_do('products.manage'); @endphp

<div class="flex items-center justify-between mb-4">
    <h2 class="text-xl font-bold">Produk</h2>
    @if ($canManage)
        <a href="{{ route('products.create') }}" class="bg-caramel text-white font-semibold px-4 py-2 rounded-xl shrink-0">+ Produk</a>
    @endif
</div>

<div class="grid grid-cols-2 gap-2 mb-4 text-sm font-medium">
    <a href="{{ route('categories') }}" class="bg-cream text-espresso px-3 py-2.5 rounded-xl text-center truncate">Kategori</a>
    <a href="{{ route('modifiers') }}" class="bg-cream text-espresso px-3 py-2.5 rounded-xl text-center truncate">Topping / Modifier</a>
</div>

<form method="GET" action="{{ route('products') }}" class="grid grid-cols-[minmax(0,1fr)_auto] gap-2 mb-4">
    <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama atau kode…"
           class="col-span-2 w-full min-w-0 rounded-xl border border-cream bg-white px-3 py-2">
    <select name="category" class="w-full min-w-0 rounded-xl border border-cream bg-white px-3 py-2">
        <option value="">Semua kategori</option>
        @foreach ($categories as $c)
            <option value="{{ $c->id }}" @selected((string) $cat === (string) $c->id)>{{ $c->name }}</option>
        @endforeach
    </select>
    <button class="bg-espresso text-cream font-semibold px-6 rounded-xl">Cari</button>
</form>

@forelse ($products as $p)
    <div class="bg-white border border-cream rounded-xl p-3 mb-3 flex gap-3 items-center {{ $p->is_active ? '' : 'opacity-60' }}">
        <div class="w-16 h-16 rounded-lg bg-cream flex items-center justify-center overflow-hidden shrink-0 text-2xl">
            @if ($p->image_url)
                <img src="{{ $p->image_url }}" alt="" class="w-full h-full object-cover">
            @else
                ☕
            @endif
        </div>
        <div class="flex-1 min-w-0">
            <div class="font-semibold truncate">{{ $p->name }}</div>
            <div class="text-xs text-espresso">
                {{ $p->category?->name }}
                @if ($p->sku) · {{ $p->sku }} @endif
                @if ($p->variants->count()) · {{ $p->variants->count() }} varian @endif
            </div>
            <div class="font-bold text-espresso">Rp {{ number_format($p->price, 0, ',', '.') }}
                @unless ($p->is_active)
                    <span class="ml-1 text-xs bg-red-100 text-red-700 rounded px-2 py-0.5">Nonaktif</span>
                @endunless
                @if ($p->is_sold_out)
                    <span class="ml-1 text-xs bg-red-600 text-white rounded px-2 py-0.5">Habis</span>
                @endif
            </div>
            @if (auth()->user()->can_do('inventory.view'))
                <a href="{{ route('products.recipe', $p) }}" class="text-xs underline text-espresso">Resep &amp; HPP</a>
            @endif
        </div>
        @if ($canManage)
            <div class="flex flex-col gap-1 text-sm shrink-0">
                <a href="{{ route('products.edit', $p) }}" class="bg-cream text-espresso text-center px-3 py-1 rounded-lg">Ubah</a>
                <form method="POST" action="{{ route('products.toggle', $p) }}">
                    @csrf
                    <button class="w-full bg-deep text-cream px-3 py-1 rounded-lg">
                        {{ $p->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                </form>
            </div>
        @endif
    </div>
@empty
    <div class="bg-cream rounded-xl p-6 text-center text-espresso">
        <div class="text-4xl mb-2">☕</div>
        Belum ada produk yang cocok.
    </div>
@endforelse
@endsection
