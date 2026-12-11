@extends('layouts.app')
@section('title', 'Pesanan — OVI CAFE POS')

@section('content')
@php
    $tabs = ['active' => 'Aktif', 'today' => 'Per tanggal', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan'];

    // Langkah 8z (halaman Pesanan): data untuk mode "Pilih" (satukan pesanan belum dibayar).
    // Aturan SAMA dengan server (OrderService::mergeUnpaid): belum dibayar, status Dikonfirmasi/Diproses/Siap, tanpa voucher.
    $canMerge = auth()->user()->can_do('pos.use');
    $mergeItems = [];
    $reasons = [];
    foreach ($orders as $o) {
        $reason = null;
        if ($o->payment_status !== 'UNPAID') {
            $reason = 'Sudah dibayar';
        } elseif ($o->status === 'PENDING') {
            $reason = 'Belum dikonfirmasi';
        } elseif (! in_array($o->status, ['CONFIRMED', 'PREPARING', 'READY'], true)) {
            $reason = $o->status === 'CANCELLED' ? 'Sudah dibatalkan' : 'Sudah selesai';
        } elseif ($o->voucher_id) {
            $reason = 'Memakai voucher';
        }
        $reasons[$o->id] = $reason;
        $mergeItems[] = [
            'id'     => $o->id,
            'number' => $o->order_number,
            'where'  => trim(($o->table ? 'Meja ' . $o->table->label : \App\Support\Label::service($o->service_type))
                        . ($o->customer_name ? ' · ' . $o->customer_name : '')),
            'total'  => (int) $o->total,
            'ok'     => $reason === null,
        ];
    }
    $eligibleCount = collect($mergeItems)->where('ok', true)->count();
    $showMerge = $canMerge && $eligibleCount >= 2;
@endphp

<script>
function ordersMerge(items) {
  return {
    items: items, mode: false, sel: [], confirm: false, busy: false, err: '', ok: '',

    init() {
      try {
        const m = sessionStorage.getItem('ovi_merge_ok');
        if (m) {
          this.ok = m;
          sessionStorage.removeItem('ovi_merge_ok');
          setTimeout(() => { this.ok = ''; }, 8000);
        }
      } catch (e) {}
    },

    rp(n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); },
    can(id) { const o = this.items.find(x => x.id === id); return !!(o && o.ok); },
    get chosen() { return this.items.filter(o => this.sel.includes(o.id)).sort((a, b) => a.id - b.id); },
    get dest() { return this.chosen[0] || null; },
    get sum() { return this.chosen.reduce((s, o) => s + Number(o.total || 0), 0); },

    start() { this.mode = true; this.sel = []; this.err = ''; this.ok = ''; this.confirm = false; },
    stop() { this.mode = false; this.sel = []; this.err = ''; this.confirm = false; },

    toggle(id) {
      if (!this.can(id) || this.busy) return;
      this.err = '';
      if (this.sel.includes(id)) { this.sel = this.sel.filter(i => i !== id); return; }
      if (this.sel.length >= 10) { this.err = 'Maksimal 10 pesanan sekali satukan.'; return; }
      this.sel = [...this.sel, id];
    },

    tap(ev, id) {
      if (!this.mode) return;
      ev.preventDefault();
      this.toggle(id);
    },

    cardClass(id) {
      if (this.mode && this.sel.includes(id)) return 'border-caramel';
      if (this.mode && !this.can(id)) return 'border-cream opacity-50';
      return 'border-cream';
    },

    ask() { if (this.sel.length >= 2 && !this.busy) { this.err = ''; this.confirm = true; } },

    async doMerge() {
      if (this.busy || this.chosen.length < 2) return;
      this.busy = true; this.err = '';
      const ids = this.chosen.map(o => o.id);
      try {
        const res = await fetch(@json(route('pos.orders.merge')), {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json', 'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
          },
          body: JSON.stringify({ ids: ids })
        });
        let data = {};
        try { data = await res.json(); } catch (e) {}
        if (res.ok && data.ok) {
          const msg = data.order.merged.join(' + ') + ' disatukan ke ' + data.order.number
            + ' (' + data.order.qty + ' porsi dipindah). Total baru ' + this.rp(data.order.total) + '.';
          try { sessionStorage.setItem('ovi_merge_ok', msg); } catch (e) {}
          this.mode = false; this.confirm = false; this.sel = [];
          location.reload();
          return;
        }
        this.confirm = false;
        if (res.status === 419) { this.err = 'Sesi habis. Muat ulang halaman lalu coba lagi.'; }
        else if (data.errors) { this.err = Object.values(data.errors).flat().join(' '); }
        else { this.err = data.message || ('Gagal menyatukan pesanan (kode ' + res.status + ').'); }
      } catch (e) {
        this.confirm = false;
        this.err = 'Tidak dapat terhubung ke server. Periksa Wi-Fi lalu coba lagi.';
      }
      this.busy = false;
    }
  };
}
</script>

<div x-data="ordersMerge({{ \Illuminate\Support\Js::from($mergeItems) }})">

<div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold">Pesanan</h2>
    @if ($showMerge)
        <button type="button" x-show="!mode" x-on:click="start()"
                class="rounded-full bg-cream text-espresso px-4 py-2 text-sm font-semibold">Pilih</button>
        <button type="button" x-show="mode" style="display:none" x-on:click="stop()"
                class="rounded-full bg-espresso text-cream px-4 py-2 text-sm font-semibold">Batal</button>
    @endif
</div>

{{-- Pesan hasil / galat satukan pesanan --}}
<div x-show="ok" style="display:none" class="mb-3 bg-green-100 text-green-800 text-sm rounded-lg p-3" x-text="ok"></div>
<div x-show="err" style="display:none" class="mb-3 bg-red-100 text-red-800 text-sm rounded-lg p-3" x-text="err"></div>
<div x-show="mode" style="display:none" class="mb-3 bg-cream text-espresso text-xs rounded-lg p-3">
    Ketuk pesanan yang mau disatukan (belum dibayar, bukan voucher). Pesanan paling lama menjadi tujuan; meja dan jenis layanan mengikuti pesanan tujuan.
</div>

{{-- Penanda: selama mode Pilih, pembaruan otomatis daftar dijeda (ovi-fast.js melewati halaman yang punya jendela terbuka) --}}
<template x-if="mode"><div class="fixed inset-0 z-50" style="display:none;pointer-events:none"></div></template>

<div class="flex gap-2 overflow-x-auto mb-3 text-sm">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('orders', ['tab' => $key, 'date' => $date]) }}"
           class="px-4 py-2 rounded-full whitespace-nowrap {{ ($tab === $key && $q === '') ? 'bg-espresso text-cream' : 'bg-cream text-espresso' }}">{{ $label }}</a>
    @endforeach
</div>

<form method="GET" action="{{ route('orders') }}" class="flex gap-2 mb-4">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <input type="text" name="q" value="{{ $q }}" placeholder="Cari nomor / nama / HP…"
           class="flex-1 min-w-0 rounded-lg border border-cream bg-white px-3 py-2">
    @if ($tab !== 'active')
        <input type="date" name="date" value="{{ $date }}" class="rounded-lg border border-cream bg-white px-2 py-2">
    @endif
    <button class="bg-espresso text-cream px-4 rounded-lg">Cari</button>
</form>

@if ($q !== '')
    <p class="text-xs text-espresso mb-2">Hasil pencarian "{{ $q }}" (semua tanggal dan status).</p>
@endif

@forelse ($orders as $o)
    <div class="bg-white border-2 rounded-xl mb-2 overflow-hidden" x-bind:class="cardClass({{ $o->id }})">
        <a href="{{ route('orders.show', $o) }}" class="block p-3" x-on:click="tap($event, {{ $o->id }})">
            <div class="flex items-start gap-3">
                @if ($showMerge)
                    <span x-show="mode && can({{ $o->id }})" style="display:none;width:1.5rem;height:1.5rem"
                          class="shrink-0 mt-0.5 rounded-md border-2 flex items-center justify-center text-sm font-bold leading-none"
                          x-bind:class="sel.includes({{ $o->id }}) ? 'bg-caramel border-caramel text-white' : 'bg-white border-espresso text-transparent'">✓</span>
                @endif
                <div class="flex-1 min-w-0">
                    <div class="flex justify-between items-start">
                        <div class="font-bold">{{ $o->order_number }}</div>
                        <div class="text-xs text-espresso">{{ $o->created_at->format('d/m H:i') }}</div>
                    </div>
                    <div class="text-xs text-espresso mt-1">
                        {{ \App\Support\Label::service($o->service_type) }}
                        @if ($o->table) · {{ $o->table->label }} @endif
                        @if ($o->customer_name) · {{ $o->customer_name }} @endif
                        · {{ $o->items_count }} item
                    </div>
                    <div class="flex justify-between items-center mt-2">
                        <div class="flex gap-1">
                            <span class="text-xs rounded px-2 py-0.5 {{ \App\Support\Label::statusClass($o->status) }}">{{ \App\Support\Label::status($o->status) }}</span>
                            <span class="text-xs rounded px-2 py-0.5 {{ \App\Support\Label::paymentClass($o->payment_status) }}">{{ \App\Support\Label::payment($o->payment_status) }}</span>
                        </div>
                        <div class="font-bold text-espresso">Rp {{ number_format($o->total, 0, ',', '.') }}</div>
                    </div>
                    @if ($showMerge && $reasons[$o->id])
                        <div x-show="mode" style="display:none" class="text-xs text-espresso mt-1">Tidak bisa disatukan: {{ $reasons[$o->id] }}.</div>
                    @endif
                </div>
            </div>
        </a>
    </div>
@empty
    <div class="bg-cream rounded-xl p-6 text-center text-espresso">
        <div class="text-4xl mb-2">📋</div>
        Tidak ada pesanan.
    </div>
@endforelse

{{-- Jarak agar kartu terakhir tidak tertutup bilah bawah --}}
<div x-show="mode" style="display:none;height:9rem"></div>

{{-- Bilah bawah mode Pilih --}}
<div x-show="mode" style="display:none;z-index:45;padding-bottom:calc(0.75rem + env(safe-area-inset-bottom))"
     class="fixed bottom-0 inset-x-0 bg-warm border-t border-cream px-4 pt-3">
    <div class="max-w-lg mx-auto">
        <div class="text-xs text-espresso mb-2" x-show="sel.length === 0">Ketuk 2 pesanan atau lebih.</div>
        <div class="text-xs text-espresso mb-2" x-show="sel.length === 1">Pilih 1 pesanan lagi.</div>
        <div class="text-xs text-espresso mb-2" x-show="sel.length >= 2">
            Disatukan ke <b x-text="dest ? dest.number : ''"></b> (pesanan paling lama)
        </div>
        <div class="flex gap-2">
            <button type="button" x-on:click="stop()" class="rounded-xl px-4 py-3 text-sm font-semibold text-espresso"
                    style="border:2px solid currentColor;background:transparent">Batal</button>
            <button type="button" x-on:click="ask()" x-bind:disabled="sel.length < 2 || busy"
                    x-bind:class="sel.length >= 2 ? 'bg-espresso text-cream' : 'bg-gray-300 text-white'"
                    class="flex-1 rounded-xl py-3 font-bold text-sm">
                <span x-show="sel.length >= 2" x-text="'Satukan (' + sel.length + ') · ' + rp(sum)"></span>
                <span x-show="sel.length < 2">Satukan</span>
            </button>
        </div>
    </div>
</div>

{{-- Konfirmasi (tanpa kelas z-50 agar tidak menghentikan pembaruan otomatis di luar mode Pilih) --}}
<div x-show="confirm" style="display:none;z-index:60" class="fixed inset-0 bg-black/50 flex items-end sm:items-center justify-center"
     x-on:click.self="if (!busy) confirm = false">
    <div class="bg-warm rounded-t-2xl sm:rounded-2xl p-4 w-full max-w-lg max-h-[90vh] overflow-y-auto"
         style="padding-bottom: calc(1rem + env(safe-area-inset-bottom))">
        <div class="text-lg font-bold mb-2">Satukan pesanan?</div>
        <p class="text-sm mb-2">
            Semua item dari <b x-text="chosen.slice(1).map(o => o.number).join(', ')"></b>
            dipindah ke <b x-text="dest ? dest.number : ''"></b> (pesanan paling lama).
        </p>
        <div class="space-y-1 mb-3">
            <template x-for="o in chosen" x-bind:key="o.id">
                <div class="flex justify-between gap-2 text-xs bg-cream rounded-lg px-3 py-2">
                    <span class="min-w-0" x-text="o.number + ' · ' + o.where"></span>
                    <span class="font-semibold whitespace-nowrap" x-text="rp(o.total)"></span>
                </div>
            </template>
        </div>
        <p class="text-xs text-espresso mb-1">Meja dan jenis layanan mengikuti pesanan tujuan (<span x-text="dest ? dest.where : ''"></span>).</p>
        <p class="text-xs text-espresso mb-3">Pesanan lainnya dibatalkan dengan alasan "Disatukan". Stok bahan tidak dikembalikan karena item tetap dijual. Total akhir dihitung ulang oleh server.</p>
        <div class="flex gap-2">
            <button type="button" x-on:click="confirm = false" x-bind:disabled="busy"
                    class="flex-1 rounded-xl py-3 text-sm font-semibold text-espresso" style="border:2px solid currentColor;background:transparent">Batal</button>
            <button type="button" x-on:click="doMerge()" x-bind:disabled="busy"
                    x-bind:class="busy ? 'bg-gray-300 text-white' : 'bg-espresso text-cream'"
                    class="flex-1 rounded-xl py-3 text-sm font-bold">
                <span x-show="!busy">Ya, satukan</span><span x-show="busy">Menyatukan…</span>
            </button>
        </div>
    </div>
</div>

</div>

@if ($tab === 'active' && $q === '')
    <script>
        // Tab "Aktif": diperbarui otomatis tiap 10 detik (senyap lewat ovi-fast.js, tanpa berkedip)
        // agar pesanan online baru muncul dan pesanan yang sudah selesai/dibatalkan langsung hilang dari daftar.
        // Selama mode "Pilih" (satukan pesanan) pembaruan dijeda otomatis.
        setTimeout(function () { window.location.reload(); }, 10000);
    </script>
@endif
@endsection
