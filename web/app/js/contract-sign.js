// Signing page (contract-sign.php): the typed-signature preview and the
// signing pad. Listeners only (CSP: no inline script). Without JavaScript
// the typed signature still works; drawing needs it.
(function () {
  'use strict';
  var form = document.getElementById('signForm');
  if (!form) return;
  var name = document.getElementById('typed_name');
  var preview = document.getElementById('sigPreview');
  var pad = document.getElementById('sigPad');
  var drawn = document.getElementById('sig_drawn');
  var empty = document.getElementById('sigPadEmpty');
  var fallback = preview ? preview.textContent : '';

  if (name && preview) {
    var show = function () { preview.textContent = name.value.trim() || fallback; };
    name.addEventListener('input', show);
    show();
  }

  if (!pad || !pad.getContext) return;
  var ctx = pad.getContext('2d');
  var inked = false, down = false, last = null;

  // Draw at the device's resolution so the signature is sharp.
  function size() {
    var r = pad.getBoundingClientRect();
    if (!r.width) return;
    var ratio = Math.max(1, Math.min(3, window.devicePixelRatio || 1));
    var keep = inked ? pad.toDataURL('image/png') : null;
    pad.width = Math.round(r.width * ratio);
    pad.height = Math.round(r.height * ratio);
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    ctx.lineCap = 'round'; ctx.lineJoin = 'round';
    ctx.strokeStyle = '#142878'; ctx.lineWidth = 2.4;
    if (keep) { var im = new Image(); im.onload = function () { ctx.drawImage(im, 0, 0, r.width, r.height); }; im.src = keep; }
  }
  function at(e) { var r = pad.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; }
  pad.addEventListener('pointerdown', function (e) {
    e.preventDefault(); down = true; last = at(e);
    if (pad.setPointerCapture) pad.setPointerCapture(e.pointerId);
    ctx.beginPath(); ctx.arc(last.x, last.y, 1.1, 0, Math.PI * 2); ctx.fillStyle = '#142878'; ctx.fill();
  });
  pad.addEventListener('pointermove', function (e) {
    if (!down) return;
    e.preventDefault();
    var p = at(e);
    ctx.beginPath(); ctx.moveTo(last.x, last.y);
    ctx.quadraticCurveTo(last.x, last.y, (last.x + p.x) / 2, (last.y + p.y) / 2);
    ctx.lineTo(p.x, p.y); ctx.stroke();
    if (Math.abs(p.x - last.x) + Math.abs(p.y - last.y) > 0) inked = true;
    last = p;
    if (empty) empty.hidden = true;
  });
  ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (t) { pad.addEventListener(t, function () { down = false; }); });
  var clear = document.getElementById('sigClear');
  if (clear) clear.addEventListener('click', function () { ctx.clearRect(0, 0, pad.width, pad.height); inked = false; if (drawn) drawn.value = ''; });

  var drawnRadio = document.getElementById('k_drawn');
  if (drawnRadio) drawnRadio.addEventListener('change', function () { setTimeout(size, 0); });
  window.addEventListener('resize', function () { if (drawnRadio && drawnRadio.checked) size(); });

  form.addEventListener('submit', function (e) {
    if (!drawnRadio || !drawnRadio.checked) { if (drawn) drawn.value = ''; return; }
    if (!inked) { e.preventDefault(); if (empty) empty.hidden = false; pad.focus(); return; }
    drawn.value = pad.toDataURL('image/png');
  });
})();
