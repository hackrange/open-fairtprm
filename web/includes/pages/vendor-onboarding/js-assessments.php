<?php // vendor-onboarding: scripts: assessments, tabs and vendor actions. ?>
    <script nonce="<?php echo cspNonce(); ?>">
        var csrfToken = <?php echo json_encode($csrfToken); ?>;

        function updateAllCsrfTokens(newToken) {
            csrfToken = newToken;
            var fields = document.querySelectorAll('input[name="csrf_token"]');
            for (var i = 0; i < fields.length; i++) {
                fields[i].value = newToken;
            }
        }

        // Refresh CSRF token every 30 minutes to prevent expiry on long forms
        setInterval(function() {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'api/csrf-refresh.php');
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.addEventListener('load', function() {
                try {
                    var resp = JSON.parse(xhr.responseText);
                    if (resp.success && resp.csrf_token) {
                        updateAllCsrfTokens(resp.csrf_token);
                    }
                } catch (e) {}
            });
            xhr.send('');
        }, 30 * 60 * 1000);

        function setAction(action) {
            document.getElementById('formAction').value = action;
        }

        function markInactive() {
            if (confirm(<?php echo json_encode(t('vendor-onboarding.js_confirm_inactive')); ?>)) {
                document.getElementById('formAction').value = 'deactivate';
                document.getElementById('onboardingForm').submit();
            }
        }

        function deleteRequest() {
            if (confirm(<?php echo json_encode(t('vendor-onboarding.js_confirm_delete1')); ?>)) {
                if (confirm(<?php echo json_encode(t('vendor-onboarding.js_confirm_delete2')); ?>)) {
                    document.getElementById('formAction').value = 'delete';
                    document.getElementById('onboardingForm').submit();
                }
            }
        }

        // Assessment collapsible cards
        document.querySelectorAll('.assessment-collapse-header').forEach(function(header) {
            header.addEventListener('click', function(e) {
                // Clicks on the header's own links and buttons do not toggle it.
                if (e.target.closest('[data-stop-propagation], .va-actions')) return;
                var body = document.getElementById(this.dataset.target);
                var chevron = this.querySelector('.assessment-chevron');
                if (body.style.display === 'none') {
                    body.style.display = '';
                    chevron.style.transform = 'rotate(90deg)';
                } else {
                    body.style.display = 'none';
                    chevron.style.transform = 'rotate(0deg)';
                }
            });
        });

        // Assessments tab: Email an open assessment (Copy link uses data-clipboard).
        // Each address is a separate request so each uses the fresh single-use
        // CSRF token the previous answer returned. The modal closes only with
        // Cancel or Escape, never on a click outside it.
        (function() {
            var modal = document.getElementById('vaEmailModal');
            if (!modal) return;
            var toInput = document.getElementById('vaEmailTo');
            var statusEl = document.getElementById('vaEmailStatus');
            var sendBtn = document.getElementById('vaEmailSend');
            var subtitle = document.getElementById('vaEmailSubtitle');
            var current = null;
            var i18n = <?php echo json_encode([
                'sending' => t('vendor-onboarding.js_email_sending'),
                'sent'    => t('vendor-onboarding.js_email_sent_to'),
                'failed'  => t('vendor-onboarding.js_email_failed'),
                'invalid' => t('vendor-onboarding.js_email_invalid'),
                'send'    => t('vendor-onboarding.email_modal_send'),
                'network' => t('vendor-onboarding.js_email_network'),
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

            function setStatus(text, color) {
                statusEl.textContent = text;
                statusEl.style.color = color;
                statusEl.style.display = text ? 'block' : 'none';
            }
            function close() { modal.style.display = 'none'; current = null; }
            function open(btn) {
                current = btn;
                subtitle.textContent = btn.getAttribute('data-title') || '';
                toInput.value = btn.getAttribute('data-recipient') || '';
                setStatus('', '');
                sendBtn.disabled = false;
                sendBtn.textContent = i18n.send;
                modal.style.display = 'flex';
                toInput.focus();
            }
            document.querySelectorAll('.va-email-btn').forEach(function(btn) {
                btn.addEventListener('click', function() { open(btn); });
            });
            document.getElementById('vaEmailCancel').addEventListener('click', close);
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.style.display !== 'none') close();
            });
            toInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') { e.preventDefault(); sendBtn.click(); }
            });
            sendBtn.addEventListener('click', function() {
                if (!current) return;
                var list = toInput.value.split(/[,;\s]+/).filter(function(a) { return a.length > 0; });
                var bad = list.filter(function(a) { return !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(a); });
                if (!list.length || bad.length) {
                    setStatus(i18n.invalid + (bad.length ? ' ' + bad.join(', ') : ''), '#b91c1c');
                    return;
                }
                var uuid = current.getAttribute('data-uuid');
                var ok = [], failed = [];
                sendBtn.disabled = true;
                sendBtn.textContent = i18n.sending;
                setStatus(i18n.sending, '#666');
                (function next(i) {
                    if (i >= list.length) {
                        sendBtn.disabled = false;
                        sendBtn.textContent = i18n.send;
                        var msg = ok.length ? i18n.sent + ok.join(', ') : '';
                        if (failed.length) msg += (msg ? '. ' : '') + i18n.failed + failed.join('; ');
                        setStatus(msg, failed.length ? '#b91c1c' : '#166534');
                        if (!failed.length) setTimeout(function() { window.location.reload(); }, 1200);
                        return;
                    }
                    fetch('api/send-assessment-email.php', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ csrf_token: csrfToken, uuid: uuid, vendor_email: list[i] })
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(d) {
                        if (d.csrf_token) updateAllCsrfTokens(d.csrf_token);
                        if (d.success) ok.push(list[i]); else failed.push(list[i] + ': ' + (d.message || ''));
                    })
                    .catch(function() { failed.push(list[i] + ': ' + i18n.network); })
                    .finally(function() { next(i + 1); });
                })(0);
            });
        })();

        // Tab switching for vendor detail tabs
        function showVendorTab(section) {
            const sections = ['vendor', 'saas_data', 'custom_data', 'notes', 'assessments', 'fair', 'risks', 'documents', 'subprocessors', 'action_plan'];
            sections.forEach(function(s) {
                var el = document.getElementById('vendorTabContent_' + s);
                var tab = document.getElementById('vendorTab_' + s);
                if (el) el.style.display = (s === section) ? '' : 'none';
                if (tab) {
                    tab.style.borderBottomColor = (s === section) ? 'var(--theme-header-color)' : 'transparent';
                    tab.style.color = (s === section) ? 'var(--theme-header-color)' : '#6b7280';
                    tab.style.fontWeight = (s === section) ? '600' : '500';
                }
            });
        }

        // Document filter
        (function() {
            var filterBar = document.getElementById('docFilterBar');
            if (!filterBar) return;
            filterBar.addEventListener('click', function(e) {
                var btn = e.target.closest('.doc-filter-btn');
                if (!btn) return;
                var filter = btn.getAttribute('data-filter');
                filterBar.querySelectorAll('.doc-filter-btn').forEach(function(b) {
                    b.style.background = 'white'; b.style.color = '#374151';
                    b.classList.remove('doc-filter-active');
                });
                btn.style.background = '#374151'; btn.style.color = 'white';
                btn.classList.add('doc-filter-active');
                var cards = document.querySelectorAll('.doc-card');
                var visible = 0;
                cards.forEach(function(card) {
                    var show = false;
                    if (filter === 'all') show = true;
                    else if (filter === 'active' || filter === 'inactive') show = card.getAttribute('data-doc-status') === filter;
                    else if (filter === 'expired') show = card.getAttribute('data-doc-expired') === '1';
                    else show = card.getAttribute('data-doc-type') === filter;
                    card.style.display = show ? '' : 'none';
                    if (show) visible++;
                });
                var noResults = document.getElementById('docNoResults');
                if (noResults) noResults.style.display = visible === 0 ? '' : 'none';
            });
        })();

        // Document upload management
