<?php
/**
 * GRC Unified Compliance Engine - Dashboard
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The GRC command center. Shows compliance posture across all frameworks,
 * control implementation progress, evidence freshness, open findings,
 * policy review status, continuous monitor health, and risk register summary.
 * Basically everything an auditor, CISO, or GRC analyst needs in one glance.
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();

// GRC access check
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberGRC = hasGroup('cyber_grc');
$isAuditor = hasGroup('auditor');

if (!$isAdmin && !$isCyberGRC && !$isAuditor) {
    http_response_code(403);
    die(t('grc-dashboard.access_denied'));
}

require __DIR__ . '/includes/pages/grc-dashboard/data.php';
$currentPage = 'grc_dashboard';
$csrfToken = $security->generateCSRFToken();
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('grc-dashboard.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
    <script src="app/js/chart.min.js"></script>
<?php require __DIR__ . '/includes/pages/grc-dashboard/view/styles.php'; ?>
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
            <h1 style="font-size:26px;margin:0 0 6px;color:#333;font-weight:600;"><?php echo e(t('grc-dashboard.title')); ?></h1>
            <p style="color:#6b7280;margin:0 0 20px;"><?php echo e(t('grc-dashboard.subtitle')); ?></p>

            <!-- Year, Scope & Audit Filters -->
            <div class="filter-bar">
                <div class="year-pills">
                    <?php foreach ($availableYears as $yr):
                        $params = ['year' => $yr];
                        if ($filterScopeId > 0) $params['scope'] = $filterScopeId;
                    ?>
                    <a href="grc-dashboard.php?<?php echo http_build_query($params); ?>" class="year-pill <?php echo $filterYear === $yr ? 'active' : ''; ?>"><?php echo $yr; ?></a>
                    <?php endforeach; ?>
                </div>
                <?php if (!empty($scopes)): ?>
                <div class="scope-filter-wrap">
                    <label><?php echo e(t('grc-dashboard.scope')); ?></label>
                    <select id="scopeFilter" data-year="<?php echo $filterYear; ?>">
                        <option value=""><?php echo e(t('grc-dashboard.all_scopes')); ?></option>
                        <?php foreach ($scopes as $s): ?>
                        <option value="<?php echo (int)$s['id']; ?>" <?php echo $filterScopeId === (int)$s['id'] ? 'selected' : ''; ?>><?php echo e($s['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <?php if (!empty($availableAudits)): ?>
                <div class="scope-filter-wrap">
                    <label><?php echo e(t('grc-dashboard.audit')); ?></label>
                    <select id="auditFilter" data-year="<?php echo $filterYear; ?>" data-scope="<?php echo $filterScopeId; ?>">
                        <option value=""><?php echo e(t('grc-dashboard.all_audits')); ?></option>
                        <?php foreach ($availableAudits as $aa): ?>
                        <option value="<?php echo (int)$aa['id']; ?>" <?php echo $filterAuditId === (int)$aa['id'] ? 'selected' : ''; ?>><?php echo e($aa['audit_ref'] . ' - ' . $aa['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <span style="font-size:12px;color:#9ca3af;margin-left:auto;"><?php echo e(t(count($frameworks) === 1 ? 'grc-dashboard.framework_one' : 'grc-dashboard.framework_many', count($frameworks))); ?></span>
            </div>

            <!-- Overview Stats -->
            <?php if ($filterScopeId > 0 || $filterAuditId > 0 || (int)$filterYear !== (int)date('Y')): ?>
            <p class="program-totals-note" style="font-size:12px;color:#6b7280;margin:0 0 8px;"><?php echo e(t('grc-dashboard.program_totals')); ?></p>
            <?php endif; ?>
            <div class="stat-grid">
                <div class="stat-card info">
                    <div class="stat-value"><?php echo $stats['controls_total']; ?></div>
                    <div class="stat-label"><?php echo e(t('grc-dashboard.internal_controls')); ?></div>
                </div>
                <div class="stat-card success">
                    <div class="stat-value"><?php echo $stats['evidence_current']; ?></div>
                    <div class="stat-label"><?php echo e(t('grc-dashboard.current_evidence')); ?></div>
                </div>
                <div class="stat-card <?php echo $stats['evidence_expiring_30d'] > 0 ? 'warning' : 'success'; ?>">
                    <div class="stat-value"><?php echo $stats['evidence_expiring_30d']; ?></div>
                    <div class="stat-label"><?php echo e(t('grc-dashboard.evidence_expiring')); ?></div>
                </div>
                <div class="stat-card <?php echo $stats['open_findings'] > 0 ? 'danger' : 'success'; ?>">
                    <div class="stat-value"><?php echo $stats['open_findings']; ?></div>
                    <div class="stat-label"><?php echo e(t('grc-dashboard.open_findings')); ?></div>
                </div>
                <div class="stat-card <?php echo $stats['policies_due_review'] > 0 ? 'warning' : 'success'; ?>">
                    <div class="stat-value"><?php echo $stats['policies_due_review']; ?></div>
                    <div class="stat-label"><?php echo e(t('grc-dashboard.policies_due_review')); ?></div>
                </div>
                <div class="stat-card <?php echo $stats['overdue_remediation'] > 0 ? 'danger' : 'success'; ?>">
                    <div class="stat-value"><?php echo $stats['overdue_remediation']; ?></div>
                    <div class="stat-label"><?php echo e(t('grc-dashboard.overdue_remediation')); ?></div>
                </div>
            </div>

            <!-- Framework Compliance -->
            <h2 class="section-header"><?php echo e(t('grc-dashboard.framework_readiness')); ?></h2>
            <?php if (empty($frameworkStatus)): ?>
            <div style="text-align:center;padding:40px 20px;color:#6b7280;">
                <p style="font-size:15px;margin:0;"><?php echo e(t('grc-dashboard.no_audited_prefix')); ?> <?php echo (int)$filterYear; ?><?php echo $filterScopeId > 0 ? e(t('grc-dashboard.in_this_scope')) : ''; ?><?php echo e(t('grc-dashboard.no_audited_suffix')); ?></p>
            </div>
            <?php else: ?>
            <div class="framework-grid">
                <?php foreach ($frameworkStatus as $fs): if (empty($fs)) continue;
                    $fw = $fs['framework'];
                    $pct = $fs['compliance_percentage'];
                    $color = $pct >= 80 ? '#059669' : ($pct >= 50 ? '#d97706' : '#dc2626');
                    $circumference = 2 * M_PI * 26;
                    $dashOffset = $circumference - ($circumference * $pct / 100);
                    $isAuditBased = !empty($fs['is_audit_based']);
                    // Scope: from audit data or framework
                    $tileScope = null;
                    if ($isAuditBased && !empty($fs['audit']['scope_id'])) {
                        $tileScope = $scopeLookup[(int)$fs['audit']['scope_id']] ?? null;
                    } elseif (!empty($fw['scope_id'])) {
                        $tileScope = $scopeLookup[$fw['scope_id']] ?? null;
                    }
                    // Link destination
                    $tileLink = $isAuditBased
                        ? 'grc-audits.php?view=' . (int)$fs['audit_id']
                        : 'grc-frameworks.php?framework_id=' . (int)$fw['id'];
                ?>
                <a href="<?php echo $tileLink; ?>" class="fw-card" style="text-decoration:none;color:inherit;">
                    <div class="fw-card-link" style="padding:22px 22px 0;">
                        <div class="fw-card-top">
                            <div class="fw-donut">
                                <svg viewBox="0 0 64 64">
                                    <circle class="donut-track" cx="32" cy="32" r="26"/>
                                    <circle class="donut-fill" cx="32" cy="32" r="26" stroke="<?php echo $color; ?>" stroke-dasharray="<?php echo round($circumference, 2); ?>" stroke-dashoffset="<?php echo round($dashOffset, 2); ?>"/>
                                </svg>
                                <span class="donut-pct"><?php echo $pct; ?>%</span>
                            </div>
                            <div class="fw-card-info">
                                <div class="fw-card-code"><?php echo e($fw['code']); ?> <?php echo e($fw['version'] ?? ''); ?></div>
                                <div class="fw-card-name"><?php echo e($fw['name']); ?></div>
                                <?php if ($isAuditBased && !empty($fs['audit'])): ?>
                                <div style="font-size:11px;color:#6b7280;margin-top:3px;"><?php echo e($fs['audit']['audit_ref'] . ' — ' . $fs['audit']['title']); ?></div>
                                <?php endif; ?>
                                <?php if ($isAuditBased): ?>
                                <div style="font-size:11px;color:#6b7280;margin-top:3px;" data-audit-base><?php echo e(t('grc-dashboard.audit_base', $fs['conforming'], $fs['total_requirements'] - $fs['not_applicable'])); ?></div>
                                <?php endif; ?>
                                <?php if ($tileScope): ?>
                                <span class="fw-card-scope" style="background:<?php echo e($tileScope['color'] ?? '#6b7280'); ?>;"><?php echo e($tileScope['name']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php if ($isAuditBased): ?>
                    <div class="fw-card-metrics">
                        <div class="fw-metric">
                            <div class="fw-metric-val green"><?php echo $fs['conforming']; ?></div>
                            <div class="fw-metric-lbl"><?php echo e(t('grc-dashboard.conforming')); ?></div>
                        </div>
                        <div class="fw-metric">
                            <div class="fw-metric-val amber"><?php echo $fs['partial']; ?></div>
                            <div class="fw-metric-lbl"><?php echo e(t('grc-dashboard.partial')); ?></div>
                        </div>
                        <div class="fw-metric">
                            <div class="fw-metric-val <?php echo $fs['non_conforming'] > 0 ? 'red' : 'gray'; ?>"><?php echo $fs['non_conforming']; ?></div>
                            <div class="fw-metric-lbl"><?php echo e(t('grc-dashboard.non_conform')); ?></div>
                        </div>
                        <div class="fw-metric">
                            <div class="fw-metric-val gray"><?php echo $fs['not_assessed']; ?></div>
                            <div class="fw-metric-lbl"><?php echo e(t('grc-dashboard.not_assessed')); ?></div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="fw-card-metrics">
                        <div class="fw-metric">
                            <div class="fw-metric-val green"><?php echo $fs['implemented']; ?></div>
                            <div class="fw-metric-lbl"><?php echo e(t('grc-dashboard.ready')); ?></div>
                        </div>
                        <div class="fw-metric">
                            <div class="fw-metric-val amber"><?php echo $fs['partial']; ?></div>
                            <div class="fw-metric-lbl"><?php echo e(t('grc-dashboard.partial')); ?></div>
                        </div>
                        <div class="fw-metric">
                            <div class="fw-metric-val gray"><?php echo ($fs['in_progress'] ?? 0) + ($fs['planned'] ?? 0); ?></div>
                            <div class="fw-metric-lbl"><?php echo e(t('grc-dashboard.in_progress')); ?></div>
                        </div>
                        <div class="fw-metric">
                            <div class="fw-metric-val <?php echo ($fs['no_control'] ?? 0) > 0 ? 'red' : 'gray'; ?>"><?php echo $fs['no_control'] ?? 0; ?></div>
                            <div class="fw-metric-lbl"><?php echo e(t('grc-dashboard.unmapped')); ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Charts -->
            <div class="chart-row">
                <div class="chart-card">
                    <h3><?php echo e(t('grc-dashboard.control_impl_status')); ?></h3>
                    <canvas id="controlStatusChart"></canvas>
                </div>
                <div class="chart-card">
                    <h3><?php echo e(t('grc-dashboard.framework_compliance_overview')); ?></h3>
                    <canvas id="frameworkChart"></canvas>
                </div>
            </div>

            <!-- Continuous Monitors -->
            <?php if (!empty($monitors)): ?>
            <h2 class="section-header"><?php echo e(t('grc-dashboard.monitor_health')); ?></h2>
            <div class="monitor-grid">
                <?php foreach ($monitors as $mon): ?>
                <div class="monitor-card">
                    <div class="monitor-dot <?php echo e($mon['last_result']); ?>"></div>
                    <div class="monitor-info">
                        <div class="monitor-name"><?php echo e($mon['name']); ?></div>
                        <div class="monitor-detail">
                            <?php echo e(t('grc_monitors.result_' . $mon['last_result'])); ?>
                            <?php if ($mon['last_run_at']): ?>
                            &middot; <?php echo e(date('M j, g:i A', strtotime($mon['last_run_at']))); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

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
                    <span class="copyright-year"><?php echo date('Y'); ?></span><span>.&nbsp;</span>
                    <span><?php echo e(t('grc-dashboard.all_rights_reserved')); ?></span>
                </p>
            </div>
        </div>
    </footer>
</div>

<?php require __DIR__ . '/includes/pages/grc-dashboard/view/script.php'; ?>

<?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
