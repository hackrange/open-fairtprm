<?php
// VendorAssessmentService: Current section, certificates, attestation, saving and reading responses, vendor columns. A
// trait of VendorAssessmentService: methods only; its constants and properties stay on the class.

trait VendorAssessmentServiceResponses
{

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
    public function saveCertificate($assessmentId, $filePath, $expiryDate = null, $autoComplete = true, $validFrom = null) {
        $data = [
            'certificate_uploaded' => 1,
            'certificate_path' => $filePath,
            'certificate_expiry' => $expiryDate,
            'certificate_valid_from' => $validFrom,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        if ($autoComplete) {
            $data['status'] = 'completed';
            $data['completed_at'] = date('Y-m-d H:i:s');
            $this->keepFirstCompletion((int)$assessmentId);
        }
        $saved = $this->db->update('vendor_assessments', $data, 'id = :id', [':id' => $assessmentId]);
        $a = $this->db->fetchOne('SELECT vendor_request_id FROM vendor_assessments WHERE id = :id', [':id' => $assessmentId]);
        if (!empty($a['vendor_request_id'])) (new CertificateEvidence($this->db))->refresh((int)$a['vendor_request_id'], null); // a new file needs its own check
        return $saved;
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
            'SELECT id, response_value, created_at, updated_at FROM vendor_assessment_responses WHERE assessment_id = :aid AND question_id = :qid',
            [':aid' => $assessmentId, ':qid' => $questionId]
        );
        $this->keepAnswer((int)$assessmentId, (int)$questionId, $existing ?: null, is_array($value) ? json_encode($value) : $value);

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

    /** Completed a second time: the first time stays on record, so that a past moment in between is known to have had answers. */
    private function keepFirstCompletion(int $assessmentId): void
    {
        try {
            $this->db->query('UPDATE vendor_assessments SET first_completed_at = completed_at WHERE id = ? AND first_completed_at IS NULL AND completed_at IS NOT NULL', [$assessmentId]);
        } catch (Throwable $e) {
            error_log('First completion not kept: ' . $e->getMessage()); // until the database update has run
        }
    }

    /** An answer changed after the questionnaire was completed: the one before is kept, so that a past moment can be read again. */
    private function keepAnswer(int $assessmentId, int $questionId, ?array $old, $new): void
    {
        if ((string)($old['response_value'] ?? '') === (string)$new) return;
        $a = $this->db->fetchOne('SELECT completed_at FROM vendor_assessments WHERE id = :id', [':id' => $assessmentId]);
        if (empty($a['completed_at'])) return;
        // The database fills both times in UTC; a change is written in application time
        $since = $old ? ($old['updated_at'] === $old['created_at'] ? $old['created_at'] : gmdate('Y-m-d H:i:s', strtotime((string)$old['updated_at']))) : null;
        try {
            $this->db->insert('vendor_answer_versions', ['assessment_id' => $assessmentId, 'question_id' => $questionId, 'old_value' => $old['response_value'] ?? null, 'old_since' => $since, 'replaced_at' => gmdate('Y-m-d H:i:s')]);
        } catch (Throwable $e) {
            error_log('Earlier answer not kept: ' . $e->getMessage()); // until the database update has run; the history then has a gap
        }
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
}
