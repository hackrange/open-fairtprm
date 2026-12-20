<?php
// LockdownService: ModSecurity availability, status and the WAF mode switch. A trait of LockdownService: methods only;
// its constants and properties stay on the class.

trait LockdownServiceStatus
{
    /**
     * Check if the ModSecurity Apache module is installed.
     * Checks for unicode.mapping under /etc/modsecurity/ (already in
     * open_basedir) — this file is installed by libapache2-mod-security2.
     */
    public function isModSecurityAvailable(): bool
    {
        return file_exists('/etc/modsecurity/unicode.mapping');
    }

    /**
     * Get the current WAF status and statistics.
     */
    public function getStatus(): array
    {
        $mode = $this->getConfigValue('waf_mode', 'disabled');
        $learningStarted = $this->getConfigValue('waf_learning_started_at', '');

        $patternCount = 0;
        $ruleCount = 0;
        $blockCount = 0;

        try {
            $row = $this->db->fetchOne("SELECT COUNT(*) AS cnt FROM waf_learned_patterns");
            $patternCount = (int)($row['cnt'] ?? 0);
        } catch (\Exception $e) { /* table may not exist yet */ }

        try {
            $row = $this->db->fetchOne("SELECT COUNT(*) AS cnt FROM waf_whitelist_rules WHERE is_active = 1");
            $ruleCount = (int)($row['cnt'] ?? 0);
        } catch (\Exception $e) {}

        try {
            $row = $this->db->fetchOne("SELECT COUNT(*) AS cnt FROM waf_block_events WHERE resolved = 0");
            $blockCount = (int)($row['cnt'] ?? 0);
        } catch (\Exception $e) {}

        $learningDuration = '';
        if ($mode === 'learning' && $learningStarted) {
            $start = new \DateTime($learningStarted);
            $now = new \DateTime();
            $diff = $now->diff($start);
            if ($diff->days > 0) {
                $learningDuration = $diff->days . 'd ' . $diff->h . 'h';
            } else {
                $learningDuration = $diff->h . 'h ' . $diff->i . 'm';
            }
        }

        return [
            'mode'              => $mode,
            'learning_started'  => $learningStarted,
            'learning_duration' => $learningDuration,
            'pattern_count'     => $patternCount,
            'rule_count'        => $ruleCount,
            'block_count'       => $blockCount,
        ];
    }

    /**
     * Set the WAF mode: disabled, learning, enforcing.
     */
    public function setMode(string $mode): bool
    {
        $engineDirective = match ($mode) {
            'learning'  => 'DetectionOnly',
            'enforcing' => 'On',
            default     => 'Off',
        };

        // Build the modsecurity.conf with the new engine setting
        $conf = $this->buildModSecConf($engineDirective);

        // Save the current config so we can roll back on failure
        $backupConf = file_exists(self::MODSEC_CONF) ? file_get_contents(self::MODSEC_CONF) : '';

        // Write to active config
        if (!$this->writeFileViaSudo(self::MODSEC_CONF, $conf)) {
            return false;
        }

        // Validate the new config before committing
        if (!$this->apacheConfigTest()) {
            // Roll back — restore the previous config
            $this->writeFileViaSudo(self::MODSEC_CONF, $backupConf);
            error_log('LockdownService::setMode: Apache config test failed, rolled back');
            return false;
        }

        // Config is valid — persist it and update DB
        $this->writeFileViaSudo(self::PERSISTENT_CONF, $conf);

        $this->setConfigValue('waf_mode', $mode);
        if ($mode === 'learning') {
            $this->setConfigValue('waf_learning_started_at', date('Y-m-d H:i:s'));
        }

        // Reload Apache to pick up changes
        return $this->reloadApache();
    }
}
