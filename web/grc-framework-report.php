<?php
/**
 * GRC Framework Compliance Report
 *
 * Author: Tim Rice - Hack Range
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Generates an auditor-friendly compliance report for a specific framework
 * within the context of a selected assessment. Shows assessment header info,
 * all framework requirements with mapped questions, responses, evidence,
 * notes, and validation status. Includes print-friendly layout.
 *
 * URL: grc-framework-report.php?framework_id=X&assessment_id=Y
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();
$db = Database::getInstance();

// GRC access check
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberGRC = hasGroup('cyber_grc');
$isAuditor = hasGroup('auditor');

if (!$isAdmin && !$isCyberGRC && !$isAuditor) {
    http_response_code(403);
    die(t('grc-framework-report.access_denied'));
}

require __DIR__ . '/includes/pages/grc-framework-report/data.php';
$currentPage = 'grc_frameworks';
$csrfToken = $security->getCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($framework['code']); ?> <?php echo e(t('grc-framework-report.compliance_report')); ?> - <?php echo e($assessment['title']); ?></title>
    <link href="app/fonts/roboto/roboto.css" rel="stylesheet">
    <?php
    $navFill = $theme['nav_fill_color'] ?? '#1a1a2e';
    $navFont = $theme['nav_font_color'] ?? '#ffffff';
    $btnColor = $theme['button_color'] ?? '#ff6543';
    $headerColor = $theme['header_color'] ?? '#35a0a3';
    $footerColor = $theme['footer_color'] ?? '#1a365d';
    $sidebarWidth = $theme['sidebar_width'] ?? '260px';
    ?>
<?php require __DIR__ . '/includes/pages/grc-framework-report/view/styles.php'; ?>
</head>
<body>
<div class="page">
    <div class="top-bar">
        <span style="margin-right:auto;font-size:14px;color:#333;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
        <div class="user-menu">
            <?php if ($isAdmin): ?><a href="admin.php"><?php echo e(t('chrome.admin')); ?></a><?php endif; ?>
            <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
            <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
        </div>
    </div>

    <div class="main-layout">
        <?php include __DIR__ . '/includes/sidebar_nav.php'; ?>

        <main class="main-content">
            <a href="grc-frameworks.php?framework_id=<?php echo $frameworkId; ?>" class="back-link">&larr; <?php echo e(t('grc-framework-report.back_to', $framework['code'])); ?></a>

            <div class="print-bar">
                <button class="btn btn-primary" id="printReportBtn"><?php echo e(t('grc-framework-report.print_report')); ?></button>
                <a href="grc-frameworks.php?framework_id=<?php echo $frameworkId; ?>" class="btn btn-outline"><?php echo e(t('grc-framework-report.back_to_framework')); ?></a>
            </div>

            <!-- Assessment Header -->
            <div class="report-header">
                <div class="report-title"><?php echo e($framework['name']); ?> <?php echo e($framework['version'] ?? ''); ?> &mdash; <?php echo e(t('grc-framework-report.compliance_report')); ?></div>
                <div class="report-subtitle"><?php echo e(t('grc-framework-report.assessment_prefix')); ?> <?php echo e($assessment['assessment_ref'] ?? ''); ?> &mdash; <?php echo e($assessment['title']); ?></div>

                <div class="header-grid">
                    <div class="header-field">
                        <div class="label"><?php echo e(t('grc-framework-report.assessment_type')); ?></div>
                        <div class="value"><?php echo e($typeLabels[$assessment['assessment_type']] ?? ucfirst($assessment['assessment_type'] ?? '')); ?></div>
                    </div>
                    <div class="header-field">
                        <div class="label"><?php echo e(t('grc-framework-report.status')); ?></div>
                        <div class="value">
                            <?php
                            $as = $assessmentStatusLabels[$assessment['status']] ?? [t('grc-framework-report.astatus_unknown'), '#6b7280'];
                            ?>
                            <span class="status-badge" style="background: <?php echo $as[1]; ?>20; color: <?php echo $as[1]; ?>;"><?php echo e($as[0]); ?></span>
                        </div>
                    </div>
                    <div class="header-field">
                        <div class="label"><?php echo e(t('grc-framework-report.scope')); ?></div>
                        <div class="value"><?php echo e($scopeName ?: t('grc-framework-report.not_assigned')); ?></div>
                    </div>
                    <div class="header-field">
                        <div class="label"><?php echo e(t('grc-framework-report.lead_auditor')); ?></div>
                        <div class="value"><?php echo e($assessment['lead_auditor_name'] ?? t('grc-framework-report.unassigned')); ?></div>
                    </div>
                    <div class="header-field">
                        <div class="label"><?php echo e(t('grc-framework-report.planned_start')); ?></div>
                        <div class="value"><?php echo !empty($assessment['planned_start']) ? date('M j, Y', strtotime($assessment['planned_start'])) : '&mdash;'; ?></div>
                    </div>
                    <div class="header-field">
                        <div class="label"><?php echo e(t('grc-framework-report.planned_end')); ?></div>
                        <div class="value"><?php echo !empty($assessment['planned_end']) ? date('M j, Y', strtotime($assessment['planned_end'])) : '&mdash;'; ?></div>
                    </div>
                    <div class="header-field">
                        <div class="label"><?php echo e(t('grc-framework-report.framework_compliance')); ?></div>
                        <div class="value" style="color: <?php echo $compliancePct >= 80 ? '#059669' : ($compliancePct >= 50 ? '#d97706' : '#dc2626'); ?>; font-size: 20px; font-weight: 700;"><?php echo $compliancePct; ?>%</div>
                        <div class="coverage-base"><?php echo e(t('grc-framework-report.coverage_base', $conformingReqs, $partialReqs, $applicableReqs, $unmappedReqs)); ?></div>
                    </div>
                    <div class="header-field">
                        <div class="label"><?php echo e(t('grc-framework-report.report_generated')); ?></div>
                        <div class="value"><?php echo date('M j, Y g:i A'); ?></div>
                    </div>
                </div>

                <p class="coverage-base"><?php echo e(t('grc-framework-report.coverage_note')); ?></p>

                <?php if (!empty($assessment['scope'])): ?>
                <div class="scope-notes">
                    <div class="label"><?php echo e(t('grc-framework-report.scope_notes')); ?></div>
                    <div class="value"><?php echo e($assessment['scope']); ?></div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Summary Stats -->
            <div class="stats-bar" id="statsBar">
                <div class="stat-card" data-filter="all">
                    <div class="stat-value"><?php echo $totalReqs; ?></div>
                    <div class="stat-label"><?php echo e(t('grc-framework-report.total_requirements')); ?></div>
                </div>
                <div class="stat-card" data-filter="conforming">
                    <div class="stat-value" style="color:#059669;"><?php echo $conformingReqs; ?></div>
                    <div class="stat-label"><?php echo e(t('grc-framework-report.conforming')); ?></div>
                </div>
                <div class="stat-card" data-filter="partial">
                    <div class="stat-value" style="color:#d97706;"><?php echo $partialReqs; ?></div>
                    <div class="stat-label"><?php echo e(t('grc-framework-report.partial')); ?></div>
                </div>
                <div class="stat-card" data-filter="non_conforming">
                    <div class="stat-value" style="color:#dc2626;"><?php echo $nonConformingReqs; ?></div>
                    <div class="stat-label"><?php echo e(t('grc-framework-report.non_conforming')); ?></div>
                </div>
                <div class="stat-card" data-filter="not_assessed">
                    <div class="stat-value" style="color:#9ca3af;"><?php echo $notAssessedReqs; ?></div>
                    <div class="stat-label"><?php echo e(t('grc-framework-report.not_assessed')); ?></div>
                </div>
                <div class="stat-card" data-filter="not_applicable">
                    <div class="stat-value" style="color:#6b7280;"><?php echo $naReqs; ?></div>
                    <div class="stat-label"><?php echo e(t('grc-framework-report.na')); ?></div>
                </div>
            </div>

            <!-- Risk Heatmap -->
            <?php if ($heatmapTotal > 0): ?>
            <div class="heatmap-wrapper">
                <h3><?php echo e(t('grc-framework-report.risk_heatmap')); ?></h3>
                <div style="text-align:center;font-size:11px;color:#6b7280;margin-bottom:4px;"><?php echo e(t('grc-framework-report.impact')); ?> &rarr;</div>
                <div class="heatmap">
                    <?php
                    function getHeatColor($l, $i) {
                        $s = $l * $i;
                        if ($s >= 20) return 'hc-darkred';
                        if ($s >= 12) return 'hc-red';
                        if ($s >= 6) return 'hc-orange';
                        if ($s >= 3) return 'hc-yellow';
                        return 'hc-green';
                    }
                    for ($hl = 5; $hl >= 1; $hl--):
                    ?>
                    <div class="heatmap-label"><?php echo $hl; ?></div>
                    <?php for ($hi = 1; $hi <= 5; $hi++): ?>
                    <div class="heatmap-cell <?php echo getHeatColor($hl, $hi); ?>"><?php echo $heatmapData[$hl][$hi] > 0 ? $heatmapData[$hl][$hi] : ''; ?></div>
                    <?php endfor; ?>
                    <?php endfor; ?>
                    <div class="heatmap-label"></div>
                    <?php for ($hi = 1; $hi <= 5; $hi++): ?>
                    <div class="heatmap-label"><?php echo $hi; ?></div>
                    <?php endfor; ?>
                </div>
                <div style="text-align:left;font-size:11px;color:#6b7280;margin-top:4px;"><?php echo e(t('grc-framework-report.likelihood')); ?> &uarr;</div>
            </div>
            <?php endif; ?>

            <!-- Requirements Detail -->
            <?php foreach ($requirements as $req): ?>
            <?php
            // Determine overall status for this requirement
            $bestStatus = 'not_assessed';
            $statusRank = ['conforming' => 4, 'partial' => 3, 'non_conforming' => 2, 'not_applicable' => 1, 'not_assessed' => 0];
            foreach ($req['questions'] as $q) {
                $s = $q['conformity_status'] ?? 'not_assessed';
                if (($statusRank[$s] ?? 0) > ($statusRank[$bestStatus] ?? 0)) {
                    $bestStatus = $s;
                }
            }
            if (empty($req['questions'])) $bestStatus = 'not_assessed';
            $sl = $statusLabels[$bestStatus];
            ?>
            <div class="req-card" data-req-status="<?php echo $bestStatus; ?>">
                <div class="req-header">
                    <span class="req-ref"><?php echo e($req['requirement_ref']); ?></span>
                    <span class="req-title"><?php echo e($req['req_title']); ?></span>
                    <span class="req-status">
                        <span class="status-badge" style="background:<?php echo $sl[2]; ?>;color:<?php echo $sl[1]; ?>;"><?php echo $sl[0]; ?></span>
                    </span>
                </div>

                <?php if (!empty($req['req_description'])): ?>
                <div class="req-desc"><?php echo e($req['req_description']); ?></div>
                <?php endif; ?>

                <?php if (empty($req['questions'])): ?>
                <div class="no-questions"><?php echo e(t('grc-framework-report.no_questions_mapped')); ?></div>
                <?php else: ?>
                    <?php foreach ($req['questions'] as $q): ?>
                    <div class="question-block">
                        <div class="q-header">
                            <span class="q-ref"><?php echo e($q['question_ref']); ?></span>
                            <span class="q-text"><?php echo e($q['question_text']); ?></span>
                        </div>

                        <div class="q-details">
                            <div class="q-detail">
                                <div class="label"><?php echo e(t('grc-framework-report.maturity_rating')); ?></div>
                                <div class="value">
                                    <?php if ($q['maturity_rating']):
                                          $mc_fr = getMaturityConfig(); ?>
                                        <strong><?php echo (int)$q['maturity_rating']; ?> / <?php echo $mc_fr['level_count']; ?></strong>
                                        <div class="maturity-bar">
                                            <?php for ($i = 1; $i <= $mc_fr['level_count']; $i++): ?>
                                            <span class="<?php echo $i <= $q['maturity_rating'] ? 'filled' . ($q['maturity_rating'] <= 1 ? ' low' : ($q['maturity_rating'] <= 2 ? ' mid' : '')) : ''; ?>"></span>
                                            <?php endfor; ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color:#9ca3af;"><?php echo e(t('grc-framework-report.not_rated')); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="q-detail">
                                <div class="label"><?php echo e(t('grc-framework-report.conformity_status')); ?></div>
                                <div class="value">
                                    <?php $csl = $statusLabels[$q['conformity_status'] ?? 'not_assessed']; ?>
                                    <span class="status-badge" style="background:<?php echo $csl[2]; ?>;color:<?php echo $csl[1]; ?>;"><?php echo $csl[0]; ?></span>
                                </div>
                            </div>
                            <div class="q-detail">
                                <div class="label"><?php echo e(t('grc-framework-report.validation')); ?></div>
                                <div class="value">
                                    <?php $vl = $validationLabels[$q['validation_status'] ?? 'pending']; ?>
                                    <span class="validation-badge" style="background:<?php echo $vl[2]; ?>;color:<?php echo $vl[1]; ?>;"><?php echo $vl[0]; ?></span>
                                    <?php if (!empty($q['validator_name'])): ?>
                                        <span style="font-size:11px;color:#6b7280;"><?php echo e(t('grc-framework-report.by', $q['validator_name'])); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="q-detail">
                                <div class="label"><?php echo e(t('grc-framework-report.assessed_by')); ?></div>
                                <div class="value"><?php echo !empty($q['assessor_name']) ? e($q['assessor_name']) : '&mdash;'; ?>
                                    <?php if ($q['assessed_at']): ?>
                                        <span style="font-size:11px;color:#6b7280;"><?php echo date('M j, Y', strtotime($q['assessed_at'])); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="q-detail">
                                <div class="label"><?php echo e(t('grc-framework-report.mapping_strength')); ?></div>
                                <div class="value"><?php echo ucfirst($q['mapping_strength'] ?? 'unknown'); ?></div>
                            </div>
                        </div>

                        <?php if (!empty($q['notes'])): ?>
                        <div class="q-notes-label"><?php echo e(t('grc-framework-report.assessor_notes')); ?></div>
                        <div class="q-notes"><?php echo e($q['notes']); ?></div>
                        <?php endif; ?>

                        <?php if (!empty($q['validation_notes'])): ?>
                        <div class="q-notes-label"><?php echo e(t('grc-framework-report.validation_notes')); ?></div>
                        <div class="q-notes"><?php echo e($q['validation_notes']); ?></div>
                        <?php endif; ?>

                        <?php if (!empty($q['evidence'])): ?>
                        <div class="q-notes-label"><?php echo e(t('grc-framework-report.evidence_attachments')); ?></div>
                        <ul class="evidence-list">
                            <?php foreach ($q['evidence'] as $ev): ?>
                            <li>
                                <?php if ($canDownload && !empty($ev['file_name'])): ?>
                                <a href="grc-evidence.php?download=<?php echo (int)$ev['evidence_id']; ?>"><?php echo e($ev['evidence_ref']); ?> &mdash; <?php echo e($ev['title'] ?? $ev['file_name']); ?></a>
                                <?php else: ?>
                                <?php echo e($ev['evidence_ref']); ?> &mdash; <?php echo e($ev['title'] ?? $ev['file_name']); ?>
                                <?php endif; ?>
                                <?php if ($ev['file_size']): ?>
                                <span style="color:#6b7280;font-size:10px;">(<?php echo round($ev['file_size'] / 1024); ?> KB)</span>
                                <?php endif; ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>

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
                    <span><?php echo e(t('grc-framework-report.all_rights_reserved')); ?></span>
                </p>
            </div>
        </div>
    </footer>
</div>
<?php require __DIR__ . '/includes/pages/grc-framework-report/view/script.php'; ?>
</body>
</html>
