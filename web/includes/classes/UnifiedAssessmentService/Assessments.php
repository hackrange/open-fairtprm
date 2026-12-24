<?php
// UnifiedAssessmentService: Listing, creating, updating, deleting and archiving assessments. A trait of
// UnifiedAssessmentService: methods only; its constants and properties stay on the class.

trait UnifiedAssessmentServiceAssessments
{

    // =========================================================================
    // ASSESSMENTS
    // =========================================================================

    public function getAssessments(?string $status = null, bool $excludeArchived = false): array {
        $sql = 'SELECT a.*, u.full_name as lead_auditor_name, cu.full_name as created_by_name
                FROM grc_assessments a
                LEFT JOIN users u ON u.id = a.lead_auditor_id
                LEFT JOIN users cu ON cu.id = a.created_by
                WHERE 1=1';
        $params = [];
        if ($status) {
            $sql .= ' AND a.status = :status';
            $params[':status'] = $status;
        } elseif ($excludeArchived) {
            $sql .= " AND a.status != 'archived'";
        }
        $sql .= ' ORDER BY a.created_at DESC';
        return $this->db->fetchAll($sql, $params);
    }

    public function getAssessment(int $id): ?array {
        return $this->db->fetchOne(
            'SELECT a.*, u.full_name as lead_auditor_name, cu.full_name as created_by_name
             FROM grc_assessments a
             LEFT JOIN users u ON u.id = a.lead_auditor_id
             LEFT JOIN users cu ON cu.id = a.created_by
             WHERE a.id = :id',
            [':id' => $id]
        ) ?: null;
    }

    public function createAssessment(array $data, int $userId): array {
        // Generate ref
        $last = $this->db->fetchOne("SELECT assessment_ref FROM grc_assessments WHERE assessment_ref LIKE 'FA-%' ORDER BY id DESC LIMIT 1");
        $ref = $last ? 'FA-' . str_pad((int)substr($last['assessment_ref'], 3) + 1, 3, '0', STR_PAD_LEFT) : 'FA-001';

        $this->db->insert('grc_assessments', [
            'assessment_ref' => $ref,
            'title' => trim($data['title']),
            'description' => trim($data['description'] ?? '') ?: null,
            'assessment_type' => $data['assessment_type'] ?? 'initial',
            'scope' => trim($data['scope'] ?? '') ?: null,
            'scope_id' => !empty($data['scope_id']) && $data['scope_id'] !== '__new__' ? (int)$data['scope_id'] : null,
            'status' => 'draft',
            'lead_auditor_id' => !empty($data['lead_auditor_id']) ? (int)$data['lead_auditor_id'] : null,
            'planned_start' => !empty($data['planned_start']) ? $data['planned_start'] : null,
            'planned_end' => !empty($data['planned_end']) ? $data['planned_end'] : null,
            'created_by' => $userId,
        ]);
        $assessmentId = (int)$this->db->lastInsertId();

        // Pre-populate response rows for all active questions
        $questions = $this->getQuestions(null, false);
        foreach ($questions as $q) {
            $this->db->insert('grc_assessment_responses', [
                'assessment_id' => $assessmentId,
                'question_id' => (int)$q['id'],
                'conformity_status' => 'not_assessed',
                'validation_status' => 'pending',
            ]);
        }

        return ['success' => true, 'id' => $assessmentId, 'ref' => $ref];
    }

    public function updateAssessment(int $id, array $data): array {
        $assessment = $this->getAssessment($id);
        if (!$assessment) return ['success' => false, 'error' => 'Assessment not found.'];

        $updateData = [
            'title' => trim($data['title'] ?? $assessment['title']),
            'description' => trim($data['description'] ?? '') ?: null,
            'assessment_type' => $data['assessment_type'] ?? $assessment['assessment_type'],
            'scope' => trim($data['scope'] ?? '') ?: null,
            'scope_id' => !empty($data['scope_id']) && $data['scope_id'] !== '__new__' ? (int)$data['scope_id'] : null,
            'status' => $data['status'] ?? $assessment['status'],
            'lead_auditor_id' => !empty($data['lead_auditor_id']) ? (int)$data['lead_auditor_id'] : null,
            'planned_start' => !empty($data['planned_start']) ? $data['planned_start'] : null,
            'planned_end' => !empty($data['planned_end']) ? $data['planned_end'] : null,
        ];

        if (!in_array($updateData['status'], ['draft', 'in_progress', 'under_review', 'completed', 'archived'], true)) {
            return ['success' => false, 'error' => 'Invalid status.'];
        }
        // Archiving remembers the status, so that restoring brings it back
        if ($updateData['status'] !== $assessment['status']) {
            $updateData['status_before_archive'] = $updateData['status'] === 'archived' ? $assessment['status'] : null;
        }

        // Auto-set actual dates
        if ($updateData['status'] === 'in_progress' && empty($assessment['actual_start'])) {
            $updateData['actual_start'] = date('Y-m-d');
        }
        if ($updateData['status'] === 'completed' && empty($assessment['actual_end'])) {
            $updateData['actual_end'] = date('Y-m-d');
        }

        $this->db->update('grc_assessments', $updateData, 'id = :id', [':id' => $id]);
        return ['success' => true];
    }

    public function deleteAssessment(int $id): array {
        $assessment = $this->getAssessment($id);
        if (!$assessment) return ['success' => false, 'error' => 'Assessment not found.'];
        if ($assessment['status'] === 'completed') return ['success' => false, 'error' => 'Cannot delete completed assessments. Archive it first.'];

        $this->db->query('DELETE FROM grc_assessments WHERE id = :id', [':id' => $id]);
        return ['success' => true];
    }

    public function archiveAssessment(int $id): array {
        $assessment = $this->getAssessment($id);
        if (!$assessment) return ['success' => false, 'error' => 'Assessment not found.'];
        if ($assessment['status'] === 'archived') return ['success' => false, 'error' => 'Assessment is already archived.'];

        $this->db->update(
            'grc_assessments',
            ['status' => 'archived', 'status_before_archive' => $assessment['status']],
            'id = :id',
            [':id' => $id]
        );
        return ['success' => true];
    }

    public function unarchiveAssessment(int $id): array {
        $assessment = $this->getAssessment($id);
        if (!$assessment) return ['success' => false, 'error' => 'Assessment not found.'];
        if ($assessment['status'] !== 'archived') return ['success' => false, 'error' => 'Assessment is not archived.'];

        // Archived before the earlier status was recorded: tell it from the finish date, then from the answers
        $status = (string)($assessment['status_before_archive'] ?? '');
        if ($status === '') {
            $answered = $this->db->fetchOne(
                "SELECT id FROM grc_assessment_responses WHERE assessment_id = :id AND conformity_status != 'not_assessed' LIMIT 1",
                [':id' => $id]
            );
            $status = !empty($assessment['actual_end']) ? 'completed' : ($answered ? 'in_progress' : 'draft');
        }
        $this->db->update('grc_assessments', ['status' => $status, 'status_before_archive' => null], 'id = :id', [':id' => $id]);
        return ['success' => true, 'status' => $status];
    }
}
