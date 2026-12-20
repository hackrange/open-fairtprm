<?php
// BreachAlertService: Breach alerts: list, read, counts, create, validation, rejections, status, delete, digests. A
// trait of BreachAlertService: methods only; its constants and properties stay on the class.

trait BreachAlertServiceAlerts
{
    public function getAlerts(?string $status = null, int $limit = 200, int $offset = 0, bool $vendorsOnly = false): array {
        $sql = 'SELECT a.*, '
             . 'u_ack.full_name AS acknowledged_by_name, '
             . 'u_inv.full_name AS investigating_by_name, '
             . 'u_res.full_name AS resolved_by_name '
             . 'FROM cyber_breach_alerts a '
             . 'LEFT JOIN users u_ack ON a.acknowledged_by = u_ack.id '
             . 'LEFT JOIN users u_inv ON a.investigating_by = u_inv.id '
             . 'LEFT JOIN users u_res ON a.resolved_by = u_res.id '
             . 'WHERE 1=1';
        $params = [];
        if ($status) {
            $sql .= ' AND a.status = :status';
            $params[':status'] = $status;
        }
        if ($vendorsOnly) {
            $sql .= ' AND a.vendor_count > 0';
        }
        $sql .= ' ORDER BY a.created_at DESC LIMIT :limit OFFSET :offset';
        $params[':limit'] = $limit;
        $params[':offset'] = $offset;
        return $this->db->fetchAll($sql, $params);
    }

    public function getAlert(int $id): ?array {
        return $this->db->fetchOne('SELECT * FROM cyber_breach_alerts WHERE id = :id', [':id' => $id]) ?: null;
    }

    public function countByStatus(): array {
        $rows = $this->db->fetchAll("SELECT status, COUNT(*) as cnt FROM cyber_breach_alerts GROUP BY status");
        $counts = ['new' => 0, 'acknowledged' => 0, 'investigating' => 0, 'resolved' => 0, 'false_positive' => 0, 'total' => 0];
        foreach ($rows as $r) {
            $counts[$r['status']] = (int)$r['cnt'];
            $counts['total'] += (int)$r['cnt'];
        }
        return $counts;
    }

    public function countNew(): int {
        $row = $this->db->fetchOne("SELECT COUNT(*) as cnt FROM cyber_breach_alerts WHERE status = 'new'");
        return (int)($row['cnt'] ?? 0);
    }

    /**
     * Create an alert with deduplication via SHA-256 hash.
     *
     * AI-researched alerts are put through BreachEvidenceValidator first. An
     * alert whose cited evidence does not actually support it is NOT written;
     * the attempt is logged to cyber_breach_alert_rejections so the decision is
     * auditable and nothing disappears silently. Alerts that pass structurally
     * but cannot be corroborated are written as 'unverified' and withheld from
     * the email digest.
     *
     * Pass $data['skip_verification'] = true for alerts that come from a
     * first-party integration rather than AI research (the Grip Shadow SaaS
     * breach feed) - those carry their own provenance and have no AI
     * mis-attribution risk.
     *
     * Returns ['success' => true, 'id' => int], ['success' => false, 'duplicate' => true],
     * or ['success' => false, 'rejected' => true, 'reason' => string].
     */
    public function createAlert(array $data): array {
        // Dedup on entity + alert_type so the same vendor/breach isn't reported twice
        $hash = hash('sha256', mb_strtolower(trim($data['affected_entity'])) . '|' . mb_strtolower(trim($data['alert_type'] ?? 'other')));

        // Dedup check - also check for unresolved alerts on the same entity
        $existing = $this->db->fetchOne(
            "SELECT id FROM cyber_breach_alerts WHERE (alert_hash = :h OR (LOWER(affected_entity) = LOWER(:entity) AND status NOT IN ('resolved','false_positive')))",
            [':h' => $hash, ':entity' => trim($data['affected_entity'])]
        );
        if ($existing) {
            return ['success' => false, 'duplicate' => true, 'existing_id' => (int)$existing['id']];
        }

        // ---------------------------------------------------------------
        // Evidence verification (AI-researched alerts only)
        // ---------------------------------------------------------------
        $verification = null;
        if (empty($data['skip_verification'])) {
            $validator = $this->getValidator();
            if ($validator && $validator->isEnabled()) {
                try {
                    $verification = $validator->validate($data);
                } catch (Throwable $e) {
                    error_log('BreachAlertService: evidence validation errored, admitting alert unverified - ' . $e->getMessage());
                    $verification = [
                        'verdict'    => BreachEvidenceValidator::VERDICT_UNVERIFIED,
                        'confidence' => 0,
                        'notes'      => 'Verification failed to run: ' . $e->getMessage(),
                    ];
                }

                if ($verification['verdict'] === BreachEvidenceValidator::VERDICT_REJECTED) {
                    $this->logRejection($data, $verification);
                    error_log('BreachAlertService: rejected low-evidence alert "' . ($data['title'] ?? '') . '" - ' . $verification['notes']);
                    return [
                        'success'  => false,
                        'rejected' => true,
                        'reason'   => $verification['notes'],
                    ];
                }
            }
        }

        $this->db->insert('cyber_breach_alerts', [
            'alert_hash'           => $hash,
            'alert_type'           => $data['alert_type'] ?? 'other',
            'severity'             => $data['severity'] ?? 'medium',
            'title'                => trim($data['title']),
            'summary'              => trim($data['summary'] ?? ''),
            'affected_entity'      => trim($data['affected_entity']),
            'affected_entity_type' => $data['affected_entity_type'] ?? 'vendor',
            'affected_vendor_ids'  => $data['affected_vendor_ids'] ?? null,
            'affected_technology'  => $data['affected_technology'] ?? null,
            'vendor_count'         => (int)($data['vendor_count'] ?? 0),
            'source_urls'          => is_array($data['source_urls'] ?? null) ? json_encode($data['source_urls']) : ($data['source_urls'] ?? '[]'),
            'ai_analysis'          => $data['ai_analysis'] ?? null,
            'status'               => 'new',
            'verification_status'  => $verification['verdict']     ?? 'skipped',
            'verification_score'   => $verification['confidence']  ?? null,
            'verification_notes'   => $verification['notes']       ?? null,
            'verified_at'          => date('Y-m-d H:i:s'),
        ]);

        return [
            'success'      => true,
            'id'           => (int)$this->db->lastInsertId(),
            'verification' => $verification['verdict'] ?? 'skipped',
        ];
    }

    /** Lazily build the evidence validator; null when the class is unavailable. */
    private function getValidator(): ?BreachEvidenceValidator {
        if ($this->validator === null) {
            $file = __DIR__ . '/../BreachEvidenceValidator.php';
            if (!class_exists('BreachEvidenceValidator') && is_file($file)) {
                require_once $file;
            }
            if (!class_exists('BreachEvidenceValidator')) return null;
            $this->validator = new BreachEvidenceValidator($this->db);
        }
        return $this->validator;
    }

    /**
     * Record an alert that was refused for lack of evidence. Keeping these
     * visible is the difference between "the scanner is quiet" and "the scanner
     * is silently dropping things" - an admin can review the table and loosen
     * breach_verify_* if the filter is too tight.
     */
    private function logRejection(array $data, array $verification): void {
        try {
            $sources = $data['source_urls'] ?? [];
            $this->db->insert('cyber_breach_alert_rejections', [
                'title'           => mb_substr(trim((string)($data['title'] ?? '')), 0, 500),
                'affected_entity' => mb_substr(trim((string)($data['affected_entity'] ?? '')), 0, 500),
                'alert_type'      => $data['alert_type'] ?? 'other',
                'severity'        => $data['severity'] ?? 'medium',
                'source_urls'     => is_array($sources) ? json_encode($sources) : (string)$sources,
                'summary'         => (string)($data['summary'] ?? ''),
                'reason'          => $verification['notes'] ?? '',
            ]);
        } catch (Throwable $e) {
            // The rejections table is an audit aid; never let it break a scan.
            error_log('BreachAlertService: could not log rejection - ' . $e->getMessage());
        }
    }

    /**
     * Entity/headline pairs a reviewer has already dismissed, for injection
     * into the research prompt.
     */
    public function getDismissedNarratives(int $limit = 40): array {
        $validator = $this->getValidator();
        return $validator ? $validator->getDismissedNarratives($limit) : [];
    }

    public function updateStatus(int $id, string $status, ?int $userId = null, ?string $notes = null): array {
        $alert = $this->getAlert($id);
        if (!$alert) return ['success' => false, 'error' => 'Alert not found.'];

        $update = ['status' => $status];

        if ($status === 'new') {
            // Reverting to New (e.g. Un-Acknowledge) clears every prior workflow
            // stamp so the alert genuinely shows as not acknowledged / investigated
            // / resolved — no lingering "Resolved By" on an unset alert.
            $update['acknowledged_by']  = null;
            $update['acknowledged_at']  = null;
            $update['investigating_by'] = null;
            $update['investigating_at'] = null;
            $update['resolved_by']      = null;
            $update['resolved_at']      = null;
            $update['resolution_notes'] = null;
        } elseif ($status === 'acknowledged') {
            $update['acknowledged_by'] = $userId;
            $update['acknowledged_at'] = date('Y-m-d H:i:s');
        } elseif ($status === 'investigating') {
            $update['investigating_by'] = $userId;
            $update['investigating_at'] = date('Y-m-d H:i:s');
        } elseif ($status === 'resolved' || $status === 'false_positive') {
            $update['resolved_by'] = $userId;
            $update['resolved_at'] = date('Y-m-d H:i:s');
            if ($notes) $update['resolution_notes'] = $notes;
        }

        $this->db->update('cyber_breach_alerts', $update, 'id = :id', [':id' => $id]);
        return ['success' => true];
    }

    public function deleteAlert(int $id): array {
        $alert = $this->getAlert($id);
        if (!$alert) return ['success' => false, 'error' => 'Alert not found.'];
        $this->db->query('DELETE FROM cyber_breach_alerts WHERE id = :id', [':id' => $id]);
        return ['success' => true];
    }

    public function markEmailSent(int $id): void {
        $this->db->update('cyber_breach_alerts', ['email_sent_at' => date('Y-m-d H:i:s')], 'id = :id', [':id' => $id]);
    }

    /**
     * New, not-yet-emailed alerts that qualify for the breach digest: alerts
     * affecting a monitored vendor (vendor_count > 0) plus Grip-sourced Shadow
     * SaaS breaches (no onboarded vendor, but still worth notifying). Driven by
     * email_sent_at and source-agnostic, so alerts created outside the
     * breach-monitor run — e.g. the Grip Shadow SaaS breach feed in
     * GripService::syncAll() — are included the next time the digest cron fires.
     * Resolved / false-positive alerts are never (re)emailed.
     *
     * Alerts whose cited evidence could not be corroborated are withheld:
     * verification_status must be 'verified' or 'skipped' (the latter covers
     * first-party integrations such as the Grip feed, and pre-upgrade rows
     * where the column is NULL). 'unverified' alerts still appear in the UI —
     * they are simply not worth a 3am email.
     */
    public function getPendingDigestAlerts(int $limit = 200): array {
        return $this->db->fetchAll(
            "SELECT * FROM cyber_breach_alerts
             WHERE email_sent_at IS NULL
               AND status NOT IN ('resolved','false_positive')
               AND (vendor_count > 0 OR affected_entity_type = 'shadow_saas')
               AND (verification_status IS NULL OR verification_status IN ('verified','skipped'))
             ORDER BY created_at DESC
             LIMIT :limit",
            [':limit' => (int)$limit]
        );
    }

    /**
     * Of a set of alert ids, the ones that are cleared to be emailed. Used by
     * the on-demand scan path, which digests the ids it just created rather
     * than re-querying for everything pending.
     */
    public function filterEmailableAlertIds(array $alertIds): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $alertIds))));
        if (empty($ids)) return [];

        $placeholders = [];
        $params = [];
        foreach ($ids as $i => $id) {
            $placeholders[] = ':id' . $i;
            $params[':id' . $i] = $id;
        }

        $rows = $this->db->fetchAll(
            "SELECT id FROM cyber_breach_alerts
              WHERE id IN (" . implode(',', $placeholders) . ")
                AND (verification_status IS NULL OR verification_status IN ('verified','skipped'))",
            $params
        );
        return array_map(function ($r) { return (int)$r['id']; }, $rows);
    }
}
