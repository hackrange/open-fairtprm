<?php
// ShodanService: Technology name rules, scoring config, availability, rescan requests, weights and connection test. A
// trait of ShodanService: methods only; its constants and properties stay on the class.

trait ShodanServiceConfig
{
    /**
     * SQL WHERE clause fragment to exclude non-technology entries from queries.
     */
    private function techExcludeSQL(string $column = 'vt.technology_name'): string
    {
        $quoted = array_map(function ($t) {
            return "'" . addslashes($t) . "'";
        }, self::TECH_EXCLUDE);
        return "LOWER({$column}) NOT IN (" . implode(',', $quoted) . ")";
    }

    /**
     * Normalize a technology name to its canonical form.
     * Returns the canonical name, or null to exclude from the concentration grid.
     * Filters out bare version strings (e.g. "8.9p1", "10.0") and protocol flags.
     */
    public function normalizeTechName(string $name): ?string
    {
        $lower = strtolower(trim($name));

        // Skip excluded entries (protocol flags, etc.)
        if (in_array($lower, self::TECH_EXCLUDE, true)) {
            return null;
        }

        // Skip bare version strings — orphaned version detections
        if (preg_match('/^\d+[\.\-]/', $lower)) {
            // Allow MariaDB version strings to map to MariaDB
            if (stripos($lower, 'mariadb') !== false) {
                return 'MariaDB';
            }
            return null;
        }

        return self::TECH_NAME_MAP[$lower] ?? $name;
    }

    /**
     * Get all raw technology names that map to a given canonical name.
     * Used to expand a search to all aliases when drilling down.
     */
    public function getTechAliases(string $canonicalName): array
    {
        $aliases = [$canonicalName];
        foreach (self::TECH_NAME_MAP as $variant => $canonical) {
            if ($canonical === $canonicalName) {
                $aliases[] = $variant;
            }
        }
        return array_unique($aliases);
    }

    /**
     * Loads Shodan scoring config from app_config.
     * Caches per-request so we don't keep bugging the database.
     */
    private function loadScoringConfig(): array
    {
        if ($this->scoringConfig !== null) {
            return $this->scoringConfig;
        }

        $this->scoringConfig = self::DEFAULT_SCORING;

        try {
            $configs = $this->db->fetchAll(
                "SELECT config_key, config_value FROM app_config WHERE config_key LIKE 'shodan_%'"
            );

            foreach ($configs as $row) {
                $key = str_replace('shodan_', '', $row['config_key']);
                switch ($key) {
                    case 'scoring_method':
                        $this->scoringConfig['method'] = $row['config_value'] ?: 'range';
                        break;
                    case 'display_name':
                        $this->scoringConfig['display_name'] = !empty($row['config_value']) ? $row['config_value'] : 'Shodan';
                        break;
                    case 'max_score':
                        $this->scoringConfig['max_score'] = (int)($row['config_value'] ?: 100);
                        break;
                    case 'grade_a_min':
                        $this->scoringConfig['grade_a_min'] = (int)($row['config_value'] ?: 90);
                        break;
                    case 'grade_b_min':
                        $this->scoringConfig['grade_b_min'] = (int)($row['config_value'] ?: 75);
                        break;
                    case 'grade_c_min':
                        $this->scoringConfig['grade_c_min'] = (int)($row['config_value'] ?: 60);
                        break;
                    case 'grade_d_min':
                        $this->scoringConfig['grade_d_min'] = (int)($row['config_value'] ?: 40);
                        break;
                }
            }
        } catch (Exception $e) {
            error_log('ShodanService: Failed to load scoring config: ' . $e->getMessage());
        }

        return $this->scoringConfig;
    }

    /**
     * Public getter for the scoring config. Used by admin settings pages.
     */
    public function getScoringConfig(): array
    {
        return $this->loadScoringConfig();
    }

    /**
     * Checks if Shodan is configured and ready to score.
     */
    public function isAvailable(): bool
    {
        return $this->shodan->isConfigured();
    }

    /**
     * Passes through the last error from the Shodan client.
     */
    public function getLastError(): ?string
    {
        return $this->shodan->getLastError();
    }

    /**
     * Request an on-demand rescan of a specific IP address.
     * Proxies to the ShodanClient rescan method.
     *
     * @param string $ip IP address to rescan
     * @return array ['success' => bool, 'message' => string, 'scan_id' => string|null]
     */
    public function requestRescan(string $ip): array
    {
        return $this->shodan->requestRescan($ip);
    }

    /**
     * Request Shodan to rescan multiple IPs in a single API call.
     *
     * @param array $ips Array of IP address strings
     * @return array ['success' => bool, 'message' => string, 'scan_id' => string|null]
     */
    public function requestRescanBatch(array $ips): array
    {
        return $this->shodan->requestRescanBatch($ips);
    }

    /**
     * Override on-demand scan setting for this request (ad-hoc usage).
     */
    public function setOnDemandScan(bool $enabled): void
    {
        $this->shodan->setOnDemandScan($enabled);
    }

    /**
     * Returns the current category weights (integer percentages).
     */
    public function getCategoryWeights(): array
    {
        return $this->shodan->getCategoryWeights();
    }

    /**
     * Tests the Shodan API connection.
     */
    public function testConnection(): array
    {
        return $this->shodan->testConnection();
    }
}
