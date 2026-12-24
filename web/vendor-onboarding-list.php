<?php
/**
 * Vendor Onboarding List - The Big Board
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This is the main list page for browsing all vendor onboarding requests.
 * It's basically the command center for the entire TPRM workflow -- you can
 * filter by status (draft, submitted, in review, approved, etc.), search by
 * vendor name, and take action on requests. Admins and cyber TPRM can approve
 * or move requests to review right from the list, while stakeholders get a
 * simplified view of just their assigned vendors. Also has a "Vendor Tasks"
 * tab that pulls in assessment data, and shows annual review status badges
 * so you can see who's overdue at a glance. The sidebar navigation is
 * permission-aware -- stakeholders get the cliff notes version.
 */

require_once 'includes/init.php';
requireAuth(); // Gotta be logged in to see the goods

// The usual gang of singletons
$auth = Auth::getInstance();
$db = Database::getInstance();
$acl = ACL::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();

// Load SRS service for calculating vendor security grades in the table
require_once __DIR__ . '/includes/classes/SRSService.php';
$srsService = new SRSService();

// ============================================================================
// PERMISSION CHECKS
// Three levels of read access:
//   read = see everything (admins)
//   read_own = see only what you created
//   read_assigned = see vendors you're a stakeholder on
// Also check create, export/import, and approve permissions.
// ============================================================================
$canReadAll = $acl->hasPermission('onboarding.read') || $acl->hasGroup(['administrator', 'cyber_tprm', 'procurement', 'legal']);
$canReadOwn = $acl->hasPermission('onboarding.read_own') || $acl->hasGroup(['administrator', 'cyber_tprm', 'procurement', 'legal', 'stakeholder']);
$canReadAssigned = $acl->hasPermission('onboarding.read_assigned') || $acl->hasGroup(['stakeholder']);
$canCreate = $acl->hasPermission('onboarding.create') || $acl->hasGroup(['administrator', 'cyber_tprm', 'procurement', 'legal', 'stakeholder']);
$canExportImport = $acl->hasGroup('administrator') || $acl->hasGroup('cyber_tprm');
$canApprove = $acl->hasGroup('administrator') || $acl->hasGroup('cyber_tprm');

if (!$canReadAll && !$canReadOwn && !$canReadAssigned) {
    accessDeniedPage(t('vendor-onboarding-list.access_denied'));
}

require __DIR__ . '/includes/pages/vendor-onboarding-list/actions.php';

require __DIR__ . '/includes/pages/vendor-onboarding-list/data.php';

$totalCount = array_sum($statusCounts);

require __DIR__ . '/includes/pages/vendor-onboarding-list/helpers.php';

// ============================================================================
// NAVIGATION PERMISSION FLAGS
// Same pattern as index.php -- controls what shows up in the sidebar
// ============================================================================
$session = Session::getInstance();
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isProcurement = hasGroup(['procurement', 'legal']);
$isCyberTPRM = hasGroup('cyber_tprm');
$isStakeholderGroup = hasGroup('stakeholder');
$isStakeholderOnly = $isStakeholderGroup && !$isAdmin && !$isProcurement && !$isCyberTPRM;

$showFairModule = (hasPermission('analysis.create') ||
                  hasPermission('analysis.read') ||
                  $isCyberTPRM ||
                  $isAdmin) && !$isStakeholderOnly;

$showSRSModule = ($isCyberTPRM || $isAdmin) && !$isStakeholderOnly;

require __DIR__ . '/includes/pages/vendor-onboarding-list/actions-procurement.php';

require __DIR__ . '/includes/pages/vendor-onboarding-list/data-cases.php';

?>
<?php require __DIR__ . '/includes/pages/vendor-onboarding-list/view/head.php'; ?>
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
            <?php
            // Set currentPage based on which view is active
            $_view = $currentView ?? '';
            $_pageMap = [
                'tasks' => 'vendor_onboarding_tasks',
                'open_cases' => 'open_cases',
                'assigned_to_me' => 'assigned_to_me_cases',
                'closed_cases' => 'closed_cases',
                'expiring_contracts' => 'expiring_contracts_cases',
            ];
            $currentPage = $_pageMap[$_view] ?? 'vendor_onboarding';
            include __DIR__ . '/includes/sidebar_nav.php';
            ?>

            <!-- =============================================================
                 MAIN CONTENT AREA
                 Header with action buttons, status tabs, view tabs (Requests
                 vs Tasks), search/filter bar, and the big vendor table.
                 ============================================================= -->
            <main class="main-content">
                <div class="page-header-row">
                    <h1 class="page-title" style="margin: 0;"><?php echo e(t('vendor-onboarding-list.page_heading')); ?></h1>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <?php if ($canExportImport): ?>
                            <a href="vendor-onboarding-export.php<?php echo (!empty($statusFilter) || !empty($searchQuery)) ? '?' . http_build_query(array_filter(['status' => $statusFilter, 'search' => $searchQuery])) : ''; ?>" class="btn btn-outline" title="<?php echo e(t('vendor-onboarding-list.export_to_csv_title')); ?>"><?php echo e(t('vendor-onboarding-list.export_csv')); ?></a>
                            <a href="vendor-onboarding-import.php" class="btn btn-outline" title="<?php echo e(t('vendor-onboarding-list.import_from_csv_title')); ?>"><?php echo e(t('vendor-onboarding-list.import_csv')); ?></a>
                        <?php endif; ?>
                        <?php if ($canCreate): ?>
                            <a href="vendor-onboarding.php" class="btn btn-primary">+ <?php echo e(t('vendor-onboarding-list.new_request')); ?></a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php // Flash messages from redirects ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo e($success); ?></div>
                <?php endif; ?>

                <!-- Status Tabs -- filter by workflow state -->
                <div class="status-tabs">
                    <a href="vendor-onboarding-list.php<?php echo !empty($searchQuery) ? '?search=' . urlencode($searchQuery) : ''; ?>"
                       class="status-tab <?php echo empty($statusFilter) ? 'active' : ''; ?>">
                        <?php echo e(t('vendor-onboarding-list.tab_all')); ?> <span class="count"><?php echo $totalCount; ?></span>
                    </a>
                    <?php
                    // The "Review" pill combines In Review + AI Review into one tab.
                    $statusCounts['review'] = ($statusCounts['in_review'] ?? 0) + ($statusCounts['ai_review'] ?? 0);
                    if ($statusFilter === 'pending') {
                        $statusCounts['pending'] = ($statusCounts['submitted'] ?? 0) + $statusCounts['review'];
                    }
                    // Only show status tabs that have records (or are currently selected)
                    $statuses = [
                        'draft' => t('vendor-onboarding-list.status_draft'),
                        'pending' => t('index.pending_review'),
                        'submitted' => t('vendor-onboarding-list.status_submitted'),
                        'review' => t('vendor-onboarding-list.status_review'),
                        'evaluation' => t('vendor-onboarding-list.status_evaluation'),
                        'approved' => t('vendor-onboarding-list.status_approved'),
                        'rejected' => t('vendor-onboarding-list.status_rejected'),
                        'inactive' => t('vendor-onboarding-list.status_inactive')
                    ];
                    foreach ($statuses as $key => $label):
                        $count = $statusCounts[$key] ?? 0;
                        if ($count > 0 || $statusFilter === $key):
                    ?>
                        <a href="vendor-onboarding-list.php?status=<?php echo $key; ?><?php echo !empty($searchQuery) ? '&search=' . urlencode($searchQuery) : ''; ?><?php echo $ccpaFilter ? '&ccpa=1' : ''; ?>"
                           class="status-tab <?php echo $statusFilter === $key ? 'active' : ''; ?>">
                            <?php echo e($label); ?> <span class="count"><?php echo $count; ?></span>
                        </a>
                    <?php
                        endif;
                    endforeach;
                    ?>
                </div>

                <!-- View Tabs -- toggle between Vendor Requests, Tasks, and Cases -->
                <div class="status-tabs" style="margin-bottom: 20px;">
                    <a href="vendor-onboarding-list.php"
                       class="status-tab <?php echo empty($currentView) ? 'active' : ''; ?>">
                        <?php echo e(t('vendor-onboarding-list.tab_vendor_requests')); ?>
                    </a>
                    <a href="vendor-onboarding-list.php?view=tasks"
                       class="status-tab <?php echo $currentView === 'tasks' ? 'active' : ''; ?>">
                        <?php echo e(t('vendor-onboarding-list.tab_vendor_tasks')); ?> <span class="count"><?php echo $taskCount; ?></span>
                    </a>
                    <a href="vendor-onboarding-list.php?view=open_cases"
                       class="status-tab <?php echo $currentView === 'open_cases' ? 'active' : ''; ?>">
                        <?php echo e(t('vendor-onboarding-list.tab_open_cases')); ?> <?php if ($openCasesCount > 0): ?><span class="count"><?php echo $openCasesCount; ?></span><?php endif; ?>
                    </a>
                    <a href="vendor-onboarding-list.php?view=assigned_to_me"
                       class="status-tab <?php echo $currentView === 'assigned_to_me' ? 'active' : ''; ?>">
                        <?php echo e(t('vendor-onboarding-list.tab_assigned_to_me')); ?> <?php if ($assignedToMeCasesCount > 0): ?><span class="count"><?php echo $assignedToMeCasesCount; ?></span><?php endif; ?>
                    </a>
                    <a href="vendor-onboarding-list.php?view=closed_cases"
                       class="status-tab <?php echo $currentView === 'closed_cases' ? 'active' : ''; ?>">
                        <?php echo e(t('vendor-onboarding-list.tab_closed_cases')); ?> <?php if ($closedCasesCount > 0): ?><span class="count"><?php echo $closedCasesCount; ?></span><?php endif; ?>
                    </a>
                    <?php if ($isAdmin || $isProcurement || $isCyberTPRM): ?>
                    <a href="vendor-onboarding-list.php?view=expiring_contracts"
                       class="status-tab <?php echo $currentView === 'expiring_contracts' ? 'active' : ''; ?>">
                        <?php echo ($isProcurement && !$isAdmin && !$isCyberTPRM) ? e(t('vendor-onboarding-list.tab_contracts')) : e(t('vendor-onboarding-list.tab_expiring_contracts')); ?> <?php if ($expiringContractCasesCount > 0): ?><span class="count"><?php echo $expiringContractCasesCount; ?></span><?php endif; ?>
                    </a>
                    <?php endif; ?>
                </div>

                <?php if ($currentView === 'tasks'): ?>
                    <?php
                    // Load the Vendor Tasks sub-view (separate partial files)
                    require_once 'includes/partials/vendor-tasks-data.php';
                    require_once 'includes/partials/vendor-tasks-view.php';
                    ?>

                <?php elseif (in_array($currentView, ['open_cases', 'closed_cases', 'assigned_to_me'])): ?>
<?php require __DIR__ . '/includes/pages/vendor-onboarding-list/view/cases.php'; ?>
                <?php elseif ($currentView === 'expiring_contracts' && ($isAdmin || $isProcurement || $isCyberTPRM)): ?>
<?php require __DIR__ . '/includes/pages/vendor-onboarding-list/view/expiring-contracts.php'; ?>
                <?php else: ?>
<?php require __DIR__ . '/includes/pages/vendor-onboarding-list/view/requests.php'; ?>
                <?php endif; // End view conditional (tasks vs requests) ?>
            </div>
        </div>

        <!-- Status Notes viewer modal (read-only; available to any role that can see the vendor) -->
        <div id="notesViewModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
            <div style="background:#fff; border-radius:8px; width:90%; max-width:560px; max-height:90vh; overflow:auto; box-shadow:0 10px 40px rgba(0,0,0,0.2);">
                <div style="padding:16px 20px; border-bottom:1px solid #e5e7eb; display:flex; justify-content:space-between; align-items:center;">
                    <h3 style="margin:0; font-size:16px; color:#111827;"><?php echo e(t('vendor-onboarding-list.status_notes')); ?> &mdash; <span id="notesVendorName"></span></h3>
                    <button type="button" id="notesModalClose" style="background:none; border:none; font-size:22px; line-height:1; cursor:pointer; color:#6b7280;">&times;</button>
                </div>
                <div style="padding:20px;" id="notesModalBody">
                    <p style="color:#6b7280; font-size:13px;"><?php echo e(t('vendor-onboarding-list.loading')); ?></p>
                </div>
                <div style="padding:16px 20px; border-top:1px solid #e5e7eb; display:flex; justify-content:flex-end;">
                    <button type="button" id="notesModalCancel" style="padding:8px 16px; border:1px solid #d1d5db; border-radius:6px; background:white; color:#374151; font-size:13px; cursor:pointer;"><?php echo e(t('vendor-onboarding-list.close')); ?></button>
                </div>
            </div>
        </div>

        <?php if ($showProcurementSelect): ?>
        <!-- Provide Procurement with Update modal (cyber_tprm / admin) -->
        <div id="procUpdateModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
            <div style="background:#fff; border-radius:8px; width:90%; max-width:560px; max-height:90vh; overflow:auto; box-shadow:0 10px 40px rgba(0,0,0,0.2);">
                <div style="padding:16px 20px; border-bottom:1px solid #e5e7eb; display:flex; justify-content:space-between; align-items:center;">
                    <h3 style="margin:0; font-size:16px; color:#111827;"><?php echo e(t('vendor-onboarding-list.provide_procurement_update')); ?></h3>
                    <button type="button" id="procModalClose" style="background:none; border:none; font-size:22px; line-height:1; cursor:pointer; color:#6b7280;">&times;</button>
                </div>
                <div style="padding:20px;">
                    <p style="margin:0 0 12px; font-size:13px; color:#6b7280;"><span id="procModalCount">0</span><?php echo e(t('vendor-onboarding-list.vendors_selected_colon')); ?><span id="procModalVendors" style="color:#374151;"></span></p>
                    <label style="display:block; font-size:13px; font-weight:600; color:#374151; margin-bottom:6px;"><?php echo e(t('vendor-onboarding-list.update_label')); ?></label>
                    <textarea id="procUpdateText" rows="5" style="width:100%; padding:8px; border:1px solid #d1d5db; border-radius:6px; font-size:14px; font-family:inherit; box-sizing:border-box;" placeholder="<?php echo e(t('vendor-onboarding-list.update_placeholder')); ?>"></textarea>
                    <label style="display:block; font-size:13px; font-weight:600; color:#374151; margin:14px 0 6px;"><?php echo e(t('vendor-onboarding-list.change_status_optional')); ?></label>
                    <select id="procNewStatus" style="width:100%; padding:8px; border:1px solid #d1d5db; border-radius:6px; font-size:14px;">
                        <option value=""><?php echo e(t('vendor-onboarding-list.keep_current_status')); ?></option>
                        <option value="in_review"><?php echo e(t('vendor-onboarding-list.status_in_review')); ?></option>
                        <option value="ai_review"><?php echo e(t('vendor-onboarding-list.status_ai_review')); ?></option>
                        <option value="evaluation"><?php echo e(t('vendor-onboarding-list.status_evaluation')); ?></option>
                        <option value="approved"><?php echo e(t('vendor-onboarding-list.status_approved')); ?></option>
                        <option value="rejected"><?php echo e(t('vendor-onboarding-list.status_rejected')); ?></option>
                        <option value="inactive"><?php echo e(t('vendor-onboarding-list.status_inactive')); ?></option>
                    </select>
                    <div id="procModalMsg" style="margin-top:14px; font-size:13px;"></div>
                </div>
                <div style="padding:16px 20px; border-top:1px solid #e5e7eb; display:flex; justify-content:flex-end; gap:8px;">
                    <button type="button" id="procModalCancel" style="padding:8px 16px; border:1px solid #d1d5db; border-radius:6px; background:white; color:#374151; font-size:13px; cursor:pointer;"><?php echo e(t('vendor-onboarding-list.close')); ?></button>
                    <button type="button" id="procModalSubmit" style="padding:8px 16px; border:none; border-radius:6px; background:#4f46e5; color:white; font-size:13px; font-weight:600; cursor:pointer;"><?php echo e(t('vendor-onboarding-list.save_update')); ?></button>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Footer -->
        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme['footer_logo_url'])): ?>
                            <a class="brand" href="index.php">
                                <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="<?php echo e(t('vendor-onboarding-list.footer_logo_alt')); ?>" style="max-height: 45px;">
                            </a>
                        <?php endif; ?>
                        <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                    </div>
                    <p class="rights" style="margin: 0;">
                        <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                        <span class="copyright-year"><?php echo date('Y'); ?></span><span>.&nbsp;</span>
                        <span><?php echo e(t('vendor-onboarding-list.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
<?php require __DIR__ . '/includes/pages/vendor-onboarding-list/view/script.php'; ?>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
