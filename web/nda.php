<?php
/**
 * Self-service NDA - public page for the other company (no login).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The invitation from Legal > NDAs opens this page with ?t=<token>. Nothing but our company name is shown until the
 * emailed code is entered; opening the link changes nothing (mail scanners open every link). Then: details, read,
 * and accept, propose a change, ask, or decline. All rules live in NdaRequests. Unknown tokens get a neutral 404.
 */

require_once 'includes/init.php';
require_once __DIR__ . '/includes/classes/NdaRequests.php';

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');

$security = Security::getInstance();
$session = Session::getInstance();
$nda = new NdaRequests();
$post = fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
$token = $post('t') !== '' ? $post('t') : (is_string($_GET['t'] ?? null) ? $_GET['t'] : '');
$req = $nda->findByToken($token);
$state = $req ? $nda->state($req) : 'invalid';
$self = 'nda.php?t=' . rawurlencode($token);

if ($state === 'open' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['ok', 'nda.saved']; $go = $self;
    try {
        if (!$security->validateCSRFToken($post('csrf_token'))) throw new RuntimeException('contract-portal.err_session');
        switch ($post('op')) {
            case 'send_code':
                $r = $nda->sendCode($req);
                $flash = [$r === 'sent' ? 'ok' : 'err', 'contract-portal.code_' . $r];
                break;
            case 'verify':
                $r = $nda->verifyCode($req, $post('code'));
                $flash = $r === 'ok' ? ['ok', 'contract-portal.verified'] : ['err', 'contract-portal.code_' . $r];
                break;
            case 'details':
                $nda->saveDetails($req, array_combine($k = ['their_company', ...array_keys(NdaRequests::ADDRESS)], array_map($post, $k)));
                break;
            case 'accept':
                $other = $post('who') === 'other' ? ['name' => $post('signer_name'), 'email' => $post('signer_email'), 'title' => $post('signer_title')] : null;
                $flash = ['ok', 'nda.done_' . $nda->accept($req, (int)$post('generation'), $post('digest'), $post('may_sign') === '1', $post('title'), $other)];
                break;
            case 'propose':
                $u = $nda->propose($req);
                if ($u !== '') $go = 'contract-portal.php?t=' . rawurlencode(substr($u, -64));
                $flash = $u !== '' ? null : ['ok', 'nda.done_review'];
                break;
            case 'ask':
                if (trim($post('body')) === '') throw new InvalidArgumentException('contract-portal.err_message_empty');
                $u = $nda->propose($req, $post('body'));
                if ($u !== '') $go = 'contract-portal.php?t=' . rawurlencode(substr($u, -64));
                $flash = $u !== '' ? null : ['ok', 'nda.done_review'];
                break;
            case 'decline':
                $nda->decline($req, $post('reason'));
                $flash = ['ok', 'nda.done_declined'];
                break;
            default:
                $flash = ['err', 'contract-portal.err_generic'];
        }
    } catch (Throwable $e) {
        $msg = $e->getMessage();
        if (!preg_match('/^(nda|contract-portal|contracts)\.(nda_)?err_[a-z_]+$/', $msg)) { error_log('nda: ' . $msg); $msg = 'contract-portal.err_generic'; }
        $flash = ['err', $msg];
        // What they typed is not lost over one wrong character.
        if ($post('op') === 'details') $session->set('nda_typed', array_map(fn($v) => mb_substr(mb_scrub($v), 0, 300), array_combine($k = ['their_company', ...array_keys(NdaRequests::ADDRESS)], array_map($post, $k))));
    }
    if ($flash) $session->set('nda_flash', $flash);
    header('Location: ' . $go);
    exit;
}

$verified = $state === 'open' && $nda->isVerified($req);
$view = $text = null;
if ($verified) {
    $view = $nda->view($req);
    if ($view['ready']) {
        $bytes = $nda->preview($req);
        if (isset($_GET['download'])) {
            header('Content-Type: ' . ContractDocx::MIME);
            header('Content-Disposition: attachment; filename="NDA.docx"');
            header('Content-Length: ' . strlen($bytes));
            header('X-Content-Type-Options: nosniff');
            echo $bytes;
            exit;
        }
        $text = $nda->previewText($req);
    }
}
if ($state === 'invalid') http_response_code(404);
elseif ($state !== 'open' && !in_array($state, ['signing', 'review', 'declined'], true)) http_response_code(410);

$flash = $session->get('nda_flash');
if ($flash) $session->set('nda_flash', null);
$typed = (array)$session->get('nda_typed');
if ($typed) $session->set('nda_typed', null);
$csrfToken   = $security->generateCSRFToken();
$companyName = (string)getAppConfig('company_name', '');
$logoUrl     = (string)getAppConfig('logo_url', '');
$headerColor = getAppConfig('header_color', '#35a0a3') ?: '#35a0a3';
$buttonColor = getAppConfig('button_color', '#35a0a3') ?: '#35a0a3';
foreach (['headerColor', 'buttonColor'] as $cv) {
    if (!preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $$cv)) $$cv = '#35a0a3';
}
$hidden = fn(string $op): string => '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '"><input type="hidden" name="t" value="' . e($token) . '"><input type="hidden" name="op" value="' . e($op) . '">';
$val = fn(string $k): string => e((string)($typed[$k] ?? $view['fields']['parts'][$k] ?? $view['fields'][$k] ?? ''));
$step = !$verified ? 1 : (!$view['ready'] || $typed || isset($_GET['edit']) ? 2 : 3);
?><!DOCTYPE html>
<html lang="<?php echo e(substr((string)currentLanguage(), 0, 10)); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo e(t('nda.page_title')); ?><?php echo $companyName !== '' ? ' - ' . e($companyName) : ''; ?></title>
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
        .cp-card h3 { margin: 0 0 8px; font-size: 16px; }
        .cp-card p { line-height: 1.6; font-size: 15px; margin: 0 0 12px; }
        .cp-sub { color: #6b7280; font-size: 14px; }
        .cp-small { color: #6b7280; font-size: 12px; }
        .cp-note { background: #f9fafb; border-left: 3px solid #d1d5db; padding: 10px 14px; margin: 0 0 14px; font-size: 14px; color: #374151; white-space: pre-wrap; }
        .cp-btn { display: inline-block; background: var(--btn); color: #fff; border: 0; border-radius: 6px; padding: 10px 18px; font: inherit; font-size: 15px; cursor: pointer; text-decoration: none; }
        .cp-btn-outline { background: #fff; color: #1f2937; border: 1px solid #d1d5db; }
        .cp-btn:focus-visible { outline: 3px solid #1f2937; outline-offset: 2px; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 10px 0 4px; }
        input[type=text], input[type=file], textarea { width: 100%; font: inherit; font-size: 15px; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; background: #fff; }
        input.cp-code { max-width: 200px; letter-spacing: 6px; font-size: 22px; text-align: center; }
        .cp-check { display: flex; gap: 8px; align-items: flex-start; font-weight: normal; font-size: 14px; }
        .cp-check input { margin-top: 3px; }
        .cp-msg { border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; font-size: 14px; }
        .cp-ok { background: #dcfce7; color: #166534; }
        .cp-err { background: #fee2e2; color: #991b1b; }
        .cp-list { list-style: none; padding: 0; margin: 0; font-size: 14px; }
        .cp-list li { padding: 8px 0; border-top: 1px solid #f1f5f9; }
        .cp-mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; }
        .cp-row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-top: 12px; }
        input[type=email] { width: 100%; font: inherit; font-size: 15px; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; background: #fff; }
        .cp-steps { display: flex; flex-wrap: wrap; gap: 6px 18px; list-style: none; padding: 0; margin: 0 0 16px; font-size: 14px; color: #6b7280; }
        .cp-steps [aria-current] { color: #1f2937; font-weight: 600; }
        .cp-doc { max-height: 60vh; overflow: auto; border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px 18px; margin: 12px 0; }
        .cp-doc p { font-size: 15px; }
        details.cp-more { border-top: 1px solid #e5e7eb; padding: 10px 0; }
        details.cp-more summary { cursor: pointer; font-size: 15px; }
        fieldset { border: 0; padding: 0; margin: 14px 0 0; }
        legend { font-weight: 600; padding: 0; }
        #otherSigner { display: none; }
        #acceptForm:has(#who_other:checked) #otherSigner { display: block; }
        #acceptForm:has(#who_other:checked) #selfSigner { display: none; }
    </style>
</head>
<body>
    <header class="cp-head">
        <?php if ($logoUrl !== ''): ?><img src="<?php echo e($logoUrl); ?>" alt="<?php echo e($companyName ?: 'Logo'); ?>"><?php endif; ?>
        <h1><?php echo e(t('nda.page_title')); ?></h1>
    </header>
    <main class="cp-wrap" id="nda" data-state="<?php echo e($state); ?>" data-step="<?php echo $state === 'open' ? $step : 0; ?>">
        <?php if ($flash): ?><div class="cp-msg <?php echo $flash[0] === 'ok' ? 'cp-ok' : 'cp-err'; ?>" id="ndaFlash" role="<?php echo $flash[0] === 'ok' ? 'status' : 'alert'; ?>" data-key="<?php echo e($flash[1]); ?>"><?php echo e(t($flash[1])); ?></div><?php endif; ?>
        <?php if ($state !== 'open'): ?>
        <div class="cp-card"><h2><?php echo e(t('nda.st_' . $state)); ?></h2><p><?php echo e(t('nda.st_' . $state . '_body')); ?></p></div>
        <?php else: ?>
        <ol class="cp-steps"><?php foreach ([1 => 'verify', 2 => 'details', 3 => 'read'] as $i => $k): ?><li<?php echo $i === $step ? ' aria-current="step"' : ''; ?>><?php echo e(t('nda.step_' . $k)); ?></li><?php endforeach; ?></ol>
        <?php if ($step === 1): ?>
        <div class="cp-card" id="verifyCard">
            <h2><?php echo e(t('contract-portal.verify_heading')); ?></h2>
            <p><?php echo e(t('contract-portal.verify_intro', ContractPortalService::maskEmail((string)$req['contact_email']))); ?></p>
            <form method="post" action="nda.php" class="cp-row"><?php echo $hidden('send_code'); ?>
                <button type="submit" class="cp-btn<?php echo $req['otp_hash'] !== null ? ' cp-btn-outline' : ''; ?>" id="sendCode"><?php echo e(t($req['otp_hash'] !== null ? 'contract-portal.send_again' : 'contract-portal.send_code')); ?></button></form>
            <?php if ($req['otp_hash'] !== null): ?>
            <form method="post" action="nda.php" id="verifyForm"><?php echo $hidden('verify'); ?>
                <label for="code"><?php echo e(t('contract-portal.code_label')); ?></label>
                <input type="text" class="cp-code" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,8}" maxlength="8" required autofocus>
                <div class="cp-row"><button type="submit" class="cp-btn" id="verifySubmit"><?php echo e(t('contract-portal.verify_btn')); ?></button></div></form>
            <?php endif; ?>
        </div>
        <?php elseif ($step === 2): ?>
        <div class="cp-card" id="detailsCard">
            <h2><?php echo e(t('nda.details_h')); ?></h2>
            <p><?php echo e(t('nda.details_p', $view['purpose'])); ?></p>
            <form method="post" action="nda.php" id="detailsForm"><?php echo $hidden('details'); ?>
                <label for="their_company"><?php echo e(t('nda.company')); ?></label>
                <input type="text" id="their_company" name="their_company" maxlength="100" autocomplete="organization" required value="<?php echo $val('their_company'); ?>">
                <fieldset><legend><?php echo e(t('nda.address')); ?></legend>
                <?php foreach (NdaRequests::ADDRESS as $k => $must): ?>
                <label for="<?php echo $k; ?>"><?php echo e(t('nda.' . $k)); ?></label>
                <input type="text" id="<?php echo $k; ?>" name="<?php echo $k; ?>" maxlength="<?php echo $k === 'street' ? 100 : 60; ?>" autocomplete="<?php echo ['street' => 'address-line1', 'city' => 'address-level2', 'region' => 'address-level1', 'postal' => 'postal-code', 'country' => 'country-name'][$k]; ?>"<?php echo $must ? ' required' : ''; ?> value="<?php echo $val($k); ?>">
                <?php endforeach; ?></fieldset>
                <p class="cp-small"><?php echo e(t('nda.one_line')); ?></p>
                <div class="cp-row"><button type="submit" class="cp-btn" id="detailsSubmit"><?php echo e(t('nda.details_btn')); ?></button></div></form>
        </div>
        <?php else: ?>
        <div class="cp-card" id="readCard">
            <h2><?php echo e(t('nda.read_h')); ?></h2>
            <p><?php echo e(t('nda.read_p')); ?></p>
            <div class="cp-doc" id="ndaText" tabindex="0" role="region" aria-label="<?php echo e(t('nda.read_h')); ?>"><?php foreach ($text as $p) if (trim($p) !== '') echo '<p>', e($p), "</p>\n"; ?></div>
            <div class="cp-row"><a class="cp-btn cp-btn-outline" id="ndaDownload" href="<?php echo e($self); ?>&amp;download=1"><?php echo e(t('nda.download')); ?></a> <a id="ndaEdit" href="<?php echo e($self); ?>&amp;edit=1"><?php echo e(t('nda.change_details')); ?></a></div>
        </div>
        <div class="cp-card" id="acceptCard">
            <h2><?php echo e(t('nda.accept_h')); ?></h2>
            <form method="post" action="nda.php" id="acceptForm"><?php echo $hidden('accept'); ?>
                <input type="hidden" name="generation" value="<?php echo (int)$view['generation']; ?>"><input type="hidden" name="digest" value="<?php echo e($view['digest']); ?>">
                <fieldset>
                    <label class="cp-check" for="who_self"><input type="radio" id="who_self" name="who" value="self" checked> <span><?php echo e(t('nda.who_self', $view['contact'])); ?></span></label>
                    <label class="cp-check" for="who_other"><input type="radio" id="who_other" name="who" value="other"> <span><?php echo e(t('nda.who_other')); ?></span></label>
                </fieldset>
                <div id="selfSigner"><label for="title"><?php echo e(t('nda.job_title')); ?></label><input type="text" id="title" name="title" maxlength="150" autocomplete="organization-title">
                    <label class="cp-check" for="may_sign"><input type="checkbox" id="may_sign" name="may_sign" value="1"> <span><?php echo e(t('nda.may_sign', (string)($view['fields']['their_company'] ?? ''))); ?></span></label></div>
                <div id="otherSigner"><p class="cp-small"><?php echo e(t('nda.other_help')); ?></p>
                    <label for="signer_name"><?php echo e(t('nda.signer_name')); ?></label><input type="text" id="signer_name" name="signer_name" maxlength="200">
                    <label for="signer_email"><?php echo e(t('nda.signer_email')); ?></label><input type="email" id="signer_email" name="signer_email" maxlength="254">
                    <label for="signer_title"><?php echo e(t('nda.job_title')); ?></label><input type="text" id="signer_title" name="signer_title" maxlength="150"></div>
                <div class="cp-row"><button type="submit" class="cp-btn" id="acceptSubmit"><?php echo e(t('nda.accept_btn')); ?></button></div>
                <p class="cp-small"><?php echo e(t('nda.accept_fine')); ?></p></form>
        </div>
        <div class="cp-card">
            <details class="cp-more" id="proposeBox"><summary><?php echo e(t('nda.propose_h')); ?></summary><p><?php echo e(t('nda.propose_p')); ?></p>
                <form method="post" action="nda.php"><?php echo $hidden('propose'); ?><button type="submit" class="cp-btn cp-btn-outline" id="proposeSubmit"><?php echo e(t('nda.propose_btn')); ?></button></form></details>
            <details class="cp-more" id="askBox"><summary><?php echo e(t('nda.ask_h')); ?></summary><p><?php echo e(t('nda.ask_p')); ?></p>
                <form method="post" action="nda.php"><?php echo $hidden('ask'); ?><label for="askBody"><?php echo e(t('nda.ask_label')); ?></label><textarea id="askBody" name="body" rows="4" maxlength="<?php echo ContractPortalService::MESSAGE_MAX; ?>" required></textarea>
                    <div class="cp-row"><button type="submit" class="cp-btn cp-btn-outline" id="askSubmit"><?php echo e(t('nda.ask_btn')); ?></button></div></form></details>
            <details class="cp-more" id="declineBox"><summary><?php echo e(t('nda.decline_h')); ?></summary><p><?php echo e(t('nda.decline_p')); ?></p>
                <form method="post" action="nda.php"><?php echo $hidden('decline'); ?><label for="reason"><?php echo e(t('nda.decline_label')); ?></label><input type="text" id="reason" name="reason" maxlength="500">
                    <div class="cp-row"><button type="submit" class="cp-btn cp-btn-outline" id="declineSubmit"><?php echo e(t('nda.decline_btn')); ?></button></div></form></details>
        </div>
        <?php endif; endif; ?>
    </main>
    <?php include __DIR__ . '/includes/csp_behaviors.php'; ?>
</body>
</html>
