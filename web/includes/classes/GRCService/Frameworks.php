<?php
// GRCService: Frameworks and their requirements: read, delete and regenerate. A trait of GRCService: methods only; its
// constants and properties stay on the class.

trait GRCServiceFrameworks
{

    // =========================================================================
    // FRAMEWORKS
    // =========================================================================

    public function getFrameworks(bool $activeOnly = true): array {
        $sql = 'SELECT * FROM grc_frameworks';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY sort_order, name';
        return $this->db->fetchAll($sql);
    }

    public function getFramework(int $id): ?array {
        return $this->db->fetchOne(
            'SELECT * FROM grc_frameworks WHERE id = :id',
            [':id' => $id]
        ) ?: null;
    }

    public function getFrameworkByCode(string $code): ?array {
        return $this->db->fetchOne(
            'SELECT * FROM grc_frameworks WHERE code = :code',
            [':code' => $code]
        ) ?: null;
    }

    public function deleteFramework(int $id): array {
        $fw = $this->getFramework($id);
        if (!$fw) return ['success' => false, 'error' => 'Framework not found.'];

        // Prevent deletion of catalog-based frameworks
        if (!empty($fw['generated_from'])) {
            return ['success' => false, 'error' => 'Template-based frameworks cannot be deleted. Use "Re-populate" to reset requirements.'];
        }
        // Also check if code matches a known catalog
        $catalogDir = __DIR__ . '/../../data/catalog';
        foreach (glob($catalogDir . '/*.php') as $f) {
            $d = include $f;
            if (is_array($d) && ($d['code'] ?? '') === $fw['code']) {
                return ['success' => false, 'error' => 'This framework matches a catalog template. Use "Re-populate" instead of delete.'];
            }
        }

        // Delete in order: control mappings -> requirements -> snapshots -> framework
        $this->db->query(
            'DELETE cm FROM grc_control_requirement_map cm
             INNER JOIN grc_framework_requirements r ON cm.requirement_id = r.id
             WHERE r.framework_id = :fid',
            [':fid' => $id]
        );
        $this->db->query('DELETE FROM grc_framework_requirements WHERE framework_id = :fid', [':fid' => $id]);
        try { $this->db->query('DELETE FROM grc_compliance_snapshots WHERE framework_id = :fid', [':fid' => $id]); } catch (\Exception $e) {}
        $this->db->query('DELETE FROM grc_frameworks WHERE id = :id', [':id' => $id]);
        return ['success' => true, 'name' => $fw['name']];
    }

    public function regenerateFramework(int $id): array {
        $fw = $this->getFramework($id);
        if (!$fw) return ['success' => false, 'error' => 'Framework not found.'];

        // Try generated_from first, then fall back to framework code for catalog match
        $catalogCode = !empty($fw['generated_from']) ? $fw['generated_from'] : $fw['code'];
        if (empty($catalogCode)) return ['success' => false, 'error' => 'No catalog template associated with this framework.'];

        // Find catalog file by code
        $catalogDir = __DIR__ . '/../../data/catalog';
        $data = null;
        foreach (glob($catalogDir . '/*.php') as $f) {
            $d = include $f;
            if (is_array($d) && ($d['code'] ?? '') === $catalogCode) {
                $data = $d;
                break;
            }
        }
        if (!$data || empty($data['requirements'])) return ['success' => false, 'error' => 'Catalog template not found for code: ' . $catalogCode];

        try {
            $this->db->beginTransaction();

            // Delete existing requirements and mappings
            $this->db->query(
                'DELETE cm FROM grc_control_requirement_map cm
                 INNER JOIN grc_framework_requirements r ON cm.requirement_id = r.id
                 WHERE r.framework_id = :fid',
                [':fid' => $id]
            );
            $this->db->query('DELETE FROM grc_framework_requirements WHERE framework_id = :fid', [':fid' => $id]);

            // Re-insert from catalog (same logic as generateFromCatalog)
            $count = 0;
            foreach ($data['requirements'] as $req) {
                $this->db->insert('grc_framework_requirements', [
                    'framework_id'    => $id,
                    'requirement_ref' => $req['ref'],
                    'title'           => $req['title'],
                    'description'     => $req['description'] ?? null,
                    'guidance'        => $req['guidance'] ?? null,
                    'maturity_level'  => $req['maturity_level'] ?? null,
                    'is_required'     => $req['is_required'] ?? 1,
                    'sort_order'      => $req['sort_order'] ?? $count,
                ]);
                $count++;
            }

            // Ensure generated_from is set for future lookups
            if (empty($fw['generated_from'])) {
                $this->db->update('grc_frameworks', ['generated_from' => $catalogCode], 'id = :id', [':id' => $id]);
            }

            $this->db->commit();
            return ['success' => true, 'count' => $count];
        } catch (\Exception $e) {
            $this->db->rollback();
            error_log('GRC framework regeneration failed: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Database error: ' . $e->getMessage()];
        }
    }

    // =========================================================================
    // FRAMEWORK REQUIREMENTS
    // =========================================================================

    public function getRequirements(int $frameworkId, ?int $parentId = null): array {
        if ($parentId === null) {
            return $this->db->fetchAll(
                'SELECT * FROM grc_framework_requirements
                 WHERE framework_id = :fid AND parent_id IS NULL
                 ORDER BY sort_order, requirement_ref',
                [':fid' => $frameworkId]
            );
        }
        return $this->db->fetchAll(
            'SELECT * FROM grc_framework_requirements
             WHERE framework_id = :fid AND parent_id = :pid
             ORDER BY sort_order, requirement_ref',
            [':fid' => $frameworkId, ':pid' => $parentId]
        );
    }

    public function getAllRequirements(int $frameworkId): array {
        return $this->db->fetchAll(
            'SELECT fr.*,
                    COUNT(DISTINCT crm.control_id) as mapped_controls,
                    GROUP_CONCAT(DISTINCT ic.control_ref ORDER BY ic.control_ref SEPARATOR ", ") as control_refs
             FROM grc_framework_requirements fr
             LEFT JOIN grc_control_requirement_map crm ON crm.requirement_id = fr.id
             LEFT JOIN grc_internal_controls ic ON ic.id = crm.control_id AND ic.is_active = 1
             WHERE fr.framework_id = :fid
             GROUP BY fr.id
             ORDER BY fr.sort_order, fr.requirement_ref',
            [':fid' => $frameworkId]
        );
    }

    public function getRequirement(int $id): ?array {
        return $this->db->fetchOne(
            'SELECT fr.*, f.code as framework_code, f.name as framework_name
             FROM grc_framework_requirements fr
             JOIN grc_frameworks f ON f.id = fr.framework_id
             WHERE fr.id = :id',
            [':id' => $id]
        ) ?: null;
    }
}
