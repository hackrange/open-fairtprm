<?php /*
   vendor-assessment.php: Page script, part 2: save all, attestation, final submit, incomplete modal. Included in
   place; runs in the page's scope.
*/ ?>
    // ========================================================================
    // SAVE ALL RESPONSES
    // Called before navigating away or submitting -- makes sure everything
    // on the current page is saved. Belt AND suspenders.
    // ========================================================================
    async function saveAllResponses() {
        await settleSaves();

        const inputs = document.querySelectorAll('.autosave-input, .autosave-checkbox');

        // Collect all unique question IDs and their current values
        const responses = {};
        inputs.forEach(input => {
            const qid = input.dataset.qid;
            if (!qid) return;

            if (input.type === 'checkbox') {
                if (!responses[qid]) responses[qid] = [];
                if (input.checked) responses[qid].push(input.value);
            } else if (input.type === 'radio') {
                if (input.checked) responses[qid] = input.value;
            } else {
                responses[qid] = input.value;
            }
        });

        // Save sequentially so each request uses the freshly rotated CSRF token
        for (const [qid, value] of Object.entries(responses)) {
            if (value === undefined || value === null) continue;
            if (Array.isArray(value) && value.length === 0) continue;

            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('assessment_uuid', assessmentUUID);
            formData.append('question_id', qid);
            formData.append('value', Array.isArray(value) ? JSON.stringify(value) : value);

            // A newer answer given while this runs is in the queue already.
            if (pendingSaves.has(qid)) continue;
            try {
                const response = await fetch('/api/assessment-autosave.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                if (result.csrf_token) {
                    updateCsrfToken(result.csrf_token);
                }
            } catch (err) {
                console.error('Save error for question ' + qid, err);
            }
        }

        await settleSaves();
    }

    // Save before navigating to next/previous section -- don't lose anything
    document.querySelectorAll('.nav-buttons a').forEach(link => {
        link.addEventListener('click', async function(e) {
            e.preventDefault();
            showAutosave('saving', 'Saving...');
            await saveAllResponses();
            showAutosave('saved', 'Saved');
            window.location.href = this.href;
        });
    });
    // The section list leaves the page too: send what is still waiting first.
    document.querySelectorAll('.section-list a').forEach(link => {
        link.addEventListener('click', async function(e) {
            e.preventDefault();
            await settleSaves();
            window.location.href = this.href;
        });
    });

    // ========================================================================
    // FINAL SUBMISSION
    // The big moment -- save everything, then tell the server we're done.
    // No take-backs after this one.
    // ========================================================================
    // Validate the submitter attestation fields shown in the submit modal.
    var isUserRequest = <?php echo $isUserRequest ? 'true' : 'false'; ?>;
    function validateAttestation() {
        if (isUserRequest) {
            var urErr = document.getElementById('attError');
            if (!(document.getElementById('att_first').value || '').trim() || !(document.getElementById('att_last').value || '').trim()) {
                urErr.textContent = <?php echo json_encode(t('vendor-assessment.user_request_name_required')); ?>;
                urErr.style.display = 'block';
                return false;
            }
            if (!document.getElementById('att_agree').checked) {
                urErr.textContent = <?php echo json_encode(t('vendor-assessment.user_request_attest_required')); ?>;
                urErr.style.display = 'block';
                return false;
            }
            urErr.style.display = 'none';
            return true;
        }
        var name = (document.getElementById('att_name').value || '').trim();
        var title = (document.getElementById('att_title').value || '').trim();
        var email = (document.getElementById('att_email').value || '').trim();
        var phone = (document.getElementById('att_phone').value || '').trim();
        var agree = document.getElementById('att_agree').checked;
        var err = document.getElementById('attError');
        if (!name || !title || !email || !phone) {
            err.textContent = 'Please complete your name, title, email, and phone number.';
            err.style.display = 'block';
            return false;
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            err.textContent = 'Please enter a valid email address.';
            err.style.display = 'block';
            return false;
        }
        if (!agree) {
            err.textContent = 'Please confirm the truthfulness attestation to submit.';
            err.style.display = 'block';
            return false;
        }
        err.style.display = 'none';
        return true;
    }

    async function doFinalSubmit() {
        // Clear any previous error highlighting
        document.querySelectorAll('.question.error').forEach(q => q.classList.remove('error'));

        // Validate email fields before submitting
        var invalidEmails = document.querySelectorAll('input[type="email"].autosave-input:invalid');
        if (invalidEmails.length > 0) {
            invalidEmails.forEach(function(el) {
                var questionEl = el.closest('.question');
                if (questionEl) questionEl.classList.add('error');
                el.style.borderColor = '#ef4444';
                var msgEl = el.parentElement.querySelector('.email-validation-msg');
                if (msgEl) { msgEl.textContent = 'Please enter a valid email address'; msgEl.style.display = 'block'; }
            });
            invalidEmails[0].closest('.question')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            alert('Please fix invalid email addresses before submitting.');
            return;
        }

        showAutosave('saving', 'Saving responses...');

        // Save all responses first, then submit
        await saveAllResponses();

        showAutosave('saving', 'Submitting...');

        try {
            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('assessment_uuid', assessmentUUID);
            if (isUserRequest) {
                formData.append('submitter_first_name', (document.getElementById('att_first').value || '').trim());
                formData.append('submitter_last_name', (document.getElementById('att_last').value || '').trim());
            } else {
                formData.append('submitter_name', (document.getElementById('att_name').value || '').trim());
                formData.append('submitter_title', (document.getElementById('att_title').value || '').trim());
                formData.append('submitter_email', (document.getElementById('att_email').value || '').trim());
                formData.append('submitter_phone', (document.getElementById('att_phone').value || '').trim());
            }
            formData.append('submitter_attested', document.getElementById('att_agree').checked ? '1' : '0');

            const response = await fetch('/api/assessment-submit.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            // Update CSRF token regardless of success/failure
            updateCsrfToken(result.csrf_token);

            if (result.success) {
                showAutosave('saved', 'Submitted!');
                // The assessment is now 'completed', which means this public page is
                // no longer accessible anonymously (reloading it would 404). Render
                // the thank-you confirmation in place instead of reloading.
                showCompletedMessage();
            } else if (result.unanswered && result.unanswered.length > 0) {
                showAutosave('error', 'Incomplete');
                showIncompleteModal(result);
            } else {
                showAutosave('error', 'Error');
                alert(result.message || 'An error occurred while submitting the assessment.');
            }
        } catch (error) {
            showAutosave('error', 'Submission failed');
            alert('An error occurred while submitting the assessment.');
        }
    }

    // Replace the page body with the completion confirmation. Used after a
    // successful submit instead of a reload, because a completed assessment is no
    // longer publicly accessible -- reloading would hand the vendor a 404.
    function showCompletedMessage() {
        const container = document.querySelector('.container');
        if (!container) { return; }
        const hasCert = <?php echo !empty($assessment['certificate_uploaded']) ? 'true' : 'false'; ?>;
        const certUrl = 'api/assessment-certificate-download.php?token=' + encodeURIComponent(assessmentUUID);
        let html = ''
            + '<div class="form-card"><div class="completed-message">'
            + '<div class="icon">&#9989;</div>'
            + '<h2>' + <?php echo json_encode(t($staffRequester ? 'vendor-assessment.request_submitted_title' : 'vendor-assessment.completed_title')); ?> + '</h2>'
            + '<p>' + <?php echo json_encode(t($staffRequester ? 'vendor-assessment.request_submitted_message' : 'vendor-assessment.completed_message')); ?> + '</p>';
        <?php if ($staffRequester): ?>
        html += '<p style="margin-top:15px;"><a href="vendor-onboarding-list.php" class="btn btn-primary" style="display:inline-block;">'
            + <?php echo json_encode(t('vendor-assessment.back_to_vendors')); ?> + '</a></p>';
        <?php endif; ?>
        if (hasCert) {
            html += '<p style="margin-top:15px;color:#22c55e;"><strong>'
                + <?php echo json_encode(t('vendor-assessment.cert_uploaded_success')); ?> + '</strong></p>'
                + '<p style="margin-top:10px;"><a href="' + certUrl + '" class="btn btn-secondary" style="display:inline-block;" target="_blank">'
                + <?php echo json_encode(t('vendor-assessment.download_certificate')); ?> + '</a></p>';
        }
        const reportUrl = 'api/assessment-report-pdf.php?token=' + encodeURIComponent(assessmentUUID);
        html += '<p style="margin-top:15px;"><a href="' + reportUrl + '" class="btn btn-secondary" style="display:inline-block;">'
            + <?php echo json_encode(t('vendor-assessment.download_copy_pdf')); ?> + '</a></p>'
            + '<p style="font-size:12px;color:#6b7280;">' + <?php echo json_encode(t('vendor-assessment.download_copy_note')); ?> + '</p>';
        html += '</div></div>';
        container.innerHTML = html;
        window.scrollTo(0, 0);
    }

    // Validate that all required questions are answered BEFORE asking for the
    // attestation. Otherwise the vendor fills in attestation, submits, and only
    // then learns a field is missing -- forcing them to re-enter attestation.
    async function preflightThenAttest() {
        // Cheap client check first: invalid email fields.
        var invalidEmails = document.querySelectorAll('input[type="email"].autosave-input:invalid');
        if (invalidEmails.length > 0) {
            invalidEmails.forEach(function(el) {
                var questionEl = el.closest('.question');
                if (questionEl) questionEl.classList.add('error');
                el.style.borderColor = '#ef4444';
                var msgEl = el.parentElement.querySelector('.email-validation-msg');
                if (msgEl) { msgEl.textContent = 'Please enter a valid email address'; msgEl.style.display = 'block'; }
            });
            invalidEmails[0].closest('.question')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            alert('Please fix invalid email addresses before submitting.');
            return;
        }
        // Persist latest answers, then ask the server (authoritative, all sections)
        // whether anything required is still missing -- without touching attestation.
        showAutosave('saving', 'Checking answers...');
        try {
            await saveAllResponses();
            const fd = new FormData();
            fd.append('csrf_token', csrfToken);
            fd.append('assessment_uuid', assessmentUUID);
            fd.append('validate_only', '1');
            const resp = await fetch('/api/assessment-submit.php', { method: 'POST', body: fd });
            const result = await resp.json();
            updateCsrfToken(result.csrf_token);
            if (result.success) {
                // Everything required is answered -> now collect the attestation.
                showAutosave('saved', 'Saved');
                document.getElementById('submitConfirmOverlay').classList.add('show');
            } else if (result.unanswered && result.unanswered.length > 0) {
                showAutosave('error', 'Incomplete');
                showIncompleteModal(result);
            } else {
                showAutosave('error', 'Error');
                alert(result.message || 'Please complete all required questions before submitting.');
            }
        } catch (error) {
            showAutosave('error', 'Error');
            alert('An error occurred while checking your answers. Please try again.');
        }
    }

    // Validate required questions when the submit button is clicked; only open the
    // attestation modal once everything required is filled in.
    const submitBtn = document.getElementById('submitAssessment');
    if (submitBtn) {
        submitBtn.addEventListener('click', function() {
            preflightThenAttest();
        });
    }

    // Confirmation modal buttons
    const confirmSubmitBtn = document.getElementById('confirmSubmitBtn');
    if (confirmSubmitBtn) {
        confirmSubmitBtn.addEventListener('click', function() {
            if (!validateAttestation()) return;
            document.getElementById('submitConfirmOverlay').classList.remove('show');
            doFinalSubmit();
        });
    }
    const cancelSubmitBtn = document.getElementById('cancelSubmitBtn');
    if (cancelSubmitBtn) {
        cancelSubmitBtn.addEventListener('click', function() {
            document.getElementById('submitConfirmOverlay').classList.remove('show');
        });
    }

    // ========================================================================
    // INCOMPLETE QUESTIONS MODAL
    // Shows a friendly modal listing all unanswered required questions,
    // grouped by section, with clickable links to navigate directly there.
    // ========================================================================
    function goToMissing(q) {
        try {
            sessionStorage.setItem('fairtprm_missing', JSON.stringify({ id: String(q.id),
                parentText: q.parent ? q.parent.text : '', answer: q.parent ? q.parent.answer : '' }));
        } catch (e) {}
        window.location.href = "?token=" + encodeURIComponent(assessmentUUID) + "&section=" + encodeURIComponent(q.section_index) + "&highlight=" + encodeURIComponent(q.id);
    }
    function showIncompleteModal(result) {
        var overlay = document.getElementById("incompleteModalOverlay");
        var body = document.getElementById("incompleteModalBody");
        var subtitle = document.getElementById("incompleteModalSubtitle");
        var goFirstBtn = document.getElementById("incompleteModalGoFirst");

        var unanswered = result.unanswered || [];
        var totalMissing = unanswered.length;
        subtitle.textContent = totalMissing === 1 ? MISSING_TXT.one : fillTxt(MISSING_TXT.many, totalMissing);

        // Group by section, in the order the server sent them.
        var order = [], groups = {};
        unanswered.forEach(function (q) {
            var k = String(q.section_index);
            if (!groups[k]) { groups[k] = { name: q.section_name, questions: [] }; order.push(k); }
            groups[k].questions.push(q);
        });

        // Built with textContent: question and section text is never parsed as HTML.
        body.textContent = '';
        order.forEach(function (k) {
            var group = groups[k];
            var box = document.createElement('div');
            box.className = 'section-group';
            var head = document.createElement('div');
            head.className = 'section-group-header';
            head.textContent = fillTxt(MISSING_TXT.remaining, group.name, group.questions.length);
            box.appendChild(head);
            group.questions.forEach(function (q) {
                var a = document.createElement('a');
                a.className = 'question-link';
                a.href = '#';
                a.setAttribute('data-qid', String(q.id));
                a.appendChild(document.createTextNode(q.text));
                if (q.parent && q.parent.text) {
                    var why = document.createElement('span');
                    why.className = 'question-link-parent';
                    why.textContent = fillTxt(MISSING_TXT.followup, q.parent.text, q.parent.answer);
                    a.appendChild(why);
                }
                a.addEventListener('click', function (e) { e.preventDefault(); goToMissing(q); });
                box.appendChild(a);
            });
            body.appendChild(box);
        });

        if (unanswered.length > 0) {
            goFirstBtn.style.display = "";
            goFirstBtn.onclick = function () { goToMissing(unanswered[0]); };
        } else {
            goFirstBtn.style.display = "none";
        }

        document.getElementById("incompleteModalClose").onclick = function () {
            overlay.classList.remove("show");
        };
        overlay.onclick = function (e) {
            if (e.target === overlay) overlay.classList.remove("show");
        };

        overlay.classList.add("show");
        goFirstBtn.focus();
    }



