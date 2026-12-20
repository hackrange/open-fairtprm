<?php
// includes/admin/shadow-saas-grip.php: Loading Grip, Zscaler and HERO settings, sync info, counts, schedules and the
// privacy review card. Included in place; runs in the page's scope.
// ============================================================================
// Data loading
// ============================================================================
$encryption = new Encryption();
$gripCfg = ['enabled' => '0', 'base_url' => 'https://tenant.dep.grip.security/public/saas', 'api_token' => '', 'cron_enabled' => '0', 'cron_frequency' => 'daily'];
$gripRows = $db->fetchAll('SELECT config_key, config_value, is_encrypted FROM app_config WHERE config_key LIKE ?', ['grip_%']);
foreach ($gripRows as $row) {
    $key = str_replace('grip_', '', $row['config_key']);
    $val = ($row['is_encrypted'] && !empty($row['config_value'])) ? $encryption->decrypt($row['config_value']) : $row['config_value'];
    $gripCfg[$key] = $val;
}

// Zscaler config (rendered alongside Grip on the same tab)
$zscalerCfg = [
    'enabled'        => '0',
    'api_url'        => 'https://api.zsapi.net',
    'vanity_domain'  => '',
    'username'       => '',
    'password'       => '',
    'api_key'        => '',
    'url_category'   => '',
];
$zscalerRows = $db->fetchAll('SELECT config_key, config_value, is_encrypted FROM app_config WHERE config_key LIKE ?', ['zscaler_%']);
foreach ($zscalerRows as $row) {
    $key = str_replace('zscaler_', '', $row['config_key']);
    $val = ($row['is_encrypted'] && !empty($row['config_value'])) ? $encryption->decrypt($row['config_value']) : $row['config_value'];
    $zscalerCfg[$key] = $val;
}

// Last sync info
$lastSync = null;
try { $lastSync = $db->fetchOne("SELECT * FROM shadow_saas_grip_sync_log ORDER BY id DESC LIMIT 1"); } catch (Throwable $e) {}

// Counts in mirror tables (best-effort; tables may not exist on first install)
$counts = ['apps' => 0, 'users' => 0, 'alerts' => 0, 'app_users' => 0];
foreach ([['shadow_saas_grip_apps','apps'],['shadow_saas_grip_users','users'],['shadow_saas_grip_alerts','alerts'],['shadow_saas_grip_app_users','app_users']] as [$tbl,$key]) {
    try { $r = $db->fetchOne("SELECT COUNT(*) AS cnt FROM {$tbl}"); $counts[$key] = (int)($r['cnt'] ?? 0); } catch (Throwable $e) {}
}

// HERO config (parallel to Grip; mutually exclusive)
$heroCfg = ['enabled' => '0', 'base_url' => 'https://api.herosecurity.ai/stable', 'client_id' => '', 'client_secret' => '', 'throttle_ms' => '1100', 'users_timeout' => '15'];
$heroRows = $db->fetchAll('SELECT config_key, config_value, is_encrypted FROM app_config WHERE config_key LIKE ?', ['hero_%']);
foreach ($heroRows as $row) {
    $key = str_replace('hero_', '', $row['config_key']);
    $val = ($row['is_encrypted'] && !empty($row['config_value'])) ? $encryption->decrypt($row['config_value']) : $row['config_value'];
    $heroCfg[$key] = $val;
}
$heroLastSync = null;
try { $heroLastSync = $db->fetchOne("SELECT * FROM shadow_saas_hero_sync_log ORDER BY id DESC LIMIT 1"); } catch (Throwable $e) {}
$heroCounts = ['vendors' => 0, 'users' => 0, 'issues' => 0];
foreach ([['shadow_saas_hero_vendors','vendors'],['shadow_saas_hero_users','users'],['shadow_saas_hero_issues','issues']] as [$tbl,$key]) {
    try { $r = $db->fetchOne("SELECT COUNT(*) AS cnt FROM {$tbl}"); $heroCounts[$key] = (int)($r['cnt'] ?? 0); } catch (Throwable $e) {}
}

// Shared rehydration schedule - stored under the cron_* convention and installed
// into the system crontab as the hidden shadow_saas_rehydrate job. Defaults match
// the SQL seed (disabled, daily 2am) for the case where the keys aren't set yet.
$rehydrateEnabled  = '0';
$rehydrateSchedule = '0 2 * * *';
$rrEn = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'cron_shadow_saas_rehydrate_enabled'");
if ($rrEn && isset($rrEn['config_value'])) { $rehydrateEnabled = (string)$rrEn['config_value']; }
$rrSc = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'cron_shadow_saas_rehydrate_schedule'");
if ($rrSc && !empty($rrSc['config_value'])) { $rehydrateSchedule = (string)$rrSc['config_value']; }
// Grip new-app discovery job. Unset means enabled on the default schedule, the
// same rule regenerateCrontab() applies.
$discoveryEnabled  = '1';
$discoverySchedule = '*/15 * * * *';
$dEn = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'cron_grip_discovery_enabled'");
if ($dEn && isset($dEn['config_value'])) { $discoveryEnabled = (string)$dEn['config_value']; }
$dSc = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'cron_grip_discovery_schedule'");
if ($dSc && !empty($dSc['config_value'])) { $discoverySchedule = (string)$dSc['config_value']; }
// Vendor privacy review card
$aiOn = AIPlatformService::getInstance()->isEnabled();
$privacyStats = null;
try { $privacyStats = (new VendorPrivacyService($db))->stats(); } catch (Throwable $e) { error_log('Privacy stats: ' . $e->getMessage()); }
$privacySchedule = '30 3 * * *';
$pSc = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'cron_vendor_privacy_review_schedule'");
if ($pSc && !empty($pSc['config_value'])) { $privacySchedule = (string)$pSc['config_value']; }
$privacyLast = null;
try { $privacyLast = $db->fetchOne("SELECT started_at, status, success_count FROM cron_execution_history WHERE job_name = 'vendor-privacy-review' ORDER BY id DESC LIMIT 1") ?: null; } catch (Throwable $e) {}
$privacyNotReady = null;
try { $privacyNotReady = VendorPrivacyService::notReadyReason($db); } catch (Throwable $e) {}
// Live progress while a run holds the lock: vendors checked since it started.
$privacyRunning = VendorPrivacyService::isRunning() || VendorPrivacyService::isRunning(VendorPrivacyService::QUEUE_LOCK_FILE);
$privacyProgress = 0;
if ($privacyRunning && $privacyLast && $privacyLast['status'] === 'running') {
    try { $privacyProgress = (int)($db->fetchOne("SELECT COUNT(*) n FROM vendor_privacy_reviews WHERE checked_at >= :s", [':s' => $privacyLast['started_at']])['n'] ?? 0); } catch (Throwable $e) {}
}
[$aiBudgetLimit, , $aiBudgetWarn, $aiBudgetPauseBg] = AIPlatformService::getInstance()->budget();
$aiBudgetUsed = AIPlatformService::getInstance()->budgetUsedFraction();

$discoveryLast = null;
try {
    $discoveryLast = $db->fetchOne("SELECT started_at, status, success_count FROM cron_execution_history WHERE job_name = 'grip-discovery' ORDER BY id DESC LIMIT 1") ?: null;
} catch (Throwable $e) {}
