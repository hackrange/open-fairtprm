<?php
// GripService: Queued sanction writes (bulk Shadow SaaS actions) and draining the queue. A trait of GripService:
// methods only; its constants and properties stay on the class.

trait GripServiceSanctions
{
    /**
     * Queue a Grip sanction write for a Shadow SaaS row. Rows that are not from
     * Grip, or that Grip already shows in that state, are not queued. Returns
     * true when queued.
     */
    public function queueSanction(array $entry, string $state, int $userId): bool
    {
        if (!isset(self::QUEUEABLE_STATES[$state])) return false;
        if (($entry['source'] ?? '') !== 'grip' || !self::isGripUuid((string)($entry['grip_id'] ?? ''))) return false;
        if (($entry['grip_sanction_tag'] ?? '') === self::QUEUEABLE_STATES[$state]) return false;
        $this->db->update('shadow_saas', [
            'grip_pending_state' => $state,
            'grip_pending_by'    => $userId ?: null,
            'grip_pending_at'    => date('Y-m-d H:i:s'),
            'grip_pending_error' => null,
        ], 'id = :id', [':id' => (int)$entry['id']]);
        return true;
    }

    /**
     * Write queued sanction states to Grip, oldest first, until $cap rows or
     * $seconds have been spent. A failure stays queued (error recorded) and is
     * retried on the next drain. Each write is audited like an inline one.
     * @return array{sent:int, failed:int, remaining:int}
     */
    public function drainPendingSanctions(int $cap = 200, int $seconds = 240): array
    {
        $out = ['sent' => 0, 'failed' => 0, 'remaining' => 0];
        if (!$this->isEnabled()) return $out;
        $deadline = microtime(true) + max(1, $seconds);
        $rows = $this->db->fetchAll(
            "SELECT s.id, s.grip_id, s.grip_pending_state, s.grip_pending_by, u.full_name, u.username
               FROM shadow_saas s LEFT JOIN users u ON u.id = s.grip_pending_by
              WHERE s.grip_pending_state IS NOT NULL AND s.source = 'grip' AND s.grip_id IS NOT NULL
              ORDER BY s.grip_pending_at, s.id LIMIT " . max(1, min(1000, $cap))
        );
        $labels = ['Tolerated' => 'Dismissed', 'UnderReview' => 'Restored for review', 'NotSanctioned' => 'Denied'];
        foreach ($rows as $r) {
            if (microtime(true) > $deadline) break;
            $state = (string)$r['grip_pending_state'];
            if (!isset(self::QUEUEABLE_STATES[$state])) {
                $this->db->update('shadow_saas', ['grip_pending_state' => null], 'id = :id', [':id' => (int)$r['id']]);
                continue;
            }
            $who = trim((string)($r['full_name'] ?? '')) ?: (string)($r['username'] ?? ('user #' . (int)$r['grip_pending_by']));
            $res = $this->setSanctionState((string)$r['grip_id'], $state, ($labels[$state] ?? $state) . ' in FairTPRM Shadow SaaS by ' . $who);
            try {
                Auth::getInstance()->audit($r['grip_pending_by'] ? (int)$r['grip_pending_by'] : null, 'shadow_saas_grip_sanction', 'shadow_saas', (int)$r['id'], [
                    'new' => ['grip_id' => (string)$r['grip_id'], 'state' => $state, 'success' => $res['success'], 'error' => $res['error'], 'queued' => true],
                ]);
            } catch (Throwable $e) {}
            if ($res['success']) {
                $this->db->update('shadow_saas', ['grip_pending_state' => null, 'grip_pending_error' => null], 'id = :id', [':id' => (int)$r['id']]);
                $out['sent']++;
                try { $this->applyWriteback((string)$r['grip_id']); } catch (Throwable $e) {}
            } else {
                $this->db->update('shadow_saas', ['grip_pending_error' => $this->clip((string)$res['error'], 500)], 'id = :id', [':id' => (int)$r['id']]);
                $out['failed']++;
            }
        }
        $out['remaining'] = (int)($this->db->fetchOne("SELECT COUNT(*) AS c FROM shadow_saas WHERE grip_pending_state IS NOT NULL AND source = 'grip'")['c'] ?? 0);
        return $out;
    }
}
