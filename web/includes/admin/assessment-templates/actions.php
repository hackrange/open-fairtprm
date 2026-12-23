<?php
// includes/admin/assessment-templates.php: POST handlers (CSRF checked): create, update, duplicate, enable or disable,
// and delete templates. Included in place; runs in the page's scope.
// ============================================================
// POST HANDLERS
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_assessment-templates.invalid_request');
    } elseif (isset($_POST['create_template'])) {
        $name = trim($_POST['name'] ?? '');
        if (empty($name)) {
            $error = t('admin_assessment-templates.name_required');
        } else {
            try {
                $newId = $assessmentService->createTemplate([
                    'name' => $name,
                    'description' => trim($_POST['description'] ?? ''),
                    'category' => $_POST['category'] ?? 'vendor_assessment',
                    'certificate_upload_mode' => $_POST['certificate_upload_mode'] ?? 'none',
                    'certificate_upload_prompt' => trim($_POST['certificate_upload_prompt'] ?? ''),
                ]);
                $success = t('admin_assessment-templates.template_created') . ' <a href="?section=assessment-templates&action=edit&template_id=' . $newId . '">' . t('admin_assessment-templates.edit_it_now') . '</a>';
            } catch (Exception $e) {
                error_log('Create template error: ' . $e->getMessage());
                $error = t('admin_assessment-templates.create_failed');
            }
        }
    } elseif (isset($_POST['update_template'])) {
        $tid = intval($_POST['template_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        if (!$tid || empty($name)) {
            $error = t('admin_assessment-templates.id_name_required');
        } else {
            try {
                $beforeTpl = $assessmentService->getTemplate($tid) ?: [];
                $assessmentService->updateTemplate($tid, [
                    'name' => $name,
                    'description' => trim($_POST['description'] ?? ''),
                    'category' => $_POST['category'] ?? 'vendor_assessment',
                    'certificate_upload_mode' => $_POST['certificate_upload_mode'] ?? 'none',
                    'certificate_upload_prompt' => trim($_POST['certificate_upload_prompt'] ?? ''),
                ] + (!empty($_POST['send_settings_submitted']) ? [
                    // Only real, active ACL groups; admin and cyber_tprm always may send.
                    'send_groups' => array_values(array_intersect(
                        array_map('strtolower', (array)($_POST['send_groups'] ?? [])),
                        array_column($sendGroupChoices, 'group_name'))),
                    'attestation_statement' => (string)($_POST['attestation_statement'] ?? ''),
                ] : []));
                if (!empty($_POST['send_settings_submitted'])) {
                    $afterTpl = $assessmentService->getTemplate($tid);
                    if (($beforeTpl['send_groups'] ?? null) !== ($afterTpl['send_groups'] ?? null)
                        || ($beforeTpl['attestation_statement'] ?? null) !== ($afterTpl['attestation_statement'] ?? null)) {
                        $auth->audit($user['id'] ?? null, 'assessment_template_send_settings_update', 'assessment_templates', $tid, [
                            'old' => ['send_groups' => $beforeTpl['send_groups'] ?? null, 'attestation_statement' => $beforeTpl['attestation_statement'] ?? null],
                            'new' => ['send_groups' => $afterTpl['send_groups'] ?? null, 'attestation_statement' => $afterTpl['attestation_statement'] ?? null],
                        ]);
                    }
                }
                // Persist the minimal-set question selection whenever the picker was
                // part of the submitted form (it is always present in the edit view,
                // just hidden unless minimal mode is selected).
                if (!empty($_POST['minimal_questions_submitted'])) {
                    $minimalIds = (isset($_POST['minimal_questions']) && is_array($_POST['minimal_questions']))
                        ? $_POST['minimal_questions'] : [];
                    $assessmentService->setMinimalQuestions($tid, $minimalIds);
                }
                $success = t('admin_assessment-templates.updated');
                $templateId = $tid;
                $action = 'edit';
            } catch (Exception $e) {
                error_log('Update template error: ' . $e->getMessage());
                $error = t('admin_assessment-templates.update_failed');
                $templateId = $tid;
                $action = 'edit';
            }
        }
    } elseif (isset($_POST['toggle_template'])) {
        $tid = intval($_POST['template_id'] ?? 0);
        if ($tid) {
            $assessmentService->toggleTemplate($tid);
            $success = t('admin_assessment-templates.status_toggled');
        }
    } elseif (isset($_POST['delete_template'])) {
        $tid = intval($_POST['template_id'] ?? 0);
        if ($tid) {
            if ($assessmentService->isBuiltinTemplate($tid)) {
                $error = t('admin_assessment-templates.cannot_delete_builtin');
            } elseif (!$assessmentService->canDeleteTemplate($tid)) {
                $error = t('admin_assessment-templates.cannot_delete_linked');
            } else {
                $assessmentService->deleteTemplate($tid);
                $success = t('admin_assessment-templates.deleted');
            }
        }
    } elseif (isset($_POST['duplicate_template'])) {
        $tid = intval($_POST['template_id'] ?? 0);
        if ($tid) {
            try {
                $newId = $assessmentService->duplicateTemplate($tid);
                $success = t('admin_assessment-templates.template_duplicated') . ' <a href="?section=assessment-templates&action=edit&template_id=' . $newId . '">' . t('admin_assessment-templates.edit_the_copy') . '</a>';
            } catch (Exception $e) {
                error_log('Duplicate template error: ' . $e->getMessage());
                $error = t('admin_assessment-templates.duplicate_failed');
            }
        }
    }
}

