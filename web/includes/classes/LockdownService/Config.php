<?php
// LockdownService: Built-in rule text, safe paths, ModSecurity and whitelist config files, Apache test and reload. A
// trait of LockdownService: methods only; its constants and properties stay on the class.

trait LockdownServiceConfig
{
    /**
     * Allow rules generated before 2.6.2 matched REQUEST_URI (path + query
     * string); rewrite them to REQUEST_FILENAME so they match with parameters.
     */
    public static function pathRuleText(string $ruleText): string
    {
        return (string)preg_replace('/^SecRule REQUEST_URI "(@streq|@beginsWith) /', 'SecRule REQUEST_FILENAME "$1 ', $ruleText);
    }

    /** The final deny rule (see writeWhitelistConf). */
    public static function denyRuleText(): string
    {
        return sprintf(
            'SecRule &TX:lockdown_allowed "@eq 0" "id:%d,phase:2,deny,status:403,log,logdata:\'method=%%{REQUEST_METHOD}\',msg:\'Lockdown: request not in whitelist\'"',
            self::RULE_ID_DENY
        );
    }

    /** Next stored-rule ID after $id, skipping the GRC assessment block. */
    private static function nextRuleId(int $id): int
    {
        $id++;
        if ($id >= self::RULE_ID_GRC_LO && $id <= self::RULE_ID_GRC_HI) {
            $id = self::RULE_ID_GRC_HI + 1;
        }
        return $id;
    }

    /**
     * Allow rules for the built-in pages and asset folders of this version.
     * Each page is also allowed without ".php": .htaccess serves /page as
     * /page.php, and ModSecurity sees the path before that rewrite.
     *
     * @return string[]
     */
    private function builtinRuleTexts(): array
    {
        $paths = [];
        foreach (self::SAFE_PATHS as $p) {
            $paths[$p] = true;
            if (str_ends_with($p, '.php')) {
                $paths[substr($p, 0, -4)] = true;
            }
        }
        $out = [];
        $id = self::RULE_ID_BUILTIN;
        foreach (array_keys($paths) as $p) {
            $out[] = sprintf('SecRule REQUEST_FILENAME "@streq %s" "id:%d,phase:1,pass,nolog,setvar:TX.lockdown_allowed=1"', $p, $id++);
        }
        foreach (array_unique(self::SAFE_PREFIXES) as $p) {
            $out[] = sprintf('SecRule REQUEST_FILENAME "@beginsWith %s" "id:%d,phase:1,pass,nolog,setvar:TX.lockdown_allowed=1"', $p, $id++);
        }
        return $id < self::RULE_ID_DENY ? $out : [];
    }

    private function isSafePath(string $uri): bool
    {
        foreach (self::SAFE_PATHS as $path) {
            if ($uri === $path) {
                return true;
            }
        }
        foreach (self::SAFE_PREFIXES as $prefix) {
            if (str_starts_with($uri, $prefix)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Build the modsecurity.conf file content with the given engine directive.
     */
    private function buildModSecConf(string $engineDirective): string
    {
        $auditEngine = ($engineDirective === 'Off') ? 'Off' : 'RelevantOnly';
        $auditRelevant = ($engineDirective === 'On')
            ? 'SecAuditLogRelevantStatus "^(?:4|5)"'
            : 'SecAuditLogRelevantStatus "^."';

        return <<<CONF
# =============================================================================
# Open TPRM - ModSecurity Base Configuration
# Managed by Admin > Maintenance > Lockdown
# =============================================================================
# WARNING: This file is rewritten by the application when toggling WAF modes.
# Do not edit manually — changes will be overwritten.
# Last updated: {$this->timestamp()}
# =============================================================================

SecRuleEngine {$engineDirective}

# -- Request Body Handling --
SecRequestBodyAccess On
SecRequestBodyLimit 2147483648
SecRequestBodyNoFilesLimit 1048576
SecRequestBodyLimitAction Reject

# -- Response Body Handling --
SecResponseBodyAccess Off

# -- Audit Logging --
SecAuditEngine {$auditEngine}
{$auditRelevant}
SecAuditLogParts ABCFHZ
SecAuditLogType Serial
SecAuditLog "|/usr/local/sbin/fairtprm-audit-sink"

# -- Debug Log --
SecDebugLog /var/log/apache2/modsec_debug.log
SecDebugLogLevel 0

# -- Misc --
SecArgumentSeparator &
SecCookieFormat 0
SecUnicodeMapFile /etc/modsecurity/unicode.mapping 20127

# -- Temp/Data directories --
SecTmpDir /tmp/
SecDataDir /tmp/
CONF;
    }

    /**
     * Write the lockdown-whitelist.conf from the database rules.
     */
    private function writeWhitelistConf(): bool
    {
        $content = $this->buildWhitelistConf();

        // Write to both active and persistent locations
        $ok1 = $this->writeFileViaSudo(self::WHITELIST_CONF, $content);
        $ok2 = $this->writeFileViaSudo(self::PERSISTENT_WHITELIST, $content);

        return $ok1 && $ok2;
    }

    /**
     * Build lockdown-whitelist.conf from the current code and DB. Public so
     * the entrypoint can rewrite the file on every start (see entrypoint.sh).
     */
    public function buildWhitelistConf(): string
    {
        $lines = [];
        $lines[] = '# =============================================================================';
        $lines[] = '# Open TPRM - Lockdown Whitelist Rules';
        $lines[] = '# Auto-generated: ' . $this->timestamp();
        $lines[] = '# =============================================================================';
        $lines[] = '';

        try {
            $rules = $this->db->fetchAll(
                "SELECT rule_id, rule_text FROM waf_whitelist_rules
                  WHERE is_active = 1 AND rule_id < :b AND (rule_id < :glo OR rule_id > :ghi)
                  ORDER BY rule_id ASC",
                [':b' => self::RULE_ID_BUILTIN, ':glo' => self::RULE_ID_GRC_LO, ':ghi' => self::RULE_ID_GRC_HI]
            );
        } catch (\Exception $e) {
            $rules = [];
        }

        // Lockdown starts once rules have been generated (Admin > Lockdown).
        if (!empty($rules)) {
            $lines[] = '# --- Built-in pages and assets of this version (from code) ---';
            foreach ($this->builtinRuleTexts() as $text) {
                $lines[] = $text;
            }
            $lines[] = '';
            $lines[] = '# --- Generated, learned and manual rules ---';
            foreach ($rules as $rule) {
                $lines[] = self::pathRuleText((string)$rule['rule_text']);
                $lines[] = '';
            }

            // Final deny: block anything no rule allowed. Test the COUNT of
            // the variable: an unset TX variable gives "TX:x !@eq 1" no
            // target, so that older form never matched and blocked nothing.
            // An address Apache answered with 404 before it had a file for it is judged here once more while its
            // error page is fetched. Nothing is left to protect (no file), so the page may be shown.
            $lines[] = '# --- Already answered with 404: let the error page through ---';
            $lines[] = 'SecRule SCRIPT_FILENAME "!@rx ^/(?:var|usr)/" "id:' . self::RULE_ID_NO_FILE
                . ',phase:2,pass,nolog,setvar:TX.lockdown_allowed=1"';
            $lines[] = '# --- Final deny rule: block if not whitelisted ---';
            $lines[] = self::denyRuleText();
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    /**
     * Write one of the WAF files. The copies under /persistent belong to the web user and are
     * written directly. The live files under /etc belong to root and go through the image's
     * checking helper, which refuses anything but the directives this class generates.
     * A container upgraded in place still has the older image, which has no helper: there the
     * earlier sudo tee rule is the only one that exists, so it is used.
     */
    private function writeFileViaSudo(string $path, string $content): bool
    {
        if (strncmp($path, '/persistent/', 12) === 0 && @file_put_contents($path, $content) !== false) {
            return true;
        }
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        // The command's output is discarded in the shell. Reading it back only
        // after writing deadlocks once the file passes the 64 KB pipe buffer.
        $tool = @is_file('/usr/local/share/fairtprm/root-write') ? '/usr/local/sbin/fairtprm-root-write' : '/usr/bin/tee';
        $proc = proc_open('sudo ' . $tool . ' ' . escapeshellarg($path) . ' >/dev/null', $descriptors, $pipes);
        if (!is_resource($proc)) {
            return false;
        }
        fwrite($pipes[0], $content);
        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($proc);
        return $exitCode === 0;
    }

    /**
     * Test Apache config validity without reloading.
     */
    private function apacheConfigTest(): bool
    {
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = proc_open('sudo /usr/sbin/apachectl configtest', $descriptors, $pipes);
        if (!is_resource($proc)) {
            return false;
        }
        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($proc);
        if ($exitCode !== 0) {
            error_log('LockdownService: Apache configtest failed: ' . $stderr);
        }
        return $exitCode === 0;
    }

    /**
     * Reload Apache to pick up config changes.
     */
    private function reloadApache(): bool
    {
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = proc_open('sudo /usr/sbin/apachectl graceful', $descriptors, $pipes);
        if (!is_resource($proc)) {
            return false;
        }
        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($proc);
        return $exitCode === 0;
    }

    private function getConfigValue(string $key, string $default = ''): string
    {
        return getAppConfig($key, $default);
    }

    private function setConfigValue(string $key, string $value): void
    {
        $this->db->query(
            "INSERT INTO app_config (config_key, config_value, description)
             VALUES (:key, :val, :desc)
             ON DUPLICATE KEY UPDATE config_value = :val2",
            [
                ':key'  => $key,
                ':val'  => $value,
                ':val2' => $value,
                ':desc' => "WAF lockdown: {$key}",
            ]
        );
        // Clear config cache
        getAppConfig('', null, true);
    }

    private function timestamp(): string
    {
        return date('Y-m-d H:i:s T');
    }
}
