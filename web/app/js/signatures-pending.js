// Pending Signatures (signatures-pending.php): opening the document enables the Sign button (the server still
// checks that the document was viewed). Listeners only (CSP: no inline script).
(function () {
  'use strict';
  var open = document.getElementById('saOpenDoc');
  var btn = document.getElementById('saSignBtn');
  var state = document.getElementById('saDocState');
  if (!open || !btn) return;
  open.addEventListener('click', function () {
    btn.disabled = false;
    if (state && state.getAttribute('data-viewed') !== '1') {
      state.setAttribute('data-viewed', '1');
      state.textContent = state.getAttribute('data-viewed-text') || state.textContent;
    }
  });
})();
