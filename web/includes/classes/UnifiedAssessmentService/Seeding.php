<?php
// UnifiedAssessmentService: Seeding questions and framework mappings from the catalog, and assessment progress. A trait
// of UnifiedAssessmentService: methods only; its constants and properties stay on the class.

trait UnifiedAssessmentServiceSeeding
{

    // =========================================================================
    // SEED QUESTIONS FROM CATALOG
    // =========================================================================

    public function seedQuestionsFromCatalog(): array {
        $catalogFile = __DIR__ . '/../../data/catalog/unified_questions.php';
        if (!file_exists($catalogFile)) return ['success' => false, 'error' => 'Question catalog file not found.'];

        $catalog = include $catalogFile;
        if (!is_array($catalog)) return ['success' => false, 'error' => 'Invalid question catalog format.'];

        $inserted = 0;
        $skipped = 0;

        foreach ($catalog as $domainCode => $questions) {
            $domain = $this->getDomainByCode($domainCode);
            if (!$domain) continue;

            foreach ($questions as $q) {
                // Skip if already exists
                $existing = $this->db->fetchOne(
                    'SELECT id FROM grc_unified_questions WHERE question_ref = :ref',
                    [':ref' => $q['ref']]
                );
                if ($existing) {
                    $skipped++;
                    continue;
                }

                $this->db->insert('grc_unified_questions', [
                    'question_ref' => $q['ref'],
                    'domain_id' => (int)$domain['id'],
                    'question_text' => $q['question'],
                    'guidance' => $q['guidance'] ?? null,
                    'maturity_1_desc' => $q['maturity_1'] ?? null,
                    'maturity_2_desc' => $q['maturity_2'] ?? null,
                    'maturity_3_desc' => $q['maturity_3'] ?? null,
                    'maturity_4_desc' => $q['maturity_4'] ?? null,
                    'control_examples' => $q['control_examples'] ?? null,
                    'is_required' => 1,
                    'sort_order' => $q['sort_order'] ?? 0,
                ]);
                $inserted++;
            }
        }

        return ['success' => true, 'inserted' => $inserted, 'skipped' => $skipped];
    }

    public function seedFrameworkMappings(): array {
        $mappingsFile = __DIR__ . '/../../data/catalog/unified_question_mappings.php';
        if (!file_exists($mappingsFile)) return ['success' => false, 'error' => 'Mappings catalog file not found.'];

        $mappings = include $mappingsFile;
        if (!is_array($mappings)) return ['success' => false, 'error' => 'Invalid mappings format.'];

        // Catalog codes may differ from DB codes — map aliases
        $codeAliases = [
            'NIST800171' => ['NIST800171', 'NIST-171', 'NIST800-171'],
            'PCI_DSS'    => ['PCI_DSS', 'PCI-DSS', 'PCI'],
            'CSF'        => ['CSF', 'NIST-CSF', 'NIST_CSF'],
            'HIPAA'      => ['HIPAA'],
            'CIS'        => ['CIS'],
        ];

        // Ensure HIPAA and CIS frameworks exist
        $missingFrameworks = [
            'HIPAA' => ['name' => 'HIPAA Security Rule', 'version' => '2013', 'description' => 'Health Insurance Portability and Accountability Act'],
            'CIS'   => ['name' => 'CIS Controls v8', 'version' => 'v8', 'description' => 'Center for Internet Security Critical Security Controls'],
        ];
        foreach ($missingFrameworks as $code => $info) {
            $exists = $this->db->fetchOne('SELECT id FROM grc_frameworks WHERE code = :c', [':c' => $code]);
            if (!$exists) {
                $this->db->insert('grc_frameworks', [
                    'code' => $code, 'name' => $info['name'],
                    'version' => $info['version'], 'description' => $info['description'],
                    'is_active' => 1,
                ]);
            }
        }

        // Build framework cache: catalog_code => framework DB row
        $fwCache = [];
        $allFrameworks = $this->db->fetchAll('SELECT id, code FROM grc_frameworks');
        $fwByCode = [];
        foreach ($allFrameworks as $fw) { $fwByCode[$fw['code']] = $fw; }

        $inserted = 0;
        $skipped = 0;
        $errors = 0;
        $reqCreated = 0;

        foreach ($mappings as $questionRef => $maps) {
            $question = $this->getQuestionByRef($questionRef);
            if (!$question) { $errors++; continue; }

            foreach ($maps as $m) {
                $fwCode = $m['f'] ?? $m['framework'] ?? null;
                $reqRef = $m['r'] ?? $m['ref'] ?? null;
                $strength = $m['s'] ?? $m['strength'] ?? 'strong';

                if (!$fwCode || !$reqRef) { $errors++; continue; }

                // Resolve framework via aliases
                $fw = null;
                $aliases = $codeAliases[$fwCode] ?? [$fwCode];
                foreach ($aliases as $alias) {
                    if (isset($fwByCode[$alias])) { $fw = $fwByCode[$alias]; break; }
                }
                if (!$fw) { $skipped++; continue; }

                // Look up requirement — auto-create if missing
                $req = $this->db->fetchOne(
                    'SELECT id FROM grc_framework_requirements WHERE framework_id = :fid AND requirement_ref = :ref',
                    [':fid' => $fw['id'], ':ref' => $reqRef]
                );
                if (!$req) {
                    // Auto-create the requirement stub
                    $this->db->insert('grc_framework_requirements', [
                        'framework_id' => (int)$fw['id'],
                        'requirement_ref' => $reqRef,
                        'title' => $reqRef,
                        'is_required' => 1,
                    ]);
                    $reqId = (int)$this->db->lastInsertId();
                    $req = ['id' => $reqId];
                    $reqCreated++;
                }

                // Check if already mapped
                $existing = $this->db->fetchOne(
                    'SELECT id FROM grc_question_framework_map WHERE question_id = :qid AND requirement_id = :rid',
                    [':qid' => $question['id'], ':rid' => $req['id']]
                );
                if ($existing) { $skipped++; continue; }

                $this->db->insert('grc_question_framework_map', [
                    'question_id' => (int)$question['id'],
                    'framework_id' => (int)$fw['id'],
                    'requirement_id' => (int)$req['id'],
                    'mapping_strength' => $strength,
                ]);
                $inserted++;
            }
        }

        return ['success' => true, 'inserted' => $inserted, 'skipped' => $skipped, 'errors' => $errors, 'requirements_created' => $reqCreated];
    }

    // =========================================================================
    // PROGRESS STATS
    // =========================================================================

    public function getAssessmentProgress(int $assessmentId): array {
        $total = $this->db->fetchOne(
            'SELECT COUNT(*) as cnt FROM grc_assessment_responses WHERE assessment_id = :aid',
            [':aid' => $assessmentId]
        );
        $answered = $this->db->fetchOne(
            "SELECT COUNT(*) as cnt FROM grc_assessment_responses
             WHERE assessment_id = :aid AND conformity_status != 'not_assessed'",
            [':aid' => $assessmentId]
        );
        $validated = $this->db->fetchOne(
            "SELECT COUNT(*) as cnt FROM grc_assessment_responses
             WHERE assessment_id = :aid AND validation_status = 'validated'",
            [':aid' => $assessmentId]
        );

        $totalCount = (int)($total['cnt'] ?? 0);
        $answeredCount = (int)($answered['cnt'] ?? 0);
        $validatedCount = (int)($validated['cnt'] ?? 0);

        return [
            'total_questions' => $totalCount,
            'answered' => $answeredCount,
            'pending' => $totalCount - $answeredCount,
            'validated' => $validatedCount,
            'progress_pct' => $totalCount > 0 ? round(($answeredCount / $totalCount) * 100, 1) : 0,
            'validation_pct' => $answeredCount > 0 ? round(($validatedCount / $answeredCount) * 100, 1) : 0,
        ];
    }
}
