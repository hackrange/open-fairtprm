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

    /**
     * Add an IP (or CIDR) to the whitelist. Regenerates scanner-detection.conf.
     */
    public function addWhitelistedIP(string $ip, string $label = ''): bool
    {
        $ip = trim($ip);
        if ($ip === '') return false;

        // Validate IP or CIDR
        if (strpos($ip, '/') !== false) {
            [$addr, $mask] = explode('/', $ip, 2);
            if (!filter_var($addr, FILTER_VALIDATE_IP)) return false;
            if (!ctype_digit($mask) || (int)$mask < 0 || (int)$mask > 128) return false;
        } else {
            if (!filter_var($ip, FILTER_VALIDATE_IP)) return false;
        }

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

        return $this->rebuildAndReload();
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
        return $this->rebuildAndReload();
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

        $this->setConfigValue('waf_rate_limit_enabled', $enabled ? '1' : '0');
        $this->setConfigValue('waf_rate_limit_requests', (string)$requests);
        $this->setConfigValue('waf_rate_limit_period', (string)$period);
        $this->setConfigValue('waf_rate_limit_block', (string)$blockDuration);

        return $this->rebuildAndReload();
    }

    /**
     * Rebuild scanner-detection.conf (and whitelist conf) and reload Apache.
     */
    private function rebuildAndReload(): bool
    {
        $content = $this->buildScannerDetectionConf();
        $ok1 = $this->writeFileViaSudo(self::SCANNER_CONF, $content);
        $ok2 = $this->writeFileViaSudo(self::PERSISTENT_SCANNER, $content);

        // Update GRC assessment rules IP whitelist
        $this->updateGrcAssessmentWhitelist();

        // Reload Apache
        $desc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = proc_open('sudo /usr/sbin/apachectl graceful', $desc, $pipes);
        if (is_resource($proc)) {
            fclose($pipes[0]); stream_get_contents($pipes[1]); fclose($pipes[1]);
            stream_get_contents($pipes[2]); fclose($pipes[2]); proc_close($proc);
        }

        return $ok1 && $ok2;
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
