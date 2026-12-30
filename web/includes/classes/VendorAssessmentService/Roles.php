<?php
// VendorAssessmentService: Role gates for custom onboarding fields (visible and editable roles) and the custom field
// maps. A trait of VendorAssessmentService: methods only; its constants and properties stay on the class.

trait VendorAssessmentServiceRoles
{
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
     * A template's sections with their questions, as the signed-in viewer's roles may see them: the rule of the
     * form page and of the report. For the fillable exports.
     */
    public function sectionsForViewer(int $templateId, ?int $assessmentId = null): array
    {
        $groups = ACL::getInstance()->getUserGroups();
        $groups = is_array($groups) ? $groups : [];
        $super = (bool)Session::getInstance()->get('is_super_admin');
        $maps = $this->getOnboardingCustomMaps($templateId);
        $out = [];
        foreach ($this->getSections($templateId) as $sec) {
            if (!self::roleCanSee($sec['visible_roles'] ?? null, $sec['editable_roles'] ?? null, $groups, $super, isset($maps['sections'][(int)$sec['id']]))) continue;
            $sec['questions'] = array_values(array_filter($this->getQuestions($sec['id'], $assessmentId), function ($q) use ($groups, $super, $maps) {
                return self::roleCanSee($q['visible_roles'] ?? null, $q['editable_roles'] ?? null, $groups, $super, isset($maps['questions'][(int)$q['id']]));
            }));
            $out[] = $sec;
        }
        return $out;
    }

    /**
     * May the caller answer this question through the link endpoints (save, batch save, file upload)? The rule
     * the form page uses to show it: the question and its section must be visible to the caller's roles. A visitor
     * without a login has no role, so a role-restricted (internal) question is closed to them even though they
     * hold the link.
     */
    public function questionOpenTo(array $assessment, int $questionId): bool
    {
        $row = $this->db->fetchOne(
            'SELECT q.*, s.id AS sid, s.visible_roles AS s_vis, s.editable_roles AS s_edit
               FROM assessment_questions q JOIN assessment_sections s ON s.id = q.section_id
              WHERE q.id = :q AND s.template_id = :t',
            [':q' => $questionId, ':t' => (int)$assessment['template_id']]);
        if (!$row || !self::questionAppliesTo($row, (int)$assessment['id'])) return false;
        $groups = ACL::getInstance()->getUserGroups();
        $groups = is_array($groups) ? $groups : [];
        $super = (bool)Session::getInstance()->get('is_super_admin');
        $maps = $this->getOnboardingCustomMaps($assessment['template_id']);
        return self::roleCanSee($row['s_vis'], $row['s_edit'], $groups, $super, isset($maps['sections'][(int)$row['sid']]))
            && self::roleCanSee($row['visible_roles'], $row['editable_roles'], $groups, $super, isset($maps['questions'][(int)$row['id']]));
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

}
