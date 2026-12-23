/**
 * Vendor type-ahead for the contract forms (New contract, Edit details).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Markup: a [data-vendor-picker] box holding the hidden vendor_request_id input, a text input (role=combobox), a
 * clear button, a listbox and a status line. Typing searches api/contract-vendor-search.php by company name, domain,
 * contact email or contact name; choosing a match fills the hidden id. Text that was not chosen from the list links
 * no vendor, and the status line says so. Keyboard: Up/Down to move, Enter to choose, Escape to close.
 * Texts come from data-t-* attributes; every value is set with textContent.
 */
(function () {
    'use strict';
    function init(box) {
        var hidden = box.querySelector('input[type=hidden]');
        var input = box.querySelector('input[role=combobox]');
        var list = box.querySelector('[role=listbox]');
        var status = box.querySelector('.clm-vp-status');
        var clear = box.querySelector('.clm-vp-clear');
        if (!hidden || !input || !list || !status) return;
        var T = function (k) { return box.getAttribute('data-t-' + k) || ''; };
        var chosen = { id: hidden.value, name: input.value };
        var items = [], active = -1, timer = null, seq = 0;
        var current = false; // the list answers the text now in the field

        function show() {
            if (hidden.value) {
                status.textContent = T('linked').replace('%s', chosen.name);
                status.setAttribute('data-state', 'linked');
            } else {
                status.textContent = input.value.trim() ? T('unlinked') : T('none');
                status.setAttribute('data-state', input.value.trim() ? 'unlinked' : 'none');
            }
            if (clear) clear.hidden = !(hidden.value || input.value);
        }
        function close() {
            list.hidden = true;
            status.hidden = false;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            active = -1;
        }
        function mark(i) {
            var opts = list.querySelectorAll('[role=option]');
            opts.forEach(function (o, n) { o.setAttribute('aria-selected', n === i ? 'true' : 'false'); });
            active = i;
            if (opts[i]) { input.setAttribute('aria-activedescendant', opts[i].id); opts[i].scrollIntoView({ block: 'nearest' }); }
        }
        function choose(i) {
            var it = items[i];
            if (!it) return;
            hidden.value = String(it.id);
            input.value = it.name;
            chosen = { id: hidden.value, name: it.name };
            close();
            show();
            hidden.dispatchEvent(new Event('change', { bubbles: true }));
        }
        function render() {
            list.textContent = '';
            if (!items.length) {
                var li = document.createElement('li');
                li.className = 'clm-vp-empty';
                li.textContent = T('nomatch');
                list.appendChild(li);
            }
            items.forEach(function (it, n) {
                var li = document.createElement('li');
                li.setAttribute('role', 'option');
                li.id = input.id + '_opt' + n;
                li.setAttribute('data-vendor-id', String(it.id));
                var nm = document.createElement('span');
                nm.className = 'clm-vp-name';
                nm.textContent = it.name;
                li.appendChild(nm);
                var extra = [it.domain];
                if (it.via === 'email' || it.via === 'contact') extra.push(T('via').replace('%s', it.contact));
                var sm = document.createElement('span');
                sm.className = 'clm-small clm-vp-meta';
                sm.textContent = extra.filter(Boolean).join(' \u00b7 ');
                li.appendChild(sm);
                li.addEventListener('mousedown', function (e) { e.preventDefault(); choose(n); });
                list.appendChild(li);
            });
            current = true;
            list.hidden = false;
            status.hidden = true;
            input.setAttribute('aria-expanded', 'true');
            active = -1;
        }
        function search() {
            var q = input.value.trim();
            if (q.length < 2) { items = []; close(); return; }
            var mine = ++seq;
            var url = 'api/contract-vendor-search.php?q=' + encodeURIComponent(q) + (box.getAttribute('data-contract') ? '&contract=' + encodeURIComponent(box.getAttribute('data-contract')) : '');
            fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : { items: [] }; })
                .then(function (j) { if (mine !== seq) return; items = (j && j.items) || []; render(); })
                .catch(function () { if (mine === seq) { items = []; close(); } });
        }
        input.addEventListener('input', function () {
            hidden.value = (chosen.id && input.value === chosen.name) ? chosen.id : '';
            show();
            // An older answer, shown or still on its way, no longer counts: Enter must not pick from it.
            seq++;
            current = false;
            mark(-1);
            input.removeAttribute('aria-activedescendant');
            clearTimeout(timer);
            timer = setTimeout(search, 200);
        });
        input.addEventListener('keydown', function (e) {
            if (list.hidden) { if (e.key === 'ArrowDown' && input.value.trim().length >= 2) { search(); e.preventDefault(); } return; }
            var n = items.length;
            if (e.key === 'ArrowDown') { e.preventDefault(); if (n) mark((active + 1) % n); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); if (n) mark((active - 1 + n) % n); }
            else if (e.key === 'Enter') { e.preventDefault(); if (active >= 0) choose(active); else if (current && n === 1) choose(0); }
            else if (e.key === 'Escape') { e.preventDefault(); close(); }
        });
        input.addEventListener('blur', function () { setTimeout(close, 150); });
        if (clear) clear.addEventListener('click', function () {
            hidden.value = ''; input.value = ''; chosen = { id: '', name: '' };
            close(); show(); input.focus();
        });
        show();
    }
    function boot() { document.querySelectorAll('[data-vendor-picker]').forEach(init); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
