<?php
// ShodanClient: Configuration, signal points, category weights, exclusions and CVE age. A trait of ShodanClient:
// methods only; its constants and properties stay on the class.

trait ShodanClientConfig
{
    /**
     * Pulls Shodan config from the app_config table.
     */
    private function loadConfig(): void
    {
        try {
            $db = Database::getInstance();
            $encryption = new Encryption();

            $config = $db->fetchAll(
                'SELECT config_key, config_value, is_encrypted FROM app_config WHERE config_key LIKE ?',
                ['shodan_%']
            );

            foreach ($config as $row) {
                $value = $row['is_encrypted'] ? $encryption->decrypt($row['config_value']) : $row['config_value'];

                switch ($row['config_key']) {
                    case 'shodan_enabled':
                        $this->enabled = ($value === '1');
                        break;
                    case 'shodan_api_key':
                        $this->apiKey = $value ?: null;
                        break;
                    case 'shodan_max_subdomains':
                        $this->maxSubdomains = max(1, min(1000, intval($value ?: self::MAX_SUBDOMAINS)));
                        break;
                    case 'shodan_randomize_subdomains':
                        $this->randomizeSubdomains = ($value === '1');
                        break;
                    case 'shodan_excluded_domains':
                        if (!empty($value)) {
                            $this->excludedDomains = array_filter(array_map(
                                fn($d) => strtolower(trim($d)),
                                preg_split('/[\r\n,]+/', $value)
                            ));
                        }
                        break;
                    case 'shodan_min_cve_year':
                        $parsed = intval($value);
                        if ($parsed > 0) {
                            $this->minCveYear = $parsed;
                        }
                        // 0 or empty keeps the default (current year - 5)
                        break;
                    case 'shodan_banner_max_age':
                        $parsed = intval($value);
                        if ($parsed > 0) {
                            $this->bannerMaxAgeDays = $parsed;
                        } elseif ($value === '0') {
                            $this->bannerMaxAgeDays = 0; // 0 = no filtering
                        }
                        break;
                    case 'shodan_on_demand_scan':
                        $this->onDemandScan = ($value === '1');
                        break;
                    case 'shodan_verify_open_ports':
                        // Default ON; only an explicit '0' disables active TCP port
                        // verification (for deployments without outbound TCP egress).
                        $this->verifyOpenPorts = ($value !== '0');
                        break;
                    case 'shodan_verify_attribution':
                        // Default ON; only an explicit '0' disables the live-DNS
                        // stale-attribution cross-check.
                        $this->verifyAttribution = ($value !== '0');
                        break;
                }
            }
        } catch (Exception $e) {
            error_log('Shodan: Failed to load config: ' . $e->getMessage());
        }
    }

    /**
     * Loads signal point configuration from app_config.
     * Falls back to DEFAULT_SIGNAL_POINTS for any missing values.
     * Cached per-request.
     */
    private function loadSignalPoints(): array
    {
        if ($this->signalPoints !== null) {
            return $this->signalPoints;
        }

        $this->signalPoints = self::DEFAULT_SIGNAL_POINTS;

        try {
            $db = Database::getInstance();
            $row = $db->fetchOne(
                'SELECT config_value FROM app_config WHERE config_key = :key',
                [':key' => 'shodan_signal_points']
            );

            if ($row && !empty($row['config_value'])) {
                $custom = json_decode($row['config_value'], true);
                if (is_array($custom)) {
                    // Merge custom values over defaults (per-category, per-signal)
                    foreach ($custom as $category => $signals) {
                        if (isset($this->signalPoints[$category]) && is_array($signals)) {
                            foreach ($signals as $signal => $points) {
                                if (array_key_exists($signal, $this->signalPoints[$category])) {
                                    $this->signalPoints[$category][$signal] = (int)$points;
                                }
                            }
                        }
                    }
                }
            }
        } catch (Exception $e) {
            error_log('ShodanClient: Failed to load signal points config: ' . $e->getMessage());
        }

        return $this->signalPoints;
    }

    /**
     * Gets the point value for a specific signal, loading config if needed.
     */
    private function pts(string $category, string $signal): int
    {
        $config = $this->loadSignalPoints();
        return $config[$category][$signal] ?? 0;
    }

    /**
     * Public accessor for signal point values (used by ShodanService for waiver recomputation).
     */
    public function getSignalPoints(string $category, string $signal): int
    {
        return $this->pts($category, $signal);
    }

    /**
     * Loads category weights from app_config, falling back to defaults.
     * Returns weights as decimals (e.g. 0.25) for computation.
     */
    private function loadCategoryWeights(): array
    {
        if ($this->categoryWeights !== null) {
            return $this->categoryWeights;
        }

        $this->categoryWeights = self::DEFAULT_CATEGORY_WEIGHTS;

        try {
            $db = Database::getInstance();
            $row = $db->fetchOne(
                'SELECT config_value FROM app_config WHERE config_key = :key',
                [':key' => 'shodan_category_weights']
            );

            if ($row && !empty($row['config_value'])) {
                $custom = json_decode($row['config_value'], true);
                if (is_array($custom)) {
                    foreach ($custom as $category => $weight) {
                        if (array_key_exists($category, $this->categoryWeights)) {
                            $this->categoryWeights[$category] = (int)$weight;
                        }
                    }
                }
            }
        } catch (Exception $e) {
            error_log('ShodanClient: Failed to load category weights config: ' . $e->getMessage());
        }

        return $this->categoryWeights;
    }

    /**
     * Public getter for category weights. Used by admin/display pages.
     * Returns integer percentages (e.g. ['tls_crypto' => 25, ...]).
     */
    public function getCategoryWeights(): array
    {
        return $this->loadCategoryWeights();
    }

    /**
     * Are we ready to make API calls?
     */
    public function isConfigured(): bool
    {
        return $this->enabled && !empty($this->apiKey);
    }

    /**
     * What went wrong last time?
     */
    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    /**
     * Checks if a hostname matches any excluded domain (exact or suffix match).
     */
    private function isExcludedDomain(string $hostname): bool
    {
        if (empty($this->excludedDomains)) {
            return false;
        }
        $hostname = strtolower($hostname);
        foreach ($this->excludedDomains as $excluded) {
            if ($hostname === $excluded || str_ends_with($hostname, '.' . $excluded)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Checks if a CVE ID is older than the configured minimum year.
     * Returns true if the CVE should be filtered out.
     */
    private function isCveTooOld(string $cveId): bool
    {
        if ($this->minCveYear <= 0) {
            return false;
        }
        if (preg_match('/^CVE-(\d{4})-/i', $cveId, $m)) {
            return (int)$m[1] < $this->minCveYear;
        }
        return false;
    }
}
