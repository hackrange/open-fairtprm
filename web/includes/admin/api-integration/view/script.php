<?php /*
   includes/admin/api-integration.php: Page script. Included in place; runs in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
(function() {
    var radios = document.querySelectorAll('input[name="ai_platform_active"]');
    var panels = {
        openwebui: document.getElementById('panel-openwebui'),
        librechat: document.getElementById('panel-librechat'),
        custom:    document.getElementById('panel-custom'),
        anthropic: document.getElementById('panel-anthropic'),
        openai:    document.getElementById('panel-openai'),
        shared:    document.getElementById('panel-shared')
    };

    function toggle() {
        var val = document.querySelector('input[name="ai_platform_active"]:checked').value;

        // Show/hide config panels
        panels.openwebui.style.display = val === 'openwebui' ? '' : 'none';
        panels.librechat.style.display = val === 'librechat' ? '' : 'none';
        panels.custom.style.display    = val === 'custom'    ? '' : 'none';
        panels.anthropic.style.display = val === 'anthropic' ? '' : 'none';
        panels.openai.style.display    = val === 'openai'    ? '' : 'none';
        panels.shared.style.display    = (val === 'disabled' || val === 'custom' || val === 'anthropic' || val === 'openai') ? 'none' : '';

        // Highlight active choice card
        document.querySelectorAll('.api-choice').forEach(function(card) {
            var radio = card.querySelector('input[type="radio"]');
            if (radio && radio.checked) {
                card.classList.add('api-choice-active');
            } else {
                card.classList.remove('api-choice-active');
            }
        });
    }

    radios.forEach(function(r) {
        r.addEventListener('change', toggle);
    });

    // ----- Custom panel: Copy Example + Download Postman Collection -----
    var customHeadersField = document.getElementById('custom_headers');
    var customUrlField     = document.getElementById('custom_api_url');
    var copyBtn            = document.getElementById('custom_copy_example');
    var dlBtn              = document.getElementById('custom_download_postman');
    var statusEl           = document.getElementById('custom_action_status');

    function flashStatus(msg) {
        if (!statusEl) return;
        statusEl.textContent = msg;
        statusEl.style.display = 'inline';
        clearTimeout(statusEl._t);
        statusEl._t = setTimeout(function() { statusEl.style.display = 'none'; }, 2500);
    }

    function getEffectiveHeadersText() {
        return (customHeadersField.value && customHeadersField.value.trim())
            ? customHeadersField.value
            : customHeadersField.placeholder;
    }

    function getEffectiveUrl() {
        return (customUrlField.value && customUrlField.value.trim())
            ? customUrlField.value.trim()
            : 'https://your-ai-api.example.com/v1/infer';
    }

    function parseHeadersBlob(text) {
        var headers = [];
        var headerRe = /-H\s+'([^']+)'/g;
        var m;
        while ((m = headerRe.exec(text)) !== null) {
            var line  = m[1];
            var idx   = line.indexOf(':');
            var key   = idx >= 0 ? line.slice(0, idx).trim() : line.trim();
            var value = idx >= 0 ? line.slice(idx + 1).trim() : '';
            headers.push({ key: key, value: value, type: 'text' });
        }
        var bodyMatch = text.match(/--data-raw\s+'([\s\S]*?)'\s*$/);
        return { headers: headers, body: bodyMatch ? bodyMatch[1] : '' };
    }

    if (copyBtn) {
        copyBtn.addEventListener('click', function() {
            var example = customHeadersField.placeholder || '';
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(example).then(
                    function() { flashStatus(<?php echo json_encode(t('admin_api-integration.js_example_copied')); ?>); },
                    function() { flashStatus(<?php echo json_encode(t('admin_api-integration.js_copy_failed')); ?>); }
                );
            } else {
                // Fallback for older browsers / non-https contexts
                var ta = document.createElement('textarea');
                ta.value = example;
                ta.style.position = 'fixed';
                ta.style.left = '-9999px';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); flashStatus(<?php echo json_encode(t('admin_api-integration.js_example_copied')); ?>); }
                catch (e) { flashStatus(<?php echo json_encode(t('admin_api-integration.js_copy_failed')); ?>); }
                document.body.removeChild(ta);
            }
        });
    }

    if (dlBtn) {
        dlBtn.addEventListener('click', function() {
            var url    = getEffectiveUrl();
            var parsed = parseHeadersBlob(getEffectiveHeadersText());

            // Inject the configured secret header by name (value is intentionally
            // left as a placeholder — the encrypted secret never leaves the server).
            var secretNameField = document.getElementById('custom_secret_header_name');
            var secretName = (secretNameField && secretNameField.value.trim()) || '';
            if (secretName) {
                var nameLower = secretName.toLowerCase();
                parsed.headers = parsed.headers.filter(function(h) {
                    return (h.key || '').toLowerCase() !== nameLower;
                });
                parsed.headers.push({
                    key: secretName,
                    value: '<set in Postman — actual secret is server-side only>',
                    type: 'text'
                });
            }

            var collection = {
                info: {
                    name: 'Fair TPRM — Custom AI Integration',
                    description: 'Imported from Fair TPRM admin (Custom AI panel). Replace the literal "SAMPLE" inside the body with a real prompt to test. At runtime, Fair TPRM JSON-string-escapes the prompt and substitutes it for "SAMPLE" automatically. The secret header value is NOT included in this export — set it manually in Postman before sending.',
                    schema: 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json'
                },
                item: [{
                    name: 'Custom AI Inference',
                    request: {
                        method: 'POST',
                        header: parsed.headers,
                        body: {
                            mode: 'raw',
                            raw: parsed.body,
                            options: { raw: { language: 'json' } }
                        },
                        url: { raw: url }
                    }
                }]
            };

            var blob = new Blob(
                [JSON.stringify(collection, null, 2)],
                { type: 'application/json' }
            );
            var a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'fair-tprm-custom-ai.postman_collection.json';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            setTimeout(function() { URL.revokeObjectURL(a.href); }, 1000);

            flashStatus(<?php echo json_encode(t('admin_api-integration.js_postman_downloaded')); ?>);
        });
    }

    // ----- Model dropdowns: query the active platform's /models list -----
    // Uses api/ai-models.php (saved URL + token). Selecting a model fills the
    // matching text input, which is what gets submitted.
    var aiCsrf = <?php echo json_encode($csrfToken); ?>;
    var modelSelects = document.querySelectorAll('.ai-model-select');
    var loadButtons  = document.querySelectorAll('.ai-load-models');
    var modelMsgs    = document.querySelectorAll('.ai-models-msg');

    function setModelMsg(text, isError) {
        modelMsgs.forEach(function (m) {
            m.textContent = text;
            m.style.color = isError ? '#b91c1c' : '#6b7280';
        });
    }

    modelSelects.forEach(function (sel) {
        sel.addEventListener('change', function () {
            if (!sel.value) return;
            var input = document.getElementById(sel.getAttribute('data-target'));
            if (input) input.value = sel.value;
        });
    });

    function populateModels(models) {
        modelSelects.forEach(function (sel) {
            var input = document.getElementById(sel.getAttribute('data-target'));
            var current = input ? input.value : '';
            sel.innerHTML = '';
            var ph = document.createElement('option');
            ph.value = ''; ph.textContent = <?php echo json_encode(t('admin_api-integration.js_select_a_model')); ?>;
            sel.appendChild(ph);
            var found = false;
            models.forEach(function (m) {
                var o = document.createElement('option');
                o.value = m.id;
                o.textContent = (m.name && m.name !== m.id) ? (m.name + '  (' + m.id + ')') : m.id;
                if (m.id === current) { o.selected = true; found = true; }
                sel.appendChild(o);
            });
            if (current && !found) {
                var o2 = document.createElement('option');
                o2.value = current; o2.textContent = current + '  (current — not in list)';
                o2.selected = true;
                sel.appendChild(o2);
            }
        });
    }

    function loadModels() {
        loadButtons.forEach(function (b) { b.disabled = true; });
        setModelMsg(<?php echo json_encode(t('admin_ai-platform.models_loading')); ?>, false);
        // Query the platform the admin is currently editing (the selected card),
        // not whatever happens to be the saved active platform.
        var checked = document.querySelector('input[name="ai_platform_active"]:checked');
        var selPlatform = checked ? checked.value : '';
        fetch('api/ai-models.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ csrf_token: aiCsrf, platform: selPlatform })
        }).then(function (r) { return r.json(); }).then(function (data) {
            if (data && data.success && data.models && data.models.length) {
                populateModels(data.models);
                setModelMsg(data.models.length + <?php echo json_encode(t('admin_api-integration.js_models_loaded_suffix')); ?>, false);
            } else {
                setModelMsg((data && data.error) ? data.error : <?php echo json_encode(t('admin_api-integration.js_could_not_load_models')); ?>, true);
            }
        }).catch(function (e) {
            setModelMsg(<?php echo json_encode(t('admin_api-integration.js_could_not_load_models_prefix')); ?> + e.message, true);
        }).finally(function () {
            loadButtons.forEach(function (b) { b.disabled = false; });
        });
    }

    loadButtons.forEach(function (b) { b.addEventListener('click', loadModels); });
})();
</script>
