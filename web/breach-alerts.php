<?php
/**
 * Breach / Cyber Alerts - Main Dashboard
 *
 * Displays AI-researched breach and cyber threat alerts affecting monitored
 * vendors, subprocessors, and technologies. Provides status management,
 * impact analysis, and credible source links.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */

require_once 'includes/init.php';
requireAuth();
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$auth = Auth::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();
$db = Database::getInstance();

$isAdmin     = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberTPRM = hasGroup('cyber_tprm');
$isAuditor   = hasGroup('auditor');

if (!$isAdmin && !$isCyberTPRM && !$isAuditor) {
    accessDeniedPage(t('breach-alerts.access_denied'));
}

$canManage = $isAdmin || $isCyberTPRM;
$breachService = BreachAlertService::getInstance();

$msg = '';
$msgType = '';

// POST handlers
require __DIR__ . '/includes/pages/breach-alerts/actions.php';

// Fetch CSRF token AFTER POST handling so it reflects any regenerated token
$csrfToken = $security->getCSRFToken();

if (isset($_GET['deleted'])) { $msg = t('breach-alerts.alert_deleted'); $msgType = 'success'; }
if (isset($_GET['scan_complete'])) { $msg = $_GET['scan_result'] ?? t('breach-alerts.scan_completed'); $msgType = 'success'; }

// Check if a scan is currently running (for progress banner + polling)
$scanStatus = $breachService->getScanStatus();
$scanRunning = ($scanStatus['status'] === 'scanning');

// Load data - always fetch ALL alerts for counting, then filter for display
$statusFilter = $_GET['status'] ?? '';
// Default to 'vendors' view unless explicitly set to 'all'
$vendorFilter = $_GET['vf'] ?? 'vendors';
$vendorsOnly = ($vendorFilter !== 'all');

$allAlerts = $breachService->getAlerts(null, 200, 0, false);
$vendorAlerts = array_filter($allAlerts, function($a) { return ((int)($a['vendor_count'] ?? 0)) > 0; });

// Count by status for the current vendor filter view
$alertCounts = ['new' => 0, 'acknowledged' => 0, 'investigating' => 0, 'resolved' => 0, 'false_positive' => 0, 'total' => 0];
$countSource = $vendorsOnly ? $vendorAlerts : $allAlerts;
foreach ($countSource as $a) {
    $s = $a['status'] ?? '';
    if (isset($alertCounts[$s])) $alertCounts[$s]++;
    $alertCounts['total']++;
}

// Apply filters for display
$displayAlerts = $vendorsOnly ? $vendorAlerts : $allAlerts;
// Default (unfiltered) view hides false positives — they only appear when the
// "False Positive" status filter is explicitly selected.
$alerts = $statusFilter
    ? array_filter($displayAlerts, function($a) use ($statusFilter) { return $a['status'] === $statusFilter; })
    : array_filter($displayAlerts, function($a) { return ($a['status'] ?? '') !== 'false_positive'; });

// Resolve registrable domains for Grip-sourced alerts so they can be shown as
// "Company (domain.com)". Sourced from the Shadow SaaS list (vendor_domain),
// keyed by the Grip app id stored on the alert. Built once per page.
$gripDomainMap = [];
$gripAlertIds = [];
foreach ($alerts as $a) {
    if (!empty($a['grip_saas_id'])) $gripAlertIds[(string)$a['grip_saas_id']] = true;
}
foreach (array_keys($gripAlertIds) as $gid) {
    $dr = $db->fetchOne("SELECT vendor_domain FROM shadow_saas WHERE grip_id = :g LIMIT 1", [':g' => $gid]);
    $gripDomainMap[$gid] = trim((string)($dr['vendor_domain'] ?? ''));
}

// Severity colors
$severityColors = [
    'critical' => ['bg' => '#fef2f2', 'text' => '#991b1b', 'border' => '#dc2626', 'badge' => '#dc2626'],
    'high'     => ['bg' => '#fff7ed', 'text' => '#9a3412', 'border' => '#ea580c', 'badge' => '#ea580c'],
    'medium'   => ['bg' => '#fefce8', 'text' => '#854d0e', 'border' => '#ca8a04', 'badge' => '#ca8a04'],
    'low'      => ['bg' => '#f0fdf4', 'text' => '#166534', 'border' => '#16a34a', 'badge' => '#16a34a'],
];

$alertTypeLabels = [
    'data_breach'    => 'Data Breach',
    'cyber_attack'   => 'Cyber Attack',
    'vulnerability'  => 'Vulnerability',
    'supply_chain'   => 'Supply Chain',
    'ransomware'     => 'Ransomware',
    'osint_exposure' => 'OSINT Exposure',
    'other'          => 'Other',
];

$statusLabels = [
    'new'           => 'New',
    'acknowledged'  => 'Acknowledged',
    'investigating' => 'Investigating',
    'resolved'      => 'Resolved',
    'false_positive' => 'False Positive',
];

$pageKey = 'breach_alerts';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Breach / Cyber Alerts - <?php echo e($theme['system_title'] ?? 'FairTPRM'); ?></title>
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php require __DIR__ . '/includes/pages/breach-alerts/view/styles.php'; ?>
</head>
<body>
<div class="page">
    <?php renderImpersonationBanner(); ?>
    <div class="top-bar">
        <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
        <div class="user-menu">
            <?php if ($isAdmin): ?><a href="admin.php"><?php echo e(t('chrome.admin')); ?></a><?php endif; ?>
            <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
            <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
        </div>
    </div>
    <div class="main-layout">
        <?php $currentPage = 'breach_alerts'; include __DIR__ . '/includes/sidebar_nav.php'; ?>
        <main class="main-content">

            <?php if ($msg): ?>
            <div style="padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; font-size: 14px; background: <?php echo $msgType === 'success' ? '#dcfce7' : '#fef2f2'; ?>; color: <?php echo $msgType === 'success' ? '#166534' : '#991b1b'; ?>; border: 1px solid <?php echo $msgType === 'success' ? '#bbf7d0' : '#fecaca'; ?>;">
                <?php echo e($msg); ?>
            </div>
            <?php endif; ?>

            <!-- Scan in progress banner -->
            <div id="scan-progress" style="display:<?php echo $scanRunning ? 'flex' : 'none'; ?>;align-items:center;gap:10px;padding:12px 16px;border-radius:6px;margin-bottom:16px;font-size:14px;background:#eff6ff;color:#1e40af;border:1px solid #bfdbfe;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation:spin 1s linear infinite;flex-shrink:0;"><path d="M12 2v4m0 12v4m-7.07-3.93l2.83-2.83m8.48-8.48l2.83-2.83M2 12h4m12 0h4M4.93 4.93l2.83 2.83m8.48 8.48l2.83 2.83"/></svg>
                <span id="scan-progress-text"><?php echo e(t('breach-alerts.scan_running_banner')); ?></span>
            </div>
            <style nonce="<?php echo cspNonce(); ?>">@keyframes spin{from{transform:rotate(0deg)}to{transform:rotate(360deg)}}</style>

            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <div>
                    <h1 style="font-size:24px;margin:0 0 4px;color:#333;font-weight:600;display:flex;align-items:center;gap:10px;">
                        <img src="app/icons/announcement-03.svg" alt="" width="24" height="24" style="opacity:0.7;">
                        <?php echo e(t('breach-alerts.page_title')); ?>
                    </h1>
                    <p style="color:#6b7280;margin:0;font-size:13px;"><?php echo e(t('breach-alerts.page_subtitle')); ?></p>
                </div>
                <?php if ($isAdmin): ?>
                <div style="display:flex;gap:8px;" id="scan-form">
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <button type="submit" name="action" value="scan_company" class="btn btn-primary scan-btn" <?php echo $scanRunning ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : ''; ?> data-confirm="Run a company scan? This checks for recent threats and searches GitHub for exposed credentials related to your organization."><?php echo e($scanRunning ? t('breach-alerts.scan_running_btn') : t('breach-alerts.scan_company_btn')); ?></button>
                    </form>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <button type="submit" name="action" value="scan_vendors" class="btn scan-btn" style="background:#6b7280;color:white;<?php echo $scanRunning ? 'opacity:0.5;cursor:not-allowed;' : ''; ?>" <?php echo $scanRunning ? 'disabled' : ''; ?> data-confirm="Run a full vendor scan? This checks for recent threats AND searches GitHub for exposed credentials across ALL vendor domains. This may take 20-30 minutes."><?php echo e(t('breach-alerts.scan_all_vendors_btn')); ?></button>
                    </form>
                </div>
                <?php endif; ?>
            </div>

            <!-- Stats (clickable to filter) -->
            <?php $vfParam = $vendorsOnly ? '' : '&vf=all'; ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:12px;margin-bottom:24px;">
                <a href="breach-alerts.php?status=new<?php echo $vfParam; ?>" class="stat-card" style="text-decoration:none;<?php echo $statusFilter === 'new' ? 'outline:2px solid #dc2626;' : ''; ?>"><div class="stat-number" style="color:#dc2626;"><?php echo (int)($alertCounts['new'] ?? 0); ?></div><div class="stat-label"><?php echo e(t('breach-alerts.stat_new')); ?></div></a>
                <a href="breach-alerts.php?status=acknowledged<?php echo $vfParam; ?>" class="stat-card" style="text-decoration:none;<?php echo $statusFilter === 'acknowledged' ? 'outline:2px solid #2563eb;' : ''; ?>"><div class="stat-number" style="color:#2563eb;"><?php echo (int)($alertCounts['acknowledged'] ?? 0); ?></div><div class="stat-label"><?php echo e(t('breach-alerts.stat_acknowledged')); ?></div></a>
                <a href="breach-alerts.php?status=investigating<?php echo $vfParam; ?>" class="stat-card" style="text-decoration:none;<?php echo $statusFilter === 'investigating' ? 'outline:2px solid #ea580c;' : ''; ?>"><div class="stat-number" style="color:#ea580c;"><?php echo (int)($alertCounts['investigating'] ?? 0); ?></div><div class="stat-label"><?php echo e(t('breach-alerts.stat_investigating')); ?></div></a>
                <a href="breach-alerts.php?status=resolved<?php echo $vfParam; ?>" class="stat-card" style="text-decoration:none;<?php echo $statusFilter === 'resolved' ? 'outline:2px solid #16a34a;' : ''; ?>"><div class="stat-number" style="color:#16a34a;"><?php echo (int)($alertCounts['resolved'] ?? 0); ?></div><div class="stat-label"><?php echo e(t('breach-alerts.stat_resolved')); ?></div></a>
                <a href="breach-alerts.php?<?php echo $vendorsOnly ? '' : 'vf=all'; ?>" class="stat-card" style="text-decoration:none;<?php echo !$statusFilter ? 'outline:2px solid #333;' : ''; ?>"><div class="stat-number"><?php echo (int)($alertCounts['total'] ?? 0); ?></div><div class="stat-label"><?php echo e(t('breach-alerts.stat_total')); ?></div></a>
            </div>

            <!-- Vendor Filter Toggle + Status Filter Tabs -->
            <div style="display:flex;gap:12px;margin-bottom:20px;align-items:center;flex-wrap:wrap;">
                <div style="display:flex;gap:2px;background:#e5e7eb;border-radius:6px;padding:2px;">
                    <a href="breach-alerts.php<?php echo $statusFilter ? '?status=' . e($statusFilter) : ''; ?>" class="filter-tab" style="border:none;border-radius:4px;<?php echo $vendorsOnly ? 'background:var(--theme-header-color);color:#fff;font-weight:600;' : 'background:transparent;'; ?>"><?php echo e(t('breach-alerts.your_vendors')); ?></a>
                    <a href="breach-alerts.php?vf=all<?php echo $statusFilter ? '&status=' . e($statusFilter) : ''; ?>" class="filter-tab" style="border:none;border-radius:4px;<?php echo !$vendorsOnly ? 'background:var(--theme-header-color);color:#fff;font-weight:600;' : 'background:transparent;'; ?>"><?php echo e(t('breach-alerts.filter_all')); ?></a>
                </div>
                <div style="width:1px;height:24px;background:#d1d5db;"></div>
            <div class="filter-tabs" style="margin-bottom:0;">
                <a href="breach-alerts.php?<?php echo $vendorsOnly ? '' : 'vf=all'; ?>" class="filter-tab <?php echo !$statusFilter ? 'active' : ''; ?>"><?php echo e(t('breach-alerts.filter_all')); ?> (<?php echo (int)($alertCounts['total'] ?? 0); ?>)</a>
                <?php foreach (['new', 'acknowledged', 'investigating', 'resolved', 'false_positive'] as $sf): ?>
                <a href="breach-alerts.php?status=<?php echo $sf; ?><?php echo $vfParam; ?>" class="filter-tab <?php echo $statusFilter === $sf ? 'active' : ''; ?>"><?php echo $statusLabels[$sf]; ?> (<?php echo (int)($alertCounts[$sf] ?? 0); ?>)</a>
                <?php endforeach; ?>
            </div>
            </div>

            <!-- Bulk action toolbar -->
            <?php if ($canManage && !empty($alerts)): ?>
            <div id="bulk-toolbar" style="display:flex;align-items:center;gap:12px;background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:10px 16px;margin-bottom:12px;position:sticky;top:0;z-index:5;box-shadow:0 1px 3px rgba(0,0,0,0.06);">
                <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:#374151;cursor:pointer;margin:0;">
                    <input type="checkbox" id="bulk-select-all" style="width:16px;height:16px;cursor:pointer;">
                    <span style="color:#6b7280;"><?php echo e(t('breach-alerts.bulk_check_all')); ?></span>
                    <span id="bulk-count" style="font-weight:600;"><?php echo e(t('breach-alerts.bulk_selected_zero')); ?></span>
                </label>
                <div style="margin-left:auto;display:flex;gap:8px;">
                    <button type="button" class="btn btn-xs btn-info" data-bulk-op="acknowledge"><?php echo e(t('breach-alerts.acknowledge_btn')); ?></button>
                    <button type="button" class="btn btn-xs" style="background:#6b7280;color:#fff;" data-bulk-op="false_positive"><?php echo e(t('breach-alerts.false_positive_btn')); ?></button>
                    <?php if ($isAdmin): ?>
                    <button type="button" class="btn btn-xs btn-danger" data-bulk-op="delete"><?php echo e(t('breach-alerts.delete_btn')); ?></button>
                    <?php endif; ?>
                </div>
            </div>
            <form id="bulk-form" method="POST" style="display:none;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="action" value="bulk_action">
                <input type="hidden" name="bulk_op" id="bulk-op-input" value="">
                <div id="bulk-id-container"></div>
            </form>
            <?php endif; ?>

            <!-- Alerts List -->
            <?php if (empty($alerts)): ?>
            <div style="text-align:center;padding:60px 20px;color:#6b7280;background:#fff;border:1px solid #e5e7eb;border-radius:8px;">
                <img src="app/icons/announcement-03.svg" alt="" width="48" height="48" style="opacity:0.3;margin-bottom:12px;">
                <p style="font-size:16px;margin:0 0 8px;"><?php echo e(t('breach-alerts.no_alerts')); ?></p>
                <p style="font-size:13px;margin:0;"><?php echo e(t('breach-alerts.no_alerts_hint')); ?></p>
            </div>
            <?php else: ?>
            <?php
            // Names of the affected vendors, read once for every alert on the page.
            $alertVendorNames = [];
            $allIds = [];
            foreach ($alerts as $a) {
                foreach (json_decode($a['affected_vendor_ids'] ?? '[]', true) ?: [] as $vid) $allIds[(int)$vid] = true;
            }
            foreach (array_chunk(array_keys($allIds), 500) as $chunk) {
                $in = implode(',', array_fill(0, count($chunk), '?'));
                foreach ($db->fetchAll("SELECT id, vendor_name FROM vendor_onboarding_requests WHERE id IN ($in)", $chunk) as $row) {
                    $alertVendorNames[(int)$row['id']] = (string)$row['vendor_name'];
                }
            }
            foreach ($alerts as $alert):
                $sc = $severityColors[$alert['severity']] ?? $severityColors['medium'];
                $sources = json_decode($alert['source_urls'] ?? '[]', true) ?: [];
                $vendorIds = json_decode($alert['affected_vendor_ids'] ?? '[]', true) ?: [];
                // For Grip-sourced alerts, surface the domain as "Company (domain.com)".
                // Prefer the domain stored on the alert (Grip url telemetry); fall back
                // to the Shadow SaaS list lookup for older rows.
                $displayTitle = (string)$alert['title'];
                $gripDom = trim((string)($alert['affected_domain'] ?? ''));
                if ($gripDom === '' && !empty($alert['grip_saas_id'])) {
                    $gripDom = $gripDomainMap[(string)$alert['grip_saas_id']] ?? '';
                }
                if ($gripDom !== '') {
                    $ent = trim((string)($alert['affected_entity'] ?? ''));
                    if ($ent !== '' && strpos($ent, '(') === false && strncmp($displayTitle, $ent, strlen($ent)) === 0) {
                        $displayTitle = $ent . ' (' . $gripDom . ')' . substr($displayTitle, strlen($ent));
                    }
                }
            ?>
            <div class="alert-card" style="border-left: 4px solid <?php echo $sc['border']; ?>;">
                <div class="alert-card-header">
                    <?php if ($canManage): ?>
                    <input type="checkbox" class="bulk-cb" value="<?php echo (int)$alert['id']; ?>" data-status="<?php echo e($alert['status']); ?>" title="<?php echo e(t('breach-alerts.bulk_select_one')); ?>" style="width:16px;height:16px;cursor:pointer;flex:0 0 auto;" data-stop-propagation>
                    <?php endif; ?>
                    <span class="severity-badge" style="background:<?php echo $sc['badge']; ?>;"><?php echo strtoupper(e($alert['severity'])); ?></span>
                    <span style="flex:1;font-weight:600;color:#333;font-size:14px;"><?php echo e($displayTitle); ?></span>
                    <span class="entity-type-badge<?php echo ($alert['alert_type'] === 'osint_exposure') ? ' osint' : ''; ?>"><?php echo e($alertTypeLabels[$alert['alert_type']] ?? $alert['alert_type']); ?></span>
                    <?php if (($alert['affected_entity_type'] ?? '') === 'shadow_saas'): ?>
                    <span class="entity-type-badge shadow-saas" title="<?php echo e(t('breach-alerts.shadow_saas_title')); ?>"><?php echo e(t('breach-alerts.shadow_saas_label'));
                        if (!empty($alert['impacted_user_count'])) {
                            $cntLbl = (int)$alert['impacted_user_count'] . ' ' . e(t('breach-alerts.users_label'));
                            if (!empty($alert['grip_saas_id'])) {
                                echo ' / <a href="grip-saas-users.php?id=' . urlencode($alert['grip_saas_id']) . '" target="_blank" rel="noopener" style="color:inherit;text-decoration:underline;">' . $cntLbl . '</a>';
                            } else {
                                echo ' / ' . $cntLbl;
                            }
                        }
                    ?></span>
                    <?php elseif ($alert['vendor_count'] > 0): ?>
                    <?php if (!empty($alert['impacted_user_count'])): ?>
                    <span class="users-impact" title="<?php echo e(t('breach-alerts.users_impacted')); ?>"><?php
                        $uLbl = number_format((int)$alert['impacted_user_count']) . ' ' . e(t('breach-alerts.users_label'));
                        if (!empty($alert['grip_saas_id'])) {
                            echo '<a href="grip-saas-users.php?id=' . urlencode($alert['grip_saas_id']) . '" target="_blank" rel="noopener" style="color:inherit;text-decoration:none;">' . $uLbl . '</a>';
                        } else {
                            echo $uLbl;
                        }
                    ?></span>
                    <?php endif; ?>
                    <span class="vendor-impact"><?php echo (int)$alert['vendor_count']; ?> <?php echo e(t('breach-alerts.vendors_label')); ?></span>
                    <?php endif; ?>
                    <?php if (($alert['verification_status'] ?? '') === 'unverified'): ?>
                    <span class="unverified-badge" title="<?php echo e($alert['verification_notes'] ?? ''); ?>"><?php echo e(t('breach-alerts.unverified_label')); ?></span>
                    <?php endif; ?>
                    <span class="status-pill" style="background:<?php echo $alert['status'] === 'new' ? '#fef2f2' : ($alert['status'] === 'resolved' ? '#dcfce7' : '#f3f4f6'); ?>;color:<?php echo $alert['status'] === 'new' ? '#991b1b' : ($alert['status'] === 'resolved' ? '#166534' : '#374151'); ?>;"><?php echo e($statusLabels[$alert['status']] ?? $alert['status']); ?></span>
                    <span style="font-size:12px;color:#9ca3af;"><?php echo date('M j, Y', strtotime($alert['created_at'])); ?></span>
                    <span class="toggle-arrow" style="color:#9ca3af;font-size:12px;">&#9660;</span>
                </div>
                <div class="alert-card-body">
                    <?php if (($alert['verification_status'] ?? '') === 'unverified' && !empty($alert['verification_notes'])): ?>
                    <div class="verify-note">
                        <strong><?php echo e(t('breach-alerts.unverified_heading')); ?></strong>
                        <?php echo e($alert['verification_notes']); ?>
                    </div>
                    <?php endif; ?>
                    <!-- Details Grid -->
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px 24px;margin-top:16px;padding:16px;background:#f9fafb;border-radius:8px;">
                        <div>
                            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;font-weight:600;margin-bottom:4px;"><?php echo e(t('breach-alerts.affected_entity')); ?></div>
                            <div style="font-size:14px;color:#111827;font-weight:500;"><?php echo e($alert['affected_entity']); ?></div>
                        </div>
                        <div>
                            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;font-weight:600;margin-bottom:4px;"><?php echo e(t('breach-alerts.entity_type')); ?></div>
                            <div style="font-size:14px;color:#111827;font-weight:500;text-transform:capitalize;"><?php echo ($alert['affected_entity_type'] ?? '') === 'shadow_saas' ? e(t('breach-alerts.shadow_saas_label')) : e($alert['affected_entity_type']); ?></div>
                        </div>
                        <?php if (isset($alert['impacted_user_count']) && $alert['impacted_user_count'] !== null && $alert['impacted_user_count'] !== ''): ?>
                        <div>
                            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;font-weight:600;margin-bottom:4px;"><?php echo e(t('breach-alerts.users_impacted')); ?></div>
                            <div style="font-size:14px;color:#111827;font-weight:500;"><?php
                                if (!empty($alert['grip_saas_id'])) {
                                    echo '<a href="grip-saas-users.php?id=' . urlencode($alert['grip_saas_id']) . '" target="_blank" rel="noopener">' . (int)$alert['impacted_user_count'] . '</a>';
                                } else {
                                    echo (int)$alert['impacted_user_count'];
                                }
                            ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($alert['affected_technology']): ?>
                        <div>
                            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;font-weight:600;margin-bottom:4px;"><?php echo e(t('breach-alerts.technology')); ?></div>
                            <div style="font-size:14px;color:#111827;font-weight:500;"><?php echo e($alert['affected_technology']); ?></div>
                        </div>
                        <?php endif; ?>
                        <div>
                            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;font-weight:600;margin-bottom:4px;"><?php echo e(t('breach-alerts.detected')); ?></div>
                            <div style="font-size:14px;color:#111827;font-weight:500;"><?php echo date('M j, Y g:i A', strtotime($alert['created_at'])); ?></div>
                        </div>
                        <?php if ($alert['email_sent_at']): ?>
                        <div>
                            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;font-weight:600;margin-bottom:4px;"><?php echo e(t('breach-alerts.email_sent')); ?></div>
                            <div style="font-size:14px;color:#111827;font-weight:500;"><?php echo date('M j, Y g:i A', strtotime($alert['email_sent_at'])); ?></div>
                        </div>
                        <?php endif; ?>
                        <?php // Workflow stamps only show for the states that earn them, so a
                              // reverted (New) alert never displays a stale "Resolved By", etc.
                        ?>
                        <?php if (!empty($alert['acknowledged_by_name']) && in_array($alert['status'], ['acknowledged','investigating','resolved'], true)): ?>
                        <div>
                            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;font-weight:600;margin-bottom:4px;"><?php echo e(t('breach-alerts.acknowledged_by')); ?></div>
                            <div style="font-size:14px;color:#111827;font-weight:500;"><?php echo e($alert['acknowledged_by_name']); ?><?php if ($alert['acknowledged_at']): ?> <span style="font-size:12px;color:#9ca3af;font-weight:400;"><?php echo date('M j, g:i A', strtotime($alert['acknowledged_at'])); ?></span><?php endif; ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($alert['investigating_by_name']) && in_array($alert['status'], ['investigating','resolved'], true)): ?>
                        <div>
                            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.05em;color:#ea580c;font-weight:600;margin-bottom:4px;"><?php echo e(t('breach-alerts.investigating_by')); ?></div>
                            <div style="font-size:14px;color:#111827;font-weight:500;"><?php echo e($alert['investigating_by_name']); ?><?php if ($alert['investigating_at']): ?> <span style="font-size:12px;color:#9ca3af;font-weight:400;"><?php echo date('M j, g:i A', strtotime($alert['investigating_at'])); ?></span><?php endif; ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($alert['resolved_by_name']) && in_array($alert['status'], ['resolved','false_positive'], true)): ?>
                        <div>
                            <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.05em;color:#16a34a;font-weight:600;margin-bottom:4px;"><?php echo e($alert['status'] === 'false_positive' ? t('breach-alerts.false_positive_by') : t('breach-alerts.resolved_by')); ?></div>
                            <div style="font-size:14px;color:#111827;font-weight:500;"><?php echo e($alert['resolved_by_name']); ?><?php if ($alert['resolved_at']): ?> <span style="font-size:12px;color:#9ca3af;font-weight:400;"><?php echo date('M j, g:i A', strtotime($alert['resolved_at'])); ?></span><?php endif; ?></div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Affected vendors -->
                    <?php $affected = array_intersect_key($alertVendorNames, array_flip(array_map('intval', $vendorIds))); ?>
                    <?php if ($affected): ?>
                    <div class="alert-vendors" style="margin-top:16px;">
                        <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;font-weight:600;margin-bottom:8px;"><?php echo e(t('breach-alerts.affected_vendors')); ?></div>
                        <?php foreach ($affected as $vid => $vname): ?>
                        <a href="vendor-onboarding.php?id=<?php echo (int)$vid; ?>" style="display:inline-block;margin:0 12px 6px 0;font-size:14px;"><?php echo e($vname); ?></a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Sources -->
                    <?php if (!empty($sources)): ?>
                    <div style="margin-top:16px;">
                        <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;font-weight:600;margin-bottom:8px;"><?php echo e(t('breach-alerts.sources')); ?></div>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;">
                            <?php foreach ($sources as $i => $url):
                                $domain = parse_url($url, PHP_URL_HOST);
                                $domain = $domain ? preg_replace('/^www\./', '', $domain) : 'Source ' . ($i + 1);
                            ?>
                            <a href="<?php echo e($url); ?>" target="_blank" rel="noopener noreferrer" class="source-link">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                <?php echo e($domain); ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Summary -->
                    <div style="margin-top:16px;padding:16px;background:#fff;border:1px solid #e5e7eb;border-radius:8px;">
                        <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;font-weight:600;margin-bottom:8px;"><?php echo e(t('breach-alerts.summary')); ?></div>
                        <p style="font-size:14px;color:#374151;line-height:1.7;margin:0;"><?php echo nl2br(e($alert['summary'])); ?></p>
                    </div>

                    <!-- AI Impact Analysis -->
                    <?php if ($alert['ai_analysis'] && $alert['ai_analysis'] !== $alert['summary']): ?>
                    <div style="margin-top:12px;padding:16px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;">
                        <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.05em;color:#1e40af;font-weight:600;margin-bottom:8px;"><?php echo e(t('breach-alerts.impact_analysis')); ?></div>
                        <p style="margin:0;color:#1e3a5f;font-size:14px;line-height:1.7;"><?php echo nl2br(e($alert['ai_analysis'])); ?></p>
                    </div>
                    <?php endif; ?>

                    <!-- Resolution Notes -->
                    <?php if ($alert['resolution_notes']): ?>
                    <div style="margin-top:12px;padding:16px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;">
                        <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.05em;color:#166534;font-weight:600;margin-bottom:8px;"><?php echo e(t('breach-alerts.resolution_notes')); ?></div>
                        <p style="margin:0;color:#14532d;font-size:14px;line-height:1.7;"><?php echo nl2br(e($alert['resolution_notes'])); ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if ($canManage): ?>
                    <div style="display:flex;gap:8px;margin-top:16px;padding-top:12px;border-top:1px solid #f3f4f6;flex-wrap:wrap;align-items:center;">
                        <?php if ($alert['status'] === 'new'): ?>
                        <form method="POST" style="display:inline;"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="alert_id" value="<?php echo $alert['id']; ?>"><input type="hidden" name="new_status" value="acknowledged"><button type="submit" name="action" value="update_status" class="btn btn-xs btn-info"><?php echo e(t('breach-alerts.acknowledge_btn')); ?></button></form>
                        <form method="POST" style="display:inline;"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="alert_id" value="<?php echo $alert['id']; ?>"><input type="hidden" name="new_status" value="false_positive"><button type="submit" name="action" value="update_status" class="btn btn-xs" style="background:#6b7280;color:#fff;" data-confirm="Mark this alert as a false positive?"><?php echo e(t('breach-alerts.false_positive_btn')); ?></button></form>
                        <?php endif; ?>
                        <?php if ($alert['status'] === 'acknowledged'): ?>
                        <form method="POST" style="display:inline;"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="alert_id" value="<?php echo $alert['id']; ?>"><input type="hidden" name="new_status" value="new"><button type="submit" name="action" value="update_status" class="btn btn-xs" style="background:#6b7280;color:#fff;"><?php echo e(t('breach-alerts.unacknowledge_btn')); ?></button></form>
                        <form method="POST" style="display:inline;"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="alert_id" value="<?php echo $alert['id']; ?>"><input type="hidden" name="new_status" value="investigating"><button type="submit" name="action" value="update_status" class="btn btn-xs btn-warning"><?php echo e(t('breach-alerts.start_investigation_btn')); ?></button></form>
                        <?php endif; ?>
                        <?php if ($alert['status'] === 'investigating'): ?>
                        <form method="POST" style="display:inline;" class="resolve-form"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="alert_id" value="<?php echo $alert['id']; ?>"><input type="hidden" name="new_status" value="resolved"><input type="hidden" name="resolution_notes" value=""><button type="submit" name="action" value="update_status" class="btn btn-xs btn-success"><?php echo e(t('breach-alerts.resolve_btn')); ?></button></form>
                        <?php endif; ?>
                        <?php if ($isAdmin): ?>
                        <form method="POST" style="display:inline;margin-left:auto;"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="alert_id" value="<?php echo $alert['id']; ?>"><button type="submit" name="action" value="delete_alert" class="btn btn-xs btn-danger" data-confirm="Permanently delete this alert?"><?php echo e(t('breach-alerts.delete_btn')); ?></button></form>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>

        </main>
    </div>

        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme["footer_logo_url"])): ?>
                            <a class="brand" href="index.php">
                                <img src="<?php echo e($theme["footer_logo_url"]); ?>" alt="Footer Logo" style="max-height: 45px;">
                            </a>
                        <?php endif; ?>
                        <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                    </div>
                    <p class="rights" style="margin: 0;">
                        <span><?php $cn = getAppConfig("company_name", ""); if ($cn) echo e($cn) . " "; ?>&copy;&nbsp;</span>
                        <span class="copyright-year"><?php echo date("Y"); ?></span><span>.&nbsp;</span>
                        <span><?php echo e(t('breach-alerts.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>
<?php require __DIR__ . '/includes/pages/breach-alerts/view/script.php'; ?>
</body>
</html>
