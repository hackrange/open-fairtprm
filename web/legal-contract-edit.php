<?php
/**
 * Legal > Contracts > one contract > Edit in browser
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The newest Word version in an editor on the page, with Track Changes locked on. Saving makes a new version; the
 * server checks that only tracked changes and comments were added (api/contract-edit.php). Only for people assigned
 * to the contract who may add versions to it: ContractService::canEditInBrowser. Never for the other party.
 */

require_once 'includes/init.php';
requireAuth();

$clmCtx = ContractService::ctx();
$clmSvc = new ContractService();
$clmId = (int)($_GET['id'] ?? 0);
$clm = $clmId && ContractService::enabled() ? $clmSvc->get($clmId) : null;
if (!$clm || !$clmSvc->canEditInBrowser($clmCtx, $clm)) accessDeniedPage(t('contracts.ed_denied'), 'legal-contracts.php');
$edV = $clmSvc->newestWord($clmId);
if (!$edV) {
    Session::getInstance()->set('contracts_flash', ['err', 'contracts.ed_err_not_word']);
    header('Location: legal-contract.php?id=' . $clmId . '#versions');
    exit;
}
$theme = getUserTheme();
$edSize = max(1, (int)floor(ContractService::MAX_BYTES / 1048576));
$edData = [
    'file' => 'api/contract-edit.php?contract_id=' . $clmId . '&version_id=' . (int)$edV['id'],
    'back' => 'legal-contract.php?id=' . $clmId . '#versions',
    'name' => (string)$edV['original_filename'], 'author' => $clmSvc->browserAuthor($clmCtx, $edV),
    'csrf' => Security::getInstance()->generateCSRFToken(), 'max' => ContractService::MAX_BYTES,
    'text' => ['loading' => t('contracts.ed_loading'), 'failed' => t('contracts.ed_failed'), 'saving' => t('contracts.ed_saving'), 'session' => t('contracts.ed_session'),
               'large' => t('contracts.err_too_large', $edSize), 'leave' => t('contracts.ed_leave'), 'unsaved' => t('contracts.ed_unsaved')],
];
?>
<!DOCTYPE html>
<html class="wide" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('contracts.ed_heading', (int)$edV['version_no'])); ?> - <?php echo e($clm['title']); ?></title>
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
        .ed-btn[disabled] { opacity:.5; cursor:default; }
        .ed-btn-outline { background:#fff; color:#374151; border:1px solid #d1d5db; }
        .ed-status { font-size:12px; color:#6b7280; }
        .ed-error { padding:10px 16px; background:#fef2f2; border-bottom:1px solid #fecaca; color:#991b1b; }
        .ed-error[hidden] { display:none; }
        /* The editor's own save message repeats ours; its command search and list buttons offer what cannot be tracked. */
        #edBox .odx-savenote, #edBox .odx-cmdsearch, #edBox [title^="Bullet"], #edBox [title^="Numbering"], #edBox [title^="Multilevel"] { display:none !important; }
        /* The document area takes the height that is left and scrolls; the navigation pane stands beside it. */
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
            <h1><?php echo e($clm['title']); ?> &middot; <?php echo e(t('contracts.ed_heading', (int)$edV['version_no'])); ?></h1>
            <p class="ed-note" id="edNote"><?php echo e(t('contracts.ed_note_top')); ?></p>
        </div>
        <span class="ed-status" id="edStatus" role="status"><?php echo e(t('contracts.ed_loading')); ?></span>
        <a class="ed-btn ed-btn-outline" id="edBack" href="legal-contract.php?id=<?php echo (int)$clmId; ?>#versions"><?php echo e(t('contracts.ed_back')); ?></a>
        <button type="button" class="ed-btn" id="edSave" disabled><?php echo e(t('contracts.ed_save')); ?></button>
    </div>
    <div class="ed-error" id="edError" role="alert" hidden></div>
    <div id="edBox"></div>
    <script type="application/json" id="edData"><?php echo json_encode($edData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); ?></script>
    <script type="module" src="app/js/contract-edit.js?v=1" nonce="<?php echo cspNonce(); ?>"></script>
</body>
</html>
