<?php
/**
 * Vendor Assessment Service - The Questionnaire Wrangler
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Manages the entire lifecycle of vendor security assessments -- from creation
 * to completion, with all the fun stuff in between: UUID-based access tokens
 * (so vendors can fill out forms without needing an account), multi-step forms
 * with autosave (because losing 45 minutes of checkbox-clicking is soul-crushing),
 * certificate uploads, and even auto-triggering FAIR analysis when an assessment
 * completes. Think of it as the project manager for vendor questionnaires: it
 * creates them, tracks them, nags about them, and celebrates when they're done.
 */

class VendorAssessmentService {
    private $db;
    /** @var array per-template custom-item maps cache (see getOnboardingCustomMaps) */
    private $customMapsCache = [];

    /**
     * Grab the database singleton and we're off to the races.
     */
    /**
     * The role slugs that can be granted per-section / per-question visibility on
     * ONBOARDING templates. 'super_admin' is the is_super_admin flag (not an ACL
     * group). Empty selection on a section/question = visible to everyone.
     */
    const VISIBILITY_ROLES = ['stakeholder', 'cyber_tprm', 'administrator', 'auditor', 'procurement', 'legal', 'super_admin'];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Decode a visible_roles value (JSON string or array) into a clean slug list.
     */
    private static function decodeRoles($value) {
        if (is_array($value)) {
            $arr = $value;
        } elseif (is_string($value) && $value !== '') {
            $arr = json_decode($value, true);
        } else {
            $arr = [];
        }
        if (!is_array($arr)) $arr = [];
        return array_values(array_filter(array_map('strval', $arr), function ($r) { return $r !== ''; }));
    }

    /**
     * Sanitize a visible_roles input (from the template builder) down to the known
     * VISIBILITY_ROLES, returning a JSON string or null when nothing valid remains.
     */
    public static function sanitizeVisibleRoles($value) {
        $valid = array_values(array_intersect(self::decodeRoles($value), self::VISIBILITY_ROLES));
        return empty($valid) ? null : json_encode($valid);
    }

    /**
     * Decide whether a viewer may see an item given its visible_roles value.
     * Empty/NULL restriction = visible to everyone. Super admins always pass.
     * Otherwise the viewer must belong to one of the listed groups.
     *
     * @param mixed $visibleRoles JSON string / array stored on the section or question
     * @param array $viewerGroups the viewer's ACL group slugs
     * @param bool  $isSuperAdmin whether the viewer has the is_super_admin flag
     */
    public static function roleGatePasses($visibleRoles, array $viewerGroups, $isSuperAdmin) {
        if ($isSuperAdmin) return true;
        $roles = self::decodeRoles($visibleRoles);
        if (empty($roles)) return true; // unrestricted
        return count(array_intersect($viewerGroups, $roles)) > 0;
    }

    /**
     * Sanitize an editable_roles input. Same role universe as visible_roles.
     */
    public static function sanitizeEditableRoles($value) {
        return self::sanitizeVisibleRoles($value);
    }

    /**
     * Decide whether a viewer may EDIT an item given its editable_roles value.
     * Unlike visibility, an empty/NULL restriction means NO ONE may edit (edit is
     * grant-only — "no one until granted"); a role must be explicitly listed.
     * Super admins always pass.
     *
     * @param mixed $editableRoles JSON string / array stored on the section or question
     * @param array $viewerGroups  the viewer's ACL group slugs
     * @param bool  $isSuperAdmin  whether the viewer has the is_super_admin flag
     */
    public static function roleCanEdit($editableRoles, array $viewerGroups, $isSuperAdmin) {
        if ($isSuperAdmin) return true;
        $roles = self::decodeRoles($editableRoles);
        if (empty($roles)) return false; // grant-only: nobody edits until a role is added
        return count(array_intersect($viewerGroups, $roles)) > 0;
    }

    /**
     * Decide whether a viewer may SEE an item. Edit access always implies
     * visibility. Super admins always pass.
     *
     * The default for empty visible_roles depends on $isCustom:
     *  - STANDARD items (isCustom=false): empty visible_roles = visible to ALL
     *    (the original onboarding questions behave as they always have).
     *  - CUSTOM items (isCustom=true): visibility is GRANT-ONLY — an empty
     *    visible_roles means visible to NO ONE except super admins and any role
     *    explicitly granted visible_roles or editable_roles. Added (custom) fields
     *    and sections stay hidden until a role is granted.
     *
     * @param mixed $visibleRoles  visible_roles value on the section/question
     * @param mixed $editableRoles editable_roles value on the section/question
     * @param bool  $isCustom      whether the item is a custom onboarding field/section
     */
    public static function roleCanSee($visibleRoles, $editableRoles, array $viewerGroups, $isSuperAdmin, $isCustom = false) {
        if ($isSuperAdmin) return true;
        if ($isCustom) {
            // Grant-only: must be explicitly listed under visible_roles...
            $vis = self::decodeRoles($visibleRoles);
            if (!empty($vis) && count(array_intersect($viewerGroups, $vis)) > 0) return true;
        } else {
            // Standard: empty visible_roles = visible to everyone.
            if (self::roleGatePasses($visibleRoles, $viewerGroups, $isSuperAdmin)) return true;
        }
        // ...or hold edit access, which always implies visibility.
        return self::roleCanEdit($editableRoles, $viewerGroups, $isSuperAdmin);
    }

    /**
     * Per-template custom maps: which sections and questions are "custom" (i.e.
     * added beyond the original onboarding questions). A question is custom when
     * its field_name is set but is NOT a real vendor_onboarding_requests column.
     * A section is custom when it contains no standard (real-column) question.
     * Only onboarding-category templates have this distinction; for any other
     * category every item is treated as standard (empty maps).
     *
     * Result: ['sections' => [sectionId => true], 'questions' => [questionId => true]].
     * Cached per template id for the lifetime of the service instance.
     */
    public function getOnboardingCustomMaps($templateId) {
        $templateId = (int)$templateId;
        if (isset($this->customMapsCache[$templateId])) return $this->customMapsCache[$templateId];

        $out = ['sections' => [], 'questions' => []];
        $tpl = $this->db->fetchOne('SELECT category FROM assessment_templates WHERE id = :id', [':id' => $templateId]);
        if (!$tpl || ($tpl['category'] ?? '') !== 'onboarding') {
            return $this->customMapsCache[$templateId] = $out;
        }
        $known = $this->getVendorColumnSet();
        foreach ($this->getSections($templateId) as $sec) {
            $sectionHasStandard = false;
            foreach ($this->getQuestions($sec['id']) as $q) {
                $fn = trim((string)($q['field_name'] ?? ''));
                if ($fn === '') continue;                       // informational: neither custom nor standard
                if (isset($known[strtolower($fn)])) {
                    $sectionHasStandard = true;                 // maps to a real column => standard
                } else {
                    $out['questions'][(int)$q['id']] = true;    // custom field
                }
            }
            if (!$sectionHasStandard) $out['sections'][(int)$sec['id']] = true; // custom section
        }
        return $this->customMapsCache[$templateId] = $out;
    }

    /**
     * Reads the SQL schema file and runs each statement to create the assessment
     * tables if they don't already exist. Ignores "already exists" and "duplicate"
     * errors because this might run on every deploy and we don't want it to
     * explode just because the tables were already there. Kind of like a
     * polite "CREATE TABLE IF NOT EXISTS" but for multiple statements.
     */
    public function initializeTables() {
        $schemaFile = dirname(__DIR__) . '/schema/vendor_assessments.sql';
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
     */
    public function getQuestions($sectionId) {
        $questions = $this->db->fetchAll(
            'SELECT * FROM assessment_questions WHERE section_id = :section_id ORDER BY sort_order',
            [':section_id' => $sectionId]
        );

        // Decode JSON options for multi-choice questions
        foreach ($questions as &$q) {
            if ($q['options']) {
                $q['options'] = json_decode($q['options'], true);
            }
        }

        return $questions;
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
    public function questionBelongsToTemplate($questionId, $templateId) {
        $row = $this->db->fetchOne(
            'SELECT q.id FROM assessment_questions q
               JOIN assessment_sections s ON q.section_id = s.id
              WHERE q.id = :qid AND s.template_id = :tid',
            [':qid' => (int)$questionId, ':tid' => (int)$templateId]
        );
        return !empty($row);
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

    /**
     * Check if a template can be safely deleted (no linked assessments).
     */
    public function canDeleteTemplate($templateId) {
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

    // ========================================================================
    // SECTION CRUD
    // ========================================================================

    /**
     * Create a new section in a template.
     */
    public function createSection($templateId, $data) {
        // Get next sort order
        $max = $this->db->fetchOne(
            'SELECT COALESCE(MAX(sort_order), 0) as max_order FROM assessment_sections WHERE template_id = :tid',
            [':tid' => $templateId]
        );
        return $this->db->insert('assessment_sections', [
            'template_id' => $templateId,
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
            'sort_order' => ($max['max_order'] ?? 0) + 1,
            'visible_roles' => array_key_exists('visible_roles', $data) ? $data['visible_roles'] : null,
            'editable_roles' => array_key_exists('editable_roles', $data) ? $data['editable_roles'] : null,
        ]);
    }

    /**
     * Update a section's name and description.
     */
    public function updateSection($sectionId, $data) {
        $update = [
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
        ];
        if (array_key_exists('visible_roles', $data)) {
            $update['visible_roles'] = $data['visible_roles'];
        }
        if (array_key_exists('editable_roles', $data)) {
            $update['editable_roles'] = $data['editable_roles'];
        }
        return $this->db->update('assessment_sections', $update, 'id = :id', [':id' => $sectionId]);
    }

    /**
     * Delete a section (CASCADE deletes its questions too).
     */
    public function deleteSection($sectionId) {
        // Clear any depends_on references pointing to questions in this section
        $this->db->query(
            'UPDATE assessment_questions SET depends_on_question_id = NULL, depends_on_value = NULL WHERE depends_on_question_id IN (SELECT id FROM assessment_questions WHERE section_id = :sid)',
            [':sid' => $sectionId]
        );
        return $this->db->query('DELETE FROM assessment_sections WHERE id = :id', [':id' => $sectionId]);
    }

    /**
     * Reorder sections by an array of section IDs in the desired order.
     */
    public function reorderSections($templateId, $sectionIds) {
        // Two-pass to avoid unique constraint (template_id, sort_order) conflicts:
        // Pass 1: set all to negative offsets (guaranteed unique, no conflicts)
        foreach ($sectionIds as $order => $sectionId) {
            $this->db->update('assessment_sections', [
                'sort_order' => -($order + 1),
            ], 'id = :id AND template_id = :tid', [':id' => $sectionId, ':tid' => $templateId]);
        }
        // Pass 2: set to final positive values
        foreach ($sectionIds as $order => $sectionId) {
            $this->db->update('assessment_sections', [
                'sort_order' => $order + 1,
            ], 'id = :id AND template_id = :tid', [':id' => $sectionId, ':tid' => $templateId]);
        }
        return true;
    }

    // ========================================================================
    // QUESTION CRUD
    // ========================================================================

    /**
     * Create a new question in a section.
     */
    public function createQuestion($sectionId, $data) {
        $max = $this->db->fetchOne(
            'SELECT COALESCE(MAX(sort_order), 0) as max_order FROM assessment_questions WHERE section_id = :sid',
            [':sid' => $sectionId]
        );
        return $this->db->insert('assessment_questions', [
            'section_id' => $sectionId,
            'question_text' => $data['question_text'],
            'question_type' => $data['question_type'] ?? 'text',
            'options' => !empty($data['options']) ? (is_array($data['options']) ? json_encode($data['options']) : $data['options']) : null,
            'is_required' => isset($data['is_required']) ? (int)$data['is_required'] : 1,
            'help_text' => $data['help_text'] ?? null,
            'sort_order' => ($max['max_order'] ?? 0) + 1,
            'field_name' => !empty($data['field_name']) ? $data['field_name'] : null,
            'depends_on_question_id' => !empty($data['depends_on_question_id']) ? (int)$data['depends_on_question_id'] : null,
            'depends_on_value' => $data['depends_on_value'] ?? null,
            'visible_roles' => array_key_exists('visible_roles', $data) ? $data['visible_roles'] : null,
            'editable_roles' => array_key_exists('editable_roles', $data) ? $data['editable_roles'] : null,
        ] + self::gapRuleColumns($data));
    }

    /**
     * Internal gap rule of a question (never shown to the vendor): which answers
     * are compliant, whether no answer is a gap, a severity and reviewer guidance.
     * Only the keys present in $data are returned, so callers that do not send a
     * gap rule leave the stored one untouched.
     */
    public static function gapRuleColumns(array $data): array {
        $out = [];
        if (array_key_exists('compliant_values', $data)) {
            $vals = $data['compliant_values'];
            if (!is_array($vals)) $vals = self::dependsValues((string)$vals);
            $vals = array_values(array_unique(array_filter(array_map(function ($v) {
                return is_scalar($v) ? mb_substr(trim((string)$v), 0, 500) : '';
            }, $vals), 'strlen')));
            $out['compliant_values'] = $vals ? json_encode($vals, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
        }
        if (array_key_exists('gap_if_unanswered', $data)) {
            $out['gap_if_unanswered'] = !empty($data['gap_if_unanswered']) && (string)$data['gap_if_unanswered'] !== '0' ? 1 : 0;
        }
        if (array_key_exists('gap_severity', $data)) {
            $sev = strtolower(trim((string)$data['gap_severity']));
            $out['gap_severity'] = in_array($sev, ['high', 'medium', 'low'], true) ? $sev : null;
        }
        if (array_key_exists('gap_guidance', $data)) {
            $g = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)$data['gap_guidance']));
            $out['gap_guidance'] = $g === '' ? null : mb_substr($g, 0, 4000);
        }
        return $out;
    }

    /**
     * Update an existing question.
     */
    public function updateQuestion($questionId, $data) {
        $update = [
            'question_text' => $data['question_text'],
            'question_type' => $data['question_type'] ?? 'text',
            'options' => !empty($data['options']) ? (is_array($data['options']) ? json_encode($data['options']) : $data['options']) : null,
            'is_required' => isset($data['is_required']) ? (int)$data['is_required'] : 1,
            'help_text' => $data['help_text'] ?? null,
            'field_name' => !empty($data['field_name']) ? $data['field_name'] : null,
            'depends_on_question_id' => !empty($data['depends_on_question_id']) ? (int)$data['depends_on_question_id'] : null,
            'depends_on_value' => $data['depends_on_value'] ?? null,
        ];
        if (array_key_exists('visible_roles', $data)) {
            $update['visible_roles'] = $data['visible_roles'];
        }
        if (array_key_exists('editable_roles', $data)) {
            $update['editable_roles'] = $data['editable_roles'];
        }
        $update += self::gapRuleColumns($data);
        return $this->db->update('assessment_questions', $update, 'id = :id', [':id' => $questionId]);
    }

    /**
     * Delete a question and clear any conditional references pointing to it.
     */
    public function deleteQuestion($questionId) {
        // Clear depends_on references from other questions pointing to this one
        $this->db->query(
            'UPDATE assessment_questions SET depends_on_question_id = NULL, depends_on_value = NULL WHERE depends_on_question_id = :qid',
            [':qid' => $questionId]
        );
        // Remove any stored answers for this field FIRST. The responses.question_id
        // foreign key is RESTRICT, so the question delete below would otherwise fail
        // whenever a vendor has answered it. Deleting a field intentionally discards
        // the data it holds (the UI warns the user before this runs).
        $this->db->query(
            'DELETE FROM vendor_assessment_responses WHERE question_id = :qid',
            [':qid' => $questionId]
        );
        return $this->db->query('DELETE FROM assessment_questions WHERE id = :id', [':id' => $questionId]);
    }

    /**
     * Reorder questions within a section by an array of question IDs.
     */
    public function reorderQuestions($sectionId, $questionIds) {
        // Two-pass to avoid unique constraint (section_id, sort_order) conflicts:
        // Pass 1: set all to negative offsets (guaranteed unique, no conflicts)
        foreach ($questionIds as $order => $questionId) {
            $this->db->update('assessment_questions', [
                'sort_order' => -($order + 1),
            ], 'id = :id AND section_id = :sid', [':id' => $questionId, ':sid' => $sectionId]);
        }
        // Pass 2: set to final positive values
        foreach ($questionIds as $order => $questionId) {
            $this->db->update('assessment_questions', [
                'sort_order' => $order + 1,
            ], 'id = :id AND section_id = :sid', [':id' => $questionId, ':sid' => $sectionId]);
        }
        return true;
    }

    /**
     * Get the number of active assessments linked to a template.
     */
    public function getAssessmentCountForTemplate($templateId) {
        $result = $this->db->fetchOne(
            'SELECT COUNT(*) as cnt FROM vendor_assessments WHERE template_id = :id',
            [':id' => $templateId]
        );
        return $result['cnt'] ?? 0;
    }

    /**
     * Check if a question's conditional dependency is met given the current responses.
     * Returns true if the question should be visible (no dependency or dependency is met).
     */
    /**
     * The values a conditional question waits for. depends_on_value holds either
     * one value (the original format) or a JSON array meaning "any of these".
     * An empty list means "shown once the parent has any answer".
     */
    public static function dependsValues($raw): array {
        $raw = trim((string)$raw);
        if ($raw === '') return [];
        if ($raw[0] === '[') {
            $list = json_decode($raw, true);
            if (is_array($list)) {
                $out = [];
                foreach ($list as $v) {
                    if (is_scalar($v) && trim((string)$v) !== '') $out[] = trim((string)$v);
                }
                return array_values(array_unique($out));
            }
        }
        return [$raw];
    }

    /**
     * Question help text as safe HTML for the "?" panel. Help is plain text:
     * every line is escaped; blank lines separate paragraphs; lines starting
     * with "- " become a bullet list; a leading "Example:"/"Examples:" style
     * label (word + colon) is bolded. No markup from the text is ever kept.
     */
    public static function renderHelpHtml(string $text): string {
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));
        if ($text === '') return '';
        $out = '';
        $para = [];
        $list = [];
        $flushPara = function () use (&$para, &$out) {
            if ($para) { $out .= '<p>' . implode('<br>', $para) . '</p>'; $para = []; }
        };
        $flushList = function () use (&$list, &$out) {
            if ($list) { $out .= '<ul><li>' . implode('</li><li>', $list) . '</li></ul>'; $list = []; }
        };
        foreach (explode("\n", $text) as $line) {
            $line = trim($line);
            if ($line === '') { $flushPara(); $flushList(); continue; }
            if (strpos($line, '- ') === 0) {
                $flushPara();
                $list[] = htmlspecialchars(substr($line, 2), ENT_QUOTES, 'UTF-8');
                continue;
            }
            $flushList();
            $safe = htmlspecialchars($line, ENT_QUOTES, 'UTF-8');
            if (preg_match('/^([A-Z][A-Za-z ]{1,30}:)(.*)$/u', $safe, $m)) {
                $safe = '<span class="qhelp-lead">' . $m[1] . '</span>' . $m[2];
            }
            $para[] = $safe;
        }
        $flushPara();
        $flushList();
        return $out;
    }

    /** Store-ready form of a list of condition values: '' / one value / JSON array. */
    public static function encodeDependsValues(array $values): ?string {
        $clean = [];
        foreach ($values as $v) {
            $v = trim((string)$v);
            if ($v !== '' && !in_array($v, $clean, true)) $clean[] = $v;
        }
        if (!$clean) return null;
        if (count($clean) === 1 && $clean[0][0] !== '[') return $clean[0];
        return json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** True when a saved answer (plain or JSON array) matches any wanted value. */
    public static function answerMatches($answer, array $wanted): bool {
        $answer = (string)$answer;
        if ($answer === '') return false;
        if (!$wanted) return true;
        $given = [$answer];
        $decoded = json_decode($answer, true);
        if (is_array($decoded)) {
            $given = array_map(function ($v) { return is_scalar($v) ? (string)$v : ''; }, $decoded);
        }
        foreach ($given as $g) {
            if (in_array(trim($g), $wanted, true)) return true;
        }
        return false;
    }

    /** depends_on_* of one question, cached per request (for walking chains). */
    private $dependsCache = [];
    private function questionDepends(int $qid): ?array {
        if (!array_key_exists($qid, $this->dependsCache)) {
            $row = $this->db->fetchOne(
                'SELECT id, depends_on_question_id, depends_on_value FROM assessment_questions WHERE id = :id',
                ['id' => $qid]
            );
            $this->dependsCache[$qid] = $row ?: null;
        }
        return $this->dependsCache[$qid];
    }

    /**
     * Whether a question applies, given the saved answers. A conditional question
     * applies only when its parent's answer is one of the wanted values AND the
     * parent itself applies, so a chain collapses when an earlier answer changes
     * (a stale answer on a hidden parent no longer keeps its children open).
     */
    public function isQuestionVisible($question, $responses, int $depth = 0) {
        if (empty($question['depends_on_question_id'])) {
            return true;
        }
        if ($depth > 25) return false; // cycle guard
        $parentId = (int)$question['depends_on_question_id'];
        $wanted = self::dependsValues($question['depends_on_value'] ?? '');

        if (!isset($responses[$parentId]) || (string)($responses[$parentId]['response_value'] ?? '') === '') {
            return false;
        }
        if (!self::answerMatches($responses[$parentId]['response_value'], $wanted)) {
            return false;
        }
        $parent = $this->questionDepends($parentId);
        if ($parent && !empty($parent['depends_on_question_id'])) {
            return $this->isQuestionVisible($parent, $responses, $depth + 1);
        }
        return true;
    }

    /**
     * Creates a brand new assessment and generates a UUID token for vendor access.
     *
     * The UUID is the magic key -- vendors get a link with this token and can
     * fill out the assessment without logging in. It's like a one-time password
     * but for questionnaires.
     *
     * Also updates the linked vendor record with contact info if provided,
     * so we're always keeping that data fresh.
     *
     * Returns the new assessment ID, UUID, and expiry date.
     */
    public function createAssessment($templateId, $vendorName, $vendorEmail, $vendorContactName = null, $vendorContactEmail = null, $vendorRequestId = null, $createdBy = null, $expiresInDays = 30, $prefillFromPrior = false) {
        // A template of an optional module that is off (Admin > Features) cannot be sent.
        $modRow = $this->db->fetchOne('SELECT module FROM assessment_templates WHERE id = :id', [':id' => (int)$templateId]);
        if ($modRow && !self::moduleEnabled($modRow['module'] ?? null)) {
            throw new RuntimeException('This assessment template belongs to a module that is turned off.');
        }
        $uuid = $this->generateUUID();
        $expiresAt = date('Y-m-d H:i:s', strtotime("+{$expiresInDays} days"));

        $insertId = $this->db->insert('vendor_assessments', [
            'uuid' => $uuid,
            'template_id' => $templateId,
            'vendor_request_id' => $vendorRequestId,
            'vendor_name' => $vendorName,
            'vendor_email' => $vendorEmail,
            'vendor_contact_name' => $vendorContactName,
            'vendor_contact_email' => $vendorContactEmail,
            'status' => 'pending',
            'expires_at' => $expiresAt,
            'created_by' => $createdBy
        ]);

        // If this assessment is linked to a vendor onboarding request AND
        // we have contact info, update the vendor record too. Belt and suspenders.
        if ($vendorRequestId && ($vendorContactName || $vendorContactEmail)) {
            $vendorUpdate = [];
            if ($vendorContactName) {
                $vendorUpdate['primary_contact_details'] = $vendorContactName;
            }
            if ($vendorContactEmail) {
                $vendorUpdate['primary_contact_email'] = $vendorContactEmail;
            }
            if (!empty($vendorUpdate)) {
                $this->db->update('vendor_onboarding_requests', $vendorUpdate, 'id = :id', [':id' => $vendorRequestId]);
            }
        }

        // Pre-populate this fresh assessment with the answers from the vendor's
        // most recent completed assessment of the same template, so a returning
        // vendor only updates what changed instead of starting from a blank form.
        //
        // This is restricted on TWO axes so a new form can never inherit another
        // vendor's answers (cross-vendor data leak):
        //   1. $prefillFromPrior must be explicitly enabled -- only the
        //      re-assessment flow in vendor-assessments.php sets it.
        //   2. The template must be a recurring vendor assessment, NOT an
        //      'onboarding' template -- a new vendor onboarding always starts blank.
        // Wrapped in a guard -- a pre-fill hiccup must never block creation.
        $prefilledCount = 0;
        if ($prefillFromPrior) {
            $tplRow = $this->db->fetchOne('SELECT category FROM assessment_templates WHERE id = :id', [':id' => $templateId]);
            $isOnboardingTpl = $tplRow && (($tplRow['category'] ?? '') === 'onboarding');
            if (!$isOnboardingTpl) {
                try {
                    $prefilledCount = $this->prefillFromPriorAssessment(
                        $insertId,
                        $templateId,
                        $vendorRequestId,
                        $vendorEmail,
                        $vendorContactEmail
                    );
                } catch (Exception $e) {
                    error_log('Assessment pre-fill from prior assessment failed: ' . $e->getMessage());
                }
            }
        }

        return [
            'id' => $insertId,
            'uuid' => $uuid,
            'expires_at' => $expiresAt,
            'prefilled_count' => $prefilledCount
        ];
    }

    /**
     * Copies answers from a vendor's previous completed assessment into a newly
     * created one so they can edit rather than re-enter everything.
     *
     * Matching is conservative on purpose -- we only ever copy between assessments
     * built from the SAME template, because responses are keyed by the template's
     * question IDs. If the templates differ, the question IDs wouldn't line up and
     * we'd attach answers to the wrong questions.
     *
     * Vendor matching prefers the linked onboarding record (vendor_request_id);
     * when that's missing we fall back to the contact/vendor email address.
     *
     * File-upload answers are intentionally NOT copied -- the vendor should attach
     * current documents (a SOC 2 report from last year may well be expired), and
     * copying the reference would point at the previous assessment's stored file.
     *
     * Returns the number of answers copied (0 if no suitable prior assessment).
     */
    private function prefillFromPriorAssessment($newAssessmentId, $templateId, $vendorRequestId, $vendorEmail, $vendorContactEmail) {
        $priorId = $this->findPriorCompletedAssessmentId(
            $templateId,
            $vendorRequestId,
            $vendorEmail,
            $vendorContactEmail,
            $newAssessmentId
        );
        if (!$priorId) {
            return 0;
        }

        // Questions of type 'file' are skipped -- the vendor re-uploads documents.
        $fileQuestionIds = [];
        $fileRows = $this->db->fetchAll(
            "SELECT q.id
             FROM assessment_questions q
             JOIN assessment_sections s ON q.section_id = s.id
             WHERE s.template_id = :tid AND q.question_type = 'file'",
            [':tid' => $templateId]
        );
        foreach ($fileRows as $row) {
            $fileQuestionIds[$row['id']] = true;
        }

        $responses = $this->db->fetchAll(
            'SELECT question_id, response_value, file_path
             FROM vendor_assessment_responses
             WHERE assessment_id = :sid',
            [':sid' => $priorId]
        );

        $copied = 0;
        foreach ($responses as $r) {
            // Skip file-upload answers (by question type or stored file reference)
            if (isset($fileQuestionIds[$r['question_id']]) || !empty($r['file_path'])) {
                continue;
            }
            // Nothing useful to carry forward for empty answers
            if ($r['response_value'] === null || $r['response_value'] === '') {
                continue;
            }
            $this->db->insert('vendor_assessment_responses', [
                'assessment_id' => $newAssessmentId,
                'question_id' => $r['question_id'],
                'response_value' => $r['response_value']
            ]);
            $copied++;
        }

        return $copied;
    }

    /**
     * Finds the most recent COMPLETED assessment to copy answers from, scoped to
     * the given template. Tries the linked onboarding record first, then falls
     * back to matching on the contact/vendor email address.
     *
     * Returns the prior assessment ID, or null when there's nothing to copy.
     */
    private function findPriorCompletedAssessmentId($templateId, $vendorRequestId, $vendorEmail, $vendorContactEmail, $excludeId) {
        // 1. Match by the linked vendor onboarding request (most reliable)
        if (!empty($vendorRequestId)) {
            $row = $this->db->fetchOne(
                "SELECT id
                 FROM vendor_assessments
                 WHERE template_id = :tid
                   AND vendor_request_id = :vrid
                   AND status = 'completed'
                   AND id != :exclude
                 ORDER BY COALESCE(completed_at, updated_at, created_at) DESC
                 LIMIT 1",
                [':tid' => $templateId, ':vrid' => $vendorRequestId, ':exclude' => $excludeId]
            );
            if ($row) {
                return $row['id'];
            }

            // SECURITY (OPE-036): when a vendor request id was supplied, confine the
            // prior-answer search to that request. Do NOT fall through to the global
            // email match below -- otherwise a caller could prefill (and read) another
            // vendor's completed answers by supplying that vendor's email alongside
            // their own request id. A first assessment on a request legitimately has
            // nothing to carry over, so returning null here is the correct result.
            return null;
        }

        // 2. Fall back to matching on email (contact email or general vendor email).
        //    Only reached when NO request id was supplied (a genuinely new vendor keyed
        //    by email), e.g. the rule-triggered assessment path for an unlinked vendor.
        $emails = [];
        foreach ([$vendorContactEmail, $vendorEmail] as $email) {
            $email = strtolower(trim((string)$email));
            if ($email !== '' && !in_array($email, $emails, true)) {
                $emails[] = $email;
            }
        }
        if (empty($emails)) {
            return null;
        }

        // Native prepared statements (EMULATE_PREPARES => false) don't allow a
        // named placeholder to appear more than once, so give each column its own.
        $params = [':tid' => $templateId, ':exclude' => $excludeId];
        $clauses = [];
        foreach ($emails as $i => $email) {
            $params[":emc{$i}"] = $email;
            $params[":emv{$i}"] = $email;
            $clauses[] = "LOWER(vendor_contact_email) = :emc{$i} OR LOWER(vendor_email) = :emv{$i}";
        }
        $emailWhere = '(' . implode(' OR ', $clauses) . ')';

        $row = $this->db->fetchOne(
            "SELECT id
             FROM vendor_assessments
             WHERE template_id = :tid
               AND status = 'completed'
               AND id != :exclude
               AND {$emailWhere}
             ORDER BY COALESCE(completed_at, updated_at, created_at) DESC
             LIMIT 1",
            $params
        );

        return $row ? $row['id'] : null;
    }

    /**
     * Look up an assessment by its UUID token.
     * This is how vendors access their assessment -- they hit a URL with the token
     * and we find the matching assessment. Joins in the template info so we know
     * what type of assessment it is and whether certificate uploads are allowed.
     */
    public function getAssessmentByUUID($uuid) {
        $assessment = $this->db->fetchOne(
            'SELECT a.*, t.name as template_name, t.slug as template_slug,
                    t.allow_certificate_upload, t.certificate_upload_prompt, t.certificate_upload_mode,
                    t.category as template_category
             FROM vendor_assessments a
             JOIN assessment_templates t ON a.template_id = t.id
             WHERE a.uuid = :uuid',
            [':uuid' => $uuid]
        );

        return $assessment;
    }

    /**
     * Same as getAssessmentByUUID but uses the internal numeric ID.
     * For internal admin operations where we already know the ID.
     */
    public function getAssessmentById($id) {
        return $this->db->fetchOne(
            'SELECT a.*, t.name as template_name, t.slug as template_slug,
                    t.allow_certificate_upload, t.certificate_upload_prompt, t.certificate_upload_mode,
                    t.category as template_category
             FROM vendor_assessments a
             JOIN assessment_templates t ON a.template_id = t.id
             WHERE a.id = :id',
            [':id' => $id]
        );
    }

    /**
     * Get all assessments for the admin dashboard view.
     * Joins in a bunch of user info to figure out who the stakeholder is.
     * The COALESCE chain tries: assigned stakeholder -> owner -> original creator.
     * It's like a game of "who's responsible for this?" but in SQL.
     * Supports filtering by status and template_id.
     */
    public function getAllAssessments($filters = []) {
        // This query is a bit of a beast -- it joins through multiple tables to
        // figure out who the stakeholder is for each assessment. The priority is:
        // 1. Explicitly assigned 'stakeholder' role
        // 2. Assigned 'owner' role
        // 3. Whoever created the vendor onboarding request (last resort)
        $sql = "SELECT a.*, t.name as template_name, u.full_name as created_by_name,
                       COALESCE(stakeholder_user.full_name, owner_user.full_name, vor_creator.full_name) as stakeholder_name,
                       COALESCE(stakeholder_user.email, owner_user.email, vor_creator.email) as stakeholder_email,
                       COALESCE(stakeholder_user.username, owner_user.username, vor_creator.username) as stakeholder_username
                FROM vendor_assessments a
                JOIN assessment_templates t ON a.template_id = t.id
                LEFT JOIN users u ON a.created_by = u.id
                LEFT JOIN vendor_onboarding_requests vor ON a.vendor_request_id = vor.id
                LEFT JOIN users vor_creator ON vor.created_by = vor_creator.id
                LEFT JOIN vendor_onboarding_stakeholders vos_stakeholder
                    ON a.vendor_request_id = vos_stakeholder.request_id AND vos_stakeholder.role = 'stakeholder'
                LEFT JOIN users stakeholder_user ON vos_stakeholder.user_id = stakeholder_user.id
                LEFT JOIN vendor_onboarding_stakeholders vos_owner
                    ON a.vendor_request_id = vos_owner.request_id AND vos_owner.role = 'owner'
                LEFT JOIN users owner_user ON vos_owner.user_id = owner_user.id";

        $where = [];
        $params = [];

        // Optional filters -- tack on WHERE clauses as needed
        if (!empty($filters['status'])) {
            $where[] = 'a.status = :status';
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['template_id'])) {
            $where[] = 'a.template_id = :template_id';
            $params[':template_id'] = $filters['template_id'];
        }

        if (!empty($filters['category'])) {
            $where[] = 't.category = :category';
            $params[':category'] = $filters['category'];
        }

        // SECURITY (BOLA): when a scope_user_id is supplied (set for scoped roles
        // such as stakeholders), restrict the result set to assessments the user
        // created or is assigned to (stakeholder/owner on the vendor request),
        // rather than returning the entire org inventory and its bearer tokens.
        if (!empty($filters['scope_user_id'])) {
            $where[] = '(a.created_by = :scope_uid
                         OR EXISTS (SELECT 1 FROM vendor_onboarding_stakeholders vse
                                    WHERE vse.request_id = a.vendor_request_id
                                      AND vse.user_id = :scope_uid2))';
            $params[':scope_uid'] = (int)$filters['scope_user_id'];
            $params[':scope_uid2'] = (int)$filters['scope_user_id'];
        }

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY a.created_at DESC';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Updates the status of an assessment and handles side effects:
     * - 'in_progress': Sets the started_at timestamp (once)
     * - 'completed': Sets the completed_at timestamp AND triggers FAIR analysis
     *
     * The FAIR auto-trigger is the sneaky cool part -- when a vendor finishes
     * their assessment AND they have an SRS score, we auto-create a draft
     * FAIR analysis so the risk team doesn't have to start from scratch.
     */
    public function updateStatus($assessmentId, $status) {
        $updateData = [
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        if ($status === 'in_progress') {
            // Only set started_at the first time -- don't overwrite if they
            // paused and came back later
            $assessment = $this->getAssessmentById($assessmentId);
            if (!$assessment['started_at']) {
                $updateData['started_at'] = date('Y-m-d H:i:s');
            }
        } elseif ($status === 'completed') {
            $updateData['completed_at'] = date('Y-m-d H:i:s');
        }

        $result = $this->db->update('vendor_assessments', $updateData, 'id = :id', [':id' => $assessmentId]);

        // When an assessment is completed, sync field_name-mapped responses
        // back to the vendor_onboarding_requests record, then check for FAIR analysis
        // and process any assessment triggers.
        if ($status === 'completed') {
            $this->syncAssessmentToVendor($assessmentId);
            $this->triggerFairAnalysisIfNeeded($assessmentId);
            $this->processAssessmentTriggers($assessmentId);
            // A Shadow SaaS request form: mark the request submitted and tell the reviewers.
            try {
                require_once __DIR__ . '/ShadowSaasRequestService.php';
                (new ShadowSaasRequestService($this->db))->onAssessmentCompleted((int)$assessmentId);
            } catch (Throwable $e) {
                error_log('Shadow SaaS request completion hook failed for assessment ' . $assessmentId . ': ' . $e->getMessage());
            }
        }

        return $result;
    }

    /** Workflow rule trigger events. */
    const RULE_EVENT_ASSESSMENT_COMPLETED = 'assessment_completed';
    const RULE_EVENT_VENDOR_APPROVED      = 'vendor_approved';

    /** How far up a chain of rule-created assessments the loop guard looks. */
    const RULE_CHAIN_MAX_DEPTH = 50;

    /**
     * The target templates of a workflow rule, in order, without duplicates.
     * target_template_ids (JSON array) holds the full list; target_template_id is
     * the first target and is all that rules saved before multi-target support
     * carry, so it is always included.
     */
    public static function ruleTargetTemplateIds(array $rule): array
    {
        $ids = [];
        $primary = (int)($rule['target_template_id'] ?? 0);
        if ($primary > 0) $ids[$primary] = $primary;
        if (!empty($rule['target_template_ids'])) {
            $decoded = json_decode((string)$rule['target_template_ids'], true);
            if (is_array($decoded)) {
                foreach ($decoded as $v) {
                    $v = (int)$v;
                    if ($v > 0) $ids[$v] = $v;
                }
            }
        }
        return array_values($ids);
    }

    /**
     * Whether a completed assessment's responses satisfy a rule's condition.
     * 'always' rules have no question and match every completion; 'equals'
     * rules compare the answer to the question (multi-select: contains).
     */
    private function ruleConditionMatches(array $rule, array $responses): bool
    {
        if (($rule['condition_operator'] ?? 'equals') === 'always') return true;

        $qid = (int)($rule['question_id'] ?? 0);
        if ($qid <= 0 || !isset($responses[$qid]) || empty($responses[$qid]['response_value'])) {
            return false;
        }
        $responseValue  = $responses[$qid]['response_value'];
        $conditionValue = (string)($rule['condition_value'] ?? '');

        if (in_array($rule['question_type'] ?? '', ['checkbox', 'button_group_multi'], true)) {
            $decoded = json_decode($responseValue, true);
            return is_array($decoded) && in_array($conditionValue, $decoded);
        }
        return $responseValue === $conditionValue;
    }

    /**
     * Template ids of an assessment and every assessment above it in its rule
     * chain (triggered_by_assessment_id). A rule never creates a template that
     * is already in the chain, so rules A -> B and B -> A cannot ping-pong a
     * vendor with an endless series of assessments.
     */
    private function assessmentChainTemplateIds(array $assessment): array
    {
        $ids = [(int)$assessment['template_id'] => true];
        $seen = [(int)$assessment['id'] => true];
        $parentId = (int)($assessment['triggered_by_assessment_id'] ?? 0);
        for ($depth = 0; $parentId > 0 && $depth < self::RULE_CHAIN_MAX_DEPTH; $depth++) {
            if (isset($seen[$parentId])) break;
            $seen[$parentId] = true;
            $row = $this->db->fetchOne(
                "SELECT id, template_id, triggered_by_assessment_id FROM vendor_assessments WHERE id = :id",
                [':id' => $parentId]
            );
            if (!$row) break;
            $ids[(int)$row['template_id']] = true;
            $parentId = (int)($row['triggered_by_assessment_id'] ?? 0);
        }
        return $ids;
    }

    /**
     * Process workflow rules when an assessment is completed.
     *
     * Each active 'assessment_completed' rule on the completed assessment's
     * template is checked: 'always' rules match every completion, 'equals'
     * rules match when the vendor's answer to the rule's question equals the
     * value. A matching rule creates one assessment per target template for the
     * same vendor and emails it to the rule's recipient. A rule never fires
     * twice for the same assessment and target, and never creates a template
     * already in this assessment's chain (loop guard). Triggered assessments run
     * this same check when they are completed, which is what chains them.
     */
    private function processAssessmentTriggers($assessmentId) {
        try {
            $assessment = $this->getAssessmentById($assessmentId);
            if (!$assessment) return;

            $rules = $this->db->fetchAll(
                "SELECT r.*, q.question_type
                 FROM assessment_workflow_rules r
                 LEFT JOIN assessment_questions q ON r.question_id = q.id
                 WHERE r.source_template_id = :tid
                   AND r.is_active = 1
                   AND COALESCE(r.trigger_event, 'assessment_completed') = 'assessment_completed'
                 ORDER BY r.id",
                [':tid' => $assessment['template_id']]
            );
            if (empty($rules)) return;

            $responses = $this->getResponses($assessmentId);
            $chain = $this->assessmentChainTemplateIds($assessment);

            // Resolve the vendor contact. The source assessment's vendor_email can be
            // the internal requester (e.g. the stakeholder who initiated onboarding,
            // since it defaults to the logged-in user's email at creation time). The
            // vendor's actual contact is captured in the onboarding form and synced to
            // vendor_onboarding_requests.primary_contact_email, so prefer that when the
            // assessment is linked to an onboarding request.
            $vendorContactEmail = $assessment['vendor_contact_email'] ?? null;
            $vendorContactName  = $assessment['vendor_contact_name'] ?? null;
            if (!empty($assessment['vendor_request_id'])) {
                $onboardingContact = $this->db->fetchOne(
                    "SELECT id, primary_contact_email, primary_contact_details
                     FROM vendor_onboarding_requests WHERE id = ?",
                    [$assessment['vendor_request_id']]
                );
                // The questionnaire respondent, when set as the default, wins.
                $rcpt = $onboardingContact ? self::assessmentRecipientFor($this->db, $onboardingContact) : ['email' => ''];
                if (!empty($rcpt['email'])) {
                    $vendorContactEmail = $rcpt['email'];
                    if (!empty($rcpt['name'])) {
                        $vendorContactName = $rcpt['name'];
                    } elseif ($rcpt['source'] === 'respondent') {
                        $vendorContactName = null;
                    }
                }
            }

            $context = [
                'vendor_request_id'          => $assessment['vendor_request_id'],
                'vendor_name'                => $assessment['vendor_name'],
                'vendor_email'               => $assessment['vendor_email'],
                'vendor_contact_name'        => $vendorContactName,
                'vendor_contact_email'       => $vendorContactEmail,
                'prefill_contact_email'      => $assessment['vendor_contact_email'] ?? null,
                'created_by'                 => $assessment['created_by'],
                'triggered_by_assessment_id' => (int)$assessmentId,
            ];

            foreach ($rules as $rule) {
                $ruleId = (int)$rule['id'];
                if (!$this->ruleConditionMatches($rule, $responses)) continue;

                foreach (self::ruleTargetTemplateIds($rule) as $targetTemplateId) {
                    if (isset($chain[$targetTemplateId])) {
                        error_log("Workflow rule #{$ruleId} skipped template {$targetTemplateId} for assessment {$assessmentId}: already in this assessment chain");
                        continue;
                    }
                    // Don't fire the same rule twice for the same assessment and target.
                    $existing = $this->db->fetchOne(
                        "SELECT id FROM vendor_assessments
                         WHERE triggered_by_assessment_id = :aid
                           AND triggered_by_rule_id = :rid
                           AND template_id = :tid",
                        [':aid' => $assessmentId, ':rid' => $ruleId, ':tid' => $targetTemplateId]
                    );
                    if ($existing) continue;

                    $ctx = $context;
                    $ctx['triggered_by_question_id'] = (($rule['condition_operator'] ?? 'equals') === 'always')
                        ? null : ((int)$rule['question_id'] ?: null);
                    $this->createTriggeredAssessment($rule, $targetTemplateId, $ctx);
                }
            }
        } catch (Exception $e) {
            error_log('Failed to process workflow rules: ' . $e->getMessage());
        }
    }

    /**
     * Process 'vendor_approved' workflow rules for a vendor that has just been
     * approved: each active rule creates its target assessments for the vendor
     * and sends them. Each rule creates each target at most once per vendor, so
     * re-approving a vendor (inactive -> approved) does not send them again.
     * $approvedBy is the approving user; the new assessments are created as
     * them and the 'creator' recipient is them. Returns the number created.
     */
    public function processVendorApprovedTriggers($vendorRequestId, $approvedBy = null) {
        $created = 0;
        $vendorRequestId = (int)$vendorRequestId;
        if ($vendorRequestId <= 0) return 0;
        try {
            $rules = $this->db->fetchAll(
                "SELECT r.* FROM assessment_workflow_rules r
                 WHERE r.trigger_event = 'vendor_approved' AND r.is_active = 1
                 ORDER BY r.id"
            );
            if (empty($rules)) return 0;

            $vendor = $this->db->fetchOne(
                "SELECT id, vendor_name, primary_contact_email, primary_contact_details, status
                 FROM vendor_onboarding_requests WHERE id = :id",
                [':id' => $vendorRequestId]
            );
            if (!$vendor || ($vendor['status'] ?? '') !== 'approved') return 0;

            $rcpt = self::assessmentRecipientFor($this->db, $vendor);
            $contactEmail = filter_var($rcpt['email'] ?? '', FILTER_VALIDATE_EMAIL) ? $rcpt['email'] : '';
            $vendorName = trim((string)($vendor['vendor_name'] ?? '')) ?: ('Vendor #' . $vendorRequestId);

            $context = [
                'vendor_request_id'          => $vendorRequestId,
                'vendor_name'                => $vendorName,
                'vendor_email'               => $contactEmail,
                'vendor_contact_name'        => $rcpt['name'] ?? null,
                'vendor_contact_email'       => $contactEmail !== '' ? $contactEmail : null,
                'prefill_contact_email'      => $contactEmail !== '' ? $contactEmail : null,
                'created_by'                 => $approvedBy ? (int)$approvedBy : null,
                'triggered_by_assessment_id' => null,
                'triggered_by_question_id'   => null,
            ];

            foreach ($rules as $rule) {
                $ruleId = (int)$rule['id'];
                foreach (self::ruleTargetTemplateIds($rule) as $targetTemplateId) {
                    $existing = $this->db->fetchOne(
                        "SELECT id FROM vendor_assessments
                         WHERE vendor_request_id = :vid
                           AND triggered_by_rule_id = :rid
                           AND template_id = :tid
                           AND triggered_by_assessment_id IS NULL",
                        [':vid' => $vendorRequestId, ':rid' => $ruleId, ':tid' => $targetTemplateId]
                    );
                    if ($existing) continue;
                    if ($this->createTriggeredAssessment($rule, $targetTemplateId, $context)) $created++;
                }
            }
        } catch (Exception $e) {
            error_log('Failed to process vendor-approved workflow rules: ' . $e->getMessage());
        }
        return $created;
    }

    /**
     * Create one rule-triggered assessment and email it to the rule's recipient
     * (vendor contact, the vendor's stakeholder, or the creator). Returns the
     * new assessment id, or 0 when the target template is missing or inactive.
     */
    private function createTriggeredAssessment(array $rule, $targetTemplateId, array $ctx) {
        $ruleId = (int)$rule['id'];
        $targetTemplateId = (int)$targetTemplateId;

        $targetTemplate = $this->db->fetchOne(
            "SELECT id, module FROM assessment_templates WHERE id = :id AND is_active = 1",
            [':id' => $targetTemplateId]
        );
        if (!$targetTemplate || !self::moduleEnabled($targetTemplate['module'] ?? null)) return 0;

        $uuid = $this->generateUUID();
        $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
        $assignTo = $rule['assign_to'] ?? 'vendor';
        $vendorRequestId = $ctx['vendor_request_id'] ?: null;

        $triggeredId = $this->db->insert('vendor_assessments', [
            'uuid' => $uuid,
            'template_id' => $targetTemplateId,
            'vendor_request_id' => $vendorRequestId,
            'vendor_name' => $ctx['vendor_name'],
            'vendor_email' => (string)($ctx['vendor_email'] ?? ''),
            'vendor_contact_name' => $ctx['vendor_contact_name'],
            'vendor_contact_email' => $ctx['vendor_contact_email'],
            'status' => 'pending',
            'expires_at' => $expiresAt,
            'triggered_by_assessment_id' => $ctx['triggered_by_assessment_id'],
            'triggered_by_question_id' => $ctx['triggered_by_question_id'] ?? null,
            'triggered_by_rule_id' => $ruleId,
            'created_by' => $ctx['created_by'],
        ]);

        // Carry forward answers from a prior completed assessment of the
        // same (target) template for this vendor, just like manual creation.
        try {
            $this->prefillFromPriorAssessment(
                $triggeredId,
                $targetTemplateId,
                $vendorRequestId,
                $ctx['vendor_email'],
                $ctx['prefill_contact_email'] ?? null
            );
        } catch (Exception $e) {
            error_log('Triggered assessment pre-fill failed: ' . $e->getMessage());
        }

        $source = $ctx['triggered_by_assessment_id'] ? ('assessment ' . (int)$ctx['triggered_by_assessment_id']) : ('approval of vendor ' . (int)$vendorRequestId);
        error_log("Workflow rule #{$ruleId} created assessment {$triggeredId} (template {$targetTemplateId}) from {$source}, assign_to '{$assignTo}'");

        $this->sendTriggeredAssessment($rule, (int)$triggeredId, $uuid, $targetTemplateId, $expiresAt, $ctx);

        return (int)$triggeredId;
    }

    /**
     * Email a rule-created assessment the way a manual send does. It goes to
     * the rule's recipient (vendor contact, stakeholder or creator), and the
     * vendor's stakeholder gets their own copy marked as sent by the workflow.
     * The New Assessment form copies the stakeholder by default, so before this
     * a workflow send told nobody inside the company.
     *
     * When the email cannot reach the recipient (no contact email on file, an
     * invalid address, or a failed send), the stakeholder gets the link and the
     * reason, so someone can pass it on. Every outcome is audited, including
     * email being turned off. A successful send is recorded as the initial send,
     * so the reminders cron does not email it a second time. Never throws.
     */
    private function sendTriggeredAssessment(array $rule, int $assessmentId, string $uuid, int $templateId, string $expiresAt, array $ctx): void
    {
        $ruleId = (int)$rule['id'];
        $assignTo = $rule['assign_to'] ?? 'vendor';
        $vendorRequestId = (int)($ctx['vendor_request_id'] ?? 0);
        $vendorName = (string)($ctx['vendor_name'] ?? '');
        $audit = [
            'trigger'          => 'workflow_rule',
            'workflow_rule_id' => $ruleId,
            'workflow_event'   => $rule['trigger_event'] ?? self::RULE_EVENT_ASSESSMENT_COMPLETED,
        ];

        try {
            $assessmentUrl = baseUrl('vendor-assessment.php?token=' . $uuid);
            $recipientEmail = '';
            $recipientName = null;

            if ($assignTo === 'stakeholder' && $vendorRequestId) {
                $stakeholder = self::stakeholderFor($this->db, $vendorRequestId);
                if ($stakeholder) {
                    $recipientEmail = $stakeholder['email'];
                    $recipientName = $stakeholder['name'];
                }
            } elseif ($assignTo === 'creator' && !empty($ctx['created_by'])) {
                $creator = $this->db->fetchOne(
                    "SELECT email, full_name FROM users WHERE id = :id",
                    [':id' => (int)$ctx['created_by']]
                );
                if ($creator) {
                    $recipientEmail = (string)$creator['email'];
                    $recipientName = $creator['full_name'];
                }
            }
            // Default: the vendor contact (resolved by the caller, preferring the
            // onboarding request's respondent / primary contact).
            if (trim($recipientEmail) === '') {
                $recipientEmail = (string)(($ctx['vendor_contact_email'] ?? '') ?: ($ctx['vendor_email'] ?? ''));
                $recipientName = $ctx['vendor_contact_name'] ?? null;
            }
            $recipientEmail = strtolower(trim($recipientEmail));
            $audit['recipient_email'] = $recipientEmail;
            $audit['recipient_name'] = $recipientName;

            require_once __DIR__ . '/EmailService.php';
            $emailService = new EmailService($this->db, new Encryption());
            if (!$emailService->isEnabled()) {
                self::auditEvent($this->db, 'assessment_send_failed', $assessmentId, $audit + ['error' => 'Email notifications are disabled.']);
                return;
            }

            $fullName = $recipientName;
            if (!$fullName && $vendorRequestId) {
                $onboardingRecord = $this->db->fetchOne(
                    "SELECT primary_contact_details FROM vendor_onboarding_requests WHERE id = ?",
                    [$vendorRequestId]
                );
                $fullName = !empty($onboardingRecord['primary_contact_details']) ? $onboardingRecord['primary_contact_details'] : null;
            }
            $ruleLabel = trim((string)($rule['name'] ?? '')) !== '' ? trim((string)$rule['name']) : ('#' . $ruleId);

            if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                $error = $recipientEmail === ''
                    ? 'No recipient email: the vendor has no contact email on file.'
                    : 'Invalid recipient email address.';
                self::auditEvent($this->db, 'assessment_send_failed', $assessmentId, $audit + ['error' => $error]
                    + $this->tellStakeholderUndelivered($emailService, $vendorRequestId, $recipientEmail, $ruleLabel, $error, $vendorName, $assessmentUrl, $templateId, $fullName, $expiresAt));
                return;
            }

            if ($vendorRequestId > 0) {
                $note = 'Sent automatically by the workflow rule "' . $ruleLabel . '" to {vendor_contact_email}. '
                      . 'If it does not reach them, copy the link or email it again from the Assessments tab of {vendor_name}.';
                $sent = self::sendAssessmentWithStakeholder(
                    $emailService, $this->db, $vendorRequestId, true, $note,
                    $recipientEmail, $vendorName, $assessmentUrl, $recipientName, $templateId, $fullName, $expiresAt
                );
            } else {
                $sent = $emailService->sendAssessmentEmail(
                    $recipientEmail, $vendorName, $assessmentUrl, $recipientName, $templateId, $fullName, $expiresAt
                );
            }

            if (!empty($sent['success'])) {
                self::recordInitialSend($this->db, $assessmentId, $recipientEmail, $expiresAt);
                $delivery = $sent['stakeholder'] ?? null;
                self::auditEvent($this->db, 'assessment_sent', $assessmentId, $audit + [
                    'stakeholder_email'    => in_array($delivery, ['cc', 'copy'], true) ? ($sent['stakeholder_email'] ?? null) : null,
                    'stakeholder_delivery' => $delivery,
                ]);
                return;
            }

            $error = (string)($sent['message'] ?? 'The email could not be sent.');
            self::auditEvent($this->db, 'assessment_send_failed', $assessmentId, $audit + ['error' => $error]
                + $this->tellStakeholderUndelivered($emailService, $vendorRequestId, $recipientEmail, $ruleLabel, $error, $vendorName, $assessmentUrl, $templateId, $fullName, $expiresAt));
        } catch (Throwable $e) {
            error_log('Workflow rule email failed for assessment ' . $assessmentId . ': ' . $e->getMessage());
            self::auditEvent($this->db, 'assessment_send_failed', $assessmentId, $audit + ['error' => 'The email could not be sent.']);
        }
    }

    /**
     * A workflow could not email its assessment: send the vendor's stakeholder
     * the link and the reason, unless the stakeholder was the one it failed to
     * reach. Returns audit fields describing what happened.
     */
    private function tellStakeholderUndelivered(EmailService $emailService, int $vendorRequestId, string $failedEmail, string $ruleLabel, string $reason,
                                                string $vendorName, string $assessmentUrl, int $templateId, ?string $fullName, string $expiresAt): array
    {
        $stakeholder = $vendorRequestId > 0 ? self::stakeholderFor($this->db, $vendorRequestId) : null;
        if (!$stakeholder || $stakeholder['email'] === $failedEmail) {
            return [];
        }
        $note = 'The workflow rule "' . $ruleLabel . '" created this assessment for ' . $vendorName
              . ' but could not email it. ' . $reason . ' '
              . 'Send the vendor the link below, or add their contact email and use Email on the vendor\'s Assessments tab.';
        $r = $emailService->sendAssessmentEmail(
            $stakeholder['email'], $vendorName, $assessmentUrl, null, $templateId, $fullName, $expiresAt, null,
            ['stakeholder_note' => $note, 'to_name' => $stakeholder['name'] ?? '']
        );
        return [
            'stakeholder_email'    => $stakeholder['email'],
            'stakeholder_delivery' => !empty($r['success']) ? 'notified_undelivered' : 'copy_failed',
        ];
    }

    /**
     * Record that an assessment's first email went out, so the reminders cron
     * (phase 1, initial send) does not send it again.
     */
    public static function recordInitialSend(Database $db, int $assessmentId, string $email, ?string $expiresAt): void
    {
        try {
            $expiresDate = $expiresAt ? date('Y-m-d', strtotime($expiresAt)) : date('Y-m-d', strtotime('+30 days'));
            $db->query(
                "INSERT INTO vendor_assessment_reminders (assessment_id, reminder_type, expires_at, sent_at, email_sent_to, status)
                 VALUES (?, 'initial', ?, NOW(), ?, 'sent')
                 ON DUPLICATE KEY UPDATE status = 'sent', sent_at = NOW(), email_sent_to = VALUES(email_sent_to)",
                [$assessmentId, $expiresDate, $email]
            );
        } catch (Throwable $e) {
            error_log('Assessment reminder tracking insert failed: ' . $e->getMessage());
        }
    }

    /**
     * The signed-in user's standing for sending assessments:
     *   full        admin, super admin or cyber_tprm: may send any template
     *   groups      their active ACL group names (lowercase)
     *   assigned    holds assessment.send_assigned (send templates listing a group of theirs)
     *   all_vendors may act on every vendor (onboarding.read or an org-wide group)
     */
    public static function sendContext(): array
    {
        $session = Session::getInstance();
        $auth = Auth::getInstance();
        $acl = ACL::getInstance();
        $full = (bool)$session->get('is_super_admin') || $auth->isAdmin()
            || $acl->hasGroup(['administrator', 'cyber_tprm']);
        return [
            'full'        => $full,
            'groups'      => array_map('strtolower', $acl->getUserGroups()),
            'assigned'    => $acl->hasPermission('assessment.send_assigned'),
            'all_vendors' => $full || $acl->hasPermission('onboarding.read')
                || $acl->hasGroup(['procurement', 'legal']),
        ];
    }

    /** The ACL group names a template's send_groups lists (sanitized, lowercase). */
    public static function templateSendGroups($raw): array
    {
        $list = is_array($raw) ? $raw : json_decode((string)$raw, true);
        if (!is_array($list)) return [];
        $out = [];
        foreach ($list as $g) {
            $g = strtolower(trim((string)$g));
            if ($g !== '' && preg_match('/^[a-z0-9_]{1,64}$/', $g) && !in_array($g, $out, true)) $out[] = $g;
        }
        return $out;
    }

    /**
     * How a user may send one template:
     *   full     admin / cyber_tprm: any template, any vendor
     *   assigned the template lists one of the user's groups and they hold
     *            assessment.send_assigned
     *   deny     the template lists groups and none applies to the user
     *   default  the template lists no groups: the page's usual rules apply
     */
    public static function templateSendAccess(array $template, array $ctx): string
    {
        // A template of a module that is off (Admin > Features) cannot be sent.
        if (!self::moduleEnabled($template['module'] ?? null)) return 'deny';
        if (!empty($ctx['full'])) return 'full';
        $groups = self::templateSendGroups($template['send_groups'] ?? null);
        if (!$groups) return 'default';
        if (!empty($ctx['assigned']) && array_intersect($groups, $ctx['groups'] ?? [])) return 'assigned';
        return 'deny';
    }

    /**
     * May this user send or resend this assessment? Org-wide reviewers (admin,
     * cyber_tprm, procurement) may; anyone else only when they created the
     * assessment, created its vendor, or are linked to the vendor as stakeholder
     * or alternate (the scope vendor-assessments.php lists for them). Callers
     * refuse auditors before asking: they are read-only on assessments.
     */
    public static function canSendAssessment(Database $db, array $assessment, int $userId, bool $isReviewer, ?array $ctx = null): bool
    {
        // A template can name the groups allowed to send it (send_groups). That
        // restriction wins over the reviewer shortcut: only admin, cyber_tprm and
        // members of a listed group holding assessment.send_assigned may send it.
        $ctx = $ctx ?? self::sendContext();
        $tpl = $db->fetchOne('SELECT id, send_groups, module FROM assessment_templates WHERE id = :id',
            [':id' => (int)($assessment['template_id'] ?? 0)]) ?: [];
        $access = self::templateSendAccess($tpl, $ctx);
        if ($access === 'full') return true;
        if ($access === 'deny') return false;
        if ($access === 'assigned' && !empty($ctx['all_vendors'])) return true;
        if ($access === 'default' && $isReviewer) return true;
        if ($userId <= 0) return false;
        if ((int)($assessment['created_by'] ?? 0) === $userId) return true;
        $vrid = (int)($assessment['vendor_request_id'] ?? 0);
        if ($vrid <= 0) return false;
        return !empty($db->fetchOne(
            'SELECT 1 AS x FROM vendor_onboarding_requests r
             WHERE r.id = :rid AND (r.created_by = :uid
               OR EXISTS (SELECT 1 FROM vendor_onboarding_stakeholders s WHERE s.request_id = r.id AND s.user_id = :uid2))',
            [':rid' => $vrid, ':uid' => $userId, ':uid2' => $userId]
        ));
    }

    /**
     * The latest email outcome of each assessment, from the audit log:
     * [assessment_id => ['ok' => bool, 'at' => UTC 'Y-m-d H:i:s', 'to' => email, 'error' => ?string]].
     * Assessments never emailed are absent.
     */
    public static function lastSendOutcomes(Database $db, array $assessmentIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $assessmentIds), fn($i) => $i > 0)));
        if (!$ids) return [];
        $out = [];
        try {
            $rows = $db->fetchAll(
                "SELECT record_id, action, new_values, created_at FROM audit_log
                 WHERE table_name = 'vendor_assessments'
                   AND action IN ('assessment_sent', 'assessment_send_failed')
                   AND record_id IN (" . implode(',', $ids) . ")
                 ORDER BY id"
            );
        } catch (Throwable $e) {
            error_log('lastSendOutcomes lookup failed: ' . $e->getMessage());
            return [];
        }
        foreach ($rows as $r) {
            $v = json_decode((string)$r['new_values'], true) ?: [];
            $out[(int)$r['record_id']] = [
                'ok'    => $r['action'] === 'assessment_sent',
                'at'    => (string)$r['created_at'],
                'to'    => (string)($v['recipient_email'] ?? ''),
                'error' => isset($v['error']) ? (string)$v['error'] : null,
            ];
        }
        return $out;
    }

    /**
     * Sync assessment responses back to the linked vendor_onboarding_requests record.
     *
     * For onboarding-category templates, questions can have a field_name that maps
     * directly to a column in vendor_onboarding_requests. When the assessment is
     * completed, we copy each response value into the corresponding vendor field.
     *
     * Values like "Yes"/"No" from radio buttons are normalized to lowercase to match
     * the ENUM expectations in the vendor table.
     */
    private function syncAssessmentToVendor($assessmentId) {
        try {
            $assessment = $this->getAssessmentById($assessmentId);
            if (!$assessment || !$assessment['vendor_request_id']) {
                return;
            }

            // Fetch all responses with their field_name mapping
            $responses = $this->db->fetchAll(
                "SELECT q.field_name, r.response_value
                 FROM vendor_assessment_responses r
                 JOIN assessment_questions q ON r.question_id = q.id
                 WHERE r.assessment_id = :aid AND q.field_name IS NOT NULL AND q.field_name != ''",
                [':aid' => $assessmentId]
            );

            // Always update the assessment's own vendor_name from a vendor_name field response
            foreach ($responses as $row) {
                if ($row['field_name'] === 'vendor_name' && $row['response_value'] !== null && trim($row['response_value']) !== '') {
                    $this->db->update('vendor_assessments', [
                        'vendor_name' => trim($row['response_value'])
                    ], 'id = :id', [':id' => $assessmentId]);
                    break;
                }
            }

            // Sync field_name-mapped responses to vendor_onboarding_requests for
            // onboarding AND vendor_assessment templates. Vendor assessments can also
            // map to onboarding-category fields (e.g. vendor_use_ai) so the linked
            // onboarding request stays in sync as the assessment is filled out.
            $template = $this->db->fetchOne(
                'SELECT category FROM assessment_templates WHERE id = :id',
                [':id' => $assessment['template_id']]
            );
            if (!$template || !in_array($template['category'], ['onboarding', 'vendor_assessment'], true)) {
                return;
            }

            // Allowlist of vendor_onboarding_requests columns that can be written to
            $allowedFields = [
                'vendor_name', 'vendor_domain', 'vendor_sisterdomains', 'vendor_id', 'vendor_type',
                'relationship_manager', 'expected_procurement_date',
                'product_service_description', 'target_user_count',
                'primary_contact_email', 'primary_contact_details',
                'primary_contact_title', 'primary_contact_phone', 'vat_number',
                'nda_in_place', 'vendor_competitors', 'vsu_onboarded',
                'confidential_info_shared', 'confidential_info_justification',
                'cross_border_transfer', 'cross_border_justification',
                'offsite_data_hosting', 'offsite_data_justification',
                'remote_network_access', 'remote_access_justification',
                'source_code_access', 'source_code_justification',
                'critical_business_function', 'critical_function_justification',
                'unauthorized_disclosure_impact', 'unauthorized_disclosure_justification',
                'unauthorized_modification_impact', 'disruption_impact',
                'saml_sso_support', 'is_saas', 'vendor_use_ai',
                'pii_record_count', 'spii_record_count', 'sox_record_count',
                'business_impact', 'additional_information',
                'cost_center', 'project',
            ];
            // CCPA scoping answers come only from the internal onboarding request,
            // never from a questionnaire the vendor fills in.
            if ($template['category'] === 'onboarding') {
                $allowedFields = array_merge($allowedFields, self::CCPA_SCOPING_FIELDS);
            }

            // Fields that use ENUM('yes','no','') -- need lowercase normalization
            $yesNoFields = [
                'nda_in_place', 'vsu_onboarded',
                'confidential_info_shared', 'cross_border_transfer',
                'offsite_data_hosting', 'remote_network_access',
                'source_code_access', 'critical_business_function', 'is_saas', 'vendor_use_ai',
            ];
            $yesNoFields = array_merge($yesNoFields, self::CCPA_SCOPING_FIELDS);

            // Fields that use ENUM('yes','no','unknown','')
            $yesNoUnknownFields = ['saml_sso_support'];

            // Fields that use ENUM('low','moderate','high','severe','')
            $impactFields = [
                'unauthorized_disclosure_impact',
                'unauthorized_modification_impact',
                'disruption_impact',
            ];

            // Integer fields
            $intFields = ['pii_record_count', 'spii_record_count', 'sox_record_count', 'cost_center'];

            // Decimal fields
            $decimalFields = ['business_impact'];

            $updateData = [];
            foreach ($responses as $row) {
                $field = $row['field_name'];
                $value = $row['response_value'];

                if (!in_array($field, $allowedFields, true) || $value === null || $value === '') {
                    continue;
                }

                // Normalize values based on field type
                if (in_array($field, $yesNoFields, true)) {
                    $value = strtolower(trim($value));
                    if (!in_array($value, ['yes', 'no'], true)) continue;
                } elseif (in_array($field, $yesNoUnknownFields, true)) {
                    $value = strtolower(trim($value));
                    if (!in_array($value, ['yes', 'no', 'unknown'], true)) continue;
                } elseif (in_array($field, $impactFields, true)) {
                    $value = strtolower(trim($value));
                    if (!in_array($value, ['low', 'moderate', 'high', 'severe'], true)) continue;
                } elseif (in_array($field, $intFields, true)) {
                    $value = intval($value);
                } elseif (in_array($field, $decimalFields, true)) {
                    $value = floatval($value);
                } elseif ($field === 'vendor_domain') {
                    // Store just the domain even if the vendor pasted a full URL
                    $value = normalizeVendorDomain($value);
                    if ($value === '') continue;
                } else {
                    $value = trim($value);
                }

                $updateData[$field] = $value;
            }

            // When the assessment is completed, also transition the onboarding
            // request from draft to submitted so it enters the review workflow.
            $currentRequest = $this->db->fetchOne(
                'SELECT status, vendor_name FROM vendor_onboarding_requests WHERE id = :id',
                [':id' => $assessment['vendor_request_id']]
            );
            // Only onboarding-category assessments should advance the request
            // out of draft. A completed vendor assessment must not flip the
            // workflow status of the underlying onboarding request.
            if ($template['category'] === 'onboarding' && $currentRequest && $currentRequest['status'] === 'draft') {
                $updateData['status'] = 'submitted';
                $updateData['submitted_at'] = date('Y-m-d H:i:s');
            }

            // If no field_name mappings provided a vendor_name, fall back to
            // the assessment's own vendor_name (set during autosave).
            if (empty($updateData['vendor_name']) && !empty($assessment['vendor_name']) && $assessment['vendor_name'] !== '(New Vendor)') {
                if (empty($currentRequest['vendor_name'])) {
                    $updateData['vendor_name'] = $assessment['vendor_name'];
                }
            }

            if (!empty($updateData)) {
                $this->db->update(
                    'vendor_onboarding_requests',
                    $updateData,
                    'id = :id',
                    [':id' => $assessment['vendor_request_id']]
                );
            }
            if ($template['category'] === 'onboarding') {
                self::recomputeCcpaFlag($this->db, (int)$assessment['vendor_request_id'], null);
            }
        } catch (Exception $e) {
            error_log('Failed to sync assessment to vendor record: ' . $e->getMessage());
        }
    }

    /**
     * Gaps in one assessment: every visible question with a gap rule whose answer
     * is not a compliant one (or that is unanswered, when the rule says so).
     * Gap rules are internal (compliant_values, gap_severity, gap_guidance) and
     * never shown to the vendor. Each gap carries the reviewer's disposition
     * from assessment_gap_reviews, defaulting to open.
     *
     * @return array<int, array> ordered by section, then question
     */
    public function evaluateGaps(int $assessmentId): array {
        $assessment = $this->db->fetchOne('SELECT id, template_id FROM vendor_assessments WHERE id = :id', [':id' => $assessmentId]);
        if (!$assessment) return [];
        $responses = $this->getResponses($assessmentId);
        $reviews = [];
        try {
            foreach ($this->db->fetchAll('SELECT * FROM assessment_gap_reviews WHERE assessment_id = :id', [':id' => $assessmentId]) as $r) {
                $reviews[(int)$r['question_id']] = $r;
            }
        } catch (Exception $e) { /* table missing before the schema update */ }
        $gaps = [];
        foreach ($this->getSections((int)$assessment['template_id']) as $sec) {
            foreach ($this->getQuestions($sec['id']) as $qq) {
                $compliant = self::dependsValues($qq['compliant_values'] ?? '');
                $ifUnanswered = !empty($qq['gap_if_unanswered']);
                if (!$compliant && !$ifUnanswered) continue;
                if (!$this->isQuestionVisible($qq, $responses)) continue;
                $answer = (string)($responses[$qq['id']]['response_value'] ?? '');
                $isGap = false;
                if ($answer === '') {
                    $isGap = $ifUnanswered || false;
                } elseif ($compliant) {
                    $given = json_decode($answer, true);
                    $given = is_array($given) ? array_map('strval', $given) : [$answer];
                    foreach ($given as $g) {
                        if (!in_array(trim($g), $compliant, true)) { $isGap = true; break; }
                    }
                }
                if (!$isGap) continue;
                $rev = $reviews[(int)$qq['id']] ?? null;
                $gaps[] = [
                    'question_id' => (int)$qq['id'],
                    'section' => $sec['name'],
                    'question' => $qq['question_text'],
                    'answer' => $answer,
                    'compliant' => $compliant,
                    'severity' => in_array($qq['gap_severity'] ?? '', ['high', 'medium', 'low'], true) ? $qq['gap_severity'] : 'medium',
                    'guidance' => (string)($qq['gap_guidance'] ?? ''),
                    'status' => $rev['status'] ?? 'open',
                    'note' => $rev['note'] ?? '',
                    'action_id' => isset($rev['action_id']) ? (int)$rev['action_id'] : null,
                    'updated_by_name' => $rev['updated_by_name'] ?? '',
                    'updated_at' => $rev['updated_at'] ?? null,
                ];
            }
        }
        return $gaps;
    }

    /** Gap counts of one assessment: open (open + remediating) and total, by severity. */
    public function gapSummary(int $assessmentId): array {
        $sum = ['total' => 0, 'open' => 0, 'high_open' => 0];
        foreach ($this->evaluateGaps($assessmentId) as $g) {
            $sum['total']++;
            if (in_array($g['status'], ['open', 'remediating'], true)) {
                $sum['open']++;
                if ($g['severity'] === 'high') $sum['high_open']++;
            }
        }
        return $sum;
    }

    /** Record a reviewer's disposition of one gap (upsert). */
    public function saveGapReview(int $assessmentId, int $questionId, string $status, string $note, ?int $actionId, array $user): void {
        if (!in_array($status, ['open', 'remediating', 'accepted', 'resolved', 'not_applicable'], true)) {
            throw new InvalidArgumentException('Invalid gap status');
        }
        $note = mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $note)), 0, 4000);
        $name = (string)($user['full_name'] ?? $user['username'] ?? '');
        $this->db->query(
            'INSERT INTO assessment_gap_reviews (assessment_id, question_id, status, note, action_id, updated_by, updated_by_name, updated_at)
             VALUES (:a, :q, :s, :n, :act, :u, :un, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE status = VALUES(status), note = VALUES(note),
                 action_id = COALESCE(VALUES(action_id), action_id), updated_by = VALUES(updated_by),
                 updated_by_name = VALUES(updated_by_name), updated_at = VALUES(updated_at)',
            [':a' => $assessmentId, ':q' => $questionId, ':s' => $status, ':n' => $note === '' ? null : $note,
             ':act' => $actionId, ':u' => (int)($user['id'] ?? 0) ?: null, ':un' => $name]
        );
    }

    /** Onboarding columns holding the five CCPA scoping answers. */
    const CCPA_SCOPING_FIELDS = [
        'ccpa_q_personal_info', 'ccpa_q_adtech', 'ccpa_q_sensitive', 'ccpa_q_data_source', 'ccpa_q_high_risk',
    ];

    /**
     * CCPA scope from the scoping answers (Cal. Civ. Code 1798.100 et seq.):
     *   in scope   the vendor processes personal info of California residents
     *              for us, receives it as a sale/share (tracking, ad targeting,
     *              its own use), or supplies it to us / brokers it.
     *   high risk  sale/share, sensitive personal info, data sourcing, minors
     *              or automated significant decisions (each a risk-assessment
     *              trigger under 11 CCR 7150(b)).
     * in_scope is '' until at least one answer is given; roles are provisional
     * (service_provider, third_party, data_source) until the vendor answers.
     */
    public static function ccpaScopeFromAnswers(array $row): array {
        $yes = function ($k) use ($row) { return strtolower((string)($row[$k] ?? '')) === 'yes'; };
        $answered = false;
        foreach (self::CCPA_SCOPING_FIELDS as $f) {
            if ((string)($row[$f] ?? '') !== '') { $answered = true; break; }
        }
        if (!$answered) return ['in_scope' => '', 'risk' => null, 'roles' => []];
        $inScope = $yes('ccpa_q_personal_info') || $yes('ccpa_q_adtech') || $yes('ccpa_q_data_source');
        $high = $yes('ccpa_q_adtech') || $yes('ccpa_q_sensitive') || $yes('ccpa_q_data_source') || $yes('ccpa_q_high_risk');
        $roles = [];
        if ($yes('ccpa_q_adtech')) $roles[] = 'third_party';
        if ($yes('ccpa_q_personal_info') && !$yes('ccpa_q_adtech')) $roles[] = 'service_provider';
        if ($yes('ccpa_q_data_source')) $roles[] = 'data_source';
        return ['in_scope' => $inScope ? 'yes' : 'no', 'risk' => $inScope ? ($high ? 'high' : 'standard') : null, 'roles' => $roles];
    }

    /**
     * Re-derive a vendor's CCPA flag from its scoping answers, unless the CCPA
     * module is off or an admin / cyber_tprm user set the flag by hand
     * (ccpa_flag_source = manual). A change is audited; a vendor newly in scope
     * is announced to the legal group.
     */
    public static function recomputeCcpaFlag(Database $db, int $requestId, ?int $userId): void {
        try {
            if (!self::moduleEnabled('ccpa')) return;
            $row = $db->fetchOne(
                'SELECT id, vendor_name, ccpa_in_scope, ccpa_risk, ccpa_flag_source, '
                . implode(', ', self::CCPA_SCOPING_FIELDS)
                . ' FROM vendor_onboarding_requests WHERE id = :id', [':id' => $requestId]);
            if (!$row || ($row['ccpa_flag_source'] ?? '') === 'manual') return;
            $scope = self::ccpaScopeFromAnswers($row);
            if ($scope['in_scope'] === (string)$row['ccpa_in_scope'] && $scope['risk'] === $row['ccpa_risk']) return;
            $db->update('vendor_onboarding_requests', [
                'ccpa_in_scope' => $scope['in_scope'],
                'ccpa_risk' => $scope['risk'],
                'ccpa_flag_source' => $scope['in_scope'] === '' ? null : 'onboarding',
                'ccpa_flag_updated_by' => $userId,
                'ccpa_flag_updated_at' => gmdate('Y-m-d H:i:s'),
            ], 'id = :id', [':id' => $requestId]);
            Auth::recordEvent($userId, 'vendor_ccpa_flag_update', 'vendor_onboarding_requests', $requestId, [
                'old' => ['ccpa_in_scope' => $row['ccpa_in_scope'], 'ccpa_risk' => $row['ccpa_risk']],
                'new' => ['ccpa_in_scope' => $scope['in_scope'], 'ccpa_risk' => $scope['risk'], 'source' => 'onboarding'],
            ]);
            if ($scope['in_scope'] === 'yes' && $row['ccpa_in_scope'] !== 'yes') {
                self::notifyLegalCcpaInScope($db, $row, $scope);
            }
        } catch (Throwable $e) {
            error_log('CCPA flag recompute failed: ' . $e->getMessage());
        }
    }

    /**
     * Email the active members of the legal group that a vendor is in CCPA
     * scope, with a link to its Assessments tab. Returns the number sent.
     */
    public static function notifyLegalCcpaInScope(Database $db, array $vendor, array $scope): int {
        $sent = 0;
        try {
            $members = $db->fetchAll(
                "SELECT DISTINCT u.email FROM users u
                   JOIN user_acl_groups ug ON ug.user_id = u.id
                   JOIN acl_groups g ON g.id = ug.group_id
                  WHERE g.group_name = 'legal' AND g.is_active = 1 AND u.is_active = 1 AND u.email <> ''");
            if (!$members) return 0;
            require_once __DIR__ . '/Encryption.php';
            require_once __DIR__ . '/EmailService.php';
            $mailer = new EmailService($db, new Encryption());
            if (!$mailer->isEnabled()) return 0;
            $roleNames = [
                'service_provider' => t('ccpa.role_service_provider'),
                'third_party' => t('ccpa.role_third_party'),
                'data_source' => t('ccpa.role_data_source'),
            ];
            $plain = [
                'vendor_name' => (string)($vendor['vendor_name'] ?: ('#' . (int)$vendor['id'])),
                'risk' => ($scope['risk'] ?? '') === 'high' ? t('ccpa.risk_high') : t('ccpa.risk_standard'),
                'roles' => implode(', ', array_map(fn($r) => $roleNames[$r] ?? $r, $scope['roles'] ?? [])) ?: t('ccpa.role_unknown'),
                'vendor_url' => baseUrl('vendor-onboarding.php?id=' . (int)$vendor['id'] . '&tab=assessments'),
            ];
            foreach ($members as $m) {
                if (!filter_var($m['email'], FILTER_VALIDATE_EMAIL)) continue;
                $r = $mailer->sendLegalCcpaInScope($plain, $m['email']);
                if (!empty($r['success'])) $sent++;
            }
            Auth::recordEvent(null, 'ccpa_legal_notified', 'vendor_onboarding_requests', (int)$vendor['id'], ['recipients' => $sent]);
        } catch (Throwable $e) {
            error_log('CCPA legal notification failed: ' . $e->getMessage());
        }
        return $sent;
    }

    /**
     * Sync a single question response to the vendor_onboarding_requests record.
     * Called during autosave so edits to completed assessments are immediately
     * reflected on the vendor dashboard and SRS details page.
     */
    public function syncFieldToVendor($assessmentId, $questionId, $value) {
        try {
            $assessment = $this->getAssessmentById($assessmentId);
            if (!$assessment || !$assessment['vendor_request_id']) return;

            // Sync for onboarding AND vendor_assessment templates (see syncAssessmentToVendor)
            $template = $this->db->fetchOne(
                'SELECT category FROM assessment_templates WHERE id = :id',
                [':id' => $assessment['template_id']]
            );
            if (!$template || !in_array($template['category'], ['onboarding', 'vendor_assessment'], true)) return;

            // Get the field_name for this question
            $question = $this->db->fetchOne(
                'SELECT field_name FROM assessment_questions WHERE id = :id',
                [':id' => $questionId]
            );
            if (!$question || empty($question['field_name'])) return;

            $field = $question['field_name'];

            // Same allowlist as syncAssessmentToVendor
            $allowedFields = [
                'vendor_name', 'vendor_domain', 'vendor_sisterdomains', 'vendor_id', 'vendor_type',
                'relationship_manager', 'expected_procurement_date',
                'product_service_description', 'target_user_count',
                'primary_contact_email', 'primary_contact_details',
                'primary_contact_title', 'primary_contact_phone', 'vat_number',
                'nda_in_place', 'vendor_competitors', 'vsu_onboarded',
                'confidential_info_shared', 'confidential_info_justification',
                'cross_border_transfer', 'cross_border_justification',
                'offsite_data_hosting', 'offsite_data_justification',
                'remote_network_access', 'remote_access_justification',
                'source_code_access', 'source_code_justification',
                'critical_business_function', 'critical_function_justification',
                'unauthorized_disclosure_impact', 'unauthorized_disclosure_justification',
                'unauthorized_modification_impact', 'disruption_impact',
                'saml_sso_support', 'is_saas', 'vendor_use_ai',
                'pii_record_count', 'spii_record_count', 'sox_record_count',
                'business_impact', 'additional_information',
                'cost_center', 'project',
            ];
            // CCPA scoping answers come only from the internal onboarding request,
            // never from a questionnaire the vendor fills in.
            if ($template['category'] === 'onboarding') {
                $allowedFields = array_merge($allowedFields, self::CCPA_SCOPING_FIELDS);
            }
            if (!in_array($field, $allowedFields, true)) return;

            // Normalize value based on field type
            $yesNoFields = ['nda_in_place', 'vsu_onboarded', 'confidential_info_shared', 'cross_border_transfer', 'offsite_data_hosting', 'remote_network_access', 'source_code_access', 'critical_business_function', 'is_saas', 'vendor_use_ai'];
            $yesNoFields = array_merge($yesNoFields, self::CCPA_SCOPING_FIELDS);
            $yesNoUnknownFields = ['saml_sso_support'];
            $impactFields = ['unauthorized_disclosure_impact', 'unauthorized_modification_impact', 'disruption_impact'];
            $intFields = ['pii_record_count', 'spii_record_count', 'sox_record_count', 'cost_center'];
            $decimalFields = ['business_impact'];

            if ($value === null || $value === '') {
                $normalized = '';
            } elseif (in_array($field, $yesNoFields, true)) {
                $normalized = strtolower(trim($value));
                if (!in_array($normalized, ['yes', 'no'], true)) return;
            } elseif (in_array($field, $yesNoUnknownFields, true)) {
                $normalized = strtolower(trim($value));
                if (!in_array($normalized, ['yes', 'no', 'unknown'], true)) return;
            } elseif (in_array($field, $impactFields, true)) {
                $normalized = strtolower(trim($value));
                if (!in_array($normalized, ['low', 'moderate', 'high', 'severe'], true)) return;
            } elseif (in_array($field, $intFields, true)) {
                $normalized = intval($value);
            } elseif (in_array($field, $decimalFields, true)) {
                $normalized = floatval($value);
            } elseif ($field === 'vendor_domain') {
                // Store just the domain even if the vendor pasted a full URL
                $normalized = normalizeVendorDomain($value);
            } else {
                $normalized = trim($value);
            }

            $this->db->update(
                'vendor_onboarding_requests',
                [$field => $normalized],
                'id = :id',
                [':id' => $assessment['vendor_request_id']]
            );
        } catch (Exception $e) {
            error_log('Failed to sync field to vendor record: ' . $e->getMessage());
        }
    }

    /**
     * The behind-the-scenes magic that decides whether to auto-create a FAIR analysis.
     *
     * Rules:
     * 1. Vendor must have an SRS score (no score = no data to pre-populate)
     * 2. No FAIR analysis for this vendor in the last 30 days (avoid duplicates)
     *
     * If both conditions are met, it creates a draft FAIR analysis pre-populated
     * with the vendor's data. If anything goes wrong, it logs the error but
     * doesn't blow up the assessment completion -- that would be rude.
     */
    private function triggerFairAnalysisIfNeeded($assessmentId) {
        try {
            // Get the assessment with all the vendor onboarding data we might need
            $assessment = $this->db->fetchOne(
                "SELECT va.*, vor.id as onboarding_id, vor.vendor_name, vor.vendor_domain,
                        vor.current_srs_score, vor.current_shodan_score, vor.custom_score,
                        vor.pii_record_count, vor.spii_record_count,
                        vor.sox_record_count, vor.business_impact, vor.product_service_description
                 FROM vendor_assessments va
                 LEFT JOIN vendor_onboarding_requests vor ON va.vendor_request_id = vor.id
                 WHERE va.id = :id",
                [':id' => $assessmentId]
            );

            // No linked vendor onboarding request? Nothing to auto-generate from.
            if (!$assessment || !$assessment['vendor_request_id']) {
                return;
            }

            // No score from any source means we can't meaningfully pre-populate
            if (empty($assessment['current_srs_score']) && empty($assessment['current_shodan_score']) && empty($assessment['custom_score'])) {
                return;
            }

            $vendorName = $assessment['vendor_name'];
            $vendorDomain = $assessment['vendor_domain'];

            if (empty($vendorName)) {
                return; // Need at least a name to create the analysis
            }

            // Check for existing recent FAIR analysis -- no point creating duplicates
            $thirtyDaysAgo = date('Y-m-d H:i:s', strtotime('-30 days'));
            $recentFair = $this->db->fetchOne(
                "SELECT id FROM tprm_results
                 WHERE vendor_name = :vendor_name
                   AND created_at >= :since
                 ORDER BY created_at DESC
                 LIMIT 1",
                [':vendor_name' => $vendorName, ':since' => $thirtyDaysAgo]
            );

            if ($recentFair) {
                return; // Already got a recent one -- skip it
            }

            // All clear -- create the draft FAIR analysis
            $this->createDraftFairAnalysis($assessment);

        } catch (Exception $e) {
            // Don't let a failed auto-create ruin the assessment completion party
            error_log('Failed to auto-create FAIR analysis: ' . $e->getMessage());
        }
    }

    /**
     * Creates a draft FAIR analysis record pre-populated with vendor data.
     * Pulls in SRS scores, record counts, business impact, and scope of work.
     * Encrypts sensitive fields because that's how tprm_results rolls.
     * Leaves it in "draft" status so a human can review before finalizing.
     */
    private function createDraftFairAnalysis($assessment) {
        // Figure out who to attribute this to -- the assessment creator, or admin as fallback
        $userId = $assessment['created_by'] ?? 1;

        // Compute combined score grade from all available sources
        require_once __DIR__ . '/SRSService.php';
        $srsService = new SRSService();
        $combined = $srsService->getCombinedScore($assessment);
        $securityGrade = $combined['grade'] ?? 'F';

        // Build the FAIR analysis record with everything we know about this vendor
        $fairData = [
            'user_id' => $userId,
            'vendor_name' => $assessment['vendor_name'],
            'vendor_domain' => $assessment['vendor_domain'] ?? null,
            'security_score' => $securityGrade,
            'pii_record_count' => $assessment['pii_record_count'] ?? 0,
            'spii_record_count' => $assessment['spii_record_count'] ?? 0,
            'sox_record_count' => $assessment['sox_record_count'] ?? 0,
            'status' => 'draft',  // Always draft -- let a human finalize it
            'created_at' => date('Y-m-d H:i:s')
        ];

        // Some FAIR fields are encrypted at rest because they contain sensitive biz info
        require_once __DIR__ . '/Encryption.php';
        $encryption = new Encryption();

        if (!empty($assessment['product_service_description'])) {
            $fairData['scope_of_work'] = $encryption->encrypt($assessment['product_service_description']);
        }

        if (!empty($assessment['business_impact'])) {
            $fairData['business_impact'] = $encryption->encrypt((string)$assessment['business_impact']);
        }

        // Leave a breadcrumb so reviewers know this was auto-generated
        $autoNote = "Auto-generated from completed Vendor Assessment (ID: {$assessment['id']}) on " . date('Y-m-d H:i:s') .
                    "\nCombined Score: {$combined['score']}% (Grade: {$securityGrade}, Sources: {$combined['source_count']})";
        $fairData['vendor_risk_assessment'] = $encryption->encrypt($autoNote);

        // Insert the draft and log what we did
        $this->db->insert('tprm_results', $fairData);

        error_log("Auto-created draft FAIR analysis for vendor: {$assessment['vendor_name']} (Assessment ID: {$assessment['id']})");
    }

    /**
     * Updates which section the vendor is currently on.
     * Used by the multi-step form to remember where they left off
     * so they can pick up right where they stopped. Like a bookmark, but for forms.
     */
    public function updateCurrentSection($assessmentId, $sectionId) {
        return $this->db->update('vendor_assessments', [
            'current_section_id' => $sectionId,
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = :id', [':id' => $assessmentId]);
    }

    /**
     * Saves a certificate upload (ISO 27001, SOC 2, etc.).
     *
     * In "skip" mode the certificate stands in for the whole questionnaire, so
     * $autoComplete (the default) marks the assessment completed. In "minimal"
     * mode the certificate is necessary but not sufficient — the vendor still has
     * to answer the selected questions — so callers pass $autoComplete = false and
     * the assessment is completed later via the normal submit flow.
     */
    public function saveCertificate($assessmentId, $filePath, $expiryDate = null, $autoComplete = true) {
        $data = [
            'certificate_uploaded' => 1,
            'certificate_path' => $filePath,
            'certificate_expiry' => $expiryDate,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        if ($autoComplete) {
            $data['status'] = 'completed';
            $data['completed_at'] = date('Y-m-d H:i:s');
        }
        return $this->db->update('vendor_assessments', $data, 'id = :id', [':id' => $assessmentId]);
    }

    /**
     * Resolve a loaded assessment's effective certificate-upload mode
     * (none|skip|minimal), tolerant of rows created before the mode column existed.
     */
    public function getEffectiveCertificateMode($assessment) {
        return $this->normalizeCertificateMode(
            $assessment['certificate_upload_mode'] ?? null,
            $assessment['allow_certificate_upload'] ?? null
        );
    }

    /**
     * Record the submitter's attestation (name/title/email/phone, client IP and
     * the truthfulness flag) against the assessment. Called at final submission
     * from both the questionnaire submit and the certificate-skip upload. Only
     * whitelisted keys are written; attested_at is stamped when attested.
     */
    public function saveSubmitterAttestation($assessmentId, array $data) {
        $allowed = ['submitter_name', 'submitter_title', 'submitter_email', 'submitter_phone', 'submitter_ip_address', 'submitter_attested'];
        $row = array_intersect_key($data, array_flip($allowed));
        if (empty($row)) {
            return false;
        }
        if (!empty($row['submitter_attested'])) {
            $row['attested_at'] = date('Y-m-d H:i:s');
            // Keep the exact extra statement the submitter accepted (the
            // template's, as shown on the form), so later template edits do not
            // change what this attestation says.
            try {
                $st = $this->db->fetchOne(
                    'SELECT t.attestation_statement FROM vendor_assessments a
                       JOIN assessment_templates t ON t.id = a.template_id WHERE a.id = :id',
                    [':id' => $assessmentId]);
                $row['attestation_statement'] = ($st && trim((string)$st['attestation_statement']) !== '')
                    ? $st['attestation_statement'] : null;
            } catch (Throwable $e) { /* column missing on an old schema: skip */ }
        }
        $row['updated_at'] = date('Y-m-d H:i:s');
        return $this->db->update('vendor_assessments', $row, 'id = :id', [':id' => $assessmentId]);
    }

    /**
     * The autosave workhorse -- saves a single answer as the vendor fills out the form.
     * Uses an upsert pattern: if we already have a response for this question, update it;
     * otherwise insert a new one. Supports both text values and array values
     * (multi-select checkboxes get JSON-encoded). Optional file_path for file uploads.
     */
    public function saveResponse($assessmentId, $questionId, $value, $filePath = null) {
        // The vendor domain question stores just the domain, even when a full URL
        // is pasted ("https://www.acme.com/index.html" -> "acme.com").
        if (is_string($value) && $value !== '') {
            $fq = $this->db->fetchOne('SELECT field_name FROM assessment_questions WHERE id = :id', [':id' => $questionId]);
            if ($fq && $fq['field_name'] === 'vendor_domain') $value = normalizeVendorDomain($value);
        }
        // Check if we already have a response for this question
        $existing = $this->db->fetchOne(
            'SELECT id FROM vendor_assessment_responses WHERE assessment_id = :aid AND question_id = :qid',
            [':aid' => $assessmentId, ':qid' => $questionId]
        );

        if ($existing) {
            // Update existing response
            $result = $this->db->update('vendor_assessment_responses', [
                'response_value' => is_array($value) ? json_encode($value) : $value,
                'file_path' => $filePath,
                'updated_at' => date('Y-m-d H:i:s')
            ], 'id = :id', [':id' => $existing['id']]);
        } else {
            // Insert new response
            $result = $this->db->insert('vendor_assessment_responses', [
                'assessment_id' => $assessmentId,
                'question_id' => $questionId,
                'response_value' => is_array($value) ? json_encode($value) : $value,
                'file_path' => $filePath
            ]);
        }

        // If this question maps to vendor_name, update the assessment title in real time
        $stringValue = is_array($value) ? '' : trim($value);
        if ($stringValue !== '') {
            $question = $this->db->fetchOne(
                'SELECT field_name FROM assessment_questions WHERE id = :id',
                [':id' => $questionId]
            );
            if ($question && $question['field_name'] === 'vendor_name') {
                $this->db->update('vendor_assessments', [
                    'vendor_name' => $stringValue
                ], 'id = :id', [':id' => $assessmentId]);
            }
        }

        return $result;
    }

    /**
     * Gets all responses for an assessment, keyed by question_id for easy lookup.
     * Returns an associative array where you can just do $responses[$questionId]
     * instead of looping through a flat list. You're welcome.
     */
    public function getResponses($assessmentId) {
        $responses = $this->db->fetchAll(
            'SELECT * FROM vendor_assessment_responses WHERE assessment_id = :id',
            [':id' => $assessmentId]
        );

        // Re-index by question_id for O(1) lookups
        $result = [];
        foreach ($responses as $r) {
            $result[$r['question_id']] = $r;
        }

        return $result;
    }

    /**
     * Set of lower-cased column names on vendor_onboarding_requests. A question
     * whose field_name matches one of these is a BUILT-IN field (already exported
     * and returned via the request row); anything else with a field_name is a NEW
     * custom field. Cached for the request lifetime.
     */
    private function getVendorColumnSet() {
        static $cols = null;
        if ($cols !== null) return $cols;
        $cols = [];
        try {
            foreach ($this->db->fetchAll('SHOW COLUMNS FROM vendor_onboarding_requests') as $r) {
                $name = $r['Field'] ?? ($r['field'] ?? null);
                if ($name) $cols[strtolower($name)] = true;
            }
        } catch (Exception $e) {
            $cols = [];
        }
        return $cols;
    }

    /**
     * Custom onboarding fields for a vendor: questions in the vendor's
     * ONBOARDING-category assessment template(s) whose field_name is defined but
     * is NOT a real vendor_onboarding_requests column (i.e. a NEW custom field).
     * Values come from vendor_assessment_responses. Keyed by field_name; when the
     * same field_name appears in more than one assessment the newest one wins.
     *
     * Each entry: field_name, label, value, type, section, template_id,
     * template_name, assessment_id, question_id.
     *
     * @param int $vendorRequestId vendor_onboarding_requests.id
     * @return array<string,array>
     */
    /**
     * @param int        $vendorRequestId vendor_onboarding_requests.id
     * @param array|null $viewer When provided, role-gates the result so a viewer only
     *                           sees fields whose section AND question allow their role.
     *                           Shape: ['groups' => string[], 'super' => bool]. Null = no
     *                           gating (full data — used by trusted/internal callers).
     */
    public function getCustomOnboardingData($vendorRequestId, $viewer = null) {
        $vendorRequestId = (int)$vendorRequestId;
        if ($vendorRequestId <= 0) return [];

        $known = $this->getVendorColumnSet();
        $vg = $viewer['groups'] ?? [];
        $vs = !empty($viewer['super']);

        $assessments = $this->db->fetchAll(
            "SELECT va.id, va.template_id, t.name AS template_name
             FROM vendor_assessments va
             JOIN assessment_templates t ON va.template_id = t.id
             WHERE va.vendor_request_id = :rid AND t.category = 'onboarding'
             ORDER BY va.created_at DESC, va.id DESC",
            [':rid' => $vendorRequestId]
        );

        $out = [];
        foreach ($assessments as $a) {
            $responses = $this->getResponses($a['id']);
            $maps = $this->getOnboardingCustomMaps($a['template_id']);
            foreach ($this->getSections($a['template_id']) as $sec) {
                // Section-level role gate (only enforced when a viewer is supplied).
                $secCustom = isset($maps['sections'][(int)$sec['id']]);
                $secVisible = ($viewer === null) || self::roleCanSee($sec['visible_roles'] ?? null, $sec['editable_roles'] ?? null, $vg, $vs, $secCustom);
                foreach ($this->getQuestions($sec['id']) as $q) {
                    $fn = trim((string)($q['field_name'] ?? ''));
                    // Skip unmapped questions and built-in (real column) fields.
                    if ($fn === '' || isset($known[strtolower($fn)])) continue;
                    // Newest assessment already supplied this field_name.
                    if (isset($out[$fn])) continue;
                    // Question-level role gate (section AND question must pass). These are
                    // custom fields, so visibility is grant-only. Edit access implies visibility.
                    if ($viewer !== null && (!$secVisible || !self::roleCanSee($q['visible_roles'] ?? null, $q['editable_roles'] ?? null, $vg, $vs, true))) continue;

                    $resp = $responses[$q['id']] ?? null;
                    $val = $resp ? (string)$resp['response_value'] : '';
                    // Multi-select types (checkbox / button_group_multi) persist a JSON
                    // array. Expose both a flat selected-list (for editing) and a
                    // human-readable display string (for the read-only view).
                    $valList = [];
                    if ($val !== '' && in_array($q['question_type'] ?? '', ['checkbox', 'button_group_multi'], true)) {
                        $decoded = json_decode($val, true);
                        if (is_array($decoded)) {
                            $valList = array_values(array_map('strval', $decoded));
                            $val = implode(', ', $valList);
                        }
                    }

                    $out[$fn] = [
                        'field_name'    => $fn,
                        'label'         => $q['question_text'] ?? $fn,
                        'value'         => $val,
                        'type'          => $q['question_type'] ?? 'text',
                        'section'       => $sec['name'] ?? '',
                        'template_id'   => (int)$a['template_id'],
                        'template_name' => $a['template_name'] ?? '',
                        'assessment_id' => (int)$a['id'],
                        'question_id'   => (int)$q['id'],
                    ];
                }
            }
        }
        return $out;
    }

    /**
     * Lower-cased set (field_name => true) of onboarding fields the viewer must NOT
     * see — i.e. questions mapped to a field_name (standard OR custom) whose section
     * or question role gate the viewer fails — across the vendor's onboarding
     * template(s). A field visible in ANY of the vendor's onboarding templates is
     * not hidden. Used to redact the Vendor tab, CSV export, and the API vendor row.
     * Super admins are never restricted (returns empty).
     *
     * @param int   $vendorRequestId vendor_onboarding_requests.id
     * @param array $viewerGroups    viewer's ACL group slugs
     * @param bool  $isSuperAdmin    viewer's is_super_admin flag
     * @return array<string,bool>
     */
    public function getHiddenOnboardingFieldNames($vendorRequestId, array $viewerGroups, $isSuperAdmin) {
        $vendorRequestId = (int)$vendorRequestId;
        if ($vendorRequestId <= 0 || $isSuperAdmin) return [];

        $assessments = $this->db->fetchAll(
            "SELECT DISTINCT va.template_id
             FROM vendor_assessments va
             JOIN assessment_templates t ON va.template_id = t.id
             WHERE va.vendor_request_id = :rid AND t.category = 'onboarding'",
            [':rid' => $vendorRequestId]
        );

        $visibleAnywhere = []; // field_name(lc) => bool (visible in at least one template)
        foreach ($assessments as $a) {
            $maps = $this->getOnboardingCustomMaps($a['template_id']);
            foreach ($this->getSections($a['template_id']) as $sec) {
                $secCustom = isset($maps['sections'][(int)$sec['id']]);
                $secVisible = self::roleCanSee($sec['visible_roles'] ?? null, $sec['editable_roles'] ?? null, $viewerGroups, $isSuperAdmin, $secCustom);
                foreach ($this->getQuestions($sec['id']) as $q) {
                    $fn = trim((string)($q['field_name'] ?? ''));
                    if ($fn === '') continue;
                    $fnl = strtolower($fn);
                    $qCustom = isset($maps['questions'][(int)$q['id']]);
                    $visible = $secVisible && self::roleCanSee($q['visible_roles'] ?? null, $q['editable_roles'] ?? null, $viewerGroups, $isSuperAdmin, $qCustom);
                    $visibleAnywhere[$fnl] = ($visibleAnywhere[$fnl] ?? false) || $visible;
                }
            }
        }

        $hidden = [];
        foreach ($visibleAnywhere as $fnl => $vis) {
            if (!$vis) $hidden[$fnl] = true;
        }
        return $hidden;
    }

    /**
     * Distinct custom field_names defined across ALL onboarding-category templates
     * (questions whose field_name is set but is not a real vendor column). Used to
     * build the CSV import template's custom:<field_name> columns so admins know
     * which custom fields they can populate.
     *
     * @return string[]
     */
    public function getOnboardingCustomFieldNames() {
        $known = $this->getVendorColumnSet();
        $rows = $this->db->fetchAll(
            "SELECT DISTINCT q.field_name
             FROM assessment_questions q
             JOIN assessment_sections s ON q.section_id = s.id
             JOIN assessment_templates t ON s.template_id = t.id
             WHERE t.category = 'onboarding'
               AND q.field_name IS NOT NULL AND q.field_name <> ''
             ORDER BY q.field_name"
        );
        $out = [];
        foreach ($rows as $r) {
            $fn = trim((string)$r['field_name']);
            if ($fn !== '' && !isset($known[strtolower($fn)])) $out[] = $fn;
        }
        return $out;
    }

    /**
     * Editable view of a vendor's custom onboarding fields. Unlike
     * getCustomOnboardingData (which is value-driven and only surfaces fields the
     * vendor already has assessment responses for), this is TEMPLATE-driven: it
     * returns every custom field defined on the onboarding-category template(s),
     * with the vendor's current value (empty string when not yet answered or when
     * the vendor has no onboarding assessment at all). This powers the editable
     * Custom Data tab so a field shows up the moment it's added to the template,
     * even for onboarding requests created without an assessment.
     *
     * Role gating mirrors getCustomOnboardingData: when $viewer is supplied, any
     * section/question the viewer cannot see is omitted.
     *
     * @param int        $vendorRequestId vendor_onboarding_requests.id
     * @param array|null $viewer ['groups'=>string[], 'super'=>bool]; null = no gating
     * @return array field_name => [field_name,label,value,type,options,section,template_id,template_name,question_id]
     */
    public function getOnboardingCustomFields($vendorRequestId, $viewer = null) {
        $vendorRequestId = (int)$vendorRequestId;
        if ($vendorRequestId <= 0) return [];

        $known = $this->getVendorColumnSet();
        $vg = $viewer['groups'] ?? [];
        $vs = !empty($viewer['super']);

        // Newest assessment per onboarding template for this vendor (for values).
        $assessments = $this->db->fetchAll(
            "SELECT va.id, va.template_id
             FROM vendor_assessments va
             JOIN assessment_templates t ON va.template_id = t.id
             WHERE va.vendor_request_id = :rid AND t.category = 'onboarding'
             ORDER BY va.created_at DESC, va.id DESC",
            [':rid' => $vendorRequestId]
        );
        $tplAssessment = [];
        foreach ($assessments as $a) {
            if (!isset($tplAssessment[$a['template_id']])) $tplAssessment[$a['template_id']] = $a['id'];
        }

        // Display every onboarding-category template's custom fields, so a newly
        // added field appears even before the vendor has an assessment.
        $tplRows = $this->db->fetchAll(
            "SELECT id, name FROM assessment_templates WHERE category = 'onboarding' ORDER BY id"
        );

        $out = [];
        foreach ($tplRows as $t) {
            $tid = (int)$t['id'];
            $aid = $tplAssessment[$tid] ?? null;
            $responses = $aid ? $this->getResponses($aid) : [];
            $maps = $this->getOnboardingCustomMaps($tid);
            foreach ($this->getSections($tid) as $sec) {
                $secCustom = isset($maps['sections'][(int)$sec['id']]);
                $secVisible = ($viewer === null) || self::roleCanSee($sec['visible_roles'] ?? null, $sec['editable_roles'] ?? null, $vg, $vs, $secCustom);
                // Section-level edit grant (a viewer with section edit can edit all its questions).
                $secEditable = ($viewer === null) ? true : self::roleCanEdit($sec['editable_roles'] ?? null, $vg, $vs);
                foreach ($this->getQuestions($sec['id']) as $q) {
                    $fn = trim((string)($q['field_name'] ?? ''));
                    if ($fn === '' || isset($known[strtolower($fn)])) continue; // skip standard/unmapped
                    if (isset($out[$fn])) continue;                            // first template wins
                    // Custom fields: visibility is grant-only (isCustom=true).
                    if ($viewer !== null && (!$secVisible || !self::roleCanSee($q['visible_roles'] ?? null, $q['editable_roles'] ?? null, $vg, $vs, true))) continue;

                    $resp = $responses[$q['id']] ?? null;
                    $val = $resp ? (string)$resp['response_value'] : '';
                    // Multi-select types (checkbox / button_group_multi) persist a JSON
                    // array. Expose both a flat selected-list (for editing) and a
                    // human-readable display string (for the read-only view).
                    $valList = [];
                    if ($val !== '' && in_array($q['question_type'] ?? '', ['checkbox', 'button_group_multi'], true)) {
                        $decoded = json_decode($val, true);
                        if (is_array($decoded)) {
                            $valList = array_values(array_map('strval', $decoded));
                            $val = implode(', ', $valList);
                        }
                    }

                    // Editable when viewer holds an explicit edit grant at the section OR
                    // question level (grant-only; empty editable_roles = nobody). When no
                    // viewer is supplied (internal/full access) everything is editable.
                    $canEdit = ($viewer === null) || $secEditable || self::roleCanEdit($q['editable_roles'] ?? null, $vg, $vs);

                    $out[$fn] = [
                        'field_name'    => $fn,
                        'label'         => $q['question_text'] ?? $fn,
                        'value'         => $val,
                        'value_list'    => $valList,
                        'type'          => $q['question_type'] ?? 'text',
                        'options'       => $q['options'] ?? null,
                        'section'       => $sec['name'] ?? '',
                        'template_id'   => $tid,
                        'template_name' => $t['name'] ?? '',
                        'question_id'   => (int)$q['id'],
                        'can_edit'      => (bool)$canEdit,
                    ];
                }
            }
        }
        return $out;
    }

    /**
     * Return the id of this vendor's onboarding assessment, creating a minimal
     * holder if none exists. Onboarding custom-field answers live in
     * vendor_assessment_responses, which require an assessment row; requests
     * created via the onboarding form/import never get one, so we create it
     * lazily on first save. The holder is status 'completed' (the onboarding
     * request itself owns the workflow) so it never appears as an outstanding
     * task. Returns 0 if no onboarding template exists.
     *
     * @param int      $vendorRequestId vendor_onboarding_requests.id
     * @param int|null $createdBy        user id to attribute the row to
     * @param int|null $templateId       specific onboarding template (defaults to the first)
     * @return int assessment id, or 0
     */
    public function ensureOnboardingAssessment($vendorRequestId, $createdBy = null, $templateId = null) {
        $vendorRequestId = (int)$vendorRequestId;
        if ($vendorRequestId <= 0) return 0;

        $sql = "SELECT va.id
                FROM vendor_assessments va
                JOIN assessment_templates t ON va.template_id = t.id
                WHERE va.vendor_request_id = :rid AND t.category = 'onboarding'";
        $params = [':rid' => $vendorRequestId];
        if ($templateId) { $sql .= " AND va.template_id = :tid"; $params[':tid'] = (int)$templateId; }
        $sql .= " ORDER BY va.created_at DESC, va.id DESC LIMIT 1";
        $existing = $this->db->fetchOne($sql, $params);
        if ($existing) return (int)$existing['id'];

        if (!$templateId) {
            $t = $this->db->fetchOne("SELECT id FROM assessment_templates WHERE category = 'onboarding' ORDER BY id LIMIT 1");
            if (!$t) return 0;
            $templateId = (int)$t['id'];
        }

        $req = $this->db->fetchOne(
            'SELECT vendor_name, primary_contact_email FROM vendor_onboarding_requests WHERE id = :id',
            [':id' => $vendorRequestId]
        );
        $vendorName  = ($req && $req['vendor_name'] !== null && $req['vendor_name'] !== '') ? $req['vendor_name'] : ('Vendor #' . $vendorRequestId);
        $vendorEmail = ($req && !empty($req['primary_contact_email'])) ? $req['primary_contact_email'] : '';

        return (int)$this->db->insert('vendor_assessments', [
            'uuid'              => $this->generateUUID(),
            'template_id'       => $templateId,
            'vendor_request_id' => $vendorRequestId,
            'vendor_name'       => $vendorName,
            'vendor_email'      => $vendorEmail,
            'status'            => 'completed',
            'created_by'        => $createdBy,
        ]);
    }

    /**
     * Write a single custom-field value for a vendor by upserting the response on
     * the matching question of the vendor's existing ONBOARDING assessment. Used by
     * the CSV importer. Does NOT create assessments — "update existing only": if the
     * vendor has no onboarding assessment containing a question with this field_name,
     * nothing is written and false is returned.
     *
     * @return bool true if a response row was inserted/updated, false if no target existed
     */
    public function setCustomOnboardingValue($vendorRequestId, $fieldName, $value) {
        $vendorRequestId = (int)$vendorRequestId;
        $fieldName = trim((string)$fieldName);
        if ($vendorRequestId <= 0 || $fieldName === '') return false;

        // Never let a built-in column masquerade as a custom field here.
        if (isset($this->getVendorColumnSet()[strtolower($fieldName)])) return false;

        $assessments = $this->db->fetchAll(
            "SELECT va.id, va.template_id
             FROM vendor_assessments va
             JOIN assessment_templates t ON va.template_id = t.id
             WHERE va.vendor_request_id = :rid AND t.category = 'onboarding'
             ORDER BY va.created_at DESC, va.id DESC",
            [':rid' => $vendorRequestId]
        );

        foreach ($assessments as $a) {
            $q = $this->db->fetchOne(
                "SELECT q.id
                 FROM assessment_questions q
                 JOIN assessment_sections s ON q.section_id = s.id
                 WHERE s.template_id = :tid AND q.field_name = :fn
                 ORDER BY s.sort_order, q.sort_order
                 LIMIT 1",
                [':tid' => $a['template_id'], ':fn' => $fieldName]
            );
            if (!$q) continue;

            // Upsert keyed by the (assessment_id, question_id) unique constraint.
            $this->db->query(
                "INSERT INTO vendor_assessment_responses (assessment_id, question_id, response_value)
                 VALUES (:aid, :qid, :val)
                 ON DUPLICATE KEY UPDATE response_value = VALUES(response_value), updated_at = current_timestamp()",
                [':aid' => $a['id'], ':qid' => $q['id'], ':val' => (string)$value]
            );
            return true;
        }
        return false;
    }

    /**
     * Gets a single response for a specific question. For when you just need
     * one answer and don't want to load the whole shebang.
     */
    public function getResponse($assessmentId, $questionId) {
        return $this->db->fetchOne(
            'SELECT * FROM vendor_assessment_responses WHERE assessment_id = :aid AND question_id = :qid',
            [':aid' => $assessmentId, ':qid' => $questionId]
        );
    }

    /**
     * Calculates how far along an assessment is as a percentage.
     *
     * Special case: if a certificate was uploaded, it's 100% done by definition.
     * Otherwise, we count how many required questions have been answered and
     * do the math. Also breaks it down per-section so you can show
     * "Section 3 is done but Section 5 needs work" in the UI.
     */
    public function getCompletionStatus($assessmentId) {
        $assessment = $this->getAssessmentById($assessmentId);
        if (!$assessment) return null;

        // Not opened since it was created: the vendor hasn't worked on it yet, so it
        // reports 0% regardless of any answers carried over by the re-assessment
        // pre-fill. Pre-filled drafts are a convenience for the vendor to edit -- they
        // are NOT vendor-confirmed progress, and must not make a never-touched
        // assessment look complete in the admin list. The vendor-facing page flips the
        // status to 'in_progress' before it ever calls this, so this only affects the
        // admin/reporting views of an untouched assessment.
        if (($assessment['status'] ?? '') === 'pending') {
            return [
                'total_questions' => 0,
                'answered_questions' => 0,
                'percentage' => 0,
                'sections' => [],
                'attestation_required' => true,
                'attestation_complete' => false,
            ];
        }

        $mode = $this->getEffectiveCertificateMode($assessment);

        // Minimal mode: the certificate is necessary but NOT sufficient -- the vendor
        // must also answer the selected subset of questions. Handled separately so we
        // never short-circuit to 100% on the certificate alone.
        if ($mode === 'minimal') {
            return $this->getMinimalCompletionStatus($assessment);
        }

        // Skip mode (and legacy): certificate uploaded = instant 100%. Get-out-of-jail-free.
        if ($assessment['certificate_uploaded']) {
            return $this->withAttestationRequirement($assessment, [
                'total_questions' => 0,
                'answered_questions' => 0,
                'percentage' => 100,
                'sections' => []
            ]);
        }

        $sections = $this->getSections($assessment['template_id']);
        $responses = $this->getResponses($assessmentId);

        $sectionStatus = [];
        $totalRequired = 0;
        $totalAnswered = 0;

        // Walk through each section and count required vs. answered questions.
        // Questions with unmet conditional dependencies are excluded from the count.
        foreach ($sections as $section) {
            $questions = $this->getQuestions($section['id']);
            $sectionRequired = 0;
            $sectionAnswered = 0;

            foreach ($questions as $q) {
                if ($q['is_required']) {
                    // Skip conditional questions whose dependency is not met
                    if (!$this->isQuestionVisible($q, $responses)) {
                        continue;
                    }

                    $sectionRequired++;
                    $totalRequired++;

                    // A question counts as "answered" if we have a non-empty response
                    if (isset($responses[$q['id']]) && !empty($responses[$q['id']]['response_value'])) {
                        $sectionAnswered++;
                        $totalAnswered++;
                    }
                }
            }

            $sectionStatus[$section['id']] = [
                'name' => $section['name'],
                'required' => $sectionRequired,
                'answered' => $sectionAnswered,
                'complete' => $sectionRequired === $sectionAnswered
            ];
        }

        return $this->withAttestationRequirement($assessment, [
            'total_questions' => $totalRequired,
            'answered_questions' => $totalAnswered,
            'percentage' => $totalRequired > 0 ? round(($totalAnswered / $totalRequired) * 100) : 0,
            'sections' => $sectionStatus
        ]);
    }

    /**
     * Folds the submitter attestation into a completion result as one extra
     * required item, so an assessment can never report 100% until the submitter
     * has attested (which the submit/certificate flows capture at final submission).
     * A row already marked 'completed' counts as attested, so historical completed
     * assessments still read 100% even if their attestation flag predates this rule.
     */
    private function withAttestationRequirement($assessment, array $result) {
        $attested = !empty($assessment['submitter_attested'])
            || ($assessment['status'] ?? '') === 'completed';

        $total = ($result['total_questions'] ?? 0) + 1;          // +1 for the attestation step
        $answered = ($result['answered_questions'] ?? 0) + ($attested ? 1 : 0);

        $result['total_questions'] = $total;
        $result['answered_questions'] = $answered;
        $result['percentage'] = $total > 0 ? (int)round(($answered / $total) * 100) : 0;
        $result['attestation_required'] = true;
        $result['attestation_complete'] = $attested;

        return $result;
    }

    /**
     * Completion status for a "minimal" certificate-mode assessment.
     *
     * Only questions flagged include_in_minimal count toward completion (conditional
     * visibility still applies), and the certificate upload itself counts as one
     * additional required item. Sections with no minimal questions are omitted so the
     * vendor only ever sees the relevant steps. Extra keys (minimal_mode /
     * certificate_required / certificate_uploaded) let the submit endpoint and the
     * vendor UI gate on the certificate as well as the questions.
     */
    private function getMinimalCompletionStatus($assessment) {
        $sections = $this->getSections($assessment['template_id']);
        $responses = $this->getResponses($assessment['id']);

        $sectionStatus = [];
        $totalRequired = 0;
        $totalAnswered = 0;

        foreach ($sections as $section) {
            $questions = $this->getQuestions($section['id']);
            $sectionRequired = 0;
            $sectionAnswered = 0;

            foreach ($questions as $q) {
                // Only the selected minimal questions count.
                if (empty($q['include_in_minimal'])) {
                    continue;
                }
                // Respect conditional visibility, same as the full flow.
                if (!$this->isQuestionVisible($q, $responses)) {
                    continue;
                }

                $sectionRequired++;
                $totalRequired++;
                if (isset($responses[$q['id']]) && !empty($responses[$q['id']]['response_value'])) {
                    $sectionAnswered++;
                    $totalAnswered++;
                }
            }

            // Only surface sections that actually carry minimal questions.
            if ($sectionRequired > 0) {
                $sectionStatus[$section['id']] = [
                    'name' => $section['name'],
                    'required' => $sectionRequired,
                    'answered' => $sectionAnswered,
                    'complete' => $sectionRequired === $sectionAnswered
                ];
            }
        }

        // The certificate is a required item in minimal mode.
        $certUploaded = !empty($assessment['certificate_uploaded']);
        $totalRequired++;
        if ($certUploaded) {
            $totalAnswered++;
        }

        return $this->withAttestationRequirement($assessment, [
            'total_questions' => $totalRequired,
            'answered_questions' => $totalAnswered,
            'percentage' => $totalRequired > 0 ? round(($totalAnswered / $totalRequired) * 100) : 0,
            'sections' => $sectionStatus,
            'minimal_mode' => true,
            'certificate_required' => true,
            'certificate_uploaded' => $certUploaded,
        ]);
    }

    /**
     * Checks if an assessment has passed its expiry date.
     * No expires_at = never expires (lucky vendor).
     */
    public function isExpired($assessment) {
        if (!$assessment['expires_at']) return false;
        return strtotime($assessment['expires_at']) < time();
    }

    /**
     * Determines if a vendor can still access/fill out this assessment.
     * Three strikes and you're out:
     * - Assessment doesn't exist? Nope.
     * - Expired? Sorry, too late.
     * - Already completed? The ship has sailed.
     */
    public function canAccess($assessment) {
        if (!$assessment) return false;
        if ($this->isExpired($assessment)) return false;
        // Allow access to completed assessments for re-editing via edit=1 flow
        return true;
    }

    /**
     * Generates a proper UUID v4 (random) for assessment tokens.
     * Uses random_bytes() for cryptographic randomness, then manually sets
     * the version (4) and variant bits per RFC 4122. It's like making a
     * snowflake, but with hexadecimal and hyphens.
     */
    private function generateUUID() {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);  // Set version to 0100 (UUID v4)
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);  // Set variant to 10xx (RFC 4122)
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /**
     * Nukes an assessment and all its responses from orbit.
     * Deletes responses first (foreign key constraint), then the assessment itself.
     * There's no undo here -- make sure you mean it.
     */
    public function deleteAssessment($assessmentId) {
        // Responses must go first or the FK constraint will slap us
        $this->db->delete('vendor_assessment_responses', 'assessment_id = :id', [':id' => $assessmentId]);
        // Now the assessment itself
        return $this->db->delete('vendor_assessments', 'id = :id', [':id' => $assessmentId]);
    }

    /**
     * Gives an assessment a second chance -- resets it to "pending" and extends
     * the expiry date. Useful when a vendor missed the deadline and needs
     * another 30 days. The assessment data and responses are preserved.
     */
    public function resendAssessment($assessmentId, $expiresInDays = 30) {
        return $this->db->update('vendor_assessments', [
            'status' => 'pending',
            'expires_at' => date('Y-m-d H:i:s', strtotime("+{$expiresInDays} days")),
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = :id', [':id' => $assessmentId]);
    }

    /**
     * Audit an assessment lifecycle event (assessment_sent, _reminder_sent,
     * _send_failed, _answered) with who it concerns: the vendor, the assessment,
     * and whatever the caller adds (recipient_email, trigger, ...). Works from
     * web requests and cron. Never throws. The magic-link uuid is never logged:
     * it is the respondent's credential.
     */
    public static function auditEvent(Database $db, string $action, int $assessmentId, array $details = [], ?int $userId = null): void
    {
        $row = null;
        try {
            $row = $db->fetchOne(
                "SELECT a.vendor_name, a.vendor_request_id, a.vendor_contact_name, a.vendor_contact_email, a.status, t.name AS assessment_name
                 FROM vendor_assessments a LEFT JOIN assessment_templates t ON t.id = a.template_id
                 WHERE a.id = :id",
                [':id' => $assessmentId]
            );
        } catch (Throwable $e) {
            error_log('Assessment audit lookup failed: ' . $e->getMessage());
        }
        $values = [
            'vendor_name'       => $row['vendor_name'] ?? null,
            'assessment_name'   => $row['assessment_name'] ?? null,
            'assessment_id'     => $assessmentId,
            'vendor_request_id' => isset($row['vendor_request_id']) ? (int)$row['vendor_request_id'] : null,
        ] + $details;
        unset($values['uuid']);
        Auth::recordEvent($userId, $action, 'vendor_assessments', $assessmentId, array_filter($values, fn($v) => $v !== null && $v !== ''));
    }

    /**
     * Who a vendor's assessments go to: the questionnaire respondent when the
     * vendor has one ticked as the default, else the primary contact. $vendor is
     * a vendor_onboarding_requests row; the respondent columns are read by id
     * when the row does not carry them. Returns ['email', 'name', 'source'].
     */
    public static function assessmentRecipientFor(Database $db, array $vendor): array
    {
        if (!array_key_exists('questionnaire_respondent_default', $vendor) && !empty($vendor['id'])) {
            try {
                $r = $db->fetchOne("SELECT questionnaire_respondent_email, questionnaire_respondent_name, questionnaire_respondent_default FROM vendor_onboarding_requests WHERE id = :id", [':id' => (int)$vendor['id']]);
                if ($r) $vendor += $r;
            } catch (Throwable $e) {
                // Columns not there yet: fall back to the primary contact.
            }
        }
        $resp = strtolower(trim((string)($vendor['questionnaire_respondent_email'] ?? '')));
        if ((int)($vendor['questionnaire_respondent_default'] ?? 0) === 1 && filter_var($resp, FILTER_VALIDATE_EMAIL)) {
            // Their own name when given; never the primary contact's (a different person).
            $rName = trim((string)($vendor['questionnaire_respondent_name'] ?? ''));
            return ['email' => $resp, 'name' => $rName !== '' ? $rName : null, 'source' => 'respondent'];
        }
        $primary = trim((string)($vendor['primary_contact_email'] ?? ''));
        $name = trim((string)($vendor['primary_contact_details'] ?? ''));
        return ['email' => $primary, 'name' => $name !== '' ? $name : null, 'source' => 'primary'];
    }

    /**
     * The internal stakeholder for a vendor: the assigned stakeholder, else the
     * user who created the vendor (the same rule the vendor page displays).
     * Returns ['email', 'name'] or null when nobody with a valid email is found.
     */
    public static function stakeholderFor(Database $db, int $vendorRequestId): ?array
    {
        if ($vendorRequestId <= 0) return null;
        try {
            $u = $db->fetchOne(
                "SELECT u.full_name, u.username, u.email
                 FROM vendor_onboarding_stakeholders vs
                 JOIN users u ON vs.user_id = u.id
                 WHERE vs.request_id = :rid AND vs.role = 'stakeholder'
                 ORDER BY vs.assigned_at DESC
                 LIMIT 1",
                [':rid' => $vendorRequestId]
            );
            if (!$u) {
                $u = $db->fetchOne(
                    "SELECT u.full_name, u.username, u.email
                     FROM vendor_onboarding_requests r
                     JOIN users u ON u.id = r.created_by
                     WHERE r.id = :rid",
                    [':rid' => $vendorRequestId]
                );
            }
        } catch (Throwable $e) {
            error_log('stakeholderFor lookup failed: ' . $e->getMessage());
            return null;
        }
        $email = strtolower(trim((string)($u['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return null;
        $name = trim((string)($u['full_name'] ?? '')) ?: trim((string)($u['username'] ?? ''));
        return ['email' => $email, 'name' => $name !== '' ? $name : null];
    }

    /** vendor_onboarding_stakeholders.role for an alternate stakeholder (read-only access). */
    const ROLE_ALTERNATE = 'alternate';

    /**
     * The vendor's alternate stakeholders, in name order: active users linked with
     * role = 'alternate'. Each row is ['user_id', 'name', 'email'] with email
     * lowercased ('' when the user has no valid address, so the UI can still list
     * them). The send path re-reads this list server-side; it never trusts ids
     * from the browser beyond picking from it.
     */
    public static function alternatesFor(Database $db, int $vendorRequestId): array
    {
        if ($vendorRequestId <= 0) return [];
        try {
            $rows = $db->fetchAll(
                "SELECT u.id, u.full_name, u.username, u.email
                 FROM vendor_onboarding_stakeholders vs
                 JOIN users u ON vs.user_id = u.id
                 WHERE vs.request_id = :rid AND vs.role = 'alternate' AND u.is_active = 1
                 ORDER BY COALESCE(NULLIF(u.full_name, ''), u.username)",
                [':rid' => $vendorRequestId]
            );
        } catch (Throwable $e) {
            error_log('alternatesFor lookup failed: ' . $e->getMessage());
            return [];
        }
        $out = [];
        foreach ($rows as $u) {
            $email = strtolower(trim((string)($u['email'] ?? '')));
            $name = trim((string)($u['full_name'] ?? '')) ?: trim((string)($u['username'] ?? ''));
            $out[] = [
                'user_id' => (int)$u['id'],
                'name'    => $name,
                'email'   => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '',
            ];
        }
        return $out;
    }

    /** Longest "For the Stakeholder" note we accept. */
    const STAKEHOLDER_NOTE_MAX = 5000;

    /** app_config key for the admin-editable default (Admin > Email > Stakeholder). */
    const STAKEHOLDER_NOTE_CONFIG_KEY = 'assessment_stakeholder_default_note';

    /** Built-in default, used until an admin saves their own. */
    const STAKEHOLDER_NOTE_BUILTIN = 'We have sent the below assessment / Request for Information to {vendor_name} - Email address of {vendor_contact_email} - You are receiving this should the vendor reach out directly to you or for your records';

    /**
     * The default "For the Stakeholder" text that prefills the send forms, with
     * its {vendor_name} / {vendor_contact_email} tokens still in place. An admin
     * may save it empty, which makes the stakeholder default to a plain CC.
     */
    public static function defaultStakeholderNote(): string
    {
        $v = getAppConfig(self::STAKEHOLDER_NOTE_CONFIG_KEY, null);
        return $v === null ? self::STAKEHOLDER_NOTE_BUILTIN : (string)$v;
    }

    /**
     * Fill the {vendor_name} / {vendor_contact_email} tokens in a "For the
     * Stakeholder" note. Plain text out; the email layer escapes it.
     */
    public static function renderStakeholderNote(string $note, string $vendorName, string $contactEmail): string
    {
        $note = trim(str_replace(["\r\n", "\r"], "\n", $note));
        if (function_exists('mb_substr')) {
            $note = mb_substr($note, 0, self::STAKEHOLDER_NOTE_MAX);
        } else {
            $note = substr($note, 0, self::STAKEHOLDER_NOTE_MAX);
        }
        return strtr($note, ['{vendor_name}' => $vendorName, '{vendor_contact_email}' => $contactEmail]);
    }

    /**
     * Send the assessment to the vendor contact and, when asked, to the vendor's
     * stakeholder and any of its alternate stakeholders. With a note each of them
     * gets their own copy of the same email with the note as a banner on top (the
     * vendor never sees it); with an empty note they are only CC'd on the
     * vendor's email. Copies go out only once the vendor's email has.
     *
     * $alternateUserIds picks alternates by user id; only ids that are alternates
     * on THIS vendor right now are honored (a forged or stale id is dropped).
     *
     * Returns the vendor send result plus
     *   'stakeholder' => 'cc' | 'copy' | 'copy_failed' | null, 'stakeholder_email',
     *   'alternates'  => [['email' => .., 'delivery' => 'cc' | 'copy' | 'copy_failed'], ...].
     */
    public static function sendAssessmentWithStakeholder(
        EmailService $emailService,
        Database $db,
        int $vendorRequestId,
        bool $includeStakeholder,
        string $stakeholderNote,
        string $contactEmail,
        string $vendorName,
        string $assessmentUrl,
        ?string $contactName,
        ?int $templateId,
        ?string $fullName,
        ?string $expiresAt,
        array $alternateUserIds = []
    ): array {
        $contactLc = strtolower(trim($contactEmail));
        $stakeholder = $includeStakeholder ? self::stakeholderFor($db, $vendorRequestId) : null;
        // No point copying the stakeholder on mail addressed to themselves.
        if ($stakeholder && $stakeholder['email'] === $contactLc) {
            $stakeholder = null;
        }

        $alternates = [];
        $wanted = array_flip(array_filter(array_map('intval', $alternateUserIds), fn($i) => $i > 0));
        if ($wanted) {
            $seen = [$contactLc => true];
            if ($stakeholder) $seen[$stakeholder['email']] = true;
            foreach (self::alternatesFor($db, $vendorRequestId) as $alt) {
                if (!isset($wanted[$alt['user_id']]) || $alt['email'] === '' || isset($seen[$alt['email']])) continue;
                $seen[$alt['email']] = true;
                $alternates[] = ['email' => $alt['email'], 'name' => $alt['name'] !== '' ? $alt['name'] : null];
            }
        }

        $copyTo = $stakeholder ? array_merge([$stakeholder], $alternates) : $alternates;
        $note = $copyTo ? self::renderStakeholderNote($stakeholderNote, $vendorName, $contactEmail) : '';

        $opts = ($copyTo && $note === '') ? ['cc' => $copyTo] : [];
        $result = $emailService->sendAssessmentEmail(
            $contactEmail, $vendorName, $assessmentUrl, $contactName, $templateId, $fullName, $expiresAt, null, $opts
        );
        $result['stakeholder'] = null;
        $result['alternates'] = [];
        if (empty($result['success']) || !$copyTo) {
            return $result;
        }

        $deliver = function (array $who) use ($note, $emailService, $vendorName, $assessmentUrl, $contactName, $templateId, $fullName, $expiresAt): string {
            if ($note === '') return 'cc';
            $copy = $emailService->sendAssessmentEmail(
                $who['email'], $vendorName, $assessmentUrl, $contactName, $templateId, $fullName, $expiresAt, null,
                ['stakeholder_note' => $note, 'to_name' => $who['name'] ?? '']
            );
            if (empty($copy['success'])) {
                error_log('Stakeholder copy of assessment email failed: ' . ($copy['message'] ?? 'unknown error'));
                return 'copy_failed';
            }
            return 'copy';
        };

        if ($stakeholder) {
            $result['stakeholder'] = $deliver($stakeholder);
            $result['stakeholder_email'] = $stakeholder['email'];
        }
        foreach ($alternates as $alt) {
            $result['alternates'][] = ['email' => $alt['email'], 'delivery' => $deliver($alt)];
        }
        return $result;
    }
}
