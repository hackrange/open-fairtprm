<?php /*
   vendor-assessments.php: Page script: vendor search, the create form, recipients and row actions. Included in
   place; runs in the page's scope.
*/ ?>
    <script src="app/js/vendor-search.js?v=2.5.5b"></script>
    <script nonce="<?php echo cspNonce(); ?>">
        // Vendor data for typeahead
        const vendors = <?php echo json_encode($vendors ?: [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

        // Filter by type
        function filterByType(typeId) {
            const params = new URLSearchParams(window.location.search);
            if (typeId) {
                params.set('type', typeId);
            } else {
                params.delete('type');
            }
            params.delete('page'); // Reset to first page
            window.location.href = '?' + params.toString();
        }

        // Change per page
        function changePerPage(perPage) {
            const params = new URLSearchParams(window.location.search);
            params.set('per_page', perPage);
            params.delete('page'); // Reset to first page
            window.location.href = '?' + params.toString();
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function selectVendor(v) {
            document.getElementById('vendorRequestId').value = v.id;
            document.getElementById('vendorSearch').value = v.vendor_name + (v.vendor_domain ? ' (' + v.vendor_domain + ')' : '');
            document.getElementById('vendorName').value = v.vendor_name || '';
            document.getElementById('vendorEmail').value = v.vendor_email || '';
            document.getElementById('vendorContact').value = v.vendor_contact || '';
            document.getElementById('vendorContactEmail').value = v.vendor_contact_email || '';
            document.getElementById('vendorSuggestions').style.display = 'none';
            var hint = document.getElementById('stakeholderNameHint');
            if (hint) hint.textContent = v.stakeholder_name ? '(' + v.stakeholder_name + ')' : '';
            renderAlternates(v.alternates || []);
            refreshStakeholderNote();
        }

        // Alternate stakeholders of the selected vendor: one checkbox each,
        // UNCHECKED by default. Built with textContent (names are user data).
        function renderAlternates(list) {
            var wrap = document.getElementById('alternateStakeholdersWrap');
            var box = document.getElementById('alternateStakeholdersList');
            if (!wrap || !box) return;
            box.textContent = '';
            list.forEach(function(a) {
                var label = document.createElement('label');
                label.style.cssText = 'display:flex; align-items:center; gap:8px; cursor:pointer; margin:2px 0; font-weight:normal;';
                var cb = document.createElement('input');
                cb.type = 'checkbox';
                cb.name = 'alternate_stakeholder_ids[]';
                cb.value = String(a.id);
                cb.className = 'alternate-stakeholder-cb';
                if (!a.has_email) cb.disabled = true;
                var span = document.createElement('span');
                span.textContent = a.name + (a.has_email ? '' : ' (' + (box.getAttribute('data-no-email') || '') + ')');
                label.appendChild(cb);
                label.appendChild(span);
                box.appendChild(label);
            });
            wrap.style.display = list.length ? '' : 'none';
            syncStakeholderNoteWrap();
        }

        // The note (banner) applies to the stakeholder and alternate copies alike,
        // so show it while any of them is ticked.
        function syncStakeholderNoteWrap() {
            var wrap = document.getElementById('stakeholderNoteWrap');
            if (!wrap) return;
            var inc = document.getElementById('includeStakeholder');
            var any = (inc && inc.checked) || !!document.querySelector('.alternate-stakeholder-cb:checked');
            wrap.style.display = any ? '' : 'none';
        }

        // "For the Stakeholder" note: follows the vendor name / contact email
        // until the user types in it, then it is theirs.
        var stakeholderNoteEdited = false;
        function refreshStakeholderNote() {
            var note = document.getElementById('stakeholderNote');
            if (!note || stakeholderNoteEdited) return;
            var tpl = note.getAttribute('data-template') || '';
            var name = (document.getElementById('vendorName') || {}).value || '';
            var email = (document.getElementById('vendorContactEmail') || {}).value || '';
            note.value = tpl.split('{vendor_name}').join(name || '{vendor_name}')
                            .split('{vendor_contact_email}').join(email || '{vendor_contact_email}');
        }

        // Track whether current template is onboarding category
        var isOnboardingMode = false;

        function toggleOnboardingMode(onboarding) {
            isOnboardingMode = onboarding;
            var existingSection = document.getElementById('existingVendorSection');
            var newSection = document.getElementById('newVendorSection');
            var isNewVendorField = document.getElementById('isNewVendor');
            var vendorNameField = document.getElementById('vendorName');
            var vendorEmailField = document.getElementById('vendorEmail');
            var vendorContactField = document.getElementById('vendorContact');
            var vendorContactEmailField = document.getElementById('vendorContactEmail');

            if (onboarding) {
                // Show new vendor fields, hide existing vendor search
                existingSection.style.display = 'none';
                newSection.style.display = '';
                isNewVendorField.value = '1';
                // Clear existing vendor selection
                document.getElementById('vendorRequestId').value = '';
                document.getElementById('vendorSearch').value = '';
                // Clear and enable name/email fields for new entry
                vendorNameField.value = '';
                vendorNameField.readOnly = false;
                vendorEmailField.value = '';
                vendorEmailField.readOnly = false;
                vendorContactField.value = '';
                vendorContactEmailField.value = '';
                var hint = document.getElementById('stakeholderNameHint');
                if (hint) hint.textContent = '';
                renderAlternates([]);
                refreshStakeholderNote();
            } else {
                // Show existing vendor search, hide new vendor fields
                existingSection.style.display = '';
                newSection.style.display = 'none';
                isNewVendorField.value = '';
            }
            document.getElementById('vendorError').style.display = 'none';
        }

        document.addEventListener('DOMContentLoaded', function() {
            var vendorSearch = document.getElementById('vendorSearch');
            var vendorSuggestions = document.getElementById('vendorSuggestions');

            if (!vendorSearch || !vendorSuggestions) {
                console.error('Typeahead elements not found');
                return;
            }

            var includeStakeholder = document.getElementById('includeStakeholder');
            var stakeholderNote = document.getElementById('stakeholderNote');
            if (includeStakeholder && stakeholderNote) {
                includeStakeholder.addEventListener('change', syncStakeholderNoteWrap);
                var altList = document.getElementById('alternateStakeholdersList');
                if (altList) altList.addEventListener('change', syncStakeholderNoteWrap);
                // A vendor preselected via link_vendor: show its alternates too.
                var preId = parseInt((document.getElementById('vendorRequestId') || {}).value || '0', 10);
                var pre = preId ? vendors.find(function(v) { return parseInt(v.id, 10) === preId; }) : null;
                renderAlternates(pre ? (pre.alternates || []) : []);
                stakeholderNote.addEventListener('input', function() { stakeholderNoteEdited = true; });
                ['vendorName', 'vendorContactEmail'].forEach(function(id) {
                    var el = document.getElementById(id);
                    if (el) el.addEventListener('input', refreshStakeholderNote);
                });
                refreshStakeholderNote();
            }

            // Template selection change -- toggle onboarding mode
            var templateSelect = document.querySelector('select[name="template_id"]');
            if (templateSelect) {
                templateSelect.addEventListener('change', function() {
                    var selected = this.options[this.selectedIndex];
                    var category = selected ? selected.getAttribute('data-category') : '';
                    toggleOnboardingMode(category === 'onboarding');
                });
            }

            vendorSearch.addEventListener('input', function() {
                var query = this.value.toLowerCase().trim();
                vendorSuggestions.innerHTML = '';

                // Clear vendor selection if search field is cleared or changed
                // User must reselect from dropdown to set a valid vendor
                document.getElementById('vendorRequestId').value = '';
                document.getElementById('vendorError').style.display = 'none';
                renderAlternates([]);

                if (query.length < 2) {
                    vendorSuggestions.style.display = 'none';
                    return;
                }

                var matches = vendors.filter(function(v) {
                    var name = (v.vendor_name || '').toLowerCase();
                    var domain = (v.vendor_domain || '').toLowerCase();
                    return name.includes(query) || domain.includes(query);
                }).slice(0, 10);

                if (matches.length === 0) {
                    vendorSuggestions.style.display = 'none';
                    return;
                }

                matches.forEach(function(v) {
                    var div = document.createElement('div');
                    div.style.cssText = 'padding:10px 12px; cursor:pointer; border-bottom:1px solid #eee;';
                    div.innerHTML = '<strong>' + escapeHtml(v.vendor_name || '') + '</strong>' +
                        (v.vendor_domain ? '<br><small style="color:#666;">' + escapeHtml(v.vendor_domain) + '</small>' : '');
                    div.addEventListener('mouseenter', function() { div.style.background = '#f3f4f6'; });
                    div.addEventListener('mouseleave', function() { div.style.background = 'white'; });
                    div.addEventListener('click', function() { selectVendor(v); });
                    vendorSuggestions.appendChild(div);
                });

                vendorSuggestions.style.display = 'block';
            });

            vendorSearch.addEventListener('blur', function() {
                setTimeout(function() { vendorSuggestions.style.display = 'none'; }, 200);
            });

            // Auto-open modal if coming from vendor record (but not after successful creation)
            <?php if ($preselectedVendor && empty($success) && empty($successHtml)): ?>
            document.getElementById('createModal').style.display = 'block';
            // Scrub link_vendor from the address bar once the modal is open so the
            // client-side Type / per-page handlers (which rebuild the URL from
            // window.location.search) don't carry it forward and re-open this modal.
            try {
                var _u = new URL(window.location.href);
                if (_u.searchParams.has('link_vendor')) {
                    _u.searchParams.delete('link_vendor');
                    window.history.replaceState({}, '', _u.toString());
                }
            } catch (e) { /* older browsers: harmless, server-side guard already handles links */ }
            <?php endif; ?>

            // Form validation for create assessment
            var createForm = document.getElementById('createAssessmentForm');
            if (createForm) {
                createForm.addEventListener('submit', function(e) {
                    if (!validateVendorSelection()) {
                        e.preventDefault();
                    }
                });
            }

            // Download Fillable PDF button -- same creation flow as
            // "Create Assessment" (all required fields enforced + audit
            // trail written) but the server redirects to the PDF endpoint
            // instead of sending email.
            var pdfBtn = document.getElementById('downloadPdfBtn');
            var pdfFlag = document.getElementById('downloadPdfFlag');
            if (pdfBtn && pdfFlag) {
                pdfBtn.addEventListener('click', function() {
                    pdfFlag.value = '1';
                });
            }
            // If user clicks the normal Create button afterwards, make sure
            // we don't still have the download flag set from a previous click.
            var createBtn = document.getElementById('createAssessmentBtn');
            if (createBtn && pdfFlag) {
                createBtn.addEventListener('click', function() {
                    pdfFlag.value = '0';
                });
            }
        });

        function validateVendorSelection() {
            var vendorError = document.getElementById('vendorError');

            // In onboarding mode, vendor name and email are required but no existing vendor needed
            if (isOnboardingMode) {
                var vendorName = document.getElementById('vendorName').value.trim();
                var vendorEmail = document.getElementById('vendorEmail').value.trim();
                if (!vendorName || !vendorEmail) {
                    vendorError.textContent = <?php echo json_encode(t('vendor-assessments.js_enter_name_email')); ?>;
                    vendorError.style.display = 'block';
                    document.getElementById('vendorName').focus();
                    return false;
                }
                vendorError.style.display = 'none';
                return true;
            }

            // Non-onboarding: require existing vendor selection
            var vendorRequestId = document.getElementById('vendorRequestId').value;
            if (!vendorRequestId || vendorRequestId === '') {
                vendorError.textContent = <?php echo json_encode(t('vendor-assessments.js_select_valid_vendor')); ?>;
                vendorError.style.display = 'block';
                document.getElementById('vendorSearch').focus();
                return false;
            }

            vendorError.style.display = 'none';
            return true;
        }

        function copyLink(uuid) {
            const url = <?php echo json_encode(baseUrl('')); ?> + 'vendor-assessment.php?token=' + uuid;
            navigator.clipboard.writeText(url).then(() => {
                alert(<?php echo json_encode(t('vendor-assessments.js_link_copied')); ?>);
            });
        }

        const emailEnabled = <?php echo $emailEnabled ? 'true' : 'false'; ?>;
        var csrfToken = <?php echo json_encode($csrfToken); ?>;

        // --- Email Modal State ---
        var emailModalState = { uuid: '', vendorName: '', recipients: [] };

        function emailLink(uuid, vendorName, vendorEmail) {
            emailModalState.uuid = uuid;
            emailModalState.vendorName = vendorName;
            emailModalState.recipients = vendorEmail ? [vendorEmail] : [];

            document.getElementById('emailModalVendorName').textContent = vendorName;
            document.getElementById('emailModalNewAddr').value = '';
            document.getElementById('emailModalStatus').textContent = '';
            document.getElementById('emailModalStatus').style.display = 'none';
            document.getElementById('emailModalSendBtn').disabled = false;
            document.getElementById('emailModalSendBtn').textContent = <?php echo json_encode(t('vendor-assessments.btn_send')); ?>;
            renderRecipientTags();
            document.getElementById('emailModal').style.display = 'flex';
        }

        function closeEmailModal() {
            document.getElementById('emailModal').style.display = 'none';
        }

        function renderRecipientTags() {
            var container = document.getElementById('emailModalTags');
            container.innerHTML = '';
            emailModalState.recipients.forEach(function(email, idx) {
                var tag = document.createElement('span');
                tag.className = 'email-recipient-tag';
                tag.innerHTML = '<span>' + escapeHtml(email) + '</span>' +
                    '<button type="button" class="email-tag-remove" data-idx="' + idx + '" title="' + <?php echo json_encode(t('vendor-assessments.js_remove_title')); ?> + '">&times;</button>';
                container.appendChild(tag);
            });
            // Attach remove handlers
            container.querySelectorAll('.email-tag-remove').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var i = parseInt(this.getAttribute('data-idx'), 10);
                    emailModalState.recipients.splice(i, 1);
                    renderRecipientTags();
                });
            });
            // Toggle send button
            document.getElementById('emailModalSendBtn').disabled = emailModalState.recipients.length === 0;
        }

        function escapeHtml(str) {
            var d = document.createElement('div');
            d.appendChild(document.createTextNode(str));
            return d.innerHTML;
        }

        function addEmailRecipient() {
            var input = document.getElementById('emailModalNewAddr');
            var raw = input.value.trim();
            if (!raw) return;

            // Split on commas, semicolons, or spaces to allow pasting multiple addresses
            var addresses = raw.split(/[,;\s]+/).filter(function(a) { return a.length > 0; });
            var invalid = [];
            addresses.forEach(function(addr) {
                if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(addr)) {
                    if (emailModalState.recipients.indexOf(addr) === -1) {
                        emailModalState.recipients.push(addr);
                    }
                } else {
                    invalid.push(addr);
                }
            });
            input.value = invalid.length ? invalid.join(', ') : '';
            renderRecipientTags();
            if (invalid.length) {
                input.focus();
            }
        }

        function sendEmailModal() {
            var recipients = emailModalState.recipients.slice();
            if (recipients.length === 0) return;

            var uuid = emailModalState.uuid;
            var vendorName = emailModalState.vendorName;
            var statusEl = document.getElementById('emailModalStatus');
            var sendBtn = document.getElementById('emailModalSendBtn');

            if (!emailEnabled) {
                // Fall back to mailto: with all recipients
                var url = <?php echo json_encode(baseUrl('')); ?> + 'vendor-assessment.php?token=' + uuid;
                var subject = encodeURIComponent(<?php echo json_encode(t('vendor-assessments.js_email_subject_prefix')); ?> + vendorName);
                var body = encodeURIComponent(
                    <?php echo json_encode(t('vendor-assessments.js_email_body_intro')); ?> +
                    url + '\n\n' +
                    <?php echo json_encode(t('vendor-assessments.js_email_body_outro')); ?>
                );
                window.location.href = 'mailto:' + recipients.join(',') + '?subject=' + subject + '&body=' + body;
                closeEmailModal();
                return;
            }

            sendBtn.disabled = true;
            sendBtn.textContent = <?php echo json_encode(t('vendor-assessments.js_sending')); ?>;
            statusEl.style.display = 'block';
            statusEl.style.color = '#666';
            statusEl.textContent = <?php echo json_encode(t('vendor-assessments.js_sending_to_prefix')); ?> + recipients.length + <?php echo json_encode(t('vendor-assessments.js_sending_to_suffix')); ?>;

            var successes = [];
            var failures = [];

            // Send sequentially so each request uses the fresh CSRF token
            // returned by the previous one (tokens are single-use).
            function sendNext(i) {
                if (i >= recipients.length) {
                    sendBtn.disabled = false;
                    sendBtn.textContent = <?php echo json_encode(t('vendor-assessments.btn_send')); ?>;
                    if (failures.length === 0) {
                        statusEl.style.color = '#10b981';
                        statusEl.textContent = <?php echo json_encode(t('vendor-assessments.js_email_sent_to')); ?> + successes.join(', ');
                        setTimeout(closeEmailModal, 1500);
                    } else {
                        var msg = '';
                        if (successes.length) msg += <?php echo json_encode(t('vendor-assessments.js_sent_to_label')); ?> + successes.join(', ') + '. ';
                        msg += <?php echo json_encode(t('vendor-assessments.js_failed_label')); ?> + failures.join('; ');
                        statusEl.style.color = '#ef4444';
                        statusEl.textContent = msg;
                    }
                    return;
                }
                var email = recipients[i];
                fetch('api/send-assessment-email.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        csrf_token: csrfToken,
                        uuid: uuid,
                        vendor_name: vendorName,
                        vendor_email: email
                    })
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.csrf_token) {
                        csrfToken = data.csrf_token;
                        document.querySelectorAll('input[name="csrf_token"]').forEach(function(el) { el.value = csrfToken; });
                    }
                    if (data.success) {
                        successes.push(email);
                    } else {
                        failures.push(email + ': ' + (data.message || <?php echo json_encode(t('vendor-assessments.js_unknown_error')); ?>));
                    }
                })
                .catch(function() {
                    failures.push(email + ': ' + <?php echo json_encode(t('vendor-assessments.js_network_error')); ?>);
                })
                .finally(function() {
                    sendNext(i + 1);
                });
            }
            sendNext(0);
        }

        // NOTE: We intentionally do NOT close the create-assessment modal when the
        // backdrop is clicked. It is a data-entry form, and an accidental click
        // outside it used to wipe everything the user had typed. Use the X or the
        // Cancel button to dismiss it instead.

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && document.getElementById('emailModal').style.display === 'flex') {
                closeEmailModal();
            }
        });

        // Attach modal button listeners (CSP blocks inline onclick)
        document.getElementById('emailModalCloseX').addEventListener('click', closeEmailModal);
        document.getElementById('emailModalCancelBtn').addEventListener('click', closeEmailModal);
        document.getElementById('emailModalSendBtn').addEventListener('click', sendEmailModal);
        document.getElementById('emailModalAddBtn').addEventListener('click', addEmailRecipient);
        document.getElementById('emailModalNewAddr').addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                addEmailRecipient();
            }
        });

    </script>
