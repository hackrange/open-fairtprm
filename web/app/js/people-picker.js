/**
 * People type-ahead for the contract pages.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Markup: includes/pages/legal-contract/people-picker.php. Typing searches api/contract-people-search.php by name,
 * username or email; the server decides who the field may hold. Choosing fills the hidden field, or adds a tag when
 * several people can be chosen (data-multi). Text that was not chosen from the list blocks the form, so nobody is
 * dropped or left out unnoticed. Keyboard: Up/Down to move, Enter to choose, Escape to close.
 * A [data-pp-when="select id=value"] block shows, and its field counts, only while that select has that value.
 * Every text from the server is set with textContent.
 */
(function () {
    'use strict';
    function el(tag, cls, text) {
        var n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text !== undefined) n.textContent = text;
        return n;
    }
    function init(box) {
        var hidden = box.querySelector('input[type=hidden]');
        var input = box.querySelector('input[role=combobox]');
        var list = box.querySelector('[role=listbox]');
        var status = box.querySelector('.clm-vp-status');
        var clear = box.querySelector('.clm-vp-clear');
        var tags = box.querySelector('.clm-pp-tags');
        var multi = +box.getAttribute('data-multi') || 0;
        var T = function (k) { return box.getAttribute('data-t-' + k) || ''; };
        var chosen = { id: hidden ? hidden.value : '', name: input.value, meta: '' };
        var items = [], more = false, active = -1, timer = null, seq = 0;
        var current = false; // the list answers the text now in the field

        function ids() { return tags ? Array.prototype.map.call(tags.querySelectorAll('input'), function (i) { return i.value; }) : []; }
        function off() { return !!box.closest('[data-pp-when][hidden]'); }
        function show() {
            var typed = input.value.trim() !== '', done = multi ? !typed : !!hidden.value;
            var need = box.hasAttribute('data-required') && (multi ? !ids().length : !hidden.value);
            var full = multi && ids().length >= multi;
            input.setCustomValidity(!off() && ((typed && !done) || need) ? T('choose') : '');
            input.disabled = !!full;
            status.textContent = full ? T('full') : (typed && !done ? T('choose') : (done && !multi ? chosen.meta : (ids().length ? '' : T('none'))));
            status.setAttribute('data-state', typed && !done ? 'unlinked' : (done && !multi ? 'linked' : 'none'));
            clear.hidden = !typed;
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
        function tag(it) {
            var li = el('li', '', it.name), h = el('input'), x = el('button', 'clm-pp-x', '\u00d7');
            h.type = 'hidden'; h.name = box.getAttribute('data-field'); h.value = String(it.id);
            x.type = 'button'; x.title = it.meta; x.setAttribute('aria-label', T('remove').replace('%s', it.name));
            x.addEventListener('click', function () { li.remove(); tags.hidden = !tags.children.length; show(); input.focus(); });
            li.appendChild(h); li.appendChild(x); tags.appendChild(li);
            tags.hidden = false;
        }
        function choose(i) {
            var it = items[i];
            if (!it) return;
            seq++;
            if (multi) { tag(it); input.value = ''; items = []; }
            else { hidden.value = String(it.id); input.value = it.name; chosen = { id: hidden.value, name: it.name, meta: it.meta }; }
            close();
            show();
            box.dispatchEvent(new Event('change', { bubbles: true }));
        }
        function render() {
            var have = ids();
            items = items.filter(function (it) { return have.indexOf(String(it.id)) < 0; });
            list.textContent = '';
            items.forEach(function (it, n) {
                var li = el('li');
                li.setAttribute('role', 'option');
                li.id = input.id + '_opt' + n;
                li.setAttribute('data-person-id', String(it.id));
                li.appendChild(el('span', 'clm-vp-name', it.name));
                li.appendChild(el('span', 'clm-small clm-vp-meta', it.meta));
                li.addEventListener('mousedown', function (e) { e.preventDefault(); choose(n); });
                list.appendChild(li);
            });
            if (!items.length || more) list.appendChild(el('li', 'clm-vp-empty', items.length ? T('more') : T('nomatch')));
            current = true;
            list.hidden = false;
            status.hidden = true;
            input.setAttribute('aria-expanded', 'true');
            active = -1;
        }
        function search() {
            var q = input.value.trim();
            if (q.length < 2) { items = []; close(); return; }
            var mine = ++seq, url = 'api/contract-people-search.php?role=' + encodeURIComponent(box.getAttribute('data-role')) + '&q=' + encodeURIComponent(q);
            ['contract', 'ref'].forEach(function (k) { var v = box.getAttribute('data-' + k); if (v) url += '&' + k + '=' + encodeURIComponent(v); });
            fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : { items: [] }; })
                .then(function (j) { if (mine !== seq) return; items = (j && j.items) || []; more = !!(j && j.more); render(); })
                .catch(function () { if (mine === seq) { items = []; close(); } });
        }
        input.addEventListener('input', function () {
            if (hidden) hidden.value = (chosen.id && input.value === chosen.name) ? chosen.id : '';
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
            var n = items.length;
            if (list.hidden) {
                if (e.key === 'ArrowDown' && input.value.trim().length >= 2) { search(); e.preventDefault(); }
                // Enter right after typing asks for the list; it does not send the form.
                else if (e.key === 'Enter' && input.validationMessage && input.value.trim()) { e.preventDefault(); search(); }
                return;
            }
            if (e.key === 'ArrowDown') { e.preventDefault(); if (n) mark((active + 1) % n); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); if (n) mark((active - 1 + n) % n); }
            else if (e.key === 'Enter') { e.preventDefault(); if (current && active >= 0) choose(active); else if (current && n === 1) choose(0); }
            else if (e.key === 'Escape') { e.preventDefault(); close(); }
        });
        input.addEventListener('blur', function () { setTimeout(close, 150); });
        clear.addEventListener('click', function () {
            seq++;
            if (hidden) hidden.value = '';
            input.value = ''; items = []; chosen = { id: '', name: '', meta: '' };
            close(); show(); input.focus();
        });
        box.addEventListener('pp:refresh', show);
        show();
    }
    function when(part) {
        var w = part.getAttribute('data-pp-when').split('='), sel = document.getElementById(w[0]);
        if (!sel) return;
        var set = function () {
            part.hidden = sel.value !== w[1];
            part.querySelectorAll('[data-people-picker]').forEach(function (b) { b.dispatchEvent(new Event('pp:refresh')); });
        };
        sel.addEventListener('change', set);
        set();
    }
    function boot() {
        document.querySelectorAll('[data-people-picker]').forEach(init);
        document.querySelectorAll('[data-pp-when]').forEach(when);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
