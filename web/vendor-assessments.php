<?php
/**
 * Vendor Assessments Management
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This is the admin command center for vendor security assessments. Think of it
 * as the DMV for third-party vendors -- they have to fill out forms, wait around,
 * and prove they're not a security liability before we let them play in our sandbox.
 *
 * Handles creating new assessments from templates, sending magic links to vendors,
 * tracking completion status, filtering/sorting/searching the assessment list,
 * and provides bulk actions like delete and resend. The whole thing is wrapped in
 * a nice sidebar layout with pagination that would make a DBA shed a single tear
 * of joy (or horror, depending on the day).
 */

// Boot up the app -- session, DB, security, the whole enchilada
require_once 'includes/init.php';
requireAuth();

// Grab all our singleton friends -- the usual suspects
$auth = Auth::getInstance();
$db = Database::getInstance();
$security = Security::getInstance();
$session = Session::getInstance();
$acl = ACL::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();

// Permission checks -- who gets to be the bouncer at this club?
// Admins see everything (obviously), Cyber TPRM are the security nerds,
// and Procurement are the folks who actually sign the checks.
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberTPRM = hasGroup('cyber_tprm');
$isProcurement = hasGroup(['procurement', 'legal']);
$isStakeholder = hasGroup('stakeholder');
$isAuditor = hasGroup('auditor');

// If you're none of the above, sorry buddy -- you're not on the guest list
if (!$isAdmin && !$isCyberTPRM && !$isProcurement && !$isStakeholder && !$isAuditor
    && !hasPermission('assessment.send_assigned')) {
    http_response_code(403);
    die('Access denied. You do not have permission to manage vendor assessments.');
}

// Fire up the assessment service -- this bad boy handles all the heavy lifting
// for creating, deleting, and tracking vendor assessments. Also makes sure the
// database tables exist because apparently we like living dangerously.
require_once __DIR__ . '/includes/classes/VendorAssessmentService.php';
$assessmentService = new VendorAssessmentService();
$assessmentService->initializeTables();

// BOLA fix: reviewers (admin/cyber_tprm/procurement) manage all assessments;
// a scoped stakeholder may only delete/resend assessments for vendors they created or
// are linked to via vendor_onboarding_stakeholders. Auditors read every assessment
// but manage none: the POST handler below refuses them before this is reached.
if (!function_exists('assessmentManageable')) {
    function assessmentManageable($assessmentId, $isAdmin, $isCyberTPRM, $isProcurement, $assessmentService, $user) {
        if ($isAdmin || $isCyberTPRM) return true;
        $a = $assessmentService->getAssessmentById((int)$assessmentId);
        if (!$a) return false;
        // A template restricted to send groups is managed (resent, deleted) only
        // by admin, cyber_tprm and members of those groups.
        $ctx = VendorAssessmentService::sendContext();
        $tpl = Database::getInstance()->fetchOne('SELECT id, send_groups, module FROM assessment_templates WHERE id = :id',
            [':id' => (int)($a['template_id'] ?? 0)]) ?: [];
        $access = VendorAssessmentService::templateSendAccess($tpl, $ctx);
        if ($access === 'deny') return false;
        if ($access === 'assigned' && !empty($ctx['all_vendors'])) return true;
        if ($isProcurement) return true;
        if ((int)($a['created_by'] ?? 0) === (int)$user['id']) return true;
        $vrid = (int)($a['vendor_request_id'] ?? 0);
        if (!$vrid) return false;
        // Any link counts, alternate stakeholders included (they back up the stakeholder).
        return !empty(Database::getInstance()->fetchOne(
            'SELECT 1 AS x FROM vendor_onboarding_stakeholders WHERE request_id = :rid AND user_id = :uid',
            [':rid' => $vrid, ':uid' => (int)$user['id']]));
    }
}

// BOLA fix (OPE-036): a non-reviewer (e.g. stakeholder) may create an assessment
// ONLY against a vendor onboarding request they created or are linked to as a
// stakeholder. Reviewers (admin/cyber_tprm) are gated separately and skip this.
// Auditors never reach it: the POST handler refuses them first.
if (!function_exists('vendorRequestOwnedBy')) {
    function vendorRequestOwnedBy($db, $vendorRequestId, $userId) {
        $vrid = (int)$vendorRequestId;
        if (!$vrid) return false;
        return !empty($db->fetchOne(
            'SELECT 1 AS x FROM vendor_onboarding_requests r
             WHERE r.id = :rid AND (r.created_by = :uid
               OR EXISTS (SELECT 1 FROM vendor_onboarding_stakeholders s
                          WHERE s.request_id = r.id AND s.user_id = :uid2))',
            [':rid' => $vrid, ':uid' => (int)$userId, ':uid2' => (int)$userId]));
    }
}

$error = '';
$success = '';
$successHtml = '';

require __DIR__ . '/includes/pages/vendor-assessments/actions.php';
require __DIR__ . '/includes/pages/vendor-assessments/data.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo e(t('vendor-assessments.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php require __DIR__ . '/includes/pages/vendor-assessments/view/styles.php'; ?>
</head>
<?php require __DIR__ . '/includes/pages/vendor-assessments/view/list.php'; ?>
<?php require __DIR__ . '/includes/pages/vendor-assessments/view/modals.php'; ?>
<?php require __DIR__ . '/includes/pages/vendor-assessments/view/script.php'; ?>

    <footer class="section footer-modern bg-gray-13">
        <div class="footer-modern-body">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                    <?php if (!empty($theme['footer_logo_url'])): ?>
                        <a class="brand" href="index.php">
                            <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="<?php echo e(t('vendor-assessments.footer_logo_alt')); ?>" style="max-height: 45px;">
                        </a>
                    <?php endif; ?>
                    <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                </div>
                <p class="rights" style="margin: 0;">
                    <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                    <span class="copyright-year"><?php echo date('Y'); ?></span>
                    <span>.&nbsp;</span>
                    <span><?php echo e(t('vendor-assessments.all_rights_reserved')); ?></span>
                </p>
            </div>
        </div>
    </footer>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
    <script src="app/js/domain-input.js?v=1" nonce="<?php echo cspNonce(); ?>"></script>
</body>
</html>
