<?php /*
   fourth-party-risk.php: Page script, part 1: search, filters, waiving and the mass waive modal. Included in place;
   runs in the page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
    // Click on tech row to search
    window.searchTechConcentration = function(techName) {
        window.location.href = '?mode=technology&q=' + encodeURIComponent(techName);
    };

    // The vendor count of a subprocessor opens the list of its vendors under the row
    document.querySelectorAll('.sp-count-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var row = document.getElementById(btn.getAttribute('aria-controls'));
            row.hidden = !row.hidden;
            btn.setAttribute('aria-expanded', row.hidden ? 'false' : 'true');
        });
    });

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

    // Waive one CVE, or remove its waiver: always through the dialog, a waiver with a reason
    (function() {
        var modal = document.getElementById('cveWaiveModal');
        if (!modal) return;
        var T = <?php echo json_encode([
            'waiveTitle' => t('fourth-party-risk.waive_cve_title'), 'waiveText' => t('fourth-party-risk.waive_dialog_text'),
            'removeTitle' => t('fourth-party-risk.remove_waiver'), 'removeText' => t('fourth-party-risk.unwaive_dialog_text'),
            'waived' => t('fourth-party-risk.waived'), 'needReason' => t('fourth-party-risk.api_reason_required'),
            'unknown' => t('fourth-party-risk.js_unknown_error'), 'network' => t('fourth-party-risk.js_network_error'),
        ], JSON_HEX_TAG | JSON_HEX_AMP); ?>;
        var csrfToken = <?php echo json_encode($csrfToken); ?>;
        var $ = function(id) { return document.getElementById(id); };
        var reason = $('cveWaiveReason'), errorBox = $('cveWaiveError'), confirmBtn = $('cveWaiveConfirm');
        var vendorId = '', cveId = '', waiving = true, opener = null;

        function showError(text) {
            errorBox.textContent = text;
            errorBox.style.display = text ? '' : 'none';
        }
        function close() {
            modal.style.display = 'none';
            if (opener && document.contains(opener)) opener.focus();
        }
        function iconButton(cls, title, size, color, icon) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = cls;
            b.title = title;
            b.textContent = icon;
            b.style.cssText = 'background: none; border: none; cursor: pointer; padding: 2px 4px; vertical-align: middle; font-size: ' + size + '; color: ' + color + '; opacity: 0.5;';
            return b;
        }
        // The waiver covers the vendor, so every line of that vendor and CVE changes. Text only, no HTML.
        function redraw(data) {
            document.querySelectorAll('.cve-status-cell').forEach(function(cell) {
                if (cell.getAttribute('data-vendor-id') !== vendorId || cell.getAttribute('data-cve-id') !== cveId) return;
                cell.textContent = '';
                if (!waiving) {
                    cell.appendChild(iconButton('cve-waive-btn', T.waiveTitle, '15px', '#7c3aed', '\uD83D\uDEAB'));
                    return;
                }
                var badge = document.createElement('span');
                badge.className = 'badge';
                badge.style.cssText = 'background: #ede9fe; color: #7c3aed;';
                badge.title = data.reason + ' (by ' + data.waived_by + ')';
                badge.textContent = T.waived;
                cell.append(badge, ' ', iconButton('cve-unwaive-btn', T.removeTitle, '14px', '#991b1b', '\u2715'));
            });
        }
        function send() {
            if (confirmBtn.disabled) return;
            if (waiving && !reason.value.trim()) { showError(T.needReason); reason.focus(); return; }
            showError('');
            confirmBtn.disabled = true;
            var form = new FormData();
            form.append('action', waiving ? 'waive_single_cve' : 'unwaive_single_cve');
            form.append('csrf_token', csrfToken);
            form.append('vendor_id', vendorId);
            form.append('cve_id', cveId);
            if (waiving) form.append('reason', reason.value.trim());
            fetch(window.location.pathname + '?mode=cve', { method: 'POST', body: form })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.csrf_token) csrfToken = data.csrf_token;
                    if (!data.success) { showError(data.error || T.unknown); return; }
                    redraw(data);
                    close();
                })
                .catch(function() { showError(T.network); })
                .finally(function() { confirmBtn.disabled = false; });
        }

        document.addEventListener('click', function(e) {
            var btn = e.target.closest('.cve-waive-btn, .cve-unwaive-btn');
            var cell = btn && btn.closest('.cve-status-cell');
            if (!cell) return;
            opener = btn;
            waiving = btn.classList.contains('cve-waive-btn');
            vendorId = cell.getAttribute('data-vendor-id');
            cveId = cell.getAttribute('data-cve-id');
            $('cveWaiveTitle').textContent = (waiving ? T.waiveTitle : T.removeTitle) + ': ' + cveId;
            $('cveWaiveText').textContent = waiving ? T.waiveText : T.removeText;
            $('cveWaiveReasonRow').style.display = waiving ? '' : 'none';
            confirmBtn.textContent = waiving ? T.waiveTitle : T.removeTitle;
            reason.value = '';
            showError('');
            modal.style.display = 'flex';
            (waiving ? reason : confirmBtn).focus();
        });
        confirmBtn.addEventListener('click', send);
        reason.addEventListener('keydown', function(e) { if (e.key === 'Enter') { e.preventDefault(); send(); } });
        $('cveWaiveCancel').addEventListener('click', close);
        document.addEventListener('keydown', function(e) { if (e.key === 'Escape' && modal.style.display !== 'none') close(); });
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

