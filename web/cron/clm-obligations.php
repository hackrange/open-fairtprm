#!/usr/bin/env php
<?php
/**
 * CLM obligations - every hour
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * For the obligations of signed contracts: makes the dates that are due next (a missed run is made up), ends waivers,
 * moves due times that an amendment changed, and emails owners and Legal, each step once. Does nothing while no
 * obligation is confirmed.
 *
 * Usage: php clm-obligations.php [--verbose]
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

$cron = new CronHelper('clm-obligations');
if (!$cron->acquireLock()) {
    CronHelper::warn('Another instance is already running. Exiting.');
    exit(0);
}
$db = Database::getInstance();
try {
    if (!ContractService::enabled() || !$db->fetchOne("SELECT id FROM contract_obligations WHERE status <> 'proposed' LIMIT 1")) {
        CronHelper::info('No obligations. Nothing to do.');
        $cron->releaseLock();
        exit(0);
    }
    $cron->logExecutionStart($db);
    $ob = new ContractObligations($db);
    $st = $ob->refresh();
    $em = $ob->remind();
    CronHelper::info(sprintf('New dates %d, moved %d, open again %d, emails %d', $st['made'], $st['moved'], $st['reopened'], $em['emails']));
    $errors = $st['errors'];
    if ($em['failed']) $errors[] = $em['failed'] . ' emails could not be sent';
    $cron->logExecutionComplete($db, $st['made'] + $st['moved'] + $st['reopened'], $em['emails'], count($st['errors']) + $em['failed'], $errors);
} catch (Throwable $e) {
    CronHelper::error('Fatal error: ' . $e->getMessage());
    try { $cron->logExecutionFailed($db, $e->getMessage()); } catch (Throwable $e2) {}
    $cron->releaseLock();
    exit(1);
}
$cron->releaseLock();
