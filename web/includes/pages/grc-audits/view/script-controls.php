<?php /*
   grc-audits.php: Page script, part 2: controls, requirement detail, findings, event delegation. Included in place;
   runs in the page's scope.
*/ ?>
    // --- Control Functions ---
    function renderControlList(linked, available) {
        var list = document.getElementById('controlList');
        if (!linked || linked.length === 0) {
            list.innerHTML = '<li style="color:#9ca3af;border:none;background:none;padding:4px 0;font-style:italic;">' + <?php echo json_encode(t('grc-audits.no_controls_linked')); ?> + '</li>';
        } else {
            var html = '';
            for (var i = 0; i < linked.length; i++) {
                var c = linked[i];
                var statusLabel = c.implementation_status.replace(/_/g, ' ');
                statusLabel = statusLabel.charAt(0).toUpperCase() + statusLabel.slice(1);
                var typeLabel = c.control_type.charAt(0).toUpperCase() + c.control_type.slice(1);
                var catLabel = c.control_category.charAt(0).toUpperCase() + c.control_category.slice(1);
                html += '<li>';
                html += '<span class="ev-icon" style="font-size:13px;">&#9881;</span>';
                html += '<span class="ev-info"><span class="ev-title">' + escapeHtml(c.control_ref + ' - ' + c.title) + '</span><br>';
                html += '<span class="ev-meta">' + escapeHtml(typeLabel + ' / ' + catLabel + ' / ' + statusLabel) + '</span></span>';
                if (!_readOnly) {
                    html += '<button type="button" class="ev-remove" data-action="unlink-control" data-control-id="' + c.id + '" title="' + <?php echo json_encode(t('grc-audits.unlink_control')); ?> + '">&times;</button>';
                }
                html += '</li>';
            }
            list.innerHTML = html;
        }
        // Update the link dropdown
        var sel = document.getElementById('linkControlSelect');
        sel.innerHTML = '<option value="">' + <?php echo json_encode(t('grc-audits.link_existing_control')); ?> + '</option>';
        if (available) {
            for (var j = 0; j < available.length; j++) {
                var a = available[j];
                var opt = document.createElement('option');
                opt.value = a.id;
                opt.textContent = a.control_ref + ' - ' + a.title;
                sel.appendChild(opt);
            }
        }
    }

    function loadControls(reqId) {
        fetch('api/grc-assessment-control.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ csrf_token: _csrfToken, action: 'list', requirement_id: reqId })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.csrf_token) _csrfToken = data.csrf_token;
            if (reqId !== _notesReqId) return;   // another requirement was opened meanwhile
            if (!data.success) { showListError('controlList', reqId, loadControls); return; }
            renderControlList(data.linked || [], data.available || []);
        })
        .catch(function() { showListError('controlList', reqId, loadControls); });
    }

    function linkExistingControl() {
        var sel = document.getElementById('linkControlSelect');
        var controlId = parseInt(sel.value);
        if (!controlId) { alert(<?php echo json_encode(t('grc-audits.js_select_control')); ?>); return; }
        fetch('api/grc-assessment-control.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ csrf_token: _csrfToken, action: 'link', requirement_id: _notesReqId, control_id: controlId })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.csrf_token) _csrfToken = data.csrf_token;
            if (data.error) { alert('Error: ' + data.error); return; }
            renderControlList(data.linked || [], data.available || []);
        })
        .catch(function(err) { alert('Failed to link: ' + err.message); });
    }

    function unlinkControl(controlId) {
        fetch('api/grc-assessment-control.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ csrf_token: _csrfToken, action: 'unlink', requirement_id: _notesReqId, control_id: controlId })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.csrf_token) _csrfToken = data.csrf_token;
            renderControlList(data.linked || [], data.available || []);
        })
        .catch(function(err) { alert('Failed to unlink: ' + err.message); });
    }

    function openCreateControlModal() {
        var ctx = document.getElementById('createControlContext');
        ctx.textContent = <?php echo json_encode(t('grc-audits.for_requirement_prefix')); ?> + ' ' + _notesReqRef + ' - ' + _notesReqTitle;
        // Set non-AI defaults immediately (button always enabled)
        var fallbackTitle = _notesReqTitle;
        var fallbackDesc = 'This control addresses ' + _notesReqRef + ' (' + _notesReqTitle + '). [Describe the specific control activities, responsible parties, and how effectiveness is measured.]';
        document.getElementById('ccTitle').value = fallbackTitle;
        document.getElementById('ccDescription').value = fallbackDesc;
        document.getElementById('ccType').value = 'preventive';
        document.getElementById('ccCategory').value = 'technical';
        document.getElementById('ccStatus').value = 'planned';
        document.getElementById('ccFrequency').value = 'ad_hoc';
        document.getElementById('ccRiskLevel').value = 'medium';
        document.getElementById('ccNotes').value = '';
        document.getElementById('ccSaveBtn').disabled = false;
        document.getElementById('createControlModal').classList.add('active');

        if (_aiEnabled) {
            // Show AI loading indicator and fetch suggestions
            document.getElementById('ccAiStatus').style.display = 'block';
            fetch('api/grc-suggest-control.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    csrf_token: _csrfToken,
                    requirement_id: _notesReqId,
                    requirement_ref: _notesReqRef,
                    requirement_title: _notesReqTitle,
                    framework_code: _frameworkCode,
                    framework_name: _frameworkName
                })
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.csrf_token) _csrfToken = data.csrf_token;
                if (data.queued && data.job_id) {
                    (function pollJob() {
                        setTimeout(function() {
                            fetch('api/ai-job-status.php?id=' + data.job_id).then(function(r) { return r.json(); }).then(function(poll) {
                                if (poll.csrf_token) _csrfToken = poll.csrf_token;
                                if (poll.status === 'completed' && poll.result && poll.result.suggestion) {
                                    document.getElementById('ccAiStatus').style.display = 'none';
                                    var s = poll.result.suggestion;
                                    document.getElementById('ccTitle').value = s.title || fallbackTitle;
                                    document.getElementById('ccDescription').value = s.description || fallbackDesc;
                                    if (s.control_type) document.getElementById('ccType').value = s.control_type;
                                    if (s.control_category) document.getElementById('ccCategory').value = s.control_category;
                                    if (s.implementation_status) document.getElementById('ccStatus').value = s.implementation_status;
                                    if (s.frequency) document.getElementById('ccFrequency').value = s.frequency;
                                    if (s.risk_level) document.getElementById('ccRiskLevel').value = s.risk_level;
                                } else if (poll.status === 'failed') {
                                    document.getElementById('ccAiStatus').style.display = 'none';
                                } else { pollJob(); }
                            }).catch(function() { document.getElementById('ccAiStatus').style.display = 'none'; });
                        }, 3000);
                    })();
                    return;
                }
                document.getElementById('ccAiStatus').style.display = 'none';
                if (data.error) return;
                var s = data.suggestion;
                document.getElementById('ccTitle').value = s.title || fallbackTitle;
                document.getElementById('ccDescription').value = s.description || fallbackDesc;
                if (s.control_type) document.getElementById('ccType').value = s.control_type;
                if (s.control_category) document.getElementById('ccCategory').value = s.control_category;
                if (s.implementation_status) document.getElementById('ccStatus').value = s.implementation_status;
                if (s.frequency) document.getElementById('ccFrequency').value = s.frequency;
                if (s.risk_level) document.getElementById('ccRiskLevel').value = s.risk_level;
            })
            .catch(function() {
                document.getElementById('ccAiStatus').style.display = 'none';
            });
        } else {
            document.getElementById('ccAiStatus').style.display = 'none';
        }

        document.getElementById('ccTitle').focus();
    }

    function closeCreateControlModal() {
        document.getElementById('createControlModal').classList.remove('active');
    }

    function saveCreateControl() {
        var title = document.getElementById('ccTitle').value.trim();
        if (!title) { alert(<?php echo json_encode(t('grc-audits.js_title_required')); ?>); return; }
        var btn = document.getElementById('ccSaveBtn');
        btn.disabled = true;
        btn.textContent = <?php echo json_encode(t('grc-audits.creating')); ?>;
        fetch('api/grc-assessment-control.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                csrf_token: _csrfToken,
                action: 'create',
                requirement_id: _notesReqId,
                title: title,
                description: document.getElementById('ccDescription').value.trim(),
                control_type: document.getElementById('ccType').value,
                control_category: document.getElementById('ccCategory').value,
                implementation_status: document.getElementById('ccStatus').value,
                frequency: document.getElementById('ccFrequency').value,
                risk_level: document.getElementById('ccRiskLevel').value,
                notes: document.getElementById('ccNotes').value.trim()
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.csrf_token) _csrfToken = data.csrf_token;
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-audits.create_and_link')); ?>;
            if (data.error) { alert('Error: ' + data.error); return; }
            renderControlList(data.linked || [], data.available || []);
            closeCreateControlModal();
        })
        .catch(function(err) { btn.disabled = false; btn.textContent = <?php echo json_encode(t('grc-audits.create_and_link')); ?>; alert('Failed: ' + err.message); });
    }

    // --- Requirement Detail Modal ---
    function openRequirementDetail(reqId, reqRef, reqTitle, reqDesc) {
        document.getElementById('reqDetailTitle').textContent = reqRef + ' - ' + <?php echo json_encode(t('grc-audits.detail_word')); ?>;
        document.getElementById('reqDetailRef').textContent = reqRef;
        document.getElementById('reqDetailName').textContent = ' - ' + reqTitle;
        document.getElementById('reqDetailDesc').textContent = reqDesc || <?php echo json_encode(t('grc-audits.no_description_available')); ?>;
        document.getElementById('reqDetailModal').classList.add('active');
        if (_reqDetailCache[reqId]) {
            document.getElementById('reqDetailContent').innerHTML = _reqDetailCache[reqId];
            return;
        }
        if (!_aiEnabled || _readOnly) {
            // No AI, or a read-only auditor: the stored description only
            var noAiHtml = reqDesc ? '<p style="color:#374151;font-size:13px;">' + escapeHtml(reqDesc) + '</p>' : '<p style="color:#6b7280;font-style:italic;">' + <?php echo json_encode(t('grc-audits.no_additional_detail')); ?> + '</p>';
            _reqDetailCache[reqId] = noAiHtml;
            document.getElementById('reqDetailContent').innerHTML = noAiHtml;
            return;
        }
        document.getElementById('reqDetailContent').innerHTML = '<div style="text-align:center;padding:30px;color:#6b7280;"><span class="spinner-sm" style="border-color:#6b7280;border-top-color:transparent;"></span> ' + <?php echo json_encode(t('grc-audits.generating_req_details')); ?> + '</div>';
        fetch('api/grc-requirement-detail.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ csrf_token: _csrfToken, requirement_id: reqId })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.csrf_token) _csrfToken = data.csrf_token;
            if (data.error) { document.getElementById('reqDetailContent').innerHTML = '<p style="color:#6b7280;font-style:italic;">' + escapeHtml(data.error) + '</p>'; return; }
            if (data.queued && data.job_id) {
                (function pollJob() {
                    setTimeout(function() {
                        fetch('api/ai-job-status.php?id=' + data.job_id).then(function(r) { return r.json(); }).then(function(poll) {
                            if (poll.csrf_token) _csrfToken = poll.csrf_token;
                            if (poll.status === 'completed' && poll.result) {
                                _reqDetailCache[reqId] = poll.result.content;
                                document.getElementById('reqDetailContent').innerHTML = poll.result.content;
                            } else if (poll.status === 'failed') {
                                document.getElementById('reqDetailContent').innerHTML = '<p style="color:#dc3545;">' + escapeHtml(poll.error || 'Failed') + '</p>';
                            } else { pollJob(); }
                        }).catch(function() { document.getElementById('reqDetailContent').innerHTML = '<p style="color:#dc3545;">' + <?php echo json_encode(t('grc-audits.js_network_error')); ?> + '</p>'; });
                    }, 3000);
                })();
                return;
            }
            _reqDetailCache[reqId] = data.content;
            document.getElementById('reqDetailContent').innerHTML = data.content;
        })
        .catch(function(err) { document.getElementById('reqDetailContent').innerHTML = '<p style="color:#dc3545;">Request failed: ' + escapeHtml(err.message) + '</p>'; });
    }

    function closeReqDetailModal() {
        document.getElementById('reqDetailModal').classList.remove('active');
    }

    // --- Create Finding Functions ---
    function openCreateFindingModal() {
        var ctx = document.getElementById('createFindingContext');
        ctx.textContent = <?php echo json_encode(t('grc-audits.audit_finding_for_prefix')); ?> + ' ' + _notesReqRef + ' - ' + _notesReqTitle;
        document.getElementById('cfTitle').value = '';
        document.getElementById('cfDescription').value = '';
        document.getElementById('cfRecommendation').value = '';
        document.getElementById('cfSeverity').value = 'medium';
        document.getElementById('cfType').value = 'nonconformity';
        document.getElementById('cfDueDate').value = '';

        // Populate related controls from the linked controls in Notes modal
        var controlSelect = document.getElementById('cfControlId');
        controlSelect.innerHTML = '<option value="">-- None --</option>';
        var controlItems = document.querySelectorAll('#controlList li [data-action="unlink-control"]');
        controlItems.forEach(function(item) {
            var li = item.closest('li');
            var titleEl = li.querySelector('.ev-title');
            if (titleEl) {
                var opt = document.createElement('option');
                opt.value = item.getAttribute('data-control-id');
                opt.textContent = titleEl.textContent;
                controlSelect.appendChild(opt);
            }
        });

        document.getElementById('createFindingModal').classList.add('active');
        document.getElementById('cfTitle').focus();
    }

    function closeCreateFindingModal() {
        document.getElementById('createFindingModal').classList.remove('active');
    }

    function saveCreateFinding() {
        var title = document.getElementById('cfTitle').value.trim();
        if (!title) { alert(<?php echo json_encode(t('grc-audits.js_finding_title_required')); ?>); return; }
        var btn = document.getElementById('cfSaveBtn');
        btn.disabled = true;
        btn.textContent = <?php echo json_encode(t('grc-audits.creating')); ?>;
        fetch('api/grc-audit-finding.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                csrf_token: _csrfToken,
                action: 'create',
                audit_id: _auditId,
                title: title,
                description: document.getElementById('cfDescription').value.trim(),
                severity: document.getElementById('cfSeverity').value,
                finding_type: document.getElementById('cfType').value,
                control_id: document.getElementById('cfControlId').value || null,
                requirement_id: _notesReqId,
                due_date: document.getElementById('cfDueDate').value || null,
                recommendation: document.getElementById('cfRecommendation').value.trim()
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.csrf_token) _csrfToken = data.csrf_token;
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-audits.create_finding')); ?>;
            if (data.error) { alert('Error: ' + data.error); return; }
            alert(<?php echo json_encode(t('grc-audits.finding_created_prefix')); ?> + ' ' + data.finding_ref + ' ' + <?php echo json_encode(t('grc-audits.finding_created_suffix')); ?>);
            closeCreateFindingModal();
        })
        .catch(function(err) { btn.disabled = false; btn.textContent = 'Create Finding'; alert('Failed: ' + err.message); });
    }

    // --- Event delegation for all data-action buttons ---
    document.addEventListener('click', function(e) {
        var btn = e.target.closest('[data-action]');
        if (!btn) {
            // Close export dropdown when clicking outside
            if (!e.target.closest('.export-dropdown')) {
                document.querySelectorAll('.export-menu.show').forEach(function(m) { m.classList.remove('show'); });
            }
            return;
        }
        var action = btn.getAttribute('data-action');
        switch (action) {
            case 'open-notes':
                openNotesModal(parseInt(btn.getAttribute('data-req-id')), btn.getAttribute('data-req-ref'), btn.getAttribute('data-req-title'));
                break;
            case 'close-notes':
                closeNotesModal();
                break;
            case 'save-notes':
                saveNotes();
                break;
            case 'refine-notes':
                refineNotes();
                break;
            case 'accept-refine':
                document.getElementById('notesTextarea').value = document.getElementById('refinePreviewText').textContent;
                document.getElementById('refinePreview').style.display = 'none';
                break;
            case 'reject-refine':
                document.getElementById('refinePreview').style.display = 'none';
                break;
            case 'open-req-detail':
                openRequirementDetail(parseInt(btn.getAttribute('data-req-id')), btn.getAttribute('data-req-ref'), btn.getAttribute('data-req-title'), btn.getAttribute('data-req-desc'));
                break;
            case 'close-req-detail':
                closeReqDetailModal();
                break;
            case 'toggle-export':
                btn.nextElementSibling.classList.toggle('show');
                break;
            case 'upload-evidence':
                uploadEvidence();
                break;
            case 'link-evidence-url':
                linkEvidenceUrl();
                break;
            case 'unlink-evidence':
                unlinkEvidence(parseInt(btn.getAttribute('data-evidence-id')));
                break;
            case 'link-control':
                linkExistingControl();
                break;
            case 'unlink-control':
                unlinkControl(parseInt(btn.getAttribute('data-control-id')));
                break;
            case 'open-create-control':
                openCreateControlModal();
                break;
            case 'close-create-control':
                closeCreateControlModal();
                break;
            case 'save-create-control':
                saveCreateControl();
                break;
            case 'open-create-finding':
                openCreateFindingModal();
                break;
            case 'close-create-finding':
                closeCreateFindingModal();
                break;
            case 'save-create-finding':
                saveCreateFinding();
                break;
        }
    });

    // Auto-submit selects (CSP-safe replacement for inline onchange)
    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('auto-submit')) {
            var form = e.target.closest('form');
            if (form) form.submit();
        }
    });

    // Form confirm dialogs (CSP-safe replacement for inline onsubmit)
    document.addEventListener('submit', function(e) {
        var form = e.target.closest('form[data-confirm]');
        if (form) {
            if (!confirm(form.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        }
    });
})();
</script>
