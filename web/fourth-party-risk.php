<?php
/**
 * 4th Party Risk - Technology Inventory & Supply Chain Analysis
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * When a vulnerability is announced in a product like Adobe AEM, CloudFlare, or Apache,
 * you need to instantly know which vendors in your portfolio are affected.
 *
 * Two search modes:
 *   - Search by Vendor Domain — see all technologies a vendor uses
 *   - Search by Technology — see all vendors using that technology (blast radius)
 *
 * Default view: Technology Concentration dashboard showing top technologies ranked
 * by vendor count, each clickable to drill down.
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
$isSuperAdmin = Session::getInstance()->get('is_super_admin');
$isAuditor = $acl->hasGroup('auditor');

if (!$isAdmin && !$isCyberTPRM && !$isSuperAdmin && !$isAuditor) {
    accessDeniedPage(t('fourth-party-risk.access_denied'));
}

require_once __DIR__ . '/includes/classes/ShodanService.php';
require_once __DIR__ . '/includes/classes/SRSService.php';
require_once __DIR__ . '/includes/classes/Pagination.php';
require_once __DIR__ . '/includes/classes/VendorAssessmentService.php';
$shodanService = new ShodanService();
$srsService = new SRSService();

// Get display names for source columns
$shodanDisplayName = $shodanService->getScoringConfig()['display_name'] ?? 'Shodan';
$upguardDisplayName = $srsService->getScoringConfig()['display_name'];
$showOutside = $srsService->hasOutsideRatings();

$techTableExists = $shodanService->hasTechnologiesTable();

require __DIR__ . '/includes/pages/fourth-party-risk/actions.php';
require_once __DIR__ . '/includes/partials/fourth-party-dns.php';
require __DIR__ . '/includes/pages/fourth-party-risk/dns-actions.php';

// Generate CSRF token for the page (after POST validation so it doesn't invalidate the submitted token)
$csrfToken = $security->generateCSRFToken();

require __DIR__ . '/includes/pages/fourth-party-risk/data.php';

$spView = ($_GET['view'] ?? '') === 'dns' ? 'dns' : '';
require __DIR__ . '/includes/pages/fourth-party-risk/dns-data.php';

require __DIR__ . '/includes/pages/fourth-party-risk/export-csv.php';

// Helper: render CVE badges from JSON or array
function renderCveBadges($cvesRaw): string {
    $cves = [];
    if (is_string($cvesRaw) && !empty($cvesRaw)) {
        $cves = json_decode($cvesRaw, true) ?: [];
    } elseif (is_array($cvesRaw)) {
        $cves = $cvesRaw;
    }
    if (empty($cves)) return '<span style="font-size:11px;color:#9ca3af;">-</span>';

    $sevColors = ['critical'=>'#991b1b','high'=>'#c2410c','medium'=>'#b45309','low'=>'#166534','unknown'=>'#6b7280'];
    $sevBgs = ['critical'=>'#fef2f2','high'=>'#fff7ed','medium'=>'#fffbeb','low'=>'#f0fdf4','unknown'=>'#f3f4f6'];
    $html = '';
    $shown = array_slice($cves, 0, 3);
    foreach ($shown as $c) {
        $id = $c['id'] ?? '';
        $sev = $c['severity'] ?? 'unknown';
        $cvss = $c['cvss'] ?? 'N/A';
        $bg = $sevBgs[$sev] ?? '#f3f4f6';
        $fg = $sevColors[$sev] ?? '#6b7280';
        $html .= '<a href="https://nvd.nist.gov/vuln/detail/' . urlencode($id) . '" target="_blank" rel="noopener" '
            . 'style="display:inline-block;padding:1px 6px;border-radius:8px;font-size:9px;font-weight:600;margin:1px 2px;'
            . 'background:' . $bg . ';color:' . $fg . ';text-decoration:none;" '
            . 'title="CVSS: ' . e((string)$cvss) . ' (' . e($sev) . ')">' . e($id) . '</a>';
    }
    if (count($cves) > 3) {
        $html .= '<span style="font-size:9px;color:#6b7280;margin-left:2px;">+' . (count($cves) - 3) . ' more</span>';
    }
    return $html;
}
?>
<?php require __DIR__ . '/includes/pages/fourth-party-risk/view/head.php'; ?>
<body>
    <div class="page">
        <header class="top-bar">
            <span style="margin-right:auto;font-size:14px;color:#333;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name'] ?? ''); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?>
                <a href="admin.php" class="btn-configure"><?php echo e(t('fourth-party-risk.admin')); ?></a>
                <?php endif; ?>
                <a href="?export=csv<?php echo $searchMode === 'subprocessors' ? e('&mode=subprocessors' . ($spView === 'dns' ? '&view=dns&' . http_build_query($fpFilter) : '&sp_q=' . urlencode($spSearchFilter))) : (!empty($searchQuery) ? '&mode=' . urlencode($searchMode) . '&q=' . urlencode($searchQuery) : ''); ?>"><?php echo e(t('fourth-party-risk.export_csv')); ?></a>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </header>

        <div class="main-layout">
            <?php $currentPage = ($searchMode === 'subprocessors') ? 'subprocessors' : (($searchMode === 'cve') ? 'cve_search' : '4th_party'); include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <main class="main-content">

                <?php if ($searchMode === 'cve'): ?>
                <!-- ============================================================ -->
                <!-- CVE SEARCH MODE -->
                <!-- ============================================================ -->
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 25px; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <h1 class="page-title" style="margin: 0 0 5px 0;"><?php echo e(t('fourth-party-risk.cve_search')); ?></h1>
                        <p style="margin: 0; color: #6b7280; font-size: 14px;"><?php echo e(t('fourth-party-risk.cve_search_desc')); ?></p>
                    </div>
                    <button type="button" id="massWaiveBtn" style="padding: 10px 20px; background: #7c3aed; color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; white-space: nowrap;"><?php echo e(t('fourth-party-risk.mass_waive_cves')); ?></button>
                </div>

                <?php if (!empty($massWaiveMessage)): ?>
                <div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; padding: 12px 16px; margin-bottom: 15px; font-size: 13px; color: #166534;">
                    <?php echo e($massWaiveMessage); ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($massWaiveError)): ?>
                <div style="background: #fef2f2; border: 1px solid #fca5a5; border-radius: 8px; padding: 12px 16px; margin-bottom: 15px; font-size: 13px; color: #991b1b;">
                    <?php echo e($massWaiveError); ?>
                </div>
                <?php endif; ?>

                <div class="search-section">
                    <div class="search-row">
                        <div class="search-box" style="max-width: 600px;">
                            <label><?php echo e(t('fourth-party-risk.search_cve_label')); ?></label>
                            <form method="get" class="search-input-row">
                                <input type="hidden" name="mode" value="cve">
                                <input type="text" name="q" placeholder="<?php echo e(t('fourth-party-risk.search_cve_placeholder')); ?>" value="<?php echo $searchMode === 'cve' ? e($searchQuery) : ''; ?>" autofocus>
                                <button type="submit" class="btn-search"><?php echo e(t('fourth-party-risk.search')); ?></button>
                                <?php if (!empty($searchQuery) && $searchMode === 'cve'): ?>
                                <a href="?mode=cve" style="font-size: 12px; color: #6b7280; text-decoration: none; white-space: nowrap; align-self: center;"><?php echo e(t('fourth-party-risk.clear')); ?></a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                    <p style="margin: 10px 0 0 0; font-size: 12px; color: #9ca3af;"><?php echo e(t('fourth-party-risk.cve_search_source_note_prefix')); ?><?php echo e($shodanDisplayName); ?><?php if ($showOutside) echo ' / ' . e($upguardDisplayName); ?><?php echo e(t('fourth-party-risk.cve_search_source_note_suffix')); ?></p>
                </div>

                <?php elseif ($searchMode === 'subprocessors'): ?>
<?php if ($spView === 'dns') require __DIR__ . '/includes/pages/fourth-party-risk/view/dns-services.php';
else require __DIR__ . '/includes/pages/fourth-party-risk/view/subprocessors.php'; ?>

                <?php else: ?>
                <!-- ============================================================ -->
                <!-- 4TH PARTY RISK MODE (default) -->
                <!-- ============================================================ -->
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 25px; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <h1 class="page-title" style="margin: 0 0 5px 0;"><?php echo e(t('fourth-party-risk.heading')); ?></h1>
                        <p style="margin: 0; color: #6b7280; font-size: 14px;"><?php echo e(t('fourth-party-risk.subheading')); ?></p>
                    </div>
                </div>

                <!-- Stats Cards -->
                <?php
                $totalTech = count($concentrationRaw);
                $totalVendorCount = 0;
                $topTech = !empty($concentrationRaw) ? $concentrationRaw[0]['technology_name'] : '-';
                $categories = [];
                foreach ($concentrationRaw as $c) {
                    $totalVendorCount += (int)$c['vendor_count'];
                    foreach (explode(',', $c['technology_category']) as $cat) {
                        $categories[trim($cat)] = true;
                    }
                }
                ?>
                <div class="stat-cards">
                    <div class="stat-card">
                        <div class="stat-label"><?php echo e(t('fourth-party-risk.unique_technologies')); ?></div>
                        <div class="stat-value"><?php echo $totalTech; ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label"><?php echo e(t('fourth-party-risk.technology_categories')); ?></div>
                        <div class="stat-value"><?php echo count($categories); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label"><?php echo e(t('fourth-party-risk.most_common')); ?></div>
                        <div class="stat-value" style="font-size: 18px;"><?php echo e($topTech); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label"><?php echo e(t('fourth-party-risk.total_detections')); ?></div>
                        <div class="stat-value"><?php echo $totalVendorCount; ?></div>
                    </div>
                </div>

                <!-- Dual Search -->
                <div class="search-section">
                    <div class="search-row">
                        <div class="search-box">
                            <label><?php echo e(t('fourth-party-risk.search_vendor_label')); ?></label>
                            <form method="get" class="search-input-row">
                                <input type="hidden" name="mode" value="vendor">
                                <input type="text" name="q" placeholder="<?php echo e(t('fourth-party-risk.search_vendor_placeholder')); ?>" value="<?php echo $searchMode === 'vendor' ? e($searchQuery) : ''; ?>">
                                <button type="submit" class="btn-search"><?php echo e(t('fourth-party-risk.search')); ?></button>
                                <?php if ($searchMode === 'vendor'): ?>
                                <a href="fourth-party-risk.php" style="font-size: 12px; color: #6b7280; text-decoration: none; white-space: nowrap; align-self: center;"><?php echo e(t('fourth-party-risk.clear')); ?></a>
                                <?php endif; ?>
                            </form>
                        </div>
                        <div class="search-box">
                            <label><?php echo e(t('fourth-party-risk.search_tech_label')); ?></label>
                            <form method="get" class="search-input-row">
                                <input type="hidden" name="mode" value="technology">
                                <input type="text" name="q" id="techSearchInput" placeholder="<?php echo e(t('fourth-party-risk.search_tech_placeholder')); ?>" value="<?php echo $searchMode === 'technology' ? e($searchQuery) : ''; ?>" list="techSuggestions" autocomplete="off">
                                <datalist id="techSuggestions">
                                    <?php foreach ($techSuggestions as $s): ?>
                                    <option value="<?php echo e($s); ?>">
                                    <?php endforeach; ?>
                                </datalist>
                                <button type="submit" class="btn-search"><?php echo e(t('fourth-party-risk.search')); ?></button>
                                <?php if ($searchMode === 'technology'): ?>
                                <a href="fourth-party-risk.php" style="font-size: 12px; color: #6b7280; text-decoration: none; white-space: nowrap; align-self: center;"><?php echo e(t('fourth-party-risk.clear')); ?></a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

<?php require __DIR__ . '/includes/pages/fourth-party-risk/view/results.php'; ?>

<?php if ($spView !== 'dns' || $searchMode !== 'subprocessors') require __DIR__ . '/includes/pages/fourth-party-risk/view/concentration.php'; ?>

            </main>
        </div>

<?php require __DIR__ . '/includes/pages/fourth-party-risk/view/modals.php'; ?>

        <footer class="footer">
            <div class="footer-content" style="justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <?php if (!empty($theme['footer_logo_url'])): ?>
                        <a href="index.php">
                            <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="Footer Logo" style="max-height: 45px;">
                        </a>
                    <?php endif; ?>
                    <span style="color: rgba(255,255,255,0.5); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                </div>
                <p style="margin: 0; font-size: 13px; color: rgba(255,255,255,0.7);">
                    <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                    <span class="copyright-year"><?php echo date('Y'); ?></span><span>.&nbsp;</span>
                    <span><?php echo e(t('fourth-party-risk.all_rights_reserved')); ?></span>
                </p>
            </div>
        </footer>
    </div>

<?php require __DIR__ . '/includes/pages/fourth-party-risk/view/script-filters.php'; ?>
<?php require __DIR__ . '/includes/pages/fourth-party-risk/view/script-assign.php'; ?>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
