<?php
/**
 * My CLM Tasks: what waits for the signed-in person in contracts. Works without email.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Access: any signed-in user while CLM is on. The list holds only their own tasks, on contracts they may open
 * (ContractTasks). Nothing is changed here: each task opens the contract, where every rule applies again.
 */
require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$db = Database::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
if (!ContractService::enabled()) {
    accessDeniedPage(t('contracts.access_denied'));
}
$ctCtx = ContractService::ctx();
$isAdmin = $auth->isAdmin();
$ctTasks = (new ContractTasks($db))->forUser($ctCtx);
$ctNow = time();
$ctTable = function (array $tasks, string $id) use ($ctNow) { ?>
                    <div style="overflow-x:auto;"><table class="sa-table" id="<?php echo e($id); ?>">
                        <thead><tr><th><?php echo e(t('contracts.tk_col_todo')); ?></th><th><?php echo e(t('contracts.tk_col_contract')); ?></th><th><?php echo e(t('contracts.tk_col_since')); ?></th><th><?php echo e(t('contracts.tk_col_due')); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($tasks as $k): ?>
                        <tr data-kind="<?php echo e($k['kind']); ?>">
                            <td><a href="<?php echo e($k['href']); ?>"><strong><?php echo e(t('contracts.tk_' . $k['kind'])); ?></strong></a></td>
                            <td><?php echo e($k['title']); ?><?php if ($k['party_name'] !== ''): ?><br><span style="color:#6b7280; font-size:12px;"><?php echo e($k['party_name']); ?></span><?php endif; ?></td>
                            <td><?php echo e($k['since'] <= $ctNow ? ContractTimeline::duration($ctNow - $k['since']) : '-'); ?></td>
                            <td><?php if ($k['due']): ?><span<?php echo $k['due'] - $ctNow < 7 * 86400 ? ' style="color:#b91c1c; font-weight:600;"' : ''; ?>><?php echo e(date('Y-m-d', $k['due'])); ?></span><?php else: ?>-<?php endif; ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
<?php };
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('nav.my_clm_tasks')); ?></title>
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
            <?php $currentPage = 'my_clm_tasks'; include __DIR__ . '/includes/sidebar_nav.php'; ?>
            <main class="main-content sa-page" id="ctPage">
                <h1 class="page-title"><?php echo e(t('nav.my_clm_tasks')); ?></h1>
                <p class="sa-intro"><?php echo e(t('contracts.tk_intro')); ?></p>
                <div class="sa-card" id="ctMine" data-count="<?php echo count($ctTasks['mine']); ?>">
                    <?php if ($ctTasks['mine']): $ctTable($ctTasks['mine'], 'ctMineTable'); else: ?><p style="margin:0;"><?php echo e(t('contracts.tk_none')); ?></p><?php endif; ?>
                </div>
                <?php if ($ctTasks['unowned']): ?>
                <div class="sa-card" id="ctUnowned">
                    <h2><?php echo e(t('contracts.tk_unowned')); ?></h2>
                    <?php $ctTable($ctTasks['unowned'], 'ctUnownedTable'); ?>
                </div>
                <?php endif; ?>
            </main>
        </div>
<?php require __DIR__ . '/includes/partials/page_footer.php'; ?>
    </div>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
