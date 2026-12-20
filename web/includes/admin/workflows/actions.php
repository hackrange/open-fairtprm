<?php
// includes/admin/workflows.php: POST handlers (CSRF checked): create, update, toggle and delete workflow rules.
// Included in place; runs in the page's scope.
// ============================================================
// POST HANDLERS
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_workflows.error_invalid_request');

    } elseif (isset($_POST['create_rule']) || isset($_POST['update_rule'])) {
        $isUpdate = isset($_POST['update_rule']);
        $ruleId = $isUpdate ? intval($_POST['rule_id'] ?? 0) : 0;
        $parsed = $parseRulePost($_POST);

        if ($isUpdate && (!$ruleId || !$db->fetchOne('SELECT id FROM assessment_workflow_rules WHERE id = ?', [$ruleId]))) {
            $error = t('admin_workflows.error_all_fields_required');
        } elseif (isset($parsed['error'])) {
            $error = $parsed['error'];
        } else {
            $row = $parsed['row'];
            try {
                if ($isUpdate) {
                    $db->update('assessment_workflow_rules', $row, 'id = :id', [':id' => $ruleId]);
                } else {
                    $row['is_active'] = 1;
                    $row['created_by'] = $user['id'];
                    $ruleId = $db->insert('assessment_workflow_rules', $row);
                }
                $auth->audit($user['id'], $isUpdate ? 'workflow_rule_update' : 'workflow_rule_create', 'assessment_workflow_rules', $isUpdate ? $ruleId : null, [
                    'new' => [
                        'name' => $row['name'],
                        'trigger_event' => $row['trigger_event'],
                        'source_template_id' => $row['source_template_id'],
                        'condition_operator' => $row['condition_operator'],
                        'target_template_ids' => $parsed['targets'],
                    ]
                ]);
                $success = $isUpdate ? t('admin_workflows.success_rule_updated') : t('admin_workflows.success_rule_created');
            } catch (Exception $e) {
                error_log(($isUpdate ? 'Update' : 'Create') . ' workflow rule error: ' . $e->getMessage());
                $error = $isUpdate ? t('admin_workflows.error_update_failed') : t('admin_workflows.error_create_failed');
            }
        }

    } elseif (isset($_POST['toggle_rule'])) {
        $ruleId = intval($_POST['rule_id'] ?? 0);
        if ($ruleId) {
            try {
                $rule = $db->fetchOne('SELECT is_active FROM assessment_workflow_rules WHERE id = ?', [$ruleId]);
                if ($rule) {
                    $newStatus = $rule['is_active'] ? 0 : 1;
                    $db->update('assessment_workflow_rules', ['is_active' => $newStatus], 'id = :id', [':id' => $ruleId]);
                    $auth->audit($user['id'], 'workflow_rule_toggle', 'assessment_workflow_rules', $ruleId, [
                        'new' => ['is_active' => $newStatus]
                    ]);
                    $success = $newStatus ? t('admin_workflows.success_rule_activated') : t('admin_workflows.success_rule_deactivated');
                }
            } catch (Exception $e) {
                error_log('Toggle workflow rule error: ' . $e->getMessage());
                $error = t('admin_workflows.error_toggle_failed');
            }
        }

    } elseif (isset($_POST['delete_rule'])) {
        $ruleId = intval($_POST['rule_id'] ?? 0);
        if ($ruleId) {
            try {
                $db->query('DELETE FROM assessment_workflow_rules WHERE id = ?', [$ruleId]);
                $auth->audit($user['id'], 'workflow_rule_delete', 'assessment_workflow_rules', $ruleId, []);
                $success = t('admin_workflows.success_rule_deleted');
            } catch (Exception $e) {
                error_log('Delete workflow rule error: ' . $e->getMessage());
                $error = t('admin_workflows.error_delete_failed');
            }
        }
    }
}

