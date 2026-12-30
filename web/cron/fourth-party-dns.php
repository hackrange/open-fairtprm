#!/usr/bin/env php
<?php
/**
 * Fourth party discovery - daily
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Looks up the public DNS records of vendors, each one once a week, and stores the outside services they show for
 * Subprocessors > Seen in DNS. Asks the DNS resolver of this server only; vendors and services are never contacted.
 * Off until it is switched on under Admin > Scheduler.
 *
 * Usage: php fourth-party-dns.php [--seconds=1500]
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

try {
    require_once APP_ROOT . '/includes/init.php';
} catch (Throwable $e) {
    fwrite(STDERR, 'Failed to initialize application: ' . $e->getMessage() . "\n");
    exit(1);
}

$cron = new CronHelper('fourth-party-dns');
if (!$cron->acquireLock()) {
    CronHelper::warn('Another instance is already running. Exiting.');
    exit(0);
}
$db = Database::getInstance();
try {
    if (getAppConfig('cron_fourth_party_dns_enabled', '0') !== '1') {
        CronHelper::info('Switched off under Admin > Scheduler. Nothing to do.');
        $cron->releaseLock();
        exit(0);
    }
    putenv('RES_OPTIONS=timeout:2 attempts:2'); // a name server that does not answer must not hold up the others
    $cron->logExecutionStart($db);
    $opt = getopt('', ['seconds:']);
    $st = (new FourthPartyService($db))->run(max(1, min(1500, (int)($opt['seconds'] ?? 1500))));
    CronHelper::info(sprintf('Vendors %d, services found %d, without DNS answers %d, left for the next run %d', $st['vendors'], $st['found'], $st['failed'], $st['left']));
    $cron->logExecutionComplete($db, $st['vendors'], $st['vendors'] - $st['failed'], $st['failed'], $st['failed'] ? [$st['failed'] . ' vendors had no DNS answers; they are tried again tomorrow'] : []);
} catch (Throwable $e) {
    CronHelper::error('Fatal error: ' . $e->getMessage());
    try { $cron->logExecutionFailed($db, $e->getMessage()); } catch (Throwable $e2) {}
    $cron->releaseLock();
    exit(1);
}
$cron->releaseLock();
