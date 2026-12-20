<?php
// includes/admin/srs.php: Tab check and POST handlers: purge pending scores, custom scoring, UpGuard settings, its
// connection test and the tier rescoring schedule. Included in place; runs in the page's scope.
// ============================================================================
// Determine active SRS tab
// ============================================================================
$srsTab = $_GET['srs_tab'] ?? 'upguard';
if (!in_array($srsTab, ['upguard', 'bitsight', 'securityscorecard', 'blackkite', 'shodan', 'custom'], true)) {
    $srsTab = 'upguard';
}

// Auto-detect tab from POST action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_shodan']) || isset($_POST['update_shodan_signals']) || isset($_POST['reset_shodan_signals']) || isset($_POST['update_shodan_weights']) || isset($_POST['reset_shodan_weights']) || isset($_POST['test_shodan_connection']) || isset($_POST['remove_waiver']) || isset($_POST['remove_all_waivers'])) {
        $srsTab = 'shodan';
    }
    if (isset($_POST['update_custom_scoring'])) {
        $srsTab = 'custom';
    }
}

// ============================================================================
// POST Handler: Purge Pending Scores
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['purge_pending_scores'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_srs.err_invalid_request');
    } else {
        try {
            $pendingCount = $db->fetchOne(
                "SELECT COUNT(*) AS cnt FROM vendor_onboarding_requests
                 WHERE rescore_status IS NOT NULL AND rescore_status != ''"
            );
            $purged = (int)($pendingCount['cnt'] ?? 0);

            // Also count shadow_saas pending rescores
            $shadowPendingCount = 0;
            try {
                $shadowRow = $db->fetchOne(
                    "SELECT COUNT(*) AS cnt FROM shadow_saas
                     WHERE rescore_status IS NOT NULL AND rescore_status != ''"
                );
                $shadowPendingCount = (int)($shadowRow['cnt'] ?? 0);
            } catch (Exception $e) {}
            $totalPurged = $purged + $shadowPendingCount;

            if ($totalPurged > 0) {
                $db->query(
                    "UPDATE vendor_onboarding_requests
                     SET rescore_status = NULL, rescore_started_at = NULL, rescore_result = 'Purged by admin'
                     WHERE rescore_status IS NOT NULL AND rescore_status != ''"
                );
                try {
                    $db->query(
                        "UPDATE shadow_saas
                         SET rescore_status = NULL, rescore_started_at = NULL, rescore_result = 'Purged by admin'
                         WHERE rescore_status IS NOT NULL AND rescore_status != ''"
                    );
                } catch (Exception $e) {}
                $auth->audit($user['id'], 'purge_pending_scores', 'vendor_onboarding_requests', null, [
                    'purged_count' => $totalPurged, 'vendor_purged' => $purged, 'shadow_saas_purged' => $shadowPendingCount
                ]);
                $success = t('admin_srs.purged_prefix') . $totalPurged . t('admin_srs.purged_suffix');
            } else {
                $success = t('admin_srs.no_pending_rescores');
            }
        } catch (Exception $e) {
            error_log('Error purging pending scores: ' . $e->getMessage());
            $error = t('admin_srs.err_purge_failed');
        }
    }
}

// ============================================================================
// POST Handler: update_custom_scoring
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_custom_scoring'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_srs.err_invalid_request');
    } else {
        try {
            $customEnabled = isset($_POST['custom_scoring_enabled']) ? '1' : '0';
            $existing = $db->fetchOne(
                'SELECT id FROM app_config WHERE config_key = :key',
                [':key' => 'custom_scoring_enabled']
            );
            if ($existing) {
                $db->update('app_config', ['config_value' => $customEnabled], 'config_key = :key', [':key' => 'custom_scoring_enabled']);
            } else {
                $db->insert('app_config', ['config_key' => 'custom_scoring_enabled', 'config_value' => $customEnabled, 'is_encrypted' => 0]);
            }
            $auth->audit($user['id'], 'config_update_custom_scoring', 'app_config', null, [
                'new' => ['custom_scoring_enabled' => $customEnabled]
            ]);
            $success = t('admin_srs.custom_scoring_updated');
        } catch (Exception $e) {
            error_log('Error updating custom scoring config: ' . $e->getMessage());
            $error = t('admin_srs.err_custom_scoring_failed');
        }
    }
}

// ============================================================================
// POST Handlers: update_srs, test_srs_connection, update_tier_schedule
// Only fire for UpGuard-specific actions (prevents CSRF conflicts with Shodan)
// ============================================================================
$_upguardPostAction = isset($_POST['update_srs']) || isset($_POST['test_srs_connection']) || isset($_POST['update_tier_schedule']);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_upguardPostAction) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_srs.err_invalid_request');
    } elseif (isset($_POST['update_srs'])) {
        try {
            $db->beginTransaction();
            $encryption = new Encryption();

            $srsSettings = [
                'upguard_enabled' => isset($_POST['upguard_enabled']) ? '1' : '0',
                'upguard_display_name' => trim($_POST['upguard_display_name'] ?? '') ?: 'UpGuard',
                'upguard_scoring_method' => in_array($_POST['upguard_scoring_method'] ?? 'range', ['range', 'percentage']) ? $_POST['upguard_scoring_method'] : 'range',
                'upguard_display_mode' => in_array($_POST['upguard_display_mode'] ?? 'raw', ['raw', 'percentage']) ? $_POST['upguard_display_mode'] : 'raw',
                'upguard_max_score' => max(1, intval($_POST['upguard_max_score'] ?? 950)),
                'upguard_grade_a_min' => max(0, intval($_POST['upguard_grade_a_min'] ?? 850)),
                'upguard_grade_b_min' => max(0, intval($_POST['upguard_grade_b_min'] ?? 700)),
                'upguard_grade_c_min' => max(0, intval($_POST['upguard_grade_c_min'] ?? 500)),
                'upguard_grade_d_min' => max(0, intval($_POST['upguard_grade_d_min'] ?? 300)),
                'upguard_vendor_domains' => isset($_POST['upguard_vendor_domains']) ? '1' : '0',
                'upguard_allow_unmonitor' => isset($_POST['upguard_allow_unmonitor']) ? '1' : '0',
                'upguard_org_domain' => strtolower(trim($_POST['upguard_org_domain'] ?? '')),
                'upguard_use_cron' => isset($_POST['upguard_use_cron']) ? '1' : '0'
            ];

            $apiKey = trim($_POST['upguard_api_key'] ?? '');
            if (!empty($apiKey)) {
                $srsSettings['upguard_api_key'] = $encryption->encrypt($apiKey);
            } else {
                $existingKey = $db->fetchOne(
                    'SELECT config_value FROM app_config WHERE config_key = :key',
                    [':key' => 'upguard_api_key']
                );
                if ($existingKey) {
                    $srsSettings['upguard_api_key'] = $existingKey['config_value'];
                }
            }

            foreach ($srsSettings as $key => $value) {
                $isEncrypted = ($key === 'upguard_api_key') ? 1 : 0;

                $existing = $db->fetchOne(
                    'SELECT id FROM app_config WHERE config_key = :key',
                    [':key' => $key]
                );

                if ($existing) {
                    $db->update(
                        'app_config',
                        [
                            'config_value' => $value,
                            'is_encrypted' => $isEncrypted
                        ],
                        'config_key = :key',
                        [':key' => $key]
                    );
                } else {
                    $db->insert('app_config', [
                        'config_key' => $key,
                        'config_value' => $value,
                        'is_encrypted' => $isEncrypted
                    ]);
                }
            }

            // GitHub PAT for OSINT code search — standalone key (no upguard_
            // prefix), always encrypted; a blank submission keeps the existing
            // token. Used by GitHubOSINTScanner, which needs an authenticated
            // token for GitHub's code-search API.
            $githubPat = trim($_POST['github_pat'] ?? '');
            if ($githubPat !== '') {
                $patEnc = $encryption->encrypt($githubPat);
                $patRow = $db->fetchOne('SELECT id FROM app_config WHERE config_key = :key', [':key' => 'github_pat']);
                if ($patRow) {
                    $db->update('app_config', ['config_value' => $patEnc, 'is_encrypted' => 1], 'config_key = :key', [':key' => 'github_pat']);
                } else {
                    $db->insert('app_config', ['config_key' => 'github_pat', 'config_value' => $patEnc, 'is_encrypted' => 1]);
                }
            }

            $db->commit();
            $auditSrs = $srsSettings;
            unset($auditSrs['upguard_api_key']);
            $auth->audit($user['id'], 'config_update_srs', 'app_config', null, [
                'new' => $auditSrs
            ]);
            $success = t('admin_srs.srs_config_updated');
        } catch (Exception $e) {
            $db->rollback();
            error_log('Error updating SRS config: ' . $e->getMessage());
            $error = t('admin_srs.err_srs_config_failed');
        }
    } elseif (isset($_POST['test_srs_connection'])) {
        try {
            // This button sits on the UpGuard tab, so it tests UpGuard whichever rating source is active.
            require_once __DIR__ . '/../../classes/UpGuardClient.php';
            $result = (new UpGuardClient())->testConnection();
            if ($result['success']) {
                $success = t('admin_srs.conn_test_prefix') . $result['message'];
            } else {
                $error = t('admin_srs.conn_test_failed_prefix') . $result['message'];
            }
        } catch (Exception $e) {
            error_log('SRS Connection Test Error: ' . $e->getMessage());
            $error = t('admin_srs.err_conn_test');
        }
    } elseif (isset($_POST['update_tier_schedule'])) {
        try {
            $db->beginTransaction();

            $tierSettings = [
                'upguard_tier1_days' => max(1, intval($_POST['upguard_tier1_days'] ?? 30)),
                'upguard_tier2_days' => max(1, intval($_POST['upguard_tier2_days'] ?? 90)),
                'upguard_tier3_days' => max(1, intval($_POST['upguard_tier3_days'] ?? 365)),
                'upguard_trending_days' => max(1, intval($_POST['upguard_trending_days'] ?? 90))
            ];

            foreach ($tierSettings as $key => $value) {
                $existing = $db->fetchOne(
                    'SELECT id FROM app_config WHERE config_key = :key',
                    [':key' => $key]
                );

                if ($existing) {
                    $db->update(
                        'app_config',
                        ['config_value' => $value],
                        'config_key = :key',
                        [':key' => $key]
                    );
                } else {
                    $db->insert('app_config', [
                        'config_key' => $key,
                        'config_value' => $value,
                        'is_encrypted' => 0
                    ]);
                }
            }

            $db->commit();
            $auth->audit($user['id'], 'config_update_tier_schedule', 'app_config', null, [
                'new' => $tierSettings
            ]);
            $success = t('admin_srs.tier_schedule_updated');
        } catch (Exception $e) {
            $db->rollback();
            error_log('Error updating tier schedule: ' . $e->getMessage());
            $error = t('admin_srs.err_tier_schedule_failed');
        }
    }
}

require __DIR__ . '/actions-providers.php';
