// Sortable tables: <table data-sortable>, a <button> in each sortable <th data-sort="text|num">, and data-v on a cell
// whose shown text is not what it sorts by. First click: text from A, numbers from the highest; again: the other way.
// Cells without a value ("" or -) always stay at the end. Listeners only (CSP: no inline script).
(function () {
  'use strict';
  Array.prototype.forEach.call(document.querySelectorAll('table[data-sortable]'), function (table) {
    var body = table.tBodies[0], heads = Array.prototype.slice.call(table.tHead.rows[0].cells);
    var start = Array.prototype.slice.call(body.rows);
    var value = function (row, i, num) {
      var c = row.cells[i], v = c.hasAttribute('data-v') ? c.getAttribute('data-v') : c.textContent.trim();
      if (v === '' || v === '-') return null;
      return num ? parseFloat(v) : v;
    };
    heads.forEach(function (th, i) {
      var button = th.querySelector('button'), kind = th.getAttribute('data-sort');
      if (!button || !kind) return;
      var num = kind === 'num';
      button.addEventListener('click', function () {
        var now = th.getAttribute('aria-sort'), dir = now === null || now === 'none' ? (num ? 'descending' : 'ascending') : (now === 'ascending' ? 'descending' : 'ascending');
        heads.forEach(function (h) { if (h.hasAttribute('data-sort')) h.setAttribute('aria-sort', h === th ? dir : 'none'); });
        var sign = dir === 'ascending' ? 1 : -1;
        // From the first order each time, so equal rows keep it.
        start.map(function (r) { return { r: r, v: value(r, i, num) }; }).sort(function (a, b) {
          if (a.v === null || b.v === null) return (a.v === null) - (b.v === null);
          return sign * (num ? a.v - b.v : a.v.localeCompare(b.v, undefined, { sensitivity: 'base', numeric: true }));
        }).forEach(function (x) { body.appendChild(x.r); });
      });
    });
  });
})();
