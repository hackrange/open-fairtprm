<?php /*
   shadow-saas.php: Page scripts. Included in place; runs in the page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
        // Import CSV toggle
        document.getElementById('importToggleBtn')?.addEventListener('click', function() {
            var el = document.getElementById('importSection');
            el.style.display = el.style.display === 'none' ? 'block' : 'none';
        });

        // Zscaler one-off toggle
        document.getElementById('zscalerToggleBtn')?.addEventListener('click', function() {
            var el = document.getElementById('zscalerSection');
            if (el) el.style.display = el.style.display === 'none' ? 'block' : 'none';
        });

        // Zscaler one-off Deny/Allow: stamp the action on the hidden input before submit,
        // and confirm with the user what's about to happen.
        document.querySelectorAll('#zscalerSection button[data-action]').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                var act = this.dataset.action;
                var domain = (document.getElementById('zscalerOneoffDomain').value || '').trim();
                if (!domain) return; // required attribute will catch
                var verb = act === 'deny_zscaler_oneoff' ? 'Add' : 'Remove';
                var prep = act === 'deny_zscaler_oneoff' ? 'to'  : 'from';
                if (!confirm(verb + " '" + domain + "' " + prep + " the configured Zscaler URL Category?")) {
                    e.preventDefault();
                    return;
                }
                document.getElementById('zscalerOneoffAction').value = act;
            });
        });

        // Select all checkbox
        document.getElementById('selectAll')?.addEventListener('change', function() {
            document.querySelectorAll('.row-checkbox').forEach(function(cb) {
                cb.checked = this.checked;
            }.bind(this));
        });

        // Onboard selected confirmation
        document.getElementById('onboardBtn')?.addEventListener('click', function() {
            var form = document.getElementById('onboardForm');
            var checked = form.querySelectorAll('input[name="selected[]"]:checked');
            if (checked.length === 0) {
                alert(<?php echo json_encode(t('shadow-saas.js_select_one')); ?>);
                return;
            }
            if (confirm(<?php echo json_encode(t('shadow-saas.js_confirm_onboard_prefix')); ?> + checked.length + <?php echo json_encode(t('shadow-saas.js_confirm_onboard_suffix') . ($gripEnabled ? ' ' . t('shadow-saas.js_confirm_onboard_grip_note') : '')); ?>)) {
                document.getElementById('bulkAction').value = 'onboard_selected';
                form.submit();
            }
        });

        // Scan selected confirmation
        document.getElementById('scanBtn')?.addEventListener('click', function() {
            var form = document.getElementById('onboardForm');
            var checked = form.querySelectorAll('input[name="selected[]"]:checked');
            if (checked.length === 0) {
                alert(<?php echo json_encode(t('shadow-saas.js_select_one')); ?>);
                return;
            }
            if (confirm(<?php echo json_encode(t('shadow-saas.js_confirm_scan_prefix')); ?> + checked.length + <?php echo json_encode(t('shadow-saas.js_confirm_scan_suffix')); ?>)) {
                document.getElementById('bulkAction').value = 'scan_selected';
                form.submit();
            }
        });

        // Restore selected confirmation
        document.getElementById('restoreSelectedBtn')?.addEventListener('click', function() {
            var form = document.getElementById('onboardForm');
            var checked = form.querySelectorAll('input[name="selected[]"]:checked');
            if (checked.length === 0) {
                alert(<?php echo json_encode(t('shadow-saas.js_select_one')); ?>);
                return;
            }
            if (confirm(<?php echo json_encode(t('shadow-saas.js_confirm_restore_prefix')); ?> + checked.length + <?php echo json_encode(t('shadow-saas.js_confirm_restore_suffix')); ?>)) {
                document.getElementById('bulkAction').value = 'restore_selected';
                form.submit();
            }
        });

        // Dismiss selected confirmation
        document.getElementById('dismissSelectedBtn')?.addEventListener('click', function() {
            var form = document.getElementById('onboardForm');
            var checked = form.querySelectorAll('input[name="selected[]"]:checked');
            if (checked.length === 0) {
                alert(<?php echo json_encode(t('shadow-saas.js_select_one')); ?>);
                return;
            }
            if (confirm(<?php echo json_encode(t('shadow-saas.js_confirm_' . $dk . '_prefix')); ?> + checked.length + <?php echo json_encode(t('shadow-saas.js_confirm_' . $dk . '_suffix')); ?>)) {
                document.getElementById('bulkAction').value = 'dismiss_selected';
                form.submit();
            }
        });

        // Review privacy now: queue the selected rows for an AI privacy review.
        document.getElementById('privacyReviewBtn')?.addEventListener('click', function() {
            var form = document.getElementById('onboardForm');
            var checked = form.querySelectorAll('input[name="selected[]"]:checked');
            if (checked.length === 0) {
                alert(<?php echo json_encode(t('shadow-saas.js_select_one')); ?>);
                return;
            }
            if (confirm(<?php echo json_encode(t('vendor-privacy.confirm_prefix')); ?> + checked.length + <?php echo json_encode(t('vendor-privacy.confirm_suffix', VendorPrivacyService::MANUAL_MAX)); ?>)) {
                document.getElementById('bulkAction').value = 'privacy_review_selected';
                form.submit();
            }
        });

        // Delete selected confirmation
        document.getElementById('deleteBtn')?.addEventListener('click', function() {
            var form = document.getElementById('onboardForm');
            var checked = form.querySelectorAll('input[name="selected[]"]:checked');
            if (checked.length === 0) {
                alert(<?php echo json_encode(t('shadow-saas.js_select_one')); ?>);
                return;
            }
            if (confirm(<?php echo json_encode(t('shadow-saas.js_confirm_delete_prefix')); ?> + checked.length + <?php echo json_encode(t('shadow-saas.js_confirm_delete_suffix')); ?>)) {
                document.getElementById('bulkAction').value = 'delete_selected';
                form.submit();
            }
        });

        // Dismiss buttons (via separate row action form)
        document.querySelectorAll('.dismiss-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var entryId = this.dataset.id;
                if (confirm(<?php echo json_encode(t('shadow-saas.js_confirm_' . $dk . '_one')); ?>)) {
                    var form = document.getElementById('rowActionForm');
                    document.getElementById('rowAction').value = 'dismiss';
                    document.getElementById('rowDismissId').value = entryId;
                    form.submit();
                }
            });
        });

        // Undismiss/Restore buttons (via separate row action form)
        document.querySelectorAll('.undismiss-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var entryId = this.dataset.id;
                if (confirm(<?php echo json_encode(t('shadow-saas.js_confirm_restore_one')); ?>)) {
                    var form = document.getElementById('rowActionForm');
                    document.getElementById('rowAction').value = 'undismiss';
                    document.getElementById('rowUndismissId').value = entryId;
                    form.submit();
                }
            });
        });

        // Deny buttons — mark the row Unsanctioned and (when Zscaler is enabled)
        // push the vendor domain into the URL Category.
        document.querySelectorAll('.deny-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var entryId = this.dataset.id;
                if (confirm(<?php echo json_encode(t('shadow-saas.js_confirm_deny')); ?>)) {
                    var form = document.getElementById('rowActionForm');
                    document.getElementById('rowAction').value = 'deny_zscaler';
                    document.getElementById('rowDenyId').value = entryId;
                    form.submit();
                }
            });
        });

        // Allow buttons — onboard the vendor to TPRM (same as Onboard Selected)
        // and, if the domain was Zscaler-blocked, remove it from the URL Category.
        document.querySelectorAll('.allow-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var entryId = this.dataset.id;
                if (confirm(<?php echo json_encode(t('shadow-saas.js_confirm_allow')); ?>)) {
                    var form = document.getElementById('rowActionForm');
                    document.getElementById('rowAction').value = 'allow_zscaler';
                    document.getElementById('rowAllowId').value = entryId;
                    form.submit();
                }
            });
        });

        // Expand/collapse detail rows - click anywhere on the row. Keeps the
        // opened row in view and reopens it after an action reloads the page.
        <?php echo shadowSaasRowToggleJs('table', 'data-row-id'); ?>

        // Edit modal
        var editModal = document.getElementById('editModal');
        // Pick a stored value whatever its case; one that is not in the list is shown as it is, never as empty.
        function pickStored(sel, value) {
            Array.from(sel.options).forEach(function(o) { if (o.dataset.stored) o.remove(); });
            var hit = Array.from(sel.options).find(function(o) { return o.value.toLowerCase() === (value || '').trim().toLowerCase(); });
            if (!hit) { hit = new Option(value, value); hit.dataset.stored = '1'; sel.add(hit); }
            sel.value = hit.value;
        }
        document.querySelectorAll('.edit-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.getElementById('editId').value = this.dataset.id;
                document.getElementById('editVendorName').value = this.dataset.name;
                document.getElementById('editVendorDomain').value = this.dataset.domain;
                document.getElementById('editDescription').value = this.dataset.description;
                document.getElementById('editRiskScore').value = this.dataset.risk;
                document.getElementById('editRiskType').value = this.dataset.risktype;
                document.getElementById('editRm').value = this.dataset.rm;
                document.getElementById('editUsers').value = this.dataset.users;
                document.getElementById('editCategory').value = this.dataset.category;
                document.getElementById('editBreaches').value = this.dataset.breaches;
                document.getElementById('editDl').value = this.dataset.dl;
                document.getElementById('editUl').value = this.dataset.ul;
                pickStored(document.getElementById('editFs'), this.dataset.fs);
                pickStored(document.getElementById('editMfa'), this.dataset.mfa);
                editModal.style.display = 'block';
            });
        });
        document.getElementById('editCancelBtn')?.addEventListener('click', function() {
            editModal.style.display = 'none';
        });
        editModal?.addEventListener('click', function(e) {
            if (e.target === editModal) editModal.style.display = 'none';
        });

        // Per-page selector
        document.getElementById('perPageSelect')?.addEventListener('change', function() {
            var p = new URLSearchParams(window.location.search);
            p.set('per_page', this.value);
            p.set('page', '1');
            window.location.search = p.toString();
        });

        // Add modal
        var addModal = document.getElementById('addModal');
        document.getElementById('addEntryBtn')?.addEventListener('click', function() {
            addModal.style.display = 'block';
        });
        document.getElementById('addCancelBtn')?.addEventListener('click', function() {
            addModal.style.display = 'none';
        });
        addModal?.addEventListener('click', function(e) {
            if (e.target === addModal) addModal.style.display = 'none';
        });
    </script>
