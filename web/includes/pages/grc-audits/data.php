<?php
// grc-audits.php: Load the page data: AI flag, filters, audit list, audit detail, editing state, framework
// requirements. Included in place; runs in the page's scope.
// Check if AI is enabled for conditional UI features
require_once __DIR__ . '/../../classes/AIPlatformService.php';
$aiEnabled = AIPlatformService::getInstance()->isEnabled();

// Load data
$frameworks = $grc->getFrameworks();
// The list filter offers frameworks that have an audit; the form offers those with requirements to assess.
$auditedFrameworks = array_flip(array_column($db->fetchAll('SELECT DISTINCT framework_id FROM grc_audits WHERE framework_id IS NOT NULL'), 'framework_id'));
$loadedFrameworks = array_flip(array_column($db->fetchAll('SELECT DISTINCT framework_id FROM grc_framework_requirements'), 'framework_id'));
$users_list = $db->fetchAll('SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name');
$scopes = $grc->getScopes();

// Filters
$auditWhere = ['1=1'];
$auditParams = [];
if (!empty($_GET['status'])) {
    $auditWhere[] = 'a.status = :status';
    $auditParams[':status'] = $_GET['status'];
}
if (!empty($_GET['framework_id'])) {
    $auditWhere[] = 'a.framework_id = :fid';
    $auditParams[':fid'] = (int)$_GET['framework_id'];
}

$audits = $db->fetchAll(
    'SELECT a.*, f.code as framework_code, f.name as framework_name,
            u.full_name as lead_auditor_name,
            gs.name as scope_name,
            (SELECT COUNT(*) FROM grc_audit_findings af WHERE af.audit_id = a.id) as finding_count,
            (SELECT COUNT(*) FROM grc_audit_findings af WHERE af.audit_id = a.id AND af.status IN ("open","in_remediation")) as open_findings
     FROM grc_audits a
     LEFT JOIN grc_frameworks f ON f.id = a.framework_id
     LEFT JOIN users u ON u.id = a.lead_auditor_user_id
     LEFT JOIN grc_scopes gs ON gs.id = a.scope_id
     WHERE ' . implode(' AND ', $auditWhere) . '
     ORDER BY a.created_at DESC',
    $auditParams
);

// Detail view
$viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$auditDetail = null;
$findings = [];
$evidenceRequests = [];
$auditArtifacts = [];
$ctemReady = false;
$ctemControls = [];
$remediationPlans = [];
if ($viewId > 0) {
    $auditDetail = $db->fetchOne(
        'SELECT a.*, f.code as framework_code, f.name as framework_name, u.full_name as lead_auditor_name, gs.name as scope_name
         FROM grc_audits a
         LEFT JOIN grc_frameworks f ON f.id = a.framework_id
         LEFT JOIN users u ON u.id = a.lead_auditor_user_id
         LEFT JOIN grc_scopes gs ON gs.id = a.scope_id
         WHERE a.id = :id',
        [':id' => $viewId]
    );
    if ($auditDetail) {
        $findings = $db->fetchAll(
            'SELECT af.*, ic.control_ref, ic.title as control_title,
                    fr.requirement_ref, fr.title as requirement_title,
                    u.full_name as assigned_to_name
             FROM grc_audit_findings af
             LEFT JOIN grc_internal_controls ic ON ic.id = af.control_id
             LEFT JOIN grc_framework_requirements fr ON fr.id = af.requirement_id
             LEFT JOIN users u ON u.id = af.assigned_to
             WHERE af.audit_id = :aid
             ORDER BY FIELD(af.severity, "critical", "high", "medium", "low", "informational"), af.created_at DESC',
            [':aid' => $viewId]
        );
        $evidenceRequests = $db->fetchAll(
            'SELECT er.*, u.full_name as assigned_to_name, ru.full_name as requested_by_name
             FROM grc_audit_evidence_requests er
             LEFT JOIN users u ON u.id = er.assigned_to
             LEFT JOIN users ru ON ru.id = er.requested_by
             WHERE er.audit_id = :aid
             ORDER BY er.created_at DESC',
            [':aid' => $viewId]
        );
        $auditArtifacts = $db->fetchAll(
            'SELECT a.id, a.artifact_type, a.title, a.file_format, a.file_size, a.generated_at, a.notes, u.full_name AS generated_by_name
               FROM grc_audit_artifacts a LEFT JOIN users u ON u.id = a.generated_by
              WHERE a.audit_id = :aid ORDER BY a.generated_at DESC', [':aid' => $viewId]);
        $ctemSvc = new OpenCtemEvidenceService();
        $ctemReady = $ctemSvc->isConfigured();
        $ctemControls = $ctemReady ? array_flip($ctemSvc->ctemBackedControlIds()) : [];
        // Get remediation plans for findings in this audit
        $findingIds = array_column($findings, 'id');
        if (!empty($findingIds)) {
            $placeholders = implode(',', array_fill(0, count($findingIds), '?'));
            $remediationPlans = $db->fetchAll(
                "SELECT rp.*, u.full_name as assigned_to_name
                 FROM grc_remediation_plans rp
                 LEFT JOIN users u ON u.id = rp.assigned_to
                 WHERE rp.finding_id IN ($placeholders)
                 ORDER BY rp.planned_completion ASC",
                array_values($findingIds)
            );
        }

        // Load framework requirements and their assessments for this audit
        $frameworkRequirements = [];
        $requirementAssessments = [];
        if (!empty($auditDetail['framework_id'])) {
            $frameworkRequirements = $db->fetchAll(
                'SELECT fr.id, fr.requirement_ref, fr.title, fr.description, fr.is_required
                 FROM grc_framework_requirements fr
                 WHERE fr.framework_id = :fid
                 ORDER BY fr.sort_order, fr.requirement_ref',
                [':fid' => (int)$auditDetail['framework_id']]
            );

            $assessmentRows = $db->fetchAll(
                'SELECT ara.*, u.full_name as assessor_name
                 FROM grc_audit_requirement_assessments ara
                 LEFT JOIN users u ON u.id = ara.assessor_user_id
                 WHERE ara.audit_id = :aid',
                [':aid' => $viewId]
            );
            foreach ($assessmentRows as $ar) {
                $requirementAssessments[(int)$ar['requirement_id']] = $ar;
            }
        }
    }
}

// Edit mode
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editAudit = null;
if ($editId > 0 && !$readOnly) {
    $editAudit = $db->fetchOne('SELECT * FROM grc_audits WHERE id = :id', [':id' => $editId]);
}
// The present lead stays in the list after the account is turned off; otherwise saving would clear the field
$leadChoices = $users_list;
$leadId = (int)($editAudit['lead_auditor_user_id'] ?? 0);
if ($leadId > 0 && !in_array($leadId, array_map('intval', array_column($users_list, 'id')), true)) {
    $lead = $db->fetchOne('SELECT id, full_name FROM users WHERE id = :id', [':id' => $leadId]);
    if ($lead) $leadChoices[] = $lead;
}

$allControls = $db->fetchAll('SELECT id, control_ref, title FROM grc_internal_controls WHERE is_active = 1 ORDER BY control_ref');

// Load framework requirements for finding dropdown
$findingRequirements = [];
$activeFrameworkId = isset($auditDetail['framework_id']) ? $auditDetail['framework_id'] : (isset($editAudit['framework_id']) ? $editAudit['framework_id'] : null);
if ($activeFrameworkId) {
    $findingRequirements = $db->fetchAll(
        'SELECT id, requirement_ref, title FROM grc_framework_requirements WHERE framework_id = :fid ORDER BY sort_order, requirement_ref',
        [':fid' => (int)$activeFrameworkId]
    );
}
