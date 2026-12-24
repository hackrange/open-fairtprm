<?php
// PolicyService: Audience rules, listing and reading policies, and creating them. A trait of PolicyService: methods
// only; its constants and properties stay on the class.

trait PolicyServicePolicies
{
    /**
     * SQL predicate selecting the users who have to acknowledge a given policy.
     * Expects the policy to be aliased `p` and the user to be aliased with
     * whatever is passed in $userAlias.
     *
     * A policy with no rows in grc_policy_ack_groups is addressed to every
     * active user -- that is how policies behaved before audiences existed, so
     * existing policies keep their meaning. Otherwise the audience is the union
     * of the members of the selected groups.
     */
    private function audiencePredicate(string $userAlias): string {
        return "{$userAlias}.is_active = 1
                AND (
                    NOT EXISTS (SELECT 1 FROM grc_policy_ack_groups g0 WHERE g0.policy_id = p.id)
                    OR EXISTS (
                        SELECT 1 FROM grc_policy_ack_groups g1
                        JOIN user_acl_groups ug1 ON ug1.group_id = g1.group_id
                        WHERE g1.policy_id = p.id AND ug1.user_id = {$userAlias}.id
                    )
                )";
    }

    public function getPolicies(array $filters = []): array {
        // total_users is the size of each policy's own audience, not the whole
        // user table, so the acknowledged percentage means "of those who must".
        $audience = $this->audiencePredicate('u2');
        $sql = "SELECT p.*,
                       u.full_name as owner_name,
                       au.full_name as approver_name,
                       (SELECT COUNT(*) FROM grc_policy_acknowledgments pa WHERE pa.policy_id = p.id) as ack_count,
                       (SELECT COUNT(*) FROM users u2 WHERE {$audience}) as total_users
                FROM grc_policies p";
        $sql .= '
                LEFT JOIN users u ON u.id = p.owner_user_id
                LEFT JOIN users au ON au.id = p.approver_user_id';

        // Retired policies are hidden by default -- they are out of force, and
        // leaving them on the board is what made retirement feel like a dead
        // end. They come back when explicitly asked for, either via the "Show
        // Retired" toggle or by filtering on the retired status directly.
        $where = [];
        $params = [];

        $showRetired = !empty($filters['show_retired']) || (($filters['status'] ?? '') === 'retired');
        if (!$showRetired) {
            $where[] = 'p.is_active = 1';
        }

        if (!empty($filters['status'])) {
            $where[] = 'p.status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['category'])) {
            $where[] = 'p.category = :category';
            $params[':category'] = $filters['category'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(p.title LIKE :s OR p.policy_ref LIKE :s2)';
            $params[':s'] = '%' . $filters['search'] . '%';
            $params[':s2'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['needs_review'])) {
            $where[] = 'p.next_review_date <= CURDATE()';
        }

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY p.policy_ref';
        return $this->db->fetchAll($sql, $params);
    }

    public function getPolicy(int $id): ?array {
        $policy = $this->db->fetchOne(
            'SELECT p.*, u.full_name as owner_name, au.full_name as approver_name
             FROM grc_policies p
             LEFT JOIN users u ON u.id = p.owner_user_id
             LEFT JOIN users au ON au.id = p.approver_user_id
             WHERE p.id = :id',
            [':id' => $id]
        );
        if (!$policy) return null;

        $policy['versions'] = $this->db->fetchAll(
            'SELECT pv.*, u.full_name as created_by_name, au.full_name as approved_by_name
             FROM grc_policy_versions pv
             LEFT JOIN users u ON u.id = pv.created_by
             LEFT JOIN users au ON au.id = pv.approved_by
             WHERE pv.policy_id = :pid
             ORDER BY pv.version_number DESC',
            [':pid' => $id]
        );

        $policy['acknowledgments'] = $this->db->fetchAll(
            'SELECT pa.*, u.full_name, u.email
             FROM grc_policy_acknowledgments pa
             JOIN users u ON u.id = pa.user_id
             WHERE pa.policy_id = :pid
             ORDER BY pa.acknowledged_at DESC',
            [':pid' => $id]
        );

        // Only the policy's audience can be pending -- someone outside it was
        // never being asked in the first place.
        $audience = $this->audiencePredicate('u');
        $policy['pending_ack_users'] = $this->db->fetchAll(
            "SELECT u.id, u.full_name, u.email
             FROM users u
             CROSS JOIN grc_policies p
             WHERE p.id = :pid0
               AND {$audience}
               AND u.id NOT IN (
                   SELECT pa.user_id FROM grc_policy_acknowledgments pa
                   WHERE pa.policy_id = :pid AND pa.policy_version_id = (
                       SELECT MAX(pv.id) FROM grc_policy_versions pv
                       WHERE pv.policy_id = :pid2 AND pv.status = \"published\"
                   )
               )
             ORDER BY u.full_name",
            [':pid0' => $id, ':pid' => $id, ':pid2' => $id]
        );

        $policy['ack_groups']      = $this->getAckGroups($id);
        $policy['audience_size']   = $this->getAudienceSize($id);

        return $policy;
    }

    /**
     * Changes what the policy record says about itself (title, category, owner, review frequency). The text is
     * untouched, so no new version is needed. Returns '' or the reason of a refusal.
     */
    public function updateDetails(int $id, array $data): string {
        $policy = $this->db->fetchOne('SELECT * FROM grc_policies WHERE id = :id', [':id' => $id]);
        if (!$policy) return 'not_found';
        $months = (int)$data['review_frequency_months'];
        if ($data['title'] === '' || mb_strlen($data['title']) > 500) return 'title';
        if ($months < 1 || $months > 60) return 'frequency';
        if ($data['category'] !== $policy['category'] && !in_array($data['category'], GRCService::policyCategories(), true)) return 'category';
        // An owner whose account was turned off may stay; a new owner must be active
        $owner = (int)$data['owner_user_id'];
        if ($owner !== (int)$policy['owner_user_id']
            && !$this->db->fetchOne('SELECT id FROM users WHERE id = :id AND is_active = 1', [':id' => $owner])) return 'owner';

        $fields = ['title' => $data['title'], 'description' => $data['description'], 'category' => $data['category'],
            'owner_user_id' => $owner ?: null, 'review_frequency_months' => $months];
        // The next review counts from the last one, so a new frequency moves it at once
        if ($months !== (int)$policy['review_frequency_months'] && !empty($policy['last_reviewed_at'])) {
            $fields['next_review_date'] = date('Y-m-d', strtotime("+{$months} months", strtotime($policy['last_reviewed_at'])));
        }
        $this->db->update('grc_policies', $fields, 'id = :id', [':id' => $id]);
        return '';
    }

    public function createPolicy(array $data, int $userId): int {
        $ref = $this->generateNextRef();

        $this->db->beginTransaction();
        try {
            $this->db->insert('grc_policies', [
                'policy_ref' => $ref,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'category' => $data['category'] ?? 'security',
                'status' => 'draft',
                'owner_user_id' => $data['owner_user_id'] ?? $userId,
                'review_frequency_months' => $data['review_frequency_months'] ?? 12,
                'requires_acknowledgment' => $data['requires_acknowledgment'] ?? 1,
                'acknowledgment_deadline_days' => $data['acknowledgment_deadline_days'] ?? 30,
                'related_frameworks' => $data['related_frameworks'] ?? null,
                'related_controls' => $data['related_controls'] ?? null,
                'created_by' => $userId,
            ]);

            $policyId = (int)$this->db->lastInsertId();

            // Acknowledgment audience. No groups means every active user.
            foreach (array_unique(array_map('intval', $data['ack_groups'] ?? [])) as $gid) {
                if ($gid <= 0) continue;
                $group = $this->db->fetchOne('SELECT id FROM acl_groups WHERE id = :id AND is_active = 1', [':id' => $gid]);
                if ($group) {
                    $this->db->insert('grc_policy_ack_groups', [
                        'policy_id' => $policyId,
                        'group_id'  => (int)$group['id'],
                    ]);
                }
            }

            // Create initial version
            $this->db->insert('grc_policy_versions', [
                'policy_id' => $policyId,
                'version_number' => 1,
                'content_markdown' => $data['content'] ?? '# ' . $data['title'] . "\n\n*Draft policy content*",
                'change_summary' => 'Initial draft',
                'status' => 'draft',
                'created_by' => $userId,
            ]);

            $this->db->commit();
            return $policyId;
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}
