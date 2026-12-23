<?php
// VendorAssessmentService: Sections and questions: create, update, delete, reorder; help text; answer matching. A trait
// of VendorAssessmentService: methods only; its constants and properties stay on the class.

trait VendorAssessmentServiceQuestions
{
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

    /** [sections, questions] the form shows this viewer: module and role rules applied, as on the form itself. */
    public function formCounts(int $templateId, array $groups, bool $super): array
    {
        $maps = $this->getOnboardingCustomMaps($templateId);
        $sees = fn(array $r, string $kind) => self::roleCanSee($r['visible_roles'] ?? null, $r['editable_roles'] ?? null,
            $groups, $super, isset($maps[$kind][(int)$r['id']]));
        $sections = $questions = 0;
        foreach ($this->getSections($templateId) as $sec) {
            if (!$sees($sec, 'sections')) continue;
            $sections++;
            $questions += count(array_filter($this->getQuestions($sec['id']), fn($q) => $sees($q, 'questions')));
        }
        return [$sections, $questions];
    }
}
