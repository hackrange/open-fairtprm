<?php
// PolicyService: Versions: create, approve and publish, acknowledgments and what is pending. A trait of PolicyService:
// methods only; its constants and properties stay on the class.

trait PolicyServiceVersions
{
    public function createVersion(int $policyId, string $content, string $changeSummary, int $userId): int {
        $policy = $this->getPolicy($policyId);
        if (!$policy) throw new \RuntimeException('Policy not found');

        $nextVersion = ((int)$policy['current_version']) + 1;

        $this->db->insert('grc_policy_versions', [
            'policy_id' => $policyId,
            'version_number' => $nextVersion,
            'content_markdown' => $content,
            'change_summary' => $changeSummary,
            'status' => 'draft',
            'created_by' => $userId,
        ]);
        $versionId = (int)$this->db->lastInsertId();   // read before the update below resets it

        $this->db->update('grc_policies',
            ['current_version' => $nextVersion],
            'id = :id', [':id' => $policyId]
        );

        return $versionId;
    }

    public function approveVersion(int $versionId, int $approverId): void {
        $this->db->update('grc_policy_versions', [
            'status' => 'approved',
            'approved_by' => $approverId,
            'approved_at' => date('Y-m-d H:i:s'),
        ], 'id = :id', [':id' => $versionId]);

        $version = $this->db->fetchOne('SELECT policy_id FROM grc_policy_versions WHERE id = :id', [':id' => $versionId]);
        if ($version) {
            $this->db->update('grc_policies', [
                'status' => 'approved',
                'approver_user_id' => $approverId,
                'approved_at' => date('Y-m-d H:i:s'),
            ], 'id = :id', [':id' => $version['policy_id']]);
        }
    }

    public function publishVersion(int $versionId): void {
        $version = $this->db->fetchOne('SELECT * FROM grc_policy_versions WHERE id = :id', [':id' => $versionId]);
        if (!$version) throw new \RuntimeException('Version not found');

        // Supersede previous published versions
        $this->db->query(
            'UPDATE grc_policy_versions SET status = "superseded"
             WHERE policy_id = :pid AND status = "published" AND id != :vid',
            [':pid' => $version['policy_id'], ':vid' => $versionId]
        );

        $now = date('Y-m-d H:i:s');
        $this->db->update('grc_policy_versions', [
            'status' => 'published',
            'published_at' => $now,
        ], 'id = :id', [':id' => $versionId]);

        $reviewMonths = $this->db->fetchOne(
            'SELECT review_frequency_months FROM grc_policies WHERE id = :id',
            [':id' => $version['policy_id']]
        )['review_frequency_months'] ?? 12;

        $this->db->update('grc_policies', [
            'status' => 'published',
            'published_at' => $now,
            'last_reviewed_at' => $now,
            'next_review_date' => date('Y-m-d', strtotime("+{$reviewMonths} months")),
        ], 'id = :id', [':id' => $version['policy_id']]);
    }

    public function acknowledgePolicy(int $policyId, int $userId, string $ipAddress, string $userAgent): bool {
        // Someone outside the audience was never asked, so their signature would
        // be noise in the compliance record.
        if (!$this->isInAudience($policyId, $userId)) return false;

        $publishedVersion = $this->db->fetchOne(
            'SELECT id FROM grc_policy_versions
             WHERE policy_id = :pid AND status = "published"
             ORDER BY version_number DESC LIMIT 1',
            [':pid' => $policyId]
        );
        if (!$publishedVersion) return false;

        $existing = $this->db->fetchOne(
            'SELECT id FROM grc_policy_acknowledgments
             WHERE user_id = :uid AND policy_id = :pid AND policy_version_id = :vid',
            [':uid' => $userId, ':pid' => $policyId, ':vid' => $publishedVersion['id']]
        );
        if ($existing) return true;

        $signatureData = $userId . ':' . $policyId . ':' . $publishedVersion['id'] . ':' . date('c');
        $signatureHash = hash('sha512', $signatureData);

        $this->db->insert('grc_policy_acknowledgments', [
            'policy_id' => $policyId,
            'policy_version_id' => $publishedVersion['id'],
            'user_id' => $userId,
            'ip_address' => $ipAddress,
            'user_agent' => substr($userAgent, 0, 500),
            'signature_hash' => $signatureHash,
        ]);

        return true;
    }

    public function getPendingAcknowledgments(int $userId): array {
        // Only chase this user for policies actually addressed to them.
        $audience = $this->audiencePredicate('u');
        return $this->db->fetchAll(
            "SELECT p.id, p.policy_ref, p.title, p.category,
                    pv.version_number, pv.published_at,
                    p.acknowledgment_deadline_days,
                    DATE_ADD(pv.published_at, INTERVAL p.acknowledgment_deadline_days DAY) as deadline
             FROM grc_policies p
             JOIN grc_policy_versions pv ON pv.policy_id = p.id AND pv.status = \"published\"
             JOIN users u ON u.id = :uid0
             WHERE p.is_active = 1
               AND p.requires_acknowledgment = 1
               AND p.status = \"published\"
               AND {$audience}
               AND NOT EXISTS (
                   SELECT 1 FROM grc_policy_acknowledgments pa
                   WHERE pa.policy_id = p.id AND pa.policy_version_id = pv.id AND pa.user_id = :uid
               )
             ORDER BY pv.published_at DESC",
            [':uid0' => $userId, ':uid' => $userId]
        );
    }
}
