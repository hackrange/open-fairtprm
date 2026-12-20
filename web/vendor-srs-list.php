<?php
/**
 * SRS Vendor List - The Big Board of Vendor Security Scores
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Think of this as the "report card day" page for all your third-party vendors.
 * It pulls every vendor that has a domain on file, checks their UpGuard security
 * scores, slaps a letter grade on them (A through F, just like school), and lays
 * it all out in a sortable, filterable, paginated table. You can rescore vendors
 * on the fly, export the whole mess to CSV, or drill into individual details.
 * Basically the TPRM team's daily driver -- if this page is down, someone's
 * having a very bad Monday.
 */

// Boot up the app framework and make sure the user is actually logged in
// (no freeloaders allowed past this point)
require_once 'includes/init.php';
requireAuth();

// Grab all the singletons we'll need -- the usual suspects
$auth = Auth::getInstance();
$db = Database::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();

// Bouncer check: only cyber_tprm folks, admins, and auditors get past the velvet rope
$isAdmin = $acl->hasGroup('administrator');
$isCyberTPRM = $acl->hasGroup('cyber_tprm');
$isAuditor = $acl->hasGroup('auditor');

if (!$isAdmin && !$isCyberTPRM && !$isAuditor) {
    http_response_code(403);
    die(e(t('vendor-srs-list.access_denied')));
}

// Fire up the SRS (Security Rating Service) -- our connection to the UpGuard API
// If the API key isn't configured, we'll still render the page but with a warning banner
require_once __DIR__ . '/includes/classes/SRSService.php';
require_once __DIR__ . '/includes/classes/ShodanService.php';
$srsService = new SRSService();
$shodanService = new ShodanService();
$srsAvailable = $srsService->isAvailable();
$shodanAvailable = $shodanService->isAvailable();

// Check if cron-based rescoring is enabled
$_cronRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'upguard_use_cron'");
$upguardUseCron = ($_cronRow && $_cronRow['config_value'] === '1');
$_cronRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'shodan_use_cron'");
$shodanUseCron = ($_cronRow && $_cronRow['config_value'] === '1');

// Check if Shodan DB columns exist (migration may not have been applied yet)
$shodanColumnsExist = false;
try {
    $colCheck = $db->fetchOne(
        "SELECT 1 AS ok FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendor_onboarding_requests' AND COLUMN_NAME = 'current_shodan_score'"
    );
    $shodanColumnsExist = !empty($colCheck);
} catch (Exception $e) {
    $shodanColumnsExist = false;
}

// Check if enhanced Shodan columns exist (traffic_light in vendor_shodan_scores)
$shodanEnhancedExist = false;
try {
    $enhCheck = $db->fetchOne(
        "SELECT 1 AS ok FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vendor_shodan_scores' AND COLUMN_NAME = 'traffic_light'"
    );
    $shodanEnhancedExist = !empty($enhCheck);
} catch (Exception $e) {
    $shodanEnhancedExist = false;
}

$error = '';
$success = '';

require __DIR__ . '/includes/pages/vendor-srs-list/actions.php';

// Generate a fresh CSRF token so our forms aren't vulnerable to cross-site shenanigans
$csrfToken = $security->generateCSRFToken();

// Pull in the scoring config -- this tells us what score ranges map to A/B/C/D/F
// and how often each tier needs rescoring (because Tier 1 vendors get a lot more love)
$scoringConfig = $srsService->getScoringConfig();
$upguardDisplayMode = $scoringConfig['display_mode'] ?? 'raw';
$upguardMaxScore = (int)($scoringConfig['max_score'] ?? 950);
$upguardName = $scoringConfig['display_name'] ?? 'UpGuard';
$shodanName = $shodanService->getScoringConfig()['display_name'] ?? 'Shodan';

function displayUpguardScore(int $rawScore, string $mode, int $maxScore): string
{
    if ($mode === 'percentage') {
        $pct = $maxScore > 0 ? (int)floor(($rawScore / $maxScore) * 100) : 0;
        return $pct . '%';
    }
    return (string)$rawScore;
}

// Calculate a grade for the normalized average score (0-100 percentage scale).
// Uses Shodan config thresholds since they're already percentage-based,
// with sensible defaults if Shodan isn't configured.
function calculateAvgGrade(?int $avgScore, array $shodanConfig): ?string
{
    if ($avgScore === null) return null;
    $aMin = (int)($shodanConfig['grade_a_min'] ?? 90);
    $bMin = (int)($shodanConfig['grade_b_min'] ?? 75);
    $cMin = (int)($shodanConfig['grade_c_min'] ?? 60);
    $dMin = (int)($shodanConfig['grade_d_min'] ?? 40);
    if ($avgScore >= $aMin) return 'A';
    if ($avgScore >= $bMin) return 'B';
    if ($avgScore >= $cMin) return 'C';
    if ($avgScore >= $dMin) return 'D';
    return 'F';
}

// Grab Shodan scoring config for use in average grade calculation
require __DIR__ . '/includes/pages/vendor-srs-list/data.php';

require __DIR__ . '/includes/pages/vendor-srs-list/data-extras.php';

// Helper functions delegate to Pagination class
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
<?php require __DIR__ . '/includes/pages/vendor-srs-list/view/head.php'; ?>
<body>
    <div class="page">
<?php require __DIR__ . '/includes/pages/vendor-srs-list/view/top.php'; ?>
<?php require __DIR__ . '/includes/pages/vendor-srs-list/view/table.php'; ?>
        </div>

<?php require __DIR__ . '/includes/pages/vendor-srs-list/view/modals.php'; ?>

            </main>
        </div>

        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme['footer_logo_url'])): ?>
                            <a class="brand" href="index.php">
                                <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="<?php echo e(t('vendor-srs-list.footer_logo_alt')); ?>" style="max-height: 45px;">
                            </a>
                        <?php endif; ?>
                        <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                    </div>
                    <p class="rights" style="margin: 0;">
                        <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                        <span class="copyright-year"><?php echo date('Y'); ?></span>
                        <span>.&nbsp;</span>
                        <span><?php echo e(t('vendor-srs-list.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>

    <script src="app/js/vendor-search.js?v=2.5.5b"></script>
<?php require __DIR__ . '/includes/pages/vendor-srs-list/view/scripts.php'; ?>
<?php require __DIR__ . '/includes/pages/vendor-srs-list/view/scripts-add-case.php'; ?>
<?php require __DIR__ . '/includes/pages/vendor-srs-list/view/scripts-ai-risk.php'; ?>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
<?php include __DIR__ . '/includes/csp_behaviors.php'; ?>
</body>
</html>
