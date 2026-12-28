<?php
/**
 * Legal > Contracts > Obligations: open, overdue and finished obligations of all contracts, with a CSV export.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Access: the people who see Legal > Contracts. Every row and count holds only contracts this user may open
 * (ContractObligations::all, ContractPolicy). Read-only: each row opens the obligation, where the rules apply.
 */
require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$db = Database::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$clmCtx = ContractService::ctx();
if (!ContractService::enabled() || !ContractService::canView($clmCtx)) {
    accessDeniedPage(t('contracts.access_denied'));
}
$isAdmin = $clmCtx['admin'];
$isCyberTPRM = $clmCtx['cyber'];
$isProcurement = hasGroup(['procurement', 'legal']);
$isAuditor = hasGroup('auditor');
$isStakeholderGroup = hasGroup('stakeholder');
$isStakeholderOnly = false;
$showOnboarding = true;
$showFairModule = $showSRSModule = ($isCyberTPRM || $isAdmin);

$loShow = is_string($_GET['show'] ?? null) && in_array($_GET['show'], ContractObligations::SHOW, true) ? $_GET['show'] : 'todo';
$loQ = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 100);
$loPage = max(1, (int)($_GET['page'] ?? 1));
$loSvc = new ContractObligations($db);
$loState = fn(array $r): string => t('contracts.ob_st_' . $r['state']) . ($r['overdue'] ? ' (' . t('contracts.ob_overdue') . ')' : '') . ($r['late'] ? ' (' . t('contracts.ob_late') . ')' : '');
$loDue = fn(array $r): string => $r['due_at'] ? ContractService::localTime($r['due_at']) : t($r['unclear'] ? 'contracts.ob_due_unclear' : 'contracts.ob_due_unknown');
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="obligations-' . $loShow . '-' . date('Y-m-d') . '.csv"');
    header('Cache-Control: private, no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    csvPutRow($out, array_map(fn($k) => t($k), ['contracts.ob_f_title', 'contracts.ob_event', 'contracts.tk_col_contract', 'contracts.ob_party', 'contracts.ob_who', 'contracts.ob_owner', 'contracts.ob_due', 'contracts.ob_state', 'contracts.ob_performed']));
    for ($loAt = 1; $loAt === 1 || count($loRows) === 5000; $loAt++) foreach ($loRows = $loSvc->all($clmCtx, $loShow, $loQ, $loAt, 5000)['rows'] as $r) {
        csvPutRow($out, [$r['title'], $r['kind'] === 'event' ? $r['item_key'] : '', $r['contract_title'], (string)$r['party_name'], t('contracts.ob_who_' . $r['who']), (string)$r['owner_name'],
                         $loDue($r), $loState($r), ContractService::localTime($r['performed_at'])]);
    }
    fclose($out);
    exit;
}
$lo = $loSvc->all($clmCtx, $loShow, $loQ, $loPage);
$loPages = max(1, (int)ceil($lo['total'] / ContractObligations::PAGE));
$loUrl = fn(array $x): string => 'legal-obligations.php?' . http_build_query(array_filter($x + ['show' => $loShow, 'q' => $loQ], fn($v) => $v !== '' && $v !== null));
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('contracts.ob_heading')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php include __DIR__ . '/includes/partials/legal_page_styles.php'; ?>
<?php require __DIR__ . '/includes/pages/signatures-pending/style.php'; ?>
</head>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?><a href="admin.php"><?php echo e(t('chrome.admin')); ?></a><?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>
        <div class="main-layout">
            <?php $currentPage = 'legal_obligations'; include __DIR__ . '/includes/sidebar_nav.php'; ?>
            <main class="main-content sa-page" id="loPage">
                <h1 class="page-title"><?php echo e(t('contracts.ob_heading')); ?></h1>
                <p class="sa-intro"><?php echo e(t('contracts.ob_list_help')); ?></p>
                <form method="get" action="legal-obligations.php" class="cp-row" style="margin-bottom:14px;" role="search">
                    <select name="show" aria-label="<?php echo e(t('contracts.ob_state')); ?>" id="loShow" style="padding:7px 9px; border:1px solid #d1d5db; border-radius:6px;">
                        <?php foreach (ContractObligations::SHOW as $s): ?><option value="<?php echo $s; ?>"<?php echo $s === $loShow ? ' selected' : ''; ?>><?php echo e(t('contracts.ob_show_' . $s)); ?><?php if (!empty($lo['counts'][$s])) echo ' (', (int)$lo['counts'][$s], ')'; ?></option><?php endforeach; ?>
                    </select>
                    <input type="search" name="q" id="loQ" value="<?php echo e($loQ); ?>" maxlength="100" placeholder="<?php echo e(t('contracts.ob_search')); ?>" aria-label="<?php echo e(t('contracts.ob_search')); ?>" style="padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; min-width:240px;">
                    <button type="submit" class="clm-btn"><?php echo e(t('contracts.tm_show')); ?></button>
                    <a class="clm-btn clm-btn-outline" id="loCsv" href="<?php echo e($loUrl(['csv' => 1])); ?>">CSV</a>
                </form>
                <div class="sa-card" id="loList" data-total="<?php echo (int)$lo['total']; ?>">
                    <?php if (!$lo['rows']): ?><p style="margin:0;"><?php echo e(t('contracts.ob_list_none')); ?></p><?php else: ?>
                    <div style="overflow-x:auto;"><table class="sa-table">
                        <thead><tr><th><?php echo e(t('contracts.ob_f_title')); ?></th><th><?php echo e(t('contracts.tk_col_contract')); ?></th><th><?php echo e(t('contracts.ob_who')); ?></th><th><?php echo e(t('contracts.ob_owner')); ?></th><th><?php echo e(t('contracts.ob_due')); ?></th><th><?php echo e(t('contracts.ob_state')); ?></th></tr></thead>
                        <tbody><?php foreach ($lo['rows'] as $r): ?>
                        <tr data-item="<?php echo (int)$r['id']; ?>">
                            <td><a href="contract-obligation.php?id=<?php echo (int)$r['id']; ?>"><strong><?php echo e($r['title']); ?></strong></a><?php if ($r['kind'] === 'event'): ?><br><span class="sa-muted"><?php echo e($r['item_key']); ?></span><?php endif; ?></td>
                            <td><a href="legal-contract.php?id=<?php echo (int)$r['contract_id']; ?>#obligations"><?php echo e($r['contract_title']); ?></a><br><span class="sa-muted"><?php echo e((string)$r['party_name']); ?></span></td>
                            <td><?php echo e(t('contracts.ob_who_' . $r['who'])); ?></td><td><?php echo e((string)($r['owner_name'] ?? '-')); ?></td>
                            <td<?php echo $r['overdue'] ? ' style="color:#b91c1c; font-weight:600;"' : ''; ?>><?php echo e($loDue($r)); ?></td><td><?php echo e($loState($r)); ?></td>
                        </tr><?php endforeach; ?></tbody>
                    </table></div>
                    <?php if ($loPages > 1): ?><p class="sa-muted" id="loPages"><?php echo e(t('contracts.ob_page', min($loPage, $loPages), $loPages)); ?>
                        <?php if ($loPage > 1): ?><a href="<?php echo e($loUrl(['page' => $loPage - 1])); ?>" rel="prev">&larr;</a><?php endif; ?>
                        <?php if ($loPage < $loPages): ?><a href="<?php echo e($loUrl(['page' => $loPage + 1])); ?>" rel="next">&rarr;</a><?php endif; ?></p><?php endif; ?>
                    <?php endif; ?>
                </div>
            </main>
        </div>
<?php require __DIR__ . '/includes/partials/page_footer.php'; ?>
    </div>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
