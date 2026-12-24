<?php
// grc-framework-report.php: The framework and assessment, requirement conformity counts, evidence per response and the
// risk heatmap. Included in place; runs in the page's scope.
$canDownload = $isAdmin || $isCyberGRC || $isAuditor;

$frameworkId = isset($_GET['framework_id']) ? (int)$_GET['framework_id'] : 0;
$assessmentId = isset($_GET['assessment_id']) ? (int)$_GET['assessment_id'] : 0;

if ($frameworkId <= 0 || $assessmentId <= 0) {
    header('Location: grc-frameworks.php');
    exit;
}

$grc = GRCService::getInstance();
$uas = UnifiedAssessmentService::getInstance();

$framework = $grc->getFramework($frameworkId);
$assessment = $uas->getAssessment($assessmentId);

if (!$framework || !$assessment || $assessment['status'] === 'archived') {
    header('Location: grc-frameworks.php');
    exit;
}

// Load scope name
$scopeName = '';
if (!empty($assessment['scope_id'])) {
    $scope = $db->fetchOne('SELECT name FROM grc_scopes WHERE id = :id', [':id' => $assessment['scope_id']]);
    $scopeName = $scope ? $scope['name'] : '';
}

// Load all framework requirements with mapped questions and assessment responses
$rows = $db->fetchAll(
    "SELECT fr.id as req_id, fr.requirement_ref, fr.title as req_title, fr.description as req_description,
            fr.guidance as req_guidance, fr.parent_id, fr.sort_order as req_sort,
            q.id as question_id, q.question_ref, q.question_text, q.guidance as question_guidance,
            q.maturity_1_desc, q.maturity_2_desc, q.maturity_3_desc, q.maturity_4_desc,
            r.id as response_id, r.maturity_rating, r.conformity_status, r.notes,
            r.validation_status, r.validation_notes, r.assessed_at,
            assessor.full_name as assessor_name,
            validator.full_name as validator_name, r.validated_at,
            qfm.mapping_strength
     FROM grc_framework_requirements fr
     LEFT JOIN grc_question_framework_map qfm ON qfm.requirement_id = fr.id AND qfm.framework_id = fr.framework_id
     LEFT JOIN grc_unified_questions q ON q.id = qfm.question_id
     LEFT JOIN grc_assessment_responses r ON r.question_id = q.id AND r.assessment_id = :aid
     LEFT JOIN users assessor ON assessor.id = r.assessor_user_id
     LEFT JOIN users validator ON validator.id = r.validated_by
     WHERE fr.framework_id = :fid
     ORDER BY fr.sort_order, fr.id, q.question_ref",
    [':aid' => $assessmentId, ':fid' => $frameworkId]
);

// Load evidence for all responses in this assessment
$evidenceByResponse = [];
if (!empty($rows)) {
    $responseIds = array_filter(array_unique(array_column($rows, 'response_id')));
    if (!empty($responseIds)) {
        $placeholders = implode(',', array_fill(0, count($responseIds), '?'));
        $evRows = $db->fetchAll(
            "SELECT are.response_id, e.id as evidence_id, e.evidence_ref, e.title, e.file_name, e.evidence_type, e.file_size
             FROM grc_assessment_response_evidence are
             JOIN grc_evidence e ON e.id = are.evidence_id
             WHERE are.response_id IN ($placeholders)
             ORDER BY e.evidence_ref",
            array_values($responseIds)
        );
        foreach ($evRows as $ev) {
            $evidenceByResponse[(int)$ev['response_id']][] = $ev;
        }
    }
}

// Group rows by requirement
$requirements = [];
foreach ($rows as $row) {
    $reqId = (int)$row['req_id'];
    if (!isset($requirements[$reqId])) {
        $requirements[$reqId] = [
            'req_id' => $reqId,
            'requirement_ref' => $row['requirement_ref'],
            'req_title' => $row['req_title'],
            'req_description' => $row['req_description'],
            'req_guidance' => $row['req_guidance'],
            'parent_id' => $row['parent_id'],
            'questions' => [],
        ];
    }
    if (!empty($row['question_id'])) {
        $respId = $row['response_id'] ? (int)$row['response_id'] : null;
        $requirements[$reqId]['questions'][] = [
            'question_ref' => $row['question_ref'],
            'question_text' => $row['question_text'],
            'question_guidance' => $row['question_guidance'],
            'maturity_rating' => $row['maturity_rating'],
            'maturity_1_desc' => $row['maturity_1_desc'],
            'maturity_2_desc' => $row['maturity_2_desc'],
            'maturity_3_desc' => $row['maturity_3_desc'],
            'maturity_4_desc' => $row['maturity_4_desc'],
            'conformity_status' => $row['conformity_status'],
            'notes' => $row['notes'],
            'validation_status' => $row['validation_status'],
            'validation_notes' => $row['validation_notes'],
            'assessor_name' => $row['assessor_name'],
            'validator_name' => $row['validator_name'],
            'assessed_at' => $row['assessed_at'],
            'validated_at' => $row['validated_at'],
            'mapping_strength' => $row['mapping_strength'],
            'evidence' => $respId ? ($evidenceByResponse[$respId] ?? []) : [],
        ];
    }
}

// Compute summary stats
$totalReqs = count($requirements);
$conformingReqs = 0;
$partialReqs = 0;
$nonConformingReqs = 0;
$naReqs = 0;
$notAssessedReqs = 0;
$unmappedReqs = 0;   // requirements no question is mapped to; they count as not assessed

foreach ($requirements as $req) {
    if (empty($req['questions'])) {
        $unmappedReqs++;
        $notAssessedReqs++;
        continue;
    }
    // Use the best conformity status among mapped questions
    $bestStatus = 'not_assessed';
    $statusRank = ['conforming' => 4, 'partial' => 3, 'non_conforming' => 2, 'not_applicable' => 1, 'not_assessed' => 0];
    foreach ($req['questions'] as $q) {
        $s = $q['conformity_status'] ?? 'not_assessed';
        if (($statusRank[$s] ?? 0) > ($statusRank[$bestStatus] ?? 0)) {
            $bestStatus = $s;
        }
    }
    if ($bestStatus === 'conforming') $conformingReqs++;
    elseif ($bestStatus === 'partial') $partialReqs++;
    elseif ($bestStatus === 'non_conforming') $nonConformingReqs++;
    elseif ($bestStatus === 'not_applicable') $naReqs++;
    else $notAssessedReqs++;
}

$applicableReqs = $totalReqs - $naReqs;
$compliancePct = $applicableReqs > 0 ? round((($conformingReqs + $partialReqs * 0.5) / $applicableReqs) * 100, 1) : 0;

$statusLabels = [
    'conforming' => [t('grc-framework-report.status_conforming'), '#059669', '#d1fae5'],
    'partial' => [t('grc-framework-report.status_partial'), '#d97706', '#fef3c7'],
    'non_conforming' => [t('grc-framework-report.status_non_conforming'), '#dc2626', '#fee2e2'],
    'not_applicable' => [t('grc-framework-report.status_na'), '#6b7280', '#f3f4f6'],
    'not_assessed' => [t('grc-framework-report.status_not_assessed'), '#9ca3af', '#f9fafb'],
];

$validationLabels = [
    'validated' => [t('grc-framework-report.val_validated'), '#059669', '#d1fae5'],
    'rejected' => [t('grc-framework-report.val_rejected'), '#dc2626', '#fee2e2'],
    'needs_review' => [t('grc-framework-report.val_needs_review'), '#d97706', '#fef3c7'],
    'pending' => [t('grc-framework-report.val_pending'), '#9ca3af', '#f3f4f6'],
];

$typeLabels = [
    'initial' => t('grc-framework-report.type_initial'),
    'periodic' => t('grc-framework-report.type_periodic'),
    'targeted' => t('grc-framework-report.type_targeted'),
    'pre_audit' => t('grc-framework-report.type_pre_audit'),
    'certification' => t('grc-framework-report.type_certification'),
];

$assessmentStatusLabels = [
    'draft' => [t('grc-framework-report.astatus_draft'), '#6b7280'],
    'in_progress' => [t('grc-framework-report.astatus_in_progress'), '#3b82f6'],
    'under_review' => [t('grc-framework-report.astatus_under_review'), '#d97706'],
    'completed' => [t('grc-framework-report.astatus_completed'), '#059669'],
    'archived' => [t('grc-framework-report.astatus_archived'), '#9ca3af'],
];

// Risk heat map: the open risks of this framework only. A risk belongs to it through a linked control that is mapped
// to one of its requirements, or through a question of it named in the title or description ("[AC-01]", "AC-01: ...").
$rc = getRiskConfig();
$fwControls = array_flip(array_map('intval', array_column($db->fetchAll(
    'SELECT DISTINCT crm.control_id FROM grc_control_requirement_map crm
     JOIN grc_framework_requirements fr ON fr.id = crm.requirement_id WHERE fr.framework_id = :fid', [':fid' => $frameworkId]), 'control_id')));
$fwQuestions = array_flip(array_filter(array_column($rows, 'question_ref')));
$riskOfFramework = function (array $risk) use ($fwControls, $fwQuestions): bool {
    preg_match_all('/\d+/', (string)$risk['control_ids'], $ids);
    if (array_intersect_key(array_flip(array_map('intval', $ids[0])), $fwControls)) return true;
    preg_match_all('/\[([A-Z]+-\d+)\]/', $risk['title'] . ' ' . $risk['description'], $refs);
    if (preg_match('/^([A-Z]+-\d+):/', $risk['title'], $lead)) $refs[1][] = $lead[1];
    return (bool)array_intersect_key(array_flip($refs[1]), $fwQuestions);
};
$likelihoodNumeric = ['rare' => 1, 'unlikely' => 2, 'possible' => 3, 'likely' => 4, 'almost_certain' => 5];
$impactNumeric = ['insignificant' => 1, 'minor' => 2, 'moderate' => 3, 'major' => 4, 'catastrophic' => 5];
$fwRisks = array_filter($db->fetchAll(
    'SELECT likelihood, impact, title, description, control_ids FROM grc_risk_register WHERE status != :s', [':s' => 'closed']), $riskOfFramework);
$heatmapData = [];
for ($hl = 1; $hl <= 5; $hl++) {
    for ($hi = 1; $hi <= 5; $hi++) {
        $heatmapData[$hl][$hi] = 0;
    }
}
foreach ($fwRisks as $hr) {
    $hlNum = $likelihoodNumeric[$hr['likelihood'] ?? 'possible'] ?? 3;
    $hiNum = $impactNumeric[$hr['impact'] ?? 'moderate'] ?? 3;
    $heatmapData[$hlNum][$hiNum]++;
}
$heatmapTotal = count($fwRisks);

