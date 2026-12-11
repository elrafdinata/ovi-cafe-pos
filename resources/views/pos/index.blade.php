@extends('layouts.app')
@section('title', 'Kasir — OVI CAFE POS')

@section('content')
<script>
window.POS_CFG = @json($cfg);

function posApp(cfg) {
  return {
    cfg: cfg,
    mode: cfg.mode || 'quick',
    bills: cfg.bills || [],
    view: 'menu',          // 'tables' (denah meja) atau 'menu' (pilih menu)
    billId: null,          // bill terbuka yang sedang ditambah (null = pesanan baru)
    pick: null,            // meja dengan lebih dari satu bill: daftar bill untuk dipilih
    payNow: false,
    cats: cfg.categories,
    products: cfg.products,
    tables: cfg.tables,
    catId: null,
    q: '',
    cart: [],

    // jendela pilih varian/topping
    modalOpen: false, cur: null, curVariant: null, curMods: {}, curQty: 1, curNotes: '',

    // jendela keranjang / pembayaran
    cartOpen: false,
    isWide: false, flash: '', _ft: null,
    serviceType: 'DINE_IN', tableId: '', customerName: '', customerPhone: '', address: '', orderNotes: '',
    discType: 'NOMINAL', discValue: '',
    voucherCode: '', voucherOk: null, voucherMsg: '', voucherBusy: false,
    method: 'CASH', received: '',
    busy: false, error: '', done: null,

    rp(n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); },

    get isTable() { return this.mode === 'table'; },
    get curBill() { return this.bills.find(b => b.id === this.billId) || null; },
    get looseBills() { return this.bills.filter(b => !b.table_id); },
    get showPay() { return !this.isTable || this.payNow; },
    get ctxLabel() {
      if (this.curBill) {
        const t = this.tables.find(x => x.id === this.curBill.table_id);
        return (t ? t.label : 'Tanpa meja') + ' · ' + this.curBill.number;
      }
      if (this.serviceType === 'DINE_IN') {
        const t = this.tables.find(x => x.id === Number(this.tableId));
        return t ? t.label + ' · bill baru' : 'Bill baru';
      }
      return this.serviceType === 'DELIVERY' ? 'Antar · bill baru' : 'Bawa pulang · bill baru';
    },
    billsOf(t) { return this.bills.filter(b => b.table_id === t.id); },
    billOf(t) { return this.billsOf(t)[0] || null; },
    tableTotal(t) { return this.billsOf(t).reduce((n, b) => n + b.remaining, 0); },
    tableRounds(t) { return Math.max(1, ...this.billsOf(t).map(b => b.rounds)); },
    tableMinutes(t) { return Math.max(0, ...this.billsOf(t).map(b => b.minutes)); },
    tableState(t) {
      const bs = this.billsOf(t);
      if (bs.length) return bs.every(b => b.billed) ? 'pay' : 'bill';
      return t.status === 'OCCUPIED' ? 'busy' : 'free';
    },
    tableChip(t) {
      const st = this.tableState(t);
      return st === 'pay' ? 'Menunggu bayar' : (st === 'free' ? 'Kosong' : 'Terisi');
    },
    tableSub(t) {
      const bs = this.billsOf(t);
      return (bs.length > 1 ? bs.length + ' bill · ' : '') + 'Ronde ' + this.tableRounds(t) + ' · ' + this.ago(this.tableMinutes(t));
    },
    ago(m) { return m < 1 ? 'baru saja' : (m < 60 ? m + ' mnt' : Math.floor(m / 60) + ' jam ' + (m % 60) + ' mnt'); },

    // ---------- denah meja ----------
    async leaveMenu() {
      if (this.cart.length) {
        const ok = window.oviConfirm
          ? await window.oviConfirm('Keranjang baru akan dikosongkan. Kembali ke daftar meja?', { title: 'Kosongkan keranjang?', ok: 'Ya, kembali', cancel: 'Tidak' })
          : confirm('Keranjang baru akan dikosongkan. Lanjut?');
        if (!ok) return;
      }
      this.resetOrder(); this.billId = null; this.payNow = false; this.view = 'tables'; this.cartOpen = false;
    },
    tapTable(t) {
      const bs = this.billsOf(t);
      if (bs.length > 1) { this.pick = { table: t, bills: bs }; return; }
      if (bs.length === 1) { this.openBill(bs[0]); return; }
      this.resetOrder(); this.billId = null; this.payNow = false;
      this.serviceType = 'DINE_IN'; this.tableId = t.id; this.view = 'menu'; this.cartOpen = this.isWide;
    },
    openBill(b) {
      this.pick = null;
      this.resetOrder(); this.payNow = false;
      this.billId = b.id; this.serviceType = b.service_type; this.tableId = b.table_id || '';
      this.view = 'menu'; this.cartOpen = this.isWide;
    },
    newLoose(type) {
      this.resetOrder(); this.billId = null; this.payNow = false;
      this.serviceType = type; this.tableId = ''; this.view = 'menu'; this.cartOpen = this.isWide;
    },

    inCart(p) { return this.cart.filter(l => l.product_id === p.id).reduce((s, l) => s + l.qty, 0); },
    notify(msg) {
      this.flash = msg;
      clearTimeout(this._ft);
      this._ft = setTimeout(() => { this.flash = ''; }, 1300);
    },

    // ---------- daftar produk ----------
    get filtered() {
      const q = this.q.trim().toLowerCase();
      return this.products.filter(p =>
        (this.catId === null || p.category_id === this.catId) &&
        (q === '' || p.name.toLowerCase().includes(q))
      );
    },

    pick(p) {
      if (!p.variants.length && !p.groups.length) {
        this.addLine(p, null, [], 1, '');
        return;
      }
      this.cur = p;
      this.curVariant = p.variants.length ? p.variants[0].id : null;
      this.curMods = {};
      this.curQty = 1;
      this.curNotes = '';
      this.modalOpen = true;
    },

    modSelected(g, m) { return (this.curMods[g.id] || []).includes(m.id); },

    toggleMod(g, m) {
      let arr = (this.curMods[g.id] || []).slice();
      const i = arr.indexOf(m.id);
      if (i >= 0) { arr.splice(i, 1); }
      else if (g.max === 1) { arr = [m.id]; }
      else if (arr.length < g.max) { arr.push(m.id); }
      this.curMods = Object.assign({}, this.curMods, { [g.id]: arr });
    },

    get curUnit() {
      if (!this.cur) return 0;
      let u = this.cur.price;
      const v = this.cur.variants.find(x => x.id === this.curVariant);
      if (v) u += v.price_diff;
      this.cur.groups.forEach(g => (this.curMods[g.id] || []).forEach(id => {
        const m = g.modifiers.find(x => x.id === id);
        if (m) u += m.price;
      }));
      return Math.max(0, u);
    },

    get curValid() {
      if (!this.cur) return false;
      return this.cur.groups.every(g => !g.required || (this.curMods[g.id] || []).length > 0);
    },

    confirmAdd() {
      if (!this.curValid) return;
      const mods = [];
      this.cur.groups.forEach(g => (this.curMods[g.id] || []).forEach(id => {
        const m = g.modifiers.find(x => x.id === id);
        if (m) mods.push({ id: m.id, name: m.name, price: m.price });
      }));
      this.addLine(this.cur, this.curVariant, mods, this.curQty, this.curNotes.trim());
      this.modalOpen = false;
    },

    addLine(p, variantId, mods, qty, notes) {
      const v = p.variants.find(x => x.id === variantId);
      const unit = Math.max(0, p.price + (v ? v.price_diff : 0) + mods.reduce((s, m) => s + m.price, 0));
      const key = [p.id, variantId, mods.map(m => m.id).sort().join('.'), notes].join('|');
      const ex = this.cart.find(l => l.key === key);
      if (ex) { ex.qty += qty; this.notify(p.name); return; }
      this.cart.push({
        key: key, product_id: p.id, name: p.name,
        variant_id: variantId, variant_name: v ? v.name : '',
        mods: mods, unit: unit, qty: qty, notes: notes
      });
      this.notify(p.name);
    },

    inc(l) { if (l.qty < 99) l.qty++; },
    dec(l) {
      if (l.qty > 1) { l.qty--; }
      else { this.cart = this.cart.filter(x => x.key !== l.key); if (!this.cart.length) this.cartOpen = this.isWide; }
    },
    remove(l) {
      this.cart = this.cart.filter(x => x.key !== l.key);
      if (!this.cart.length) this.cartOpen = this.isWide;
    },

    // ---------- total (tampilan saja; server menghitung ulang) ----------
    get count() { return this.cart.reduce((s, l) => s + l.qty, 0); },
    get subtotal() { return this.cart.reduce((s, l) => s + l.unit * l.qty, 0); },
    get discount() {
      if (this.voucherOk) return Math.min(this.voucherOk.discount, this.subtotal);
      const v = Math.max(0, Number(this.discValue) || 0);
      if (!v || !this.cfg.canDiscount) return 0;
      const d = this.discType === 'PERCENT' ? Math.round(this.subtotal * Math.min(v, 100) / 100) : v;
      return Math.min(d, this.subtotal);
    },
    get base() { return Math.max(0, this.subtotal - this.discount); },
    get service() { return Math.round(this.base * this.cfg.service / 100); },
    get tax() { return Math.round((this.base + this.service) * this.cfg.tax / 100); },
    get total() { return this.base + this.service + this.tax; },
    get change() { return Math.max(0, (Number(this.received) || 0) - this.total); },

    get quickAmounts() {
      const t = this.total;
      const set = [t];
      [10000, 50000, 100000].forEach(s => {
        const v = Math.ceil(t / s) * s;
        if (v > t && !set.includes(v)) set.push(v);
      });
      return set;
    },

    get deliveryOk() { return this.serviceType !== 'DELIVERY' || this.address.trim() !== ''; },
    get canPay() {
      return this.cart.length > 0 && !this.busy && this.deliveryOk &&
        (this.method !== 'CASH' || (Number(this.received) || 0) >= this.total);
    },
    get canAdd() { return this.cart.length > 0 && !this.busy && !!this.billId; },
    get canLater() { return this.cart.length > 0 && !this.busy && this.deliveryOk; },

    init() {
      // Layar lebar (tablet landscape / laptop): keranjang tampil sebagai panel di kanan
      const mq = window.matchMedia('(min-width: 1024px)');
      this.isWide = mq.matches;
      if (this.isWide) this.cartOpen = true;
      const onMq = (e) => { this.isWide = e.matches; this.cartOpen = e.matches; };
      if (mq.addEventListener) { mq.addEventListener('change', onMq); } else if (mq.addListener) { mq.addListener(onMq); }

      // Mode meja: mulai dari denah meja (atau langsung ke bill bila dibuka dari halaman pesanan)
      if (this.isTable) { this.view = 'tables'; this.cartOpen = false; }
      const sb = this.cfg.startBill ? this.bills.find(b => b.id === this.cfg.startBill) : null;
      if (sb) this.openBill(sb);

      // Jika isi keranjang berubah, voucher harus diterapkan ulang
      this.$watch('subtotal', () => {
        if (this.voucherOk) { this.voucherOk = null; this.voucherMsg = 'Keranjang berubah — terapkan voucher lagi.'; }
      });
    },

    async checkVoucher() {
      const code = this.voucherCode.trim();
      if (!code || this.voucherBusy) return;
      this.voucherBusy = true; this.voucherMsg = ''; this.voucherOk = null;
      try {
        const res = await fetch(this.cfg.voucherUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json', 'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
          },
          body: JSON.stringify({ code: code, subtotal: this.subtotal })
        });
        let data = {};
        try { data = await res.json(); } catch (e) {}
        if (res.ok && data.ok) {
          this.voucherOk = { discount: data.discount };
          this.voucherMsg = 'Voucher dipakai: ' + data.label + ' (− ' + this.rp(data.discount) + ')';
        } else if (data.errors) {
          this.voucherMsg = Object.values(data.errors).flat().join(' ');
        } else {
          this.voucherMsg = data.message || 'Voucher tidak bisa dipakai.';
        }
      } catch (e) {
        this.voucherMsg = 'Tidak dapat terhubung ke server.';
      }
      this.voucherBusy = false;
    },

    clearVoucher() { this.voucherOk = null; this.voucherMsg = ''; this.voucherCode = ''; },

    openCart() { this.error = ''; this.received = ''; this.cartOpen = true; },

    resetOrder() {
      this.cart = []; this.cartOpen = this.isWide;
      this.tableId = ''; this.customerName = ''; this.customerPhone = ''; this.address = ''; this.orderNotes = '';
      this.discValue = ''; this.received = ''; this.serviceType = 'DINE_IN';
      this.voucherCode = ''; this.voucherOk = null; this.voucherMsg = '';
    },

    // ---------- tambah pesanan ke bill terbuka ----------
    async submitAdd() {
      if (this.busy || !this.billId || !this.cart.length) return;
      this.error = ''; this.busy = true;
      const payload = {
        items: this.cart.map(l => ({
          product_id: l.product_id, variant_id: l.variant_id, qty: l.qty,
          notes: l.notes || null, modifier_ids: l.mods.map(m => m.id)
        }))
      };
      try {
        const res = await fetch(this.cfg.addUrl.replace('__ID__', this.billId), {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json', 'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
          },
          body: JSON.stringify(payload)
        });
        let data = {};
        try { data = await res.json(); } catch (e) {}
        if (res.ok && data.ok) {
          this.done = data.order;
          this.resetOrder();
        } else if (res.status === 419) {
          this.error = 'Sesi habis. Muat ulang halaman lalu coba lagi.';
        } else if (data.errors) {
          this.error = Object.values(data.errors).flat().join(' ');
        } else {
          this.error = data.message || ('Gagal mengirim tambahan (kode ' + res.status + ').');
        }
      } catch (e) {
        this.error = 'Tidak dapat terhubung ke server. Periksa Wi-Fi lalu coba lagi.';
      }
      this.busy = false;
    },

    finishDone() {
      // Mode meja: muat ulang agar denah dan tagihan terbaru tampil
      if (this.isTable) { window.location = this.cfg.posUrl; return; }
      this.done = null;
    },

    // ---------- kirim ke server ----------
    async submit(mode) {
      if (this.busy) return;
      this.error = '';
      this.busy = true;

      const payload = {
        service_type: this.serviceType,
        dining_table_id: (this.serviceType === 'DINE_IN' && this.tableId) ? Number(this.tableId) : null,
        customer_name: this.customerName.trim() || null,
        customer_phone: this.customerPhone.trim() || null,
        delivery_address: this.serviceType === 'DELIVERY' ? this.address.trim() : null,
        notes: this.orderNotes.trim() || null,
        discount: { type: this.discType, value: (this.discount > 0 && !this.voucherOk) ? Math.max(0, Number(this.discValue) || 0) : 0 },
        voucher_code: this.voucherOk ? this.voucherCode.trim() : null,
        items: this.cart.map(l => ({
          product_id: l.product_id, variant_id: l.variant_id, qty: l.qty,
          notes: l.notes || null, modifier_ids: l.mods.map(m => m.id)
        })),
        payment: {
          method: mode === 'LATER' ? 'LATER' : this.method,
          received: (mode !== 'LATER' && this.method === 'CASH') ? (Number(this.received) || 0) : 0
        }
      };

      try {
        const res = await fetch(this.cfg.storeUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
          },
          body: JSON.stringify(payload)
        });
        let data = {};
        try { data = await res.json(); } catch (e) {}

        if (res.ok && data.ok) {
          const t = this.tables.find(x => x.id === payload.dining_table_id);
          if (t) t.status = 'OCCUPIED';
          this.done = data.order;
          this.resetOrder();
        } else if (res.status === 419) {
          this.error = 'Sesi habis. Muat ulang halaman lalu coba lagi.';
        } else if (data.errors) {
          this.error = Object.values(data.errors).flat().join(' ');
        } else {
          this.error = data.message || ('Gagal menyimpan pesanan (kode ' + res.status + ').');
        }
      } catch (e) {
        this.error = 'Tidak dapat terhubung ke server. Periksa Wi-Fi lalu coba lagi.';
      }
      this.busy = false;
    }
  };
}
</script>

<div x-data="posApp(window.POS_CFG)" x-cloak class="pos-root" x-bind:class="(isTable && view === 'tables') ? 'pos-tables' : ''">

    <div x-show="flash" x-transition.opacity class="fixed left-1/2 -translate-x-1/2 z-40 bg-deep text-cream text-sm font-medium px-4 py-2 rounded-full shadow-xl"
         style="top: calc(var(--topbar-h) + 14px)">
        <span x-text="flash"></span> <span class="text-caramel">+1</span>
    </div>

    {{-- ===== Denah meja (mode meja) ===== --}}
    <div x-show="isTable && view === 'tables'" class="pos-tables-view">
        <div class="flex items-center justify-between mb-3">
            <div>
                <div class="text-lg font-bold">Pilih meja</div>
                <div class="text-xs text-espresso/70">Ketuk meja kosong untuk bill baru, atau meja terisi untuk menambah pesanan.</div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-2 mb-4 text-sm">
            <button type="button" x-on:click="newLoose('TAKEAWAY')" class="bg-espresso text-cream font-semibold rounded-xl py-3">Bawa pulang</button>
            <button type="button" x-on:click="newLoose('DELIVERY')" class="bg-cream text-espresso font-semibold rounded-xl py-3">Antar</button>
        </div>

        <div class="pos-tgrid gap-3">
            <template x-for="t in tables" x-bind:key="t.id">
                <button type="button" x-on:click="tapTable(t)"
                        x-bind:class="tableState(t) === 'pay' ? 'bg-green-700 text-white border-green-700' : (tableState(t) === 'bill' ? 'bg-caramel text-white border-caramel' : (tableState(t) === 'busy' ? 'bg-cream text-espresso border-cream' : 'bg-white text-espresso border-cream'))"
                        class="rounded-2xl border p-3 text-left min-h-[96px] flex flex-col justify-between active:scale-95 transition">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-extrabold text-base leading-tight" x-text="t.label"></span>
                        <span class="text-[10px] font-semibold rounded-full px-2 py-0.5"
                              x-bind:class="(tableState(t) === 'bill' || tableState(t) === 'pay') ? 'bg-white/25' : (tableState(t) === 'busy' ? 'bg-white' : 'bg-cream')"
                              x-text="tableChip(t)"></span>
                    </div>
                    <div x-show="billOf(t)" class="text-sm">
                        <div class="font-bold" x-text="rp(tableTotal(t))"></div>
                        <div class="text-[11px] opacity-90" x-text="tableSub(t)"></div>
                    </div>
                    <div x-show="!billOf(t)" class="text-[11px] opacity-70" x-text="tableState(t) === 'busy' ? 'Sudah dibayar / belum diselesaikan' : 'Ketuk untuk bill baru'"></div>
                </button>
            </template>
        </div>
        <div x-show="!tables.length" class="bg-cream rounded-xl p-6 text-center text-espresso mt-3">Belum ada meja. Tambahkan di menu Meja.</div>

        {{-- Meja dengan lebih dari satu bill (hasil pisah bill) --}}
        <div x-show="pick" class="fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center" x-on:click.self="pick = null">
            <div class="bg-warm rounded-t-2xl sm:rounded-2xl p-4 w-full max-w-sm" style="padding-bottom: calc(1rem + env(safe-area-inset-bottom))">
                <div class="text-lg font-bold" x-text="pick ? (pick.table.label + ' · pilih bill') : ''"></div>
                <div class="text-xs text-espresso mb-3">Meja ini punya lebih dari satu bill.</div>
                <div class="space-y-2">
                    <template x-for="b in (pick ? pick.bills : [])" x-bind:key="b.id">
                        <button type="button" x-on:click="openBill(b)" class="w-full bg-white border border-cream rounded-xl p-3 flex items-center justify-between text-left">
                            <span>
                                <span class="font-semibold text-sm" x-text="b.number"></span>
                                <span class="block text-xs text-espresso/70" x-text="(b.billed ? 'Menunggu bayar' : 'Terbuka') + (b.paid > 0 ? ' · sudah bayar ' + rp(b.paid) : '') + ' · ' + ago(b.minutes)"></span>
                            </span>
                            <span class="font-bold text-caramel" x-text="rp(b.remaining)"></span>
                        </button>
                    </template>
                </div>
                <button type="button" x-on:click="pick = null" class="w-full text-espresso rounded-lg py-2 text-sm mt-2">Tutup</button>
            </div>
        </div>

        <div x-show="looseBills.length" class="mt-5">
            <div class="font-semibold mb-2 text-sm">Bill terbuka tanpa meja</div>
            <div class="space-y-2">
                <template x-for="b in looseBills" x-bind:key="b.id">
                    <button type="button" x-on:click="openBill(b)" class="w-full bg-white border border-cream rounded-xl p-3 flex items-center justify-between text-left">
                        <span>
                            <span class="font-semibold text-sm" x-text="b.number"></span>
                            <span class="block text-xs text-espresso/70" x-text="(b.service_type === 'DELIVERY' ? 'Antar' : 'Bawa pulang') + (b.customer_name ? ' · ' + b.customer_name : '') + ' · ' + ago(b.minutes)"></span>
                        </span>
                        <span class="font-bold text-caramel" x-text="rp(b.remaining)"></span>
                    </button>
                </template>
            </div>
        </div>
        <div class="h-24"></div>
    </div>

    {{-- ===== Pegangan konteks (mode meja, di halaman menu) ===== --}}
    <div x-show="isTable && view === 'menu'" class="flex items-center gap-2 mb-2">
        <button type="button" x-on:click="leaveMenu()" class="bg-cream text-espresso text-sm font-semibold rounded-xl px-3 py-2 shrink-0">‹ Meja</button>
        <div class="min-w-0 text-sm font-semibold truncate" x-text="ctxLabel"></div>
        <span x-show="curBill" class="ml-auto text-xs bg-caramel text-white rounded-full px-2.5 py-1 shrink-0" x-text="(curBill && curBill.paid > 0 ? 'Sisa ' : 'Tagihan ') + (curBill ? rp(curBill.remaining) : '')"></span>
    </div>

    <div x-show="view === 'menu'">
    {{-- ===== Pencarian + kategori ===== --}}
    <div class="pos-sticky">
    <div class="relative mb-2">
        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-espresso/45 pointer-events-none">{!! \App\Support\Icon::svg('search', 'w-5 h-5') !!}</span>
        <input type="text" x-model="q" placeholder="Cari produk…"
               class="w-full rounded-xl border border-cream bg-white pl-11 pr-3 py-3">
    </div>

    <div class="flex gap-2 overflow-x-auto pb-1">
        <button type="button" x-on:click="catId = null"
                x-bind:class="catId === null ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                class="px-4 py-2 rounded-full text-sm whitespace-nowrap">Semua</button>
        <template x-for="c in cats" x-bind:key="c.id">
            <button type="button" x-on:click="catId = c.id"
                    x-bind:class="catId === c.id ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                    class="px-4 py-2 rounded-full text-sm whitespace-nowrap" x-text="c.name"></button>
        </template>
    </div>
    </div>

    {{-- ===== Daftar produk ===== --}}
    <div class="pos-grid gap-3">
        <template x-for="p in filtered" x-bind:key="p.id">
            <button type="button" x-on:click="pick(p)"
                    class="prod-card bg-white border border-cream rounded-2xl p-2 text-left">
                <span x-show="inCart(p) > 0" class="absolute top-3 right-3 z-10 min-w-[24px] h-6 px-1.5 rounded-full bg-caramel text-white text-xs font-bold flex items-center justify-center shadow"
                      x-text="inCart(p)"></span>
                <div class="prod-img aspect-square rounded-xl flex items-center justify-center overflow-hidden text-4xl mb-2">
                    <img x-show="p.image_url" x-bind:src="p.image_url" alt="" class="w-full h-full object-cover">
                    <span x-show="!p.image_url">☕</span>
                </div>
                <div class="text-sm font-semibold leading-tight line-clamp-2 min-h-[2.4em]" x-text="p.name"></div>
                <div class="flex items-center justify-between mt-1">
                    <div class="text-sm font-extrabold text-caramel" x-text="rp(p.price)"></div>
                    <span x-show="p.variants.length || p.groups.length" class="text-[10px] font-semibold bg-cream text-espresso rounded-full px-2 py-0.5">Pilihan</span>
                </div>
            </button>
        </template>
    </div>

    <div x-show="!filtered.length" class="bg-cream rounded-xl p-6 text-center text-espresso">
        Tidak ada produk yang cocok.
    </div>

    <div class="h-20"></div>
    </div>

    {{-- ===== Bar keranjang (melayang) ===== --}}
    <div x-show="view === 'menu' && (cart.length || curBill) && !isWide" class="pos-cartbar fixed inset-x-0 z-30 px-4"
         style="bottom: calc(82px + env(safe-area-inset-bottom))">
        <button type="button" x-on:click="openCart()"
                class="w-full max-w-5xl mx-auto flex items-center justify-between bg-caramel text-white font-semibold rounded-2xl px-5 py-3.5 shadow-xl">
            <span class="flex items-center gap-2.5">{!! \App\Support\Icon::svg('cart', 'w-5 h-5') !!}<span><span x-text="count"></span> item</span></span>
            <span class="flex items-center gap-2"><span x-text="cart.length ? rp(total) : ((curBill && curBill.paid > 0 ? 'Sisa ' : 'Tagihan ') + (curBill ? rp(curBill.remaining) : ''))"></span><span class="text-[11px] bg-white/25 rounded-full px-2.5 py-0.5">Lihat</span></span>
        </button>
    </div>

    {{-- ===== Jendela pilih varian / topping ===== --}}
    <div x-show="modalOpen" class="fixed inset-0 z-50 bg-black/50" x-on:click.self="modalOpen = false">
        <div class="absolute bottom-0 inset-x-0 bg-warm rounded-t-2xl px-4 pt-4 pb-0 max-h-[90vh] overflow-y-auto">
            <template x-if="cur">
                <div>
                    <div class="flex justify-between items-start mb-3">
                        <div>
                            <div class="text-lg font-bold" x-text="cur.name"></div>
                            <div class="text-sm text-espresso" x-text="rp(cur.price)"></div>
                        </div>
                        <button type="button" class="text-2xl leading-none px-2" x-on:click="modalOpen = false">×</button>
                    </div>

                    <div x-show="cur.variants.length" class="mb-4">
                        <div class="font-medium mb-1">Varian</div>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="v in cur.variants" x-bind:key="v.id">
                                <button type="button" x-on:click="curVariant = v.id"
                                        x-bind:class="curVariant === v.id ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                                        class="px-4 py-2 rounded-lg text-sm">
                                    <span x-text="v.name"></span>
                                    <span x-show="v.price_diff !== 0" x-text="' (' + (v.price_diff > 0 ? '+' : '') + rp(v.price_diff) + ')'"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <template x-for="g in cur.groups" x-bind:key="g.id">
                        <div class="mb-4">
                            <div class="font-medium mb-1">
                                <span x-text="g.name"></span>
                                <span class="text-xs text-espresso" x-text="g.required ? ' (wajib, maks ' + g.max + ')' : ' (opsional, maks ' + g.max + ')'"></span>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="m in g.modifiers" x-bind:key="m.id">
                                    <button type="button" x-on:click="toggleMod(g, m)"
                                            x-bind:class="modSelected(g, m) ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                                            class="px-4 py-2 rounded-lg text-sm">
                                        <span x-text="m.name"></span>
                                        <span x-show="m.price > 0" x-text="' (+' + rp(m.price) + ')'"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>

                    <input type="text" x-model="curNotes" maxlength="150" placeholder="Catatan (mis. less sugar)"
                           class="w-full rounded-lg border border-cream bg-white px-3 py-2 mb-4">

                    <p x-show="!curValid" class="text-xs text-red-700 mb-2">Pilih opsi yang wajib terlebih dahulu.</p>
                    <div class="sticky bottom-0 -mx-4 px-4 pt-3 bg-warm border-t border-cream flex items-center gap-3"
                         style="padding-bottom: calc(.75rem + env(safe-area-inset-bottom))">
                        <div class="flex items-center gap-2">
                            <button type="button" class="w-10 h-10 rounded-lg bg-cream text-xl" x-on:click="curQty = Math.max(1, curQty - 1)">−</button>
                            <span class="w-8 text-center font-semibold" x-text="curQty"></span>
                            <button type="button" class="w-10 h-10 rounded-lg bg-cream text-xl" x-on:click="curQty = Math.min(99, curQty + 1)">+</button>
                        </div>
                        <button type="button" x-on:click="confirmAdd()" x-bind:disabled="!curValid"
                                x-bind:class="curValid ? 'bg-caramel' : 'bg-gray-300'"
                                class="flex-1 text-white font-semibold rounded-lg py-3">
                            Tambah · <span x-text="rp(curUnit * curQty)"></span>
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- ===== Jendela keranjang & pembayaran ===== --}}
    <div x-show="cartOpen && view === 'menu'" class="fixed inset-0 z-50 bg-black/50 pos-cart-overlay" x-on:click.self="cartOpen = !isWide ? false : true">
        <div class="absolute bottom-0 inset-x-0 bg-warm rounded-t-2xl p-4 max-h-[94vh] overflow-y-auto pos-cart-panel"
             style="padding-bottom: calc(1rem + env(safe-area-inset-bottom))">

            <div class="flex justify-between items-center mb-3">
                <div class="text-lg font-bold" x-text="curBill ? 'Tambah pesanan' : (isTable ? 'Bill baru' : 'Pesanan')"></div>
                <button type="button" x-show="!isWide" class="text-2xl leading-none px-2" x-on:click="cartOpen = false">×</button>
            </div>

            {{-- Konteks bill terbuka: item yang sudah dikirim --}}
            <div x-show="curBill" class="mb-3">
                <div class="bg-white border border-cream rounded-xl">
                    <div class="px-3 pt-2 pb-1 text-xs font-semibold text-espresso/70 flex justify-between">
                        <span x-text="'Sudah dikirim · ' + (curBill ? curBill.number : '')"></span>
                        <span x-text="curBill ? rp(curBill.total) : ''"></span>
                    </div>
                    <template x-for="(it, i) in (curBill ? curBill.items : [])" x-bind:key="i">
                        <div class="px-3 py-1.5 flex justify-between gap-3 text-sm border-t border-cream/70 text-espresso/80">
                            <div class="min-w-0">
                                <span x-text="it.qty + ' × ' + it.name"></span>
                                <span class="text-[10px] bg-cream rounded-full px-1.5 py-0.5 ml-1" x-show="curBill.rounds > 1" x-text="'R' + it.round"></span>
                                <div class="text-xs" x-show="it.variant || it.mods" x-text="[it.variant, it.mods].filter(Boolean).join(' · ')"></div>
                            </div>
                            <span class="shrink-0" x-text="rp(it.total)"></span>
                        </div>
                    </template>
                </div>
                <a x-bind:href="curBill ? (cfg.ordersUrl + '/' + curBill.id) : '#'" class="block text-center text-sm text-espresso underline mt-2">Lihat tagihan, bayar, atau batalkan</a>
            </div>

            {{-- Jenis layanan --}}
            <div x-show="!curBill && !isTable" class="grid grid-cols-3 gap-2 mb-3 text-sm">
                <button type="button" x-on:click="serviceType = 'DINE_IN'"
                        x-bind:class="serviceType === 'DINE_IN' ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                        class="rounded-lg py-2">Makan di tempat</button>
                <button type="button" x-on:click="serviceType = 'TAKEAWAY'"
                        x-bind:class="serviceType === 'TAKEAWAY' ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                        class="rounded-lg py-2">Bawa pulang</button>
                <button type="button" x-on:click="serviceType = 'DELIVERY'"
                        x-bind:class="serviceType === 'DELIVERY' ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                        class="rounded-lg py-2">Antar</button>
            </div>

            <div x-show="!curBill && !isTable && serviceType === 'DINE_IN'" class="mb-3">
                <select x-model="tableId" class="w-full rounded-lg border border-cream bg-white px-3 py-2">
                    <option value="">Meja (opsional)</option>
                    <template x-for="t in tables" x-bind:key="t.id">
                        <option x-bind:value="t.id" x-text="t.label + (t.status === 'OCCUPIED' ? ' (terisi)' : '')"></option>
                    </template>
                </select>
            </div>

            <div x-show="!curBill" class="grid grid-cols-2 gap-2 mb-3">
                <input type="text" x-model="customerName" maxlength="100" placeholder="Nama pelanggan (opsional)"
                       class="rounded-lg border border-cream bg-white px-3 py-2">
                <input type="text" x-model="customerPhone" maxlength="30" placeholder="No. HP (opsional)" inputmode="tel"
                       class="rounded-lg border border-cream bg-white px-3 py-2">
            </div>

            <div x-show="!curBill && serviceType === 'DELIVERY'" class="mb-3">
                <textarea x-model="address" rows="2" maxlength="300" placeholder="Alamat pengantaran *"
                          class="w-full rounded-lg border border-cream bg-white px-3 py-2"></textarea>
            </div>

            {{-- Isi keranjang --}}
            <div x-show="curBill && cart.length" class="text-xs font-semibold text-espresso/70 mb-1 px-1">Tambahan baru (belum dikirim)</div>
            <div x-show="!cart.length" class="text-center text-espresso/70 py-10 text-sm">
                <div class="mx-auto w-14 h-14 rounded-2xl bg-cream text-espresso flex items-center justify-center mb-3">{!! \App\Support\Icon::svg('cart', 'w-7 h-7') !!}</div>
                Keranjang masih kosong.<br>Ketuk produk untuk menambahkan.
            </div>
            <div x-show="cart.length" class="bg-white border border-cream rounded-xl divide-y divide-cream mb-3">
                <template x-for="l in cart" x-bind:key="l.key">
                    <div class="p-3 flex gap-3 items-center">
                        <div class="flex-1 min-w-0">
                            <div class="font-semibold text-sm" x-text="l.name"></div>
                            <div class="text-xs text-espresso" x-show="l.variant_name" x-text="l.variant_name"></div>
                            <div class="text-xs text-espresso" x-show="l.mods.length" x-text="'+ ' + l.mods.map(m => m.name).join(', ')"></div>
                            <div class="text-xs italic text-espresso" x-show="l.notes" x-text="'“' + l.notes + '”'"></div>
                            <div class="text-sm font-bold text-caramel" x-text="rp(l.unit * l.qty)"></div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" class="w-8 h-8 rounded-lg bg-cream" x-on:click="dec(l)">−</button>
                            <span class="w-6 text-center text-sm font-semibold" x-text="l.qty"></span>
                            <button type="button" class="w-8 h-8 rounded-lg bg-cream" x-on:click="inc(l)">+</button>
                        </div>
                        <button type="button" class="text-red-600 text-lg px-1" x-on:click="remove(l)">🗑</button>
                    </div>
                </template>
            </div>

            <input x-show="!curBill" type="text" x-model="orderNotes" maxlength="300" placeholder="Catatan pesanan (opsional)"
                   class="w-full rounded-lg border border-cream bg-white px-3 py-2 mb-3">

            {{-- Voucher --}}
            <div x-show="!curBill" class="mb-3">
                <div class="flex gap-2">
                    <input type="text" x-model="voucherCode" maxlength="40" placeholder="Kode voucher" x-bind:disabled="voucherOk"
                           class="flex-1 min-w-0 rounded-lg border border-cream bg-white px-3 py-2 uppercase">
                    <button type="button" x-show="!voucherOk" x-on:click="checkVoucher()" x-bind:disabled="voucherBusy || !voucherCode.trim()"
                            class="bg-espresso text-cream px-4 rounded-lg text-sm">Pakai</button>
                    <button type="button" x-show="voucherOk" x-on:click="clearVoucher()"
                            class="bg-red-100 text-red-700 px-4 rounded-lg text-sm">Lepas</button>
                </div>
                <div class="text-xs mt-1" x-show="voucherMsg" x-bind:class="voucherOk ? 'text-green-700' : 'text-red-700'" x-text="voucherMsg"></div>
            </div>

            {{-- Diskon (hanya jika diizinkan) --}}
            <div x-show="!curBill && cfg.canDiscount && !voucherOk" class="flex gap-2 mb-3">
                <select x-model="discType" class="rounded-lg border border-cream bg-white px-2 py-2">
                    <option value="NOMINAL">Diskon Rp</option>
                    <option value="PERCENT">Diskon %</option>
                </select>
                <input type="number" x-model="discValue" min="0" inputmode="numeric" placeholder="0"
                       class="flex-1 rounded-lg border border-cream bg-white px-3 py-2">
            </div>

            {{-- Ringkasan tambahan untuk bill terbuka --}}
            <div x-show="curBill" class="bg-cream rounded-xl p-3 text-sm space-y-1 mb-3">
                <div class="flex justify-between"><span>Tagihan sekarang</span><span x-text="curBill ? rp(curBill.total) : ''"></span></div>
                <div class="flex justify-between text-amber-800" x-show="curBill && curBill.paid > 0"><span>Sudah dibayar</span><span x-text="curBill ? ('− ' + rp(curBill.paid)) : ''"></span></div>
                <div class="flex justify-between"><span>Tambahan (sebelum pajak/service)</span><span x-text="rp(subtotal)"></span></div>
                <div class="text-xs text-espresso/70">Total akhir dihitung server setelah tambahan dikirim.</div>
            </div>

            {{-- Ringkasan --}}
            <div x-show="!curBill" class="bg-cream rounded-xl p-3 text-sm space-y-1 mb-3">
                <div class="flex justify-between"><span>Subtotal</span><span x-text="rp(subtotal)"></span></div>
                <div class="flex justify-between" x-show="discount > 0"><span>Diskon</span><span x-text="'− ' + rp(discount)"></span></div>
                <div class="flex justify-between" x-show="service > 0"><span>Service</span><span x-text="rp(service)"></span></div>
                <div class="flex justify-between" x-show="tax > 0"><span>Pajak</span><span x-text="rp(tax)"></span></div>
                <div class="flex justify-between text-lg font-bold pt-1 border-t border-white">
                    <span>Total</span><span x-text="rp(total)"></span>
                </div>
            </div>

            <div x-show="!curBill && isTable" class="mb-3">
                <button type="button" x-on:click="payNow = !payNow" class="w-full bg-cream text-espresso text-sm rounded-lg py-2"
                        x-text="payNow ? 'Batal bayar sekarang' : 'Bayar sekarang (tanpa kirim dulu)'"></button>
            </div>

            <div x-show="!curBill && showPay">
            {{-- Pembayaran --}}
            <div class="grid grid-cols-3 gap-2 mb-3 text-sm">
                <button type="button" x-on:click="method = 'CASH'"
                        x-bind:class="method === 'CASH' ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                        class="rounded-lg py-2">Tunai</button>
                <button type="button" x-on:click="method = 'QRIS'"
                        x-bind:class="method === 'QRIS' ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                        class="rounded-lg py-2">QRIS</button>
                <button type="button" x-on:click="method = 'TRANSFER'"
                        x-bind:class="method === 'TRANSFER' ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                        class="rounded-lg py-2">Transfer</button>
            </div>

            <div x-show="method === 'CASH'" class="mb-3">
                <input type="number" x-model="received" min="0" inputmode="numeric" placeholder="Uang diterima"
                       class="w-full rounded-lg border border-cream bg-white px-3 py-3 text-lg mb-2">
                <div class="flex flex-wrap gap-2 mb-2">
                    <template x-for="a in quickAmounts" x-bind:key="a">
                        <button type="button" x-on:click="received = a"
                                class="bg-cream text-espresso text-sm px-3 py-2 rounded-lg"
                                x-text="a === total ? 'Uang pas' : rp(a)"></button>
                    </template>
                </div>
                <div class="text-sm">Kembalian: <b x-text="rp(change)"></b></div>
            </div>

            <div x-show="method === 'QRIS'" class="mb-3 text-sm bg-cream rounded-lg p-3">
                <div x-text="cfg.qrisNote || 'Minta pelanggan membayar via QRIS, lalu pastikan pembayaran sudah masuk.'"></div>
                <div class="text-xs text-espresso mt-1">Tekan "Bayar &amp; simpan" setelah pembayaran terkonfirmasi.</div>
            </div>
            <div x-show="method === 'TRANSFER'" class="mb-3 text-sm bg-cream rounded-lg p-3">
                <div x-text="cfg.transferNote || 'Minta pelanggan transfer, lalu pastikan dana sudah masuk.'"></div>
                <div class="text-xs text-espresso mt-1">Tekan "Bayar &amp; simpan" setelah pembayaran terkonfirmasi.</div>
            </div>

            </div>

            <div x-show="error" class="mb-3 bg-red-100 text-red-800 text-sm rounded-lg p-3" x-text="error"></div>

            {{-- Bill terbuka: kirim tambahan --}}
            <button type="button" x-show="curBill" x-on:click="submitAdd()" x-bind:disabled="!canAdd"
                    x-bind:class="canAdd ? 'bg-caramel' : 'bg-gray-300'"
                    class="w-full text-white font-semibold rounded-lg py-3 mb-2">
                <span x-show="!busy">Kirim tambahan ke dapur · <span x-text="rp(subtotal)"></span></span>
                <span x-show="busy">Mengirim…</span>
            </button>

            {{-- Mode meja, bill baru: kirim ke dapur dulu, bayar nanti --}}
            <button type="button" x-show="!curBill && isTable && !payNow" x-on:click="submit('LATER')" x-bind:disabled="!canLater"
                    x-bind:class="canLater ? 'bg-caramel' : 'bg-gray-300'"
                    class="w-full text-white font-semibold rounded-lg py-3 mb-2">
                <span x-show="!busy">Kirim ke dapur · <span x-text="rp(total)"></span></span>
                <span x-show="busy">Mengirim…</span>
            </button>

            <button type="button" x-show="!curBill && showPay" x-on:click="submit('PAY')" x-bind:disabled="!canPay"
                    x-bind:class="canPay ? 'bg-caramel' : 'bg-gray-300'"
                    class="w-full text-white font-semibold rounded-lg py-3 mb-2">
                <span x-show="!busy">Bayar &amp; simpan · <span x-text="rp(total)"></span></span>
                <span x-show="busy">Menyimpan…</span>
            </button>
            <button type="button" x-show="!curBill && !isTable" x-on:click="submit('LATER')" x-bind:disabled="!canLater"
                    x-bind:class="canLater ? 'bg-espresso text-cream' : 'bg-gray-300 text-white'"
                    class="w-full rounded-lg py-2 text-sm">
                Simpan dulu, bayar nanti
            </button>
        </div>
    </div>

    {{-- ===== Berhasil ===== --}}
    <div x-show="done" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
        <div class="bg-warm rounded-2xl p-6 w-full max-w-sm text-center">
            <div class="text-5xl mb-2">✅</div>
            <div class="text-lg font-bold">Pesanan tersimpan</div>
            <div class="text-2xl font-bold text-caramel my-1" x-text="done ? done.number : ''"></div>
            <div class="text-sm" x-text="done ? 'Total ' + rp(done.total) : ''"></div>
            <div class="text-sm" x-show="done && done.payment_status === 'PAID'">Status: <b>Lunas</b></div>
            <div class="text-sm" x-show="done && done.payment_status !== 'PAID'">Status: <b>Belum dibayar</b></div>
            <div class="text-lg mt-2" x-show="done && done.change > 0">Kembalian: <b x-text="done ? rp(done.change) : ''"></b></div>
            <div class="text-sm" x-show="done && done.round > 1">Tambahan ronde <b x-text="done ? done.round : ''"></b> terkirim ke dapur.</div>
            <a x-bind:href="done ? (cfg.ordersUrl + '/' + done.id + '?print=1' + (isTable ? '&round=' + (done.round || 1) : '')) : '#'"
               class="block w-full bg-espresso text-cream text-center font-semibold rounded-lg py-3 mt-4"
               x-text="isTable ? '🖨 Cetak KOT ronde ' + (done ? (done.round || 1) : 1) : '🖨 Cetak struk / KOT'"></a>
            <button type="button" x-on:click="finishDone()"
                    class="w-full bg-caramel text-white font-semibold rounded-lg py-3 mt-2" x-text="isTable ? 'Kembali ke daftar meja' : 'Pesanan baru'"></button>
            <a x-bind:href="cfg.ordersUrl" class="block text-sm text-espresso underline mt-3">Lihat daftar pesanan</a>
        </div>
    </div>
</div>
@endsection
