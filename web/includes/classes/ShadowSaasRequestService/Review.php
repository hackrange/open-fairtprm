<?php
// ShadowSaasRequestService: Reviewing requests: get, decide, delete, counts and lists. A trait of
// ShadowSaasRequestService: methods only; its constants and properties stay on the class.

trait ShadowSaasRequestServiceReview
{

    // ---------------------------------------------------------------------
    // Review (Shadow SaaS > Requests)
    // ---------------------------------------------------------------------

    public function get(int $id): ?array
    {
        $r = $this->db->fetchOne(
            "SELECT r.*, su.full_name AS sent_by_name, ru.full_name AS reviewed_by_name
               FROM shadow_saas_requests r
               LEFT JOIN users su ON su.id = r.sent_by
               LEFT JOIN users ru ON ru.id = r.reviewed_by
              WHERE r.id = :id",
            [':id' => $id]
        );
        return $r ?: null;
    }

    /** approve | deny a submitted request, or cancel an open one. */
    public function decide(int $id, string $decision, string $notes, int $by): bool
    {
        $req = $this->get($id);
        if (!$req) return false;
        $map = ['approve' => 'approved', 'deny' => 'denied', 'cancel' => 'cancelled'];
        if (!isset($map[$decision])) return false;
        if ($decision === 'cancel' && !in_array($req['status'], self::OPEN_STATUSES, true)) return false;
        // Approve and deny also reverse each other; the reviewer must say why.
        if ($decision !== 'cancel') {
            $reverses = $decision === 'approve' ? 'denied' : 'approved';
            if (!in_array($req['status'], ['submitted', $reverses], true)) return false;
            if ($req['status'] === $reverses && trim($notes) === '') return false;
        }
        $this->db->update('shadow_saas_requests', [
            'status'       => $map[$decision],
            'reviewed_by'  => $by,
            'reviewed_at'  => date('Y-m-d H:i:s'),
            'review_notes' => trim($notes) !== '' ? mb_substr(trim($notes), 0, 4000) : null,
        ], 'id = :id', [':id' => $id]);
        if ($decision === 'cancel' && $req['assessment_id']) {
            $this->db->update('vendor_assessments', ['expires_at' => date('Y-m-d H:i:s', time() - 1)],
                'id = :id AND status != :done', [':id' => (int)$req['assessment_id'], ':done' => 'completed']);
        }
        return true;
    }

    /**
     * Delete a request, and its Personal Use form (answers, files and reminders
     * cascade). A Business form and its vendor belong to onboarding and stay.
     * Returns the deleted row (for the audit snapshot), or null if not found.
     */
    public function delete(int $id): ?array
    {
        $req = $this->get($id);
        if (!$req) return null;
        if ($req['assessment_id'] && $req['choice_kind'] === 'personal') {
            $this->db->query("DELETE FROM vendor_assessments WHERE id = ? AND vendor_request_id IS NULL", [(int)$req['assessment_id']]);
        }
        $this->db->query("DELETE FROM shadow_saas_requests WHERE id = ?", [$id]);
        return $req;
    }

    /**
     * awaiting_review = submitted, waiting on a reviewer (the nav bubble).
     * awaiting_response = sent and not yet submitted, unexpired.
     * approved / denied = decided (either can be reversed).
     */
    public function counts(): array
    {
        $out = ['awaiting_review' => 0, 'awaiting_response' => 0, 'approved' => 0, 'denied' => 0, 'total' => 0];
        try {
            $r = $this->db->fetchOne(
                "SELECT SUM(status = 'submitted') AS review,
                        SUM(status IN ('sent','opened','in_progress') AND expires_at > :now) AS response,
                        SUM(status = 'approved') AS approved,
                        SUM(status = 'denied') AS denied,
                        COUNT(*) AS total
                   FROM shadow_saas_requests",
                [':now' => date('Y-m-d H:i:s')]
            );
            $out = ['awaiting_review' => (int)($r['review'] ?? 0), 'awaiting_response' => (int)($r['response'] ?? 0), 'approved' => (int)($r['approved'] ?? 0), 'denied' => (int)($r['denied'] ?? 0), 'total' => (int)($r['total'] ?? 0)];
        } catch (Throwable $e) {
            // Table not created yet (schema update pending).
        }
        return $out;
    }

    /**
     * Requests for the list. $filter: review | waiting | closed | all.
     * $search matches app name/domain or requester email.
     */
    public function listRequests(string $filter, string $search = '', int $limit = 500): array
    {
        $where = []; $params = [];
        $now = date('Y-m-d H:i:s');
        if ($filter === 'review') {
            $where[] = "r.status = 'submitted'";
        } elseif ($filter === 'waiting') {
            $where[] = "r.status IN ('sent','opened','in_progress') AND r.expires_at > :now"; $params[':now'] = $now;
        } elseif ($filter === 'approved' || $filter === 'denied') {
            $where[] = 'r.status = :st'; $params[':st'] = $filter;
        } elseif ($filter === 'closed') {
            $where[] = "(r.status = 'cancelled' OR (r.status IN ('sent','opened','in_progress') AND r.expires_at <= :now))"; $params[':now'] = $now;
        }
        if ($search !== '') {
            $where[] = '(r.app_name LIKE :q1 OR r.app_domain LIKE :q2 OR r.requester_email LIKE :q3)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $params[':q1'] = $like; $params[':q2'] = $like; $params[':q3'] = $like;
        }
        $sql = "SELECT r.*, su.full_name AS sent_by_name FROM shadow_saas_requests r LEFT JOIN users su ON su.id = r.sent_by"
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY (r.status = \'submitted\') DESC, COALESCE(r.submitted_at, r.sent_at) DESC, r.id DESC LIMIT ' . max(1, min(2000, $limit));
        return $this->db->fetchAll($sql, $params);
    }

    /** Latest request per requester email for one Grip app (Grip users page). */
    public function latestByEmailForGripApp(string $gripId): array
    {
        $out = [];
        foreach ($this->db->fetchAll("SELECT id, requester_email, status, expires_at, sent_at FROM shadow_saas_requests WHERE grip_saas_id = :g ORDER BY id DESC", [':g' => $gripId]) as $r) {
            $k = strtolower($r['requester_email']);
            if (!isset($out[$k])) $out[$k] = $r;
        }
        return $out;
    }
}
