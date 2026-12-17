@extends('layouts.app')
@section('title', 'Kasir — OVI CAFE POS')

@section('content')
<style>
/* Langkah 18/18b: (1) area gulir panel pesanan TIDAK boleh bergoyang; (2) kotak bawah (Total + pembayaran) dipadatkan
   di layar lebar supaya daftar pesanan lebih luas; (3) tepi bawah daftar diberi pudar halus agar tidak tampak "terpotong".
   Murni tampilan, tidak mengubah hitungan atau alur bayar.
   Catatan: ovi.css memasang tinggi minimum global pada tombol (40-44px) dan isian (44-48px) di tablet; karena itu
   aturan padat di bawah memakai !important pada min-height. */
.pos-cart-panel .pos-cart-scroll {
  overflow-x: hidden !important;               /* tidak boleh bergeser ke samping sedikit pun */
  overflow-y: auto !important;
  overscroll-behavior: none !important;        /* tanpa efek memantul/meregang di ujung gulir */
  touch-action: pan-y;
  -webkit-overflow-scrolling: touch;
}
.pos-cart-panel .pos-cart-scroll > * { max-width: 100%; }
.pos-cart-panel .pos-cart-scroll input, .pos-cart-panel .pos-cart-scroll select, .pos-cart-panel .pos-cart-scroll textarea { max-width: 100%; box-sizing: border-box; }

/* Langkah 18c: area produk (tengah) pas dengan ruangnya. (1) Baris kategori menggulir penuh sampai tepi bilah (tidak lagi
   terpotong keras di dalam kotak isi); chip pertama tetap rata dengan kolom pencarian. (2) Di layar lebar, jarak kolom produk
   ke panel Pesanan disamakan dengan jarak kirinya (16px, tadinya 32px), sehingga kartu produk melebar mengisi ruang. */
.pos-sticky .oc-chips { margin-left: -16px; margin-right: -16px; padding-left: 16px; padding-right: 16px; scroll-padding-left: 16px; scroll-padding-right: 16px; }
@media (min-width: 1024px) {
  .pos-root { margin-right: var(--panel-w); }
}
/* Langkah 18d: bilah pencarian + kategori punya posisi/ukuran yang SAMA saat belum digulir dan saat menempel di atas.
   Sebelumnya: belum digulir = 60 (bilah atas) + 20 (padding main) - 4 = 76px dari atas halaman, menempel = 60px, jadi isinya
   melompat 16px ke atas saat digulir. Kini margin-atas -20px meniadakan padding main sehingga keduanya 60px. */
.pos-sticky { margin-top: -20px; padding-top: 12px; }

@media (min-width: 1024px) {
  /* ruang di ujung bawah daftar + pudar halus tepat di atas kotak bawah (penanda "masih bisa digulir") */
  .pos-cart-panel .pos-cart-scroll { padding-bottom: 1.5rem !important; }
  .pos-cart-panel .pos-cart-foot { position: relative; }
  .pos-cart-panel .pos-cart-foot::before {
    content: ""; position: absolute; left: 0; right: 0; top: -1.5rem; height: 1.5rem; pointer-events: none;
    background: linear-gradient(to bottom, rgba(255, 251, 245, 0), var(--paper, #FFFBF5));
  }

  /* bagian atas lebih rapat */
  .pos-cart-panel .oc-head { margin-bottom: .25rem; }
  .pos-cart-panel .oc-svc { gap: .35rem; margin-bottom: .35rem; }
  .pos-cart-panel .oc-svc button { padding-top: .25rem; padding-bottom: .25rem; font-size: .8125rem; min-height: 36px !important; }
  .pos-cart-panel .oc-name { padding-top: .25rem; padding-bottom: .25rem; margin-bottom: .35rem; min-height: 38px !important; }
  .pos-cart-panel .oc-detailbtn { padding: .3rem .85rem; margin-bottom: .35rem; min-height: 40px !important; }

  /* baris item lebih ramping */
  .pos-cart-panel .oc-row { padding: .45rem .65rem; gap: .5rem; }
  .pos-cart-panel .oc-row button { width: 2.25rem; height: 2.25rem; min-height: 0 !important; font-size: 1rem; }

  /* kotak bawah dipadatkan */
  .pos-cart-panel .pos-cart-foot { padding-top: .4rem; }
  .pos-cart-panel .oc-sum { padding: .3rem .7rem; margin-bottom: .35rem; }
  .pos-cart-panel .oc-sum .text-lg { font-size: 1.05rem; line-height: 1.35; }
  .pos-cart-panel .oc-methods { gap: .35rem; margin-bottom: .35rem; }
  .pos-cart-panel .oc-methods button { padding-top: .2rem; padding-bottom: .2rem; font-size: .8125rem; min-height: 36px !important; }
  .pos-cart-panel .oc-cash { margin-bottom: .35rem; display: grid; grid-template-columns: minmax(0, 1fr) auto; column-gap: .6rem; row-gap: .3rem; align-items: center; }
  .pos-cart-panel .oc-cash-in { padding: .2rem .7rem; font-size: 1rem; margin-bottom: 0; min-height: 38px !important; }
  .pos-cart-panel .oc-change { margin: 0; font-size: .8125rem; white-space: nowrap; }
  .pos-cart-panel .oc-quick { grid-column: 1 / -1; gap: .3rem; }
  .pos-cart-panel .oc-qbtn { padding: .15rem .6rem; font-size: .75rem; min-height: 30px !important; }
  .pos-cart-panel .oc-note { margin-bottom: .35rem; padding: .4rem .7rem; }
  .pos-cart-panel .oc-actions button { padding-top: .3rem; padding-bottom: .3rem; min-height: 42px !important; }
}
</style>
<script>
window.POS_CFG = @json($cfg);

function posApp(cfg) {
  return {
    cfg: cfg,
    cats: cfg.categories,
    products: cfg.products,
    tables: cfg.tables,
    catId: null,
    q: '',
    cart: [],

    // jendela pilih varian/topping
    modalOpen: false, cur: null, curVariant: null, curMods: {}, curQty: 1, curNotes: '',

    // jendela keranjang / pembayaran
    cartOpen: false, detailOpen: false,
    isWide: false, flash: '', _ft: null,
    serviceType: 'DINE_IN', tableId: '', customerName: '', customerPhone: '', address: '', orderNotes: '',
    discType: 'NOMINAL', discValue: '',
    voucherCode: '', voucherOk: null, voucherMsg: '', voucherBusy: false,
    method: 'CASH', received: '',
    busy: false, error: '', done: null,

    // Langkah 8t: pesanan belum dibayar + tambah item ke pesanan yang sama
    addTo: null, unpaid: cfg.unpaid || [], unpaidOpen: false, unpaidBusy: false, unpaidErr: '',

    // Langkah 8z: satukan pesanan belum dibayar (meja/layanan mengikuti pesanan tujuan = yang paling lama)
    mergeSel: [], mergeConfirm: false, mergeBusy: false, mergeErr: '', mergeOk: '',

    // Langkah 8u: tandai produk Habis
    soldOpen: false, soldQ: '', soldOnly: false, soldBusy: {}, soldErr: '',

    rp(n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); },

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
    get canLater() { return this.cart.length > 0 && !this.busy && this.deliveryOk; },

    init() {
      // Layar lebar (tablet landscape / laptop): keranjang tampil sebagai panel di kanan
      const mq = window.matchMedia('(min-width: 1024px)');
      this.isWide = mq.matches;
      if (this.isWide) this.cartOpen = true;
      const onMq = (e) => { this.isWide = e.matches; this.cartOpen = e.matches; };
      if (mq.addEventListener) { mq.addEventListener('change', onMq); } else if (mq.addListener) { mq.addListener(onMq); }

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

    // ---------- Langkah 8t: belum dibayar / tambah pesanan ----------
    get addTotal() {
      if (!this.addTo) return 0;
      const sub = this.addTo.subtotal + this.subtotal;
      const base = Math.max(0, sub - Math.min(this.addTo.discount, sub));
      const svc = Math.round(base * this.cfg.service / 100);
      return base + svc + Math.round((base + svc) * this.cfg.tax / 100);
    },
    get canAppend() { return !!this.addTo && this.cart.length > 0 && !this.busy; },

    // ---------- Langkah 8u: produk habis ----------
    get soldCount() { return this.products.filter(p => p.sold_out).length; },
    get soldList() {
      const q = this.soldQ.trim().toLowerCase();
      return this.products.filter(p =>
        (!this.soldOnly || p.sold_out) &&
        (q === '' || p.name.toLowerCase().includes(q))
      );
    },
    async setSold(p, val) {
      if (this.soldBusy[p.id]) return;
      this.soldErr = ''; this.soldBusy[p.id] = true;
      try {
        const res = await fetch(this.cfg.soldUrl.replace('__ID__', p.id), {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json', 'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
          },
          body: JSON.stringify({ sold_out: val })
        });
        let data = {};
        try { data = await res.json(); } catch (e) {}
        if (res.ok && data.ok) { p.sold_out = !!data.sold_out; }
        else { this.soldErr = data.message || 'Perubahan tidak tersimpan. Coba lagi.'; }
      } catch (e) {
        this.soldErr = 'Tidak dapat terhubung ke server. Perubahan tidak tersimpan.';
      }
      this.soldBusy[p.id] = false;
    },

    async openUnpaid() {
      this.unpaidOpen = true; this.unpaidErr = ''; this.unpaidBusy = true;
      this.mergeSel = []; this.mergeConfirm = false; this.mergeErr = ''; this.mergeOk = '';
      try {
        const res = await fetch(this.cfg.unpaidUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        if (res.ok && data.ok) { this.unpaid = data.orders; }
        else { this.unpaidErr = 'Daftar terbaru tidak bisa dimuat. Yang tampil bisa saja sudah lama.'; }
      } catch (e) {
        this.unpaidErr = 'Tidak dapat terhubung ke server. Yang tampil bisa saja sudah lama.';
      }
      this.unpaidBusy = false;
    },

    // ---------- Langkah 8z: satukan pesanan ----------
    get mergeOrders() { return this.unpaid.filter(o => this.mergeSel.includes(o.id)).sort((a, b) => a.id - b.id); },
    get mergeDest() { return this.mergeOrders[0] || null; },
    get mergeSum() { return this.mergeOrders.reduce((s, o) => s + Number(o.total || 0), 0); },

    toggleMerge(o, ev) {
      if (o.can_merge && !this.mergeBusy) {
        this.mergeOk = ''; this.mergeErr = '';
        if (this.mergeSel.includes(o.id)) {
          this.mergeSel = this.mergeSel.filter(i => i !== o.id);
        } else if (this.mergeSel.length >= 10) {
          this.mergeErr = 'Maksimal 10 pesanan sekali satukan.';
        } else {
          this.mergeSel = [...this.mergeSel, o.id];
        }
      }
      if (ev && ev.target) { ev.target.checked = this.mergeSel.includes(o.id); }
    },

    askMerge() {
      if (this.mergeSel.length < 2 || this.mergeBusy) return;
      this.mergeErr = ''; this.mergeOk = ''; this.mergeConfirm = true;
    },

    async reloadUnpaid() {
      try {
        const res = await fetch(this.cfg.unpaidUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        if (res.ok && data.ok) {
          this.unpaid = data.orders;
          const ada = this.unpaid.map(o => o.id);
          this.mergeSel = this.mergeSel.filter(i => ada.includes(i));
        }
      } catch (e) {}
    },

    async doMerge() {
      if (this.mergeBusy || this.mergeOrders.length < 2) return;
      this.mergeBusy = true; this.mergeErr = ''; this.mergeOk = '';
      const ids = this.mergeOrders.map(o => o.id);
      try {
        const res = await fetch(this.cfg.mergeUrl || (this.cfg.storeUrl + '/merge'), {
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
          this.unpaid = data.orders;
          this.mergeSel = [];
          this.mergeConfirm = false;
          this.mergeOk = data.order.merged.join(' + ') + ' disatukan ke ' + data.order.number
            + ' (' + data.order.qty + ' porsi dipindah). Total baru ' + this.rp(data.order.total) + '.';
        } else {
          this.mergeConfirm = false;
          if (res.status === 419) {
            this.mergeErr = 'Sesi habis. Muat ulang halaman lalu coba lagi.';
          } else if (data.errors) {
            this.mergeErr = Object.values(data.errors).flat().join(' ');
          } else {
            this.mergeErr = data.message || ('Gagal menyatukan pesanan (kode ' + res.status + ').');
          }
          await this.reloadUnpaid();
        }
      } catch (e) {
        this.mergeConfirm = false;
        this.mergeErr = 'Tidak dapat terhubung ke server. Periksa Wi-Fi lalu coba lagi.';
      }
      this.mergeBusy = false;
    },

    startAdd(o) {
      if (!o.can_add) return;
      if (this.cart.length) {
        this.unpaidErr = 'Keranjang masih berisi item. Selesaikan atau kosongkan dulu, baru tambah ke pesanan lama.';
        return;
      }
      this.addTo = o; this.unpaidOpen = false; this.error = ''; this.cartOpen = this.isWide;
    },

    cancelAdd() { this.addTo = null; this.cart = []; this.error = ''; this.cartOpen = this.isWide; },

    async submitAppend() {
      if (!this.canAppend) return;
      this.error = ''; this.busy = true;
      const target = this.addTo;
      try {
        const res = await fetch(this.cfg.appendUrl.replace('__ID__', target.id), {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json', 'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
          },
          body: JSON.stringify({
            items: this.cart.map(l => ({
              product_id: l.product_id, variant_id: l.variant_id, qty: l.qty,
              notes: l.notes || null, modifier_ids: l.mods.map(m => m.id)
            }))
          })
        });
        let data = {};
        try { data = await res.json(); } catch (e) {}
        if (res.ok && data.ok) {
          this.done = data.order;
          this.resetOrder();
          this.addTo = null;
        } else if (res.status === 419) {
          this.error = 'Sesi habis. Muat ulang halaman lalu coba lagi.';
        } else if (data.errors) {
          this.error = Object.values(data.errors).flat().join(' ');
        } else {
          this.error = data.message || ('Gagal menambah pesanan (kode ' + res.status + ').');
        }
      } catch (e) {
        this.error = 'Tidak dapat terhubung ke server. Periksa Wi-Fi lalu coba lagi.';
      }
      this.busy = false;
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

<div x-data="posApp(window.POS_CFG)" x-cloak class="pos-root">

    <div x-show="flash" x-transition.opacity class="fixed left-1/2 -translate-x-1/2 z-40 bg-deep text-cream text-sm font-medium px-4 py-2 rounded-full shadow-xl"
         style="top: calc(var(--topbar-h) + 14px)">
        <span x-text="flash"></span> <span class="text-caramel">+1</span>
    </div>

    {{-- ===== Pencarian + kategori ===== --}}
    <div class="pos-sticky">
    <div class="flex gap-2 mb-2">
        <div class="relative flex-1 min-w-0">
            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-espresso/45 pointer-events-none">{!! \App\Support\Icon::svg('search', 'w-5 h-5') !!}</span>
            <input type="text" x-model.debounce.150ms="q" placeholder="Cari produk…"
                   class="w-full rounded-xl border border-cream bg-white pl-11 pr-3 py-3">
        </div>
        <button type="button" x-on:click="openUnpaid()"
                class="shrink-0 rounded-xl bg-cream text-espresso px-3 text-sm font-semibold flex items-center gap-1.5 whitespace-nowrap">
            Belum dibayar
            <span x-show="unpaid.length > 0" x-text="unpaid.length"
                  class="min-w-[22px] h-[22px] px-1 rounded-full bg-caramel text-white text-xs font-bold inline-flex items-center justify-center"></span>
        </button>
        <button type="button" x-on:click="soldOpen = true; soldErr = ''"
                class="shrink-0 rounded-xl bg-cream text-espresso px-3 text-sm font-semibold flex items-center gap-1.5 whitespace-nowrap">
            Habis
            <span x-show="soldCount > 0" x-text="soldCount"
                  class="min-w-[22px] h-[22px] px-1 rounded-full bg-red-600 text-white text-xs font-bold inline-flex items-center justify-center"></span>
        </button>
    </div>

    <div x-show="addTo" class="mb-2 flex items-center justify-between gap-2 bg-cream border border-caramel rounded-xl px-3 py-2 text-sm">
        <span class="min-w-0">Tambah ke <b x-text="addTo ? addTo.number : ''"></b>
            <span class="text-espresso" x-text="addTo ? '· ' + addTo.where : ''"></span></span>
        <button type="button" class="shrink-0 text-red-700 font-semibold" x-on:click="cancelAdd()">Batal</button>
    </div>

    <div class="flex gap-2 overflow-x-auto pb-1 oc-chips">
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
            <button type="button" x-on:click="pick(p)" x-bind:disabled="p.sold_out"
                    x-bind:class="p.sold_out ? 'opacity-50 grayscale' : ''"
                    class="prod-card bg-white border border-cream rounded-2xl p-2 text-left">
                <span x-show="p.sold_out" class="absolute top-3 left-3 z-10 rounded-full bg-red-600 text-white text-[11px] font-bold px-2.5 py-0.5 shadow">Habis</span>
                <span x-show="inCart(p) > 0" class="absolute top-3 right-3 z-10 min-w-[24px] h-6 px-1.5 rounded-full bg-caramel text-white text-xs font-bold flex items-center justify-center shadow"
                      x-text="inCart(p)"></span>
                <div class="prod-img aspect-square rounded-xl flex items-center justify-center overflow-hidden text-4xl mb-2">
                    <img x-show="p.image_url" x-bind:src="p.image_url" alt="" loading="lazy" decoding="async" class="w-full h-full object-cover">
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

    {{-- ===== Bar keranjang (melayang) ===== --}}
    <div x-show="cart.length && !isWide" class="pos-cartbar fixed inset-x-0 z-30 px-4"
         style="bottom: calc(82px + env(safe-area-inset-bottom))">
        <button type="button" x-on:click="openCart()"
                class="w-full max-w-5xl mx-auto flex items-center justify-between bg-caramel text-white font-semibold rounded-2xl px-5 py-3.5 shadow-xl">
            <span class="flex items-center gap-2.5">{!! \App\Support\Icon::svg('cart', 'w-5 h-5') !!}<span><span x-text="count"></span> item</span></span>
            <span class="flex items-center gap-2"><span x-text="rp(total)"></span><span class="text-[11px] bg-white/25 rounded-full px-2.5 py-0.5">Lihat</span></span>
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
    <div x-show="cartOpen" class="fixed inset-0 z-50 bg-black/50 pos-cart-overlay" x-on:click.self="cartOpen = !isWide ? false : true">
        <div class="absolute bottom-0 inset-x-0 bg-warm rounded-t-2xl p-4 max-h-[94vh] pos-cart-panel"
             style="padding-bottom: calc(1rem + env(safe-area-inset-bottom))">

            <div class="flex justify-between items-center mb-3 oc-head">
                <div class="text-lg font-bold" x-text="addTo ? 'Tambah ke ' + addTo.number : 'Pesanan'">Pesanan</div>
                <button type="button" x-show="!isWide" class="text-2xl leading-none px-2" x-on:click="cartOpen = false">×</button>
            </div>

            <div class="pos-cart-scroll">
            <div x-show="!addTo">
            {{-- Jenis layanan --}}
            <div class="grid grid-cols-3 gap-2 mb-3 text-sm oc-svc">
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

            <input type="text" x-model="customerName" maxlength="100" placeholder="Nama pelanggan (opsional)"
                   class="w-full rounded-lg border border-cream bg-white px-3 py-2 mb-3 oc-name">

            <div x-show="serviceType === 'DELIVERY'" class="mb-3">
                <textarea x-model="address" rows="2" maxlength="300" placeholder="Alamat pengantaran *"
                          class="w-full rounded-lg border border-cream bg-white px-3 py-2"></textarea>
            </div>

            </div>

            <div x-show="!addTo">
            <button type="button" x-on:click="detailOpen = !detailOpen"
                    class="w-full flex items-center justify-between gap-3 bg-cream text-espresso rounded-xl px-4 py-3 text-left mb-3 oc-detailbtn">
                <span class="min-w-0">
                    <span class="block text-sm font-semibold">Detail pesanan</span>
                    <span class="block text-xs text-espresso/70 truncate"
                          x-text="[(serviceType === 'DINE_IN' && tableId) ? (tables.find(t => String(t.id) === String(tableId)) || {}).label : '', customerPhone.trim() ? 'HP' : '', orderNotes.trim() ? 'catatan' : '', voucherOk ? 'voucher' : '', (cfg.canDiscount && !voucherOk && Number(discValue) > 0) ? 'diskon' : ''].filter(Boolean).join(' · ') || 'Meja, HP, catatan, voucher, diskon'"></span>
                </span>
                <span class="shrink-0 text-lg leading-none" style="transition: transform .2s" x-bind:style="detailOpen ? 'transform: rotate(180deg)' : ''">⌄</span>
            </button>

            <div x-show="detailOpen">
            <div x-show="serviceType === 'DINE_IN'" class="mb-3">
                <select x-model="tableId" class="w-full rounded-lg border border-cream bg-white px-3 py-2">
                    <option value="">Meja (opsional)</option>
                    <template x-for="t in tables" x-bind:key="t.id">
                        <option x-bind:value="t.id" x-text="t.label + (t.status === 'OCCUPIED' ? ' (terisi)' : '')"></option>
                    </template>
                </select>
            </div>

            <input type="text" x-model="customerPhone" maxlength="30" placeholder="No. HP (opsional)" inputmode="tel"
                   class="w-full rounded-lg border border-cream bg-white px-3 py-2 mb-3">

            <input type="text" x-model="orderNotes" maxlength="300" placeholder="Catatan pesanan (opsional)"
                   class="w-full rounded-lg border border-cream bg-white px-3 py-2 mb-3">

            {{-- Voucher --}}
            <div class="mb-3">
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
            <div x-show="cfg.canDiscount && !voucherOk" class="flex gap-2 mb-3">
                <select x-model="discType" class="rounded-lg border border-cream bg-white px-2 py-2">
                    <option value="NOMINAL">Diskon Rp</option>
                    <option value="PERCENT">Diskon %</option>
                </select>
                <input type="number" x-model="discValue" min="0" inputmode="numeric" placeholder="0"
                       class="flex-1 rounded-lg border border-cream bg-white px-3 py-2">
            </div>
            </div>{{-- /detailOpen --}}

            </div>

            {{-- Isi keranjang --}}
            <div x-show="!cart.length" class="text-center text-espresso/70 py-10 text-sm">
                <div class="mx-auto w-14 h-14 rounded-2xl bg-cream text-espresso flex items-center justify-center mb-3">{!! \App\Support\Icon::svg('cart', 'w-7 h-7') !!}</div>
                Keranjang masih kosong.<br>Ketuk produk untuk menambahkan.
            </div>
            <div x-show="cart.length" class="bg-white border border-cream rounded-xl divide-y divide-cream mb-3">
                <template x-for="l in cart" x-bind:key="l.key">
                    <div class="p-3 flex gap-3 items-center oc-row">
                        <div class="flex-1 min-w-0">
                            <div class="font-semibold text-sm" x-text="l.name"></div>
                            <div class="text-xs text-espresso" x-show="l.variant_name" x-text="l.variant_name"></div>
                            <div class="text-xs text-espresso" x-show="l.mods.length" x-text="'+ ' + l.mods.map(m => m.name).join(', ')"></div>
                            <div class="text-xs italic text-espresso" x-show="l.notes" x-text="'“' + l.notes + '”'"></div>
                            <div class="text-sm font-bold text-caramel" x-text="rp(l.unit * l.qty)"></div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" class="w-10 h-10 rounded-lg bg-cream text-lg" x-on:click="dec(l)">−</button>
                            <span class="w-6 text-center text-sm font-semibold" x-text="l.qty"></span>
                            <button type="button" class="w-10 h-10 rounded-lg bg-cream text-lg" x-on:click="inc(l)">+</button>
                        </div>
                        <button type="button" class="text-red-600 text-lg px-1" x-on:click="remove(l)">🗑</button>
                    </div>
                </template>
            </div>

            </div>{{-- /pos-cart-scroll --}}

            {{-- ===== Dasar keranjang: selalu terlihat (Langkah 13a) ===== --}}
            <div class="pos-cart-foot">

            {{-- Ringkasan (tambah pesanan) --}}
            <div x-show="addTo" class="bg-cream rounded-xl p-3 text-sm space-y-1 mb-3 oc-sum">
                <div class="flex justify-between"><span>Total pesanan sekarang</span><span x-text="addTo ? rp(addTo.total) : ''"></span></div>
                <div class="flex justify-between"><span>Item tambahan</span><span x-text="rp(subtotal)"></span></div>
                <div class="flex justify-between text-lg font-bold pt-1 border-t border-white">
                    <span>Total baru</span><span x-text="rp(addTotal)"></span>
                </div>
                <div class="text-xs text-espresso" x-show="addTo && addTo.discount > 0">Diskon manual pesanan ini tetap sebesar nominalnya.</div>
                <div class="text-xs text-espresso">Pembayaran dilakukan nanti di halaman pesanan.</div>
            </div>

            {{-- Ringkasan --}}
            <div x-show="!addTo" class="bg-cream rounded-xl p-3 text-sm space-y-1 mb-3 oc-sum">
                <div class="flex justify-between" x-show="discount > 0 || service > 0 || tax > 0"><span>Subtotal</span><span x-text="rp(subtotal)"></span></div>
                <div class="flex justify-between" x-show="discount > 0"><span>Diskon</span><span x-text="'− ' + rp(discount)"></span></div>
                <div class="flex justify-between" x-show="service > 0"><span>Service</span><span x-text="rp(service)"></span></div>
                <div class="flex justify-between" x-show="tax > 0"><span>Pajak</span><span x-text="rp(tax)"></span></div>
                <div class="flex justify-between text-lg font-bold">
                    <span>Total</span><span x-text="rp(total)"></span>
                </div>
            </div>

            <div x-show="!addTo">
            {{-- Pembayaran --}}
            <div class="grid grid-cols-3 gap-2 mb-3 text-sm oc-methods">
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

            <div x-show="method === 'CASH'" class="mb-3 oc-cash">
                <input type="number" x-model="received" min="0" inputmode="numeric" placeholder="Uang diterima"
                       class="w-full rounded-lg border border-cream bg-white px-3 py-2 text-lg mb-1 oc-cash-in">
                <div class="text-sm mb-2 oc-change">Kembalian: <b x-text="rp(change)"></b></div>
                <div class="flex gap-2 overflow-x-auto oc-quick">
                    <template x-for="a in quickAmounts" x-bind:key="a">
                        <button type="button" x-on:click="received = a"
                                class="shrink-0 whitespace-nowrap bg-cream text-espresso text-sm px-3 py-2 rounded-lg oc-qbtn"
                                x-text="a === total ? 'Uang pas' : rp(a)"></button>
                    </template>
                </div>
            </div>

            <div x-show="method === 'QRIS'" class="mb-3 text-sm bg-cream rounded-lg p-3 oc-note">
                <div x-text="cfg.qrisNote || 'Minta pelanggan membayar via QRIS, lalu pastikan pembayaran sudah masuk.'"></div>
                <div class="text-xs text-espresso mt-1">Tekan "Bayar &amp; simpan" setelah pembayaran terkonfirmasi.</div>
            </div>
            <div x-show="method === 'TRANSFER'" class="mb-3 text-sm bg-cream rounded-lg p-3 oc-note">
                <div x-text="cfg.transferNote || 'Minta pelanggan transfer, lalu pastikan dana sudah masuk.'"></div>
                <div class="text-xs text-espresso mt-1">Tekan "Bayar &amp; simpan" setelah pembayaran terkonfirmasi.</div>
            </div>

            </div>

            <div x-show="error" class="mb-3 bg-red-100 text-red-800 text-sm rounded-lg p-3" x-text="error"></div>

            <button type="button" x-show="addTo" x-on:click="submitAppend()" x-bind:disabled="!canAppend"
                    x-bind:class="canAppend ? 'bg-caramel' : 'bg-gray-300'"
                    class="w-full text-white font-semibold rounded-lg py-3 mb-2">
                <span x-show="!busy">Tambahkan ke pesanan · <span x-text="rp(subtotal)"></span></span>
                <span x-show="busy">Menyimpan…</span>
            </button>
            <button type="button" x-show="addTo" x-on:click="cancelAdd()"
                    class="w-full bg-cream text-espresso rounded-lg py-2 text-sm">Batal tambah pesanan</button>

            <div x-show="!addTo" class="flex gap-2 oc-actions">
            <button type="button" x-on:click="submit('LATER')" x-bind:disabled="!canLater"
                    x-bind:class="canLater ? 'bg-espresso text-cream' : 'bg-gray-300 text-white'"
                    class="shrink-0 rounded-lg px-4 py-3 text-sm font-semibold">
                Bayar nanti
            </button>
            <button type="button" x-on:click="submit('PAY')" x-bind:disabled="!canPay"
                    x-bind:class="canPay ? 'bg-caramel' : 'bg-gray-300'"
                    class="flex-1 min-w-0 text-white font-semibold rounded-lg py-3">
                <span x-show="!busy">Bayar &amp; simpan · <span x-text="rp(total)"></span></span>
                <span x-show="busy">Menyimpan…</span>
            </button>
            </div>
            </div>{{-- /pos-cart-foot --}}
        </div>
    </div>

    {{-- ===== Langkah 8t: daftar pesanan belum dibayar ===== --}}
    <div x-show="unpaidOpen" class="fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center" x-on:click.self="unpaidOpen = false">
        <div class="bg-warm rounded-t-2xl sm:rounded-2xl p-4 w-full max-w-lg max-h-[90vh] overflow-y-auto"
             style="padding-bottom: calc(1rem + env(safe-area-inset-bottom))">
            <div class="flex justify-between items-center mb-3">
                <div class="text-lg font-bold">Belum dibayar</div>
                <button type="button" class="text-2xl leading-none px-2" x-on:click="unpaidOpen = false">×</button>
            </div>
            <div x-show="unpaidBusy" class="text-sm text-espresso mb-2">Memuat daftar…</div>
            <div x-show="unpaidErr" class="mb-3 bg-red-100 text-red-800 text-sm rounded-lg p-3" x-text="unpaidErr"></div>
            <div x-show="mergeErr" class="mb-3 bg-red-100 text-red-800 text-sm rounded-lg p-3" x-text="mergeErr"></div>
            <div x-show="mergeOk" class="mb-3 bg-green-100 text-green-800 text-sm rounded-lg p-3" x-text="mergeOk"></div>
            <div x-show="unpaid.length >= 2 && mergeSel.length === 0 && !mergeOk" class="mb-3 text-xs text-espresso">Centang 2 pesanan atau lebih bila ingin disatukan menjadi satu tagihan.</div>
            <div x-show="!unpaidBusy && !unpaid.length" class="bg-cream rounded-xl p-6 text-center text-espresso text-sm">
                Tidak ada pesanan yang belum dibayar.
            </div>
            <div class="space-y-2">
                <template x-for="o in unpaid" x-bind:key="o.id">
                    <div class="bg-white border-2 rounded-xl p-3" x-bind:class="mergeSel.includes(o.id) ? 'border-caramel' : 'border-cream'">
                        <div class="flex justify-between items-start gap-2">
                            <div class="min-w-0 flex items-start gap-1">
                                <label class="shrink-0 flex items-center justify-center" style="width:2.5rem;height:2.5rem;margin:-0.4rem 0 0 -0.6rem">
                                    <input type="checkbox" aria-label="Pilih untuk disatukan"
                                           x-bind:checked="mergeSel.includes(o.id)" x-bind:disabled="!o.can_merge || mergeBusy"
                                           x-on:change="toggleMerge(o, $event)"
                                           style="width:1.4rem;height:1.4rem;accent-color:#C68E3F">
                                </label>
                                <div class="min-w-0">
                                    <div class="font-bold" x-text="o.number"></div>
                                    <div class="text-xs text-espresso" x-text="o.where + ' · ' + o.items + ' item · ' + o.time"></div>
                                    <span class="inline-block mt-1 text-xs rounded px-2 py-0.5 bg-cream text-espresso" x-text="o.status"></span>
                                </div>
                            </div>
                            <div class="font-bold text-espresso whitespace-nowrap" x-text="rp(o.total)"></div>
                        </div>
                        <div class="flex items-center gap-3 mt-2">
                            <button type="button" x-on:click="startAdd(o)" x-bind:disabled="!o.can_add"
                                    x-bind:class="o.can_add ? 'bg-caramel text-white' : 'bg-gray-200 text-gray-500'"
                                    class="flex-1 font-semibold text-sm rounded-lg py-2.5">Tambah pesanan</button>
                            <a x-bind:href="o.detail" class="text-sm text-espresso font-semibold text-center whitespace-nowrap rounded-lg py-2.5" style="border:2px solid currentColor;background:transparent;padding-left:1.25rem;padding-right:1.25rem;text-decoration:none">Buka</a>
                        </div>
                        <div x-show="o.voucher" class="text-xs text-espresso mt-1">Memakai voucher, jadi tidak bisa ditambah atau disatukan. Buat pesanan baru.</div>
                    </div>
                </template>
            </div>

            {{-- Langkah 8z: bilah bawah "Satukan" --}}
            <div x-show="mergeSel.length > 0" class="sticky bottom-0 -mx-4 px-4 pt-2 pb-1 mt-3 bg-warm border-t border-cream">
                <button type="button" x-on:click="askMerge()" x-bind:disabled="mergeSel.length < 2 || mergeBusy"
                        x-bind:class="mergeSel.length >= 2 ? 'bg-espresso text-cream' : 'bg-gray-300 text-white'"
                        class="w-full rounded-xl py-3 font-bold text-sm">
                    <span x-show="mergeSel.length >= 2" x-text="'Satukan (' + mergeSel.length + ') · ' + rp(mergeSum)"></span>
                    <span x-show="mergeSel.length < 2">Pilih 1 pesanan lagi untuk disatukan</span>
                </button>
                <button type="button" x-on:click="mergeSel = []" class="w-full text-xs text-espresso mt-1 py-1">Batal pilih</button>
            </div>
        </div>
    </div>

    {{-- ===== Langkah 8z: konfirmasi satukan pesanan ===== --}}
    <div x-show="mergeConfirm" style="z-index:60" class="fixed inset-0 bg-black/50 flex items-end sm:items-center justify-center"
         x-on:click.self="if (!mergeBusy) mergeConfirm = false">
        <div class="bg-warm rounded-t-2xl sm:rounded-2xl p-4 w-full max-w-lg max-h-[90vh] overflow-y-auto"
             style="padding-bottom: calc(1rem + env(safe-area-inset-bottom))">
            <div class="text-lg font-bold mb-2">Satukan pesanan?</div>
            <p class="text-sm mb-2">
                Semua item dari <b x-text="mergeOrders.slice(1).map(o => o.number).join(', ')"></b>
                dipindah ke <b x-text="mergeDest ? mergeDest.number : ''"></b> (pesanan paling lama).
            </p>
            <div class="space-y-1 mb-3">
                <template x-for="o in mergeOrders" x-bind:key="o.id">
                    <div class="flex justify-between gap-2 text-xs bg-cream rounded-lg px-3 py-2">
                        <span class="min-w-0" x-text="o.number + ' · ' + o.where"></span>
                        <span class="font-semibold whitespace-nowrap" x-text="rp(o.total)"></span>
                    </div>
                </template>
            </div>
            <p class="text-xs text-espresso mb-1">Meja dan jenis layanan mengikuti pesanan tujuan (<span x-text="mergeDest ? mergeDest.where : ''"></span>).</p>
            <p class="text-xs text-espresso mb-3">Pesanan lainnya dibatalkan dengan alasan "Disatukan". Stok bahan tidak dikembalikan karena item tetap dijual. Total akhir dihitung ulang oleh server.</p>
            <div class="flex gap-2">
                <button type="button" x-on:click="mergeConfirm = false" x-bind:disabled="mergeBusy"
                        class="flex-1 rounded-xl py-3 text-sm font-semibold text-espresso" style="border:2px solid currentColor;background:transparent">Batal</button>
                <button type="button" x-on:click="doMerge()" x-bind:disabled="mergeBusy"
                        x-bind:class="mergeBusy ? 'bg-gray-300 text-white' : 'bg-espresso text-cream'"
                        class="flex-1 rounded-xl py-3 text-sm font-bold">
                    <span x-show="!mergeBusy">Ya, satukan</span><span x-show="mergeBusy">Menyatukan…</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ===== Langkah 8u: atur produk habis ===== --}}
    <div x-show="soldOpen" class="fixed inset-0 z-50 bg-black/50 flex items-end sm:items-center justify-center"
         x-on:click.self="soldOpen = false" x-on:keydown.escape.window="soldOpen = false">
        <div class="bg-warm rounded-t-2xl sm:rounded-2xl p-4 w-full max-w-lg max-h-[90vh] flex flex-col"
             style="padding-bottom: calc(1rem + env(safe-area-inset-bottom))">
            <div class="flex justify-between items-center mb-1">
                <div class="text-lg font-bold">Produk habis</div>
                <button type="button" class="text-2xl leading-none px-2" x-on:click="soldOpen = false">×</button>
            </div>
            <p class="text-xs text-espresso mb-3">Nyalakan untuk produk yang habis. Produk tetap tampil, tetapi tidak bisa dipesan di Kasir maupun website. Otomatis tersedia lagi saat hari baru dimulai (jam <span x-text="cfg.soldResetAt"></span>), atau matikan sendiri kapan saja.</p>
            <div class="flex gap-2 mb-2">
                <input type="text" x-model="soldQ" placeholder="Cari produk…" class="flex-1 min-w-0 rounded-xl border border-cream bg-white px-3 py-2.5 text-sm">
                <button type="button" x-on:click="soldOnly = !soldOnly"
                        x-bind:class="soldOnly ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                        class="shrink-0 rounded-xl px-3 text-sm font-semibold whitespace-nowrap">Yang habis</button>
            </div>
            <div x-show="soldErr" class="mb-2 bg-red-100 text-red-800 text-sm rounded-lg p-3" x-text="soldErr"></div>
            <div class="overflow-y-auto space-y-2 flex-1 min-h-0">
                <template x-for="p in soldList" x-bind:key="p.id">
                    <div role="button" tabindex="0" x-on:click="setSold(p, !p.sold_out)" x-on:keydown.enter.prevent="setSold(p, !p.sold_out)"
                         class="bg-white border border-cream rounded-xl px-3 py-3 flex items-center justify-between gap-3 cursor-pointer select-none">
                        <div class="min-w-0">
                            <div class="font-semibold text-sm leading-tight" x-text="p.name"></div>
                            <div class="text-xs" x-bind:style="p.sold_out ? 'color:#B42318;font-weight:600' : ''"
                                 x-text="soldBusy[p.id] ? 'Menyimpan…' : (p.sold_out ? 'Habis' : 'Tersedia')"></div>
                        </div>
                        <span aria-hidden="true" class="shrink-0"
                              x-bind:style="'position:relative;display:inline-block;width:56px;height:32px;border-radius:999px;transition:background .15s;background:' + (p.sold_out ? '#B42318' : '#D1D5DB')">
                            <span x-bind:style="'position:absolute;top:4px;left:4px;width:24px;height:24px;border-radius:999px;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.3);transition:transform .15s;transform:translateX(' + (p.sold_out ? 24 : 0) + 'px)'"></span>
                        </span>
                    </div>
                </template>
                <div x-show="!soldList.length" class="bg-cream rounded-xl p-5 text-center text-espresso text-sm">Tidak ada produk yang cocok.</div>
            </div>
        </div>
    </div>

    {{-- ===== Berhasil ===== --}}
    <div x-show="done" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
        <div class="bg-warm rounded-2xl p-6 w-full max-w-sm text-center">
            <div class="text-5xl mb-2">✅</div>
            <div class="text-lg font-bold" x-text="done && done.appended ? 'Pesanan ditambah' : 'Pesanan tersimpan'">Pesanan tersimpan</div>
            <div class="text-2xl font-bold text-caramel my-1" x-text="done ? done.number : ''"></div>
            <div class="text-sm" x-show="done && done.appended" x-text="done ? '+' + done.added_qty + ' porsi ditambahkan' : ''"></div>
            <div class="text-sm" x-text="done ? (done.appended ? 'Total baru ' : 'Total ') + rp(done.total) : ''"></div>
            <div class="text-sm" x-show="done && done.payment_status === 'PAID'">Status: <b>Lunas</b></div>
            <div class="text-sm" x-show="done && done.payment_status !== 'PAID'">Status: <b>Belum dibayar</b></div>
            <div class="text-lg mt-2" x-show="done && done.change > 0">Kembalian: <b x-text="done ? rp(done.change) : ''"></b></div>
            {{-- langkah 28: tiga tombol cetak terpisah (struk, KOT, label); jendela TIDAK ditutup (dicegat ovi-kasir-print.js) --}}
            <a x-show="!(done && done.appended)" x-bind:href="done ? (cfg.ordersUrl + '/' + done.id + '?print=1&doc=receipt') : '#'"
               class="block w-full bg-espresso text-cream text-center font-semibold rounded-lg py-3 mt-4">🧾 Cetak struk</a>
            <a x-bind:href="done ? (cfg.ordersUrl + '/' + done.id + '?print=1&doc=kot' + (done.appended ? '&dari=' + done.first_new_item : '')) : '#'"
               x-bind:class="done && done.appended ? 'mt-4' : 'mt-2'"
               class="block w-full bg-espresso text-cream text-center font-semibold rounded-lg py-3"
               x-text="done && done.appended ? '🍳 Cetak KOT tambahan' : '🍳 Cetak KOT'">🍳 Cetak KOT</a>
            {{-- label-14b: tombol label stiker minuman di jendela sukses --}}
            <a x-bind:href="done ? (cfg.ordersUrl + '/' + done.id + '?label=1' + (done.appended ? '&dari=' + done.first_new_item : '')) : '#'"
               class="block w-full bg-deep text-cream text-center font-semibold rounded-lg py-3 mt-2"
               x-text="done && done.appended ? '🏷 Cetak label tambahan' : '🏷 Cetak label minuman'">🏷 Cetak label minuman</a>
            <a x-show="done && done.appended" x-bind:href="done ? (cfg.ordersUrl + '/' + done.id) : '#'"
               class="block w-full bg-cream text-espresso text-center font-semibold rounded-lg py-3 mt-2">Buka pesanan (untuk membayar)</a>
            <button type="button" x-on:click="done = null"
                    class="w-full bg-caramel text-white font-semibold rounded-lg py-3 mt-2">Pesanan baru</button>
            <a x-bind:href="done ? (cfg.ordersUrl + '?buka=' + done.id + '&nomor=' + encodeURIComponent(done.number || '') + (done.payment_status === 'PAID' ? '&tab=done' : '')) : cfg.ordersUrl" class="block w-full text-espresso text-center font-semibold rounded-lg py-3 mt-2" style="border:2px solid currentColor;background:transparent">Lihat daftar pesanan</a>
        </div>
    </div>
</div>
{{-- kasir-print-19: cetak struk/KOT/label tanpa pindah halaman --}}
<script src="{{ asset('js/ovi-kasir-print.js') }}?v={{ @filemtime(public_path('js/ovi-kasir-print.js')) }}"></script>
{{-- tambah-24: /app/pos?tambah=ID langsung memilih pesanan yang mau ditambah --}}
<script>
(function () {
    var id = Number(new URLSearchParams(location.search).get('tambah'));
    if (!id) return;
    var coba = 0;
    var tunggu = setInterval(function () {
        var el = document.querySelector('.pos-root');
        if (++coba > 100) { clearInterval(tunggu); return; }
        if (!window.Alpine || !el || !el._x_dataStack) return;
        clearInterval(tunggu);
        setTimeout(function () {
            var d = window.Alpine.$data(el);
            var o = d.unpaid.find(function (x) { return x.id === id; });
            if (o && o.can_add) { d.startAdd(o); }
            else { d.error = 'Pesanan itu tidak bisa ditambah. Buka tombol "Belum dibayar" untuk memilih.'; }
            history.replaceState(null, '', location.pathname);
        }, 50);
    }, 100);
})();
</script>
@endsection
