/* Pembayaran di daftar pesanan / detail pesanan (Langkah 8s): tampilan sama dengan kasir
   (Tunai / QRIS / Transfer, uang diterima, tombol uang pas dan pecahan, kembalian).
   Server tetap memeriksa ulang jumlah uang. */
window.oviPay = function (cfg) {
  cfg = cfg || {};
  return {
    open: !!cfg.open, busy: false,
    method: 'CASH', received: '',
    total: Number(cfg.total) || 0, action: cfg.action || '', number: cfg.number || '',
    qris: cfg.qris || '', transfer: cfg.transfer || '',
    rp: function (n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); },
    get quick() {
      var t = this.total, set = [t];
      [10000, 50000, 100000].forEach(function (s) {
        var v = Math.ceil(t / s) * s;
        if (v > t && set.indexOf(v) < 0) set.push(v);
      });
      return set;
    },
    get change() { return Math.max(0, (Number(this.received) || 0) - this.total); },
    get canPay() { return !this.busy && this.total > 0 && (this.method !== 'CASH' || (Number(this.received) || 0) >= this.total); },
    start: function (o) {
      this.total = Number(o.total) || 0; this.action = o.action || ''; this.number = o.number || '';
      this.method = 'CASH'; this.received = ''; this.busy = false; this.open = true;
    },
    close: function () { this.open = false; },
    submit: function (ev) { if (!this.canPay) { ev.preventDefault(); return; } this.busy = true; }
  };
};
