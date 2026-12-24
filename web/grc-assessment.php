<?php
/**
 * FairScore Unified Assessment - Main Page
 *
 * Author: Tim Rice - Hack Range
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Single questionnaire covering ALL major cybersecurity frameworks with
 * zero duplicate questions. FairScore maturity rating (1-4), auto-gap
 * detection, cross-framework impact analysis, and task management.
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
$isContributor = hasGroup('grc_contributors');

if (!$isAdmin && !$isCyberGRC && !$isAuditor && !$isContributor) {
    http_response_code(403);
    die(e(t('grc-assessment.access_denied')));
}

$readOnly = !$isAdmin && !$isCyberGRC && $isAuditor && !$isContributor;
$canManage = $isAdmin || $isCyberGRC;

$uas = UnifiedAssessmentService::getInstance();
$aiEnabled = AIPlatformService::getInstance()->isEnabled();
$msg = '';
$msgType = '';

// POST handlers
require __DIR__ . '/includes/pages/grc-assessment/actions.php';

// Handle redirect messages
if (isset($_GET['created'])) { $msg = t('grc-assessment.assessment_created'); $msgType = 'success'; }
if (isset($_GET['duplicated_full'])) { $msg = t('grc-assessment.duplicated_full'); $msgType = 'success'; }
if (isset($_GET['duplicated_template'])) { $msg = t('grc-assessment.duplicated_template'); $msgType = 'success'; }
if (isset($_GET['archived'])) { $msg = t('grc-assessment.assessment_archived'); $msgType = 'success'; }
if (isset($_GET['unarchived'])) {
    $msg = t('grc-assessment.assessment_restored', GRCService::assessmentStatusLabel((string)$_GET['unarchived']));
    $msgType = 'success';
}
if (isset($_GET['deleted'])) { $msg = t('grc-assessment.assessment_deleted'); $msgType = 'success'; }

if (!isset($csrfToken)) {
    $csrfToken = $security->generateCSRFToken();
}

// Load data
$users_list = $uas->getAssignableUsers();
$grc = GRCService::getInstance();
$scopes = $grc->getScopes();
$questionCount = $uas->getQuestionCount();

// View logic
$viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$assessmentDetail = null;
$responses = [];
$answerable = null;   // for a contributor: the questions they may answer; null means no such limit
$domains = $uas->getDomains();
$progress = null;
$domainScores = [];
$activeDomain = isset($_GET['domain']) ? (int)$_GET['domain'] : 0;

// my_tasks filter: only show questions with tasks assigned to current user
$myTasksFilter = isset($_GET['my_tasks']) && $_GET['my_tasks'] === '1';

if ($viewId > 0) {
    $assessmentDetail = $uas->getAssessment($viewId);
    if ($assessmentDetail) {
        $responses = $uas->getResponses($viewId, $activeDomain ?: null);
        $progress = $uas->getAssessmentProgress($viewId);
        $domainScores = $uas->getDomainScores($viewId);
        if (!$canManage && $isContributor) {
            $answerable = array_flip($uas->getAnswerableQuestionIds($viewId, (int)$user['id']));
        }
        // Load tasks for this assessment, build lookup by question_id
        $assessmentTasks = $uas->getTasks($viewId);
        $tasksByQuestion = [];
        foreach ($assessmentTasks as $tk) {
            $qid = (int)($tk['question_id'] ?? 0);
            if ($qid > 0) {
                $tasksByQuestion[$qid][] = $tk;
            }
        }

        // Filter responses to only show questions with tasks assigned to current user
        if ($myTasksFilter) {
            $myTaskQuestionIds = [];
            foreach ($assessmentTasks as $tk) {
                if ((int)($tk['assigned_to'] ?? 0) === (int)$user['id'] && in_array($tk['status'], ['open', 'in_progress'])) {
                    $qid = (int)($tk['question_id'] ?? 0);
                    if ($qid > 0) {
                        $myTaskQuestionIds[$qid] = true;
                    }
                }
            }
            $responses = array_values(array_filter($responses, function($r) use ($myTaskQuestionIds) {
                return isset($myTaskQuestionIds[(int)$r['question_id']]);
            }));
        }
    }
}

// List assessments
$statusFilter = $_GET['status'] ?? '';
$assessments = $uas->getAssessments($statusFilter ?: null, !$statusFilter);

$_page = 'grc_assessment';
?>
<?php require __DIR__ . '/includes/pages/grc-assessment/view/head.php'; ?>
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
            <h1 style="font-size:26px;margin:0 0 6px;color:#333;font-weight:600;"><?php echo e(t('grc-assessment.heading')); ?></h1>
            <p style="color:#6b7280;margin:0 0 30px;"><?php echo e(t('grc-assessment.subheading')); ?></p>

            <?php if ($msg): ?>
            <div class="alert alert-<?php echo e($msgType); ?>"><?php echo e($msg); ?></div>
            <?php endif; ?>

<?php if ($assessmentDetail): ?>
<?php require __DIR__ . '/includes/pages/grc-assessment/view/detail.php'; ?>
<?php require __DIR__ . '/includes/pages/grc-assessment/view/detail-modals.php'; ?>
<?php else: ?>
<?php require __DIR__ . '/includes/pages/grc-assessment/view/list.php'; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/pages/grc-assessment/view/script-main.php'; ?>
<?php require __DIR__ . '/includes/pages/grc-assessment/view/script-responses.php'; ?>
<?php require __DIR__ . '/includes/pages/grc-assessment/view/script-assistant.php'; ?>
<?php require __DIR__ . '/includes/pages/grc-assessment/view/script-evidence.php'; ?>
<?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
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
                    <span class="copyright-year"><?php echo date('Y'); ?></span><span>.&nbsp;</span>
                    <span><?php echo e(t('grc-assessment.all_rights_reserved')); ?></span>
                </p>
            </div>
        </div>
    </footer>
</div>
</body>
</html>
