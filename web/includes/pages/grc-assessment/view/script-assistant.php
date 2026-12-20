<?php /*
   grc-assessment.php: Page script, part 3: guidance, explain further, rewrite, markdown. Included in place; runs in
   the page's scope.
*/ ?>
    // ─── Assistant Functions ─────────────────────────────────────────────

    function getGuidance(questionId, btn) {
        var panel = document.getElementById('guidance-' + questionId);
        var content = document.getElementById('guidance-content-' + questionId);
        if (!panel || !content) return;

        panel.style.display = 'block';
        btn.disabled = true;

        if (!_aiEnabled) {
            // Static guidance from question catalog data
            btn.textContent = <?php echo json_encode(t('grc-assessment.assistant')); ?>;
            btn.disabled = false;
            content.innerHTML = buildStaticGuidance(questionId);
            return;
        }

        content.innerHTML = '<p style="color:#9ca3af;font-size:12px;font-style:italic;">' + <?php echo json_encode(t('grc-assessment.js_loading_guidance')); ?> + '</p>';
        btn.textContent = <?php echo json_encode(t('grc-assessment.loading')); ?>;

        fetch('api/grc-unified-assessment.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'assistant_guidance', question_id: questionId, csrf_token: _csrfToken })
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
                    btn.textContent = <?php echo json_encode(t('grc-assessment.assistant')); ?>;
                    if (result.content) {
                        content.innerHTML = markdownToHtml(result.content);
                    } else {
                        content.innerHTML = '<p style="color:#dc3545;font-size:12px;">' + <?php echo json_encode(t('grc-assessment.js_no_guidance_returned')); ?> + '</p>';
                    }
                }, function(err) {
                    btn.disabled = false;
                    btn.textContent = <?php echo json_encode(t('grc-assessment.assistant')); ?>;
                    content.innerHTML = '<p style="color:#dc3545;font-size:12px;">' + escHtml(err) + '</p>';
                });
                return;
            }
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-assessment.assistant')); ?>;
            if (resp.success && resp.content) {
                content.innerHTML = markdownToHtml(resp.content);
            } else {
                content.innerHTML = '<p style="color:#dc3545;font-size:12px;">' + escHtml(resp.error || <?php echo json_encode(t('grc-assessment.js_failed_get_guidance')); ?>) + '</p>';
            }
        })
        .catch(function(err) {
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-assessment.assistant')); ?>;
            content.innerHTML = '<p style="color:#dc3545;font-size:12px;">' + escHtml(err.message || <?php echo json_encode(t('grc-assessment.js_connection_error')); ?>) + '</p>';
        });
    }

    function buildStaticGuidance(questionId) {
        var q = _questionData[questionId];
        if (!q) return '<p style="color:#6b7280;font-size:12px;">No guidance data available for this question.</p>';

        var html = '';

        // Guidance overview
        if (q.guidance) {
            html += '<h2>Overview</h2><p>' + escHtml(q.guidance) + '</p>';
        }

        // Maturity levels explained
        html += '<h2>Maturity Levels</h2><ul>';
        for (var _i = 1; _i <= maturityLevelCount; _i++) {
            var _lbl = maturityLabels[_i] || ('Level ' + _i);
            html += '<li><strong>Level ' + _i + ' (' + escHtml(_lbl) + '):</strong> ' + escHtml(q['maturity_' + _i] || '') + '</li>';
        }
        html += '</ul>';

        // Control examples
        if (q.control_examples) {
            html += '<h2>Control Examples &amp; Potential Evidence</h2>';
            html += '<p>' + escHtml(q.control_examples) + '</p>';
        }

        // Auditor tips
        html += '<h2>Auditor Tips</h2><ul>';
        html += '<li>Review the maturity level descriptions above and select the level that best matches your organization\'s current practices.</li>';
        html += '<li>Look for documented policies, standard operating procedures, and evidence of consistent implementation.</li>';
        html += '<li>Consider whether controls are monitored, measured, and regularly improved.</li>';
        html += '<li>Attach supporting evidence (screenshots, policy documents, audit logs) to substantiate your rating.</li>';
        html += '</ul>';

        return html;
    }

    function explainFurther(questionId, btn) {
        var container = document.getElementById('explain-' + questionId);
        if (!container) return;

        // Toggle visibility if already populated
        if (container.innerHTML.trim() !== '' && container.style.display !== 'none') {
            container.style.display = 'none';
            return;
        }
        if (container.innerHTML.trim() !== '') {
            container.style.display = 'block';
            return;
        }

        if (!_aiEnabled) {
            // Static detailed explanation from question catalog data
            var q = _questionData[questionId];
            if (!q) {
                container.innerHTML = '<p style="color:#6b7280;font-size:12px;">No additional detail available.</p>';
                container.style.display = 'block';
                return;
            }
            var html = '<div class="guidance-content" style="font-size:12px;">';
            html += '<h2>Detailed Explanation: ' + escHtml(q.ref) + '</h2>';
            html += '<p><strong>Question:</strong> ' + escHtml(q.text) + '</p>';
            if (q.guidance) {
                html += '<p><strong>What this means:</strong> ' + escHtml(q.guidance) + '</p>';
            }
            html += '<h2>What Each Maturity Level Looks Like</h2>';
            html += '<div style="background:#fff;border:1px solid #e5e7eb;border-radius:6px;padding:10px;margin-bottom:8px;">';
            for (var _j = 1; _j <= maturityLevelCount; _j++) {
                var _c   = maturityColors[_j] || '#6b7280';
                var _l   = maturityLabels[_j] || ('Level ' + _j);
                var _d   = q['maturity_' + _j] || '';
                var _sep = (_j < maturityLevelCount) ? 'margin:0 0 6px;' : 'margin:0;';
                html += '<p style="' + _sep + '"><strong style="color:' + _c + ';">Level ' + _j + ' &mdash; ' + escHtml(_l) + ':</strong> ' + escHtml(_d) + '</p>';
            }
            html += '</div>';
            if (q.control_examples) {
                html += '<h2>Examples of Evidence to Look For</h2>';
                html += '<p>' + escHtml(q.control_examples) + '</p>';
            }
            html += '<h2>How to Assess This</h2><ul>';
            html += '<li>Start by identifying whether a formal, documented policy or procedure exists for this area.</li>';
            html += '<li>Check if the policy is actively enforced &mdash; are there audit logs, monitoring dashboards, or compliance reports?</li>';
            html += '<li>Interview stakeholders to determine if procedures are followed consistently or only sporadically.</li>';
            html += '<li>Look for evidence of periodic review cycles (annual policy reviews, tabletop exercises, penetration tests).</li>';
            html += '<li>If unsure between two levels, select the lower level and note what is needed to reach the next tier.</li>';
            html += '</ul></div>';
            container.innerHTML = html;
            container.style.display = 'block';
            return;
        }

        // AI-enabled: call AI for a detailed elaboration
        btn.disabled = true;
        btn.textContent = <?php echo json_encode(t('grc-assessment.loading')); ?>;
        container.innerHTML = '<p style="color:#9ca3af;font-size:12px;font-style:italic;">' + <?php echo json_encode(t('grc-assessment.js_generating_explanation')); ?> + '</p>';
        container.style.display = 'block';

        fetch('api/grc-unified-assessment.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'assistant_explain', question_id: questionId, csrf_token: _csrfToken })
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
                    btn.textContent = <?php echo json_encode(t('grc-assessment.explain_further')); ?>;
                    if (result.content) {
                        container.innerHTML = '<div class="guidance-content">' + markdownToHtml(result.content) + '</div>';
                    } else {
                        container.innerHTML = '<p style="color:#dc3545;font-size:12px;">' + <?php echo json_encode(t('grc-assessment.js_no_explanation_returned')); ?> + '</p>';
                    }
                }, function(err) {
                    btn.disabled = false;
                    btn.textContent = <?php echo json_encode(t('grc-assessment.explain_further')); ?>;
                    container.innerHTML = '<p style="color:#dc3545;font-size:12px;">' + escHtml(err) + '</p>';
                });
                return;
            }
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-assessment.explain_further')); ?>;
            if (resp.success && resp.content) {
                container.innerHTML = '<div class="guidance-content">' + markdownToHtml(resp.content) + '</div>';
            } else {
                container.innerHTML = '<p style="color:#dc3545;font-size:12px;">' + escHtml(resp.error || <?php echo json_encode(t('grc-assessment.js_failed_gen_explanation')); ?>) + '</p>';
            }
        })
        .catch(function(err) {
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-assessment.explain_further')); ?>;
            container.innerHTML = '<p style="color:#dc3545;font-size:12px;">' + escHtml(err.message || <?php echo json_encode(t('grc-assessment.js_connection_error')); ?>) + '</p>';
        });
    }

    function assistantRewrite(questionId, btn) {
        var ta = document.querySelector('.notes-textarea[data-question="' + questionId + '"]');
        if (!ta || !ta.value.trim()) {
            alert(<?php echo json_encode(t('grc-assessment.js_write_notes_first')); ?>);
            return;
        }

        if (!_aiEnabled) {
            alert(<?php echo json_encode(t('grc-assessment.js_rewrite_not_configured')); ?>);
            return;
        }

        // Get question text for context
        var card = btn.closest('.question-card');
        var questionText = card ? (card.querySelector('.question-text') || card.querySelector('div > div')).textContent.trim() : '';

        btn.disabled = true;
        btn.textContent = <?php echo json_encode(t('grc-assessment.js_rewriting')); ?>;

        // Remove any existing preview
        var existing = document.getElementById('rewrite-preview-' + questionId);
        if (existing) existing.remove();

        fetch('api/grc-unified-assessment.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'assistant_rewrite', text: ta.value, context: questionText,
                field: 'notes', csrf_token: _csrfToken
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
                    if (result.content) {
                        var preview = document.createElement('div');
                        preview.className = 'rewrite-preview';
                        preview.id = 'rewrite-preview-' + questionId;
                        preview.innerHTML = '<div class="evidence-section-label" style="margin-bottom:6px;">' + <?php echo json_encode(t('grc-assessment.js_proposed_rewrite')); ?> + '</div>' +
                            '<div class="rewrite-text">' + escHtml(result.content) + '</div>' +
                            '<div class="rewrite-actions">' +
                            '<button class="btn btn-xs btn-success" data-action="accept-rewrite" data-question-id="' + questionId + '">' + <?php echo json_encode(t('grc-assessment.js_accept')); ?> + '</button>' +
                            '<button class="btn btn-xs btn-outline" data-action="discard-rewrite" data-question-id="' + questionId + '">' + <?php echo json_encode(t('grc-assessment.js_discard')); ?> + '</button>' +
                            '</div>';
                        ta.closest('.notes-panel').insertBefore(preview, ta.closest('div').nextSibling);
                    } else { alert(<?php echo json_encode(t('grc-assessment.js_rewrite_failed')); ?>); }
                }, function(err) {
                    btn.disabled = false;
                    btn.textContent = <?php echo json_encode(t('grc-assessment.rewrite')); ?>;
                    alert(err);
                });
                return;
            }
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-assessment.rewrite')); ?>;
            if (resp.success && resp.content) {
                var preview = document.createElement('div');
                preview.className = 'rewrite-preview';
                preview.id = 'rewrite-preview-' + questionId;
                preview.innerHTML = '<div class="evidence-section-label" style="margin-bottom:6px;">' + <?php echo json_encode(t('grc-assessment.js_proposed_rewrite')); ?> + '</div>' +
                    '<div class="rewrite-text">' + escHtml(resp.content) + '</div>' +
                    '<div class="rewrite-actions">' +
                    '<button class="btn btn-xs btn-success" data-action="accept-rewrite" data-question-id="' + questionId + '">' + <?php echo json_encode(t('grc-assessment.js_accept')); ?> + '</button>' +
                    '<button class="btn btn-xs btn-outline" data-action="discard-rewrite" data-question-id="' + questionId + '">' + <?php echo json_encode(t('grc-assessment.js_discard')); ?> + '</button>' +
                    '</div>';
                ta.closest('.notes-panel').insertBefore(preview, ta.closest('div').nextSibling);
            } else {
                alert(<?php echo json_encode(t('grc-assessment.js_rewrite_failed_prefix')); ?> + (resp.error || <?php echo json_encode(t('grc-assessment.js_unknown_error')); ?>));
            }
        })
        .catch(function(err) {
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-assessment.rewrite')); ?>;
            alert(err.message || <?php echo json_encode(t('grc-assessment.js_connection_error')); ?>);
        });
    }

    function acceptRewrite(questionId) {
        var preview = document.getElementById('rewrite-preview-' + questionId);
        var ta = document.querySelector('.notes-textarea[data-question="' + questionId + '"]');
        if (preview && ta) {
            var rewriteText = preview.querySelector('.rewrite-text');
            if (rewriteText) {
                ta.value = rewriteText.textContent;
                // Trigger save
                var data = {
                    action: 'save_response', assessment_id: _assessmentId,
                    question_id: questionId, csrf_token: _csrfToken, notes: ta.value
                };
                saveResponse(data);
            }
            preview.remove();
        }
    }

    function markdownToHtml(md) {
        // Simple markdown to HTML: headers, bold, bullets
        var html = escHtml(md);
        html = html.replace(/^## (.+)$/gm, '<h2>$1</h2>');
        html = html.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
        html = html.replace(/^\- (.+)$/gm, '<li>$1</li>');
        html = html.replace(/(<li>.*<\/li>\n?)+/g, '<ul>$&</ul>');
        html = html.replace(/\n/g, '<br>');
        html = html.replace(/<br><h2>/g, '<h2>');
        html = html.replace(/<\/h2><br>/g, '</h2>');
        html = html.replace(/<br><ul>/g, '<ul>');
        html = html.replace(/<\/ul><br>/g, '</ul>');
        html = html.replace(/<br><li>/g, '<li>');
        html = html.replace(/<\/li><br>/g, '</li>');
        return html;
    }

