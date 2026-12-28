<?php /*
   includes/sidebar_nav.php: Sidebar script: remembers which sections and modules are open. Included in place; runs
   in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
// Inline sidebar SVG icons so stroke="currentColor" inherits --nav-font-color
document.querySelectorAll('.sidebar .icon img').forEach(function(img) {
    fetch(img.getAttribute('src')).then(function(r){return r.ok ? r.text() : ''}).then(function(svg) {
        var span = document.createElement('span');
        span.innerHTML = svg.trim();
        var el = span.querySelector('svg');
        if (el) {
            el.setAttribute('width', img.getAttribute('width') || '18');
            el.setAttribute('height', img.getAttribute('height') || '18');
            el.removeAttribute('class');
            img.parentNode.replaceChild(el, img);
        }
    }).catch(function() { /* the plain picture stays, for example when the page is left meanwhile */ });
});

// Module collapse state — persists via localStorage
(function() {
    var KEY = 'sidebar_modules';
    var state = {};
    try { state = JSON.parse(localStorage.getItem(KEY)) || {}; } catch(e) {}

    document.querySelectorAll('.sidebar-module').forEach(function(mod) {
        var id = mod.id.replace('module-', '');
        if (state[id] === true) mod.setAttribute('open', '');
        // Only a click is remembered: opening the module of the current page is not the user's choice.
        var head = mod.querySelector('.sidebar-module-header');
        if (head) head.addEventListener('click', function() {
            setTimeout(function() {
                state[id] = mod.open;
                localStorage.setItem(KEY, JSON.stringify(state));
            }, 0);
        });
    });
})();

// Section collapse state — persists inner <details> sections via localStorage
(function() {
    var KEY = 'sidebar_sections';
    var state = {};
    try { state = JSON.parse(localStorage.getItem(KEY)) || {}; } catch(e) {}

    document.querySelectorAll('.sidebar-section').forEach(function(sec, idx) {
        var title = sec.querySelector('.sidebar-section-title');
        var id = title ? title.textContent.trim().replace(/\s+/g, '_').toLowerCase() : ('sec_' + idx);

        // Restore saved state; respect PHP-set 'open' as default if no saved state
        if (id in state) {
            if (state[id]) sec.setAttribute('open', '');
            else sec.removeAttribute('open');
        }

        sec.addEventListener('toggle', function() {
            state[id] = sec.open;
            localStorage.setItem(KEY, JSON.stringify(state));
        });
    });
})();
</script>
