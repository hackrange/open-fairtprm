<?php
// VendorAssessmentService: Custom onboarding data and fields, hidden fields, the onboarding holder assessment. A trait
// of VendorAssessmentService: methods only; its constants and properties stay on the class.

trait VendorAssessmentServiceCustomOnboarding
{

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
                foreach ($this->getQuestions($sec['id'], $a['id']) as $q) {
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
}
