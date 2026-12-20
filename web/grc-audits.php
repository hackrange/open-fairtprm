<?php
/**
 * GRC Unified Compliance Engine - Audits
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Audit management with full lifecycle: list audits with status and framework,
 * create/edit audits, record findings with severity, evidence request workflow,
 * findings with remediation tracking, and generate audit artifact exports.
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();
$db = Database::getInstance();

// GRC access check
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberGRC = hasGroup('cyber_grc');
$isAuditor = hasGroup('auditor');

if (!$isAdmin && !$isCyberGRC && !$isAuditor) {
    http_response_code(403);
    die(t('grc-audits.access_denied'));
}

$readOnly = $isAuditor && !$isAdmin && !$isCyberGRC;

$grc = GRCService::getInstance();
$msg = '';
$msgType = '';

// Audit artifact download (e.g. open-ctem evidence packages). Same audience as the page.
if (isset($_GET['download_artifact']) && ctype_digit((string)$_GET['download_artifact'])) {
    $art = $db->fetchOne('SELECT * FROM grc_audit_artifacts WHERE id = :id', [':id' => (int)$_GET['download_artifact']]);
    if ($art) {
        try {
            $bytes = (new Encryption())->decryptRaw($art['encrypted_data']);
            $mimes = ['json' => 'application/json', 'csv' => 'text/csv', 'pdf' => 'application/pdf', 'rtf' => 'application/rtf',
                      'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
            header('Content-Type: ' . ($mimes[$art['file_format']] ?? 'application/octet-stream'));
            header('X-Content-Type-Options: nosniff');
            header('Content-Disposition: attachment; filename="' . str_replace(["\r", "\n", '"', "\0"], '', basename((string)$art['file_name'])) . '"');
            header('Content-Length: ' . strlen($bytes));
            echo $bytes;
            exit;
        } catch (Exception $ex) {
            $msg = t('grc-audits.artifact_decrypt_failed');
            $msgType = 'danger';
        }
    }
}

// Export handler (RTF or PDF)
require __DIR__ . '/includes/pages/grc-audits/export.php';

// POST handlers
require __DIR__ . '/includes/pages/grc-audits/actions.php';

// Handle deleted redirect
if (isset($_GET['deleted'])) {
    $msg = t('grc-audits.audit_deleted');
    $msgType = 'success';
}

// Generate CSRF token for GET requests (POST handler above generates its own after validation)
if (!isset($csrfToken)) {
    $csrfToken = $security->generateCSRFToken();
}

require __DIR__ . '/includes/pages/grc-audits/data.php';

$currentPage = 'grc_audits';
?>
<?php require __DIR__ . '/includes/pages/grc-audits/view/head.php'; ?>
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
            <h1 style="font-size:26px;margin:0 0 6px;color:#333;font-weight:600;"><?php echo e(t('grc-audits.audit_management')); ?></h1>
            <p style="color:#6b7280;margin:0 0 30px;"><?php echo e(t('grc-audits.intro')); ?></p>

            <?php if ($msg): ?>
            <div class="alert alert-<?php echo e($msgType); ?>"><?php echo e($msg); ?></div>
            <?php endif; ?>

            <?php if ($auditDetail): ?>
<?php require __DIR__ . '/includes/pages/grc-audits/view/detail.php'; ?>

            <?php elseif (($editAudit || isset($_GET['new'])) && !$readOnly): ?>
<?php require __DIR__ . '/includes/pages/grc-audits/view/edit.php'; ?>

            <?php else: ?>
<?php require __DIR__ . '/includes/pages/grc-audits/view/list.php'; ?>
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
                            <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="<?php echo e(t('grc-audits.footer_logo_alt')); ?>" style="max-height: 45px;">
                        </a>
                    <?php endif; ?>
                    <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                </div>
                <p class="rights" style="margin: 0;">
                    <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                    <span class="copyright-year"><?php echo date('Y'); ?></span>
                    <span>.&nbsp;</span>
                    <span><?php echo e(t('grc-audits.all_rights_reserved')); ?></span>
                </p>
            </div>
        </div>
    </footer>
</div>

<?php require __DIR__ . '/includes/pages/grc-audits/view/modals.php'; ?>

<?php require __DIR__ . '/includes/pages/grc-audits/view/script-notes.php'; ?>
<?php require __DIR__ . '/includes/pages/grc-audits/view/script-controls.php'; ?>
<?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
