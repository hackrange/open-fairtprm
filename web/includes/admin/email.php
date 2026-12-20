<?php
if (!defined('ADMIN_DISPATCH')) { http_response_code(403); exit('Forbidden'); }
/**
 * Admin Section: Email / SMTP Settings & Email Templates
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The email plumbing AND the templates that ride on it. The Settings tab handles
 * SMTP host, port, encryption, credentials -- all the fun stuff. The Vendor,
 * Stakeholder, and Procurement tabs let admins customize the actual email content
 * sent to each audience. Templates use {{placeholder}} syntax for dynamic values.
 *
 * Passwords are stored encrypted because we're not animals.
 *
 * Available variables from admin.php:
 *   $db, $auth, $security, $config, $user, $theme, $session, $acl,
 *   $section, $isAdmin, $error, $success, $csrfToken
 */

require_once __DIR__ . '/../classes/EmailService.php';

require __DIR__ . '/email/actions-settings.php';

require __DIR__ . '/email/actions-alerts.php';

require __DIR__ . '/email/actions-templates.php';

require __DIR__ . '/email/data.php';
// ============================================================================
// HTML
// ============================================================================
?>
<div class="page-header-bar">
    <h1 class="page-title"><?php echo e(t('admin_email.page_title')); ?></h1>
    <p><?php echo e(t('admin_email.page_desc')); ?></p>
</div>

<!-- Tab Navigation (same pattern as Shodan SRS) -->
<div style="display: flex; gap: 4px; margin-bottom: 20px; border-bottom: 2px solid #e5e7eb; padding-bottom: 0; flex-wrap: wrap;">
    <button type="button" data-action="showEmailSection" data-arg="settings" id="emailTab_settings" class="email-section-tab"
        style="padding: 8px 16px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'settings' ? 'var(--theme-header-color, #2563eb)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'settings' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'settings' ? 'var(--theme-header-color, #2563eb)' : '#6b7280'; ?>; margin-bottom: -2px;"><?php echo e(t('admin_email.tab_settings')); ?></button>
    <button type="button" data-action="showEmailSection" data-arg="vendor" id="emailTab_vendor" class="email-section-tab"
        style="padding: 8px 16px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'vendor' ? 'var(--theme-header-color, #2563eb)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'vendor' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'vendor' ? 'var(--theme-header-color, #2563eb)' : '#6b7280'; ?>; margin-bottom: -2px;"><?php echo e(t('admin_email.tab_vendor')); ?></button>
    <button type="button" data-action="showEmailSection" data-arg="stakeholder" id="emailTab_stakeholder" class="email-section-tab"
        style="padding: 8px 16px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'stakeholder' ? 'var(--theme-header-color, #2563eb)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'stakeholder' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'stakeholder' ? 'var(--theme-header-color, #2563eb)' : '#6b7280'; ?>; margin-bottom: -2px;"><?php echo e(t('admin_email.tab_stakeholder')); ?></button>
    <button type="button" data-action="showEmailSection" data-arg="procurement" id="emailTab_procurement" class="email-section-tab"
        style="padding: 8px 16px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'procurement' ? 'var(--theme-header-color, #2563eb)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'procurement' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'procurement' ? 'var(--theme-header-color, #2563eb)' : '#6b7280'; ?>; margin-bottom: -2px;"><?php echo e(t('admin_email.tab_procurement')); ?></button>
    <button type="button" data-action="showEmailSection" data-arg="grc" id="emailTab_grc" class="email-section-tab"
        style="padding: 8px 16px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'grc' ? 'var(--theme-header-color, #2563eb)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'grc' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'grc' ? 'var(--theme-header-color, #2563eb)' : '#6b7280'; ?>; margin-bottom: -2px;"><?php echo e(t('admin_email.tab_grc')); ?></button>
    <button type="button" data-action="showEmailSection" data-arg="breach_alert" id="emailTab_breach_alert" class="email-section-tab"
        style="padding: 8px 16px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'breach_alert' ? 'var(--theme-header-color, #2563eb)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'breach_alert' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'breach_alert' ? 'var(--theme-header-color, #2563eb)' : '#6b7280'; ?>; margin-bottom: -2px;"><?php echo e(t('admin_email.tab_breach_alerts')); ?></button>
    <button type="button" data-action="showEmailSection" data-arg="shadow_saas" id="emailTab_shadow_saas" class="email-section-tab"
        style="padding: 8px 16px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'shadow_saas' ? 'var(--theme-header-color, #2563eb)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'shadow_saas' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'shadow_saas' ? 'var(--theme-header-color, #2563eb)' : '#6b7280'; ?>; margin-bottom: -2px;"><?php echo e(t('admin_email.tab_shadow_saas')); ?></button>
</div>

<?php require __DIR__ . '/email/view/settings.php'; ?>
<?php require __DIR__ . '/email/view/vendor.php'; ?>
<?php require __DIR__ . '/email/view/stakeholder.php'; ?>
<?php require __DIR__ . '/email/view/procurement.php'; ?>
<?php require __DIR__ . '/email/view/shadow-saas.php'; ?>
<?php require __DIR__ . '/email/view/grc.php'; ?>
<?php require __DIR__ . '/email/view/breach.php'; ?>
<?php require __DIR__ . '/email/view/script.php'; ?>
