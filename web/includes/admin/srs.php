<?php
if (!defined('ADMIN_DISPATCH')) { http_response_code(403); exit('Forbidden'); }
/**
 * Admin Section: Security Rating Service (SRS) - UpGuard & Shodan
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The unified SRS configuration hub. UpGuard CyberRisk and Shodan integrations
 * live under one roof with horizontal tab navigation. UpGuard tab covers API keys,
 * scoring methods, grade thresholds, and tier-based rescoring. Shodan tab covers
 * its own API settings, category weights, signal points, waivers, and about info.
 *
 * Available variables from admin.php:
 *   $db, $auth, $security, $config, $user, $theme, $session, $acl,
 *   $section, $isAdmin, $error, $success, $csrfToken
 */
// The app's web root, shown in the cron command examples (views live in subfolders, so not __DIR__ there)
$_appRoot = dirname(__DIR__, 2);

require __DIR__ . '/srs/actions.php';

// ============================================================================
// Data Loading: SRS/UpGuard configuration
// ============================================================================
$srsConfig = [];
$encryption = new Encryption();
$srsRows = $db->fetchAll('SELECT config_key, config_value, is_encrypted FROM app_config WHERE config_key LIKE ?', ['upguard_%']);
foreach ($srsRows as $row) {
    $key = str_replace('upguard_', '', $row['config_key']);
    if ($row['is_encrypted'] && !empty($row['config_value'])) {
        $srsConfig[$key] = $encryption->decrypt($row['config_value']);
    } else {
        $srsConfig[$key] = $row['config_value'];
    }
}
if (!isset($srsConfig['enabled'])) $srsConfig['enabled'] = '0';
if (!isset($srsConfig['api_key'])) $srsConfig['api_key'] = '';

// GitHub PAT is a standalone key (no upguard_ prefix); only its presence is
// surfaced to the form — the secret itself is never echoed back to the browser.
$githubPatRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'github_pat'");
$githubPatIsSet = !empty($githubPatRow['config_value']);

// ============================================================================
// Include Shodan section (POST handlers + data loading + capture HTML)
// ============================================================================
ob_start();
include __DIR__ . '/shodan-srs.php';
$shodanContent = ob_get_clean();

// ============================================================================
// HTML: SRS Settings with UpGuard/Shodan tabs
// ============================================================================
?>
<?php
// Check if either provider has use_cron enabled (need shodan config loaded first, but it's loaded via shodan-srs.php include above)
$_upguardCronEnabled = ($srsConfig['use_cron'] ?? '0') === '1';
$_shodanCronEnabled = getAppConfig('shodan_use_cron', '0') === '1';
$_anyCronEnabled = $_upguardCronEnabled || $_shodanCronEnabled;
$_pendingRescoreCount = 0;
if ($_anyCronEnabled) {
    $_pendingRow = $db->fetchOne("SELECT COUNT(*) AS cnt FROM vendor_onboarding_requests WHERE rescore_status IS NOT NULL AND rescore_status != ''");
    $_pendingRescoreCount = (int)($_pendingRow['cnt'] ?? 0);
    try {
        $_shadowPendingRow = $db->fetchOne("SELECT COUNT(*) AS cnt FROM shadow_saas WHERE rescore_status IS NOT NULL AND rescore_status != ''");
        $_pendingRescoreCount += (int)($_shadowPendingRow['cnt'] ?? 0);
    } catch (Exception $e) {}
}
?>
<div class="page-header-bar" style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 10px;">
    <div>
        <h1 class="page-title"><?php echo e(t('admin_srs.page_title')); ?></h1>
        <p><?php echo e(t('admin_srs.page_desc')); ?></p>
    </div>
    <?php if ($_anyCronEnabled): ?>
    <form method="POST" action="admin.php?section=srs" style="margin: 0;" data-confirm="<?php echo e('Purge all ' . (int)$_pendingRescoreCount . ' pending rescore(s)? This will cancel any queued or in-progress cron rescores.'); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <button type="submit" name="purge_pending_scores" value="1" class="btn btn-secondary" style="white-space: nowrap; display: flex; align-items: center; gap: 6px;">
            <?php echo e(t('admin_srs.purge_pending_scores')); ?>
            <?php if ($_pendingRescoreCount > 0): ?>
            <span style="background: #dc2626; color: white; border-radius: 10px; padding: 1px 7px; font-size: 11px; font-weight: 700;"><?php echo $_pendingRescoreCount; ?></span>
            <?php endif; ?>
        </button>
    </form>
    <?php endif; ?>
</div>

<!-- SRS Tab Navigation -->
<div style="display: flex; gap: 4px; margin-bottom: 20px; border-bottom: 2px solid #e5e7eb; padding-bottom: 0; flex-wrap: wrap;">
    <button type="button" data-action="showSrsSection" data-arg="upguard" id="srsTab_upguard" class="srs-section-tab"
        style="padding: 8px 16px; border: none; border-bottom: 2px solid <?php echo $srsTab === 'upguard' ? 'var(--theme-header-color, #2563eb)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $srsTab === 'upguard' ? '600' : '500'; ?>; color: <?php echo $srsTab === 'upguard' ? 'var(--theme-header-color, #2563eb)' : '#6b7280'; ?>; margin-bottom: -2px;">UpGuard</button>
<?php foreach (SrsRatingProviders::all() as $rpKey => $rpDef): if ($rpKey === 'upguard') continue; ?>
    <button type="button" data-action="showSrsSection" data-arg="<?php echo e($rpKey); ?>" id="srsTab_<?php echo e($rpKey); ?>" class="srs-section-tab"
        style="padding: 8px 16px; border: none; border-bottom: 2px solid <?php echo $srsTab === $rpKey ? 'var(--theme-header-color, #2563eb)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $srsTab === $rpKey ? '600' : '500'; ?>; color: <?php echo $srsTab === $rpKey ? 'var(--theme-header-color, #2563eb)' : '#6b7280'; ?>; margin-bottom: -2px;"><?php echo e($rpDef['label']); ?></button>
<?php endforeach; ?>
    <button type="button" data-action="showSrsSection" data-arg="shodan" id="srsTab_shodan" class="srs-section-tab"
        style="padding: 8px 16px; border: none; border-bottom: 2px solid <?php echo $srsTab === 'shodan' ? 'var(--theme-header-color, #2563eb)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $srsTab === 'shodan' ? '600' : '500'; ?>; color: <?php echo $srsTab === 'shodan' ? 'var(--theme-header-color, #2563eb)' : '#6b7280'; ?>; margin-bottom: -2px;">Shodan</button>
    <button type="button" data-action="showSrsSection" data-arg="custom" id="srsTab_custom" class="srs-section-tab"
        style="padding: 8px 16px; border: none; border-bottom: 2px solid <?php echo $srsTab === 'custom' ? 'var(--theme-header-color, #2563eb)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $srsTab === 'custom' ? '600' : '500'; ?>; color: <?php echo $srsTab === 'custom' ? 'var(--theme-header-color, #2563eb)' : '#6b7280'; ?>; margin-bottom: -2px;"><?php echo e(t('admin_srs.custom_scoring')); ?></button>
</div>

<!-- ================================================================== -->
<!-- UPGUARD TAB -->
<!-- ================================================================== -->
<?php require __DIR__ . '/srs/view/upguard.php'; ?>
<?php foreach (SrsRatingProviders::all() as $rpKey => $rpDef) { if ($rpKey !== 'upguard') require __DIR__ . '/srs/view/rating-provider.php'; } ?>
<div id="srsSection_shodan" <?php echo $srsTab !== 'shodan' ? 'style="display: none;"' : ''; ?>>
<?php echo $shodanContent; ?>
</div><!-- end srsSection_shodan -->

<!-- ================================================================== -->
<!-- CUSTOM SCORING TAB -->
<!-- ================================================================== -->
<?php $customScoringEnabled = getAppConfig('custom_scoring_enabled', '0'); ?>
<?php require __DIR__ . '/srs/view/custom.php'; ?>
