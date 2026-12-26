<?php
/**
 * Legal > Contracts (Contract Lifecycle Management)
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Contract list with status tabs and search, and the new-contract form.
 * Procurement opens requests (Intake); legal owns them from Legal Review on.
 *
 * Access: admin, cyber_tprm, legal and procurement, while the CLM module is
 * on (Admin > Features). All rules live in ContractService.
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
if (!ContractService::enabled() || !ContractService::canView($clmCtx)) {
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
$clmLegalSide = ContractService::isLegalSide($clmCtx);
$clmSvc = new ContractService($db);

$clmError = '';
$clmForm = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_contract'])) {
    $clmForm = $_POST;
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $clmError = t('contracts.err_csrf');
    } else {
        try {
            // The procurement owner is checked before anything is created, then set through the renewal service.
            $clmPo = (int)($_POST['procurement_owner_id'] ?? 0);
            if ($clmPo && (!ContractRenewalService::canManage($clmCtx)
                || !in_array($clmPo, array_map(fn($u) => (int)$u['id'], (new ContractRenewalService($db, $clmSvc))->procurementOwnerCandidates()), true))) {
                throw new InvalidArgumentException('contracts.err_owner');
            }
            $newId = $clmSvc->create($clmCtx, $_POST);
            if ($clmPo) (new ContractRenewalService($db, $clmSvc))->updateTerms($clmCtx, $newId, ['procurement_owner_id' => (string)$clmPo]);
            $session->set('contracts_flash', ['ok', 'contracts.created']);
            header('Location: legal-contract.php?id=' . (int)$newId);
            exit;
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            $clmError = str_starts_with($msg, 'contracts.') ? t($msg) : t('contracts.err_generic');
            if (!str_starts_with($msg, 'contracts.')) error_log('legal-contracts create: ' . $msg);
        }
    }
}

$clmView = (string)($_GET['view'] ?? 'active');
if (!in_array($clmView, ['active', 'renewals', 'review', 'signature', 'closed', 'all'], true)) $clmView = 'active';
$clmSearch = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);
$clmFStatus = in_array((string)($_GET['status'] ?? ''), ContractService::STATUSES, true) ? (string)$_GET['status'] : '';
$clmFType = in_array((string)($_GET['type'] ?? ''), ContractService::TYPES, true) ? (string)$_GET['type'] : '';
$clmCounts = $clmSvc->counts();
$clmRows = $clmView === 'renewals' ? [] : $clmSvc->listContracts($clmView, $clmSearch, $clmFStatus, $clmFType);
$clmRenewals = [];
if ($clmView === 'renewals') {
    $clmRenewals = (new ContractRenewalService($db, $clmSvc))->upcoming();
    if ($clmSearch !== '') {
        $clmRenewals = array_values(array_filter($clmRenewals, fn($r) => mb_stripos($r['title'] . ' ' . $r['vendor_name'] . ' ' . $r['counterparty_name'] . ' ' . $r['external_ref'], $clmSearch) !== false));
    }
}
// The page shows 200 at a time; the CSV holds all of them
$clmPages = max(1, (int)ceil(count($clmView === 'renewals' ? $clmRenewals : $clmRows) / 200));
$clmPage = is_string($_GET['page'] ?? null) && ctype_digit($_GET['page']) ? min($clmPages, max(1, (int)$_GET['page'])) : 1;
$clmFrom = ($clmPage - 1) * 200;
// CSV of the list as filtered (spreadsheet formulas neutralized).
if (($_GET['export'] ?? '') === 'csv') {
    $cell = function ($v): string {
        return (string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)$v);
    };
    $src = $clmView === 'renewals' ? $clmRenewals : $clmRows;
    Auth::recordEvent($clmCtx['uid'] ?: null, 'clm_contracts_exported', 'contracts', null,
        ['view' => $clmView, 'status' => $clmFStatus, 'type' => $clmFType, 'search' => $clmSearch !== '', 'rows' => count($src)]);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="contracts-' . date('Y-m-d') . '.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $cols = ['id', 'title', 'contract_type', 'status', 'party', 'external_ref', 'contract_value', 'currency', 'expiration_date', 'notice_deadline', 'renewal_type', 'owner', 'updated_at'];
    csvPutRow($out, $cols);
    foreach ($src as $r) {
        csvPutRow($out, array_map($cell, [(int)$r['id'], $r['title'], $r['contract_type'], $r['status'], $r['vendor_name'] ?: $r['counterparty_name'],
            $r['external_ref'] ?? '', $r['contract_value'] ?? '', $r['currency'] ?? '', $r['expiration_date'] ?? '', $r['notice_deadline'] ?? '',
            $r['renewal_type'] ?? '', $r['owner_name'] ?? '', isset($r['updated_at']) ? ContractService::localTime($r['updated_at']) : '']));
    }
    fclose($out);
    exit;
}
$clmOwners = $clmLegalSide ? $clmSvc->ownerCandidates() : [];
$clmProcOwners = ContractRenewalService::canManage($clmCtx) ? (new ContractRenewalService($db, $clmSvc))->procurementOwnerCandidates() : [];
$clmPartyNames = $clmSvc->counterpartySuggestions();
$csrfToken = $security->generateCSRFToken();
$fv = fn(string $k, string $d = '') => (string)($clmForm[$k] ?? $d);
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('contracts.page_title')); ?></title>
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
        .clm-tabs { display:flex; gap:8px; margin: 0 0 18px; flex-wrap: wrap; align-items:center; }
        .clm-tab { padding:7px 14px; border-radius:16px; background:#fff; border:1px solid #e5e7eb; color:#374151; text-decoration:none; font-size:13px; }
        .clm-tab.active { background: var(--theme-header-color); color:#fff; border-color: var(--theme-header-color); }
        .clm-tab .count { font-weight:600; margin-left:4px; }
        .clm-listbar { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin:0 0 12px; }
        .clm-search { margin-left:auto; display:flex; gap:6px; }
        .clm-search input { width:320px; max-width:100%; padding:6px 10px; border:1px solid #d1d5db; border-radius:6px; font-size:13px; }
        .clm-note { font-size:13px; color:#6b7280; margin: -6px 0 16px; }
        .clm-pill { display:inline-block; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:600; white-space:nowrap; background:#f3f4f6; color:#374151; }
        .clm-st-intake, .clm-st-drafting { background:#e0f2fe; color:#075985; }
        .clm-st-legal_review, .clm-st-negotiation, .clm-st-approval { background:#ede9fe; color:#5b21b6; }
        .clm-st-ready_for_signature { background:#fef3c7; color:#92400e; }
        .clm-st-executed { background:#dcfce7; color:#166534; }
        .clm-st-expired, .clm-st-terminated { background:#f3f4f6; color:#6b7280; }
        .clm-warn { background:#fef2f2; color:#991b1b; }
        .clm-new { background:#fff; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,.1); padding:14px 18px; margin-bottom:20px; }
        .clm-new summary { cursor:pointer; font-weight:600; color:#333; }
        .clm-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:12px 18px; margin-top:14px; }
        .clm-grid label { display:block; font-size:12px; font-weight:600; color:#555; margin-bottom:4px; }
        .clm-grid input, .clm-grid select, .clm-grid textarea { width:100%; padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; font-size:13px; }
        .clm-grid .wide { grid-column: 1 / -1; }
        .clm-btn { background: var(--theme-button-color); color:#fff; border:0; border-radius:6px; padding:8px 16px; font-size:13px; cursor:pointer; }
        .clm-error { background:#fef2f2; color:#991b1b; border:1px solid #fecaca; padding:10px 14px; border-radius:6px; margin-bottom:16px; font-size:13px; }
        .vendor-table td a { color:#1d4ed8; text-decoration:none; font-weight:500; }
        .vendor-table td { font-size:13px; vertical-align:top; }
        .vendor-table td.nowrap { white-space:nowrap; }
        .clm-empty { background:#fff; border-radius:8px; padding:30px; text-align:center; color:#6b7280; }
        .clm-sub { font-size:12px; color:#6b7280; margin-top:2px; }
        .clm-rn-pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:11px; font-weight:600; background:#f3f4f6; color:#374151; white-space:nowrap; }
        .clm-rn-pill.lvl-overdue { background:#fee2e2; color:#991b1b; } .clm-rn-pill.lvl-urgent { background:#ffedd5; color:#9a3412; }
        .clm-rn-pill.lvl-soon { background:#fef3c7; color:#92400e; } .clm-rn-pill.lvl-later { background:#dcfce7; color:#166534; }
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
                <div class="page-header-row">
                    <h1 class="page-title"><?php echo e(t('contracts.heading')); ?></h1>
                    <a class="clm-tab" id="dashboardLink" href="legal-clm-dashboard.php" style="margin-left:auto;"><?php echo e(t('contracts.db_link')); ?></a>
                    <?php if ($clmLegalSide): ?><a class="clm-tab" id="playbookLink" href="legal-contract-playbook.php"><?php echo e(t('contracts.playbook_link')); ?></a><?php endif; ?>
                    <?php if (ContractImportService::mayImport($clmCtx) || ($isAdmin && ContractService::enabled())): ?><a class="clm-tab" id="importLink" href="legal-contract-import.php"><?php echo e(t('contracts.imp_link')); ?></a><?php endif; ?>
                    <?php if ($isAdmin || ContractAccessService::mayConfigure($clmCtx)): ?><a class="clm-tab" id="clmSettingsLink" href="legal-clm-settings.php"><?php echo e(t('contracts.cs_link')); ?></a><?php endif; ?>
                </div>
                <p class="clm-note"><?php echo e(t('contracts.intro')); ?></p>
<?php require __DIR__ . '/includes/pages/legal-contracts/notices.php'; ?>
                <?php // Access policy: a change waiting for a second person, and exceptional access waiting for review.
                $clmAccSvc = new ContractAccessService($db, $clmSvc);
                $clmPolPending = $clmAccSvc->pendingPreset();
                $clmXaOpen = array_filter($clmAccSvc->toReview($clmCtx), fn($x) => !$x['own']);
                if (($clmPolPending && !empty($clmCtx['legal']) && (int)$clmPolPending['by'] !== (int)$clmCtx['uid']) || $clmXaOpen): ?>
                <div id="polPending" role="status" style="background:#fffbeb; border:1px solid #fde68a; color:#78350f; border-radius:8px; padding:10px 14px; margin-bottom:14px;">
                    <?php if ($clmPolPending && !empty($clmCtx['legal']) && (int)$clmPolPending['by'] !== (int)$clmCtx['uid']): ?><div><a href="legal-clm-settings.php#policy"><?php echo e(t('contracts.pol_list_pending')); ?></a></div><?php endif; ?>
                    <?php if ($clmXaOpen): ?><div><a href="legal-clm-settings.php#policyReview" id="xaReviewLink"><?php echo e(t('contracts.pol_list_review', count($clmXaOpen))); ?></a></div><?php endif; ?>
                </div>
                <?php endif; ?>
                <?php $clmDutyQ = $clmLegalSide ? (new ContractIdentityService($db, $clmSvc))->queue($clmCtx) : []; if ($clmDutyQ): ?>
                <div id="identityQueue" role="status" data-count="<?php echo count($clmDutyQ); ?>" style="background:#fffbeb; border:1px solid #fde68a; color:#78350f; border-radius:8px; padding:10px 14px; margin-bottom:14px;">
                    <strong><?php echo e(t('contracts.duty_queue_heading', count($clmDutyQ))); ?></strong>
                    <ul style="margin:6px 0 0; padding-left:18px;">
                        <?php foreach ($clmDutyQ as $dq): ?>
                        <li data-task="<?php echo (int)$dq['id']; ?>" data-kind="<?php echo e($dq['kind']); ?>"><?php echo e(t('contracts.duty_kind_' . $dq['kind'])); ?>: <?php echo e($dq['former_name']); ?>
                            <span class="clm-small">(<?php echo e(t('contracts.duty_cause_' . $dq['cause'])); ?>)</span>
                            <a href="legal-contract.php?id=<?php echo (int)$dq['contract_id']; ?>#duties" title="<?php echo e(t('contracts.duty_queue_open')); ?>"><?php echo e($dq['title']); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                <?php $clmApMine = (new ContractApprovalService($db, $clmSvc))->pendingFor((int)$clmCtx['uid']); if ($clmApMine): ?>
                <div id="apPending" role="status" style="background:#fffbeb; border:1px solid #fde68a; color:#78350f; border-radius:8px; padding:10px 14px; margin-bottom:14px;">
                    <strong><?php echo e(t('contracts.ap_pending_heading')); ?></strong>
                    <ul style="margin:6px 0 0; padding-left:18px;">
                        <?php foreach ($clmApMine as $apRow): ?>
                        <li><a href="legal-contract.php?id=<?php echo (int)$apRow['id']; ?>#approvals"><?php echo e(t('contracts.ap_pending_item', (string)$apRow['title'], (int)$apRow['version_no'])); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <?php if ($clmError !== ''): ?>
                <div class="clm-error" role="alert"><?php echo e($clmError); ?></div>
                <?php endif; ?>

                <?php if (ContractService::canIntake($clmCtx)): ?>
                <details class="clm-new" id="newContract"<?php echo ($clmError !== '') ? ' open' : ''; ?>>
                    <summary><?php echo e(t('contracts.new_contract')); ?></summary>
                    <form method="post" action="legal-contracts.php">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <div class="clm-grid">
                            <div class="wide">
                                <label for="c_title"><?php echo e(t('contracts.f_title')); ?></label>
                                <input id="c_title" name="title" maxlength="200" required value="<?php echo e($fv('title')); ?>">
                            </div>
                            <div>
                                <label for="c_type"><?php echo e(t('contracts.f_type')); ?></label>
                                <select id="c_type" name="contract_type">
                                    <?php foreach (ContractService::TYPES as $ty): ?>
                                    <option value="<?php echo e($ty); ?>"<?php echo $fv('contract_type', 'msa') === $ty ? ' selected' : ''; ?>><?php echo e(t('contracts.type_' . $ty)); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="c_vendor"><?php echo e(t('contracts.f_vendor')); ?></label>
                                <?php $vpId = 'c_vendor'; $vpVendorId = (int)$fv('vendor_request_id'); $vpContract = 0;
                                $vpVendorName = $vpVendorId ? (string)($db->fetchOne("SELECT vendor_name FROM vendor_onboarding_requests WHERE id = :id", [':id' => $vpVendorId])['vendor_name'] ?? '') : '';
                                require __DIR__ . '/includes/pages/legal-contract/vendor-picker.php'; ?>
                            </div>
                            <div>
                                <label for="c_party"><?php echo e(t('contracts.f_counterparty')); ?></label>
                                <input id="c_party" name="counterparty_name" maxlength="255" list="c_party_list" autocomplete="off" value="<?php echo e($fv('counterparty_name')); ?>">
                                <datalist id="c_party_list"><?php foreach ($clmPartyNames as $pn): ?><option value="<?php echo e($pn); ?>"></option><?php endforeach; ?></datalist>
                            </div>
                            <div>
                                <label for="c_value"><?php echo e(t('contracts.f_value')); ?></label>
                                <input id="c_value" name="contract_value" inputmode="decimal" value="<?php echo e($fv('contract_value')); ?>">
                            </div>
                            <div>
                                <label for="c_cur"><?php echo e(t('contracts.f_currency')); ?></label>
                                <input id="c_cur" name="currency" maxlength="3" value="<?php echo e($fv('currency', 'USD')); ?>">
                            </div>
                            <div>
                                <label for="c_eff"><?php echo e(t('contracts.f_effective')); ?></label>
                                <input id="c_eff" type="date" name="effective_date" value="<?php echo e($fv('effective_date')); ?>">
                            </div>
                            <div>
                                <label for="c_exp"><?php echo e(t('contracts.f_expiration')); ?></label>
                                <input id="c_exp" type="date" name="expiration_date" value="<?php echo e($fv('expiration_date')); ?>">
                            </div>
                            <?php if ($clmLegalSide): ?>
                            <div>
                                <label for="c_owner"><?php echo e(t('contracts.f_owner')); ?></label>
                                <select id="c_owner" name="legal_owner_id">
                                    <option value=""><?php echo e(t('contracts.f_owner_none')); ?></option>
                                    <?php foreach ($clmOwners as $ow): ?>
                                    <option value="<?php echo (int)$ow['id']; ?>"<?php echo $fv('legal_owner_id') === (string)$ow['id'] ? ' selected' : ''; ?>><?php echo e($ow['full_name'] ?: $ow['username']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            <?php if ($clmProcOwners): ?>
                            <div>
                                <label for="c_powner"><?php echo e(t('contracts.f_proc_owner')); ?></label>
                                <select id="c_powner" name="procurement_owner_id">
                                    <option value=""><?php echo e(t('contracts.f_owner_none')); ?></option>
                                    <?php foreach ($clmProcOwners as $po): ?>
                                    <option value="<?php echo (int)$po['id']; ?>"<?php echo $fv('procurement_owner_id') === (string)$po['id'] ? ' selected' : ''; ?>><?php echo e($po['full_name'] ?: $po['username']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            <div class="wide">
                                <label for="c_desc"><?php echo e(t('contracts.f_description')); ?></label>
                                <textarea id="c_desc" name="description" rows="3" maxlength="5000"><?php echo e($fv('description')); ?></textarea>
                            </div>
                        </div>
                        <p class="clm-note" style="margin:10px 0;"><?php echo e(t('contracts.new_help')); ?></p>
                        <button type="submit" name="create_contract" value="1" class="clm-btn"><?php echo e(t('contracts.create_btn')); ?></button>
                        <a href="legal-contracts.php" class="clm-btn clm-btn-outline" id="newContractCancel"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></a>
                    </form>
                </details>
                <?php endif; ?>

                <div class="clm-tabs">
                    <?php foreach (['active' => 'contracts.tab_active', 'renewals' => 'contracts.tab_renewals', 'review' => 'contracts.tab_review', 'signature' => 'contracts.tab_signature', 'closed' => 'contracts.tab_closed', 'all' => 'contracts.tab_all'] as $vk => $vl): ?>
                    <a class="clm-tab<?php echo $clmView === $vk ? ' active' : ''; ?>" href="legal-contracts.php?view=<?php echo e($vk); ?><?php echo $clmSearch !== '' ? '&amp;q=' . e(urlencode($clmSearch)) : ''; ?>"><?php echo e(t($vl)); ?><span class="count"><?php echo (int)$clmCounts[$vk]; ?></span></a>
                    <?php endforeach; ?>
                    <form class="clm-search" method="get" action="legal-contracts.php" role="search">
                        <input type="hidden" name="view" value="<?php echo e($clmView); ?>">
                        <?php if ($clmFStatus !== ''): ?><input type="hidden" name="status" value="<?php echo e($clmFStatus); ?>"><?php endif; ?>
                        <?php if ($clmFType !== ''): ?><input type="hidden" name="type" value="<?php echo e($clmFType); ?>"><?php endif; ?>
                        <input type="search" name="q" value="<?php echo e($clmSearch); ?>" placeholder="<?php echo e(t('contracts.search_placeholder')); ?>" aria-label="<?php echo e(t('contracts.search_placeholder')); ?>">
                    </form>
                </div>

                <?php $clmQs = http_build_query(array_filter(['view' => $clmView, 'q' => $clmSearch, 'status' => $clmFStatus, 'type' => $clmFType], 'strlen')); ?>
                <div class="clm-listbar">
                    <?php if ($clmFStatus !== '' || $clmFType !== ''): ?>
                    <span class="clm-filter" id="listFilter"><?php echo e(t('contracts.db_filtered', implode(', ', array_filter([$clmFStatus !== '' ? t('contracts.status_' . $clmFStatus) : '', $clmFType !== '' ? t('contracts.type_' . $clmFType) : ''])))); ?>
                        <a href="legal-contracts.php?<?php echo e(http_build_query(array_filter(['view' => $clmView, 'q' => $clmSearch], 'strlen'))); ?>" aria-label="<?php echo e(t('contracts.db_clear_filter')); ?>">&times;</a></span>
                    <?php endif; ?>
                    <a class="clm-tab" id="exportCsv" href="legal-contracts.php?<?php echo e($clmQs . '&export=csv'); ?>" style="margin-left:auto;"><?php echo e(t('contracts.db_export')); ?></a>
                </div>
                <?php if ($clmView === 'renewals'): ?>
                <p class="clm-note" style="margin:0 0 10px;"><?php echo e(t('contracts.rn_list_help')); ?></p>
                <?php if (!$clmRenewals): ?>
                <div class="clm-empty" id="renewalsEmpty"><?php echo e(t('contracts.rn_list_empty')); ?></div>
                <?php else: ?>
                <table class="vendor-table" id="renewalsTable">
                    <thead><tr>
                        <th><?php echo e(t('contracts.col_title')); ?></th>
                        <th><?php echo e(t('contracts.col_party')); ?></th>
                        <th><?php echo e(t('contracts.col_next')); ?></th>
                        <th><?php echo e(t('contracts.rn_notice')); ?></th>
                        <th><?php echo e(t('contracts.col_expires')); ?></th>
                        <th><?php echo e(t('contracts.f_renewal_type')); ?></th>
                        <th><?php echo e(t('contracts.rn_decision')); ?></th>
                        <th><?php echo e(t('contracts.f_value')); ?></th>
                        <th><?php echo e(t('contracts.col_owners')); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach (array_slice($clmRenewals, $clmFrom, 200) as $r): $sd = $r['standing']; ?>
                        <tr data-contract-id="<?php echo (int)$r['id']; ?>" data-level="<?php echo e($sd['level']); ?>">
                            <td><a href="legal-contract.php?id=<?php echo (int)$r['id']; ?>#renewal"><?php echo e($r['title']); ?></a><div class="clm-sub"><?php echo e(t('contracts.type_' . $r['contract_type'])); ?><?php echo $r['external_ref'] ? ' · ' . e($r['external_ref']) : ''; ?></div></td>
                            <td><?php echo e($r['vendor_name'] ?: $r['counterparty_name']); ?></td>
                            <td class="nowrap"><span class="clm-rn-pill lvl-<?php echo e($sd['level']); ?>"><?php
                                echo e($sd['days'] === null ? '-' : ($sd['days'] < 0 ? t('contracts.rn_ago', -$sd['days']) : ($sd['days'] === 0 ? t('contracts.rn_today') : t('contracts.rn_in_days', $sd['days'])))); ?></span>
                                <div class="clm-sub"><?php echo e($sd['key'] === 'notice' ? t('contracts.rn_notice') : t('contracts.f_expiration')); ?></div></td>
                            <td class="nowrap"><?php echo e($r['notice_deadline'] ?: '-'); ?></td>
                            <td class="nowrap"><?php echo e($r['expiration_date'] ?: '-'); ?></td>
                            <td><?php echo e(t('contracts.rn_type_' . $r['renewal_type'])); ?></td>
                            <td><?php echo e($r['renewal_decision'] ? t('contracts.rn_dec_' . $r['renewal_decision']) : t('contracts.rn_dec_none')); ?></td>
                            <td class="nowrap"><?php echo $r['contract_value'] !== null ? e(number_format((float)$r['contract_value'], 2) . ' ' . $r['currency']) : '-'; ?></td>
                            <td><?php echo e(implode(' / ', array_filter([$r['owner_name'], $r['procurement_owner_name']])) ?: '-'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
                <?php elseif (!$clmRows): ?>
                <div class="clm-empty"><?php echo e(t(trim((string)($_GET['q'] ?? '')) !== '' ? 'contracts.empty_search' : 'contracts.empty')); ?></div>
                <?php else: ?>
                <table class="vendor-table" id="contractsTable">
                    <thead><tr>
                        <th><?php echo e(t('contracts.col_title')); ?></th>
                        <th><?php echo e(t('contracts.col_type')); ?></th>
                        <th><?php echo e(t('contracts.col_party')); ?></th>
                        <th><?php echo e(t('contracts.col_status')); ?></th>
                        <th><?php echo e(t('contracts.col_version')); ?></th>
                        <th><?php echo e(t('contracts.col_owner')); ?></th>
                        <th><?php echo e(t('contracts.col_expires')); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach (array_slice($clmRows, $clmFrom, 200) as $r): ?>
                        <tr data-contract-id="<?php echo (int)$r['id']; ?>">
                            <td><a href="legal-contract.php?id=<?php echo (int)$r['id']; ?>"><?php echo e($r['title']); ?></a><?php if (!empty($r['restricted'])): ?> <span class="clm-pill clm-st-terminated" data-restricted="1"><?php echo e(t('contracts.acc_restricted_pill')); ?></span><?php endif; ?></td>
                            <td><?php echo e(t('contracts.type_' . $r['contract_type'])); ?></td>
                            <td><?php echo e($r['vendor_name'] ?: $r['counterparty_name']); ?></td>
                            <td><span class="clm-pill clm-st-<?php echo e($r['status']); ?>"><?php echo e(t('contracts.status_' . $r['status'])); ?></span></td>
                            <td>
                                <?php if ($r['latest_version']): ?>
                                    v<?php echo (int)$r['latest_version']; ?>
                                    <?php if ((int)$r['latest_silent'] > 0): ?> <span class="clm-pill clm-warn"><?php echo e(t('contracts.badge_silent', (int)$r['latest_silent'])); ?></span><?php endif; ?>
                                    <?php if ($r['agreed_version'] !== null && !in_array($r['status'], array_merge(['ready_for_signature'], ContractService::CLOSED), true)): ?> <span class="clm-pill clm-st-approval clm-agreed-pill"><?php echo e(t('contracts.agreed_list_pill', (int)$r['agreed_version'])); ?></span><?php endif; ?>
                                    <?php if ((int)$r['latest_hidden'] > 0): ?> <span class="clm-pill clm-warn"><?php echo e(t('contracts.badge_hidden', (int)$r['latest_hidden'])); ?></span><?php endif; ?>
                                <?php else: ?>
                                    <span style="color:#9ca3af;"><?php echo e(t('contracts.no_versions')); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo e($r['owner_name'] ?: '-'); ?></td>
                            <td class="nowrap"><?php echo e($r['expiration_date'] ?: '-'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
                <?php if ($clmPages > 1): ?>
                <nav id="clmPages" style="display:flex; gap:14px; align-items:center; margin-top:12px;">
                    <?php if ($clmPage > 1): ?><a class="clm-tab" rel="prev" href="legal-contracts.php?<?php echo e($clmQs . '&page=' . ($clmPage - 1)); ?>"><?php echo e(t('admin_activity-log.previous')); ?></a><?php endif; ?>
                    <span><?php echo e(t('admin_activity-log.page_of', $clmPage, $clmPages)); ?></span>
                    <?php if ($clmPage < $clmPages): ?><a class="clm-tab" rel="next" href="legal-contracts.php?<?php echo e($clmQs . '&page=' . ($clmPage + 1)); ?>"><?php echo e(t('admin_activity-log.next')); ?></a><?php endif; ?>
                </nav>
                <?php endif; ?>
            </main>
        </div>
<?php require __DIR__ . '/includes/partials/page_footer.php'; ?>
    </div>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
    <script src="app/js/vendor-picker.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
</body>
</html>
