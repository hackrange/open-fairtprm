<?php
/**
 * Shadow SaaS app Notes modal, opened by the Notes button in an app's details
 * (includes/partials/shadow-saas-detail.php). Shared by shadow-saas.php and
 * shadow-saas-new.php: include it once, after the table, with $csrfToken and
 * $canManage in scope.
 *
 * The notes are an append-only review log per app, read and written through
 * api/shadow-saas-notes.php, which re-checks who may read and who may add.
 * Notes are rendered with textContent only, never as HTML.
 *
 * The modal closes only with its Close button (and Escape when nothing is
 * typed): a click outside it does nothing, so a half-written note is never
 * lost by a stray click.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
$ssnCanAdd = !empty($canManage);
?>
<div id="ssNotesModal" role="dialog" aria-modal="true" aria-labelledby="ssNotesTitle" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: white; border-radius: 8px; width: 100%; max-width: 640px; max-height: calc(100vh - 32px); display: flex; flex-direction: column; box-shadow: 0 10px 30px rgba(0,0,0,0.25);">
        <div style="padding: 18px 22px 12px; border-bottom: 1px solid #e5e7eb;">
            <h3 id="ssNotesTitle" style="margin: 0; font-size: 16px; font-weight: 600; color: #111827;"></h3>
            <div style="font-size: 12px; color: #6b7280; margin-top: 4px;"><?php echo e(t('shadow-saas.notes_intro')); ?></div>
        </div>
        <div id="ssNotesList" aria-live="polite" style="padding: 14px 22px; overflow-y: auto; flex: 1 1 auto; min-height: 80px;"></div>
        <div style="padding: 14px 22px 18px; border-top: 1px solid #e5e7eb;">
            <?php if ($ssnCanAdd): ?>
            <label for="ssNotesText" style="display: block; font-size: 13px; font-weight: 500; color: #374151; margin-bottom: 6px;"><?php echo e(t('shadow-saas.notes_add_label')); ?></label>
            <textarea id="ssNotesText" rows="4" maxlength="5000" placeholder="<?php echo e(t('shadow-saas.notes_add_placeholder')); ?>" style="width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; font-family: inherit; resize: vertical;"></textarea>
            <?php else: ?>
            <div style="font-size: 12px; color: #6b7280;"><?php echo e(t('shadow-saas.notes_read_only')); ?></div>
            <?php endif; ?>
            <div id="ssNotesStatus" role="status" style="display: none; font-size: 13px; margin-top: 8px;"></div>
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 12px;">
                <button type="button" id="ssNotesClose" class="btn-sm btn-secondary" style="padding: 8px 18px; font-size: 13px;"><?php echo e(t('shadow-saas.notes_close')); ?></button>
                <?php if ($ssnCanAdd): ?>
                <button type="button" id="ssNotesSave" class="btn-sm btn-primary" style="padding: 8px 18px; font-size: 13px;"><?php echo e(t('shadow-saas.notes_save')); ?></button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script nonce="<?php echo cspNonce(); ?>">
(function () {
    var modal = document.getElementById('ssNotesModal');
    if (!modal) return;
    var title = document.getElementById('ssNotesTitle');
    var list = document.getElementById('ssNotesList');
    var text = document.getElementById('ssNotesText');
    var saveBtn = document.getElementById('ssNotesSave');
    var statusEl = document.getElementById('ssNotesStatus');
    var csrf = <?php echo json_encode((string)$csrfToken); ?>;
    var L = <?php echo json_encode([
        'title'    => t('shadow-saas.notes_modal_title'),
        'btn'      => t('shadow-saas.notes_btn'),
        'empty'    => t('shadow-saas.notes_empty'),
        'loading'  => t('shadow-saas.notes_loading'),
        'failed'   => t('shadow-saas.notes_load_failed'),
        'saving'   => t('shadow-saas.notes_saving'),
        'saved'    => t('shadow-saas.notes_saved'),
        'save'     => t('shadow-saas.notes_save'),
        'required' => t('shadow-saas.notes_required'),
        'discard'  => t('shadow-saas.notes_confirm_discard'),
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var current = null;   // the Notes button that opened the modal

    function fmt(s, v) { return String(s).replace('%s', v).replace('%d', v); }
    function setStatus(msg, color) {
        statusEl.textContent = msg || '';
        statusEl.style.color = color || '#374151';
        statusEl.style.display = msg ? 'block' : 'none';
    }
    // The pages' own forms post the same single-use token: keep them all current.
    function setCsrf(tok) {
        if (!tok) return;
        csrf = tok;
        document.querySelectorAll('input[name="csrf_token"]').forEach(function (el) { el.value = tok; });
    }
    function when(iso) {
        var d = new Date(iso);
        return isNaN(d.getTime()) ? iso : d.toLocaleString();
    }
    function noteEl(n) {
        var item = document.createElement('div');
        item.className = 'ss-note';
        item.style.cssText = 'border: 1px solid #e5e7eb; border-radius: 6px; padding: 10px 12px; margin-bottom: 10px; background: #f9fafb;';
        var head = document.createElement('div');
        head.className = 'ss-note-head';
        head.style.cssText = 'font-size: 12px; color: #6b7280; margin-bottom: 4px;';
        head.textContent = (n.author || '?') + ' · ' + when(n.created_at);
        var body = document.createElement('div');
        body.className = 'ss-note-body';
        body.style.cssText = 'font-size: 14px; color: #111827; white-space: pre-wrap; overflow-wrap: anywhere;';
        body.textContent = n.note;
        item.appendChild(head);
        item.appendChild(body);
        return item;
    }
    function renderEmpty() {
        var p = document.createElement('div');
        p.className = 'ss-notes-empty';
        p.style.cssText = 'color: #9ca3af; font-size: 13px; padding: 8px 0;';
        p.textContent = L.empty;
        list.replaceChildren(p);
    }
    function setCount(n) {
        if (!current) return;
        current.setAttribute('data-count', String(n));
        current.textContent = fmt(L.btn, n);
    }

    function open(btn) {
        current = btn;
        title.textContent = fmt(L.title, btn.getAttribute('data-ss-name') || '');
        if (text) text.value = '';
        setStatus('');
        if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = L.save; }
        var p = document.createElement('div');
        p.style.cssText = 'color: #6b7280; font-size: 13px;';
        p.textContent = L.loading;
        list.replaceChildren(p);
        modal.style.display = 'flex';
        (text || document.getElementById('ssNotesClose')).focus();
        fetch('api/shadow-saas-notes.php?id=' + encodeURIComponent(btn.getAttribute('data-ss-id')), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.success) throw new Error(d.message || L.failed);
                if (!d.notes.length) { renderEmpty(); } else {
                    list.replaceChildren.apply(list, d.notes.map(noteEl));
                    list.scrollTop = list.scrollHeight;
                }
                setCount(d.notes.length);
            })
            .catch(function (e) { list.replaceChildren(); setStatus(e.message || L.failed, '#b91c1c'); });
    }
    function close() {
        if (text && text.value.trim() !== '' && !confirm(L.discard)) return;
        modal.style.display = 'none';
        current = null;
    }

    // Delegated: the Notes buttons live in detail rows.
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.ss-notes-btn');
        if (btn) { e.preventDefault(); open(btn); }
    });
    document.getElementById('ssNotesClose').addEventListener('click', close);
    // Escape closes only when nothing is typed; a click outside never closes.
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.style.display !== 'none' && (!text || text.value.trim() === '')) close();
    });

    if (saveBtn) saveBtn.addEventListener('click', function () {
        if (!current) return;
        var note = text.value.trim();
        if (!note) { setStatus(L.required, '#b91c1c'); text.focus(); return; }
        saveBtn.disabled = true;
        saveBtn.textContent = L.saving;
        setStatus('');
        fetch('api/shadow-saas-notes.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ csrf_token: csrf, id: Number(current.getAttribute('data-ss-id')), note: note })
        })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                setCsrf(d.csrf_token);
                if (!d.success) throw new Error(d.message || L.failed);
                if (list.querySelector('.ss-notes-empty')) list.replaceChildren();
                list.appendChild(noteEl(d.note));
                list.scrollTop = list.scrollHeight;
                text.value = '';
                setCount(list.querySelectorAll('.ss-note').length);
                setStatus(L.saved, '#166534');
            })
            .catch(function (e) { setStatus(e.message || L.failed, '#b91c1c'); })
            .finally(function () { saveBtn.disabled = false; saveBtn.textContent = L.save; });
    });
})();
</script>
