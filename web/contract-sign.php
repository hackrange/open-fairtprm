<?php
/**
 * Contract signing - public page for a signer (no login).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The link emailed by Legal > Contracts opens this page with ?t=<token>.
 * Steps: a one-time code emailed to the signer (sending one is a button,
 * never a GET: mail scanners fetch links), consent to electronic records and
 * signatures, open the document, then type a name and sign (or decline with
 * a reason). After everyone has signed, the same link downloads the executed
 * copy. All rules live in ContractSignatureService.
 *
 * Unknown and malformed tokens get the same neutral 404 page.
 */

require_once 'includes/init.php';

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');

$security = Security::getInstance();
$session  = Session::getInstance();
$sig      = new ContractSignatureService();

$token  = (string)($_POST['t'] ?? $_GET['t'] ?? '');
$signer = $token !== '' ? $sig->findByToken($token) : null;
$state  = $signer ? $sig->state($signer) : 'invalid';
$self   = 'contract-sign.php?t=' . rawurlencode($token);
$lang   = substr((string)(function_exists('currentLanguage') ? currentLanguage() : 'en'), 0, 10);

if (ContractSignatureService::usable($state) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['ok', 'contract-sign.saved'];
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $flash = ['err', 'contract-sign.err_session'];
    } else {
        try {
            switch ((string)($_POST['op'] ?? '')) {
                case 'send_code':
                    $r = $sig->sendCode($signer);
                    $flash = $r === 'sent' ? ['ok', 'contract-sign.code_sent'] : ['err', 'contract-sign.code_' . $r];
                    break;
                case 'verify':
                    $r = $sig->verifyCode($signer, (string)($_POST['code'] ?? ''));
                    $flash = $r === 'ok' ? ['ok', 'contract-sign.verified'] : ['err', 'contract-sign.code_' . $r];
                    break;
                case 'consent':
                    if (($_POST['agree'] ?? '') !== '1') throw new InvalidArgumentException('contract-sign.err_consent');
                    $sig->consent($signer, $lang);
                    $flash = ['ok', 'contract-sign.consented'];
                    break;
                case 'sign':
                    // The signature: typed (default), drawn on the pad (a PNG data URL) or an uploaded image.
                    $kind = (string)($_POST['sig_kind'] ?? 'typed');
                    $bytes = '';
                    if ($kind === 'drawn') {
                        $d = (string)($_POST['sig_drawn'] ?? '');
                        if (strlen($d) > 3 * 1024 * 1024 || !preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $d, $dm)) throw new InvalidArgumentException('contract-sign.err_sig_empty');
                        $bytes = (string)base64_decode($dm[1], true);
                    } elseif ($kind === 'uploaded') {
                        $f = $_FILES['sig_upload'] ?? null;
                        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new InvalidArgumentException('contract-sign.err_sig_image');
                        $bytes = (string)file_get_contents($f['tmp_name']);
                    }
                    $r = $sig->sign($signer, (string)($_POST['typed_name'] ?? ''), (string)($_POST['signed_title'] ?? ''),
                                    (string)($_POST['doc_sha256'] ?? ''), ($_POST['intent'] ?? '') === '1', $kind, $bytes);
                    $flash = ['ok', $r === 'completed' ? 'contract-sign.signed_all' : 'contract-sign.signed'];
                    break;
                case 'decline':
                    $sig->decline($signer, (string)($_POST['reason'] ?? ''));
                    $flash = ['ok', 'contract-sign.declined_done'];
                    break;
                default:
                    $flash = ['err', 'contract-sign.err_generic'];
            }
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            if (!str_starts_with($msg, 'contract-sign.') && !str_starts_with($msg, 'contracts.err_')) {
                error_log('contract-sign: ' . $msg);
                $msg = 'contract-sign.err_generic';
            }
            $flash = ['err', $msg];
        }
    }
    $session->set('contract_sign_flash', $flash);
    header('Location: ' . $self);
    exit;
}

$verified = ContractSignatureService::usable($state) && $sig->isVerified($signer);

if ($verified && (isset($_GET['doc']) || isset($_GET['executed']) || isset($_GET['certificate']))) {
    try {
        [$bytes, $name] = isset($_GET['certificate']) ? $sig->certificate($signer) : (isset($_GET['executed']) ? $sig->executed($signer) : $sig->document($signer));
        $ascii = preg_replace('/[^A-Za-z0-9._ -]/', '_', $name) ?: 'document.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . (isset($_GET['executed']) || isset($_GET['certificate']) ? 'attachment' : 'inline') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        header('Content-Length: ' . strlen($bytes));
        header('X-Content-Type-Options: nosniff');
        echo $bytes;
        exit;
    } catch (Throwable $e) {
        $msg = $e->getMessage();
        if (!str_starts_with($msg, 'contract-sign.')) { error_log('contract-sign download: ' . $msg); $msg = 'contract-sign.err_generic'; }
        $session->set('contract_sign_flash', ['err', $msg]);
        header('Location: ' . $self);
        exit;
    }
}

if (ContractSignatureService::usable($state)) $sig->markOpened($signer);
if ($state === 'invalid') http_response_code(404);
elseif (!ContractSignatureService::usable($state)) http_response_code(410);

$flash = $session->get('contract_sign_flash');
if ($flash) $session->set('contract_sign_flash', null);
$signer = $signer ? ($sig->findByToken($token) ?? $signer) : null;
$view = $verified ? $sig->view($signer) : null;
$csrfToken   = $security->generateCSRFToken();
$companyName = (string)getAppConfig('company_name', '');
$logoUrl     = (string)getAppConfig('logo_url', '');
$headerColor = getAppConfig('header_color', '#35a0a3') ?: '#35a0a3';
$buttonColor = getAppConfig('button_color', '#35a0a3') ?: '#35a0a3';
foreach (['headerColor', 'buttonColor'] as $cv) {
    if (!preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $$cv)) $$cv = '#35a0a3';
}
$hidden = function () use ($csrfToken, $token) {
    return '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '"><input type="hidden" name="t" value="' . e($token) . '">';
};
?><!DOCTYPE html>
<html lang="<?php echo e($lang); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo e(t('contract-sign.page_title')); ?><?php echo $companyName !== '' ? ' - ' . e($companyName) : ''; ?></title>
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
        .cp-consent { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px; font-size: 14px; line-height: 1.6; white-space: pre-wrap; margin: 0 0 12px; }
        .cp-btn { display: inline-block; background: var(--btn); color: #fff; border: 0; border-radius: 6px; padding: 10px 18px; font: inherit; font-size: 15px; cursor: pointer; text-decoration: none; }
        .cp-btn-outline { background: #fff; color: #1f2937; border: 1px solid #d1d5db; }
        .cp-btn:focus-visible { outline: 3px solid #1f2937; outline-offset: 2px; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 10px 0 4px; }
        input[type=text], textarea { width: 100%; font: inherit; font-size: 15px; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; background: #fff; }
        input.cp-code { max-width: 200px; letter-spacing: 6px; font-size: 22px; text-align: center; }
        input.cp-sig { font-family: Georgia, 'Times New Roman', serif; font-style: italic; font-size: 22px; }
        .cp-check { display: flex; gap: 8px; align-items: flex-start; font-weight: normal; font-size: 14px; }
        .cp-check input { margin-top: 3px; }
        @font-face { font-family: "FairSign"; src: url("app/fonts/dancing-script/DancingScript.ttf") format("truetype"); font-display: swap; }
        .cp-sigkind { border: 0; padding: 0; margin: 14px 0 6px; display: flex; gap: 16px; flex-wrap: wrap; }
        .cp-sigkind legend { font-weight: 600; margin-bottom: 4px; padding: 0; }
        .cp-k { display: none; margin-top: 6px; }
        #signForm:has(#k_typed:checked) .cp-k-typed, #signForm:has(#k_drawn:checked) .cp-k-drawn, #signForm:has(#k_uploaded:checked) .cp-k-uploaded { display: block; }
        .cp-sig-preview { font-family: "FairSign", cursive; font-size: 34px; color: #142878; border-bottom: 1px solid #94a3b8; padding: 4px 6px; min-height: 52px; overflow: hidden; white-space: nowrap; }
        .cp-pad { width: 100%; max-width: 600px; height: 180px; border: 1px dashed #94a3b8; border-radius: 6px; background: #fff; touch-action: none; cursor: crosshair; display: block; }
        .cp-err { color: #b91c1c; }
        .cp-msg { border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; font-size: 14px; }
        .cp-ok { background: #dcfce7; color: #166534; }
        .cp-err { background: #fee2e2; color: #991b1b; }
        .cp-list { list-style: none; padding: 0; margin: 0; font-size: 14px; }
        .cp-list li { padding: 6px 0; border-top: 1px solid #f1f5f9; }
        .cp-mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; word-break: break-all; }
        .cp-row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-top: 12px; }
        .cp-steps { display: flex; gap: 6px; flex-wrap: wrap; margin: 0 0 14px; padding: 0; list-style: none; font-size: 12px; }
        .cp-steps li { padding: 4px 10px; border-radius: 999px; background: #e5e7eb; color: #374151; }
        .cp-steps li.done { background: #dcfce7; color: #166534; }
        .cp-steps li.now { background: var(--btn); color: #fff; }
    </style>
</head>
<body>
    <header class="cp-head">
        <?php if ($logoUrl !== ''): ?><img src="<?php echo e($logoUrl); ?>" alt="<?php echo e($companyName ?: 'Logo'); ?>"><?php endif; ?>
        <h1><?php echo e(t('contract-sign.page_title')); ?></h1>
    </header>
    <main class="cp-wrap" id="signPage" data-state="<?php echo e($state); ?>" data-verified="<?php echo $verified ? '1' : '0'; ?>">
        <?php if ($flash): ?>
        <div class="cp-msg <?php echo $flash[0] === 'ok' ? 'cp-ok' : 'cp-err'; ?>" id="signFlash" role="<?php echo $flash[0] === 'ok' ? 'status' : 'alert'; ?>" data-key="<?php echo e($flash[1]); ?>"><?php echo e(t($flash[1])); ?></div>
        <?php endif; ?>

        <?php if (!ContractSignatureService::usable($state)): ?>
        <div class="cp-card" id="stateCard">
            <h2><?php echo e(t('contract-sign.' . $state . '_title')); ?></h2>
            <p><?php echo e(t('contract-sign.' . $state . '_body')); ?></p>
        </div>

        <?php elseif (!$verified): ?>
        <div class="cp-card" id="verifyCard">
            <h2><?php echo e(t('contract-sign.verify_heading')); ?></h2>
            <p><?php echo e(t('contract-sign.verify_intro', ContractPortalService::maskEmail((string)$signer['email']))); ?></p>
            <form method="post" action="contract-sign.php" class="cp-row" id="sendCodeForm">
                <?php echo $hidden(); ?>
                <input type="hidden" name="op" value="send_code">
                <button type="submit" class="cp-btn<?php echo $signer['otp_hash'] !== null ? ' cp-btn-outline' : ''; ?>" id="sendCode"><?php echo e(t($signer['otp_hash'] !== null ? 'contract-sign.send_again' : 'contract-sign.send_code')); ?></button>
            </form>
            <?php if ($signer['otp_hash'] !== null): ?>
            <form method="post" action="contract-sign.php" id="verifyForm" style="margin-top:14px;">
                <?php echo $hidden(); ?>
                <input type="hidden" name="op" value="verify">
                <label for="code"><?php echo e(t('contract-sign.code_label')); ?></label>
                <input type="text" class="cp-code" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,8}" maxlength="8" required autofocus>
                <div class="cp-row"><button type="submit" class="cp-btn" id="verifySubmit"><?php echo e(t('contract-sign.verify_btn')); ?></button></div>
            </form>
            <?php endif; ?>
            <p class="cp-small" style="margin-top:14px;"><?php echo e(t('contract-sign.verify_fine')); ?></p>
        </div>

        <?php else: ?>
        <div class="cp-card" id="docCard">
            <h2 id="docTitle"><?php echo e($view['title']); ?></h2>
            <p class="cp-sub"><?php echo e(t('contracts.type_' . $view['type'])); ?> &middot; <?php echo e(t('contract-sign.pages', $view['pages'])); ?><?php if ($companyName !== ''): ?> &middot; <?php echo e($companyName); ?><?php endif; ?></p>
            <?php if ($view['from'] !== ''): ?><p class="cp-sub"><?php echo e(t('contract-sign.sent_by', $view['from'])); ?></p><?php endif; ?>
            <?php if ($view['message'] !== ''): ?><div class="cp-note" id="legalMessage"><?php echo e($view['message']); ?></div><?php endif; ?>
            <h3><?php echo e(t('contract-sign.signers_heading')); ?></h3>
            <ul class="cp-list" id="signerList">
                <?php foreach ($view['signers'] as $o): ?>
                <li data-signed="<?php echo $o['signed'] ? '1' : '0'; ?>"<?php echo $o['me'] ? ' data-me="1"' : ''; ?>><?php echo e($o['name']); ?><?php echo $o['company'] !== '' ? ', ' . e($o['company']) : ''; ?><?php echo $o['me'] ? ' (' . e(t('contract-sign.you')) . ')' : ''; ?>
                    &middot; <span class="cp-small"><?php echo e(t($o['signed'] ? 'contract-sign.has_signed' : 'contract-sign.not_signed')); ?></span></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <?php if ($state === 'completed'): ?>
        <div class="cp-card" id="completedCard">
            <h2><?php echo e(t('contract-sign.completed_title')); ?></h2>
            <p><?php echo e(t('contract-sign.completed_body')); ?></p>
            <div class="cp-row"><a class="cp-btn" id="executedBtn" href="<?php echo e($self); ?>&amp;executed=1"><?php echo e(t('contract-sign.download_executed')); ?></a>
                <?php if (!empty($view['has_certificate'])): ?><a class="cp-btn cp-btn-outline" id="certificateBtn" href="<?php echo e($self); ?>&amp;certificate=1"><?php echo e(t('contract-sign.download_certificate')); ?></a><?php endif; ?></div>
            <p class="cp-small cp-mono" style="margin-top:10px;">SHA-256 <?php echo e($view['executed_sha256']); ?></p>
        </div>

        <?php elseif ($state === 'signed'): ?>
        <div class="cp-card" id="signedCard">
            <h2><?php echo e(t('contract-sign.signed_title')); ?></h2>
            <p><?php echo e(t('contract-sign.signed_body')); ?></p>
            <div class="cp-row"><a class="cp-btn cp-btn-outline" id="docBtn" href="<?php echo e($self); ?>&amp;doc=1" target="_blank" rel="noopener"><?php echo e(t('contract-sign.open_document')); ?></a></div>
        </div>

        <?php elseif (!$view['consented']): ?>
        <ol class="cp-steps"><li class="done"><?php echo e(t('contract-sign.step_verify')); ?></li><li class="now"><?php echo e(t('contract-sign.step_consent')); ?></li><li><?php echo e(t('contract-sign.step_review')); ?></li><li><?php echo e(t('contract-sign.step_sign')); ?></li></ol>
        <div class="cp-card" id="consentCard">
            <h2><?php echo e(t('contract-sign.consent_heading')); ?></h2>
            <div class="cp-consent" id="consentText"><?php echo e(ContractSignatureService::consentText()); ?></div>
            <form method="post" action="contract-sign.php" id="consentForm">
                <?php echo $hidden(); ?>
                <input type="hidden" name="op" value="consent">
                <label class="cp-check" for="agree"><input type="checkbox" id="agree" name="agree" value="1" required>
                    <span><?php echo e(t('contract-sign.consent_check')); ?></span></label>
                <div class="cp-row"><button type="submit" class="cp-btn" id="consentSubmit"><?php echo e(t('contract-sign.consent_btn')); ?></button></div>
            </form>
        </div>

        <?php else: ?>
        <ol class="cp-steps"><li class="done"><?php echo e(t('contract-sign.step_verify')); ?></li><li class="done"><?php echo e(t('contract-sign.step_consent')); ?></li><li class="<?php echo $view['viewed'] ? 'done' : 'now'; ?>"><?php echo e(t('contract-sign.step_review')); ?></li><li class="<?php echo $view['viewed'] ? 'now' : ''; ?>"><?php echo e(t('contract-sign.step_sign')); ?></li></ol>
        <div class="cp-card" id="reviewCard">
            <h2><?php echo e(t('contract-sign.review_heading')); ?></h2>
            <p><?php echo e(t('contract-sign.review_body', $view['pages'])); ?></p>
            <div class="cp-row"><a class="cp-btn<?php echo $view['viewed'] ? ' cp-btn-outline' : ''; ?>" id="docBtn" href="<?php echo e($self); ?>&amp;doc=1" target="_blank" rel="noopener"><?php echo e(t('contract-sign.open_document')); ?></a></div>
            <p class="cp-small cp-mono" style="margin-top:10px;" id="docSha">SHA-256 <?php echo e($view['sha256']); ?></p>
            <?php if (!$view['viewed']): ?><p class="cp-small" id="viewFirst"><?php echo e(t('contract-sign.view_first')); ?></p><?php endif; ?>
        </div>

        <div class="cp-card" id="signCard">
            <h2><?php echo e(t('contract-sign.sign_heading')); ?></h2>
            <form method="post" action="contract-sign.php" id="signForm" enctype="multipart/form-data">
                <?php echo $hidden(); ?>
                <input type="hidden" name="op" value="sign">
                <input type="hidden" name="doc_sha256" value="<?php echo e($view['sha256']); ?>">
                <input type="hidden" name="sig_drawn" id="sig_drawn" value="">
                <p class="cp-small" id="sigPlacement" data-pages="<?php echo e(implode(',', $view['placement'])); ?>"><?php echo e($view['placement']
                    ? t('contract-sign.placed_pages', implode(', ', $view['placement'])) : t('contract-sign.placed_page')); ?></p>
                <label for="typed_name"><?php echo e(t('contract-sign.typed_name')); ?></label>
                <input type="text" class="cp-sig" id="typed_name" name="typed_name" maxlength="200" autocomplete="name" required placeholder="<?php echo e($signer['name']); ?>">
                <fieldset class="cp-sigkind" id="sigKind">
                    <legend><?php echo e(t('contract-sign.sig_how')); ?></legend>
                    <label><input type="radio" name="sig_kind" value="typed" id="k_typed" checked> <?php echo e(t('contract-sign.sig_typed')); ?></label>
                    <label><input type="radio" name="sig_kind" value="drawn" id="k_drawn"> <?php echo e(t('contract-sign.sig_drawn')); ?></label>
                    <label><input type="radio" name="sig_kind" value="uploaded" id="k_uploaded"> <?php echo e(t('contract-sign.sig_uploaded')); ?></label>
                </fieldset>
                <div class="cp-k cp-k-typed"><div class="cp-sig-preview" id="sigPreview" aria-live="polite"><?php echo e($signer['name']); ?></div></div>
                <div class="cp-k cp-k-drawn">
                    <canvas id="sigPad" class="cp-pad" width="600" height="180" aria-label="<?php echo e(t('contract-sign.sig_pad_label')); ?>"></canvas>
                    <div class="cp-row" style="margin-top:6px;"><button type="button" class="cp-btn cp-btn-outline" id="sigClear"><?php echo e(t('contract-sign.sig_clear')); ?></button>
                        <span class="cp-small" id="sigPadHelp"><?php echo e(t('contract-sign.sig_pad_help')); ?></span></div>
                    <p class="cp-small cp-err" id="sigPadEmpty" hidden><?php echo e(t('contract-sign.err_sig_empty')); ?></p>
                </div>
                <div class="cp-k cp-k-uploaded">
                    <label for="sig_upload"><?php echo e(t('contract-sign.sig_upload_label')); ?></label>
                    <input type="file" id="sig_upload" name="sig_upload" accept="image/png,image/jpeg">
                    <p class="cp-small"><?php echo e(t('contract-sign.sig_upload_help')); ?></p>
                </div>
                <label for="signed_title"><?php echo e(t('contract-sign.signed_title_label')); ?></label>
                <input type="text" id="signed_title" name="signed_title" maxlength="200" value="<?php echo e((string)$signer['title']); ?>">
                <label class="cp-check" for="intent" style="margin-top:14px;"><input type="checkbox" id="intent" name="intent" value="1" required>
                    <span><?php echo e(t('contract-sign.intent', $view['title'], substr($view['sha256'], 0, 12))); ?></span></label>
                <div class="cp-row"><button type="submit" class="cp-btn" id="signSubmit"><?php echo e(t('contract-sign.sign_btn')); ?></button></div>
            </form>
            <details style="margin-top:18px;" id="declineBox">
                <summary style="cursor:pointer; font-size:14px;"><?php echo e(t('contract-sign.decline_heading')); ?></summary>
                <form method="post" action="contract-sign.php" id="declineForm">
                    <?php echo $hidden(); ?>
                    <input type="hidden" name="op" value="decline">
                    <label for="reason"><?php echo e(t('contract-sign.decline_reason')); ?></label>
                    <textarea id="reason" name="reason" rows="3" maxlength="<?php echo ContractSignatureService::REASON_MAX; ?>" required></textarea>
                    <div class="cp-row"><button type="submit" class="cp-btn cp-btn-outline" id="declineSubmit"><?php echo e(t('contract-sign.decline_btn')); ?></button></div>
                </form>
            </details>
        </div>
        <?php endif; ?>
        <p class="cp-small"><?php echo e(t('contract-sign.expires', ContractService::localTime($view['expires_at']))); ?></p>
        <?php endif; ?>
    </main>
    <?php include __DIR__ . '/includes/csp_behaviors.php'; ?>
    <script src="app/js/contract-sign.js"></script>
</body>
</html>
