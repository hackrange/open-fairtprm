<?php
/**
 * Employee NDA - public page for the invited employee (no login, no account).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The invitation opens this page with ?t=<token>. Before the emailed code or the company sign-in it shows no name, no employer
 * and no agreement; opening the link changes nothing (mail scanners open every link). Then: details, read, ask, propose
 * wording, sign or decline. All rules live in EmployeeNdas. Unknown links get a neutral 404: there is no way to sign up here.
 */

require_once 'includes/init.php';

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');

$security = Security::getInstance();
$session = Session::getInstance();
$db = Database::getInstance();
$ndas = new EmployeeNdas($db);
$post = fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';

// Back from the company sign-in.
if (is_string($_GET['s'] ?? null) && EmployeeNdaAccess::enabled()) {
    $back = EmployeeNdaSignin::finish($db, $ndas, $_GET['s']);
    if ($back['flash']) $session->set('employee_nda_flash', $back['flash']);
    header('Location: employee-nda.php' . ($back['token'] !== '' ? '?t=' . rawurlencode($back['token']) : ''));
    exit;
}

$token = $post('t') !== '' ? $post('t') : (is_string($_GET['t'] ?? null) ? $_GET['t'] : '');
$nda = $ndas->findByToken($token);
$state = $nda ? $ndas->state($nda) : 'invalid';
$self = 'employee-nda.php?t=' . rawurlencode($token);
$typed = [];

if (in_array($state, ['open', 'signed'], true) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = null; $go = $self;
    try {
        if (!$security->validateCSRFToken($post('csrf_token'))) throw new RuntimeException('contract-portal.err_session');
        switch ($post('op')) {
            case 'send_code':
                $x = $ndas->sendCode($nda);
                $flash = [$x === 'sent' ? 'ok' : 'err', 'contract-portal.code_' . $x];
                break;
            case 'verify':
                $x = $ndas->verifyCode($nda, $post('code'));
                $flash = $x === 'ok' ? ['ok', 'contract-portal.verified'] : ['err', 'contract-portal.code_' . $x];
                break;
            case 'sso':
                $to = EmployeeNdaSignin::begin($db, $ndas, $nda, $token);
                // A page and no redirect: the content policy lets a form end on this site only.
                echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="referrer" content="no-referrer"><meta http-equiv="refresh" content="0;url=' . e($to) . '"></head><body><p><a href="' . e($to) . '">'
                    . e(t('employee-nda.sso_btn')) . '</a></p></body></html>';
                exit;
            case 'details':
                $x = $ndas->saveDetails($nda, ['employee_name' => $post('employee_name'), 'job_title' => $post('job_title'), 'department' => $post('department'), 'work_state' => $post('work_state')]);
                $flash = ['ok', $x === 'held' ? 'employee-nda.done_held' : 'employee-nda.done_details'];
                break;
            case 'ask':
                $ndas->ask($nda, $post('body'), $post('paragraph') !== '' ? (int)$post('paragraph') : -1, (int)$post('generation'));
                $flash = ['ok', 'employee-nda.done_ask'];
                break;
            case 'sign':
                $ndas->sign($nda, (int)$post('generation'), $post('digest'), $post('typed'), $post('consent') === '1', $post('intent') === '1');
                $flash = ['ok', 'employee-nda.done_sign'];
                break;
            case 'decline':
                $ndas->decline($nda, $post('reason'));
                $flash = ['ok', 'nda.done_declined'];
                break;
            default:
                $flash = ['err', 'contract-portal.err_generic'];
        }
    } catch (Throwable $e) {
        $msg = $e->getMessage();
        if (!preg_match('/^(nda|employee-nda|contract-portal|contract-sign|contracts)\.(nda_)?err_[a-z_]+$/', $msg)) { error_log('employee-nda: ' . $msg); $msg = 'contract-portal.err_generic'; }
        $flash = ['err', $msg];
        // What they typed is not lost over one wrong character.
        if (in_array($post('op'), ['ask', 'decline'], true)) $session->set('employee_nda_text', ['id' => (int)$nda['id'], 'op' => $post('op'), 'text' => mb_substr(mb_scrub($post($post('op') === 'ask' ? 'body' : 'reason'), 'UTF-8'), 0, 4000)]);
        if ($post('op') === 'details') $session->set('employee_nda_typed', ['id' => (int)$nda['id']] + array_map(fn($k) => mb_substr(mb_scrub($post($k), 'UTF-8'), 0, 300), array_combine($ks = ['employee_name', 'job_title', 'department', 'work_state'], $ks)));
    }
    if ($flash) $session->set('employee_nda_flash', $flash);
    header('Location: ' . $go);
    exit;
}

$verified = in_array($state, ['open', 'signed'], true) && $ndas->isVerified($nda);
if ($verified && isset($_GET['pdf'])) {
    try {
        $bytes = $state === 'signed' ? $ndas->ownCopy($nda) : ($nda['preview'] !== null ? $ndas->pdf($nda) : null);
        if ($bytes !== null) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . ($state === 'signed' ? 'Signed-agreement.pdf' : 'Agreement.pdf') . '"');
            header('Content-Length: ' . strlen($bytes));
            header('X-Content-Type-Options: nosniff');
            echo $bytes;
            exit;
        }
    } catch (Throwable $e) {
        error_log('employee-nda pdf: ' . $e->getMessage());
        $session->set('employee_nda_flash', ['err', 'contract-portal.err_generic']);
    }
    header('Location: ' . $self);
    exit;
}

$view = null; $text = []; $talk = [];
if ($verified && $state === 'open') {
    $view = $ndas->view($nda);
    if ($view['ready']) $text = $ndas->paragraphs($nda);
    $talk = $ndas->messagesForEmployee($nda);
}
if ($state === 'invalid') http_response_code(404);
elseif (!in_array($state, ['open', 'signed', 'declined'], true)) http_response_code(410);

$flash = $session->get('employee_nda_flash');
if ($flash) $session->set('employee_nda_flash', null);
if ($verified && is_array($was = $session->get('employee_nda_typed'))) {
    if ((int)($was['id'] ?? 0) === (int)$nda['id']) $typed = $was;
    $session->set('employee_nda_typed', null);
}
$kept = ['op' => '', 'text' => ''];
if ($verified && is_array($was = $session->get('employee_nda_text'))) {
    if ((int)($was['id'] ?? 0) === (int)$nda['id']) $kept = $was;
    $session->set('employee_nda_text', null);
}
$csrfToken   = $security->generateCSRFToken();
$companyName = (string)getAppConfig('company_name', '');
$logoUrl     = (string)getAppConfig('logo_url', '');
$headerColor = getAppConfig('header_color', '#35a0a3') ?: '#35a0a3';
$buttonColor = getAppConfig('button_color', '#35a0a3') ?: '#35a0a3';
foreach (['headerColor', 'buttonColor'] as $cv) {
    if (!preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $$cv)) $$cv = '#35a0a3';
}
$hidden = fn(string $op): string => '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '"><input type="hidden" name="t" value="' . e($token) . '"><input type="hidden" name="op" value="' . e($op) . '">';
$waiting = $view && in_array($view['hold'], ['question', 'change'], true);
$step = !$verified ? 1 : (!$view || (!$waiting && (!$view['ready'] || $view['hold'] !== '' || $typed || (isset($_GET['edit']) && !$view['custom']))) ? 2 : 3);
?><!DOCTYPE html>
<html lang="<?php echo e(substr((string)currentLanguage(), 0, 10)); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo e(t('employee-nda.page_title')); ?></title>
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
<?php require __DIR__ . '/includes/pages/employee-nda/style.php'; ?>
</head>
<body>
    <header class="cp-head">
        <?php if ($logoUrl !== ''): ?><img src="<?php echo e($logoUrl); ?>" alt="<?php echo e($companyName ?: 'Logo'); ?>"><?php endif; ?>
        <h1><?php echo e(t('employee-nda.page_title')); ?></h1>
    </header>
    <main class="cp-wrap" id="nda" data-state="<?php echo e($state); ?>" data-step="<?php echo $state === 'open' ? $step : 0; ?>" data-hold="<?php echo e($view['hold'] ?? ''); ?>">
        <?php if ($flash): ?><div class="cp-msg <?php echo $flash[0] === 'ok' ? 'cp-ok' : 'cp-err'; ?>" id="ndaFlash" role="<?php echo $flash[0] === 'ok' ? 'status' : 'alert'; ?>" data-key="<?php echo e($flash[1]); ?>"><?php echo e(t($flash[1])); ?></div><?php endif; ?>
<?php require __DIR__ . '/includes/pages/employee-nda/view.php'; ?>
    </main>
    <?php include __DIR__ . '/includes/csp_behaviors.php'; ?>
</body>
</html>
