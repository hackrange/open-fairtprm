<?php /*
   grc-assessment.php: Page script, part 2: saving responses, scores, report, tasks, risks, modal assistant,
   autosave. Included in place; runs in the page's scope.
*/ ?>
    // A note is sent only when it differs from what the server has (the loaded text, then the last saved one).
    // Sending an untouched note would put the viewer's name on somebody else's answer.
    function noteBox(qid) {
        return document.querySelector('.notes-textarea[data-question="' + qid + '"]');
    }
    function noteChanged(ta) {
        return ta.value !== (ta._savedNote === undefined ? ta.defaultValue : ta._savedNote);
    }
    function noteSaved(data) {
        var ta = noteBox(data.question_id);
        if (ta && data.notes !== undefined) ta._savedNote = data.notes;
    }
    function addChangedNote(data) {
        var ta = noteBox(data.question_id);
        if (ta && noteChanged(ta)) data.notes = ta.value;
    }

    function saveResponse(data, _retried) {
        data.csrf_token = _csrfToken;
        fetch('api/grc-unified-assessment.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(function(r) { return r.json(); })
        .then(function(resp) {
            syncCsrf(resp.csrf_token);
            // Auto-retry once on CSRF failure
            if (!resp.success && resp.error && resp.error.indexOf('CSRF') !== -1 && !_retried) {
                saveResponse(data, true);
                return;
            }
            if (resp.success && resp.progress) {
                var bar = document.getElementById('progressBar');
                if (bar) {
                    bar.style.width = resp.progress.progress_pct + '%';
                    bar.textContent = resp.progress.progress_pct + '%';
                }
                var progText = bar ? bar.parentElement.nextElementSibling : null;
                if (progText && resp.progress.answered !== undefined) {
                    progText.textContent = resp.progress.answered + ' ' + <?php echo json_encode(t('grc-assessment.of')); ?> + ' ' + resp.progress.total_questions + ' ' + <?php echo json_encode(t('grc-assessment.answered_lc')); ?>;
                }
            }
            // Update CSF Maturity and Compliance scores
            if (resp.success) {
                noteSaved(data);
                updateScoreDisplays(resp);
            }
            if (resp.success && data.question_id) showSavedAnswer(data.question_id, resp);
            if (!resp.success) {
                alert(<?php echo json_encode(t('grc-assessment.js_error_prefix')); ?> + (resp.error || <?php echo json_encode(t('grc-assessment.js_unknown_error')); ?>));
            }
            // Update answered state on the card
            if (resp.success && data.question_id) {
                var card = document.getElementById('q-' + data.question_id);
                if (card) {
                    var matBtn = card.querySelector('.maturity-btn.active:not(.m-na)');
                    var naBtn = card.querySelector('.maturity-btn.active.m-na');
                    var hasRating = !!(matBtn || naBtn);
                    var sel = card.querySelector('.conformity-select');
                    var hasConformity = sel && sel.value !== 'not_assessed';
                    card.setAttribute('data-answered', (hasRating || hasConformity) ? '1' : '0');
                }
            }
        })
        .catch(function(err) { console.error('Save error:', err); });
    }

    // Reload the page, but not over a note that is still waiting to be saved
    function reloadWhenSaved(tries) {
        var open = Array.prototype.some.call(document.querySelectorAll('.notes-textarea'), noteChanged);
        if (open && (tries || 0) < 10) setTimeout(function() { reloadWhenSaved((tries || 0) + 1); }, 500);
        else location.reload();
    }

    // The server works out the conformity from the rating, and a changed answer loses its validation: show both
    function showSavedAnswer(qid, resp) {
        var card = document.getElementById('q-' + qid);
        if (!card) return;
        var sel = card.querySelector('.conformity-select');
        if (sel && resp.conformity_status) sel.value = resp.conformity_status;
        var gap = card.querySelector('.gap-badge');
        if (gap) gap.hidden = ['non_conforming', 'partial'].indexOf(resp.conformity_status) === -1;
        if (resp.validation_status === 'pending') {
            card.setAttribute('data-validated', '0');
            card.querySelectorAll('.validated-badge, .rejected-badge').forEach(function(b) { b.remove(); });
        }
    }

    function recalculateScores() {
        fetch('api/grc-unified-assessment.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'calculate_scores', assessment_id: _assessmentId, csrf_token: _csrfToken })
        })
        .then(function(r) { return r.json(); })
        .then(function(resp) {
            syncCsrf(resp.csrf_token);
            if (resp.success) { location.reload(); }
            else { alert(<?php echo json_encode(t('grc-assessment.js_error_prefix')); ?> + (resp.error || <?php echo json_encode(t('grc-assessment.js_unknown_error')); ?>)); }
        });
    }

    function generateReport(btn) {
        // Redirect to Report Editor page where user can edit sections with AI before generating PDF
        window.location.href = 'grc-assessment-report.php?id=' + _assessmentId;
    }

    function showQuestionDetail(questionId) {
        document.getElementById('frameworkDetailBody').innerHTML = '<p style="color:#6b7280;">' + <?php echo json_encode(t('grc-assessment.loading')); ?> + '</p>';
        openModal('frameworkOverlay');

        fetch('api/grc-unified-assessment.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'get_question_detail', question_id: questionId, csrf_token: _csrfToken })
        })
        .then(function(r) { return r.json(); })
        .then(function(resp) {
            syncCsrf(resp.csrf_token);
            if (resp.success) {
                var html = '<h4 style="font-size:14px;margin:0 0 16px;">' + escHtml(resp.question.question_ref) + ' &mdash; ' + escHtml(resp.question.question_text) + '</h4>';
                html += '<table class="grc-table"><thead><tr><th>' + <?php echo json_encode(t('grc-assessment.col_framework')); ?> + '</th><th>' + <?php echo json_encode(t('grc-assessment.col_requirement')); ?> + '</th><th>' + <?php echo json_encode(t('grc-assessment.col_title')); ?> + '</th><th>' + <?php echo json_encode(t('grc-assessment.col_strength')); ?> + '</th></tr></thead><tbody>';
                resp.mappings.forEach(function(m) {
                    var sColors = {exact:'#28a745',strong:'#3b82f6',partial:'#f59e0b',related:'#6b7280'};
                    var sColor = sColors[m.mapping_strength] || '#6b7280';
                    html += '<tr><td>' + escHtml(m.framework_code || '') + '</td><td><code style="background:#f3f4f6;padding:2px 6px;border-radius:3px;">' + escHtml(m.requirement_ref || '') + '</code></td>';
                    html += '<td>' + escHtml(m.requirement_title || '') + '</td>';
                    html += '<td><span style="background:' + sColor + ';color:#fff;padding:2px 8px;border-radius:10px;font-size:11px;">' + escHtml(m.mapping_strength || '') + '</span></td></tr>';
                });
                html += '</tbody></table>';
                if (resp.mappings.length === 0) html += '<p style="color:#6b7280;">' + <?php echo json_encode(t('grc-assessment.js_no_mappings')); ?> + '</p>';
                document.getElementById('frameworkDetailBody').innerHTML = html;
            }
        });
    }

    function submitTask() {
        var data = {
            action: 'create_task', assessment_id: _assessmentId, csrf_token: _csrfToken,
            question_id: parseInt(document.getElementById('taskQuestionId').value) || null,
            task_title: document.getElementById('taskTitle').value,
            description: document.getElementById('taskDescription').value,
            task_type: document.getElementById('taskType').value,
            priority: document.getElementById('taskPriority').value,
            assigned_to: parseInt(document.getElementById('taskAssignedTo').value) || null,
            due_date: document.getElementById('taskDueDate').value
        };

        fetch('api/grc-unified-assessment.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(function(r) { return r.json(); })
        .then(function(resp) {
            syncCsrf(resp.csrf_token);
            if (resp.success) {
                closeModal('taskOverlay');
                alert(<?php echo json_encode(t('grc-assessment.js_task_prefix')); ?> + resp.ref + <?php echo json_encode(t('grc-assessment.js_task_created_suffix')); ?>);
                reloadWhenSaved();   // the task list and the Assigned badge come from the server
            } else {
                alert(<?php echo json_encode(t('grc-assessment.js_error_prefix')); ?> + (resp.error || <?php echo json_encode(t('grc-assessment.js_unknown_error')); ?>));
            }
        });
    }

    function submitRisk() {
        var data = {
            action: 'create_risk', assessment_id: _assessmentId, csrf_token: _csrfToken,
            question_id: parseInt(document.getElementById('riskQuestionId').value) || null,
            risk_title: document.getElementById('riskTitle').value,
            risk_description: document.getElementById('riskDescription').value,
            risk_category: document.getElementById('riskCategory').value,
            status: document.getElementById('riskStatus').value,
            likelihood: document.getElementById('riskLikelihood').value,
            impact: document.getElementById('riskImpact').value,
            owner_user_id: parseInt(document.getElementById('riskOwner').value) || null
        };

        fetch('api/grc-unified-assessment.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(function(r) { return r.json(); })
        .then(function(resp) {
            syncCsrf(resp.csrf_token);
            if (resp.success) {
                closeModal('riskOverlay');
                alert(<?php echo json_encode(t('grc-assessment.js_risk_prefix')); ?> + resp.risk_ref + <?php echo json_encode(t('grc-assessment.js_risk_logged_suffix')); ?>);
            } else {
                alert(<?php echo json_encode(t('grc-assessment.js_error_prefix')); ?> + (resp.error || <?php echo json_encode(t('grc-assessment.js_unknown_error')); ?>));
            }
        });
    }

    function validateResponse(responseId, status) {
        var notes = prompt(<?php echo json_encode(t('grc-assessment.js_validation_notes_prompt')); ?>);
        if (notes === null) return;
        fetch('api/grc-unified-assessment.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'validate_response', response_id: responseId, validation_status: status, validation_notes: notes, csrf_token: _csrfToken })
        })
        .then(function(r) { return r.json(); })
        .then(function(resp) {
            syncCsrf(resp.csrf_token);
            if (resp.success) { location.reload(); }
            else { alert(<?php echo json_encode(t('grc-assessment.js_error_prefix')); ?> + (resp.error || <?php echo json_encode(t('grc-assessment.js_unknown_error')); ?>)); }
        });
    }

    // ─── Modal Assistant (description/scope rewrite) ────────────────────

    function modalAssist(targetId, field, btn) {
        var ta = document.getElementById(targetId);
        if (!ta || !ta.value.trim()) {
            alert(<?php echo json_encode(t('grc-assessment.js_write_content_first')); ?>);
            return;
        }

        if (!_aiEnabled) {
            alert(<?php echo json_encode(t('grc-assessment.js_rewrite_not_configured')); ?>);
            return;
        }

        btn.disabled = true;
        btn.textContent = <?php echo json_encode(t('grc-assessment.js_rewriting')); ?>;

        var existing = document.getElementById('modal-assist-preview-' + targetId);
        if (existing) existing.remove();

        fetch('api/grc-unified-assessment.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'assistant_rewrite', text: ta.value,
                context: 'Cybersecurity assessment ' + field,
                field: field, csrf_token: _csrfToken
            })
        })
        .then(function(r) {
            if (!r.ok) {
                if (r.status === 429) throw new Error(<?php echo json_encode(t('grc-assessment.js_rate_limit')); ?>);
                throw new Error(<?php echo json_encode(t('grc-assessment.js_server_error_prefix')); ?> + r.status + ')');
            }
            return r.json();
        })
        .then(function(resp) {
            syncCsrf(resp.csrf_token);
            if (resp.queued && resp.job_id) {
                pollAiJob(resp.job_id, function(result) {
                    btn.disabled = false;
                    btn.textContent = <?php echo json_encode(t('grc-assessment.rewrite')); ?>;
                    resp = result;
                    resp.success = true;
                    handleModalRewriteResult(resp, btn, ta, targetId);
                }, function(err) {
                    btn.disabled = false;
                    btn.textContent = <?php echo json_encode(t('grc-assessment.rewrite')); ?>;
                    alert(err);
                });
                return;
            }
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-assessment.rewrite')); ?>;
            handleModalRewriteResult(resp, btn, ta, targetId);
        })
        .catch(function(err) {
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-assessment.rewrite')); ?>;
            alert(err.message || <?php echo json_encode(t('grc-assessment.js_connection_error')); ?>);
        });
    }

    function handleModalRewriteResult(resp, btn, ta, targetId) {
            if (resp.success && resp.content) {
                var preview = document.createElement('div');
                preview.className = 'rewrite-preview';
                preview.id = 'modal-assist-preview-' + targetId;
                preview.style.marginTop = '8px';
                preview.innerHTML = '<div class="evidence-section-label" style="margin-bottom:4px;color:#6d28d9;">' + <?php echo json_encode(t('grc-assessment.js_proposed_rewrite')); ?> + '</div>' +
                    '<div class="rewrite-text">' + escHtml(resp.content) + '</div>' +
                    '<div class="rewrite-actions" style="margin-top:6px;">' +
                    '<button type="button" class="btn btn-xs btn-success" data-action="accept-modal-assist" data-target="' + targetId + '">' + <?php echo json_encode(t('grc-assessment.js_accept')); ?> + '</button>' +
                    '<button type="button" class="btn btn-xs btn-outline" data-action="discard-modal-assist" data-target="' + targetId + '">' + <?php echo json_encode(t('grc-assessment.js_discard')); ?> + '</button>' +
                    '</div>';
                ta.parentNode.parentNode.insertBefore(preview, ta.parentNode.nextSibling);
            } else {
                alert(<?php echo json_encode(t('grc-assessment.js_rewrite_failed_prefix')); ?> + (resp.error || <?php echo json_encode(t('grc-assessment.js_unknown_error')); ?>));
            }
    }

    function acceptModalAssist(targetId) {
        var preview = document.getElementById('modal-assist-preview-' + targetId);
        var ta = document.getElementById(targetId);
        if (preview && ta) {
            var textEl = preview.querySelector('.rewrite-text');
            if (textEl) ta.value = textEl.textContent;
            preview.remove();
        }
    }

    // ─── Auto-save Timer (every 60 seconds) ────────────────────────────
    // Serializes saves to avoid CSRF token race conditions.

    var _autoSaving = false;
    if (_assessmentId > 0) {
        setInterval(function() {
            if (_autoSaving) return;
            // Collect the notes that are not saved yet (a save that failed, for example)
            var pending = [];
            document.querySelectorAll('.notes-textarea').forEach(function(ta) {
                if (!ta.readOnly && noteChanged(ta)) pending.push({ qid: parseInt(ta.dataset.question), notes: ta.value });
            });

            if (pending.length === 0) {
                // Just refresh the CSRF token
                fetch('api/grc-unified-assessment.php', {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'refresh_token', csrf_token: _csrfToken })
                })
                .then(function(r) { return r.json(); })
                .then(function(resp) { syncCsrf(resp.csrf_token); })
                .catch(function() {});
                return;
            }

            _autoSaving = true;
            // Save one at a time to keep CSRF tokens in sync
            function saveNext(index) {
                if (index >= pending.length) {
                    _autoSaving = false;
                    var indicator = document.getElementById('autosaveIndicator');
                    if (indicator) {
                        indicator.textContent = <?php echo json_encode(t('grc-assessment.js_saved_prefix')); ?> + new Date().toLocaleTimeString();
                        indicator.style.opacity = '1';
                        setTimeout(function() { indicator.style.opacity = '0.5'; }, 3000);
                    }
                    return;
                }
                var item = pending[index];
                fetch('api/grc-unified-assessment.php', {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'save_response', assessment_id: _assessmentId,
                        question_id: item.qid, csrf_token: _csrfToken, notes: item.notes
                    })
                })
                .then(function(r) { return r.json(); })
                .then(function(resp) {
                    syncCsrf(resp.csrf_token);
                    // Not saved: stop here, the note stays marked as changed and the next round sends it again
                    if (!resp.success) { _autoSaving = false; return; }
                    noteSaved({ question_id: item.qid, notes: item.notes });
                    saveNext(index + 1);
                })
                .catch(function() { _autoSaving = false; });
            }
            saveNext(0);
        }, 60000);
    }

