<?php /*
   includes/admin/srs.php: Custom scoring tab and the tab switcher script. Included in place; runs in the page's
   scope.
*/ ?>
<div id="srsSection_custom" <?php echo $srsTab !== 'custom' ? 'style="display: none;"' : ''; ?>>
<div class="card">
    <h3><?php echo e(t('admin_srs.custom_scoring')); ?></h3>
    <p style="color: #666; margin-bottom: 15px;"><?php echo e(t('admin_srs.custom_scoring_intro')); ?></p>
    <form method="POST" action="admin.php?section=srs&srs_tab=custom">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="custom_scoring_enabled" value="1" <?php echo $customScoringEnabled === '1' ? 'checked' : ''; ?>>
                <span><?php echo e(t('admin_srs.enable_custom_scoring_label')); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_srs.enable_custom_scoring_help')); ?></div>
        </div>
        <button type="submit" name="update_custom_scoring" class="btn btn-primary"><?php echo e(t('admin_srs.save_custom_scoring_btn')); ?></button>
    </form>
</div>
<div class="card">
    <h3><?php echo e(t('admin_srs.about_custom_heading')); ?></h3>
    <p style="color: #666; line-height: 1.6;">
        <?php echo t('admin_srs.about_custom_body'); ?>
    </p>
</div>
</div><!-- end srsSection_custom -->

<script nonce="<?php echo cspNonce(); ?>">
function showSrsSection(section) {
    var sections = ['upguard', 'bitsight', 'securityscorecard', 'blackkite', 'shodan', 'custom'];
    sections.forEach(function(s) {
        var el = document.getElementById('srsSection_' + s);
        var tab = document.getElementById('srsTab_' + s);
        if (el) el.style.display = s === section ? '' : 'none';
        if (tab) {
            tab.style.borderBottomColor = s === section ? 'var(--theme-header-color, #2563eb)' : 'transparent';
            tab.style.color = s === section ? 'var(--theme-header-color, #2563eb)' : '#6b7280';
            tab.style.fontWeight = s === section ? '600' : '500';
        }
    });
}
</script>
