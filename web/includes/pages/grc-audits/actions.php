<?php
// grc-audits.php: POST actions for audits, findings, remediation plans, artifacts and evidence requests. Included in
// place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$readOnly) {
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $msg = t('grc-audits.invalid_csrf');
        $msgType = 'danger';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create_audit') {
            $title = trim($_POST['title'] ?? '');
            $frameworkId = !empty($_POST['framework_id']) ? (int)$_POST['framework_id'] : null;
            if ($title !== '') {
                $last = $db->fetchOne("SELECT audit_ref FROM grc_audits WHERE audit_ref LIKE 'AUD-%' ORDER BY id DESC LIMIT 1");
                $ref = $last ? 'AUD-' . str_pad((int)substr($last['audit_ref'], 4) + 1, 3, '0', STR_PAD_LEFT) : 'AUD-001';

                $db->insert('grc_audits', [
                    'audit_ref' => $ref,
                    'title' => $title,
                    'description' => trim($_POST['description'] ?? '') ?: null,
                    'audit_type' => $_POST['audit_type'] ?? 'internal',
                    'framework_id' => $frameworkId,
                    'scope_id' => !empty($_POST['scope_id']) ? (int)$_POST['scope_id'] : null,
                    'status' => 'planning',
                    'lead_auditor_user_id' => !empty($_POST['lead_auditor_id']) ? (int)$_POST['lead_auditor_id'] : null,
                    'planned_start' => !empty($_POST['planned_start_date']) ? $_POST['planned_start_date'] : null,
                    'planned_end' => !empty($_POST['planned_end_date']) ? $_POST['planned_end_date'] : null,
                    'created_by' => (int)$user['id'],
                ]);
                $msg = t('grc-audits.audit_created');
                $msgType = 'success';
            } else {
                $msg = t('grc-audits.title_required');
                $msgType = 'danger';
            }
        } elseif ($action === 'update_audit') {
            $auditId = (int)($_POST['audit_id'] ?? 0);
            if ($auditId > 0) {
                $updateData = [
                    'title' => trim($_POST['title'] ?? ''),
                    'description' => trim($_POST['description'] ?? '') ?: null,
                    'audit_type' => $_POST['audit_type'] ?? 'internal',
                    'scope_id' => !empty($_POST['scope_id']) ? (int)$_POST['scope_id'] : null,
                    'status' => $_POST['status'] ?? 'planning',
                    'lead_auditor_user_id' => !empty($_POST['lead_auditor_id']) ? (int)$_POST['lead_auditor_id'] : null,
                    'planned_start' => !empty($_POST['planned_start_date']) ? $_POST['planned_start_date'] : null,
                    'planned_end' => !empty($_POST['planned_end_date']) ? $_POST['planned_end_date'] : null,
                ];
                if ($_POST['status'] === 'fieldwork' && empty($_POST['actual_start'])) {
                    $updateData['actual_start'] = date('Y-m-d');
                }
                if ($_POST['status'] === 'closed' && empty($_POST['actual_end'])) {
                    $updateData['actual_end'] = date('Y-m-d');
                }
                $db->update('grc_audits', $updateData, 'id = :id', [':id' => $auditId]);
                $msg = t('grc-audits.audit_updated');
                $msgType = 'success';
            }
        } elseif ($action === 'add_finding') {
            $auditId = (int)($_POST['audit_id'] ?? 0);
            $findingTitle = trim($_POST['finding_title'] ?? '');
            if ($auditId > 0 && $findingTitle !== '') {
                $last = $db->fetchOne("SELECT finding_ref FROM grc_audit_findings WHERE finding_ref LIKE 'FND-%' ORDER BY id DESC LIMIT 1");
                $fref = $last ? 'FND-' . str_pad((int)substr($last['finding_ref'], 4) + 1, 3, '0', STR_PAD_LEFT) : 'FND-001';

                $db->insert('grc_audit_findings', [
                    'finding_ref' => $fref,
                    'audit_id' => $auditId,
                    'title' => $findingTitle,
                    'description' => trim($_POST['finding_description'] ?? '') ?: null,
                    'severity' => $_POST['severity'] ?? 'medium',
                    'finding_type' => in_array($_POST['finding_type'] ?? '', ['nonconformity', 'observation', 'opportunity', 'strength'], true) ? $_POST['finding_type'] : 'nonconformity',
                    'status' => 'open',
                    'control_id' => !empty($_POST['control_id']) ? (int)$_POST['control_id'] : null,
                    'requirement_id' => !empty($_POST['requirement_id']) ? (int)$_POST['requirement_id'] : null,
                    'remediation_plan' => trim($_POST['recommendation'] ?? '') ?: null,
                    'assigned_to' => !empty($_POST['assigned_to_finding']) ? (int)$_POST['assigned_to_finding'] : null,
                ]);
                $msg = t('grc-audits.finding_recorded');
                $msgType = 'success';
            }
        } elseif ($action === 'update_finding') {
            $findingId = (int)($_POST['finding_id'] ?? 0);
            if ($findingId > 0) {
                $fUpdate = [
                    'status' => $_POST['finding_status'] ?? 'open',
                    'severity' => $_POST['severity'] ?? 'medium',
                ];
                if ($_POST['finding_status'] === 'remediated' || $_POST['finding_status'] === 'verified_closed') {
                    $fUpdate['closed_at'] = date('Y-m-d H:i:s');
                    $fUpdate['closed_by'] = (int)$user['id'];
                }
                $db->update('grc_audit_findings', $fUpdate, 'id = :id', [':id' => $findingId]);
                $msg = t('grc-audits.finding_updated');
                $msgType = 'success';
            }
        } elseif ($action === 'add_remediation') {
            $findingId = (int)($_POST['finding_id'] ?? 0);
            $planTitle = trim($_POST['plan_title'] ?? '');
            if ($findingId > 0 && $planTitle !== '') {
                $last = $db->fetchOne("SELECT MAX(CAST(SUBSTRING(plan_ref, 4) AS UNSIGNED)) AS n FROM grc_remediation_plans WHERE plan_ref LIKE 'RP-%'");
                $db->insert('grc_remediation_plans', [
                    'plan_ref' => 'RP-' . str_pad((string)((int)($last['n'] ?? 0) + 1), 3, '0', STR_PAD_LEFT),
                    'source_type' => 'audit_finding',
                    'source_id' => $findingId,
                    'finding_id' => $findingId,
                    'title' => $planTitle,
                    'description' => trim($_POST['plan_description'] ?? '') ?: null,
                    'assigned_to' => !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null,
                    'planned_completion' => !empty($_POST['planned_completion']) ? $_POST['planned_completion'] : null,
                    'status' => 'open',
                    'created_by' => (int)$user['id'],
                ]);
                $db->update('grc_audit_findings', ['status' => 'in_remediation'], 'id = :id', [':id' => $findingId]);
                $msg = t('grc-audits.remediation_added');
                $msgType = 'success';
            }
        } elseif ($action === 'request_evidence') {
            $auditId = (int)($_POST['audit_id'] ?? 0);
            $requestDesc = trim($_POST['request_description'] ?? '');
            if ($auditId > 0 && $requestDesc !== '') {
                $db->insert('grc_audit_evidence_requests', [
                    'audit_id' => $auditId,
                    'control_id' => !empty($_POST['control_id']) ? (int)$_POST['control_id'] : null,
                    'description' => $requestDesc,
                    'assigned_to' => !empty($_POST['request_assigned_to']) ? (int)$_POST['request_assigned_to'] : null,
                    'due_date' => !empty($_POST['request_due_date']) ? $_POST['request_due_date'] : null,
                    'status' => 'requested',
                    'requested_by' => (int)$user['id'],
                ]);
                $msg = t('grc-audits.evidence_request_created');
                $msgType = 'success';
            }
        } elseif ($action === 'ctem_collect_request' || $action === 'ctem_build_package') {
            // open-ctem: pull signed evidence. The request's own audit decides where it lands.
            $ctem = new OpenCtemEvidenceService();
            try {
                if ($action === 'ctem_collect_request') {
                    $out = $ctem->collectForAuditRequest((int)($_POST['request_id'] ?? 0), (int)$user['id']);
                    $n = count($out['evidence_ids']);
                    $msg = $n ? t('grc-audits.ctem_collected', $n) : t('grc-audits.ctem_nothing_collected');
                } else {
                    $out = $ctem->buildAuditPackage((int)($_POST['audit_id'] ?? 0), (int)$user['id']);
                    $msg = $out['artifact_id'] ? t('grc-audits.ctem_package_built') : t('grc-audits.ctem_nothing_collected');
                }
                foreach ($out['errors'] as $type => $why) $msg .= ' ' . $type . ': ' . $why . '.';
                $msgType = ($out['errors'] || (empty($out['evidence_ids']) && empty($out['artifact_id']))) ? 'danger' : 'success';
            } catch (OpenCtemException $ex) {
                $msg = $ex->getMessage();
                $msgType = 'danger';
            }
        } elseif ($action === 'save_requirement_assessments') {
            $auditId = (int)($_POST['audit_id'] ?? 0);
            if ($auditId > 0 && !empty($_POST['assessments']) && is_array($_POST['assessments'])) {
                $count = 0;
                foreach ($_POST['assessments'] as $reqId => $status) {
                    $reqId = (int)$reqId;
                    $status = in_array($status, ['not_assessed', 'conforming', 'non_conforming', 'partially_conforming', 'not_applicable']) ? $status : 'not_assessed';
                    $notes = trim($_POST['assessment_notes'][$reqId] ?? '');

                    $existing = $db->fetchOne(
                        'SELECT id FROM grc_audit_requirement_assessments WHERE audit_id = :aid AND requirement_id = :rid',
                        [':aid' => $auditId, ':rid' => $reqId]
                    );

                    if ($existing) {
                        $db->update('grc_audit_requirement_assessments', [
                            'assessment_status' => $status,
                            'notes' => $notes ?: null,
                            'assessor_user_id' => (int)$user['id'],
                            'assessed_at' => date('Y-m-d H:i:s'),
                        ], 'id = :id', [':id' => $existing['id']]);
                    } else {
                        $db->insert('grc_audit_requirement_assessments', [
                            'audit_id' => $auditId,
                            'requirement_id' => $reqId,
                            'assessment_status' => $status,
                            'notes' => $notes ?: null,
                            'assessor_user_id' => (int)$user['id'],
                            'assessed_at' => date('Y-m-d H:i:s'),
                        ]);
                    }
                    $count++;
                }
                $msg = $count . ' ' . t('grc-audits.requirement_assessments_saved');
                $msgType = 'success';
            }
        } elseif ($action === 'delete_audit') {
            $auditId = (int)($_POST['audit_id'] ?? 0);
            if ($auditId > 0 && $isAdmin) {
                $db->query('DELETE FROM grc_audit_requirement_assessments WHERE audit_id = :id', [':id' => $auditId]);
                $db->query('DELETE FROM grc_audit_evidence_requests WHERE audit_id = :id', [':id' => $auditId]);
                $db->query('DELETE FROM grc_audit_findings WHERE audit_id = :id', [':id' => $auditId]);
                $db->query('DELETE FROM grc_audits WHERE id = :id', [':id' => $auditId]);
                $msg = t('grc-audits.audit_deleted');
                $msgType = 'success';
                header('Location: grc-audits.php?deleted=1');
                exit;
            } else {
                $msg = t('grc-audits.only_admins_delete');
                $msgType = 'danger';
            }
        }
        $csrfToken = $security->generateCSRFToken();
    }
}
