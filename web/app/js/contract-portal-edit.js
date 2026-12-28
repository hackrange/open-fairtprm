/**
 * Contract portal > Edit in the browser: the shared Word document in an editor on the page, for the other party.
 * Track Changes, or "comments only", is locked on. The server checks every call (api/contract-portal-edit.php, for employee NDAs api/employee-nda-edit.php);
 * what is switched off here is only to keep the page simple. Nothing is sent to Legal before "Send".
 *
 * Author: Tim Rice
 */
import { mountDocxEditor } from '../vendor/open-docx-editor/open-docx-editor.js';

const data = JSON.parse(document.getElementById('edData').textContent);
const byId = (id) => document.getElementById(id);
const status = (text) => { byId('edStatus').textContent = text; };
const problem = (text) => { byId('edError').textContent = text || ''; byId('edError').hidden = !text; };
const DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
let csrf = data.csrf;
let rev = 0;
let done = false;
let busy = false;
let unsaved = false;

/** One call. Answers with the JSON, or with the file (open, copy). */
async function call(op, bytes, extra = {}, again = false) {
    if (bytes && bytes.length > data.max) throw new Error(data.text.large);
    const form = new FormData();
    form.append('t', data.token);
    form.append('csrf_token', csrf);
    form.append('op', op);
    form.append('rev', String(rev));
    Object.entries(extra).forEach(([k, v]) => form.append(k, v));
    if (bytes) form.append('document', new Blob([bytes], { type: DOCX }), 'document.docx');
    const res = await fetch(data.api || 'api/contract-portal-edit.php', { method: 'POST', body: form, credentials: 'same-origin' });
    if (res.ok && res.headers.get('X-Form-Key')) {
        csrf = res.headers.get('X-Form-Key');
        rev = Number(res.headers.get('X-Rev'));
        return res.blob();
    }
    const out = await res.json().catch(() => null);
    if (!out) throw new Error(res.status === 413 ? data.text.large : data.text.failed);
    if (out.csrf) csrf = out.csrf;
    // The page was open longer than its form key lasts: once more with the new one.
    if (out.code === 'csrf' && !again) return call(op, bytes, extra, true);
    if (!out.ok) throw new Error(out.error || data.text.failed);
    if (out.rev) rev = out.rev;
    return out;
}

const buttons = (on) => { ['edDraft', 'edSubmit', 'edConfirm', 'edDropYes'].forEach((id) => { byId(id).disabled = !on; }); };

/** Run one action at a time; its error is shown, and the work stays on the page. */
async function run(text, action) {
    if (busy) return;
    busy = true;
    buttons(false);
    problem('');
    status(text);
    try {
        await action();
    } catch (e) {
        problem(e.message || data.text.failed);
        status(unsaved ? data.text.unsaved : '');
    } finally {
        busy = false;
        if (!done) buttons(true);
    }
}

const editor = mountDocxEditor(byId('edBox'), {
    author: data.author,
    fileName: data.name,
    fonts: { base: false, omf: false },
    drafts: false,
    // Pictures, links, tables of contents, page setup and mail merge cannot be tracked, so they are not offered.
    features: { insert: false, layout: false, references: false, mailings: false, protect: false, tracking: false, table: false, autocorrect: false, newDocument: false, openFile: false, 'header-and-footer': false },
    onChange: () => {
        if (!editor.dirty || !document.body.dataset.ready) return;
        unsaved = true;
        status(data.text.unsaved);
    },
    // File > Create a Copy: through the server, which takes the lock off the file.
    onSave: (bytes, name) => run(data.text.saving, async () => {
        const url = URL.createObjectURL(await call('copy', bytes));
        const a = Object.assign(document.createElement('a'), { href: url, download: name || data.name });
        document.body.append(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 60000);
        status(unsaved ? data.text.unsaved : '');
    }),
    onSaveFile: () => keepDraft(),
    onError: () => {},
});

function keepDraft() {
    return run(data.text.saving, async () => {
        unsaved = false;
        try {
            await call('draft', editor.save());
        } catch (e) {
            unsaved = true;
            throw e;
        }
        byId('edDiscard').hidden = false;
        status(unsaved ? data.text.unsaved : data.text.saved);
    });
}

const show = (id, on) => {
    ['edSend', 'edDrop'].forEach((x) => { byId(x).hidden = !(on && x === id); });
};
byId('edDraft').addEventListener('click', keepDraft);
byId('edSubmit').addEventListener('click', () => { show('edSend', true); byId('edNoteText').focus(); });
byId('edCancel').addEventListener('click', () => { show('edSend', false); byId('edSubmit').focus(); });
byId('edDiscard').addEventListener('click', () => { show('edDrop', true); byId('edDropNo').focus(); });
byId('edDropNo').addEventListener('click', () => { show('edDrop', false); byId('edDiscard').focus(); });
byId('edConfirm').addEventListener('click', () => run(data.text.sending, async () => {
    const out = await call('submit', editor.save(), { note: byId('edNoteText').value });
    done = true;
    window.location.href = out.back;
}));
byId('edDropYes').addEventListener('click', () => run(data.text.saving, async () => {
    await call('discard');
    done = true;
    window.location.reload();
}));
window.addEventListener('beforeunload', (e) => {
    if (!done && unsaved) { e.preventDefault(); e.returnValue = data.text.leave; }
});
// Shortcuts for what the server would refuse: footnotes (Ctrl+Alt+F, D), links (Ctrl+K), turning tracking off (Ctrl+Shift+E)
// and the command search (Alt+Q). A paste or drop with pictures, links, lists or tables comes in as plain text.
document.addEventListener('keydown', (e) => { if (e.altKey && e.key.toLowerCase() === 'q') { e.preventDefault(); e.stopPropagation(); } }, true);
byId('edBox').addEventListener('keydown', (e) => {
    const k = e.key.toLowerCase();
    if ((e.ctrlKey || e.metaKey) && ((e.altKey && (k === 'f' || k === 'd')) || (!e.altKey && k === 'k') || (e.shiftKey && k === 'e'))) { e.preventDefault(); e.stopPropagation(); }
}, true);
['paste', 'drop'].forEach((n) => byId('edBox').addEventListener(n, (e) => {
    const from = e.clipboardData || e.dataTransfer;
    if (!from) return;
    const rich = /<(img|a|ul|ol|li|table|svg|object|iframe|v:)\b|mso-list/i.test(from.getData('text/html'));
    if (!rich && !(from.files && from.files.length)) return;
    e.preventDefault();
    e.stopPropagation();
    const plain = from.getData('text/plain');
    if (n === 'paste' && plain && data.lock !== 'comments' && editor.view) editor.view.pasteText(plain);
}, true));

(async () => {
    try {
        await editor.open(await (await call('open')).arrayBuffer(), data.name);
        const lock = editor.protection;
        // Never let anyone type into a copy that is not locked the way the link says.
        if (!lock || lock.edit !== data.lock || !lock.enforced) throw new Error(data.text.failed);
        // A file the editor would not give back exactly is refused now, not after an hour of work.
        await call('check', editor.save());
        const view = document.querySelector('.odx-markupsel');
        if (view) { view.value = 'all'; view.dispatchEvent(new Event('change', { bubbles: true })); }
        buttons(true);
        document.body.dataset.ready = '1';
        status('');
    } catch (e) {
        editor.setReadOnly(true);
        status('');
        problem(e.message || data.text.failed);
    }
})();
