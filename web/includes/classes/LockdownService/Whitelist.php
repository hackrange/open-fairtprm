<?php
// LockdownService: Whitelisted IPs, rate limits, rebuild and reload, and the GRC assessment whitelist. A trait of
// LockdownService: methods only; its constants and properties stay on the class.

trait LockdownServiceWhitelist
{
    /**
     * Get all whitelisted IPs.
     */
    public function getWhitelistedIPs(): array
    {
        try {
            return $this->db->fetchAll(
                "SELECT id, ip_address, label, created_at FROM waf_ip_whitelist ORDER BY created_at DESC"
            );
        } catch (\Exception $e) {
            return [];
        }
    }

    /** One address or a CIDR range Apache can read; anything else in the rule file would keep it from starting. */
    private static function isIpOrRange(string $ip): bool
    {
        [$addr, $mask] = explode('/', $ip, 2) + [1 => null];
        if (!filter_var($addr, FILTER_VALIDATE_IP)) return false;
        return $mask === null || (ctype_digit($mask) && (int)$mask <= (str_contains($addr, ':') ? 128 : 32));
    }

    /**
     * Add an IP (or CIDR) to the whitelist. Regenerates scanner-detection.conf.
     */
    public function addWhitelistedIP(string $ip, string $label = ''): bool
    {
        $ip = trim($ip);
        if ($ip === '') return false;

        if (!self::isIpOrRange($ip)) return false;

        try {
            // Skip if already present
            $existing = $this->db->fetchOne(
                "SELECT id FROM waf_ip_whitelist WHERE ip_address = :ip LIMIT 1",
                [':ip' => $ip]
            );
            if ($existing) return true;

            $this->db->query(
                "INSERT INTO waf_ip_whitelist (ip_address, label) VALUES (:ip, :label)",
                [':ip' => $ip, ':label' => $label]
            );
        } catch (\Exception $e) {
            return false;
        }

        if ($this->applyProtectionSettings()) return true;
        // Not applied: take the address back out, so the next start does not write a file Apache refuses.
        $this->db->query("DELETE FROM waf_ip_whitelist WHERE ip_address = :ip", [':ip' => $ip]);
        return false;
    }

    /**
     * Remove an IP from the whitelist. Regenerates scanner-detection.conf.
     */
    public function removeWhitelistedIP(int $id): bool
    {
        try {
            $this->db->query("DELETE FROM waf_ip_whitelist WHERE id = :id", [':id' => $id]);
        } catch (\Exception $e) {
            return false;
        }
        return $this->applyProtectionSettings();
    }

    /**
     * Get the current rate limit settings.
     */
    public function getRateLimitSettings(): array
    {
        return [
            'enabled'   => (bool)$this->getConfigValue('waf_rate_limit_enabled', '0'),
            'requests'  => (int)$this->getConfigValue('waf_rate_limit_requests', '100'),
            'period'    => (int)$this->getConfigValue('waf_rate_limit_period', '60'),
            'block_duration' => (int)$this->getConfigValue('waf_rate_limit_block', '300'),
        ];
    }

    /**
     * Update rate limit settings. Regenerates scanner-detection.conf.
     */
    public function updateRateLimitSettings(bool $enabled, int $requests, int $period, int $blockDuration): bool
    {
        $requests = max(10, min(10000, $requests));
        $period = max(10, min(3600, $period));
        $blockDuration = max(60, min(86400, $blockDuration));

        return $this->applyProtectionSettings([
            'waf_rate_limit_enabled'  => $enabled ? '1' : '0',
            'waf_rate_limit_requests' => (string)$requests,
            'waf_rate_limit_period'   => (string)$period,
            'waf_rate_limit_block'    => (string)$blockDuration,
        ]);
    }

    /**
     * The one way scanner-detection.conf changes: save the given settings, build the file from all of them, check it
     * with Apache, keep it and reload. When Apache refuses it, file and settings go back to what they were.
     */
    private function applyProtectionSettings(array $changes = []): bool
    {
        $defaults = ['waf_rate_limit_requests' => '100', 'waf_rate_limit_period' => '60', 'waf_rate_limit_block' => '300'];
        $before = [];
        foreach ($changes as $key => $value) {
            $before[$key] = $this->getConfigValue($key, $defaults[$key] ?? '0');
            $this->setConfigValue($key, $value);
        }
        $previous = (string)@file_get_contents(self::SCANNER_CONF);
        $content = $this->buildScannerDetectionConf();

        if (!$this->writeFileViaSudo(self::SCANNER_CONF, $content) || !$this->apacheConfigTest()) {
            $this->writeFileViaSudo(self::SCANNER_CONF, $previous);
            foreach ($before as $key => $value) {
                $this->setConfigValue($key, $value);
            }
            error_log('LockdownService: firewall rules not applied, previous rules and settings kept');
            return false;
        }
        $saved = $this->writeFileViaSudo(self::PERSISTENT_SCANNER, $content);
        $this->updateGrcAssessmentWhitelist();
        return $this->reloadApache() && $saved;
    }

    /**
     * Update the GRC assessment rules to skip rate limiting for whitelisted IPs.
     * Reads the current grc-assessment-rules.conf file and replaces the IP whitelist
     * skip rule (501039) with the current set of whitelisted IPs from the database.
     */
    private function updateGrcAssessmentWhitelist(): void
    {
        $confPath = self::GRC_ASSESS_CONF;
        if (!file_exists($confPath)) return;

        $conf = file_get_contents($confPath);
        if ($conf === false) return;

        // Build the IP list from the database
        $ipList = '';
        try {
            $ips = $this->db->fetchAll("SELECT ip_address FROM waf_ip_whitelist ORDER BY id ASC");
            if (!empty($ips)) {
                $ipList = implode(',', array_map(function($r) { return $r['ip_address']; }, $ips));
            }
        } catch (\Exception $e) {
            return;
        }

        // Build the skip rule block
        $marker_start = '# ── GRC Rate Limit IP Whitelist (auto-managed by LockdownService) ──';
        $marker_end   = '# ── End GRC Rate Limit IP Whitelist ──';

        if (!empty($ipList)) {
            $skipBlock = $marker_start . "\n";
            $skipBlock .= "# Last updated: " . $this->timestamp() . "\n";
            $skipBlock .= "# Whitelisted IPs skip GRC assessment rate limiting and all ModSecurity deny rules.\n";
            $skipBlock .= "SecRule REMOTE_ADDR \"@ipMatch {$ipList}\" \\\n";
            $skipBlock .= "    \"id:501039,phase:1,pass,nolog,\\\n";
            $skipBlock .= "    ctl:ruleRemoveById=501040;501041;501042;501043;501044;501045;501078;501079;501080,\\\n";
            $skipBlock .= "    tag:'grc-assessment',tag:'ip-whitelist'\"\n";
            $skipBlock .= $marker_end;
        } else {
            $skipBlock = $marker_start . "\n";
            $skipBlock .= "# No whitelisted IPs configured.\n";
            $skipBlock .= $marker_end;
        }

        // Replace existing block or insert before SECTION 5
        if (strpos($conf, $marker_start) !== false) {
            $conf = preg_replace(
                '/' . preg_quote($marker_start, '/') . '.*?' . preg_quote($marker_end, '/') . '/s',
                $skipBlock,
                $conf
            );
        } else {
            // Insert before SECTION 5: Rate Limiting
            $section5 = '# ── SECTION 5: Rate Limiting';
            $conf = str_replace($section5, $skipBlock . "\n\n" . $section5, $conf);
        }

        $this->writeFileViaSudo($confPath, $conf);
        $this->writeFileViaSudo(self::PERSISTENT_GRC_ASSESS, $conf);
    }
}
