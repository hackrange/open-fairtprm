/*
 * Domain inputs (data-domain-input): people paste a full URL when we only want
 * the domain. On paste and when leaving the field, "https://acme.com/" and
 * "https://www.acme.com/index.html" become "acme.com". Same rules as
 * normalizeVendorDomain() in init.php, which the server applies again on save.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
(function () {
    'use strict';

    function normalize(v) {
        var s = String(v || '').trim();
        if (!s) return '';
        s = s.replace(/^[a-z][a-z0-9+.\-]*:\/\//i, '')   // scheme
             .replace(/^\/\//, '')                         // protocol-relative
             .replace(/[\/?#\\][\s\S]*$/, '')             // path, query, fragment
             .replace(/^[^@]*@/, '')                       // user:password@
             .replace(/:\d*$/, '')                         // :port
             .replace(/^[.\s]+|[.\s]+$/g, '')
             .toLowerCase();
        if (s.indexOf('www.') === 0) s = s.slice(4);
        return s;
    }

    function clean(el) {
        var n = normalize(el.value);
        if (n !== el.value) el.value = n;
    }

    // Capture phase: runs before autosave's own change handler reads the value.
    document.addEventListener('change', function (e) {
        if (e.target && e.target.matches && e.target.matches('input[data-domain-input]')) clean(e.target);
    }, true);
    document.addEventListener('focusout', function (e) {
        if (e.target && e.target.matches && e.target.matches('input[data-domain-input]')) {
            var before = e.target.value;
            clean(e.target);
            if (e.target.value !== before) e.target.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
    document.addEventListener('paste', function (e) {
        var el = e.target;
        if (!el || !el.matches || !el.matches('input[data-domain-input]')) return;
        setTimeout(function () { var b = el.value; clean(el); if (el.value !== b) el.dispatchEvent(new Event('input', { bubbles: true })); }, 0);
    });

    window.fairtprmNormalizeDomain = normalize;
})();
