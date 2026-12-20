<?php
/**
 * Cyber Report - Report Editor
 *
 * Author: Tim Rice - Hack Range
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Editable report with section editing. Admin/cyber_grc users can edit
 * narrative sections with AI assistant support (propose language, rewrite).
 * Generates a professional PDF via dompdf on save.
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();
$security = Security::getInstance();
$db = Database::getInstance();

// ACL
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberGRC = hasGroup('cyber_grc');
$isAuditor = hasGroup('auditor');
$isContributor = hasGroup('grc_contributors');

if (!$isAdmin && !$isCyberGRC && !$isAuditor && !$isContributor) {
    http_response_code(403);
    die(t('grc-assessment-report.access_denied'));
}

require __DIR__ . '/includes/pages/grc-assessment-report/data.php';
$_page = 'grc_assessment_report';
$currentPage = 'grc_assessment_report';
$csrfToken = $security->generateCSRFToken();
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e($orgName); ?> <?php echo e(t('grc-assessment-report.title_suffix')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
<?php require __DIR__ . '/includes/pages/grc-assessment-report/view/styles.php'; ?>
</head>
<body>
<div class="page">
    <div class="top-bar">
        <span style="margin-right:auto;font-size:14px;color:#333;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
        <div class="user-menu">
            <a href="grc-assessment.php?view=<?php echo $assessmentId; ?>"><?php echo e(t('grc-assessment-report.nav_assessment')); ?></a>
            <a href="grc-fairscore.php?id=<?php echo $assessmentId; ?>"><?php echo e(t('grc-assessment-report.nav_dashboard')); ?></a>
            <?php if ($isAdmin): ?><a href="admin.php"><?php echo e(t('chrome.admin')); ?></a><?php endif; ?>
            <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
            <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
        </div>
    </div>
    <div class="main-layout">
        <?php include __DIR__ . '/includes/sidebar_nav.php'; ?>
        <main class="main-content">

            <div class="report-header">
                <div>
                    <h1 id="reportTitle"><?php echo e($orgName); ?> <?php echo e(t('grc-assessment-report.cyber_report')); ?></h1>
                    <div class="report-meta">
                        <?php echo e($assessment['assessment_ref']); ?> &mdash; <?php echo e($assessment['title']); ?>
                        &bull; <?php echo e(ucfirst(str_replace('_', ' ', $assessment['status']))); ?>
                    </div>
                </div>
                <div class="report-actions">
                    <?php if ($canEdit): ?>
                    <button class="btn btn-success" id="btnSavePdf" data-action="save-pdf"><?php echo e(t('grc-assessment-report.save_generate_pdf')); ?></button>
                    <?php endif; ?>
                    <?php if ($hasReport): ?>
                    <a href="api/grc-assessment-report.php?action=download&id=<?php echo $assessmentId; ?>" class="btn btn-primary"><?php echo e(t('grc-assessment-report.download_pdf')); ?></a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Company Name -->
            <div class="section-card" style="margin-bottom:20px;">
                <div style="display:flex;align-items:center;gap:14px;padding:14px 20px;">
                    <label for="companyName" style="font-size:13px;font-weight:600;color:#1e3a5f;white-space:nowrap;"><?php echo e(t('grc-assessment-report.company_name')); ?></label>
                    <input type="text" id="companyName" value="<?php echo e($orgName); ?>" <?php echo $canEdit ? '' : 'readonly'; ?>
                        style="flex:1;padding:8px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:14px;font-family:inherit;<?php echo $canEdit ? '' : 'background:#f9fafb;color:#6b7280;cursor:not-allowed;'; ?>"
                        placeholder="<?php echo e(t('grc-assessment-report.company_name_placeholder')); ?>" />
                    <span style="font-size:11px;color:#6b7280;"><?php echo e(t('grc-assessment-report.used_on_cover')); ?></span>
                </div>
            </div>

            <div id="statusMsg" style="display:none;" class="status-msg"></div>

            <!-- Overview Stats (read-only) -->
            <div class="stat-row">
                <div class="stat-card">
                    <div class="stat-label"><?php echo e(t('grc-assessment-report.csf_maturity')); ?></div>
                    <div class="stat-value" style="color:<?php echo rptScoreColor((float)$overallScore); ?>;"><?php echo $overallScore; ?></div>
                    <div class="stat-label"><?php echo rptScoreTier((float)$overallScore); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label"><?php echo e(t('grc-assessment-report.compliance')); ?></div>
                    <div class="stat-value" style="color:#3b82f6;"><?php echo $compliancePct; ?>%</div>
                    <div class="stat-label"><?php echo e(t('grc-assessment-report.overall_rate')); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label"><?php echo e(t('grc-assessment-report.questions')); ?></div>
                    <div class="stat-value" style="color:#374151;"><?php echo $answered; ?>/<?php echo $totalQuestions; ?></div>
                    <div class="stat-label"><?php echo e(t('grc-assessment-report.answered')); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label"><?php echo e(t('grc-assessment-report.gaps')); ?></div>
                    <div class="stat-value" style="color:<?php echo $gapCount > 0 ? '#dc3545' : '#059669'; ?>;"><?php echo $gapCount; ?></div>
                    <div class="stat-label"><?php echo e(t('grc-assessment-report.non_conformities')); ?></div>
                </div>
            </div>

            <!-- Section 1: Executive Summary (Editable) -->
            <div class="section-card">
                <div class="section-header" data-toggle-section="exec-summary">
                    <h3><?php echo e(t('grc-assessment-report.sec_exec_summary')); ?></h3>
                    <span class="section-type type-editable"><?php echo e(t('grc-assessment-report.editable')); ?></span>
                </div>
                <div class="section-body open" id="sec-exec-summary">
                    <textarea class="section-textarea" id="section-executive_summary" <?php echo $canEdit ? '' : 'readonly'; ?>><?php echo e($defaultExecSummary); ?></textarea>
                    <?php if ($canEdit): ?>
                    <div class="section-toolbar">
                        <button class="btn-assist" data-action="assist-propose" data-section="executive_summary"><?php echo e(t('grc-assessment-report.propose_language')); ?></button>
                        <button class="btn-assist" data-action="assist-rewrite" data-section="executive_summary"><?php echo e(t('grc-assessment-report.rewrite')); ?></button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Section 2: Scope (Editable) -->
            <div class="section-card">
                <div class="section-header" data-toggle-section="scope">
                    <h3><?php echo e(t('grc-assessment-report.sec_scope')); ?></h3>
                    <span class="section-type type-editable"><?php echo e(t('grc-assessment-report.editable')); ?></span>
                </div>
                <div class="section-body" id="sec-scope">
                    <textarea class="section-textarea" id="section-scope" <?php echo $canEdit ? '' : 'readonly'; ?>><?php echo e($defaultScope); ?></textarea>
                    <?php if ($canEdit): ?>
                    <div class="section-toolbar">
                        <button class="btn-assist" data-action="assist-propose" data-section="scope"><?php echo e(t('grc-assessment-report.propose_language')); ?></button>
                        <button class="btn-assist" data-action="assist-rewrite" data-section="scope"><?php echo e(t('grc-assessment-report.rewrite')); ?></button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Section 3: Methodology (Editable) -->
            <div class="section-card">
                <div class="section-header" data-toggle-section="methodology">
                    <h3><?php echo e(t('grc-assessment-report.sec_methodology')); ?></h3>
                    <span class="section-type type-editable"><?php echo e(t('grc-assessment-report.editable')); ?></span>
                </div>
                <div class="section-body" id="sec-methodology">
                    <textarea class="section-textarea" id="section-methodology" <?php echo $canEdit ? '' : 'readonly'; ?>><?php echo e($defaultMethodology); ?></textarea>
                    <?php if ($canEdit): ?>
                    <div class="section-toolbar">
                        <button class="btn-assist" data-action="assist-propose" data-section="methodology"><?php echo e(t('grc-assessment-report.propose_language')); ?></button>
                        <button class="btn-assist" data-action="assist-rewrite" data-section="methodology"><?php echo e(t('grc-assessment-report.rewrite')); ?></button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Section 4: Security Domain Scores (Data) -->
            <div class="section-card">
                <div class="section-header" data-toggle-section="domains">
                    <h3><?php echo e(t('grc-assessment-report.sec_domain_scores')); ?></h3>
                    <span class="section-type type-data"><?php echo e(t('grc-assessment-report.data_auto')); ?></span>
                </div>
                <div class="section-body" id="sec-domains">
                    <?php if (!empty($domainScores)): ?>
                    <table class="data-table">
                        <thead><tr><th><?php echo e(t('grc-assessment-report.col_code')); ?></th><th><?php echo e(t('grc-assessment-report.col_domain')); ?></th><th><?php echo e(t('grc-assessment-report.col_score')); ?></th><th><?php echo e(t('grc-assessment-report.col_tier')); ?></th><th style="width:120px;"><?php echo e(t('grc-assessment-report.col_bar')); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($domainScores as $d):
                            $ds = (float)($d['average_score'] ?? $d['avg_score'] ?? $d['score'] ?? 0);
                            $barW = max(1, ($ds / 4) * 100);
                        ?>
                        <tr>
                            <td><strong><?php echo e($d['domain_code'] ?? ''); ?></strong></td>
                            <td><?php echo e($d['domain_name'] ?? ''); ?></td>
                            <td><span class="score-badge" style="background:<?php echo rptScoreColor($ds); ?>;"><?php echo number_format($ds, 1); ?></span></td>
                            <td><?php echo rptScoreTier($ds); ?></td>
                            <td><div class="bar-outer"><div class="bar-inner" style="width:<?php echo $barW; ?>%;background:<?php echo rptScoreColor($ds); ?>;"></div></div></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <p style="color:#6b7280;font-size:13px;"><?php echo e(t('grc-assessment-report.no_domain_scores')); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Section 5: Framework Compliance (Data) -->
            <div class="section-card">
                <div class="section-header" data-toggle-section="frameworks">
                    <h3><?php echo e(t('grc-assessment-report.sec_framework_compliance')); ?></h3>
                    <span class="section-type type-data"><?php echo e(t('grc-assessment-report.data_auto')); ?></span>
                </div>
                <div class="section-body" id="sec-frameworks">
                    <?php if (!empty($frameworkCompliance)): ?>
                    <table class="data-table">
                        <thead><tr><th><?php echo e(t('grc-assessment-report.col_framework')); ?></th><th><?php echo e(t('grc-assessment-report.col_requirements')); ?></th><th><?php echo e(t('grc-assessment-report.col_conforming')); ?></th><th><?php echo e(t('grc-assessment-report.col_compliance')); ?></th><th style="width:120px;"><?php echo e(t('grc-assessment-report.col_bar')); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($frameworkCompliance as $fw):
                            $fwPct = (int)($fw['compliance_pct'] ?? 0);
                            $barColor = $fwPct >= 80 ? '#059669' : ($fwPct >= 50 ? '#f59e0b' : '#dc3545');
                        ?>
                        <tr>
                            <td><strong><?php echo e($fw['framework_code'] ?? $fw['code'] ?? ''); ?></strong></td>
                            <td style="text-align:center;"><?php echo (int)($fw['total_requirements'] ?? $fw['total'] ?? 0); ?></td>
                            <td style="text-align:center;"><?php echo (int)($fw['conforming'] ?? 0); ?></td>
                            <td style="text-align:center;"><strong><?php echo $fwPct; ?>%</strong></td>
                            <td><div class="bar-outer"><div class="bar-inner" style="width:<?php echo max(1, $fwPct); ?>%;background:<?php echo $barColor; ?>;"></div></div></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <p style="color:#6b7280;font-size:13px;"><?php echo e(t('grc-assessment-report.no_framework_data')); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Section 6: Gap Analysis (Data) -->
            <div class="section-card">
                <div class="section-header" data-toggle-section="gaps">
                    <h3><?php echo e(t('grc-assessment-report.sec_gap_analysis', $gapCount)); ?></h3>
                    <span class="section-type type-data"><?php echo e(t('grc-assessment-report.data_auto')); ?></span>
                </div>
                <div class="section-body" id="sec-gaps">
                    <?php if (!empty($gaps)): ?>
                    <table class="data-table">
                        <thead><tr><th><?php echo e(t('grc-assessment-report.col_ref')); ?></th><th><?php echo e(t('grc-assessment-report.col_question')); ?></th><th><?php echo e(t('grc-assessment-report.col_status')); ?></th><th><?php echo e(t('grc-assessment-report.col_score')); ?></th><th><?php echo e(t('grc-assessment-report.col_affected_frameworks')); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($gaps as $g):
                            $gStatus = $g['conformity_status'] ?? 'partial';
                            $gColor = $gStatus === 'non_conforming' ? '#dc3545' : '#f59e0b';
                            $afw = $g['affected_frameworks'] ?? $g['frameworks'] ?? '';
                            if (is_array($afw)) $afw = implode(', ', $afw);
                        ?>
                        <tr style="background:<?php echo $gStatus === 'non_conforming' ? '#fef2f2' : '#fffbeb'; ?>;">
                            <td><strong><?php echo e($g['question_ref'] ?? ''); ?></strong></td>
                            <td style="font-size:11px;"><?php echo e($g['question_text'] ?? ''); ?></td>
                            <td><span class="score-badge" style="background:<?php echo $gColor; ?>;"><?php echo e(ucfirst(str_replace('_', ' ', $gStatus))); ?></span></td>
                            <td style="text-align:center;"><?php echo e($g['maturity_rating'] ?? '—'); ?></td>
                            <td style="font-size:10px;"><?php echo e($afw); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <p style="color:#059669;"><strong><?php echo e(t('grc-assessment-report.no_gaps_title')); ?></strong> <?php echo e(t('grc-assessment-report.no_gaps_desc')); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Section 7: Recommendations (Editable) -->
            <div class="section-card">
                <div class="section-header" data-toggle-section="recommendations">
                    <h3><?php echo e(t('grc-assessment-report.sec_recommendations')); ?></h3>
                    <span class="section-type type-editable"><?php echo e(t('grc-assessment-report.editable')); ?></span>
                </div>
                <div class="section-body" id="sec-recommendations">
                    <textarea class="section-textarea" id="section-recommendations" <?php echo $canEdit ? '' : 'readonly'; ?>><?php echo e($defaultRecommendations); ?></textarea>
                    <?php if ($canEdit): ?>
                    <div class="section-toolbar">
                        <button class="btn-assist" data-action="assist-propose" data-section="recommendations"><?php echo e(t('grc-assessment-report.propose_language')); ?></button>
                        <button class="btn-assist" data-action="assist-rewrite" data-section="recommendations"><?php echo e(t('grc-assessment-report.rewrite')); ?></button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Section 8: Conclusion (Editable) -->
            <div class="section-card">
                <div class="section-header" data-toggle-section="conclusion">
                    <h3><?php echo e(t('grc-assessment-report.sec_conclusion')); ?></h3>
                    <span class="section-type type-editable"><?php echo e(t('grc-assessment-report.editable')); ?></span>
                </div>
                <div class="section-body" id="sec-conclusion">
                    <textarea class="section-textarea" id="section-conclusion" <?php echo $canEdit ? '' : 'readonly'; ?>><?php echo e($defaultConclusion); ?></textarea>
                    <?php if ($canEdit): ?>
                    <div class="section-toolbar">
                        <button class="btn-assist" data-action="assist-propose" data-section="conclusion"><?php echo e(t('grc-assessment-report.propose_language')); ?></button>
                        <button class="btn-assist" data-action="assist-rewrite" data-section="conclusion"><?php echo e(t('grc-assessment-report.rewrite')); ?></button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

<?php require __DIR__ . '/includes/pages/grc-assessment-report/view/script.php'; ?>

<?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
        </main>
    </div>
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
                    <span class="copyright-year"><?php echo date('Y'); ?></span>
                    <span>.&nbsp;</span>
                    <span><?php echo e(t('grc-assessment-report.all_rights_reserved')); ?></span>
                </p>
            </div>
        </div>
    </footer>
</div>
</body>
</html>
