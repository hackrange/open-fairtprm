<?php
/**
 * FAIR Analysis Detail View - Where Risk Gets Quantified in Cold Hard Cash
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This page renders the full read-only view of a completed FAIR (Factor Analysis
 * of Information Risk) assessment. It decrypts all the sensitive fields (because
 * we encrypt everything at rest like proper paranoid security people), then lays
 * out the vendor info, cybersecurity posture, risk data, SRS inputs, third-party
 * vendor info, cost projections, and the final FAIR calculations (LEF, ALE, loss
 * magnitudes, recommended insurance coverage). The FAIR results section is the
 * money shot -- literally, because it tells you in dollars how much a breach would
 * cost. Also supports printing and PDF download, because someone always asks for
 * "a hard copy" like it's 1998.
 */

// Load framework and require login
require_once 'includes/init.php';
requireAuth();

// Grab our services
$auth = Auth::getInstance();
$db = Database::getInstance();
$encryption = new Encryption();
$user = $auth->getUser();
$theme = getUserTheme();

// Which analysis are we looking at?
$analysisId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$acl = ACL::getInstance();
$isAdmin = $acl->hasGroup('administrator');
$isCyberTPRM = $acl->hasGroup('cyber_tprm');
$isProcurement = $acl->hasGroup(['procurement', 'legal']);
$isAuditor = $acl->hasGroup('auditor');

require __DIR__ . '/includes/pages/view-result/access.php';

if (!$analysis) {
    redirect('fair_results.php');
}
require __DIR__ . '/includes/pages/view-result/actions.php';
// The saved states; ?version=N shows one of them in place of the current one, under the same access rule
$versions = new FairAnalysisVersions($db, $encryption);
$versionRows = $versions->all($analysisId);
$shownVersion = isset($_GET['version']) ? $versions->one($analysisId, (int)$_GET['version']) : null;

// Decrypt all the encrypted fields. Most of the analysis data is stored encrypted
// at rest because it contains sensitive vendor security information. The whitelist
// below is the stuff that's stored in plain text (IDs, names, scores, dates, etc.).
// Everything else gets run through the decryptor. If you add new unencrypted fields
// to tprm_results, add them to this whitelist or you'll get garbled nonsense.
foreach ($analysis as $key => $value) {
    if (in_array($key, ['id', 'user_id', 'vendor_name', 'vendor_domain', 'security_score', 'securityscorecard_rating', 'iso_27001_certified', 'pii_record_count', 'spii_record_count', 'sox_record_count', 'risk_output', 'executive_summary', 'status', 'completed_at', 'created_at', 'updated_at'])) {
        continue;
    }
    if (!empty($value)) {
        $analysis[$key] = $encryption->decrypt($value);
    }
}
if ($shownVersion) $analysis = $shownVersion['analysis'] + $analysis;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo e(t('view-result.view_analysis')); ?> - <?php echo e($analysis['vendor_name']); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
<?php require __DIR__ . '/includes/partials/fair-page-styles.php'; ?>
<?php require __DIR__ . '/includes/pages/view-result/view/styles.php'; ?>
</head>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
        <div class="top-bar no-print">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($auth->isAdmin()): ?>
                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                <?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <?php $currentPage = 'fair'; include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <main class="main-content">
                <div class="result-header">
                    <div>
                        <h1 class="page-title"><?php echo e(t('view-result.fair_analysis')); ?></h1>
                        <p class="result-vendor"><?php echo e(t('view-result.vendor')); ?> <?php echo e($analysis['vendor_name']); ?></p>
                    </div>
                    <div class="result-actions no-print">
                        <?php if (!$legalVendorId && !$shownVersion): ?>
                        <?php if ((int)$analysis['user_id'] === (int)$user['id']): // only its author can change an analysis ?>
                        <a href="fair-analysis.php?id=<?php echo $analysisId; ?>" class="btn btn-primary"><?php echo e(t('view-result.edit')); ?></a>
                        <?php endif; ?>
                        <a href="download-pdf.php?id=<?php echo $analysisId; ?>" class="btn btn-secondary" target="_blank"><?php echo e(t('view-result.download_pdf')); ?></a>
                        <?php endif; ?>
                        <?php if ($mayDelete && !$shownVersion): ?>
                        <form method="POST" id="deleteAnalysis" style="display:inline;" data-confirm="<?php echo e(t('fair_dashboard.confirm_delete', $analysis['vendor_name'])); ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo e(Security::getInstance()->getCSRFToken()); ?>">
                            <input type="hidden" name="delete_id" value="<?php echo $analysisId; ?>">
                            <button type="submit" class="btn btn-secondary" style="color:#b91c1c;"><?php echo e(t('fair_dashboard.delete')); ?></button>
                        </form>
                        <?php endif; ?>
                        <button type="button" class="btn btn-secondary" data-print><?php echo e(t('view-result.print')); ?></button>
                        <?php if ($legalVendorId): ?>
                        <a href="vendor-onboarding.php?id=<?php echo $legalVendorId; ?>&amp;tab=fair" class="btn btn-secondary"><?php echo e(t('view-result.back_to_vendor')); ?></a>
                        <?php else: ?>
                        <a href="fair_results.php" class="btn btn-secondary"><?php echo e(t('view-result.back_to_results')); ?></a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="result-card result-meta">
                    <div>
                        <strong><?php echo e(t('view-result.status')); ?></strong>
                        <span class="status-badge status-<?php echo e($analysis['status']); ?>"><?php echo e(ucfirst($analysis['status'])); ?></span>
                    </div>
                    <div><strong><?php echo e(t('view-result.created')); ?></strong> <?php echo e(formatLocalTime((string)$analysis['created_at'], 'M d, Y H:i')); ?></div>
                    <div><strong><?php echo e(t('view-result.last_updated')); ?></strong> <?php echo e(formatLocalTime((string)$analysis['updated_at'], 'M d, Y H:i')); ?></div>
                </div>

<?php if ($shownVersion): ?>
                <p class="result-warning version-banner"><?php echo e(t('view-result.version_banner', date('M d, Y H:i', strtotime($shownVersion['saved_at'])))); ?>
                    <a href="view-result.php?id=<?php echo $analysisId; ?>"><?php echo e(t('view-result.version_current')); ?></a></p>
<?php endif; ?>
<?php require __DIR__ . '/includes/pages/view-result/view/results.php'; ?>
<?php require __DIR__ . '/includes/pages/view-result/view/inputs.php'; ?>
<?php require __DIR__ . '/includes/pages/view-result/view/versions.php'; ?>
            </main>
        </div>

        <footer class="section footer-modern bg-gray-13 no-print">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme['footer_logo_url'])): ?>
                            <a class="brand" href="index.php">
                                <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="Footer Logo" style="max-height: 45px;">
                            </a>
                        <?php endif; ?>
                        <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                    </div>
                    <p class="rights" style="margin: 0;">
                        <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                        <span class="copyright-year"><?php echo date('Y'); ?></span><span>.&nbsp;</span>
                        <span><?php echo e(t('view-result.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>
    <script src="app/js/core.min.js"></script>
    <script src="app/js/script.js"></script>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
