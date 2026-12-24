<?php
// UnifiedAssessmentService: Saving and validating responses, and logging gaps for low answers. A trait of
// UnifiedAssessmentService: methods only; its constants and properties stay on the class.

trait UnifiedAssessmentServiceResponses
{

    // =========================================================================
    // ASSESSMENT RESPONSES
    // =========================================================================

    public function getResponses(int $assessmentId, ?int $domainId = null): array {
        $sql = 'SELECT r.*, q.question_ref, q.question_text, q.guidance, q.control_examples,
                       q.maturity_1_desc, q.maturity_2_desc, q.maturity_3_desc, q.maturity_4_desc,
                       d.domain_code, d.name as domain_name, d.id as domain_id,
                       au.full_name as assessor_name, vu.full_name as validator_name
                FROM grc_assessment_responses r
                JOIN grc_unified_questions q ON q.id = r.question_id
                JOIN grc_security_domains d ON d.id = q.domain_id
                LEFT JOIN users au ON au.id = r.assessor_user_id
                LEFT JOIN users vu ON vu.id = r.validated_by
                WHERE r.assessment_id = :aid';
        $params = [':aid' => $assessmentId];
        if ($domainId) {
            $sql .= ' AND d.id = :did';
            $params[':did'] = $domainId;
        }
        $sql .= ' ORDER BY d.sort_order, q.sort_order';
        return $this->db->fetchAll($sql, $params);
    }

    public function getResponse(int $assessmentId, int $questionId): ?array {
        return $this->db->fetchOne(
            'SELECT r.*, q.question_ref, q.question_text, q.guidance, q.control_examples,
                    q.maturity_1_desc, q.maturity_2_desc, q.maturity_3_desc, q.maturity_4_desc,
                    d.domain_code, d.name as domain_name
             FROM grc_assessment_responses r
             JOIN grc_unified_questions q ON q.id = r.question_id
             JOIN grc_security_domains d ON d.id = q.domain_id
             WHERE r.assessment_id = :aid AND r.question_id = :qid',
            [':aid' => $assessmentId, ':qid' => $questionId]
        ) ?: null;
    }

    public function saveResponse(int $assessmentId, int $questionId, array $data, int $userId): array {
        $existing = $this->db->fetchOne(
            'SELECT * FROM grc_assessment_responses WHERE assessment_id = :aid AND question_id = :qid',
            [':aid' => $assessmentId, ':qid' => $questionId]
        );

        // A note sent without a rating and with the text already stored is not an edit: keep who assessed it and when.
        $rated = array_key_exists('maturity_rating', $data) || array_key_exists('conformity_status', $data);
        $plain = fn($v) => trim(str_replace("\r\n", "\n", (string)$v));
        if ($existing && !$rated && $plain($data['notes'] ?? $existing['notes']) === $plain($existing['notes'])) {
            return ['success' => true, 'conformity_status' => $existing['conformity_status'], 'maturity_rating' => $existing['maturity_rating'],
                    'validation_status' => $existing['validation_status']];
        }

        // Only update fields that were explicitly sent — preserve existing values
        $maturityRating = $existing ? $existing['maturity_rating'] : null;
        $conformity = $existing ? $existing['conformity_status'] : 'not_assessed';

        if (array_key_exists('maturity_rating', $data)) {
            $maturityRating = ($data['maturity_rating'] !== '' && $data['maturity_rating'] !== null) ? (int)$data['maturity_rating'] : null;
        }
        if (array_key_exists('conformity_status', $data)) {
            $conformity = $data['conformity_status'];
            if (!in_array($conformity, ['conforming', 'partial', 'non_conforming', 'not_applicable', 'not_assessed'], true)) {
                return ['success' => false, 'error' => 'Invalid conformity status.'];
            }
        }

        // Auto-derive conformity from maturity if conformity wasn't explicitly sent
        if (array_key_exists('maturity_rating', $data) && !array_key_exists('conformity_status', $data) && $maturityRating !== null) {
            if ($maturityRating >= 3) $conformity = 'conforming';
            elseif ($maturityRating === 2) $conformity = 'partial';
            elseif ($maturityRating === 1) $conformity = 'non_conforming';
        }

        $updateData = [
            'maturity_rating' => $maturityRating,
            'conformity_status' => $conformity,
            'assessor_user_id' => $userId,
            'assessed_at' => date('Y-m-d H:i:s'),
        ];

        // Only update notes if explicitly sent
        if (array_key_exists('notes', $data)) {
            $updateData['notes'] = trim($data['notes'] ?? '') ?: null;
        }

        // A validation confirms the answer that was there. When the answer changes, it has to be validated again.
        $validation = $existing['validation_status'] ?? 'pending';
        if ($existing && $validation !== 'pending') {
            $changed = (string)$existing['maturity_rating'] !== (string)$maturityRating || $existing['conformity_status'] !== $conformity
                || (array_key_exists('notes', $updateData) && $plain($updateData['notes']) !== $plain($existing['notes']));
            if ($changed) {
                $validation = 'pending';
                $updateData += ['validation_status' => 'pending', 'validated_by' => null, 'validated_at' => null, 'validation_notes' => null];
            }
        }

        if ($existing) {
            $this->db->update('grc_assessment_responses', $updateData, 'id = :id', [':id' => $existing['id']]);
        } else {
            $updateData['assessment_id'] = $assessmentId;
            $updateData['question_id'] = $questionId;
            $updateData['validation_status'] = 'pending';
            if (!array_key_exists('notes', $updateData)) {
                $updateData['notes'] = null;
            }
            $this->db->insert('grc_assessment_responses', $updateData);
        }

        // Auto-gap detection: a rating of non-conforming or partial creates a risk register entry. A note alone does not.
        if ($rated && in_array($conformity, ['non_conforming', 'partial'])) {
            $this->autoLogGap($assessmentId, $questionId, $conformity, $userId);
        }

        return ['success' => true, 'conformity_status' => $conformity, 'maturity_rating' => $maturityRating, 'validation_status' => $validation];
    }

    public function validateResponse(int $responseId, string $status, ?string $notes, int $userId): array {
        $validStatuses = ['validated', 'rejected', 'needs_review'];
        if (!in_array($status, $validStatuses)) return ['success' => false, 'error' => 'Invalid validation status.'];

        $this->db->update('grc_assessment_responses', [
            'validation_status' => $status,
            'validated_by' => $userId,
            'validated_at' => date('Y-m-d H:i:s'),
            'validation_notes' => $notes,
        ], 'id = :id', [':id' => $responseId]);

        return ['success' => true];
    }

    // =========================================================================
    // GAP DETECTION & RISK REGISTER INTEGRATION
    // =========================================================================

    private function autoLogGap(int $assessmentId, int $questionId, string $conformity, int $userId): void {
        $question = $this->getQuestion($questionId);
        if (!$question) return;

        // Check if gap already logged for this assessment+question
        $existing = $this->db->fetchOne(
            "SELECT id FROM grc_risk_register WHERE title LIKE :title AND status != 'closed'",
            [':title' => '%[' . $question['question_ref'] . ']%']
        );
        if ($existing) return;

        // Generate risk ref
        $last = $this->db->fetchOne("SELECT risk_ref FROM grc_risk_register WHERE risk_ref LIKE 'RISK-%' ORDER BY id DESC LIMIT 1");
        $riskRef = $last ? 'RISK-' . str_pad((int)substr($last['risk_ref'], 5) + 1, 3, '0', STR_PAD_LEFT) : 'RISK-001';

        $severity = ($conformity === 'non_conforming') ? 'likely' : 'possible';
        $impact = ($conformity === 'non_conforming') ? 'major' : 'moderate';

        // Get cross-framework impact
        $mappings = $this->getQuestionFrameworkMappings($questionId);
        $frameworkList = [];
        foreach ($mappings as $m) {
            $frameworkList[] = $m['framework_code'] . ':' . $m['requirement_ref'];
        }
        $frameworkImpact = implode(', ', $frameworkList);

        $this->db->insert('grc_risk_register', [
            'risk_ref' => $riskRef,
            'title' => 'Gap Detected [' . $question['question_ref'] . ']: ' . substr($question['question_text'], 0, 200),
            'description' => 'Auto-detected gap from FairScore Assessment. Conformity: ' . ucfirst(str_replace('_', ' ', $conformity))
                . ". Cross-framework impact: " . $frameworkImpact,
            'risk_category' => 'compliance',
            'likelihood' => $severity,
            'impact' => $impact,
            'risk_treatment' => 'mitigate',
            'status' => 'identified',
            'created_by' => $userId,
        ]);
    }

    public function getGapAnalysis(int $assessmentId): array {
        $gaps = $this->db->fetchAll(
            "SELECT r.*, q.question_ref, q.question_text, d.domain_code, d.name as domain_name
             FROM grc_assessment_responses r
             JOIN grc_unified_questions q ON q.id = r.question_id
             JOIN grc_security_domains d ON d.id = q.domain_id
             WHERE r.assessment_id = :aid AND r.conformity_status IN ('non_conforming', 'partial')
             ORDER BY r.conformity_status, d.sort_order, q.sort_order",
            [':aid' => $assessmentId]
        );

        // Enrich with framework impact
        foreach ($gaps as &$gap) {
            $gap['framework_impact'] = $this->getQuestionFrameworkMappings((int)$gap['question_id']);
        }

        return $gaps;
    }
}
