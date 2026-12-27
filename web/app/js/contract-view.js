/**
 * Legal > Contracts > Review in browser: one version of the Word document on the page, read only. Nothing is sent back.
 *
 * Author: Tim Rice
 */
import { mountDocxEditor } from '../vendor/open-docx-editor/open-docx-editor.js';

const data = JSON.parse(document.getElementById('edData').textContent);
const byId = (id) => document.getElementById(id);
const comment = byId('rv_comment');

const viewer = mountDocxEditor(byId('edBox'), {
    author: '-',
    fileName: data.name,
    fonts: { base: false, omf: false },
    drafts: false,
    features: { insert: false, layout: false, references: false, mailings: false, protect: false, tracking: false, table: false, autocorrect: false, newDocument: false, openFile: false, 'header-and-footer': false },
    onSave: () => {},
    onError: () => {},
});
viewer.setReadOnly(true);
// A rejection needs its reason: asked for here, before the page is left.
document.querySelectorAll('#rvDecide button').forEach((b) => b.addEventListener('click', () => { comment.required = b.value === 'rejected'; comment.minLength = comment.required ? 10 : 0; }));

(async () => {
    try {
        const res = await fetch(data.file, { credentials: 'same-origin' });
        if (!res.ok || !(res.headers.get('Content-Type') || '').includes('wordprocessingml')) throw new Error();
        await viewer.open(await res.arrayBuffer(), data.name);
        viewer.setReadOnly(true);
        // Changes shown in the line, as in a redline. Read only, the editor hides them all on the box around the page.
        byId('edBox').classList.remove('odx-no-markup');
        const markup = document.querySelector('.odx-markupsel');
        if (markup) { markup.value = 'all'; markup.dispatchEvent(new Event('change', { bubbles: true })); }
        document.body.dataset.ready = '1';
    } catch (e) {
        byId('edError').textContent = data.text.failed;
        byId('edError').hidden = false;
    }
    byId('edStatus').textContent = '';
})();
