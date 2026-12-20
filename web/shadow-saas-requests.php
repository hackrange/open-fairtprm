<?php
/**
 * Shadow SaaS - Requests.
 *
 * The FairTPRM request method (Admin > Shadow SaaS): ask an app's users how
 * they use it. Each request emails one person a one-time link with the choices
 * set on Admin > Email > Shadow SaaS (e.g. Personal Use opens a User Request
 * form, Business Use opens vendor onboarding). Submitted forms wait here for a
 * decision; either decision can later be reversed with a reason, and an
 * approved request can be onboarded as a vendor from here. The attestation (name, IP address, user agent, time) and the
 * answers are shown on the request so a requester can be held to them.
 *
 * Views: list (?filter=review|waiting|approved|denied|closed|all, ?q=), one request (?id=),
 * and the send form (?new=1, optionally &ss=<shadow_saas id>).
 *
 * Access: administrator / cyber_tprm / auditor. Sending, resending,
 * cancelling, deciding and onboarding are administrator / cyber_tprm only;
 * deleting is administrator only (it removes the attestation evidence, so the
 * audit log keeps a snapshot).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */

require_once 'includes/init.php';
requireAuth();
require_once __DIR__ . '/includes/classes/ShadowSaasRequestService.php';
require_once __DIR__ . '/includes/classes/GripService.php';
header('Cache-Control: no-cache, no-store, must-revalidate');

$auth     = Auth::getInstance();
$db       = Database::getInstance();
$acl      = ACL::getInstance();
$security = Security::getInstance();
$user     = $auth->getUser();
$theme    = getUserTheme();

$isAdmin     = $acl->hasGroup('administrator');
$isCyberTPRM = $acl->hasGroup('cyber_tprm');
$isAuditor   = $acl->hasGroup('auditor');
if (!$isAdmin && !$isCyberTPRM && !$isAuditor) {
    http_response_code(403);
    die(e(t('shadow-saas.access_denied')));
}
$canManage = $isAdmin || $isCyberTPRM;

$svc         = new ShadowSaasRequestService($db);
$gripEnabled = (new GripService())->isEnabled();
$usesFairTprm = ShadowSaasRequestService::usesFairTprm();
$error   = '';
$success = '';

// ---------------------------------------------------------------------------
// POST
// ---------------------------------------------------------------------------
$srAction = (string)($_POST['action'] ?? '');
$srForm   = null;   // re-filled send form after an error
require __DIR__ . '/includes/pages/shadow-saas-requests/actions.php';
$csrfToken = $security->generateCSRFToken();

/** Normalize a typed domain or URL to a bare host. */
function shadowSaasRequestDomain(string $v): ?string
{
    $v = strtolower(trim($v));
    if (preg_match('#^[a-z][a-z0-9+.-]*://#', $v)) $v = (string)parse_url($v, PHP_URL_HOST);
    $v = preg_replace('#[/?\#].*$#', '', $v);
    return preg_match('/^[a-z0-9.-]{1,255}$/', $v) ? $v : null;
}

function srDate(?string $d): string
{
    if (!$d) return '<span class="pp-muted">&mdash;</span>';
    $ts = strtotime($d);
    return $ts ? e(date('M j, Y g:i A', $ts)) : e($d);
}

function srStatusPill(array $r): string
{
    $s = ShadowSaasRequestService::displayStatus($r);
    return '<span class="pp-pill sr-' . e($s) . '">' . e(t('shadow-saas-requests.status_' . $s)) . '</span>';
}

// ---------------------------------------------------------------------------
// Data
// ---------------------------------------------------------------------------
$srCounts = $svc->counts();
$view = 'list';
$srReq = null;
if (!empty($_GET['id'])) {
    $srReq = $svc->get((int)$_GET['id']);
    if ($srReq) { $view = 'detail'; } else { $error = $error ?: t('shadow-saas-requests.not_found'); }
} elseif (!empty($_GET['new']) || $srForm !== null) {
    $view = 'new';
}

$srFilter = (string)($_GET['filter'] ?? '');
if (!in_array($srFilter, ['review', 'waiting', 'approved', 'denied', 'closed', 'all'], true)) {
    $srFilter = $srCounts['awaiting_review'] > 0 ? 'review' : 'all';
}
$srSearch = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 128);
$srRows = $view === 'list' ? $svc->listRequests($srFilter, $srSearch) : [];

$srChoices = $svc->choices();
$srNewApp = null;
if ($view === 'new') {
    $ssId = $srForm['ss'] ?? (int)($_GET['ss'] ?? 0);
    if ($ssId > 0) $srNewApp = $db->fetchOne("SELECT id, vendor_name, vendor_domain, grip_id, number_of_users FROM shadow_saas WHERE id = :id", [':id' => $ssId]) ?: null;
}

$srAnswers = [];
$srAssessment = null;
$srVendor = null;
if ($view === 'detail') {
    if ($srReq['assessment_id']) {
        $srAnswers = $svc->answers((int)$srReq['assessment_id']);
        $srAssessment = $db->fetchOne("SELECT id, status, submitter_name, submitter_email, submitter_title, submitter_phone, submitter_ip_address, attested_at, completed_at FROM vendor_assessments WHERE id = :id", [':id' => (int)$srReq['assessment_id']]) ?: null;
    }
    if ($srReq['vendor_request_id']) {
        $srVendor = $db->fetchOne("SELECT id, vendor_name, status FROM vendor_onboarding_requests WHERE id = :id", [':id' => (int)$srReq['vendor_request_id']]) ?: null;
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e(t('shadow-saas-requests.title')); ?> - <?php echo e($theme['system_title'] ?? 'FairTPRM'); ?></title>
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php require __DIR__ . '/includes/pages/shadow-saas-requests/view/styles.php'; ?>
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
            <?php $currentPage = 'shadow_saas_requests'; include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <main class="main-content">
                <?php $ssTab = 'requests'; include __DIR__ . '/includes/partials/shadow-saas-tabs.php'; ?>

                <?php if ($error): ?><div class="alert alert-danger"><?php echo e($error); ?></div><?php endif; ?>
                <?php if ($success): ?><div class="alert alert-success"><?php echo e($success); ?></div><?php endif; ?>

<?php if ($view === 'detail'): $r = $srReq; $rs = ShadowSaasRequestService::displayStatus($r); ?>
                <div class="pp-head">
                    <div>
                        <a class="sr-link" href="shadow-saas-requests.php">&larr; <?php echo e(t('shadow-saas-requests.back')); ?></a>
                        <h1 class="page-title" style="margin:6px 0 0;"><?php echo e($r['app_name']); ?> <?php echo srStatusPill($r); ?></h1>
                        <p><?php echo e($r['requester_email']); ?><?php if ($r['app_domain']): ?> &middot; <?php echo e($r['app_domain']); ?><?php endif; ?></p>
                    </div>
                </div>

                <div class="sr-card" id="sr-overview">
                    <h3><?php echo e(t('shadow-saas-requests.overview')); ?></h3>
                    <div class="sr-grid">
                        <div><label><?php echo e(t('shadow-saas-requests.col_choice')); ?></label><div><?php echo $r['choice_label'] ? e($r['choice_label']) : '<span class="pp-muted">' . e(t('shadow-saas-requests.no_choice_yet')) . '</span>'; ?></div></div>
                        <div><label><?php echo e(t('shadow-saas-requests.sent_by')); ?></label><div><?php echo e($r['sent_by_name'] ?: '-'); ?></div></div>
                        <div><label><?php echo e(t('shadow-saas-requests.col_sent')); ?></label><div><?php echo srDate($r['sent_at']); ?></div></div>
                        <div><label><?php echo e(t('shadow-saas-requests.email_status')); ?></label><div><?php echo e($r['email_status'] ? t('shadow-saas-requests.email_' . $r['email_status']) : '-'); ?><?php if ($r['email_error'] && $canManage): ?><div class="sr-sub"><?php echo e($r['email_error']); ?></div><?php endif; ?></div></div>
                        <div><label><?php echo e(t('shadow-saas-requests.opened')); ?></label><div><?php echo srDate($r['opened_at']); ?></div></div>
                        <div><label><?php echo e(t('shadow-saas-requests.chosen')); ?></label><div><?php echo srDate($r['chosen_at']); ?></div></div>
                        <div><label><?php echo e(t('shadow-saas-requests.col_submitted')); ?></label><div><?php echo srDate($r['submitted_at']); ?></div></div>
                        <div><label><?php echo e(t('shadow-saas-requests.expires')); ?></label><div><?php echo srDate($r['expires_at']); ?></div></div>
                    </div>
                    <?php if ($r['message']): ?><div class="sr-help" style="margin-top:12px;white-space:pre-wrap;"><?php echo e(t('shadow-saas-requests.message_sent')); ?> <?php echo e($r['message']); ?></div><?php endif; ?>
                    <?php if ($srVendor || $srAssessment): ?>
                    <div class="sr-actions">
                        <?php if ($srVendor): ?><a class="pp-btn alt" href="vendor-onboarding.php?id=<?php echo (int)$srVendor['id']; ?>"><?php echo e(t('shadow-saas-requests.open_vendor', $srVendor['status'])); ?></a><?php endif; ?>
                        <?php if ($srAssessment && $srAssessment['status'] === 'completed' && $r['choice_kind'] === 'business'): ?><a class="pp-btn alt" href="vendor-assessment-view.php?id=<?php echo (int)$srAssessment['id']; ?>"><?php echo e(t('shadow-saas-requests.open_form')); ?></a><?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($r['attested_at'] || $r['submitted_at']): ?>
                <div class="sr-card" id="sr-attestation">
                    <h3><?php echo e(t('shadow-saas-requests.attestation')); ?></h3>
                    <?php $attName = trim(($r['submitter_first_name'] ?? '') . ' ' . ($r['submitter_last_name'] ?? '')) ?: (string)($srAssessment['submitter_name'] ?? ''); ?>
                    <div class="sr-grid">
                        <?php if ($r['submitter_first_name'] !== null): ?>
                        <div><label><?php echo e(t('shadow-saas-requests.first_name')); ?></label><div data-field="first"><?php echo e($r['submitter_first_name']); ?></div></div>
                        <div><label><?php echo e(t('shadow-saas-requests.last_name')); ?></label><div data-field="last"><?php echo e($r['submitter_last_name']); ?></div></div>
                        <?php else: ?>
                        <div><label><?php echo e(t('shadow-saas-requests.name')); ?></label><div data-field="name"><?php echo e($attName ?: '-'); ?></div></div>
                        <?php endif; ?>
                        <div><label><?php echo e(t('shadow-saas-requests.email_attested')); ?></label><div><?php echo e($r['requester_email']); ?></div></div>
                        <div><label><?php echo e(t('shadow-saas-requests.attested_at')); ?></label><div><?php echo srDate($r['attested_at']); ?></div></div>
                        <?php if ($canManage): ?>
                        <div><label><?php echo e(t('shadow-saas-requests.ip')); ?></label><div data-field="ip"><?php echo e($r['submitter_ip'] ?: '-'); ?></div></div>
                        <?php if ($r['submitter_user_agent']): ?><div style="grid-column:1/-1;"><label><?php echo e(t('shadow-saas-requests.user_agent')); ?></label><div class="sr-sub"><?php echo e($r['submitter_user_agent']); ?></div></div><?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php if ($r['attested_at']): ?><p class="sr-help" style="margin-top:12px;">&#10003; <?php echo e(t('shadow-saas-requests.attested_statement')); ?></p><?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($srAnswers): ?>
                <div class="sr-card" id="sr-answers">
                    <h3><?php echo e(t('shadow-saas-requests.answers')); ?></h3>
                    <dl class="sr-answers" style="margin:0;">
                        <?php foreach ($srAnswers as $a): ?>
                        <dt><?php echo e($a['question']); ?></dt>
                        <dd><?php echo e($a['answer']); ?></dd>
                        <?php endforeach; ?>
                    </dl>
                </div>
                <?php endif; ?>

                <?php if ($canManage && $r['status'] === 'approved' && !$srVendor): ?>
                <div class="sr-card" id="sr-onboard">
                    <h3><?php echo e(t('shadow-saas-requests.onboard_heading')); ?></h3>
                    <p class="sr-help" style="margin-top:0;"><?php echo e(t('shadow-saas-requests.onboard_help', $r['app_name'])); ?></p>
                    <form method="POST" action="shadow-saas-requests.php?id=<?php echo (int)$r['id']; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="request_id" value="<?php echo (int)$r['id']; ?>">
                        <input type="hidden" name="action" value="onboard">
                        <div class="sr-actions" style="margin-top:0;"><button type="submit" class="pp-btn ok" id="sr-onboard-btn"><?php echo e(t('shadow-saas-requests.onboard')); ?></button></div>
                    </form>
                </div>
                <?php endif; ?>

                <?php if ($isAdmin): ?>
                <div class="sr-card" id="sr-delete">
                    <h3><?php echo e(t('shadow-saas-requests.delete_heading')); ?></h3>
                    <p class="sr-help" style="margin-top:0;"><?php echo e(t('shadow-saas-requests.delete_help')); ?></p>
                    <form method="POST" action="shadow-saas-requests.php">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="request_id" value="<?php echo (int)$r['id']; ?>">
                        <input type="hidden" name="action" value="delete">
                        <div class="sr-actions" style="margin-top:0;"><button type="submit" class="pp-btn danger" id="sr-delete-btn" data-confirm="<?php echo e(t('shadow-saas-requests.confirm_delete')); ?>"><?php echo e(t('shadow-saas-requests.delete')); ?></button></div>
                    </form>
                </div>
                <?php endif; ?>

                <?php if ($r['reviewed_at']): ?>
                <div class="sr-card" id="sr-decision">
                    <h3><?php echo e(t('shadow-saas-requests.decision')); ?></h3>
                    <p style="margin:0;font-size:14px;"><?php echo srStatusPill($r); ?> <?php echo e(t('shadow-saas-requests.decided_by', $r['reviewed_by_name'] ?: '-')); ?> &middot; <?php echo srDate($r['reviewed_at']); ?></p>
                    <?php if ($r['review_notes']): ?><p style="white-space:pre-wrap;font-size:14px;margin:10px 0 0;"><?php echo e($r['review_notes']); ?></p><?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($canManage && (in_array($r['status'], ['submitted', 'denied', 'approved'], true) || in_array($r['status'], ShadowSaasRequestService::OPEN_STATUSES, true))): ?>
                <div class="sr-card" id="sr-review">
                    <h3><?php echo e(t('shadow-saas-requests.' . ($r['status'] === 'submitted' ? 'review_heading' : ($r['status'] === 'denied' ? 'reverse_heading' : ($r['status'] === 'approved' ? 'reverse_approval_heading' : 'manage_heading'))))); ?></h3>
                    <form method="POST" action="shadow-saas-requests.php?id=<?php echo (int)$r['id']; ?>" class="sr-form" id="sr-review-form">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="request_id" value="<?php echo (int)$r['id']; ?>">
                        <input type="hidden" name="action" id="sr-review-action" value="">
                        <?php if ($r['status'] === 'submitted'): ?>
                        <label for="review_notes"><?php echo e(t('shadow-saas-requests.review_notes')); ?></label>
                        <textarea id="review_notes" name="review_notes" rows="3" maxlength="4000"></textarea>
                        <div class="sr-actions">
                            <button type="submit" class="pp-btn ok" data-sr-action="approve"><?php echo e(t('shadow-saas-requests.approve')); ?></button>
                            <?php if (!$srVendor): ?><button type="submit" class="pp-btn ok" data-sr-action="approve_onboard"><?php echo e(t('shadow-saas-requests.approve_onboard')); ?></button><?php endif; ?>
                            <button type="submit" class="pp-btn danger" data-sr-action="deny" data-sr-confirm="<?php echo e(t('shadow-saas-requests.confirm_deny')); ?>"><?php echo e(t('shadow-saas-requests.deny')); ?></button>
                        </div>
                        <?php elseif ($r['status'] === 'denied'): ?>
                        <p class="sr-help" style="margin-top:0;"><?php echo e(t('shadow-saas-requests.reverse_help')); ?></p>
                        <label for="review_notes"><?php echo e(t('shadow-saas-requests.reverse_reason')); ?></label>
                        <textarea id="review_notes" name="review_notes" rows="3" maxlength="4000" required></textarea>
                        <div class="sr-actions">
                            <button type="submit" class="pp-btn ok" data-sr-action="approve" data-sr-confirm="<?php echo e(t('shadow-saas-requests.confirm_reverse')); ?>"><?php echo e(t('shadow-saas-requests.approve')); ?></button>
                        </div>
                        <?php elseif ($r['status'] === 'approved'): ?>
                        <p class="sr-help" style="margin-top:0;"><?php echo e(t('shadow-saas-requests.reverse_approval_help')); ?><?php if ($srVendor): ?> <?php echo e(t('shadow-saas-requests.reverse_approval_vendor')); ?><?php endif; ?></p>
                        <label for="review_notes"><?php echo e(t('shadow-saas-requests.reverse_reason')); ?></label>
                        <textarea id="review_notes" name="review_notes" rows="3" maxlength="4000" required></textarea>
                        <div class="sr-actions">
                            <button type="submit" class="pp-btn danger" data-sr-action="deny" data-sr-confirm="<?php echo e(t('shadow-saas-requests.confirm_reverse_approval')); ?>"><?php echo e(t('shadow-saas-requests.deny')); ?></button>
                        </div>
                        <?php else: ?>
                        <div class="sr-actions" style="margin-top:0;">
                            <?php if ($usesFairTprm): ?><button type="submit" class="pp-btn" data-sr-action="resend" data-sr-confirm="<?php echo e(t('shadow-saas-requests.confirm_resend')); ?>"><?php echo e(t('shadow-saas-requests.resend')); ?></button><?php endif; ?>
                            <button type="submit" class="pp-btn alt" data-sr-action="cancel" data-sr-confirm="<?php echo e(t('shadow-saas-requests.confirm_cancel')); ?>"><?php echo e(t('shadow-saas-requests.cancel_request')); ?></button>
                        </div>
                        <p class="sr-help"><?php echo e(t('shadow-saas-requests.resend_help')); ?></p>
                        <?php endif; ?>
                    </form>
                </div>
                <?php endif; ?>

<?php elseif ($view === 'new'): ?>
                <div class="pp-head">
                    <div>
                        <a class="sr-link" href="shadow-saas-requests.php">&larr; <?php echo e(t('shadow-saas-requests.back')); ?></a>
                        <h1 class="page-title" style="margin:6px 0 0;"><?php echo e(t('shadow-saas-requests.new_title')); ?></h1>
                        <p><?php echo e(t('shadow-saas-requests.new_intro')); ?></p>
                    </div>
                </div>
                <?php if (!$canManage): ?>
                    <div class="pp-empty"><?php echo e(t('shadow-saas-requests.read_only')); ?></div>
                <?php elseif (!$usesFairTprm): ?>
                    <div class="sr-warn"><?php echo e(t('shadow-saas-requests.method_is_grip')); ?></div>
                <?php else: ?>
                <?php if (!$srChoices): ?><div class="sr-warn"><?php echo e(t('shadow-saas-requests.no_choices')); ?></div><?php endif; ?>
                <div class="sr-card">
                    <form method="POST" action="shadow-saas-requests.php" class="sr-form" id="sr-new-form">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="action" value="send_request">
                        <?php if ($srNewApp): ?>
                        <input type="hidden" name="shadow_saas_id" value="<?php echo (int)$srNewApp['id']; ?>">
                        <label style="margin-top:0;"><?php echo e(t('shadow-saas-requests.application')); ?></label>
                        <div class="sr-name"><?php echo e($srNewApp['vendor_name']); ?></div>
                        <div class="sr-sub"><?php echo e($srNewApp['vendor_domain'] ?? ''); ?>
                            <?php if (!empty($srNewApp['grip_id']) && $gripEnabled): ?> &middot; <a class="sr-link" href="grip-saas-users.php?id=<?php echo e(urlencode($srNewApp['grip_id'])); ?>"><?php echo e(t('shadow-saas-requests.pick_from_grip', (int)$srNewApp['number_of_users'])); ?></a><?php endif; ?>
                        </div>
                        <?php else: ?>
                        <label for="app_name" style="margin-top:0;"><?php echo e(t('shadow-saas-requests.application')); ?></label>
                        <input type="text" id="app_name" name="app_name" maxlength="500" required value="<?php echo e($srForm['app_name'] ?? ''); ?>" list="sr-apps">
                        <datalist id="sr-apps">
                            <?php foreach ($db->fetchAll("SELECT vendor_name FROM shadow_saas WHERE status != 'onboarded' ORDER BY vendor_name LIMIT 2000") as $o): ?><option value="<?php echo e($o['vendor_name']); ?>"><?php endforeach; ?>
                        </datalist>
                        <div class="sr-help"><?php echo e(t('shadow-saas-requests.app_help')); ?></div>
                        <label for="app_domain"><?php echo e(t('shadow-saas-requests.domain')); ?></label>
                        <input type="text" id="app_domain" name="app_domain" maxlength="255" value="<?php echo e($srForm['domain'] ?? ''); ?>" placeholder="example.com">
                        <?php endif; ?>
                        <label for="recipients"><?php echo e(t('shadow-saas-requests.recipients')); ?></label>
                        <textarea id="recipients" name="recipients" rows="4" class="mono" required placeholder="jane@example.com, john@example.com"><?php echo e($srForm['emails'] ?? ''); ?></textarea>
                        <div class="sr-help"><?php echo e(t('shadow-saas-requests.recipients_help', ShadowSaasRequestService::MAX_RECIPIENTS)); ?></div>
                        <label for="message"><?php echo e(t('shadow-saas-requests.message')); ?></label>
                        <textarea id="message" name="message" rows="3" maxlength="2000"><?php echo e($srForm['message'] ?? ''); ?></textarea>
                        <div class="sr-help"><?php echo e(t('shadow-saas-requests.message_help')); ?></div>
                        <?php if ($srChoices): ?>
                        <label><?php echo e(t('shadow-saas-requests.choices_heading')); ?></label>
                        <ul class="sr-choice-list">
                            <?php foreach ($srChoices as $c): ?><li><strong><?php echo e($c['label']); ?></strong> &rarr; <?php echo e($c['template_name']); ?> (<?php echo e(t('shadow-saas-requests.kind_' . $c['kind'])); ?>)</li><?php endforeach; ?>
                        </ul>
                        <div class="sr-help"><?php echo $isAdmin ? '<a class="sr-link" href="admin.php?section=email">' . e(t('shadow-saas-requests.choices_edit')) . '</a>' : ''; ?></div>
                        <?php endif; ?>
                        <div class="sr-actions">
                            <button type="submit" class="pp-btn" id="sr-send-btn" <?php echo $srChoices ? '' : 'disabled'; ?>><?php echo e(t('shadow-saas-requests.send')); ?></button>
                            <a class="pp-btn alt" href="shadow-saas-requests.php"><?php echo e(t('shadow-saas-requests.cancel')); ?></a>
                        </div>
                    </form>
                </div>
                <?php endif; ?>

<?php else: ?>
                <div class="pp-head">
                    <div>
                        <h1 class="page-title" style="margin:0;"><?php echo e(t('shadow-saas-requests.title')); ?></h1>
                        <p><?php echo e(t('shadow-saas-requests.intro')); ?></p>
                    </div>
                    <?php if ($canManage && $usesFairTprm): ?><a class="pp-btn" href="shadow-saas-requests.php?new=1" id="sr-new-btn"><?php echo e(t('shadow-saas-requests.new_request')); ?></a><?php endif; ?>
                </div>
                <?php if (!$usesFairTprm): ?><div class="sr-warn"><?php echo e(t('shadow-saas-requests.method_is_grip_list')); ?></div><?php endif; ?>
                <div class="sr-bar">
                    <div class="sr-chips">
                        <?php foreach (['review' => $srCounts['awaiting_review'], 'waiting' => $srCounts['awaiting_response'], 'approved' => $srCounts['approved'], 'denied' => $srCounts['denied'], 'closed' => null, 'all' => $srCounts['total']] as $fk => $fn): ?>
                        <a class="pp-chip<?php echo $srFilter === $fk ? ' on' : ''; ?>" href="?<?php echo e(http_build_query(['filter' => $fk] + ($srSearch !== '' ? ['q' => $srSearch] : []))); ?>"><?php echo e(t('shadow-saas-requests.filter_' . $fk)); ?><?php if ($fn !== null): ?><span class="n"><?php echo (int)$fn; ?></span><?php endif; ?></a>
                        <?php endforeach; ?>
                    </div>
                    <form method="GET" class="sr-search">
                        <input type="hidden" name="filter" value="<?php echo e($srFilter); ?>">
                        <input type="search" name="q" value="<?php echo e($srSearch); ?>" placeholder="<?php echo e(t('shadow-saas-requests.search_placeholder')); ?>" aria-label="<?php echo e(t('shadow-saas-requests.search_placeholder')); ?>">
                        <button type="submit" class="pp-chip"><?php echo e(t('shadow-saas-posture.filter')); ?></button>
                    </form>
                </div>
                <?php if (!$srRows): ?>
                    <div class="pp-empty"><?php echo e(t('shadow-saas-requests.none')); ?></div>
                <?php else: ?>
                <div style="overflow-x:auto;">
                <table class="data-table" id="sr-table">
                    <thead><tr>
                        <th><?php echo e(t('shadow-saas-requests.col_app')); ?></th>
                        <th><?php echo e(t('shadow-saas-requests.col_requester')); ?></th>
                        <th><?php echo e(t('shadow-saas-requests.col_choice')); ?></th>
                        <th><?php echo e(t('shadow-saas-requests.col_status')); ?></th>
                        <th><?php echo e(t('shadow-saas-requests.col_sent')); ?></th>
                        <th><?php echo e(t('shadow-saas-requests.col_submitted')); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($srRows as $row): ?>
                    <tr class="sr-row" data-request-id="<?php echo (int)$row['id']; ?>" data-href="shadow-saas-requests.php?id=<?php echo (int)$row['id']; ?>">
                        <td><a class="sr-name sr-link" href="shadow-saas-requests.php?id=<?php echo (int)$row['id']; ?>"><?php echo e($row['app_name']); ?></a>
                            <?php if ($row['app_domain']): ?><div class="sr-sub"><?php echo e($row['app_domain']); ?></div><?php endif; ?></td>
                        <td><?php echo e(trim(($row['submitter_first_name'] ?? '') . ' ' . ($row['submitter_last_name'] ?? '')) ?: ($row['requester_name'] ?: '')); ?>
                            <div class="sr-sub"><?php echo e($row['requester_email']); ?></div></td>
                        <td><?php echo $row['choice_label'] ? e($row['choice_label']) : '<span class="pp-muted">&mdash;</span>'; ?></td>
                        <td><?php echo srStatusPill($row); ?><?php if ($row['email_status'] === 'failed' || $row['email_status'] === 'disabled'): ?><div class="sr-sub" style="color:#b91c1c;"><?php echo e(t('shadow-saas-requests.email_' . $row['email_status'])); ?></div><?php endif; ?></td>
                        <td style="white-space:nowrap;"><?php echo srDate($row['sent_at']); ?><?php if ($row['sent_by_name']): ?><div class="sr-sub"><?php echo e($row['sent_by_name']); ?></div><?php endif; ?></td>
                        <td style="white-space:nowrap;"><?php echo srDate($row['submitted_at']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php endif; ?>
<?php endif; ?>
            </main>
        </div>

        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme['footer_logo_url'])): ?>
                            <a class="brand" href="index.php"><img src="<?php echo e($theme['footer_logo_url']); ?>" alt="Footer Logo" style="max-height: 45px;"></a>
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
        // Review / resend / cancel: the dispatch key rides on a hidden input set
        // from the clicked button, so it survives any submit-button handling.
        (function () {
            var form = document.getElementById('sr-review-form');
            if (!form) return;
            form.addEventListener('submit', function (e) {
                var btn = e.submitter;
                if (!btn || !btn.getAttribute('data-sr-action')) { e.preventDefault(); return; }
                var msg = btn.getAttribute('data-sr-confirm');
                if (msg && !confirm(msg)) { e.preventDefault(); return; }
                document.getElementById('sr-review-action').value = btn.getAttribute('data-sr-action');
            });
        })();
    </script>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
