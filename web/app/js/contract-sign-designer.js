// Signature field designer (legal-contract.php): drag Signature, Initials,
// Name, Title, Date, Company and Email fields onto the pages of the version
// locked for signature, for each signer. Fields are kept in PDF points
// (top-left origin, the same as the server's page sizes) and saved as JSON
// in #sdLayout; the server checks every field again. "Fields for" picks the
// signer of fields added next; fields already placed keep theirs (remove and
// add again to change it). Listeners only (CSP).
(function () {
  'use strict';
  var host = document.getElementById('sdPages');
  var layoutIn = document.getElementById('sdLayout');
  var form = document.getElementById('sdForm');
  if (!host || !layoutIn || !form) return;

  var design, L;
  try {
    design = JSON.parse(host.getAttribute('data-design') || '{}');
    L = JSON.parse(host.getAttribute('data-labels') || '{}');
  } catch (e) { return; }
  var pages = design.pages || [];
  if (!pages.length) return;

  var COLORS = ['#2563eb', '#dc2626', '#059669', '#d97706', '#7c3aed', '#db2777'];
  var SIZES = { signature: [180, 40], initials: [60, 30], date: [100, 16], name: [170, 16], title: [170, 16], company: [170, 16], email: [170, 16] };
  var MIN_W = 12, MIN_H = 8, MAX_FIELDS = 200;
  var signerSel = document.getElementById('sdSigner');
  var stateEl = document.getElementById('sdState');
  var countEl = document.getElementById('sdCount');
  var fields = [];
  var selected = null;
  var dirty = false;
  var pageEls = [];

  function fmt(s, map) { return String(s || '').replace(/\{(\w+)\}/g, function (m, k) { return map[k] !== undefined ? map[k] : m; }); }
  function r2(v) { return Math.round(v * 100) / 100; }
  function clamp(v, lo, hi) { return Math.max(lo, Math.min(hi, v)); }
  // Signer N is row N of the send form below; show that row's side (and name in the picker) as it is filled.
  function rowOf(n) {
    var nm = document.getElementById('s_name_' + (n - 1)), pt = document.getElementById('s_party_' + (n - 1));
    var side = pt && pt.selectedIndex >= 0 ? pt.options[pt.selectedIndex].text : '';
    return { name: nm ? nm.value.trim().slice(0, 60) : '', side: side };
  }
  function baseLabel(n) { return (L.signers && L.signers[n - 1]) || String(n); }
  function signerLabel(n) {
    var r = rowOf(n);
    return r.side ? fmt(L.side, { signer: baseLabel(n), side: r.side }) : baseLabel(n);
  }
  function pickerLabel(n) {
    var r = rowOf(n);
    return r.name ? fmt(L.named, { signer: signerLabel(n), name: r.name }) : signerLabel(n);
  }

  // Pages, each image scaled to the page's width (aspect from its size in points).
  pages.forEach(function (sz, i) {
    var pg = document.createElement('div');
    pg.className = 'clm-sd-page';
    pg.setAttribute('data-page', String(i));
    pg.style.aspectRatio = sz[0] + ' / ' + sz[1];
    var no = document.createElement('div');
    no.className = 'clm-sd-pageno';
    no.textContent = fmt(L.page, { n: i + 1 });
    var img = document.createElement('img');
    img.loading = 'lazy';
    img.alt = fmt(L.page, { n: i + 1 });
    img.src = host.getAttribute('data-src') + (i + 1);
    pg.appendChild(no);
    pg.appendChild(img);
    host.appendChild(pg);
    pageEls.push(pg);
  });

  function relabel() {
    if (signerSel) Array.prototype.forEach.call(signerSel.options, function (o) { o.textContent = pickerLabel(parseInt(o.value, 10) || 1); });
    fields.forEach(function (f) { if (f.el) render(f); });
  }
  var sendForm = document.getElementById('signForm');
  if (sendForm) {
    sendForm.addEventListener('input', relabel);
    sendForm.addEventListener('change', relabel);
  }

  // Signature tags already in the document: shown, not movable.
  (design.tags || []).forEach(function (t) {
    var pg = pageEls[t.p];
    if (!pg) return;
    var d = document.createElement('div');
    d.className = 'clm-sd-tag';
    d.title = L.tag || '';
    place(d, t, pages[t.p]);
    pg.appendChild(d);
  });

  function place(el, f, sz) {
    el.style.left = (f.x / sz[0] * 100) + '%';
    el.style.top = (f.y / sz[1] * 100) + '%';
    el.style.width = (f.w / sz[0] * 100) + '%';
    el.style.height = (f.h / sz[1] * 100) + '%';
  }

  function scaleOf(f) { return pageEls[f.p].getBoundingClientRect().width / pages[f.p][0]; }

  function render(f) {
    if (!f.el) {
      var el = document.createElement('div');
      el.className = 'clm-sd-field';
      el.tabIndex = 0;
      el.setAttribute('role', 'button');
      var lab = document.createElement('span');
      var x = document.createElement('button');
      x.type = 'button';
      x.className = 'clm-sd-x';
      x.textContent = '\u00d7';
      x.setAttribute('aria-label', L.remove || 'Remove');
      x.addEventListener('pointerdown', function (e) { e.stopPropagation(); });
      x.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); remove(f); });
      var rz = document.createElement('div');
      rz.className = 'clm-sd-rz';
      el.appendChild(lab); el.appendChild(x); el.appendChild(rz);
      el.addEventListener('pointerdown', function (e) { startMove(e, f, e.target === rz ? 'resize' : 'move'); });
      el.addEventListener('keydown', function (e) { keys(e, f); });
      el.addEventListener('focus', function () { select(f); });
      f.el = el;
      f.label = lab;
      pageEls[f.p].appendChild(el);
    }
    f.el.style.setProperty('--sd', COLORS[(f.s - 1) % COLORS.length]);
    f.el.setAttribute('data-kind', f.k);
    f.el.setAttribute('data-signer', String(f.s));
    var text = fmt(L.field, { kind: (L.kinds && L.kinds[f.k]) || f.k, signer: signerLabel(f.s) });
    f.label.textContent = text;
    f.el.setAttribute('aria-label', text);
    place(f.el, f, pages[f.p]);
  }

  // More than a hairline shared (edges may touch).
  function overlaps(a, b) {
    return a !== b && a.p === b.p && Math.min(a.x + a.w, b.x + b.w) - Math.max(a.x, b.x) > 1
      && Math.min(a.y + a.h, b.y + b.h) - Math.max(a.y, b.y) > 1;
  }
  function markOverlaps() {
    var n = 0;
    fields.forEach(function (f) {
      var over = fields.some(function (g) { return overlaps(f, g); });
      if (over) n++;
      if (f.el) f.el.classList.toggle('over', over);
    });
    return n;
  }
  function changed() {
    dirty = true;
    save();
    var over = markOverlaps();
    if (stateEl) stateEl.textContent = (L.unsaved || '') + (over ? '. ' + (L.overlap || '') : '');
  }

  // A free place for a new field: the wanted spot, else the nearest free one above or below it, else beside it.
  function freeSpot(p, w, h, x, y) {
    var pw = pages[p][0], ph = pages[p][1], step = h + 8;
    var taken = fields.concat(design.tags || []);
    var xs = [x, clamp(x + w + 8, 0, pw - w), clamp(x - w - 8, 0, pw - w)];
    for (var c = 0; c < xs.length; c++) {
      for (var i = 0; i * step < ph; i++) {
        for (var d = 1; d >= -1; d -= 2) {
          var s = { p: p, x: xs[c], y: y + d * i * step, w: w, h: h };
          if (s.y < 0 || s.y > ph - h) continue;
          if (!taken.some(function (g) { return overlaps(s, g); })) return s;
        }
      }
    }
    return { x: x, y: y };
  }

  function save() {
    layoutIn.value = JSON.stringify(fields.map(function (f) {
      return { p: f.p, x: r2(f.x), y: r2(f.y), w: r2(f.w), h: r2(f.h), k: f.k, s: f.s };
    }));
    if (countEl) countEl.textContent = fmt(L.count, { n: fields.length });
  }

  function select(f) {
    if (selected && selected !== f && selected.el) selected.el.classList.remove('sel');
    selected = f;
    if (f && f.el) f.el.classList.add('sel');
  }

  function remove(f) {
    var i = fields.indexOf(f);
    if (i < 0) return;
    fields.splice(i, 1);
    if (f.el) f.el.remove();
    if (selected === f) selected = null;
    changed();
  }

  function add(kind, p, cx, cy, free) {
    if (fields.length >= MAX_FIELDS || !pages[p]) return null;
    var sz = SIZES[kind] || [170, 16], pw = pages[p][0], ph = pages[p][1];
    var w = Math.min(sz[0], pw), h = Math.min(sz[1], ph);
    var f = { p: p, k: kind, s: parseInt(signerSel ? signerSel.value : '1', 10) || 1, w: w, h: h,
              x: clamp(cx - w / 2, 0, pw - w), y: clamp(cy - h / 2, 0, ph - h) };
    if (free) {
      var at = freeSpot(p, w, h, f.x, f.y);
      f.x = at.x; f.y = at.y;
    }
    fields.push(f);
    render(f);
    select(f);
    changed();
    return f;
  }

  // Saved fields.
  (design.fields || []).forEach(function (f) {
    if (!pages[f.p]) return;
    var g = { p: f.p, x: f.x, y: f.y, w: f.w, h: f.h, k: f.k, s: f.s };
    fields.push(g);
    render(g);
  });
  save();
  relabel();
  if (markOverlaps() && stateEl) stateEl.textContent = L.overlap || '';

  // Moving and resizing a field (kept on its page).
  function startMove(e, f, mode) {
    if (e.button !== undefined && e.button !== 0) return;
    e.preventDefault();
    select(f);
    f.el.focus({ preventScroll: true });
    var k = scaleOf(f), sx = e.clientX, sy = e.clientY, o = { x: f.x, y: f.y, w: f.w, h: f.h }, moved = false;
    var pw = pages[f.p][0], ph = pages[f.p][1];
    try { f.el.setPointerCapture(e.pointerId); } catch (err) { /* older browsers */ }
    function mv(ev) {
      var dx = (ev.clientX - sx) / k, dy = (ev.clientY - sy) / k;
      if (!moved && Math.abs(dx) + Math.abs(dy) < 0.5) return;
      moved = true;
      if (mode === 'resize') {
        f.w = clamp(o.w + dx, MIN_W, pw - f.x);
        f.h = clamp(o.h + dy, MIN_H, Math.min(300, ph - f.y));
      } else {
        f.x = clamp(o.x + dx, 0, pw - f.w);
        f.y = clamp(o.y + dy, 0, ph - f.h);
      }
      place(f.el, f, pages[f.p]);
    }
    function up() {
      f.el.removeEventListener('pointermove', mv);
      f.el.removeEventListener('pointerup', up);
      f.el.removeEventListener('pointercancel', up);
      if (moved) changed();
    }
    f.el.addEventListener('pointermove', mv);
    f.el.addEventListener('pointerup', up);
    f.el.addEventListener('pointercancel', up);
  }

  function keys(e, f) {
    var step = e.shiftKey ? 10 : 1, pw = pages[f.p][0], ph = pages[f.p][1], hit = true;
    switch (e.key) {
      case 'ArrowLeft': f.x = clamp(f.x - step, 0, pw - f.w); break;
      case 'ArrowRight': f.x = clamp(f.x + step, 0, pw - f.w); break;
      case 'ArrowUp': f.y = clamp(f.y - step, 0, ph - f.h); break;
      case 'ArrowDown': f.y = clamp(f.y + step, 0, ph - f.h); break;
      case 'Delete': case 'Backspace': remove(f); e.preventDefault(); return;
      default: hit = false;
    }
    if (hit) { e.preventDefault(); place(f.el, f, pages[f.p]); changed(); }
  }

  // Dragging from the palette onto a page; a click (or Enter) adds the field
  // to the middle of the page in view, clear of the fields already there.
  var dragged = false;
  document.querySelectorAll('#sdPalette .clm-sd-tool').forEach(function (btn) {
    var kind = btn.getAttribute('data-kind');
    btn.addEventListener('pointerdown', function (e) {
      if (e.button !== undefined && e.button !== 0) return;
      var sx = e.clientX, sy = e.clientY, ghost = null;
      dragged = false;
      function mv(ev) {
        if (!ghost) {
          if (Math.abs(ev.clientX - sx) + Math.abs(ev.clientY - sy) < 5) return;
          ghost = document.createElement('div');
          ghost.className = 'clm-sd-ghost';
          ghost.textContent = fmt(L.field, { kind: (L.kinds && L.kinds[kind]) || kind, signer: signerLabel(parseInt(signerSel.value, 10) || 1) });
          document.body.appendChild(ghost);
        }
        ghost.style.left = (ev.clientX + 6) + 'px';
        ghost.style.top = (ev.clientY + 6) + 'px';
      }
      function up(ev) {
        document.removeEventListener('pointermove', mv);
        document.removeEventListener('pointerup', up);
        document.removeEventListener('pointercancel', up);
        if (!ghost) return;
        ghost.remove();
        dragged = true;
        if (ev.type !== 'pointerup') return;
        var at = document.elementFromPoint(ev.clientX, ev.clientY);
        var pg = at && at.closest ? at.closest('.clm-sd-page') : null;
        if (!pg || !host.contains(pg)) return;
        var p = parseInt(pg.getAttribute('data-page'), 10), r = pg.getBoundingClientRect(), k = r.width / pages[p][0];
        var f = add(kind, p, (ev.clientX - r.left) / k, (ev.clientY - r.top) / k);
        if (f && f.el) f.el.focus({ preventScroll: true });
      }
      document.addEventListener('pointermove', mv);
      document.addEventListener('pointerup', up);
      document.addEventListener('pointercancel', up);
    });
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      if (dragged) { dragged = false; return; }
      var hr = host.getBoundingClientRect(), best = 0, bestVis = -1;
      pageEls.forEach(function (pg, i) {
        var r = pg.getBoundingClientRect();
        var vis = Math.min(r.bottom, hr.bottom) - Math.max(r.top, hr.top);
        if (vis > bestVis) { bestVis = vis; best = i; }
      });
      var r = pageEls[best].getBoundingClientRect(), k = r.width / pages[best][0];
      var mid = (Math.max(r.top, hr.top) + Math.min(r.bottom, hr.bottom)) / 2;
      var f = add(kind, best, pages[best][0] / 2, clamp((mid - r.top) / k, 0, pages[best][1]), true);
      if (f && f.el) { f.el.focus({ preventScroll: true }); f.el.scrollIntoView({ block: 'nearest' }); }
    });
  });

  host.addEventListener('pointerdown', function (e) {
    if (!e.target.closest || !e.target.closest('.clm-sd-field')) select(null);
  });

  var clearBtn = document.getElementById('sdClear');
  if (clearBtn) clearBtn.addEventListener('click', function () {
    if (!fields.length) return;
    fields.slice().forEach(function (f) { if (f.el) f.el.remove(); });
    fields = [];
    selected = null;
    changed();
  });

  // One click: fields on the signature lines printed in the document. Places already used are left as they are.
  var linesBtn = document.getElementById('sdLines');
  if (linesBtn) linesBtn.addEventListener('click', function () {
    var first = null;
    (design.lines || []).forEach(function (f) {
      var g = { p: f.p, x: f.x, y: f.y, w: f.w, h: f.h, k: f.k, s: f.s };
      if (!pages[g.p] || fields.length >= MAX_FIELDS || fields.some(function (o) { return overlaps(o, g) && (o.k === g.k || o.k === 'signature'); })) return;
      fields.push(g);
      render(g);
      first = first || g;
    });
    if (!first) return;
    changed();
    first.el.scrollIntoView({ block: 'nearest' });
  });

  // Sending takes the places as they are on the page now, saved or not. DocuSign and Acrobat Sign put a signer with no
  // signature field at the foot of the last page, so that is asked first.
  if (sendForm) sendForm.addEventListener('submit', function (e) {
    var via = sendForm.querySelector('input[name="via"]:checked'), none = [];
    if (via && via.value !== 'builtin' && !(design.tags || []).some(function (t) { return t.k === 'signature'; })) {
      for (var n = 1; n <= 6; n++) if (rowOf(n).name && !fields.some(function (f) { return f.s === n && f.k === 'signature'; })) none.push(rowOf(n).name);
    }
    if (none.length && !confirm(fmt(L.nosign, { who: none.join(', ') }))) { e.preventDefault(); e.stopImmediatePropagation(); return; }
    save();
    document.getElementById('signLayout').value = layoutIn.value;
    dirty = false;
  }, true);

  form.addEventListener('submit', function (e) {
    save();
    if (markOverlaps() && !confirm(L.overlap_save || '')) { e.preventDefault(); return; }
    dirty = false;
  });
  window.addEventListener('beforeunload', function (e) {
    if (!dirty) return;
    e.preventDefault();
    e.returnValue = '';
  });
})();

// Send form: picking a signing authority for a row fills it from their account, sets it to our side and locks
// name and email (the server takes both from the account anyway). Clearing the pick unlocks the row.
(function () {
  'use strict';
  document.querySelectorAll('select.clm-sign-authority').forEach(function (sel) {
    var n = sel.id.replace('s_authority_', '');
    var get = function (k) { return document.getElementById('s_' + k + '_' + n); };
    sel.addEventListener('change', function () {
      var opt = sel.options[sel.selectedIndex];
      var on = !!sel.value;
      var name = get('name'), email = get('email'), title = get('title'), party = get('party');
      if (on) {
        if (name) name.value = opt.getAttribute('data-name') || '';
        if (email) email.value = opt.getAttribute('data-email') || '';
        if (title && !title.value) title.value = opt.getAttribute('data-title') || '';
        if (party) party.value = 'ours';
      }
      [name, email].forEach(function (el) { if (el) el.readOnly = on; });
    });
  });
})();

// Send form: the heading of each side, our signer's details in one click, further rows on request, and a reminder
// when nobody signs for our side.
(function () {
  'use strict';
  var form = document.getElementById('signForm'), add = document.getElementById('signAddRow'), me = document.getElementById('signUseMe'), warn = document.getElementById('signNoOurs');
  if (!form || !add || !me || !warn) return;
  var el = function (k, n) { return document.getElementById('s_' + k + '_' + n); };
  var more = Array.prototype.slice.call(form.querySelectorAll('.clm-sign-more'));
  // Saving the field positions loads the page again: the signers typed so far are kept for that one load.
  var KEY = 'clmSigners' + (new URL(form.action).searchParams.get('id') || ''), layout = document.getElementById('sdForm');
  var kept = function () { return Array.prototype.filter.call(form.elements, function (x) { return x.id && x.type !== 'hidden' && x.type !== 'submit' && x.type !== 'button'; }); };
  if (layout) layout.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;
    var d = {};
    kept().forEach(function (x) { d[x.id] = x.type === 'checkbox' || x.type === 'radio' ? x.checked : x.value; });
    try { sessionStorage.setItem(KEY, JSON.stringify(d)); } catch (err) { /* no storage: they are typed again */ }
  });
  try {
    var old = JSON.parse(sessionStorage.getItem(KEY) || 'null');
    sessionStorage.removeItem(KEY);
    if (old) kept().forEach(function (x) {
      if (!(x.id in old)) return;
      if (typeof old[x.id] === 'boolean') x.checked = old[x.id]; else x.value = old[x.id];
      if (x.className === 'clm-sign-authority' && x.value) x.dispatchEvent(new Event('change'));
    });
  } catch (err) { /* nothing kept */ }
  more.forEach(function (tr) { tr.hidden = !tr.querySelector('input[id^="s_name_"]').value; });
  function refresh() {
    var filled = 0, ours = 0;
    for (var n = 0; el('name', n); n++) {
      var side = el('party', n).value, h = el('side', n);
      if (h) h.firstElementChild.textContent = h.getAttribute('data-' + side);
      if (el('name', n).value.trim()) { filled++; if (side === 'ours') ours++; }
    }
    // One signer is needed, on any row.
    ['name', 'email'].forEach(function (k) { el(k, 0).required = !filled || !!el('name', 0).value.trim(); });
    warn.hidden = !filled || ours > 0;
    add.hidden = !more.some(function (tr) { return tr.hidden; });
  }
  add.addEventListener('click', function () {
    var tr = more.filter(function (r) { return r.hidden; })[0];
    if (tr) { tr.hidden = false; tr.querySelector('input').focus(); }
    refresh();
  });
  me.addEventListener('click', function () {
    var pick = el('authority', 1);
    if (pick && pick.value) { pick.value = ''; pick.dispatchEvent(new Event('change')); }
    ['name', 'email', 'title'].forEach(function (k) { el(k, 1).value = me.getAttribute('data-' + k) || ''; });
    el('party', 1).value = 'ours';
    el('name', 1).dispatchEvent(new Event('input', { bubbles: true }));
    el('party', 1).dispatchEvent(new Event('change', { bubbles: true }));
  });
  form.addEventListener('input', refresh);
  form.addEventListener('change', refresh);
  me.hidden = false;
  refresh();
  form.dispatchEvent(new Event('change', { bubbles: true })); // the designer's list shows the names again
})();
