<?php /*
   vendor-assessment-view.php: Page script: AI autofill (start the job, poll its status, apply the answers). Included
   in place; runs in the page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
    var csrfToken = <?php echo json_encode($csrfToken); ?>;
    window.aiAutofillAssessment = function() {
        if (!confirm('This will analyze the vendor\'s certification documents and pre-fill unanswered questions. Existing answers will not be changed. Continue?')) return;

        var btn = document.getElementById('aiAutofillBtn');
        var status = document.getElementById('aiAutofillStatus');
        btn.disabled = true;
        btn.innerHTML = '\u23F3 Analyzing documents...';
        status.style.display = 'block';
        status.style.color = '#6b7280';
        status.textContent = 'Analyzing certification documents (PDF, CSV, Excel). This may take a minute...';

        fetch('api/assessment-ai-autofill.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                csrf_token: csrfToken,
                assessment_id: <?php echo $assessment['id']; ?>
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.csrf_token) csrfToken = data.csrf_token;
            if (data.error) {
                btn.disabled = false;
                btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" style="width: 16px; height: 16px; filter: brightness(0) invert(1);"> Auto-Fill from Certifications';
                status.style.color = '#dc2626';
                status.textContent = data.error || 'Auto-fill failed.';
                return;
            }
            if (data.queued && data.job_id) {
                status.textContent = 'Analyzing certification documents. This may take a minute...';
                var pollInterval = setInterval(function() {
                    fetch('api/ai-job-status.php?id=' + data.job_id)
                    .then(function(r) { return r.json(); })
                    .then(function(poll) {
                        if (poll.csrf_token) csrfToken = poll.csrf_token;
                        if (poll.status === 'completed' && poll.result) {
                            clearInterval(pollInterval);
                            // Apply the validated answers to the assessment
                            fetch('api/assessment-ai-apply.php', {
                                method: 'POST',
                                headers: {'Content-Type': 'application/json'},
                                body: JSON.stringify({ csrf_token: csrfToken, job_id: data.job_id })
                            })
                            .then(function(r) { return r.json(); })
                            .then(function(applyData) {
                                if (applyData.csrf_token) csrfToken = applyData.csrf_token;
                                if (applyData.success) {
                                    status.style.color = '#16a34a';
                                    status.textContent = 'Filled ' + applyData.filled + ' of ' + applyData.total + ' unanswered questions. Reloading...';
                                    setTimeout(function() { location.reload(); }, 1500);
                                } else {
                                    btn.disabled = false;
                                    btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" style="width: 16px; height: 16px; filter: brightness(0) invert(1);"> Auto-Fill from Certifications';
                                    status.style.color = '#dc2626';
                                    status.textContent = applyData.error || 'Failed to apply answers.';
                                }
                            })
                            .catch(function() {
                                btn.disabled = false;
                                btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" style="width: 16px; height: 16px; filter: brightness(0) invert(1);"> Auto-Fill from Certifications';
                                status.style.color = '#dc2626';
                                status.textContent = 'Network error applying answers. Please try again.';
                            });
                        } else if (poll.status === 'failed') {
                            clearInterval(pollInterval);
                            btn.disabled = false;
                            btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" style="width: 16px; height: 16px; filter: brightness(0) invert(1);"> Auto-Fill from Certifications';
                            status.style.color = '#dc2626';
                            status.textContent = poll.error || 'Processing failed. Please try again.';
                        }
                    })
                    .catch(function() {
                        clearInterval(pollInterval);
                        btn.disabled = false;
                        btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" style="width: 16px; height: 16px; filter: brightness(0) invert(1);"> Auto-Fill from Certifications';
                        status.style.color = '#dc2626';
                        status.textContent = 'Network error. Please try again.';
                    });
                }, 3000);
            }
        })
        .catch(function() {
            btn.disabled = false;
            btn.innerHTML = '<img src="app/icons/lightning-02.svg" alt="" style="width: 16px; height: 16px; filter: brightness(0) invert(1);"> Auto-Fill from Certifications';
            status.style.display = 'block';
            status.style.color = '#dc2626';
            status.textContent = 'Network error. Please try again.';
        });
    };
    </script>
