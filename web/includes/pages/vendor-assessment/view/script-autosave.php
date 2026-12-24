<?php /*
   vendor-assessment.php: Page script, part 1: setup, autosave, file uploads, certificate form. Included in place;
   runs in the page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
    // ========================================================================
    // AUTOSAVE SYSTEM
    // Every time the vendor changes a field, we save it to the server after
    // a 1-second debounce. This way they never lose their work, even if their
    // browser crashes or their cat walks across the keyboard.
    // ========================================================================
    const assessmentUUID = <?php echo json_encode($uuid); ?>;
    let csrfToken = <?php echo json_encode($csrfToken); ?>;
    // Minimal certificate mode: the cert is one required step, not a shortcut that
    // completes the assessment. After upload we move the vendor on to the questions.
    const CERT_MINIMAL_MODE = <?php echo $isMinimal ? 'true' : 'false'; ?>;
    const CERT_FIRST_QUESTION_SECTION = <?php echo json_encode(!empty($navIndexes) ? $navIndexes[0] : 0); ?>;

    var MISSING_TXT = <?php echo json_encode([
        'one'       => t('vendor-assessment.missing_count_one'),
        'many'      => t('vendor-assessment.missing_count_many'),
        'remaining' => t('vendor-assessment.missing_section_remaining'),
        'followup'  => t('vendor-assessment.missing_followup'),
        'here'      => t('vendor-assessment.missing_here'),
        'hereWhy'   => t('vendor-assessment.missing_here_followup'),
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;
    // "%s" / "%d" placeholders, filled in order.
    function fillTxt(tpl) {
        var args = Array.prototype.slice.call(arguments, 1), k = 0;
        return String(tpl).replace(/%[sd]/g, function () { return k < args.length ? String(args[k++]) : ''; });
    }
    // If navigated here with ?highlight=questionId, scroll to and highlight that question
    (function() {
        var params = new URLSearchParams(window.location.search);
        var highlightId = params.get("highlight");
        if (highlightId) {
            var el = /^\d+$/.test(highlightId) ? document.querySelector('.question[data-question-id="' + highlightId + '"]') : null;
            if (el) {
                el.classList.add("error");
                el.style.scrollMarginTop = "20px";
                // Say why this box is needed (follow-ups read alike), then put the cursor in it.
                var info = null;
                try { info = JSON.parse(sessionStorage.getItem('fairtprm_missing') || 'null'); sessionStorage.removeItem('fairtprm_missing'); } catch (e) {}
                var note = document.createElement('div');
                note.className = 'missing-note';
                note.setAttribute('role', 'alert');
                note.textContent = (info && info.id === highlightId && info.parentText)
                    ? fillTxt(MISSING_TXT.hereWhy, info.answer, info.parentText) : MISSING_TXT.here;
                var row = el.querySelector('.question-label-row');
                if (row && row.parentNode) row.parentNode.insertBefore(note, row.nextSibling); else el.insertBefore(note, el.firstChild);
                setTimeout(function() {
                    el.scrollIntoView({ behavior: "smooth", block: "center" });
                    var field = el.querySelector('textarea, input:not([type="hidden"]):not([type="file"]), select, button, input[type="file"]');
                    if (field) { try { field.focus({ preventScroll: true }); } catch (e) { field.focus(); } }
                }, 300);
                // The note goes away once the box is answered.
                el.addEventListener('change', function () { if (note.parentNode) note.parentNode.removeChild(note); }, { once: true });
            }
        }
    })();
    // "Clear previous answers": wipe all prefilled responses server-side, then reload
    // to a freshly blank form. Uses the existing (whitelisted) autosave endpoint.
    (function() {
        var clearBtn = document.getElementById('clearPrevAnswersBtn');
        if (!clearBtn) return;
        clearBtn.addEventListener('click', function() {
            if (!confirm('This will clear ALL answers on this assessment so you can start fresh. Continue?')) return;
            clearBtn.disabled = true;
            var fd = new FormData();
            fd.append('action', 'clear_all');
            fd.append('assessment_uuid', assessmentUUID);
            fd.append('csrf_token', csrfToken);
            fetch('api/assessment-autosave.php', { method: 'POST', body: fd })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res && res.success) {
                        window.location.reload();
                    } else {
                        if (res && res.csrf_token) { csrfToken = res.csrf_token; }
                        alert((res && res.message) || 'Could not clear answers. Please try again.');
                        clearBtn.disabled = false;
                    }
                })
                .catch(function() {
                    alert('Could not clear answers. Please try again.');
                    clearBtn.disabled = false;
                });
        });
    })();

    const EDIT_QS = <?php echo json_encode($editQs); ?>;
    let savePromise = null;            // the running save loop, if any
    const pendingSaves = new Map();    // question id -> newest value still to send
    const saveTimers = new Map();      // question id -> { timer, value }: one typing delay per question

    // What the server holds for each question on this page: the answers it drew, then each one it accepted.
    const savedAnswers = new Map();
    const answerKey = (value) => Array.isArray(value) ? (value.length ? JSON.stringify(value) : '') : String(value ?? '');
    function pageAnswers(drawn) {
        const out = {};
        document.querySelectorAll('.autosave-input, .autosave-checkbox').forEach(input => {
            const qid = input.dataset.qid;
            if (!qid) return;
            const on = drawn ? input.defaultChecked : input.checked;
            if (input.type === 'checkbox') {
                if (!out[qid]) out[qid] = [];
                if (on) out[qid].push(input.value);
            } else if (input.type === 'radio') {
                if (out[qid] === undefined) out[qid] = '';
                if (on) out[qid] = input.value;
            } else if (drawn && input.tagName === 'SELECT') {
                const opt = Array.from(input.options).find(o => o.defaultSelected) || input.options[0];
                out[qid] = opt ? opt.value : '';
            } else {
                out[qid] = drawn ? input.defaultValue : input.value;
            }
        });
        return out;
    }
    Object.entries(pageAnswers(true)).forEach(([qid, value]) => savedAnswers.set(qid, answerKey(value)));

    // Update CSRF token when a new one is returned from the server
    function updateCsrfToken(newToken) {
        if (newToken) {
            csrfToken = newToken;
            // Update hidden form fields too
            document.querySelectorAll('input[name="csrf_token"]').forEach(input => {
                input.value = newToken;
            });
        }
    }

    // Mark a question as answered or not based on its value
    function updateQuestionAnswered(questionElement, hasValue) {
        if (hasValue) {
            questionElement.classList.add('answered');
        } else {
            questionElement.classList.remove('answered');
        }
        // Clear any error state when answered
        if (hasValue) {
            questionElement.classList.remove('error');
        }
    }

    // Check if a question has a valid answer
    function checkQuestionValue(questionElement) {
        const qid = questionElement.dataset.questionId;
        const input = questionElement.querySelector('.autosave-input, .autosave-checkbox, .autosave-file');

        if (!input) return false;

        // Check based on input type
        if (input.type === 'radio') {
            const checked = questionElement.querySelector('input[type="radio"]:checked');
            return checked !== null;
        } else if (input.type === 'checkbox' || input.classList.contains('autosave-checkbox')) {
            const checked = questionElement.querySelectorAll('input[type="checkbox"]:checked');
            return checked.length > 0;
        } else if (input.classList.contains('autosave-file')) {
            const fileUpload = questionElement.querySelector('.file-upload');
            return fileUpload && fileUpload.classList.contains('has-file');
        } else {
            return input.value.trim() !== '';
        }
    }

    // Initialize answered state for all questions on page load
    function initializeAnsweredState() {
        document.querySelectorAll('.question[data-question-id]').forEach(q => {
            updateQuestionAnswered(q, checkQuestionValue(q));
        });
    }

    // Show/hide the autosave indicator toast
    function showAutosave(status, text) {
        const indicator = document.getElementById('autosaveIndicator');
        indicator.className = 'autosave-indicator show ' + status;
        indicator.querySelector('.indicator-text').textContent = text;

        if (status === 'saved') {
            setTimeout(() => {
                indicator.classList.remove('show');
            }, 2000);
        }
    }

    // Send one answer. Returns 'saved', 'refused' (the server said no) or 'failed' (worth sending again).
    async function sendAnswer(questionId, value) {
        const formData = new FormData();
        formData.append('csrf_token', csrfToken);
        formData.append('assessment_uuid', assessmentUUID);
        formData.append('question_id', questionId);
        formData.append('value', Array.isArray(value) ? JSON.stringify(value) : value);
        try {
            const response = await fetch('/api/assessment-autosave.php', { method: 'POST', body: formData });
            const result = await response.json();
            updateCsrfToken(result.csrf_token);
            const questionEl = document.querySelector(`.question[data-question-id="${questionId}"]`);
            const hasValue = Array.isArray(value) ? value.length > 0 : String(value).trim() !== '';
            if (result.success) {
                savedAnswers.set(String(questionId), answerKey(value));
                // A newer answer to the same question decides the check mark, not this one.
                if (questionEl && !pendingSaves.has(String(questionId))) updateQuestionAnswered(questionEl, hasValue);
                return 'saved';
            }
            if (questionEl) updateQuestionAnswered(questionEl, false);
            showAutosave('error', result.message || 'Error saving');
            return response.status === 403 || response.status >= 500 ? 'failed' : 'refused';
        } catch (error) {
            console.error('Autosave error:', error);
            const el = document.querySelector(`.question[data-question-id="${questionId}"]`);
            if (el) updateQuestionAnswered(el, false);
            showAutosave('error', 'Error saving');
            return 'failed';
        }
    }

    // Send everything that waits, one answer at a time. An answer given while a save runs joins the queue.
    // An answer that could not be sent stays queued and goes out with the next save.
    function flushSaves() {
        if (savePromise) return savePromise;
        if (!pendingSaves.size) return Promise.resolve(true);
        savePromise = (async () => {
            const failed = new Map();
            let refused = false;
            showAutosave('saving', 'Saving...');
            while (pendingSaves.size) {
                const [qid, value] = pendingSaves.entries().next().value;
                pendingSaves.delete(qid);
                const outcome = await sendAnswer(qid, value);
                failed.delete(qid);
                if (outcome === 'failed') failed.set(qid, value);
                if (outcome === 'refused') refused = true;
            }
            failed.forEach((value, qid) => { if (!pendingSaves.has(qid)) pendingSaves.set(qid, value); });
            if (!failed.size && !refused) showAutosave('saved', 'Saved');
            return !failed.size;
        })();
        return savePromise.finally(() => { savePromise = null; });
    }

    function dropTimer(qid) {
        const t = saveTimers.get(qid);
        if (t) { clearTimeout(t.timer); saveTimers.delete(qid); }
    }

    // Queue an answer and save it now
    function autosave(questionId, value) {
        const qid = String(questionId);
        dropTimer(qid);
        pendingSaves.set(qid, value);
        return flushSaves();
    }

    // Debounced version for text inputs -- wait 1 second after typing stops
    function debouncedAutosave(questionId, value) {
        const qid = String(questionId);
        dropTimer(qid);
        saveTimers.set(qid, { value: value, timer: setTimeout(() => { autosave(qid, value); }, 1000) });
    }

    // Send what is still waiting for its typing delay too, and wait until all of it is through.
    async function settleSaves() {
        saveTimers.forEach((t, qid) => { clearTimeout(t.timer); pendingSaves.set(qid, t.value); });
        saveTimers.clear();
        if (savePromise) await savePromise;
        return flushSaves();
    }

    // Leaving with an answer that is not saved yet: the browser asks first.
    window.addEventListener('beforeunload', function(e) {
        if (savePromise || pendingSaves.size || saveTimers.size) { e.preventDefault(); e.returnValue = ''; }
    });

    // A chosen answer of a pick-one question is taken back by choosing it again (mouse, touch or the space bar).
    // The second click of a double click does not count.
    const chosen = new Map(); // question's field name -> { input, at }
    const clearChoice = function(input) {
        input.checked = false;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    };
    document.querySelectorAll('input[type="radio"].autosave-input').forEach(input => {
        if (input.checked) chosen.set(input.name, { input: input, at: 0 });
        input.addEventListener('click', function() {
            const last = chosen.get(this.name);
            if (!last || last.input !== this || Date.now() - last.at < 500) return;
            clearChoice(this);
        });
        // Browsers send no click for the space bar on a radio button that is already on
        let spaceOnChosen = false;
        input.addEventListener('keydown', function(e) {
            if (e.key === ' ' && !e.repeat) spaceOnChosen = this.checked;
        });
        input.addEventListener('keyup', function(e) {
            if (e.key !== ' ' || !spaceOnChosen) return;
            spaceOnChosen = false;
            e.preventDefault();
            if (this.checked) clearChoice(this);
        });
    });

    // Wire up autosave on all input fields
    document.querySelectorAll('.autosave-input').forEach(input => {
        if (input.type === 'radio') {
            // Radios save immediately on click -- no debounce needed
            input.addEventListener('change', function() {
                // The option lights up at once; the question's check mark waits for the server.
                this.closest('.question')?.classList.remove('error');
                // Handle both radio-group and button-group-container
                const radioGroup = this.closest('.radio-group');
                const buttonGroup = this.closest('.button-group-container');
                if (radioGroup) {
                    radioGroup.querySelectorAll('.radio-option').forEach(opt => opt.classList.remove('selected'));
                    this.closest('.radio-option')?.classList.toggle('selected', this.checked);
                }
                if (buttonGroup) {
                    buttonGroup.querySelectorAll('.button-group-option').forEach(opt => opt.classList.remove('selected'));
                    this.closest('.button-group-option')?.classList.toggle('selected', this.checked);
                }
                chosen.set(this.name, this.checked ? { input: this, at: Date.now() } : null);
                autosave(this.dataset.qid, this.checked ? this.value : '');
            });
        } else if (input.type === 'email') {
            // Email -- validate before saving
            input.addEventListener('input', function() {
                var msgEl = this.parentElement.querySelector('.email-validation-msg');
                if (this.value && !this.validity.valid) {
                    if (msgEl) { msgEl.textContent = 'Please enter a valid email address'; msgEl.style.display = 'block'; }
                    this.style.borderColor = '#ef4444';
                } else {
                    if (msgEl) { msgEl.style.display = 'none'; }
                    this.style.borderColor = '';
                    debouncedAutosave(this.dataset.qid, this.value);
                }
            });
            input.addEventListener('change', function() {
                var msgEl = this.parentElement.querySelector('.email-validation-msg');
                if (this.value && !this.validity.valid) {
                    if (msgEl) { msgEl.textContent = 'Please enter a valid email address'; msgEl.style.display = 'block'; }
                    this.style.borderColor = '#ef4444';
                } else {
                    if (msgEl) { msgEl.style.display = 'none'; }
                    this.style.borderColor = '';
                    autosave(this.dataset.qid, this.value);
                }
            });
        } else {
            // Text/textarea/select -- debounce on input, immediate on change (blur).
            // A domain box queues the cleaned domain, so a late debounced save
            // never puts the pasted URL back.
            var valueOf = function (el) {
                return (el.hasAttribute('data-domain-input') && window.fairtprmNormalizeDomain) ? window.fairtprmNormalizeDomain(el.value) : el.value;
            };
            input.addEventListener('input', function() {
                debouncedAutosave(this.dataset.qid, valueOf(this));
            });
            input.addEventListener('change', function() {
                autosave(this.dataset.qid, valueOf(this));
            });
        }
    });

    // Checkbox autosave -- collect all checked values and save as JSON array
    document.querySelectorAll('.autosave-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const qid = this.dataset.qid;
            const questionEl = this.closest('.question');
            const checkboxes = document.querySelectorAll(`input[data-qid="${qid}"]`);
            const values = [];
            checkboxes.forEach(cb => {
                var parentLabel = cb.closest('.checkbox-option') || cb.closest('.button-group-option');
                if (parentLabel) parentLabel.classList.toggle('selected', cb.checked);
                if (cb.checked) values.push(cb.value);
            });
            if (questionEl && values.length > 0) questionEl.classList.remove('error');
            autosave(qid, values);
        });
    });

    // File upload zones -- click to browse or drag and drop
    document.querySelectorAll('.file-upload').forEach(zone => {
        zone.addEventListener('click', () => {
            zone.querySelector('input[type="file"]').click();
        });

        zone.addEventListener('dragover', (e) => {
            e.preventDefault();
            zone.style.borderColor = 'var(--primary-color)';
        });

        zone.addEventListener('dragleave', () => {
            zone.style.borderColor = '#d1d5db';
        });

        zone.addEventListener('drop', (e) => {
            e.preventDefault();
            zone.style.borderColor = '#d1d5db';
            const input = zone.querySelector('input[type="file"]');
            input.files = e.dataTransfer.files;
            input.dispatchEvent(new Event('change'));
        });
    });

    // Handle file uploads via the autosave file inputs
    document.querySelectorAll('.autosave-file').forEach(input => {
        input.addEventListener('change', async function() {
            if (!this.files.length) return;
            await settleSaves();

            const formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('assessment_uuid', assessmentUUID);
            formData.append('question_id', this.dataset.qid);
            formData.append('file', this.files[0]);

            showAutosave('saving', 'Uploading...');

            try {
                const response = await fetch('/api/assessment-file-upload.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                if (result.success) {
                    showAutosave('saved', 'File uploaded');
                    updateCsrfToken(result.csrf_token);
                    this.closest('.file-upload').classList.add('has-file');
                    this.closest('.file-upload').querySelector('.file-upload-text').innerHTML =
                        '<strong>File uploaded</strong> - Click to replace';
                    // Update answered state
                    const questionEl = this.closest('.question');
                    if (questionEl) {
                        updateQuestionAnswered(questionEl, true);
                    }
                } else {
                    showAutosave('error', result.message || 'Upload failed');
                }
            } catch (error) {
                showAutosave('error', 'Upload failed');
            }
        });
    });

    // ========================================================================
    // CERTIFICATE FORM (the in-page version, not the modal)
    // ========================================================================
    const certForm = document.getElementById('certificateForm');
    if (certForm) {
        const certInput = document.getElementById('certificateFile');
        const certZone = document.getElementById('certUploadZone');

        certInput.addEventListener('change', function() {
            if (this.files.length) {
                certZone.classList.add('has-file');
                var ftEl = certZone.querySelector('.file-upload-text');
                ftEl.textContent = '';
                var s1 = document.createElement('strong'); s1.textContent = this.files[0].name;
                ftEl.appendChild(s1); ftEl.appendChild(document.createElement('br'));
                var sm1 = document.createElement('small'); sm1.textContent = 'Click to change';
                ftEl.appendChild(sm1);
            }
        });

        certForm.addEventListener('submit', async function(e) {
            e.preventDefault();

            const formData = new FormData(this);

            if (!certInput.files.length) {
                alert('Please select a certificate file to upload.');
                return;
            }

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
                    if (CERT_MINIMAL_MODE) {
                        // Cert stored, but the assessment isn't done -- continue to the questions.
                        window.location.href = '?token=' + encodeURIComponent(assessmentUUID) + EDIT_QS + '&section=' + CERT_FIRST_QUESTION_SECTION;
                    } else {
                        window.location.reload();
                    }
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

