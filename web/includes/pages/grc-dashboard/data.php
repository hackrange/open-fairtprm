<?php
// grc-dashboard.php: Filters (year, audit, scope), framework status, monitors, policies and the dashboard counts.
// Included in place; runs in the page's scope.
$readOnly = $isAuditor && !$isAdmin && !$isCyberGRC;

// Load GRC data
$grc = GRCService::getInstance();
$db = Database::getInstance();
$stats = $grc->getDashboardStats();
$allFrameworks = $grc->getFrameworks();
$scopes = $grc->getScopes();

// Year, Scope & Audit filters
$currentYear = (int)date('Y');
$filterYear = isset($_GET['year']) ? (int)$_GET['year'] : $currentYear;
$filterScopeId = isset($_GET['scope']) ? (int)$_GET['scope'] : 0;
$filterAuditId = isset($_GET['audit']) ? (int)$_GET['audit'] : 0;

// Available years from audits
$availableYears = [];
try {
    $yearRows = $db->fetchAll('SELECT DISTINCT YEAR(COALESCE(planned_start, created_at)) as audit_year FROM grc_audits WHERE framework_id IS NOT NULL ORDER BY audit_year DESC');
    foreach ($yearRows as $yr) $availableYears[] = (int)$yr['audit_year'];
} catch (Exception $e) { $availableYears = [$currentYear]; }
if (!in_array($currentYear, $availableYears)) array_unshift($availableYears, $currentYear);
rsort($availableYears);

// Load audits for the selected year (and optionally scope)
$auditFilterWhere = 'a.framework_id IS NOT NULL AND YEAR(COALESCE(a.planned_start, a.created_at)) = :yr';
$auditFilterParams = [':yr' => $filterYear];
if ($filterScopeId > 0) {
    $auditFilterWhere .= ' AND a.scope_id = :sid';
    $auditFilterParams[':sid'] = $filterScopeId;
}
$availableAudits = $db->fetchAll(
    "SELECT a.id, a.audit_ref, a.title, a.framework_id, a.scope_id, a.status, f.code as framework_code, gs.name as scope_name
     FROM grc_audits a
     LEFT JOIN grc_frameworks f ON f.id = a.framework_id
     LEFT JOIN grc_scopes gs ON gs.id = a.scope_id
     WHERE $auditFilterWhere
     ORDER BY a.planned_start DESC, a.created_at DESC",
    $auditFilterParams
);

// If a specific audit is selected, validate it exists in the filtered list
$selectedAudit = null;
if ($filterAuditId > 0) {
    foreach ($availableAudits as $aa) {
        if ((int)$aa['id'] === $filterAuditId) { $selectedAudit = $aa; break; }
    }
    if (!$selectedAudit) $filterAuditId = 0;
}

// Get framework IDs from matching audits
$auditedFrameworkIds = [];
if ($filterAuditId > 0 && $selectedAudit) {
    $auditedFrameworkIds[] = (int)$selectedAudit['framework_id'];
} else {
    foreach ($availableAudits as $aa) {
        $fid = (int)$aa['framework_id'];
        if (!in_array($fid, $auditedFrameworkIds)) $auditedFrameworkIds[] = $fid;
    }
}

// Filter frameworks: must have an audit
$frameworks = [];
foreach ($allFrameworks as $fw) {
    if (!in_array((int)$fw['id'], $auditedFrameworkIds)) continue;
    $frameworks[] = $fw;
}

// Build scope lookup
$scopeLookup = [];
foreach ($scopes as $s) $scopeLookup[$s['id']] = $s;

// Compliance status per filtered framework — AUDIT-BASED when audits are selected
$frameworkStatus = [];

// Determine which audit IDs to aggregate
$dashboardAuditIds = [];
if ($filterAuditId > 0 && $selectedAudit) {
    $dashboardAuditIds[] = (int)$selectedAudit['id'];
} else {
    foreach ($availableAudits as $aa) {
        $dashboardAuditIds[] = (int)$aa['id'];
    }
}

if (!empty($dashboardAuditIds)) {
    // Build audit-assessment-based compliance status for each framework
    foreach ($frameworks as $fw) {
        $fwId = (int)$fw['id'];

        // Get audit IDs for this framework from the filtered set
        $fwAuditIds = [];
        foreach ($availableAudits as $aa) {
            if ((int)$aa['framework_id'] === $fwId && in_array((int)$aa['id'], $dashboardAuditIds)) {
                $fwAuditIds[] = (int)$aa['id'];
            }
        }
        if (empty($fwAuditIds)) continue;

        // Use the most recent audit for this framework (first in list, already sorted DESC)
        $primaryAuditId = $fwAuditIds[0];

        // Get the audit details
        $auditInfo = null;
        foreach ($availableAudits as $aa) {
            if ((int)$aa['id'] === $primaryAuditId) { $auditInfo = $aa; break; }
        }

        // Count total requirements for this framework
        $totalReqs = (int)($db->fetchOne(
            'SELECT COUNT(*) as c FROM grc_framework_requirements WHERE framework_id = :fid',
            [':fid' => $fwId]
        )['c'] ?? 0);

        // Count assessment statuses from grc_audit_requirement_assessments
        $assessmentStats = $db->fetchAll(
            'SELECT assessment_status, COUNT(*) as cnt
             FROM grc_audit_requirement_assessments
             WHERE audit_id = :aid
             GROUP BY assessment_status',
            [':aid' => $primaryAuditId]
        );

        $conforming = 0;
        $nonConforming = 0;
        $partial = 0;
        $notApplicable = 0;
        $notAssessed = 0;
        foreach ($assessmentStats as $as) {
            switch ($as['assessment_status']) {
                case 'conforming': $conforming = (int)$as['cnt']; break;
                case 'non_conforming': $nonConforming = (int)$as['cnt']; break;
                case 'partially_conforming': $partial = (int)$as['cnt']; break;
                case 'not_applicable': $notApplicable = (int)$as['cnt']; break;
                case 'not_assessed': $notAssessed = (int)$as['cnt']; break;
            }
        }
        $assessed = $conforming + $nonConforming + $partial;
        $totalAssessmentRows = $conforming + $nonConforming + $partial + $notApplicable + $notAssessed;
        // Requirements that have no assessment row yet
        $unassessed = $totalReqs - $totalAssessmentRows;
        $notAssessed += $unassessed;

        $applicable = $totalReqs - $notApplicable;
        $pct = $applicable > 0 ? round(($conforming / $applicable) * 100, 0) : 0;

        // Count open findings for this audit
        $openFindings = (int)($db->fetchOne(
            'SELECT COUNT(*) as c FROM grc_audit_findings WHERE audit_id = :aid AND status IN ("open","in_remediation")',
            [':aid' => $primaryAuditId]
        )['c'] ?? 0);

        $frameworkStatus[] = [
            'framework' => $fw,
            'audit' => $auditInfo,
            'audit_id' => $primaryAuditId,
            'total_requirements' => $totalReqs,
            'conforming' => $conforming,
            'non_conforming' => $nonConforming,
            'partial' => $partial,
            'not_applicable' => $notApplicable,
            'not_assessed' => $notAssessed,
            'compliance_percentage' => $pct,
            'open_findings' => $openFindings,
            'is_audit_based' => true,
        ];
    }
} else {
    // No audits — fall back to generic control-based compliance
    foreach ($frameworks as $fw) {
        $status = $grc->getFrameworkComplianceStatus((int)$fw['id']);
        if ($status) {
            $status['is_audit_based'] = false;
        }
        $frameworkStatus[] = $status;
    }
}

// Recent monitor results
$cm = ContinuousMonitor::getInstance();
$monitors = $cm->getMonitors(true);

// Policy acknowledgment stats
$policyService = PolicyService::getInstance();

