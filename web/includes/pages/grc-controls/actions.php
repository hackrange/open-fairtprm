<?php
// grc-controls.php: POST actions on controls: create, update, coverage, evidence upload and links, requirement
// mappings. Included in place; runs in the page's scope.
// POST handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$readOnly) {
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $msg = t('grc-controls.invalid_csrf');
        $msgType = 'danger';
    } else {
        $action = $_POST['action'] ?? '';

        // SECURITY (IDOR): owner_user_id must reference a user the owner dropdown
        // actually offers (active administrator/cyber_grc members). The dropdown is
        // rendered later in the page, so validate the submitted id here before it
        // reaches createControl()/updateControl(); an unoffered id is dropped to null
        // and the save is rejected with an error.
        $ownerUserId = null;
        $ownerValid = true;
        if (!empty($_POST['owner_user_id'])) {
            $candidateOwner = (int)$_POST['owner_user_id'];
            $ownerOk = $db->fetchOne(
                "SELECT 1 FROM users u
                   INNER JOIN user_acl_groups uag ON uag.user_id = u.id
                   INNER JOIN acl_groups ag ON ag.id = uag.group_id
                  WHERE u.id = :id AND u.is_active = 1
                    AND ag.group_name IN ('administrator', 'cyber_grc')",
                [':id' => $candidateOwner]
            );
            // Saving a control must not take it away from an owner who has since left those groups
            $keepsOwner = ($_POST['action'] ?? '') === 'update' && $db->fetchOne(
                'SELECT 1 FROM grc_internal_controls WHERE id = :cid AND owner_user_id = :uid',
                [':cid' => (int)($_POST['control_id'] ?? 0), ':uid' => $candidateOwner]
            );
            if ($ownerOk || $keepsOwner) {
                $ownerUserId = $candidateOwner;
            } else {
                $ownerValid = false;
                $msg = t('grc-controls.invalid_owner');
                $msgType = 'danger';
            }
        }

        if ($action === 'create') {
            $title = trim($_POST['title'] ?? '');
            if ($title !== '' && $ownerValid) {
                $newId = $grc->createControl([
                    'title' => $title,
                    'description' => trim($_POST['description'] ?? ''),
                    'control_type' => $_POST['control_type'] ?? 'preventive',
                    'control_category' => $_POST['control_category'] ?? 'technical',
                    'implementation_status' => $_POST['implementation_status'] ?? 'planned',
                    'owner_user_id' => $ownerUserId,
                    'frequency' => $_POST['frequency'] ?? 'ad_hoc',
                    'risk_level' => $_POST['risk_level'] ?? 'medium',
                    'notes' => trim($_POST['notes'] ?? ''),
                ], (int)$user['id']);
                $msg = t('grc-controls.control_created');
                $msgType = 'success';
            } elseif ($ownerValid) {
                $msg = t('grc-controls.title_required');
                $msgType = 'danger';
            }
        } elseif ($action === 'update') {
            $controlId = (int)($_POST['control_id'] ?? 0);
            if ($controlId > 0 && $ownerValid) {
                $grc->updateControl($controlId, [
                    'title' => trim($_POST['title'] ?? ''),
                    'description' => trim($_POST['description'] ?? ''),
                    'control_type' => $_POST['control_type'] ?? 'preventive',
                    'control_category' => $_POST['control_category'] ?? 'technical',
                    'implementation_status' => $_POST['implementation_status'] ?? 'planned',
                    'owner_user_id' => $ownerUserId,
                    'frequency' => $_POST['frequency'] ?? 'ad_hoc',
                    'risk_level' => $_POST['risk_level'] ?? 'medium',
                    'notes' => trim($_POST['notes'] ?? ''),
                ]);
                $msg = t('grc-controls.control_updated');
                $msgType = 'success';
            }
        } elseif ($action === 'map') {
            $controlId = (int)($_POST['control_id'] ?? 0);
            $requirementId = (int)($_POST['requirement_id'] ?? 0);
            $coverage = $_POST['coverage'] ?? 'full';
            if ($controlId > 0 && $requirementId > 0) {
                $grc->mapControlToRequirement($controlId, $requirementId, ['coverage' => $coverage], (int)$user['id']);
                $msg = t('grc-controls.mapping_added');
                $msgType = 'success';
            }
        } elseif ($action === 'bulk_map') {
            $controlId = (int)($_POST['control_id'] ?? 0);
            $reqIds = $_POST['requirement_ids'] ?? '';
            $coverages = $_POST['coverages'] ?? '';
            if ($controlId > 0 && $reqIds !== '') {
                $ids = array_filter(array_map('intval', explode(',', $reqIds)));
                $covs = explode(',', $coverages);
                $added = 0;
                foreach ($ids as $idx => $rid) {
                    $cov = $covs[$idx] ?? 'full';
                    if ($grc->mapControlToRequirement($controlId, $rid, ['coverage' => $cov], (int)$user['id'])) {
                        $added++;
                    }
                }
                $msg = $added > 0 ? $added . t('grc-controls.mappings_added_suffix') : t('grc-controls.all_already_mapped');
                $msgType = $added > 0 ? 'success' : 'info';
            }
        } elseif ($action === 'update_coverage') {
            $controlId = (int)($_POST['control_id'] ?? 0);
            $requirementId = (int)($_POST['requirement_id'] ?? 0);
            $coverage = $_POST['coverage'] ?? 'full';
            if ($controlId > 0 && $requirementId > 0 && in_array($coverage, ['full', 'partial'], true)) {
                $db->execute(
                    'UPDATE grc_control_requirement_map SET coverage = :cov WHERE control_id = :cid AND requirement_id = :rid',
                    [':cov' => $coverage, ':cid' => $controlId, ':rid' => $requirementId]
                );
                $msg = t('grc-controls.coverage_updated');
                $msgType = 'success';
            }
        } elseif ($action === 'unmap') {
            $controlId = (int)($_POST['control_id'] ?? 0);
            $requirementId = (int)($_POST['requirement_id'] ?? 0);
            if ($controlId > 0 && $requirementId > 0) {
                $grc->unmapControlFromRequirement($controlId, $requirementId);
                $msg = t('grc-controls.mapping_removed');
                $msgType = 'success';
            }
        } elseif ($action === 'link_evidence') {
            $controlId = (int)($_POST['control_id'] ?? 0);
            $evidenceId = (int)($_POST['evidence_id'] ?? 0);
            if ($controlId > 0 && $evidenceId > 0) {
                $existing = $db->fetchOne(
                    'SELECT id FROM grc_evidence_control_map WHERE evidence_id = :eid AND control_id = :cid',
                    [':eid' => $evidenceId, ':cid' => $controlId]
                );
                if (!$existing) {
                    $db->insert('grc_evidence_control_map', [
                        'evidence_id' => $evidenceId,
                        'control_id' => $controlId,
                        'linked_by' => (int)$user['id'],
                    ]);
                    $msg = t('grc-controls.evidence_linked');
                } else {
                    $msg = t('grc-controls.evidence_already_linked');
                }
                $msgType = 'success';
            }
        } elseif ($action === 'unlink_evidence') {
            $controlId = (int)($_POST['control_id'] ?? 0);
            $evidenceId = (int)($_POST['evidence_id'] ?? 0);
            // A control test's evidence stays on its control: open-ctem owns it.
            if ($controlId > 0 && $evidenceId > 0 && $db->fetchOne('SELECT id FROM grc_control_tests WHERE evidence_id = :e AND control_id = :c', [':e' => $evidenceId, ':c' => $controlId])) {
                $msg = t('grc-controls.control_test_evidence_locked');
                $msgType = 'danger';
            } elseif ($controlId > 0 && $evidenceId > 0) {
                $db->query(
                    'DELETE FROM grc_evidence_control_map WHERE evidence_id = :eid AND control_id = :cid',
                    [':eid' => $evidenceId, ':cid' => $controlId]
                );
                $msg = t('grc-controls.evidence_unlinked');
                $msgType = 'success';
            }
        } elseif ($action === 'upload_evidence') {
            $controlId = (int)($_POST['control_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $evidenceType = $_POST['evidence_type'] ?? 'document';
            $description = trim($_POST['evidence_description'] ?? '');
            $validUntil = !empty($_POST['valid_until']) ? $_POST['valid_until'] : null;

            if ($controlId > 0 && $title !== '') {
                $ref = $grc->nextEvidenceRef();

                $insertData = [
                    'evidence_ref' => $ref,
                    'title' => $title,
                    'description' => $description !== '' ? $description : null,
                    'evidence_type' => $evidenceType,
                    'collection_method' => 'manual',
                    'collected_at' => date('Y-m-d H:i:s'),
                    'valid_from' => date('Y-m-d H:i:s'),
                    'valid_until' => $validUntil,
                    'status' => 'current',
                    'collected_by' => (int)$user['id'],
                ];

                $externalUrl = trim($_POST['external_url'] ?? '');
                if ($externalUrl !== '' && preg_match('#^https?://#i', $externalUrl)) {
                    $insertData['external_url'] = $externalUrl;
                }

                if (!empty($_FILES['evidence_file']['tmp_name']) && $_FILES['evidence_file']['error'] === UPLOAD_ERR_OK) {
                    require_once __DIR__ . '/../../classes/Encryption.php';
                    $encryption = new Encryption();
                    $fileData = file_get_contents($_FILES['evidence_file']['tmp_name']);
                    $insertData['encrypted_data'] = $encryption->encryptRaw($fileData);
                    $insertData['file_name'] = $_FILES['evidence_file']['name'];
                    $insertData['file_mime'] = $_FILES['evidence_file']['type'];
                    $insertData['file_size'] = $_FILES['evidence_file']['size'];
                }

                $db->insert('grc_evidence', $insertData);
                $newEvId = (int)$db->lastInsertId();

                $db->insert('grc_evidence_control_map', [
                    'evidence_id' => $newEvId,
                    'control_id' => $controlId,
                    'linked_by' => (int)$user['id'],
                ]);

                $msg = t('grc-controls.evidence_created_linked');
                $msgType = 'success';
            } else {
                $msg = t('grc-controls.evidence_title_required');
                $msgType = 'danger';
            }
        }
        $csrfToken = $security->generateCSRFToken();
    }
}

