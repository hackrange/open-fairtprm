#!/usr/bin/env php
<?php
/**
 * FAIR loss simulation - finishes the large runs, and once a month runs the approved scenarios again with what is known then
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Does nothing until loss scenarios are switched on under Admin > FAIR Defaults. The same inputs never give a second run.
 *
 * Usage: php fair-simulation.php [--replay]
 */
if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }
define('CRON_ROOT', __DIR__);
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(CRON_ROOT));
    define('INCLUDES_PATH', APP_ROOT . '/includes');
    define('CLASSES_PATH', APP_ROOT . '/includes/classes');
    define('CONFIG_PATH', APP_ROOT . '/config');
}
chdir(APP_ROOT);
try {
    require_once APP_ROOT . '/includes/init.php';
    require_once APP_ROOT . '/includes/FairCalculator.php';
} catch (Throwable $e) {
    fwrite(STDERR, 'Failed to initialize application: ' . $e->getMessage() . "\n");
    exit(1);
}
if (!FairRuns::enabled()) exit(0);
$cron = new CronHelper('fair-simulation');
if (!$cron->acquireLock()) exit(0);
ini_set('memory_limit', '1G'); // a million simulated years, sorted
$db = Database::getInstance();
$runs = new FairRuns($db, new Encryption());
$logged = false; // a run with nothing to do leaves no line in the history
$begin = function () use ($cron, $db, &$logged): void { if (!$logged) { $cron->logExecutionStart($db); $logged = true; } };
try {
    $month = date('Y-m');
    if (isset(getopt('', ['replay'])['replay']) || getAppConfig('fair_simulation_replayed', '') !== $month) {
        $begin(); $made = 0;
        foreach ($db->fetchAll("SELECT id, name FROM fair_scenarios WHERE status = 'approved' ORDER BY id") as $s) {
            $r = $runs->start([(int)$s['id']]);
            if ($r['errors']) CronHelper::warn('Scenario ' . $s['id'] . ' could not be run again: ' . json_encode($r['errors']));
            elseif ($r['new']) $made++;
        }
        $db->query("INSERT INTO app_config (config_key, config_value, is_encrypted) VALUES ('fair_simulation_replayed', ?, 0) ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)", [$month]);
        CronHelper::info("Approved scenarios run again: $made");
    }
    $n = 0;
    if ($db->fetchOne("SELECT id FROM fair_runs WHERE status IN ('queued', 'running') LIMIT 1")) {
        $begin();
        while ($n < 20 && $runs->work()) $n++;
        CronHelper::info("Runs finished: $n");
    }
    if ($logged) $cron->logExecutionComplete($db, $n, $n, 0, []);
} catch (Throwable $e) {
    CronHelper::error('FAIR simulation: ' . $e->getMessage());
    if ($logged) $cron->logExecutionFailed($db, $e->getMessage());
    $cron->releaseLock();
    exit(1);
}
$cron->releaseLock();
