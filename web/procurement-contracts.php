<?php
/**
 * Procurement Contracts - Contract Management & Expiration Inbox
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * A dedicated page for procurement, admin, and cyber TPRM users to manage
 * all contract-type documents across vendors. Features an expiration inbox
 * at the top highlighting contracts that are expiring soon or already expired,
 * plus a full sortable/filterable table of all contracts below.
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$db = Database::getInstance();
$acl = ACL::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();

// Permission gate: admin, procurement, cyber_tprm only
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isProcurement = hasGroup(['procurement', 'legal']);
$isCyberTPRM = hasGroup('cyber_tprm');
$isAuditor = hasGroup('auditor');
$isStakeholderGroup = hasGroup('stakeholder');
$isStakeholderOnly = $isStakeholderGroup && !$isAdmin && !$isProcurement && !$isCyberTPRM && !$isAuditor;

if (!$isAdmin && !$isProcurement && !$isCyberTPRM && !$isAuditor) {
    http_response_code(403);
    die(e(t('procurement-contracts.access_denied')));
}

require __DIR__ . '/includes/pages/procurement-contracts/data.php';
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title>Procurement Contracts - TPRM</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php require __DIR__ . '/includes/pages/procurement-contracts/view/styles.php'; ?>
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
            <!-- Sidebar Navigation -->
            <?php $currentPage = 'contracts'; include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <!-- Main Content -->
            <main class="main-content">
                <div class="page-header-row">
                    <h1 class="page-title"><?php echo e(t('procurement-contracts.page_title')); ?></h1>
                    <div class="vendor-search-container" style="position: relative; min-width: 300px;">
                        <input
                            type="text"
                            id="vendorSearchInput"
                            placeholder="<?php echo e(t('procurement-contracts.search_vendors_placeholder')); ?>"
                            class="focus-ring"
                            style="width: 100%; padding: 10px 40px 10px 15px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px; transition: all 0.2s;"
                            data-link-base="vendor-onboarding.php"
                        >
                        <span style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: #000; font-size: 18px; opacity: 0.1; pointer-events: none; filter: grayscale(100%);">&#128269;</span>
                        <div id="vendorSearchResults" style="display: none; position: absolute; top: 100%; left: 0; right: 0; margin-top: 5px; background: white; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); max-height: 400px; overflow-y: auto; z-index: 1000;"></div>
                    </div>
                </div>

                <!-- Expiring Contracts Inbox -->
                <?php if (!empty($expiringContracts)): ?>
                <div class="inbox-section">
                    <div class="inbox-title">
                        <?php echo e(t('procurement-contracts.expiring_inbox')); ?>
                        <span class="count-badge"><?php echo count($expiringContracts); ?></span>
                    </div>
                    <div class="inbox-cards">
                        <?php foreach ($expiringContracts as $ec):
                            $days = $ec['days_until_expiry'];
                            if ($days < 0) {
                                $urgencyClass = 'expired';
                                $badgeText = abs($days) . 'd overdue';
                            } elseif ($days <= 30) {
                                $urgencyClass = 'urgent';
                                $badgeText = $days . 'd remaining';
                            } else {
                                $urgencyClass = 'warning';
                                $badgeText = $days . 'd remaining';
                            }
                        ?>
                        <a href="vendor-onboarding.php?id=<?php echo (int)$ec['vendor_request_id']; ?>" class="inbox-card <?php echo $urgencyClass; ?>">
                            <div class="card-vendor"><?php echo e($ec['vendor_name']); ?></div>
                            <div class="card-title"><?php echo e($ec['contract_name'] ?: $ec['original_filename']); ?></div>
                            <div class="card-meta">
                                <span><?php echo e($ec['contract_type'] ?: t('procurement-contracts.contract')); ?></span>
                                <span class="expiry-badge <?php echo $urgencyClass; ?>"><?php echo $badgeText; ?></span>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Filter Pills and Search -->
                <div class="filter-bar">
                    <button class="filter-pill active" data-filter="all"><?php echo e(t('procurement-contracts.filter_all')); ?></button>
                    <button class="filter-pill" data-filter="type-dpa">DPA</button>
                    <button class="filter-pill" data-filter="type-msa">MSA</button>
                    <button class="filter-pill" data-filter="type-privacy"><?php echo e(t('procurement-contracts.filter_privacy')); ?></button>
                    <button class="filter-pill" data-filter="type-order_form"><?php echo e(t('procurement-contracts.filter_order_form')); ?></button>
                    <button class="filter-pill" data-filter="type-po">PO</button>
                    <button class="filter-pill" data-filter="status-active"><?php echo e(t('procurement-contracts.filter_active')); ?></button>
                    <button class="filter-pill" data-filter="status-inactive"><?php echo e(t('procurement-contracts.filter_inactive')); ?></button>
                    <button class="filter-pill" data-filter="expiring"><?php echo e(t('procurement-contracts.filter_expiring')); ?></button>
                    <input type="text" class="search-box" id="contractSearch" placeholder="<?php echo e(t('procurement-contracts.search_placeholder')); ?>">
                </div>

                <!-- All Contracts Table -->
                <?php if (empty($allContracts)): ?>
                <div class="empty-state">
                    <h3><?php echo e(t('procurement-contracts.no_contracts')); ?></h3>
                    <p><?php echo e(t('procurement-contracts.no_contracts_desc')); ?></p>
                </div>
                <?php else: ?>
<?php require __DIR__ . '/includes/pages/procurement-contracts/view/table.php'; ?>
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
                        <span class="copyright-year"><?php echo date('Y'); ?></span>
                        <span>.&nbsp;</span>
                        <span>All Rights Reserved</span>
                    </p>
                </div>
            </div>
        </footer>
    </div>

    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
    <script src="app/js/vendor-search.js?v=2.5.5b"></script>
<?php require __DIR__ . '/includes/pages/procurement-contracts/view/script.php'; ?>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
