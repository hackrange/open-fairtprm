<?php
// UnifiedAssessmentService: Security domains, questions and their framework mappings. A trait of
// UnifiedAssessmentService: methods only; its constants and properties stay on the class.

trait UnifiedAssessmentServiceCatalog
{

    // =========================================================================
    // SECURITY DOMAINS
    // =========================================================================

    public function getDomains(bool $activeOnly = true): array {
        $sql = 'SELECT * FROM grc_security_domains';
        if ($activeOnly) $sql .= ' WHERE is_active = 1';
        $sql .= ' ORDER BY sort_order, name';
        return $this->db->fetchAll($sql);
    }

    public function getDomain(int $id): ?array {
        return $this->db->fetchOne('SELECT * FROM grc_security_domains WHERE id = :id', [':id' => $id]) ?: null;
    }

    public function getDomainByCode(string $code): ?array {
        return $this->db->fetchOne('SELECT * FROM grc_security_domains WHERE domain_code = :c', [':c' => $code]) ?: null;
    }

    // =========================================================================
    // UNIFIED QUESTIONS
    // =========================================================================

    public function getQuestions(?int $domainId = null, bool $requiredOnly = false): array {
        $sql = 'SELECT q.*, d.domain_code, d.name as domain_name
                FROM grc_unified_questions q
                JOIN grc_security_domains d ON d.id = q.domain_id
                WHERE 1=1';
        $params = [];
        if ($domainId) {
            $sql .= ' AND q.domain_id = :did';
            $params[':did'] = $domainId;
        }
        if ($requiredOnly) {
            $sql .= ' AND q.is_required = 1';
        }
        $sql .= ' ORDER BY d.sort_order, q.sort_order';
        return $this->db->fetchAll($sql, $params);
    }

    public function getQuestion(int $id): ?array {
        return $this->db->fetchOne(
            'SELECT q.*, d.domain_code, d.name as domain_name
             FROM grc_unified_questions q
             JOIN grc_security_domains d ON d.id = q.domain_id
             WHERE q.id = :id',
            [':id' => $id]
        ) ?: null;
    }

    public function getQuestionByRef(string $ref): ?array {
        return $this->db->fetchOne(
            'SELECT q.*, d.domain_code, d.name as domain_name
             FROM grc_unified_questions q
             JOIN grc_security_domains d ON d.id = q.domain_id
             WHERE q.question_ref = :ref',
            [':ref' => $ref]
        ) ?: null;
    }

    public function getQuestionFrameworkMappings(int $questionId): array {
        return $this->db->fetchAll(
            'SELECT qfm.*, f.code as framework_code, f.name as framework_name,
                    fr.requirement_ref, fr.title as requirement_title
             FROM grc_question_framework_map qfm
             JOIN grc_frameworks f ON f.id = qfm.framework_id
             JOIN grc_framework_requirements fr ON fr.id = qfm.requirement_id
             WHERE qfm.question_id = :qid
             ORDER BY f.sort_order, f.id, fr.sort_order',
            [':qid' => $questionId]
        );
    }

    public function getQuestionCount(): int {
        $row = $this->db->fetchOne('SELECT COUNT(*) as cnt FROM grc_unified_questions');
        return (int)($row['cnt'] ?? 0);
    }
}
