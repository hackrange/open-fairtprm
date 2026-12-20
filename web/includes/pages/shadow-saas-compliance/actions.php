<?php
// shadow-saas-compliance.php: POST handlers (CSRF checked): add a failing control to the risk register, and waive a
// failing control or revoke the waiver (admins and Cyber TPRM). Included in place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_risk') {
    $pfw  = (string)($_POST['framework'] ?? '');
    $pctl = (string)($_POST['control'] ?? '');
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('shadow-saas-posture.invalid_request');
    } elseif (!$canRisk) {
        http_response_code(403);
        $error = t('shadow-saas-cp.risk_forbidden');
    } elseif (!isset($cpFw[$pfw][$pctl]) || $cpFw[$pfw][$pctl]['status'] !== 'Fail') {
        // Re-validated server side: only a control that is failing right now.
        $error = t('shadow-saas-cp.risk_not_failing');
    } else {
        $title = cpRiskTitle($pfw, $pctl);
        $dup = $db->fetchOne("SELECT id, risk_ref FROM grc_risk_register WHERE title = :t AND status != 'closed' LIMIT 1", [':t' => $title]);
        if ($dup) {
            $error = t('shadow-saas-cp.risk_exists', $dup['risk_ref']);
        } else {
            $sevRank = ['High' => 3, 'Medium' => 2, 'Low' => 1];
            $worst = 0;
            $desc = [];
            $plan = [];
            foreach (array_keys($cpFw[$pfw][$pctl]['checks']) as $u) {
                $c = $cpChecks[$u];
                if (($c['status'] ?? '') !== 'Fail') continue;
                $worst = max($worst, $sevRank[$c['severity'] ?? ''] ?? 1);
                $desc[] = '- ' . $c['posture_check_id'] . ' (' . ($c['severity'] ?? '') . ', ' . ($c['tenant_name'] ?? '') . '): ' . $c['description']
                        . (!empty($c['risk_description']) ? "\n  " . cpPlain($c['risk_description']) : '');
                $m = json_decode((string)($c['mitigation_steps'] ?? ''), true);
                $mt = is_array($m) ? cpPlain(implode("\n", array_map(fn($x) => is_array($x) ? implode("\n", array_map('strval', array_filter($x, 'is_scalar'))) : (string)$x, $m['steps'] ?? $m))) : cpPlain($c['mitigation_steps'] ?? '');
                if ($mt !== '') $plan[] = $c['posture_check_id'] . ":\n" . $mt;
            }
            $likelihood = [3 => 'likely', 2 => 'possible', 1 => 'unlikely'][$worst] ?? 'possible';
            $impact     = [3 => 'major', 2 => 'moderate', 1 => 'minor'][$worst] ?? 'moderate';
            $score = ['likely' => 4, 'possible' => 3, 'unlikely' => 2][$likelihood] * ['major' => 4, 'moderate' => 3, 'minor' => 2][$impact];

            // Link the FairTPRM requirement and any internal controls mapped to it.
            $controlIds = [];
            $reqNote = '';
            $codes = CP_GRC_CODES[$pfw] ?? [];
            $ref = str_replace('|', ' ', $pctl);
            if ($codes) {
                $ph = [];
                $params = [':ref' => $ref];
                foreach ($codes as $i => $cd) { $ph[] = ":c{$i}"; $params[":c{$i}"] = $cd; }
                $reqs = $db->fetchAll(
                    'SELECT r.id, r.requirement_ref, f.name FROM grc_framework_requirements r JOIN grc_frameworks f ON f.id = r.framework_id
                      WHERE f.code IN (' . implode(',', $ph) . ') AND r.requirement_ref = :ref',
                    $params
                );
                if ($reqs) {
                    $reqNote = "\n\n" . t('shadow-saas-cp.risk_requirements') . ' ' . implode(', ', array_map(fn($r) => $r['name'] . ' ' . $r['requirement_ref'], $reqs));
                    $rph = [];
                    $rparams = [];
                    foreach ($reqs as $i => $r) { $rph[] = ":r{$i}"; $rparams[":r{$i}"] = (int)$r['id']; }
                    foreach ($db->fetchAll('SELECT DISTINCT control_id FROM grc_control_requirement_map WHERE requirement_id IN (' . implode(',', $rph) . ')', $rparams) as $cm) {
                        $controlIds[] = (int)$cm['control_id'];
                    }
                }
            }

            $last = $db->fetchOne("SELECT risk_ref FROM grc_risk_register WHERE risk_ref LIKE 'RSK-%' ORDER BY id DESC LIMIT 1");
            $riskRef = $last ? 'RSK-' . str_pad((int)substr($last['risk_ref'], 4) + 1, 3, '0', STR_PAD_LEFT) : 'RSK-001';
            $riskId = $db->insert('grc_risk_register', [
                'risk_ref'            => $riskRef,
                'title'               => mb_substr($title, 0, 500),
                'description'         => t('shadow-saas-cp.risk_description', cpLabel($pfw), $ref) . "\n\n" . implode("\n", $desc) . $reqNote,
                'risk_category'       => 'compliance',
                'likelihood'          => $likelihood,
                'impact'              => $impact,
                'inherent_risk_score' => $score,
                'residual_risk_score' => $score,
                'risk_treatment'      => 'mitigate',
                'treatment_plan'      => $plan ? implode("\n\n", $plan) : null,
                'control_ids'         => $controlIds ? implode(',', array_unique($controlIds)) : null,
                'status'              => 'identified',
                'created_by'          => (int)$user['id'],
            ]);
            $auth->audit($user['id'], 'shadow_saas_posture_risk', 'grc_risk_register', (int)$riskId, [
                'new' => ['risk_ref' => $riskRef, 'framework' => $pfw, 'control' => $pctl],
            ]);
            $success = t('shadow-saas-cp.risk_created', $riskRef);
        }
    }
}
// ---------------------------------------------------------------------------
// Waive a failing control (compensating control) / revoke that waiver.
// Same write rule as Posture waivers: administrators and Cyber TPRM.
// ---------------------------------------------------------------------------
$canWaive = $gripEnabled && ($isAdmin || $isCyberTPRM);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['waive_control', 'revoke_control_waiver'], true)) {
    $wfw  = (string)($_POST['framework'] ?? '');
    $wctl = (string)($_POST['control'] ?? '');
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('shadow-saas-posture.invalid_request');
    } elseif (!$canWaive) {
        $error = t('shadow-saas-cp.waive_forbidden');
    } elseif ($_POST['action'] === 'waive_control') {
        $in = GripService::validateWaiverInput((string)($_POST['justification'] ?? ''), (string)($_POST['expires_at'] ?? ''));
        if (!isset($cpFw[$wfw][$wctl])) {
            $error = t('shadow-saas-cp.risk_not_failing');
        } elseif ($cpFw[$wfw][$wctl]['status'] !== 'Fail') {
            // Re-validated server side: only a control failing right now.
            $error = !empty($cpFw[$wfw][$wctl]['waiver']) ? t('shadow-saas-waiver.already_waived') : t('shadow-saas-cp.waive_not_failing');
        } elseif (isset($in['error'])) {
            $error = t('shadow-saas-waiver.' . $in['error'], GripService::WAIVER_JUSTIFICATION_MIN);
        } else {
            $grip->addWaivers('control', cpFwKey($wfw), [['key' => GripService::controlKey($wctl), 'label' => cpLabel($wfw) . ' ' . str_replace('|', ' ', $wctl)]], $in['justification'], $in['expires'], (int)$user['id']);
            $auth->audit($user['id'], 'shadow_saas_control_waive', 'shadow_saas_grip_waivers', null, ['new' => [
                'framework' => $wfw, 'control' => $wctl, 'expires_at' => $in['expires'], 'justification' => $in['justification'],
            ]]);
            redirect('shadow-saas-compliance.php?' . http_build_query(['framework' => $wfw, 'cpw' => 'waived']));
        }
    } else {
        $row = $grip->revokeWaiver((int)($_POST['waiver_id'] ?? 0), (int)$user['id'], (string)($_POST['revoke_reason'] ?? ''), 'control');
        if (!$row) {
            $error = t('shadow-saas-waiver.not_found');
        } else {
            $auth->audit($user['id'], 'shadow_saas_control_waiver_revoke', 'shadow_saas_grip_waivers', (int)$row['id'], ['new' => ['framework' => $wfw, 'control' => $wctl]]);
            redirect('shadow-saas-compliance.php?' . http_build_query(['framework' => $wfw, 'cpw' => 'revoked']));
        }
    }
}
