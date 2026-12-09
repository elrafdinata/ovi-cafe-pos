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

<h2 class="text-xl font-bold mb-4">{{ $product->exists ? 'Ubah Produk' : 'Produk Baru' }}</h2>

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

    <div x-data="oviImg(@js($product->image_url))">
        <label class="block text-sm font-medium mb-1">Gambar produk</label>
        <div class="flex items-center gap-3">
            <div class="shrink-0 w-24 h-24 rounded-2xl bg-cream overflow-hidden flex items-center justify-center text-espresso/50">
                <template x-if="src"><img :src="src" alt="" class="w-full h-full object-cover"></template>
                <template x-if="!src">{!! \App\Support\Icon::svg('product', 'w-9 h-9') !!}</template>
            </div>
            <div class="min-w-0 flex-1">
                <label class="flex items-center justify-center bg-cream text-espresso font-semibold rounded-xl py-3 cursor-pointer">
                    <span x-text="src ? 'Ganti gambar' : 'Pilih gambar'">Pilih gambar</span>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="sr-only" x-ref="file" @change="pick($event)">
                </label>
                <p class="text-xs mt-1.5" :class="err ? 'text-red-600' : 'text-espresso'" x-text="err || info">JPG, PNG, atau WebP. Otomatis diperkecil.</p>
            </div>
        </div>
        @if ($product->image_url)
            <label class="flex items-center gap-2 text-sm mt-2"><input type="checkbox" name="remove_image" value="1"> Hapus gambar saat ini</label>
        @endif
    </div>

    <script>
    // Memilih gambar: pratinjau langsung + diperkecil otomatis (maks 1280 px, JPEG) agar lolos batas 2 MB.
    document.addEventListener('alpine:init', function () {
        Alpine.data('oviImg', function (initial) {
            return {
                src: initial || null,
                err: '',
                info: 'JPG, PNG, atau WebP. Otomatis diperkecil.',
                shrink: function (f) {
                    return new Promise(function (resolve) {
                        var url = URL.createObjectURL(f), im = new Image();
                        im.onload = function () {
                            var r = Math.min(1, 1280 / Math.max(im.width, im.height));
                            if (r === 1 && f.size <= 1500000) { URL.revokeObjectURL(url); return resolve(f); }
                            var c = document.createElement('canvas');
                            c.width = Math.max(1, Math.round(im.width * r));
                            c.height = Math.max(1, Math.round(im.height * r));
                            var x = c.getContext('2d');
                            x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height);
                            x.drawImage(im, 0, 0, c.width, c.height);
                            c.toBlob(function (b) {
                                URL.revokeObjectURL(url);
                                resolve(b ? new File([b], (f.name.replace(/\.[^.]+$/, '') || 'gambar') + '.jpg', { type: 'image/jpeg' }) : f);
                            }, 'image/jpeg', 0.85);
                        };
                        im.onerror = function () { URL.revokeObjectURL(url); resolve(f); };
                        im.src = url;
                    });
                },
                pick: async function (e) {
                    var input = e.target, f = input.files && input.files[0];
                    this.err = '';
                    if (!f) return;
                    if (!/^image\/(jpeg|png|webp)$/.test(f.type)) {
                        this.err = 'Format harus JPG, PNG, atau WebP.'; input.value = ''; return;
                    }
                    var nf = await this.shrink(f);
                    if (nf !== f) {
                        try { var dt = new DataTransfer(); dt.items.add(nf); input.files = dt.files; } catch (x) { nf = f; }
                    }
                    if (nf.size > 2 * 1024 * 1024) {
                        this.err = 'Gambar masih terlalu besar (maks 2 MB). Pilih gambar lain.'; input.value = ''; return;
                    }
                    this.src = URL.createObjectURL(nf);
                    this.info = nf.name + ' · ' + Math.max(1, Math.round(nf.size / 1024)) + ' KB';
                }
            };
        });
    });
    </script>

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
