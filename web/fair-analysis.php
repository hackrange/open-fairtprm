<?php
/**
 * FAIR Analysis Form - The Big Kahuna Questionnaire
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This is the main FAIR (Factor Analysis of Information Risk) assessment form.
 * It's basically a giant questionnaire where you fill in vendor details, data
 * classification info, security control assessments, and the system crunches
 * the numbers to give you an Annualized Loss Expectancy (ALE). It's like doing
 * your taxes, but for cybersecurity risk, and somehow equally painful.
 *
 * This file does a LOT of heavy lifting:
 * - Create new analyses from scratch
 * - Edit existing draft analyses
 * - Pre-populate from vendor onboarding requests (with ?from_onboarding=ID)
 * - Auto-fill fields from completed vendor assessments (ISO 27001, Tier 2)
 * - Map assessment questionnaire responses to FAIR analysis fields
 * - Calculate FAIR metrics on form submission via FairCalculator
 * - Encrypt all sensitive fields before storing in the database
 * - Handle both "Save Draft" and "Submit & Calculate" workflows
 *
 * The pre-population logic alone is like 300 lines because we map data from
 * onboarding requests, SRS scores, ISO certificates, and Tier 2 questionnaire
 * responses into the appropriate FAIR fields. It's a beautiful Rube Goldberg
 * machine of data transformation.
 */

require_once 'includes/init.php';
require_once 'includes/FairCalculator.php';
require_once 'includes/classes/SRSService.php';
requireFairAccess();

// All the usual suspects -- singletons, helpers, and encrypted stuff
$auth = Auth::getInstance();
$db = Database::getInstance();
$security = Security::getInstance();
$encryption = new Encryption();
$user = $auth->getUser();
$theme = getUserTheme();

// Check if the SRS (Security Rating Service via UpGuard) integration is available.
// If it is, we can auto-populate security scores from vendor SRS data. Pretty slick.
$srsService = new SRSService();
$srsAvailable = $srsService->isAvailable();

// Load the admin-configured breach cost defaults from app_config.
// These numbers feed into the FAIR calculator -- they're the cost-per-record
// figures for PII breaches, SPII breaches, and SOX penalties.
// The defaults here are industry averages; admins can tweak them in the admin panel.
$calculationDefaultsRows = $db->fetchAll(
    'SELECT config_key, config_value FROM app_config WHERE config_key IN (?, ?, ?, ?, ?)',
    ['pii_breach_cost_per_record', 'spii_breach_cost_per_record', 'sox_breach_penalty', 'fair_record_scale_threshold', 'fair_record_scale_exponent']
);
$calculationDefaults = [
    'fair_record_scale_threshold' => 10000,
    'fair_record_scale_exponent' => 0.76,
    'pii_breach_cost_per_record' => 160,    // IBM says it's actually higher now, but hey
    'spii_breach_cost_per_record' => 200,   // Sensitive PII costs extra. Of course it does.
    'sox_breach_penalty' => 5000000         // SOX violations: where the real money disappears
];
foreach ($calculationDefaultsRows as $row) {
    $calculationDefaults[$row['config_key']] = floatval($row['config_value']);
}
// Per-record rate hint under the PII/SPII counts; mentions the scaling threshold
// when record costs scale sublinearly (FairCalculator::recordBreachCost).
$recordRateHint = function (float $rate) use ($calculationDefaults): string {
    $k = (int)$calculationDefaults['fair_record_scale_threshold'];
    return ($k > 0 && $calculationDefaults['fair_record_scale_exponent'] < 1.0)
        ? t('fair-analysis.record_rate_scaled', number_format($rate, 2), number_format($k))
        : t('fair-analysis.record_rate_flat', number_format($rate, 2));
};

// Check if AI-assisted FAIR analysis is available (supports OpenWebUI or LibreChat)
$fairAiAvailable = false;
try {
    $fairAiRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'fair_ai_enabled'");
    $fairAiAvailable = (AIPlatformService::getInstance()->isEnabled() && ($fairAiRow['config_value'] ?? '0') === '1');
} catch (Exception $e) {
    // AI features are optional
}

// State variables for the form
$error = '';
$success = '';
$editMode = false;
$analysisId = isset($_GET['id']) ? intval($_GET['id']) : 0;           // Editing an existing analysis?
$onboardingId = isset($_GET['from_onboarding']) ? intval($_GET['from_onboarding']) : 0;  // Pre-populate from onboarding?
$analysis = null;
$onboardingSource = null;

// ============================================================================
// PRE-POPULATE FROM VENDOR ONBOARDING -- When someone creates a FAIR analysis
// from the vendor onboarding page (via ?from_onboarding=ID), we pull in as
// much data as we can to save the analyst from retyping everything. This
// includes vendor name, domain, record counts, SRS scores, ISO certificate
// status, and even questionnaire responses from completed assessments.
// It's basically copy-paste but automated. You're welcome, analysts.
// ============================================================================
require __DIR__ . '/includes/pages/fair-analysis/one-per-vendor.php';
require __DIR__ . '/includes/pages/fair-analysis/data-prefill.php';

require __DIR__ . '/includes/pages/fair-analysis/data-edit.php';

$acl = ACL::getInstance();
require __DIR__ . '/includes/pages/fair-analysis/actions.php';

// Generate CSRF token only for GET requests or after successful POST
// This prevents overwriting the token before validation on POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($success)) {
    $csrfToken = $security->generateCSRFToken();
} else {
    $csrfToken = $security->getCSRFToken() ?? $security->generateCSRFToken();
}
?>
<?php
$acl = ACL::getInstance();
$isAdmin = (Session::getInstance()->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator'));
$isCyberTPRM = hasGroup('cyber_tprm');
$isProcurement = hasGroup(['procurement', 'legal']);
?>
<?php require __DIR__ . '/includes/pages/fair-analysis/view/head.php'; ?>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
        <!-- Top Bar -->
        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?>
                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                <?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

<?php require __DIR__ . '/includes/pages/fair-analysis/view/form.php'; ?>

        <!-- Footer -->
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
                        <span class="copyright-year"><?php echo date('Y'); ?></span><span>.&nbsp;</span>
                        <span>All Rights Reserved</span>
                    </p>
                </div>
            </div>
        </footer>
    </div>

<?php require __DIR__ . '/includes/pages/fair-analysis/view/modals.php'; ?>

    <script src="app/js/core.min.js"></script>
    <script src="app/js/script.js"></script>
<?php require __DIR__ . '/includes/pages/fair-analysis/view/script-form.php'; ?>
<?php require __DIR__ . '/includes/pages/fair-analysis/view/script-ai.php'; ?>
    <script src="app/js/vendor-search.js?v=3.1.0"></script>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
