@extends('layouts.app')
@section('title', 'Topping / Modifier — OVI CAFE POS')

@section('content')
@php
    $canManage = auth()->user()->can_do('products.manage');
    $input = 'w-full rounded-lg border border-cream bg-white px-3 py-2';
@endphp

<div class="flex items-center justify-between mb-2">
    <h2 class="text-xl font-bold">Topping / Modifier</h2>
    <a href="{{ route('products') }}" class="text-sm text-espresso underline">← Produk</a>
</div>
<p class="text-sm text-espresso mb-4">
    Buat grup (misalnya "Topping"), lalu isi pilihannya: <b>satu baris satu pilihan</b>, format <code>Nama | harga</code>.
    Setelah itu centang grup ini pada produk yang memakainya.
</p>

@if ($canManage)
    <form method="POST" action="{{ route('modifiers.store') }}" class="bg-cream rounded-xl p-3 mb-6 space-y-2">
        @csrf
        <div class="font-medium">Grup baru</div>
        <input type="text" name="name" placeholder="Nama grup (mis. Topping)" required maxlength="60" class="{{ $input }}">
        <div class="flex gap-3 items-center">
            <label class="text-sm">Maks. pilihan
                <input type="number" name="max_select" value="1" min="1" max="20" class="w-20 rounded-lg border border-cream bg-white px-2 py-1">
            </label>
            <label class="text-sm"><input type="checkbox" name="is_required" value="1"> Wajib dipilih</label>
        </div>
        <textarea name="items" rows="4" placeholder="Extra Shot | 5000&#10;Boba | 5000" class="{{ $input }}"></textarea>
        <button class="w-full bg-caramel text-white font-semibold rounded-lg py-2">Tambah grup</button>
    </form>
@endif

@forelse ($groups as $g)
    <div class="bg-white border border-cream rounded-xl p-3 mb-3">
        @if ($canManage)
            <form method="POST" action="{{ route('modifiers.update', $g) }}" class="space-y-2">
                @csrf @method('PUT')
                <input type="text" name="name" value="{{ $g->name }}" required maxlength="60" class="{{ $input }} font-semibold">
                <div class="flex gap-3 items-center">
                    <label class="text-sm">Maks. pilihan
                        <input type="number" name="max_select" value="{{ $g->max_select }}" min="1" max="20" class="w-20 rounded-lg border border-cream bg-white px-2 py-1">
                    </label>
                    <label class="text-sm"><input type="checkbox" name="is_required" value="1" @checked($g->is_required)> Wajib dipilih</label>
                </div>
                <textarea name="items" rows="{{ max(3, $g->modifiers->count() + 1) }}" class="{{ $input }}">{{ $g->modifiers->map(fn ($m) => $m->name . ' | ' . $m->price)->implode("\n") }}</textarea>
                <button class="w-full bg-espresso text-cream rounded-lg py-2 text-sm">Simpan perubahan</button>
            </form>
            <form method="POST" action="{{ route('modifiers.destroy', $g) }}" class="mt-2"
                  onsubmit="return confirm('Hapus grup ini beserta pilihannya?')">
                @csrf @method('DELETE')
                <button class="w-full bg-red-100 text-red-700 rounded-lg py-1 text-sm">Hapus grup</button>
            </form>
        @else
            <div class="font-semibold">{{ $g->name }}</div>
            <ul class="text-sm text-espresso list-disc pl-5">
                @foreach ($g->modifiers as $m)
                    <li>{{ $m->name }} — Rp {{ number_format($m->price, 0, ',', '.') }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@empty
    <div class="bg-cream rounded-xl p-6 text-center text-espresso">Belum ada grup topping.</div>
@endforelse
@endsection
