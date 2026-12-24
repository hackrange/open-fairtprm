<?php
/**
 * Cyber To-Do List - The TPRM Team's Never-Ending Honey-Do List
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Welcome to the nerve center of vendor risk management. This page auto-generates
 * a prioritized todo list by scanning the entire vendor database for things that
 * need attention: expiring ISO certificates, vendors overdue for SRS rescoring,
 * significant score drops, annual reviews that are past due, vendors stuck in
 * approval limbo, and vendors that nobody bothered to tier yet. Plus custom
 * user-created todos because sometimes you just need a sticky note. Each todo
 * item supports an activity log (notes, status changes, closure notes) so you
 * have a full audit trail of who did what and when. Think of it as the world's
 * most paranoid task manager -- it assumes everything is on fire until proven
 * otherwise. Also handles import audit trails and the ability to revert bulk
 * imports, because we all make mistakes and deserve a second chance.
 *
 * Business logic lives in CyberTodoService -- this file is the controller/view.
 */

// Initialize the framework and make sure we have an authenticated human
require_once 'includes/init.php';
requireAuth();

// Round up all our singleton service objects
$auth = Auth::getInstance();
$db = Database::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();

// formatLocalTime() lives in init.php now -- one timezone helper to rule them all

// Gate check: only cyber_tprm and admins get to see the todo list.
// Everyone else can go back to their dashboards and stop being nosy.
$isAdmin = $acl->hasGroup('administrator');
$isCyberTPRM = $acl->hasGroup('cyber_tprm');
$isAuditor = $acl->hasGroup('auditor');

// An auditor without another role only reads; actions.php refuses their posts
$todoReadOnly = $isAuditor && !$isAdmin && !$isCyberTPRM;

if (!$isAdmin && !$isCyberTPRM && !$isAuditor) {
    accessDeniedPage(t('cyber-todo.access_denied'));
}

require_once __DIR__ . '/includes/classes/SRSService.php';
$srsService = new SRSService();
$todoService = new CyberTodoService($db, $srsService);

// Vendor Assessment templates offered by the "Send Assessment" action.
$vendorAssessmentTemplates = [];
try {
    $vendorAssessmentTemplates = $db->fetchAll(
        "SELECT id, name FROM assessment_templates WHERE category = 'vendor_assessment' AND is_active = 1 ORDER BY name ASC"
    );
} catch (Exception $e) {
    // assessment_templates may not exist on very old schemas
}

$error = '';
$success = '';

// Schema lives in migrations/add_cyber_todo_tables.sql now -- setup.php handles it.
// No more DDL on every page load. Your database thanks you.

// The POST handler mega-switch -- handles adding activities, updating statuses,
// marking annual reviews, closing/reopening todos, and reverting imports.
// Each branch delegates to CyberTodoService for the actual DB work.
require __DIR__ . '/includes/pages/cyber-todo/actions.php';

$csrfToken = $security->generateCSRFToken();

require __DIR__ . '/includes/pages/cyber-todo/data.php';
?>
<?php require __DIR__ . '/includes/pages/cyber-todo/view/head.php'; ?>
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
            <?php
            $currentPage = empty($assignedFilter) ? 'cyber_todo' : 'cyber_todo_assigned';
            include __DIR__ . '/includes/sidebar_nav.php';
            ?>

        <main class="main-content">
            <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo e($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
            <div class="alert alert-success"><?php echo e($success); ?></div>
            <?php endif; ?>

<?php require __DIR__ . '/includes/pages/cyber-todo/view/todos.php'; ?>

<?php require __DIR__ . '/includes/pages/cyber-todo/view/completed.php'; ?>

<?php require __DIR__ . '/includes/pages/cyber-todo/view/import-log.php'; ?>
        </main>
        </div>

        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme['footer_logo_url'])): ?>
                            <a class="brand" href="index.php">
                                <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="<?php echo e(t('cyber-todo.footer_logo_alt')); ?>" style="max-height: 45px;">
                            </a>
                        <?php endif; ?>
                        <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                    </div>
                    <p class="rights" style="margin: 0;">
                        <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                        <span class="copyright-year"><?php echo date('Y'); ?></span><span>.&nbsp;</span>
                        <span><?php echo e(t('cyber-todo.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>

    <script src="app/js/vendor-search.js?v=3.1.0"></script>
<?php require __DIR__ . '/includes/pages/cyber-todo/view/script-main.php'; ?>

<?php require __DIR__ . '/includes/pages/cyber-todo/view/create-modal.php'; ?>

<?php require __DIR__ . '/includes/pages/cyber-todo/view/tier-modal.php'; ?>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
