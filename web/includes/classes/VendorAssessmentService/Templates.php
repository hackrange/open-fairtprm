<?php
// VendorAssessmentService: Tables, templates: list, read, create, update, minimal questions, toggle, delete, duplicate.
// A trait of VendorAssessmentService: methods only; its constants and properties stay on the class.

trait VendorAssessmentServiceTemplates
{
    /**
     * Reads the SQL schema file and runs each statement to create the assessment
     * tables if they don't already exist. Ignores "already exists" and "duplicate"
     * errors because this might run on every deploy and we don't want it to
     * explode just because the tables were already there. Kind of like a
     * polite "CREATE TABLE IF NOT EXISTS" but for multiple statements.
     */
    public function initializeTables() {
        $schemaFile = dirname(__DIR__, 2) . '/schema/vendor_assessments.sql';
        if (file_exists($schemaFile)) {
            $sql = file_get_contents($schemaFile);

            // Split the SQL file by semicolons and run each statement individually.
            // Why not just run the whole file at once? Because PDO doesn't like
            // multiple statements, and we want to handle errors per-statement.
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            foreach ($statements as $statement) {
                if (!empty($statement) && !preg_match('/^--/', $statement)) {
                    try {
                        $this->db->query($statement);
                    } catch (Exception $e) {
                        // Gracefully ignore "table already exists" and duplicate errors.
                        // Anything else gets logged because that's actually a problem.
                        $msg = strtolower($e->getMessage());
                        $ignorable = strpos($msg, 'already exists') !== false ||
                                     strpos($msg, 'duplicate') !== false ||
                                     strpos($msg, 'unique constraint') !== false;
                        if (!$ignorable) {
                            error_log('Schema error: ' . $e->getMessage());
                        }
                    }
                }
            }
        }
    }

    /**
     * Get all assessment templates. By default only returns active ones.
     * Optionally filter by category (vendor_assessment, procurement, onboarding).
     */
    public function getTemplates($activeOnly = true, $category = null) {
        $sql = 'SELECT t.*, (SELECT COUNT(*) FROM assessment_questions q JOIN assessment_sections s ON q.section_id = s.id WHERE s.template_id = t.id) as question_count, (SELECT COUNT(*) FROM assessment_sections s2 WHERE s2.template_id = t.id) as section_count FROM assessment_templates t';
        $where = [];
        $params = [];

        if ($activeOnly) {
            $where[] = 't.is_active = 1';
            // Templates of an optional module that is off cannot be used.
            $offModules = array_values(array_filter(['ccpa', 'clm'], fn($m) => !self::moduleEnabled($m)));
            if ($offModules) {
                $where[] = "(t.module IS NULL OR t.module = '' OR t.module NOT IN ('" . implode("','", $offModules) . "'))";
            }
        }
        if ($category) {
            $where[] = 't.category = :category';
            $params[':category'] = $category;
        }
        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY t.name';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Look up a template by ID (numeric) or slug (string).
     * Automatically detects which one you passed -- because being
     * flexible about input types is the polite thing to do.
     */
    public function getTemplate($idOrSlug) {
        $field = is_numeric($idOrSlug) ? 'id' : 'slug';
        return $this->db->fetchOne(
            "SELECT * FROM assessment_templates WHERE {$field} = :value",
            [':value' => $idOrSlug]
        );
    }

    /**
     * Get all sections for a given template, sorted by their display order.
     * Sections are like chapters in the assessment book -- "Company Info",
     * "Security Controls", "Data Handling", etc.
     */
    public function getSections($templateId, bool $includeModulesOff = false) {
        $rows = $this->db->fetchAll(
            'SELECT * FROM assessment_sections WHERE template_id = :template_id ORDER BY sort_order',
            [':template_id' => $templateId]
        );
        if ($includeModulesOff) return $rows;
        // A section tagged with an optional module (Admin > Features) is left out
        // everywhere (form, completion, submit, exports) while that module is off.
        return array_values(array_filter($rows, function ($sec) {
            return self::moduleEnabled($sec['module'] ?? null);
        }));
    }

    /**
     * Whether an optional module is on (Admin > Features). No module = always on.
     * Known modules: ccpa, clm (app_config <module>_module_enabled = '1').
     */
    public static function moduleEnabled(?string $module): bool {
        $module = strtolower(trim((string)$module));
        if ($module === '') return true;
        if (!in_array($module, ['ccpa', 'clm'], true)) return false;
        return (string)getAppConfig($module . '_module_enabled', '0') === '1';
    }

    /**
     * Get all questions within a section, sorted by display order.
     * JSON-decodes the options field since some question types (dropdowns,
     * checkboxes) store their possible answers as JSON. Because of course they do.
     *
     * With an assessment id, questions added to the template after that assessment
     * was created are left out: it keeps the questions it was sent with.
     */
    public function getQuestions($sectionId, $assessmentId = null) {
        $questions = $this->db->fetchAll(
            'SELECT * FROM assessment_questions WHERE section_id = :section_id ORDER BY sort_order',
            [':section_id' => $sectionId]
        );
        if ($assessmentId !== null) {
            $questions = array_values(array_filter($questions, fn($q) => self::questionAppliesTo($q, (int)$assessmentId)));
        }

        // Decode JSON options for multi-choice questions
        foreach ($questions as &$q) {
            if ($q['options']) {
                $q['options'] = json_decode($q['options'], true);
            }
        }

        return $questions;
    }

    /**
     * Whether a question belongs to an assessment: first_assessment_id is the first
     * assessment it is asked in (0 = every one). Read from the row, so that a
     * database without the column yet behaves as before.
     */
    public static function questionAppliesTo(array $question, int $assessmentId): bool {
        return (int)($question['first_assessment_id'] ?? 0) <= $assessmentId;
    }

    /**
     * Get a single question by ID.
     */
    public function getQuestion($questionId) {
        return $this->db->fetchOne(
            'SELECT * FROM assessment_questions WHERE id = :id',
            [':id' => $questionId]
        );
    }

    /**
     * SECURITY (IDOR): verify a question actually belongs to a given template.
     * The public assessment-save endpoints resolve the assessment from its UUID
     * token but accept the question_id separately from the client. Without this
     * check a token holder could write responses for off-template / cross-template
     * questions (and abuse field-mapped questions like vendor_name). The
     * relationship is assessment_questions.section_id -> assessment_sections.template_id.
     */
    public function questionBelongsToTemplate($questionId, $templateId, $assessmentId = null) {
        $row = $this->db->fetchOne(
            'SELECT q.* FROM assessment_questions q
               JOIN assessment_sections s ON q.section_id = s.id
              WHERE q.id = :qid AND s.template_id = :tid',
            [':qid' => (int)$questionId, ':tid' => (int)$templateId]
        );
        return !empty($row) && ($assessmentId === null || self::questionAppliesTo($row, (int)$assessmentId));
    }

    /**
     * Get ALL questions for a template in one shot, with section info joined in.
     * Useful for bulk operations like calculating completion percentage or
     * exporting the full assessment. Sorted by section order, then question order.
     */
    public function getAllQuestions($templateId) {
        $questions = $this->db->fetchAll(
            'SELECT q.*, s.name as section_name, s.sort_order as section_order
             FROM assessment_questions q
             JOIN assessment_sections s ON q.section_id = s.id
             WHERE s.template_id = :template_id
             ORDER BY s.sort_order, q.sort_order',
            [':template_id' => $templateId]
        );

        // Same JSON decode dance as getQuestions()
        foreach ($questions as &$q) {
            if ($q['options']) {
                $q['options'] = json_decode($q['options'], true);
            }
        }

        return $questions;
    }

    // ========================================================================
    // TEMPLATE CRUD - Admin template builder operations
    // ========================================================================

    /**
     * Get a template with all its sections and questions loaded.
     * Used by the template builder edit view.
     */
    public function getTemplateWithSectionsAndQuestions($templateId) {
        $template = $this->getTemplate($templateId);
        if (!$template) return null;

        $template['sections'] = [];
        // The builder shows every section, including those of a module that is off.
        $sections = $this->getSections($templateId, true);
        foreach ($sections as $section) {
            $section['questions'] = $this->getQuestions($section['id']);
            $template['sections'][] = $section;
        }
        return $template;
    }

    /**
     * Generate a URL-safe slug from a template name. Appends a number if the slug
     * already exists so we never violate the unique constraint.
     */
    public function generateUniqueSlug($name) {
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        if (empty($slug)) $slug = 'template';

        $baseSlug = $slug;
        $counter = 1;
        while ($this->db->fetchOne('SELECT id FROM assessment_templates WHERE slug = :slug', [':slug' => $slug])) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
        return $slug;
    }

    /**
     * Create a new assessment template.
     */
    public function createTemplate($data) {
        $slug = $this->generateUniqueSlug($data['name']);
        $mode = $this->normalizeCertificateMode($data['certificate_upload_mode'] ?? null, $data['allow_certificate_upload'] ?? null);
        return $this->db->insert('assessment_templates', [
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? '',
            'category' => $data['category'] ?? 'vendor_assessment',
            'certificate_upload_mode' => $mode,
            // Kept in sync with the mode so existing checks that gate the cert-upload
            // UI keep working: enabled for both 'skip' and 'minimal'.
            'allow_certificate_upload' => $mode === 'none' ? 0 : 1,
            'certificate_upload_prompt' => $data['certificate_upload_prompt'] ?? null,
            'is_active' => 0, // New templates start inactive
        ]);
    }

    /**
     * Normalize a certificate-upload mode value to one of none|skip|minimal.
     * Falls back to the legacy boolean allow_certificate_upload when no explicit
     * mode is provided (so older callers keep working): true => 'skip'.
     */
    public function normalizeCertificateMode($mode, $legacyAllow = null) {
        $mode = is_string($mode) ? strtolower(trim($mode)) : '';
        if (in_array($mode, ['none', 'skip', 'minimal'], true)) {
            return $mode;
        }
        return !empty($legacyAllow) ? 'skip' : 'none';
    }

    /**
     * Update template metadata (name, description, category, certificate settings).
     */
    public function updateTemplate($templateId, $data) {
        $mode = $this->normalizeCertificateMode($data['certificate_upload_mode'] ?? null, $data['allow_certificate_upload'] ?? null);
        $update = [
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
            'category' => $data['category'] ?? 'vendor_assessment',
            'certificate_upload_mode' => $mode,
            'allow_certificate_upload' => $mode === 'none' ? 0 : 1,
            'certificate_upload_prompt' => $data['certificate_upload_prompt'] ?? null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        // Who may send it (ACL group names; empty = the default rules) and an
        // extra statement the submitter attests to. Only when the form sent them.
        if (array_key_exists('send_groups', $data)) {
            $groups = self::templateSendGroups(is_array($data['send_groups']) ? $data['send_groups'] : []);
            $update['send_groups'] = $groups ? json_encode($groups) : null;
        }
        if (array_key_exists('attestation_statement', $data)) {
            $st = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)$data['attestation_statement']));
            $update['attestation_statement'] = $st === '' ? null : mb_substr($st, 0, 2000);
        }
        return $this->db->update('assessment_templates', $update, 'id = :id', [':id' => $templateId]);
    }

    /**
     * Set which questions make up the "minimal" certificate-mode set for a template.
     * Flags the given question IDs (scoped to this template) include_in_minimal = 1 and
     * clears the flag on all other questions of the template. Pass an empty array to
     * clear the whole set. Uses the same section-subquery scoping as the SQL migrations.
     */
    public function setMinimalQuestions($templateId, array $questionIds) {
        $this->db->query(
            'UPDATE assessment_questions SET include_in_minimal = 0
             WHERE section_id IN (SELECT id FROM assessment_sections WHERE template_id = :tid)',
            [':tid' => $templateId]
        );

        $ids = array_values(array_unique(array_filter(array_map('intval', $questionIds))));
        if (empty($ids)) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = $ids;
        $params[] = (int)$templateId;
        $this->db->query(
            "UPDATE assessment_questions SET include_in_minimal = 1
             WHERE id IN ($placeholders)
               AND section_id IN (SELECT id FROM assessment_sections WHERE template_id = ?)",
            $params
        );
    }

    /**
     * Toggle template active/inactive.
     */
    public function toggleTemplate($templateId) {
        $template = $this->getTemplate($templateId);
        if (!$template) return false;
        $newState = $template['is_active'] ? 0 : 1;
        return $this->db->update('assessment_templates', [
            'is_active' => $newState,
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = :id', [':id' => $templateId]);
    }

    /** Whether a template is one the product ships (see BUILTIN_TEMPLATE_SLUGS). */
    public function isBuiltinTemplate($templateId): bool {
        $row = $this->db->fetchOne('SELECT slug FROM assessment_templates WHERE id = :id', [':id' => $templateId]);
        return $row && in_array($row['slug'], self::BUILTIN_TEMPLATE_SLUGS, true);
    }

    /**
     * Check if a template can be safely deleted (no linked assessments).
     */
    public function canDeleteTemplate($templateId) {
        if ($this->isBuiltinTemplate($templateId)) return false;
        $count = $this->db->fetchOne(
            'SELECT COUNT(*) as cnt FROM vendor_assessments WHERE template_id = :id',
            [':id' => $templateId]
        );
        return ($count['cnt'] ?? 0) == 0;
    }

    /**
     * Delete a template and all its sections/questions (CASCADE).
     */
    public function deleteTemplate($templateId) {
        return $this->db->query('DELETE FROM assessment_templates WHERE id = :id', [':id' => $templateId]);
    }

    /**
     * Deep-copy a template including all sections, questions, and conditional logic.
     * Remaps depends_on_question_id references to the new question IDs.
     */
    public function duplicateTemplate($templateId) {
        $source = $this->getTemplateWithSectionsAndQuestions($templateId);
        if (!$source) return false;

        // Create new template
        $newName = $source['name'] . ' (Copy)';
        $newTemplateId = $this->createTemplate([
            'name' => $newName,
            'description' => $source['description'],
            'category' => $source['category'] ?? 'vendor_assessment',
            'certificate_upload_mode' => $source['certificate_upload_mode'] ?? null,
            'allow_certificate_upload' => $source['allow_certificate_upload'],
            'certificate_upload_prompt' => $source['certificate_upload_prompt'],
        ]);

        // Map old question IDs to new ones for conditional logic remapping
        $questionIdMap = [];

        foreach ($source['sections'] as $section) {
            $newSectionId = $this->db->insert('assessment_sections', [
                'template_id' => $newTemplateId,
                'name' => $section['name'],
                'description' => $section['description'],
                'sort_order' => $section['sort_order'],
            ]);

            foreach ($section['questions'] as $q) {
                $newQuestionId = $this->db->insert('assessment_questions', [
                    'section_id' => $newSectionId,
                    'question_text' => $q['question_text'],
                    'question_type' => $q['question_type'],
                    'options' => is_array($q['options']) ? json_encode($q['options']) : $q['options'],
                    'is_required' => $q['is_required'],
                    'help_text' => $q['help_text'],
                    'sort_order' => $q['sort_order'],
                    'field_name' => $q['field_name'] ?? null,
                    'include_in_minimal' => $q['include_in_minimal'] ?? 0,
                    // depends_on fields will be remapped after all questions are created
                    'depends_on_question_id' => null,
                    'depends_on_value' => $q['depends_on_value'] ?? null,
                    'compliant_values' => $q['compliant_values'] ?? null,
                    'gap_if_unanswered' => (int)($q['gap_if_unanswered'] ?? 0),
                    'gap_severity' => $q['gap_severity'] ?? null,
                    'gap_guidance' => $q['gap_guidance'] ?? null,
                ]);
                $questionIdMap[$q['id']] = $newQuestionId;
            }
        }

        // Second pass: remap conditional logic references
        foreach ($source['sections'] as $section) {
            foreach ($section['questions'] as $q) {
                if (!empty($q['depends_on_question_id']) && isset($questionIdMap[$q['depends_on_question_id']])) {
                    $newQid = $questionIdMap[$q['id']];
                    $newDependsOn = $questionIdMap[$q['depends_on_question_id']];
                    $this->db->update('assessment_questions', [
                        'depends_on_question_id' => $newDependsOn,
                    ], 'id = :id', [':id' => $newQid]);
                }
            }
        }

        return $newTemplateId;
    }

}
