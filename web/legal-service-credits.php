<?php
/**
 * Legal > Contracts > Service credits: what vendors owe for missed uptime in all contracts, with a CSV export.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Access: the people who see Legal > Contracts. Every row and count holds only contracts this user may open
 * (ContractSla::all, ContractPolicy). Read-only: each row opens the service, where the rules apply.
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

$lcShow = is_string($_GET['show'] ?? null) && in_array($_GET['show'], ContractSla::SHOW, true) ? $_GET['show'] : 'open';
$lcQ = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 100);
$lcPage = max(1, (int)($_GET['page'] ?? 1));
$lcSvc = new ContractSla($db);
$lcUp = fn(array $r): string => $r['eligible_s'] !== null ? ContractSlaMath::shown((int)$r['eligible_s'], (int)$r['down_s']) : '';
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="service-credits-' . $lcShow . '-' . date('Y-m-d') . '.csv"');
    header('Cache-Control: private, no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    csvPutRow($out, array_map(fn($k) => t($k), ['contracts.sl_f_title', 'contracts.tk_col_contract', 'contracts.ob_party', 'contracts.sl_month', 'contracts.sl_uptime', 'contracts.sl_target', 'contracts.sl_f_currency', 'contracts.sl_credit',
        'contracts.sl_got', 'contracts.sl_owed', 'contracts.sl_claim_state', 'contracts.sl_claim_last', 'contracts.sl_claim_on', 'contracts.sl_claim_ref']));
    // Amounts without the currency, which has its own column.
    $lcNum = fn($n, string $cur): string => str_replace(',', '', strtok(ContractSla::money((int)$n, $cur), ' '));
    for ($lcAt = 1; $lcAt === 1 || count($lcRows) === 5000; $lcAt++) foreach ($lcRows = $lcSvc->all($clmCtx, $lcShow, $lcQ, $lcAt, 5000)['rows'] as $r) {
        csvPutRow($out, [$r['title'], $r['contract_title'], (string)$r['party_name'], $r['month'], $lcUp($r), ContractSla::pct((int)$r['target']), $r['currency'], $lcNum($r['credit_minor'], $r['currency']), $lcNum($r['received'], $r['currency']),
                         $lcNum($r['owed'], $r['currency']), t('contracts.sl_c_' . $r['claim']), (string)$r['claim_due'], (string)$r['claim_on'], $r['claim_ref']]);
    }
    fclose($out);
    exit;
}
$lc = $lcSvc->all($clmCtx, $lcShow, $lcQ, $lcPage);
$lcPages = max(1, (int)ceil($lc['total'] / ContractSla::PAGE));
$lcUrl = fn(array $x): string => 'legal-service-credits.php?' . http_build_query(array_filter($x + ['show' => $lcShow, 'q' => $lcQ], fn($v) => $v !== '' && $v !== null));
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('contracts.sl_heading')); ?></title>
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
            <?php $currentPage = 'legal_service_credits'; include __DIR__ . '/includes/sidebar_nav.php'; ?>
            <main class="main-content sa-page" id="lcPage">
                <h1 class="page-title"><?php echo e(t('contracts.sl_heading')); ?></h1>
                <p class="sa-intro"><?php echo e(t('contracts.sl_list_help')); ?></p>
                <?php if ($lc['sums']): ?>
                <div class="sa-card" id="lcSums"><table class="sa-table"><thead><tr><th><?php echo e(t('contracts.sl_f_currency')); ?></th><th><?php echo e(t('contracts.sl_owed')); ?></th><th><?php echo e(t('contracts.sl_sum_claimed')); ?></th><th><?php echo e(t('contracts.sl_got')); ?></th></tr></thead>
                    <tbody><?php foreach ($lc['sums'] as $r): ?><tr data-currency="<?php echo e($r['currency']); ?>"><td><?php echo e($r['currency']); ?></td><?php foreach (['owed', 'claimed', 'received'] as $x): ?><td data-sum="<?php echo $x; ?>"><?php echo e(ContractSla::money((int)$r[$x], $r['currency'])); ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
                </table></div>
                <?php endif; ?>
                <form method="get" action="legal-service-credits.php" class="cp-row" style="margin-bottom:14px;" role="search">
                    <select name="show" aria-label="<?php echo e(t('contracts.sl_claim_state')); ?>" id="lcShow" style="padding:7px 9px; border:1px solid #d1d5db; border-radius:6px;">
                        <?php foreach (ContractSla::SHOW as $s): ?><option value="<?php echo $s; ?>"<?php echo $s === $lcShow ? ' selected' : ''; ?>><?php echo e(t('contracts.sl_show_' . $s)); ?></option><?php endforeach; ?>
                    </select>
                    <input type="search" name="q" id="lcQ" value="<?php echo e($lcQ); ?>" maxlength="100" placeholder="<?php echo e(t('contracts.sl_search')); ?>" aria-label="<?php echo e(t('contracts.sl_search')); ?>" style="padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; min-width:240px;">
                    <button type="submit" class="clm-btn"><?php echo e(t('contracts.tm_show')); ?></button>
                    <a class="clm-btn clm-btn-outline" id="lcCsv" href="<?php echo e($lcUrl(['csv' => 1])); ?>">CSV</a>
                </form>
                <div class="sa-card" id="lcList" data-total="<?php echo (int)$lc['total']; ?>">
                    <?php if (!$lc['rows']): ?><p style="margin:0;"><?php echo e(t('contracts.ob_list_none')); ?></p><?php else: ?>
                    <div style="overflow-x:auto;"><table class="sa-table">
                        <thead><tr><th><?php echo e(t('contracts.sl_f_title')); ?></th><th><?php echo e(t('contracts.tk_col_contract')); ?></th><th><?php echo e(t('contracts.sl_month')); ?></th><th><?php echo e(t('contracts.sl_uptime')); ?></th><th><?php echo e(t('contracts.sl_credit')); ?></th><th><?php echo e(t('contracts.sl_got')); ?></th><th><?php echo e(t('contracts.sl_owed')); ?></th><th><?php echo e(t('contracts.sl_claim_state')); ?></th></tr></thead>
                        <tbody><?php foreach ($lc['rows'] as $r): ?>
                        <tr data-month-id="<?php echo (int)$r['id']; ?>">
                            <td><a href="contract-sla.php?id=<?php echo (int)$r['chain_id']; ?>"><strong><?php echo e($r['title']); ?></strong></a></td>
                            <td><a href="legal-contract.php?id=<?php echo (int)$r['contract_id']; ?>#serviceCredits"><?php echo e($r['contract_title']); ?></a><br><span class="sa-muted"><?php echo e((string)$r['party_name']); ?></span></td>
                            <td><?php echo e($r['month']); ?></td><td><?php echo e($lcUp($r)); ?>%<br><span class="sa-muted"><?php echo e(t('contracts.sl_r_target', ContractSla::pct((int)$r['target']))); ?></span></td>
                            <?php foreach (['credit_minor', 'received', 'owed'] as $x): ?><td><?php echo e(ContractSla::money((int)$r[$x], $r['currency'])); ?></td><?php endforeach; ?>
                            <td><?php echo e(t('contracts.sl_c_' . $r['claim'])); ?><?php if ($r['claim'] === 'due' && $r['claim_due']): ?><br><span<?php echo $r['claim_due'] < date('Y-m-d') ? ' style="color:#b91c1c; font-weight:600;"' : ' class="sa-muted"'; ?>><?php echo e(t('contracts.sl_claim_by', $r['claim_due'])); ?></span><?php endif; ?></td>
                        </tr><?php endforeach; ?></tbody>
                    </table></div>
                    <?php if ($lcPages > 1): ?><p class="sa-muted" id="lcPages"><?php echo e(t('contracts.ob_page', min($lcPage, $lcPages), $lcPages)); ?>
                        <?php if ($lcPage > 1): ?><a href="<?php echo e($lcUrl(['page' => $lcPage - 1])); ?>" rel="prev">&larr;</a><?php endif; ?>
                        <?php if ($lcPage < $lcPages): ?><a href="<?php echo e($lcUrl(['page' => $lcPage + 1])); ?>" rel="next">&rarr;</a><?php endif; ?></p><?php endif; ?>
                    <?php endif; ?>
                </div>
            </main>
        </div>
<?php require __DIR__ . '/includes/partials/page_footer.php'; ?>
    </div>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
