#!/usr/bin/env php
<?php
/**
 * Public registries - daily
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Downloads the public FedRAMP Marketplace list for the card on vendors' Documents tabs. Sends nothing about any vendor.
 * Off until it is switched on under Admin > Scheduler. A server without Internet access can read a saved copy: --file.
 *
 * Usage: php public-registries.php [--file=/path/to/data.json]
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

$options = getopt('', ['file:', 'help']);
if (isset($options['help'])) {
    echo "Usage: php public-registries.php [--file=/path/to/data.json]\n";
    exit(0);
}
try {
    require_once APP_ROOT . '/includes/init.php';
} catch (Throwable $e) {
    fwrite(STDERR, 'Failed to initialize application: ' . $e->getMessage() . "\n");
    exit(1);
}
ini_set("memory_limit", "512M"); // the decoded list is many times the size of the file

$cron = new CronHelper('public-registries');
if (!$cron->acquireLock()) {
    CronHelper::warn('Another instance is already running. Exiting.');
    exit(0);
}
$db = Database::getInstance();
try {
    if (!PublicRegistries::enabled()) {
        CronHelper::info('Switched off under Admin > Scheduler. Nothing to do.');
        $cron->releaseLock();
        exit(0);
    }
    $cron->logExecutionStart($db);
    $json = isset($options['file']) ? @file_get_contents((string)$options['file']) : PublicRegistries::download();
    if ($json === false) throw new RuntimeException('The file could not be read');
    $st = (new PublicRegistries($db))->importFedramp($json);
    CronHelper::info(sprintf('FedRAMP: %d entries, %d fewer than before', $st['entries'], $st['removed']));
    $cron->logExecutionComplete($db, $st['entries'], $st['entries'], 0, []);
} catch (Throwable $e) {
    CronHelper::error('Kept the last good list. ' . $e->getMessage());
    try { $cron->logExecutionFailed($db, $e->getMessage()); } catch (Throwable $e2) {}
    $cron->releaseLock();
    exit(1);
}
$cron->releaseLock();
