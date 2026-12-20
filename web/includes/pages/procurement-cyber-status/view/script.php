<?php /*
   procurement-cyber-status.php: Page script: vendor selection bar and the procurement update modal. Included in
   place; runs in the page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
    // Provide Procurement with Update — multi-select + modal (reuses api/procurement-update-save.php)
    (function() {
        var csrf = <?php echo json_encode($csrfToken); ?>;
        var reloadOnClose = false;
        var pBar = document.getElementById('procUpdateBar');
        var pModal = document.getElementById('procUpdateModal');
        var reviewBoxes = document.querySelectorAll('.review-checkbox');
        var selectAllReview = document.getElementById('selectAllReview');

        if (pBar && reviewBoxes.length) {
            var pCount = document.getElementById('procSelectedCount');
            function pUpdateBar() {
                var checked = document.querySelectorAll('.review-checkbox:checked');
                pCount.textContent = checked.length;
                pBar.style.display = checked.length > 0 ? 'flex' : 'none';
                if (selectAllReview) {
                    selectAllReview.checked = checked.length > 0 && checked.length === reviewBoxes.length;
                    selectAllReview.indeterminate = checked.length > 0 && checked.length < reviewBoxes.length;
                }
            }
            if (selectAllReview) selectAllReview.addEventListener('change', function() { reviewBoxes.forEach(function(cb) { cb.checked = selectAllReview.checked; }); pUpdateBar(); });
            reviewBoxes.forEach(function(cb) { cb.addEventListener('change', pUpdateBar); });
            var pClear = document.getElementById('procClearSelection');
            if (pClear) pClear.addEventListener('click', function() { reviewBoxes.forEach(function(cb) { cb.checked = false; }); pUpdateBar(); });

            var openBtn = document.getElementById('procProvideUpdateBtn');
            if (openBtn && pModal) {
                openBtn.addEventListener('click', function() {
                    var checked = document.querySelectorAll('.review-checkbox:checked');
                    if (!checked.length) return;
                    var names = Array.prototype.map.call(checked, function(cb) { return cb.getAttribute('data-vendor'); });
                    document.getElementById('procModalCount').textContent = checked.length;
                    document.getElementById('procModalVendors').textContent = names.join(', ');
                    document.getElementById('procUpdateText').value = '';
                    document.getElementById('procNewStatus').value = '';
                    document.getElementById('procModalMsg').textContent = '';
                    pModal.style.display = 'flex';
                });
            }
        }
        if (pModal) {
            // Modal stays open until the user explicitly closes it (no backdrop / Escape close).
            function closeProc() { pModal.style.display = 'none'; if (reloadOnClose) window.location.reload(); }
            var pmClose = document.getElementById('procModalClose');
            var pmCancel = document.getElementById('procModalCancel');
            if (pmClose) pmClose.addEventListener('click', closeProc);
            if (pmCancel) pmCancel.addEventListener('click', closeProc);
            var pmSubmit = document.getElementById('procModalSubmit');
            if (pmSubmit) pmSubmit.addEventListener('click', function() {
                var text = document.getElementById('procUpdateText').value.trim();
                var msg = document.getElementById('procModalMsg');
                if (!text) { msg.style.color = '#dc2626'; msg.textContent = <?php echo json_encode(t('procurement-cyber-status.js_enter_update')); ?>; return; }
                var checked = document.querySelectorAll('.review-checkbox:checked');
                var ids = Array.prototype.map.call(checked, function(cb) { return parseInt(cb.value, 10); });
                if (!ids.length) { msg.style.color = '#dc2626'; msg.textContent = <?php echo json_encode(t('procurement-cyber-status.js_no_vendors_selected')); ?>; return; }
                pmSubmit.disabled = true;
                msg.style.color = '#6b7280'; msg.textContent = <?php echo json_encode(t('procurement-cyber-status.js_saving')); ?>;
                fetch('api/procurement-update-save.php', {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ csrf_token: csrf, vendor_ids: ids, update_text: text, new_status: document.getElementById('procNewStatus').value })
                }).then(function(r) { return r.json(); }).then(function(resp) {
                    pmSubmit.disabled = false;
                    if (resp.csrf_token) csrf = resp.csrf_token;
                    if (!resp.success) { msg.style.color = '#dc2626'; msg.textContent = resp.error || <?php echo json_encode(t('procurement-cyber-status.js_failed_save')); ?>; return; }
                    reloadOnClose = true;
                    msg.style.color = '#166534';
                    msg.textContent = <?php echo json_encode(t('procurement-cyber-status.js_saved_prefix')); ?> + (resp.updated || ids.length) + <?php echo json_encode(t('procurement-cyber-status.js_saved_suffix')); ?>;
                }).catch(function() { pmSubmit.disabled = false; msg.style.color = '#dc2626'; msg.textContent = <?php echo json_encode(t('procurement-cyber-status.js_network_error')); ?>; });
            });
        }
    })();
    </script>
