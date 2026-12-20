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
if (!$result || ($result['user_id'] != $user['id'] && !$auth->isAdmin())) {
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
$decryptedResult['pii_record_count'] = $result['pii_record_count'] ?? 0;
$decryptedResult['spii_record_count'] = $result['spii_record_count'] ?? 0;
$decryptedResult['sox_record_count'] = $result['sox_record_count'] ?? 0;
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
$csrfToken = $security->generateCSRFToken();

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

$reportDate = date('F j, Y');
$reportTime = date('g:i A');

// Risk level color coding
$riskColors = [
    'Very Low' => '#28a745',
    'Low' => '#5cb85c',
    'Medium' => '#ffc107',
    'High' => '#ff9800',
    'Very High' => '#ff5722',
    'Critical' => '#dc3545'
];
$riskColor = $riskColors[$decryptedResult['risk_output']] ?? '#666';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e(t('download-pdf.page_title')); ?> - <?php echo e($decryptedResult['vendor_name']); ?></title>
<?php require __DIR__ . '/includes/pages/download-pdf/view/styles.php'; ?>
</head>
<body>
    <button class="print-button no-print" data-print><?php echo e(t('download-pdf.print_save')); ?></button>

    <a href="fair-analysis.php?id=<?php echo $id; ?>" class="no-print" style="position: fixed; top: 80px; right: 20px; padding: 12px 24px; background: #6c757d; color: white; border: none; border-radius: 6px; font-size: 12pt; font-weight: 600; cursor: pointer; box-shadow: 0 4px 12px rgba(108, 117, 125, 0.3); z-index: 1000; text-decoration: none; display: inline-block;">
        <?php echo e(t('download-pdf.edit_fair_form')); ?>
    </a>

    <?php if ($aiConfigured): ?>
    <form method="POST" style="display: inline;">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <button type="submit" name="generate_summary" class="generate-button no-print" style="top: 140px;">
            <?php echo e(empty($executiveSummary) ? t('download-pdf.generate_summary') : t('download-pdf.regenerate_summary')); ?>
        </button>
    </form>
    <?php endif; ?>

    <?php if (isset($success)): ?>
    <div class="alert-message alert-success no-print">
        ✓ <?php echo e($success); ?>
    </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
    <div class="alert-message alert-error no-print">
        ✗ <?php echo e($error); ?>
    </div>
    <?php endif; ?>

    <div class="container">
        <!-- Report Header -->
        <div class="report-header">
            <div>
                <img src="<?php echo e($logoUrl); ?>" alt="Logo" class="logo" data-hide-on-error>
            </div>
            <div class="report-info">
                <h1><?php echo e(t('download-pdf.report_title')); ?></h1>
                <div class="subtitle"><?php echo e(t('download-pdf.executive_summary')); ?></div>
                <p><?php echo e($reportDate); ?> <?php echo e(t('download-pdf.at_time')); ?> <?php echo e($reportTime); ?></p>
            </div>
        </div>

        <!-- Vendor Title -->
        <div class="vendor-title">
            <h2><?php echo e($decryptedResult['vendor_name']); ?></h2>
            <div class="subtitle">
                <?php echo e(t('download-pdf.tprm_assessment')); ?>
                <?php if ($decryptedResult['vendor_domain']): ?>
                    | <?php echo e($decryptedResult['vendor_domain']); ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- FAIR Risk Analysis Results (TOP SECTION) -->
        <div class="fair-results">
            <div class="fair-grid">
                <?php if (!empty($decryptedResult['ale'])): ?>
                <div class="fair-metric">
                    <div class="label"><?php echo e(t('download-pdf.ale_label')); ?></div>
                    <div class="value">$<?php echo number_format((float)$decryptedResult['ale'], 2); ?></div>
                    <div class="description"><?php echo e(t('download-pdf.ale_desc')); ?></div>
                </div>
                <?php endif; ?>

                <?php if (!empty($decryptedResult['loss_event_frequency'])): ?>
                <div class="fair-metric">
                    <div class="label"><?php echo e(t('download-pdf.lef_label')); ?></div>
                    <div class="value"><?php echo number_format((float)$decryptedResult['loss_event_frequency'], 2); ?></div>
                    <div class="description"><?php echo e(t('download-pdf.lef_desc')); ?></div>
                </div>
                <?php endif; ?>

                <?php if (!empty($decryptedResult['primary_loss_magnitude'])): ?>
                <div class="fair-metric">
                    <div class="label"><?php echo e(t('download-pdf.primary_loss_label')); ?></div>
                    <div class="value">$<?php echo number_format((float)$decryptedResult['primary_loss_magnitude'], 2); ?></div>
                    <div class="description"><?php echo e(t('download-pdf.primary_loss_desc')); ?></div>
                </div>
                <?php endif; ?>

                <?php if (!empty($decryptedResult['secondary_loss_magnitude'])): ?>
                <div class="fair-metric">
                    <div class="label"><?php echo e(t('download-pdf.secondary_loss_label')); ?></div>
                    <div class="value">$<?php echo number_format((float)$decryptedResult['secondary_loss_magnitude'], 2); ?></div>
                    <div class="description"><?php echo e(t('download-pdf.secondary_loss_desc')); ?></div>
                </div>
                <?php endif; ?>

                <?php if (!empty($decryptedResult['recommended_liability'])): ?>
                <div class="fair-metric" style="border-left-color: #28a745;">
                    <div class="label"><?php echo e(t('download-pdf.recommended_coverage_label')); ?></div>
                    <div class="value" style="color: #28a745;">$<?php echo number_format((float)$decryptedResult['recommended_liability'], 2); ?></div>
                    <div class="description"><?php echo e(t('download-pdf.recommended_coverage_desc')); ?></div>
                </div>
                <?php endif; ?>

                <!-- Risk Level Assessment - right side -->
                <div class="risk-level-box">
                    <div class="label"><?php echo e(t('download-pdf.overall_risk')); ?></div>
                    <div class="value"><?php echo e($decryptedResult['risk_output'] ?: t('download-pdf.not_available')); ?></div>
                </div>
            </div>
        </div>

        <!-- Vendor Security Profile (Compact) -->
        <div class="section">
            <div class="section-header"><?php echo e(t('download-pdf.vendor_profile')); ?></div>
            <div class="vendor-profile-compact">
                <?php if (!empty($decryptedResult['security_score'])): ?>
                <div class="field">
                    <div class="field-label"><?php echo e(t('download-pdf.security_score')); ?></div>
                    <div class="field-value">
                        <?php
                        $scoreColors = ['A' => '#28a745', 'B' => '#5cb85c', 'C' => '#ffc107', 'D' => '#ff9800', 'F' => '#dc3545'];
                        $color = $scoreColors[$decryptedResult['security_score']] ?? '#666';
                        ?>
                        <strong style="color: <?php echo $color; ?>; font-size: 11pt;"><?php echo e(t('download-pdf.grade')); ?> <?php echo e($decryptedResult['security_score']); ?></strong>
                    </div>
                </div>
                <?php endif; ?>

                <div class="field">
                    <div class="field-label"><?php echo e(t('download-pdf.iso_certification')); ?></div>
                    <div class="field-value">
                        <?php if ($decryptedResult['iso_27001_certified']): ?>
                            <strong style="color: #28a745; font-size: 10pt;">✓ <?php echo e(t('download-pdf.certified')); ?></strong>
                            <span style="color: #666; font-size: 7pt;"><?php echo e(t('download-pdf.lower_breach_risk')); ?></span>
                        <?php else: ?>
                            <span style="color: #999;"><?php echo e(t('download-pdf.not_certified')); ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($decryptedResult['scope_of_work'])): ?>
                <div class="field">
                    <div class="field-label"><?php echo e(t('download-pdf.scope_of_work')); ?></div>
                    <div class="field-value" style="font-size: 8pt; line-height: 1.3;"><?php echo e(substr($decryptedResult['scope_of_work'], 0, 150)); ?><?php echo strlen($decryptedResult['scope_of_work']) > 150 ? '...' : ''; ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($aiConfigured || !empty($executiveSummary)): ?>
        <!-- AI-Generated Executive Summary -->
        <div class="page-break"></div>
        <div class="executive-summary">
            <h3><?php echo e(t('download-pdf.executive_summary')); ?></h3>
            <?php if (!empty($executiveSummary)): ?>
                <?php echo sanitizeExecutiveSummaryHtml($executiveSummary); ?>
            <?php else: ?>
                <div class="summary-placeholder no-print">
                    <h4>📝 <?php echo e(t('download-pdf.summary_not_generated')); ?></h4>
                    <p><?php echo e(t('download-pdf.summary_not_generated_hint')); ?></p>
                </div>
                <div style="display: none;" class="print-only">
                    <p><em><?php echo e(t('download-pdf.summary_not_generated_print')); ?></em></p>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Report Footer -->
        <div class="report-footer">
            <p><?php echo e(t('download-pdf.generated_on')); ?> <?php echo e($reportDate); ?> <?php echo e(t('download-pdf.at_time')); ?> <?php echo e($reportTime); ?> | <?php echo e(t('download-pdf.confidential_notice')); ?></p>
            <p style="margin-top: 10px; font-size: 8pt;">
                <em><?php echo e(t('download-pdf.methodology_note')); ?></em>
            </p>
        </div>
    </div>

    <script src="app/js/event-handlers.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
    <script nonce="<?php echo cspNonce(); ?>">
        // Add keyboard shortcut for printing
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
        });
    </script>
</body>
</html>
