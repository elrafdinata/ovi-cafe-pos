/* OVI CAFE POS — dialog konfirmasi bergaya aplikasi (Langkah 7k).
 *
 * Mengganti jendela bawaan peramban/Android ("Halaman pada http://... menyatakan: ... [Oke] [Batal]")
 * dengan lembar-bawah bergaya aplikasi, di SEMUA halaman staf dan website.
 *
 * Tanpa mengubah satu pun halaman: skrip ini mencari elemen yang memakai pola lama
 *     onsubmit="return confirm('...')"   atau   onclick="return confirm('...')"
 * lalu mengambil pertanyaannya, menghapus atribut itu, dan menggantinya dengan lembar-bawah.
 * Formulir/tautan asli tetap dikirim seperti biasa setelah pengguna menekan tombol Ya
 * (formulir lewat requestSubmit, jadi validasi dan token CSRF tidak berubah).
 * Elemen yang muncul belakangan (Alpine, pembaruan senyap) ikut diubah lewat MutationObserver.
 *
 * Tersedia juga untuk kode lain:  window.oviConfirm('Hapus ini?', { title, body, ok, cancel, danger }) -> Promise<boolean>
 * Dan  window.oviCloseOverlay()  menutup dialog/lembar yang terbuka (dipakai tombol Kembali).
 */
(function () {
  'use strict';
  if (window.oviConfirm) return;

  var css = [
    '.ovd-ov{position:fixed;inset:0;z-index:2100;background:rgba(42,24,16,.5);opacity:0;transition:opacity .2s ease}',
    '.ovd-ov.in{opacity:1}',
    '.ovd-sh{position:fixed;left:0;right:0;bottom:0;z-index:2101;max-width:480px;margin:0 auto;background:#FFFBF5;color:#2A1810;border-radius:1.5rem 1.5rem 0 0;box-shadow:0 -12px 40px -8px rgba(42,24,16,.38);transform:translateY(105%);transition:transform .26s cubic-bezier(.2,.8,.2,1);padding:.6rem 1.25rem calc(1.1rem + env(safe-area-inset-bottom,0px));font-family:inherit;text-align:center}',
    '.ovd-sh.in{transform:none}',
    '.ovd-grab{width:42px;height:4px;border-radius:4px;background:rgba(75,46,32,.2);margin:0 auto .9rem}',
    '.ovd-ic{width:56px;height:56px;border-radius:18px;margin:0 auto .8rem;display:grid;place-items:center;background:#F5EBDD;color:#4B2E20}',
    '.ovd-sh.danger .ovd-ic{background:#FEE2E2;color:#B91C1C}',
    '.ovd-t{font-size:1.15rem;font-weight:800;letter-spacing:-.01em;line-height:1.3}',
    '.ovd-b{margin:.4rem 0 0;font-size:.92rem;line-height:1.45;color:rgba(75,46,32,.78)}',
    '.ovd-f{display:grid;grid-template-columns:1fr 1fr;gap:.6rem;margin-top:1.15rem}',
    '.ovd-f button{min-height:48px;border-radius:14px;border:0;font:inherit;font-weight:700;font-size:.98rem;cursor:pointer;-webkit-tap-highlight-color:transparent;transition:transform .12s ease}',
    '.ovd-f button:active{transform:scale(.97)}',
    '.ovd-f .c{background:#F5EBDD;color:#4B2E20}',
    '.ovd-f .o{background:linear-gradient(135deg,#C68E3F,#A9732B);color:#fff}',
    '.ovd-sh.danger .ovd-f .o{background:#B91C1C}',
    '.ovd-f button:disabled{opacity:.55}',
    '@media (min-width:640px){.ovd-sh{bottom:auto;top:50%;border-radius:1.5rem;transform:translateY(-40%) scale(.97);opacity:0;transition:transform .22s ease,opacity .2s ease}.ovd-sh.in{transform:translateY(-50%);opacity:1}}',
    '@media (prefers-reduced-motion:reduce){.ovd-ov,.ovd-sh{transition:none}}'
  ].join('\n');
  var st = document.createElement('style'); st.textContent = css;
  (document.head || document.documentElement).appendChild(st);

  var ICON_WARN = '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.2 2.6 19.4a1 1 0 0 0 .87 1.5h17.06a1 1 0 0 0 .87-1.5L12 3.2Z"/><path d="M12 9.5v4.6"/><circle cx="12" cy="17.2" r=".6" fill="currentColor"/></svg>';
  var ICON_ASK = '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9.6 9.4a2.5 2.5 0 1 1 3.6 2.2c-.8.4-1.2 1-1.2 1.8"/><circle cx="12" cy="16.9" r=".6" fill="currentColor"/></svg>';

  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

  // Turunkan judul, isi, dan label tombol dari kalimat pertanyaannya.
  function describe(msg, o) {
    o = o || {};
    msg = String(msg == null ? '' : msg).trim();
    var q = msg.indexOf('?');
    var head = q >= 0 ? msg.slice(0, q + 1) : msg;
    var rest = q >= 0 ? msg.slice(q + 1).trim() : '';
    var danger = o.danger != null ? !!o.danger : /^(hapus|batalkan|nonaktifkan|buang|reset|kosongkan)/i.test(msg);
    var ok = o.ok;
    if (!ok) {
      if (/^hapus/i.test(msg)) ok = 'Ya, hapus';
      else if (/^batalkan/i.test(msg)) ok = 'Ya, batalkan';
      else if (/^tutup shift/i.test(msg)) ok = 'Ya, tutup shift';
      else if (/^nonaktifkan/i.test(msg)) ok = 'Ya, nonaktifkan';
      else ok = 'Ya, lanjutkan';
    }
    return {
      title: o.title || head || 'Lanjutkan?',
      body: o.body != null ? o.body : rest,
      ok: ok,
      cancel: o.cancel || (/^batalkan/i.test(msg) ? 'Tidak' : 'Batal'),
      danger: danger
    };
  }

  var cur = null;

  function close(val) {
    if (!cur) return;
    var c = cur; cur = null;
    c.ov.classList.remove('in'); c.sh.classList.remove('in');
    document.documentElement.style.overflow = c.prev;
    document.removeEventListener('keydown', c.key, true);
    setTimeout(function () { c.ov.remove(); c.sh.remove(); }, 270);
    c.done(val);
  }

  window.oviConfirm = function (msg, opts) {
    return new Promise(function (resolve) {
      if (cur) close(false);
      var d = describe(msg, opts);
      try { if (document.activeElement && document.activeElement.blur) document.activeElement.blur(); } catch (e) {}  // tutup papan ketik
      var ov = document.createElement('div'); ov.className = 'ovd-ov';
      var sh = document.createElement('div'); sh.className = 'ovd-sh' + (d.danger ? ' danger' : '');
      sh.setAttribute('role', 'alertdialog'); sh.setAttribute('aria-modal', 'true'); sh.setAttribute('aria-label', d.title);
      sh.innerHTML = '<div class="ovd-grab"></div><div class="ovd-ic">' + (d.danger ? ICON_WARN : ICON_ASK) + '</div>'
        + '<div class="ovd-t">' + esc(d.title) + '</div>'
        + (d.body ? '<p class="ovd-b">' + esc(d.body) + '</p>' : '')
        + '<div class="ovd-f"><button type="button" class="c ovi-plain">' + esc(d.cancel) + '</button><button type="button" class="o ovi-plain">' + esc(d.ok) + '</button></div>';
      document.body.appendChild(ov); document.body.appendChild(sh);
      var c = cur = {
        ov: ov, sh: sh, done: resolve,
        prev: document.documentElement.style.overflow,
        key: function (e) { if (e.key === 'Escape') { e.preventDefault(); close(false); } }
      };
      document.documentElement.style.overflow = 'hidden';
      document.addEventListener('keydown', c.key, true);
      ov.addEventListener('click', function () { close(false); });
      var bc = sh.querySelector('.c'), bo = sh.querySelector('.o');
      bc.addEventListener('click', function () { close(false); });
      bo.addEventListener('click', function () { bo.disabled = true; close(true); });
      requestAnimationFrame(function () {
        requestAnimationFrame(function () { ov.classList.add('in'); sh.classList.add('in'); try { bc.focus({ preventScroll: true }); } catch (e) {} });
      });
    });
  };

  // Menutup dialog ini, atau lembar pilihan (ovi-picker) yang sedang terbuka. true bila ada yang ditutup.
  window.oviCloseOverlay = function () {
    if (cur) { close(false); return true; }
    var o = document.querySelectorAll('.ovi-ov.in');
    if (o.length) { o[o.length - 1].click(); return true; }
    return false;
  };

  /* ---------- ubah otomatis pola lama onsubmit/onclick="return confirm('...')" ---------- */
  function convert(el, attr, evt) {
    var code = el.getAttribute(attr);
    if (!code || !/^\s*return\s+confirm\s*\(/.test(code)) return;
    var msg = null;
    try { new Function('confirm', code).call(el, function (m) { msg = String(m); return true; }); } catch (e) { return; }
    if (msg == null) return;
    el.removeAttribute(attr);
    el.addEventListener(evt, function (e) {
      if (el.__oviOk) { el.__oviOk = false; return; }
      e.preventDefault(); e.stopImmediatePropagation();
      var sub = e.submitter || null;
      window.oviConfirm(msg).then(function (yes) {
        if (!yes) return;
        el.__oviOk = true;
        if (evt === 'submit') {
          if (el.requestSubmit) { sub ? el.requestSubmit(sub) : el.requestSubmit(); } else { el.submit(); }
        } else {
          el.click();
        }
      });
    }, true);
  }

  function scan() {
    var a = document.querySelectorAll('[onsubmit*="confirm"],[onclick*="confirm"]'), i;
    for (i = 0; i < a.length; i++) {
      convert(a[i], 'onsubmit', 'submit');
      convert(a[i], 'onclick', 'click');
    }
  }

  var queued = false;
  function queue() {
    if (queued) return; queued = true;
    Promise.resolve().then(function () { queued = false; scan(); });
  }
  scan();
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', scan);
  // Langkah 15: hanya bila ada simpul baru yang memuat pola confirm (tidak memindai halaman tiap perubahan)
  try {
    new MutationObserver(function (recs) {
      var i, j, n, nodes;
      for (i = 0; i < recs.length; i++) {
        nodes = recs[i].addedNodes;
        for (j = 0; j < nodes.length; j++) {
          n = nodes[j];
          if (n.nodeType !== 1) continue;
          if ((n.matches && n.matches('[onsubmit*="confirm"],[onclick*="confirm"]')) ||
              (n.querySelector && n.querySelector('[onsubmit*="confirm"],[onclick*="confirm"]'))) { queue(); return; }
        }
      }
    }).observe(document.documentElement, { childList: true, subtree: true });
  } catch (e) {}
})();
