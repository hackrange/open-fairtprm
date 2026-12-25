<?php /*
   fair-scenarios.php: Form behavior: only the fields of the chosen way are shown and sent; rows can be added.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
    (function () {
        var form = document.getElementById('fsForm'), next = 1000;
        function set(box, on) {
            box.hidden = !on;
            box.querySelectorAll('input, select, textarea').forEach(function (f) { f.disabled = !on; });
        }
        function show() {
            var route = (form.querySelector('input[name=route]:checked') || {}).value, kind = (form.querySelector('input[name=rate_kind]:checked') || {}).value;
            var known = route === 'direct' || route === 'opportunity';
            form.querySelectorAll('.fs-known').forEach(function (b) {
                set(b, known && !(b.classList.contains('fs-plain') && kind !== 'plain') && !(b.classList.contains('fs-evidence') && kind !== 'evidence') && !(b.classList.contains('fs-tries') && route !== 'opportunity'));
            });
            form.querySelectorAll('.fs-line').forEach(function (row) {
                var k = row.querySelector('.fs-kind').value;
                row.querySelectorAll('.fs-for').forEach(function (b) { set(b, b.dataset.kind === k); });
            });
        }
        form.addEventListener('change', show);
        form.addEventListener('click', function (e) {
            var add = e.target.closest('[data-fs-add]');
            if (!add) return;
            var list = document.getElementById(add.dataset.fsAdd), row = document.getElementById(add.dataset.fsAdd + 'Row').content.cloneNode(true);
            row.querySelectorAll('[name]').forEach(function (f) { f.name = f.name.replace('__I__', String(next)); });
            next++;
            list.appendChild(row);
            show();
            list.lastElementChild.querySelector('input, select').focus();
        });
        show();
    })();
    </script>
