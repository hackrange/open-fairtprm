<?php
/**
 * Vendor Domains - Subdomain Security Scores
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Shows all subdomains/domains discovered via UpGuard's /vendor/domains endpoint.
 * Search by vendor name or domain to view the full attack surface for any
 * monitored vendor.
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
    die('Access denied. You do not have permission to view vendor domain data.');
}

require_once __DIR__ . '/includes/classes/SRSService.php';
$srsService = new SRSService();

// Check if feature is enabled
if (!$srsService->isVendorDomainsEnabled()) {
    http_response_code(403);
    die('Vendor Domains feature is not enabled. An administrator can enable it in the settings of the outside rating provider under Admin &gt; SRS.');
}

require __DIR__ . '/includes/pages/vendor-domains/data.php';

require __DIR__ . '/includes/pages/vendor-domains/export.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo e($displayName); ?> - TPRM</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php require __DIR__ . '/includes/pages/vendor-domains/view/styles.php'; ?>
</head>
<body>
    <div class="page">
        <div class="top-bar">
            <div class="user-menu">
                <span style="font-size: 13px; color: #666;">
                    <?php echo e($user['full_name'] ?? $user['email']); ?>
                </span>
                <?php if ($isAdmin): ?>
                <a href="admin.php?section=srs" class="btn-configure"><?php echo e(t('vendor-domains.configure')); ?></a>
                <?php endif; ?>
                <a href="index.php"><?php echo e(t('vendor-domains.dashboard')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <?php $currentPage = 'vendor_domains'; include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <main class="main-content">
                <!-- Page Header -->
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 25px; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <h1 class="page-title" style="margin: 0 0 5px 0;"><?php echo e($displayName); ?></h1>
                        <p style="margin: 0; color: #6b7280; font-size: 14px;"><?php echo e(t('vendor-domains.subtitle')); ?></p>
                    </div>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <a href="?export=csv<?php echo !empty($searchQuery) ? '&search=' . urlencode($searchQuery) : ''; ?>&status=<?php echo urlencode($statusFilter); ?>" class="btn-clear" style="background: #6b7280; color: white; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 13px;"><?php echo e(t('vendor-domains.export_csv')); ?></a>
                    </div>
                </div>

                <!-- Stat Cards -->
                <div class="stat-cards">
                    <div class="stat-card">
                        <div class="stat-label"><?php echo e(t('vendor-domains.stat_total_domains')); ?></div>
                        <div class="stat-value"><?php echo number_format($totalDomains); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label"><?php echo e(t('vendor-domains.stat_active_domains')); ?></div>
                        <div class="stat-value" style="color: #059669;"><?php echo number_format($activeDomains); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label"><?php echo e(t('vendor-domains.stat_avg_score')); ?></div>
                        <div class="stat-value" style="color: <?php echo getScoreColor4p($avgScore); ?>;"><?php echo displayScore4p($avgScore, $upguardDisplayMode, $upguardMaxScore); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label"><?php echo e(t('vendor-domains.stat_vendors')); ?></div>
                        <div class="stat-value"><?php echo number_format($uniqueVendors); ?></div>
                    </div>
                </div>

                <!-- Search -->
                <form method="GET" class="search-bar">
                    <input type="text" name="search" placeholder="<?php echo e(t('vendor-domains.search_placeholder')); ?>" value="<?php echo e($searchQuery); ?>" autofocus>
                    <select name="status" style="padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; background: white;">
                        <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>><?php echo e(t('vendor-domains.status_active')); ?></option>
                        <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>><?php echo e(t('vendor-domains.status_inactive')); ?></option>
                        <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>><?php echo e(t('vendor-domains.status_all')); ?></option>
                    </select>
                    <button type="submit" class="btn-search"><?php echo e(t('vendor-domains.btn_search')); ?></button>
                    <?php if (!empty($searchQuery) || $statusFilter !== 'active'): ?>
                    <a href="vendor-domains.php" class="btn-clear"><?php echo e(t('vendor-domains.btn_clear')); ?></a>
                    <?php endif; ?>
                </form>

                <?php if (!empty($searchQuery)): ?>
                <div style="margin-bottom: 15px; font-size: 14px; color: #6b7280;">
                    Showing <?php echo number_format($totalDomains); ?> result<?php echo $totalDomains !== 1 ? 's' : ''; ?> for &ldquo;<strong><?php echo e($searchQuery); ?></strong>&rdquo;
                </div>
                <?php endif; ?>

                <?php if ($totalDomains === 0): ?>
                <div class="empty-state">
                    <div class="icon"><img src="app/icons/globe-01.svg" alt="" width="32" height="32"></div>
                    <?php if (!empty($searchQuery)): ?>
                    <h3><?php echo e(t('vendor-domains.no_results_found')); ?></h3>
                    <p><?php echo e(t('vendor-domains.no_results_hint')); ?></p>
                    <?php else: ?>
                    <h3><?php echo e(t('vendor-domains.no_domain_data')); ?></h3>
                    <p><?php echo e(t('vendor-domains.no_domain_data_hint')); ?></p>
                    <?php endif; ?>
                </div>
                <?php else: ?>

                <!-- Data Table -->
                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th><a href="<?php echo Pagination::buildSortUrl('vendor_name', $sortColumn, $sortOrder); ?>"><?php echo e(t('vendor-domains.col_vendor')); ?><?php echo Pagination::getSortIndicator('vendor_name', $sortColumn, $sortOrder); ?></a></th>
                                <th><a href="<?php echo Pagination::buildSortUrl('parent_domain', $sortColumn, $sortOrder); ?>"><?php echo e(t('vendor-domains.col_parent_domain')); ?><?php echo Pagination::getSortIndicator('parent_domain', $sortColumn, $sortOrder); ?></a></th>
                                <th><a href="<?php echo Pagination::buildSortUrl('subdomain', $sortColumn, $sortOrder); ?>"><?php echo e(t('vendor-domains.col_subdomain')); ?><?php echo Pagination::getSortIndicator('subdomain', $sortColumn, $sortOrder); ?></a></th>
                                <th><a href="<?php echo Pagination::buildSortUrl('score', $sortColumn, $sortOrder); ?>"><?php echo e(t('vendor-domains.col_score')); ?><?php echo Pagination::getSortIndicator('score', $sortColumn, $sortOrder); ?></a></th>
                                <th><a href="<?php echo Pagination::buildSortUrl('score_grade', $sortColumn, $sortOrder); ?>"><?php echo e(t('vendor-domains.col_grade')); ?><?php echo Pagination::getSortIndicator('score_grade', $sortColumn, $sortOrder); ?></a></th>
                                <th><a href="<?php echo Pagination::buildSortUrl('is_active', $sortColumn, $sortOrder); ?>"><?php echo e(t('vendor-domains.col_status')); ?><?php echo Pagination::getSortIndicator('is_active', $sortColumn, $sortOrder); ?></a></th>
                                <th><a href="<?php echo Pagination::buildSortUrl('last_scanned', $sortColumn, $sortOrder); ?>"><?php echo e(t('vendor-domains.col_last_scanned')); ?><?php echo Pagination::getSortIndicator('last_scanned', $sortColumn, $sortOrder); ?></a></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paginatedRisks as $risk): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($risk['vendor_id'])): ?>
                                    <a href="vendor-srs-details.php?id=<?php echo (int)$risk['vendor_id']; ?>" style="color: var(--theme-button-color); text-decoration: none; font-weight: 500;"><?php echo e($risk['vendor_name'] ?? 'Unknown'); ?></a>
                                    <?php else: ?>
                                    <?php echo e($risk['vendor_name'] ?? 'Unknown'); ?>
                                    <?php endif; ?>
                                </td>
                                <td class="domain-cell"><?php echo e($risk['parent_domain'] ?? $risk['vendor_domain']); ?></td>
                                <td class="domain-cell"><?php echo e($risk['subdomain']); ?></td>
                                <td>
                                    <?php if ($risk['score'] !== null): ?>
                                    <span style="font-weight: 600; color: <?php echo getScoreColor4p((int)$risk['score']); ?>;">
                                        <?php echo displayScore4p((int)$risk['score'], $upguardDisplayMode, $upguardMaxScore); ?>
                                    </span>
                                    <?php else: ?>
                                    <span style="color: #9ca3af;">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($risk['score_grade'])): ?>
                                    <span class="grade-badge" style="background: <?php echo getGradeBadgeColor4p($risk['score_grade']); ?>;">
                                        <?php echo e($risk['score_grade']); ?>
                                    </span>
                                    <?php else: ?>
                                    <span style="color: #9ca3af;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($risk['is_active']): ?>
                                    <span class="status-badge status-active"><?php echo e(t('vendor-domains.badge_active')); ?></span>
                                    <?php else: ?>
                                    <span class="status-badge status-inactive"><?php echo e(t('vendor-domains.badge_inactive')); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size: 13px; color: #6b7280;">
                                    <?php echo $risk['last_scanned'] ? date('M j, Y', strtotime($risk['last_scanned'])) : '—'; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php Pagination::renderControls($pg, 'domains'); ?>
                <?php endif; ?>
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
                        <span><?php echo e(t('vendor-domains.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>

    <script nonce="<?php echo cspNonce(); ?>">
        document.addEventListener('change', function(e) {
            if (e.target.matches('[data-action="changePerPage"]')) {
                const params = new URLSearchParams(window.location.search);
                params.set('per_page', e.target.value);
                params.delete('page');
                window.location.href = '?' + params.toString();
            }
        });
    </script>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
