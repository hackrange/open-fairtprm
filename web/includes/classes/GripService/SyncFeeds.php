<?php
// GripService: Alerts, posture checks, ITDR threats and AI agents pulled in during a sync. A trait of GripService:
// methods only; its constants and properties stay on the class.

trait GripServiceSyncFeeds
{
    /**
     * Alerts from Grip's v2 list (PolicyAlertPayload): every v1 field plus
     * alertName, policyReadableId, mitigationDescription, flat relatedEntity*
     * fields, relatedIdentityMail and lastUsed. Same alert ids as v1. Falls back
     * to the v1 list if a tenant does not serve v2.
     */
    private function fetchAlerts(): array
    {
        try {
            return $this->fetchAll('/public/v2/alerts', 'Grip v2 alerts fetch');
        } catch (Throwable $e) {
            error_log('Grip v2 alerts unavailable, falling back to v1: ' . $e->getMessage());
            return $this->fetchAll('/public/alerts', 'Grip alerts fetch');
        }
    }

    /** True when an alert's related entity is a SaaS application (v1 or v2 shape). */
    private static function alertIsOnApp(array $a): bool
    {
        $rel = is_array($a['relatedEntity'] ?? null) ? $a['relatedEntity'] : [];
        return ($rel['entityType'] ?? '') === 'saas_application'
            || ($a['relatedEntityType'] ?? '') === 'Application';
    }

    private function upsertAlerts(array $alerts): int
    {
        $count = 0;
        foreach ($alerts as $a) {
            $rel = is_array($a['relatedEntity'] ?? null) ? $a['relatedEntity'] : [];
            // v2 also carries the entity flat; prefer the nested object, fill gaps.
            $rel += array_filter([
                'id'         => $a['relatedEntityId'] ?? null,
                'name'       => $a['relatedEntityName'] ?? null,
                'entityType' => $a['relatedEntityType'] ?? null,
            ], fn($v) => $v !== null && $v !== '');
            $row = [
                'alert_id'             => (string)($a['alertId'] ?? ''),
                'alert_type'           => $a['alertType'] ?? null,
                'alert_severity'       => $a['alertSeverity'] ?? null,
                'category'             => $a['category'] ?? null,
                'status'               => $a['status'] ?? null,
                'description'          => $a['description'] ?? null,
                'mitigation_steps'     => json_encode($a['mitigationSteps'] ?? null),
                'potential_impacts'    => json_encode($a['potentialImpacts'] ?? []),
                'unique_fields_data'   => json_encode($a['uniqueFieldsData'] ?? null),
                'related_entity_id'    => $rel['id'] ?? null,
                'related_entity_name'  => $rel['name'] ?? null,
                'related_entity_type'  => $rel['entityType'] ?? null,
                'alert_url'            => $a['alertUrl'] ?? null,
                'alert_name'           => isset($a['alertName']) && is_string($a['alertName']) ? $this->clip(trim($a['alertName']), 500) : null,
                'policy_readable_id'   => isset($a['policyReadableId']) && is_numeric($a['policyReadableId']) ? (int)$a['policyReadableId'] : null,
                'mitigation_description' => isset($a['mitigationDescription']) && is_string($a['mitigationDescription']) ? $a['mitigationDescription'] : null,
                'related_identity_mail' => isset($a['relatedIdentityMail']) && is_string($a['relatedIdentityMail']) && $a['relatedIdentityMail'] !== '' ? $a['relatedIdentityMail'] : null,
                'last_used'            => $this->parseDate($a['lastUsed'] ?? null),
                'created_at_grip'      => $this->parseDate($a['createdAt'] ?? null),
                'updated_at_grip'      => $this->parseDate($a['updatedAt'] ?? null),
                'raw_payload'          => json_encode($a),
            ];
            if ($row['alert_id'] === '') continue;
            $this->upsert('shadow_saas_grip_alerts', $this->encryptRow('shadow_saas_grip_alerts', $row), 'alert_id');
            $count++;
        }
        return $count;
    }

    /**
     * Mirror Grip's SSPM posture checks (GET /public/posture-checks) into
     * shadow_saas_grip_posture_checks for the Shadow SaaS > Posture tab. The set
     * is replaced as a whole inside a transaction, so checks Grip no longer
     * returns disappear. An empty response (tenant without SSPM) or a failed
     * fetch (throws) leaves the existing rows untouched.
     * @return int checks stored
     */
    public function syncPostureChecks(): int
    {
        $checks = $this->fetchAll('/public/posture-checks', 'Grip posture-checks fetch');
        if (!$checks) return 0;
        // Grip HTML-escapes some display strings (e.g. "Data Security &amp; Privacy").
        $txt = fn($v) => ($v === null || $v === '') ? null : html_entity_decode((string)$v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $rows = [];
        foreach ($checks as $c) {
            $uuid = (string)($c['uuid'] ?? '');
            if (!preg_match('/^[0-9a-f-]{36}$/i', $uuid)) continue;
            $rows[$uuid] = [
                'uuid'                     => $uuid,
                'posture_check_id'         => $this->clip((string)$txt($c['postureCheckId'] ?? ''), 255) ?: null,
                'description'              => $txt($c['description'] ?? null),
                'security_domain'          => $this->clip((string)$txt($c['securityDomain'] ?? ''), 255) ?: null,
                'severity'                 => $this->clip((string)($c['severity'] ?? ''), 20) ?: null,
                'severity_override_reason' => $txt($c['severityOverrideReason'] ?? null),
                'status'                   => $this->clip((string)($c['status'] ?? ''), 20) ?: null,
                'status_override_reason'   => $txt($c['statusOverrideReason'] ?? null),
                'module'                   => $this->clip((string)($c['module'] ?? ''), 100) ?: null,
                'tenant_name'              => $this->clip((string)$txt($c['tenantName'] ?? ''), 255) ?: null,
                'integration_type'         => $this->clip((string)($c['integrationType'] ?? ''), 100) ?: null,
                'tenant_id'                => $this->clip((string)($c['tenantId'] ?? ''), 255) ?: null,
                'findings_count'           => isset($c['findingsCount']) && is_numeric($c['findingsCount']) ? max(0, (int)$c['findingsCount']) : null,
                'report_details'           => is_string($c['reportDetails'] ?? null) ? $c['reportDetails'] : (isset($c['reportDetails']) ? json_encode($c['reportDetails']) : null),
                'risk_description'         => $txt($c['riskDescription'] ?? null),
                'mitigation_steps'         => is_string($c['mitigationSteps'] ?? null) ? $c['mitigationSteps'] : (isset($c['mitigationSteps']) ? json_encode($c['mitigationSteps']) : null),
                'compliance'               => json_encode(is_array($c['compliance'] ?? null) ? $c['compliance'] : []),
                'updated_at_grip'          => $this->parseDate($c['updatedAt'] ?? null),
            ];
        }
        if (!$rows) return 0;
        $this->db->beginTransaction();
        try {
            foreach ($rows as $row) {
                $this->upsert('shadow_saas_grip_posture_checks', $this->encryptRow('shadow_saas_grip_posture_checks', $row), 'uuid');
            }
            $keep = array_keys($rows);
            $ph = [];
            $params = [];
            foreach ($keep as $i => $u) { $ph[] = ":u{$i}"; $params[":u{$i}"] = $u; }
            $this->db->query('DELETE FROM shadow_saas_grip_posture_checks WHERE uuid NOT IN (' . implode(',', $ph) . ')', $params);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        return count($rows);
    }

    /**
     * Mirror Grip's Identity Threat Detection & Response alerts (GET
     * /public/threats) into shadow_saas_grip_threats. Replaced as a whole inside a
     * transaction, so threats Grip no longer returns disappear; a failed fetch
     * throws and leaves the existing rows. Personal fields are encrypted.
     * @return int threats stored
     */
    public function syncThreats(): int
    {
        $threats = $this->fetchAll('/public/threats', 'Grip threats fetch');
        $txt = fn($v) => ($v === null || $v === '') ? null : html_entity_decode((string)$v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $rows = [];
        foreach ($threats as $t) {
            $id = (string)($t['alertId'] ?? '');
            if ($id === '' || strlen($id) > 64) continue;
            $rel = is_array($t['relatedEntity'] ?? null) ? $t['relatedEntity'] : [];
            $mit = ['description' => $txt($t['mitigationDescription'] ?? null), 'steps' => $t['mitigationSteps'] ?? null];
            $rows[$id] = [
                'alert_id'              => $id,
                'alert_name'            => $this->clip((string)$txt($t['alertName'] ?? ''), 500) ?: null,
                'alert_type'            => $this->clip((string)($t['alertType'] ?? ''), 255) ?: null,
                'severity'              => $this->clip((string)($t['alertSeverity'] ?? ''), 50) ?: null,
                'category'              => $this->clip((string)$txt($t['category'] ?? ''), 255) ?: null,
                'status'                => $this->clip((string)($t['status'] ?? ''), 50) ?: null,
                'source'                => $this->clip((string)$txt($t['source'] ?? ''), 255) ?: null,
                'description'           => $txt($t['description'] ?? null),
                'mitigation'            => json_encode($mit),
                'potential_impacts'     => json_encode(is_array($t['potentialImpacts'] ?? null) ? $t['potentialImpacts'] : []),
                'unique_fields_data'    => isset($t['uniqueFieldsData']) ? json_encode($t['uniqueFieldsData']) : null,
                'event_logs'            => isset($t['eventLogs']) ? json_encode($t['eventLogs']) : null,
                'related_entity_id'     => $this->clip((string)($t['relatedEntityId'] ?? ($rel['id'] ?? '')), 64) ?: null,
                'related_entity_type'   => $this->clip((string)($t['relatedEntityType'] ?? ($rel['entityType'] ?? '')), 64) ?: null,
                'related_entity_name'   => $txt($t['relatedEntityName'] ?? ($rel['name'] ?? null)),
                'related_identity_mail' => $t['relatedIdentityMail'] ?? ($rel['email'] ?? null),
                'alert_url'             => (isset($t['alertUrl']) && preg_match('#^https://#i', (string)$t['alertUrl'])) ? $this->clip((string)$t['alertUrl'], 2048) : null,
                'created_at_grip'       => $this->parseDate($t['createdAt'] ?? null),
                'updated_at_grip'       => $this->parseDate($t['updatedAt'] ?? null),
            ];
        }
        $this->db->beginTransaction();
        try {
            foreach ($rows as $row) {
                $this->upsert('shadow_saas_grip_threats', $this->encryptRow('shadow_saas_grip_threats', $row), 'alert_id');
            }
            if ($rows) {
                $ph = [];
                $params = [];
                foreach (array_keys($rows) as $i => $u) { $ph[] = ":a{$i}"; $params[":a{$i}"] = $u; }
                $this->db->query('DELETE FROM shadow_saas_grip_threats WHERE alert_id NOT IN (' . implode(',', $ph) . ')', $params);
            } else {
                // A successful, empty response means Grip has no threats now.
                $this->db->query('DELETE FROM shadow_saas_grip_threats');
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        return count($rows);
    }

    /**
     * Mirror Grip's AI agents (GET /public/ai-agents; served by tenants although
     * absent from Grip's published spec) into shadow_saas_grip_ai_agents.
     * Replaced as a whole inside a transaction; a failed fetch throws and keeps
     * the existing rows. Owner, knowledge files and permissions are encrypted.
     * @return int agents stored
     */
    public function syncAiAgents(): int
    {
        $agents = $this->fetchAll('/public/ai-agents', 'Grip AI agents fetch');
        $txt = fn($v) => ($v === null || $v === '') ? null : html_entity_decode((string)$v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $rows = [];
        foreach ($agents as $a) {
            $id = (string)($a['id'] ?? '');
            if ($id === '' || strlen($id) > 64) continue;
            $files = is_array($a['knowledgeFiles'] ?? null) ? $a['knowledgeFiles'] : [];
            $site = (string)($a['siteUrl'] ?? '');
            $rows[$id] = [
                'grip_id'                => $id,
                'api_id'                 => $this->clip((string)($a['aiAgentApiId'] ?? ''), 255) ?: null,
                'name'                   => $this->clip((string)$txt($a['name'] ?? ''), 500) ?: null,
                'site_url'               => preg_match('#^https?://#i', $site) ? $this->clip($site, 2048) : null,
                'owner_email'            => $a['ownerEmail'] ?? null,
                'owner_id'               => $this->clip((string)($a['ownerId'] ?? ''), 64) ?: null,
                'creation_date'          => $this->parseDate($a['creationDate'] ?? null),
                'last_seen'              => $this->parseDate($a['lastSeen'] ?? null),
                'last_usage'             => $this->parseDate($a['lastUsage'] ?? null),
                'score'                  => isset($a['score']) && is_numeric($a['score']) ? (int)$a['score'] : null,
                'sanction_state'         => $this->clip((string)($a['sanctionState'] ?? ''), 50) ?: null,
                'sharing_attributes'     => $this->clip((string)$txt($a['sharingAttributes'] ?? ''), 255) ?: null,
                'connected_to_internet'  => isset($a['isConnectedToInternet']) ? (int)(bool)$a['isConnectedToInternet'] : null,
                'knowledge_files_count'  => count($files),
                'knowledge_files'        => $files ? json_encode($files) : null,
                'identities_permissions' => !empty($a['identitiesPermissions']) ? json_encode($a['identitiesPermissions']) : null,
                'saas_scopes'            => json_encode(is_array($a['saasScopes'] ?? null) ? $a['saasScopes'] : []),
            ];
        }
        $this->db->beginTransaction();
        try {
            foreach ($rows as $row) {
                $this->upsert('shadow_saas_grip_ai_agents', $this->encryptRow('shadow_saas_grip_ai_agents', $row), 'grip_id');
            }
            if ($rows) {
                $ph = [];
                $params = [];
                foreach (array_keys($rows) as $i => $u) { $ph[] = ":g{$i}"; $params[":g{$i}"] = $u; }
                $this->db->query('DELETE FROM shadow_saas_grip_ai_agents WHERE grip_id NOT IN (' . implode(',', $ph) . ')', $params);
            } else {
                $this->db->query('DELETE FROM shadow_saas_grip_ai_agents');
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
        return count($rows);
    }

    /**
     * One page of a posture check's violating entities, fetched live from Grip
     * (GET /public/posture-checks/{uuid}/findings). Never stored: findings name
     * users and resources. Returns ['success' => bool, 'rows' => array, 'error' => string].
     */
    public function getPostureFindingsPage(string $uuid, int $offset, int $limit): array
    {
        if (!$this->isEnabled()) return ['success' => false, 'rows' => [], 'error' => 'Grip integration is not enabled'];
        if (!preg_match('/^[0-9a-f-]{36}$/i', $uuid)) return ['success' => false, 'rows' => [], 'error' => 'Invalid posture check id'];
        $res = $this->request('/public/posture-checks/' . rawurlencode($uuid) . '/findings', [
            'offset' => max(0, $offset),
            'limit'  => max(1, min($limit, 500)),
        ]);
        if (empty($res['success'])) {
            return ['success' => false, 'rows' => [], 'error' => $res['error'] ?: ('HTTP ' . $res['http_code'])];
        }
        return ['success' => true, 'rows' => is_array($res['data']) ? array_values($res['data']) : [], 'error' => ''];
    }
}
