/* OVI CAFE POS — kelancaran. Dimuat di <head> (kecil, sinkron) agar bisa mencegat setTimeout halaman.
 * Halaman "Pesanan > Aktif" memuat ulang SELURUH halaman tiap 30 detik (layar berkedip, scroll kembali ke atas).
 * Skrip ini mengganti pemuatan ulang itu dengan pembaruan senyap: isi <main>, bilah atas, dan menu bawah
 * hanya diganti bila ada perubahan, posisi scroll tetap. Bila sesi habis, barulah halaman dimuat ulang penuh.
 */
(function () {
  'use strict';
  var realSet = window.setTimeout;

  // ---- Animasi masuk (sekali per peluncuran aplikasi) -------------------------------------------
  // Halaman pertama setelah aplikasi dibuka: bilah atas turun, menu bawah naik, kartu naik satu per satu.
  // Mulai SETELAH layar pembuka Flutter memudar (Flutter memanggil window.__oviGo). Di peramban biasa langsung jalan.
  // Pengaman: isi halaman tidak pernah tersembunyi lebih dari 4 detik.
  var html = document.documentElement, went = false;
  window.__oviGo = function () {
    if (went) return;
    went = true;
    html.classList.add('ovi-go');
    realSet(function () { html.classList.add('ovi-noanim'); }, 1700);
  };
  try {
    if (!sessionStorage.getItem('ovi_first')) {
      sessionStorage.setItem('ovi_first', '1');
      html.classList.add('ovi-first');
      document.addEventListener('DOMContentLoaded', function () {
        if (!window.OviPrinter) window.__oviGo();      // bukan di aplikasi HP: jalan sekarang
        realSet(window.__oviGo, 4000);                 // pengaman
      });
    } else {
      html.classList.add('ovi-noanim');
    }
  } catch (e) { html.classList.add('ovi-noanim'); }

  // ---- Pembaruan senyap -------------------------------------------------------------------------
  // refresh(): ambil halaman ini lagi lewat fetch, lalu ganti isi <main>, bilah atas, dan menu bawah bila berubah
  // (posisi gulir tetap). Dipakai (1) oleh pewaktu halaman yang tadinya memuat ulang penuh, (2) saat aplikasi
  // dibuka kembali/tab terlihat lagi, dan (3) oleh ovi-nav.js ketika halaman dibuka lewat tombol Kembali
  // (peramban/WebView sering menampilkan salinan LAMA dari memori, mis. pesanan sudah Selesai tapi daftar Aktif belum).
  var softMs = 0, timer = null, busy = false;

  function swap(sel, nd) {
    var a = document.querySelector(sel), b = nd.querySelector(sel);
    if (a && b && a.innerHTML !== b.innerHTML) a.innerHTML = b.innerHTML;
  }

  function dirty() {   // ada isian yang sedang diketik/diubah pengguna?
    var els = document.querySelectorAll('main input, main textarea, main select'), i, e;
    for (i = 0; i < els.length; i++) {
      e = els[i];
      if (e.type === 'hidden' || e.type === 'submit' || e.type === 'button') continue;
      if (e.type === 'checkbox' || e.type === 'radio') { if (e.checked !== e.defaultChecked) return true; }
      else if (e.tagName === 'SELECT') { if (e.selectedIndex >= 0 && e.options[e.selectedIndex] && !e.options[e.selectedIndex].defaultSelected) return true; }
      else if (e.value !== e.defaultValue) return true;
    }
    return false;
  }

  function arm(ms) {
    softMs = ms;
    if (timer) clearTimeout(timer);
    timer = realSet(function () { refresh(true); }, ms);
  }

  function refresh(rearm) {
    var a = document.activeElement;
    if (busy) return;
    if (document.hidden
        || (a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName))
        || document.querySelector('.fixed.inset-0.z-50, .ovi-sh, .ovd-sh')
        || document.querySelector('.pos-root')
        || dirty()) { if (rearm && softMs) arm(softMs); return; }
    busy = true;
    fetch(location.href, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) {
        if (!r.ok || /\/login/.test(r.url)) { if (rearm) location.reload(); return null; }
        return r.text();
      })
      .then(function (teks) {
        busy = false;
        if (teks == null) return;
        var nd = new DOMParser().parseFromString(teks, 'text/html');
        if (!nd.querySelector('main')) { if (rearm) location.reload(); return; }
        html.classList.add('ovi-noanim');
        swap('main', nd); swap('.ovi-topbar', nd); swap('.ovi-bottomnav', nd);
        if (rearm && softMs) arm(softMs);
      })
      .catch(function () { busy = false; if (rearm && softMs) arm(softMs); });
  }
  window.oviRefreshNow = function () { refresh(false); };

  // Aplikasi dibuka kembali / tab terlihat lagi: perbarui sekarang (hanya halaman yang punya pewaktu pembaruan).
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden && softMs) refresh(true);
  });

  var origSet = window.setTimeout;
  window.setTimeout = function (fn, ms) {
    if (typeof fn === 'function' && ms >= 10000 && /location\.reload|\.reload\s*\(/.test(Function.prototype.toString.call(fn))) {
      arm(ms);
      return timer;
    }
    return origSet.apply(this, arguments);
  };
})();
