@extends('layouts.app')
@section('title', 'Pisah bill ' . $order->order_number . ' — OVI CAFE POS')

@section('content')
<script>if (window.top !== window.self) { document.documentElement.classList.add('ovi-embed'); }</script>
@php
    // Langkah 12: pisah bill pesanan yang BELUM DIBAYAR. Angka di layar hanya pratinjau; server menghitung ulang.
    $rows = [];
    foreach ($order->items as $it) {
        $rows[$it->id] = [
            'unit' => (int) $it->unit_price,
            'qty'  => (int) $it->qty,
            'move' => (int) old('moves.' . $it->id, 0),
        ];
    }
    $cfg = [
        'rows'     => $rows,
        'subtotal' => (int) $order->subtotal,
        'discount' => (int) $order->discount,
        'service'  => (float) \App\Models\Setting::get('service_percent', 0),
        'tax'      => (float) \App\Models\Setting::get('tax_percent', 0),
    ];
@endphp

<style>
    .split-wrap { display: grid; grid-template-columns: minmax(0, 1fr); gap: .75rem; align-items: start; }
    .split-items { display: grid; grid-template-columns: minmax(0, 1fr); gap: .6rem; }
    @media (min-width: 768px) {
        .split-wrap { grid-template-columns: minmax(0, 1fr) 20rem; gap: 1rem; }
        .split-side { position: sticky; top: 5.5rem; }
    }
    @media (min-width: 1024px) { .split-items { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .split-btn { width: 3rem; height: 3rem; border-radius: .75rem; background: #f2e8d8; font-weight: 700; font-size: 1.25rem; border: 2px solid transparent; }
</style>

<script>
function orderSplit(cfg) {
    return {
        rows: cfg.rows, busy: false,

        rp(n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); },
        step(id, d) { const r = this.rows[id]; r.move = Math.max(0, Math.min(r.qty, Number(r.move || 0) + d)); },
        all(id) { this.rows[id].move = this.rows[id].qty; },
        none(id) { this.rows[id].move = 0; },

        get totalQty() { return Object.values(this.rows).reduce((s, r) => s + r.qty, 0); },
        get movedQty() { return Object.values(this.rows).reduce((s, r) => s + Number(r.move || 0), 0); },
        get subNew() { return Object.values(this.rows).reduce((s, r) => s + r.unit * Number(r.move || 0), 0); },
        get subOld() { return Object.values(this.rows).reduce((s, r) => s + r.unit * (r.qty - Number(r.move || 0)), 0); },
        get discNew() {
            const d = cfg.subtotal > 0 ? Math.round(cfg.discount * this.subNew / cfg.subtotal) : 0;
            return Math.min(d, this.subNew);
        },
        get discOld() { return Math.min(Math.max(0, cfg.discount - this.discNew), this.subOld); },
        calc(sub, disc) {
            const base = Math.max(0, sub - disc);
            const service = Math.round(base * cfg.service / 100);
            const tax = Math.round((base + service) * cfg.tax / 100);
            return base + service + tax;
        },
        get totalNew() { return this.calc(this.subNew, this.discNew); },
        get totalOld() { return this.calc(this.subOld, this.discOld); },
        get canSave() { return this.movedQty >= 1 && this.movedQty < this.totalQty && !this.busy; },
        get hint() {
            if (this.movedQty < 1) return 'Ketuk + pada item yang mau dipindah ke bill baru.';
            if (this.movedQty >= this.totalQty) return 'Sisakan minimal satu porsi di bill asal.';
            return '';
        }
    };
}
</script>

<div x-data="orderSplit(@js($cfg))" x-cloak>

    <div class="mb-3">
        <h2 class="text-xl font-bold">Pisah bill</h2>
        <div class="text-sm text-espresso">
            <b>{{ $order->order_number }}</b>
            · {{ \App\Support\Label::service($order->service_type) }}@if ($order->table) · {{ $order->table->label }}@endif
            @if ($order->customer_name) · {{ $order->customer_name }}@endif
        </div>
    </div>

    <div class="bg-cream text-espresso text-xs rounded-lg p-3 mb-3">
        Pilih porsi yang pindah ke <b>bill baru</b>. Kedua bill belum dibayar dan dibayar sendiri-sendiri.
        Meja dan nama pelanggan disalin. Dapur tidak perlu dicetak ulang karena pesanannya sudah masuk.
    </div>

    <form method="POST" action="{{ route('orders.split.store', $order) }}" x-on:submit="busy = true">
        <input type="hidden" name="di_panel" id="di-panel" value="0">
        <script>if (window.top !== window.self) { document.getElementById('di-panel').value = '1'; }</script>
        @csrf
        <div class="split-wrap">

            {{-- Daftar item --}}
            <div class="split-items">
                @foreach ($order->items as $it)
                    <div class="bg-white border-2 rounded-xl p-3"
                         x-bind:class="Number(rows[{{ $it->id }}].move) > 0 ? 'border-caramel' : 'border-cream'">
                        <div class="flex justify-between items-start gap-2">
                            <div class="min-w-0">
                                <div class="font-bold">
                                    {{ $it->name_snapshot }}@if ($it->variant_snapshot) <span class="font-normal text-sm">({{ $it->variant_snapshot }})</span>@endif
                                </div>
                                @if ($it->modifiers->count())
                                    <div class="text-xs text-espresso">+ {{ $it->modifiers->pluck('name_snapshot')->implode(', ') }}</div>
                                @endif
                                @if ($it->notes)
                                    <div class="text-xs text-espresso">Catatan: {{ $it->notes }}</div>
                                @endif
                                <div class="text-xs text-espresso mt-0.5">Rp {{ number_format($it->unit_price, 0, ',', '.') }} × {{ $it->qty }}</div>
                            </div>
                            <div class="text-sm text-espresso whitespace-nowrap">
                                Tinggal <b x-text="rows[{{ $it->id }}].qty - Number(rows[{{ $it->id }}].move || 0)"></b>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 mt-3">
                            <div class="text-sm font-medium">Pindah ke bill baru</div>
                            <div class="flex items-center gap-2">
                                <button type="button" class="split-btn text-espresso" x-on:click="step({{ $it->id }}, -1)" aria-label="Kurangi">−</button>
                                <input type="number" inputmode="numeric" min="0" max="{{ $it->qty }}" name="moves[{{ $it->id }}]"
                                       x-model.number="rows[{{ $it->id }}].move" readonly
                                       class="text-center font-bold text-lg rounded-xl border border-cream bg-white" style="width:3.5rem;height:3rem">
                                <button type="button" class="split-btn text-espresso" x-on:click="step({{ $it->id }}, 1)" aria-label="Tambah">+</button>
                            </div>
                        </div>
                        @if ($it->qty > 1)
                            <div class="flex gap-2 mt-2">
                                <button type="button" x-on:click="all({{ $it->id }})" class="rounded-full bg-cream text-espresso text-xs font-semibold px-3 py-2">Pindah semua ({{ $it->qty }})</button>
                                <button type="button" x-on:click="none({{ $it->id }})" class="rounded-full bg-cream text-espresso text-xs font-semibold px-3 py-2">Batal</button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Pratinjau dua bill --}}
            <div class="split-side">
                <div class="bg-white border border-cream rounded-xl p-3 text-sm space-y-3">
                    <div>
                        <div class="text-xs text-espresso">Bill asal</div>
                        <div class="font-bold">{{ $order->order_number }}</div>
                        <div class="flex justify-between mt-1"><span x-text="(totalQty - movedQty) + ' porsi'"></span><span class="font-bold" x-text="rp(totalOld)"></span></div>
                    </div>
                    <div style="border-top:1px dashed #d9c9ad"></div>
                    <div>
                        <div class="text-xs text-espresso">Bill baru</div>
                        <div class="font-bold">Nomor dibuat otomatis</div>
                        <div class="flex justify-between mt-1"><span x-text="movedQty + ' porsi'"></span><span class="font-bold" x-text="rp(totalNew)"></span></div>
                    </div>
                    @if ($order->discount > 0)
                        <div class="text-xs text-espresso">Diskon manual dibagi sebanding nilai item di tiap bill.</div>
                    @endif
                    <div class="text-xs text-espresso">Pajak/service dihitung per bill, jadi jumlah kedua bill bisa selisih beberapa rupiah dari total awal (Rp {{ number_format($order->total, 0, ',', '.') }}).</div>
                </div>

                <div class="text-sm text-red-700 mt-3" x-show="hint" x-text="hint" style="display:none"></div>

                <div class="mt-3" style="display:grid;grid-template-columns:1fr 2fr;gap:.5rem">
                    <a href="{{ route('orders.show', $order) }}" class="text-espresso font-semibold text-center"
                       style="display:block;border:2px solid currentColor;background:transparent;border-radius:.75rem;padding:.9rem .5rem">Batal</a>
                    <button type="submit" x-bind:disabled="!canSave"
                            x-bind:class="canSave ? 'bg-espresso text-cream' : 'bg-gray-300 text-white'"
                            class="font-bold rounded-xl" style="padding:.9rem .5rem">
                        <span x-show="!busy">Pisahkan bill</span><span x-show="busy" style="display:none">Memisahkan…</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
