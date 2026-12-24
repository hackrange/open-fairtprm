<?php
// grc-monitors.php: POST handlers (CSRF checked, not read-only): create, update, toggle and run monitors. Included in
// place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$readOnly) {
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $msg = t('grc_monitors.invalid_csrf');
        $msgType = 'danger';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'run_monitor') {
            $monitorId = (int)($_POST['monitor_id'] ?? 0);
            if ($monitorId > 0) {
                try {
                    $result = $cm->runMonitor($monitorId);
                    $msg = t('grc_monitors.run_done', $monitorResultLabel($result['result']));
                    if ($result['result'] === 'error' && !empty($result['summary'])) $msg .= ' ' . $result['summary'];
                    $msgType = $result['result'] === 'pass' ? 'success' : 'danger';
                } catch (Exception $ex) {
                    error_log('Monitor ' . $monitorId . ': ' . $ex->getMessage());
                    $msg = t('grc_monitors.run_failed');
                    $msgType = 'danger';
                }
            }
        } elseif ($action === 'create_monitor') {
            [$fields, $err] = $monitorFieldsFromPost();
            if ($err === null) {
                // monitor_ref is NOT NULL UNIQUE: without it strict mode rejects the insert.
                $db->insert('grc_continuous_monitors', $fields + [
                    'monitor_ref' => ContinuousMonitor::nextMonitorRef(),
                    'created_by' => (int)$user['id'],
                ]);
                $msg = t('grc_monitors.monitor_created');
                $msgType = 'success';
            } else {
                $msg = $err;
                $msgType = 'danger';
            }
        } elseif ($action === 'update_monitor') {
            $monitorId = (int)($_POST['monitor_id'] ?? 0);
            $stored = $monitorId > 0 ? $db->fetchOne('SELECT frequency, last_run_at FROM grc_continuous_monitors WHERE id = :id', [':id' => $monitorId]) : null;
            if ($stored) {
                [$fields, $err] = $monitorFieldsFromPost();
                if ($err === null) {
                    // A new frequency moves the next run: one interval after the last one
                    if ($fields['frequency'] !== $stored['frequency'] && $stored['last_run_at']) {
                        $fields['next_run_at'] = $cm->calculateNextRun($fields['frequency'], $stored['last_run_at']);
                    }
                    $db->update('grc_continuous_monitors', $fields, 'id = :id', [':id' => $monitorId]);
                    $msg = t('grc_monitors.monitor_updated');
                    $msgType = 'success';
                } else {
                    $msg = $err;
                    $msgType = 'danger';
                }
            }
        } elseif ($action === 'toggle_monitor') {
            $monitorId = (int)($_POST['monitor_id'] ?? 0);
            $enabled = (int)($_POST['is_enabled'] ?? 0);
            // Like update: a monitor id that does not exist changes nothing and reports nothing
            if ($monitorId > 0 && $db->fetchOne('SELECT id FROM grc_continuous_monitors WHERE id = :id', [':id' => $monitorId])) {
                $db->update('grc_continuous_monitors', ['is_enabled' => $enabled ? 0 : 1], 'id = :id', [':id' => $monitorId]);
                $msg = t($enabled ? 'grc_monitors.monitor_disabled' : 'grc_monitors.monitor_enabled');
                $msgType = 'success';
            }
        }
        $csrfToken = $security->generateCSRFToken();
    }
}
