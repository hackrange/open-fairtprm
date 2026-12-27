/**
 * Contract page: tabs, so one part of the page is in sight at a time.
 *
 * Each card belongs to a tab (data-tabs on the bar: tab => card ids). A link or address that leads to something in
 * another tab opens that tab. Cards no tab names stay in sight always, and without this script the whole page shows.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
(() => {
    const bar = document.getElementById('clmTabs');
    if (!bar) return;
    const main = bar.parentElement;
    const tabs = JSON.parse(bar.dataset.tabs);
    const of = new Map(); // card => tab
    for (const [tab, ids] of Object.entries(tabs)) {
        for (const id of ids) { const c = document.getElementById(id); if (c) of.set(c, tab); }
    }
    const buttons = Array.from(bar.querySelectorAll('button[data-tab]'));
    for (const b of buttons) if (b.dataset.tab !== 'all') b.hidden = !Array.from(of.values()).includes(b.dataset.tab);
    const known = (t) => buttons.some((b) => b.dataset.tab === t && !b.hidden);
    // "Show all" is remembered for every contract, another tab for this contract until the browser tab closes.
    const store = (kind) => { try { return window[kind]; } catch (e) { return null; } };
    const key = 'clmTab:' + bar.dataset.contract;
    let now = '';

    const show = (tab, keep) => {
        now = tab;
        for (const [card, t] of of) card.classList.toggle('clm-tab-off', tab !== 'all' && t !== tab);
        for (const b of buttons) {
            if (b.dataset.tab === tab) { b.setAttribute('aria-current', 'true'); b.scrollIntoView({ block: 'nearest', inline: 'nearest' }); } else b.removeAttribute('aria-current');
        }
        if (keep) {
            store('localStorage')?.[tab === 'all' ? 'setItem' : 'removeItem']('clmTab', 'all');
            store('sessionStorage')?.setItem(key, tab);
        }
        window.dispatchEvent(new Event('resize')); // what was drawn while hidden measures itself again
    };
    // Open the tab (and the folded parts) that hold the element an address names, and bring it into sight.
    const lead = (hash) => {
        let el = null;
        try { el = hash.length > 1 ? document.getElementById(decodeURIComponent(hash.slice(1))) : null; } catch (e) { return false; }
        if (!el || !main.contains(el)) return false;
        for (const [card, t] of of) if (card.contains(el) && now !== 'all' && now !== t) show(t, true);
        for (let d = el.closest('details'); d; d = d.parentElement.closest('details')) d.open = true;
        el.scrollIntoView({ block: 'start' });
        return true;
    };

    bar.hidden = false;
    main.classList.add('clm-tabbed');
    bar.addEventListener('click', (e) => {
        const b = e.target.closest('button[data-tab]');
        if (!b) return;
        show(b.dataset.tab, true);
        if (window.location.hash) window.history.replaceState(null, '', window.location.pathname + window.location.search);
        // From far down the page: back to where the tab's first card begins.
        const top = bar.getBoundingClientRect().top + window.scrollY;
        const first = Array.from(of.keys()).find((c) => !c.classList.contains('clm-tab-off'));
        if (first && first.getBoundingClientRect().top < bar.getBoundingClientRect().bottom) window.scrollTo({ top: first.getBoundingClientRect().top + window.scrollY - bar.offsetHeight - 12 });
        else if (top < window.scrollY) window.scrollTo({ top });
    });
    bar.addEventListener('keydown', (e) => {
        if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
        const seen = buttons.filter((b) => !b.hidden);
        const i = seen.indexOf(document.activeElement);
        if (i < 0) return;
        e.preventDefault();
        seen[(i + (e.key === 'ArrowRight' ? 1 : seen.length - 1)) % seen.length].focus();
    });
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href*="#"]');
        if (!a || e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || a.target) return;
        const to = new URL(a.href);
        if (to.pathname === window.location.pathname && to.search === window.location.search && lead(to.hash)) {
            e.preventDefault();
            window.history.pushState(null, '', to);
        }
    });
    window.addEventListener('hashchange', () => lead(window.location.hash));
    // A field the browser refuses to send (required, wrong format) must be in sight.
    main.addEventListener('invalid', (e) => { for (const [card, t] of of) if (card.contains(e.target) && now !== 'all' && now !== t) show(t, true); }, true);

    const saved = store('localStorage')?.getItem('clmTab') === 'all' ? 'all' : store('sessionStorage')?.getItem(key);
    show(known(saved) ? saved : buttons.find((b) => !b.hidden).dataset.tab, false);
    if (window.location.hash) { lead(window.location.hash); window.addEventListener('load', () => lead(window.location.hash), { once: true }); }
})();
