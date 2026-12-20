<?php /*
   grc-frameworks.php: Page script. Included in place; runs in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
(function() {
    // Assessment selector dropdown
    var asSel = document.getElementById('assessmentSelector');
    if (asSel) {
        asSel.addEventListener('change', function() {
            var baseUrl = 'grc-frameworks.php?year=<?php echo $filterYear; ?>';
            if (this.value) {
                window.location = baseUrl + '&assessment_id=' + this.value;
            } else {
                window.location = baseUrl;
            }
        });
    }

    // Scope-assign auto-submit on change
    document.querySelectorAll('.scope-auto-submit').forEach(function(sel) {
        sel.addEventListener('change', function() { this.form.submit(); });
    });

    // Confirm dialogs for forms with data-confirm
    document.addEventListener('submit', function(e) {
        var form = e.target.closest('form[data-confirm]');
        if (form) {
            var msg = form.getAttribute('data-confirm');
            if (!confirm(msg)) {
                e.preventDefault();
            }
        }
    });

    // Scope group toggle
    document.addEventListener('click', function(e) {
        var header = e.target.closest('[data-action="toggle-scope-group"]');
        if (header) {
            header.parentElement.classList.toggle('collapsed');
        }
    });

    // Seed from Assistant (batch)
    var btnGetDesc = document.getElementById('btnGetDescriptions');
    if (btnGetDesc) {
        var _csrfToken = <?php echo json_encode($csrfToken); ?>;
        btnGetDesc.addEventListener('click', function() {
            var btn = this;
            var progressEl = document.getElementById('descProgress');
            var fwId = btn.getAttribute('data-framework-id');

            btn.disabled = true;
            btn.textContent = <?php echo json_encode(t('grc_frameworks.js_generating_descriptions')); ?>;
            progressEl.style.display = 'inline';
            progressEl.textContent = <?php echo json_encode(t('grc_frameworks.js_may_take_a_minute')); ?>;

            fetch('api/grc-unified-assessment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'generate_requirement_descriptions',
                    framework_id: parseInt(fwId),
                    csrf_token: _csrfToken
                })
            })
            .then(function(r) {
                if (!r.ok) {
                    if (r.status === 429) throw new Error(<?php echo json_encode(t('grc_frameworks.js_rate_limit')); ?>);
                    throw new Error(<?php echo json_encode(t('grc_frameworks.js_server_error_prefix')); ?> + r.status + <?php echo json_encode(t('grc_frameworks.js_server_error_suffix')); ?>);
                }
                return r.json();
            })
            .then(function(resp) {
                if (resp.csrf_token) _csrfToken = resp.csrf_token;
                if (resp.success) {
                    var count = resp.generated || 0;
                    btn.textContent = <?php echo json_encode(t('grc_frameworks.js_done_prefix')); ?> + count + <?php echo json_encode(t('grc_frameworks.js_generated_suffix')); ?>;
                    progressEl.style.display = 'none';
                    if (resp.results && resp.results.length > 0) {
                        resp.results.forEach(function(item) {
                            var descCell = document.getElementById('desc-' + item.id);
                            if (descCell) {
                                descCell.textContent = item.description;
                                descCell.style.color = '#374151';
                            }
                            if (item.title) {
                                var titleCell = document.getElementById('title-' + item.id);
                                if (titleCell) titleCell.textContent = item.title;
                            }
                        });
                    }
                    if (resp.total_missing > count) {
                        progressEl.style.display = 'inline';
                        progressEl.textContent = (resp.total_missing - count) + <?php echo json_encode(t('grc_frameworks.js_remaining_suffix')); ?>;
                        btn.disabled = false;
                        btn.textContent = <?php echo json_encode(t('grc_frameworks.seed_from_assistant')); ?> + ' (' + (resp.total_missing - count) + ' ' + <?php echo json_encode(t('grc_frameworks.js_remaining_word')); ?> + ')';
                    }
                } else {
                    btn.disabled = false;
                    btn.textContent = <?php echo json_encode(t('grc_frameworks.seed_from_assistant')); ?>;
                    progressEl.textContent = resp.error || <?php echo json_encode(t('grc_frameworks.js_unknown_error')); ?>;
                }
            })
            .catch(function(err) {
                btn.disabled = false;
                btn.textContent = <?php echo json_encode(t('grc_frameworks.seed_from_assistant')); ?>;
                progressEl.textContent = err.message;
            });
        });
    }
})();
</script>
