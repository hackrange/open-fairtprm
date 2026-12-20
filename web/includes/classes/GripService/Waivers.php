<?php
// GripService: Waivers on posture findings, threats and controls: active list, validation, add and revoke. A trait of
// GripService: methods only; its constants and properties stay on the class.

trait GripServiceWaivers
{
    /**
     * Active waivers, keyed by subject_id then entity_key ('' for threats), with
     * the waiving user's name and the decrypted entity label.
     */
    public function activeWaivers(string $kind, ?string $subjectId = null): array
    {
        if (!in_array($kind, self::WAIVER_KINDS, true)) return [];
        $sql = "SELECT w.*, u.full_name AS waived_by_name FROM shadow_saas_grip_waivers w
                  LEFT JOIN users u ON u.id = w.waived_by
                 WHERE w.kind = :k AND " . self::WAIVER_ACTIVE_SQL;
        $params = [':k' => $kind];
        if ($subjectId !== null) { $sql .= ' AND w.subject_id = :s'; $params[':s'] = $subjectId; }
        $out = [];
        try {
            foreach ($this->db->fetchAll($sql . ' ORDER BY w.id', $params) as $r) {
                if (!empty($r['entity_label'])) {
                    try { $r['entity_label'] = $this->enc()->decrypt((string)$r['entity_label']); } catch (Throwable $e) {}
                }
                $out[(string)$r['subject_id']][(string)$r['entity_key']] = $r;
            }
        } catch (Throwable $e) {
            error_log('Grip waivers load failed: ' . $e->getMessage());
        }
        return $out;
    }

    /**
     * Validate a waiver's justification and optional expiry (Y-m-d, today to
     * three years out). Returns [justification, expires|null] or an error key.
     */
    public static function validateWaiverInput(string $justification, string $expires): array
    {
        $j = trim(preg_replace('/\s+/u', ' ', $justification));
        $len = mb_strlen($j);
        if ($len < self::WAIVER_JUSTIFICATION_MIN) return ['error' => 'justification_short'];
        if ($len > self::WAIVER_JUSTIFICATION_MAX) return ['error' => 'justification_long'];
        $exp = trim($expires);
        if ($exp !== '') {
            $d = DateTime::createFromFormat('!Y-m-d', $exp);
            if (!$d || $d->format('Y-m-d') !== $exp) return ['error' => 'expiry_invalid'];
            if ($exp < date('Y-m-d') || $exp > date('Y-m-d', strtotime('+3 years'))) return ['error' => 'expiry_range'];
        }
        return ['justification' => $j, 'expires' => $exp !== '' ? $exp : null];
    }

    /**
     * Record waivers. $entities is a list of ['key' => entity_key, 'label' =>
     * display name]; for a threat pass one entity with key ''. An entity that
     * already has an active waiver is left as is. Returns the number added.
     */
    public function addWaivers(string $kind, string $subjectId, array $entities, string $justification, ?string $expires, int $userId): int
    {
        if (!in_array($kind, self::WAIVER_KINDS, true)) return 0;
        $active = $this->activeWaivers($kind, $subjectId)[$subjectId] ?? [];
        $n = 0;
        foreach ($entities as $en) {
            $key = (string)($en['key'] ?? '');
            if (($kind === 'posture' || $kind === 'control') && !preg_match('/^[0-9a-f]{64}$/', $key)) continue;
            if ($kind === 'threat') $key = '';
            if (isset($active[$key])) continue;
            $label = trim((string)($en['label'] ?? ''));
            $this->db->insert('shadow_saas_grip_waivers', [
                'kind'          => $kind,
                'subject_id'    => $this->clip($subjectId, 64),
                'entity_key'    => $key,
                'entity_label'  => $label !== '' ? $this->enc()->encrypt($this->clip($label, 500)) : null,
                'justification' => $justification,
                'expires_at'    => $expires,
                'waived_by'     => $userId ?: null,
            ]);
            $active[$key] = true;
            $n++;
        }
        return $n;
    }

    /**
     * Revoke one active waiver of $kind. Returns the revoked row (kind,
     * subject_id) or null. The kind is matched BEFORE revoking, so one page's
     * revoke form can never revoke another kind of waiver.
     */
    public function revokeWaiver(int $id, int $userId, string $reason, ?string $kind = null): ?array
    {
        $sql = "SELECT * FROM shadow_saas_grip_waivers w WHERE w.id = :id AND " . self::WAIVER_ACTIVE_SQL;
        $params = [':id' => $id];
        if ($kind !== null) { $sql .= ' AND w.kind = :k'; $params[':k'] = $kind; }
        $row = $this->db->fetchOne($sql, $params);
        if (!$row) return null;
        $this->db->update('shadow_saas_grip_waivers', [
            'revoked_by'    => $userId ?: null,
            'revoked_at'    => date('Y-m-d H:i:s'),
            'revoke_reason' => trim($reason) !== '' ? $this->clip(trim($reason), 2000) : null,
        ], 'id = :id', [':id' => $id]);
        return $row;
    }
}
