<?php
// LockdownService: Scanner blocking: the setting and the generated detection config. A trait of LockdownService:
// methods only; its constants and properties stay on the class.

trait LockdownServiceScanner
{
    /**
     * Check if automated scanner blocking is enabled.
     */
    public function isScannerBlockingEnabled(): bool
    {
        return $this->getConfigValue('waf_scanner_blocking', '0') === '1';
    }

    /** Turn automated scanner blocking on or off. Rate limiting and trusted IPs keep their own settings. */
    public function setScannerBlocking(bool $enabled): bool
    {
        return $this->applyProtectionSettings(['waf_scanner_blocking' => $enabled ? '1' : '0']);
    }

    /**
     * What the live firewall files really enforce, read back from disk (the settings only say what was asked for).
     * engine: On, DetectionOnly (logs, blocks nothing), Off, or '' when the file cannot be read.
     */
    public function getActiveProtection(): array
    {
        $conf = (string)@file_get_contents(self::SCANNER_CONF);
        $engine = preg_match('/^SecRuleEngine\s+(\w+)/m', (string)@file_get_contents(self::MODSEC_CONF), $m) ? $m[1] : '';
        $scanner = str_contains($conf, '"id:400001,');
        $rate = str_contains($conf, '"id:400062,');
        return [
            'engine'     => $engine,
            'scanner'    => $scanner,
            'rate_limit' => $rate,
            'in_sync'    => $scanner === $this->isScannerBlockingEnabled()
                            && $rate === $this->getRateLimitSettings()['enabled'],
        ];
    }

    /**
     * Build the ModSecurity scanner-detection.conf content.
     * Three independent parts share the file: trusted IPs, scanner and attack rules, rate limiting. Each is written
     * only when its own setting says so; the entrypoint rebuilds the file from here at every start.
     * Rules use IDs 400001–400099 and run in phase:1/phase:2 before whitelist
     * evaluation. Covers scanner UA detection, SQL/code injection, SSTI, XSS,
     * path traversal, OAST callbacks, recon probes, and fuzzed input.
     */
    private function buildScannerDetectionConf(): string
    {
        $scannerAgents = implode('|', [
            'Burp Suite', 'BurpSuite',
            'Nikto',
            'sqlmap',
            'OWASP ZAP', 'ZAP',
            'Nmap', 'Nmap Scripting Engine',
            'Acunetix',
            'Nessus',
            'w3af',
            'Arachni',
            'Skipfish',
            'Wapiti',
            'DirBuster', 'Dirbuster',
            'Gobuster',
            'ffuf',
            'Nuclei', 'nuclei',
            'httpx',
            'Masscan', 'masscan',
            'OpenVAS',
            'Qualys',
            'WPScan',
            'Commix',
            'XSStrike',
            'Hydra',
            'Medusa',
        ]);

        // Build IP whitelist skip rules
        $ipWhitelistBlock = '';
        try {
            $ips = $this->db->fetchAll("SELECT ip_address FROM waf_ip_whitelist ORDER BY id ASC");
            if (!empty($ips)) {
                $ipWhitelistBlock .= "# ── SECTION 0: IP Whitelist (skip all rules for trusted IPs) ───────────\n\n";
                foreach ($ips as $idx => $row) {
                    $ruleId = 399900 + $idx;
                    if ($ruleId > 399999) break; // the next ids belong to the scanner rules
                    if (!self::isIpOrRange((string)$row['ip_address'])) continue;
                    $ipEsc = addcslashes($row['ip_address'], '"\\');
                    $ipWhitelistBlock .= "SecRule REMOTE_ADDR \"@ipMatch {$ipEsc}\" \\\n";
                    $ipWhitelistBlock .= "    \"id:{$ruleId},phase:1,allow,nolog,msg:'IP whitelist: {$ipEsc}'\"\n\n";
                }
            }
        } catch (\Exception $e) {
            // Table may not exist yet
        }

        // Build rate limiting rules
        $rateLimitBlock = '';
        $rl = $this->getRateLimitSettings();
        if ($rl['enabled']) {
            $rateLimitBlock = <<<RL

# ── SECTION 10: Rate Limiting ─────────────────────────────────────────────
# Tracks requests per IP using ModSecurity IP collections.
# Threshold: {$rl['requests']} requests per {$rl['period']}s, block for {$rl['block_duration']}s

# Initialize IP collection and increment request counter
SecAction "id:400060,phase:1,nolog,pass,initcol:ip=%{REMOTE_ADDR},setvar:ip.req_count=+1,expirevar:ip.req_count={$rl['period']}"

# If already flagged as blocked, deny immediately
SecRule IP:blocked "@eq 1" \
    "id:400061,phase:1,deny,status:429,log,msg:'Rate limit: IP temporarily blocked',tag:'rate-limit'"

# If request count exceeds threshold, flag IP as blocked and deny
SecRule IP:req_count "@gt {$rl['requests']}" \
    "id:400062,phase:1,deny,status:429,log,msg:'Rate limit exceeded: %{ip.req_count} requests in {$rl['period']}s',tag:'rate-limit',setvar:ip.blocked=1,expirevar:ip.blocked={$rl['block_duration']},setvar:ip.req_count=0"

RL;
        }

        $head = <<<CONF
# =============================================================================
# Open TPRM - Automated Scanner & Attack Detection Rules
# Managed by Admin > Maintenance > Lockdown > Scanner Blocking
# =============================================================================
# Rule ID range: 399900-400099 (separate from whitelist 500000-599999)
# These rules run in phase:1/phase:2 BEFORE whitelist evaluation, so attacks
# are blocked immediately regardless of whether the path is whitelisted.
# Last updated: {$this->timestamp()}
# =============================================================================

{$ipWhitelistBlock}
CONF;
        $scannerBlock = !$this->isScannerBlockingEnabled()
            ? "# Scanner and attack rules are switched off (Admin > Maintenance > Lockdown).\n"
            : <<<CONF
# ── SECTION 1: Known Scanner Fingerprints ─────────────────────────────────

# Rule 400001: Block known scanner User-Agent strings
SecRule REQUEST_HEADERS:User-Agent "@rx (?i)({$scannerAgents})" \
    "id:400001,phase:1,deny,status:403,log,msg:'Scanner detected: known scanner User-Agent',tag:'scanner-detection'"

# Rule 400002: Block requests with missing User-Agent
SecRule &REQUEST_HEADERS:User-Agent "@eq 0" \
    "id:400002,phase:1,deny,status:403,log,msg:'Scanner detected: missing User-Agent header',tag:'scanner-detection'"

# Rule 400003: Block requests with empty User-Agent
SecRule REQUEST_HEADERS:User-Agent "@streq " \
    "id:400003,phase:1,deny,status:403,log,msg:'Scanner detected: empty User-Agent header',tag:'scanner-detection'"

# Rule 400004: Block requests with scanner-specific headers
SecRule REQUEST_HEADERS_NAMES "@rx (?i)^(X-Scanner|X-Burp-|X-ZAP-)" \
    "id:400004,phase:1,deny,status:403,log,msg:'Scanner detected: scanner-specific header present',tag:'scanner-detection'"

# Rule 400005: Block fuzzed User-Agents (valid browser UA with random suffix appended)
# Scanners append random tokens to real UAs for tracking; real browsers never do this.
SecRule REQUEST_HEADERS:User-Agent "@rx Safari/[\d.]+\s+[a-z0-9]{6,}" \
    "id:400005,phase:1,deny,status:403,log,msg:'Scanner detected: fuzzed User-Agent suffix',tag:'scanner-detection'"

# Rule 400006: Block template injection / SSTI payloads in User-Agent
SecRule REQUEST_HEADERS:User-Agent "@rx [\$%]\{\{|\\\\z\x60z" \
    "id:400006,phase:1,deny,status:403,log,msg:'Scanner detected: SSTI payload in User-Agent',tag:'scanner-detection'"


# ── SECTION 2: SQL Injection ──────────────────────────────────────────────

# Rule 400010: SQL injection in URI path (time-based blind: sleep, waitfor, pg_sleep)
SecRule REQUEST_URI "@rx (?i)(?:sleep\(|waitfor\s+delay|pg_sleep\(|benchmark\()" \
    "id:400010,phase:1,deny,status:403,log,msg:'SQLi detected: time-based blind injection in URI',tag:'attack-sqli',t:none,t:urlDecodeUni,t:lowercase"

# Rule 400011: SQL injection in URI path (UNION-based, error-based)
SecRule REQUEST_URI "@rx (?i)(?:union\s+(?:all\s+)?select|select\s.*from\s|insert\s+into|drop\s+table|alter\s+table|delete\s+from)" \
    "id:400011,phase:1,deny,status:403,log,msg:'SQLi detected: SQL statement in URI',tag:'attack-sqli',t:none,t:urlDecodeUni,t:lowercase"

# Rule 400012: SQL injection in query string
SecRule QUERY_STRING "@rx (?i)(?:sleep\(|waitfor\s+delay|pg_sleep\(|union\s+(?:all\s+)?select|select\s.*from\s)" \
    "id:400012,phase:1,deny,status:403,log,msg:'SQLi detected: injection payload in query string',tag:'attack-sqli',t:none,t:urlDecodeUni,t:lowercase"

# Rule 400013: SQL injection in POST body
SecRule REQUEST_BODY "@rx (?i)(?:sleep\(|waitfor\s+delay|pg_sleep\(|union\s+(?:all\s+)?select|;\s*drop\s+table|;\s*delete\s+from)" \
    "id:400013,phase:2,deny,status:403,log,msg:'SQLi detected: injection payload in POST body',tag:'attack-sqli',t:none,t:urlDecodeUni,t:lowercase"

# Rule 400014: SQL comment/terminator probing in parameters
# Matches SQL-style comments only when preceded by typical injection closers (' " ) or digits)
SecRule ARGS "@rx (?:['\")0-9])\s*(?:--|#|/\*)\s*$" \
    "id:400014,phase:2,deny,status:403,log,msg:'SQLi detected: SQL comment terminator in parameter',tag:'attack-sqli',t:none,t:urlDecodeUni,chain"
SecRule REQUEST_URI "@rx \.php" ""


# ── SECTION 3: Code Injection / RCE ──────────────────────────────────────

# Rule 400020: Python code injection (eval/compile/exec/import)
SecRule REQUEST_URI "@rx (?i)(?:eval\(|compile\(|exec\(|import\s+os|__import__)" \
    "id:400020,phase:1,deny,status:403,log,msg:'RCE detected: Python code injection in URI',tag:'attack-rce',t:none,t:urlDecodeUni,t:lowercase"

# Rule 400021: OS command injection patterns
SecRule REQUEST_URI "@rx (?:;\s*(?:cat|ls|id|whoami|uname|curl|wget|nc|bash|sh)\s|(?:\||\x60)(?:cat|ls|id|whoami|curl|wget))" \
    "id:400021,phase:1,deny,status:403,log,msg:'RCE detected: OS command injection in URI',tag:'attack-rce',t:none,t:urlDecodeUni"

# Rule 400028: an email template may read "Vendor&nbsp;id" or "passport; id card", which rule 400022 takes for a
# shell command. Only saves and resets on the email template form are let past that one rule. The ctl action sits
# on the last rule of the chain, so it runs only when both conditions hold.
SecRule REQUEST_FILENAME "@streq /admin.php" \
    "id:400028,phase:2,pass,nolog,t:none,chain"
    SecRule ARGS_POST_NAMES "@rx ^(?:update|reset)_email_template$" \
        "t:none,ctl:ruleRemoveById=400022"

# Rule 400022: OS command injection in POST body
SecRule REQUEST_BODY "@rx (?:;\s*(?:cat|ls|id|whoami|uname|curl|wget|nc|bash|sh)\b|(?:\||\x60)(?:cat|ls|id|whoami|curl|wget))" \
    "id:400022,phase:2,deny,status:403,log,msg:'RCE detected: OS command injection in POST body',tag:'attack-rce',t:none,t:urlDecodeUni"


# ── SECTION 4: Template Injection / SSTI ──────────────────────────────────

# Rule 400024: Exempt the admin panel from the POST-body SSTI and XSS content
# rules. /admin.php is authenticated and CSRF-protected, and the email template
# editor (admin.php?section=email) legitimately authors HTML email bodies that
# contain {{placeholder}} markers (e.g. {{vendor_name}}, {{assessment_url}} — the
# SSTI signature, rule 400026) and arbitrary HTML markup / event-handler
# attributes (the XSS signature, rule 400031). Unauthenticated requests never
# reach an admin POST handler (they are redirected to login), so these body rules
# only ever gate trusted admin input here.
#
# Two correctness notes — do not "tighten" this back into either broken form:
#  1. Matched via REQUEST_FILENAME, NOT REQUEST_URI. REQUEST_URI includes the
#     query string (e.g. ?section=email), so "@streq /admin.php" against
#     REQUEST_URI never matches a real admin request and the exemption silently
#     fails. This was the original bug behind the email-template-save 403.
#     REQUEST_FILENAME holds the path only — the same convention rule 400041 uses.
#  2. ctl:ruleRemoveById CANNOT be scoped with a chain (e.g. to section=email).
#     A ctl action on a chain starter executes the moment the starter matches,
#     before the chained conditions are evaluated, so the removal applies to all
#     of /admin.php regardless of any chained ARGS:section test. The exemption is
#     therefore panel-wide by necessity, which also matches the original intent.
SecRule REQUEST_FILENAME "@streq /admin.php" \
    "id:400024,phase:1,pass,nolog,ctl:ruleRemoveById=400026,ctl:ruleRemoveById=400031"

# Rule 400027: Exempt the procurement update API from SSTI POST-body detection.
# Procurement status-note free text may legitimately contain template-style
# markers like {{ }} that would otherwise trigger rule 400026. Uses
# REQUEST_FILENAME so a future query string cannot defeat the comparison.
SecRule REQUEST_FILENAME "@streq /api/procurement-update-save.php" \
    "id:400027,phase:1,pass,nolog,ctl:ruleRemoveById=400026"

# Rule 400025: SSTI payloads in URI, query string, or POST body
SecRule REQUEST_URI|QUERY_STRING "@rx [\$%]\{\{|#\{.*\}|\{\{.*\}\}|\{%.*%\}" \
    "id:400025,phase:1,deny,status:403,log,msg:'SSTI detected: template expression in request',tag:'attack-ssti',t:none,t:urlDecodeUni"

# Rule 400026: SSTI payloads in POST body
SecRule REQUEST_BODY "@rx [\$%]\{\{|#\{.*\}|\{\{.*\}\}|\{%.*%\}" \
    "id:400026,phase:2,deny,status:403,log,msg:'SSTI detected: template expression in POST body',tag:'attack-ssti',t:none,t:urlDecodeUni"


# ── SECTION 5: XSS ───────────────────────────────────────────────────────

# Rule 400030: Reflected XSS via script tags in URI or query string
SecRule REQUEST_URI|QUERY_STRING "@rx (?i)<script[\s>]|javascript\s*:|on(?:error|load|click|mouseover)\s*=" \
    "id:400030,phase:1,deny,status:403,log,msg:'XSS detected: script injection in request',tag:'attack-xss',t:none,t:urlDecodeUni,t:htmlEntityDecode,t:lowercase"

# Rule 400031: XSS via event handlers or script in POST body
SecRule REQUEST_BODY "@rx (?i)<script[\s>]|javascript\s*:|on(?:error|load|click|mouseover)\s*=\s*[\"']" \
    "id:400031,phase:2,deny,status:403,log,msg:'XSS detected: script injection in POST body',tag:'attack-xss',t:none,t:urlDecodeUni,t:htmlEntityDecode,t:lowercase"


# ── SECTION 6: Path Traversal / LFI ──────────────────────────────────────

# Rule 400035: Directory traversal in URI
SecRule REQUEST_URI "@rx (?:\.\./|\.\.\\\\|%2e%2e[/\\\\%])" \
    "id:400035,phase:1,deny,status:403,log,msg:'Path traversal detected in URI',tag:'attack-lfi',t:none,t:urlDecodeUni"

# Rule 400036: Sensitive file access attempts
SecRule REQUEST_URI "@rx (?i)(?:/etc/(?:passwd|shadow|hosts)|/proc/self|/\.env|/\.git/|/wp-config|/config\.php$)" \
    "id:400036,phase:1,deny,status:403,log,msg:'Sensitive file access attempt',tag:'attack-lfi',t:none,t:urlDecodeUni,t:lowercase"


# ── SECTION 7: Reconnaissance / Probing ──────────────────────────────────

# Rule 400040: Common scanner probe paths that don't exist in this application
SecRule REQUEST_URI "@rx (?i)^/(?:wp-(?:admin|login|content|includes)|phpmyadmin|adminer|\.well-known/security\.txt|cgi-bin|xmlrpc\.php|wp-cron\.php|readme\.html|license\.txt|server-(?:status|info)|\.aws|\.docker)" \
    "id:400040,phase:1,deny,status:403,log,msg:'Recon detected: probe for non-existent framework paths',tag:'recon-probe'"

# Rule 400041: Backup/archive file probing (uses REQUEST_FILENAME to check
# the path only, not query string — the admin backup download puts .sql in
# the query parameter and must not be blocked)
SecRule REQUEST_FILENAME "@rx (?i)\.(?:bak|old|orig|save|swp|sav|sql|tar|gz|zip|rar|7z|dump|log|conf|ini)$" \
    "id:400041,phase:1,deny,status:403,log,msg:'Recon detected: backup/archive file probe',tag:'recon-probe'"


# ── SECTION 8: Burp Collaborator / OAST Callbacks ────────────────────────

# Rule 400045: Burp Collaborator / OAST interaction domains in any input
SecRule REQUEST_URI|QUERY_STRING|REQUEST_BODY|REQUEST_HEADERS "@rx (?i)(?:\.oast(?:ify|i)?\.com|\.burpcollaborator\.net|\.interact\.sh|\.canarytokens\.)" \
    "id:400045,phase:2,deny,status:403,log,msg:'OAST detected: Burp Collaborator / interaction domain in request',tag:'scanner-detection',t:none,t:urlDecodeUni,t:lowercase"

# Rule 400046: OAST callbacks via spoofed Host header (DNS rebinding)
SecRule REQUEST_HEADERS:Host "@rx (?i)(?:oast|burp|interact\.sh|canarytokens)" \
    "id:400046,phase:1,deny,status:403,log,msg:'OAST detected: interaction domain in Host header',tag:'scanner-detection'"


# ── SECTION 9: Protocol Abuse ─────────────────────────────────────────────

# Rule 400050: Abnormally long URI (legitimate app URIs are well under 500 chars)
SecRule REQUEST_URI "@rx ^.{500,}$" \
    "id:400050,phase:1,deny,status:403,log,msg:'Protocol abuse: abnormally long URI',tag:'protocol-abuse'"

# Rule 400051: NULL bytes in request (classic injection technique)
SecRule REQUEST_URI|QUERY_STRING|REQUEST_BODY "@rx %00|\\\\x00" \
    "id:400051,phase:2,deny,status:403,log,msg:'Protocol abuse: NULL byte injection',tag:'protocol-abuse',t:none,t:urlDecodeUni"

# Rule 400052: HTTP method not used by this application
SecRule REQUEST_METHOD "!@rx ^(?:GET|POST|PUT|PATCH|DELETE|HEAD|OPTIONS)$" \
    "id:400052,phase:1,deny,status:403,log,msg:'Protocol abuse: disallowed HTTP method',tag:'protocol-abuse'"

# Rule 400053: PATCH is used by one caller only, an identity provider updating a user or a group over SCIM
SecRule REQUEST_METHOD "@streq PATCH" \
    "id:400053,phase:1,deny,status:403,log,msg:'Protocol abuse: PATCH outside SCIM',tag:'protocol-abuse',chain"
    SecRule REQUEST_URI "!@rx ^/scim/v2/(?:Users|Groups)/[A-Za-z0-9._-]+(?:[?].*)?$"

CONF;
        $conf = $head . "\n" . $scannerBlock . $rateLimitBlock . "\n";

        // The error log does not carry the HTTP method; the block list needs it (exceptions are per method).
        return str_replace(",status:403,log,msg:'", ",status:403,log,logdata:'method=%{REQUEST_METHOD}',msg:'", $conf);
    }
}
