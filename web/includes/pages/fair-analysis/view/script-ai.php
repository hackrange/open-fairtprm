<?php /*
   fair-analysis.php: Page script, part 2: AI analysis, polling, applying estimates. Included in place; runs in the
   page's scope.
*/ ?>
        // ================================================================
        // AI-Assisted FAIR Analysis Functions
        // ================================================================
        var fairAiCsrf = <?php echo json_encode($csrfToken); ?>;
        var lastAiEstimates = null;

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
                pii_record_count: parseInt((document.getElementById('pii_record_count') || {}).value) || 0,
                spii_record_count: parseInt((document.getElementById('spii_record_count') || {}).value) || 0,
                sox_record_count: parseInt((document.getElementById('sox_record_count') || {}).value) || 0,
                data_classification: (document.getElementById('data_classification') || {}).value || '',
                data_sharing: (document.getElementById('medium_of_data') || {}).value || '',
                business_impact: (document.getElementById('business_impact') || {}).value || '0',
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

                        if (data.result.ai_estimates) {
                            lastAiEstimates = data.result.ai_estimates;
                            displayAIResults(data.result.ai_estimates);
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

        function displayAIResults(estimates) {
            var tbody = document.getElementById('aiResultsBody');
            var panel = document.getElementById('aiResultsPanel');
            if (!tbody || !panel) return;

            var rows = [
                ['Threat Event Frequency', estimates.threat_event_frequency.toFixed(2) + ' events/yr'],
                ['Vulnerability Score', (estimates.vulnerability_score * 100).toFixed(1) + '%'],
                ['Loss Event Frequency', estimates.loss_event_frequency.toFixed(2) + ' breaches/yr'],
                ['Primary Loss Magnitude', '$' + Math.round(estimates.primary_loss_magnitude).toLocaleString()],
                ['Secondary Loss Magnitude', '$' + Math.round(estimates.secondary_loss_magnitude).toLocaleString()],
                ['Annualized Loss Expectancy (ALE)', '$' + Math.round(estimates.annualized_loss_expectancy).toLocaleString()],
                ['Recommended Cyber Insurance', '$' + Math.round(estimates.recommended_cyber_insurance).toLocaleString()],
                ['Risk Level', '<span style="font-weight:600;">' + estimates.risk_level + '</span>']
            ];

            if (estimates.revenue_cap_applied) {
                rows.push(['Revenue Cap Applied', 'Yes - ALE capped to revenue limit']);
            }

            tbody.innerHTML = '';
            for (var i = 0; i < rows.length; i++) {
                var tr = document.createElement('tr');
                tr.style.borderBottom = '1px solid #fef3c7';
                tr.innerHTML = '<td style="padding:6px 8px;color:#57534e;">' + rows[i][0] + '</td>' +
                    '<td style="padding:6px 8px;text-align:right;font-weight:500;color:#1e3a5f;">' + rows[i][1] + '</td>';
                tbody.appendChild(tr);
            }

            // Confidence and reasoning
            var confEl = document.getElementById('aiConfidence');
            var reasonEl = document.getElementById('aiReasoning');
            if (confEl) {
                var confColor = estimates.confidence === 'High' ? '#059669' : (estimates.confidence === 'Low' ? '#dc2626' : '#d97706');
                confEl.innerHTML = '<span style="color:' + confColor + ';font-weight:600;">' + estimates.confidence + '</span>';
            }
            if (reasonEl) {
                reasonEl.textContent = estimates.reasoning || '';
            }

            panel.style.display = 'block';
            panel.scrollIntoView({behavior: 'smooth', block: 'nearest'});
        }

        function applyAIEstimates() {
            if (!lastAiEstimates) return;

            // Populate hidden form fields so AI values survive form submission
            document.getElementById('ai_override_applied').value = '1';
            document.getElementById('ai_ale').value = lastAiEstimates.annualized_loss_expectancy || 0;
            document.getElementById('ai_lef').value = lastAiEstimates.loss_event_frequency || 0;
            document.getElementById('ai_primary_loss').value = lastAiEstimates.primary_loss_magnitude || 0;
            document.getElementById('ai_secondary_loss').value = lastAiEstimates.secondary_loss_magnitude || 0;
            document.getElementById('ai_loss_magnitude').value =
                (parseFloat(lastAiEstimates.primary_loss_magnitude) || 0) +
                (parseFloat(lastAiEstimates.secondary_loss_magnitude) || 0);
            document.getElementById('ai_recommended_liability').value = lastAiEstimates.recommended_cyber_insurance || 0;
            document.getElementById('ai_risk_level').value = lastAiEstimates.risk_level || '';

            // Also store the AI recommendation as a note in the threat_intelligence field
            var threatInput = document.getElementById('threat_intelligence');
            if (threatInput) {
                var aiNote = '[FAIR Analysis] Risk Level: ' + lastAiEstimates.risk_level +
                    ', ALE: $' + Math.round(lastAiEstimates.annualized_loss_expectancy).toLocaleString() +
                    ', Recommended Insurance: $' + Math.round(lastAiEstimates.recommended_cyber_insurance).toLocaleString() +
                    ', Confidence: ' + lastAiEstimates.confidence +
                    '. ' + lastAiEstimates.reasoning;
                if (threatInput.value && !threatInput.value.includes('[FAIR Analysis]')) {
                    threatInput.value = aiNote + '\n\n' + threatInput.value;
                } else if (!threatInput.value) {
                    threatInput.value = aiNote;
                }
            }

            // Show confirmation
            var panel = document.getElementById('aiResultsPanel');
            if (panel) {
                panel.innerHTML = '<div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:8px;padding:12px 16px;font-size:13px;color:#065f46;">' +
                    '<strong>FAIR estimates applied.</strong> The financial values (ALE, LEF, loss magnitudes) will be used when you submit this form.</div>';
                setTimeout(function() { panel.style.display = 'none'; }, 8000);
            }
        }

        function dismissAIResults() {
            var panel = document.getElementById('aiResultsPanel');
            if (panel) panel.style.display = 'none';
            lastAiEstimates = null;
        }

        // Bind AI buttons via addEventListener (onclick attributes blocked by CSP nonce policy)
        (function() {
            var aiBtn = document.getElementById('aiAnalysisBtn');
            if (aiBtn) aiBtn.addEventListener('click', runAIAnalysis);
            var applyBtn = document.getElementById('aiApplyBtn');
            if (applyBtn) applyBtn.addEventListener('click', applyAIEstimates);
            var dismissBtn = document.getElementById('aiDismissBtn');
            if (dismissBtn) dismissBtn.addEventListener('click', dismissAIResults);
        })();
    </script>
