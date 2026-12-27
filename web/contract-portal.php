<?php
/**
 * Contract portal - public page for the other party's legal team (no login).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The link emailed by Legal > Contracts opens this page with ?t=<token>.
 * Nothing is shown until the visitor enters a one-time code we email to the
 * recipient (mail security scanners fetch every link, so sending a code is a
 * button, never a GET). Once verified, this browser session may download the
 * shared version (internal comments left out), upload a reply, send a
 * message, or say they agree. All rules live in ContractPortalService.
 *
 * Unknown and malformed tokens get the same neutral 404 page.
 */

require_once 'includes/init.php';
require_once __DIR__ . '/includes/classes/ContractService.php';
require_once __DIR__ . '/includes/classes/ContractPortalService.php';

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');

$security = Security::getInstance();
$session  = Session::getInstance();
$portal   = new ContractPortalService();

$token = (string)($_POST['t'] ?? $_GET['t'] ?? '');
$link  = $token !== '' ? $portal->findByToken($token) : null;
$state = $link ? $portal->state($link) : 'invalid';
$self  = 'contract-portal.php?t=' . rawurlencode($token);

if ($state === 'open' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['ok', 'contract-portal.saved'];
    $anchor = '';
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $flash = ['err', 'contract-portal.err_session'];
    } else {
        try {
            switch ((string)($_POST['op'] ?? '')) {
                case 'send_code':
                    $r = $portal->sendCode($link);
                    $flash = $r === 'sent' ? ['ok', 'contract-portal.code_sent'] : ['err', 'contract-portal.code_' . $r];
                    break;
                case 'verify':
                    $r = $portal->verifyCode($link, (string)($_POST['code'] ?? ''));
                    $flash = $r === 'ok' ? ['ok', 'contract-portal.verified'] : ['err', 'contract-portal.code_' . $r];
                    break;
                case 'reply': // the file, the message or both, from one form: a chosen file is never left behind
                case 'upload':
                    $f = $_FILES['reply_file'] ?? null;
                    $text = (string)($_POST['body'] ?? $_POST['note'] ?? '');
                    if (($_POST['op'] === 'reply') && (int)($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                        if (trim($text) === '') throw new InvalidArgumentException('contract-portal.err_reply_empty');
                        $portal->post($link, 'message', $text);
                        $flash = ['ok', isset($_POST['can_attach']) ? 'contract-portal.message_no_file' : 'contract-portal.message_sent'];
                        $anchor = '#reply';
                        break;
                    }
                    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
                        throw new InvalidArgumentException(in_array($f['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                            ? 'contracts.err_too_large' : 'contracts.err_file');
                    }
                    $portal->upload($link, $f['tmp_name'], (string)$f['name'], $text);
                    // The note on a version is short: a longer message is also kept whole.
                    if (mb_strlen(trim($text)) > 1000) $portal->post($link, 'message', $text);
                    $flash = ['ok', 'contract-portal.uploaded'];
                    $anchor = '#reply';
                    break;
                case 'message':
                    $portal->post($link, 'message', (string)($_POST['body'] ?? ''));
                    $flash = ['ok', 'contract-portal.message_sent'];
                    $anchor = '#reply';
                    break;
                case 'agree':
                    if (($_POST['confirm_agree'] ?? '') !== '1') throw new InvalidArgumentException('contract-portal.err_confirm_agree');
                    $portal->post($link, 'agreed', (string)($_POST['body'] ?? ''));
                    $flash = ['ok', 'contract-portal.agreed'];
                    $anchor = '#reply';
                    break;
                default:
                    $flash = ['err', 'contract-portal.err_generic'];
            }
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            if (!str_starts_with($msg, 'contract-portal.') && !str_starts_with($msg, 'contracts.err_')) {
                error_log('contract-portal: ' . $msg);
                $msg = 'contract-portal.err_generic';
            }
            $flash = ['err', $msg];
        }
    }
    $session->set('contract_portal_flash', $flash);
    header('Location: ' . $self . $anchor);
    exit;
}

$verified = $state === 'open' && $portal->isVerified($link);

if ($verified && isset($_GET['download'])) {
    try {
        [$bytes, $name, $mime] = $portal->download($link);
        if ($mime !== ContractService::PDF) $name = preg_replace('/\.docx$/i', '', $name) . '.docx';
        $ascii = preg_replace('/[^A-Za-z0-9._ -]/', '_', $name) ?: 'document';
        header('Content-Type: ' . ($mime === ContractService::PDF ? 'application/pdf' : ContractDocx::MIME));
        header('Content-Disposition: attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        header('Content-Length: ' . strlen($bytes));
        header('X-Content-Type-Options: nosniff');
        echo $bytes;
        exit;
    } catch (Throwable $e) {
        error_log('contract-portal download: ' . $e->getMessage());
        $session->set('contract_portal_flash', ['err', 'contract-portal.err_generic']);
        header('Location: ' . $self);
        exit;
    }
}

if ($state === 'open') $portal->markOpened($link);
if ($state === 'invalid') http_response_code(404);
elseif ($state !== 'open') http_response_code(410);

$flash = $session->get('contract_portal_flash');
if ($flash) $session->set('contract_portal_flash', null);
$view = $verified ? $portal->view($link) : null;
$csrfToken   = $security->generateCSRFToken();
$companyName = (string)getAppConfig('company_name', '');
$logoUrl     = (string)getAppConfig('logo_url', '');
$headerColor = getAppConfig('header_color', '#35a0a3') ?: '#35a0a3';
$buttonColor = getAppConfig('button_color', '#35a0a3') ?: '#35a0a3';
foreach (['headerColor', 'buttonColor'] as $cv) {
    if (!preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $$cv)) $$cv = '#35a0a3';
}
$fmtBytes = fn(int $b) => $b >= 1048576 ? sprintf('%.1f MB', $b / 1048576) : sprintf('%d KB', max(1, (int)round($b / 1024)));
$hidden = function () use ($csrfToken, $token) {
    return '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '"><input type="hidden" name="t" value="' . e($token) . '">';
};
?><!DOCTYPE html>
<html lang="<?php echo e(substr((string)(function_exists('currentLanguage') ? currentLanguage() : 'en'), 0, 10)); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo e(t('contract-portal.page_title')); ?><?php echo $companyName !== '' ? ' - ' . e($companyName) : ''; ?></title>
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
    </style>
</head>
<body>
    <header class="cp-head">
        <?php if ($logoUrl !== ''): ?><img src="<?php echo e($logoUrl); ?>" alt="<?php echo e($companyName ?: 'Logo'); ?>"><?php endif; ?>
        <h1><?php echo e(t('contract-portal.page_title')); ?></h1>
    </header>
    <main class="cp-wrap" id="portal" data-state="<?php echo e($state); ?>" data-verified="<?php echo $verified ? '1' : '0'; ?>">
        <?php if ($flash): ?>
        <div class="cp-msg <?php echo $flash[0] === 'ok' ? 'cp-ok' : 'cp-err'; ?>" id="portalFlash" role="<?php echo $flash[0] === 'ok' ? 'status' : 'alert'; ?>" data-key="<?php echo e($flash[1]); ?>"><?php echo e(t($flash[1])); ?></div>
        <?php endif; ?>

        <?php if ($state !== 'open'): ?>
        <div class="cp-card">
            <h2><?php echo e(t('contract-portal.' . $state . '_title')); ?></h2>
            <p><?php echo e(t('contract-portal.' . $state . '_body')); ?></p>
        </div>

        <?php elseif (!$verified): ?>
        <div class="cp-card" id="verifyCard">
            <h2><?php echo e(t('contract-portal.verify_heading')); ?></h2>
            <p><?php echo e(t('contract-portal.verify_intro', ContractPortalService::maskEmail((string)$link['recipient_email']))); ?></p>
            <form method="post" action="contract-portal.php" class="cp-row" id="sendCodeForm">
                <?php echo $hidden(); ?>
                <input type="hidden" name="op" value="send_code">
                <button type="submit" class="cp-btn<?php echo $link['otp_hash'] !== null ? ' cp-btn-outline' : ''; ?>" id="sendCode"><?php echo e(t($link['otp_hash'] !== null ? 'contract-portal.send_again' : 'contract-portal.send_code')); ?></button>
            </form>
            <?php if ($link['otp_hash'] !== null): ?>
            <form method="post" action="contract-portal.php" id="verifyForm" style="margin-top:14px;">
                <?php echo $hidden(); ?>
                <input type="hidden" name="op" value="verify">
                <label for="code"><?php echo e(t('contract-portal.code_label')); ?></label>
                <input type="text" class="cp-code" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,8}" maxlength="8" required autofocus>
                <div class="cp-row"><button type="submit" class="cp-btn" id="verifySubmit"><?php echo e(t('contract-portal.verify_btn')); ?></button></div>
            </form>
            <?php endif; ?>
            <p class="cp-small" style="margin-top:14px;"><?php echo e(t('contract-portal.verify_fine')); ?></p>
        </div>

        <?php else: ?>
        <div class="cp-card" id="docCard">
            <h2 id="docTitle"><?php echo e($view['title']); ?></h2>
            <p class="cp-sub"><?php echo e(t('contracts.type_' . $view['type'])); ?> &middot; <?php echo e(t('contract-portal.version_label', $view['version_no'])); ?><?php if ($companyName !== ''): ?> &middot; <?php echo e($companyName); ?><?php endif; ?></p>
            <?php if ($view['from'] !== ''): ?><p class="cp-sub"><?php echo e(t('contract-portal.shared_by', $view['from'])); ?></p><?php endif; ?>
            <?php if ($view['message'] !== ''): ?><div class="cp-note" id="legalMessage"><?php echo e($view['message']); ?></div><?php endif; ?>
            <div class="cp-row">
                <a class="cp-btn" id="downloadBtn" href="<?php echo e($self); ?>&amp;download=1"><?php echo e(t($view['is_pdf'] ? 'contract-portal.download_pdf' : 'contract-portal.download_word')); ?></a>
                <span class="cp-small"><?php echo e($view['filename']); ?></span>
            </div>
            <?php if ($view['edit']): ?>
            <div class="cp-row"><a class="cp-btn cp-btn-outline" id="editBtn" href="contract-portal-edit.php?t=<?php echo e(rawurlencode($token)); ?>"><?php echo e(t($view['edit']['draft_at'] !== '' ? 'contract-portal.edit_continue' : 'contract-portal.edit_open_' . $view['edit']['mode'])); ?></a>
                <span class="cp-small" id="editHelp"><?php echo e($view['edit']['draft_at'] !== '' ? t('contract-portal.edit_draft_at', ContractService::localTime($view['edit']['draft_at'])) : t('contract-portal.edit_help')); ?></span></div>
            <?php endif; ?>
            <?php if (!$view['is_pdf']): ?><p class="cp-small" style="margin-top:10px;"><?php echo e(t('contract-portal.download_help')); ?></p><?php endif; ?>
            <p class="cp-small"><?php echo e(t('contract-portal.expires', ContractService::localTime($view['expires_at']))); ?></p>
        </div>

        <div class="cp-card" id="reply">
            <h2><?php echo e(t('contract-portal.reply_heading')); ?></h2>
            <form method="post" action="contract-portal.php" enctype="multipart/form-data" id="replyForm">
                <?php echo $hidden(); ?>
                <input type="hidden" name="op" value="reply">
                <?php if ($view['can_upload']): ?>
                <input type="hidden" name="can_attach" value="1">
                <h3><?php echo e(t('contract-portal.upload_heading')); ?></h3>
                <p class="cp-small"><?php echo e(t('contract-portal.upload_help')); ?></p>
                <label for="reply_file"><?php echo e(t('contract-portal.file_label')); ?></label>
                <input type="file" id="reply_file" name="reply_file" accept=".docx,.pdf,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                <?php elseif ($view['upload_blocked']): ?>
                <p class="cp-sub" id="uploadClosed"><?php echo e(t('contract-portal.upload_closed')); ?></p>
                <?php endif; ?>
                <label for="body"><?php echo e(t($view['can_upload'] ? 'contract-portal.message_optional' : 'contract-portal.message_label')); ?></label>
                <textarea id="body" name="body" rows="4" maxlength="<?php echo ContractPortalService::MESSAGE_MAX; ?>"<?php echo $view['can_upload'] ? '' : ' required'; ?>></textarea>
                <div class="cp-row"><button type="submit" class="cp-btn" id="replySubmit"><?php echo e(t('contract-portal.reply_btn')); ?></button></div>
            </form>

            <form method="post" action="contract-portal.php" id="agreeForm" style="margin-top:18px;">
                <?php echo $hidden(); ?>
                <input type="hidden" name="op" value="agree">
                <h3><?php echo e(t('contract-portal.agree_heading')); ?></h3>
                <label class="cp-check" for="confirm_agree"><input type="checkbox" id="confirm_agree" name="confirm_agree" value="1" required>
                    <span><?php echo e(t('contract-portal.agree_confirm', $view['version_no'], substr($view['sha256'], 0, 12))); ?></span></label>
                <label for="agree_body"><?php echo e(t('contract-portal.agree_note')); ?></label>
                <textarea id="agree_body" name="body" rows="2" maxlength="<?php echo ContractPortalService::MESSAGE_MAX; ?>"></textarea>
                <div class="cp-row"><button type="submit" class="cp-btn cp-btn-outline" id="agreeSubmit"><?php echo e(t('contract-portal.agree_btn')); ?></button></div>
                <p class="cp-small" style="margin-top:8px;"><?php echo e(t('contract-portal.agree_fine')); ?></p>
            </form>
        </div>

        <?php if ($view['uploads'] || $view['sent']): ?>
        <div class="cp-card" id="history">
            <h2><?php echo e(t('contract-portal.history_heading')); ?></h2>
            <ul class="cp-list">
                <?php foreach ($view['uploads'] as $u): ?>
                <li data-upload="<?php echo (int)$u['version_no']; ?>"><?php echo e(t('contract-portal.history_upload', $u['original_filename'], (int)$u['version_no'])); ?>
                    <div class="cp-small"><?php echo e(ContractService::localTime($u['uploaded_at'])); ?> &middot; <?php echo e($fmtBytes((int)$u['file_size'])); ?> &middot; <span class="cp-mono">SHA-256 <?php echo e(substr($u['sha256'], 0, 12)); ?></span></div></li>
                <?php endforeach; ?>
                <?php foreach ($view['sent'] as $m): ?>
                <li data-sent="<?php echo e($m['kind']); ?>"><?php echo e(t($m['kind'] === 'agreed' ? 'contract-portal.history_agreed' : 'contract-portal.history_message')); ?>
                    <div class="cp-small"><?php echo e(ContractService::localTime($m['created_at'])); ?></div></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </main>
    <?php include __DIR__ . '/includes/csp_behaviors.php'; ?>
</body>
</html>
