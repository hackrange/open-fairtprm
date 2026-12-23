<?php
/**
 * Vendor Annual Reviews List - The Nagging Dashboard
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This is command central for keeping tabs on which vendors are due for their
 * annual checkup. Think of it as a dentist's appointment reminder system, but
 * for vendor risk management. It shows you who's overdue (red), who's coming
 * up soon (orange), and who's recently been taken care of (green). Stakeholders
 * only see their own vendors, while admins get the full buffet. Features filter
 * tabs, search, and a full sidebar navigation because this is a real page, not
 * some stripped-down form.
 */

// Boot up the app with error handling -- if init fails, at least tell us why
try {
    require_once 'includes/init.php';
    requireAuth();
} catch (Exception $e) {
    error_log("Initialization error: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    die("An application error occurred. Please contact the administrator.");
}

// The usual singleton party
$auth = Auth::getInstance();
$db = Database::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();

require __DIR__ . '/includes/pages/vendor-annual-reviews-list/data.php';
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title>Annual Vendor Reviews - TPRM</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
<?php require __DIR__ . '/includes/pages/vendor-annual-reviews-list/view/styles.php'; ?>
</head>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
        <!-- Top Bar -- welcome message and quick links -->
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
            <?php $currentPage = 'annual_reviews'; include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <!-- =============================================================
                 MAIN CONTENT AREA
                 The actual review list with filter tabs, search, and table.
                 Filter tabs show counts so you know what needs attention.
                 ============================================================= -->
            <main class="main-content">
                <div class="page-header-row">
                    <div>
                        <h1 class="page-title"><?php echo e(t('vendor-annual-reviews-list.page_title')); ?></h1>
                        <p class="page-subtitle"><?php echo e(t('vendor-annual-reviews-list.page_subtitle')); ?></p>
                    </div>
                </div>

                <?php // Success/error banners from redirects ?>
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success"><?php echo e($success); ?></div>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>

                <!-- Filter tabs and search bar -- the command center -->
                <div class="filter-bar">
                    <div class="filter-tabs">
                        <a href="?filter=overdue" class="filter-tab <?php echo $statusFilter === 'overdue' ? 'active' : ''; ?>">
                            <?php echo e(t('vendor-annual-reviews-list.filter_overdue')); ?>
                            <span class="count"><?php echo $overdueCount; ?></span>
                        </a>
                        <a href="?filter=due_soon" class="filter-tab <?php echo $statusFilter === 'due_soon' ? 'active' : ''; ?>">
                            <?php echo e(t('vendor-annual-reviews-list.filter_due_soon')); ?>
                            <span class="count"><?php echo $dueSoonCount; ?></span>
                        </a>
                        <a href="?filter=all" class="filter-tab <?php echo $statusFilter === 'all' ? 'active' : ''; ?>">
                            <?php echo e(t('vendor-annual-reviews-list.filter_all')); ?>
                            <span class="count"><?php echo $totalActionableCount; ?></span>
                        </a>
                        <a href="?filter=completed" class="filter-tab <?php echo $statusFilter === 'completed' ? 'active' : ''; ?>">
                            <?php echo e(t('vendor-annual-reviews-list.filter_completed')); ?>
                            <span class="count"><?php echo $completedRecentCount; ?></span>
                        </a>
                    </div>

                    <form method="GET" class="search-bar">
                        <input type="hidden" name="filter" value="<?php echo e($statusFilter); ?>">
                        <input type="text" name="search" placeholder="<?php echo e(t('vendor-annual-reviews-list.search_placeholder')); ?>"
                               value="<?php echo e($searchQuery); ?>">
                        <button type="submit"><?php echo e(t('vendor-annual-reviews-list.search')); ?></button>
                    </form>
                </div>

                <?php if (empty($requests)): ?>
                    <!-- Empty state -- different messages for each filter tab -->
                    <div class="empty-state">
                        <h3><?php echo e(t('vendor-annual-reviews-list.empty_title')); ?></h3>
                        <p>
                            <?php if ($statusFilter === 'overdue'): ?>
                                <?php echo e(t('vendor-annual-reviews-list.empty_overdue')); ?>
                            <?php elseif ($statusFilter === 'due_soon'): ?>
                                <?php echo e(t('vendor-annual-reviews-list.empty_due_soon')); ?>
                            <?php elseif ($statusFilter === 'completed'): ?>
                                <?php echo e(t('vendor-annual-reviews-list.empty_completed')); ?>
                            <?php else: ?>
                                <?php echo e(t('vendor-annual-reviews-list.empty_all')); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                <?php else: ?>
                    <!-- The review table -- vendor name, stakeholders, last review, status, actions -->
                    <table class="reviews-table">
                        <thead>
                            <tr>
                                <th><?php echo e(t('vendor-annual-reviews-list.th_vendor_name')); ?></th>
                                <th><?php echo e(t('vendor-annual-reviews-list.th_stakeholders')); ?></th>
                                <th><?php echo e(t('vendor-annual-reviews-list.th_last_review')); ?></th>
                                <th><?php echo e(t('vendor-annual-reviews-list.th_review_status')); ?></th>
                                <th><?php echo e(t('vendor-annual-reviews-list.th_actions')); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $request): ?>
                                <tr>
                                    <td>
                                        <div class="vendor-name">
                                            <?php echo e($request['vendor_name']); ?>
                                        </div>
                                        <div class="vendor-type">
                                            <?php echo e($request['vendor_type'] ?? 'N/A'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="meta-info">
                                            <?php echo e(getStakeholderNames($request['stakeholders'])); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="meta-info">
                                            <?php if (!empty($request['last_review_date'])): ?>
                                                <?php echo date('M j, Y', strtotime($request['last_review_date'])); ?>
                                            <?php elseif (!empty($request['submitted_at'])): ?>
                                                <?php echo e(t('vendor-annual-reviews-list.approved_date', date('M j, Y', strtotime($request['submitted_at'])))); ?>
                                            <?php else: ?>
                                                <?php echo e(t('vendor-annual-reviews-list.never_reviewed')); ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $request['review_status']['class']; ?>">
                                            <?php echo e($request['review_status']['label']); ?>
                                        </span>
                                    </td>
                                    <td class="action-links">
                                        <?php if ($canCreate): ?>
                                            <a href="vendor-annual-review.php?id=<?php echo $request['id']; ?>"><?php echo e(t('vendor-annual-reviews-list.complete_review')); ?></a>
                                        <?php endif; ?>
                                        <?php if (!$isStakeholderOnly): ?>
                                        <a href="vendor-annual-review-history.php?id=<?php echo $request['id']; ?>"><?php echo e(t('vendor-annual-reviews-list.view_history')); ?></a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </main>
        </div>

        <!-- Footer -- copyright and logo -->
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
                        <span><?php echo e(t('vendor-annual-reviews-list.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
