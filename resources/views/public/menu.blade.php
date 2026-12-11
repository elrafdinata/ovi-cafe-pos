@extends('layouts.public')
@section('title', 'Menu — ' . \App\Models\Setting::get('store_name', 'OVI CAFE'))

@section('content')
<script>
window.MENU_CFG = @json($cfg);

function menuApp(cfg) {
  return {
    cfg: cfg,
    cats: cfg.categories,
    products: cfg.products,
    catId: null,
    q: '',
    cart: [],

    modalOpen: false, cur: null, curVariant: null, curMods: {}, curQty: 1, curNotes: '',

    cartOpen: false,
    name: '', phone: '',
    serviceType: cfg.table ? 'DINE_IN' : 'TAKEAWAY',
    address: '', notes: '', pay: 'CASHIER', website: '',
    voucherCode: '', voucherOk: null, voucherMsg: '', voucherBusy: false,
    busy: false, error: '', done: null,

    rp(n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); },

    init() {
      try { this.cart = JSON.parse(localStorage.getItem('ovi_cart') || '[]'); } catch (e) { this.cart = []; }
      try {
        this.name = localStorage.getItem('ovi_name') || '';
        this.phone = localStorage.getItem('ovi_phone') || '';
      } catch (e) {}
      this.sanitize();
      // Dari chip kategori di Beranda: /menu?kategori=ID langsung membuka kategori itu.
      try {
        const k = parseInt(new URLSearchParams(location.search).get('kategori'), 10);
        if (k && this.cats.some(c => c.id === k)) this.catId = k;
      } catch (e) {}
      this.$watch('subtotal', () => {
        if (this.voucherOk) { this.voucherOk = null; this.voucherMsg = 'Pesanan berubah — terapkan voucher lagi.'; }
      });
      this.$watch('cart', () => {
        try { localStorage.setItem('ovi_cart', JSON.stringify(this.cart)); } catch (e) {}
      });
    },

    // Buang item lama yang produknya sudah berubah / tidak ada, dan hitung ulang harga tampilan.
    sanitize() {
      const out = [];
      (Array.isArray(this.cart) ? this.cart : []).forEach(l => {
        const p = this.products.find(x => x.id === l.product_id);
        if (!p) return;
        const v = p.variants.find(x => x.id === l.variant_id);
        if (p.variants.length && !v) return;
        const mods = [];
        let ok = true;
        (l.mods || []).forEach(m => {
          let found = null;
          p.groups.forEach(g => g.modifiers.forEach(x => { if (x.id === m.id) found = x; }));
          if (found) { mods.push({ id: found.id, name: found.name, price: found.price }); } else { ok = false; }
        });
        if (!ok) return;
        const unit = Math.max(0, p.price + (v ? v.price_diff : 0) + mods.reduce((s, m) => s + m.price, 0));
        out.push({
          key: l.key, product_id: p.id, name: p.name,
          variant_id: l.variant_id, variant_name: v ? v.name : '',
          mods: mods, unit: unit,
          qty: Math.max(1, Math.min(20, Number(l.qty) || 1)),
          notes: l.notes || ''
        });
      });
      this.cart = out;
    },

    get filtered() {
      const q = this.q.trim().toLowerCase();
      return this.products.filter(p =>
        (this.catId === null || p.category_id === this.catId) &&
        (q === '' || p.name.toLowerCase().includes(q))
      );
    },

    pick(p) {
      if (!this.cfg.open || p.sold_out) return;
      if (!p.variants.length && !p.groups.length) { this.addLine(p, null, [], 1, ''); return; }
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
      if (ex) { ex.qty = Math.min(20, ex.qty + qty); return; }
      this.cart.push({
        key: key, product_id: p.id, name: p.name,
        variant_id: variantId, variant_name: v ? v.name : '',
        mods: mods, unit: unit, qty: qty, notes: notes
      });
    },

    inc(l) { if (l.qty < 20) l.qty++; },
    dec(l) {
      if (l.qty > 1) { l.qty--; }
      else { this.remove(l); }
    },
    remove(l) {
      this.cart = this.cart.filter(x => x.key !== l.key);
      if (!this.cart.length) this.cartOpen = false;
    },

    // total tampilan (server menghitung ulang saat pesanan dikirim)
    get count() { return this.cart.reduce((s, l) => s + l.qty, 0); },
    get subtotal() { return this.cart.reduce((s, l) => s + l.unit * l.qty, 0); },
    get discount() { return this.voucherOk ? Math.min(this.voucherOk.discount, this.subtotal) : 0; },
    get base() { return Math.max(0, this.subtotal - this.discount); },
    get service() { return Math.round(this.base * this.cfg.service / 100); },
    get tax() { return Math.round((this.base + this.service) * this.cfg.tax / 100); },
    get total() { return this.base + this.service + this.tax; },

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
        } else if (res.status === 429) {
          this.voucherMsg = 'Terlalu banyak percobaan. Tunggu sebentar.';
        } else if (data.errors) {
          this.voucherMsg = Object.values(data.errors).flat().join(' ');
        } else {
          this.voucherMsg = data.message || 'Voucher tidak bisa dipakai.';
        }
      } catch (e) {
        this.voucherMsg = 'Tidak dapat terhubung. Periksa koneksi internet.';
      }
      this.voucherBusy = false;
    },

    clearVoucher() { this.voucherOk = null; this.voucherMsg = ''; this.voucherCode = ''; },

    // Bayar di kasir: untuk makan di meja dan ambil sendiri. Pesanan diantar wajib QRIS/transfer (belum ada yang bertemu kasir).
    get cashierOk() { return !!this.cfg.table || this.serviceType !== 'DELIVERY'; },
    get phoneOk() {
      const n = this.phone.replace(/\D/g, '').length;
      // Di meja kafe (QR): nomor HP opsional, tapi bila diisi harus benar. Dari website: wajib.
      return this.cfg.table ? (n === 0 || n >= 8) : n >= 8;
    },
    get canOrder() {
      return this.cfg.open && this.cart.length > 0 && !this.busy &&
        this.name.trim() !== '' && this.phoneOk &&
        (this.serviceType !== 'DELIVERY' || this.address.trim() !== '');
    },

    async submit() {
      if (!this.canOrder) return;
      this.error = '';
      this.busy = true;

      const payload = {
        customer_name: this.name.trim(),
        customer_phone: this.phone.trim() || null,
        service_type: this.serviceType,
        delivery_address: this.serviceType === 'DELIVERY' ? this.address.trim() : null,
        notes: this.notes.trim() || null,
        pay_pref: this.pay,
        voucher_code: this.voucherOk ? this.voucherCode.trim() : null,
        website: this.website,
        items: this.cart.map(l => ({
          product_id: l.product_id, variant_id: l.variant_id, qty: l.qty,
          notes: l.notes || null, modifier_ids: l.mods.map(m => m.id)
        }))
      };

      try {
        const res = await fetch(this.cfg.orderUrl, {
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
          try {
            localStorage.setItem('ovi_name', this.name.trim());
            if (this.phone.trim()) localStorage.setItem('ovi_phone', this.phone.trim());
          } catch (e) {}
          this.done = data.order;
          this.cart = [];
          this.cartOpen = false;
          this.notes = '';
          this.voucherCode = ''; this.voucherOk = null; this.voucherMsg = '';
        } else if (res.status === 419) {
          this.error = 'Halaman sudah terlalu lama dibuka. Muat ulang halaman lalu coba lagi.';
        } else if (res.status === 429) {
          this.error = 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.';
        } else if (data.errors) {
          this.error = Object.values(data.errors).flat().join(' ');
        } else {
          this.error = data.message || ('Gagal mengirim pesanan (kode ' + res.status + ').');
        }
      } catch (e) {
        this.error = 'Tidak dapat terhubung. Periksa koneksi internet lalu coba lagi.';
      }
      this.busy = false;
    }
  };
}
</script>

<div x-data="menuApp(window.MENU_CFG)" x-cloak>

    <div class="mb-4">
        <h1 class="pub-title">Menu kami</h1>
        <p class="pub-sub">Pilih favoritmu, kami siapkan dengan sepenuh hati.</p>
    </div>

    <div x-show="cfg.table" class="pub-note mb-3">
        <span class="pub-note-ico">{!! \App\Support\Icon::svg('table', 'w-4 h-4') !!}</span>
        <span>Anda memesan dari <b x-text="cfg.table ? cfg.table.label : ''"></b>. Pesanan akan diantar ke meja Anda.</span>
    </div>
    <div x-show="!cfg.open" class="pub-note pub-note-warn mb-3">
        Pemesanan online sedang ditutup. Menu tetap bisa dilihat.
    </div>

    <div class="pos-sticky">
    <div class="relative mb-2">
        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-espresso/45 pointer-events-none">{!! \App\Support\Icon::svg('search', 'w-5 h-5') !!}</span>
        <input type="text" x-model="q" placeholder="Cari menu…"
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

    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
        <template x-for="p in filtered" x-bind:key="p.id">
            <button type="button" x-on:click="pick(p)" x-bind:disabled="p.sold_out"
                    x-bind:class="p.sold_out ? 'pub-soldout-card' : ''"
                    class="prod-card pub-card bg-white border border-cream rounded-2xl p-2 text-left">
                <span x-show="p.sold_out" class="pub-badge pub-badge-out">Habis</span>
                <span x-show="p.best && !p.sold_out" class="pub-badge">Terlaris</span>
                <div class="prod-img aspect-square rounded-xl flex items-center justify-center overflow-hidden text-4xl mb-2">
                    <img x-show="p.image_url" x-bind:src="p.image_url" alt="" loading="lazy" decoding="async" class="w-full h-full object-cover">
                    <span x-show="!p.image_url" class="text-espresso/35">{!! \App\Support\Icon::svg('cup', 'w-10 h-10') !!}</span>
                </div>
                <div class="text-sm font-semibold leading-tight line-clamp-2" x-text="p.name"></div>
                <div class="text-xs text-espresso/70 mt-0.5 line-clamp-2" x-show="p.description" x-text="p.description"></div>
                <div class="flex items-center justify-between mt-1.5">
                    <div class="text-sm font-extrabold text-caramel" x-text="rp(p.price)"></div>
                    <span class="pub-add" x-show="!p.sold_out">{!! \App\Support\Icon::svg('plus', 'w-4 h-4') !!}</span>
                </div>
            </button>
        </template>
    </div>
    <div x-show="!filtered.length" class="pub-empty">Tidak ada menu yang cocok.</div>

    <div class="h-24"></div>

    {{-- Bar keranjang --}}
    <div x-show="cart.length" class="fixed inset-x-0 z-30 px-4" style="bottom: calc(16px + env(safe-area-inset-bottom))">
        <button type="button" x-on:click="error = ''; cartOpen = true"
                class="w-full max-w-5xl mx-auto flex items-center justify-between bg-caramel text-white font-semibold rounded-2xl px-5 py-3.5 shadow-xl">
            <span class="flex items-center gap-2.5">{!! \App\Support\Icon::svg('cart', 'w-5 h-5') !!}<span><span x-text="count"></span> item</span></span>
            <span class="flex items-center gap-2"><span x-text="rp(total)"></span><span class="text-[11px] bg-white/25 rounded-full px-2.5 py-0.5">Lihat pesanan</span></span>
        </button>
    </div>

    {{-- Pilih varian / topping --}}
    <div x-show="modalOpen" class="fixed inset-0 z-50 bg-black/50" x-on:click.self="modalOpen = false">
        <div class="absolute bottom-0 inset-x-0 bg-warm rounded-t-2xl px-4 pt-4 pb-0 max-h-[90vh] overflow-y-auto">
            <template x-if="cur">
                <div class="max-w-xl mx-auto">
                    <div class="pub-handle"></div>
                    <div class="flex justify-between items-start mb-3">
                        <div>
                            <div class="text-xl font-extrabold tracking-tight" x-text="cur.name"></div>
                            <div class="text-sm font-bold text-caramel" x-text="rp(cur.price)"></div>
                        </div>
                        <button type="button" class="pub-close ovi-plain" aria-label="Tutup" x-on:click="modalOpen = false">{!! \App\Support\Icon::svg('x', 'w-4 h-4') !!}</button>
                    </div>

                    <div x-show="cur.variants.length" class="mb-4">
                        <div class="pub-label">Varian</div>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="v in cur.variants" x-bind:key="v.id">
                                <button type="button" x-on:click="curVariant = v.id"
                                        x-bind:class="curVariant === v.id ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                                        class="pub-opt">
                                    <span x-text="v.name"></span>
                                    <span x-show="v.price_diff !== 0" x-text="' (' + (v.price_diff > 0 ? '+' : '') + rp(v.price_diff) + ')'"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <template x-for="g in cur.groups" x-bind:key="g.id">
                        <div class="mb-4">
                            <div class="pub-label">
                                <span x-text="g.name"></span>
                                <span class="pub-hint" x-text="g.required ? ' (wajib, maks ' + g.max + ')' : ' (opsional, maks ' + g.max + ')'"></span>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="m in g.modifiers" x-bind:key="m.id">
                                    <button type="button" x-on:click="toggleMod(g, m)"
                                            x-bind:class="modSelected(g, m) ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                                            class="pub-opt">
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
                        <div class="pub-qty">
                            <button type="button" class="ovi-plain" aria-label="Kurangi" x-on:click="curQty = Math.max(1, curQty - 1)">{!! \App\Support\Icon::svg('minus', 'w-4 h-4') !!}</button>
                            <span x-text="curQty"></span>
                            <button type="button" class="ovi-plain" aria-label="Tambah" x-on:click="curQty = Math.min(20, curQty + 1)">{!! \App\Support\Icon::svg('plus', 'w-4 h-4') !!}</button>
                        </div>
                        <button type="button" x-on:click="confirmAdd()" x-bind:disabled="!curValid"
                                x-bind:class="curValid ? 'bg-caramel' : 'bg-gray-300'"
                                class="flex-1 text-white font-semibold rounded-xl py-3.5">
                            Tambah · <span x-text="rp(curUnit * curQty)"></span>
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Keranjang + data pemesan --}}
    <div x-show="cartOpen" class="fixed inset-0 z-50 bg-black/50" x-on:click.self="cartOpen = false">
        <div class="absolute bottom-0 inset-x-0 bg-warm rounded-t-2xl p-4 max-h-[94vh] overflow-y-auto"
             style="padding-bottom: calc(1rem + env(safe-area-inset-bottom))">
            <div class="max-w-xl mx-auto">
                <div class="pub-handle"></div>
                <div class="flex justify-between items-center mb-3">
                    <div class="text-xl font-extrabold tracking-tight">Pesanan Anda</div>
                    <button type="button" class="pub-close ovi-plain" aria-label="Tutup" x-on:click="cartOpen = false">{!! \App\Support\Icon::svg('x', 'w-4 h-4') !!}</button>
                </div>

                <div class="bg-white border border-cream rounded-xl divide-y divide-cream mb-3">
                    <template x-for="l in cart" x-bind:key="l.key">
                        <div class="p-3 flex gap-3 items-center">
                            <div class="flex-1 min-w-0">
                                <div class="font-semibold text-sm" x-text="l.name"></div>
                                <div class="text-xs text-espresso" x-show="l.variant_name" x-text="l.variant_name"></div>
                                <div class="text-xs text-espresso" x-show="l.mods.length" x-text="'+ ' + l.mods.map(m => m.name).join(', ')"></div>
                                <div class="text-xs italic text-espresso" x-show="l.notes" x-text="l.notes"></div>
                                <div class="text-sm font-bold text-caramel" x-text="rp(l.unit * l.qty)"></div>
                            </div>
                            <div class="pub-qty pub-qty-sm">
                                <button type="button" class="ovi-plain" aria-label="Kurangi" x-on:click="dec(l)">{!! \App\Support\Icon::svg('minus', 'w-3.5 h-3.5') !!}</button>
                                <span x-text="l.qty"></span>
                                <button type="button" class="ovi-plain" aria-label="Tambah" x-on:click="inc(l)">{!! \App\Support\Icon::svg('plus', 'w-3.5 h-3.5') !!}</button>
                            </div>
                            <button type="button" class="pub-trash ovi-plain" aria-label="Hapus" x-on:click="remove(l)">{!! \App\Support\Icon::svg('trash', 'w-4 h-4') !!}</button>
                        </div>
                    </template>
                </div>

                <div class="pub-label mt-1">Data pemesan</div>
                <div class="space-y-3 mb-4">
                    <input type="text" x-model="name" maxlength="100" placeholder="Nama Anda *"
                           class="w-full rounded-lg border border-cream bg-white px-3 py-3">
                    <input type="tel" x-model="phone" maxlength="20" inputmode="tel" x-bind:placeholder="cfg.table ? 'Nomor HP (opsional)' : 'Nomor HP * (untuk melacak pesanan)'"
                           class="w-full rounded-lg border border-cream bg-white px-3 py-3">

                    <div x-show="!cfg.table" class="grid grid-cols-2 gap-2 text-sm">
                        <button type="button" x-on:click="serviceType = 'TAKEAWAY'"
                                x-bind:class="serviceType === 'TAKEAWAY' ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                                class="rounded-lg py-2">Ambil sendiri</button>
                        <button type="button" x-on:click="serviceType = 'DELIVERY'; if (pay === 'CASHIER') pay = 'QRIS'"
                                x-bind:class="serviceType === 'DELIVERY' ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                                class="rounded-lg py-2">Diantar</button>
                    </div>
                    <div x-show="cfg.table" class="pub-note pub-note-sm">
                        Makan di tempat · <b x-text="cfg.table ? cfg.table.label : ''"></b>
                    </div>

                    <div x-show="serviceType === 'DELIVERY' && !cfg.table">
                        <textarea x-model="address" rows="2" maxlength="300" placeholder="Alamat pengantaran *"
                                  class="w-full rounded-lg border border-cream bg-white px-3 py-2"></textarea>
                        <p class="text-xs text-espresso mt-1">Ongkos kirim akan dikonfirmasi oleh kafe.</p>
                    </div>

                    <input type="text" x-model="notes" maxlength="250" placeholder="Catatan untuk kafe (opsional)"
                           class="w-full rounded-lg border border-cream bg-white px-3 py-2">

                    <div>
                        <div class="pub-label">Rencana pembayaran</div>
                        <div class="grid gap-2 text-sm" x-bind:class="cashierOk ? 'grid-cols-3' : 'grid-cols-2'">
                            <button type="button" x-show="cashierOk" x-on:click="pay = 'CASHIER'"
                                    x-bind:class="pay === 'CASHIER' ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                                    class="rounded-lg py-2">Di kasir</button>
                            <button type="button" x-on:click="pay = 'QRIS'"
                                    x-bind:class="pay === 'QRIS' ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                                    class="rounded-lg py-2">QRIS</button>
                            <button type="button" x-on:click="pay = 'TRANSFER'"
                                    x-bind:class="pay === 'TRANSFER' ? 'bg-espresso text-cream' : 'bg-cream text-espresso'"
                                    class="rounded-lg py-2">Transfer</button>
                        </div>
                        <div x-show="pay === 'QRIS'" class="pub-note pub-note-sm mt-2" x-text="cfg.qrisNote"></div>
                        <div x-show="pay === 'TRANSFER'" class="pub-note pub-note-sm mt-2" x-text="cfg.transferNote"></div>
                        <p x-show="cashierOk" class="text-xs text-espresso mt-1">Pembayaran dikonfirmasi oleh kasir kafe. Pesanan baru diproses setelah dikonfirmasi.</p>
                        <p x-show="!cashierOk" class="text-xs text-espresso mt-1">Pesanan yang diantar dibayar lewat QRIS atau transfer. Pesanan baru diproses setelah kasir memastikan pembayaran Anda masuk.</p>
                    </div>

                    {{-- kolom jebakan bot --}}
                    <input type="text" x-model="website" tabindex="-1" autocomplete="off"
                           style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0" aria-hidden="true">
                </div>

                <div class="mb-3">
                    <div class="flex gap-2">
                        <input type="text" x-model="voucherCode" maxlength="40" placeholder="Kode voucher (jika ada)" x-bind:disabled="voucherOk"
                               class="flex-1 min-w-0 rounded-lg border border-cream bg-white px-3 py-2 uppercase">
                        <button type="button" x-show="!voucherOk" x-on:click="checkVoucher()" x-bind:disabled="voucherBusy || !voucherCode.trim()"
                                class="bg-espresso text-cream px-4 rounded-lg text-sm">Pakai</button>
                        <button type="button" x-show="voucherOk" x-on:click="clearVoucher()"
                                class="bg-red-100 text-red-700 px-4 rounded-lg text-sm">Lepas</button>
                    </div>
                    <div class="text-xs mt-1" x-show="voucherMsg" x-bind:class="voucherOk ? 'text-green-700' : 'text-red-700'" x-text="voucherMsg"></div>
                </div>

                <div class="bg-cream rounded-xl p-3 text-sm space-y-1 mb-3">
                    <div class="flex justify-between"><span>Subtotal</span><span x-text="rp(subtotal)"></span></div>
                    <div class="flex justify-between" x-show="discount > 0"><span>Voucher</span><span x-text="'− ' + rp(discount)"></span></div>
                    <div class="flex justify-between" x-show="service > 0"><span>Service</span><span x-text="rp(service)"></span></div>
                    <div class="flex justify-between" x-show="tax > 0"><span>Pajak</span><span x-text="rp(tax)"></span></div>
                    <div class="flex justify-between text-lg font-bold pt-1 border-t border-white">
                        <span>Total</span><span x-text="rp(total)"></span>
                    </div>
                </div>

                <div x-show="error" class="mb-3 bg-red-100 text-red-800 text-sm rounded-lg p-3" x-text="error"></div>

                <button type="button" x-on:click="submit()" x-bind:disabled="!canOrder"
                        x-bind:class="canOrder ? 'bg-caramel' : 'bg-gray-300'"
                        class="w-full text-white font-semibold rounded-xl py-3.5">
                    <span x-show="!busy">Kirim pesanan · <span x-text="rp(total)"></span></span>
                    <span x-show="busy">Mengirim…</span>
                </button>
                <p x-show="!canOrder && cart.length && cfg.open" class="text-xs text-espresso mt-2 text-center">
                    <span x-show="!cfg.table">Isi nama, nomor HP<span x-show="serviceType === 'DELIVERY'">, dan alamat</span> untuk melanjutkan.</span>
                    <span x-show="cfg.table"><span x-show="name.trim() === ''">Isi nama Anda untuk melanjutkan.</span><span x-show="name.trim() !== '' && !phoneOk">Nomor HP tidak valid. Kosongkan bila tidak ingin mengisi.</span></span>
                </p>
            </div>
        </div>
    </div>

    {{-- Berhasil --}}
    <div x-show="done" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
        <div class="bg-warm rounded-2xl p-6 w-full max-w-sm text-center">
            <div class="pub-success">{!! \App\Support\Icon::svg('check', 'w-8 h-8') !!}</div>
            <div class="text-xl font-extrabold tracking-tight">Pesanan terkirim!</div>
            <div class="text-sm text-espresso mt-1" x-text="cfg.table ? 'Kode pesanan Anda:' : 'Kode pesanan Anda (simpan untuk melacak):'"></div>
            <div class="pub-code" x-text="done ? done.number : ''"></div>
            <div class="text-sm" x-text="done ? 'Total ' + rp(done.total) : ''"></div>
            <p class="text-xs text-espresso mt-3" x-text="cfg.table ? ('Kasir akan mengonfirmasi pesanan Anda, lalu pesanan diantar ke ' + cfg.table.label + '. Lakukan pembayaran sesuai pilihan Anda.') : 'Kafe akan mengonfirmasi pesanan Anda. Lakukan pembayaran sesuai pilihan Anda.'"></p>
            <a x-show="!cfg.table" x-bind:href="cfg.trackUrl + '?code=' + (done ? encodeURIComponent(done.number) : '')"
               class="block w-full bg-espresso text-cream text-center font-semibold rounded-xl py-3.5 mt-4">Lacak pesanan</a>
            <button type="button" x-on:click="done = null"
                    class="w-full bg-cream text-espresso font-semibold rounded-xl py-3.5 mt-2">Pesan lagi</button>
        </div>
    </div>
</div>
@endsection
