<?php
// grc-assessment.php: POST actions for assessments, responses, tasks and risks. Included in place; runs in the page's
// scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$readOnly) {
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $msg = t('grc-assessment.invalid_csrf');
        $msgType = 'danger';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create_assessment' && $canManage) {
            $title = trim($_POST['title'] ?? '');
            // Handle new scope creation
            if (($_POST['scope_id'] ?? '') === '__new__') {
                $newScopeName = trim($_POST['new_scope_name'] ?? '');
                if ($newScopeName !== '') {
                    $newScopeDesc = trim($_POST['new_scope_description'] ?? '');
                    $grcSvc = GRCService::getInstance();
                    $newScopeId = $grcSvc->createScope($newScopeName, $newScopeDesc ?: null, '#6B7280', 0, (int)$user['id']);
                    $_POST['scope_id'] = $newScopeId;
                } else {
                    $_POST['scope_id'] = null;
                }
            }
            if ($title !== '') {
                $result = $uas->createAssessment($_POST, (int)$user['id']);
                if ($result['success']) {
                    header('Location: grc-assessment.php?view=' . $result['id'] . '&created=1');
                    exit;
                } else {
                    $msg = $result['error'];
                    $msgType = 'danger';
                }
            } else {
                $msg = t('grc-assessment.title_required');
                $msgType = 'danger';
            }
        } elseif ($action === 'update_assessment' && $canManage) {
            // Handle new scope creation
            if (($_POST['scope_id'] ?? '') === '__new__') {
                $newScopeName = trim($_POST['new_scope_name'] ?? '');
                if ($newScopeName !== '') {
                    $grcSvc = GRCService::getInstance();
                    $newScopeId = $grcSvc->createScope($newScopeName, null, '#6B7280', 0, (int)$user['id']);
                    $_POST['scope_id'] = $newScopeId;
                } else {
                    $_POST['scope_id'] = null;
                }
            }
            $assessmentId = (int)($_POST['assessment_id'] ?? 0);
            if ($assessmentId > 0) {
                $result = $uas->updateAssessment($assessmentId, $_POST);
                if ($result['success']) {
                    $msg = t('grc-assessment.assessment_updated');
                    $msgType = 'success';
                } else {
                    $msg = $result['error'];
                    $msgType = 'danger';
                }
            }
        } elseif ($action === 'delete_assessment' && $isAdmin) {
            $assessmentId = (int)($_POST['assessment_id'] ?? 0);
            $result = $uas->deleteAssessment($assessmentId);
            if ($result['success']) {
                header('Location: grc-assessment.php?deleted=1');
                exit;
            } else {
                $msg = $result['error'];
                $msgType = 'danger';
            }
        } elseif ($action === 'archive_assessment' && $canManage) {
            $assessmentId = (int)($_POST['assessment_id'] ?? 0);
            $result = $uas->archiveAssessment($assessmentId);
            if ($result['success']) {
                header('Location: grc-assessment.php?archived=1');
                exit;
            } else {
                $msg = $result['error'];
                $msgType = 'danger';
            }
        } elseif ($action === 'unarchive_assessment' && $canManage) {
            $assessmentId = (int)($_POST['assessment_id'] ?? 0);
            $result = $uas->unarchiveAssessment($assessmentId);
            if ($result['success']) {
                header('Location: grc-assessment.php?unarchived=' . urlencode($result['status']));
                exit;
            } else {
                $msg = $result['error'];
                $msgType = 'danger';
            }
        } elseif ($action === 'duplicate_assessment' && $canManage) {
            $sourceId = (int)($_POST['assessment_id'] ?? 0);
            $dupMode = $_POST['duplicate_mode'] ?? 'template';
            if ($sourceId > 0) {
                $source = $uas->getAssessment($sourceId);
                if ($source) {
                    // Generate next assessment_ref
                    $lastRef = $db->fetchOne("SELECT assessment_ref FROM grc_assessments WHERE assessment_ref LIKE 'FA-%' ORDER BY id DESC LIMIT 1");
                    $nextNum = $lastRef ? (int)substr($lastRef['assessment_ref'], 3) + 1 : 1;
                    $newRef = 'FA-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

                    // Insert cloned assessment
                    $db->execute(
                        "INSERT INTO grc_assessments (assessment_ref, title, description, assessment_type, scope, scope_id, status, lead_auditor_id, planned_start, planned_end, created_by, created_at, updated_at)
                         VALUES (:ref, :title, :desc, :type, :scope, :scope_id, 'draft', :lead, :ps, :pe, :uid, NOW(), NOW())",
                        [
                            ':ref'      => $newRef,
                            ':title'    => $source['title'] . ' (Copy)',
                            ':desc'     => $source['description'] ?? '',
                            ':type'     => $source['assessment_type'],
                            ':scope'    => $source['scope'] ?? '',
                            ':scope_id' => $source['scope_id'] ?: null,
                            ':lead'     => $source['lead_auditor_id'] ?: null,
                            ':ps'       => $source['planned_start'] ?: null,
                            ':pe'       => $source['planned_end'] ?: null,
                            ':uid'      => (int)$user['id'],
                        ]
                    );
                    $newId = $db->lastInsertId();

                    if ($dupMode === 'full') {
                        // Full copy: clone responses with ratings, conformity, notes
                        $db->execute(
                            "INSERT INTO grc_assessment_responses (assessment_id, question_id, maturity_rating, conformity_status, notes, assessor_user_id, assessed_at, validation_status, created_at, updated_at)
                             SELECT :newId, question_id, maturity_rating, conformity_status, notes, assessor_user_id, assessed_at, 'pending', NOW(), NOW()
                             FROM grc_assessment_responses WHERE assessment_id = :srcId",
                            [':newId' => $newId, ':srcId' => $sourceId]
                        );

                        // Clone evidence links: map old response IDs to new ones
                        $db->execute(
                            "INSERT INTO grc_assessment_response_evidence (response_id, evidence_id, linked_by, linked_at)
                             SELECT nr.id, ore.evidence_id, :uid2, NOW()
                             FROM grc_assessment_response_evidence ore
                             INNER JOIN grc_assessment_responses oldr ON ore.response_id = oldr.id AND oldr.assessment_id = :srcId2
                             INNER JOIN grc_assessment_responses nr ON nr.assessment_id = :newId2 AND nr.question_id = oldr.question_id",
                            [':uid2' => (int)$user['id'], ':srcId2' => $sourceId, ':newId2' => $newId]
                        );
                    } else {
                        // Template mode: create blank response rows (unanswered) for all questions from source
                        $db->execute(
                            "INSERT INTO grc_assessment_responses (assessment_id, question_id, maturity_rating, conformity_status, notes, validation_status, created_at, updated_at)
                             SELECT :newId, question_id, NULL, 'not_assessed', NULL, 'pending', NOW(), NOW()
                             FROM grc_assessment_responses WHERE assessment_id = :srcId",
                            [':newId' => $newId, ':srcId' => $sourceId]
                        );
                    }

                    // Recalculate domain scores
                    $uas->calculateDomainScores($newId);

                    $dupFlag = $dupMode === 'full' ? 'duplicated_full' : 'duplicated_template';
                    header('Location: grc-assessment.php?view=' . $newId . '&' . $dupFlag . '=1');
                    exit;
                } else {
                    $msg = t('grc-assessment.source_not_found');
                    $msgType = 'danger';
                }
            }
        } elseif ($action === 'seed_questions' && $isAdmin) {
            $result = $uas->seedQuestionsFromCatalog();
            if ($result['success']) {
                $msg = 'Questions seeded: ' . $result['inserted'] . ' inserted, ' . $result['skipped'] . ' already existed.';
                $msgType = 'success';
                $mapResult = $uas->seedFrameworkMappings();
                if ($mapResult['success']) {
                    $msg .= ' Mappings: ' . $mapResult['inserted'] . ' inserted, ' . $mapResult['skipped'] . ' skipped.';
                    if (!empty($mapResult['requirements_created'])) {
                        $msg .= ' Requirements auto-created: ' . $mapResult['requirements_created'] . '.';
                    }
                }
            } else {
                $msg = $result['error'];
                $msgType = 'danger';
            }
        }
        $csrfToken = $security->generateCSRFToken();
    }
}
