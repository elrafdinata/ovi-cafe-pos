@extends('layouts.app')
@section('title', ($product->exists ? 'Ubah Produk' : 'Produk Baru') . ' — OVI CAFE POS')

@section('content')
@php
    $existing = $product->exists
        ? $product->variants->map(fn ($v) => ['name' => $v->name, 'price_diff' => $v->price_diff])->all()
        : [];
    $rows = array_values(old('variants', $existing));
    $total = max(4, count($rows) + 2);
    while (count($rows) < $total) { $rows[] = ['name' => '', 'price_diff' => '']; }

    $checkedGroups = old('modifier_groups', $product->exists ? $product->modifierGroups->pluck('id')->all() : []);
    $isActive = count(old()) ? (bool) old('is_active') : ($product->exists ? $product->is_active : true);
    $input = 'w-full rounded-lg border border-cream bg-white px-3 py-2';
@endphp

<div class="flex items-center justify-between mb-4">
    <h2 class="text-xl font-bold">{{ $product->exists ? 'Ubah Produk' : 'Produk Baru' }}</h2>
    <a href="{{ route('products') }}" class="text-sm text-espresso underline">← Kembali</a>
</div>

@if ($categories->isEmpty())
    <div class="bg-yellow-100 text-yellow-800 rounded-lg p-3 mb-4 text-sm">
        Belum ada kategori. <a href="{{ route('categories') }}" class="underline font-semibold">Buat kategori dulu</a>.
    </div>
@endif

<form method="POST" enctype="multipart/form-data"
      action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}"
      class="space-y-4">
    @csrf
    @if ($product->exists) @method('PUT') @endif

    <div>
        <label class="block text-sm font-medium mb-1">Nama produk *</label>
        <input type="text" name="name" value="{{ old('name', $product->name) }}" required maxlength="120" class="{{ $input }}">
    </div>

    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="block text-sm font-medium mb-1">Kategori *</label>
            <select name="category_id" required class="{{ $input }}">
                <option value="">— pilih —</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected((string) old('category_id', $product->category_id) === (string) $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Harga (Rp) *</label>
            <input type="number" name="price" min="0" step="1" inputmode="numeric" required
                   value="{{ old('price', $product->price) }}" class="{{ $input }}">
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Kode / SKU (opsional)</label>
        <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" maxlength="40" class="{{ $input }}">
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Deskripsi (opsional)</label>
        <textarea name="description" rows="2" maxlength="500" class="{{ $input }}">{{ old('description', $product->description) }}</textarea>
    </div>

    <div>
        <label class="block text-sm font-medium mb-1">Gambar (jpg/png/webp, maks 2 MB)</label>
        @if ($product->image_url)
            <div class="flex items-center gap-3 mb-2">
                <img src="{{ $product->image_url }}" alt="" class="w-20 h-20 rounded-lg object-cover">
                <label class="text-sm"><input type="checkbox" name="remove_image" value="1"> Hapus gambar</label>
            </div>
        @endif
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="{{ $input }}">
    </div>

    <div class="bg-cream rounded-xl p-3">
        <div class="font-medium mb-1">Varian (opsional)</div>
        <p class="text-xs text-espresso mb-2">
            Isi nama dan selisih harga dari harga dasar. Contoh: <b>Regular</b> = 0, <b>Large</b> = 5000. Baris kosong diabaikan.
        </p>
        @foreach ($rows as $i => $row)
            <div class="grid grid-cols-3 gap-2 mb-2">
                <input type="text" name="variants[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}" placeholder="Nama varian"
                       maxlength="60" class="col-span-2 {{ $input }}">
                <input type="number" name="variants[{{ $i }}][price_diff]" value="{{ $row['price_diff'] ?? '' }}" placeholder="+Rp"
                       step="1" inputmode="numeric" class="{{ $input }}">
            </div>
        @endforeach
    </div>

    <div class="bg-cream rounded-xl p-3">
        <div class="font-medium mb-1">Topping / Modifier yang tersedia</div>
        @forelse ($groups as $g)
            <label class="flex items-start gap-2 py-1">
                <input type="checkbox" name="modifier_groups[]" value="{{ $g->id }}" class="mt-1"
                       @checked(in_array($g->id, $checkedGroups))>
                <span>
                    <b>{{ $g->name }}</b>
                    <span class="text-xs text-espresso">— {{ $g->modifiers->pluck('name')->implode(', ') ?: 'belum ada pilihan' }}</span>
                </span>
            </label>
        @empty
            <p class="text-sm text-espresso">
                Belum ada grup topping. <a href="{{ route('modifiers') }}" class="underline">Buat di sini</a>.
            </p>
        @endforelse
    </div>

    <label class="flex items-center gap-2">
        <input type="checkbox" name="is_active" value="1" @checked($isActive)> Produk aktif (tampil di kasir)
    </label>

    <button class="w-full bg-caramel text-white font-semibold rounded-lg py-3">Simpan</button>
</form>

@if ($product->exists)
    <form method="POST" action="{{ route('products.destroy', $product) }}" class="mt-4"
          onsubmit="return confirm('Hapus produk ini? Riwayat pesanan lama tetap aman.')">
        @csrf @method('DELETE')
        <button class="w-full bg-red-100 text-red-700 rounded-lg py-2 text-sm">Hapus produk</button>
    </form>
@endif
@endsection
