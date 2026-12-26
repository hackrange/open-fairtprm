/**
 * Legal > Contracts > Edit in browser: the Word document in an editor on the page, with Track Changes locked on.
 * The server checks every save (api/contract-edit.php); what is switched off here is only to keep the page simple.
 *
 * Author: Tim Rice
 */
import { mountDocxEditor } from '../vendor/open-docx-editor/open-docx-editor.js';

const data = JSON.parse(document.getElementById('edData').textContent);
const byId = (id) => document.getElementById(id);
const status = (text) => { byId('edStatus').textContent = text; };
const problem = (text) => { byId('edError').textContent = text || ''; byId('edError').hidden = !text; };
let csrf = data.csrf;
let done = false;

async function send(bytes, what, again) {
    const form = new FormData();
    const [, query] = data.file.split('?');
    new URLSearchParams(query).forEach((v, k) => form.append(k, v));
    form.append('csrf_token', csrf);
    if (what) form.append(what, '1');
    form.append('document', new Blob([bytes], { type: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' }), 'document.docx');
    const res = await fetch('api/contract-edit.php', { method: 'POST', body: form, credentials: 'same-origin' });
    if (what === 'copy' && res.ok && res.headers.get('X-Form-Key')) {
        csrf = res.headers.get('X-Form-Key');
        return res.blob();
    }
    let out = null;
    try { out = await res.json(); } catch (e) { out = null; }
    if (!out) throw new Error(res.status === 413 ? data.text.large : data.text.failed);
    if (out.code === 'session') throw new Error(data.text.session);
    if (out.csrf) csrf = out.csrf;
    // The page was open longer than its form key lasts: once more with the new one.
    if (out.code === 'csrf' && !again) return send(bytes, what, true);
    if (!out.ok) throw new Error(out.error || data.text.failed);
    return out;
}

const editor = mountDocxEditor(byId('edBox'), {
    author: data.author,
    fileName: data.name,
    fonts: { base: false, omf: false },
    drafts: false,
    // Pictures, links, tables of contents, page setup and mail merge cannot be tracked, so they are not offered.
    features: { insert: false, layout: false, references: false, mailings: false, protect: false, tracking: false, table: false, autocorrect: false, newDocument: false, openFile: false, 'header-and-footer': false },
    onChange: () => {
        if (!editor.dirty) return;
        status(data.text.unsaved);
        problem('');
    },
    // File > Create a Copy: through the server, which takes the lock off the file.
    onSave: async (bytes, name) => {
        try {
            const url = URL.createObjectURL(await send(bytes, 'copy'));
            const a = Object.assign(document.createElement('a'), { href: url, download: name || data.name });
            document.body.append(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(url), 60000);
        } catch (e) {
            problem(e.message || data.text.failed);
        }
    },
    onSaveFile: async (bytes) => {
        problem('');
        status(data.text.saving);
        byId('edSave').disabled = true;
        try {
            if (bytes.length > data.max) throw new Error(data.text.large);
            const out = await send(bytes);
            done = true;
            window.location.href = out.back;
        } catch (e) {
            problem(e.message || data.text.failed);
            status(data.text.unsaved);
            byId('edSave').disabled = false;
            throw e;
        }
    },
    onError: () => {},
});

byId('edSave').addEventListener('click', () => {
    editor.requestSave().catch(() => {});
});
window.addEventListener('beforeunload', (e) => {
    if (!done && editor.dirty) { e.preventDefault(); e.returnValue = data.text.leave; }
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
    if (n === 'paste' && plain && editor.view) editor.view.pasteText(plain);
}, true));

(async () => {
    try {
        const res = await fetch(data.file, { credentials: 'same-origin' });
        if (!res.ok) {
            const out = await res.json().catch(() => ({}));
            throw new Error(out.code === 'session' ? data.text.session : (out.error || data.text.failed));
        }
        await editor.open(await res.arrayBuffer(), data.name);
        const lock = editor.protection;
        // Never let anyone type into a copy that would not be tracked.
        if (!lock || lock.edit !== 'trackedChanges' || !lock.enforced) throw new Error(data.text.failed);
        // A file the editor would not give back exactly is refused now, not after an hour of work.
        await send(editor.save(), 'check');
        // Deletions shown in the line, struck through, as in a redline.
        const view = document.querySelector('.odx-markupsel');
        if (view) { view.value = 'all'; view.dispatchEvent(new Event('change', { bubbles: true })); }
        byId('edSave').disabled = false;
        document.body.dataset.ready = '1';
        status('');
    } catch (e) {
        editor.setReadOnly(true);
        status('');
        problem(e.message || data.text.failed);
    }
})();
