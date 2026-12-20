<?php
// includes/admin/risk-scoring.php: POST handlers (CSRF checked): save or reset the maturity model and the risk scoring
// settings. Included in place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_maturity_config'])) {
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request token.';
    } else {
        try {
            $db->beginTransaction();
            foreach (MATURITY_CONFIG_KEYS as $k) {
                $db->query("DELETE FROM app_config WHERE config_key = :k", [':k' => $k]);
            }
            $db->commit();
            getAppConfig('', null, true);
            header('Location: admin.php?section=risk-scoring&maturity_reset=1');
            exit;
        } catch (Exception $e) {
            $db->rollback();
            error_log('Maturity config reset failed: ' . $e->getMessage());
            $error = 'Reset failed. Please try again.';
        }
    }
}

// ============================================================================
// POST Handler: save_maturity_config
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_maturity_config'])) {
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request token.';
    } else {
        $rawML = function(string $key): string {
            return strip_tags(mb_substr(trim($_POST[$key] ?? ''), 0, 60));
        };

        // Level count: only 4 or 5 accepted.
        $mCount = intval($_POST['maturity_level_count'] ?? 4);
        if (!in_array($mCount, [4, 5], true)) { $mCount = 4; }

        $mConfigs = [
            'maturity_model_enabled' => isset($_POST['maturity_model_enabled']) ? '1' : '0',
            'maturity_level_count'   => (string)$mCount,
            'maturity_label_1'       => $rawML('maturity_label_1') ?: 'Initial',
            'maturity_label_2'       => $rawML('maturity_label_2') ?: 'Developing',
            'maturity_label_3'       => $rawML('maturity_label_3') ?: 'Defined',
            'maturity_label_4'       => $rawML('maturity_label_4') ?: 'Managed',
            'maturity_label_5'       => $rawML('maturity_label_5') ?: 'Optimizing',
        ];

        // Whitelist check (defense in depth).
        foreach (array_keys($mConfigs) as $k) {
            if (!in_array($k, MATURITY_CONFIG_KEYS, true)) {
                $error = 'Unexpected maturity config key.';
                break;
            }
        }

        // admin.php starts $error as '', so test for an empty value; isset() is always true there
        if (empty($error)) {
            try {
                $db->beginTransaction();
                foreach ($mConfigs as $key => $value) {
                    $existing = $db->fetchOne(
                        'SELECT id FROM app_config WHERE config_key = :key',
                        [':key' => $key]
                    );
                    if ($existing) {
                        $db->update('app_config', ['config_value' => $value], 'config_key = :key', [':key' => $key]);
                    } else {
                        $db->insert('app_config', ['config_key' => $key, 'config_value' => $value, 'is_encrypted' => 0]);
                    }
                }
                $db->commit();
                $auth->audit($user['id'], 'config_update', 'maturity_model', null, ['new' => $mConfigs]);
                getAppConfig('', null, true);
                $success = 'Maturity model settings saved.';
            } catch (Exception $e) {
                $db->rollback();
                error_log('Maturity config save failed: ' . $e->getMessage());
                $error = 'Save failed. Please try again.';
            }
        }
    }
}

// ============================================================================
// POST Handler: reset_risk_config — delete all risk_* rows, revert to defaults
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_risk_config'])) {
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request token.';
    } else {
        try {
            $db->beginTransaction();
            foreach (RISK_CONFIG_KEYS as $k) {
                $db->query("DELETE FROM app_config WHERE config_key = :k", [':k' => $k]);
            }
            $db->commit();
            getAppConfig('', null, true); // bust getAppConfig per-key cache
            // Also bust getRiskConfig static cache via a fresh request redirect.
            header('Location: admin.php?section=risk-scoring&reset=1');
            exit;
        } catch (Exception $e) {
            $db->rollback();
            error_log('Risk config reset failed: ' . $e->getMessage());
            $error = 'Reset failed. Please try again.';
        }
    }
}

// ============================================================================
// POST Handler: save_risk_config
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_risk_config'])) {
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request token.';
    } else {
        // Sanitize and validate every field explicitly.
        $rawLabel = function(string $key): string {
            return strip_tags(mb_substr(trim($_POST[$key] ?? ''), 0, 60));
        };

        $tCrit = max(2, min(25, intval($_POST['risk_threshold_critical'] ?? 20)));
        $tHigh = max(2, min(24, intval($_POST['risk_threshold_high'] ?? 12)));
        $tMed  = max(1, min(23, intval($_POST['risk_threshold_medium'] ?? 6)));

        // Enforce ordering server-side — cannot trust JS validation alone.
        $tHigh = min($tHigh, $tCrit - 1);
        $tMed  = min($tMed,  $tHigh - 1);
        $tCrit = max($tCrit, 3);
        $tHigh = max($tHigh, 2);
        $tMed  = max($tMed,  1);

        $configs = [
            'risk_threshold_critical' => (string)$tCrit,
            'risk_threshold_high'     => (string)$tHigh,
            'risk_threshold_medium'   => (string)$tMed,

            'risk_label_critical' => $rawLabel('risk_label_critical') ?: 'Critical',
            'risk_label_high'     => $rawLabel('risk_label_high')     ?: 'High',
            'risk_label_medium'   => $rawLabel('risk_label_medium')   ?: 'Medium',
            'risk_label_low'      => $rawLabel('risk_label_low')      ?: 'Low',

            'risk_color_critical' => safeColor($_POST['risk_color_critical'] ?? '', '#991b1b'),
            'risk_color_high'     => safeColor($_POST['risk_color_high']     ?? '', '#dc3545'),
            'risk_color_medium'   => safeColor($_POST['risk_color_medium']   ?? '', '#f59e0b'),
            'risk_color_low'      => safeColor($_POST['risk_color_low']      ?? '', '#28a745'),

            'risk_likelihood_rare'           => $rawLabel('risk_likelihood_rare')           ?: 'Rare',
            'risk_likelihood_unlikely'       => $rawLabel('risk_likelihood_unlikely')       ?: 'Unlikely',
            'risk_likelihood_possible'       => $rawLabel('risk_likelihood_possible')       ?: 'Possible',
            'risk_likelihood_likely'         => $rawLabel('risk_likelihood_likely')         ?: 'Likely',
            'risk_likelihood_almost_certain' => $rawLabel('risk_likelihood_almost_certain') ?: 'Almost Certain',

            'risk_impact_insignificant' => $rawLabel('risk_impact_insignificant') ?: 'Insignificant',
            'risk_impact_minor'         => $rawLabel('risk_impact_minor')         ?: 'Minor',
            'risk_impact_moderate'      => $rawLabel('risk_impact_moderate')      ?: 'Moderate',
            'risk_impact_major'         => $rawLabel('risk_impact_major')         ?: 'Major',
            'risk_impact_catastrophic'  => $rawLabel('risk_impact_catastrophic')  ?: 'Catastrophic',

            'risk_category_strategic'    => $rawLabel('risk_category_strategic')    ?: 'Strategic',
            'risk_category_operational'  => $rawLabel('risk_category_operational')  ?: 'Operational',
            'risk_category_financial'    => $rawLabel('risk_category_financial')    ?: 'Financial',
            'risk_category_compliance'   => $rawLabel('risk_category_compliance')   ?: 'Compliance',
            'risk_category_reputational' => $rawLabel('risk_category_reputational') ?: 'Reputational',
            'risk_category_technology'   => $rawLabel('risk_category_technology')   ?: 'Technology',
            'risk_category_third_party'  => $rawLabel('risk_category_third_party')  ?: 'Third Party',
        ];

        // Confirm every key we are about to write is in the whitelist (defense in depth).
        foreach (array_keys($configs) as $k) {
            if (!in_array($k, RISK_CONFIG_KEYS, true)) {
                $error = 'Unexpected config key detected.';
                break;
            }
        }

        if (empty($error)) {
            try {
                $db->beginTransaction();
                foreach ($configs as $key => $value) {
                    $existing = $db->fetchOne(
                        'SELECT id FROM app_config WHERE config_key = :key',
                        [':key' => $key]
                    );
                    if ($existing) {
                        $db->update('app_config', ['config_value' => $value], 'config_key = :key', [':key' => $key]);
                    } else {
                        $db->insert('app_config', ['config_key' => $key, 'config_value' => $value, 'is_encrypted' => 0]);
                    }
                }
                $db->commit();
                $auth->audit($user['id'], 'config_update', 'risk_scoring', null, ['new' => $configs]);
                getAppConfig('', null, true); // bust per-key cache
                $success = 'Risk scoring settings saved.';
            } catch (Exception $e) {
                $db->rollback();
                error_log('Risk config save failed: ' . $e->getMessage());
                $error = 'Save failed. Please try again.';
            }
        }
    }
}
