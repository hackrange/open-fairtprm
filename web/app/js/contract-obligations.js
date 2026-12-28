/* Obligations card: show only the fields that belong to the chosen kind (a date, a repeating date, an event). */
(function () {
    'use strict';
    document.querySelectorAll('[data-obligation-form]').forEach(function (form) {
        var kind = form.querySelector('[data-ob-kind]');
        if (!kind) return;
        function show() {
            form.querySelectorAll('[data-ob-for]').forEach(function (box) {
                var on = box.getAttribute('data-ob-for').split(' ').indexOf(kind.value) !== -1;
                box.hidden = !on;
                // A hidden field is not sent, and never blocks the form.
                box.querySelectorAll('input, select').forEach(function (f) { f.disabled = !on; });
            });
            var first = form.querySelector('input[name="first_due"]');
            if (first) first.required = kind.value !== 'event';
        }
        kind.addEventListener('change', show);
        show();
    });
}());
