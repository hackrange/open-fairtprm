#!/usr/bin/env php
<?php
/**
 * CLM Acrobat Sign status - every 15 minutes
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * For contracts out for signature through the Acrobat Sign connector: finishes a send whose answer was lost (looked up
 * by its own id first, so nothing is sent twice), reads each open agreement at most once in 15 minutes (at once
 * after a webhook message), records the signed copy of a completed agreement and closes cancelled or expired ones.
 * Does nothing when the connector is off. Settings: Legal > CLM Settings.
 *
 * Usage: php clm-adobesign.php [--verbose]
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

$cron = new CronHelper('clm-adobesign');
if (!$cron->acquireLock()) {
    CronHelper::warn('Another instance is already running. Exiting.');
    exit(0);
}
$db = Database::getInstance();
try {
    if (!ContractAdobeSignService::ready()) {
        CronHelper::info('The Acrobat Sign connector is off. Nothing to do.');
        $cron->releaseLock();
        exit(0);
    }
    $cron->logExecutionStart($db);
    $st = (new ContractAdobeSignService($db))->poll();
    CronHelper::info(sprintf('Sends finished %d, agreements read %d, completed %d, closed %d, errors %d',
        $st['resumed'], $st['read'], $st['completed'], $st['closed'], count($st['errors'])));
    foreach ($st['errors'] as $err) CronHelper::warn($err);
    $cron->logExecutionComplete($db, $st['resumed'] + $st['read'], $st['completed'], count($st['errors']), $st['errors']);
} catch (Throwable $e) {
    CronHelper::error('Fatal error: ' . $e->getMessage());
    try { $cron->logExecutionFailed($db, $e->getMessage()); } catch (Throwable $e2) {}
    $cron->releaseLock();
    exit(1);
}
$cron->releaseLock();
