// Import executed contracts (legal-contract-import.php) and Admin > Departed users: a "select all" box checks or clears every box of its list.
// The boxes may sit outside their form (form="..." attribute), so they are found through form.elements.
// Listeners only (CSP: no inline script).
(function () {
  'use strict';
  var boxesOf = function (all) {
    var form = all.form, name = all.getAttribute('data-select-all');
    if (!form || !name) return [];
    return Array.prototype.filter.call(form.elements, function (b) { return b.type === 'checkbox' && b.name === name; });
  };
  var alls = Array.prototype.slice.call(document.querySelectorAll('input[data-select-all]'));
  alls.forEach(function (all) {
    all.addEventListener('change', function () {
      boxesOf(all).forEach(function (b) { if (!b.disabled) b.checked = all.checked; });
    });
  });
  document.addEventListener('change', function (e) {
    var t = e.target;
    if (!t || t.type !== 'checkbox' || t.hasAttribute('data-select-all')) return;
    alls.forEach(function (all) {
      if (all.form !== t.form || all.getAttribute('data-select-all') !== t.name) return;
      var list = boxesOf(all);
      all.checked = list.length > 0 && list.every(function (b) { return b.checked || b.disabled; });
    });
  });
})();
