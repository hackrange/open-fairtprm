<?php
// LockdownService: Block log ingest, WAF token check, exceptions, rule removal, import and export, log rotation. A
// trait of LockdownService: methods only; its constants and properties stay on the class.

trait LockdownServiceBlocks
{
    /**
     * Parse the Apache error log for ModSecurity "Access denied" entries and
     * insert any new ones into waf_block_events. Uses a file-offset bookmark
     * so we only read new lines on each call.
     */
    public function ingestBlockLog(): void
    {
        $logFile = '/var/log/apache2/error.log';
        if (!is_readable($logFile)) return;

        $bookmarkFile = '/tmp/.waf_block_ingest_offset';
        $lastOffset = 0;
        if (file_exists($bookmarkFile)) {
            $lastOffset = (int)file_get_contents($bookmarkFile);
        }

        $fileSize = filesize($logFile);
        // If the file shrank (log rotation), reset
        if ($fileSize < $lastOffset) {
            $lastOffset = 0;
        }
        if ($fileSize === $lastOffset) return; // nothing new

        $fh = fopen($logFile, 'r');
        if (!$fh) return;
        fseek($fh, $lastOffset);

        $newEntries = [];
        while (($line = fgets($fh)) !== false) {
            if (strpos($line, 'ModSecurity: Access denied') === false) continue;

            // Parse timestamp: [Thu Mar 05 17:55:57.681441 2026]
            if (!preg_match('/^\[(\w+ \w+ \d+ [\d:]+)[\.\d]* (\d{4})\]/', $line, $tsMatch)) continue;
            $blockedAt = date('Y-m-d H:i:s', strtotime($tsMatch[1] . ' ' . $tsMatch[2]));

            // Parse client IP: [client 1.2.3.4:0] or [client 1.2.3.4]
            $clientIp = '';
            if (preg_match('/\[client ([\d.]+)/', $line, $ipMatch)) {
                $clientIp = $ipMatch[1];
            }

            // Parse rule ID: [id "400026"]
            $ruleId = 0;
            if (preg_match('/\[id "(\d+)"\]/', $line, $idMatch)) {
                $ruleId = (int)$idMatch[1];
            }

            // Parse message: [msg "..."]
            $ruleMsg = '';
            if (preg_match('/\[msg "([^"]+)"\]/', $line, $msgMatch)) {
                $ruleMsg = $msgMatch[1];
            }

            // Parse URI: [uri "/admin.php"]
            $uri = '';
            if (preg_match('/\[uri "([^"]+)"\]/', $line, $uriMatch)) {
                $uri = $uriMatch[1];
            }

            // The rules log the method; lines of older rules fall back to a guess from the phase
            $method = 'GET';
            if (preg_match('/\[data "method=([A-Z]{1,10})"\]/', $line, $methodMatch)) {
                $method = $methodMatch[1];
            } elseif (preg_match('/phase (\d)/', $line, $phaseMatch)) {
                $method = ($phaseMatch[1] === '2') ? 'POST' : 'GET';
            }

            // Parse additional fields for detail view
            $tag = '';
            if (preg_match('/\[tag "([^"]+)"\]/', $line, $tagMatch)) {
                $tag = $tagMatch[1];
            }
            $hostname = '';
            if (preg_match('/\[hostname "([^"]+)"\]/', $line, $hostMatch)) {
                $hostname = $hostMatch[1];
            }
            $file = '';
            if (preg_match('/\[file "([^"]+)"\]/', $line, $fileMatch)) {
                $file = $fileMatch[1];
            }
            $matchDetail = '';
            if (preg_match('/Access denied with code \d+ \(phase \d\)\.\s*(.+?)\s*\[file/', $line, $detMatch)) {
                $matchDetail = $detMatch[1];
            }
            $uniqueId = '';
            if (preg_match('/\[unique_id "([^"]+)"\]/', $line, $uidMatch)) {
                $uniqueId = $uidMatch[1];
            }

            // Store extended details as JSON in request_headers column
            $details = json_encode([
                'tag' => $tag,
                'hostname' => $hostname,
                'file' => $file,
                'match_detail' => $matchDetail,
                'unique_id' => $uniqueId,
            ], JSON_UNESCAPED_SLASHES);

            $newEntries[] = [
                'blocked_at' => $blockedAt,
                'client_ip' => $clientIp,
                'uri' => $uri,
                'method' => $method,
                'rule_id' => $ruleId,
                'rule_message' => $ruleMsg,
                'details' => $details,
            ];
        }

        $newOffset = ftell($fh);
        fclose($fh);

        // Insert new entries (skip duplicates by unique_id or timestamp+ip+uri)
        foreach ($newEntries as $entry) {
            try {
                // Avoid duplicates: check if an entry with same timestamp+ip+uri+rule exists
                $existing = $this->db->fetchOne(
                    "SELECT id FROM waf_block_events WHERE blocked_at = :at AND client_ip = :ip AND uri = :uri AND rule_id = :rid LIMIT 1",
                    [':at' => $entry['blocked_at'], ':ip' => $entry['client_ip'], ':uri' => $entry['uri'], ':rid' => $entry['rule_id']]
                );
                if ($existing) continue;

                $this->db->query(
                    "INSERT INTO waf_block_events (blocked_at, client_ip, uri, method, rule_id, rule_message, request_headers, resolved)
                     VALUES (:at, :ip, :uri, :method, :rid, :msg, :details, 0)",
                    [
                        ':at' => $entry['blocked_at'],
                        ':ip' => $entry['client_ip'],
                        ':uri' => $entry['uri'],
                        ':method' => $entry['method'],
                        ':rid' => $entry['rule_id'],
                        ':msg' => $entry['rule_message'],
                        ':details' => $entry['details'] ?? null,
                    ]
                );
            } catch (\Exception $e) {
                // Skip individual insert failures
            }
        }

        // Save bookmark
        file_put_contents($bookmarkFile, (string)$newOffset);
    }

    /**
     * Add a manual exception (whitelist rule) for a blocked URI+method.
     */
    /**
     * SECURITY: a URI / method / pattern is only safe to embed inside a ModSecurity
     * rule operand if it contains none of  "  \  CR  LF  — any of those would break out
     * of the quoted operand or inject a new directive into the .conf that is written to
     * the live Apache config via `sudo tee`. Legitimate request URIs and HTTP methods
     * never contain these characters, so we reject (not escape) unsafe values.
     */
    private function isWafTokenSafe(string $value): bool
    {
        return !preg_match('/["\\\\\r\n]/', $value);
    }

    public function addException(string $uri, string $method, string $description = ''): bool
    {
        // SECURITY: reject values that could inject ModSecurity directives.
        if (!$this->isWafTokenSafe($uri) || !$this->isWafTokenSafe($method)) {
            return false;
        }

        // Check if this URI+method combination already has an active rule
        try {
            $existing = $this->db->fetchOne(
                "SELECT rule_id FROM waf_whitelist_rules WHERE uri_pattern = :uri AND method_pattern = :method AND is_active = 1",
                [':uri' => $uri, ':method' => $method]
            );
            if ($existing) {
                return true; // Already whitelisted, nothing to do
            }
        } catch (\Exception $e) {}

        // Rules added by hand have their own id range, which generating the whitelist never touches
        $nextId = self::RULE_ID_MANUAL;
        try {
            $row = $this->db->fetchOne("SELECT MAX(rule_id) AS max_id FROM waf_whitelist_rules WHERE rule_id < :b", [':b' => self::RULE_ID_BUILTIN]);
            $nextId = self::nextRuleId(max(self::RULE_ID_MANUAL - 1, (int)($row['max_id'] ?? 0)));
        } catch (\Exception $e) {}

        if ($nextId >= self::RULE_ID_BUILTIN) {
            return false; // No room for more rules
        }

        $ruleText = sprintf(
            'SecRule REQUEST_FILENAME "@streq %s" "id:%d,phase:1,pass,nolog,chain,setvar:TX.lockdown_allowed=1"' . "\n" .
            '    SecRule REQUEST_METHOD "@streq %s" ""',
            $uri,
            $nextId,
            $method
        );

        if (empty($description)) {
            $description = "Manual exception: {$method} {$uri}";
        }

        try {
            $this->db->query(
                "INSERT INTO waf_whitelist_rules (rule_id, uri_pattern, method_pattern, rule_text, description, is_auto_generated, is_active)
                 VALUES (:rid, :uri, :method, :text, :desc, 0, 1)
                 ON DUPLICATE KEY UPDATE rule_text = :text2, description = :desc2, is_active = 1",
                [
                    ':rid'    => $nextId,
                    ':uri'    => $uri,
                    ':method' => $method,
                    ':text'   => $ruleText,
                    ':desc'   => $description,
                    ':text2'  => $ruleText,
                    ':desc2'  => $description,
                ]
            );
        } catch (\Exception $e) {
            error_log('LockdownService::addException error: ' . $e->getMessage());
            return false;
        }

        // Mark related block events as resolved
        try {
            $this->db->query(
                "UPDATE waf_block_events SET resolved = 1 WHERE uri = :uri AND method = :method",
                [':uri' => $uri, ':method' => $method]
            );
        } catch (\Exception $e) {}

        // Rewrite the whitelist config and reload Apache
        $this->writeWhitelistConf();
        $this->reloadApache();

        return true;
    }

    /**
     * Remove a whitelist rule by rule_id.
     */
    public function removeRule(int $ruleId): bool
    {
        try {
            $this->db->query(
                "DELETE FROM waf_whitelist_rules WHERE rule_id = :rid",
                [':rid' => $ruleId]
            );
        } catch (\Exception $e) {
            return false;
        }

        $this->writeWhitelistConf();
        $this->reloadApache();

        return true;
    }

    /**
     * Clear all learned patterns (reset learning data).
     */
    public function clearLearnedPatterns(): bool
    {
        try {
            $this->db->query("DELETE FROM waf_learned_patterns");
            $this->db->query("DELETE FROM waf_learned_requests");
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get the current whitelist config file content for download.
     */
    public function getWhitelistContent(): string
    {
        $file = self::PERSISTENT_WHITELIST;
        if (file_exists($file)) {
            return file_get_contents($file) ?: '';
        }
        return '';
    }

    /**
     * Export all whitelist rules and learned patterns as a JSON structure.
     */
    public function exportRules(): array
    {
        $rules = [];
        $patterns = [];

        try {
            $rules = $this->db->fetchAll(
                "SELECT rule_id, uri_pattern, method_pattern, rule_text, description, is_auto_generated, is_active
                 FROM waf_whitelist_rules ORDER BY rule_id ASC"
            );
        } catch (\Exception $e) {}

        try {
            $patterns = $this->db->fetchAll(
                "SELECT uri, method, param_names, content_type, response_status, frequency, first_seen, last_seen
                 FROM waf_learned_patterns ORDER BY frequency DESC"
            );
        } catch (\Exception $e) {}

        return [
            'export_version' => 1,
            'exported_at'    => date('Y-m-d H:i:s T'),
            'waf_mode'       => $this->getConfigValue('waf_mode', 'disabled'),
            'rules'          => $rules,
            'patterns'       => $patterns,
        ];
    }

    /**
     * Import rules and patterns from an exported JSON structure.
     * Returns [rules_imported, patterns_imported] counts.
     */
    public function importRules(array $data): array
    {
        $rulesImported = 0;
        $patternsImported = 0;

        $importRules = $data['rules'] ?? [];
        $importPatterns = $data['patterns'] ?? [];

        foreach ($importRules as $rule) {
            $ruleId = (int)($rule['rule_id'] ?? 0);
            if ($ruleId < self::RULE_ID_START || $ruleId >= self::RULE_ID_BUILTIN
                || ($ruleId >= self::RULE_ID_GRC_LO && $ruleId <= self::RULE_ID_GRC_HI)) {
                continue;
            }

            // SECURITY: never trust the imported rule_text — it is written verbatim into
            // the live ModSecurity config. Rebuild it server-side from the (validated)
            // pattern fields so a tampered import file cannot inject arbitrary directives.
            $uriPattern = (string)($rule['uri_pattern'] ?? '');
            $methodPattern = (string)($rule['method_pattern'] ?? '*');
            if ($uriPattern === '' || !$this->isWafTokenSafe($uriPattern) || !$this->isWafTokenSafe($methodPattern)) {
                continue; // skip unsafe/malformed rule
            }
            $isPrefix = substr($uriPattern, -1) === '*';
            $matchUri = $isPrefix ? rtrim($uriPattern, '*') : $uriPattern;
            $uriOp = $isPrefix ? '@beginsWith' : '@streq';
            if ($methodPattern === '*') {
                $ruleText = sprintf(
                    'SecRule REQUEST_FILENAME "%s %s" "id:%d,phase:1,pass,nolog,setvar:TX.lockdown_allowed=1"',
                    $uriOp, $matchUri, $ruleId
                );
            } else {
                $ruleText = sprintf(
                    'SecRule REQUEST_FILENAME "%s %s" "id:%d,phase:1,pass,nolog,chain,setvar:TX.lockdown_allowed=1"' . "\n" .
                    '    SecRule REQUEST_METHOD "@streq %s" ""',
                    $uriOp, $matchUri, $ruleId, $methodPattern
                );
            }
            $desc = str_replace(["\r", "\n"], ' ', (string)($rule['description'] ?? ''));

            try {
                $this->db->query(
                    "INSERT INTO waf_whitelist_rules (rule_id, uri_pattern, method_pattern, rule_text, description, is_auto_generated, is_active)
                     VALUES (:rid, :uri, :method, :text, :desc, :auto, :active)
                     ON DUPLICATE KEY UPDATE
                         uri_pattern = :uri2, method_pattern = :method2, rule_text = :text2,
                         description = :desc2, is_auto_generated = :auto2, is_active = :active2",
                    [
                        ':rid'     => $ruleId,
                        ':uri'     => $uriPattern,
                        ':method'  => $methodPattern,
                        ':text'    => $ruleText,
                        ':desc'    => $desc,
                        ':auto'    => (int)($rule['is_auto_generated'] ?? 1),
                        ':active'  => (int)($rule['is_active'] ?? 1),
                        ':uri2'    => $uriPattern,
                        ':method2' => $methodPattern,
                        ':text2'   => $ruleText,
                        ':desc2'   => $desc,
                        ':auto2'   => (int)($rule['is_auto_generated'] ?? 1),
                        ':active2' => (int)($rule['is_active'] ?? 1),
                    ]
                );
                $rulesImported++;
            } catch (\Exception $e) {
                error_log('LockdownService::importRules rule error: ' . $e->getMessage());
            }
        }

        foreach ($importPatterns as $p) {
            $uri = $p['uri'] ?? '';
            if (empty($uri)) {
                continue;
            }
            try {
                $this->db->query(
                    "INSERT INTO waf_learned_patterns (uri, method, param_names, content_type, response_status, frequency, first_seen, last_seen)
                     VALUES (:uri, :method, :params, :ct, :status, :freq, :first, :last)
                     ON DUPLICATE KEY UPDATE
                         frequency = frequency + :freq2,
                         last_seen = GREATEST(last_seen, :last2),
                         first_seen = LEAST(first_seen, :first2),
                         param_names = IF(LENGTH(:params2) > LENGTH(param_names), :params3, param_names)",
                    [
                        ':uri'     => substr($uri, 0, 500),
                        ':method'  => $p['method'] ?? 'GET',
                        ':params'  => $p['param_names'] ?? '[]',
                        ':ct'      => substr($p['content_type'] ?? '', 0, 200),
                        ':status'  => (int)($p['response_status'] ?? 200),
                        ':freq'    => max(1, (int)($p['frequency'] ?? 1)),
                        ':first'   => $p['first_seen'] ?? date('Y-m-d H:i:s'),
                        ':last'    => $p['last_seen'] ?? date('Y-m-d H:i:s'),
                        ':freq2'   => max(1, (int)($p['frequency'] ?? 1)),
                        ':last2'   => $p['last_seen'] ?? date('Y-m-d H:i:s'),
                        ':first2'  => $p['first_seen'] ?? date('Y-m-d H:i:s'),
                        ':params2' => $p['param_names'] ?? '[]',
                        ':params3' => $p['param_names'] ?? '[]',
                    ]
                );
                $patternsImported++;
            } catch (\Exception $e) {
                error_log('LockdownService::importRules pattern error: ' . $e->getMessage());
            }
        }

        // Rewrite the whitelist config if rules were imported
        if ($rulesImported > 0) {
            $this->writeWhitelistConf();
        }

        return [$rulesImported, $patternsImported];
    }

    /**
     * Rotate audit log if it exceeds the configured maximum size.
     */
    public function rotateAuditLog(): bool
    {
        $maxMb = (int)$this->getConfigValue('waf_audit_log_max_mb', '100');
        $logFile = self::AUDIT_LOG;

        if (!file_exists($logFile)) {
            return false;
        }

        $sizeMb = filesize($logFile) / (1024 * 1024);
        if ($sizeMb < $maxMb) {
            return false; // No rotation needed
        }

        // Truncate the log
        return $this->writeFileViaSudo($logFile, '');
    }
}
