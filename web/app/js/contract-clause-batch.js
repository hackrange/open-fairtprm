/**
 * Contract page, Vendor risk card: pick several clauses and add or draft them together.
 *
 * The settings of the batch form count for every picked clause. A clause whose own form below was changed keeps its own
 * settings: they are sent along as own[clause][...], and the clause is marked in the list.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
(() => {
    const form = document.getElementById('vrBatch');
    if (!form) return;
    const picks = Array.from(form.querySelectorAll('input[name="pick[]"]'));
    const own = new Map(); // clause => its own form, once changed

    const refresh = () => {
        const n = picks.filter((p) => p.checked).length;
        form.querySelectorAll('[data-vb-go]').forEach((b) => {
            // The AI review's wording is drafted, to be checked first; the standard clause goes straight in.
            const draft = b.dataset.vbDraft && form.querySelector('input[name=wording][value=ai]').checked;
            b.textContent = (draft ? b.dataset.vbDraft : b.dataset.vbGo).replace('{n}', n);
            if (draft) b.dataset.aiRun = b.dataset.vbRun; else delete b.dataset.aiRun;
            b.disabled = n === 0;
        });
    };
    form.querySelector('.clm-vb-tools').hidden = false;
    form.addEventListener('click', (e) => {
        const b = e.target.closest('[data-vb-pick]');
        if (!b) return;
        for (const p of picks) p.checked = b.dataset.vbPick === 'all' || (b.dataset.vbPick === 'high' && p.closest('label').dataset.severity === 'high');
        refresh();
    });
    form.addEventListener('change', refresh);

    const touched = (e) => {
        const f = e.target.closest('.clm-vr-add-form');
        if (!f || f === form || !f.elements.clause) return;
        const key = f.elements.clause.value;
        const pick = picks.find((p) => p.value === key);
        if (!pick) return;
        own.set(key, f);
        pick.closest('label').querySelector('[data-vb-own]').hidden = false;
    };
    const card = document.getElementById('vendorRisk');
    card.addEventListener('input', touched);
    card.addEventListener('change', touched);

    form.addEventListener('submit', () => {
        form.querySelectorAll('[data-vb-sent]').forEach((x) => x.remove());
        for (const [key, f] of own) {
            for (const [name, value] of new FormData(f)) {
                if (['csrf_token', 'op', 'version_id', 'clause'].includes(name)) continue;
                const i = document.createElement('input');
                i.type = 'hidden';
                i.name = 'own[' + key + '][' + name + ']';
                i.value = value;
                i.dataset.vbSent = '1';
                form.append(i);
            }
        }
    });
    window.addEventListener('pageshow', refresh);
    refresh();
})();
