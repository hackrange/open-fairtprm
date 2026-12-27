#!/usr/bin/env php
<?php
/**
 * CLM Renewals - daily
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * For every contract in force: rolls an auto-renewing contract to its next
 * term once its expiration passes (unless the decision is terminate), marks
 * a lapsed fixed-term contract expired, and emails the contract's owners plus
 * the configured groups (legal and procurement by default) as the notice
 * deadline and the expiration come within the configured alert days. Each
 * alert is sent once. Settings: Legal > CLM Settings.
 *
 * Usage: php clm-renewals.php [--dry-run] [--verbose] [--date=YYYY-MM-DD]
 */
if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }

define('CRON_ROOT', __DIR__);
$_appRoot = dirname(CRON_ROOT);
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $_appRoot);
    define('INCLUDES_PATH', $_appRoot . '/includes');
    define('CLASSES_PATH', $_appRoot . '/includes/classes');
    define('CONFIG_PATH', $_appRoot . '/config');
}
chdir(APP_ROOT);

$options = getopt('', ['dry-run', 'verbose', 'date:', 'help']);
if (isset($options['help'])) {
    echo "Usage: php clm-renewals.php [--dry-run] [--verbose] [--date=YYYY-MM-DD]\n";
    exit(0);
}
$dryRun = isset($options['dry-run']);
$verbose = isset($options['verbose']);
$date = isset($options['date']) ? (string)$options['date'] : null;
if ($date !== null && (!($d = DateTime::createFromFormat('!Y-m-d', $date)) || $d->format('Y-m-d') !== $date)) {
    fwrite(STDERR, "--date must be YYYY-MM-DD\n");
    exit(1);
}

try {
    require_once APP_ROOT . '/includes/init.php';
} catch (Throwable $e) {
    fwrite(STDERR, 'Failed to initialize application: ' . $e->getMessage() . "\n");
    exit(1);
}

$cron = new CronHelper('clm-renewals');
if (!$cron->acquireLock()) {
    CronHelper::warn('Another instance is already running. Exiting.');
    exit(0);
}
$db = Database::getInstance();
try {
    if (!ContractService::enabled()) {
        CronHelper::info('CLM is turned off. Nothing to do.');
        $cron->releaseLock();
        exit(0);
    }
    $cron->logExecutionStart($db);
    $st = (new ContractRenewalService($db))->run($date, $dryRun);
    CronHelper::info(sprintf('%sRolled %d, expired %d, alerts %d (%d emails), already sent %d, errors %d',
        $dryRun ? '[DRY RUN] ' : '', $st['rolled'], $st['expired'], $st['alerts'], $st['emails'], $st['skipped'], count($st['errors'])));
    foreach ($st['errors'] as $err) CronHelper::warn($err);
    // Duties held by accounts that were deactivated, deleted or moved out of a role since the last run.
    if (!$dryRun) {
        $ended = (new ContractAccessService($db, new ContractService($db)))->endTaskAccess(null, ['uid' => 0, 'name' => 'system']);
        if ($ended) CronHelper::info(sprintf('Access given for an approval that is over: %d entries ended', $ended));
        $gone = (new ContractPortalService($db))->purgeDrafts();
        if ($gone) CronHelper::info(sprintf('Drafts of links that no longer work: %d deleted', $gone));
        $idn = (new ContractIdentityService($db))->sweep();
        if ($idn['tasks'] || $idn['released'] || $idn['removed'] || $idn['closed']) {
            CronHelper::info(sprintf('Account changes: %d accounts, %d duties queued, %d approvals released, %d access entries removed, %d tasks closed',
                $idn['users'], $idn['tasks'], $idn['released'], $idn['removed'], $idn['closed']));
        }
    }
    $cron->logExecutionComplete($db, $st['rolled'] + $st['expired'] + $st['alerts'], $st['emails'], count($st['errors']), $st['errors']);
} catch (Throwable $e) {
    CronHelper::error('Fatal error: ' . $e->getMessage());
    try { $cron->logExecutionFailed($db, $e->getMessage()); } catch (Throwable $e2) {}
    $cron->releaseLock();
    exit(1);
}
$cron->releaseLock();
