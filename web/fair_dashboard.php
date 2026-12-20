<?php
/**
 * FAIR Module Dashboard - Risk Analysis Home Base
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This is the landing page for the FAIR analysis module. Think of it as the
 * lobby of the risk analysis department -- it shows your recent analyses,
 * quick stats (total vendors, drafts, completed), and gives you quick links
 * to create new assessments, import CSV data, export your work, or view
 * detailed reports. It also has a nifty vendor search for admins and cyber folks.
 *
 * Features:
 * - Dashboard stats (total/draft/completed vendor analyses)
 * - Quick action buttons (new analysis, import CSV, export CSV)
 * - Action cards for the main FAIR workflows
 * - Recent analyses table with delete capability
 * - CSV export of all your FAIR analysis data (decrypted, of course)
 * - Vendor search type-ahead for admin/cyber_tprm users
 *
 * The CSV export here is the "full dump" version -- every field, every record,
 * all decrypted and ready for spreadsheet warriors to do their thing.
 */

require_once 'includes/init.php';
requireAuth();

// The usual lineup of singletons
$auth = Auth::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();
$acl = ACL::getInstance();

require __DIR__ . '/includes/pages/fair_dashboard/actions.php';

// Permission checks -- figure out what this user is allowed to see
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');

$showOnboarding = hasPermission('onboarding.create') ||
                  hasPermission('onboarding.read') ||
                  hasPermission('onboarding.read_own') ||
                  hasPermission('onboarding.read_assigned');

// Procurement-only users should not access the FAIR module at all
$isProcurement = hasGroup(['procurement', 'legal']);
$isCyberTPRM = hasGroup('cyber_tprm');
$isProcurementOnly = $isProcurement && !$isAdmin && !$isCyberTPRM;
if ($isProcurementOnly) {
    redirect('index.php');
}

// Does this user have any FAIR module access at all?
// If not, they shouldn't even be on this page, but we check anyway.
$hasFairAccess = hasPermission('analysis.create') ||
                 hasPermission('analysis.read') ||
                 hasGroup('cyber_tprm') ||
                 $isAdmin;

require __DIR__ . '/includes/pages/fair_dashboard/export.php';

$csrfToken = $security->getCSRFToken() ?? $security->generateCSRFToken();
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('fair_dashboard.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
    <!-- style.css removed - causes layout conflicts with custom page styling -->
<?php require __DIR__ . '/includes/pages/fair_dashboard/view/styles.php'; ?>
</head>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
        <!-- Top Bar with User Menu -->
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
            <?php $currentPage = 'fair'; include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <!-- Main Content Area -->
            <main class="main-content">
                <?php
                // Get stats for the dashboard
                $db = Database::getInstance();
                $userId = $user['id'];

                try {
                    // Use DISTINCT counts to show unique vendors, not total analyses
                    $totalAnalyses = $db->fetchOne(
                        'SELECT COUNT(DISTINCT vendor_name) as count FROM tprm_results WHERE user_id = :user_id',
                        [':user_id' => $userId]
                    );
                    $draftCount = $db->fetchOne(
                        'SELECT COUNT(DISTINCT vendor_name) as count FROM tprm_results WHERE user_id = :user_id AND status = :status',
                        [':user_id' => $userId, ':status' => 'draft']
                    );
                    $completedCount = $db->fetchOne(
                        'SELECT COUNT(DISTINCT vendor_name) as count FROM tprm_results WHERE user_id = :user_id AND status = :status',
                        [':user_id' => $userId, ':status' => 'completed']
                    );

                    // Get recent analyses (most recent per vendor)
                    $recentAnalyses = $db->fetchAll(
                        "SELECT r.id, r.vendor_name, r.status, r.risk_output, r.created_at, r.user_id
                         FROM tprm_results r
                         INNER JOIN (
                             SELECT vendor_name, MAX(id) as max_id
                             FROM tprm_results
                             WHERE user_id = :user_id
                             GROUP BY vendor_name
                         ) AS latest ON r.id = latest.max_id
                         ORDER BY r.created_at DESC",
                        [':user_id' => $userId]
                    );
                } catch (Exception $e) {
                    $totalAnalyses = ['count' => 0];
                    $draftCount = ['count' => 0];
                    $completedCount = ['count' => 0];
                    $recentAnalyses = [];
                }
                ?>

                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 20px;">
                    <h1 class="page-title" style="margin: 0;"><?php echo e(t('fair_dashboard.heading')); ?></h1>
                    <?php if ($isAdmin || hasGroup('cyber_tprm')): ?>
                    <div class="vendor-search-container" style="position: relative; min-width: 300px;">
                        <input
                            type="text"
                            id="vendorSearchInput"
                            placeholder="<?php echo e(t('fair_dashboard.search_placeholder')); ?>"
                            style="width: 100%; padding: 10px 40px 10px 15px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px; transition: all 0.2s;"
                            class="focus-ring"
                        >
                        <span style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: #000; font-size: 18px; opacity: 0.1; pointer-events: none; filter: grayscale(100%);">🔍</span>
                        <div id="vendorSearchResults" style="display: none; position: absolute; top: 100%; left: 0; right: 0; margin-top: 5px; background: white; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); max-height: 400px; overflow-y: auto; z-index: 1000;"></div>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <?php echo e($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
                </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-error">
                    <?php echo e($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
                </div>
                <?php endif; ?>

                <div class="stats-row">
                    <a href="fair_results.php" class="stat-card">
                        <div class="number"><?php echo $totalAnalyses['count'] ?? 0; ?></div>
                        <div class="label"><?php echo e(t('fair_dashboard.total_vendors')); ?></div>
                    </a>
                    <a href="fair_results.php?status=draft" class="stat-card">
                        <div class="number"><?php echo $draftCount['count'] ?? 0; ?></div>
                        <div class="label"><?php echo e(t('fair_dashboard.draft_vendors')); ?></div>
                    </a>
                    <a href="fair_results.php?status=completed" class="stat-card">
                        <div class="number"><?php echo $completedCount['count'] ?? 0; ?></div>
                        <div class="label"><?php echo e(t('fair_dashboard.completed_vendors')); ?></div>
                    </a>
                </div>

                <!-- Quick Actions -->
                <div class="quick-actions" style="display: flex; gap: 12px; margin-bottom: 30px; flex-wrap: wrap;">
                    <a href="fair-analysis.php" class="btn btn-primary">
                        <span>➕</span> <?php echo e(t('fair_dashboard.btn_new_analysis')); ?>
                    </a>
                    <a href="fair_import-analysis.php" class="btn btn-success">
                        <span>📥</span> <?php echo e(t('fair_dashboard.btn_import_csv')); ?>
                    </a>
                    <a href="?export_csv=1" class="btn btn-info">
                        <span>📤</span> <?php echo e(t('fair_dashboard.btn_export_csv')); ?>
                    </a>
                </div>

                <div class="action-grid">
                    <a href="fair-analysis.php" class="action-card">
                        <div class="icon"><img src="app/icons/bar-chart-square-02.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('fair_dashboard.card_new_title')); ?></h3>
                        <p><?php echo e(t('fair_dashboard.card_new_desc')); ?></p>
                    </a>

                    <a href="reports.php" class="action-card">
                        <div class="icon"><img src="app/icons/file-03.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('fair_dashboard.card_reports_title')); ?></h3>
                        <p><?php echo e(t('fair_dashboard.card_reports_desc')); ?></p>
                    </a>

                    <a href="fair_import-analysis.php" class="action-card">
                        <div class="icon"><img src="app/icons/upload-cloud-01.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('fair_dashboard.card_import_title')); ?></h3>
                        <p><?php echo e(t('fair_dashboard.card_import_desc')); ?></p>
                    </a>
                </div>

                <!-- Recent Analyses -->
                <?php if (!empty($recentAnalyses)): ?>
                <div class="recent-section">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; gap: 15px;">
                        <h2 style="margin: 0;"><?php echo e(t('fair_dashboard.recent_heading')); ?></h2>
                        <input
                            type="text"
                            id="recentAnalysesSearch"
                            placeholder="<?php echo e(t('fair_dashboard.recent_search_placeholder')); ?>"
                            style="padding: 8px 15px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px; transition: all 0.2s; min-width: 200px;"
                            class="focus-ring"
                        >
                        <a href="reports.php" style="color: var(--theme-button-color); text-decoration: none; font-size: 13px; font-weight: 500; white-space: nowrap;"><?php echo e(t('fair_dashboard.view_all')); ?> →</a>
                    </div>
                    <table class="recent-table">
                        <thead>
                            <tr>
                                <th><?php echo e(t('fair_dashboard.th_vendor_name')); ?></th>
                                <th><?php echo e(t('fair_dashboard.th_status')); ?></th>
                                <th><?php echo e(t('fair_dashboard.th_risk_level')); ?></th>
                                <th><?php echo e(t('fair_dashboard.th_created')); ?></th>
                                <th><?php echo e(t('fair_dashboard.th_actions')); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $riskColors = [
                                'Very Low' => '#28a745',
                                'Low' => '#5cb85c',
                                'Medium' => '#ffc107',
                                'High' => '#ff9800',
                                'Very High' => '#ff5722',
                                'Critical' => '#dc3545'
                            ];
                            foreach ($recentAnalyses as $analysis):
                            ?>
                                <tr>
                                    <td><strong><?php echo e($analysis['vendor_name']); ?></strong></td>
                                    <td>
                                        <?php if ($analysis['status'] === 'completed'): ?>
                                            <span style="color: #28a745;">✓ <?php echo e(t('fair_dashboard.status_completed')); ?></span>
                                        <?php else: ?>
                                            <span style="color: #ffc107;">⚠ <?php echo e(t('fair_dashboard.status_draft')); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($analysis['risk_output'])): ?>
                                            <span style="color: <?php echo $riskColors[$analysis['risk_output']] ?? '#666'; ?>; font-weight: bold;">
                                                <?php echo e($analysis['risk_output']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #999;"><?php echo e(t('fair_dashboard.na')); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($analysis['created_at'])); ?></td>
                                    <td style="white-space: nowrap;">
                                        <a href="view-result.php?id=<?php echo $analysis['id']; ?>" style="color: #ff6543; text-decoration: none; font-weight: 500; margin-right: 12px;"><?php echo e(t('fair_dashboard.view')); ?> →</a>
                                        <?php if ($isAdmin || $analysis['user_id'] == $user['id']): ?>
                                        <form method="POST" style="display: inline;" data-confirm="Are you sure you want to delete this analysis for <?php echo e($analysis['vendor_name']); ?>? This action cannot be undone.">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="delete_id" value="<?php echo $analysis['id']; ?>">
                                            <button type="submit" class="btn-delete">🗑 <?php echo e(t('fair_dashboard.delete')); ?></button>
                                        </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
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
                        <span>All Rights Reserved</span>
                    </p>
                </div>
            </div>
        </footer>
    </div>
    <script nonce="<?php echo cspNonce(); ?>">
    (function() {
        var input = document.getElementById('recentAnalysesSearch');
        if (!input) return;
        var tbody = input.closest('.recent-section').querySelector('.recent-table tbody');
        if (!tbody) return;
        input.addEventListener('keyup', function() {
            var filter = this.value.toLowerCase();
            var rows = tbody.querySelectorAll('tr');
            for (var i = 0; i < rows.length; i++) {
                var vendorCell = rows[i].querySelector('td');
                if (!vendorCell) continue;
                var text = vendorCell.textContent.toLowerCase();
                rows[i].style.display = text.indexOf(filter) !== -1 ? '' : 'none';
            }
        });
    })();
    </script>
    <script src="app/js/vendor-search.js?v=2.5.5b"></script>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
