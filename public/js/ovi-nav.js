/* OVI CAFE POS — tombol Kembali (Langkah 7i).
 *
 * Masalah lama: tombol Kembali memakai `history.back()` hanya bila `document.referrer` terisi. Di WebView APK
 * referrer sering kosong (setelah simpan formulir/redirect), sehingga tombol malah melompat ke Dashboard.
 * Selain itu, setelah menyimpan formulir, "kembali" malah membuka lagi halaman formulir yang tadi.
 *
 * Cara kerja baru: skrip ini mencatat riwayat halaman yang dikunjungi di sessionStorage (maks. 40 halaman),
 * lalu tombol Kembali membuka halaman SEBELUMNYA dari catatan itu (dimuat baru, jadi datanya segar, dan
 * posisi gulir dikembalikan). Aturan:
 *  - Buka halaman lewat tautan/menu          -> ditambahkan ke catatan.
 *  - Muat ulang halaman yang sama            -> tidak menambah.
 *  - Simpan formulir (POST) lalu pindah ke halaman yang SUDAH ada di catatan (mis. daftar produk) ->
 *    catatan dipangkas sampai halaman itu, jadi halaman formulir tidak muncul lagi saat Kembali.
 *  - Tombol Kembali bawaan HP / peramban    -> catatan ikut disesuaikan.
 *  - Halaman utama (Dashboard / Beranda, yang tidak punya tombol Kembali) -> catatan dimulai dari awal.
 *  - Catatan kosong (mis. halaman dibuka langsung) -> tombol memakai tautan bawaannya (Dashboard / Beranda).
 */
(function () {
  'use strict';
  // Langkah 13f: di dalam panel detail (iframe) catatan riwayat induk TIDAK boleh disentuh.
  if (window.self !== window.top) { window.oviBack = function () { return true; }; return; }
  var KEY = 'ovi_nav_v1', ACT = 'ovi_nav_act', MAX = 40;

  function store() { try { return window.sessionStorage; } catch (e) { return null; } }
  function read() {
    try { var a = JSON.parse(store().getItem(KEY) || '[]'); return Array.isArray(a) ? a : []; }
    catch (e) { return []; }
  }
  function write(a) { try { store().setItem(KEY, JSON.stringify(a.slice(-MAX))); } catch (e) {} }
  function here() { return location.pathname + location.search; }
  function setAct(name) { try { store().setItem(ACT, JSON.stringify({ a: name, t: Date.now() })); } catch (e) {} }
  function takeAct() {
    try {
      var s = store(), v = JSON.parse(s.getItem(ACT) || 'null');
      s.removeItem(ACT);
      return v && Date.now() - v.t < 15000 ? v.a : null;
    } catch (e) { return null; }
  }
  function navType() {
    try {
      var e = performance.getEntriesByType('navigation')[0];
      if (e && e.type) return e.type;
      var t = performance.navigation && performance.navigation.type;
      return t === 2 ? 'back_forward' : t === 1 ? 'reload' : 'navigate';
    } catch (e) { return 'navigate'; }
  }
  function lastIndexOfUrl(s, u, before) {
    for (var i = Math.min(before, s.length) - 1; i >= 0; i--) if (s[i].u === u) return i;
    return -1;
  }

  // Dipanggil sekali tiap halaman selesai dimuat (dan saat halaman dipulihkan dari cache peramban).
  function sync(type, act) {
    var u = here(), s = read(), root = !document.querySelector('.ovi-back'), restoreY = null;

    if (root) {
      s = [{ u: u, y: 0 }];
    } else if (type === 'back_forward' || act === 'back') {
      var i = lastIndexOfUrl(s, u, s.length);
      if (i >= 0) { s = s.slice(0, i + 1); restoreY = s[i].y || 0; }
      else s.push({ u: u, y: 0 });
    } else if (act === 'post') {
      var j = lastIndexOfUrl(s, u, s.length - 1);          // sudah ada di catatan sebelum halaman formulir?
      if (s.length && s[s.length - 1].u === u) { /* kembali ke halaman yang sama: tidak menambah */ }
      else if (j >= 0) s = s.slice(0, j + 1);              // buang halaman formulir
      else s.push({ u: u, y: 0 });
    } else {
      if (!(s.length && s[s.length - 1].u === u)) s.push({ u: u, y: 0 });
    }
    write(s);

    // Dibuka lewat tombol Kembali bawaan/cache: isinya bisa LAMA. Perbarui senyap (data terbaru, gulir tetap).
    if ((type === 'back_forward' || act === 'back') && window.oviRefreshNow) { try { window.oviRefreshNow(); } catch (e) {} }

    if (restoreY) {
      var go = function () { window.scrollTo(0, restoreY); };
      go(); setTimeout(go, 120); window.addEventListener('load', go, { once: true });
    }
  }

  // Dipanggil tombol Kembali (atribut onclick). Mengembalikan false bila sudah dialihkan sendiri.
  window.oviBack = function () {
    if (window.oviCloseOverlay && window.oviCloseOverlay()) return false;   // dialog/lembar terbuka: tutup dulu
    var s = read(), u = here();
    if (s.length && s[s.length - 1].u === u) s[s.length - 1].y = window.pageYOffset || 0;
    while (s.length && s[s.length - 1].u === u) {
      var cur = s.pop();
      if (!s.length) { s.push(cur); break; }              // hanya halaman ini: tidak ada tujuan
    }
    var target = s.length ? s[s.length - 1] : null;
    if (!target || target.u === u) return true;           // tidak ada sebelumnya: ikuti tautan bawaan
    write(s);
    setAct('back');
    location.href = target.u;
    return false;
  };

  // Simpan formulir (POST) -> tandai, agar halaman formulir dibuang dari catatan bila tujuannya halaman lama.
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!e.defaultPrevented && f && String(f.method || '').toLowerCase() === 'post') setAct('post');
  });
  try {
    var origSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function () {
      if (String(this.method || '').toLowerCase() === 'post') setAct('post');
      return origSubmit.apply(this, arguments);
    };
  } catch (e) {}

  // Saat meninggalkan halaman, simpan posisi gulirnya agar bisa dipulihkan ketika Kembali.
  function saveScroll() {
    var s = read(), u = here();
    if (s.length && s[s.length - 1].u === u) { s[s.length - 1].y = window.pageYOffset || 0; write(s); }
  }
  window.addEventListener('pagehide', saveScroll);

  var act = takeAct();
  function start() { sync(navType(), act); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();

  // Halaman dipulihkan dari cache maju/mundur peramban (tanpa muat ulang): sesuaikan catatan.
  window.addEventListener('pageshow', function (e) { if (e.persisted) sync('back_forward', null); });
})();
