<?php
// LockdownService: Learning mode: audit log ingest, whitelist rule generation, learned patterns, recent blocks. A trait
// of LockdownService: methods only; its constants and properties stay on the class.

trait LockdownServiceLearning
{
    /**
     * Parse the ModSecurity audit log and ingest patterns into the database.
     * Returns the number of patterns ingested.
     *
     * ModSecurity 2.9.x (libapache2-mod-security2) uses Serial audit log
     * format with section markers like --boundary-A--, --boundary-B--, etc.
     * Section B = request headers, Section F = response headers.
     */
    public function ingestAuditLog(): int
    {
        $logFile = self::AUDIT_LOG;
        if (!file_exists($logFile) || filesize($logFile) === 0) {
            return 0;
        }

        $content = file_get_contents($logFile);
        if ($content === false || $content === '') {
            return 0;
        }

        // Split into individual audit entries by the Z-section (end marker)
        // Each entry ends with --boundary-Z--
        $entries = preg_split('/^--[a-f0-9]+-Z--\s*$/m', $content);

        $count = 0;

        foreach ($entries as $entry) {
            $entry = trim($entry);
            if (empty($entry)) {
                continue;
            }

            // Detect the boundary ID for this entry (e.g., "faff6a55")
            if (!preg_match('/^--([a-f0-9]+)-A--/m', $entry, $bm)) {
                continue;
            }
            $bid = $bm[1];

            // Extract Section B (request headers)
            $sectionB = $this->extractSerialSection($entry, $bid, 'B');
            if (empty($sectionB)) {
                continue;
            }

            // First line of Section B is the request line: "GET /path HTTP/1.1"
            $bLines = explode("\n", $sectionB);
            $requestLine = trim($bLines[0] ?? '');
            $requestParts = explode(' ', $requestLine, 3);
            $method = strtoupper($requestParts[0] ?? 'GET');
            $rawUri = $requestParts[1] ?? '';

            if (empty($rawUri)) {
                continue;
            }

            // Extract headers from Section B
            $contentType = '';
            $xRealIp = '';
            $xForwardedFor = '';
            $userAgent = '';
            foreach ($bLines as $headerLine) {
                $headerLine = trim($headerLine);
                if (stripos($headerLine, 'Content-Type:') === 0) {
                    $contentType = trim(substr($headerLine, 13));
                } elseif (stripos($headerLine, 'X-Real-IP:') === 0) {
                    $xRealIp = trim(substr($headerLine, 10));
                } elseif (stripos($headerLine, 'X-Forwarded-For:') === 0) {
                    $xForwardedFor = trim(substr($headerLine, 16));
                } elseif (stripos($headerLine, 'User-Agent:') === 0) {
                    $userAgent = trim(substr($headerLine, 11));
                }
            }

            // Determine client IP: prefer the first (leftmost) IP in
            // X-Forwarded-For (original client), then X-Real-IP, then
            // source IP from Section A.  The leftmost X-Forwarded-For
            // entry is the true visitor; X-Real-IP is often an
            // intermediate proxy.
            $clientIp = '';
            if (!empty($xForwardedFor)) {
                $clientIp = trim(explode(',', $xForwardedFor)[0]);
            }
            if (empty($clientIp) && !empty($xRealIp)) {
                $clientIp = $xRealIp;
            }
            if (empty($clientIp)) {
                $sectionA = $this->extractSerialSection($entry, $bid, 'A');
                if (preg_match('/\]\s+\S+\s+([\d.]+)\s/', $sectionA, $am)) {
                    $clientIp = $am[1];
                }
            }

            // Extract Section F (response headers) for status code
            $sectionF = $this->extractSerialSection($entry, $bid, 'F');
            $responseStatus = 200;
            if (!empty($sectionF)) {
                $fLines = explode("\n", $sectionF);
                $statusLine = trim($fLines[0] ?? '');
                // Parse "HTTP/1.1 200 OK"
                if (preg_match('/^HTTP\/[\d.]+ (\d+)/', $statusLine, $sm)) {
                    $responseStatus = (int)$sm[1];
                }
            }

            // Only learn from successful responses (2xx/3xx)
            if ($responseStatus >= 400) {
                continue;
            }

            // Strip query string from URI, but capture it for param extraction
            $queryString = '';
            $uri = $rawUri;
            if (str_contains($rawUri, '?')) {
                $uri = strtok($rawUri, '?');
                $queryString = substr($rawUri, strlen($uri) + 1);
            }

            // Extract parameter names from query string
            $paramNames = [];
            if (!empty($queryString)) {
                parse_str($queryString, $params);
                $paramNames = array_keys($params);
            }

            // Truncate content type to base (strip charset etc.)
            if (str_contains($contentType, ';')) {
                $contentType = trim(strtok($contentType, ';'));
            }

            $paramNamesJson = !empty($paramNames) ? json_encode(array_values(array_unique($paramNames))) : '[]';

            try {
                $this->db->query(
                    "INSERT INTO waf_learned_patterns (uri, method, param_names, content_type, response_status, frequency, first_seen, last_seen)
                     VALUES (:uri, :method, :params, :ct, :status, 1, NOW(), NOW())
                     ON DUPLICATE KEY UPDATE
                         frequency = frequency + 1,
                         last_seen = NOW(),
                         param_names = IF(LENGTH(:params2) > LENGTH(param_names), :params3, param_names),
                         response_status = :status2",
                    [
                        ':uri'     => substr($uri, 0, 500),
                        ':method'  => $method,
                        ':params'  => $paramNamesJson,
                        ':ct'      => substr($contentType, 0, 200),
                        ':status'  => $responseStatus,
                        ':params2' => $paramNamesJson,
                        ':params3' => $paramNamesJson,
                        ':status2' => $responseStatus,
                    ]
                );
                $count++;
            } catch (\Exception $e) {
                error_log('LockdownService::ingestAuditLog error: ' . $e->getMessage());
            }

            // Store individual request for drill-down
            try {
                // Extract timestamp from Section A: [01/Mar/2026:17:33:18.380161 +0000]
                $requestAt = date('Y-m-d H:i:s');
                $sectionA = $this->extractSerialSection($entry, $bid, 'A');
                if (preg_match('/\[(\d{2})\/(\w{3})\/(\d{4}):(\d{2}:\d{2}:\d{2})/', $sectionA, $tm)) {
                    $parsed = strtotime("{$tm[1]} {$tm[2]} {$tm[3]} {$tm[4]}");
                    if ($parsed) {
                        $requestAt = date('Y-m-d H:i:s', $parsed);
                    }
                }
                $this->db->query(
                    "INSERT INTO waf_learned_requests (uri, method, client_ip, user_agent, query_string, content_type, response_status, request_at)
                     VALUES (:uri, :method, :ip, :ua, :qs, :ct, :status, :rat)",
                    [
                        ':uri'    => substr($uri, 0, 500),
                        ':method' => $method,
                        ':ip'     => substr($clientIp, 0, 45),
                        ':ua'     => substr($userAgent, 0, 500),
                        ':qs'     => $queryString ?: null,
                        ':ct'     => substr($contentType, 0, 200),
                        ':status' => $responseStatus,
                        ':rat'    => $requestAt,
                    ]
                );
            } catch (\Exception $e) {
                error_log('LockdownService::ingestAuditLog request insert error: ' . $e->getMessage());
            }
        }

        // Rotate the audit log after ingestion (truncate it)
        $this->writeFileViaSudo($logFile, '');

        // Graceful restart so ModSecurity re-opens the fresh log file
        $this->reloadApache();

        return $count;
    }

    /**
     * Extract a section from a ModSecurity Serial audit log entry.
     * Sections are delimited by --boundary-LETTER-- markers.
     */
    private function extractSerialSection(string $entry, string $boundary, string $section): string
    {
        $startMarker = "--{$boundary}-{$section}--";
        $startPos = strpos($entry, $startMarker);
        if ($startPos === false) {
            return '';
        }

        $startPos += strlen($startMarker);
        // Find the next section marker
        $nextMarker = "--{$boundary}-";
        $endPos = strpos($entry, $nextMarker, $startPos);
        if ($endPos === false) {
            return trim(substr($entry, $startPos));
        }

        return trim(substr($entry, $startPos, $endPos - $startPos));
    }

    /**
     * Generate whitelist rules from learned patterns.
     * Returns the number of rules generated.
     */
    public function generateWhitelistRules(): int
    {
        // Clear existing auto-generated rules
        try {
            $this->db->query("DELETE FROM waf_whitelist_rules WHERE is_auto_generated = 1");
        } catch (\Exception $e) {
            error_log('LockdownService: failed to clear old rules: ' . $e->getMessage());
        }

        $rules = [];
        $seenPaths = []; // Track URI patterns to prevent duplicates

        // Rules added by hand stay: their ids are not reused and their pages need no second rule.
        $taken = [];
        try {
            foreach ($this->db->fetchAll('SELECT rule_id, uri_pattern, method_pattern, is_active FROM waf_whitelist_rules') as $r) {
                $taken[(int)$r['rule_id']] = true;
                if ((int)$r['is_active'] === 1) {
                    $seenPaths[$r['uri_pattern'] . '|' . $r['method_pattern']] = true;
                }
            }
        } catch (\Exception $e) {
            error_log('LockdownService: could not read the manual rules, nothing generated: ' . $e->getMessage());
            return 0;
        }
        $next = static function (int $id) use ($taken): int {
            do { $id = self::nextRuleId($id); } while (isset($taken[$id]));
            return $id;
        };
        $ruleId = $next(self::RULE_ID_START - 1);

        // 1. Hardcoded safe exact paths (deduplicated)
        foreach (array_unique(self::SAFE_PATHS) as $path) {
            if (isset($seenPaths[$path . '|*'])) {
                continue;
            }
            $seenPaths[$path . '|*'] = true;
            $ruleText = sprintf(
                'SecRule REQUEST_FILENAME "@streq %s" "id:%d,phase:1,pass,nolog,setvar:TX.lockdown_allowed=1"',
                $path,
                $ruleId
            );
            $rules[] = [
                'rule_id'     => $ruleId,
                'uri_pattern' => $path,
                'method_pattern' => '*',
                'rule_text'   => $ruleText,
                'description' => "Safe path: {$path}",
                'is_auto'     => 1,
            ];
            $ruleId = $next($ruleId);
        }

        // 2. Hardcoded safe path prefixes (deduplicated)
        foreach (array_unique(self::SAFE_PREFIXES) as $prefix) {
            $key = $prefix . '*|*';
            if (isset($seenPaths[$key])) {
                continue;
            }
            $seenPaths[$key] = true;
            $ruleText = sprintf(
                'SecRule REQUEST_FILENAME "@beginsWith %s" "id:%d,phase:1,pass,nolog,setvar:TX.lockdown_allowed=1"',
                $prefix,
                $ruleId
            );
            $rules[] = [
                'rule_id'     => $ruleId,
                'uri_pattern' => $prefix . '*',
                'method_pattern' => '*',
                'rule_text'   => $ruleText,
                'description' => "Safe prefix: {$prefix}",
                'is_auto'     => 1,
            ];
            $ruleId = $next($ruleId);
        }

        // 3. Learned patterns from traffic observation
        try {
            $patterns = $this->db->fetchAll(
                "SELECT uri, method, param_names, content_type, frequency
                 FROM waf_learned_patterns
                 ORDER BY frequency DESC"
            );
        } catch (\Exception $e) {
            $patterns = [];
        }

        foreach ($patterns as $pattern) {
            $uri = $pattern['uri'];
            $method = $pattern['method'];

            // SECURITY: learned patterns originate from raw HTTP request lines (a
            // network-reachable, attacker-influenced source). Never emit one that could
            // break out of the rule operand / inject a directive — skip it entirely.
            if (!$this->isWafTokenSafe($uri) || !$this->isWafTokenSafe($method)) {
                continue;
            }

            // Skip if already covered by safe paths or seen as a duplicate
            if ($this->isSafePath($uri)) {
                continue;
            }
            $key = $uri . '|' . $method;
            if (isset($seenPaths[$key])) {
                continue;
            }
            $seenPaths[$key] = true;

            // Build chained rule: URI match + method match
            $ruleText = sprintf(
                'SecRule REQUEST_FILENAME "@streq %s" "id:%d,phase:1,pass,nolog,chain,setvar:TX.lockdown_allowed=1"' . "\n" .
                '    SecRule REQUEST_METHOD "@streq %s" ""',
                $uri,
                $ruleId,
                $method
            );

            $rules[] = [
                'rule_id'     => $ruleId,
                'uri_pattern' => $uri,
                'method_pattern' => $method,
                'rule_text'   => $ruleText,
                'description' => "Learned: {$method} {$uri} (freq: {$pattern['frequency']})",
                'is_auto'     => 1,
            ];
            $ruleId = $next($ruleId);

            // Stay within the rule ID range
            if ($ruleId >= self::RULE_ID_MANUAL) {
                break;
            }
        }

        // Insert rules into the database
        foreach ($rules as $rule) {
            try {
                $this->db->query(
                    "INSERT INTO waf_whitelist_rules (rule_id, uri_pattern, method_pattern, rule_text, description, is_auto_generated, is_active)
                     VALUES (:rid, :uri, :method, :text, :desc, :auto, 1)
                     ON DUPLICATE KEY UPDATE
                         uri_pattern = :uri2, method_pattern = :method2, rule_text = :text2,
                         description = :desc2, is_auto_generated = :auto2, is_active = 1",
                    [
                        ':rid'     => $rule['rule_id'],
                        ':uri'     => $rule['uri_pattern'],
                        ':method'  => $rule['method_pattern'],
                        ':text'    => $rule['rule_text'],
                        ':desc'    => $rule['description'],
                        ':auto'    => $rule['is_auto'],
                        ':uri2'    => $rule['uri_pattern'],
                        ':method2' => $rule['method_pattern'],
                        ':text2'   => $rule['rule_text'],
                        ':desc2'   => $rule['description'],
                        ':auto2'   => $rule['is_auto'],
                    ]
                );
            } catch (\Exception $e) {
                error_log('LockdownService: failed to insert rule ' . $rule['rule_id'] . ': ' . $e->getMessage());
            }
        }

        // Write the whitelist config file
        $this->writeWhitelistConf();

        return count($rules);
    }

    /**
     * Get learned patterns for display in the admin UI.
     * Optionally filter to only patterns seen from a specific client IP.
     */
    public function getLearnedPatterns(int $limit = 500, string $ipFilter = ''): array
    {
        try {
            if ($ipFilter !== '') {
                // When filtering by IP, aggregate from waf_learned_requests
                return $this->db->fetchAll(
                    "SELECT r.uri, r.method,
                            COALESCE(p.param_names, '[]') AS param_names,
                            r.content_type, r.response_status,
                            COUNT(*) AS frequency,
                            MIN(r.request_at) AS first_seen,
                            MAX(r.request_at) AS last_seen
                     FROM waf_learned_requests r
                     LEFT JOIN waf_learned_patterns p ON p.uri = r.uri AND p.method = r.method
                     WHERE r.client_ip = :ip
                     GROUP BY r.uri, r.method, r.content_type, r.response_status
                     ORDER BY frequency DESC
                     LIMIT :limit",
                    [':ip' => $ipFilter, ':limit' => $limit]
                );
            }
            return $this->db->fetchAll(
                "SELECT uri, method, param_names, content_type, response_status, frequency, first_seen, last_seen
                 FROM waf_learned_patterns
                 ORDER BY frequency DESC
                 LIMIT :limit",
                [':limit' => $limit]
            );
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get individual requests for a specific pattern (URI + method).
     */
    public function getRequestsForPattern(string $uri, string $method, string $ipFilter = '', int $limit = 500): array
    {
        try {
            $sql = "SELECT id, uri, method, client_ip, user_agent, query_string, content_type, response_status, request_at
                    FROM waf_learned_requests
                    WHERE uri = :uri AND method = :method";
            $params = [':uri' => $uri, ':method' => $method];

            if ($ipFilter !== '') {
                $sql .= " AND client_ip = :ip";
                $params[':ip'] = $ipFilter;
            }

            $sql .= " ORDER BY request_at DESC LIMIT :limit";
            $params[':limit'] = $limit;

            return $this->db->fetchAll($sql, $params);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get all distinct client IPs from learned requests.
     */
    public function getDistinctClientIPs(): array
    {
        try {
            $rows = $this->db->fetchAll(
                "SELECT client_ip, COUNT(*) AS cnt
                 FROM waf_learned_requests
                 WHERE client_ip != ''
                 GROUP BY client_ip
                 ORDER BY cnt DESC"
            );
            return $rows;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get active whitelist rules for display.
     */
    public function getWhitelistRules(): array
    {
        try {
            return $this->db->fetchAll(
                "SELECT rule_id, uri_pattern, method_pattern, rule_text, description, is_auto_generated, is_active, created_at
                 FROM waf_whitelist_rules
                 ORDER BY rule_id ASC"
            );
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get recent block events for display.
     */
    public function getRecentBlocks(int $limit = 50): array
    {
        // Ingest any new blocks from the Apache error log first
        $this->ingestBlockLog();

        try {
            $sql = "SELECT id, blocked_at, client_ip, uri, method, rule_id, rule_message, user_agent, request_headers, resolved
                    FROM waf_block_events
                    ORDER BY blocked_at DESC";
            if ($limit > 0) {
                $sql .= " LIMIT :limit";
                return $this->db->fetchAll($sql, [':limit' => $limit]);
            }
            return $this->db->fetchAll($sql);
        } catch (\Exception $e) {
            return [];
        }
    }
}
