<?php
/**
 * Legal > Contracts > Playbook (Contract Lifecycle Management)
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Legal's position on each clause: preferred, acceptable fallback, and the
 * red line. AI review checks contracts against the active clauses (all
 * contract types, or only the types chosen). Changes are audited
 * (contract_playbook_create / _update / _delete).
 *
 * Access: the legal side (admin, cyber_tprm, legal) while the CLM module is
 * on. Rules live in ContractReviewService.
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$db = Database::getInstance();
$security = Security::getInstance();
$session = Session::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();

$clmCtx = ContractService::ctx();
if (!ContractService::enabled() || !ContractService::isLegalSide($clmCtx)) {
    http_response_code(403);
    die(e(t('contracts.access_denied')));
}
$isAdmin = $clmCtx['admin'];
$isCyberTPRM = $clmCtx['cyber'];
$isProcurement = hasGroup(['procurement', 'legal']);
$isAuditor = hasGroup('auditor');
$isStakeholderGroup = hasGroup('stakeholder');
$isStakeholderOnly = false;
$showOnboarding = true;
$showFairModule = ($isCyberTPRM || $isAdmin);
$showSRSModule = ($isCyberTPRM || $isAdmin);
$pbSvc = new ContractReviewService($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['ok', 'contracts.saved'];
    $anchor = '';
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $flash = ['err', 'contracts.err_csrf'];
    } else {
        try {
            $op = (string)($_POST['op'] ?? '');
            if ($op === 'save') {
                $id = $pbSvc->savePlaybookItem($clmCtx, ((int)($_POST['item_id'] ?? 0)) ?: null, $_POST);
                $anchor = '#pb-' . $id;
            } elseif ($op === 'delete') {
                if (empty($_POST['confirm_delete'])) throw new InvalidArgumentException('contracts.err_pb_confirm');
                $pbSvc->deletePlaybookItem($clmCtx, (int)($_POST['item_id'] ?? 0));
                $flash = ['ok', 'contracts.pb_deleted'];
            } else {
                $flash = ['err', 'contracts.err_generic'];
            }
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            if (!str_starts_with($msg, 'contracts.')) { error_log('legal-contract-playbook: ' . $msg); $msg = 'contracts.err_generic'; }
            $flash = ['err', $msg];
        }
    }
    $session->set('contracts_flash', $flash);
    header('Location: legal-contract-playbook.php' . $anchor);
    exit;
}

$pbFlash = $session->get('contracts_flash');
if ($pbFlash) $session->set('contracts_flash', null);
$pbItems = $pbSvc->playbook(false);
$pbAiOn = ContractReviewService::optionOn();
$csrfToken = $security->generateCSRFToken();

/** The edit form for one clause ($p = [] for a new one). */
function pbForm(array $p, string $csrfToken): void
{
    $id = (int)($p['id'] ?? 0);
    $pre = $id ? 'pb' . $id . '_' : 'pbn_';
    $types = array_filter(explode(',', (string)($p['contract_types'] ?? '')));
    ?>
    <form method="post" action="legal-contract-playbook.php">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="op" value="save">
        <input type="hidden" name="item_id" value="<?php echo $id; ?>">
        <div class="clm-grid">
            <div class="wide"><label for="<?php echo $pre; ?>title"><?php echo e(t('contracts.pb_f_title')); ?></label>
                <input id="<?php echo $pre; ?>title" name="title" maxlength="150" required value="<?php echo e($p['title'] ?? ''); ?>"></div>
            <div><label for="<?php echo $pre; ?>severity"><?php echo e(t('contracts.pb_f_severity')); ?></label>
                <select id="<?php echo $pre; ?>severity" name="severity">
                    <?php foreach (ContractReviewService::SEVERITIES as $s): ?><option value="<?php echo e($s); ?>"<?php echo ($p['severity'] ?? 'medium') === $s ? ' selected' : ''; ?>><?php echo e(t('contracts.sev_' . $s)); ?></option><?php endforeach; ?>
                </select></div>
            <div><label for="<?php echo $pre; ?>sort"><?php echo e(t('contracts.pb_f_order')); ?></label>
                <input id="<?php echo $pre; ?>sort" name="sort_order" type="number" min="0" max="100000" value="<?php echo (int)($p['sort_order'] ?? 1000); ?>"></div>
            <div style="display:flex; align-items:flex-end;"><label style="display:flex; gap:6px; align-items:center; font-weight:500;">
                <input type="checkbox" name="is_active" value="1" style="width:auto;"<?php echo (!$id || !empty($p['is_active'])) ? ' checked' : ''; ?>> <?php echo e(t('contracts.pb_f_active')); ?></label></div>
            <div class="wide"><label for="<?php echo $pre; ?>preferred"><?php echo e(t('contracts.pb_f_preferred')); ?></label>
                <textarea id="<?php echo $pre; ?>preferred" name="preferred" rows="3" maxlength="<?php echo ContractReviewService::EDIT_MAX; ?>" required><?php echo e($p['preferred'] ?? ''); ?></textarea></div>
            <div class="wide"><label for="<?php echo $pre; ?>fallback"><?php echo e(t('contracts.pb_f_fallback')); ?></label>
                <textarea id="<?php echo $pre; ?>fallback" name="fallback" rows="2" maxlength="<?php echo ContractReviewService::EDIT_MAX; ?>"><?php echo e($p['fallback'] ?? ''); ?></textarea></div>
            <div class="wide"><label for="<?php echo $pre; ?>red"><?php echo e(t('contracts.pb_f_red_line')); ?></label>
                <textarea id="<?php echo $pre; ?>red" name="red_line" rows="2" maxlength="<?php echo ContractReviewService::EDIT_MAX; ?>"><?php echo e($p['red_line'] ?? ''); ?></textarea></div>
            <div class="wide"><span class="pb-label"><?php echo e(t('contracts.pb_f_types')); ?></span>
                <div class="pb-types">
                <?php foreach (ContractService::TYPES as $tp): ?>
                    <label><input type="checkbox" name="contract_types[]" value="<?php echo e($tp); ?>"<?php echo in_array($tp, $types, true) ? ' checked' : ''; ?>> <?php echo e(t('contracts.type_' . $tp)); ?></label>
                <?php endforeach; ?>
                </div>
                <div class="clm-small"><?php echo e(t('contracts.pb_types_help')); ?></div></div>
            <div class="wide"><label for="<?php echo $pre; ?>model"><?php echo e(t('contracts.pb_f_model')); ?></label>
                <textarea id="<?php echo $pre; ?>model" name="model_clause" rows="4" maxlength="<?php echo ContractReviewService::EDIT_MAX; ?>"><?php echo e($p['model_clause'] ?? ''); ?></textarea>
                <div class="clm-small"><?php echo e(t('contracts.pb_model_help')); ?></div></div>
            <?php $trig = ContractVendorRisk::triggers($p); ?>
            <div class="wide"><span class="pb-label"><?php echo e(t('contracts.pb_f_triggers')); ?></span>
                <input type="hidden" name="risk_triggers_sent" value="1">
                <div class="pb-types pb-triggers">
                <?php foreach (ContractVendorRisk::FACTORS as $fk): ?>
                    <label><input type="checkbox" name="risk_triggers[]" value="<?php echo e($fk); ?>"<?php echo in_array($fk, $trig, true) ? ' checked' : ''; ?>> <?php echo e(t('contracts.vr_f_' . $fk)); ?></label>
                <?php endforeach; ?>
                </div>
                <div class="clm-small"><?php echo e(t('contracts.pb_triggers_help')); ?></div></div>
        </div>
        <div style="margin-top:12px;"><button type="submit" class="clm-btn"><?php echo e($id ? t('contracts.pb_save') : t('contracts.pb_add')); ?></button></div>
    </form>
    <?php if ($id): ?>
    <form method="post" action="legal-contract-playbook.php" class="pb-delete">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="op" value="delete">
        <input type="hidden" name="item_id" value="<?php echo $id; ?>">
        <label><input type="checkbox" name="confirm_delete" value="1" required> <?php echo e(t('contracts.pb_confirm_delete')); ?></label>
        <button type="submit" class="clm-btn clm-btn-danger"><?php echo e(t('contracts.pb_delete')); ?></button>
    </form>
    <?php endif;
}
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('contracts.pb_heading')); ?> - <?php echo e(t('contracts.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php include __DIR__ . '/includes/partials/legal_page_styles.php'; ?>
    <style>
        .clm-back { font-size:13px; color:#6b7280; text-decoration:none; }
        .clm-note { font-size:13px; color:#6b7280; margin: -6px 0 16px; }
        .clm-pill { display:inline-block; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:600; white-space:nowrap; background:#f3f4f6; color:#374151; }
        .clm-risk-high { background:#fee2e2; color:#991b1b; }
        .clm-risk-medium { background:#fef3c7; color:#92400e; }
        .clm-risk-low { background:#f3f4f6; color:#4b5563; }
        .pb-item { background:#fff; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,.1); padding:12px 18px; margin-bottom:10px; }
        .pb-item summary { cursor:pointer; display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
        .pb-item summary strong { font-size:14px; color:#111827; }
        .pb-item.inactive summary strong { color:#9ca3af; text-decoration:line-through; }
        .pb-pos { font-size:13px; color:#374151; margin:8px 0 0; display:grid; grid-template-columns: 110px 1fr; gap:4px 12px; }
        .pb-pos dt { font-weight:600; color:#6b7280; }
        .pb-pos dd { margin:0; }
        .clm-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:12px 18px; margin-top:14px; }
        .clm-grid label, .pb-label { display:block; font-size:12px; font-weight:600; color:#555; margin-bottom:4px; }
        .clm-grid input, .clm-grid select, .clm-grid textarea { width:100%; padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; font-size:13px; }
        .clm-grid .wide { grid-column: 1 / -1; }
        .pb-types { display:flex; flex-wrap:wrap; gap:4px 14px; }
        .pb-types label { font-weight:400; font-size:13px; display:flex; gap:5px; align-items:center; margin:0; }
        .pb-types input { width:auto; }
        .pb-delete { margin-top:12px; padding-top:10px; border-top:1px dashed #e5e7eb; display:flex; gap:10px; align-items:center; font-size:12px; color:#6b7280; }
        .clm-btn { background: var(--theme-button-color); color:#fff; border:0; border-radius:6px; padding:8px 16px; font-size:13px; cursor:pointer; }
        .clm-btn-danger { background:#b91c1c; padding:5px 12px; font-size:12px; }
        .clm-small { font-size:12px; color:#6b7280; }
        .clm-banner { padding:10px 14px; border-radius:6px; margin-bottom:16px; font-size:13px; border:1px solid; }
        .clm-banner-ok { background:#ecfdf5; border-color:#a7f3d0; color:#065f46; }
        .clm-banner-err { background:#fef2f2; border-color:#fecaca; color:#991b1b; }
    </style>
</head>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?>
                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                <?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <?php $currentPage = 'legal_contracts'; include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <main class="main-content">
                <a class="clm-back" href="legal-contracts.php">&larr; <?php echo e(t('contracts.back')); ?></a>
                <div class="page-header-row">
                    <h1 class="page-title"><?php echo e(t('contracts.pb_heading')); ?></h1>
                </div>
                <p class="clm-note"><?php echo e(t('contracts.pb_intro')); ?><?php if (!$pbAiOn): ?> <?php echo e(t('contracts.pb_ai_off')); ?><?php endif; ?></p>

                <?php if (is_array($pbFlash)): ?>
                <div class="clm-banner <?php echo $pbFlash[0] === 'ok' ? 'clm-banner-ok' : 'clm-banner-err'; ?>" id="pbFlash" role="status"><?php echo e(t((string)$pbFlash[1])); ?></div>
                <?php endif; ?>

                <details class="pb-item" id="pbNew">
                    <summary><strong><?php echo e(t('contracts.pb_new')); ?></strong></summary>
                    <?php pbForm([], $csrfToken); ?>
                </details>

                <?php foreach ($pbItems as $p): $types = array_filter(explode(',', (string)$p['contract_types'])); ?>
                <details class="pb-item<?php echo $p['is_active'] ? '' : ' inactive'; ?>" id="pb-<?php echo (int)$p['id']; ?>" data-key="<?php echo e($p['clause_key']); ?>">
                    <summary>
                        <strong><?php echo e($p['title']); ?></strong>
                        <span class="clm-pill clm-risk-<?php echo e($p['severity']); ?>"><?php echo e(t('contracts.sev_' . $p['severity'])); ?></span>
                        <?php if (!$p['is_active']): ?><span class="clm-pill"><?php echo e(t('contracts.pb_inactive')); ?></span><?php endif; ?>
                        <span class="clm-small"><?php echo e($types ? implode(', ', array_map(fn($x) => t('contracts.type_' . $x), $types)) : t('contracts.pb_all_types')); ?></span>
                    </summary>
                    <dl class="pb-pos">
                        <dt><?php echo e(t('contracts.pb_f_preferred')); ?></dt><dd><?php echo e($p['preferred']); ?></dd>
                        <?php if ($p['fallback'] !== ''): ?><dt><?php echo e(t('contracts.pb_f_fallback')); ?></dt><dd><?php echo e($p['fallback']); ?></dd><?php endif; ?>
                        <?php if ($p['red_line'] !== ''): ?><dt><?php echo e(t('contracts.pb_f_red_line')); ?></dt><dd><?php echo e($p['red_line']); ?></dd><?php endif; ?>
                        <?php if (trim((string)($p['model_clause'] ?? '')) !== ''): ?><dt><?php echo e(t('contracts.pb_f_model')); ?></dt><dd class="pb-model"><?php echo e($p['model_clause']); ?></dd><?php endif; ?>
                        <?php $pTrig = ContractVendorRisk::triggers($p); if ($pTrig): ?><dt><?php echo e(t('contracts.pb_f_triggers')); ?></dt><dd class="pb-trig-list"><?php echo e(implode(', ', array_map(fn($k) => t('contracts.vr_f_' . $k), $pTrig))); ?></dd><?php endif; ?>
                    </dl>
                    <?php pbForm($p, $csrfToken); ?>
                </details>
                <?php endforeach; ?>
            </main>
        </div>
<?php require __DIR__ . '/includes/partials/page_footer.php'; ?>
    </div>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
