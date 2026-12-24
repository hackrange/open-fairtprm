<?php
// GRC forms that save drafts (.grc-autosave-form): offers the signed-in user's saved draft on the empty or reopened
// form, and forgets it once the form was saved. Included after the form with $draftType set; page scope.
$draftFields = ['policy_edit' => 'policy_id', 'risk_edit' => 'risk_id', 'control_edit' => 'control_id'];
$draftSaves = ['create', 'new_version', 'update', 'create_risk', 'update_risk'];
$draftKey = [':u' => (int)$user['id'], ':t' => $draftType];
if (($msgType ?? '') === 'success' && in_array($_POST['action'] ?? '', $draftSaves, true)) {
    $db->query('DELETE FROM grc_autosave_drafts WHERE user_id = :u AND form_type = :t AND form_id = :i',
        $draftKey + [':i' => (string)((int)($_POST[$draftFields[$draftType]] ?? 0) ?: 'new')]);
} elseif (($_GET['msg'] ?? '') === 'created') {
    $db->query("DELETE FROM grc_autosave_drafts WHERE user_id = :u AND form_type = :t AND form_id = 'new'", $draftKey);
}
$drafts = [];
foreach ($db->fetchAll('SELECT form_id, draft_data, last_saved_at FROM grc_autosave_drafts WHERE user_id = :u AND form_type = :t', $draftKey) as $d) {
    $drafts[(string)$d['form_id']] = ['data' => json_decode((string)$d['draft_data'], true) ?: [],
        'text' => t('grc_draft.found', formatLocalTime((string)$d['last_saved_at']))];
}
if (!$drafts) return;
?>
<script nonce="<?php echo cspNonce(); ?>">
(function() {
    var drafts = <?php echo json_encode($drafts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    document.querySelectorAll('.grc-autosave-form').forEach(function(form) {
        var draft = drafts[form.dataset.formId];
        if (!draft) return;
        // Hidden fields say what the form does and are never taken from a draft
        var fields = Array.from(form.elements).filter(function(el) { return el.name && el.type !== 'hidden' && el.type !== 'file' && !/\[\]$/.test(el.name); });
        var differs = fields.some(function(el) {
            return el.type === 'checkbox' ? el.checked !== (el.name in draft.data) : el.name in draft.data && el.type !== 'radio' && el.value !== draft.data[el.name];
        });
        if (!differs) return;
        var box = document.createElement('div');
        box.className = 'alert alert-info grc-draft';
        box.append(draft.text + ' ');
        var button = function(label, run) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'btn btn-outline btn-sm'; b.style.marginLeft = '8px'; b.textContent = label;
            b.addEventListener('click', function() { run(); box.remove(); });
            box.append(b);
        };
        button(<?php echo json_encode(t('grc_draft.restore'), JSON_HEX_TAG | JSON_HEX_AMP); ?>, function() {
            fields.forEach(function(el) {
                if (el.type === 'checkbox') el.checked = el.name in draft.data;
                else if (el.type === 'radio') el.checked = draft.data[el.name] === el.value;
                else if (el.name in draft.data) el.value = draft.data[el.name];
            });
        });
        button(<?php echo json_encode(t('grc_draft.discard'), JSON_HEX_TAG | JSON_HEX_AMP); ?>, function() {
            fetch('/api/grc-autosave.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({
                action: 'discard', csrf_token: document.querySelector('input[name=csrf_token]').value, form_type: form.dataset.formType, form_id: form.dataset.formId }) })
                .then(function(r) { return r.json(); })
                .then(function(d) { if (d.csrf_token) document.querySelectorAll('input[name=csrf_token]').forEach(function(i) { i.value = d.csrf_token; }); });
        });
        form.before(box);
    });
})();
</script>
