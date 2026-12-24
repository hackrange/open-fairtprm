<?php /*
   grc-policies.php: Page script: autosave of the policy editor. Included in place; runs in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
// Filter controls submit their form on change. Wired here rather than with an
// inline onchange: the CSP is script-src 'self' plus a nonce, with no
// unsafe-inline, so inline event-handler attributes never run at all.
document.querySelectorAll('.js-autosubmit').forEach(function(el) {
    el.addEventListener('change', function() {
        if (el.form) el.form.submit();
    });
});

// Confirm before deleting a policy. The CSP is nonce-based, so this is wired
// here rather than with an inline onclick.
document.querySelectorAll('form.js-confirm-delete').forEach(function(form) {
    form.addEventListener('submit', function(ev) {
        if (!window.confirm(form.dataset.confirm)) {
            ev.preventDefault();
        }
    });
});

// Autosave every 30 seconds for forms with class .grc-autosave-form
var autosaveTimer;
document.querySelectorAll('.grc-autosave-form').forEach(function(form) {
    form.addEventListener('input', function() {
        clearTimeout(autosaveTimer);
        autosaveTimer = setTimeout(function() { grcAutosave(form); }, 5000);
    });
});
function grcAutosave(form) {
    var data = {};
    new FormData(form).forEach(function(v, k) { if (k !== 'csrf_token') data[k] = v; });
    fetch('/api/grc-autosave.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            csrf_token: document.querySelector('input[name=csrf_token]').value,
            form_type: form.dataset.formType || 'unknown',
            form_id: form.dataset.formId || null,
            draft_data: data
        })
    }).then(function(r) { return r.json(); }).then(function(d) {
        if (d.csrf_token) document.querySelector('input[name=csrf_token]').value = d.csrf_token;
        var indicator = form.querySelector('.autosave-status');
        if (indicator) { indicator.textContent = 'Draft saved'; setTimeout(function() { indicator.textContent = ''; }, 3000); }
    });
}
</script>
<?php $draftType = 'policy_edit'; require __DIR__ . '/../../../partials/grc-draft-restore.php'; ?>
