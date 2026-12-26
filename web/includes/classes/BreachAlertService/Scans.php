<?php
// BreachAlertService: Scan queue and status, settings, monitoring context and vendor lookups. A trait of
// BreachAlertService: methods only; its constants and properties stay on the class.

trait BreachAlertServiceScans
{
    /**
     * Queue an on-demand breach scan for background processing.
     * Returns false if a scan is already running.
     *
     * @param int $userId       User who requested the scan
     * @param string $scanType  'full' (breach + all vendor OSINT), 'company' (breach + company OSINT only)
     */
    public function queueScan(int $userId, string $scanType = 'full'): bool {
        $current = $this->getScanStatus();
        if ($current['status'] === 'scanning') {
            return false;
        }

        $this->setConfigValue('breach_scan_status', 'scanning');
        $this->setConfigValue('breach_scan_started_at', date('Y-m-d H:i:s'));
        $this->setConfigValue('breach_scan_result', '');
        $this->setConfigValue('breach_scan_requested_by', (string)$userId);
        $this->setConfigValue('breach_scan_type', $scanType);

        return true;
    }

    /**
     * Get the current scan status.
     */
    public function getScanStatus(): array {
        $keys = ['breach_scan_status', 'breach_scan_started_at', 'breach_scan_result', 'breach_scan_requested_by', 'breach_scan_type'];
        $rows = $this->db->fetchAll(
            "SELECT config_key, config_value FROM app_config WHERE config_key IN ('" . implode("','", $keys) . "')"
        );
        $config = [];
        foreach ($rows as $r) {
            $config[$r['config_key']] = $r['config_value'];
        }

        return [
            'status'       => $config['breach_scan_status'] ?? null,
            'started_at'   => $config['breach_scan_started_at'] ?? null,
            'result'       => $config['breach_scan_result'] ?? null,
            'requested_by' => $config['breach_scan_requested_by'] ?? null,
            'scan_type'    => $config['breach_scan_type'] ?? 'full',
        ];
    }

    /**
     * Complete a scan — clear status and write result message.
     */
    public function completeScan(string $resultMessage): void {
        $this->setConfigValue('breach_scan_status', '');
        $this->setConfigValue('breach_scan_result', $resultMessage);
        $this->scanCompleted = true;
    }

    /**
     * Whether completeScan() has been called during this process lifecycle.
     * Used by the shutdown handler to avoid overwriting a successful result.
     */
    public function isScanCompleted(): bool {
        return $this->scanCompleted;
    }

    /**
     * Clear a stale scan that has been running longer than the given threshold.
     * Returns true if a stale scan was cleared.
     */
    public function clearStaleScan(int $maxAgeSeconds = 600): bool {
        $status = $this->getScanStatus();
        if ($status['status'] !== 'scanning' || empty($status['started_at'])) {
            return false;
        }

        $startedAt = strtotime($status['started_at']);
        if (!$startedAt || (time() - $startedAt) <= $maxAgeSeconds) {
            return false;
        }

        $this->setConfigValue('breach_scan_status', '');
        $this->setConfigValue('breach_scan_result', 'Timed out — scan exceeded ' . round($maxAgeSeconds / 60) . ' minute limit.');
        return true;
    }

    /**
     * Upsert a value into app_config.
     */
    private function setConfigValue(string $key, string $value): void {
        $existing = $this->db->fetchOne("SELECT id FROM app_config WHERE config_key = :k", [':k' => $key]);
        if ($existing) {
            $this->db->query("UPDATE app_config SET config_value = :v WHERE config_key = :k", [':v' => $value, ':k' => $key]);
        } else {
            $this->db->insert('app_config', ['config_key' => $key, 'config_value' => $value, 'is_encrypted' => 0]);
        }
    }

    // =========================================================================
    // VENDOR / TECHNOLOGY CONTEXT GATHERING
    // =========================================================================

    /** A subprocessor is watched when at least this many active vendors use it; one vendor's own list can hold hundreds. */
    public const SUBPROCESSOR_MIN_VENDORS = 2;

    /**
     * Build context for AI prompt: active vendors, shared subprocessors, and technologies.
     */
    public function gatherMonitoringContext(): array {
        $vendors = $this->db->fetchAll(
            "SELECT id, vendor_name, vendor_domain, vendor_tier
             FROM vendor_onboarding_requests
             WHERE status NOT IN ('rejected','inactive','draft')
             ORDER BY vendor_name"
        );

        $subprocessors = $this->db->fetchAll(
            "SELECT s.subprocessor_name, s.subprocessor_domain
               FROM vendor_subprocessors s
               JOIN vendor_subprocessor_mappings m ON m.subprocessor_id = s.id
               JOIN vendor_onboarding_requests v ON v.id = m.vendor_onboarding_id AND v.status NOT IN ('rejected','inactive','draft')
              GROUP BY s.id, s.subprocessor_name, s.subprocessor_domain
             HAVING COUNT(DISTINCT v.id) >= " . self::SUBPROCESSOR_MIN_VENDORS . "
              ORDER BY s.subprocessor_name"
        );

        $technologies = $this->db->fetchAll(
            "SELECT technology_name, technology_category,
                    COUNT(DISTINCT vendor_onboarding_id) as vendor_count
             FROM vendor_technologies
             WHERE is_current = 1
             GROUP BY technology_name, technology_category
             ORDER BY vendor_count DESC"
        );

        return [
            'vendors'       => $vendors,
            'subprocessors' => $subprocessors,
            'technologies'  => $technologies,
        ];
    }

    /**
     * Find vendor IDs affected by a technology name.
     */
    public function getVendorsByTechnology(string $techName): array {
        return $this->db->fetchAll(
            "SELECT DISTINCT vt.vendor_onboarding_id, v.vendor_name
             FROM vendor_technologies vt
             JOIN vendor_onboarding_requests v ON v.id = vt.vendor_onboarding_id
             WHERE vt.technology_name = :tech AND vt.is_current = 1
               AND v.status NOT IN ('rejected','inactive','draft')",
            [':tech' => $techName]
        );
    }

    /**
     * Find vendor by name or domain (fuzzy match).
     */
    public function findVendorByName(string $name): ?array {
        return $this->db->fetchOne(
            "SELECT id, vendor_name, vendor_domain FROM vendor_onboarding_requests
             WHERE (vendor_name LIKE :name OR vendor_domain LIKE :domain) AND status NOT IN ('rejected','inactive','draft')
             LIMIT 1",
            [':name' => '%' . $name . '%', ':domain' => '%' . $name . '%']
        ) ?: null;
    }
}
