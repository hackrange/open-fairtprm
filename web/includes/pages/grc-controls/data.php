<?php
// grc-controls.php: Filters, the control list and detail, test attestations, evidence, requirements, questions, owners.
// Included in place; runs in the page's scope.
// Generate CSRF token for GET requests (POST handler above generates its own after validation)
if (!isset($csrfToken)) {
    $csrfToken = $security->generateCSRFToken();
}

// Filters
$filters = [];
if (!empty($_GET['status'])) $filters['status'] = $_GET['status'];
if (!empty($_GET['type'])) $filters['type'] = $_GET['type'];
if (!empty($_GET['framework_id'])) $filters['framework_id'] = (int)$_GET['framework_id'];
if (!empty($_GET['search'])) $filters['search'] = $_GET['search'];

$controls = $grc->getControls($filters);
$frameworks = $grc->getFrameworks();

// Detail view
$viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$controlDetail = null;
if ($viewId > 0) {
    $controlDetail = $grc->getControl($viewId);
} elseif ($editId > 0 && !$readOnly) {
    $controlDetail = $grc->getControl($editId);
}

// Control test attestations (written by integrations over the API; read-only here).
// Newest first, capped at 100 like GET /api/v2/grc/controls/{id}/tests.
$controlTests = [];
$controlTestsTotal = 0;
$ctestEvidenceIds = [];
if ($viewId > 0 && $controlDetail) {
    $controlTests = $db->fetchAll(
        'SELECT id, source, external_ref, tested_at, tested_by, what_tested, expected_result,
                outcome, result, failure_reason, next_test_due, evidence_id
           FROM grc_control_tests WHERE control_id = :cid
          ORDER BY tested_at DESC, id DESC LIMIT 100',
        [':cid' => $viewId]
    );
    $controlTestsTotal = (int)($db->fetchOne('SELECT COUNT(*) AS c FROM grc_control_tests WHERE control_id = :cid', [':cid' => $viewId])['c'] ?? 0);
    $ctestEvidenceIds = array_map('intval', array_column($db->fetchAll(
        'SELECT evidence_id FROM grc_control_tests WHERE control_id = :cid AND evidence_id IS NOT NULL', [':cid' => $viewId]), 'evidence_id'));
}

// Newest test per listed control, for the list's Last test column.
$lastTests = [];
if (!$viewId && $controls) {
    foreach ($db->fetchAll(
        'SELECT t.control_id, t.result, t.tested_at FROM grc_control_tests t
          WHERE NOT EXISTS (SELECT 1 FROM grc_control_tests n WHERE n.control_id = t.control_id
                AND (n.tested_at > t.tested_at OR (n.tested_at = t.tested_at AND n.id > t.id)))') as $lt) {
        $lastTests[(int)$lt['control_id']] = $lt;
    }
}

/** "From open-ctem" style label for a test's source system. */
function grcControlTestSourceLabel(string $source): string {
    return t('grc-controls.test_from_source', in_array($source, ['open-ctem', 'open_ctem'], true) ? 'open-ctem' : $source);
}

/** True when a next-test-due date (DATE or DATETIME) is before today. */
function grcControlTestOverdue(?string $due): bool {
    return $due !== null && $due !== '' && substr($due, 0, 10) < date('Y-m-d');
}

// Get available evidence for linking (not already linked to this control)
$availableEvidence = [];
if ($viewId > 0 && $controlDetail) {
    $availableEvidence = $db->fetchAll(
        'SELECT e.id, e.evidence_ref, e.title, e.evidence_type, e.status
         FROM grc_evidence e
         WHERE e.id NOT IN (
             SELECT ecm.evidence_id FROM grc_evidence_control_map ecm WHERE ecm.control_id = :cid
         )
         ORDER BY e.evidence_ref',
        [':cid' => $viewId]
    );
}

// Get all requirements for mapping dropdown
$allRequirements = [];
foreach ($frameworks as $fw) {
    $reqs = $grc->getAllRequirements((int)$fw['id']);
    foreach ($reqs as $r) {
        $allRequirements[] = [
            'id' => $r['id'],
            'label' => $fw['code'] . ' - ' . $r['requirement_ref'] . ': ' . $r['title'],
        ];
    }
}

// Get questions with their strong/exact framework mappings for typeahead
$questionMappings = $db->fetchAll(
    "SELECT q.id as question_id, q.question_ref, q.question_text, q.domain_id,
            d.domain_code, f.code as framework_code, r.id as requirement_id,
            r.requirement_ref, r.title as requirement_title, qfm.mapping_strength
     FROM grc_unified_questions q
     JOIN grc_security_domains d ON d.id = q.domain_id
     JOIN grc_question_framework_map qfm ON qfm.question_id = q.id
     JOIN grc_framework_requirements r ON r.id = qfm.requirement_id
     JOIN grc_frameworks f ON f.id = qfm.framework_id
     WHERE qfm.mapping_strength IN ('exact', 'strong')
     ORDER BY q.question_ref, f.code"
);
$questionData = [];
foreach ($questionMappings as $qm) {
    $qid = $qm['question_ref'];
    if (!isset($questionData[$qid])) {
        $questionData[$qid] = [
            'ref' => $qm['question_ref'],
            'text' => $qm['question_text'],
            'domain' => $qm['domain_code'],
            'reqs' => [],
        ];
    }
    $questionData[$qid]['reqs'][] = [
        'id' => (int)$qm['requirement_id'],
        'fw' => $qm['framework_code'],
        'ref' => $qm['requirement_ref'],
        'title' => $qm['requirement_title'],
        'strength' => $qm['mapping_strength'],
    ];
}
$questionDataList = array_values($questionData);

// Get users for owner dropdown
$users = $db->fetchAll('SELECT DISTINCT u.id, u.full_name FROM users u INNER JOIN user_acl_groups uag ON uag.user_id = u.id INNER JOIN acl_groups ag ON ag.id = uag.group_id WHERE u.is_active = 1 AND ag.group_name IN (\'administrator\', \'cyber_grc\') ORDER BY u.full_name');
// The present owner stays in the list even when they are not in those groups any more, so saving keeps them
if (!empty($controlDetail['owner_user_id']) && !in_array($controlDetail['owner_user_id'], array_column($users, 'id'))) {
    $users[] = ['id' => $controlDetail['owner_user_id'], 'full_name' => $controlDetail['owner_name'] ?? '#' . $controlDetail['owner_user_id']];
}

$currentPage = 'grc_controls';
$showForm = isset($_GET['new']) || $editId > 0;
