<?php
/**
 * Ask for an NDA - public page behind the reusable link (no login).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Form, emailed code, thank you. The page answers the same whether or not the named person or an earlier agreement
 * exists: a person here looks at every request first. Opening the link changes nothing. Rules live in NdaStart.
 */

require_once 'includes/init.php';
require_once __DIR__ . '/includes/classes/NdaStart.php';

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');

$security = Security::getInstance();
$session = Session::getInstance();
$start = new NdaStart();
$post = fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
$token = $post('k') !== '' ? $post('k') : (is_string($_GET['k'] ?? null) ? $_GET['k'] : '');
$link = $start->findLink($token);
$self = 'nda-start.php?k=' . rawurlencode($token);
$fieldsOf = ['name' => 'name', 'email' => 'email', 'company' => 'organization', 'our_contact' => 'off'];

if ($link && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = null; $go = $self;
    try {
        if (!$security->validateCSRFToken($post('csrf_token'))) throw new RuntimeException('contract-portal.err_session');
        $r = $start->current($link);
        switch ($post('op')) {
            case 'begin':
                $x = $start->begin($link, array_combine($k = array_keys($fieldsOf), array_map($post, $k)), $security->getClientIP());
                $flash = [$x === 'sent' ? 'ok' : 'err', 'contract-portal.code_' . $x];
                break;
            case 'send_code':
                $x = $r ? $start->sendCode($link, $r) : '';
                $flash = [$x === 'sent' ? 'ok' : 'err', $r ? 'contract-portal.code_' . $x : 'nda.start_err_again'];
                break;
            case 'confirm':
                $x = $r ? $start->confirm($link, $r, $post('code')) : 'expired';
                if ($x === 'ok') $go .= '&done=1'; else $flash = ['err', !$r || $x === 'locked' ? 'nda.start_err_again' : 'contract-portal.code_' . $x];
                break;
            case 'again':
                $start->forget();
                break;
            default:
                $flash = ['err', 'contract-portal.err_generic'];
        }
    } catch (Throwable $e) {
        $msg = $e->getMessage();
        if (!preg_match('/^(nda|contract-portal|contracts)\.(nda_|start_)?err_[a-z_]+$/', $msg)) { error_log('nda-start: ' . $msg); $msg = 'contract-portal.err_generic'; }
        $flash = ['err', $msg];
        if ($post('op') === 'begin') $session->set('nda_start_typed', array_map(fn($v) => mb_substr(mb_scrub($v), 0, 254), array_combine($k = array_keys($fieldsOf), array_map($post, $k))));
    }
    if ($flash) $session->set('nda_start_flash', $flash);
    header('Location: ' . $go);
    exit;
}
if (!$link) http_response_code(404);

$row = $link ? $start->current($link) : null;
$step = !$link ? 'invalid' : ($row ? 'code' : (isset($_GET['done']) ? 'done' : 'form'));
$flash = $session->get('nda_start_flash');
if ($flash) $session->set('nda_start_flash', null);
$typed = (array)$session->get('nda_start_typed');
if ($typed) $session->set('nda_start_typed', null);
$csrfToken   = $security->generateCSRFToken();
$companyName = (string)getAppConfig('company_name', '');
$logoUrl     = (string)getAppConfig('logo_url', '');
$headerColor = getAppConfig('header_color', '#35a0a3') ?: '#35a0a3';
$buttonColor = getAppConfig('button_color', '#35a0a3') ?: '#35a0a3';
foreach (['headerColor', 'buttonColor'] as $cv) {
    if (!preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $$cv)) $$cv = '#35a0a3';
}
$hidden = fn(string $op): string => '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '"><input type="hidden" name="k" value="' . e($token) . '"><input type="hidden" name="op" value="' . e($op) . '">';
?><!DOCTYPE html>
<html lang="<?php echo e(substr((string)currentLanguage(), 0, 10)); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo e(t('nda.start_h')); ?><?php echo $companyName !== '' ? ' - ' . e($companyName) : ''; ?></title>
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <style nonce="<?php echo cspNonce(); ?>">
        :root { --hdr: <?php echo e($headerColor); ?>; --btn: <?php echo e($buttonColor); ?>; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; background: #f4f4f5; color: #1f2937; }
        .cp-head { background: var(--hdr); color: #fff; padding: 24px 16px; text-align: center; }
        .cp-head img { max-width: 220px; max-height: 76px; padding: 8px 14px; background: #fff; border-radius: 8px; }
        /* A company logo keeps its white plate in dark mode too; the default logo turns white there. */
        .cp-head img:not([src*="logo-default"]):not(.keep-colors) { background: #fff; }
        .cp-head h1 { margin: 10px 0 0; font-size: 20px; font-weight: 600; }
        .cp-wrap { max-width: 720px; margin: 0 auto; padding: 24px 16px 48px; }
        .cp-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 22px 24px; margin-bottom: 16px; }
        .cp-card h2 { margin: 0 0 8px; font-size: 19px; }
        .cp-card p { line-height: 1.6; font-size: 15px; margin: 0 0 12px; }
        .cp-card .cp-small { color: #6b7280; font-size: 12px; margin-top: 10px; }
        .cp-btn { display: inline-block; background: var(--btn); color: #fff; border: 0; border-radius: 6px; padding: 10px 18px; font: inherit; font-size: 15px; cursor: pointer; text-decoration: none; }
        .cp-btn-outline { background: #fff; color: #1f2937; border: 1px solid #d1d5db; }
        .cp-btn:focus-visible { outline: 3px solid #1f2937; outline-offset: 2px; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 10px 0 4px; }
        input[type=text] { width: 100%; font: inherit; font-size: 15px; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; background: #fff; }
        input.cp-code { max-width: 200px; letter-spacing: 6px; font-size: 22px; text-align: center; }
        .cp-msg { border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; font-size: 14px; }
        .cp-ok { background: #dcfce7; color: #166534; }
        .cp-err { background: #fee2e2; color: #991b1b; }
        .cp-row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-top: 12px; }
    </style>
</head>
<body>
    <header class="cp-head">
        <?php if ($logoUrl !== ''): ?><img src="<?php echo e($logoUrl); ?>" alt="<?php echo e($companyName ?: 'Logo'); ?>"><?php endif; ?>
        <h1><?php echo e(t('nda.start_h')); ?></h1>
    </header>
    <main class="cp-wrap" id="ndaStart" data-step="<?php echo e($step); ?>">
        <?php if ($flash): ?><div class="cp-msg <?php echo $flash[0] === 'ok' ? 'cp-ok' : 'cp-err'; ?>" id="ndaFlash" role="<?php echo $flash[0] === 'ok' ? 'status' : 'alert'; ?>" data-key="<?php echo e($flash[1]); ?>"><?php echo e(t($flash[1])); ?></div><?php endif; ?>
        <?php if ($step === 'invalid'): ?>
        <div class="cp-card"><h2><?php echo e(t('nda.st_invalid')); ?></h2><p><?php echo e(t('nda.st_invalid_body')); ?></p></div>
        <?php elseif ($step === 'done'): ?>
        <div class="cp-card"><h2><?php echo e(t('nda.start_done')); ?></h2><p><?php echo e(t('nda.start_done_p')); ?></p>
            <a id="startAnother" href="<?php echo e($self); ?>"><?php echo e(t('nda.start_another')); ?></a></div>
        <?php elseif ($step === 'code'): ?>
        <div class="cp-card">
            <h2><?php echo e(t('contract-portal.verify_heading')); ?></h2>
            <?php if (($flash[1] ?? '') !== 'contract-portal.code_failed'): ?><p><?php echo e(t('nda.start_code_p', (string)$row['contact_email'])); ?></p><?php endif; ?>
            <form method="post" action="nda-start.php" id="confirmForm"><?php echo $hidden('confirm'); ?>
                <label for="code"><?php echo e(t('contract-portal.code_label')); ?></label>
                <input type="text" class="cp-code" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,8}" maxlength="8" required autofocus>
                <div class="cp-row"><button type="submit" class="cp-btn" id="confirmSubmit"><?php echo e(t('contract-portal.verify_btn')); ?></button></div></form>
            <div class="cp-row">
                <form method="post" action="nda-start.php"><?php echo $hidden('send_code'); ?><button type="submit" class="cp-btn cp-btn-outline" id="sendCode"><?php echo e(t('contract-portal.send_again')); ?></button></form>
                <form method="post" action="nda-start.php"><?php echo $hidden('again'); ?><button type="submit" class="cp-btn cp-btn-outline" id="startOver"><?php echo e(t('nda.start_over')); ?></button></form></div>
        </div>
        <?php else: ?>
        <div class="cp-card">
            <h2><?php echo e(t('nda.start_form_h')); ?></h2>
            <p><?php echo e(t('nda.start_form_p')); ?></p>
            <form method="post" action="nda-start.php" id="startForm"><?php echo $hidden('begin'); ?>
                <?php foreach ($fieldsOf as $k => $auto): $mail = in_array($k, ['email', 'our_contact'], true); ?>
                <label for="<?php echo $k; ?>"><?php echo e(t('nda.start_' . $k)); ?></label>
                <input type="text" id="<?php echo $k; ?>" name="<?php echo $k; ?>" maxlength="<?php echo $mail ? 254 : 100; ?>" autocomplete="<?php echo $auto; ?>"<?php echo $mail ? ' inputmode="email"' : ''; ?> required value="<?php echo e((string)($typed[$k] ?? '')); ?>">
                <?php endforeach; ?>
                <p class="cp-small"><?php echo e(t('nda.start_privacy')); ?></p>
                <div class="cp-row"><button type="submit" class="cp-btn" id="startSubmit"><?php echo e(t('nda.start_btn')); ?></button></div></form>
        </div>
        <?php endif; ?>
    </main>
    <?php include __DIR__ . '/includes/csp_behaviors.php'; ?>
</body>
</html>
