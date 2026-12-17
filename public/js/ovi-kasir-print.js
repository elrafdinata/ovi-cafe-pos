/*
 * Langkah 19: tombol "Cetak struk / KOT" dan "Cetak label minuman" di jendela
 * "Pesanan tersimpan" (Kasir) mencetak LANGSUNG tanpa pindah halaman.
 *
 * Cara kerja: skrip mencegat ketukan pada tautan di dalam jendela Kasir yang menuju
 * /app/orders/{id}?print=1 atau ?label=1, lalu
 *   - di APK: mengambil data ESC/POS dari server dan mengirimnya ke printer Bluetooth
 *     lewat jembatan window.OviPrint (sama dengan halaman detail pesanan);
 *   - di browser komputer: memuat halaman cetak di iframe tersembunyi dan membuka
 *     dialog cetak browser (halaman Kasir tetap terbuka).
 * Hasilnya tampil sebagai pesan kecil di bawah layar. Jendela "Pesanan tersimpan" TIDAK ditutup.
 * Tanpa mengubah controller/rute. Hanya aktif di halaman Kasir (ada .pos-root).
 */
(function () {
  'use strict';
  if (window.__oviKasirPrint) return;
  window.__oviKasirPrint = true;

  var busy = false;
  var toastEl = null, toastTimer = null, frameEl = null, frameTimer = null;

  function csrf() {
    var m = document.querySelector('meta[name=csrf-token]');
    return m ? m.content : '';
  }

  function toast(text, kind, ms) {
    if (!toastEl) {
      toastEl = document.createElement('div');
      toastEl.setAttribute('role', 'status');
      toastEl.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:2147483000;' +
        'max-width:min(92vw,420px);padding:12px 16px;border-radius:12px;font:600 14px/1.35 system-ui,sans-serif;' +
        'box-shadow:0 6px 24px rgba(0,0,0,.28);text-align:center;pointer-events:none';
      document.body.appendChild(toastEl);
    }
    var colors = { info: ['#3b2a1e', '#fffbf5'], ok: ['#166534', '#ffffff'], err: ['#b42318', '#ffffff'] }[kind || 'info'];
    toastEl.style.background = colors[0];
    toastEl.style.color = colors[1];
    toastEl.textContent = text;
    toastEl.style.display = 'block';
    clearTimeout(toastTimer);
    if (ms) toastTimer = setTimeout(function () { toastEl.style.display = 'none'; }, ms);
  }

  function logJob(base, docs, result) {
    try {
      return fetch(base + '/print-log', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ docs: docs, result: result })
      }).catch(function () {});
    } catch (e) { return Promise.resolve(); }
  }

  async function printInApp(base, page, dari) {
    var res = await fetch(base + '/escpos/' + page + (dari ? '?dari=' + dari : ''), { headers: { 'Accept': 'application/json' } });
    var data = await res.json();
    if (!res.ok || !data.ok) throw new Error(data.message || 'Gagal menyiapkan data cetak.');
    for (var i = 0; i < data.jobs.length; i++) {
      var job = data.jobs[i];
      var kind = job.doc === 'KOT' ? 'kot' : (job.doc === 'LABEL' ? 'label' : 'receipt');
      var r = await window.OviPrint.call('print', { kind: kind, data: job.data });
      await logJob(base, [job.doc], r.ok ? 'PRINTED' : 'FAILED');
      if (!r.ok) throw new Error(r.message || r.error || 'Gagal mencetak.');
    }
  }

  function printInBrowser(base, page, docs, dari) {
    return logJob(base, docs, 'REQUESTED').then(function () {
      if (frameEl) { frameEl.remove(); frameEl = null; }
      clearTimeout(frameTimer);
      frameEl = document.createElement('iframe');
      frameEl.setAttribute('aria-hidden', 'true');
      frameEl.style.cssText = 'position:fixed;right:0;bottom:0;width:1px;height:1px;border:0;opacity:0;pointer-events:none';
      frameEl.src = base + '/print/' + page + '?auto=1' + (dari ? '&dari=' + dari : '');
      document.body.appendChild(frameEl);
      frameTimer = setTimeout(function () { if (frameEl) { frameEl.remove(); frameEl = null; } }, 120000);
    });
  }

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    if (!document.querySelector('.pos-root')) return;                 // hanya halaman Kasir
    var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
    if (!a || !a.closest('.fixed')) return;                           // hanya di dalam jendela (modal)

    var u;
    try { u = new URL(a.href, location.href); } catch (x) { return; }
    var m = u.pathname.match(/^(.*\/orders\/\d+)\/?$/);
    if (!m) return;
    var wantLabel = u.searchParams.get('label') === '1';
    var wantPrint = u.searchParams.get('print') === '1';
    if (!wantLabel && !wantPrint) return;

    e.preventDefault();
    e.stopImmediatePropagation();
    if (busy) return;

    var base = u.origin + m[1];
    var dari = Math.max(0, parseInt(u.searchParams.get('dari') || '0', 10) || 0);
    var page, docs, nama;
    if (wantLabel) { page = 'label'; docs = ['LABEL']; nama = 'label'; }
    else if (dari) { page = 'kot'; docs = ['KOT']; nama = 'KOT tambahan'; }
    else if (u.searchParams.get('doc') === 'receipt') { page = 'receipt'; docs = ['RECEIPT']; nama = 'struk'; }
    else if (u.searchParams.get('doc') === 'kot') { page = 'kot'; docs = ['KOT']; nama = 'KOT'; }
    else { page = 'both'; docs = ['RECEIPT', 'KOT']; nama = 'struk dan KOT'; }

    busy = true;
    a.style.opacity = '.6';
    toast('Menyiapkan ' + nama + '…', 'info', 0);

    var inApp = !!(window.OviPrint && window.OviPrint.hasBridge && window.OviPrint.hasBridge());
    var job = inApp ? printInApp(base, page, dari) : printInBrowser(base, page, docs, dari);

    job.then(function () {
      toast(inApp ? 'Berhasil dikirim ke printer (' + nama + ').' : 'Dialog cetak dibuka. Pilih printer lalu Cetak.', 'ok', 4000);
    }).catch(function (err) {
      toast((err && err.message) || 'Gagal mencetak.', 'err', 8000);
    }).then(function () {
      busy = false;
      a.style.opacity = '';
    });
  }, true);
})();
