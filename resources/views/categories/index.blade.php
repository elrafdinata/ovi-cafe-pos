@extends('layouts.app')
@section('title', 'Kategori — OVI CAFE POS')

@section('content')
@php
    $canManage = auth()->user()->can_do('products.manage');
    $input = 'rounded-lg border border-cream bg-white px-3 py-2';
@endphp

<div class="flex items-center justify-between mb-4">
    <h2 class="text-xl font-bold">Kategori</h2>
</div>

@if ($canManage)
    <form method="POST" action="{{ route('categories.store') }}" class="bg-cream rounded-xl p-3 mb-4 flex flex-wrap gap-2">
        @csrf
        <input type="text" name="name" placeholder="Nama kategori baru" required maxlength="60" class="flex-1 min-w-0 {{ $input }}">
        <input type="number" name="sort_order" placeholder="Urutan" min="0" class="w-20 {{ $input }}">
        <button class="bg-caramel text-white font-semibold px-4 rounded-lg">Tambah</button>
        <label class="w-full flex items-center gap-2 text-xs text-espresso">
            <input type="checkbox" name="print_label" value="1"> 🏷 Cetak label stiker untuk produk di kategori ini (minuman)
        </label>
    </form>
@endif

@forelse ($categories as $c)
    <div class="bg-white border border-cream rounded-xl p-3 mb-2 {{ $c->is_active ? '' : 'opacity-60' }}">
        @if ($canManage)
            <form method="POST" action="{{ route('categories.update', $c) }}" class="flex flex-wrap gap-2 mb-2">
                @csrf @method('PUT')
                <input type="text" name="name" value="{{ $c->name }}" required maxlength="60" class="flex-1 min-w-0 {{ $input }}">
                <input type="number" name="sort_order" value="{{ $c->sort_order }}" min="0" class="w-20 {{ $input }}">
                <button class="bg-espresso text-cream px-3 rounded-lg text-sm">Simpan</button>
                <label class="w-full flex items-center gap-2 text-xs text-espresso">
                    <input type="checkbox" name="print_label" value="1" @checked($c->print_label)> 🏷 Cetak label stiker (minuman)
                </label>
            </form>
            <div class="flex gap-2 items-center text-sm">
                <span class="text-xs text-espresso flex-1">{{ $c->products_count }} produk
                    @unless ($c->is_active) · <b>Nonaktif</b> @endunless
                </span>
                <form method="POST" action="{{ route('categories.toggle', $c) }}">
                    @csrf
                    <button class="bg-deep text-cream px-3 py-1 rounded-lg">{{ $c->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                </form>
                <form method="POST" action="{{ route('categories.destroy', $c) }}" onsubmit="return confirm('Hapus kategori ini?')">
                    @csrf @method('DELETE')
                    <button class="bg-red-100 text-red-700 px-3 py-1 rounded-lg">Hapus</button>
                </form>
            </div>
        @else
            <div class="font-semibold">{{ $c->name }}</div>
            <div class="text-xs text-espresso">{{ $c->products_count }} produk @if ($c->print_label) · 🏷 Label stiker @endif</div>
        @endif
    </div>
@empty
    <div class="bg-cream rounded-xl p-6 text-center text-espresso">Belum ada kategori.</div>
@endforelse
@endsection
