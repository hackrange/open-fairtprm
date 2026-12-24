<?php
// includes/admin/lockdown.php: POST handlers: learning, log ingest, whitelist generation, enforcement, exceptions,
// rules, scanner blocking, import and export, IP whitelist, rate limits, block log. Included in place; runs in the
// page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $wafAction = $_POST['waf_action'] ?? '';
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_lockdown.msg_invalid_request');
    } elseif (!$modSecAvailable) {
        $error = t('admin_lockdown.msg_modsec_unavailable_op');
    } elseif ($wafAction === 'start_learning') {
        if ($lockdown->setMode('learning')) {
            $success = t('admin_lockdown.msg_learning_activated');
            $auth->audit($user['id'], 'waf_mode_change', 'app_config', null, [
                'new' => ['mode' => 'learning'],
            ]);
        } else {
            $error = t('admin_lockdown.msg_learning_activate_failed');
        }
    } elseif ($wafAction === 'stop_learning') {
        if ($lockdown->setMode('disabled')) {
            $success = t('admin_lockdown.msg_learning_stopped');
            $auth->audit($user['id'], 'waf_mode_change', 'app_config', null, [
                'new' => ['mode' => 'disabled'],
            ]);
        } else {
            $error = t('admin_lockdown.msg_learning_stop_failed');
        }
    } elseif ($wafAction === 'ingest_logs') {
        $count = $lockdown->ingestAuditLog();
        $success = t('admin_lockdown.msg_ingested', $count);
        $auth->audit($user['id'], 'waf_ingest_logs', 'waf_learned_patterns', null, [
            'new' => ['patterns_ingested' => $count],
        ]);
    } elseif ($wafAction === 'generate_whitelist') {
        $count = $lockdown->generateWhitelistRules();
        $success = t('admin_lockdown.msg_generated_whitelist', $count);
        $auth->audit($user['id'], 'waf_generate_whitelist', 'waf_whitelist_rules', null, [
            'new' => ['rules_generated' => $count],
        ]);
    } elseif ($wafAction === 'enable_enforcement') {
        if ($lockdown->setMode('enforcing')) {
            $success = t('admin_lockdown.msg_enforcement_enabled');
            $auth->audit($user['id'], 'waf_mode_change', 'app_config', null, [
                'new' => ['mode' => 'enforcing'],
            ]);
        } else {
            $error = t('admin_lockdown.msg_enforcement_failed');
        }
    } elseif ($wafAction === 'disable_waf') {
        if ($lockdown->setMode('disabled')) {
            $success = t('admin_lockdown.msg_waf_disabled');
            $auth->audit($user['id'], 'waf_mode_change', 'app_config', null, [
                'new' => ['mode' => 'disabled'],
            ]);
        } else {
            $error = t('admin_lockdown.msg_waf_disable_failed');
        }
    } elseif ($wafAction === 'add_exception') {
        $exUri = trim($_POST['exception_uri'] ?? '');
        $exMethod = strtoupper(trim($_POST['exception_method'] ?? 'GET'));
        if (empty($exUri)) {
            $error = t('admin_lockdown.msg_uri_required');
        } else {
            if ($lockdown->addException($exUri, $exMethod)) {
                $success = t('admin_lockdown.msg_exception_added', $exMethod, $exUri);
                $auth->audit($user['id'], 'waf_add_exception', 'waf_whitelist_rules', null, [
                    'new' => ['uri' => $exUri, 'method' => $exMethod],
                ]);
            } else {
                $error = t('admin_lockdown.msg_exception_add_failed');
            }
        }
    } elseif ($wafAction === 'remove_rule') {
        $ruleId = (int)($_POST['rule_id'] ?? 0);
        if ($ruleId > 0 && $lockdown->removeRule($ruleId)) {
            $success = t('admin_lockdown.msg_rule_removed', $ruleId);
            $auth->audit($user['id'], 'waf_remove_rule', 'waf_whitelist_rules', null, [
                'new' => ['rule_id' => $ruleId],
            ]);
        } else {
            $error = t('admin_lockdown.msg_rule_remove_failed');
        }
    } elseif ($wafAction === 'clear_patterns') {
        if ($lockdown->clearLearnedPatterns()) {
            $success = t('admin_lockdown.msg_patterns_cleared');
            $auth->audit($user['id'], 'waf_clear_patterns', 'waf_learned_patterns', null, []);
        } else {
            $error = t('admin_lockdown.msg_patterns_clear_failed');
        }
    } elseif ($wafAction === 'export_rules') {
        $export = $lockdown->exportRules();
        $json = json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $filename = 'waf-rules-' . date('Y-m-d-His') . '.json';
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($json));
        echo $json;
        exit;
    } elseif ($wafAction === 'toggle_scanner_blocking') {
        // The button says which state it asks for, so a second click or a stale page never flips it back.
        $newState = ($_POST['scanner_state'] ?? '') === 'on';
        if ($lockdown->setScannerBlocking($newState)) {
            $success = $newState
                ? t('admin_lockdown.msg_scanner_enabled')
                : t('admin_lockdown.msg_scanner_disabled');
            $auth->audit($user['id'], 'waf_scanner_blocking', 'app_config', null, [
                'new' => ['scanner_blocking' => $newState ? 'enabled' : 'disabled'],
            ]);
        } else {
            $error = t('admin_lockdown.msg_scanner_toggle_failed');
        }
    } elseif ($wafAction === 'import_rules') {
        if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
            $error = t('admin_lockdown.msg_no_file_uploaded');
        } else {
            $raw = file_get_contents($_FILES['import_file']['tmp_name']);
            $data = json_decode($raw, true);
            if (!is_array($data) || !isset($data['rules'])) {
                $error = t('admin_lockdown.msg_invalid_import');
            } else {
                [$rulesImported, $patternsImported] = $lockdown->importRules($data);
                $success = t('admin_lockdown.msg_imported', $rulesImported, $patternsImported);
                $auth->audit($user['id'], 'waf_import_rules', 'waf_whitelist_rules', null, [
                    'new' => ['rules' => $rulesImported, 'patterns' => $patternsImported],
                ]);
            }
        }

    } elseif ($wafAction === 'add_whitelisted_ip') {
        $ip = trim($_POST['whitelist_ip'] ?? '');
        $label = trim($_POST['whitelist_label'] ?? '');
        if ($ip === '') {
            $error = t('admin_lockdown.msg_ip_required');
        } elseif ($lockdown->addWhitelistedIP($ip, $label)) {
            $success = t('admin_lockdown.msg_ip_added', $ip);
            $auth->audit($user['id'], 'waf_ip_whitelist_add', 'waf_ip_whitelist', null, [
                'new' => ['ip' => $ip, 'label' => $label],
            ]);
        } else {
            $error = t('admin_lockdown.msg_ip_add_failed');
        }

    } elseif ($wafAction === 'remove_whitelisted_ip') {
        $ipId = (int)($_POST['whitelist_ip_id'] ?? 0);
        if ($ipId > 0 && $lockdown->removeWhitelistedIP($ipId)) {
            $success = t('admin_lockdown.msg_ip_removed');
            $auth->audit($user['id'], 'waf_ip_whitelist_remove', 'waf_ip_whitelist', null, [
                'new' => ['id' => $ipId],
            ]);
        } else {
            $error = t('admin_lockdown.msg_ip_remove_failed');
        }

    } elseif ($wafAction === 'update_rate_limit') {
        $rlEnabled = isset($_POST['rl_enabled']);
        $rlRequests = (int)($_POST['rl_requests'] ?? 100);
        $rlPeriod = (int)($_POST['rl_period'] ?? 60);
        $rlBlock = (int)($_POST['rl_block'] ?? 300);
        if ($lockdown->updateRateLimitSettings($rlEnabled, $rlRequests, $rlPeriod, $rlBlock)) {
            $success = $rlEnabled
                ? t('admin_lockdown.msg_rate_limit_enabled', $rlRequests, $rlPeriod, $rlBlock)
                : t('admin_lockdown.msg_rate_limit_disabled');
            $auth->audit($user['id'], 'waf_rate_limit', 'app_config', null, [
                'new' => ['enabled' => $rlEnabled, 'requests' => $rlRequests, 'period' => $rlPeriod, 'block' => $rlBlock],
            ]);
        } else {
            $error = t('admin_lockdown.msg_rate_limit_failed');
        }

    } elseif ($wafAction === 'clear_block_log') {
        try {
            $db->query("DELETE FROM waf_block_events");
            // Keep the ingest offset so cleared entries aren't re-ingested from the error log
            $logFile = '/var/log/apache2/error.log';
            if (is_readable($logFile)) {
                file_put_contents('/tmp/.waf_block_ingest_offset', (string)filesize($logFile));
            }
            $success = t('admin_lockdown.msg_block_log_cleared');
            $auth->audit($user['id'], 'waf_clear_block_log', 'waf_block_events', null, []);
        } catch (Exception $e) {
            $error = t('admin_lockdown.msg_block_log_clear_failed');
        }

    } elseif ($wafAction === 'export_block_log') {
        $lockdown->ingestBlockLog();
        try {
            $rows = $db->fetchAll(
                "SELECT blocked_at, client_ip, uri, method, rule_id, rule_message, request_headers, user_agent, resolved
                 FROM waf_block_events ORDER BY blocked_at DESC"
            );
        } catch (Exception $e) {
            $rows = [];
        }
        $filename = 'waf-block-log-' . date('Y-m-d-His') . '.csv';
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        csvPutRow($out, ['Blocked At', 'Client IP', 'URI', 'Method', 'Rule ID', 'Rule Message', 'Tag', 'Match Detail', 'Hostname', 'Rule File', 'User Agent', 'Resolved']);
        foreach ($rows as $row) {
            $details = json_decode($row['request_headers'] ?? '{}', true) ?: [];
            csvPutRow($out, [
                $row['blocked_at'],
                $row['client_ip'],
                $row['uri'],
                $row['method'],
                $row['rule_id'],
                $row['rule_message'],
                $details['tag'] ?? '',
                $details['match_detail'] ?? '',
                $details['hostname'] ?? '',
                $details['file'] ?? '',
                $row['user_agent'] ?? '',
                $row['resolved'] ? 'Yes' : 'No',
            ]);
        }
        fclose($out);
        exit;
    }
}

