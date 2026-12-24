<?php
if (!defined('ADMIN_DISPATCH')) { http_response_code(403); exit('Forbidden'); }
/**
 * Admin Section: Shadow SaaS - Grip Security integration.
 *
 * Same horizontal-tab format as admin.php?section=email; for now there's a
 * single tab ("Grip"). Configures the Grip tenant base URL + API token,
 * handles connection test, exposes the rehydration cron schedule, a
 * "Run Now" background trigger, and links to the bundled Swagger/Postman
 * reference files.
 *
 * Available variables from admin.php:
 *   $db, $auth, $security, $config, $user, $theme, $session, $acl,
 *   $section, $isAdmin, $error, $success, $csrfToken
 */

require_once __DIR__ . '/../classes/GripService.php';
require_once __DIR__ . '/../classes/HeroService.php';
require_once __DIR__ . '/../classes/ZscalerService.php';
require_once __DIR__ . '/../classes/VendorPrivacyService.php';
// Shared cron-job definitions + regenerateCrontab()/isValidCronExpression()/
// describeCron(). The "Scheduled Rehydration" card manages the hidden
// shadow_saas_rehydrate job (registered here) directly from this page.
require_once __DIR__ . '/../cron-jobs.php';

$shadowTab = $_GET['shadow_tab'] ?? 'grip';
if (!in_array($shadowTab, ['grip', 'hero'], true)) {
    $shadowTab = 'grip';
}

// The full error goes to the server log; the page shows only a reference to find it there.
$sgErrorRef = function (string $what, Throwable $e): string {
    $ref = bin2hex(random_bytes(4));
    error_log("Shadow SaaS settings [$ref] $what: " . $e->getMessage());
    return sprintf(t('admin_shadow-saas-grip.see_log_ref'), $ref);
};
require __DIR__ . '/shadow-saas-grip/actions-grip.php';
require __DIR__ . '/shadow-saas-grip/actions-maintenance.php';
require __DIR__ . '/shadow-saas-grip/data.php';
?>
<div class="page-header-bar">
    <h1 class="page-title">Shadow SaaS</h1>
    <p><?php echo e(t('admin_shadow-saas-grip.page_intro')); ?></p>
</div>

<?php
$ssrConfigured = ShadowSaasRequestService::configuredMethod();
$ssrEffective  = ShadowSaasRequestService::method();
$ssrGripOn     = getAppConfig('grip_enabled', '0') === '1';
?>
<div class="card" id="ss-request-method-card">
    <h3><?php echo e(t('admin_shadow-saas-grip.ssr_heading')); ?></h3>
    <p style="color: #666; line-height: 1.6; margin-top: -4px;"><?php echo e(t('admin_shadow-saas-grip.ssr_intro')); ?></p>
    <form method="POST" action="admin.php?section=shadow-saas">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <div class="form-group">
            <label class="checkbox-label" style="align-items: flex-start;">
                <input type="radio" name="shadow_saas_request_method" value="grip" <?php echo $ssrEffective === 'grip' ? 'checked' : ''; ?> <?php echo $ssrGripOn ? '' : 'disabled'; ?>>
                <span><strong><?php echo e(t('admin_shadow-saas-grip.ssr_grip')); ?></strong><br><span class="form-help" style="margin: 0;"><?php echo e($ssrGripOn ? t('admin_shadow-saas-grip.ssr_grip_help') : t('admin_shadow-saas-grip.ssr_grip_off')); ?></span></span>
            </label>
        </div>
        <div class="form-group">
            <label class="checkbox-label" style="align-items: flex-start;">
                <input type="radio" name="shadow_saas_request_method" value="fairtprm" <?php echo $ssrEffective === 'fairtprm' ? 'checked' : ''; ?>>
                <span><strong><?php echo e(t('admin_shadow-saas-grip.ssr_fairtprm')); ?></strong><br><span class="form-help" style="margin: 0;"><?php echo t('admin_shadow-saas-grip.ssr_fairtprm_help'); ?></span></span>
            </label>
        </div>
        <?php if ($ssrConfigured !== $ssrEffective): ?>
        <div class="form-help" style="color: #92400e;"><?php echo e(t('admin_shadow-saas-grip.ssr_fallback_note')); ?></div>
        <?php endif; ?>
        <button type="submit" name="update_ss_request_method" class="btn btn-primary"><?php echo e(t('admin_shadow-saas-grip.ssr_save')); ?></button>
    </form>
</div>

<!-- Horizontal tab navigation: one tab per Shadow SaaS provider (Grip / Hero). -->
<div style="display: flex; gap: 4px; margin-bottom: 20px; border-bottom: 2px solid #e5e7eb; padding-bottom: 0; flex-wrap: wrap;">
    <button type="button" data-action="showShadowSection" data-arg="grip" id="shadowTab_grip" class="shadow-section-tab"
        style="padding: 8px 16px; border: none; border-bottom: 2px solid <?php echo $shadowTab === 'grip' ? 'var(--theme-header-color, #2563eb)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $shadowTab === 'grip' ? '600' : '500'; ?>; color: <?php echo $shadowTab === 'grip' ? 'var(--theme-header-color, #2563eb)' : '#6b7280'; ?>; margin-bottom: -2px;">Grip<?php echo ($gripCfg['enabled'] ?? '0') === '1' ? ' &#9679;' : ''; ?></button>
    <button type="button" data-action="showShadowSection" data-arg="hero" id="shadowTab_hero" class="shadow-section-tab"
        style="padding: 8px 16px; border: none; border-bottom: 2px solid <?php echo $shadowTab === 'hero' ? 'var(--theme-header-color, #2563eb)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $shadowTab === 'hero' ? '600' : '500'; ?>; color: <?php echo $shadowTab === 'hero' ? 'var(--theme-header-color, #2563eb)' : '#6b7280'; ?>; margin-bottom: -2px;">Hero<?php echo ($heroCfg['enabled'] ?? '0') === '1' ? ' &#9679;' : ''; ?></button>
</div>
<div class="form-help" style="margin: -12px 0 18px;"><?php echo t('admin_shadow-saas-grip.providers_mutually_exclusive_help'); ?></div>

<div id="shadowSection_grip" <?php echo $shadowTab !== 'grip' ? 'style="display: none;"' : ''; ?>>

<?php require __DIR__ . '/shadow-saas-grip/view/grip.php'; ?>
</div><!-- end shadowSection_grip -->

<div id="shadowSection_hero" <?php echo $shadowTab !== 'hero' ? 'style="display: none;"' : ''; ?>>

<?php require __DIR__ . '/shadow-saas-grip/view/hero.php'; ?>

</div><!-- end shadowSection_hero -->

<?php require __DIR__ . '/shadow-saas-grip/view/shared.php'; ?>
<?php require __DIR__ . '/shadow-saas-grip/view/script.php'; ?>
