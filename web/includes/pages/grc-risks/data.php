<?php
// grc-risks.php: The risk list and detail, control lookup and the heatmap. Included in place; runs in the page's scope.
// Generate CSRF token for GET requests (POST handler above generates its own after validation)
if (!isset($csrfToken)) {
    $csrfToken = $security->generateCSRFToken();
}

// Load risks: a contributor reads the ones they own and no others
$ownWhere = $ownOnly ? ' AND r.owner_user_id = :me' : '';
$ownParams = $ownOnly ? [':me' => (int)$user['id']] : [];
$risks = $db->fetchAll(
    'SELECT r.*, u.full_name as owner_name
     FROM grc_risk_register r
     LEFT JOIN users u ON u.id = r.owner_user_id
     WHERE 1=1' . $ownWhere . '
     ORDER BY r.inherent_risk_score DESC, r.risk_ref',
    $ownParams
);

// Detail/Edit view
$viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$riskDetail = null;
$riskControls = [];

if ($viewId > 0 || $editId > 0) {
    $rid = $viewId > 0 ? $viewId : $editId;
    $riskDetail = $db->fetchOne(
        'SELECT r.*, u.full_name as owner_name
         FROM grc_risk_register r
         LEFT JOIN users u ON u.id = r.owner_user_id
         WHERE r.id = :id' . $ownWhere,
        [':id' => $rid] + $ownParams
    );
    if (!$riskDetail) {
        http_response_code(404);
        $viewId = $editId = 0;
        $msg = t('grc-risks.risk_not_found');
        $msgType = 'danger';
    }
    if ($riskDetail && !empty($riskDetail['control_ids'])) {
        $cids = array_filter(array_map('intval', explode(',', $riskDetail['control_ids'])));
        if (!empty($cids)) {
            $placeholders = implode(',', $cids);
            $riskControls = $db->fetchAll(
                "SELECT id, control_ref, title, implementation_status
                 FROM grc_internal_controls
                 WHERE id IN ($placeholders)
                 ORDER BY control_ref"
            );
        }
    }
}

$allControls = $db->fetchAll('SELECT id, control_ref, title FROM grc_internal_controls WHERE is_active = 1 ORDER BY control_ref');

// Build control lookup map for search
$controlMap = [];
foreach ($allControls as $ac) {
    $controlMap[(int)$ac['id']] = $ac['control_ref'] . ' - ' . $ac['title'];
}
$users_list = $db->fetchAll(
    "SELECT DISTINCT u.id, u.full_name
     FROM users u
     JOIN user_acl_groups uag ON uag.user_id = u.id
     JOIN acl_groups ag ON ag.id = uag.group_id
     WHERE u.is_active = 1
       AND ag.group_name IN ('administrator', 'cyber_grc', 'grc_contributors')
     ORDER BY u.full_name"
);

// A new risk started from a gap: fill the form from the question and its answer
if (isset($_GET['new']) && !$readOnly && $editId === 0 && !empty($_GET['question'])) {
    $gap = UnifiedAssessmentService::getInstance()->getResponse((int)($_GET['assessment'] ?? 0), (int)$_GET['question']);
    if ($gap) {
        $severe = $gap['conformity_status'] === 'non_conforming';
        $riskDetail = [
            'title' => mb_substr($gap['question_ref'] . ': ' . $gap['question_text'], 0, 500),
            'description' => trim((string)$gap['notes'] . "\nSource: Assessment question [" . $gap['question_ref'] . ']'),
            'likelihood' => $severe ? 'likely' : 'possible',
            'impact' => $severe ? 'major' : 'moderate',
        ];
    }
}

// The present owner stays in the list even when they are not in those groups any more, so saving keeps them
if (!empty($riskDetail['owner_user_id']) && !in_array($riskDetail['owner_user_id'], array_column($users_list, 'id'))) {
    $users_list[] = ['id' => $riskDetail['owner_user_id'], 'full_name' => $riskDetail['owner_name'] ?? '#' . $riskDetail['owner_user_id']];
}

// Build heatmap data (5x5 grid) using likelihood/impact enums
$heatmapData = [];
for ($l = 1; $l <= 5; $l++) {
    for ($i = 1; $i <= 5; $i++) {
        $heatmapData[$l][$i] = 0;
    }
}
foreach ($risks as $r) {
    $lNum = $likelihoodNumeric[$r['likelihood'] ?? 'possible'] ?? 3;
    $iNum = $impactNumeric[$r['impact'] ?? 'moderate'] ?? 3;
    $heatmapData[$lNum][$iNum]++;
}

$currentPage = 'grc_risks';
$showForm = isset($_GET['new']) || $editId > 0;

// Helper: get selected control IDs from risk detail
$selectedControlIds = [];
if ($riskDetail && !empty($riskDetail['control_ids'])) {
    $selectedControlIds = array_filter(array_map('intval', explode(',', $riskDetail['control_ids'])));
}
