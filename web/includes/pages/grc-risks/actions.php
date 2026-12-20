<?php
// grc-risks.php: POST actions on risks: create, update (with residual score) and delete. Included in place; runs in the
// page's scope.
// POST handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$readOnly) {
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $msg = t('grc-risks.invalid_csrf');
        $msgType = 'danger';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create_risk') {
            $title = trim($_POST['title'] ?? '');
            if ($title !== '') {
                $last = $db->fetchOne("SELECT risk_ref FROM grc_risk_register WHERE risk_ref LIKE 'RSK-%' ORDER BY id DESC LIMIT 1");
                $ref = $last ? 'RSK-' . str_pad((int)substr($last['risk_ref'], 4) + 1, 3, '0', STR_PAD_LEFT) : 'RSK-001';

                $likelihood = $_POST['likelihood'] ?? 'possible';
                $impact = $_POST['impact'] ?? 'moderate';
                $lNum = $likelihoodNumeric[$likelihood] ?? 3;
                $iNum = $impactNumeric[$impact] ?? 3;
                $inherentScore = $lNum * $iNum;
                $residualScore = isset($_POST['residual_risk_score']) && $_POST['residual_risk_score'] !== '' ? (float)$_POST['residual_risk_score'] : $inherentScore;

                // Build control_ids as comma-separated string
                $controlIdStr = null;
                if (!empty($_POST['control_ids'])) {
                    $controlIds = is_array($_POST['control_ids']) ? $_POST['control_ids'] : [$_POST['control_ids']];
                    $controlIds = array_filter(array_map('intval', $controlIds));
                    if (!empty($controlIds)) {
                        $controlIdStr = implode(',', $controlIds);
                    }
                }

                $db->insert('grc_risk_register', [
                    'risk_ref' => $ref,
                    'title' => $title,
                    'description' => trim($_POST['description'] ?? '') ?: null,
                    'risk_category' => $_POST['risk_category'] ?? 'compliance',
                    'likelihood' => $likelihood,
                    'impact' => $impact,
                    'inherent_risk_score' => $inherentScore,
                    'residual_risk_score' => $residualScore,
                    'risk_treatment' => $_POST['risk_treatment'] ?? 'mitigate',
                    'treatment_plan' => trim($_POST['treatment_plan'] ?? '') ?: null,
                    'owner_user_id' => !empty($_POST['owner_user_id']) ? (int)$_POST['owner_user_id'] : null,
                    'control_ids' => $controlIdStr,
                    'status' => $_POST['status'] ?? 'identified',
                    'review_date' => !empty($_POST['review_date']) ? $_POST['review_date'] : null,
                    'created_by' => (int)$user['id'],
                ]);

                $msg = t('grc-risks.risk_created');
                $msgType = 'success';
            } else {
                $msg = t('grc-risks.title_required');
                $msgType = 'danger';
            }
        } elseif ($action === 'delete_risk') {
            $riskId = (int)($_POST['risk_id'] ?? 0);
            if ($riskId > 0) {
                $risk = $db->fetchOne('SELECT id FROM grc_risk_register WHERE id = :id', [':id' => $riskId]);
                if ($risk) {
                    $db->delete('grc_risk_register', 'id = :id', [':id' => $riskId]);
                    $msg = t('grc-risks.risk_deleted');
                    $msgType = 'success';
                } else {
                    $msg = t('grc-risks.risk_not_found');
                    $msgType = 'danger';
                }
            }
        } elseif ($action === 'update_risk') {
            $riskId = (int)($_POST['risk_id'] ?? 0);
            if ($riskId > 0) {
                $likelihood = $_POST['likelihood'] ?? 'possible';
                $impact = $_POST['impact'] ?? 'moderate';
                $lNum = $likelihoodNumeric[$likelihood] ?? 3;
                $iNum = $impactNumeric[$impact] ?? 3;
                $inherentScore = $lNum * $iNum;
                $residualScore = isset($_POST['residual_risk_score']) && $_POST['residual_risk_score'] !== '' ? (float)$_POST['residual_risk_score'] : $inherentScore;

                $controlIdStr = null;
                if (!empty($_POST['control_ids'])) {
                    $controlIds = is_array($_POST['control_ids']) ? $_POST['control_ids'] : [$_POST['control_ids']];
                    $controlIds = array_filter(array_map('intval', $controlIds));
                    if (!empty($controlIds)) {
                        $controlIdStr = implode(',', $controlIds);
                    }
                }

                $db->update('grc_risk_register', [
                    'title' => trim($_POST['title'] ?? ''),
                    'description' => trim($_POST['description'] ?? '') ?: null,
                    'risk_category' => $_POST['risk_category'] ?? 'compliance',
                    'likelihood' => $likelihood,
                    'impact' => $impact,
                    'inherent_risk_score' => $inherentScore,
                    'residual_risk_score' => $residualScore,
                    'risk_treatment' => $_POST['risk_treatment'] ?? 'mitigate',
                    'treatment_plan' => trim($_POST['treatment_plan'] ?? '') ?: null,
                    'owner_user_id' => !empty($_POST['owner_user_id']) ? (int)$_POST['owner_user_id'] : null,
                    'control_ids' => $controlIdStr,
                    'status' => $_POST['status'] ?? 'identified',
                    'review_date' => !empty($_POST['review_date']) ? $_POST['review_date'] : null,
                ], 'id = :id', [':id' => $riskId]);

                $msg = t('grc-risks.risk_updated');
                $msgType = 'success';
            }
        }
        $csrfToken = $security->generateCSRFToken();
    }
}

