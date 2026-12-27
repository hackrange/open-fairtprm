<?php
/**
 * Legal > Contracts > one contract > Review in browser
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * One version of the contract, read only, with its tracked changes and comments. For everyone who may open and download
 * the contract. An approver whose decision on this version is waiting gives it here; legal-contract.php records it.
 */

require_once 'includes/init.php';
requireAuth();

$clmCtx = ContractService::ctx();
$clmSvc = new ContractService();
$clmId = (int)($_GET['id'] ?? 0);
$clm = $clmId && ContractService::enabled() && ContractService::canView($clmCtx) ? $clmSvc->get($clmId) : null;
if (!$clm) accessDeniedPage(t('contracts.rv_denied'), 'legal-contracts.php');
$rvV = $clmSvc->version($clmId, (int)($_GET['version_id'] ?? 0));
if (!$rvV || $rvV['mime_type'] !== ContractDocx::MIME) {
    Session::getInstance()->set('contracts_flash', ['err', 'contracts.rv_not_word']);
    header('Location: legal-contract.php?id=' . $clmId . '#versions');
    exit;
}
$rvNo = (int)$rvV['version_no'];
$rvPack = (new ContractApprovalService(null, $clmSvc))->waitingFor($clmId, (int)$rvV['id'], (int)$clmCtx['uid']);
$rvVid = (int)$rvV['id'];
$rvToken = Security::getInstance()->generateCSRFToken(); // one for both forms: a second call would replace it
$theme = getUserTheme();
$rvData = [
    'file' => 'api/contract-file.php?contract_id=' . $clmId . '&version_id=' . (int)$rvV['id'] . '&view=1', 'name' => (string)$rvV['original_filename'],
    'text' => ['failed' => t('contracts.rv_failed')],
];
?>
<!DOCTYPE html>
<html class="wide" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('contracts.rv_heading', $rvNo)); ?> - <?php echo e($clm['title']); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/vendor/open-docx-editor/open-docx-editor.css?v=0.9.4">
    <style>
        html, body { margin:0; height:100%; }
        body { display:flex; flex-direction:column; font-family:'Roboto', sans-serif; font-size:13px; color:#374151; background:#f3f4f6; }
        .ed-top { display:flex; flex-wrap:wrap; gap:6px 16px; align-items:center; padding:8px 16px; background:#fff; border-bottom:1px solid #e5e7eb; }
        .ed-top h1 { font-size:15px; margin:0; font-weight:600; }
        .ed-top .ed-grow { flex:1; min-width:200px; }
        .ed-note { font-size:12px; color:#6b7280; margin:2px 0 0; }
        .ed-btn { background:<?php echo e($theme['button_color']); ?>; color:#fff; border:0; border-radius:6px; padding:8px 16px; font-size:13px; cursor:pointer; text-decoration:none; }
        .ed-btn-outline { background:#fff; color:#374151; border:1px solid #d1d5db; }
        .ed-error { padding:10px 16px; background:#fef2f2; border-bottom:1px solid #fecaca; color:#991b1b; }
        .ed-error[hidden] { display:none; }
        .rv-decide { display:flex; flex-wrap:wrap; gap:8px 12px; align-items:center; padding:8px 16px; background:#fff; border-bottom:1px solid #e5e7eb; }
        .rv-decide label { font-weight:600; }
        #rvNote form { display:grid; gap:6px; width:min(640px, 90vw); margin-top:8px; justify-items:start; }
        #rvNote summary { cursor:pointer; font-weight:600; }
        #rvNote input[type=text], #rvNote textarea { width:100%; box-sizing:border-box; padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; font:inherit; }
        .rv-decide textarea { flex:1; min-width:220px; box-sizing:border-box; padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; font:inherit; }
        /* Nothing can be changed here: the editor's ribbon and menus are not shown, only the document and its panes. */
        #edBox .odx-ribbon, #edBox .odx-tabs, #edBox .odx-titlebar, #edBox .odx-toolbar, #edBox .odx-cmdsearch, #edBox .odx-savenote { display:none !important; }
        #edBox { flex:1; min-height:300px; overflow:hidden; background:#fff; color:#111827; display:grid; grid-template:auto auto auto auto minmax(0, 1fr) / auto minmax(0, 1fr); }
        #edBox > * { grid-column:1 / -1; }
        #edBox > .odx-nav { grid-area:5 / 1; }
        #edBox > .odx-canvas { grid-area:5 / 2; }
    </style>
</head>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="ed-top">
        <div class="ed-grow">
            <h1><?php echo e($clm['title']); ?> &middot; <?php echo e(t('contracts.rv_heading', $rvNo)); ?></h1>
            <p class="ed-note"><?php echo e(t('contracts.rv_note')); ?></p>
        </div>
        <span class="ed-note" id="edStatus" role="status"><?php echo e(t('contracts.ed_loading')); ?></span>
        <a class="ed-btn ed-btn-outline" id="edBack" href="legal-contract.php?id=<?php echo (int)$clmId; ?>#approvals"><?php echo e(t('contracts.ed_back')); ?></a>
    </div>
    <?php if ($rvPack): ?>
    <form class="rv-decide" id="rvDecide" method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e($rvToken); ?>">
        <input type="hidden" name="op" value="approval_decide">
        <input type="hidden" name="package_id" value="<?php echo (int)$rvPack; ?>">
        <span><?php echo e(t('contracts.ap_decide_help', $rvNo)); ?></span>
        <label for="rv_comment"><?php echo e(t('contracts.ap_comment')); ?></label>
        <textarea id="rv_comment" name="comment" maxlength="1000" rows="1"></textarea>
        <button type="submit" name="decision" value="approved" class="ed-btn"><?php echo e(t('contracts.ap_approve')); ?></button>
        <button type="submit" name="decision" value="rejected" class="ed-btn ed-btn-outline"><?php echo e(t('contracts.ap_reject')); ?></button>
    </form>
    <?php if ($clmSvc->canEditInBrowser($clmCtx, $clm)): ?>
    <div class="rv-decide">
        <span id="rvEditHelp"><?php echo e(t('contracts.rv_edit_help')); ?></span>
        <a class="ed-btn ed-btn-outline" id="rvEdit" href="legal-contract-edit.php?id=<?php echo (int)$clmId; ?>"><?php echo e(t('contracts.ed_open', $rvNo)); ?></a>
    </div>
    <?php endif; ?>
    <?php endif; ?>
    <?php if (!ContractPolicy::readOnly(Database::getInstance(), $clmCtx, $clm) && ($clmCtx['cyber'] || $clmCtx['procurement'] || $clmCtx['legal'] || $clmCtx['admin'])): ?>
    <details class="rv-decide" id="rvNote"><summary><?php echo e(t('contracts.rv_note_add')); ?></summary>
        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo e($rvToken); ?>">
            <input type="hidden" name="op" value="comment_add">
            <input type="hidden" name="visibility" value="internal">
            <input type="hidden" name="version_id" value="<?php echo (int)$rvVid; ?>">
            <label for="rv_n_quote"><?php echo e(t('contracts.comment_quote_label')); ?></label>
            <input type="text" id="rv_n_quote" name="quote" maxlength="600">
            <label for="rv_n_body"><?php echo e(t('contracts.rv_note_label')); ?></label>
            <textarea id="rv_n_body" name="body" maxlength="4000" rows="2" required></textarea>
            <button type="submit" class="ed-btn"><?php echo e(t('contracts.comment_submit')); ?></button>
        </form>
    </details>
    <?php endif; ?>
    <div class="ed-error" id="edError" role="alert" hidden></div>
    <div id="edBox"></div>
    <script type="application/json" id="edData"><?php echo json_encode($rvData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); ?></script>
    <script type="module" src="app/js/contract-view.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
</body>
</html>
