<?php
// VendorAssessmentService: Syncing answers to the vendor record; gap evaluation and review. A trait of
// VendorAssessmentService: methods only; its constants and properties stay on the class.

trait VendorAssessmentServiceVendorSync
{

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
                'billing_contact_name', 'billing_contact_email', 'billing_contact_phone',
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
                } elseif ($field === 'billing_contact_email') {
                    $value = trim($value);
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) continue;
                } else {
                    $value = trim($value);
                }

                $updateData[$field] = $value;
            }

            // When the assessment is completed, also transition the onboarding
            // request from draft to submitted so it enters the review workflow.
            $currentRequest = $this->db->fetchOne(
                'SELECT status, vendor_name, vendor_domain, vendor_sisterdomains FROM vendor_onboarding_requests WHERE id = :id',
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
                if (array_intersect_key($updateData, ['vendor_domain' => 1, 'vendor_sisterdomains' => 1])) {
                    require_once __DIR__ . '/../ShodanService.php';
                    (new ShodanService())->domainsChanged((int)$assessment['vendor_request_id'], null, $currentRequest ?: []);
                }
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
            foreach ($this->getQuestions($sec['id'], $assessmentId) as $qq) {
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
}
