<?php
/**
 * Legal > Contracts > Dashboard
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Portfolio view for legal, procurement and sourcing: key numbers, the
 * pipeline, renewals over the next 12 months, time spent in each stage,
 * contracts signed per month, value by vendor and type, renewal decisions,
 * playbook gaps from the AI reviews, and what needs attention.
 *
 * Access: the people who see Legal > Contracts (ContractService::canView).
 * Read-only. Chart data travels in an inert application/json block (encoded
 * so no value can close it) and app/js/clm-dashboard.js draws it; no inline
 * script. Every chart also has a table view.
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$db = Database::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();

$clmCtx = ContractService::ctx();
if (!ContractService::enabled() || !ContractService::canView($clmCtx)) {
    http_response_code(403);
    die(e(t('contracts.access_denied')));
}
// Every figure on this page is this user's: the policy actor must be the signed-in user (a missing one reads as
// the system, which sees every contract).
if ($clmCtx['uid'] <= 0 || ContractPolicy::actor() !== $clmCtx) {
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

$security = Security::getInstance();
$session = Session::getInstance();
$dbLegalSide = ContractService::isLegalSide($clmCtx);
// One action: bring filed copies of contracts in line with the contract's expiration date (legal side).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['err', 'contracts.err_generic'];
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $flash = ['err', 'contracts.err_csrf'];
    } elseif ((string)($_POST['op'] ?? '') === 'filed_sync') {
        try {
            $flash = ['ok', 'contracts.fd_synced', (new ContractFiledDates($db))->syncAll($clmCtx)];
        } catch (RuntimeException | InvalidArgumentException $e) {
            $flash = ['err', $e->getMessage()];
        }
    }
    $session->set('contracts_dash_flash', $flash);
    redirect('legal-clm-dashboard.php#dbFiled');
}
$dbFlash = $session->get('contracts_dash_flash');
$session->remove('contracts_dash_flash');
$csrfToken = $security->generateCSRFToken();
$dbFiled = (new ContractFiledDates($db))->report();

$dbIns = new ContractInsightsService($db);
$dbCurrencies = $dbIns->currencies();
$dbCur = strtoupper((string)($_GET['currency'] ?? ''));
if (!in_array($dbCur, $dbCurrencies, true)) $dbCur = $dbCurrencies[0] ?? 'USD';
$dbS = $dbIns->summaryFor($clmCtx, $dbCur);
$money = fn(float $v) => number_format($v, 0) . ' ' . $dbCur;
// Headline money: exact below a million, then 1.2M / 3.4B (the exact value is in the tooltip).
$moneyShort = function (float $v) use ($dbCur, $money): string {
    $a = abs($v);
    if ($a < 1e6) return number_format($v, 0);
    foreach ([[1e12, 'T'], [1e9, 'B'], [1e6, 'M']] as [$d, $u]) if ($a >= $d) return number_format($v / $d, 1) . $u;
    return number_format($v, 0);
};
$monthLabel = fn(string $ym) => (DateTime::createFromFormat('!Y-m', $ym) ?: new DateTime())->format('M Y');

// Everything the charts need, with labels already translated and links built here.
$dbData = [
    'pipeline' => [
        'labels' => array_map(fn($s) => t('contracts.status_' . $s), array_keys($dbS['by_status'])),
        'values' => array_values($dbS['by_status']),
        'links' => array_map(fn($s) => 'legal-contracts.php?view=all&status=' . rawurlencode($s), array_keys($dbS['by_status'])),
    ],
    'renewals' => [
        'labels' => array_map($monthLabel, array_keys($dbS['renewal_months'])),
        'expirations' => array_column(array_values($dbS['renewal_months']), 'expirations'),
        'notices' => array_column(array_values($dbS['renewal_months']), 'notices'),
        'value' => array_map(fn($m) => round($m['value'], 2), array_values($dbS['renewal_months'])),
        's_expirations' => t('contracts.db_s_expirations'), 's_notices' => t('contracts.db_s_notices'), 's_value' => $dbCur,
        'link' => 'legal-contracts.php?view=renewals',
    ],
    'stages' => [
        'labels' => array_map(fn($s) => t('contracts.status_' . $s), array_keys($dbS['stage_days'])),
        'values' => array_values($dbS['stage_days']),
        's_days' => t('contracts.db_s_days'),
        'links' => array_map(fn($s) => 'legal-contracts.php?view=all&status=' . rawurlencode($s), array_keys($dbS['stage_days'])),
    ],
    'executed' => [
        'labels' => array_map($monthLabel, array_keys($dbS['executed_months'])),
        'values' => array_values($dbS['executed_months']),
        's_signed' => t('contracts.db_s_signed'),
    ],
    'vendors' => [
        'labels' => array_column($dbS['top_vendors'], 'name'),
        'values' => array_column($dbS['top_vendors'], 'value'),
        'links' => array_map(fn($v) => $v['vendor_id'] ? 'vendor-onboarding.php?id=' . (int)$v['vendor_id'] : null, $dbS['top_vendors']),
        's_value' => $dbCur,
    ],
    'types' => [
        'labels' => array_map(fn($k) => t('contracts.type_' . $k), array_keys($dbS['by_type'])),
        'values' => array_values($dbS['by_type']),
        'links' => array_map(fn($k) => 'legal-contracts.php?view=all&type=' . rawurlencode($k), array_keys($dbS['by_type'])),
    ],
    'decisions' => [
        'labels' => [t('contracts.rn_dec_none'), t('contracts.rn_dec_renew'), t('contracts.rn_dec_renegotiate'), t('contracts.rn_dec_terminate')],
        'values' => array_values($dbS['decisions']),
        'link' => 'legal-contracts.php?view=renewals',
    ],
    'gaps' => [
        'labels' => array_column($dbS['deviations'], 'title'),
        'missing' => array_column($dbS['deviations'], 'missing'),
        'deviates' => array_column($dbS['deviations'], 'deviates'),
        's_missing' => t('contracts.db_s_missing'), 's_deviates' => t('contracts.db_s_deviates'),
    ],
];
$dbJson = json_encode($dbData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
$k = $dbS['kpi'];
// Live (not cached): contracts to end whose notice is not on record yet, deadline within 30 days or past.
foreach ((new ContractNoticeService($db))->unsent(30) as $u) {
    $uDate = (string)($u['notice_deadline'] ?: $u['expiration_date']);
    $uDays = (int)daysUntilDate($uDate);
    $dbS['attention'] = array_values(array_filter($dbS['attention'], fn($a) => (int)$a['id'] !== (int)$u['id']));
    array_unshift($dbS['attention'], ['id' => (int)$u['id'], 'title' => $u['title'], 'party' => $u['vendor_name'] ?: $u['counterparty_name'],
                                      'reason' => !empty($u['late']) ? 'notice_late' : 'notice_unsent', 'date' => $uDate, 'days' => $uDays]);
}
$dbReason = function (array $a): string {
    if ($a['reason'] === 'notice_unsent') return t('contracts.db_r_notice_unsent');
    if ($a['reason'] === 'notice_late') return t('contracts.db_r_notice_late');
    if ($a['reason'] === 'notice') return t('contracts.db_r_notice');
    if ($a['reason'] === 'expiry') return t('contracts.db_r_expiry');
    if ($a['reason'] === 'insurance') return t('contracts.db_r_insurance', (int)$a['gaps']);
    return t('contracts.db_r_stalled', t('contracts.status_' . substr($a['reason'], 8)), -(int)$a['days']);
};
$dbWhen = function (array $a): string {
    $d = (int)$a['days'];
    if (str_starts_with($a['reason'], 'stalled_')) return t('contracts.db_since', $a['date']);
    if ($a['reason'] === 'insurance') return $a['date'] === '' ? '-' : t('contracts.coi_expires_on', $a['date']);
    return $a['date'] . ' · ' . ($d === 0 ? t('contracts.rn_today') : ($d > 0 ? t('contracts.rn_in_days', $d) : t('contracts.rn_ago', -$d)));
};
$dbLevel = fn(array $a) => str_starts_with($a['reason'], 'stalled_') ? 'soon' : ((int)$a['days'] < 0 ? 'overdue' : ((int)$a['days'] <= 7 ? 'urgent' : 'soon'));
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('contracts.db_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php include __DIR__ . '/includes/partials/legal_page_styles.php'; ?>
    <style>
        .clm-dash { --surface-1:#ffffff; --page:#f9f9f9; --ink:#191919; --ink-2:#666666; --grid:#e7e7e7; }
        .clm-dash .clm-tab { display:inline-block; padding:6px 12px; border:1px solid #d1d5db; border-radius:6px; font-size:13px; color:#374151; text-decoration:none; background:#fff; }
        .db-intro { color:var(--ink-2); font-size:13px; margin:-4px 0 14px; }
        .db-filters { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin:0 0 16px; font-size:13px; }
        .db-filters select, .db-filters button { padding:6px 10px; border:1px solid #d1d5db; border-radius:6px; background:#fff; font-size:13px; }
        .db-kpis { display:grid; grid-template-columns:repeat(auto-fit, minmax(132px, 1fr)); gap:12px; margin-bottom:16px; }
        .db-kpi { background:var(--surface-1); border:1px solid #e5e7eb; border-radius:12px; padding:14px 16px; }
        .db-kpi .k { font-size:12px; color:var(--ink-2); font-weight:500; }
        .db-kpi .v { font-size:24px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-weight:600; color:var(--ink); margin-top:6px; letter-spacing:-0.01em; }
        .db-kpi .s { font-size:12px; color:var(--ink-2); margin-top:2px; }
        .db-kpi a { color:inherit; text-decoration:none; }
        .db-kpi.alert { border-color:#f3c3a8; background:#fff7f2; }
        .db-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(420px, 1fr)); gap:16px; }
        .db-card { background:var(--surface-1); border:1px solid #e5e7eb; border-radius:12px; padding:16px; min-width:0; }
        .db-card h2 { font-size:15px; margin:0; color:var(--ink); }
        .db-card .help { font-size:12px; color:var(--ink-2); margin:4px 0 10px; }
        .db-chart { position:relative; height:260px; }
        .db-card details { margin-top:8px; font-size:12px; }
        .db-card details summary { cursor:pointer; color:var(--ink-2); }
        .db-card table { width:100%; border-collapse:collapse; margin-top:6px; }
        .db-card th, .db-card td { text-align:left; padding:4px 6px; border-bottom:1px solid var(--grid); font-weight:normal; }
        .db-card th { color:var(--ink-2); }
        .db-card td.n, .db-card th.n { text-align:right; font-variant-numeric:tabular-nums; }
        .db-empty { color:var(--ink-2); font-size:13px; padding:30px 0; text-align:center; }
        .db-att { width:100%; border-collapse:collapse; font-size:13px; }
        .db-att th, .db-att td { text-align:left; padding:8px; border-bottom:1px solid #f3f4f6; }
        .db-att th { color:var(--ink-2); font-weight:500; font-size:12px; }
        .clm-rn-pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:11px; font-weight:600; background:#f3f4f6; color:#374151; white-space:nowrap; }
        .clm-rn-pill.lvl-overdue { background:#fee2e2; color:#991b1b; } .clm-rn-pill.lvl-urgent { background:#ffedd5; color:#9a3412; }
        .clm-rn-pill.lvl-soon { background:#fef3c7; color:#92400e; }
        .db-wide { grid-column:1 / -1; }
        @media (max-width: 520px) { .db-grid { grid-template-columns:1fr; } }
    </style>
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
            <?php $currentPage = 'legal_clm_dashboard'; include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <main class="main-content clm-dash" id="clmDashboard">
                <div class="page-header-row" style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <h1 class="page-title"><?php echo e(t('contracts.db_title')); ?></h1>
                    <a class="clm-tab" href="legal-contracts.php" style="margin-left:auto;"><?php echo e(t('contracts.heading')); ?></a>
                    <a class="clm-tab" href="legal-contracts.php?view=renewals"><?php echo e(t('contracts.tab_renewals')); ?></a>
                </div>
                <p class="db-intro"><?php echo e(t('contracts.db_intro')); ?></p>

                <form class="db-filters" method="get" action="legal-clm-dashboard.php" id="dbFilters">
                    <label for="db_cur"><?php echo e(t('contracts.db_currency')); ?></label>
                    <select id="db_cur" name="currency">
                        <?php foreach ($dbCurrencies ?: ['USD'] as $cu): ?><option value="<?php echo e($cu); ?>"<?php echo $cu === $dbCur ? ' selected' : ''; ?>><?php echo e($cu); ?></option><?php endforeach; ?>
                    </select>
                    <button type="submit"><?php echo e(t('contracts.db_apply')); ?></button>
                    <a class="clm-tab" id="dbExport" href="legal-contracts.php?view=all&amp;export=csv" style="margin-left:auto;"><?php echo e(t('contracts.db_export')); ?></a>
                </form>

                <section class="db-kpis" id="dbKpis" aria-label="<?php echo e(t('contracts.db_title')); ?>">
                    <div class="db-kpi" data-kpi="active"><a href="legal-contracts.php?view=active"><div class="k"><?php echo e(t('contracts.db_k_active')); ?></div><div class="v"><?php echo (int)$k['active']; ?></div></a></div>
                    <div class="db-kpi" data-kpi="in_force"><a href="legal-contracts.php?view=all&amp;status=executed"><div class="k"><?php echo e(t('contracts.db_k_in_force')); ?></div><div class="v"><?php echo (int)$k['in_force']; ?></div></a></div>
                    <div class="db-kpi" data-kpi="value"><div class="k"><?php echo e(t('contracts.db_k_value') . ' · ' . $dbCur); ?></div><div class="v" title="<?php echo e($money($k['value_in_force'])); ?>"><?php echo e($moneyShort($k['value_in_force'])); ?></div>
                        <div class="s"><?php echo $k['value_other_currencies'] ? e(t('contracts.db_k_value_other', (int)$k['value_other_currencies'])) : '&nbsp;'; ?></div></div>
                    <div class="db-kpi" data-kpi="signature"><a href="legal-contracts.php?view=signature"><div class="k"><?php echo e(t('contracts.db_k_signature')); ?></div><div class="v"><?php echo (int)$k['awaiting_signature']; ?></div></a></div>
                    <div class="db-kpi" data-kpi="renewals"><a href="legal-contracts.php?view=renewals"><div class="k"><?php echo e(t('contracts.db_k_renew90')); ?></div><div class="v"><?php echo (int)$k['renewals_90']; ?></div></a></div>
                    <div class="db-kpi<?php echo $k['notice_30_undecided'] ? ' alert' : ''; ?>" data-kpi="notice"><a href="legal-contracts.php?view=renewals"><div class="k"><?php echo e(t('contracts.db_k_notice30')); ?></div><div class="v"><?php echo (int)$k['notice_30_undecided']; ?></div></a></div>
                    <div class="db-kpi" data-kpi="cycle"><div class="k"><?php echo e(t('contracts.db_k_cycle')); ?></div><div class="v"><?php echo $k['avg_cycle_days'] === null ? '-' : e($k['avg_cycle_days'] < 0.1 ? '< 0.1' : number_format($k['avg_cycle_days'], 1)); ?></div>
                        <div class="s"><?php echo e($k['cycle_sample'] ? t('contracts.db_k_cycle_n', (int)$k['cycle_sample']) : t('contracts.db_k_none')); ?></div></div>
                </section>

                <div class="db-grid">
                    <?php
                    // One card: a canvas for the chart and a table view of the same numbers.
                    $card = function (string $id, string $title, string $help, array $cols, array $rows, bool $empty = false, string $class = '') {
                        ?>
                    <section class="db-card <?php echo e($class); ?>" id="<?php echo e($id); ?>Card">
                        <h2><?php echo e($title); ?></h2>
                        <?php if ($help !== ''): ?><p class="help"><?php echo e($help); ?></p><?php endif; ?>
                        <?php if ($empty): ?><div class="db-empty"><?php echo e(t('contracts.db_empty')); ?></div>
                        <?php else: ?><div class="db-chart"><canvas id="<?php echo e($id); ?>" role="img" aria-label="<?php echo e($title); ?>"></canvas></div><?php endif; ?>
                        <details><summary><?php echo e(t('contracts.db_show_table')); ?></summary>
                            <table><thead><tr><?php foreach ($cols as $i => $c): ?><th<?php echo $i ? ' class="n"' : ''; ?>><?php echo e($c); ?></th><?php endforeach; ?></tr></thead>
                            <tbody><?php foreach ($rows as $r): ?><tr><?php foreach (array_values($r) as $i => $v): ?><td<?php echo $i ? ' class="n"' : ''; ?>><?php echo e((string)$v); ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table>
                        </details>
                    </section>
                        <?php
                    };
                    $card('dbPipeline', t('contracts.db_c_pipeline'), t('contracts.db_c_pipeline_help'), [t('contracts.col_status'), t('contracts.db_count')],
                          array_map(null, $dbData['pipeline']['labels'], $dbData['pipeline']['values']), !array_sum($dbData['pipeline']['values']));
                    $card('dbRenewals', t('contracts.db_c_renewals'), t('contracts.db_c_renewals_help'), [t('contracts.db_month'), t('contracts.db_s_expirations'), t('contracts.db_s_notices')],
                          array_map(null, $dbData['renewals']['labels'], $dbData['renewals']['expirations'], $dbData['renewals']['notices']),
                          !array_sum($dbData['renewals']['expirations']) && !array_sum($dbData['renewals']['notices']));
                    $card('dbValueExp', t('contracts.db_c_value_exp', $dbCur), t('contracts.db_c_value_exp_help'), [t('contracts.db_month'), $dbCur],
                          array_map(fn($l, $v) => [$l, number_format($v, 0)], $dbData['renewals']['labels'], $dbData['renewals']['value']), !array_sum($dbData['renewals']['value']));
                    $card('dbStages', t('contracts.db_c_stages'), t('contracts.db_c_stages_help'), [t('contracts.col_status'), t('contracts.db_s_days')],
                          array_map(fn($l, $v) => [$l, $v === null ? '-' : number_format($v, 1)], $dbData['stages']['labels'], $dbData['stages']['values']),
                          !array_filter($dbData['stages']['values'], fn($v) => $v !== null));
                    $card('dbExecuted', t('contracts.db_c_executed'), t('contracts.db_c_executed_help'), [t('contracts.db_month'), t('contracts.db_s_signed')],
                          array_map(null, $dbData['executed']['labels'], $dbData['executed']['values']), !array_sum($dbData['executed']['values']));
                    $card('dbVendors', t('contracts.db_c_vendors', $dbCur), t('contracts.db_c_vendors_help'), [t('contracts.col_party'), $dbCur],
                          array_map(fn($l, $v) => [$l, number_format($v, 0)], $dbData['vendors']['labels'], $dbData['vendors']['values']), !$dbData['vendors']['values']);
                    $card('dbTypes', t('contracts.db_c_types'), t('contracts.db_c_types_help'), [t('contracts.col_type'), t('contracts.db_count')],
                          array_map(null, $dbData['types']['labels'], $dbData['types']['values']), !$dbData['types']['values']);
                    $card('dbDecisions', t('contracts.db_c_decisions'), t('contracts.db_c_decisions_help'), [t('contracts.rn_decision'), t('contracts.db_count')],
                          array_map(null, $dbData['decisions']['labels'], $dbData['decisions']['values']), !array_sum($dbData['decisions']['values']));
                    $card('dbGaps', t('contracts.db_c_gaps'), $dbS['reviews_counted'] ? t((int)$dbS['reviews_counted'] === 1 ? 'contracts.db_c_gaps_help_one' : 'contracts.db_c_gaps_help', (int)$dbS['reviews_counted']) : t('contracts.db_c_gaps_none'),
                          [t('contracts.db_clause'), t('contracts.db_s_missing'), t('contracts.db_s_deviates')],
                          array_map(null, $dbData['gaps']['labels'], $dbData['gaps']['missing'], $dbData['gaps']['deviates']), !$dbData['gaps']['labels'], 'db-wide');
                    ?>

                    <?php require __DIR__ . '/includes/pages/legal-clm-dashboard/filed-dates.php'; ?>

                    <section class="db-card db-wide" id="dbAttention">
                        <h2><?php echo e(t('contracts.db_attention')); ?></h2>
                        <p class="help"><?php echo e(t('contracts.db_attention_help')); ?></p>
                        <?php if (!$dbS['attention']): ?>
                        <div class="db-empty" id="dbAttentionNone"><?php echo e(t('contracts.db_attention_none')); ?></div>
                        <?php else: ?>
                        <table class="db-att">
                            <thead><tr><th><?php echo e(t('contracts.col_title')); ?></th><th><?php echo e(t('contracts.col_party')); ?></th><th><?php echo e(t('contracts.db_why')); ?></th><th><?php echo e(t('contracts.db_when')); ?></th></tr></thead>
                            <tbody>
                            <?php foreach ($dbS['attention'] as $a): ?>
                                <tr data-contract-id="<?php echo (int)$a['id']; ?>" data-reason="<?php echo e($a['reason']); ?>">
                                    <td><a href="legal-contract.php?id=<?php echo (int)$a['id']; ?><?php echo str_starts_with($a['reason'], 'stalled_') ? '' : ($a['reason'] === 'insurance' ? '#insurance' : '#renewal'); ?>"><?php echo e($a['title']); ?></a></td>
                                    <td><?php echo e((string)$a['party']); ?></td>
                                    <td><span class="clm-rn-pill lvl-<?php echo e($dbLevel($a)); ?>"><?php echo e($dbReason($a)); ?></span></td>
                                    <td class="nowrap"><?php echo e($dbWhen($a)); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php endif; ?>
                    </section>
                </div>
            </main>
        </div>
<?php require __DIR__ . '/includes/partials/page_footer.php'; ?>
    </div>
    <script type="application/json" id="clmDashData"><?php echo $dbJson; ?></script>
    <script src="app/js/chart.min.js"></script>
    <script src="app/js/clm-dashboard.js"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
