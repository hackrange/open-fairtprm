#!/usr/bin/env php
<?php
/**
 * CLM NDA requests - every 15 minutes
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * For requests from the reusable NDA link: emails the named person or Legal about new ones (at most once an hour),
 * puts back a request whose invitation was never recorded, and deletes unconfirmed requests after two days and
 * handled ones after 90 days. Does nothing while no request exists.
 *
 * Usage: php clm-nda-requests.php [--verbose]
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

$cron = new CronHelper('clm-nda-requests');
if (!$cron->acquireLock()) {
    CronHelper::warn('Another instance is already running. Exiting.');
    exit(0);
}
$db = Database::getInstance();
try {
    require_once CLASSES_PATH . '/NdaStart.php';
    if (!$db->fetchOne('SELECT id FROM nda_start_requests LIMIT 1')) {
        CronHelper::info('No requests. Nothing to do.');
        $cron->releaseLock();
        exit(0);
    }
    $cron->logExecutionStart($db);
    $st = (new NdaStart($db))->housekeeping();
    CronHelper::info(sprintf('New requests %d, emails %d, put back %d, deleted %d', $st['told'], $st['emails'], $st['back'], $st['deleted']));
    $cron->logExecutionComplete($db, $st['told'] + $st['back'] + $st['deleted'], $st['emails'], $st['failed'], $st['failed'] ? [$st['failed'] . ' emails could not be sent'] : []);
} catch (Throwable $e) {
    CronHelper::error('Fatal error: ' . $e->getMessage());
    try { $cron->logExecutionFailed($db, $e->getMessage()); } catch (Throwable $e2) {}
    $cron->releaseLock();
    exit(1);
}
$cron->releaseLock();
