#!/usr/bin/env php
<?php
/**
 * CLM contract import - every minute
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Imports the rows of contract import batches a person confirmed on Legal > Contracts > Import executed contracts,
 * as that person (ContractImportService::processQueue). Works for at most 50 seconds a run; a large batch goes on at
 * the next run. Does nothing when no batch is waiting or the CLM module is off.
 *
 * Usage: php clm-import.php [--verbose]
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

$db = Database::getInstance();
// Nothing waiting: return before taking the lock or writing any history, every minute.
try {
    $waiting = (int)($db->fetchOne("SELECT COUNT(*) n FROM contract_import_batches WHERE status = 'queued'")['n'] ?? 0);
} catch (Throwable $e) {
    $waiting = 0;
}
if ($waiting === 0) exit(0);

$cron = new CronHelper('clm-import');
if (!$cron->acquireLock()) {
    CronHelper::warn('Another instance is already running. Exiting.');
    exit(0);
}
try {
    $cron->logExecutionStart($db);
    $st = (new ContractImportService($db))->processQueue(50);
    CronHelper::info(sprintf('Batches %d, contracts imported %d, rows failed %d', $st['batches'], $st['imported'], $st['failed']));
    foreach ($st['errors'] as $err) CronHelper::warn($err);
    $cron->logExecutionComplete($db, $st['imported'] + $st['failed'], $st['imported'], count($st['errors']), $st['errors']);
} catch (Throwable $e) {
    CronHelper::error('Fatal error: ' . $e->getMessage());
    try { $cron->logExecutionFailed($db, $e->getMessage()); } catch (Throwable $e2) {}
    $cron->releaseLock();
    exit(1);
}
$cron->releaseLock();
