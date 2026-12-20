<?php /*
   vendor-srs-list.php: Page scripts: selection, scoring, compliance report, expandable rows. Included in place; runs
   in the page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
        // Per-vendor score dropdown toggle
        function toggleVendorScoreMenu(btn) {
            document.querySelectorAll('.vendor-score-menu').forEach(function(m) {
                if (m !== btn.nextElementSibling) m.style.display = 'none';
            });
            var menu = btn.nextElementSibling;
            if (menu) menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }
        // Close dropdowns when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.vendor-score-dropdown')) {
                document.querySelectorAll('.vendor-score-menu').forEach(function(m) { m.style.display = 'none'; });
            }
        });

        // Per-page selector (matches vendor-onboarding-list.php pattern)
        document.addEventListener('change', function(e) {
            var el = e.target.closest('[data-action="changePerPage"]');
            if (!el) return;
            var params = new URLSearchParams(window.location.search);
            params.set('per_page', el.value);
            params.delete('page');
            window.location.href = '?' + params.toString();
        });

        // Select All / Score Selected / Re-Tier Selected
        (function() {
            var selectAll = document.getElementById('selectAllVendors');
            if (!selectAll) return;

            function updateSelectedCount() {
                var checked = document.querySelectorAll('.vendor-checkbox:checked');
                var countEl = document.getElementById('selectedCount');
                var scoreBtn = document.getElementById('scoreSelectedBtn');
                var retierBtn = document.getElementById('retierSelectedBtn');
                var evalBtn = document.getElementById('evalSelectedBtn');
                var show = checked.length > 0;

                if (countEl) {
                    countEl.style.display = show ? '' : 'none';
                    countEl.textContent = checked.length + ' selected';
                }
                if (scoreBtn) scoreBtn.style.display = show ? '' : 'none';
                if (retierBtn) retierBtn.style.display = show ? '' : 'none';
                if (evalBtn) evalBtn.style.display = show ? '' : 'none';
            }

            selectAll.addEventListener('change', function() {
                var checkboxes = document.querySelectorAll('.vendor-checkbox');
                checkboxes.forEach(function(cb) { cb.checked = selectAll.checked; });
                updateSelectedCount();
            });

            document.body.addEventListener('change', function(e) {
                if (!e.target.classList.contains('vendor-checkbox')) return;
                var all = document.querySelectorAll('.vendor-checkbox');
                var checked = document.querySelectorAll('.vendor-checkbox:checked');
                selectAll.checked = all.length === checked.length && all.length > 0;
                updateSelectedCount();
            });

            window.scoreSelected = function() {
                var checked = document.querySelectorAll('.vendor-checkbox:checked');
                if (checked.length === 0) return;
                if (!confirm(<?php echo json_encode(t('vendor-srs-list.js_score_prefix')); ?> + checked.length + <?php echo json_encode(t('vendor-srs-list.js_selected_vendors_q_suffix')); ?>)) return;
                var ids = [];
                checked.forEach(function(cb) { ids.push(cb.value); });
                document.getElementById('selectedVendorIds').value = ids.join(',');
                document.getElementById('scoreSelectedForm').submit();
            };

            window.evalSelected = function() {
                var checked = document.querySelectorAll('.vendor-checkbox:checked');
                if (checked.length === 0) return;
                if (!confirm(<?php echo json_encode(t('vendor-srs-list.js_mark_prefix')); ?> + checked.length + <?php echo json_encode(t('vendor-srs-list.js_mark_eval_suffix')); ?>)) return;
                var ids = [];
                checked.forEach(function(cb) { ids.push(cb.value); });
                document.getElementById('evalVendorIds').value = ids.join(',');
                document.getElementById('evalSelectedForm').submit();
            };

            // Re-Tier modal
            var retierModal = document.getElementById('retierModal');

            window.openRetierModal = function() {
                var checked = document.querySelectorAll('.vendor-checkbox:checked');
                if (checked.length === 0) return;
                var ids = [];
                checked.forEach(function(cb) { ids.push(cb.value); });
                document.getElementById('retierVendorIds').value = ids.join(',');
                document.getElementById('retierCountLabel').textContent = checked.length + <?php echo json_encode(t('vendor-srs-list.js_vendors_will_update_suffix')); ?>;
                document.getElementById('retierTierSelect').value = '';
                document.getElementById('retierJustification').value = '';
                retierModal.style.display = 'flex';
            };

            window.closeRetierModal = function() {
                retierModal.style.display = 'none';
            };

            // Close on backdrop click
            retierModal.addEventListener('click', function(e) {
                if (e.target === retierModal) retierModal.style.display = 'none';
            });

            // Close on Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && retierModal.style.display === 'flex') {
                    retierModal.style.display = 'none';
                }
            });

            // 90-Day Compliance Report modal
            // Close button is wired via document-level CAPTURE-phase delegation.
            // event-handlers.js attaches a [data-stop-propagation] handler on
            // document.body in capture, which calls stopPropagation() and
            // prevents both bubble-phase delegation and element-level listeners
            // inside the modal from firing. Listening on document in capture
            // runs before body in the capture order, so our handler executes.
            var complianceModal = document.getElementById('complianceReportModal');
            window.openComplianceReportModal = function() {
                if (complianceModal) complianceModal.style.display = 'flex';
            };
            if (complianceModal) {
                var closeCompliance = function() { complianceModal.style.display = 'none'; };
                document.addEventListener('click', function(e) {
                    var btn = e.target.closest('[data-close="compliance"]');
                    if (btn && complianceModal.contains(btn)) {
                        e.preventDefault();
                        closeCompliance();
                    } else if (e.target === complianceModal) {
                        closeCompliance();
                    }
                }, true);
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape' && complianceModal.style.display === 'flex') closeCompliance();
                });
            }
        })();
    </script>
    <script nonce="<?php echo cspNonce(); ?>">
        // Expandable vendor rows
        document.querySelectorAll('tr.vendor-row').forEach(function(row) {
            row.addEventListener('click', function(e) {
                // Don't expand if clicking a link, button, input, or form
                if (e.target.closest('a, button, input, form, .vendor-score-dropdown')) return;
                var vid = this.getAttribute('data-vendor-id');
                var detail = document.querySelector('tr.vendor-detail-row[data-detail-for="' + vid + '"]');
                if (!detail) return;
                var isOpen = detail.classList.contains('open');
                // Close all other open rows
                document.querySelectorAll('tr.vendor-detail-row.open').forEach(function(r) { r.classList.remove('open'); });
                document.querySelectorAll('tr.vendor-row.expanded').forEach(function(r) { r.classList.remove('expanded'); });
                if (!isOpen) {
                    detail.classList.add('open');
                    this.classList.add('expanded');
                }
            });
        });
    </script>
