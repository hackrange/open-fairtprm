#!/usr/bin/env php
<?php
/**
 * Certificate expiry reminders - daily
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Emails the recipients chosen under Admin > Scheduler about certificates on vendors' Documents tabs: 30 days before
 * one expires, and again once it has expired. Each person hears of each step once. Off until it is switched on.
 *
 * Usage: php certificate-reminders.php [--dry-run] [--verbose] [--date=YYYY-MM-DD]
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
    echo "Usage: php certificate-reminders.php [--dry-run] [--verbose] [--date=YYYY-MM-DD]\n";
    exit(0);
}
$dryRun = isset($options['dry-run']);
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

$cron = new CronHelper('certificate-reminders');
if (!$cron->acquireLock()) {
    CronHelper::warn('Another instance is already running. Exiting.');
    exit(0);
}
$db = Database::getInstance();
try {
    if (!$dryRun && getAppConfig('cron_certificate_reminders_enabled', '0') !== '1') {
        CronHelper::info('Switched off under Admin > Scheduler. Nothing to do.');
        $cron->releaseLock();
        exit(0);
    }
    if (!$dryRun && !(new EmailService($db, new Encryption()))->isEnabled()) {
        CronHelper::info('Email is off. Nothing to do.');
        $cron->releaseLock();
        exit(0);
    }
    $cron->logExecutionStart($db);
    $st = (new CertificateReminders($db))->run($date, $dryRun);
    CronHelper::info(sprintf('%sCertificates due %d, emails %d, errors %d', $dryRun ? '[DRY RUN] ' : '',
        $st['certificates'], $st['emails'], count($st['errors'])));
    foreach ($st['errors'] as $err) CronHelper::warn($err);
    $cron->logExecutionComplete($db, $st['certificates'], $st['emails'], count($st['errors']), $st['errors']);
} catch (Throwable $e) {
    CronHelper::error('Fatal error: ' . $e->getMessage());
    try { $cron->logExecutionFailed($db, $e->getMessage()); } catch (Throwable $e2) {}
    $cron->releaseLock();
    exit(1);
}
$cron->releaseLock();
