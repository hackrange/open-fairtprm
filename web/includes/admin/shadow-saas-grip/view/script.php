<?php /*
   includes/admin/shadow-saas-grip.php: Tab switching script. Included in place; runs in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
function showShadowSection(section) {
    var sections = ['grip', 'hero'];
    if (sections.indexOf(section) === -1) section = 'grip';
    sections.forEach(function(s) {
        var el = document.getElementById('shadowSection_' + s);
        var tab = document.getElementById('shadowTab_' + s);
        if (el) el.style.display = (s === section) ? '' : 'none';
        if (tab) {
            tab.style.borderBottomColor = (s === section) ? 'var(--theme-header-color, #2563eb)' : 'transparent';
            tab.style.color = (s === section) ? 'var(--theme-header-color, #2563eb)' : '#6b7280';
            tab.style.fontWeight = (s === section) ? '600' : '500';
        }
    });
    // Remember the active provider tab so a form submit (Save / Test / Run Now),
    // which reloads the page, returns the admin to the SAME tab instead of
    // bouncing back to Grip. The Scheduled Rehydration + Zscaler cards are shared
    // and always visible, so saving them also keeps the current tab.
    try { localStorage.setItem('shadowSaasTab', section); } catch (e) {}
}
// Restore the last-used tab on load (after any POST reload).
(function () {
    var saved = null;
    try { saved = localStorage.getItem('shadowSaasTab'); } catch (e) {}
    if (saved === 'grip' || saved === 'hero') {
        showShadowSection(saved);
    }
})();
</script>
