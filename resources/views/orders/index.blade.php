@extends('layouts.app')
@section('title', 'Pesanan — OVI CAFE POS')

@section('content')
{{-- Langkah 13f: bila halaman ini terbuka DI DALAM panel detail (mis. setelah Pisah bill), keluar ke layar penuh --}}
<script>if (window.top !== window.self) { try { window.top.location.replace(window.location.href); } catch (e) {} }</script>
@php
    $tabs = ['active' => 'Aktif', 'today' => 'Per tanggal', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan'];
    $pays = ['all' => 'Semua', 'unpaid' => 'Belum dibayar', 'paid' => 'Sudah dibayar'];
    $keep = ['date' => $date, 'pay' => $pay === 'all' ? null : $pay];

    // Langkah 8z (halaman Pesanan): data untuk menyatukan pesanan belum dibayar.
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
            'tid'    => $o->table ? $o->dining_table_id : null,
            'tlabel' => $o->table ? 'Meja ' . $o->table->label : null,
            'total'  => (int) $o->total,
            'ok'     => $reason === null,
        ];
    }
    $eligibleCount = collect($mergeItems)->where('ok', true)->count();
    $showMerge  = $canMerge && $eligibleCount >= 2;
    $autoSelect = $showMerge && $pay === 'unpaid';   // di filter "Belum dibayar" kotak centang langsung tampil
@endphp

<script>
function ordersMerge(items, auto) {
  return {
    items: items, auto: auto, mode: auto, sel: [], confirm: false, busy: false, err: '', ok: '',
    // Langkah 13f: panel detail di sebelah daftar (tablet >= 1024 px)
    split: false, openId: null, openNum: '', paneFull: '', paneLoading: false, paneFirst: false, listBusy: false,

    init() {
      try {
        const mq = window.matchMedia('(min-width: 1024px)');
        this.split = mq.matches;
        const onMq = () => { this.split = mq.matches; if (!this.split) this.closePane(); };
        if (mq.addEventListener) mq.addEventListener('change', onMq); else if (mq.addListener) mq.addListener(onMq);
        // Selama panel terbuka, pembaruan otomatis seluruh halaman (ovi-fast.js) dijeda; daftar diperbarui sendiri tiap 10 detik.
        const tick = setInterval(() => {
          if (!this.$el.isConnected) { clearInterval(tick); return; }
          if (this.openId) this.refreshList();
        }, 10000);
      } catch (e) {}
      // Langkah 29: dari Kasir ("Lihat daftar pesanan") pesanan baru langsung terbuka di panel kanan (tablet/laptop >= 1024 px)
      try {
        const qp = new URLSearchParams(location.search);
        const bid = parseInt(qp.get('buka') || '0', 10);
        if (bid > 0 && this.split) {
          this.$nextTick(() => this.openPane(bid, @js(url('/app/orders')) + '/' + bid, qp.get('nomor') || ''));
        }
      } catch (e) {}
      try {
        const m = sessionStorage.getItem('ovi_merge_ok');
        if (m) {
          this.ok = m;
          sessionStorage.removeItem('ovi_merge_ok');
          setTimeout(() => { this.ok = ''; }, 8000);
        }
      } catch (e) {}
    },

    // Pencarian langsung (ovi-live.js): daftar pesanan berganti, jadi data pilihan ikut diganti.
    onLive(ev) {
      const el = ev.detail && ev.detail.doc ? ev.detail.doc.querySelector('[data-merge]') : null;
      let items = [];
      try { items = el ? JSON.parse(el.getAttribute('data-merge')) : []; } catch (e) { items = []; }
      this.items = Array.isArray(items) ? items : [];
      this.auto = !!el && el.getAttribute('data-auto') === '1';
      this.mode = this.auto; this.sel = []; this.confirm = false; this.err = '';
    },

    rp(n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); },
    can(id) { const o = this.items.find(x => x.id === id); return !!(o && o.ok); },
    get chosen() { return this.items.filter(o => this.sel.includes(o.id)).sort((a, b) => a.id - b.id); },
    get dest() { return this.chosen[0] || null; },
    get sum() { return this.chosen.reduce((s, o) => s + Number(o.total || 0), 0); },

    // Pintasan: satu meja yang punya 2 pesanan atau lebih yang bisa disatukan
    get tableGroups() {
      const g = {};
      this.items.filter(o => o.ok && o.tid).forEach(o => {
        (g[o.tid] = g[o.tid] || { tid: o.tid, label: o.tlabel, ids: [], total: 0 });
        g[o.tid].ids.push(o.id); g[o.tid].total += Number(o.total || 0);
      });
      return Object.values(g).filter(x => x.ids.length >= 2).map(x => ({ ...x, ids: x.ids.sort((a, b) => a - b).slice(0, 10) }));
    },

    start() { this.mode = true; this.sel = []; this.err = ''; this.ok = ''; this.confirm = false; },
    stop() { this.sel = []; this.err = ''; this.confirm = false; if (!this.auto) this.mode = false; },

    quick(g) {
      if (this.busy) return;
      this.mode = true; this.err = ''; this.ok = '';
      this.sel = g.ids.slice();
      this.confirm = true;
    },

    toggle(id) {
      if (!this.can(id) || this.busy) return;
      this.err = '';
      if (this.sel.includes(id)) { this.sel = this.sel.filter(i => i !== id); return; }
      if (this.sel.length >= 10) { this.err = 'Maksimal 10 pesanan sekali satukan.'; return; }
      this.sel = [...this.sel, id];
    },

    // Mode "Pilih" manual: mengetuk kartu = memilih. Mode otomatis (filter Belum dibayar): hanya kotak yang memilih, kartu tetap membuka detail.
    tap(ev, id) {
      if (this.mode && !this.auto) { ev.preventDefault(); this.toggle(id); return; }
      // Tablet: ketuk kartu membuka detail di panel kanan (Ctrl/Cmd/Shift = perilaku tautan biasa)
      if (this.split && !ev.ctrlKey && !ev.metaKey && !ev.shiftKey && !ev.defaultPrevented) {
        ev.preventDefault();
        const a = ev.currentTarget;
        this.openPane(id, a.getAttribute('href'), a.getAttribute('data-num') || '');
      }
    },

    openPane(id, href, num) {
      const u = new URL(href, location.href);
      this.paneFull = u.pathname + u.search;
      u.searchParams.set('embed', '1');
      this.openId = id; this.openNum = num; this.paneLoading = true; this.paneFirst = true;
      const fr = this.$refs.pane;
      if (fr) fr.src = u.pathname + u.search;
    },
    closePane() {
      this.openId = null; this.paneLoading = false;
      const fr = this.$refs.pane;
      if (fr) fr.src = 'about:blank';
    },
    // Setiap selesai memuat halaman di panel: sembunyikan bilah menu di dalamnya; muatan ke-2 dst. (mis. sesudah ganti status/bayar) = daftar diperbarui.
    paneLoaded() {
      if (!this.openId) return;
      this.paneLoading = false;
      try {
        const d = this.$refs.pane.contentDocument;
        if (d && d.documentElement) d.documentElement.classList.add('ovi-embed');
      } catch (e) {}
      if (this.paneFirst) { this.paneFirst = false; } else { this.refreshList(); }
    },
    async refreshList() {
      if (this.listBusy || document.hidden) return;
      if (this.mode && (!this.auto || this.sel.length > 0 || this.confirm)) return;
      const a = document.activeElement;
      if (a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName)) return;
      this.listBusy = true;
      try {
        const r = await fetch(location.href, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (!r.ok || /\/login/.test(r.url)) return;
        const doc = new DOMParser().parseFromString(await r.text(), 'text/html');
        let n = 0;
        document.querySelectorAll('[data-live-target]').forEach(t => {
          const nt = doc.querySelector('[data-live-target="' + t.getAttribute('data-live-target') + '"]');
          if (nt && t.innerHTML !== nt.innerHTML) { t.innerHTML = nt.innerHTML; n++; }
        });
        if (n) this.onLive({ detail: { doc: doc } });
      } catch (e) {} finally { this.listBusy = false; }
    },

    cardClass(id) {
      if (this.split && this.openId === id && !this.mode) return 'border-espresso';
      if (this.mode && this.sel.includes(id)) return 'border-caramel';
      if (this.mode && !this.can(id)) return 'border-cream opacity-60';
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
          this.confirm = false; this.sel = [];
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

<div x-data="ordersMerge({{ \Illuminate\Support\Js::from($mergeItems) }}, {{ $autoSelect ? 'true' : 'false' }})"
     x-on:ovi-live.document="onLive($event)"
     data-merge="{{ json_encode($mergeItems) }}" data-auto="{{ $autoSelect ? '1' : '0' }}">

<div class="f13-wrap">
<div class="f13-left">

<div data-live-target="title" class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold">Pesanan</h2>
    @if ($showMerge && ! $autoSelect)
        <button type="button" x-show="!mode" x-on:click="start()"
                class="rounded-full bg-cream text-espresso px-5 py-2.5 text-sm font-semibold">Pilih</button>
        <button type="button" x-show="mode" style="display:none" x-on:click="stop()"
                class="rounded-full bg-espresso text-cream px-5 py-2.5 text-sm font-semibold">Batal</button>
    @endif
</div>

{{-- Pesan hasil / galat satukan pesanan --}}
<div x-show="ok" style="display:none" class="mb-3 bg-green-100 text-green-800 text-sm rounded-lg p-3" x-text="ok"></div>
<div x-show="err" style="display:none" class="mb-3 bg-red-100 text-red-800 text-sm rounded-lg p-3" x-text="err"></div>

{{-- Penanda: selama ada pilihan, pembaruan otomatis daftar dijeda (ovi-fast.js melewati halaman yang punya jendela terbuka) --}}
<template x-if="mode && (!auto || sel.length > 0 || confirm)"><div class="fixed inset-0 z-50" style="display:none;pointer-events:none"></div></template>
{{-- Langkah 13f: selama panel detail terbuka, pembaruan otomatis seluruh halaman dijeda (panel tidak boleh hilang) --}}
<template x-if="openId"><div class="fixed inset-0 z-50" style="display:none;pointer-events:none"></div></template>

{{-- filter-25 --}}
<style>
.of-bar{display:flex;gap:.4rem;overflow-x:auto;margin-bottom:.75rem;padding:.25rem;background:#F5EBDD;border-radius:9999px;scrollbar-width:none}
.of-bar::-webkit-scrollbar{display:none}
.of-pill{flex:1 1 auto;display:inline-flex;align-items:center;justify-content:center;gap:.35rem;white-space:nowrap;
  padding:.5rem .8rem;border-radius:9999px;font-size:.8125rem;font-weight:600;color:#4B2E20;text-decoration:none;min-height:40px;transition:background .15s,color .15s}
.of-pill.is-on{background:#4B2E20;color:#fff;box-shadow:0 1px 3px rgba(42,24,16,.3)}
.of-badge{min-width:20px;height:20px;padding:0 5px;border-radius:9999px;background:#dc2626;color:#fff;font-size:.72rem;font-weight:700;display:inline-flex;align-items:center;justify-content:center}
</style>
@php
    $of_belum = \App\Models\Order::whereIn('status', \App\Services\OrderWorkflow::ACTIVE)->where('payment_status', 'UNPAID')->count();
    $of_cari  = $q !== '';
    $of_pills = [
        ['Aktif',        route('orders'),                                          ! $of_cari && $tab === 'active' && $pay !== 'unpaid', 0],
        ['Belum bayar',  route('orders', ['tab' => 'active', 'pay' => 'unpaid']),  ! $of_cari && $tab === 'active' && $pay === 'unpaid', $of_belum],
        ['Selesai',      route('orders', ['tab' => 'done', 'date' => $date]),      ! $of_cari && $tab === 'done', 0],
        ['Dibatalkan',   route('orders', ['tab' => 'cancelled', 'date' => $date]), ! $of_cari && $tab === 'cancelled', 0],
    ];
@endphp
<div data-live-target="filters">
<div class="of-bar" role="tablist">
    @foreach ($of_pills as [$of_label, $of_url, $of_on, $of_n])
        <a href="{{ $of_url }}" class="of-pill {{ $of_on ? 'is-on' : '' }}">{{ $of_label }}@if ($of_n > 0)<span class="of-badge">{{ $of_n }}</span>@endif</a>
    @endforeach
</div>
</div>
<form method="GET" action="{{ route('orders') }}" data-live class="flex gap-2 mb-4">
    <input type="hidden" name="tab" value="{{ $tab }}">
    @if ($pay !== 'all') <input type="hidden" name="pay" value="{{ $pay }}"> @endif
    <input type="text" name="q" value="{{ $q }}" placeholder="Cari nomor / nama / HP…" autocomplete="off" enterkeyhint="search"
           class="flex-1 min-w-0 rounded-lg border border-cream bg-white px-3 py-2">
    @if ($tab !== 'active')
        <input type="date" name="date" value="{{ $date }}" class="rounded-lg border border-cream bg-white px-2 py-2">
    @endif
    <button type="submit" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden">Cari</button>
</form>

<div data-live-target="list">
@if ($q !== '')
    <p class="text-xs text-espresso mb-2">Hasil pencarian "{{ $q }}" (semua tanggal dan status).</p>
@endif

@if ($showMerge)
    {{-- Pintasan satu ketukan: meja yang punya 2 pesanan atau lebih yang belum dibayar --}}
    <template x-for="g in tableGroups" x-bind:key="g.tid">
        <div x-show="sel.length === 0 && !confirm" class="mb-3 rounded-xl border-2 border-caramel bg-white p-3 flex items-center justify-between gap-3">
            <div class="min-w-0 text-sm">
                <div class="font-bold text-espresso" x-text="g.label + ' punya ' + g.ids.length + ' pesanan belum dibayar'"></div>
                <div class="text-xs text-espresso" x-text="'Total ' + rp(g.total) + ' · bisa disatukan menjadi satu tagihan'"></div>
            </div>
            <button type="button" x-on:click="quick(g)" class="shrink-0 rounded-xl bg-espresso text-cream px-4 py-2.5 text-sm font-bold">Satukan</button>
        </div>
    </template>

    <div x-show="mode && sel.length === 0 && !auto" style="display:none" class="mb-3 bg-cream text-espresso text-xs rounded-lg p-3">
        Ketuk pesanan yang mau disatukan (belum dibayar, bukan voucher). Pesanan paling lama menjadi tujuan; meja dan jenis layanan mengikuti pesanan tujuan.
    </div>
    <div x-show="auto && sel.length === 0" style="display:none" class="mb-3 bg-cream text-espresso text-xs rounded-lg p-3">
        Centang kotak di kartu untuk menyatukan 2 pesanan atau lebih. Pesanan paling lama menjadi tujuan; meja dan jenis layanan mengikuti pesanan tujuan.
    </div>
@endif

@if ($orders->count())
    {{-- 1 kolom di HP, 2 kolom di tablet, 3 kolom di layar lebar (otomatis menurut lebar yang tersedia) --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(19rem,1fr));gap:.5rem;align-items:start">
    @foreach ($orders as $o)
        @php $due = $o->payment_status === 'UNPAID' && $o->status !== 'CANCELLED'; @endphp
        <div class="bg-white border-2 rounded-xl overflow-hidden" x-bind:class="cardClass({{ $o->id }})"
             @if ($due) style="border-left-width:6px;border-left-color:#dc2626" @endif>
            <a href="{{ route('orders.show', $o) }}" data-num="{{ $o->order_number }}" class="block p-3" x-on:click="tap($event, {{ $o->id }})">
                <div class="flex items-start gap-3">
                    @if ($showMerge)
                        {{-- Area ketuk dibuat besar (nyaman di tablet); di mode otomatis hanya kotak ini yang memilih --}}
                        <span x-show="mode && can({{ $o->id }})" style="display:none;padding:.6rem;margin:-.6rem -.2rem -.6rem -.6rem"
                              class="shrink-0" x-on:click.prevent.stop="toggle({{ $o->id }})">
                            <span style="width:1.6rem;height:1.6rem" class="rounded-md border-2 flex items-center justify-center text-base font-bold leading-none"
                                  x-bind:class="sel.includes({{ $o->id }}) ? 'bg-caramel border-caramel text-white' : 'bg-white border-espresso text-transparent'">✓</span>
                        </span>
                    @endif
                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between items-start gap-2">
                            <div class="font-bold">{{ $o->order_number }}</div>
                            <div class="text-xs text-espresso whitespace-nowrap">{{ $o->created_at->format('d/m H:i') }}</div>
                        </div>
                        <div class="text-xs text-espresso mt-1">
                            {{ \App\Support\Label::service($o->service_type) }}
                            @if ($o->table) · {{ $o->table->label }} @endif
                            @if ($o->customer_name) · {{ $o->customer_name }} @endif
                            · {{ $o->items_count }} item
                        </div>
                        <div class="flex justify-between items-center mt-2 gap-2">
                            <div class="flex flex-wrap gap-1">
                                <span class="text-xs rounded px-2 py-0.5 {{ \App\Support\Label::statusClass($o->status) }}">{{ \App\Support\Label::status($o->status) }}</span>
                                <span class="text-xs rounded px-2 py-0.5 {{ \App\Support\Label::paymentClass($o->payment_status) }}">{{ \App\Support\Label::payment($o->payment_status) }}</span>
                            </div>
                            <div class="font-bold whitespace-nowrap {{ $due ? 'text-red-700 text-lg' : 'text-espresso' }}">Rp {{ number_format($o->total, 0, ',', '.') }}</div>
                        </div>
                        @if ($showMerge && $reasons[$o->id] && $due)
                            <div x-show="mode" style="display:none" class="text-xs text-espresso mt-1">Tidak bisa disatukan: {{ $reasons[$o->id] }}.</div>
                        @endif
                    </div>
                </div>
            </a>
        </div>
    @endforeach
    </div>
@else
    <div class="bg-cream rounded-xl p-6 text-center text-espresso">
        <div class="text-4xl mb-2">📋</div>
        Tidak ada pesanan.
    </div>
@endif
</div>

{{-- Jarak agar kartu terakhir tidak tertutup bilah bawah --}}
<div x-show="mode && (!auto || sel.length > 0)" style="display:none;height:9rem"></div>

{{-- Bilah bawah (HP: menutupi menu bawah selama memilih; tablet/laptop: bergeser dari menu samping) --}}
<div x-show="mode && (!auto || sel.length > 0)" style="display:none;z-index:45"
     class="fixed bottom-0 inset-x-0 bg-warm border-t border-cream md:pl-20 xl:pl-64">
    <div class="max-w-lg mx-auto px-4 pt-3" style="padding-bottom:calc(0.75rem + env(safe-area-inset-bottom))">
        <div class="text-xs text-espresso mb-2" x-show="sel.length === 0">Ketuk 2 pesanan atau lebih.</div>
        <div class="text-xs text-espresso mb-2" x-show="sel.length === 1">Pilih 1 pesanan lagi.</div>
        <div class="text-xs text-espresso mb-2" x-show="sel.length >= 2">
            Disatukan ke <b x-text="dest ? dest.number : ''"></b> (pesanan paling lama)
        </div>
        <div class="flex gap-2">
            <button type="button" x-on:click="stop()" class="rounded-xl px-5 py-3 text-sm font-semibold text-espresso"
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

{{-- Konfirmasi (tanpa kelas z-50 agar tidak menghentikan pembaruan otomatis) --}}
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

</div>{{-- /f13-left --}}

{{-- Langkah 13f: panel detail (hanya tampil di layar >= 1024 px) --}}
<aside class="f13-right" aria-label="Detail pesanan">
    <div class="f13-ph" x-show="openId" style="display:none">
        <div class="min-w-0"><span class="f13-ph-t">Detail</span><b x-text="openNum"></b></div>
        <div class="f13-ph-a">
            <a x-bind:href="paneFull" target="_top" class="f13-btn">Layar penuh</a>
            <button type="button" class="ovi-plain f13-btn" x-on:click="closePane()">Tutup</button>
        </div>
    </div>
    <div class="f13-empty" x-show="!openId">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4h6a1 1 0 0 1 1 1v1H8V5a1 1 0 0 1 1-1z"/><path d="M8 6H6.5A1.5 1.5 0 0 0 5 7.5v12A1.5 1.5 0 0 0 6.5 21h11a1.5 1.5 0 0 0 1.5-1.5v-12A1.5 1.5 0 0 0 17.5 6H16"/><path d="M9 12h6M9 16h4"/></svg>
        <div>Pilih pesanan di daftar untuk melihat detail,<br>mengubah status, atau menerima pembayaran.</div>
    </div>
    <div class="f13-load" x-show="openId && paneLoading" style="display:none">Memuat…</div>
    <iframe x-ref="pane" class="f13-frame" title="Detail pesanan" x-show="openId" style="display:none" x-on:load="paneLoaded()"></iframe>
</aside>
</div>{{-- /f13-wrap --}}

</div>

@if ($tab === 'active' && $q === '')
    <script>
        // Tab "Aktif": diperbarui otomatis tiap 10 detik (senyap lewat ovi-fast.js, tanpa berkedip)
        // agar pesanan online baru muncul dan pesanan yang sudah selesai/dibatalkan langsung hilang dari daftar.
        // Selama ada pilihan untuk disatukan, pembaruan dijeda otomatis.
        setTimeout(function () { window.location.reload(); }, 10000);
    </script>
@endif
{{-- pesanan-20: daftar jadi kotak setinggi panel detail, tanpa tombol Layar penuh --}}
<style>
@media (min-width: 1024px) {
    .f13-wrap .f13-left {
        box-sizing: border-box;
        height: calc(100vh - var(--topbar-h, 60px) - 3.25rem);
        height: calc(100dvh - var(--topbar-h, 60px) - 3.25rem);
        min-height: 18rem;
        overflow-y: auto;
        overflow-x: hidden;
        overscroll-behavior: contain;
        padding: .75rem;
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 1rem;
        box-shadow: var(--shadow-soft);
        scrollbar-width: thin;
    }
    .f13-right .f13-ph-a a.f13-btn { display: none !important; }
}
</style>
<script>
// Ingat posisi gulir daftar saat halaman diperbarui otomatis
(function () {
    if (window.__pesanan20) return;
    window.__pesanan20 = true;
    var y = 0, el = document.querySelector('.f13-left');
    document.addEventListener('scroll', function (e) {
        if (e.target.classList && e.target.classList.contains('f13-left')) { el = e.target; y = el.scrollTop; }
    }, true);
    new MutationObserver(function () {
        var now = document.querySelector('.f13-left');
        if (now && now !== el) { el = now; el.scrollTop = y; }
    }).observe(document.body, { childList: true, subtree: true });
})();
</script>
{{-- pesanan-21: daftar lebih kecil, saringan tidak terpotong, bilah Satukan di dalam kotak --}}
<style>
@media (min-width: 1024px) {
    .f13-left h2 { font-size: 1rem; }
    .f13-left [data-live-target="title"] { margin-bottom: .4rem; }
    .f13-left [data-live-target="title"] button { min-height: 32px !important; padding: .25rem .8rem; font-size: .75rem; }

    .f13-left [data-live-target="filters"] > div { flex-wrap: wrap; overflow: visible; gap: .3rem; margin-bottom: .4rem; font-size: .75rem; }
    .f13-left [data-live-target="filters"] a { padding: .3rem .65rem; }

    .f13-left form[data-live] { margin-bottom: .5rem; }
    .f13-left form[data-live] input:not([type=hidden]) { min-height: 36px !important; padding-top: .3rem; padding-bottom: .3rem; font-size: .8125rem; }

    .f13-left [data-live-target="list"] div[style*="grid-template-columns"] { gap: .35rem !important; }
    .f13-left [data-live-target="list"] a.block { padding: .45rem .65rem; line-height: 1.3; }
    .f13-left [data-live-target="list"] a.block .font-bold { font-size: .8125rem; }
    .f13-left [data-live-target="list"] a.block .text-xs { font-size: .6875rem; line-height: 1.35; }
    .f13-left [data-live-target="list"] a.block .mt-1 { margin-top: .1rem; }
    .f13-left [data-live-target="list"] a.block .mt-2 { margin-top: .25rem; }

    /* Bilah Batal/Satukan: menempel di dasar kotak daftar, tidak menutupi menu samping */
    .f13-left > div.fixed.bottom-0 {
        position: sticky;
        bottom: -.75rem;
        left: auto;
        right: auto;
        margin: 0 -.75rem -.75rem;
        padding-left: 0 !important;
    }
    .f13-left > div.fixed.bottom-0 > div { padding: .5rem .65rem !important; }
    .f13-left > div.fixed.bottom-0 button { min-height: 36px !important; padding-top: .35rem; padding-bottom: .35rem; font-size: .8125rem; }
    .f13-left > div[style*="9rem"] { display: none !important; }
}
</style>
@endsection
