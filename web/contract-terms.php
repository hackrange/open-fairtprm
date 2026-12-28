<?php
/**
 * Legal > Contracts > Search by term: signed contracts by the value of one confirmed term, with a CSV export.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Access: the people who see Legal > Contracts. Every row and count holds only contracts this user may open
 * (ContractTermSearch, ContractPolicy). Read-only.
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

$ts = ContractTermSearch::filters($_GET);
$tsRes = (new ContractTermSearch($db))->run($clmCtx, $ts);
$tsUrl = fn(array $x = []): string => 'contract-terms.php?' . http_build_query(array_filter($x + ['term' => $ts['term'], 'op' => $ts['op'], 'value' => $ts['value'], 'currency' => $ts['currency'],
    'who' => $ts['who'], 'type' => $ts['type'], 'ended' => $ts['ended'] ? '1' : '', 'q' => $ts['q'], 'list' => $ts['list']], fn($v) => $v !== '' && $v !== null));
$tsWhy = fn(array $r): string => match ($r['why']) {
    'restricted' => t('contracts.tm_restricted'),
    'cut' => t('contracts.tm_cut', ContractTermsService::DEPTH),
    '' => $r['answer']['unconfirmed'] ? t('contracts.tm_none_confirmed') : '',
    default => t('contracts.ts_why_' . $r['why']),
};
// What is said about each contract: the governing term, or every value left standing when nothing decides between them.
$tsSaid = fn(array $r): array => in_array($r['why'], ['restricted', 'cut'], true) ? [] : $r['answer']['standing'];
$tsWho = fn(array $s): string => t('contracts.tm_resp_' . ($s['responsible'] === '' ? 'none' : $s['responsible']));

if (isset($_GET['csv']) && $ts['term'] !== '' && $ts['err'] === '') {
    Auth::recordEvent($clmCtx['uid'] ?: null, 'clm_terms_exported', 'contracts', null, ['new' => ['term' => $ts['term'], 'list' => $ts['list'], 'rows' => count($tsRes['rows'])]]);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="terms-' . $ts['term'] . '-' . $ts['list'] . '-' . date('Y-m-d') . '.csv"');
    header('Cache-Control: private, no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    csvPutRow($out, array_map(fn($k) => t($k), ['contracts.tk_col_contract', 'contracts.col_party', 'contracts.f_type', 'contracts.col_status', 'contracts.tm_col_term', 'contracts.tm_col_value',
        'contracts.tm_responsible', 'contracts.tm_col_source', 'contracts.tm_locator', 'contracts.tm_quote', 'contracts.ts_look']));
    foreach ($tsRes['rows'] as $r) foreach ($tsSaid($r) ?: [null] as $s) {
        csvPutRow($out, [$r['title'], (string)$r['party'], t('contracts.type_' . $r['contract_type']), t('contracts.status_' . $r['status']), t('contracts.tm_k_' . $ts['term']),
            $s ? ContractTermSearch::show($s) : '', $s ? $tsWho($s) : '', $s ? (string)$s['source_title'] : '', $s ? (string)$s['source_locator'] : '', $s ? (string)$s['source_quote'] : '', $tsWhy($r)]);
    }
    fclose($out);
    exit;
}
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('contracts.ts_heading')); ?></title>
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
            <?php $currentPage = 'contract_terms'; include __DIR__ . '/includes/sidebar_nav.php'; ?>
            <main class="main-content sa-page" id="tsPage">
<?php require __DIR__ . '/includes/pages/contract-terms/view.php'; ?>
            </main>
        </div>
<?php require __DIR__ . '/includes/partials/page_footer.php'; ?>
    </div>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
    <script src="app/js/contract-terms.js?v=1" defer></script>
</body>
</html>
