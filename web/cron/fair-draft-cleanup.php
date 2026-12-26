<?php
/**
 * FAIR draft cleanup - Cron Job
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Deletes FAIR analyses that are still a draft and were not changed for FairAnalysisAccess::DRAFT_DAYS days. An analysis
 * that was completed before and is a draft again is kept: it holds a result and its history.
 *
 * Schedule: Daily
 * Usage: php /var/www/html/cron/fair-draft-cleanup.php [--dry-run] [--verbose] [--help]
 */
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
$verbose = in_array('--verbose', $argv ?? [], true);
$dryRun = in_array('--dry-run', $argv ?? [], true);
if (in_array('--help', $argv ?? [], true)) {
    echo "FAIR draft cleanup\nUsage: php fair-draft-cleanup.php [--dry-run] [--verbose] [--help]\n";
    exit(0);
}

define('APP_ROOT', dirname(__DIR__));
define('INCLUDES_PATH', APP_ROOT . '/includes');
define('CLASSES_PATH', APP_ROOT . '/includes/classes');
define('CONFIG_PATH', APP_ROOT . '/config');
require_once INCLUDES_PATH . '/init.php';

try {
    $n = FairAnalysisAccess::purgeDrafts(Database::getInstance(), $dryRun);
    if ($verbose || $dryRun) echo date('Y-m-d H:i:s') . ($dryRun ? " - would delete $n old drafts\n" : " - deleted $n old drafts\n");
} catch (Throwable $e) {
    error_log('FAIR draft cleanup: ' . $e->getMessage());
    if ($verbose) echo 'ERROR: ' . $e->getMessage() . "\n";
    exit(1);
}
