@extends('layouts.app')
@section('title', 'Ubah ' . $order->order_number . ' — OVI CAFE POS')

@section('content')
<script>if (window.top !== window.self) { document.documentElement.classList.add('ovi-embed'); }</script>
@php
    // Langkah 11: ubah isi pesanan yang BELUM DIBAYAR. Server menghitung ulang total dan stok; angka di layar hanya pratinjau.
    $input = 'w-full rounded-lg border border-cream bg-white px-3 py-2';
    $inKitchen = in_array($order->status, ['PREPARING', 'READY'], true);
    $rows = [];
    foreach ($order->items as $it) {
        $rows[$it->id] = [
            'unit'  => (int) $it->unit_price,
            'qty0'  => (int) $it->qty,
            'qty'   => (int) old('items.' . $it->id . '.qty', $it->qty),
            'notes' => (string) old('items.' . $it->id . '.notes', $it->notes ?? ''),
            'notes0'=> (string) ($it->notes ?? ''),
        ];
    }
    $cfg = [
        'rows'     => $rows,
        'discount' => (int) $order->discount,
        'service'  => (float) \App\Models\Setting::get('service_percent', 0),
        'tax'      => (float) \App\Models\Setting::get('tax_percent', 0),
        'total0'   => (int) $order->total,
        'kitchen'  => $inKitchen,
        'reason'   => (string) old('reason', ''),
        'name0'    => (string) ($order->customer_name ?? ''),
        'name'     => (string) old('customer_name', $order->customer_name ?? ''),
    ];
@endphp

<script>
function orderEdit(cfg) {
    return {
        rows: cfg.rows, reason: cfg.reason, total0: cfg.total0, name: cfg.name, name0: cfg.name0, busy: false,

        rp(n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); },
        step(id, d) {
            const r = this.rows[id];
            r.qty = Math.max(0, Math.min(99, Number(r.qty || 0) + d));
        },
        remove(id) { this.rows[id].qty = 0; },
        restore(id) { this.rows[id].qty = this.rows[id].qty0; },

        get remaining() { return Object.values(this.rows).filter(r => Number(r.qty) > 0).length; },
        get subtotal() { return Object.values(this.rows).reduce((s, r) => s + r.unit * Number(r.qty || 0), 0); },
        get discount() { return Math.min(cfg.discount, this.subtotal); },
        get total() {
            const base = Math.max(0, this.subtotal - this.discount);
            const service = Math.round(base * cfg.service / 100);
            const tax = Math.round((base + service) * cfg.tax / 100);
            return base + service + tax;
        },
        get changed() {
            return Object.values(this.rows).some(r => Number(r.qty) !== r.qty0) || this.notesChanged || this.nameChanged;
        },
        get nameChanged() { return (this.name || '').trim() !== (this.name0 || '').trim(); },
        get notesChanged() { return Object.values(this.rows).some(r => (r.notes || '').trim() !== (r.notes0 || '').trim()); },
        get reduced() { return Object.values(this.rows).some(r => Number(r.qty) < r.qty0); },
        get needReason() { return cfg.kitchen && this.reduced; },
        get canSave() { return this.changed && this.remaining > 0 && !this.busy && (!this.needReason || this.reason.trim() !== ''); },
        get hint() {
            if (!this.changed) return 'Ubah jumlah, hapus item, isi catatan, atau ubah nama.';
            if (this.remaining < 1) return 'Pesanan tidak boleh kosong. Untuk membatalkan semuanya, pakai Batalkan pesanan.';
            if (this.needReason && this.reason.trim() === '') return 'Isi alasan pengurangan (pesanan sudah masuk dapur).';
            return '';
        }
    };
}
</script>

<div x-data="orderEdit(@js($cfg))" x-cloak>

    <div class="mb-3">
        <h2 class="text-xl font-bold">Ubah pesanan</h2>
        <div class="text-sm text-espresso">
            <b>{{ $order->order_number }}</b>
            · {{ \App\Support\Label::service($order->service_type) }}@if ($order->table) · {{ $order->table->label }}@endif
            @if ($order->customer_name) · {{ $order->customer_name }}@endif
        </div>
    </div>

    <div class="bg-cream text-espresso text-xs rounded-lg p-3 mb-3">
        Hanya pesanan yang belum dibayar. Total dan stok dihitung ulang oleh server saat disimpan.
        @if ($inKitchen) Pesanan ini sudah masuk dapur, jadi mengurangi atau menghapus item wajib diberi alasan. @endif
    </div>

    <form method="POST" action="{{ route('orders.update', $order) }}" x-on:submit="busy = true">
        @csrf

        <div class="mb-3">
            <label for="customer_name" class="block text-sm font-medium mb-1">Nama pelanggan <span class="text-espresso font-normal">(opsional)</span></label>
            <input id="customer_name" type="text" name="customer_name" x-model="name" maxlength="100" autocomplete="off"
                   placeholder="Mis. Budi / Meja dekat jendela" class="{{ $input }}">
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(20rem,1fr));gap:.6rem;align-items:start">
        @foreach ($order->items as $it)
            <div class="bg-white border-2 rounded-xl p-3"
                 x-bind:class="Number(rows[{{ $it->id }}].qty) === 0 ? 'border-red-300' : (Number(rows[{{ $it->id }}].qty) !== rows[{{ $it->id }}].qty0 ? 'border-caramel' : 'border-cream')">
                <div class="flex justify-between items-start gap-2">
                    <div class="min-w-0">
                        <div class="font-bold" x-bind:style="Number(rows[{{ $it->id }}].qty) === 0 ? 'text-decoration:line-through;opacity:.55' : ''">
                            {{ $it->name_snapshot }}@if ($it->variant_snapshot) <span class="font-normal text-sm">({{ $it->variant_snapshot }})</span>@endif
                        </div>
                        @if ($it->modifiers->count())
                            <div class="text-xs text-espresso">+ {{ $it->modifiers->pluck('name_snapshot')->implode(', ') }}</div>
                        @endif
                        <div class="text-xs text-espresso mt-0.5">Rp {{ number_format($it->unit_price, 0, ',', '.') }} / porsi</div>
                    </div>
                    <div class="font-bold whitespace-nowrap" x-text="rp(rows[{{ $it->id }}].unit * Number(rows[{{ $it->id }}].qty || 0))"></div>
                </div>

                <div class="flex items-center justify-between gap-2 mt-3">
                    <div class="flex items-center gap-2" x-show="Number(rows[{{ $it->id }}].qty) > 0">
                        <button type="button" x-on:click="step({{ $it->id }}, -1)" aria-label="Kurangi"
                                class="rounded-xl bg-cream text-espresso font-bold text-xl" style="width:3rem;height:3rem;border:2px solid transparent">−</button>
                        <input type="number" inputmode="numeric" min="0" max="99" name="items[{{ $it->id }}][qty]" x-model.number="rows[{{ $it->id }}].qty"
                               class="text-center font-bold text-lg rounded-xl border border-cream bg-white" style="width:4rem;height:3rem">
                        <button type="button" x-on:click="step({{ $it->id }}, 1)" aria-label="Tambah"
                                class="rounded-xl bg-cream text-espresso font-bold text-xl" style="width:3rem;height:3rem;border:2px solid transparent">+</button>
                    </div>
                    <div class="text-sm text-red-700 font-semibold" x-show="Number(rows[{{ $it->id }}].qty) === 0" style="display:none">Akan dihapus</div>

                    <div class="flex gap-2 ml-auto">
                        <button type="button" x-show="Number(rows[{{ $it->id }}].qty) > 0" x-on:click="remove({{ $it->id }})"
                                class="rounded-xl text-red-700 font-semibold text-sm px-3"
                                style="height:3rem;border:2px solid currentColor;background:transparent">Hapus</button>
                        <button type="button" x-show="Number(rows[{{ $it->id }}].qty) === 0" style="display:none;height:3rem;border:2px solid currentColor;background:transparent" x-on:click="restore({{ $it->id }})"
                                class="rounded-xl text-espresso font-semibold text-sm px-3">Batal hapus</button>
                    </div>
                </div>

                <input type="text" name="items[{{ $it->id }}][notes]" x-model="rows[{{ $it->id }}].notes" maxlength="150" placeholder="Catatan item (opsional)"
                       autocomplete="off" class="mt-3 {{ $input }}" x-show="Number(rows[{{ $it->id }}].qty) > 0">
            </div>
        @endforeach
        </div>

        {{-- Ringkasan total (pratinjau) --}}
        <div class="bg-white border border-cream rounded-xl p-3 mt-3 text-sm space-y-1">
            <div class="flex justify-between"><span>Total sekarang</span><span>Rp {{ number_format($order->total, 0, ',', '.') }}</span></div>
            <div class="flex justify-between font-bold text-lg">
                <span>Total baru</span><span x-text="rp(total)"></span>
            </div>
            <div class="text-xs text-espresso" x-show="total !== total0" style="display:none"
                 x-text="(total < total0 ? 'Turun ' : 'Naik ') + rp(Math.abs(total - total0))"></div>
            @if ($order->discount > 0)
                <div class="text-xs text-espresso">Diskon manual pesanan ini tetap sebesar nominalnya.</div>
            @endif
        </div>

        {{-- Alasan pengurangan --}}
        <div class="mt-3" x-show="reduced" style="display:none">
            <label class="block text-sm font-medium mb-1">
                Alasan pengurangan <span x-show="needReason" class="text-red-700">*</span>
                <span x-show="!needReason" class="text-espresso font-normal">(opsional)</span>
            </label>
            <input type="text" name="reason" x-model="reason" maxlength="150" autocomplete="off" placeholder="Mis. salah pesan" class="{{ $input }}">
            <div class="flex flex-wrap gap-2 mt-2">
                @foreach (['Salah pesan', 'Pelanggan batal pesan', 'Menu habis', 'Salah input kasir'] as $r)
                    <button type="button" x-on:click="reason = '{{ $r }}'" class="rounded-full bg-cream text-espresso text-xs font-semibold px-3 py-2">{{ $r }}</button>
                @endforeach
            </div>
        </div>
        <div class="text-sm text-red-700 mt-3" x-show="hint" x-text="hint" style="display:none"></div>

        <div class="mt-3" style="display:grid;grid-template-columns:1fr 2fr;gap:.5rem">
            <a href="{{ route('orders.show', $order) }}" class="text-espresso font-semibold text-center"
               style="display:block;border:2px solid currentColor;background:transparent;border-radius:.75rem;padding:.9rem .5rem">Batal</a>
            <button type="submit" x-bind:disabled="!canSave"
                    x-bind:class="canSave ? 'bg-espresso text-cream' : 'bg-gray-300 text-white'"
                    class="font-bold rounded-xl" style="padding:.9rem .5rem">
                <span x-show="!busy">Simpan perubahan</span><span x-show="busy" style="display:none">Menyimpan…</span>
            </button>
        </div>

        @if (auth()->user()->can_do('pos.use'))
            <div class="bg-cream text-espresso text-xs rounded-lg p-3 mt-3">
                Mau menambah item baru? Buka <a href="{{ route('pos') }}" target="_top" class="underline font-semibold">Kasir</a>, ketuk
                <b>Belum dibayar</b>, lalu <b>Tambah pesanan</b> pada {{ $order->order_number }}.
            </div>
        @endif
    </form>
</div>
@endsection
