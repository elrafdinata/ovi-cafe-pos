@extends('layouts.app')
@section('title', 'Resep ' . $product->name . ' — OVI CAFE POS')

@section('content')
@php
    $canManage = auth()->user()->can_do('inventory.manage');
    $cfg = [
        'price'       => (int) $product->price,
        'ingredients' => $ingredients->map(fn ($i) => [
            'id' => $i->id, 'name' => $i->name, 'unit' => $i->unit, 'cost' => (float) $i->cost_per_unit,
        ])->values(),
        'rows'        => array_values(old('items', $product->recipeItems->map(fn ($r) => [
            'ingredient_id' => $r->ingredient_id, 'qty' => (float) $r->qty,
        ])->all())),
    ];
@endphp

<script>
function recipeForm(cfg) {
    return {
        cfg: cfg,
        rows: cfg.rows.length ? cfg.rows : [{ ingredient_id: '', qty: '' }],
        rp(n) { return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID'); },
        ing(id) { return this.cfg.ingredients.find(x => String(x.id) === String(id)); },
        unit(id) { const i = this.ing(id); return i ? i.unit : ''; },
        lineCost(r) { const i = this.ing(r.ingredient_id); return i ? (Number(r.qty) || 0) * i.cost : 0; },
        get hpp() { return this.rows.reduce((s, r) => s + this.lineCost(r), 0); },
        get margin() { return this.cfg.price - this.hpp; },
        get marginPct() { return this.cfg.price > 0 ? Math.round(this.margin / this.cfg.price * 100) : 0; },
        add() { this.rows.push({ ingredient_id: '', qty: '' }); },
        remove(i) { this.rows.splice(i, 1); if (!this.rows.length) this.add(); }
    };
}
</script>

<div class="flex items-center justify-between mb-2">
    <h2 class="text-xl font-bold">Resep &amp; HPP</h2>
    <a href="{{ route('products') }}" class="text-sm text-espresso underline">← Produk</a>
</div>
<div class="mb-3">
    <div class="font-semibold">{{ $product->name }}</div>
    <div class="text-sm text-espresso">Harga jual {{ \App\Support\Fmt::rp($product->price) }}</div>
</div>

<div class="bg-yellow-100 text-yellow-900 text-xs rounded-lg p-3 mb-3">
    Resep = bahan untuk <b>satu porsi</b>. Semua varian memakai resep yang sama, dan topping belum mengurangi stok.
    Setiap pesanan yang dikonfirmasi akan mengurangi stok bahan sesuai resep ini. Produk tanpa resep tidak mengurangi stok apa pun.
</div>

@if ($ingredients->isEmpty())
    <div class="bg-cream rounded-xl p-5 text-center text-espresso text-sm">
        Belum ada bahan aktif. <a href="{{ route('inventory') }}" class="underline font-semibold">Tambahkan bahan dulu</a>.
    </div>
@else
<form method="POST" action="{{ route('products.recipe.update', $product) }}" x-data="recipeForm(@js($cfg))" x-cloak class="space-y-3">
    @csrf @method('PUT')

    <div class="bg-white border border-cream rounded-xl p-3 space-y-2">
        <template x-for="(r, i) in rows" x-bind:key="i">
            <div class="grid grid-cols-12 gap-2 items-center">
                <select class="col-span-6 rounded-lg border border-cream bg-white px-2 py-2 text-sm"
                        x-bind:name="'items[' + i + '][ingredient_id]'" x-model="r.ingredient_id" @if (! $canManage) disabled @endif>
                    <option value="">— pilih bahan —</option>
                    <template x-for="g in cfg.ingredients" x-bind:key="g.id">
                        <option x-bind:value="g.id" x-text="g.name + ' (' + g.unit + ')'" x-bind:selected="String(g.id) === String(r.ingredient_id)"></option>
                    </template>
                </select>
                <input type="number" min="0" step="any" placeholder="Jumlah" class="col-span-3 rounded-lg border border-cream bg-white px-2 py-2 text-sm"
                       x-bind:name="'items[' + i + '][qty]'" x-model="r.qty" @if (! $canManage) disabled @endif>
                <div class="col-span-2 text-xs text-espresso" x-text="unit(r.ingredient_id)"></div>
                @if ($canManage)
                    <button type="button" class="col-span-1 text-red-600" x-on:click="remove(i)">🗑</button>
                @endif
                <div class="col-span-12 text-xs text-espresso -mt-1" x-show="r.ingredient_id && Number(r.qty) > 0"
                     x-text="'Biaya: ' + rp(lineCost(r))"></div>
            </div>
        </template>
        @if ($canManage)
            <button type="button" x-on:click="add()" class="w-full bg-cream text-espresso rounded-lg py-2 text-sm">+ Tambah bahan</button>
        @endif
    </div>

    <div class="bg-cream rounded-xl p-3 text-sm space-y-1">
        <div class="flex justify-between"><span>Harga jual</span><span x-text="rp(cfg.price)"></span></div>
        <div class="flex justify-between"><span>HPP (biaya bahan)</span><span class="font-semibold" x-text="rp(hpp)"></span></div>
        <div class="flex justify-between font-bold border-t border-white pt-1">
            <span>Margin</span>
            <span x-bind:class="margin < 0 ? 'text-red-700' : 'text-green-700'" x-text="rp(margin) + ' (' + marginPct + '%)'"></span>
        </div>
        <p class="text-xs text-espresso">HPP memakai harga rata-rata bahan saat ini. Belum termasuk biaya operasional.</p>
    </div>

    @if ($canManage)
        <button class="w-full bg-caramel text-white font-semibold rounded-lg py-3">Simpan resep</button>
    @endif
</form>
@endif
@endsection
