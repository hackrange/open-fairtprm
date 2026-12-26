<?php
/**
 * PDF Report Generator - The Executive Summary Printer
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This page generates a printer-friendly executive summary of a FAIR analysis
 * result. It renders a nicely formatted HTML page that's designed to look good
 * when you hit Ctrl+P (or Cmd+P for the Mac folks). Not an actual PDF library --
 * we're using the browser's built-in print-to-PDF because why add another
 * dependency when Chrome already does this perfectly?
 *
 * The page can also optionally call an OpenWebUI instance to generate an
 * AI-powered executive summary. Because nothing says "I did thorough analysis"
 * like having an LLM write your summary for you. (Hey, at least we're honest.)
 *
 * Features:
 * - FAIR metrics display (ALE, LEF, loss magnitudes, recommended insurance)
 * - Vendor security profile (score, ISO cert status, scope of work)
 * - AI-generated executive summary via OpenWebUI API
 * - Print-optimized CSS with page breaks in all the right places
 */

require_once 'includes/init.php';

// The standard toolkit -- auth, database, encryption, security
$auth = Auth::getInstance();
$db = Database::getInstance();
$encryption = new Encryption();
$security = Security::getInstance();

// Gotta be logged in to see reports. No freeloaders.
if (!$auth->isAuthenticated()) {
    redirect('login.php');
}

$user = $auth->getUser();

// Which analysis are we looking at? Better be a valid number.
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    redirect('fair_results.php'); // Nice try with that negative ID, buddy
}

// Pull the analysis record from the database
$result = $db->fetchOne(
    "SELECT * FROM tprm_results WHERE id = :id",
    [':id' => $id]
);

// If it doesn't exist or the user doesn't own it (and isn't admin), back to the results list
if (!$result || ($result['user_id'] != $user['id'] && !$auth->isAdmin() && !(canUseFair() && FairAnalysisAccess::mayEdit((int)$result['user_id'], (int)$user['id'])))) {
    header('Location: fair_results.php');
    exit;
}

// Decrypt ALL the fields. Some are stored in plaintext, some are encrypted.
// We build a clean $decryptedResult array so the rest of the page doesn't
// have to worry about which fields are which. It's like laundry -- sort first.
$decryptedResult = [];

// Non-encrypted fields (copy directly -- these were too boring to encrypt)
$decryptedResult['vendor_name'] = $result['vendor_name'] ?? '';
$decryptedResult['vendor_domain'] = $result['vendor_domain'] ?? '';
$decryptedResult['security_score'] = $result['security_score'] ?? '';
$decryptedResult['iso_27001_certified'] = $result['iso_27001_certified'] ?? 0;
$decryptedResult['pii_record_count'] = $result['pii_record_count'];
$decryptedResult['spii_record_count'] = $result['spii_record_count'];
$decryptedResult['sox_record_count'] = $result['sox_record_count'];
$decryptedResult['risk_output'] = $result['risk_output'] ?? '';

// Fields that need decryption (including FAIR output fields)
$fieldsToDecrypt = [
    'msa', 'scope_of_work', 'medium_of_data', 'certifications',
    'compliance', 'security_governance', 'incident_response_plan', 'continuous_monitoring',
    'supply_chain_risk_mgmt', 'security_awareness_training', 'vulnerability_management',
    'patch_management', 'access_controls', 'data_encryption', 'network_security',
    'vulnerability_data', 'configuration_data', 'compliance_data', 'risk_assessment',
    'threat_intelligence', 'vendor_risk_assessment',
    'security_questionnaire', 'compliance_questionnaire', 'data_classification',
    'data_sharing', 'business_impact', 'vendor_performance', 'third_party_vendor_list',
    'third_party_risk_assessment', 'third_party_security_questionnaire',
    'third_party_compliance_questionnaire', 'vendor_cyber_insurance_coverage',
    // FAIR output fields - THESE ARE ENCRYPTED!
    'ale', 'loss_event_frequency', 'loss_magnitude',
    'primary_loss_magnitude', 'secondary_loss_magnitude', 'recommended_liability',
    'cost_of_outage', 'sec_fines', 'compliance_fines', 'total_cost_of_breach',
    'pii_breach_cost', 'spii_breach_cost', 'sox_breach_cost'
];

foreach ($fieldsToDecrypt as $field) {
    if (isset($result[$field]) && !empty($result[$field])) {
        $decrypted = $encryption->decrypt($result[$field]);
        $decryptedResult[$field] = $decrypted !== false ? $decrypted : '';
    } else {
        $decryptedResult[$field] = '';
    }
}

require __DIR__ . '/includes/pages/download-pdf/summary.php';

require __DIR__ . '/includes/pages/download-pdf/actions.php';

// Use existing executive summary from database (or empty if not generated yet)
$executiveSummary = $result['executive_summary'] ?? '';
$csrfToken = $security->getCSRFToken() ?? $security->generateCSRFToken();

// Check if AI/OpenWebUI is actually configured -- no point showing summary buttons
// if there's no LLM to talk to. We check the same config the generator function uses.
$aiConfigured = false;
try {
    $aiRows = $db->fetchAll(
        'SELECT config_key, config_value, is_encrypted FROM app_config WHERE config_key LIKE ?',
        ['openwebui_%']
    );
    $aiConf = [];
    foreach ($aiRows as $row) {
        $key = str_replace('openwebui_', '', $row['config_key']);
        $aiConf[$key] = $row['is_encrypted'] ? $encryption->decrypt($row['config_value']) : $row['config_value'];
    }
    $aiConfigured = !empty($aiConf['enabled']) && $aiConf['enabled'] === '1'
                 && !empty($aiConf['api_url']) && !empty($aiConf['jwt_token']);
} catch (Exception $e) {
    // Config tables might not exist yet -- no AI for you
}

// Get logo from user theme (falls back to app default, then hardcoded default)
$theme = getUserTheme();
$logoUrl = $theme['logo_url'];

$reportStamp = date('F j, Y') . ' ' . t('download-pdf.at_time') . ' ' . date('g:i A');
$isAdmin = $auth->isAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo e(t('download-pdf.page_title')); ?> - <?php echo e($decryptedResult['vendor_name']); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
<?php require __DIR__ . '/includes/partials/fair-page-styles.php'; ?>
<?php require __DIR__ . '/includes/pages/download-pdf/view/styles.php'; ?>
</head>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
        <div class="top-bar no-print">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?>
                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                <?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <?php $currentPage = 'fair'; include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <main class="main-content">
<?php require __DIR__ . '/includes/pages/download-pdf/view/report.php'; ?>
            </main>
        </div>
    </div>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
</body>
</html>
