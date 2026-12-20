<?php /*
   fourth-party-risk.php: Page script, part 1: search, filters, waiving and the mass waive modal. Included in place;
   runs in the page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
    // Click on tech row to search
    window.searchTechConcentration = function(techName) {
        window.location.href = '?mode=technology&q=' + encodeURIComponent(techName);
    };

    // Toggle blast radius vendor detail (works for blastVendorN and cveVendorN)
    window.toggleBlastVendor = function(id) {
        var body = document.getElementById(id);
        if (!body) return;
        var arrow = document.getElementById('blastArrow' + id);
        var showing = body.style.display === 'none';
        body.style.display = showing ? '' : 'none';
        if (arrow) arrow.style.transform = showing ? 'rotate(90deg)' : 'rotate(0deg)';
    };

    // Per-page selector with prefix support (for independent paginators)
    document.addEventListener('change', function(e) {
        var el = e.target.closest('[data-action="changePerPage"]');
        if (!el) return;
        var prefix = el.getAttribute('data-prefix') || '';
        var params = new URLSearchParams(window.location.search);
        params.set(prefix + 'per_page', el.value);
        params.delete(prefix + 'page');
        window.location.href = '?' + params.toString();
    });

    // Vendor tech result filtering
    (function() {
        var searchInput = document.getElementById('vtResultSearch');
        if (!searchInput) return;
        searchInput.addEventListener('input', function() {
            var term = this.value.toLowerCase().trim();
            document.querySelectorAll('.vt-result-row').forEach(function(row) {
                row.style.display = row.textContent.toLowerCase().indexOf(term) !== -1 ? '' : 'none';
            });
        });
    })();

    // Severity filter for CVE results
    (function() {
        var buttons = document.querySelectorAll('.sev-filter-btn');
        if (!buttons.length) return;
        buttons.forEach(function(btn) {
            btn.addEventListener('click', function() {
                var sev = btn.getAttribute('data-sev-filter');
                buttons.forEach(function(b) {
                    b.classList.remove('active');
                    b.style.opacity = '0.6';
                });
                btn.classList.add('active');
                btn.style.opacity = '1';
                document.querySelectorAll('.cve-result-row').forEach(function(row) {
                    if (sev === 'all' || row.getAttribute('data-severity') === sev) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
            // Set initial opacity
            if (!btn.classList.contains('active')) btn.style.opacity = '0.6';
        });
    })();

    // Inline waive/unwaive single CVE
    (function() {
        var csrfToken = <?php echo json_encode($csrfToken); ?>;

        document.addEventListener('click', function(e) {
            var waiveBtn = e.target.closest('.cve-waive-btn');
            var unwaiveBtn = e.target.closest('.cve-unwaive-btn');
            if (!waiveBtn && !unwaiveBtn) return;

            var cell = (waiveBtn || unwaiveBtn).closest('.cve-status-cell');
            if (!cell) return;

            var vendorId = cell.getAttribute('data-vendor-id');
            var cveId = cell.getAttribute('data-cve-id');
            var action = waiveBtn ? 'waive_single_cve' : 'unwaive_single_cve';

            var btn = waiveBtn || unwaiveBtn;
            btn.style.opacity = '0.3';
            btn.disabled = true;

            var formData = new FormData();
            formData.append('action', action);
            formData.append('csrf_token', csrfToken);
            formData.append('vendor_id', vendorId);
            formData.append('cve_id', cveId);

            fetch(window.location.pathname + '?mode=cve', {
                method: 'POST',
                body: formData
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success) {
                    alert(<?php echo json_encode(t('fourth-party-risk.js_error_prefix')); ?> + (data.error || <?php echo json_encode(t('fourth-party-risk.js_unknown_error')); ?>));
                    btn.style.opacity = '';
                    btn.disabled = false;
                    return;
                }

                if (action === 'waive_single_cve') {
                    cell.innerHTML = '<span class="badge" style="background: #ede9fe; color: #7c3aed;" title="by ' + (data.waived_by || '') + '">Waived</span> '
                        + '<button type="button" class="cve-unwaive-btn" title="Remove waiver" style="background: none; border: none; cursor: pointer; font-size: 14px; padding: 2px 4px; vertical-align: middle; color: #991b1b; opacity: 0.5;" onmouseenter="this.style.opacity=\'1\'" onmouseleave="this.style.opacity=\'0.5\'">&#10005;</button>';
                } else {
                    cell.innerHTML = '<button type="button" class="cve-waive-btn" title="Waive this CVE for this vendor" style="background: none; border: none; cursor: pointer; font-size: 15px; padding: 2px 4px; vertical-align: middle; color: #7c3aed; opacity: 0.4;" onmouseenter="this.style.opacity=\'1\'" onmouseleave="this.style.opacity=\'0.4\'">&#128683;</button>';
                }
            })
            .catch(function() {
                alert(<?php echo json_encode(t('fourth-party-risk.js_network_error')); ?>);
                btn.style.opacity = '';
                btn.disabled = false;
            });
        });
    })();

    // Mass Waive CVEs modal
    (function() {
        var modal = document.getElementById('massWaiveModal');
        var openBtn = document.getElementById('massWaiveBtn');
        var closeBtn = document.getElementById('massWaiveClose');
        var cancelBtn = document.getElementById('massWaiveCancel');
        var vendorSearch = document.getElementById('massWaiveVendorSearch');
        var vendorDropdown = document.getElementById('massWaiveVendorDropdown');
        var vendorIdInput = document.getElementById('massWaiveVendorId');
        var vendorSelected = document.getElementById('massWaiveVendorSelected');
        var vendorLabel = document.getElementById('massWaiveVendorLabel');
        var vendorClear = document.getElementById('massWaiveVendorClear');
        if (!modal || !openBtn) return;

        function openModal() { modal.style.display = 'flex'; vendorSearch.focus(); }
        function closeModal() { modal.style.display = 'none'; }

        openBtn.addEventListener('click', openModal);
        closeBtn.addEventListener('click', closeModal);
        cancelBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });
        document.addEventListener('keydown', function(e) { if (e.key === 'Escape' && modal.style.display === 'flex') closeModal(); });

        // Vendor type-ahead search with debounce
        var debounceTimer = null;
        vendorSearch.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            var q = vendorSearch.value.trim();
            if (q.length < 2) { vendorDropdown.style.display = 'none'; return; }
            debounceTimer = setTimeout(function() {
                fetch('api/search-waiver-vendors.php?action=search&q=' + encodeURIComponent(q))
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (!data.success || !data.vendors.length) {
                            vendorDropdown.innerHTML = '<div style="padding: 10px 14px; color: #9ca3af; font-size: 13px;">' + <?php echo json_encode(t('fourth-party-risk.js_no_vendors_found')); ?> + '</div>';
                            vendorDropdown.style.display = 'block';
                            return;
                        }
                        var html = '';
                        data.vendors.forEach(function(v) {
                            html += '<div class="mw-vendor-option" data-id="' + v.id + '" data-name="' + (v.vendor_name || '').replace(/"/g, '&quot;') + '" data-domain="' + (v.vendor_domain || '').replace(/"/g, '&quot;') + '" style="padding: 10px 14px; cursor: pointer; border-bottom: 1px solid #f3f4f6; font-size: 13px;">';
                            html += '<div style="font-weight: 600;">' + (v.vendor_name || '') + '</div>';
                            html += '<div style="font-size: 11px; color: #6b7280; font-family: monospace;">' + (v.vendor_domain || '') + '</div>';
                            html += '</div>';
                        });
                        vendorDropdown.innerHTML = html;
                        vendorDropdown.style.display = 'block';

                        vendorDropdown.querySelectorAll('.mw-vendor-option').forEach(function(opt) {
                            opt.addEventListener('mouseenter', function() { opt.style.background = '#f3f4f6'; });
                            opt.addEventListener('mouseleave', function() { opt.style.background = ''; });
                            opt.addEventListener('click', function() {
                                vendorIdInput.value = opt.getAttribute('data-id');
                                vendorLabel.textContent = opt.getAttribute('data-name') + ' (' + opt.getAttribute('data-domain') + ')';
                                vendorSelected.style.display = 'block';
                                vendorSearch.style.display = 'none';
                                vendorDropdown.style.display = 'none';
                            });
                        });
                    });
            }, 300);
        });

        vendorClear.addEventListener('click', function() {
            vendorIdInput.value = '';
            vendorLabel.textContent = '';
            vendorSelected.style.display = 'none';
            vendorSearch.style.display = '';
            vendorSearch.value = '';
            vendorSearch.focus();
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!vendorSearch.contains(e.target) && !vendorDropdown.contains(e.target)) {
                vendorDropdown.style.display = 'none';
            }
        });
    })();

