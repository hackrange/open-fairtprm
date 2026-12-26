<?php
// VendorAssessmentService: CCPA scope from answers, the CCPA flag and legal notice; field sync; draft FAIR analyses. A
// trait of VendorAssessmentService: methods only; its constants and properties stay on the class.

trait VendorAssessmentServiceCcpaFair
{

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
            require_once __DIR__ . '/../Encryption.php';
            require_once __DIR__ . '/../EmailService.php';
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
            if (!in_array($field, $allowedFields, true)) return;

            // Normalize value based on field type
            $yesNoFields = ['nda_in_place', 'vsu_onboarded', 'confidential_info_shared', 'cross_border_transfer', 'offsite_data_hosting', 'remote_network_access', 'source_code_access', 'critical_business_function', 'is_saas', 'vendor_use_ai'];
            $yesNoFields = array_merge($yesNoFields, self::CCPA_SCOPING_FIELDS);
            $yesNoUnknownFields = ['saml_sso_support'];
            $impactFields = ['unauthorized_disclosure_impact', 'unauthorized_modification_impact', 'disruption_impact'];
            $intFields = ['pii_record_count', 'spii_record_count', 'sox_record_count', 'cost_center'];
            $decimalFields = ['business_impact'];

            if ($value === null || $value === '') {
                $normalized = in_array($field, $intFields, true) || in_array($field, $decimalFields, true) ? null : '';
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
            } elseif ($field === 'billing_contact_email') {
                $normalized = trim($value);
                if (!filter_var($normalized, FILTER_VALIDATE_EMAIL)) return;
            } else {
                $normalized = trim($value);
            }

            $id = (int)$assessment['vendor_request_id'];
            $isDomain = in_array($field, ['vendor_domain', 'vendor_sisterdomains'], true);
            $before = $isDomain ? $this->db->fetchOne('SELECT vendor_domain, vendor_sisterdomains FROM vendor_onboarding_requests WHERE id = :id', [':id' => $id]) : null;
            $this->db->update('vendor_onboarding_requests', [$field => $normalized], 'id = :id', [':id' => $id]);
            if ($isDomain) {
                require_once __DIR__ . '/../ShodanService.php';
                (new ShodanService())->domainsChanged($id, null, $before ?: []);
            }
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

            // A vendor has one analysis: a completed one gets a draft of changes, a draft is left to who works on it
            $encryption = new Encryption();
            $onePerVendor = new FairOnePerVendor($this->db, $encryption);
            $onePerVendor->lock();
            try {
                $has = $onePerVendor->existing((string)$vendorName, (string)$vendorDomain);
                if (!$has) $this->createDraftFairAnalysis($assessment);
                elseif ($has['status'] === 'completed') $this->draftFairChanges((int)$has['id'], $assessment, $encryption);
            } finally {
                $onePerVendor->unlock();
            }

        } catch (Exception $e) {
            // Don't let a failed auto-create ruin the assessment completion party
            error_log('Failed to auto-create FAIR analysis: ' . $e->getMessage());
        }
    }

    /** What the assessment and the vendor record say now, as a draft on the completed analysis. A draft of a person is left alone. */
    private function draftFairChanges(int $id, array $assessment, Encryption $encryption): void
    {
        $drafts = new FairPendingDrafts($this->db, $encryption);
        if ($drafts->get($id)) return;
        $row = $this->db->fetchOne('SELECT * FROM tprm_results WHERE id = :id', [':id' => $id]);
        $fields = [];
        foreach (array_diff_key($row, array_flip(['id', 'user_id', 'status', 'risk_output', 'executive_summary', 'created_at', 'updated_at', 'completed_at'])) as $k => $v) {
            $fields[$k] = $v === null || $v === '' || in_array($k, FairAnalysisVersions::PLAIN, true) ? $v : $encryption->decrypt($v);
        }
        $combined = (new SRSService())->getCombinedScore($assessment);
        if (!empty($combined['grade'])) $fields['security_score'] = $combined['grade'];
        // An empty value or a 0 of the vendor record does not replace what the analysis says
        foreach (['pii_record_count', 'spii_record_count', 'sox_record_count', 'business_impact'] as $k) if (!empty($assessment[$k])) $fields[$k] = $assessment[$k];
        $fields['vendor_risk_assessment'] = trim(($fields['vendor_risk_assessment'] ?? '') . "\nVendor assessment {$assessment['id']} completed on " . date('Y-m-d') . '.');
        $by = (int)($assessment['created_by'] ?? 0) ?: null;
        $drafts->save($id, $by, $fields);
        Auth::recordEvent($by, 'fair_analysis_draft', 'tprm_results', $id, ['vendor_name' => $row['vendor_name'], 'assessment_id' => (int)$assessment['id']]);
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
        require_once __DIR__ . '/../SRSService.php';
        $srsService = new SRSService();
        $combined = $srsService->getCombinedScore($assessment);
        $securityGrade = $combined['grade'] ?? 'F';

        // Build the FAIR analysis record with everything we know about this vendor
        $fairData = [
            'user_id' => $userId,
            'vendor_name' => $assessment['vendor_name'],
            'vendor_domain' => $assessment['vendor_domain'] ?? null,
            'security_score' => $securityGrade,
            'pii_record_count' => $assessment['pii_record_count'] ?? null,
            'spii_record_count' => $assessment['spii_record_count'] ?? null,
            'sox_record_count' => $assessment['sox_record_count'] ?? null,
            'status' => 'draft',  // Always draft -- let a human finalize it
            'created_at' => date('Y-m-d H:i:s')
        ];

        // Some FAIR fields are encrypted at rest because they contain sensitive biz info
        require_once __DIR__ . '/../Encryption.php';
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
        $id = (int)$this->db->insert('tprm_results', $fairData);
        (new FairAnalysisVersions($this->db, $encryption))->record($id, (int)$userId, 'prepared',
            ['vendor_id' => (int)$assessment['vendor_request_id'], 'assessment_id' => (int)$assessment['id']]);

        error_log("Auto-created draft FAIR analysis for vendor: {$assessment['vendor_name']} (Assessment ID: {$assessment['id']})");
    }
}
