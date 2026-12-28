// Legal > Search by term: only the fields that the chosen term needs are shown. The server checks everything again.
(function () {
    'use strict';
    var term = document.getElementById('tsTerm'), op = document.getElementById('tsOp');
    if (!term || !op) return;
    var show = function (id, on) { document.getElementById(id).hidden = !on; };
    var update = function () {
        var kind = term.options[term.selectedIndex].getAttribute('data-kind') || '', text = kind === 'text', any = op.value === 'any';
        show('tsOpBox', !text);
        show('tsValueBox', text || !any);
        show('tsCurBox', kind === 'money' && !any);
        document.querySelectorAll('#tsForm [data-unit]').forEach(function (u) { u.hidden = u.getAttribute('data-unit') !== kind; });
    };
    // A figure typed for one term means nothing for a term of another kind.
    var last = term.value;
    term.addEventListener('change', function () { if (last) document.getElementById('tsValue').value = ''; last = term.value; update(); });
    op.addEventListener('change', update);
    update();
}());
