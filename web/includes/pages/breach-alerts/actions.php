<?php
// breach-alerts.php: POST handlers (managers only): status updates, bulk actions, delete, and company or vendor scans.
// Included in place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManage) {
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $msg = t('breach-alerts.invalid_csrf');
        $msgType = 'danger';
    } else {
        $action = $_POST['action'] ?? '';
        $alertId = (int)($_POST['alert_id'] ?? 0);

        if ($action === 'update_status' && $alertId > 0) {
            $newStatus = $_POST['new_status'] ?? '';
            $notes = trim($_POST['resolution_notes'] ?? '');
            $result = $breachService->updateStatus($alertId, $newStatus, (int)$user['id'], $notes ?: null);
            if ($result['success']) {
                $msg = t('breach-alerts.status_updated');
                $msgType = 'success';
            } else {
                $msg = $result['error'] ?? t('breach-alerts.update_failed');
                $msgType = 'danger';
            }
        } elseif ($action === 'delete_alert' && $alertId > 0 && $isAdmin) {
            $result = $breachService->deleteAlert($alertId);
            if ($result['success']) {
                header('Location: breach-alerts.php?deleted=1');
                exit;
            } else {
                $msg = $result['error'] ?? t('breach-alerts.delete_failed');
                $msgType = 'danger';
            }
        } elseif ($action === 'bulk_action') {
            // Bulk multi-select: acknowledge / false-positive / delete several alerts at once.
            $bulkOp = $_POST['bulk_op'] ?? '';
            $ids = array_values(array_unique(array_filter(
                array_map('intval', (array)($_POST['alert_ids'] ?? [])),
                function ($v) { return $v > 0; }
            )));
            if (empty($ids)) {
                $msg = t('breach-alerts.bulk_none_selected');
                $msgType = 'danger';
            } elseif (!in_array($bulkOp, ['acknowledge', 'false_positive', 'delete'], true)) {
                $msg = t('breach-alerts.update_failed');
                $msgType = 'danger';
            } elseif ($bulkOp === 'delete' && !$isAdmin) {
                $msg = t('breach-alerts.delete_failed');
                $msgType = 'danger';
            } else {
                $done = 0; $failed = 0;
                foreach ($ids as $bid) {
                    if ($bulkOp === 'delete') {
                        $r = $breachService->deleteAlert($bid);
                    } else {
                        $st = $bulkOp === 'acknowledge' ? 'acknowledged' : 'false_positive';
                        $r = $breachService->updateStatus($bid, $st, (int)$user['id'], null);
                    }
                    if (!empty($r['success'])) { $done++; } else { $failed++; }
                }
                $verb = $bulkOp === 'delete' ? t('breach-alerts.bulk_verb_deleted')
                      : ($bulkOp === 'acknowledge' ? t('breach-alerts.bulk_verb_acknowledged')
                                                   : t('breach-alerts.bulk_verb_false_positive'));
                $msg = $done . ' ' . t('breach-alerts.bulk_alerts') . ' ' . $verb
                     . ($failed ? ' · ' . $failed . ' ' . t('breach-alerts.bulk_skipped') : '');
                $msgType = $done ? 'success' : 'danger';
            }
        } elseif ($action === 'scan_company' && $isAdmin) {
            if ($breachService->queueScan((int)$user['id'], 'company')) {
                $msg = t('breach-alerts.company_scan_queued');
                $msgType = 'success';
            } else {
                $msg = t('breach-alerts.scan_in_progress');
                $msgType = 'danger';
            }
        } elseif ($action === 'scan_vendors' && $isAdmin) {
            if ($breachService->queueScan((int)$user['id'], 'full')) {
                $msg = t('breach-alerts.full_scan_queued');
                $msgType = 'success';
            } else {
                $msg = t('breach-alerts.scan_in_progress');
                $msgType = 'danger';
            }
        }
    }
}
