// Dark mode, in the browser.
// Loaded only on pages shown in dark mode (or "match system"); see
// themeModeFilter() in init.php. Two jobs:
//  1. Colors written straight into an element's style attribute (by the
//     server or by scripts) are mapped to their dark counterparts, using the
//     same formula as the generated stylesheets in app/css/dark/. Elements
//     are mapped as the page parses, before they are painted.
//  2. Chart.js text and grid lines get light ink.
// Only colors are read and written; nothing from the page is executed.
(function () {
  'use strict';
  var root = document.documentElement;
  var mode = root.getAttribute('data-theme-mode');
  var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
  function isDark() { return mode === 'dark' || (mode === 'system' && !!mq && mq.matches); }
  window.fairThemeIsDark = isDark;
  if (mode !== 'dark' && mode !== 'system') return;

  // ---- Chart.js ----
  var chartLib = null;
  function ink(C, dark) {
    try {
      C.defaults.color = dark ? '#c3c8d0' : '#666666';
      C.defaults.borderColor = dark ? 'rgba(255, 255, 255, 0.12)' : 'rgba(0, 0, 0, 0.1)';
      var r = C.defaults.scales && C.defaults.scales.radialLinear;
      if (r && r.ticks) r.ticks.backdropColor = dark ? 'rgba(0, 0, 0, 0)' : 'rgba(255, 255, 255, 0.75)';
    } catch (e) { /* not Chart.js */ }
  }
  function tune(C) { chartLib = C; ink(C, isDark()); }
  if (window.Chart) tune(window.Chart);
  else {
    var lib;
    try {
      Object.defineProperty(window, 'Chart', {
        configurable: true, enumerable: true,
        get: function () { return lib; },
        set: function (v) { lib = v; tune(v); }
      });
    } catch (e) { /* leave Chart.js defaults */ }
  }

  // ---- Color mapping (same formula as the stylesheet generator) ----
  function lin(c) { c /= 255; return c <= 0.04045 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4); }
  function unlin(c) {
    c = c <= 0.0031308 ? 12.92 * c : 1.055 * Math.pow(c, 1 / 2.4) - 0.055;
    return Math.max(0, Math.min(255, Math.round(c * 255)));
  }
  function cbrt(x) { return x < 0 ? -Math.pow(-x, 1 / 3) : Math.pow(x, 1 / 3); }
  function toOklch(r, g, b) {
    r = lin(r); g = lin(g); b = lin(b);
    var l = cbrt(0.4122214708 * r + 0.5363325363 * g + 0.0514459929 * b);
    var m = cbrt(0.2119034982 * r + 0.6806995451 * g + 0.1073969566 * b);
    var s = cbrt(0.0883024619 * r + 0.2817188376 * g + 0.6299787005 * b);
    var L = 0.2104542553 * l + 0.7936177850 * m - 0.0040720468 * s;
    var A = 1.9779984951 * l - 2.4285922050 * m + 0.4505937099 * s;
    var B = 0.0259040371 * l + 0.7827717662 * m - 0.8086757660 * s;
    return [L, Math.sqrt(A * A + B * B), Math.atan2(B, A)];
  }
  function fromOklch(L, C, h) {
    var A = C * Math.cos(h), B = C * Math.sin(h);
    var l = Math.pow(L + 0.3963377774 * A + 0.2158037573 * B, 3);
    var m = Math.pow(L - 0.1055613458 * A - 0.0638541728 * B, 3);
    var s = Math.pow(L - 0.0894841775 * A - 1.2914855480 * B, 3);
    return [unlin(4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s),
            unlin(-1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s),
            unlin(-0.0041960863 * l - 0.7034186147 * m + 1.7076147010 * s)];
  }
  function mapRgba(r, g, b, a, role) {
    var o = toOklch(r, g, b), L = o[0], C = o[1], h = o[2], L2, C2;
    if (a < 0.999) {
      if (role === 'bg' && L < 0.35 && a <= 0.3) return [255, 255, 255, a];
      if (role === 'bg' && L >= 0.8 && a <= 0.35) return [r, g, b, a];
      if ((role === 'text' || role === 'border') && L < 0.35 && a <= 0.3) return [255, 255, 255, Math.max(a, 0.12)];
    }
    var colorful = C >= 0.06;
    if (role === 'bg') {
      if (L >= 0.8 || (!colorful && L >= 0.6)) { L2 = 0.2 + (1 - L) * 0.6; C2 = Math.min(C * 0.55, 0.05); } else return null;
    } else if (role === 'text') {
      if (L <= 0.62) { L2 = colorful ? Math.max(0.72, Math.min(0.86, 1.25 - L)) : 0.93 - L * 0.42; C2 = colorful ? C : C * 0.6; } else return null;
    } else {
      if (L >= 0.6 && !(colorful && L < 0.8)) { L2 = 0.3 + (1 - L) * 0.5; C2 = Math.min(C * 0.6, 0.04); } else return null;
    }
    var n = fromOklch(L2, C2, h);
    return [n[0], n[1], n[2], a];
  }
  var cache = {}, cacheSize = 0;
  var RGB = /rgba?\(\s*(\d+(?:\.\d+)?)[,\s]+(\d+(?:\.\d+)?)[,\s]+(\d+(?:\.\d+)?)(?:[,\s\/]+(\d*\.?\d+))?\s*\)/g;
  // Values as the browser normalizes them (rgb()/rgba()), so hex, names and
  // other spellings all arrive in one form.
  function mapValue(v, role) {
    if (!v || v.indexOf('rgb') === -1) return null;
    var key = role + '|' + v;
    if (key in cache) return cache[key];
    if (++cacheSize > 2000) { cache = {}; cacheSize = 0; }
    var changed = false;
    var out = v.replace(RGB, function (all, r, g, b, a) {
      var c = mapRgba(+r, +g, +b, a === undefined ? 1 : +a, role);
      if (!c) return all;
      changed = true;
      return c[3] >= 0.999 ? 'rgb(' + c[0] + ', ' + c[1] + ', ' + c[2] + ')' : 'rgba(' + c[0] + ', ' + c[1] + ', ' + c[2] + ', ' + (+c[3].toFixed(3)) + ')';
    });
    return (cache[key] = changed ? out : null);
  }
  var PROPS = [
    ['background-color', 'bg'], ['background-image', 'bg'], ['color', 'text'],
    ['border-top-color', 'border'], ['border-right-color', 'border'], ['border-bottom-color', 'border'],
    ['border-left-color', 'border'], ['outline-color', 'border'], ['fill', 'text'], ['stroke', 'text']
  ];
  var done = new WeakMap();   // element -> the style text we left it with
  var orig = new WeakMap();   // element -> its own style text before mapping
  function fix(el) {
    if (!el || el.nodeType !== 1 || !el.hasAttribute('style')) return;
    var st = el.getAttribute('style');
    if (done.get(el) === st) return;
    if (el.closest && el.closest('.keep-colors, .appearance-swatch')) { done.set(el, st); return; }
    var s = el.style, changed = false;
    for (var i = 0; i < PROPS.length; i++) {
      var p = PROPS[i][0], v = s.getPropertyValue(p);
      if (!v) continue;
      var nv = mapValue(v, PROPS[i][1]);
      if (nv) { s.setProperty(p, nv, s.getPropertyPriority(p)); changed = true; }
    }
    if (changed) orig.set(el, st); else orig.delete(el);
    done.set(el, el.getAttribute('style'));
  }
  function fixTree(n) {
    if (!n || n.nodeType !== 1) return;
    fix(n);
    var all = n.querySelectorAll ? n.querySelectorAll('[style]') : [];
    for (var i = 0; i < all.length; i++) fix(all[i]);
  }
  var obs = new MutationObserver(function (list) {
    for (var i = 0; i < list.length; i++) {
      var m = list[i];
      if (m.type === 'attributes') fix(m.target);
      else for (var j = 0; j < m.addedNodes.length; j++) fixTree(m.addedNodes[j]);
    }
  });
  var OBS = { childList: true, subtree: true, attributes: true, attributeFilter: ['style'] };
  function redraw() {
    if (!chartLib || !chartLib.instances) return;
    var list = chartLib.instances;
    for (var k in list) { if (Object.prototype.hasOwnProperty.call(list, k)) { try { list[k].update('none'); } catch (e) { /* ignore */ } } }
  }
  var showing = false;
  // Dark: map inline colors and keep mapping new ones; light ink on charts.
  function showDark() {
    if (showing) return;
    showing = true;
    fixTree(root);
    obs.observe(root, OBS);
    if (chartLib) { ink(chartLib, true); redraw(); }
  }
  // Light (printing, or the device switched to light under Match system):
  // put every mapped element's own style back; dark ink off the charts.
  function showLight() {
    if (!showing) return;
    showing = false;
    obs.disconnect();
    var all = document.querySelectorAll('[style]');
    for (var i = 0; i < all.length; i++) {
      var el = all[i], o = orig.get(el);
      if (o === undefined) continue;
      el.setAttribute('style', o);
      orig.delete(el); done.delete(el);
    }
    if (chartLib) { ink(chartLib, false); redraw(); }
  }
  if (isDark()) showDark();
  // Printing stays light (the dark sheets are screen-only).
  window.addEventListener('beforeprint', showLight);
  window.addEventListener('afterprint', function () { if (isDark()) showDark(); });
  // Match system: follow the device without reloading the page.
  if (mode === 'system' && mq) {
    var follow = function () { if (isDark()) showDark(); else showLight(); };
    if (mq.addEventListener) mq.addEventListener('change', follow);
    else if (mq.addListener) mq.addListener(follow);
  }
})();
