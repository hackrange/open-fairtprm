<?php
/**
 * Vendor Detailed Assessment Summary — NIST CSF 2.0 Gap Analysis Report
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Standalone, print-optimized report page that consolidates data from all
 * vendor security sources (UpGuard, Shodan, FAIR, technologies, assessments)
 * and maps findings to the NIST Cybersecurity Framework 2.0. Includes
 * Chart.js visualizations and optional AI-generated narrative analysis.
 *
 * Designed for browser print-to-PDF (Ctrl+P). No sidebar, no app chrome.
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$db = Database::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();
$session = Session::getInstance();
$user = $auth->getUser();

// ACL: admins, cyber_tprm, super admins, and assigned stakeholders
$vendorId = intval($_GET['id'] ?? 0);
if (!$vendorId) {
    redirect('vendor-srs-list.php');
}

$canView = $acl->hasGroup('administrator') || $acl->hasGroup('cyber_tprm') || $acl->hasGroup('auditor') || $session->get('is_super_admin');
$isAuditor = $acl->hasGroup('auditor');
$isStakeholderAccess = false;

if (!$canView) {
    if ($acl->hasGroup('stakeholder') && $vendorId) {
        $stCheck = $db->fetchOne(
            'SELECT id FROM vendor_onboarding_stakeholders WHERE request_id = :rid AND user_id = :uid',
            [':rid' => $vendorId, ':uid' => $auth->getUser()['id']]
        );
        if (!empty($stCheck)) {
            $canView = true;
            $isStakeholderAccess = true;
        }
    }
}

if (!$canView) {
    http_response_code(403);
    die('Access denied.');
}

$vendor = $db->fetchOne('SELECT * FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorId]);
if (!$vendor) {
    redirect('vendor-srs-list.php?error=not_found');
}

require __DIR__ . '/includes/pages/vendor-detailed-summary/data.php';
require __DIR__ . '/includes/pages/vendor-detailed-summary/data-extras.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e(t('vendor-detailed-summary.page_title')); ?> - <?php echo e($vendor['vendor_name']); ?></title>
    <script src="app/js/chart.min.js" nonce="<?php echo cspNonce(); ?>"></script>
<?php require __DIR__ . '/includes/pages/vendor-detailed-summary/view/styles.php'; ?>
</head>
<body>
<div class="container">

<?php require __DIR__ . '/includes/pages/vendor-detailed-summary/view/report-top.php'; ?>
<?php require __DIR__ . '/includes/pages/vendor-detailed-summary/view/assessment.php'; ?>
    <!-- Category Scores (Horizontal Bars) -->
    <?php if (!empty($ugCategoryScores) || !empty($shCategoryScores)): ?>
    <div class="avoid-break">
        <h3 class="section-title"><?php echo e(t('vendor-detailed-summary.category_scores')); ?></h3>
        <div class="chart-container">
            <canvas id="categoryChart"></canvas>
        </div>
    </div>
    <?php endif; ?>

    <!-- Technology Inventory -->
    <?php if (!empty($technologies)): ?>
    <div class="avoid-break">
        <h3 class="section-title"><?php echo e(t('vendor-detailed-summary.technology_inventory')); ?></h3>
        <?php
        $techByCategory = [];
        foreach (array_slice($technologies, 0, 20) as $tech) {
            $cat = $tech['technology_category'] ?? 'other';
            $techByCategory[$cat][] = $tech;
        }
        ?>
        <div class="tech-grid">
            <?php foreach ($techByCategory as $cat => $techs): ?>
            <div>
                <div class="tech-category"><?php echo e(ucwords(str_replace('_', ' ', $cat))); ?></div>
                <?php foreach ($techs as $t): ?>
                <div class="tech-item"><?php echo e($t['technology_name']); ?><?php echo !empty($t['technology_version']) ? ' <span style="color:#9ca3af;">v' . e($t['technology_version']) . '</span>' : ''; ?></div>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Footer -->
    <div class="report-footer">
        <?php echo e(t('vendor-detailed-summary.footer_prefix')); ?><?php echo e($reportDate); ?><?php echo e(t('vendor-detailed-summary.footer_suffix')); ?><br>
        <?php echo e(t('vendor-detailed-summary.nist_trademark_notice')); ?>
    </div>

</div>

<!-- Charts JavaScript -->
<?php require __DIR__ . '/includes/pages/vendor-detailed-summary/view/script.php'; ?>

</body>
</html>
