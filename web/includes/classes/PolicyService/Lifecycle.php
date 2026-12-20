<?php
// PolicyService: Deleting, acknowledgment groups, audience, retiring, reinstating, force delete and references. A trait
// of PolicyService: methods only; its constants and properties stay on the class.

trait PolicyServiceLifecycle
{
    /**
     * Delete a policy outright. Two things are never deletable:
     *
     *   - System policies (is_system = 1). These ship with the product; an admin
     *     who does not want one retires it, but it stays in the table.
     *   - Anything a user has acknowledged. The acknowledgment is a digital
     *     signature attesting somebody read the thing, and an auditor will ask
     *     for it long after the policy itself stops mattering. Retire instead.
     *
     * What is left is a user-created policy nobody is tied to -- a typo, a
     * duplicate, an experiment -- and removing it loses nothing. The child rows
     * (versions, acknowledgments, review schedule) are ON DELETE CASCADE, so the
     * single delete takes them with it and leaves nothing dangling.
     *
     * Returns '' on success, or a reason code the caller maps to a message:
     * 'not_found', 'system', 'acknowledged'.
     */
    public function deletePolicy(int $id): string {
        $policy = $this->db->fetchOne(
            'SELECT id, is_system FROM grc_policies WHERE id = :id',
            [':id' => $id]
        );
        if (!$policy) return 'not_found';
        if ((int)$policy['is_system'] === 1) return 'system';

        $acks = (int)($this->db->fetchOne(
            'SELECT COUNT(*) as c FROM grc_policy_acknowledgments WHERE policy_id = :id',
            [':id' => $id]
        )['c'] ?? 0);
        if ($acks > 0) return 'acknowledged';

        $this->db->delete('grc_policies', 'id = :id', [':id' => $id]);
        return '';
    }

    /**
     * The ACL groups a policy is addressed to, with their display names.
     * An empty array means the policy is addressed to every active user.
     */
    public function getAckGroups(int $policyId): array {
        return $this->db->fetchAll(
            'SELECT g.id, g.group_name, g.display_name
             FROM grc_policy_ack_groups pag
             JOIN acl_groups g ON g.id = pag.group_id
             WHERE pag.policy_id = :pid
             ORDER BY g.display_name',
            [':pid' => $policyId]
        );
    }

    /**
     * Replace a policy's acknowledgment audience with the given group ids.
     * Passing an empty array addresses the policy to every active user.
     *
     * Existing acknowledgments are deliberately left alone. If someone
     * acknowledged a policy and is then no longer in its audience, their
     * signature stays on file -- it was true when they gave it, and deleting
     * signed attestations because an audience changed would be exactly the kind
     * of quiet evidence loss the rest of this module works to prevent.
     */
    public function setAckGroups(int $policyId, array $groupIds): string {
        $policy = $this->db->fetchOne('SELECT id FROM grc_policies WHERE id = :id', [':id' => $policyId]);
        if (!$policy) return 'not_found';

        // Only real, active groups -- a stale id would silently shrink the audience.
        $valid = [];
        foreach (array_unique(array_map('intval', $groupIds)) as $gid) {
            if ($gid <= 0) continue;
            $row = $this->db->fetchOne('SELECT id FROM acl_groups WHERE id = :id AND is_active = 1', [':id' => $gid]);
            if ($row) $valid[] = (int)$row['id'];
        }

        $this->db->beginTransaction();
        try {
            $this->db->delete('grc_policy_ack_groups', 'policy_id = :pid', [':pid' => $policyId]);
            foreach ($valid as $gid) {
                $this->db->insert('grc_policy_ack_groups', [
                    'policy_id' => $policyId,
                    'group_id'  => $gid,
                ]);
            }
            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }

        return '';
    }

    /**
     * Active groups that can be picked as an acknowledgment audience.
     */
    public function getSelectableGroups(): array {
        return $this->db->fetchAll(
            'SELECT g.id, g.group_name, g.display_name,
                    (SELECT COUNT(*) FROM user_acl_groups ug
                      JOIN users u ON u.id = ug.user_id
                      WHERE ug.group_id = g.id AND u.is_active = 1) as member_count
             FROM acl_groups g
             WHERE g.is_active = 1
             ORDER BY g.display_name'
        );
    }

    /**
     * How many active users are actually required to acknowledge this policy.
     */
    public function getAudienceSize(int $policyId): int {
        $audience = $this->audiencePredicate('u');
        return (int)($this->db->fetchOne(
            "SELECT COUNT(*) as c FROM users u CROSS JOIN grc_policies p
             WHERE p.id = :pid AND {$audience}",
            [':pid' => $policyId]
        )['c'] ?? 0);
    }

    /**
     * Whether a user is in a policy's acknowledgment audience.
     */
    public function isInAudience(int $policyId, int $userId): bool {
        $audience = $this->audiencePredicate('u');
        return (bool)$this->db->fetchOne(
            "SELECT 1 as ok FROM users u CROSS JOIN grc_policies p
             WHERE p.id = :pid AND u.id = :uid AND {$audience}",
            [':pid' => $policyId, ':uid' => $userId]
        );
    }

    /**
     * Retire a policy: it stops being live, but every record it produced stays.
     * This is the end-of-life route for a policy people have acknowledged --
     * the attestations remain queryable, the policy drops off the default list
     * (getPolicies filters on is_active), stops appearing in anyone's pending
     * acknowledgments, and stops generating review reminders.
     *
     * Retiring a system policy is allowed and expected. is_system means "cannot
     * be destroyed", not "must stay in force".
     *
     * Returns '' on success, or 'not_found' / 'already_retired'.
     */
    public function retirePolicy(int $id): string {
        $policy = $this->db->fetchOne('SELECT id, status FROM grc_policies WHERE id = :id', [':id' => $id]);
        if (!$policy) return 'not_found';
        if ($policy['status'] === 'retired') return 'already_retired';

        $this->db->update('grc_policies', [
            'status'    => 'retired',
            'is_active' => 0,
        ], 'id = :id', [':id' => $id]);

        return '';
    }

    /**
     * Put a retired policy back into circulation. Retirement is reversible on
     * purpose -- an irreversible one would push people toward force delete,
     * which is the thing we least want them reaching for.
     *
     * The pre-retirement status is not recorded anywhere, so it is derived: a
     * policy with a published version goes back to published, anything else to
     * draft.
     *
     * Returns '' on success, or 'not_found' / 'not_retired'.
     */
    public function reinstatePolicy(int $id): string {
        $policy = $this->db->fetchOne('SELECT id, status FROM grc_policies WHERE id = :id', [':id' => $id]);
        if (!$policy) return 'not_found';
        if ($policy['status'] !== 'retired') return 'not_retired';

        $published = $this->db->fetchOne(
            'SELECT id FROM grc_policy_versions WHERE policy_id = :pid AND status = "published" LIMIT 1',
            [':pid' => $id]
        );

        $this->db->update('grc_policies', [
            'status'    => $published ? 'published' : 'draft',
            'is_active' => 1,
        ], 'id = :id', [':id' => $id]);

        return '';
    }

    /**
     * Destroy a policy that users have acknowledged, along with those
     * acknowledgments. Administrators only, and deliberately not the easy path:
     * an acknowledgment is signed evidence that a named person read a named
     * version on a date, which is usually the most valuable thing attached to a
     * policy. retirePolicy() is the answer almost every time.
     *
     * is_system is still absolute here. Force delete overrides the
     * acknowledgment guard, never the "ships with the product" guard.
     *
     * Before deleting, the policy and every acknowledgment it carries are
     * written to audit_log, so the fact that signed attestations existed -- and
     * who destroyed them -- outlives the rows themselves.
     *
     * Returns '' on success, or 'not_found' / 'system'.
     */
    public function forceDeletePolicy(int $id, int $userId, string $ipAddress, string $userAgent): string {
        $policy = $this->db->fetchOne('SELECT * FROM grc_policies WHERE id = :id', [':id' => $id]);
        if (!$policy) return 'not_found';
        if ((int)$policy['is_system'] === 1) return 'system';

        $acks = $this->db->fetchAll(
            'SELECT pa.user_id, u.full_name, u.email, pa.policy_version_id,
                    pa.acknowledged_at, pa.signature_hash
             FROM grc_policy_acknowledgments pa
             LEFT JOIN users u ON u.id = pa.user_id
             WHERE pa.policy_id = :pid
             ORDER BY pa.acknowledged_at',
            [':pid' => $id]
        );

        try {
            $this->db->insert('audit_log', [
                'user_id'    => $userId,
                'action'     => 'policy_force_delete',
                'table_name' => 'grc_policies',
                'record_id'  => $id,
                'old_values' => json_encode([
                    'policy'                => $policy,
                    'acknowledgments'       => $acks,
                    'acknowledgment_count'  => count($acks),
                ]),
                'new_values' => null,
                'ip_address' => $ipAddress,
                'user_agent' => substr($userAgent, 0, 500),
            ]);
        } catch (\Exception $e) {
            // An unwritable audit trail is a reason not to destroy the evidence.
            error_log('policy force delete aborted, audit write failed: ' . $e->getMessage());
            return 'audit_failed';
        }

        $this->db->delete('grc_policies', 'id = :id', [':id' => $id]);
        return '';
    }

    /**
     * How many acknowledgments a policy carries -- i.e. how many signed
     * attestations a force delete would destroy.
     */
    public function countAcknowledgments(int $id): int {
        return (int)($this->db->fetchOne(
            'SELECT COUNT(*) as c FROM grc_policy_acknowledgments WHERE policy_id = :id',
            [':id' => $id]
        )['c'] ?? 0);
    }

    /**
     * Whether the delete control should be offered for a policy row. Accepts
     * either shape the pages carry: a detail row (with an 'acknowledgments'
     * array) or a list row (with an 'ack_count'). This decides what is drawn --
     * deletePolicy() re-checks both conditions against the database before
     * anything is removed.
     */
    public function canDeletePolicy(array $policy): bool {
        if (!empty($policy['is_system'])) return false;
        if (isset($policy['acknowledgments'])) return empty($policy['acknowledgments']);
        return (int)($policy['ack_count'] ?? 0) === 0;
    }

    private function generateNextRef(): string {
        $last = $this->db->fetchOne(
            "SELECT policy_ref FROM grc_policies WHERE policy_ref LIKE 'POL-%' ORDER BY id DESC LIMIT 1"
        );
        if ($last) {
            $num = (int)substr($last['policy_ref'], 4);
            return 'POL-' . str_pad($num + 1, 3, '0', STR_PAD_LEFT);
        }
        return 'POL-001';
    }
}
