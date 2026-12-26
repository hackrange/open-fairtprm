<?php
/**
 * LockdownService - Web Application Firewall (ModSecurity) Management
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Manages the positive security model (whitelist-based) WAF lifecycle:
 *   1. Learning mode  - ModSecurity in DetectionOnly, logs all traffic
 *   2. Whitelist gen  - Parse audit logs, build whitelist from observed patterns
 *   3. Enforcement    - Switch to blocking, deny anything not whitelisted
 *   4. Exceptions     - View blocked requests, add manual exceptions
 *
 * Config files are written via proc_open + sudo tee (same pattern as scheduler).
 * Apache reloads use proc_open + sudo apachectl graceful.
 */
// The allowed paths list lives in its own file (includes/classes/Lockdown/SafePaths.php).
require_once __DIR__ . '/Lockdown/SafePaths.php';
require_once __DIR__ . '/LockdownService/Status.php';
require_once __DIR__ . '/LockdownService/Learning.php';
require_once __DIR__ . '/LockdownService/Whitelist.php';
require_once __DIR__ . '/LockdownService/Blocks.php';
require_once __DIR__ . '/LockdownService/Scanner.php';
require_once __DIR__ . '/LockdownService/Config.php';

class LockdownService
{
    use LockdownServiceStatus,
        LockdownServiceLearning,
        LockdownServiceWhitelist,
        LockdownServiceBlocks,
        LockdownServiceScanner,
        LockdownServiceConfig;

    private Database $db;

    private const MODSEC_CONF = '/etc/modsecurity/modsecurity.conf';
    private const WHITELIST_CONF = '/etc/modsecurity/lockdown-whitelist.conf';
    private const SCANNER_CONF = '/etc/modsecurity/scanner-detection.conf';
    private const PERSISTENT_CONF = '/persistent/modsecurity/modsecurity.conf';
    private const PERSISTENT_WHITELIST = '/persistent/modsecurity/lockdown-whitelist.conf';
    private const PERSISTENT_SCANNER = '/persistent/modsecurity/scanner-detection.conf';
    private const GRC_ASSESS_CONF = '/etc/modsecurity/grc-assessment-rules.conf';
    private const PERSISTENT_GRC_ASSESS = '/persistent/modsecurity/grc-assessment-rules.conf';
    private const AUDIT_LOG = '/persistent/modsecurity/audit_log/modsec_audit.json';

    /**
     * Rule IDs. Stored rules (generated, learned, manual, imported) use
     * 500000-597999 but never 501000-501999, which grc-assessment-rules.conf
     * owns (a duplicate ID stops Apache from starting). The built-in list is
     * written from code into 598000-598999 every time the file is written, so
     * stale stored rules (e.g. after an in-place upgrade) never block a page
     * the current code ships. 599999 is the final deny.
     */
    private const RULE_ID_START   = 500000;
    private const RULE_ID_GRC_LO  = 501000;
    private const RULE_ID_GRC_HI  = 501999;
    private const RULE_ID_MANUAL  = 590000;   // rules added by hand: 590000-597999
    private const RULE_ID_BUILTIN = 598000;
    private const RULE_ID_NO_FILE = 599998;
    private const RULE_ID_DENY    = 599999;

    use LockdownSafePaths;

    /** Path prefixes always whitelisted (static assets, SCIM) */
    private const SAFE_PREFIXES = [
        '/api/v1/',
        '/api/v2/',
        '/scim/',
        '/app/css/',
        '/app/js/',
        '/app/icons/',
        '/app/images/',
        '/app/fonts/',
        '/app/flags/',
        '/app/docs/',
        '/app/vendor/jodit/',
        '/app/vendor/open-docx-editor/',
        '/errors/',
        '/app/template/',
    ];

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    // =========================================================================
    // IP Whitelist Management
    // =========================================================================

    // =========================================================================
    // Scanner Blocking
    // =========================================================================

    // =========================================================================
    // Private helpers
    // =========================================================================

}
