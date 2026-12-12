/* OVI CAFE POS — pencarian langsung (Langkah 9).
 *
 * Kolom cari di halaman Pesanan, Produk, Stok, dan Riwayat perubahan tidak lagi perlu tombol "Cari":
 * hasil muncul sendiri beberapa saat setelah pengguna berhenti mengetik, tanpa memuat ulang halaman,
 * tanpa kehilangan fokus keyboard.
 *
 * Cara pakai di tampilan Blade:
 *   - Beri atribut  data-live  pada <form method="GET"> pencarian.
 *   - Bungkus bagian yang berubah (daftar hasil dll.) dengan  data-live-target="nama"  (nama bebas, harus sama
 *     di halaman yang dikirim server). Form pencarian sendiri JANGAN di dalam target.
 *
 * Cara kerja: tiap ketikan (ditunda 300 ms) / ganti pilihan / ganti tanggal -> ambil halaman yang sama dengan
 * parameter baru lewat fetch -> ganti isi tiap target -> alamat halaman diperbarui (replaceState) supaya tombol
 * Kembali / muat ulang tetap membawa kata yang dicari. Server TIDAK diubah: halaman yang sama dipakai ulang.
 * Tanpa JavaScript, form tetap bekerja seperti biasa (Enter = kirim form).
 *
 * Kejadian untuk halaman yang punya data sendiri (mis. Pesanan): setelah target diganti, dikirim
 *   document 'ovi-live' dengan detail { doc: <dokumen HTML baru>, url: <alamat baru> }.
 */
(function () {
  'use strict';
  if (window.__oviLive) return;
  window.__oviLive = true;

  var DELAY = 300;                 // jeda setelah ketikan terakhir (ms)
  var NAV_KEY = 'ovi_nav_v1';      // catatan riwayat tombol Kembali (ovi-nav.js)
  var timer = null, ctrl = null, seq = 0, doneUrl = here();

  function here() { return location.pathname + location.search; }

  // CSS kecil disuntik sendiri (tidak butuh buat-css): redup sebentar selagi memuat.
  var st = document.createElement('style');
  st.textContent = '[data-live-target]{transition:opacity .15s}[data-live-target].live-busy{opacity:.55}';
  (document.head || document.documentElement).appendChild(st);

  function isLive(f) { return f && f.nodeType === 1 && f.tagName === 'FORM' && f.hasAttribute('data-live'); }

  // Kolom teks diproses saat mengetik; pilihan/tanggal saat berubah nilai.
  function typing(el) {
    if (el.tagName === 'TEXTAREA') return true;
    if (el.tagName !== 'INPUT') return false;
    return /^(text|search|tel|email|url|number|password|)$/i.test(el.type || '');
  }

  function buildUrl(f) {
    var u = new URL(f.getAttribute('action') || location.pathname, location.href);
    var fd = new FormData(f), p = new URLSearchParams();
    fd.forEach(function (v, k) {
      if (typeof v !== 'string') return;
      v = v.trim();
      if (v !== '') p.append(k, v);          // kolom kosong tidak ikut: alamat tetap bersih
    });
    u.search = p.toString();
    return u;
  }

  function targets() { return document.querySelectorAll('[data-live-target]'); }
  function busy(on) {
    var t = targets(), i;
    for (i = 0; i < t.length; i++) t[i].classList[on ? 'add' : 'remove']('live-busy');
  }

  // Catatan riwayat tombol Kembali ikut diperbarui, agar kembali dari halaman detail tetap membawa kata cari.
  function fixNav(oldUrl, newUrl) {
    try {
      var a = JSON.parse(sessionStorage.getItem(NAV_KEY) || '[]');
      if (Array.isArray(a) && a.length && a[a.length - 1].u === oldUrl) {
        a[a.length - 1].u = newUrl;
        sessionStorage.setItem(NAV_KEY, JSON.stringify(a));
      }
    } catch (e) {}
  }

  function run(f) {
    var url = buildUrl(f), rel = url.pathname + url.search, mine = ++seq;
    if (rel === doneUrl) { busy(false); return; }          // tidak ada yang berubah
    if (ctrl) { try { ctrl.abort(); } catch (e) {} }
    ctrl = window.AbortController ? new AbortController() : null;
    busy(true);

    fetch(url.href, {
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      signal: ctrl ? ctrl.signal : undefined
    }).then(function (r) {
      if (!r.ok || /\/login/.test(r.url)) { location.href = url.href; return null; }   // sesi habis / galat: muat penuh
      return r.text();
    }).then(function (txt) {
      if (txt == null || mine !== seq) return;              // jawaban basi (sudah ada ketikan baru)
      var doc = new DOMParser().parseFromString(txt, 'text/html'), n = 0;
      targets().forEach(function (t) {
        var nt = doc.querySelector('[data-live-target="' + t.getAttribute('data-live-target') + '"]');
        if (!nt) return;
        n++;
        if (t.innerHTML !== nt.innerHTML) t.innerHTML = nt.innerHTML;
      });
      if (!n) { location.href = url.href; return; }          // halaman tidak punya target: muat penuh
      var old = here();
      try { history.replaceState(history.state, '', rel); } catch (e) {}
      fixNav(old, rel);
      doneUrl = rel;
      busy(false);
      document.dispatchEvent(new CustomEvent('ovi-live', { detail: { doc: doc, url: rel } }));
    }).catch(function (e) {
      if (e && e.name === 'AbortError') return;
      if (mine === seq) busy(false);                         // jaringan putus: biarkan hasil lama, tanpa pesan
    });
  }

  function later(f, ms) {
    if (timer) clearTimeout(timer);
    timer = setTimeout(function () { timer = null; run(f); }, ms);
  }

  document.addEventListener('input', function (e) {
    var el = e.target, f = el && el.form;
    if (!isLive(f) || e.isComposing || !typing(el)) return;
    later(f, DELAY);
  });

  document.addEventListener('change', function (e) {
    var el = e.target, f = el && el.form;
    if (!isLive(f) || typing(el)) return;                    // kolom teks sudah ditangani 'input'
    later(f, 40);
  });

  // Enter / tombol kirim: langsung cari, sembunyikan papan ketik agar hasil terlihat.
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!isLive(f)) return;
    e.preventDefault();
    if (timer) { clearTimeout(timer); timer = null; }
    run(f);
    var a = document.activeElement;
    if (a && a.form === f && typing(a) && a.blur) a.blur();
  });
})();
