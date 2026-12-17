<?php
/**
 * Legal > CCPA Vendors
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Vendors flagged in California Consumer Privacy Act (CCPA) scope, with their
 * risk tier, provisional role, how the flag was set, and where their CCPA
 * questionnaire stands (sent, completed, open gaps). Filters: in scope (default),
 * not in scope, not yet assessed.
 *
 * Access: admin, cyber_tprm and the legal group, while the CCPA module is on
 * (Admin > Features). Read-only: the flag is changed on the vendor record.
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$db = Database::getInstance();
$acl = ACL::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();

$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberTPRM = hasGroup('cyber_tprm');
$isLegal = hasGroup('legal');
if (!VendorAssessmentService::moduleEnabled('ccpa') || !($isAdmin || $isCyberTPRM || $isLegal)) {
    http_response_code(403);
    die(e(t('legal-ccpa.access_denied')));
}
$isProcurement = hasGroup(['procurement', 'legal']);
$isAuditor = hasGroup('auditor');
$isStakeholderGroup = hasGroup('stakeholder');
$isStakeholderOnly = false;
$showOnboarding = true;
$showFairModule = ($isCyberTPRM || $isAdmin);
$showSRSModule = ($isCyberTPRM || $isAdmin);

$ccpaView = (string)($_GET['view'] ?? 'in');
if (!in_array($ccpaView, ['in', 'out', 'none'], true)) $ccpaView = 'in';
$ccpaWhere = ['in' => "r.ccpa_in_scope = 'yes'", 'out' => "r.ccpa_in_scope = 'no'", 'none' => "r.ccpa_in_scope = '' AND r.status NOT IN ('inactive', 'rejected')"][$ccpaView];

$ccpaCounts = ['in' => 0, 'out' => 0, 'none' => 0, 'high' => 0];
try {
    $row = $db->fetchOne("SELECT SUM(ccpa_in_scope = 'yes') AS cin, SUM(ccpa_in_scope = 'no') AS cout,
                                 SUM(ccpa_in_scope = '' AND status NOT IN ('inactive', 'rejected')) AS cnone,
                                 SUM(ccpa_in_scope = 'yes' AND ccpa_risk = 'high') AS chigh
                            FROM vendor_onboarding_requests");
    $ccpaCounts = ['in' => (int)$row['cin'], 'out' => (int)$row['cout'], 'none' => (int)$row['cnone'], 'high' => (int)$row['chigh']];
} catch (Exception $e) {}

$ccpaVendors = [];
$ccpaSvc = new VendorAssessmentService();
try {
    $ccpaVendors = $db->fetchAll("
        SELECT r.id, r.vendor_name, r.status, r.vendor_tier, r.ccpa_in_scope, r.ccpa_risk, r.ccpa_flag_source,
               r.ccpa_flag_updated_at, r.ccpa_q_personal_info, r.ccpa_q_adtech, r.ccpa_q_sensitive,
               r.ccpa_q_data_source, r.ccpa_q_high_risk,
               (SELECT a.id FROM vendor_assessments a JOIN assessment_templates t ON t.id = a.template_id
                 WHERE a.vendor_request_id = r.id AND t.module = 'ccpa' AND t.category = 'vendor_assessment'
                 ORDER BY a.id DESC LIMIT 1) AS ccpa_assessment_id
          FROM vendor_onboarding_requests r
         WHERE {$ccpaWhere}
         ORDER BY (r.ccpa_risk = 'high') DESC, r.vendor_name ASC
         LIMIT 1000");
} catch (Exception $e) {
    error_log('legal-ccpa-vendors: ' . $e->getMessage());
}
$ccpaAssessments = [];
$ccpaIds = array_values(array_filter(array_map(fn($v) => (int)$v['ccpa_assessment_id'], $ccpaVendors)));
if ($ccpaIds) {
    $in = implode(',', array_map('intval', $ccpaIds));
    foreach ($db->fetchAll("SELECT id, status, started_at, completed_at FROM vendor_assessments WHERE id IN ($in)") as $a) {
        $ccpaAssessments[(int)$a['id']] = $a;
    }
}
$ccpaRoleNames = ['service_provider' => t('ccpa.role_service_provider'), 'third_party' => t('ccpa.role_third_party'), 'data_source' => t('ccpa.role_data_source')];
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('legal-ccpa.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="//fonts.googleapis.com/css?family=Roboto:100,300,400,500,700,900">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
    <style>
        :root {
            --theme-header-color: <?php echo e($theme['header_color']); ?>;
            --theme-footer-color: <?php echo e($theme['footer_color']); ?>;
            --theme-button-color: <?php echo e($theme['button_color']); ?>;
            --nav-fill-color: <?php echo e($theme['nav_fill_color']); ?>;
            --nav-font-color: <?php echo e($theme['nav_font_color']); ?>;
            --sidebar-width: <?php echo e($theme['nav_width']); ?>px;
        }

        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Roboto', sans-serif; }

        .page {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .page-header { display: none !important; }

        .top-bar {
            background: #fff;
            border-bottom: 1px solid #e5e7eb;
            padding: 10px 20px;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            flex-shrink: 0;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .user-menu a {
            color: #333;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 4px;
            background: rgba(255,101,67,0.1);
            transition: background 0.2s;
            font-size: 14px;
        }
        .user-menu a:hover {
            background: rgba(255,101,67,0.2);
        }

        .main-layout {
            display: flex;
            flex: 1 1 auto;
            min-height: 0;
        }

        .sidebar {
            width: var(--sidebar-width) !important;
            min-width: var(--sidebar-width) !important;
            max-width: var(--sidebar-width) !important;
            background: var(--nav-fill-color) !important;
            padding: 0;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
        }

        .sidebar-brand {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-brand a { display: block; }
        .sidebar-brand img { max-width: 100%; height: auto; }
        .sidebar-brand .brand-title {
            color: var(--nav-font-color);
            font-size: 13px;
            font-weight: 500;
            margin-top: 8px;
            opacity: 0.9;
        }

        .sidebar-content {
            flex: 1;
            padding: 20px 0;
            overflow-y: auto;
        }

        .sidebar-section { margin-bottom: 25px; }

        .sidebar-section-title {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--nav-font-color);
            opacity: 0.5;
            padding: 0 20px;
            margin-bottom: 10px;
        }

        .sidebar-nav {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-nav li a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 20px;
            color: var(--nav-font-color);
            opacity: 0.85;
            text-decoration: none;
            font-size: 13px;
            transition: all 0.2s;
            border-left: 3px solid transparent;
        }

        .sidebar-nav li a:hover {
            background: rgba(255,255,255,0.1);
            opacity: 1;
            border-left-color: var(--nav-font-color);
        }

        .sidebar-nav li a.active {
            background: rgba(255,255,255,0.15);
            opacity: 1;
            border-left-color: var(--nav-font-color);
            font-weight: 500;
        }

        .sidebar-nav li a .icon {
            font-size: 16px;
            width: 20px;
            text-align: center;
            opacity: 0.9;
        }

        .sidebar-nav li a .badge {
            margin-left: auto;
            background: rgba(255,255,255,0.2);
            color: var(--nav-font-color);
            font-size: 10px;
            padding: 2px 7px;
            border-radius: 10px;
        }

        .main-content {
            flex: 1;
            padding: 35px 40px;
            background: #f9fafb;
            min-width: 0;
            overflow-y: auto;
        }

        .page-header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-title { font-size: 22px; font-weight: 600; color: #333; margin: 0; }

        .section-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
        }

        /* Vendor list table */
        .vendor-table {
            width: 100%;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .vendor-table th, .vendor-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        .vendor-table th {
            background: #f8f9fa;
            font-weight: 600;
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
        }
        .vendor-table tr:hover { background: #fafafa; }
        .vendor-table tr:last-child td { border-bottom: none; }
        .vendor-table tr.selected { background: #fff5f2; }

        .vendor-link {
            color: var(--theme-header-color);
            text-decoration: none;
            font-weight: 500;
        }
        .vendor-link:hover { text-decoration: underline; }

        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .status-badge.in_review { background: #fff3cd; color: #856404; }
        .status-badge.ai_review { background: #e0e7ff; color: #3730a3; }

        .meta-info { font-size: 12px; color: #888; }

        /* Update history detail panel */
        .detail-panel {
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            padding: 25px 30px;
            margin-bottom: 30px;
        }
        .detail-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .detail-header h2 { font-size: 18px; font-weight: 600; color: #333; margin: 0; }

        .update-item {
            border-left: 3px solid var(--theme-header-color);
            padding: 12px 18px;
            margin-bottom: 14px;
            background: #f9fafb;
            border-radius: 0 6px 6px 0;
        }
        .update-item:last-child { margin-bottom: 0; }
        .update-meta {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 8px;
            font-size: 12px;
            color: #888;
        }
        .update-meta .update-author { color: #555; font-weight: 500; }
        .update-text {
            font-size: 14px;
            color: #333;
            line-height: 1.5;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            background: white;
            border-radius: 8px;
        }
        .empty-state h3 { color: #666; margin-bottom: 10px; font-size: 18px; font-weight: 600; }
        .empty-state p { color: #999; }

        .footer-modern, .bg-gray-13 {
            background-color: var(--theme-footer-color) !important;
            padding: 30px 0;
            color: #fff;
            width: 100%;
        }
        .footer-modern .footer-modern-body { padding: 20px 30px; width: 100%; }
        .footer-modern .rights { color: rgba(255,255,255,0.7); font-size: 13px; margin: 0; }

        .preloader { display: none !important; }

        @media (max-width: 992px) {
            .main-layout { flex-direction: column; }
            .sidebar {
                width: 100% !important;
                min-width: 100% !important;
                max-width: 100% !important;
            }
            .sidebar-brand {
                display: flex;
                align-items: center;
                gap: 15px;
                padding: 15px 20px;
            }
            .sidebar-brand img { max-width: 150px; }
            .sidebar-brand .brand-title { margin-top: 0; }
            .sidebar-content { padding: 10px 0; }
            .sidebar-section { margin-bottom: 10px; }
            .sidebar-section-title { padding: 0 15px; margin-bottom: 8px; }
            .sidebar-nav {
                display: flex;
                flex-wrap: wrap;
                padding: 0 10px;
            }
            .sidebar-nav li { flex: 0 0 auto; }
            .sidebar-nav li a {
                padding: 8px 14px;
                border-radius: 6px;
                margin: 3px;
                border-left: none;
            }
            .sidebar-nav li a:hover,
            .sidebar-nav li a.active {
                border-left: none;
                background: rgba(255,255,255,0.2);
            }
            .main-content { padding: 25px 20px; }
        }

        @media (max-width: 576px) {
            .top-bar {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
            .user-menu {
                flex-wrap: wrap;
                justify-content: center;
                gap: 8px;
            }
            .sidebar-nav {
                flex-direction: column;
                padding: 0 10px;
            }
            .sidebar-nav li { width: 100%; }
            .sidebar-nav li a {
                margin: 2px 0;
                border-radius: 6px;
            }
            .main-content { padding: 20px 15px; }
            .vendor-table { display: block; overflow-x: auto; }
        }
    </style>
    <style>
        .ccpa-tabs { display:flex; gap:8px; margin: 0 0 18px; flex-wrap: wrap; }
        .ccpa-tab { padding:7px 14px; border-radius:16px; background:#fff; border:1px solid #e5e7eb; color:#374151; text-decoration:none; font-size:13px; }
        .ccpa-tab.active { background: var(--theme-header-color); color:#fff; border-color: var(--theme-header-color); }
        .ccpa-tab .count { font-weight:600; margin-left:4px; }
        .ccpa-pill { display:inline-block; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:600; white-space:nowrap; }
        .ccpa-pill-high { background:#fef2f2; color:#991b1b; }
        .ccpa-pill-std { background:#fef3c7; color:#92400e; }
        .ccpa-pill-ok { background:#dcfce7; color:#166534; }
        .ccpa-pill-muted { background:#f3f4f6; color:#6b7280; }
        .ccpa-pill-warn { background:#ffedd5; color:#9a3412; }
        .ccpa-note { font-size:13px; color:#6b7280; margin: -6px 0 16px; }
    </style>
</head>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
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

        <div class="main-layout">
            <?php $currentPage = 'legal_ccpa'; include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <main class="main-content">
                <div class="page-header-row">
                    <h1 class="page-title"><?php echo e(t('legal-ccpa.heading')); ?></h1>
                </div>
                <p class="ccpa-note"><?php echo e(t('legal-ccpa.intro')); ?></p>

                <div class="ccpa-tabs">
                    <?php foreach (['in' => t('legal-ccpa.tab_in_scope'), 'out' => t('legal-ccpa.tab_not_in_scope'), 'none' => t('legal-ccpa.tab_not_assessed')] as $vk => $vl): ?>
                    <a class="ccpa-tab<?php echo $ccpaView === $vk ? ' active' : ''; ?>" href="legal-ccpa-vendors.php?view=<?php echo e($vk); ?>"><?php echo e($vl); ?><span class="count"><?php echo (int)$ccpaCounts[$vk]; ?></span></a>
                    <?php endforeach; ?>
                    <?php if ($ccpaCounts['high'] > 0): ?>
                    <span class="ccpa-pill ccpa-pill-high" style="align-self:center;"><?php echo e(t('legal-ccpa.high_risk_count', (int)$ccpaCounts['high'])); ?></span>
                    <?php endif; ?>
                </div>

                <?php if (empty($ccpaVendors)): ?>
                <div class="empty-state">
                    <h3><?php echo e(t('legal-ccpa.empty_title')); ?></h3>
                    <p><?php echo e(t('legal-ccpa.empty_body')); ?></p>
                </div>
                <?php else: ?>
                <table class="vendor-table">
                    <thead>
                        <tr>
                            <th><?php echo e(t('legal-ccpa.th_vendor')); ?></th>
                            <th><?php echo e(t('legal-ccpa.th_risk')); ?></th>
                            <th><?php echo e(t('legal-ccpa.th_role')); ?></th>
                            <th><?php echo e(t('legal-ccpa.th_flag_source')); ?></th>
                            <th><?php echo e(t('legal-ccpa.th_questionnaire')); ?></th>
                            <th><?php echo e(t('legal-ccpa.th_gaps')); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($ccpaVendors as $v):
                        $scope = VendorAssessmentService::ccpaScopeFromAnswers($v);
                        $aid = (int)($v['ccpa_assessment_id'] ?? 0);
                        $a = $ccpaAssessments[$aid] ?? null;
                        $gapSum = null;
                        if ($a && $a['status'] === 'completed') {
                            $gapSum = $ccpaSvc->gapSummary($aid);
                        }
                    ?>
                        <tr>
                            <td>
                                <a href="vendor-onboarding.php?id=<?php echo (int)$v['id']; ?>&amp;tab=vendor" style="font-weight:500;"><?php echo e($v['vendor_name'] ?: ('#' . (int)$v['id'])); ?></a>
                                <?php if (!empty($v['vendor_tier'])): ?><span class="ccpa-pill ccpa-pill-muted" style="margin-left:4px;">T<?php echo e($v['vendor_tier']); ?></span><?php endif; ?>
                            </td>
                            <td>
                                <?php if ($v['ccpa_risk'] === 'high'): ?><span class="ccpa-pill ccpa-pill-high"><?php echo e(t('ccpa.risk_high')); ?></span>
                                <?php elseif ($v['ccpa_risk'] === 'standard'): ?><span class="ccpa-pill ccpa-pill-std"><?php echo e(t('ccpa.risk_standard')); ?></span>
                                <?php else: ?><span style="color:#9ca3af;">-</span><?php endif; ?>
                            </td>
                            <td style="font-size:13px;"><?php echo $scope['roles'] ? e(implode(', ', array_map(fn($r) => $ccpaRoleNames[$r] ?? $r, $scope['roles']))) : '<span style="color:#9ca3af;">-</span>'; ?></td>
                            <td style="font-size:13px;color:#4b5563;">
                                <?php echo e($v['ccpa_flag_source'] === 'manual' ? t('ccpa.source_manual') : ($v['ccpa_flag_source'] === 'onboarding' ? t('ccpa.source_onboarding') : t('ccpa.source_none'))); ?>
                            </td>
                            <td>
                                <?php if (!$a): ?>
                                    <a class="ccpa-pill ccpa-pill-warn" href="vendor-onboarding.php?id=<?php echo (int)$v['id']; ?>&amp;tab=assessments" style="text-decoration:none;"><?php echo e(t('legal-ccpa.q_not_sent')); ?></a>
                                <?php elseif ($a['status'] === 'completed'): ?>
                                    <a class="ccpa-pill ccpa-pill-ok" href="vendor-assessment-view.php?id=<?php echo $aid; ?>" style="text-decoration:none;"><?php echo e(t('legal-ccpa.q_completed')); ?></a>
                                <?php else: ?>
                                    <a class="ccpa-pill ccpa-pill-muted" href="vendor-assessment-view.php?id=<?php echo $aid; ?>" style="text-decoration:none;"><?php echo e(t('legal-ccpa.q_in_progress')); ?></a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($gapSum === null): ?><span style="color:#9ca3af;">-</span>
                                <?php elseif ($gapSum['open'] === 0): ?><span class="ccpa-pill ccpa-pill-ok"><?php echo e(t('legal-ccpa.gaps_none_open')); ?></span>
                                <?php else: ?>
                                    <a class="ccpa-pill <?php echo $gapSum['high_open'] > 0 ? 'ccpa-pill-high' : 'ccpa-pill-std'; ?>" href="vendor-assessment-view.php?id=<?php echo $aid; ?>#gaps" style="text-decoration:none;"><?php echo e(t('legal-ccpa.gaps_open', (int)$gapSum['open'])); ?></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </main>
        </div>
    </div>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
