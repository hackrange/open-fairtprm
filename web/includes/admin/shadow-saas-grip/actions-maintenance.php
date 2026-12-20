<?php
// includes/admin/shadow-saas-grip.php: POST handlers: abort a sync, truncate mirror tables or all Grip data, HERO
// settings and test. Included in place; runs in the page's scope.
// ============================================================================
// POST: abort a running sync (cooperative - flips the run's status to 'aborting';
// the driver notices within a few iterations, stops, and releases its lock).
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['abort_shadow_sync'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_shadow-saas-grip.invalid_request');
    } else {
        $provider = (($_POST['sync_provider'] ?? '') === 'hero') ? 'hero' : 'grip';
        $table = $provider === 'hero' ? 'shadow_saas_hero_sync_log' : 'shadow_saas_grip_sync_log';
        try {
            $n = $db->update($table, ['status' => 'aborting'], "status = 'running'");
            $auth->audit($user['id'], 'shadow_saas_abort_sync', $table, null, ['provider' => $provider]);
            $success = $n > 0
                ? ucfirst($provider) . t('admin_shadow-saas-grip.sync_abort_requested_suffix')
                : t('admin_shadow-saas-grip.no_running_prefix') . $provider . t('admin_shadow-saas-grip.no_running_suffix');
        } catch (Throwable $e) {
            $error = t('admin_shadow-saas-grip.abort_failed_prefix') . $e->getMessage();
        }
    }
}

// ============================================================================
// POST: truncate a Shadow SaaS mirror table (admin maintenance). Whitelisted
// table names ONLY - the table name is never taken from raw user input.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['truncate_mirror_table'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_shadow-saas-grip.invalid_request');
    } else {
        $allowedTables = [
            'shadow_saas_grip_apps', 'shadow_saas_grip_users', 'shadow_saas_grip_alerts',
            'shadow_saas_hero_vendors', 'shadow_saas_hero_issues', 'shadow_saas_hero_users',
        ];
        $tbl = (string)($_POST['mirror_table'] ?? '');
        if (!in_array($tbl, $allowedTables, true)) {
            $error = t('admin_shadow-saas-grip.unknown_mirror_table');
        } else {
            try {
                // $tbl is constrained to the whitelist above - safe to interpolate.
                $db->query("TRUNCATE TABLE `{$tbl}`");
                $auth->audit($user['id'], 'shadow_saas_truncate_mirror', $tbl, null, ['table' => $tbl]);
                $success = t('admin_shadow-saas-grip.mirror_truncated_prefix') . e($tbl) . t('admin_shadow-saas-grip.mirror_truncated_suffix');
            } catch (Throwable $e) {
                error_log('Truncate mirror failed: ' . $e->getMessage());
                $error = t('admin_shadow-saas-grip.failed_truncate_prefix') . e($tbl) . '.';
            }
        }
    }
}

// ============================================================================
// POST: truncate ALL locally-served Grip data in one action.
//
// Grip data lives locally in three places, not just the mirror tables:
//   1. the shadow_saas_grip_* mirror tables (raw hydrated snapshot);
//   2. rows projected into the shared shadow_saas table (source = 'grip');
//   3. the curated grip_app_data JSON stamped onto vendor_onboarding_requests
//      (this is what feeds the "SaaS Data" tab on the vendor page).
// This clears all three so no stale Grip data is served. The next sync (in
// Local mode) re-hydrates everything from the Grip API. Non-Grip shadow_saas
// rows and every other vendor field are left untouched. The grip sync-log
// history is intentionally preserved. Table names are hardcoded (never user
// input), so interpolation is safe.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['truncate_grip_data'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_shadow-saas-grip.invalid_request');
    } else {
        $gripMirrors = [
            'shadow_saas_grip_apps', 'shadow_saas_grip_users',
            'shadow_saas_grip_alerts', 'shadow_saas_grip_app_users',
        ];
        $truncated = [];
        $failed = [];
        foreach ($gripMirrors as $tbl) {
            try {
                $db->query("TRUNCATE TABLE `{$tbl}`");
                $truncated[] = $tbl;
            } catch (Throwable $e) {
                error_log('Truncate Grip data failed for ' . $tbl . ': ' . $e->getMessage());
                $failed[] = $tbl;
            }
        }

        // Grip-projected rows in the shared shadow_saas table (scoped by source).
        $saasRowsRemoved = 0;
        try {
            $saasRowsRemoved = $db->delete('shadow_saas', "source = 'grip'", []);
        } catch (Throwable $e) {
            error_log('Truncate Grip data: shadow_saas delete failed: ' . $e->getMessage());
            $failed[] = 'shadow_saas';
        }

        // Curated Grip telemetry stamped on vendor records (the "SaaS Data" tab).
        $vendorsCleared = 0;
        try {
            $vendorsCleared = $db->update(
                'vendor_onboarding_requests',
                ['grip_app_data' => null],
                "grip_app_data IS NOT NULL AND grip_app_data <> ''",
                []
            );
        } catch (Throwable $e) {
            error_log('Truncate Grip data: vendor grip_app_data clear failed: ' . $e->getMessage());
            $failed[] = 'vendor_onboarding_requests.grip_app_data';
        }

        $auth->audit($user['id'], 'shadow_saas_truncate_grip_all', 'shadow_saas_grip_*', null, [
            'mirror_tables'    => $truncated,
            'shadow_saas_rows' => $saasRowsRemoved,
            'vendors_cleared'  => $vendorsCleared,
            'failed'           => $failed,
        ]);

        if (empty($failed)) {
            $success = t('admin_shadow-saas-grip.grip_all_cleared_p1') . count($truncated) . t('admin_shadow-saas-grip.grip_all_cleared_p2')
                . number_format($saasRowsRemoved) . t('admin_shadow-saas-grip.grip_all_cleared_p3')
                . number_format($vendorsCleared) . t('admin_shadow-saas-grip.grip_all_cleared_p4');
        } else {
            $error = t('admin_shadow-saas-grip.grip_partial_cleared_prefix') . e(implode(', ', $failed)) . t('admin_shadow-saas-grip.grip_partial_cleared_suffix');
        }
    }
}

// ============================================================================
// POST: save HERO settings (mutually exclusive with Grip)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_hero'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_shadow-saas-grip.invalid_request');
    } else {
        try {
            $db->beginTransaction();
            $encryption = new Encryption();
            $rawBase = trim($_POST['hero_base_url'] ?? '');
            if ($rawBase === '') $rawBase = 'https://api.herosecurity.ai/stable';
            $rawBase = rtrim($rawBase, '/');
            if (!preg_match('#^https?://[^\s]+$#i', $rawBase)) {
                throw new Exception(t('admin_shadow-saas-grip.server_url_invalid'));
            }
            if (!isConfigUrlHostSafe($rawBase)) {
                throw new Exception(t('admin_shadow-saas-grip.server_url_host_not_allowed'));
            }
            $heroEnabled = isset($_POST['hero_enabled']) ? '1' : '0';
            $settings = [
                'hero_enabled'   => $heroEnabled,
                'hero_base_url'  => $rawBase,
                'hero_client_id' => trim($_POST['hero_client_id'] ?? ''),
            ];
            $newSecret = trim($_POST['hero_client_secret'] ?? '');
            if ($newSecret !== '') {
                $settings['hero_client_secret'] = $encryption->encrypt($newSecret);
            }
            // Sync pacing (clamped to safe bounds; HERO rate-limits ~60 req/min).
            $settings['hero_throttle_ms']   = (string)max(0, min(10000, (int)($_POST['hero_throttle_ms'] ?? 1100)));
            $settings['hero_users_timeout'] = (string)max(5, min(120, (int)($_POST['hero_users_timeout'] ?? 15)));
            // Mutual exclusion: enabling Hero disables Grip.
            if ($heroEnabled === '1') {
                $settings['grip_enabled'] = '0';
            }
            foreach ($settings as $key => $value) {
                if ($value === null) { $value = ''; }
                $isEncrypted = ($key === 'hero_client_secret') ? 1 : 0;
                $existing = $db->fetchOne('SELECT id FROM app_config WHERE config_key = :k', [':k' => $key]);
                if ($existing) {
                    $db->update('app_config', ['config_value' => $value, 'is_encrypted' => $isEncrypted], 'config_key = :k', [':k' => $key]);
                } else {
                    $db->insert('app_config', ['config_key' => $key, 'config_value' => $value, 'is_encrypted' => $isEncrypted]);
                }
            }
            $db->commit();
            $auth->audit($user['id'], 'config_update_hero', 'app_config', null, ['new' => [
                'hero_enabled'       => $heroEnabled,
                'hero_base_url'      => $rawBase,
                'hero_client_id'     => $settings['hero_client_id'],
                'hero_client_secret' => isset($settings['hero_client_secret']) ? '[encrypted]' : '(unchanged)',
            ]]);
            $success = t('admin_shadow-saas-grip.hero_config_updated') . ($heroEnabled === '1' ? t('admin_shadow-saas-grip.hero_disabled_grip') : '');
        } catch (Throwable $e) {
            try { $db->rollback(); } catch (Throwable $e2) {}
            error_log('Error updating HERO config: ' . $e->getMessage());
            $error = t('admin_shadow-saas-grip.hero_config_update_failed_prefix') . $e->getMessage();
        }
    }
}

// ============================================================================
// POST: test HERO connection
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_hero_connection'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_shadow-saas-grip.invalid_request');
    } else {
        try {
            $svc = new HeroService();
            $res = $svc->testConnection();
            if (!empty($res['success'])) { $success = $res['message']; }
            else { $error = t('admin_shadow-saas-grip.hero_test_failed_prefix') . ($res['message'] ?? t('admin_shadow-saas-grip.unknown_error')); }
        } catch (Throwable $e) {
            $error = t('admin_shadow-saas-grip.hero_test_failed_prefix') . $e->getMessage();
        }
    }
}

