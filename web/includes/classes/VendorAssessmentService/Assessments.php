<?php
// VendorAssessmentService: Conditional visibility; assessments: create, prefill from a prior one, read, list, status
// updates. A trait of VendorAssessmentService: methods only; its constants and properties stay on the class.

trait VendorAssessmentServiceAssessments
{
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
        // Not when the "contact" is the user who creates it (a new onboarding request is sent to its own requester)
        // or the vendor's questionnaire respondent: neither is the vendor's primary contact.
        if ($vendorRequestId && ($vendorContactName || $vendorContactEmail)
            && !$this->isOwnUserOrRespondent((string)$vendorContactEmail, $createdBy, (int)$vendorRequestId)) {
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

    /** Whether an address is the creating user's own, or the vendor's questionnaire respondent. */
    private function isOwnUserOrRespondent(string $email, $userId, int $vendorRequestId): bool {
        if ($email === '') return false;
        $row = $this->db->fetchOne(
            'SELECT (SELECT email FROM users WHERE id = :uid) AS own, questionnaire_respondent_email AS resp, primary_contact_email AS main
             FROM vendor_onboarding_requests WHERE id = :rid',
            [':uid' => (int)$userId, ':rid' => $vendorRequestId]
        ) ?: [];
        if (strcasecmp($email, (string)($row['main'] ?? '')) === 0) return false;
        return strcasecmp($email, (string)($row['own'] ?? '')) === 0 || strcasecmp($email, (string)($row['resp'] ?? '')) === 0;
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
            $this->runCompletionHooks((int)$assessmentId);
        }

        return $result;
    }
}
