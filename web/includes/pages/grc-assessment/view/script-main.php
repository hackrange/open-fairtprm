<?php /*
   grc-assessment.php: Page script, part 1: setup, AI job polling, modals, event delegation, form handlers. Included
   in place; runs in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
(function() {
    var _csrfToken = <?php echo json_encode($csrfToken); ?>;
    var _assessmentId = <?php echo $viewId; ?>;
    var _aiEnabled = <?php echo json_encode($aiEnabled); ?>;
    var _saveTimeout = null;
    // Filter state managed by _activeFilter in toggle functions

    function syncCsrf(token) {
        if (!token) return;
        _csrfToken = token;
        document.querySelectorAll('input[name="csrf_token"]').forEach(function(el) { el.value = token; });
    }

    function pollAiJob(jobId, onComplete, onError) {
        var interval = setInterval(function() {
            fetch('api/ai-job-status.php?id=' + jobId)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.csrf_token) syncCsrf(data.csrf_token);
                if (data.status === 'completed' && data.result) {
                    clearInterval(interval);
                    onComplete(data.result);
                } else if (data.status === 'failed') {
                    clearInterval(interval);
                    onError(data.error || <?php echo json_encode(t('grc-assessment.js_processing_failed')); ?>);
                }
            })
            .catch(function() {
                clearInterval(interval);
                onError(<?php echo json_encode(t('grc-assessment.js_network_error')); ?>);
            });
        }, 3000);
    }

    // Question metadata for static (non-AI) guidance
    var _questionData = <?php
        $qMeta = [];
        if (!empty($responses)) {
            foreach ($responses as $r) {
                $qMeta[$r['question_id']] = [
                    'ref' => $r['question_ref'],
                    'text' => $r['question_text'],
                    'guidance' => $r['guidance'] ?? '',
                    'control_examples' => $r['control_examples'] ?? '',
                    'maturity_1' => $r['maturity_1_desc'] ?? '',
                    'maturity_2' => $r['maturity_2_desc'] ?? '',
                    'maturity_3' => $r['maturity_3_desc'] ?? '',
                    'maturity_4' => $r['maturity_4_desc'] ?? '',
                ];
            }
        }
        echo json_encode($qMeta);
    ?>;
    var maturityLabels     = <?php $mc = getMaturityConfig(); echo json_encode($mc['labels']); ?>;
    var maturityLevelCount = <?php echo $mc['level_count']; ?>;
    var maturityColors     = {1:'#dc3545',2:'#f59e0b',3:'#3b82f6',4:'#28a745',5:'#7c3aed'};

    // Modal helpers
    function openModal(id) { document.getElementById(id).classList.add('active'); }
    function closeModal(id) { document.getElementById(id).classList.remove('active'); }

    function highlightDupMode() {
        var radios = document.querySelectorAll('input[name="duplicate_mode"]');
        radios.forEach(function(r) {
            var lbl = r.closest('label');
            if (lbl) lbl.style.borderColor = r.checked ? '#f59e0b' : '#e5e7eb';
        });
    }
    document.querySelectorAll('input[name="duplicate_mode"]').forEach(function(r) {
        r.addEventListener('change', highlightDupMode);
    });
    highlightDupMode();

    // Event delegation
    document.addEventListener('click', function(e) {
        var btn = e.target.closest('[data-action]');
        if (!btn) return;
        var action = btn.getAttribute('data-action');

        switch (action) {
            case 'open-create-assessment':
                openModal('createAssessmentOverlay');
                break;
            case 'close-create-assessment':
                closeModal('createAssessmentOverlay');
                break;
            case 'duplicate-assessment':
                document.getElementById('duplicateAssessmentId').value = btn.getAttribute('data-id');
                document.getElementById('duplicateAssessmentTitle').textContent = btn.getAttribute('data-title');
                // Reset to template mode default
                var tmplRadio = document.querySelector('input[name="duplicate_mode"][value="template"]');
                if (tmplRadio) { tmplRadio.checked = true; highlightDupMode(); }
                openModal('duplicateAssessmentOverlay');
                break;
            case 'close-duplicate':
                closeModal('duplicateAssessmentOverlay');
                break;
            case 'open-edit-assessment':
                openModal('editAssessmentOverlay');
                break;
            case 'close-edit-assessment':
                closeModal('editAssessmentOverlay');
                break;
            case 'open-task':
                document.getElementById('taskQuestionId').value = btn.getAttribute('data-question-id');
                document.getElementById('taskTitle').value = <?php echo json_encode(t('grc-assessment.js_evidence_action_prefix')); ?> + btn.getAttribute('data-question-ref');
                openModal('taskOverlay');
                break;
            case 'close-task':
                closeModal('taskOverlay');
                break;
            case 'submit-task':
                submitTask();
                break;
            case 'open-risk':
                document.getElementById('riskQuestionId').value = btn.getAttribute('data-question-id');
                var qRef = btn.getAttribute('data-question-ref');
                var qText = btn.getAttribute('data-question-text');
                document.getElementById('riskTitle').value = qRef + ': ' + qText;
                document.getElementById('riskDescription').value = '';
                document.getElementById('riskCategory').value = 'compliance';
                document.getElementById('riskStatus').value = 'identified';
                document.getElementById('riskLikelihood').value = 'possible';
                document.getElementById('riskImpact').value = 'moderate';
                document.getElementById('riskOwner').value = '';
                openModal('riskOverlay');
                break;
            case 'close-risk':
                closeModal('riskOverlay');
                break;
            case 'submit-risk':
                submitRisk();
                break;
            case 'delete-task':
                var dtId = parseInt(btn.getAttribute('data-task-id'));
                var dtRef = btn.getAttribute('data-task-ref');
                if (confirm(<?php echo json_encode(t('grc-assessment.js_delete_task_prefix')); ?> + dtRef + <?php echo json_encode(t('grc-assessment.js_delete_task_suffix')); ?>)) {
                    fetch('api/grc-unified-assessment.php', {
                        method: 'POST', headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'delete_task', task_id: dtId, csrf_token: _csrfToken })
                    }).then(function(r) { return r.json(); }).then(function(resp) {
                        syncCsrf(resp.csrf_token);
                        if (resp.success) {
                            var row = document.getElementById('task-row-' + dtId);
                            if (row) row.remove();
                        } else { alert(resp.error || <?php echo json_encode(t('grc-assessment.js_failed_delete_task')); ?>); }
                    });
                }
                break;
            case 'show-frameworks':
                showQuestionDetail(parseInt(btn.getAttribute('data-question-id')));
                break;
            case 'close-frameworks':
                closeModal('frameworkOverlay');
                break;
            case 'recalculate':
                recalculateScores();
                break;
            case 'generate-report':
                generateReport(btn);
                break;
            case 'validate-response':
                validateResponse(parseInt(btn.getAttribute('data-response-id')), btn.getAttribute('data-status'));
                break;
            case 'upload-evidence':
                uploadEvidence(parseInt(btn.getAttribute('data-response-id')), btn);
                break;
            case 'unlink-evidence':
                unlinkEvidence(parseInt(btn.getAttribute('data-response-id')), parseInt(btn.getAttribute('data-evidence-id')));
                break;
            case 'get-guidance':
                getGuidance(parseInt(btn.getAttribute('data-question-id')), btn);
                break;
            case 'close-guidance':
                var gp = document.getElementById('guidance-' + btn.getAttribute('data-question-id'));
                if (gp) gp.style.display = 'none';
                break;
            case 'assistant-rewrite':
                assistantRewrite(parseInt(btn.getAttribute('data-question-id')), btn);
                break;
            case 'accept-rewrite':
                acceptRewrite(parseInt(btn.getAttribute('data-question-id')));
                break;
            case 'discard-rewrite':
                var rp = document.getElementById('rewrite-preview-' + btn.getAttribute('data-question-id'));
                if (rp) rp.remove();
                break;
            case 'modal-assist':
                modalAssist(btn.getAttribute('data-target'), btn.getAttribute('data-field'), btn);
                break;
            case 'accept-modal-assist':
                acceptModalAssist(btn.getAttribute('data-target'));
                break;
            case 'discard-modal-assist':
                var mp = document.getElementById('modal-assist-preview-' + btn.getAttribute('data-target'));
                if (mp) mp.remove();
                break;
            case 'explain-further':
                explainFurther(parseInt(btn.getAttribute('data-question-id')), btn);
                break;
            case 'toggle-answered':
                toggleAnsweredQuestions();
                break;
            case 'show-unanswered':
                showUnansweredOnly();
                break;
        }
    });

    // Reassign task handler
    document.querySelectorAll('[data-action="reassign-task"]').forEach(function(sel) {
        sel.addEventListener('change', function() {
            var taskId = parseInt(this.getAttribute('data-task-id'));
            var newUserId = parseInt(this.value);
            if (!newUserId) return;
            var selectedText = this.options[this.selectedIndex].text;
            fetch('api/grc-unified-assessment.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'reassign_task', task_id: taskId, assigned_to: newUserId, csrf_token: _csrfToken })
            }).then(function(r) { return r.json(); }).then(function(resp) {
                syncCsrf(resp.csrf_token);
                if (resp.success) {
                    var label = document.getElementById('task-assignee-' + taskId);
                    if (label) label.textContent = selectedText;
                    sel.value = '';
                } else { alert(resp.error || <?php echo json_encode(t('grc-assessment.js_failed_reassign_task')); ?>); }
            });
        });
    });

    // Update task status handler (Start Working / Mark Complete)
    document.querySelectorAll('[data-action="update-task-status"]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var taskId = parseInt(this.getAttribute('data-task-id'));
            var newStatus = this.getAttribute('data-status');
            var label = newStatus === 'completed' ? 'complete' : 'start';
            if (!confirm(<?php echo json_encode(t('grc-assessment.js_mark_task_as')); ?> + newStatus.replace('_', ' ') + '?')) return;
            btn.disabled = true;
            fetch('api/grc-unified-assessment.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'update_task', task_id: taskId, status: newStatus, csrf_token: _csrfToken })
            }).then(function(r) { return r.json(); }).then(function(resp) {
                syncCsrf(resp.csrf_token);
                if (resp.success) {
                    var row = document.getElementById('task-row-' + taskId);
                    if (newStatus === 'completed') {
                        if (row) { row.style.opacity = '0.6'; }
                        // Remove action buttons
                        var actions = row ? row.querySelector('[style*="border-top"]') : null;
                        if (actions) actions.innerHTML = '<span style="font-size:12px;color:#065f46;font-weight:500;">' + <?php echo json_encode(t('grc-assessment.js_completed')); ?> + '</span>';
                    } else {
                        // Refresh to show updated status
                        location.reload();
                    }
                } else {
                    alert(resp.error || <?php echo json_encode(t('grc-assessment.js_failed_update_task')); ?>);
                    btn.disabled = false;
                }
            }).catch(function() { btn.disabled = false; });
        });
    });

    // Close modals on overlay click (except edit-assessment modal — requires explicit Cancel/X)
    document.querySelectorAll('.grc-modal-overlay').forEach(function(overlay) {
        overlay.addEventListener('click', function(e) {
            if (e.target === overlay && overlay.id !== 'editAssessmentOverlay') {
                overlay.classList.remove('active');
            }
        });
    });

    // Maturity button click
    document.querySelectorAll('.maturity-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var qid = this.dataset.question;
            var rating = this.dataset.rating;
            var group = this.closest('.maturity-btn-group');

            group.querySelectorAll('.maturity-btn').forEach(function(b) {
                b.className = 'maturity-btn';
            });
            if (rating === 'na') {
                this.className = 'maturity-btn active m-na';
            } else {
                this.className = 'maturity-btn active m-' + rating;
            }

            var data = { action: 'save_response', assessment_id: _assessmentId, question_id: parseInt(qid), csrf_token: _csrfToken };

            if (rating === 'na') {
                data.conformity_status = 'not_applicable';
                data.maturity_rating = '';
                var sel = document.querySelector('.conformity-select[data-question="' + qid + '"]');
                if (sel) sel.value = 'not_applicable';
            } else {
                data.maturity_rating = parseInt(rating);
                var notesEl = document.querySelector('.notes-textarea[data-question="' + qid + '"]');
                if (notesEl) data.notes = notesEl.value;
            }

            saveResponse(data);
        });
    });

    // Conformity dropdown change
    document.querySelectorAll('.conformity-select').forEach(function(sel) {
        sel.addEventListener('change', function() {
            var qid = this.dataset.question;
            var data = {
                action: 'save_response', assessment_id: _assessmentId, question_id: parseInt(qid),
                csrf_token: _csrfToken, conformity_status: this.value
            };
            var notesEl = document.querySelector('.notes-textarea[data-question="' + qid + '"]');
            if (notesEl) data.notes = notesEl.value;
            saveResponse(data);
        });
    });

    // Notes auto-save with debounce
    document.querySelectorAll('.notes-textarea').forEach(function(ta) {
        ta.addEventListener('input', function() {
            var qid = this.dataset.question;
            var textarea = this;
            clearTimeout(_saveTimeout);
            _saveTimeout = setTimeout(function() {
                var data = {
                    action: 'save_response', assessment_id: _assessmentId, question_id: parseInt(qid),
                    csrf_token: _csrfToken, notes: textarea.value
                };
                saveResponse(data);
            }, 2000);
        });
    });

    // Toggle notes panel + load evidence
    document.querySelectorAll('.notes-toggle').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var panel = document.getElementById('notes-' + this.dataset.question);
            if (panel) {
                var showing = panel.style.display === 'none';
                panel.style.display = showing ? 'block' : 'none';
                if (showing) {
                    var evSection = panel.querySelector('.evidence-section');
                    if (evSection) loadEvidenceList(parseInt(evSection.getAttribute('data-response-id')));
                }
            }
        });
    });

    // Scope dropdown: show/hide "Add New" fields
    ['createScopeSelect', 'editScopeSelect'].forEach(function(selId) {
        var sel = document.getElementById(selId);
        if (!sel) return;
        var fieldsId = selId.replace('ScopeSelect', 'NewScopeFields');
        sel.addEventListener('change', function() {
            var fields = document.getElementById(fieldsId);
            if (fields) fields.style.display = this.value === '__new__' ? 'block' : 'none';
        });
    });

    // Form confirm dialogs (CSP-safe)
    document.addEventListener('submit', function(e) {
        var btn = e.submitter;
        if (btn && btn.hasAttribute('data-confirm')) {
            if (!confirm(btn.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        }
    });

