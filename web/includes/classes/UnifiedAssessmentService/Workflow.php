<?php
// UnifiedAssessmentService: Assignments, tasks, snapshots, maturity targets and recommended controls. A trait of
// UnifiedAssessmentService: methods only; its constants and properties stay on the class.

trait UnifiedAssessmentServiceWorkflow
{

    // =========================================================================
    // ASSIGNMENTS
    // =========================================================================

    public function createAssignment(int $assessmentId, int $assignedTo, int $assignedBy, array $data): array {
        $this->db->insert('grc_assessment_assignments', [
            'assessment_id' => $assessmentId,
            'question_id' => !empty($data['question_id']) ? (int)$data['question_id'] : null,
            'domain_id' => !empty($data['domain_id']) ? (int)$data['domain_id'] : null,
            'assigned_to' => $assignedTo,
            'assigned_by' => $assignedBy,
            'role' => $data['role'] ?? 'assessor',
            'due_date' => !empty($data['due_date']) ? $data['due_date'] : null,
            'notes' => trim($data['notes'] ?? '') ?: null,
        ]);
        return ['success' => true, 'id' => (int)$this->db->lastInsertId()];
    }

    public function getAssignments(int $assessmentId): array {
        return $this->db->fetchAll(
            'SELECT aa.*, u.full_name as assigned_to_name, ab.full_name as assigned_by_name,
                    d.domain_code, d.name as domain_name, q.question_ref
             FROM grc_assessment_assignments aa
             LEFT JOIN users u ON u.id = aa.assigned_to
             LEFT JOIN users ab ON ab.id = aa.assigned_by
             LEFT JOIN grc_security_domains d ON d.id = aa.domain_id
             LEFT JOIN grc_unified_questions q ON q.id = aa.question_id
             WHERE aa.assessment_id = :aid
             ORDER BY aa.created_at DESC',
            [':aid' => $assessmentId]
        );
    }

    public function getMyAssignments(int $userId): array {
        return $this->db->fetchAll(
            "SELECT aa.*, a.title as assessment_title, a.assessment_ref, a.status as assessment_status,
                    d.domain_code, d.name as domain_name, q.question_ref
             FROM grc_assessment_assignments aa
             JOIN grc_assessments a ON a.id = aa.assessment_id
             LEFT JOIN grc_security_domains d ON d.id = aa.domain_id
             LEFT JOIN grc_unified_questions q ON q.id = aa.question_id
             WHERE aa.assigned_to = :uid AND aa.status IN ('assigned', 'in_progress')
             ORDER BY aa.due_date ASC, aa.created_at DESC",
            [':uid' => $userId]
        );
    }

    // =========================================================================
    // TASKS
    // =========================================================================

    /** The values the pages offer; anything else in a request is refused. */
    public static function taskValues(string $field): array {
        return [
            'status' => ['open', 'in_progress', 'completed', 'cancelled'],
            'priority' => ['low', 'medium', 'high', 'critical'],
            'task_type' => ['evidence_request', 'remediation', 'review', 'documentation', 'implementation'],
        ][$field] ?? [];
    }

    /** Active users a task, a risk or an assessment can be given to: the GRC roles. */
    public function getAssignableUsers(): array {
        return $this->db->fetchAll(
            "SELECT DISTINCT u.id, u.full_name
             FROM users u
             JOIN user_acl_groups uag ON uag.user_id = u.id
             JOIN acl_groups ag ON ag.id = uag.group_id
             WHERE u.is_active = 1 AND ag.group_name IN ('administrator', 'cyber_grc', 'grc_contributors')
             ORDER BY u.full_name"
        );
    }

    public function isAssignable(int $userId): bool {
        return in_array($userId, array_map('intval', array_column($this->getAssignableUsers(), 'id')), true);
    }

    /** The questions a contributor may answer: those with an open or completed task of theirs in this assessment. */
    public function getAnswerableQuestionIds(int $assessmentId, int $userId): array {
        $rows = $this->db->fetchAll(
            "SELECT DISTINCT question_id FROM grc_assessment_tasks
             WHERE assessment_id = :aid AND assigned_to = :uid AND question_id IS NOT NULL
               AND status IN ('open', 'in_progress', 'completed')",
            [':aid' => $assessmentId, ':uid' => $userId]
        );
        return array_map('intval', array_column($rows, 'question_id'));
    }

    /** What the owner of a task may do with its status. Canceling and reopening are left to the managing roles. */
    public static function ownerMaySetTaskStatus(string $from, string $to): bool {
        return ($from === 'open' && in_array($to, ['in_progress', 'completed'], true))
            || ($from === 'in_progress' && $to === 'completed');
    }

    public function createTask(int $assessmentId, array $data, int $userId): array {
        $last = $this->db->fetchOne("SELECT task_ref FROM grc_assessment_tasks WHERE task_ref LIKE 'TSK-%' ORDER BY id DESC LIMIT 1");
        $ref = $last ? 'TSK-' . str_pad((int)substr($last['task_ref'], 4) + 1, 3, '0', STR_PAD_LEFT) : 'TSK-001';

        $this->db->insert('grc_assessment_tasks', [
            'task_ref' => $ref,
            'assessment_id' => $assessmentId,
            'question_id' => !empty($data['question_id']) ? (int)$data['question_id'] : null,
            'title' => trim($data['title']),
            'description' => trim($data['description'] ?? '') ?: null,
            'task_type' => in_array($data['task_type'] ?? '', self::taskValues('task_type'), true) ? $data['task_type'] : 'evidence_request',
            'priority' => in_array($data['priority'] ?? '', self::taskValues('priority'), true) ? $data['priority'] : 'medium',
            'assigned_to' => !empty($data['assigned_to']) ? (int)$data['assigned_to'] : null,
            'assigned_by' => $userId,
            'due_date' => !empty($data['due_date']) ? $data['due_date'] : null,
        ]);

        return ['success' => true, 'id' => (int)$this->db->lastInsertId(), 'ref' => $ref];
    }

    public function getTasks(int $assessmentId): array {
        return $this->db->fetchAll(
            'SELECT t.*, u.full_name as assigned_to_name, ab.full_name as assigned_by_name,
                    q.question_ref
             FROM grc_assessment_tasks t
             LEFT JOIN users u ON u.id = t.assigned_to
             LEFT JOIN users ab ON ab.id = t.assigned_by
             LEFT JOIN grc_unified_questions q ON q.id = t.question_id
             WHERE t.assessment_id = :aid
             ORDER BY FIELD(t.priority, "critical", "high", "medium", "low"), t.due_date ASC',
            [':aid' => $assessmentId]
        );
    }

    public function getMyTasks(int $userId): array {
        return $this->db->fetchAll(
            "SELECT t.*, a.title as assessment_title, a.assessment_ref, q.question_ref
             FROM grc_assessment_tasks t
             JOIN grc_assessments a ON a.id = t.assessment_id
             LEFT JOIN grc_unified_questions q ON q.id = t.question_id
             WHERE t.assigned_to = :uid AND t.status IN ('open', 'in_progress')
             ORDER BY FIELD(t.priority, 'critical', 'high', 'medium', 'low'), t.due_date ASC",
            [':uid' => $userId]
        );
    }

    public function updateTask(int $taskId, array $data, int $userId): array {
        $update = [];
        foreach (['status', 'priority'] as $field) {
            if (isset($data[$field]) && !in_array($data[$field], self::taskValues($field), true)) {
                return ['success' => false, 'error' => 'Invalid ' . $field . '.'];
            }
        }
        if (isset($data['status'])) {
            // A task that is reopened or canceled is no longer completed by anyone
            $done = $data['status'] === 'completed';
            $update['status'] = $data['status'];
            $update['completed_at'] = $done ? date('Y-m-d H:i:s') : null;
            $update['completed_by'] = $done ? $userId : null;
        }
        if (isset($data['notes'])) $update['notes'] = trim($data['notes']) ?: null;
        if (isset($data['priority'])) $update['priority'] = $data['priority'];

        if (!empty($update)) {
            $this->db->update('grc_assessment_tasks', $update, 'id = :id', [':id' => $taskId]);
        }
        return ['success' => true];
    }

    // =========================================================================
    // MATURITY HISTORY & TARGETS
    // =========================================================================

    public function createSnapshot(int $assessmentId): array {
        $scores = $this->calculateDomainScores($assessmentId);
        $fwScores = $this->calculateFrameworkCompliance($assessmentId);

        $domainJson = [];
        foreach ($scores['domain_scores'] as $ds) {
            $domainJson[$ds['domain_code']] = $ds['average_score'];
        }
        $fwJson = [];
        foreach ($fwScores as $fs) {
            $fwJson[$fs['framework_code']] = $fs['compliance_pct'];
        }

        $this->db->insert('grc_maturity_history', [
            'assessment_id' => $assessmentId,
            'snapshot_date' => date('Y-m-d'),
            'overall_score' => $scores['overall_fairscore'],
            'domain_scores' => json_encode($domainJson),
            'framework_scores' => json_encode($fwJson),
        ]);

        return ['success' => true, 'overall_score' => $scores['overall_fairscore']];
    }

    public function getMaturityHistory(int $assessmentId): array {
        return $this->db->fetchAll(
            'SELECT * FROM grc_maturity_history WHERE assessment_id = :aid ORDER BY snapshot_date DESC',
            [':aid' => $assessmentId]
        );
    }

    public function getMaturityTargets(): array {
        return $this->db->fetchAll(
            'SELECT mt.*, d.domain_code, d.name as domain_name, u.full_name as assigned_to_name
             FROM grc_maturity_targets mt
             JOIN grc_security_domains d ON d.id = mt.domain_id
             LEFT JOIN users u ON u.id = mt.assigned_to
             ORDER BY d.sort_order, d.id'
        );
    }

    public function setMaturityTarget(int $domainId, array $data, int $userId): array {
        $existing = $this->db->fetchOne(
            'SELECT id FROM grc_maturity_targets WHERE domain_id = :did',
            [':did' => $domainId]
        );

        $targetData = [
            'target_score' => (float)$data['target_score'],
            'current_score' => !empty($data['current_score']) ? (float)$data['current_score'] : null,
            'target_date' => !empty($data['target_date']) ? $data['target_date'] : null,
            'action_plan' => trim($data['action_plan'] ?? '') ?: null,
            'status' => $data['status'] ?? 'not_started',
            'assigned_to' => !empty($data['assigned_to']) ? (int)$data['assigned_to'] : null,
        ];

        if ($existing) {
            $this->db->update('grc_maturity_targets', $targetData, 'id = :id', [':id' => $existing['id']]);
        } else {
            $targetData['domain_id'] = $domainId;
            $targetData['created_by'] = $userId;
            $this->db->insert('grc_maturity_targets', $targetData);
        }

        return ['success' => true];
    }

    // =========================================================================
    // RECOMMENDED CONTROLS CATALOG
    // =========================================================================

    public function getRecommendedControls(?string $category = null): array {
        $sql = 'SELECT * FROM grc_recommended_controls WHERE is_active = 1';
        $params = [];
        if ($category) {
            $sql .= ' AND category = :cat';
            $params[':cat'] = $category;
        }
        $sql .= ' ORDER BY category, sort_order, control_name';
        return $this->db->fetchAll($sql, $params);
    }

    public function getRecommendedControlCategories(): array {
        return $this->db->fetchAll(
            'SELECT DISTINCT category FROM grc_recommended_controls WHERE is_active = 1 ORDER BY category'
        );
    }
}
