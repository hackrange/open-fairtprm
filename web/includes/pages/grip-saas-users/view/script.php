<?php /*
   grip-saas-users.php: Page script. Included in place; runs in the page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
        // Justification: header checkbox selects every user on this page, and the
        // send button refuses to submit with nobody selected.
        document.addEventListener('change', function (e) {
            if (e.target.id !== 'justifyAll') return;
            document.querySelectorAll('.justify-box').forEach(function (b) { b.checked = e.target.checked; });
        });
        // Capture phase, so this runs before the shared data-confirm handler.
        document.addEventListener('click', function (e) {
            if (!e.target || e.target.id !== 'justifyBtn') return;
            if (!document.querySelector('.justify-box:checked')) {
                e.preventDefault();
                e.stopImmediatePropagation();
                alert(<?php echo json_encode(t('grip-saas-users.justify_none_selected')); ?>);
            }
        }, true);
        // Per-page selector - preserves all current query params (incl. ?id=).
        document.addEventListener('change', function (e) {
            var el = e.target.closest('[data-action="changePerPage"]');
            if (!el) return;
            var params = new URLSearchParams(window.location.search);
            params.set('per_page', el.value);
            params.delete('page');
            window.location.href = '?' + params.toString();
        });
    </script>
