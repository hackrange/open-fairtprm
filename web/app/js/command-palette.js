/* Command palette: press / or Ctrl+K to jump to any page this user can open.
   Entries come from the sidebar links the server already rendered for this user, plus
   server-built settings links for admins. Text only (no innerHTML), same-origin links only. */
(function () {
  'use strict';
  var dataEl = document.getElementById('cmdPaletteData');
  if (!dataEl || window.__cmdPalette) return;
  window.__cmdPalette = true;
  var cfg;
  try { cfg = JSON.parse(dataEl.textContent || '{}'); } catch (e) { return; }
  var S = cfg.strings || {};
  var RECENT_KEY = 'cmdp_recent', RECENT_MAX = 6, MAX_SHOWN = 40;

  function sameOrigin(href) {
    try { var u = new URL(href, location.href); return u.origin === location.origin && /^https?:$/.test(u.protocol) ? u : null; }
    catch (e) { return null; }
  }
  function clean(s) { return String(s || '').replace(/\s+/g, ' ').trim(); }

  var remoteItems = null, remoteState = '';
  function loadRemote() {
    if (!cfg.remote || remoteState) return;
    var u = sameOrigin(cfg.remote);
    if (!u) return;
    remoteState = 'loading';
    fetch(u.href, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(function (j) { remoteItems = Array.isArray(j.items) ? j.items : []; remoteState = 'done'; })
      .catch(function () { remoteItems = []; remoteState = 'done'; })
      .then(function () { if (back && !back.hidden) { items = collect(); render(); } });
  }

  function collect() {
    var seen = {}, out = [];
    function add(label, group, href, kind) {
      var u = sameOrigin(href);
      label = clean(label);
      if (!u || !label) return;
      var key = u.pathname + u.search + '|' + label;
      if (seen[key]) return;
      seen[key] = true;
      out.push({ label: label, group: clean(group), url: u.pathname.replace(/^\//, '') + u.search + u.hash, kind: kind || 'page' });
    }
    if (!cfg.remote) document.querySelectorAll('.sidebar a[href]').forEach(function (a) {
      if (a.classList.contains('sidebar-gear')) return;
      var c = a.cloneNode(true);
      c.querySelectorAll('.badge, .nav-badge, .count, [class*="badge"]').forEach(function (b) { b.remove(); });
      var sec = a.closest('.sidebar-section, .sidebar-module, .sb-group');
      var title = sec ? sec.querySelector('.sidebar-section-title, .module-label, .sb-group-head') : null;
      var group = title && !title.contains(a) ? title.textContent : '';
      add(c.textContent || a.getAttribute('title') || '', group, a.getAttribute('href'), 'page');
    });
    (cfg.extra || []).forEach(function (x) { add(x.label, x.group, x.url, x.kind); });
    (remoteItems || []).forEach(function (x) { add(x.label, x.group, x.url, x.kind === 'settings' ? 'settings' : 'page'); });
    return out;
  }

  var items = null, shown = [], active = 0, lastFocus = null;
  var back, box, input, list, empty;

  function build() {
    back = document.createElement('div');
    back.className = 'cmdp-backdrop';
    back.hidden = true;
    box = document.createElement('div');
    box.className = 'cmdp';
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
    box.setAttribute('aria-label', S.title || 'Go to');
    input = document.createElement('input');
    input.type = 'text';
    input.className = 'cmdp-input';
    input.id = 'cmdpInput';
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-expanded', 'true');
    input.setAttribute('aria-controls', 'cmdpList');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('autocomplete', 'off');
    input.setAttribute('spellcheck', 'false');
    input.placeholder = S.placeholder || '';
    list = document.createElement('ul');
    list.className = 'cmdp-list';
    list.id = 'cmdpList';
    list.setAttribute('role', 'listbox');
    empty = document.createElement('p');
    empty.className = 'cmdp-empty';
    empty.textContent = S.empty || '';
    empty.hidden = true;
    var hint = document.createElement('p');
    hint.className = 'cmdp-hint';
    hint.textContent = S.hint || '';
    box.appendChild(input); box.appendChild(list); box.appendChild(empty); box.appendChild(hint);
    back.appendChild(box);
    document.body.appendChild(back);
    back.addEventListener('mousedown', function (e) { if (e.target === back) close(); });
    input.addEventListener('input', function () { active = 0; render(); });
    input.addEventListener('keydown', onKey);
    list.addEventListener('mousemove', function (e) {
      var li = e.target.closest('li[data-i]');
      if (li && +li.dataset.i !== active) { active = +li.dataset.i; mark(); }
    });
    list.addEventListener('click', function (e) {
      var li = e.target.closest('li[data-i]');
      if (li) go(shown[+li.dataset.i], e.ctrlKey || e.metaKey);
    });
  }

  function recent() {
    var r = [];
    try { r = JSON.parse(localStorage.getItem(RECENT_KEY)) || []; } catch (e) {}
    // Only entries this user can still see now.
    var byUrl = {};
    items.forEach(function (x) { byUrl[x.url + '|' + x.label] = x; });
    return r.map(function (k) { return byUrl[k]; }).filter(Boolean);
  }
  function remember(x) {
    var k = x.url + '|' + x.label, r = [];
    try { r = JSON.parse(localStorage.getItem(RECENT_KEY)) || []; } catch (e) {}
    r = [k].concat(r.filter(function (y) { return y !== k; })).slice(0, RECENT_MAX);
    try { localStorage.setItem(RECENT_KEY, JSON.stringify(r)); } catch (e) {}
  }

  function score(x, terms) {
    var l = x.label.toLowerCase(), hay = l + ' ' + x.group.toLowerCase(), s = 0;
    for (var i = 0; i < terms.length; i++) {
      var t = terms[i], p = hay.indexOf(t);
      if (p < 0) return -1;
      if (l.indexOf(t) === 0) s += 30;
      else if (l.indexOf(' ' + t) >= 0) s += 20;
      else if (l.indexOf(t) >= 0) s += 10;
      else s += 2;
    }
    return s - l.length / 100;
  }

  function render() {
    var q = input.value.toLowerCase().trim();
    if (!q) {
      var r = recent();
      shown = r.length ? r : items.slice(0, MAX_SHOWN);
    } else {
      var terms = q.split(/\s+/);
      shown = items.map(function (x) { return [score(x, terms), x]; })
        .filter(function (p) { return p[0] >= 0; })
        .sort(function (a, b) { return b[0] - a[0]; })
        .slice(0, MAX_SHOWN).map(function (p) { return p[1]; });
    }
    while (list.firstChild) list.removeChild(list.firstChild);
    shown.forEach(function (x, i) {
      var li = document.createElement('li');
      li.id = 'cmdpOpt' + i;
      li.dataset.i = i;
      li.setAttribute('role', 'option');
      li.dataset.kind = x.kind;
      var a = document.createElement('span');
      a.className = 'cmdp-label';
      a.textContent = x.label;
      li.appendChild(a);
      if (x.group) {
        var g = document.createElement('span');
        g.className = 'cmdp-group';
        g.textContent = x.kind === 'settings' ? (S.settings ? S.settings + ' \u00b7 ' : '') + x.group : x.group;
        li.appendChild(g);
      }
      list.appendChild(li);
    });
    empty.textContent = remoteState === 'loading' ? (S.loading || '') : (S.empty || '');
    empty.hidden = shown.length > 0;
    if (active >= shown.length) active = 0;
    mark();
  }
  function mark() {
    Array.prototype.forEach.call(list.children, function (li, i) {
      li.setAttribute('aria-selected', i === active ? 'true' : 'false');
      if (i === active) li.scrollIntoView({ block: 'nearest' });
    });
    if (shown.length) input.setAttribute('aria-activedescendant', 'cmdpOpt' + active);
    else input.removeAttribute('aria-activedescendant');
  }

  function onKey(e) {
    if (e.key === 'ArrowDown') { e.preventDefault(); if (shown.length) { active = (active + 1) % shown.length; mark(); } }
    else if (e.key === 'ArrowUp') { e.preventDefault(); if (shown.length) { active = (active - 1 + shown.length) % shown.length; mark(); } }
    else if (e.key === 'Enter') { e.preventDefault(); if (shown[active]) go(shown[active], e.ctrlKey || e.metaKey); }
    else if (e.key === 'Escape') { e.preventDefault(); close(); }
    else if (e.key === 'Tab') { e.preventDefault(); }
  }

  function go(x, newTab) {
    var u = sameOrigin(x.url);
    if (!u) return;
    remember(x);
    if (newTab) { window.open(u.href, '_blank', 'noopener'); return; }
    location.assign(u.href);
  }

  function open() {
    if (!back) build();
    if (!back.hidden) return;
    loadRemote();
    items = collect();
    lastFocus = document.activeElement;
    back.hidden = false;
    document.documentElement.classList.add('cmdp-open');
    input.value = '';
    active = 0;
    render();
    input.focus();
  }
  function close() {
    if (!back || back.hidden) return;
    back.hidden = true;
    document.documentElement.classList.remove('cmdp-open');
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }

  function typing(el) {
    if (!el) return false;
    var t = el.tagName;
    return t === 'INPUT' || t === 'TEXTAREA' || t === 'SELECT' || el.isContentEditable;
  }
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && !e.altKey && !e.shiftKey && (e.key === 'k' || e.key === 'K')) {
      e.preventDefault();
      if (back && !back.hidden) close(); else open();
      return;
    }
    if (e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey && !typing(e.target) && !(back && !back.hidden)) {
      e.preventDefault();
      open();
    }
  });
  document.querySelectorAll('[data-cmdp-open]').forEach(function (b) {
    b.addEventListener('click', function (e) { e.preventDefault(); open(); });
  });
})();
