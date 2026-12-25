<?php /*
   fair-analysis.php: Page script, part 2: AI explanation of the calculated figures, polling, adding it as a note. Included in place; runs in the
   page's scope.
*/ ?>
        // ================================================================
        // AI-Assisted FAIR Analysis Functions
        // ================================================================
        var fairAiCsrf = <?php echo json_encode($csrfToken); ?>;
        var lastReview = null;

        // Which of the three record counts are blank. Names them beside the boxes and offers to fill in zeros.
        function blankCounts() {
            return ['pii_record_count', 'spii_record_count', 'sox_record_count'].map(function (id) { return document.getElementById(id); })
                .filter(function (el) { return el && el.value.trim() === ''; });
        }
        function askForCounts() {
            var blank = blankCounts();
            var box = document.getElementById('countsMissing');
            document.getElementById('countsMissingNames').textContent = blank.map(function (el) {
                return document.querySelector('label[for="' + el.id + '"]').textContent.replace(/^\s*\d+\.\s*/, '').trim();
            }).join(', ');
            box.hidden = blank.length === 0;
            if (blank.length) { box.scrollIntoView({ block: 'center' }); blank[0].focus({ preventScroll: true }); }
            return blank.length > 0;
        }
        document.getElementById('countsZeroBtn').addEventListener('click', function () {
            blankCounts().forEach(function (el) { el.value = '0'; el.dispatchEvent(new Event('input', { bubbles: true })); });
            document.getElementById('countsMissing').hidden = true;
        });

        // No records and no business impact: the browser asks, as the server does
        function checkImpact() {
            var impact = document.getElementById('business_impact');
            var none = ['pii_record_count', 'spii_record_count', 'sox_record_count'].every(function (id) { return !(parseInt(document.getElementById(id).value, 10) > 0); });
            impact.setCustomValidity(none && impact.value.trim() === '' && !impact.validity.badInput ? <?php echo json_encode(t('fair-analysis.impact_required'), JSON_HEX_TAG | JSON_HEX_AMP); ?> : '');
        }
        ['input', 'change'].forEach(function (type) { document.getElementById('business_impact').form.addEventListener(type, checkImpact); });
        document.getElementById('business_impact').form.querySelectorAll('[type=submit]').forEach(function (b) { b.addEventListener('click', checkImpact); });

        function runAIAnalysis() {
            var btn = document.getElementById('aiAnalysisBtn');
            var loading = document.getElementById('aiAnalysisLoading');
            var resultsPanel = document.getElementById('aiResultsPanel');
            if (!btn) return;

            // Collect form data to send to the AI endpoint
            var formData = {
                csrf_token: fairAiCsrf,
                vendor_name: (document.getElementById('vendor_name') || {}).value || '',
                vendor_domain: (document.getElementById('vendor_domain') || {}).value || '',
                security_score: (document.getElementById('security_score') || {}).value || 'C',
                iso_27001_certified: (document.getElementById('iso_27001_certified') || {}).checked ? 1 : 0,
                pii_record_count: (document.getElementById('pii_record_count') || {}).value || '',
                spii_record_count: (document.getElementById('spii_record_count') || {}).value || '',
                sox_record_count: (document.getElementById('sox_record_count') || {}).value || '',
                data_classification: (document.getElementById('data_classification') || {}).value || '',
                data_sharing: (document.getElementById('data_sharing') || {}).value || '',
                business_impact: (document.getElementById('business_impact') || {}).value || '',
                vulnerability_management: (document.getElementById('vulnerability_management') || {}).value || '',
                patch_management: (document.getElementById('patch_management') || {}).value || '',
                access_controls: (document.getElementById('access_controls') || {}).value || '',
                threat_intelligence: (document.getElementById('threat_intelligence') || {}).value || '',
                vendor_cyber_insurance_coverage: (document.getElementById('vendor_cyber_insurance_coverage') || {}).value || '0'
            };

            if (!formData.vendor_name) {
                alert('Please select or enter a vendor name before running analysis.');
                return;
            }
            if (askForCounts()) return;

            btn.disabled = true;
            btn.innerHTML = '<img src="app/icons/hourglass-01.svg" alt="" width="16" height="16" style="vertical-align: middle; margin-right: 6px; filter: brightness(0) invert(0.3);">Analyzing...';
            loading.style.display = 'block';
            resultsPanel.style.display = 'none';

            fetch('api/generate-fair-ai-analysis.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(formData)
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.csrf_token) {
                    fairAiCsrf = data.csrf_token;
                    var hiddenCsrf = document.querySelector('input[name="csrf_token"]');
                    if (hiddenCsrf) hiddenCsrf.value = data.csrf_token;
                }

                if (data.error) {
                    btn.disabled = false;
                    btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" width="16" height="16" style="vertical-align: middle; margin-right: 6px; filter: brightness(0) invert(0.3);">Run Assisted Analysis';
                    loading.style.display = 'none';
                    alert('Analysis Error:' + data.error);
                    return;
                }

                if (data.queued && data.job_id) {
                    pollAiJob(data.job_id, btn, loading, resultsPanel);
                }
            })
            .catch(function(err) {
                btn.disabled = false;
                btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" width="16" height="16" style="vertical-align: middle; margin-right: 6px; filter: brightness(0) invert(0.3);">Run Assisted Analysis';
                loading.style.display = 'none';
                alert('Failed to run analysis. Please try again.');
                console.error('Analysis error:', err);
            });
        }

        function pollAiJob(jobId, btn, loading, resultsPanel) {
            var pollInterval = setInterval(function() {
                fetch('api/ai-job-status.php?id=' + jobId)
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.csrf_token) {
                        fairAiCsrf = data.csrf_token;
                        var hiddenCsrf = document.querySelector('input[name="csrf_token"]');
                        if (hiddenCsrf) hiddenCsrf.value = data.csrf_token;
                    }

                    if (data.status === 'completed' && data.result) {
                        clearInterval(pollInterval);
                        btn.disabled = false;
                        btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" width="16" height="16" style="vertical-align: middle; margin-right: 6px; filter: brightness(0) invert(0.3);">Run Assisted Analysis';
                        loading.style.display = 'none';

                        if (data.result.fair_review) {
                            lastReview = data.result.fair_review;
                            displayAIResults(lastReview);
                        }
                    } else if (data.status === 'failed') {
                        clearInterval(pollInterval);
                        btn.disabled = false;
                        btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" width="16" height="16" style="vertical-align: middle; margin-right: 6px; filter: brightness(0) invert(0.3);">Run Assisted Analysis';
                        loading.style.display = 'none';
                        alert('Analysis Error:' + (data.error || 'Processing failed. Please try again.'));
                    }
                    // pending/processing: keep polling
                })
                .catch(function() {
                    clearInterval(pollInterval);
                    btn.disabled = false;
                    btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" width="16" height="16" style="vertical-align: middle; margin-right: 6px; filter: brightness(0) invert(0.3);">Run Assisted Analysis';
                    loading.style.display = 'none';
                    alert('Failed to check analysis status. Please try again.');
                });
            }, 3000);
        }

        function displayAIResults(review) {
            var tbody = document.getElementById('aiResultsBody');
            var panel = document.getElementById('aiResultsPanel');
            if (!tbody || !panel) return;
            var f = review.figures || {};
            var usd = function(v) { return '$' + Math.round(Number(v) || 0).toLocaleString('en-US'); };
            var rows = [
                ['Threat Event Frequency', Number(f.threat_event_frequency).toFixed(2) + ' events/yr'],
                ['Vulnerability Score', (Number(f.vulnerability_score) * 100).toFixed(1) + '%']
            ];
            if (Number(f.tier_factor) !== 1) rows.push(['Vendor Tier Factor', 'x ' + Number(f.tier_factor)]);
            rows.push(['Loss Event Frequency', Number(Number(f.loss_event_frequency).toPrecision(2)) + ' events/yr'],
                ['Primary Loss Magnitude', usd(f.primary_loss_magnitude)],
                ['Secondary Loss Magnitude', usd(f.secondary_loss_magnitude)],
                ['Annualized Loss Expectancy (ALE)', usd(f.annualized_loss_expectancy)],
                ['Recommended Cyber Insurance', usd(f.recommended_cyber_insurance)],
                ['Risk Level', String(f.risk_level || '')]);
            if (review.revenue_cap_applied) rows.push(['Revenue Cap Applied', 'Yes - ALE capped to revenue limit']);

            tbody.textContent = '';
            rows.forEach(function(r) {
                var tr = document.createElement('tr');
                tr.style.borderBottom = '1px solid #fef3c7';
                r.forEach(function(text, i) {
                    var td = document.createElement('td');
                    td.textContent = text;
                    td.style.cssText = i ? 'padding:6px 8px;text-align:right;font-weight:500;color:#1e3a5f;' : 'padding:6px 8px;color:#57534e;';
                    tr.appendChild(td);
                });
                tbody.appendChild(tr);
            });

            document.getElementById('aiReasoning').textContent = review.explanation || '';
            var list = document.getElementById('aiChecks');
            list.textContent = '';
            (review.checks || []).forEach(function(c) {
                var li = document.createElement('li');
                li.textContent = c;
                list.appendChild(li);
            });
            document.getElementById('aiChecksRow').style.display = (review.checks || []).length ? 'block' : 'none';
            panel.style.display = 'block';
            panel.scrollIntoView({behavior: 'smooth', block: 'nearest'});
        }

        // The note goes to the vendor risk notes, which the calculation does not read
        function addReviewNote() {
            var box = document.getElementById('vendor_risk_assessment');
            if (!lastReview || !box) return;
            var note = '[AI review] ' + (lastReview.explanation || '');
            if ((lastReview.checks || []).length) note += '\nTo check:\n- ' + lastReview.checks.join('\n- ');
            var rest = box.value.replace(/\[AI review\][\s\S]*?\[end of AI review\]\s*/g, '');
            box.value = note + '\n[end of AI review]' + (rest ? '\n\n' + rest : '');
            dismissAIResults();
            box.scrollIntoView({behavior: 'smooth', block: 'center'});
        }

        function dismissAIResults() {
            var panel = document.getElementById('aiResultsPanel');
            if (panel) panel.style.display = 'none';
            lastReview = null;
        }

        // Bind AI buttons via addEventListener (onclick attributes blocked by CSP nonce policy)
        (function() {
            var aiBtn = document.getElementById('aiAnalysisBtn');
            if (aiBtn) aiBtn.addEventListener('click', runAIAnalysis);
            var noteBtn = document.getElementById('aiNoteBtn');
            if (noteBtn) noteBtn.addEventListener('click', addReviewNote);
            var dismissBtn = document.getElementById('aiDismissBtn');
            if (dismissBtn) dismissBtn.addEventListener('click', dismissAIResults);
        })();
    </script>
