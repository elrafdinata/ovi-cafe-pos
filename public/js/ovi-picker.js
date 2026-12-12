/* OVI CAFE POS — pilihan (dropdown) dan pemilih tanggal/bulan bergaya aplikasi.
 * Menggantikan tampilan bawaan Android/WebView (kotak putih polos, roda tanggal hitam) di SEMUA halaman.
 * Cara kerja: <select> dan <input type="date|month"> asli TETAP ada (tersembunyi) dan tetap menyimpan nilainya,
 * jadi formulir, validasi, Alpine x-model, dan controller tidak berubah. Yang tampil hanyalah tombol + lembar pilihan.
 * Tanpa pustaka luar. Aman bila gagal: kalau berkas ini tidak termuat, tampilan bawaan tetap berfungsi.
 */
(function () {
  'use strict';
  if (window.__oviPicker) return;
  window.__oviPicker = true;

  var BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
  var BLN = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
  var HDR = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];

  var TITLES = {
    expense_category_id: 'Kategori biaya', source: 'Sumber dana', supplier_id: 'Supplier', method: 'Metode bayar',
    type: 'Jenis', group: 'Kelompok', paper_width: 'Lebar kertas', paper: 'Lebar kertas', mode: 'Jenis perubahan',
    category: 'Kategori', category_id: 'Kategori', date: 'Pilih tanggal', from: 'Dari tanggal', to: 'Sampai tanggal',
    starts_on: 'Tanggal mulai', ends_on: 'Tanggal berakhir', entry_date: 'Tanggal modal', withdrawal_date: 'Tanggal penarikan',
    expense_date: 'Tanggal pengeluaran', month: 'Pilih bulan'
  };

  var I = {
    down: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>',
    cal: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="3"/><path d="M3.5 10h17M8 3v4M16 3v4"/></svg>',
    ck: '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>',
    x: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>',
    l: '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>',
    r: '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>',
    s: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2"/></svg>'
  };

  var CSS = [
    '.ovi-nat{position:absolute!important;opacity:0!important;pointer-events:none!important;width:1px!important;height:1px!important;min-height:0!important;padding:0!important;margin:0!important;border:0!important;overflow:hidden!important}',
    'button.ovi-sel{display:flex;align-items:center;justify-content:space-between;gap:.5rem;text-align:left;cursor:pointer;min-height:44px;color:#2A1810;font:inherit;line-height:1.25;background-color:#fff;border-color:rgba(75,46,32,.16);transition:border-color .15s ease,box-shadow .15s ease}',
    'button.ovi-sel .ovi-sel-t{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}',
    'button.ovi-sel .ovi-sel-i{flex:none;color:rgba(75,46,32,.6);display:inline-flex}',
    'button.ovi-sel.ovi-ph .ovi-sel-t{color:rgba(75,46,32,.5)}',
    'button.ovi-sel:focus-visible,button.ovi-sel.ovi-open{outline:none;border-color:#C68E3F;box-shadow:0 0 0 3px rgba(198,142,63,.28)}',
    'button.ovi-sel.ovi-bad{border-color:#DC2626;box-shadow:0 0 0 3px rgba(220,38,38,.18)}',
    'button.ovi-sel:disabled{opacity:.55;cursor:not-allowed}',
    '.ovi-ov{position:fixed;inset:0;z-index:2000;background:rgba(42,24,16,.48);opacity:0;transition:opacity .2s ease}',
    '.ovi-ov.in{opacity:1}',
    '.ovi-sh{position:fixed;left:0;right:0;bottom:0;z-index:2001;max-width:520px;margin:0 auto;display:flex;flex-direction:column;max-height:84vh;background:#FFFBF5;color:#2A1810;border-radius:1.5rem 1.5rem 0 0;box-shadow:0 -12px 40px -8px rgba(42,24,16,.35);transform:translateY(105%);transition:transform .26s cubic-bezier(.2,.8,.2,1);padding-bottom:env(safe-area-inset-bottom,0px);font-family:inherit}',
    '.ovi-sh.in{transform:none}',
    '.ovi-grab{width:42px;height:4px;border-radius:4px;background:rgba(75,46,32,.2);margin:.6rem auto .1rem;flex:none}',
    '.ovi-hd{display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding:.5rem 1.1rem .65rem 1.25rem;flex:none}',
    '.ovi-hd b{font-size:1.05rem;font-weight:800;letter-spacing:-.01em}',
    '.ovi-x{width:38px;height:38px;border-radius:12px;border:0;background:#F5EBDD;color:#4B2E20;display:grid;place-items:center;cursor:pointer}',
    '.ovi-q{margin:0 1.1rem .5rem;position:relative;flex:none}',
    '.ovi-q span{position:absolute;left:.8rem;top:50%;transform:translateY(-50%);color:rgba(75,46,32,.55);display:inline-flex;pointer-events:none}',
    '.ovi-q input{width:100%;min-height:44px;border-radius:.8rem;border:1px solid rgba(75,46,32,.16);background:#fff;padding:.5rem .8rem .5rem 2.5rem;font:inherit;font-size:16px}',
    '.ovi-q input:focus{outline:none;border-color:#C68E3F;box-shadow:0 0 0 3px rgba(198,142,63,.28)}',
    '.ovi-list{overflow-y:auto;-webkit-overflow-scrolling:touch;overscroll-behavior:contain;padding-bottom:.6rem}',
    '.ovi-og{padding:.8rem 1.25rem .3rem;font-size:.7rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:rgba(75,46,32,.55)}',
    'button.ovi-opt{display:flex;width:100%;align-items:center;justify-content:space-between;gap:.75rem;min-height:54px;padding:.7rem 1.25rem;text-align:left;font:inherit;font-size:1rem;color:#2A1810;background:transparent;border:0;border-top:1px solid rgba(75,46,32,.07);cursor:pointer}',
    'button.ovi-opt:active{background:#F5EBDD}',
    'button.ovi-opt[aria-selected=true]{background:#F5EBDD;font-weight:700;color:#4B2E20}',
    'button.ovi-opt[disabled]{opacity:.4}',
    'button.ovi-opt.ovi-ph{color:rgba(75,46,32,.55)}',
    '.ovi-opt .ovi-ck{flex:none;width:22px;height:22px;border-radius:50%;border:2px solid rgba(75,46,32,.22);display:grid;place-items:center}',
    '.ovi-opt[aria-selected=true] .ovi-ck{background:#C68E3F;border-color:#C68E3F}',
    '.ovi-opt .ovi-ck svg{opacity:0}.ovi-opt[aria-selected=true] .ovi-ck svg{opacity:1}',
    '.ovi-none{padding:1.4rem 1.25rem;text-align:center;color:rgba(75,46,32,.6)}',
    '.ovi-cal{padding:0 1rem .4rem;overflow-y:auto}',
    '.ovi-nav{display:flex;align-items:center;justify-content:space-between;gap:.5rem;margin:.1rem 0 .5rem}',
    'button.ovi-nb{width:42px;height:42px;border-radius:12px;border:0;background:#F5EBDD;color:#4B2E20;display:grid;place-items:center;cursor:pointer}',
    'button.ovi-nb:disabled{opacity:.3}',
    'button.ovi-ttl{flex:1;min-height:42px;border:0;background:transparent;font:inherit;font-weight:800;font-size:1.05rem;color:#2A1810;border-radius:12px;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:.35rem}',
    'button.ovi-ttl:active{background:#F5EBDD}',
    '.ovi-wk,.ovi-dg{display:grid;grid-template-columns:repeat(7,1fr);gap:2px}',
    '.ovi-wk span{text-align:center;font-size:.72rem;font-weight:700;color:rgba(75,46,32,.5);padding:.25rem 0 .35rem}',
    'button.ovi-d{height:44px;border:0;border-radius:12px;background:transparent;font:inherit;font-size:.98rem;color:#2A1810;cursor:pointer;position:relative}',
    'button.ovi-d:active{background:#F5EBDD}',
    'button.ovi-d.t{box-shadow:inset 0 0 0 1.5px #C68E3F}',
    'button.ovi-d.s{background:#4B2E20;color:#fff;font-weight:800;box-shadow:none}',
    'button.ovi-d.o{color:rgba(75,46,32,.35)}',
    'button.ovi-d:disabled{opacity:.25;cursor:not-allowed}',
    '.ovi-mg{display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem;padding:.2rem 0 .3rem}',
    'button.ovi-m{height:52px;border:0;border-radius:14px;background:#F5EBDD;font:inherit;font-weight:600;color:#2A1810;cursor:pointer}',
    'button.ovi-m.s{background:#4B2E20;color:#fff;font-weight:800}',
    'button.ovi-m:disabled{opacity:.3}',
    '.ovi-ft{display:flex;gap:.6rem;padding:.6rem 1rem 1rem;flex:none}',
    'button.ovi-fb{flex:1;min-height:46px;border-radius:14px;border:0;font:inherit;font-weight:700;cursor:pointer;background:#F5EBDD;color:#4B2E20}',
    'button.ovi-fb.p{background:linear-gradient(135deg,#C68E3F,#A9732B);color:#fff}',
    'button.ovi-fb:disabled{opacity:.4}'
  ].join('\n');

  function addCss() {
    if (document.getElementById('ovi-picker-css')) return;
    var s = document.createElement('style');
    s.id = 'ovi-picker-css';
    s.textContent = CSS;
    document.head.appendChild(s);
  }

  /* ---------- util ---------- */
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function ymd(y, m, d) { return y + '-' + pad(m + 1) + '-' + pad(d); }
  function parseYmd(v) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v || '');
    return m ? { y: +m[1], m: +m[2] - 1, d: +m[3] } : null;
  }
  function parseYm(v) {
    var m = /^(\d{4})-(\d{2})$/.exec(v || '');
    return m ? { y: +m[1], m: +m[2] - 1 } : null;
  }
  function todayStr() { var t = new Date(); return ymd(t.getFullYear(), t.getMonth(), t.getDate()); }
  function fmtDate(v) {
    var p = parseYmd(v);
    if (!p) return '';
    return p.d + ' ' + BLN[p.m] + ' ' + p.y;
  }
  function fmtMonth(v) { var p = parseYm(v); return p ? BULAN[p.m] + ' ' + p.y : ''; }
  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

  function titleFor(el, fallback) {
    var t = el.getAttribute('data-title') || el.getAttribute('aria-label');
    if (t) return t;
    if (el.id) {
      var l = document.querySelector('label[for="' + el.id.replace(/"/g, '') + '"]');
      if (l && l.textContent.trim()) return l.textContent.trim();
    }
    var box = el.parentElement;
    if (box) {
      var lab = box.querySelector(':scope > label');
      if (lab && lab.textContent.trim()) return lab.textContent.trim();
    }
    var n = el.getAttribute('name');
    if (n && TITLES[n]) return TITLES[n];
    return fallback;
  }

  function fire(el) {
    el.dispatchEvent(new Event('input', { bubbles: true }));
    el.dispatchEvent(new Event('change', { bubbles: true }));
  }

  /* ---------- lembar (bottom sheet) ---------- */
  var cur = null;

  function closeSheet(restore) {
    if (!cur) return;
    var c = cur; cur = null;
    c.ov.classList.remove('in'); c.sh.classList.remove('in');
    if (c.btn) c.btn.classList.remove('ovi-open');
    document.removeEventListener('keydown', c.onKey, true);
    document.documentElement.style.overflow = c.prevOverflow;
    setTimeout(function () { c.ov.remove(); c.sh.remove(); }, 280);
    if (restore !== false && c.btn && c.btn.isConnected) { try { c.btn.focus({ preventScroll: true }); } catch (e) {} }
  }

  function openSheet(btn, title, build) {
    closeSheet(false);
    var ov = document.createElement('div'); ov.className = 'ovi-ov';
    var sh = document.createElement('div'); sh.className = 'ovi-sh';
    sh.setAttribute('role', 'dialog'); sh.setAttribute('aria-modal', 'true'); sh.setAttribute('aria-label', title);
    sh.innerHTML = '<div class="ovi-grab"></div><div class="ovi-hd"><b>' + esc(title) + '</b><button type="button" class="ovi-x ovi-plain" aria-label="Tutup">' + I.x + '</button></div><div class="ovi-body" style="display:flex;flex-direction:column;min-height:0;flex:1"></div>';
    document.body.appendChild(ov); document.body.appendChild(sh);
    var c = cur = {
      ov: ov, sh: sh, btn: btn,
      prevOverflow: document.documentElement.style.overflow,
      onKey: function (e) { if (e.key === 'Escape') { e.preventDefault(); closeSheet(); } }
    };
    document.documentElement.style.overflow = 'hidden';
    document.addEventListener('keydown', c.onKey, true);
    ov.addEventListener('click', function () { closeSheet(); });
    sh.querySelector('.ovi-x').addEventListener('click', function () { closeSheet(); });
    if (btn) btn.classList.add('ovi-open');
    build(sh.querySelector('.ovi-body'));
    requestAnimationFrame(function () { requestAnimationFrame(function () { ov.classList.add('in'); sh.classList.add('in'); }); });
    return c;
  }

  /* ---------- <select> ---------- */
  function selText(sel) {
    var o = sel.options[sel.selectedIndex];
    return o ? o.text.trim() : '';
  }
  function selIsPlaceholder(sel) {
    var o = sel.options[sel.selectedIndex];
    return !o || o.value === '';
  }

  function enhanceSelect(sel) {
    if (sel.multiple || sel.size > 1 || sel.dataset.oviPk) return;
    sel.dataset.oviPk = '1';
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = (sel.className || '') + ' ovi-sel ovi-plain';
    btn.innerHTML = '<span class="ovi-sel-t"></span><span class="ovi-sel-i">' + I.down + '</span>';
    btn.setAttribute('aria-haspopup', 'listbox');
    sel.before(btn);
    sel.classList.add('ovi-nat');
    sel.tabIndex = -1;
    sel.setAttribute('aria-hidden', 'true');
    var tEl = btn.querySelector('.ovi-sel-t');

    var st = { sel: sel, btn: btn, last: null };
    function sync() {
      var txt = selText(sel), ph = selIsPlaceholder(sel);
      var key = txt + '|' + ph + '|' + sel.disabled + '|' + sel.options.length;
      if (key !== st.last) {
        st.last = key;
        tEl.textContent = txt || ' ';
        btn.classList.toggle('ovi-ph', ph);
        btn.disabled = sel.disabled;
      }
      var hidden = getComputedStyle(sel).display === 'none';
      btn.style.display = hidden ? 'none' : '';
    }
    st.sync = sync;
    registry.push(st);
    sync();

    sel.addEventListener('change', function () { sync(); btn.classList.remove('ovi-bad'); });
    sel.addEventListener('invalid', function () {
      btn.classList.add('ovi-bad');
      try { btn.scrollIntoView({ block: 'center', behavior: 'smooth' }); } catch (e) {}
    });
    btn.addEventListener('click', function () { openSelect(st); });
  }

  function openSelect(st) {
    var sel = st.sel, btn = st.btn;
    if (sel.disabled) return;
    var title = titleFor(sel, 'Pilih');
    var count = sel.options.length;
    openSheet(btn, title, function (body) {
      var q = null;
      if (count > 8) {
        var qb = document.createElement('div'); qb.className = 'ovi-q';
        qb.innerHTML = '<span>' + I.s + '</span><input type="search" placeholder="Cari…" autocomplete="off">';
        body.appendChild(qb); q = qb.querySelector('input');
      }
      var list = document.createElement('div'); list.className = 'ovi-list'; list.setAttribute('role', 'listbox');
      body.appendChild(list);

      function render(filter) {
        list.innerHTML = '';
        var f = (filter || '').toLowerCase(), shown = 0, lastGroup = null;
        Array.prototype.forEach.call(sel.options, function (o, i) {
          var txt = o.text.trim();
          if (f && txt.toLowerCase().indexOf(f) === -1) return;
          var g = o.parentNode && o.parentNode.tagName === 'OPTGROUP' ? o.parentNode : null;
          if (g && g !== lastGroup) {
            var gh = document.createElement('div'); gh.className = 'ovi-og'; gh.textContent = g.label; list.appendChild(gh);
          }
          lastGroup = g;
          var b = document.createElement('button');
          b.type = 'button';
          b.className = 'ovi-opt ovi-plain' + (o.value === '' ? ' ovi-ph' : '');
          b.setAttribute('role', 'option');
          b.setAttribute('aria-selected', i === sel.selectedIndex ? 'true' : 'false');
          b.disabled = o.disabled;
          b.innerHTML = '<span>' + esc(txt || ' ') + '</span><span class="ovi-ck">' + I.ck + '</span>';
          b.addEventListener('click', function () {
            var changed = sel.selectedIndex !== i;
            sel.selectedIndex = i;
            if (changed) fire(sel);
            st.sync();
            closeSheet();
          });
          list.appendChild(b); shown++;
        });
        if (!shown) { var n = document.createElement('div'); n.className = 'ovi-none'; n.textContent = 'Tidak ditemukan.'; list.appendChild(n); }
      }
      render('');
      if (q) q.addEventListener('input', function () { render(q.value); });
      setTimeout(function () {
        var s = list.querySelector('[aria-selected=true]');
        if (s) list.scrollTop = Math.max(0, s.offsetTop - list.clientHeight / 3);
      }, 30);
    });
  }

  /* ---------- <input type=date|month> ---------- */
  function enhanceDate(inp) {
    if (inp.dataset.oviPk) return;
    var isMonth = inp.type === 'month';
    inp.dataset.oviPk = '1';
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = (inp.className || '') + ' ovi-sel ovi-plain';
    btn.innerHTML = '<span class="ovi-sel-t"></span><span class="ovi-sel-i">' + I.cal + '</span>';
    btn.setAttribute('aria-haspopup', 'dialog');
    inp.before(btn);
    inp.classList.add('ovi-nat');
    inp.tabIndex = -1;
    inp.setAttribute('aria-hidden', 'true');
    var tEl = btn.querySelector('.ovi-sel-t');

    var st = { sel: inp, btn: btn, last: null };
    function sync() {
      var v = inp.value;
      var key = v + '|' + inp.disabled;
      if (key !== st.last) {
        st.last = key;
        var txt = v ? (isMonth ? fmtMonth(v) : fmtDate(v)) : '';
        tEl.textContent = txt || (isMonth ? 'Pilih bulan' : 'Pilih tanggal');
        btn.classList.toggle('ovi-ph', !txt);
        btn.disabled = inp.disabled;
      }
      btn.style.display = getComputedStyle(inp).display === 'none' ? 'none' : '';
    }
    st.sync = sync;
    registry.push(st);
    sync();
    inp.addEventListener('change', function () { sync(); btn.classList.remove('ovi-bad'); });
    inp.addEventListener('invalid', function () {
      btn.classList.add('ovi-bad');
      try { btn.scrollIntoView({ block: 'center', behavior: 'smooth' }); } catch (e) {}
    });
    btn.addEventListener('click', function () { openDate(st, isMonth); });
  }

  function openDate(st, isMonth) {
    var inp = st.sel, btn = st.btn;
    if (inp.disabled) return;
    var title = titleFor(inp, isMonth ? 'Pilih bulan' : 'Pilih tanggal');
    var min = inp.min || '', max = inp.max || '';
    var today = todayStr();
    var val = inp.value;
    var base = isMonth ? parseYm(val) : parseYmd(val);
    if (!base) { var tp = parseYmd(today); base = { y: tp.y, m: tp.m, d: tp.d }; }
    var vy = base.y, vm = base.m;           // bulan yang sedang ditampilkan
    var view = isMonth ? 'm' : 'd';         // d = hari, m = pilih bulan
    var gy = vy;                            // tahun pada tampilan bulan

    function commit(v) {
      var changed = inp.value !== v;
      inp.value = v;
      if (changed) fire(inp);
      st.sync();
      closeSheet();
    }
    function okDay(s) { return (!min || s >= min) && (!max || s <= max); }
    function okMonth(y, m) {
      var a = y + '-' + pad(m + 1);
      return (!min || a >= min.slice(0, 7)) && (!max || a <= max.slice(0, 7));
    }

    openSheet(btn, title, function (body) {
      var box = document.createElement('div'); box.className = 'ovi-cal';
      var ft = document.createElement('div'); ft.className = 'ovi-ft';
      body.appendChild(box); body.appendChild(ft);

      function renderFooter() {
        ft.innerHTML = '';
        function fb(label, cls, fn, dis) {
          var b = document.createElement('button'); b.type = 'button';
          b.className = 'ovi-fb ovi-plain ' + (cls || ''); b.textContent = label; b.disabled = !!dis;
          b.addEventListener('click', fn); ft.appendChild(b);
        }
        if (isMonth) {
          var tm = today.slice(0, 7);
          fb('Bulan ini', 'p', function () { commit(tm); }, !okMonth(+tm.slice(0, 4), +tm.slice(5, 7) - 1));
        } else {
          fb('Hari ini', 'p', function () { commit(today); }, !okDay(today));
          if (!inp.required && inp.value) fb('Hapus', '', function () { commit(''); });
        }
      }

      function renderMonths() {
        var cell = '';
        for (var i = 0; i < 12; i++) {
          var sel = (isMonth ? parseYm(val) : { y: vy, m: vm });
          var on = sel && sel.y === gy && sel.m === i;
          cell += '<button type="button" class="ovi-m ovi-plain' + (on ? ' s' : '') + '" data-m="' + i + '"' + (okMonth(gy, i) ? '' : ' disabled') + '>' + BLN[i] + '</button>';
        }
        box.innerHTML =
          '<div class="ovi-nav"><button type="button" class="ovi-nb ovi-plain" data-a="py" aria-label="Tahun sebelumnya">' + I.l + '</button>' +
          '<div class="ovi-ttl" style="flex:1;text-align:center;font-weight:800;font-size:1.05rem">' + gy + '</div>' +
          '<button type="button" class="ovi-nb ovi-plain" data-a="ny" aria-label="Tahun berikutnya">' + I.r + '</button></div>' +
          '<div class="ovi-mg">' + cell + '</div>';
        box.querySelector('[data-a=py]').addEventListener('click', function () { gy--; renderMonths(); });
        box.querySelector('[data-a=ny]').addEventListener('click', function () { gy++; renderMonths(); });
        Array.prototype.forEach.call(box.querySelectorAll('.ovi-m'), function (b) {
          b.addEventListener('click', function () {
            var m = +b.getAttribute('data-m');
            if (isMonth) { commit(gy + '-' + pad(m + 1)); return; }
            vy = gy; vm = m; view = 'd'; render();
          });
        });
      }

      function renderDays() {
        var first = new Date(vy, vm, 1);
        var lead = (first.getDay() + 6) % 7;         // Senin = kolom pertama
        var dim = new Date(vy, vm + 1, 0).getDate();
        var prevDim = new Date(vy, vm, 0).getDate();
        var cells = '';
        for (var i = 0; i < 42; i++) {
          var y = vy, m = vm, d, other = false;
          if (i < lead) { d = prevDim - lead + 1 + i; m = vm - 1; other = true; }
          else if (i >= lead + dim) { d = i - lead - dim + 1; m = vm + 1; other = true; }
          else { d = i - lead + 1; }
          if (m < 0) { m = 11; y = vy - 1; } else if (m > 11) { m = 0; y = vy + 1; }
          var s = ymd(y, m, d);
          var cls = 'ovi-d ovi-plain' + (other ? ' o' : '') + (s === today ? ' t' : '') + (s === val ? ' s' : '');
          cells += '<button type="button" class="' + cls + '" data-v="' + s + '"' + (okDay(s) ? '' : ' disabled') + '>' + d + '</button>';
          if (i === 34 + 0 && lead + dim <= 35) break;   // 5 baris cukup
        }
        var prevOk = okMonth(vm === 0 ? vy - 1 : vy, vm === 0 ? 11 : vm - 1);
        var nextOk = okMonth(vm === 11 ? vy + 1 : vy, vm === 11 ? 0 : vm + 1);
        box.innerHTML =
          '<div class="ovi-nav"><button type="button" class="ovi-nb ovi-plain" data-a="p" aria-label="Bulan sebelumnya"' + (prevOk ? '' : ' disabled') + '>' + I.l + '</button>' +
          '<button type="button" class="ovi-ttl ovi-plain" data-a="t">' + BULAN[vm] + ' ' + vy + ' ' + I.down + '</button>' +
          '<button type="button" class="ovi-nb ovi-plain" data-a="n" aria-label="Bulan berikutnya"' + (nextOk ? '' : ' disabled') + '>' + I.r + '</button></div>' +
          '<div class="ovi-wk">' + HDR.map(function (h) { return '<span>' + h + '</span>'; }).join('') + '</div>' +
          '<div class="ovi-dg">' + cells + '</div>';
        box.querySelector('[data-a=p]').addEventListener('click', function () { vm--; if (vm < 0) { vm = 11; vy--; } renderDays(); });
        box.querySelector('[data-a=n]').addEventListener('click', function () { vm++; if (vm > 11) { vm = 0; vy++; } renderDays(); });
        box.querySelector('[data-a=t]').addEventListener('click', function () { gy = vy; view = 'm'; render(); });
        Array.prototype.forEach.call(box.querySelectorAll('.ovi-d'), function (b) {
          b.addEventListener('click', function () { commit(b.getAttribute('data-v')); });
        });
      }

      function render() { if (view === 'm') renderMonths(); else renderDays(); renderFooter(); }
      render();
    });
  }

  /* ---------- pasang ke semua elemen ---------- */
  var registry = [];

  function scan(root) {
    var sc = root || document;
    var list = sc.querySelectorAll ? sc.querySelectorAll('select:not([data-ovi-pk]), input[type=date]:not([data-ovi-pk]), input[type=month]:not([data-ovi-pk])') : [];
    Array.prototype.forEach.call(list, function (el) {
      if (el.closest('template')) return;
      try {
        if (el.tagName === 'SELECT') enhanceSelect(el); else enhanceDate(el);
      } catch (e) { if (window.console) console.warn('ovi-picker', e); }
    });
  }

  function tick() {
    if (document.hidden) return;
    for (var i = registry.length - 1; i >= 0; i--) {
      var st = registry[i];
      if (!st.sel.isConnected) { if (st.btn.isConnected) st.btn.remove(); registry.splice(i, 1); continue; }
      try { st.sync(); } catch (e) {}
    }
  }

  function start() {
    addCss();
    scan(document);
    var pend = false;
    // Langkah 15: pengamat hanya memeriksa simpul BARU (bukan memindai seluruh halaman tiap perubahan)
    var SEL = 'select,input[type=date],input[type=month]';
    new MutationObserver(function (recs) {
      if (pend) return;
      var i, j, n, nodes;
      for (i = 0; i < recs.length; i++) {
        nodes = recs[i].addedNodes;
        for (j = 0; j < nodes.length; j++) {
          n = nodes[j];
          if (n.nodeType !== 1) continue;
          if ((n.matches && n.matches(SEL)) || (n.querySelector && n.querySelector(SEL))) {
            pend = true;
            requestAnimationFrame(function () { pend = false; scan(document); });
            return;
          }
        }
      }
    }).observe(document.body, { childList: true, subtree: true });
    setInterval(tick, 600);
    document.addEventListener('submit', function () { closeSheet(false); }, true);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
