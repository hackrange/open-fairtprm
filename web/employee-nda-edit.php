<?php
/**
 * Employee NDA - the agreement in an editor on the page, for the invited employee (no login).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Opened from employee-nda.php when Employment Legal allows changes to the wording. Track Changes is locked on.
 * api/employee-nda-edit.php checks every call; this page holds no document.
 */

require_once 'includes/init.php';

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');

$ndas = new EmployeeNdas();
$token = is_string($_GET['t'] ?? null) ? $_GET['t'] : '';
$nda = $ndas->findByToken($token);
$info = null;
if ($nda && $ndas->mayEdit($nda)) {
    try {
        $info = $ndas->editInfo($nda);
    } catch (Throwable $e) {
        Session::getInstance()->set('employee_nda_flash', ['err', str_starts_with($e->getMessage(), 'contract-portal.err_') ? $e->getMessage() : 'contract-portal.err_generic']);
    }
}
$back = 'employee-nda.php' . ($nda ? '?t=' . rawurlencode($token) : '');
if (!$info) {
    // The NDA page says why: code not entered, link closed, or changes not offered.
    header('Location: ' . $back);
    exit;
}
$company = (string)getAppConfig('company_name', '');
$button = (string)(getAppConfig('button_color', '#35a0a3') ?: '#35a0a3');
if (!preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $button)) $button = '#35a0a3';
$data = [
    'api' => 'api/employee-nda-edit.php', 'token' => $token, 'back' => $back, 'name' => 'Agreement.docx', 'author' => $info['author'], 'draft' => $info['saved_at'] !== '',
    'lock' => 'trackedChanges', 'csrf' => Security::getInstance()->generateCSRFToken(), 'max' => ContractService::MAX_BYTES,
    'text' => ['failed' => t('contracts.ed_failed'), 'saving' => t('contracts.ed_saving'), 'large' => t('contracts.err_too_large', (int)(ContractService::MAX_BYTES / 1048576)),
               'leave' => t('contracts.ed_leave'), 'unsaved' => t('contracts.ed_unsaved'), 'saved' => t('contract-portal.edit_saved'), 'sending' => t('contract-portal.edit_sending')],
];
?><!DOCTYPE html>
<html lang="<?php echo e(currentLanguage()); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo e(t('employee-nda.page_title')); ?><?php echo $company !== '' ? ' - ' . e($company) : ''; ?></title>
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="app/vendor/open-docx-editor/open-docx-editor.css?v=0.9.4">
    <style nonce="<?php echo cspNonce(); ?>">
        html, body { margin: 0; height: 100%; }
        body { display: flex; flex-direction: column; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; font-size: 14px; color: #374151; background: #f3f4f6; }
        .ed-top { display: flex; flex-wrap: wrap; gap: 6px 12px; align-items: center; padding: 8px 16px; background: #fff; border-bottom: 1px solid #e5e7eb; }
        .ed-top h1 { font-size: 16px; margin: 0; font-weight: 600; }
        .ed-grow { flex: 1; min-width: 200px; }
        .ed-note { font-size: 13px; color: #6b7280; margin: 2px 0 0; }
        .ed-btn { background: <?php echo e($button); ?>; color: #fff; border: 0; border-radius: 6px; padding: 9px 16px; font: inherit; cursor: pointer; text-decoration: none; }
        .ed-btn:focus-visible, .ed-top a:focus-visible { outline: 3px solid #1f2937; outline-offset: 2px; }
        .ed-btn[disabled] { opacity: .5; cursor: default; }
        .ed-btn-outline { background: #fff; color: #374151; border: 1px solid #d1d5db; }
        .ed-error { padding: 10px 16px; background: #fef2f2; border-bottom: 1px solid #fecaca; color: #991b1b; }
        .ed-send { padding: 12px 16px; background: #fff; border-bottom: 1px solid #e5e7eb; display: grid; gap: 8px; justify-items: start; }
        .ed-send textarea { width: min(640px, 90vw); box-sizing: border-box; font: inherit; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; }
        .ed-error[hidden], .ed-send[hidden] { display: none; }
        #edBox .odx-savenote, #edBox .odx-cmdsearch, #edBox [title^="Bullet"], #edBox [title^="Numbering"], #edBox [title^="Multilevel"] { display: none !important; }
        #edBox { flex: 1; min-height: 300px; overflow: hidden; background: #fff; color: #111827; display: grid; grid-template: auto auto auto auto minmax(0, 1fr) / auto minmax(0, 1fr); }
        #edBox > * { grid-column: 1 / -1; }
        #edBox > .odx-nav { grid-area: 5 / 1; }
        #edBox > .odx-canvas { grid-area: 5 / 2; }
    </style>
</head>
<body data-mode="redline">
    <header class="ed-top">
        <div class="ed-grow">
            <h1><?php echo e(t('employee-nda.page_title')); ?></h1>
            <p class="ed-note" id="edNote"><?php echo e(t('employee-nda.edit_note')); ?></p>
        </div>
        <span class="ed-note" id="edStatus" role="status"><?php echo e(t('contracts.ed_loading')); ?></span>
        <a class="ed-btn ed-btn-outline" id="edBack" href="<?php echo e($back); ?>"><?php echo e(t('contract-portal.edit_back')); ?></a>
        <button type="button" class="ed-btn ed-btn-outline" id="edDiscard"<?php echo $info['saved_at'] !== '' ? '' : ' hidden'; ?>><?php echo e(t('contract-portal.edit_discard')); ?></button>
        <button type="button" class="ed-btn ed-btn-outline" id="edDraft" disabled><?php echo e(t('contract-portal.edit_save_draft')); ?></button>
        <button type="button" class="ed-btn" id="edSubmit" disabled><?php echo e(t('contract-portal.edit_submit')); ?></button>
    </header>
    <section class="ed-send" id="edSend" aria-label="<?php echo e(t('contract-portal.edit_submit')); ?>" hidden>
        <div><?php echo e(t('employee-nda.edit_send_to')); ?></div>
        <label for="edNoteText"><?php echo e(t('contract-portal.edit_message')); ?></label>
        <textarea id="edNoteText" rows="3" maxlength="<?php echo 4000; ?>"></textarea>
        <div><button type="button" class="ed-btn" id="edConfirm"><?php echo e(t('contract-portal.edit_submit')); ?></button>
            <button type="button" class="ed-btn ed-btn-outline" id="edCancel"><?php echo e(t('contract-portal.edit_cancel')); ?></button></div>
    </section>
    <section class="ed-send" id="edDrop" aria-label="<?php echo e(t('contract-portal.edit_discard')); ?>" hidden>
        <div><?php echo e(t('contract-portal.edit_discard_sure')); ?></div>
        <div><button type="button" class="ed-btn" id="edDropYes"><?php echo e(t('contract-portal.edit_discard')); ?></button>
            <button type="button" class="ed-btn ed-btn-outline" id="edDropNo"><?php echo e(t('contract-portal.edit_cancel')); ?></button></div>
    </section>
    <div class="ed-error" id="edError" role="alert" hidden></div>
    <main id="edBox"></main>
    <script type="application/json" id="edData"><?php echo json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); ?></script>
    <script type="module" src="app/js/contract-portal-edit.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
</body>
</html>
