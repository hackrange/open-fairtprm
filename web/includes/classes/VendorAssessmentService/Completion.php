<?php
// VendorAssessmentService: Completion status (full and minimal), expiry, access, UUIDs, delete and resend. A trait of
// VendorAssessmentService: methods only; its constants and properties stay on the class.

trait VendorAssessmentServiceCompletion
{
    /** Whether a saved response holds an answer. "0" is one: a count of zero answers a number question. */
    public static function hasAnswer(?array $response): bool
    {
        return $response !== null
            && (trim((string)($response['response_value'] ?? '')) !== '' || !empty($response['file_path']));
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
            $questions = $this->getQuestions($section['id'], $assessmentId);
            $sectionRequired = 0;
            $sectionAnswered = 0;
            $anyAnswer = false;

            foreach ($questions as $q) {
                $anyAnswer = $anyAnswer || self::hasAnswer($responses[$q['id']] ?? null);
                if ($q['is_required']) {
                    // Skip conditional questions whose dependency is not met
                    if (!$this->isQuestionVisible($q, $responses)) {
                        continue;
                    }

                    $sectionRequired++;
                    $totalRequired++;

                    // A question counts as "answered" if we have a non-empty response
                    if (self::hasAnswer($responses[$q['id']] ?? null)) {
                        $sectionAnswered++;
                        $totalAnswered++;
                    }
                }
            }

            $sectionStatus[$section['id']] = [
                'name' => $section['name'],
                'required' => $sectionRequired,
                'answered' => $sectionAnswered,
                'complete' => $sectionRequired === $sectionAnswered,
                // For the check mark: a section without a required question is not done before it is touched.
                'started' => $anyAnswer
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
            $questions = $this->getQuestions($section['id'], $assessment['id']);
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
                if (self::hasAnswer($responses[$q['id']] ?? null)) {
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
    public function canAccess($assessment, ?bool $privileged = null) {
        if (!$assessment) return false;
        // Staff who review assessments may still open and correct one that is completed or expired.
        if ($privileged ?? self::privilegedViewer()) return true;
        // For everyone else the link works only while the assessment is open: the same rule as the form page.
        return ($assessment['status'] ?? '') !== 'completed' && !$this->isExpired($assessment);
    }

    /**
     * Is the caller signed in as staff who may open an assessment after it is completed or expired (administrators
     * and Cyber TPRM)? False for a visitor without a login and for every other role. One rule for the form page
     * and for every endpoint behind it.
     */
    public static function privilegedViewer(): bool
    {
        try {
            $s = Session::getInstance();
            if ($s->get('authenticated', false) !== true) return false;
            return (bool)$s->get('is_super_admin') || Auth::getInstance()->isAdmin() || hasGroup('administrator') || hasGroup('cyber_tprm');
        } catch (Throwable $e) {
            return false;
        }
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
        $a = $this->db->fetchOne('SELECT vendor_request_id FROM vendor_assessments WHERE id = :id', [':id' => $assessmentId]);
        $gone = $this->db->delete('vendor_assessments', 'id = :id', [':id' => $assessmentId]);
        if (!empty($a['vendor_request_id'])) (new CertificateEvidence($this->db))->refresh((int)$a['vendor_request_id'], null);
        return $gone;
    }

    /**
     * Opens the link again for another $expiresInDays days; answers are kept. A completed assessment is refused:
     * reopening one would let the vendor change what was already reviewed. True when the link was extended.
     */
    public function resendAssessment($assessmentId, $expiresInDays = 30): bool {
        return $this->db->query(
            "UPDATE vendor_assessments SET status = IF(status = 'in_progress', status, 'pending'),
                    expires_at = :exp, updated_at = :now
             WHERE id = :id AND status <> 'completed'",
            [':exp' => date('Y-m-d H:i:s', strtotime("+{$expiresInDays} days")), ':now' => date('Y-m-d H:i:s'), ':id' => (int)$assessmentId]
        )->rowCount() > 0;
    }
}
