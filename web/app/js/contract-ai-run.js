/**
 * Contract page: a window that shows what the AI is doing.
 *
 * A form or button with data-ai-run (the AI review, the final review, several drafts) is sent in the background; until its answer is in, the
 * steps are read from api/contract-ai-progress.php and shown one per line. A button or form with data-ai-wait (drafting
 * edits, a question) is sent as usual, and the window shows its text until the next page loads.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
(() => {
    const box = document.getElementById('aiProgress');
    if (!box || !box.showModal) return;
    const part = (n) => box.querySelector('[data-ap="' + n + '"]');
    const list = part('lines');
    const KEY = 'clm-ai-run-';
    let timer = 0;

    const open = (title, note) => {
        part('title').textContent = title;
        part('note').textContent = note;
        part('count').textContent = '';
        part('bar').removeAttribute('value');
        list.replaceChildren();
        const t0 = Date.now();
        const tick = () => {
            const s = Math.round((Date.now() - t0) / 1000);
            part('time').textContent = Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
        };
        tick();
        clearInterval(timer);
        timer = setInterval(tick, 1000);
        if (!box.open) box.showModal();
    };
    const show = (lines) => {
        for (const l of lines) {
            let li = list.querySelector('[data-step="' + CSS.escape(l.id) + '"]');
            if (!li) {
                li = document.createElement('li');
                li.dataset.step = l.id;
                li.append(document.createElement('span'), document.createElement('span'));
                list.append(li);
            }
            const was = li.dataset.state;
            li.dataset.state = l.state;
            li.firstChild.textContent = l.text;
            li.lastChild.textContent = l.note || box.dataset['s' + l.state] || '';
            li.lastChild.className = 'clm-pill' + (l.tone ? ' clm-' + l.tone : '');
            if (l.state === 'run' && was !== 'run') li.scrollIntoView({ block: 'nearest' });
        }
        const done = lines.filter((l) => l.state === 'done' || l.state === 'fail').length;
        part('count').textContent = done + ' / ' + lines.length;
        part('bar').max = lines.length || 1;
        part('bar').value = done;
    };

    async function run(form, button) {
        const id = Array.from(crypto.getRandomValues(new Uint8Array(16)), (b) => b.toString(16).padStart(2, '0')).join('');
        const data = new FormData(form);
        data.append('progress', id);
        const by = button && button.dataset.aiRun ? button : form;
        if (by === button && button.name) data.append(button.name, button.value);
        open(by.dataset.aiRun, box.dataset.note);
        const cid = new URL(form.action).searchParams.get('id');
        const to = new URL(form.action);
        if (data.get('version_id')) to.searchParams.set('ai', data.get('version_id'));
        to.hash = by.dataset.aiTo;
        try { localStorage.setItem(KEY + cid, JSON.stringify({ id, to: to.search + to.hash, at: Date.now() })); } catch (e) { /* only for coming back */ }
        let answered = false;
        let lost = false;
        fetch(form.getAttribute('action'), { method: 'POST', body: data, credentials: 'same-origin', redirect: 'manual' })
            .then((r) => { if (r.type === 'opaqueredirect' || r.ok || (r.status < 500 && r.status !== 408)) answered = true; else lost = true; })
            .catch(() => { lost = true; });
        const url = 'api/contract-ai-progress.php?contract_id=' + encodeURIComponent(cid) + '&run=' + id;
        // The review goes on when the connection drops, so its steps decide then. Given up after 10 quiet minutes.
        for (let misses = 0; !answered && misses < 30;) {
            await new Promise((r) => { setTimeout(r, 1500); });
            try {
                const r = await fetch(url, { credentials: 'same-origin' });
                const d = r.ok ? await r.json() : null;
                if (d) { misses = 0; show(d.lines); if (lost && (d.ended || d.quiet > 600)) break; } else if (lost || r.status !== 404) misses += 1;
            } catch (e) { misses += 1; }
        }
        // Load the page again: it shows the result, or what went wrong.
        try { localStorage.removeItem(KEY + cid); } catch (e) { /* see above */ }
        window.history.replaceState(null, '', to);
        window.location.reload();
    }

    // The page was left while a review ran and is open again: say so, and offer the result when it is there.
    async function resume() {
        const cid = new URLSearchParams(window.location.search).get('id');
        let was = null;
        try { was = JSON.parse(localStorage.getItem(KEY + cid) || 'null'); } catch (e) { return; }
        if (!was || !/^[0-9a-f]{32}$/.test(was.id) || !/^\?[\w=&]*#\w*$/.test(was.to) || Date.now() - was.at > 1800000) return;
        const bar = document.createElement('div');
        bar.id = 'aiStill';
        bar.className = 'clm-next clm-next-wait';
        bar.setAttribute('role', 'status');
        const tabs = document.querySelector('.clm-tabs');
        const url = 'api/contract-ai-progress.php?contract_id=' + encodeURIComponent(cid) + '&run=' + was.id;
        for (let misses = 0; misses < 5;) {
            let d = null;
            try { const r = await fetch(url, { credentials: 'same-origin' }); d = r.ok ? await r.json() : null; } catch (e) { d = null; }
            if (d && !d.ended && d.quiet <= 600) {
                misses = 0;
                if (!bar.isConnected && tabs) { bar.textContent = box.dataset.still; tabs.before(bar); }
            } else if (d) {
                const a = document.createElement('a');
                a.href = 'legal-contract.php' + was.to;
                a.textContent = box.dataset.show;
                // Finished before this page was loaded: it already shows the result.
                if (bar.isConnected) bar.replaceChildren(document.createTextNode(box.dataset.ready + ' '), a);
                break;
            } else misses += 1;
            await new Promise((r) => { setTimeout(r, 3000); });
        }
        try { localStorage.removeItem(KEY + cid); } catch (e) { /* see above */ }
    }
    resume();

    // Escape must not close it: the browser lets a second one through if only 'cancel' is stopped.
    box.addEventListener('cancel', (e) => e.preventDefault());
    document.addEventListener('keydown', (e) => { if (box.open && e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); } }, true);
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (e.defaultPrevented) return;
        if (form.dataset.aiRun || (e.submitter && e.submitter.dataset.aiRun)) { e.preventDefault(); run(form, e.submitter); return; }
        const wait = (e.submitter && e.submitter.dataset.aiWait) || form.dataset.aiWait;
        if (wait) open(wait, box.dataset.wait);
    });
    // Back to this page from the browser's memory: the window belonged to the request that is over.
    window.addEventListener('pageshow', (e) => { if (e.persisted && box.open) box.close(); });
})();
