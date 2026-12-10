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

  function again(ms) { realSet(function () { soft(ms); }, ms); }

  function swap(sel, nd) {
    var a = document.querySelector(sel), b = nd.querySelector(sel);
    if (a && b && a.innerHTML !== b.innerHTML) a.innerHTML = b.innerHTML;
  }

  function soft(ms) {
    var a = document.activeElement;
    if (document.hidden
        || (a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName))
        || document.querySelector('.fixed.inset-0.z-50, .ovi-sh, .ovd-sh')) { return again(ms); }
    fetch(location.href, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) {
        if (!r.ok || /\/login/.test(r.url)) { location.reload(); return null; }
        return r.text();
      })
      .then(function (teks) {
        if (teks == null) return;
        var nd = new DOMParser().parseFromString(teks, 'text/html');
        if (!nd.querySelector('main')) { location.reload(); return; }
        html.classList.add('ovi-noanim');
        swap('main', nd); swap('.ovi-topbar', nd); swap('.ovi-bottomnav', nd);
        again(ms);
      })
      .catch(function () { again(ms); });
  }

  window.setTimeout = function (fn, ms) {
    if (typeof fn === 'function' && ms >= 10000 && /location\.reload|\.reload\s*\(/.test(Function.prototype.toString.call(fn))) {
      return realSet(function () { soft(ms); }, ms);
    }
    return realSet.apply(this, arguments);
  };
})();
