<?php
// GRCService: Framework compliance status, dashboard stats and snapshots. A trait of GRCService: methods only; its
// constants and properties stay on the class.

trait GRCServiceCompliance
{

    /**
     * Get compliance status for a framework considering controls shared
     * from other frameworks that are already implemented.
     */
    public function getFrameworkComplianceStatus(int $frameworkId): array {
        $framework = $this->getFramework($frameworkId);
        if (!$framework) return [];

        $requirements = $this->getAllRequirements($frameworkId);
        $total = count($requirements);
        $implemented = 0;
        $partial = 0;
        $planned = 0;
        $inProgress = 0;
        $notApplicable = 0;
        $noControl = 0;

        foreach ($requirements as $req) {
            if ((int)$req['mapped_controls'] === 0) {
                $noControl++;
                continue;
            }
            // Check the best implementation status across all mapped controls
            $bestStatus = $this->db->fetchOne(
                'SELECT ic.implementation_status, crm.coverage
                 FROM grc_control_requirement_map crm
                 JOIN grc_internal_controls ic ON ic.id = crm.control_id AND ic.is_active = 1
                 WHERE crm.requirement_id = :rid
                 ORDER BY FIELD(ic.implementation_status, "implemented", "in_progress", "planned", "not_applicable") ASC
                 LIMIT 1',
                [':rid' => $req['id']]
            );

            if (!$bestStatus) {
                $noControl++;
            } elseif ($bestStatus['implementation_status'] === 'implemented') {
                if ($bestStatus['coverage'] === 'full') $implemented++;
                else $partial++;
            } elseif ($bestStatus['implementation_status'] === 'in_progress') {
                $inProgress++;
            } elseif ($bestStatus['implementation_status'] === 'planned') {
                $planned++;
            } elseif ($bestStatus['implementation_status'] === 'not_applicable') {
                $notApplicable++;
            }
        }

        $applicable = $total - $notApplicable;
        $percentage = $applicable > 0 ? round(($implemented / $applicable) * 100, 2) : 0;

        return [
            'framework' => $framework,
            'total_requirements' => $total,
            'implemented' => $implemented,
            'partial' => $partial,
            'in_progress' => $inProgress,
            'planned' => $planned,
            'not_applicable' => $notApplicable,
            'no_control' => $noControl,
            'compliance_percentage' => $percentage,
        ];
    }

    // =========================================================================
    // COMPLIANCE DASHBOARD ANALYTICS
    // =========================================================================

    public function getDashboardStats(): array {
        $stats = [];

        // Framework compliance overview
        $stats['frameworks'] = $this->db->fetchAll(
            'SELECT * FROM view_grc_compliance_status ORDER BY framework_code'
        );

        // Controls summary
        $stats['controls_total'] = (int)($this->db->fetchOne(
            'SELECT COUNT(*) as c FROM grc_internal_controls WHERE is_active = 1'
        )['c'] ?? 0);

        $stats['controls_by_status'] = $this->db->fetchAll(
            'SELECT implementation_status, COUNT(*) as count
             FROM grc_internal_controls WHERE is_active = 1
             GROUP BY implementation_status'
        );

        // Evidence stats
        $stats['evidence_current'] = (int)($this->db->fetchOne(
            'SELECT COUNT(*) as c FROM grc_evidence WHERE status = "current" AND (valid_until IS NULL OR valid_until >= NOW())'
        )['c'] ?? 0);

        $stats['evidence_expiring_30d'] = (int)($this->db->fetchOne(
            'SELECT COUNT(*) as c FROM grc_evidence
             WHERE status = "current" AND valid_until IS NOT NULL
               AND valid_until BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 30 DAY)'
        )['c'] ?? 0);

        $stats['evidence_expired'] = (int)($this->db->fetchOne(
            'SELECT COUNT(*) as c FROM grc_evidence
             WHERE status = "current" AND valid_until IS NOT NULL AND valid_until < NOW()'
        )['c'] ?? 0);

        // Open audit findings
        $stats['open_findings'] = (int)($this->db->fetchOne(
            'SELECT COUNT(*) as c FROM grc_audit_findings WHERE status IN ("open", "in_remediation")'
        )['c'] ?? 0);

        // Policies needing review
        $stats['policies_due_review'] = (int)($this->db->fetchOne(
            'SELECT COUNT(*) as c FROM grc_policies
             WHERE is_active = 1 AND next_review_date IS NOT NULL AND next_review_date <= CURDATE()'
        )['c'] ?? 0);

        // Overdue remediation plans
        $stats['overdue_remediation'] = (int)($this->db->fetchOne(
            'SELECT COUNT(*) as c FROM grc_remediation_plans
             WHERE status IN ("open", "in_progress")
               AND planned_completion IS NOT NULL AND planned_completion < CURDATE()'
        )['c'] ?? 0);

        // Monitor health
        $stats['monitors_passing'] = (int)($this->db->fetchOne(
            'SELECT COUNT(*) as c FROM grc_continuous_monitors WHERE is_enabled = 1 AND last_result = "pass"'
        )['c'] ?? 0);

        $stats['monitors_failing'] = (int)($this->db->fetchOne(
            'SELECT COUNT(*) as c FROM grc_continuous_monitors WHERE is_enabled = 1 AND last_result IN ("fail", "error")'
        )['c'] ?? 0);

        return $stats;
    }

    /**
     * Take a point-in-time compliance snapshot for dashboard trending.
     */
    public function takeSnapshot(int $frameworkId): void {
        $status = $this->getFrameworkComplianceStatus($frameworkId);
        if (empty($status)) return;

        $today = date('Y-m-d');
        $existing = $this->db->fetchOne(
            'SELECT id FROM grc_dashboard_snapshots WHERE framework_id = :fid AND snapshot_date = :d',
            [':fid' => $frameworkId, ':d' => $today]
        );

        $data = [
            'framework_id' => $frameworkId,
            'snapshot_date' => $today,
            'total_requirements' => $status['total_requirements'],
            'implemented_count' => $status['implemented'],
            'partial_count' => $status['partial'],
            'planned_count' => $status['planned'],
            'not_applicable_count' => $status['not_applicable'],
            'compliance_percentage' => $status['compliance_percentage'],
            'evidence_current' => $this->db->fetchOne(
                'SELECT COUNT(DISTINCT e.id) as c FROM grc_evidence e
                 JOIN grc_evidence_control_map ecm ON ecm.evidence_id = e.id
                 JOIN grc_control_requirement_map crm ON crm.control_id = ecm.control_id
                 JOIN grc_framework_requirements fr ON fr.id = crm.requirement_id
                 WHERE fr.framework_id = :fid AND e.status = "current" AND (e.valid_until IS NULL OR e.valid_until >= NOW())',
                [':fid' => $frameworkId]
            )['c'] ?? 0,
            'snapshot_data' => json_encode($status),
        ];

        if ($existing) {
            $this->db->update('grc_dashboard_snapshots', $data,
                'id = :id', [':id' => $existing['id']]);
        } else {
            $this->db->insert('grc_dashboard_snapshots', $data);
        }
    }

    public function getSnapshotTrend(int $frameworkId, int $days = 90): array {
        return $this->db->fetchAll(
            'SELECT snapshot_date, compliance_percentage, implemented_count,
                    total_requirements, open_findings
             FROM grc_dashboard_snapshots
             WHERE framework_id = :fid AND snapshot_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
             ORDER BY snapshot_date',
            [':fid' => $frameworkId, ':days' => $days]
        );
    }
}
