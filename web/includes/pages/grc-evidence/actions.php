<?php
// grc-evidence.php: POST handlers (CSRF checked, not for read-only roles): upload, delete, link and unlink controls,
// CTEM collection. Included in place; runs in the page's scope.
// POST handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$readOnly) {
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $msg = t('grc-evidence.invalid_csrf');
        $msgType = 'danger';
    } else {
        $action = $_POST['action'] ?? '';
        // Control test evidence belongs to the integration that recorded the
        // test (open-ctem): it cannot be deleted, or unlinked from its test's
        // control, here. Checked on the server; the buttons are only hidden.
        $evPost = (int)($_POST['evidence_id'] ?? 0);
        $ctrlPost = (int)($_POST['control_id'] ?? 0);
        if (($action === 'delete' && $evPost > 0 && $db->fetchOne('SELECT id FROM grc_control_tests WHERE evidence_id = :e', [':e' => $evPost]))
            || ($action === 'unlink_control' && $evPost > 0 && $db->fetchOne('SELECT id FROM grc_control_tests WHERE evidence_id = :e AND control_id = :c', [':e' => $evPost, ':c' => $ctrlPost]))) {
            $action = 'refused_control_test';
            $msg = t('grc-evidence.control_test_locked');
            $msgType = 'danger';
        }

        if ($action === 'upload') {
            $title = trim($_POST['title'] ?? '');
            $evidenceType = $_POST['evidence_type'] ?? 'document';
            $description = trim($_POST['description'] ?? '');
            $validUntil = !empty($_POST['valid_until']) ? $_POST['valid_until'] : null;

            if ($title !== '') {
                // Generate reference
                $last = $db->fetchOne("SELECT evidence_ref FROM grc_evidence WHERE evidence_ref LIKE 'EV-%' ORDER BY id DESC LIMIT 1");
                if ($last) {
                    $num = (int)substr($last['evidence_ref'], 3);
                    $ref = 'EV-' . str_pad($num + 1, 3, '0', STR_PAD_LEFT);
                } else {
                    $ref = 'EV-001';
                }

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

                // Handle external URL
                $externalUrl = trim($_POST['external_url'] ?? '');
                if ($externalUrl !== '' && preg_match('#^https?://#i', $externalUrl)) {
                    $insertData['external_url'] = $externalUrl;
                }

                // Handle file upload
                if (!empty($_FILES['evidence_file']['tmp_name']) && $_FILES['evidence_file']['error'] === UPLOAD_ERR_OK) {
                    $fileData = file_get_contents($_FILES['evidence_file']['tmp_name']);
                    $encryptedData = $encryption->encryptRaw($fileData);
                    $insertData['encrypted_data'] = $encryptedData;
                    $insertData['file_name'] = $_FILES['evidence_file']['name'];
                    $insertData['file_mime'] = $_FILES['evidence_file']['type'];
                    $insertData['file_size'] = $_FILES['evidence_file']['size'];
                }

                $db->insert('grc_evidence', $insertData);
                $newEvId = (int)$db->lastInsertId();

                // Link to controls if specified
                if (!empty($_POST['control_ids'])) {
                    $controlIds = is_array($_POST['control_ids']) ? $_POST['control_ids'] : [$_POST['control_ids']];
                    foreach ($controlIds as $cid) {
                        $cid = (int)$cid;
                        if ($cid > 0) {
                            $db->insert('grc_evidence_control_map', [
                                'evidence_id' => $newEvId,
                                'control_id' => $cid,
                            ]);
                        }
                    }
                }

                $msg = t('grc-evidence.upload_success');
                $msgType = 'success';
            } else {
                $msg = t('grc-evidence.title_required');
                $msgType = 'danger';
            }
        } elseif ($action === 'link_control') {
            $evId = (int)($_POST['evidence_id'] ?? 0);
            $controlId = (int)($_POST['control_id'] ?? 0);
            if ($evId > 0 && $controlId > 0) {
                $existing = $db->fetchOne(
                    'SELECT id FROM grc_evidence_control_map WHERE evidence_id = :eid AND control_id = :cid',
                    [':eid' => $evId, ':cid' => $controlId]
                );
                if (!$existing) {
                    $db->insert('grc_evidence_control_map', [
                        'evidence_id' => $evId,
                        'control_id' => $controlId,
                    ]);
                }
                $msg = t('grc-evidence.control_linked');
                $msgType = 'success';
            }
        } elseif ($action === 'unlink_control') {
            $evId = (int)($_POST['evidence_id'] ?? 0);
            $controlId = (int)($_POST['control_id'] ?? 0);
            if ($evId > 0 && $controlId > 0) {
                $db->delete('grc_evidence_control_map',
                    'evidence_id = :eid AND control_id = :cid',
                    [':eid' => $evId, ':cid' => $controlId]
                );
                $msg = t('grc-evidence.control_unlinked');
                $msgType = 'success';
            }
        } elseif ($action === 'ctem_collect_request') {
            try {
                $out = (new OpenCtemEvidenceService())->collectForEvidenceRequest((int)($_POST['request_id'] ?? 0), (int)$user['id']);
                $msg = count($out['evidence_ids']) ? t('grc-evidence.ctem_collected', count($out['evidence_ids'])) : t('grc-evidence.ctem_nothing_collected');
                foreach ($out['errors'] as $type => $why) $msg .= ' ' . $type . ': ' . $why . '.';
                $msgType = ($out['errors'] || !$out['evidence_ids']) ? 'danger' : 'success';
            } catch (OpenCtemException $ex) {
                $msg = $ex->getMessage();
                $msgType = 'danger';
            }
        } elseif ($action === 'delete') {
            $evId = (int)($_POST['evidence_id'] ?? 0);
            if ($evId > 0) {
                // Remove all linkages first
                $db->query('DELETE FROM grc_evidence_control_map WHERE evidence_id = :eid', [':eid' => $evId]);
                $db->query('DELETE FROM grc_assessment_evidence WHERE evidence_id = :eid', [':eid' => $evId]);
                $db->query('DELETE FROM grc_evidence WHERE id = :eid', [':eid' => $evId]);
                $_SESSION['flash_msg'] = t('grc-evidence.delete_success');
                $_SESSION['flash_type'] = 'success';
                header('Location: grc-evidence.php');
                exit;
            }
        }
        $csrfToken = $security->generateCSRFToken();
    }
}
