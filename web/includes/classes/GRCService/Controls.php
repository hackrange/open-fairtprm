<?php
// GRCService: Controls, their mappings to requirements, and the crosswalk. A trait of GRCService: methods only; its
// constants and properties stay on the class.

trait GRCServiceControls
{

    // =========================================================================
    // INTERNAL CONTROLS
    // =========================================================================

    public function getControls(array $filters = []): array {
        $sql = 'SELECT ic.*,
                       u.full_name as owner_name,
                       COUNT(DISTINCT crm.requirement_id) as mapped_requirements,
                       COUNT(DISTINCT ecm.evidence_id) as evidence_count,
                       GROUP_CONCAT(DISTINCT f.code ORDER BY f.code SEPARATOR ", ") as frameworks
                FROM grc_internal_controls ic
                LEFT JOIN users u ON u.id = ic.owner_user_id
                LEFT JOIN grc_control_requirement_map crm ON crm.control_id = ic.id
                LEFT JOIN grc_framework_requirements fr ON fr.id = crm.requirement_id
                LEFT JOIN grc_frameworks f ON f.id = fr.framework_id
                LEFT JOIN grc_evidence_control_map ecm ON ecm.control_id = ic.id';

        $where = ['ic.is_active = 1'];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = 'ic.implementation_status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['framework_id'])) {
            $where[] = 'fr.framework_id = :fid';
            $params[':fid'] = $filters['framework_id'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(ic.control_ref LIKE :search OR ic.title LIKE :search2)';
            $params[':search'] = '%' . $filters['search'] . '%';
            $params[':search2'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['type'])) {
            $where[] = 'ic.control_type = :type';
            $params[':type'] = $filters['type'];
        }

        $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' GROUP BY ic.id ORDER BY ic.control_ref';

        return $this->db->fetchAll($sql, $params);
    }

    public function getControl(int $id): ?array {
        $control = $this->db->fetchOne(
            'SELECT ic.*, u.full_name as owner_name
             FROM grc_internal_controls ic
             LEFT JOIN users u ON u.id = ic.owner_user_id
             WHERE ic.id = :id',
            [':id' => $id]
        );
        if (!$control) return null;

        // Get mapped requirements with framework info
        $control['requirements'] = $this->db->fetchAll(
            'SELECT crm.*, fr.requirement_ref, fr.title as requirement_title,
                    f.code as framework_code, f.name as framework_name, crm.coverage
             FROM grc_control_requirement_map crm
             JOIN grc_framework_requirements fr ON fr.id = crm.requirement_id
             JOIN grc_frameworks f ON f.id = fr.framework_id
             WHERE crm.control_id = :cid
             ORDER BY f.code, fr.requirement_ref',
            [':cid' => $id]
        );

        // Get linked evidence
        $control['evidence'] = $this->db->fetchAll(
            'SELECT e.id, e.evidence_ref, e.title, e.evidence_type, e.status,
                    e.collected_at, e.valid_until,
                    (e.valid_until IS NOT NULL AND e.valid_until < NOW()) AS is_expired
             FROM grc_evidence e
             JOIN grc_evidence_control_map ecm ON ecm.evidence_id = e.id
             WHERE ecm.control_id = :cid
             ORDER BY e.collected_at DESC',
            [':cid' => $id]
        );

        // Get implementation details per framework
        $control['implementations'] = $this->db->fetchAll(
            'SELECT ci.*, f.code as framework_code, f.name as framework_name,
                    f.has_maturity_levels, f.max_maturity_level
             FROM grc_control_implementations ci
             JOIN grc_frameworks f ON f.id = ci.framework_id
             WHERE ci.control_id = :cid
             ORDER BY f.sort_order, f.id',
            [':cid' => $id]
        );

        return $control;
    }

    public function createControl(array $data, int $userId): int {
        $ref = $this->generateNextRef('IC', 'grc_internal_controls', 'control_ref');
        $this->db->insert('grc_internal_controls', [
            'control_ref' => $ref,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'control_type' => $data['control_type'] ?? 'preventive',
            'control_category' => $data['control_category'] ?? 'technical',
            'implementation_status' => $data['implementation_status'] ?? 'planned',
            'owner_user_id' => $data['owner_user_id'] ?? null,
            'frequency' => $data['frequency'] ?? 'ad_hoc',
            'risk_level' => $data['risk_level'] ?? 'medium',
            'notes' => $data['notes'] ?? null,
            'created_by' => $userId,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateControl(int $id, array $data): bool {
        $allowed = [
            'title', 'description', 'control_type', 'control_category',
            'implementation_status', 'effectiveness', 'owner_user_id',
            'frequency', 'risk_level', 'notes', 'last_tested_at', 'next_test_due',
        ];
        $update = array_intersect_key($data, array_flip($allowed));
        if (empty($update)) return false;

        $this->db->update('grc_internal_controls', $update, 'id = :id', [':id' => $id]);
        return true;
    }

    // =========================================================================
    // CONTROL-REQUIREMENT MAPPING
    // =========================================================================

    public function mapControlToRequirement(int $controlId, int $requirementId, array $data = [], ?int $userId = null): bool {
        $existing = $this->db->fetchOne(
            'SELECT id FROM grc_control_requirement_map WHERE control_id = :cid AND requirement_id = :rid',
            [':cid' => $controlId, ':rid' => $requirementId]
        );
        if ($existing) return false;

        $this->db->insert('grc_control_requirement_map', [
            'control_id' => $controlId,
            'requirement_id' => $requirementId,
            'coverage' => $data['coverage'] ?? 'full',
            'mapping_notes' => $data['mapping_notes'] ?? null,
            'mapped_by' => $userId,
        ]);
        return true;
    }

    public function unmapControlFromRequirement(int $controlId, int $requirementId): bool {
        $this->db->delete('grc_control_requirement_map',
            'control_id = :cid AND requirement_id = :rid',
            [':cid' => $controlId, ':rid' => $requirementId]
        );
        return true;
    }

    // =========================================================================
    // CROSSWALK - The "Apptega" Feature
    // =========================================================================

    /** The next free EV-NNN number. Monitors and integrations use refs of their own (EV-AUTO-, ...), which do not count. */
    public function nextEvidenceRef(): string {
        $row = $this->db->fetchOne(
            "SELECT MAX(CAST(SUBSTRING(evidence_ref, 4) AS UNSIGNED)) AS n FROM grc_evidence WHERE evidence_ref REGEXP '^EV-[0-9]+$'"
        );
        return 'EV-' . str_pad((string)((int)($row['n'] ?? 0) + 1), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Find all requirements in a target framework that share controls with
     * a given source framework. This is the magic of crosswalking:
     * complete SOC 2, and you already have partial coverage for ISO 27001.
     */
    public function getCrosswalk(int $sourceFrameworkId, int $targetFrameworkId): array {
        return $this->db->fetchAll(
            'SELECT
                sfr.requirement_ref AS source_ref,
                sfr.title AS source_title,
                tfr.requirement_ref AS target_ref,
                tfr.title AS target_title,
                ic.control_ref,
                ic.title AS control_title,
                ic.implementation_status,
                scrm.coverage AS source_coverage,
                tcrm.coverage AS target_coverage
             FROM grc_control_requirement_map scrm
             JOIN grc_framework_requirements sfr ON sfr.id = scrm.requirement_id
             JOIN grc_internal_controls ic ON ic.id = scrm.control_id AND ic.is_active = 1
             JOIN grc_control_requirement_map tcrm ON tcrm.control_id = ic.id
             JOIN grc_framework_requirements tfr ON tfr.id = tcrm.requirement_id
             WHERE sfr.framework_id = :sfid
               AND tfr.framework_id = :tfid
             ORDER BY sfr.requirement_ref, tfr.requirement_ref',
            [':sfid' => $sourceFrameworkId, ':tfid' => $targetFrameworkId]
        );
    }
}
