<?php /*
   procurement-cyber-status.php: Page script: inline edit and delete of procurement notes. Included in place; runs in
   the page's scope.
*/ ?>
    <!-- Inline edit / delete of procurement notes (api/procurement-note-manage.php).
         Buttons are only rendered for notes the viewer may manage (cyber_tprm/admin
         or the note's author); the server re-checks authorization on every call. -->
    <script nonce="<?php echo cspNonce(); ?>">
    (function() {
        var csrf = <?php echo json_encode($csrfToken); ?>;
        var panel = document.querySelector('.detail-panel');
        if (!panel) return;

        function post(payload) {
            payload.csrf_token = csrf;
            return fetch('api/procurement-note-manage.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            }).then(function(r) { return r.json(); });
        }

        panel.addEventListener('click', function(ev) {
            var btn = ev.target;
            if (!btn || !btn.closest) return;
            var item = btn.closest('.update-item');
            if (!item) return;
            var noteId = parseInt(item.getAttribute('data-note-id'), 10);
            if (!noteId) return;

            var textEl  = item.querySelector('.update-text');
            var form    = item.querySelector('.note-edit-form');
            var actions = item.querySelector('.note-actions');

            // --- Enter edit mode ---
            if (btn.classList.contains('note-edit-btn')) {
                if (textEl) textEl.style.display = 'none';
                if (actions) actions.style.display = 'none';
                if (form) {
                    form.style.display = 'block';
                    var ta = form.querySelector('.note-edit-textarea');
                    if (ta) ta.focus();
                }
                return;
            }

            // --- Cancel edit ---
            if (btn.classList.contains('note-edit-cancel')) {
                if (form) form.style.display = 'none';
                if (textEl) textEl.style.display = '';
                if (actions) actions.style.display = '';
                var cmsg = form ? form.querySelector('.note-edit-msg') : null;
                if (cmsg) cmsg.textContent = '';
                return;
            }

            // --- Save edit ---
            if (btn.classList.contains('note-edit-save')) {
                var ta2 = form ? form.querySelector('.note-edit-textarea') : null;
                var msg = form ? form.querySelector('.note-edit-msg') : null;
                var text = ta2 ? ta2.value.trim() : '';
                if (!text) { if (msg) { msg.style.color = '#dc2626'; msg.textContent = <?php echo json_encode(t('procurement-cyber-status.js_note_text_required')); ?>; } return; }
                btn.disabled = true;
                if (msg) { msg.style.color = '#6b7280'; msg.textContent = <?php echo json_encode(t('procurement-cyber-status.js_saving')); ?>; }
                post({ action: 'edit', note_id: noteId, update_text: text }).then(function(resp) {
                    btn.disabled = false;
                    if (!resp.success) { if (msg) { msg.style.color = '#dc2626'; msg.textContent = resp.error || <?php echo json_encode(t('procurement-cyber-status.js_failed_save')); ?>; } return; }
                    if (textEl) {
                        textEl.textContent = resp.text;   // textContent: XSS-safe; pre-wrap preserves newlines
                        textEl.style.display = '';
                    }
                    if (form) form.style.display = 'none';
                    if (actions) actions.style.display = '';
                    if (resp.edited_at) {
                        var marker = item.querySelector('.note-edited-marker');
                        if (marker) { marker.textContent = '(' + <?php echo json_encode(t('procurement-cyber-status.edited_label')); ?> + ' ' + resp.edited_at + ')'; marker.style.display = ''; }
                    }
                    if (msg) msg.textContent = '';
                }).catch(function() { btn.disabled = false; if (msg) { msg.style.color = '#dc2626'; msg.textContent = <?php echo json_encode(t('procurement-cyber-status.js_network_error')); ?>; } });
                return;
            }

            // --- Delete ---
            if (btn.classList.contains('note-delete-btn')) {
                if (!window.confirm(<?php echo json_encode(t('procurement-cyber-status.js_confirm_delete_note')); ?>)) return;
                btn.disabled = true;
                post({ action: 'delete', note_id: noteId }).then(function(resp) {
                    if (!resp.success) { btn.disabled = false; alert(resp.error || <?php echo json_encode(t('procurement-cyber-status.js_failed_delete')); ?>); return; }
                    if (item.parentNode) item.parentNode.removeChild(item);
                }).catch(function() { btn.disabled = false; alert(<?php echo json_encode(t('procurement-cyber-status.js_network_error')); ?>); });
                return;
            }
        });
    })();
    </script>
