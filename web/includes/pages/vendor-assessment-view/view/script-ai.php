<?php /*
   vendor-assessment-view.php: Page script: AI autofill (start the job, poll its status, apply the answers). Included
   in place; runs in the page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
    var csrfToken = <?php echo json_encode($csrfToken); ?>;
    var autofillText = <?php echo json_encode(array_combine(['done', 'rest', 'waiting', 'cut', 'check', 'show'], array_map(
        fn($k) => t('vendor-assessment-view.autofill_' . $k), ['done', 'rest', 'waiting', 'cut', 'check', 'show'])), JSON_HEX_TAG | JSON_HEX_AMP); ?>;
    window.aiAutofillAssessment = function() {
        if (!confirm('This will analyze the vendor\'s certification documents and pre-fill unanswered questions. Existing answers will not be changed. Continue?')) return;

        var btn = document.getElementById('aiAutofillBtn'), policyField = document.getElementById('aiPolicyUrl');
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
                assessment_id: <?php echo (int)$assessment['id']; ?>,
                policy_url: policyField ? policyField.value : null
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
                                    var say = [autofillText.done.replace('%1$s', applyData.filled).replace('%2$s', applyData.total)];
                                    if (applyData.filled < applyData.total) say.push(autofillText.rest);
                                    if (applyData.waiting > 0) say.push(autofillText.waiting.replace('%s', applyData.waiting));
                                    if ((data.cut_documents || []).length) say.push(autofillText.cut.replace('%s', data.cut_documents.join(', ')));
                                    if (data.notice) say.push(data.notice);
                                    status.textContent = say.join(' ');
                                    if (!(applyData.to_check || []).length) {
                                        setTimeout(function() { location.reload(); }, 5000);
                                        return;
                                    }
                                    // Answers the documents only imply are named, and stay on screen until read
                                    var ask = document.createElement('div'), names = document.createElement('ul'), show = document.createElement('button');
                                    ask.id = 'aiAutofillCheck';
                                    ask.style.cssText = 'margin-top: 8px; color: #92400e; text-align: left;';
                                    ask.textContent = autofillText.check;
                                    applyData.to_check.forEach(function(q) {
                                        var item = document.createElement('li');
                                        item.textContent = q;
                                        names.appendChild(item);
                                    });
                                    show.type = 'button';
                                    show.className = 'btn';
                                    show.style.cssText = 'background: var(--theme-header-color, #2563eb); color: white; border: none; border-radius: 6px; padding: 8px 16px; cursor: pointer;';
                                    show.textContent = autofillText.show;
                                    show.addEventListener('click', function() { location.reload(); });
                                    ask.append(names, show);
                                    status.appendChild(ask);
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
