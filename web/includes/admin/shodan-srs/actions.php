<?php
// includes/admin/shodan-srs.php: POST handlers: Shodan settings, weights, signals, waivers and the connection test.
// Included in place; runs in the page's scope.
// ============================================================================
// POST Handlers: update_shodan, test_shodan_connection
// ============================================================================
$_shodanPostAction = isset($_POST['update_shodan']) || isset($_POST['update_shodan_signals']) || isset($_POST['reset_shodan_signals']) || isset($_POST['update_shodan_weights']) || isset($_POST['reset_shodan_weights']) || isset($_POST['test_shodan_connection']) || isset($_POST['remove_waiver']) || isset($_POST['remove_all_waivers']);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_shodanPostAction) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_shodan-srs.error_invalid_request');
    } elseif (isset($_POST['update_shodan'])) {
        try {
            $db->beginTransaction();
            $encryption = new Encryption();

            $shodanSettings = [
                'shodan_enabled' => isset($_POST['shodan_enabled']) ? '1' : '0',
                'shodan_display_name' => trim($_POST['shodan_display_name'] ?? '') ?: 'Shodan',
                'shodan_scoring_method' => in_array($_POST['shodan_scoring_method'] ?? 'range', ['range', 'percentage']) ? $_POST['shodan_scoring_method'] : 'range',
                'shodan_max_score' => max(1, intval($_POST['shodan_max_score'] ?? 100)),
                'shodan_grade_a_min' => max(0, intval($_POST['shodan_grade_a_min'] ?? 90)),
                'shodan_grade_b_min' => max(0, intval($_POST['shodan_grade_b_min'] ?? 75)),
                'shodan_grade_c_min' => max(0, intval($_POST['shodan_grade_c_min'] ?? 60)),
                'shodan_grade_d_min' => max(0, intval($_POST['shodan_grade_d_min'] ?? 40)),
                'shodan_max_subdomains' => max(1, min(1000, intval($_POST['shodan_max_subdomains'] ?? 20))),
                'shodan_randomize_subdomains' => isset($_POST['shodan_randomize_subdomains']) ? '1' : '0',
                'shodan_excluded_domains' => trim($_POST['shodan_excluded_domains'] ?? ''),
                'shodan_use_cron' => isset($_POST['shodan_use_cron']) ? '1' : '0',
                'shodan_on_demand_scan' => isset($_POST['shodan_on_demand_scan']) ? '1' : '0',
                'shodan_verify_open_ports' => isset($_POST['shodan_verify_open_ports']) ? '1' : '0',
                'shodan_verify_attribution' => isset($_POST['shodan_verify_attribution']) ? '1' : '0',
                'shodan_min_cve_year' => max(0, intval($_POST['shodan_min_cve_year'] ?? 0)),
                'shodan_banner_max_age' => max(0, intval($_POST['shodan_banner_max_age'] ?? 7)),
                'shodan_rescan_cooldown_hours' => max(0, intval($_POST['shodan_rescan_cooldown_hours'] ?? 24))
            ];

            $apiKey = trim($_POST['shodan_api_key'] ?? '');
            if (!empty($apiKey)) {
                $shodanSettings['shodan_api_key'] = $encryption->encrypt($apiKey);
            } else {
                $existingKey = $db->fetchOne(
                    'SELECT config_value FROM app_config WHERE config_key = :key',
                    [':key' => 'shodan_api_key']
                );
                if ($existingKey) {
                    $shodanSettings['shodan_api_key'] = $existingKey['config_value'];
                }
            }

            foreach ($shodanSettings as $key => $value) {
                $isEncrypted = ($key === 'shodan_api_key') ? 1 : 0;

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

            $db->commit();
            $auditShodan = $shodanSettings;
            unset($auditShodan['shodan_api_key']);
            $auth->audit($user['id'], 'config_update_shodan', 'app_config', null, [
                'new' => $auditShodan
            ]);
            $success = t('admin_shodan-srs.success_config_updated');
        } catch (Exception $e) {
            $db->rollback();
            error_log('Error updating Shodan config: ' . $e->getMessage());
            $error = t('admin_shodan-srs.error_config_update_failed');
        }
    } elseif (isset($_POST['update_shodan_signals'])) {
        try {
            require_once __DIR__ . '/../../classes/ShodanClient.php';
            $defaults = ShodanClient::DEFAULT_SIGNAL_POINTS;
            $customPoints = [];

            foreach ($defaults as $category => $signals) {
                foreach ($signals as $signal => $defaultVal) {
                    $fieldName = 'sp_' . $category . '_' . $signal;
                    if (isset($_POST[$fieldName]) && $_POST[$fieldName] !== '') {
                        $val = intval($_POST[$fieldName]);
                        if ($val !== $defaultVal) {
                            $customPoints[$category][$signal] = $val;
                        }
                    }
                }
            }

            $jsonValue = !empty($customPoints) ? json_encode($customPoints) : '';

            $existing = $db->fetchOne(
                'SELECT id FROM app_config WHERE config_key = :key',
                [':key' => 'shodan_signal_points']
            );

            if ($existing) {
                $db->update(
                    'app_config',
                    ['config_value' => $jsonValue, 'is_encrypted' => 0],
                    'config_key = :key',
                    [':key' => 'shodan_signal_points']
                );
            } else {
                $db->insert('app_config', [
                    'config_key' => 'shodan_signal_points',
                    'config_value' => $jsonValue,
                    'is_encrypted' => 0
                ]);
            }

            $success = t('admin_shodan-srs.success_signals_updated');
        } catch (Exception $e) {
            error_log('Error updating Shodan signal points: ' . $e->getMessage());
            $error = t('admin_shodan-srs.error_signals_update_failed');
        }
    } elseif (isset($_POST['reset_shodan_signals'])) {
        try {
            $existing = $db->fetchOne(
                'SELECT id FROM app_config WHERE config_key = :key',
                [':key' => 'shodan_signal_points']
            );

            if ($existing) {
                $db->update(
                    'app_config',
                    ['config_value' => '', 'is_encrypted' => 0],
                    'config_key = :key',
                    [':key' => 'shodan_signal_points']
                );
            }

            $success = t('admin_shodan-srs.success_signals_reset');
        } catch (Exception $e) {
            error_log('Error resetting Shodan signal points: ' . $e->getMessage());
            $error = t('admin_shodan-srs.error_signals_reset_failed');
        }
    } elseif (isset($_POST['update_shodan_weights'])) {
        try {
            require_once __DIR__ . '/../../classes/ShodanClient.php';
            $defaults = ShodanClient::DEFAULT_CATEGORY_WEIGHTS;
            $customWeights = [];

            $totalWeight = 0;
            foreach ($defaults as $category => $defaultWeight) {
                $fieldName = 'cw_' . $category;
                $val = isset($_POST[$fieldName]) && $_POST[$fieldName] !== '' ? intval($_POST[$fieldName]) : $defaultWeight;
                $val = max(0, min(100, $val));
                $totalWeight += $val;
                if ($val !== $defaultWeight) {
                    $customWeights[$category] = $val;
                }
            }

            if ($totalWeight === 0) {
                $error = t('admin_shodan-srs.error_weights_all_zero');
            } else {
                $jsonValue = !empty($customWeights) ? json_encode($customWeights) : '';

                $existing = $db->fetchOne(
                    'SELECT id FROM app_config WHERE config_key = :key',
                    [':key' => 'shodan_category_weights']
                );

                if ($existing) {
                    $db->update(
                        'app_config',
                        ['config_value' => $jsonValue, 'is_encrypted' => 0],
                        'config_key = :key',
                        [':key' => 'shodan_category_weights']
                    );
                } else {
                    $db->insert('app_config', [
                        'config_key' => 'shodan_category_weights',
                        'config_value' => $jsonValue,
                        'is_encrypted' => 0
                    ]);
                }

                $success = t('admin_shodan-srs.success_weights_updated_prefix') . $totalWeight . t('admin_shodan-srs.success_weights_updated_suffix');
            }
        } catch (Exception $e) {
            error_log('Error updating Shodan category weights: ' . $e->getMessage());
            $error = t('admin_shodan-srs.error_weights_update_failed');
        }
    } elseif (isset($_POST['reset_shodan_weights'])) {
        try {
            $existing = $db->fetchOne(
                'SELECT id FROM app_config WHERE config_key = :key',
                [':key' => 'shodan_category_weights']
            );

            if ($existing) {
                $db->update(
                    'app_config',
                    ['config_value' => '', 'is_encrypted' => 0],
                    'config_key = :key',
                    [':key' => 'shodan_category_weights']
                );
            }

            $success = t('admin_shodan-srs.success_weights_reset');
        } catch (Exception $e) {
            error_log('Error resetting Shodan category weights: ' . $e->getMessage());
            $error = t('admin_shodan-srs.error_weights_reset_failed');
        }
    } elseif (isset($_POST['test_shodan_connection'])) {
        try {
            require_once __DIR__ . '/../../classes/ShodanService.php';
            $shodanService = new ShodanService();
            $result = $shodanService->testConnection();
            if ($result['success']) {
                $success = t('admin_shodan-srs.connection_test_prefix') . $result['message'];
            } else {
                $error = t('admin_shodan-srs.connection_test_failed_prefix') . $result['message'];
            }
        } catch (Exception $e) {
            error_log('Shodan Connection Test Error: ' . $e->getMessage());
            $error = t('admin_shodan-srs.connection_test_error');
        }
    } elseif (isset($_POST['remove_waiver'])) {
        $waiverId = intval($_POST['waiver_id'] ?? 0);
        if ($waiverId > 0) {
            try {
                require_once __DIR__ . '/../../classes/ShodanService.php';
                $shodanService = new ShodanService();
                if ($shodanService->removeWaiver($waiverId)) {
                    $success = t('admin_shodan-srs.success_waiver_removed');
                } else {
                    $error = t('admin_shodan-srs.error_waiver_remove_failed');
                }
            } catch (Exception $e) {
                error_log('Error removing waiver: ' . $e->getMessage());
                $error = t('admin_shodan-srs.error_waiver_remove');
            }
        }
    } elseif (isset($_POST['remove_all_waivers'])) {
        $vendorId = intval($_POST['vendor_id'] ?? 0);
        if ($vendorId > 0) {
            try {
                require_once __DIR__ . '/../../classes/ShodanService.php';
                $shodanService = new ShodanService();
                $removed = $shodanService->removeAllWaiversForVendor($vendorId);
                if ($removed !== false) {
                    $success = t('admin_shodan-srs.success_waivers_removed_prefix') . ' ' . $removed . ' ' . ($removed !== 1 ? t('admin_shodan-srs.word_waivers') : t('admin_shodan-srs.word_waiver')) . ' ' . t('admin_shodan-srs.success_waivers_removed_suffix');
                } else {
                    $error = t('admin_shodan-srs.error_waivers_remove_failed');
                }
            } catch (Exception $e) {
                error_log('Error removing all waivers: ' . $e->getMessage());
                $error = t('admin_shodan-srs.error_waivers_remove');
            }
        }
    }
}
