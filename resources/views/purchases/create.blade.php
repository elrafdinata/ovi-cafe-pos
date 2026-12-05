@extends('layouts.app')
@section('title', 'Pembelian Baru — OVI CAFE POS')

@section('content')
@php $input = 'w-full rounded-lg border border-cream bg-white px-3 py-2'; @endphp

<script>
function purchaseForm(cfg) {
    return {
        cfg: cfg,
        rows: cfg.rows,
        rp(n) { return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID'); },
        unit(id) { const i = this.cfg.ingredients.find(x => String(x.id) === String(id)); return i ? i.unit : ''; },
        get total() { return this.rows.reduce((s, r) => s + (parseInt(r.line_total) || 0), 0); },
        add() { this.rows.push({ ingredient_id: '', qty: '', line_total: '' }); },
        remove(i) { this.rows.splice(i, 1); if (!this.rows.length) this.add(); }
    };
}
</script>

<div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold">Pembelian baru</h2>
    <a href="{{ route('purchases') }}" class="text-sm text-espresso underline">← Kembali</a>
</div>

@if ($suppliers->isEmpty())
    <div class="bg-yellow-100 text-yellow-800 rounded-lg p-3 mb-3 text-sm">
        Belum ada supplier. <a href="{{ route('suppliers') }}" class="underline font-semibold">Tambahkan supplier dulu</a>.
    </div>
@elseif (count($cfg['ingredients']) === 0)
    <div class="bg-yellow-100 text-yellow-800 rounded-lg p-3 mb-3 text-sm">
        Belum ada bahan. <a href="{{ route('inventory') }}" class="underline font-semibold">Tambahkan bahan dulu</a>.
    </div>
@else
<form method="POST" action="{{ route('purchases.store') }}" x-data="purchaseForm(@js($cfg))" x-cloak class="space-y-3">
    @csrf

    <select name="supplier_id" required class="{{ $input }}">
        <option value="">— pilih supplier —</option>
        @foreach ($suppliers as $s)
            <option value="{{ $s->id }}" @selected((string) old('supplier_id') === (string) $s->id)>{{ $s->name }}</option>
        @endforeach
    </select>

    <div class="bg-white border border-cream rounded-xl p-3 space-y-3">
        <template x-for="(r, i) in rows" x-bind:key="i">
            <div class="border-b border-cream pb-3 last:border-0 last:pb-0 space-y-2">
                <div class="flex gap-2">
                    <select class="flex-1 min-w-0 rounded-lg border border-cream bg-white px-2 py-2 text-sm"
                            x-bind:name="'items[' + i + '][ingredient_id]'" x-model="r.ingredient_id" required>
                        <option value="">— pilih bahan —</option>
                        <template x-for="g in cfg.ingredients" x-bind:key="g.id">
                            <option x-bind:value="g.id" x-text="g.name + ' (' + g.unit + ')'" x-bind:selected="String(g.id) === String(r.ingredient_id)"></option>
                        </template>
                    </select>
                    <button type="button" class="text-red-600 px-2" x-on:click="remove(i)">🗑</button>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <input type="number" min="0" step="any" required placeholder="Jumlah dibeli"
                               class="w-full rounded-lg border border-cream bg-white px-2 py-2 text-sm"
                               x-bind:name="'items[' + i + '][qty]'" x-model="r.qty">
                        <div class="text-xs text-espresso" x-show="r.ingredient_id" x-text="'dalam ' + unit(r.ingredient_id)"></div>
                    </div>
                    <div>
                        <input type="number" min="0" step="1" required placeholder="Harga total (Rp)"
                               class="w-full rounded-lg border border-cream bg-white px-2 py-2 text-sm"
                               x-bind:name="'items[' + i + '][line_total]'" x-model="r.line_total">
                        <div class="text-xs text-espresso">total untuk baris ini</div>
                    </div>
                </div>
            </div>
        </template>
        <button type="button" x-on:click="add()" class="w-full bg-cream text-espresso rounded-lg py-2 text-sm">+ Tambah bahan</button>
    </div>

    <input type="text" name="notes" value="{{ old('notes') }}" maxlength="200" placeholder="Catatan (opsional, mis. nomor nota)" class="{{ $input }}">

    <div class="bg-cream rounded-xl p-3 flex justify-between font-bold">
        <span>Total</span><span x-text="rp(total)"></span>
    </div>
    <p class="text-xs text-espresso">Jumlah ditulis dalam <b>satuan bahan</b> (mis. gram). Contoh: beli 5 kg kopi seharga Rp 900.000 → jumlah <b>5000</b> (g), harga total <b>900000</b>.
       Stok baru bertambah setelah Anda menekan "Terima barang" di halaman pembelian.</p>

    <button class="w-full bg-caramel text-white font-semibold rounded-lg py-3">Simpan pembelian</button>
</form>
@endif
@endsection
