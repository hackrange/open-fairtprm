<?php
if (!defined('ADMIN_DISPATCH')) { http_response_code(403); exit('Forbidden'); }
/**
 * Admin Section: Shodan SRS Integration
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Configuration page for the Shodan internet intelligence integration.
 * Lets admins enable/disable Shodan, enter their API key, tweak grade
 * thresholds, and test the connection. Same pattern as the UpGuard SRS
 * settings page (includes/admin/srs.php) because consistency is king.
 *
 * Available variables from admin.php:
 *   $db, $auth, $security, $config, $user, $theme, $session, $acl,
 *   $section, $isAdmin, $error, $success, $csrfToken
 */
// The app's web root, shown in the cron command examples (views live in subfolders, so not __DIR__ there)
$_appRoot = dirname(__DIR__, 2);

require __DIR__ . '/shodan-srs/actions.php';

require __DIR__ . '/shodan-srs/data.php';
?>
<div style="display: flex; gap: 4px; margin-bottom: 20px; border-bottom: 2px solid #e5e7eb; padding-bottom: 0; flex-wrap: wrap;">
    <?php foreach (['settings' => t('admin_shodan-srs.tab_settings'), 'weights' => t('admin_shodan-srs.tab_weights'), 'signals' => t('admin_shodan-srs.tab_signals'), 'waivers' => t('admin_shodan-srs.tab_waivers'), 'about' => t('admin_shodan-srs.tab_about')] as $_stKey => $_stLabel): ?>
    <button type="button" data-action="showShodanSection" data-arg="<?php echo $_stKey; ?>" id="shodanTab_<?php echo $_stKey; ?>" class="shodan-section-tab" style="padding: 8px 16px; border: none; border-bottom: 2px solid <?php echo $shodanSubTab === $_stKey ? 'var(--theme-header-color, #2563eb)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $shodanSubTab === $_stKey ? '600' : '500'; ?>; color: <?php echo $shodanSubTab === $_stKey ? 'var(--theme-header-color, #2563eb)' : '#6b7280'; ?>; margin-bottom: -2px;"><?php echo e($_stLabel); ?><?php if ($_stKey === 'waivers' && !empty($allWaivers)): ?> <span style="background: #e0e7ff; color: #3730a3; padding: 1px 6px; border-radius: 8px; font-size: 10px; font-weight: 600; margin-left: 4px;"><?php echo count($allWaivers); ?></span><?php endif; ?></button>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/shodan-srs/view/settings.php'; ?>

<?php require __DIR__ . '/shodan-srs/view/weights.php'; ?>

<?php require __DIR__ . '/shodan-srs/view/signals.php'; ?>

<?php require __DIR__ . '/shodan-srs/view/waivers.php'; ?>

<div id="shodanSection_about"<?php echo $shodanSubTab !== 'about' ? ' style="display: none;"' : ''; ?>>
<div class="card">
    <h3><?php echo e(t('admin_shodan-srs.about_heading')); ?></h3>
    <p style="color: #666; line-height: 1.6;">
        <?php echo t('admin_shodan-srs.about_body'); ?>
    </p>
    <p style="margin-top: 15px; padding: 12px; background: #fef3c7; border-left: 4px solid #f59e0b; border-radius: 4px;">
        <strong style="color: #92400e;"><?php echo e(t('admin_shodan-srs.about_note_label')); ?></strong>
        <span style="font-size: 13px; color: #92400e;"> <?php echo e(t('admin_shodan-srs.about_note_body')); ?></span>
    </p>
    <p style="margin-top: 15px;">
        <a href="https://www.shodan.io" target="_blank" style="color: var(--theme-header-color);"><?php echo e(t('admin_shodan-srs.about_learn_more')); ?></a>
    </p>
</div>
</div><!-- end shodanSection_about -->

<script nonce="<?php echo cspNonce(); ?>">
function showShodanSection(section) {
    const sections = ['settings', 'weights', 'signals', 'waivers', 'about'];
    sections.forEach(s => {
        const el = document.getElementById('shodanSection_' + s);
        const tab = document.getElementById('shodanTab_' + s);
        if (el) el.style.display = s === section ? '' : 'none';
        if (tab) {
            tab.style.borderBottomColor = s === section ? 'var(--theme-header-color, #2563eb)' : 'transparent';
            tab.style.color = s === section ? 'var(--theme-header-color, #2563eb)' : '#6b7280';
            tab.style.fontWeight = s === section ? '600' : '500';
        }
    });
}
</script>
