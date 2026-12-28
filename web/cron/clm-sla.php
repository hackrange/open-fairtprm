#!/usr/bin/env php
<?php
/**
 * CLM service credits - every hour
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Emails, each step once: the owner when a month is over and has to be closed, Legal and Procurement when a vendor owes
 * a credit and before the last day to claim it, and Legal when misses repeat. Changes no month and no amount. Does
 * nothing while no service credit rule is confirmed.
 *
 * Usage: php clm-sla.php [--verbose]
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

$cron = new CronHelper('clm-sla');
if (!$cron->acquireLock()) {
    CronHelper::warn('Another instance is already running. Exiting.');
    exit(0);
}
$db = Database::getInstance();
try {
    if (!ContractService::enabled() || !$db->fetchOne("SELECT id FROM contract_sla_rules WHERE status <> 'proposed' LIMIT 1")) {
        CronHelper::info('No service credits. Nothing to do.');
        $cron->releaseLock();
        exit(0);
    }
    $cron->logExecutionStart($db);
    $em = (new ContractSla($db))->remind();
    CronHelper::info(sprintf('Steps %d, emails %d', $em['steps'], $em['emails']));
    $cron->logExecutionComplete($db, $em['steps'], $em['emails'], $em['failed'], $em['failed'] ? [$em['failed'] . ' emails could not be sent'] : []);
} catch (Throwable $e) {
    CronHelper::error('Fatal error: ' . $e->getMessage());
    try { $cron->logExecutionFailed($db, $e->getMessage()); } catch (Throwable $e2) {}
    $cron->releaseLock();
    exit(1);
}
$cron->releaseLock();
