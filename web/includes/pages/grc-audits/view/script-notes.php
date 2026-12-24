<?php /*
   grc-audits.php: Page script, part 1: notes modal and evidence. Included in place; runs in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
(function() {
    var _notesReqId = 0;
    var _notesReqRef = '';
    var _notesReqTitle = '';
    var _auditId = <?php echo json_encode($viewId ?? 0); ?>;
    var _frameworkCode = <?php echo json_encode($auditDetail['framework_code'] ?? ''); ?>;
    var _frameworkName = <?php echo json_encode($auditDetail['framework_name'] ?? ''); ?>;
    var _readOnly = <?php echo json_encode((bool)($readOnly ?? false)); ?>;
    var _csrfToken = <?php echo json_encode($csrfToken ?? ''); ?>;
    var _reqDetailCache = {};
    var _aiEnabled = <?php echo json_encode((bool)($aiEnabled ?? false)); ?>;

    // --- Example notes generator ---
    function generateExampleNotes(reqRef, reqTitle) {
        var examples = {
            'CC': 'Reviewed organizational controls for ' + reqTitle + '. Verified that management has established policies and procedures to support this requirement. Inspected documentation and interviewed key personnel to confirm operational effectiveness. [Describe specific evidence reviewed and any gaps identified.]',
            'A1': 'Evaluated availability controls for ' + reqTitle + '. Confirmed that systems and infrastructure are designed to meet availability commitments. Reviewed uptime metrics, failover procedures, and disaster recovery testing results. [Describe specific findings.]',
            'C1': 'Assessed confidentiality controls for ' + reqTitle + '. Verified that data classification policies are in place and enforced. Inspected access controls, encryption configurations, and data handling procedures. [Describe specific evidence.]',
            'PI': 'Reviewed processing integrity controls for ' + reqTitle + '. Confirmed that data processing is complete, valid, accurate, and timely. Inspected input validation, error handling, and reconciliation procedures. [Describe specific findings.]',
            'P1': 'Evaluated privacy controls for ' + reqTitle + '. Verified that personal information is collected, used, retained, and disclosed in conformity with privacy commitments. Reviewed consent mechanisms and data subject request procedures. [Describe specific evidence.]',
        };
        // Match prefix from requirement ref
        var prefix = reqRef.replace(/[^A-Za-z]/g, '').substring(0, 2).toUpperCase();
        if (examples[prefix]) return examples[prefix];
        // Generic fallback
        return 'Assessed requirement ' + reqRef + ' - ' + reqTitle + '. Reviewed applicable policies, procedures, and supporting documentation. Evaluated the design and operating effectiveness of controls. [Describe the specific evidence reviewed, testing performed, personnel interviewed, and any observations or gaps identified.]';
    }

    // --- Notes Modal ---
    function openNotesModal(reqId, reqRef, reqTitle) {
        _notesReqId = reqId;
        _notesReqRef = reqRef;
        _notesReqTitle = reqTitle;
        var hidden = document.getElementById('notes-val-' + reqId);
        var val = hidden ? hidden.value : '';
        document.getElementById('notesModalTitle').textContent = reqRef + ' - ' + <?php echo json_encode(t('grc-audits.notes_word')); ?>;
        document.getElementById('notesModalRef').textContent = reqTitle;
        var ta = document.getElementById('notesTextarea');
        // If no notes yet, pre-populate with example text
        if (!val.trim()) {
            ta.value = generateExampleNotes(reqRef, reqTitle);
        } else {
            ta.value = val;
        }
        ta.readOnly = _readOnly;
        document.getElementById('refinePreview').style.display = 'none';
        var refineBtn = document.getElementById('refineBtn');
        if (refineBtn) refineBtn.style.display = _readOnly ? 'none' : '';
        document.querySelector('[data-action="save-notes"]').style.display = _readOnly ? 'none' : '';
        document.getElementById('createFindingBtn').style.display = _readOnly ? 'none' : '';
        document.getElementById('evidenceUploadRow').style.display = _readOnly ? 'none' : '';
        document.getElementById('evidenceLinkRow').style.display = _readOnly ? 'none' : '';
        document.getElementById('evidenceFileInput').value = '';
        document.getElementById('evidenceLinkUrl').value = '';
        document.getElementById('evidenceLinkTitle').value = '';
        document.getElementById('notesModal').classList.add('active');
        if (!_readOnly) ta.focus();
        document.getElementById('controlActionRow').style.display = _readOnly ? 'none' : '';
        // Load controls and evidence for this requirement
        loadControls(reqId);
        loadEvidence(reqId);
    }

    function closeNotesModal() {
        document.getElementById('notesModal').classList.remove('active');
        _notesReqId = 0;
    }

    function saveNotes() {
        var val = document.getElementById('notesTextarea').value;
        var hidden = document.getElementById('notes-val-' + _notesReqId);
        if (hidden) hidden.value = val;
        var btn = hidden ? hidden.nextElementSibling : null;
        if (btn && btn.classList.contains('btn-notes')) {
            if (val.trim()) {
                btn.textContent = <?php echo json_encode(t('grc-audits.edit_notes')); ?>;
                btn.classList.add('has-notes');
                btn.title = val;
            } else {
                btn.textContent = <?php echo json_encode(t('grc-audits.add_notes')); ?>;
                btn.classList.remove('has-notes');
                btn.title = <?php echo json_encode(t('grc-audits.add_notes_title')); ?>;
            }
        }
        closeNotesModal();
    }

    function refineNotes() {
        var notes = document.getElementById('notesTextarea').value.trim();
        if (!notes) { alert(<?php echo json_encode(t('grc-audits.js_enter_notes_first')); ?>); return; }
        var btn = document.getElementById('refineBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-sm"></span> ' + <?php echo json_encode(t('grc-audits.refining')); ?>;
        var statusSelect = document.querySelector('select[name="assessments[' + _notesReqId + ']"]');
        var assessmentStatus = statusSelect ? statusSelect.value : '';
        fetch('api/grc-refine-notes.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ csrf_token: _csrfToken, notes: notes, requirement_ref: _notesReqRef, requirement_title: _notesReqTitle, assessment_status: assessmentStatus })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.csrf_token) _csrfToken = data.csrf_token;
            if (data.queued && data.job_id) {
                (function pollJob() {
                    setTimeout(function() {
                        fetch('api/ai-job-status.php?id=' + data.job_id).then(function(r) { return r.json(); }).then(function(poll) {
                            if (poll.csrf_token) _csrfToken = poll.csrf_token;
                            if (poll.status === 'completed' && poll.result) {
                                btn.disabled = false; btn.innerHTML = <?php echo json_encode(t('grc-audits.refine_with_ai')); ?>;
                                var refined = poll.result.refined || poll.result.content || '';
                                document.getElementById('refinePreviewText').textContent = refined;
                                document.getElementById('refinePreview').style.display = 'block';
                            } else if (poll.status === 'failed') {
                                btn.disabled = false; btn.innerHTML = <?php echo json_encode(t('grc-audits.refine_with_ai')); ?>; alert('Error: ' + (poll.error || 'Failed'));
                            } else { pollJob(); }
                        }).catch(function() { btn.disabled = false; btn.innerHTML = <?php echo json_encode(t('grc-audits.refine_with_ai')); ?>; });
                    }, 3000);
                })();
                return;
            }
            btn.disabled = false;
            btn.innerHTML = <?php echo json_encode(t('grc-audits.refine_with_ai')); ?>;
            if (data.error) { alert('Error: ' + data.error); return; }
            document.getElementById('refinePreviewText').textContent = data.refined;
            document.getElementById('refinePreview').style.display = 'block';
        })
        .catch(function(err) { btn.disabled = false; btn.innerHTML = <?php echo json_encode(t('grc-audits.refine_with_ai')); ?>; alert('Request failed: ' + err.message); });
    }

    // --- Evidence Functions ---
    function renderEvidenceList(items) {
        var list = document.getElementById('evidenceList');
        if (!items || items.length === 0) {
            list.innerHTML = '<li style="color:#9ca3af;border:none;background:none;padding:4px 0;font-style:italic;">' + <?php echo json_encode(t('grc-audits.no_evidence_attached')); ?> + '</li>';
            return;
        }
        var html = '';
        for (var i = 0; i < items.length; i++) {
            var ev = items[i];
            var isLink = !!ev.external_url;
            var icon = isLink ? '&#128279;' : (ev.evidence_type === 'screenshot' ? '&#128247;' : '&#128196;');
            var size = ev.file_size ? ' (' + formatFileSize(ev.file_size) + ')' : '';
            var meta = isLink ? ev.external_url : (ev.file_name || ev.evidence_type);
            html += '<li>';
            html += '<span class="ev-icon">' + icon + '</span>';
            html += '<span class="ev-info">';
            if (isLink) {
                html += '<a href="' + escapeHtml(ev.external_url) + '" target="_blank" rel="noopener" style="color:#3b82f6;font-weight:500;font-size:12px;">' + escapeHtml(ev.evidence_ref + ' - ' + ev.title) + '</a><br>';
            } else {
                html += '<span class="ev-title">' + escapeHtml(ev.evidence_ref + ' - ' + ev.title) + '</span><br>';
            }
            html += '<span class="ev-meta">' + escapeHtml(meta) + size + '</span></span>';
            if (!_readOnly) {
                html += '<button type="button" class="ev-remove" data-action="unlink-evidence" data-evidence-id="' + ev.id + '" title="' + <?php echo json_encode(t('grc-audits.remove_link')); ?> + '">&times;</button>';
            }
            html += '</li>';
        }
        list.innerHTML = html;
    }

    function formatFileSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(1) + ' MB';
    }

    function escapeHtml(str) {
        var d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }

    function loadEvidence(reqId) {
        if (!_auditId) { renderEvidenceList([]); return; }
        fetch('api/grc-assessment-evidence.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ csrf_token: _csrfToken, action: 'list', audit_id: _auditId, requirement_id: reqId })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.csrf_token) _csrfToken = data.csrf_token;
            if (reqId !== _notesReqId) return;   // another requirement was opened meanwhile
            if (!data.success) { showListError('evidenceList', reqId, loadEvidence); return; }
            renderEvidenceList(data.evidence || []);
        })
        .catch(function() { showListError('evidenceList', reqId, loadEvidence); });
    }

    // A list that could not be read says so, with a retry. "Nothing linked" would be wrong.
    function showListError(listId, reqId, retry) {
        if (reqId !== _notesReqId) return;
        var li = document.createElement('li');
        li.className = 'list-load-error';
        li.setAttribute('role', 'alert');
        li.style.cssText = 'color:#991b1b;border:none;background:none;padding:4px 0;';
        li.textContent = <?php echo json_encode(t('grc-audits.list_load_failed')); ?> + ' ';
        var again = document.createElement('button');
        again.type = 'button';
        again.className = 'btn btn-sm btn-outline';
        again.textContent = <?php echo json_encode(t('grc-audits.try_again')); ?>;
        again.addEventListener('click', function() { retry(reqId); });
        li.appendChild(again);
        document.getElementById(listId).replaceChildren(li);
    }

    function uploadEvidence() {
        var fileInput = document.getElementById('evidenceFileInput');
        if (!fileInput.files || !fileInput.files[0]) { alert(<?php echo json_encode(t('grc-audits.js_select_file')); ?>); return; }
        var btn = document.querySelector('[data-action="upload-evidence"]');
        btn.disabled = true;
        btn.textContent = <?php echo json_encode(t('grc-audits.uploading')); ?>;
        var fd = new FormData();
        fd.append('evidence_file', fileInput.files[0]);
        fd.append('csrf_token', _csrfToken);
        fd.append('action', 'upload');
        fd.append('audit_id', _auditId);
        fd.append('requirement_id', _notesReqId);
        fetch('api/grc-assessment-evidence.php', {
            method: 'POST',
            body: fd
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.csrf_token) _csrfToken = data.csrf_token;
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-audits.upload')); ?>;
            if (data.error) { alert('Error: ' + data.error); return; }
            fileInput.value = '';
            renderEvidenceList(data.evidence || []);
        })
        .catch(function(err) { btn.disabled = false; btn.textContent = 'Upload'; alert('Upload failed: ' + err.message); });
    }

    function unlinkEvidence(evidenceId) {
        fetch('api/grc-assessment-evidence.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ csrf_token: _csrfToken, action: 'unlink', audit_id: _auditId, requirement_id: _notesReqId, evidence_id: evidenceId })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.csrf_token) _csrfToken = data.csrf_token;
            renderEvidenceList(data.evidence || []);
        })
        .catch(function(err) { alert('Failed to remove: ' + err.message); });
    }

    function linkEvidenceUrl() {
        var url = document.getElementById('evidenceLinkUrl').value.trim();
        if (!url) { alert(<?php echo json_encode(t('grc-audits.js_enter_url')); ?>); return; }
        if (!/^https?:\/\//i.test(url)) { alert(<?php echo json_encode(t('grc-audits.js_url_must_start')); ?>); return; }
        var title = document.getElementById('evidenceLinkTitle').value.trim();
        var btn = document.querySelector('[data-action="link-evidence-url"]');
        btn.disabled = true;
        btn.textContent = <?php echo json_encode(t('grc-audits.adding')); ?>;
        fetch('api/grc-assessment-evidence.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                csrf_token: _csrfToken,
                action: 'add_link',
                audit_id: _auditId,
                requirement_id: _notesReqId,
                external_url: url,
                evidence_title: title
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.csrf_token) _csrfToken = data.csrf_token;
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-audits.add_link')); ?>;
            if (data.error) { alert('Error: ' + data.error); return; }
            document.getElementById('evidenceLinkUrl').value = '';
            document.getElementById('evidenceLinkTitle').value = '';
            renderEvidenceList(data.evidence || []);
        })
        .catch(function(err) { btn.disabled = false; btn.textContent = 'Add Link'; alert('Failed: ' + err.message); });
    }

