#!/usr/bin/env php
<?php
/**
 * COI expiry reminders - daily
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * For every vendor with an open or in-force contract that requires insurance:
 * 30 days before its certificate of insurance expires, sends the vendor the
 * COI form and emails the COI recipients (Legal > CLM Settings); once it has
 * expired with no newer certificate, emails them again. Each step runs once
 * per certificate.
 *
 * Usage: php coi-reminders.php [--dry-run] [--verbose] [--date=YYYY-MM-DD]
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
    echo "Usage: php coi-reminders.php [--dry-run] [--verbose] [--date=YYYY-MM-DD]\n";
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

$cron = new CronHelper('coi-reminders');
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
    $st = (new VendorCoiService($db))->runReminders($date, $dryRun);
    CronHelper::info(sprintf('%sAbout to expire %d, expired %d, vendors asked %d, emails %d, already done %d, errors %d',
        $dryRun ? '[DRY RUN] ' : '', $st['renewal'], $st['expired'], $st['requested'], $st['emails'], $st['skipped'], count($st['errors'])));
    foreach ($st['errors'] as $err) CronHelper::warn($err);
    $cron->logExecutionComplete($db, $st['renewal'] + $st['expired'], $st['emails'], count($st['errors']), $st['errors']);
} catch (Throwable $e) {
    CronHelper::error('Fatal error: ' . $e->getMessage());
    try { $cron->logExecutionFailed($db, $e->getMessage()); } catch (Throwable $e2) {}
    $cron->releaseLock();
    exit(1);
}
$cron->releaseLock();
