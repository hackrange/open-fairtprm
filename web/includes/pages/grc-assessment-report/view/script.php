<?php /*
   grc-assessment-report.php: Page script: AI writing assist, saving the report and generating the PDF. Included in
   place; runs in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
(function() {
    var _csrfToken = <?php echo json_encode($csrfToken); ?>;
    var _assessmentId = <?php echo $assessmentId; ?>;
    var _aiEnabled = <?php echo json_encode($aiEnabled); ?>;

    // Update page title when company name changes
    var companyInput = document.getElementById('companyName');
    if (companyInput) {
        companyInput.addEventListener('input', function() {
            var name = this.value.trim() || 'Organization';
            document.getElementById('reportTitle').textContent = name + ' ' + <?php echo json_encode(t('grc-assessment-report.cyber_report')); ?>;
        });
    }

    // Section toggle
    document.querySelectorAll('[data-toggle-section]').forEach(function(header) {
        header.addEventListener('click', function() {
            var secId = 'sec-' + this.getAttribute('data-toggle-section');
            var body = document.getElementById(secId);
            if (body) body.classList.toggle('open');
        });
    });

    // Event delegation
    document.addEventListener('click', function(e) {
        var btn = e.target.closest('[data-action]');
        if (!btn) return;
        var action = btn.getAttribute('data-action');

        switch (action) {
            case 'save-pdf':
                savePdf(btn);
                break;
            case 'assist-propose':
                assistPropose(btn.getAttribute('data-section'), btn);
                break;
            case 'assist-rewrite':
                assistRewrite(btn.getAttribute('data-section'), btn);
                break;
            case 'accept-assist':
                acceptAssist(btn.getAttribute('data-section'));
                break;
            case 'discard-assist':
                var prev = document.getElementById('assist-preview-' + btn.getAttribute('data-section'));
                if (prev) prev.remove();
                break;
        }
    });

    function showStatus(msg, type) {
        var el = document.getElementById('statusMsg');
        el.textContent = msg;
        el.className = 'status-msg ' + type;
        el.style.display = 'block';
        setTimeout(function() { el.style.display = 'none'; }, 6000);
    }

    function getCompanyName() {
        var el = document.getElementById('companyName');
        return (el && el.value.trim()) ? el.value.trim() : '';
    }

    function getSections() {
        return {
            executive_summary: document.getElementById('section-executive_summary').value,
            scope: document.getElementById('section-scope').value,
            methodology: document.getElementById('section-methodology').value,
            recommendations: document.getElementById('section-recommendations').value,
            conclusion: document.getElementById('section-conclusion').value
        };
    }

    function savePdf(btn) {
        btn.disabled = true;
        btn.textContent = <?php echo json_encode(t('grc-assessment-report.js_generating_pdf')); ?>;

        fetch('api/grc-assessment-report.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                assessment_id: _assessmentId,
                csrf_token: _csrfToken,
                company_name: getCompanyName(),
                sections: getSections()
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(resp) {
            if (resp.csrf_token) _csrfToken = resp.csrf_token;
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-assessment-report.save_generate_pdf')); ?>;
            if (resp.success) {
                showStatus(<?php echo json_encode(t('grc-assessment-report.js_report_generated_prefix')); ?> + resp.file_name, 'success');
                // Add download button if not present
                if (!document.querySelector('a[href*="grc-assessment-report.php?action=download"]')) {
                    var dl = document.createElement('a');
                    dl.href = resp.download_url;
                    dl.className = 'btn btn-primary';
                    dl.textContent = <?php echo json_encode(t('grc-assessment-report.download_pdf')); ?>;
                    btn.parentNode.appendChild(dl);
                }
            } else {
                showStatus(<?php echo json_encode(t('grc-assessment-report.js_error_prefix')); ?> + (resp.error || <?php echo json_encode(t('grc-assessment-report.js_unknown_error')); ?>), 'error');
            }
        })
        .catch(function(err) {
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-assessment-report.save_generate_pdf')); ?>;
            showStatus(<?php echo json_encode(t('grc-assessment-report.js_failed_prefix')); ?> + err.message, 'error');
        });
    }

    function assistPropose(section, btn) {
        var ta = document.getElementById('section-' + section);
        if (!ta) return;

        if (!_aiEnabled) {
            // Without AI, populate with the existing default text
            showStatus(<?php echo json_encode(t('grc-assessment-report.js_assist_not_configured')); ?>, 'error');
            return;
        }

        btn.disabled = true;
        btn.textContent = <?php echo json_encode(t('grc-assessment-report.js_thinking')); ?>;

        // Remove existing preview
        var existing = document.getElementById('assist-preview-' + section);
        if (existing) existing.remove();

        var sectionLabels = {
            executive_summary: 'executive summary of a cybersecurity program overview report',
            scope: 'scope section of a cybersecurity assessment report',
            methodology: 'methodology section describing the assessment approach',
            recommendations: 'recommendations section based on assessment findings',
            conclusion: 'conclusion section summarizing key findings and next steps'
        };

        fetch('api/grc-unified-assessment.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'assistant_rewrite',
                text: ta.value || 'Write a professional ' + (sectionLabels[section] || section) + '.',
                context: 'This is the ' + (sectionLabels[section] || section) + ' for ' + (getCompanyName() || <?php echo json_encode($orgName); ?>) + '. Assessment: ' + <?php echo json_encode($assessment['title']); ?> + '. CSF Score: ' + <?php echo json_encode($overallScore); ?> + '/4.0. Compliance: ' + <?php echo json_encode($compliancePct); ?> + '%. Gaps: ' + <?php echo json_encode($gapCount); ?> + '.',
                field: 'description',
                csrf_token: _csrfToken
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(resp) {
            if (resp.csrf_token) _csrfToken = resp.csrf_token;
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-assessment-report.propose_language')); ?>;
            if (resp.success && resp.content) {
                var preview = document.createElement('div');
                preview.className = 'assist-preview';
                preview.id = 'assist-preview-' + section;
                preview.innerHTML = '<div style="font-size:11px;font-weight:600;color:#6d28d9;margin-bottom:6px;">' + <?php echo json_encode(t('grc-assessment-report.js_proposed_language')); ?> + '</div>' +
                    '<div class="assist-text">' + escHtml(resp.content) + '</div>' +
                    '<div class="assist-actions">' +
                    '<button class="btn btn-xs btn-success" data-action="accept-assist" data-section="' + section + '">' + <?php echo json_encode(t('grc-assessment-report.js_accept')); ?> + '</button>' +
                    '<button class="btn btn-xs btn-outline" data-action="discard-assist" data-section="' + section + '">' + <?php echo json_encode(t('grc-assessment-report.js_discard')); ?> + '</button>' +
                    '</div>';
                ta.parentNode.insertBefore(preview, ta.nextSibling);
            } else {
                showStatus(<?php echo json_encode(t('grc-assessment-report.js_assistant_prefix')); ?> + (resp.error || <?php echo json_encode(t('grc-assessment-report.js_no_response')); ?>), 'error');
            }
        })
        .catch(function() {
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-assessment-report.propose_language')); ?>;
            showStatus(<?php echo json_encode(t('grc-assessment-report.js_connection_error')); ?>, 'error');
        });
    }

    function assistRewrite(section, btn) {
        var ta = document.getElementById('section-' + section);
        if (!ta || !ta.value.trim()) {
            showStatus(<?php echo json_encode(t('grc-assessment-report.js_write_content_first')); ?>, 'error');
            return;
        }

        if (!_aiEnabled) {
            showStatus(<?php echo json_encode(t('grc-assessment-report.js_ai_not_configured_rewrite')); ?>, 'error');
            return;
        }

        btn.disabled = true;
        btn.textContent = <?php echo json_encode(t('grc-assessment-report.js_rewriting')); ?>;

        var existing = document.getElementById('assist-preview-' + section);
        if (existing) existing.remove();

        fetch('api/grc-unified-assessment.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'assistant_rewrite',
                text: ta.value,
                context: 'Cyber Report report section',
                field: 'description',
                csrf_token: _csrfToken
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(resp) {
            if (resp.csrf_token) _csrfToken = resp.csrf_token;
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-assessment-report.rewrite')); ?>;
            if (resp.success && resp.content) {
                var preview = document.createElement('div');
                preview.className = 'assist-preview';
                preview.id = 'assist-preview-' + section;
                preview.innerHTML = '<div style="font-size:11px;font-weight:600;color:#6d28d9;margin-bottom:6px;">' + <?php echo json_encode(t('grc-assessment-report.js_proposed_rewrite')); ?> + '</div>' +
                    '<div class="assist-text">' + escHtml(resp.content) + '</div>' +
                    '<div class="assist-actions">' +
                    '<button class="btn btn-xs btn-success" data-action="accept-assist" data-section="' + section + '">' + <?php echo json_encode(t('grc-assessment-report.js_accept')); ?> + '</button>' +
                    '<button class="btn btn-xs btn-outline" data-action="discard-assist" data-section="' + section + '">' + <?php echo json_encode(t('grc-assessment-report.js_discard')); ?> + '</button>' +
                    '</div>';
                ta.parentNode.insertBefore(preview, ta.nextSibling);
            } else {
                showStatus(<?php echo json_encode(t('grc-assessment-report.js_rewrite_failed_prefix')); ?> + (resp.error || <?php echo json_encode(t('grc-assessment-report.js_no_response')); ?>), 'error');
            }
        })
        .catch(function() {
            btn.disabled = false;
            btn.textContent = <?php echo json_encode(t('grc-assessment-report.rewrite')); ?>;
            showStatus(<?php echo json_encode(t('grc-assessment-report.js_connection_error')); ?>, 'error');
        });
    }

    function acceptAssist(section) {
        var preview = document.getElementById('assist-preview-' + section);
        var ta = document.getElementById('section-' + section);
        if (preview && ta) {
            var textEl = preview.querySelector('.assist-text');
            if (textEl) ta.value = textEl.textContent;
            preview.remove();
        }
    }

    function escHtml(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }
})();
</script>
