<?php /*
   vendor-onboarding-list.php: Page script: selection, bulk delete, notes viewer, procurement update. Included in
   place; runs in the page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
    (function() {
        var search = document.getElementById('casesSearch');
        var table = document.getElementById('casesTable');
        if (!search || !table) return;
        search.addEventListener('input', function() {
            var q = this.value.toLowerCase().trim();
            var rows = table.querySelectorAll('tbody tr');
            rows.forEach(function(row) {
                row.style.display = !q || row.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
            });
        });
    })();
    document.addEventListener('change', function(e) {
        var el = e.target.closest('[data-action="changePerPage"]');
        if (!el) return;
        var params = new URLSearchParams(window.location.search);
        params.set('per_page', el.value);
        params.delete('page');
        window.location.href = '?' + params.toString();
    });

    // Mass delete drafts - checkbox management
    (function() {
        var selectAll = document.getElementById('selectAllDrafts');
        var checkboxes = document.querySelectorAll('.draft-checkbox');
        var bar = document.getElementById('massDeleteBar');
        var countEl = document.getElementById('selectedCount');
        var form = document.getElementById('massDeleteForm');
        var idsInput = document.getElementById('massDeleteIds');
        var clearBtn = document.getElementById('clearSelection');

        if (!checkboxes.length || !bar) return;

        function updateBar() {
            var checked = document.querySelectorAll('.draft-checkbox:checked');
            var count = checked.length;
            countEl.textContent = count;
            bar.style.display = count > 0 ? '' : 'none';
            // Update select-all state
            if (selectAll) {
                selectAll.checked = count > 0 && count === checkboxes.length;
                selectAll.indeterminate = count > 0 && count < checkboxes.length;
            }
        }

        // Select all toggle
        if (selectAll) {
            selectAll.addEventListener('change', function() {
                checkboxes.forEach(function(cb) { cb.checked = selectAll.checked; });
                updateBar();
            });
        }

        // Individual checkbox changes
        checkboxes.forEach(function(cb) {
            cb.addEventListener('change', updateBar);
        });

        // Clear selection
        if (clearBtn) {
            clearBtn.addEventListener('click', function() {
                checkboxes.forEach(function(cb) { cb.checked = false; });
                updateBar();
            });
        }

        // Form submit - collect IDs and confirm
        if (form) {
            form.addEventListener('submit', function(e) {
                var checked = document.querySelectorAll('.draft-checkbox:checked');
                if (checked.length === 0) { e.preventDefault(); return; }
                var ids = Array.prototype.map.call(checked, function(cb) { return cb.value; });
                idsInput.value = ids.join(',');
                if (!confirm(<?php echo json_encode(t('vendor-onboarding-list.js_mass_delete_confirm_prefix')); ?> + checked.length + <?php echo json_encode(t('vendor-onboarding-list.js_mass_delete_confirm_suffix')); ?>)) {
                    e.preventDefault();
                }
            });
        }
    })();

    // ---- Procurement: read-only Status Notes viewer + Provide-Update modal ----
    (function() {
        var csrf = <?php echo json_encode($csrfToken); ?>;
        var reloadOnClose = false;

        function escapeHtml(s) {
            return String(s == null ? '' : s).replace(/[&<>"']/g, function(c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }

        // Read-only Status Notes viewer (pill is visible to any role that can see the vendor)
        var notesModal = document.getElementById('notesViewModal');
        function closeNotes() { if (notesModal) notesModal.style.display = 'none'; }
        if (notesModal) {
            var nClose = document.getElementById('notesModalClose');
            var nCancel = document.getElementById('notesModalCancel');
            if (nClose) nClose.addEventListener('click', closeNotes);
            if (nCancel) nCancel.addEventListener('click', closeNotes);
        }
        document.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-action="viewNotes"]');
            if (!btn || !notesModal) return;
            var rid = btn.getAttribute('data-request-id');
            document.getElementById('notesVendorName').textContent = btn.getAttribute('data-vendor') || '';
            var body = document.getElementById('notesModalBody');
            body.innerHTML = '<p style="color:#6b7280;font-size:13px;">' + <?php echo json_encode(t('vendor-onboarding-list.loading')); ?> + '</p>';
            notesModal.style.display = 'flex';
            fetch('api/procurement-notes-list.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ csrf_token: csrf, request_id: rid })
            }).then(function(r) { return r.json(); }).then(function(resp) {
                if (resp.csrf_token) csrf = resp.csrf_token;
                if (!resp.success) { body.innerHTML = '<p style="color:#dc2626;font-size:13px;">' + escapeHtml(resp.error || <?php echo json_encode(t('vendor-onboarding-list.unable_to_load_notes')); ?>) + '</p>'; return; }
                if (!resp.notes || !resp.notes.length) { body.innerHTML = '<p style="color:#6b7280;font-size:13px;">' + <?php echo json_encode(t('vendor-onboarding-list.no_notes_yet')); ?> + '</p>'; return; }
                var html = '';
                resp.notes.forEach(function(n) {
                    html += '<div style="border:1px solid #e5e7eb;border-radius:6px;padding:10px 12px;margin-bottom:10px;">'
                        + '<div style="font-size:12px;color:#6b7280;margin-bottom:4px;">' + escapeHtml(n.date) + ' &middot; ' + escapeHtml(n.author)
                        + (n.status ? ' &middot; <span style="color:#3730a3;">' + escapeHtml(n.status) + '</span>' : '') + '</div>'
                        + '<div style="font-size:13px;color:#374151;white-space:pre-wrap;">' + escapeHtml(n.text) + '</div></div>';
                });
                body.innerHTML = html;
            }).catch(function() { body.innerHTML = '<p style="color:#dc2626;font-size:13px;">' + <?php echo json_encode(t('vendor-onboarding-list.network_error')); ?> + '</p>'; });
        });

        // Provide Procurement with Update (cyber_tprm / admin; Review pill only)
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
                if (!text) { msg.style.color = '#dc2626'; msg.textContent = <?php echo json_encode(t('vendor-onboarding-list.please_enter_update')); ?>; return; }
                var checked = document.querySelectorAll('.review-checkbox:checked');
                var ids = Array.prototype.map.call(checked, function(cb) { return parseInt(cb.value, 10); });
                if (!ids.length) { msg.style.color = '#dc2626'; msg.textContent = <?php echo json_encode(t('vendor-onboarding-list.no_vendors_selected')); ?>; return; }
                pmSubmit.disabled = true;
                msg.style.color = '#6b7280'; msg.textContent = <?php echo json_encode(t('vendor-onboarding-list.saving')); ?>;
                fetch('api/procurement-update-save.php', {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ csrf_token: csrf, vendor_ids: ids, update_text: text, new_status: document.getElementById('procNewStatus').value })
                }).then(function(r) { return r.json(); }).then(function(resp) {
                    pmSubmit.disabled = false;
                    if (resp.csrf_token) csrf = resp.csrf_token;
                    if (!resp.success) { msg.style.color = '#dc2626'; msg.textContent = resp.error || <?php echo json_encode(t('vendor-onboarding-list.failed_to_save')); ?>; return; }
                    reloadOnClose = true;
                    msg.style.color = '#166534';
                    msg.textContent = <?php echo json_encode(t('vendor-onboarding-list.js_saved_update_prefix')); ?> + (resp.updated || ids.length) + <?php echo json_encode(t('vendor-onboarding-list.js_saved_update_suffix')); ?>;
                }).catch(function() { pmSubmit.disabled = false; msg.style.color = '#dc2626'; msg.textContent = <?php echo json_encode(t('vendor-onboarding-list.network_error')); ?>; });
            });
        }
    })();
    </script>
