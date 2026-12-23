<?php
/**
 * Shadow SaaS - Unmanaged SaaS Application Tracking
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Allows administrators and cyber-tprm users to import, review, and onboard
 * unmanaged SaaS applications discovered in the organization. Users import
 * Shadow SaaS entries via CSV, review them in a list, then selectively
 * "onboard" them as real vendors with a checkbox + button click.
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$db = Database::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();

$isAdmin = $acl->hasGroup('administrator');
$isCyberTPRM = $acl->hasGroup('cyber_tprm');
$isAuditor = $acl->hasGroup('auditor');

if (!$isAdmin && !$isCyberTPRM && !$isAuditor) {
    http_response_code(403);
    die(e(t('shadow-saas.access_denied')));
}

// SECURITY: auditors get read-only access to this page. Only admin/cyber_tprm may
// perform the write actions (import/add/edit/delete/onboard/dismiss/Zscaler allow-block).
$canManage = $isAdmin || $isCyberTPRM;

$error = '';
$success = '';

// SRS scoring services for grade calculations
require_once __DIR__ . '/includes/classes/SRSService.php';
require_once __DIR__ . '/includes/classes/ShodanService.php';
$srsService = new SRSService();
$shodanService = new ShodanService();

$scoringConfig = $srsService->getScoringConfig();
$upguardDisplayMode = $scoringConfig['display_mode'] ?? 'raw';
$upguardMaxScore = (int)($scoringConfig['max_score'] ?? 950);
$upguardName = $scoringConfig['display_name'] ?? 'UpGuard';
$shodanName = $shodanService->getScoringConfig()['display_name'] ?? 'Shodan';
$shodanScoringConfig = $shodanService->getScoringConfig();

// Check if Shodan columns exist
$shodanColumnsExist = false;
try {
    $db->fetchOne("SELECT current_shodan_score FROM shadow_saas LIMIT 1");
    $shodanColumnsExist = true;
} catch (Exception $e) {}

require __DIR__ . '/includes/pages/shadow-saas/helpers.php';

// Ensure shadow_saas table exists (auto-create if missing)
$tableExists = true;
try {
    $db->fetchOne("SELECT 1 FROM shadow_saas LIMIT 1");
} catch (Exception $e) {
    try {
        $db->query("CREATE TABLE IF NOT EXISTS shadow_saas (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            vendor_name VARCHAR(500) NOT NULL,
            vendor_domain VARCHAR(255) DEFAULT NULL,
            description TEXT DEFAULT NULL,
            risk_score INT UNSIGNED DEFAULT NULL,
            risk_type TEXT DEFAULT NULL,
            relationship_manager VARCHAR(255) DEFAULT NULL,
            number_of_users INT UNSIGNED DEFAULT NULL,
            application_category VARCHAR(255) DEFAULT NULL,
            breaches_in_three_years INT UNSIGNED DEFAULT NULL,
            downloadbytes BIGINT UNSIGNED DEFAULT NULL,
            uploadbytes BIGINT UNSIGNED DEFAULT NULL,
            filesharing VARCHAR(10) DEFAULT NULL,
            mfasupport VARCHAR(10) DEFAULT NULL,
            current_srs_score INT DEFAULT NULL,
            last_srs_score_at DATETIME DEFAULT NULL,
            current_shodan_score INT DEFAULT NULL,
            last_shodan_score_at DATETIME DEFAULT NULL,
            rescore_status VARCHAR(30) DEFAULT NULL,
            rescore_started_at DATETIME DEFAULT NULL,
            rescore_result TEXT DEFAULT NULL,
            status ENUM('pending', 'onboarded', 'dismissed') DEFAULT 'pending',
            onboarded_vendor_id INT UNSIGNED DEFAULT NULL,
            onboarded_at DATETIME DEFAULT NULL,
            onboarded_by INT UNSIGNED DEFAULT NULL,
            created_by INT UNSIGNED NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_status (status),
            INDEX idx_vendor_name (vendor_name),
            INDEX idx_vendor_domain (vendor_domain),
            INDEX idx_created_by (created_by)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $tableExists = true;
    } catch (Exception $e2) {
        error_log('Failed to auto-create shadow_saas table: ' . $e2->getMessage());
        $tableExists = false;
    }
}

// Auto-add missing columns for deployments with older table schema
if ($tableExists) {
    $missingCols = [
        'description'              => "ALTER TABLE shadow_saas ADD COLUMN description TEXT DEFAULT NULL AFTER vendor_domain",
        'risk_score'               => "ALTER TABLE shadow_saas ADD COLUMN risk_score INT UNSIGNED DEFAULT NULL AFTER description",
        'risk_type'                => "ALTER TABLE shadow_saas ADD COLUMN risk_type TEXT DEFAULT NULL AFTER risk_score",
        'number_of_users'          => "ALTER TABLE shadow_saas ADD COLUMN number_of_users INT UNSIGNED DEFAULT NULL AFTER relationship_manager",
        'application_category'     => "ALTER TABLE shadow_saas ADD COLUMN application_category VARCHAR(255) DEFAULT NULL AFTER number_of_users",
        'breaches_in_three_years'  => "ALTER TABLE shadow_saas ADD COLUMN breaches_in_three_years INT UNSIGNED DEFAULT NULL AFTER application_category",
        'downloadbytes'            => "ALTER TABLE shadow_saas ADD COLUMN downloadbytes BIGINT UNSIGNED DEFAULT NULL AFTER breaches_in_three_years",
        'uploadbytes'              => "ALTER TABLE shadow_saas ADD COLUMN uploadbytes BIGINT UNSIGNED DEFAULT NULL AFTER downloadbytes",
        'filesharing'              => "ALTER TABLE shadow_saas ADD COLUMN filesharing VARCHAR(10) DEFAULT NULL AFTER uploadbytes",
        'mfasupport'               => "ALTER TABLE shadow_saas ADD COLUMN mfasupport VARCHAR(10) DEFAULT NULL AFTER filesharing",
        'filesharing_source'       => "ALTER TABLE shadow_saas ADD COLUMN filesharing_source VARCHAR(10) DEFAULT NULL AFTER filesharing",
        'current_srs_score'        => "ALTER TABLE shadow_saas ADD COLUMN current_srs_score INT DEFAULT NULL AFTER mfasupport",
        'last_srs_score_at'        => "ALTER TABLE shadow_saas ADD COLUMN last_srs_score_at DATETIME DEFAULT NULL AFTER current_srs_score",
        'current_shodan_score'     => "ALTER TABLE shadow_saas ADD COLUMN current_shodan_score INT DEFAULT NULL AFTER last_srs_score_at",
        'last_shodan_score_at'     => "ALTER TABLE shadow_saas ADD COLUMN last_shodan_score_at DATETIME DEFAULT NULL AFTER current_shodan_score",
        'rescore_status'           => "ALTER TABLE shadow_saas ADD COLUMN rescore_status VARCHAR(30) DEFAULT NULL AFTER last_shodan_score_at",
        'rescore_started_at'       => "ALTER TABLE shadow_saas ADD COLUMN rescore_started_at DATETIME DEFAULT NULL AFTER rescore_status",
        'rescore_result'           => "ALTER TABLE shadow_saas ADD COLUMN rescore_result TEXT DEFAULT NULL AFTER rescore_started_at",
        'grip_id'                  => "ALTER TABLE shadow_saas ADD COLUMN grip_id VARCHAR(64) DEFAULT NULL AFTER id, ADD INDEX idx_grip_id (grip_id)",
        'source'                   => "ALTER TABLE shadow_saas ADD COLUMN source VARCHAR(20) DEFAULT 'csv' AFTER grip_id",
    ];
    foreach ($missingCols as $col => $alterSql) {
        try {
            $db->fetchOne("SELECT {$col} FROM shadow_saas LIMIT 1");
        } catch (Exception $e) {
            try { $db->query($alterSql); } catch (Exception $e2) {}
        }
    }
}

// Handle POST requests (write actions require manage privilege; auditors are read-only)
require_once __DIR__ . '/includes/classes/GripService.php';
require_once __DIR__ . '/includes/partials/shadow-saas-helpers.php';
require_once __DIR__ . '/includes/classes/ShadowSaasRequestService.php';
require_once __DIR__ . '/includes/classes/VendorPrivacyService.php';
$gripEnabled = (function_exists('getAppConfig') && getAppConfig('grip_enabled', '0') === '1');
// "Review privacy now" is offered when the AI privacy review is switched on.
$privacyReviewOn = $gripEnabled && getAppConfig('grip_ai_privacy_enabled', '0') === '1';
// With Grip on, Dismissed is labeled Tolerated (its Grip counterpart) so the
// two systems use the same word. The stored status stays 'dismissed'.
$dk = $gripEnabled ? 'tolerate' : 'dismiss';
$dkd = $gripEnabled ? 'tolerated' : 'dismissed';

require __DIR__ . '/includes/pages/shadow-saas/actions.php';

$csrfToken = $security->generateCSRFToken();
require __DIR__ . '/includes/pages/shadow-saas/data.php';

// Handle CSV export (all matching rows, not just current page)
require __DIR__ . '/includes/pages/shadow-saas/export-csv.php';

function buildSortUrl($column, $currentSort, $currentOrder) {
    return Pagination::buildSortUrl($column, $currentSort, $currentOrder);
}
function buildPageUrl($page) {
    return Pagination::buildPageUrl($page);
}
function getSortIndicator($column, $currentSort, $currentOrder) {
    return Pagination::getSortIndicator($column, $currentSort, $currentOrder);
}
?>
<?php require __DIR__ . '/includes/pages/shadow-saas/view/head.php'; ?>
<body>
<?php require __DIR__ . '/includes/pages/shadow-saas/view/top.php'; ?>
<?php require __DIR__ . '/includes/pages/shadow-saas/view/table.php'; ?>
        <!-- Hidden form for per-row actions (outside onboardForm to avoid nested forms) -->
        <form method="POST" id="rowActionForm" style="display: none;">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="action" id="rowAction" value="">
            <input type="hidden" name="dismiss_id" id="rowDismissId" value="">
            <input type="hidden" name="undismiss_id" id="rowUndismissId" value="">
            <input type="hidden" name="deny_id" id="rowDenyId" value="">
            <input type="hidden" name="allow_id" id="rowAllowId" value="">
        </form>

            </main>
        </div>

        <footer class="section footer-modern bg-gray-13">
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
                        <span class="copyright-year"><?php echo date('Y'); ?></span>
                        <span>.&nbsp;</span>
                        <span><?php echo e(t('shadow-saas.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>

<?php require __DIR__ . '/includes/pages/shadow-saas/view/modals.php'; ?>
<?php require __DIR__ . '/includes/pages/shadow-saas/view/scripts.php'; ?>
    <?php include __DIR__ . '/includes/partials/shadow-saas-notes-modal.php'; ?>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
