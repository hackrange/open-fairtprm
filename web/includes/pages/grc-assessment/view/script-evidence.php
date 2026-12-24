<?php /*
   grc-assessment.php: Page script, part 4: evidence, score displays, answered-question filters. Included in place;
   runs in the page's scope.
*/ ?>
    // ─── Evidence Functions ─────────────────────────────────────────────

    function loadEvidenceList(responseId) {
        var list = document.getElementById('ev-list-' + responseId);
        if (!list) return;
        var locked = !!list.closest('[data-locked]');
        list.innerHTML = '<li style="color:#9ca3af;font-style:italic;border:none;background:none;padding:2px 0;">' + <?php echo json_encode(t('grc-assessment.loading')); ?> + '</li>';

        fetch('api/grc-assessment-evidence-upload.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'list', response_id: responseId, csrf_token: _csrfToken })
        })
        .then(function(r) { return r.json(); })
        .then(function(resp) {
            syncCsrf(resp.csrf_token);
            if (!resp.success) { list.innerHTML = '<li style="color:#dc3545;border:none;background:none;padding:2px 0;">' + escHtml(resp.error || <?php echo json_encode(t('grc-assessment.js_error')); ?>) + '</li>'; return; }
            if (!resp.evidence || resp.evidence.length === 0) {
                list.innerHTML = '<li style="color:#9ca3af;font-style:italic;border:none;background:none;padding:2px 0;">' + <?php echo json_encode(t('grc-assessment.js_no_evidence')); ?> + '</li>';
                return;
            }
            var html = '';
            resp.evidence.forEach(function(ev) {
                var sizeKB = ev.file_size ? Math.round(ev.file_size / 1024) + ' KB' : '';
                html += '<li>';
                html += '<span class="ev-title" title="' + escHtml(ev.file_name || ev.title || '') + '">' + escHtml(ev.evidence_ref || '') + ' &mdash; ' + escHtml(ev.title || ev.file_name || '') + '</span>';
                html += '<span class="ev-meta">' + escHtml(ev.evidence_type || '') + (sizeKB ? ' · ' + sizeKB : '') + '</span>';
                if (!locked) html += '<button class="ev-remove" data-action="unlink-evidence" data-response-id="' + responseId + '" data-evidence-id="' + ev.id + '" title="' + <?php echo json_encode(t('grc-assessment.js_remove_link')); ?> + '">&times;</button>';
                html += '</li>';
            });
            list.innerHTML = html;
        })
        .catch(function() { list.innerHTML = '<li style="color:#dc3545;border:none;background:none;padding:2px 0;">' + <?php echo json_encode(t('grc-assessment.js_failed_load_evidence')); ?> + '</li>'; });
    }

    function uploadEvidence(responseId, btn) {
        var fileInput = document.getElementById('ev-file-' + responseId);
        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            alert(<?php echo json_encode(t('grc-assessment.js_select_file')); ?>);
            return;
        }
        var file = fileInput.files[0];
        if (file.size > 52428800) {
            alert(<?php echo json_encode(t('grc-assessment.js_file_too_large')); ?>);
            return;
        }

        btn.disabled = true;
        btn.textContent = <?php echo json_encode(t('grc-assessment.js_uploading')); ?>;

        var fd = new FormData();
        fd.append('action', 'upload');
        fd.append('response_id', responseId);
        fd.append('csrf_token', _csrfToken);
        fd.append('evidence_file', file);
        fd.append('title', file.name);

        fetch('api/grc-assessment-evidence-upload.php', {
            method: 'POST',
            body: fd
        })
        .then(function(r) { return r.json(); })
        .then(function(resp) {
            syncCsrf(resp.csrf_token);
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-assessment.upload')); ?>;
            if (resp.success) {
                fileInput.value = '';
                loadEvidenceList(responseId);
            } else {
                alert(<?php echo json_encode(t('grc-assessment.js_upload_error_prefix')); ?> + (resp.error || <?php echo json_encode(t('grc-assessment.js_unknown_error')); ?>));
            }
        })
        .catch(function(err) {
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-assessment.upload')); ?>;
            alert(<?php echo json_encode(t('grc-assessment.js_upload_failed_prefix')); ?> + err.message);
        });
    }

    function unlinkEvidence(responseId, evidenceId) {
        if (!confirm(<?php echo json_encode(t('grc-assessment.js_remove_evidence_link')); ?>)) return;

        fetch('api/grc-assessment-evidence-upload.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'unlink', response_id: responseId, evidence_id: evidenceId, csrf_token: _csrfToken })
        })
        .then(function(r) { return r.json(); })
        .then(function(resp) {
            syncCsrf(resp.csrf_token);
            if (resp.success) {
                loadEvidenceList(responseId);
            } else {
                alert(<?php echo json_encode(t('grc-assessment.js_unlink_error_prefix')); ?> + (resp.error || <?php echo json_encode(t('grc-assessment.js_unknown_error')); ?>));
            }
        });
    }

    function updateScoreDisplays(resp) {
        // Update CSF Maturity Score
        var matEl = document.getElementById('csfMaturityScore');
        if (matEl && resp.overall_fairscore !== undefined) {
            var fs = resp.overall_fairscore !== null ? parseFloat(resp.overall_fairscore) : 0;
            matEl.textContent = resp.overall_fairscore !== null ? resp.overall_fairscore : '—';
            matEl.className = 'fairscore-big ' + (fs >= 3 ? 'fairscore-good' : (fs >= 2 ? 'fairscore-ok' : 'fairscore-low'));
        }
        // Update Compliance %
        var compEl = document.getElementById('compliancePct');
        if (compEl && resp.overall_compliance_pct !== undefined) {
            compEl.textContent = resp.overall_compliance_pct !== null ? resp.overall_compliance_pct : '—';
        }
        // Update domain tab score badges
        if (resp.domain_scores) {
            resp.domain_scores.forEach(function(ds) {
                var badge = document.querySelector('.domain-score-badge[data-domain-code="' + ds.domain_code + '"]');
                if (badge) {
                    if (ds.average_score !== null) {
                        var c = ds.average_score >= 3 ? '#28a745' : (ds.average_score >= 2 ? '#f59e0b' : '#dc3545');
                        badge.style.background = c;
                        badge.textContent = ds.average_score;
                        badge.style.display = '';
                    } else {
                        badge.style.display = 'none';
                    }
                }
            });
        }
    }

    function escHtml(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    // ─── Hide/Show Answered Questions ───────────────────────────────────
    var _activeFilter = 'all'; // 'all', 'audited', 'unanswered'

    function resetAllCards() {
        document.querySelectorAll('.question-card').forEach(function(card) {
            card.style.display = '';
            card.style.border = '';
            card.style.boxShadow = '';
        });
    }

    function toggleAnsweredQuestions() {
        if (_activeFilter === 'audited') {
            // Already showing audited, go back to all
            _activeFilter = 'all';
            resetAllCards();
        } else {
            // Show ONLY validated questions, hide everything else
            _activeFilter = 'audited';
            document.querySelectorAll('.question-card').forEach(function(card) {
                if (card.getAttribute('data-validated') === '1') {
                    card.style.display = '';
                    card.style.border = '2px solid #28a745';
                    card.style.boxShadow = '0 0 8px rgba(40,167,69,0.3)';
                } else {
                    card.style.display = 'none';
                    card.style.border = '';
                    card.style.boxShadow = '';
                }
            });
        }
        updateFilterButtons();
        updateFilterInfo();
    }

    function showUnansweredOnly() {
        if (_activeFilter === 'unanswered') {
            // Already showing unanswered, go back to all
            _activeFilter = 'all';
            resetAllCards();
        } else {
            // Show ONLY unanswered questions, hide everything else
            _activeFilter = 'unanswered';
            document.querySelectorAll('.question-card').forEach(function(card) {
                if (card.getAttribute('data-answered') === '0') {
                    card.style.display = '';
                    card.style.border = '2px solid #f59e0b';
                    card.style.boxShadow = '0 0 8px rgba(245,158,11,0.3)';
                } else {
                    card.style.display = 'none';
                    card.style.border = '';
                    card.style.boxShadow = '';
                }
            });
            // Scroll to first unanswered
            var first = document.querySelector('.question-card[data-answered="0"]');
            if (first) first.scrollIntoView({behavior: 'smooth', block: 'center'});
        }
        updateFilterButtons();
        updateFilterInfo();
    }

    function updateFilterButtons() {
        var aBtn = document.getElementById('toggleAnsweredBtn');
        var uBtn = document.getElementById('showUnansweredBtn');
        if (aBtn) {
            if (_activeFilter === 'audited') {
                aBtn.textContent = <?php echo json_encode(t('grc-assessment.show_all_questions')); ?>;
                aBtn.className = 'btn btn-sm btn-success';
            } else {
                aBtn.textContent = <?php echo json_encode(t('grc-assessment.show_audited')); ?>;
                aBtn.className = 'btn btn-sm btn-outline';
            }
            aBtn.style.display = (_activeFilter === 'unanswered') ? 'none' : '';
        }
        if (uBtn) {
            if (_activeFilter === 'unanswered') {
                uBtn.textContent = <?php echo json_encode(t('grc-assessment.show_all_questions')); ?>;
                uBtn.className = 'btn btn-sm btn-info';
            } else {
                uBtn.textContent = <?php echo json_encode(t('grc-assessment.js_show_unanswered_questions')); ?>;
                uBtn.className = 'btn btn-sm btn-warning';
            }
            uBtn.style.display = (_activeFilter === 'audited') ? 'none' : '';
        }
    }

    function updateFilterInfo() {
        var visible = document.querySelectorAll('.question-card:not([style*="display: none"]):not([style*="display:none"])');
        // A domain with nothing to show keeps no heading, and an empty page says why
        document.querySelectorAll('.domain-group').forEach(function(g) {
            g.style.display = g.querySelector('.question-card:not([style*="display: none"])') ? '' : 'none';
        });
        document.getElementById('filterEmpty').hidden = !(_activeFilter === 'audited' && visible.length === 0);
        var total = document.querySelectorAll('.question-card').length;
        var info = document.getElementById('hideAnsweredInfo');
        var countEl = document.getElementById('hiddenCount');
        if (info && countEl) {
            if (_activeFilter !== 'all') {
                countEl.textContent = visible.length;
                info.style.display = '';
            } else {
                info.style.display = 'none';
            }
        }
    }

    // No persistent filter state — always start showing all questions
})();
</script>
