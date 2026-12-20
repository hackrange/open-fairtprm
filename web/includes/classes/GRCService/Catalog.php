<?php
// GRCService: Catalog templates: generating frameworks and controls, crosswalk mapping, next reference. A trait of
// GRCService: methods only; its constants and properties stay on the class.

trait GRCServiceCatalog
{

    // =========================================================================
    // FRAMEWORK CATALOG (template generation)
    // =========================================================================

    /**
     * Get list of available framework templates from PHP data files.
     * @return array [ ['code' => 'ISO27001', 'name' => '...', 'requirement_count' => 93, ...], ... ]
     */
    public function getAvailableCatalogTemplates(): array {
        $catalogDir = __DIR__ . '/../../data/catalog';
        $templates = [];

        foreach (glob($catalogDir . '/*.php') as $file) {
            $basename = basename($file, '.php');
            if ($basename === 'crosswalk') continue;

            $data = include $file;
            if (!is_array($data) || empty($data['code'])) continue;

            $templates[] = [
                'code'              => $data['code'],
                'name'              => $data['name'] ?? $data['code'],
                'version'           => $data['version'] ?? null,
                'description'       => $data['description'] ?? '',
                'category'          => $data['category'] ?? 'security',
                'requirement_count' => count($data['requirements'] ?? []),
                'already_generated' => $this->getFrameworkByCode($data['code']) !== null,
            ];
        }

        usort($templates, fn($a, $b) => strcmp($a['name'], $b['name']));
        return $templates;
    }

    /**
     * Generate a framework and all its requirements from a catalog template.
     *
     * @param string   $catalogCode  Template code (e.g., 'ISO27001')
     * @param int|null $scopeId      Optional scope to assign
     * @param int|null $userId       User who triggered generation
     * @return array{ success: bool, framework_id: ?int, count: int, error: ?string }
     */
    public function generateFromCatalog(string $catalogCode, ?int $scopeId = null, ?int $userId = null): array {
        // Load the catalog file
        $catalogDir = __DIR__ . '/../../data/catalog';
        $file = null;
        foreach (glob($catalogDir . '/*.php') as $f) {
            $data = include $f;
            if (is_array($data) && ($data['code'] ?? '') === $catalogCode) {
                $file = $f;
                break;
            }
        }

        if (!$file || !is_array($data) || empty($data['requirements'])) {
            return ['success' => false, 'framework_id' => null, 'count' => 0, 'error' => 'Catalog template not found: ' . $catalogCode];
        }

        // Check if framework already exists
        $existing = $this->getFrameworkByCode($catalogCode);
        if ($existing) {
            return ['success' => false, 'framework_id' => (int)$existing['id'], 'count' => 0, 'error' => 'Framework "' . $data['name'] . '" already exists. Delete it first to regenerate.'];
        }

        try {
            $this->db->beginTransaction();

            // Create the framework
            $frameworkData = [
                'code'               => $data['code'],
                'name'               => $data['name'],
                'version'            => $data['version'] ?? null,
                'description'        => $data['description'] ?? null,
                'framework_url'      => $data['url'] ?? null,
                'has_maturity_levels' => !empty($data['has_maturity_levels']) ? 1 : 0,
                'max_maturity_level' => $data['max_maturity_level'] ?? null,
                'generated_from'     => $catalogCode,
                'is_active'          => 1,
                'created_by'         => $userId,
            ];
            if ($scopeId) {
                $frameworkData['scope_id'] = $scopeId;
            }

            $this->db->insert('grc_frameworks', $frameworkData);
            $frameworkId = (int)$this->db->lastInsertId();

            // Insert all requirements
            $count = 0;
            foreach ($data['requirements'] as $req) {
                $reqData = [
                    'framework_id'   => $frameworkId,
                    'requirement_ref' => $req['ref'],
                    'title'          => $req['title'],
                    'description'    => $req['description'] ?? null,
                    'guidance'       => $req['guidance'] ?? null,
                    'maturity_level' => $req['maturity_level'] ?? null,
                    'is_required'    => $req['is_required'] ?? 1,
                    'sort_order'     => $req['sort_order'] ?? $count,
                ];
                $this->db->insert('grc_framework_requirements', $reqData);
                $count++;
            }

            $this->db->commit();
            return ['success' => true, 'framework_id' => $frameworkId, 'count' => $count, 'error' => null];

        } catch (\Exception $e) {
            $this->db->rollback();
            error_log('GRC catalog generation failed: ' . $e->getMessage());
            return ['success' => false, 'framework_id' => null, 'count' => 0, 'error' => 'Database error: ' . $e->getMessage()];
        }
    }

    /**
     * Get crosswalk mappings for a framework's requirements.
     * Returns which requirements in OTHER frameworks are equivalent.
     *
     * @param int $frameworkId The framework to get crosswalk data for
     * @return array Mapped requirements grouped by target framework
     */
    public function getCatalogCrosswalk(int $frameworkId): array {
        $framework = $this->getFramework($frameworkId);
        if (!$framework) return [];

        $sourceCode = $framework['code'];
        $crosswalkFile = __DIR__ . '/../../data/catalog/crosswalk.php';
        if (!file_exists($crosswalkFile)) return [];

        $allMappings = include $crosswalkFile;
        if (!is_array($allMappings)) return [];

        // Find mappings where this framework is source or target
        $relevant = [];
        foreach ($allMappings as $m) {
            $srcParts = explode(':', $m['source'], 2);
            $tgtParts = explode(':', $m['target'], 2);
            if (count($srcParts) !== 2 || count($tgtParts) !== 2) continue;

            if ($srcParts[0] === $sourceCode) {
                $relevant[] = [
                    'source_ref'      => $srcParts[1],
                    'target_code'     => $tgtParts[0],
                    'target_ref'      => $tgtParts[1],
                    'strength'        => $m['strength'] ?? 'related',
                ];
            } elseif ($tgtParts[0] === $sourceCode) {
                $relevant[] = [
                    'source_ref'      => $tgtParts[1],
                    'target_code'     => $srcParts[0],
                    'target_ref'      => $srcParts[1],
                    'strength'        => $m['strength'] ?? 'related',
                ];
            }
        }

        return $relevant;
    }

    /**
     * Auto-map controls to equivalent requirements in other frameworks
     * based on crosswalk data. When a control is mapped to requirement A
     * in framework X, this finds equivalent requirement B in framework Y
     * and creates the mapping if both frameworks exist.
     *
     * @param int $controlId   The control that was just mapped
     * @param int $requirementId The requirement it was mapped to
     * @return int Number of additional mappings created
     */
    public function autoMapCrosswalk(int $controlId, int $requirementId): int {
        $req = $this->getRequirement($requirementId);
        if (!$req) return 0;

        $crosswalk = $this->getCatalogCrosswalk((int)$req['framework_id']);
        if (empty($crosswalk)) return 0;

        $sourceRef = $req['requirement_ref'];
        $mapped = 0;

        foreach ($crosswalk as $cw) {
            if ($cw['source_ref'] !== $sourceRef) continue;
            if (!in_array($cw['strength'], ['exact', 'strong'])) continue;

            // Find the target framework and requirement in our DB
            $targetFw = $this->getFrameworkByCode($cw['target_code']);
            if (!$targetFw) continue;

            $targetReq = $this->db->fetchOne(
                'SELECT id FROM grc_framework_requirements WHERE framework_id = :fid AND requirement_ref = :ref',
                [':fid' => $targetFw['id'], ':ref' => $cw['target_ref']]
            );
            if (!$targetReq) continue;

            // Check if mapping already exists
            $exists = $this->db->fetchOne(
                'SELECT id FROM grc_control_requirement_map WHERE control_id = :cid AND requirement_id = :rid',
                [':cid' => $controlId, ':rid' => $targetReq['id']]
            );
            if ($exists) continue;

            // Create the cross-framework mapping
            $this->db->insert('grc_control_requirement_map', [
                'control_id'    => $controlId,
                'requirement_id' => (int)$targetReq['id'],
            ]);
            $mapped++;
        }

        return $mapped;
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    private function generateNextRef(string $prefix, string $table, string $column): string {
        $last = $this->db->fetchOne(
            "SELECT {$column} FROM {$table} WHERE {$column} LIKE :prefix ORDER BY id DESC LIMIT 1",
            [':prefix' => $prefix . '-%']
        );
        if ($last) {
            $num = (int)substr($last[$column], strlen($prefix) + 1);
            return $prefix . '-' . str_pad($num + 1, 3, '0', STR_PAD_LEFT);
        }
        return $prefix . '-001';
    }
}
