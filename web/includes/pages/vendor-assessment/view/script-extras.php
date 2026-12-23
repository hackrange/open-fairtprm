<?php /*
   vendor-assessment.php: Page script, part 3: certificate modal, help panels, conditional questions. Included in
   place; runs in the page's scope.
*/ ?>
        // ========================================================================
    // CERTIFICATE MODAL
    // On first visit, we pop up a modal asking "got an ISO cert?" If yes,
    // they can upload it right there. If no, we dismiss and let them do
    // the full questionnaire. We remember their choice in sessionStorage.
    // ========================================================================
    const certModalOverlay = document.getElementById('certModalOverlay');
    if (certModalOverlay) {
        const certYesBtn = document.getElementById('certYesBtn');
        const certNoBtn = document.getElementById('certNoBtn');
        const certBackBtn = document.getElementById('certBackBtn');
        const certModalButtons = document.getElementById('certModalButtons');
        const certModalUpload = document.getElementById('certModalUpload');
        const modalCertForm = document.getElementById('modalCertificateForm');
        const modalCertInput = document.getElementById('modalCertificateFile');
        const modalCertZone = document.getElementById('modalCertUploadZone');

        // Only show the modal if they haven't already dismissed it
        const certPromptKey = 'certPromptDismissed_' + assessmentUUID;
        if (!sessionStorage.getItem(certPromptKey)) {
            certModalOverlay.classList.add('show');
        }

        certYesBtn.addEventListener('click', () => {
            certModalButtons.style.display = 'none';
            certModalUpload.classList.add('show');
        });

        certNoBtn.addEventListener('click', () => {
            sessionStorage.setItem(certPromptKey, 'true');
            certModalOverlay.classList.remove('show');
        });

        certBackBtn.addEventListener('click', () => {
            certModalButtons.style.display = 'flex';
            certModalUpload.classList.remove('show');
        });

        modalCertInput.addEventListener('change', function() {
            if (this.files.length) {
                modalCertZone.classList.add('has-file');
                var ftEl2 = modalCertZone.querySelector('.file-upload-text');
                ftEl2.textContent = '';
                var s2 = document.createElement('strong'); s2.textContent = this.files[0].name;
                ftEl2.appendChild(s2); ftEl2.appendChild(document.createElement('br'));
                var sm2 = document.createElement('small'); sm2.textContent = 'Click to change';
                ftEl2.appendChild(sm2);
            }
        });

        modalCertForm.addEventListener('submit', async function(e) {
            e.preventDefault();

            if (!modalCertInput.files.length) {
                alert('Please select a certificate file to upload.');
                return;
            }

            const formData = new FormData(this);
            showAutosave('saving', 'Uploading certificate...');

            try {
                const response = await fetch('/api/assessment-certificate-upload.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                updateCsrfToken(result.csrf_token);
                if (result.success) {
                    showAutosave('saved', 'Certificate uploaded');
                    alert('Thank you! Your ISO 27001:2022 certificate has been uploaded successfully. The assessment is now complete.');
                    window.location.reload();
                } else {
                    showAutosave('error', result.message || 'Upload failed');
                    alert(result.message || 'Upload failed');
                }
            } catch (error) {
                showAutosave('error', 'Upload failed');
                alert('An error occurred while uploading the certificate.');
            }
        });
    }

    // Pre-fill the company legal name field with the vendor name if it's empty.
    // Small convenience that saves the vendor a few keystrokes.
    // A new request has no vendor name yet, only a stand-in: that is never typed into the box.
    const vendorName = <?php echo json_encode($assessment['vendor_name'] === '(New Vendor)' ? '' : $assessment['vendor_name']); ?>;
    document.querySelectorAll('input[type="text"].autosave-input').forEach(input => {
        const label = input.closest('.question')?.querySelector('.question-label');
        if (label && label.textContent.toLowerCase().includes('legal name') && !input.value && vendorName) {
            input.value = vendorName;
        }
    });

    // ========================================================================
    // CONDITIONAL LOGIC
    // Show/hide questions based on parent question values.
    // ========================================================================
    // A condition value is one answer or a JSON array meaning "any of these";
    // empty means "once the parent has any answer". A question shows only when
    // its parent matches AND the parent is itself showing, so changing an early
    // answer closes the whole chain below it (mirrors isQuestionVisible()).
    // "?" help: click (or Enter/Space) toggles the explanation under the
    // question; Escape closes it. Plain toggle, so it works on touch screens.
    document.querySelectorAll('.qhelp-btn').forEach(function(btn) {
        var panel = document.getElementById(btn.getAttribute('aria-controls'));
        if (!panel) return;
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            var open = panel.hasAttribute('hidden');
            if (open) { panel.removeAttribute('hidden'); } else { panel.setAttribute('hidden', ''); }
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        btn.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !panel.hasAttribute('hidden')) {
                panel.setAttribute('hidden', '');
                btn.setAttribute('aria-expanded', 'false');
            }
        });
    });

    function conditionValues(raw) {
        raw = (raw || '').trim();
        if (raw === '') return [];
        if (raw.charAt(0) === '[') {
            try {
                var list = JSON.parse(raw);
                if (Array.isArray(list)) {
                    return list.map(function(v) { return String(v).trim(); }).filter(function(v) { return v !== ''; });
                }
            } catch (e) { /* not JSON: treat as a single value */ }
        }
        return [raw];
    }
    function currentAnswers(q) {
        var out = [];
        q.querySelectorAll('input[type="radio"]:checked, input[type="checkbox"]:checked').forEach(function(i) {
            if (i.value !== '') out.push(i.value.trim());
        });
        if (out.length) return out;
        var field = q.querySelector('select.autosave-input, input[type="text"].autosave-input, input[type="number"].autosave-input, input[type="date"].autosave-input, input[type="email"].autosave-input, input[type="tel"].autosave-input, textarea.autosave-input');
        if (field && field.value.trim() !== '') out.push(field.value.trim());
        return out;
    }
    function evaluateConditionalQuestions() {
        var items = Array.prototype.slice.call(document.querySelectorAll('.question[data-depends-on]'));
        // Repeat until stable so chains settle in any order (bounded by depth).
        for (var pass = 0; pass < 25; pass++) {
            var changed = false;
            items.forEach(function(el) {
                var parentQuestion = document.querySelector('.question[data-question-id="' + el.dataset.dependsOn + '"]');
                if (!parentQuestion) {
                    // Parent is on another section: the server already decided.
                    return;
                }
                var wanted = conditionValues(el.dataset.dependsValue);
                var answers = currentAnswers(parentQuestion);
                var matches = answers.length > 0 && (wanted.length === 0 || answers.some(function(a) { return wanted.indexOf(a) !== -1; }));
                var parentShown = !parentQuestion.classList.contains('conditional-hidden');
                var shouldShow = matches && parentShown;
                var isShown = !el.classList.contains('conditional-hidden');
                if (shouldShow !== isShown) {
                    changed = true;
                    el.style.display = shouldShow ? '' : 'none';
                    el.classList.toggle('conditional-hidden', !shouldShow);
                }
            });
            if (!changed) break;
        }
    }

    // Evaluate on page load
    evaluateConditionalQuestions();

    // Re-evaluate when any input changes
    document.querySelectorAll('.autosave-input, .autosave-checkbox').forEach(function(input) {
        input.addEventListener('change', function() {
            setTimeout(evaluateConditionalQuestions, 50);
        });
        if (input.type !== 'radio' && input.type !== 'checkbox') {
            input.addEventListener('input', function() {
                setTimeout(evaluateConditionalQuestions, 50);
            });
        }
    });

    // Procurement Onboarding -> scoring-disabled banner. Show the warning whenever
    // the answer to the vsu_onboarded question is "No", updating live as it changes.
    document.querySelectorAll('[data-vsu-scoring-banner]').forEach(function(banner) {
        var q = banner.closest('.question');
        if (!q) return;
        function syncBanner() {
            var checked = q.querySelector('input[type="radio"]:checked, input[type="checkbox"]:checked');
            var isNo = !!checked && /^no$/i.test((checked.value || '').trim());
            banner.style.display = isNo ? 'flex' : 'none';
        }
        q.querySelectorAll('input[type="radio"], input[type="checkbox"]').forEach(function(inp) {
            inp.addEventListener('change', syncBanner);
        });
        syncBanner();
    });

    // Initialize answered state on page load
    initializeAnsweredState();
    </script>
