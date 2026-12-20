<?php
require_once __DIR__ . '/ShodanClient/Config.php';
require_once __DIR__ . '/ShodanClient/Http.php';
require_once __DIR__ . '/ShodanClient/Resolve.php';
require_once __DIR__ . '/ShodanClient/Scoring.php';
require_once __DIR__ . '/ShodanClient/Tls.php';
require_once __DIR__ . '/ShodanClient/Network.php';
require_once __DIR__ . '/ShodanClient/NetworkSecurity.php';
require_once __DIR__ . '/ShodanClient/Hardening.php';
require_once __DIR__ . '/ShodanClient/Email.php';
require_once __DIR__ . '/ShodanClient/Results.php';
require_once __DIR__ . '/ShodanClient/Technologies.php';
require_once __DIR__ . '/ShodanClient/NoData.php';

/**
 * Shodan API Client - Internet Intelligence for Vendor Security Scoring
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Enhanced scoring engine that evaluates 5 security categories:
 * TLS/Crypto, Network Security, Application Hardening, Vulnerability Exposure,
 * and Email Security. Scans subdomains, analyzes DNS records, inspects banners,
 * and produces a traffic-light rating (Green/Yellow/Red) alongside numeric scores.
 *
 * Scoring philosophy:
 * - Absence of signal != absence of control (don't penalize what we can't detect)
 * - Confidence tiers: banner data = high, ASN/org inference = medium, absence = low
 * - Each category starts at baseline 50, gains for positives, loses for negatives
 * - Final score = weighted average of 5 categories, clamped 0-100
 *
 * API docs: https://developer.shodan.io/api
 */

class ShodanClient
{
    use ShodanClientConfig,
        ShodanClientHttp,
        ShodanClientResolve,
        ShodanClientScoring,
        ShodanClientTls,
        ShodanClientNetwork,
        ShodanClientNetworkSecurity,
        ShodanClientHardening,
        ShodanClientEmail,
        ShodanClientResults,
        ShodanClientTechnologies,
        ShodanClientNoData;

    private const API_BASE_URL = 'https://api.shodan.io';
    private const TIMEOUT = 30;
    private const MAX_SUBDOMAINS = 20;
    private const API_DELAY_US = 250000; // 0.25 second between API calls

    // Default category weights for final score calculation (must sum to 100)
    public const DEFAULT_CATEGORY_WEIGHTS = [
        'tls_crypto'       => 25,
        'network_security' => 20,
        'app_hardening'    => 20,
        'vuln_exposure'    => 20,
        'email_security'   => 15,
    ];

    public const CATEGORY_LABELS = [
        'tls_crypto'       => 'TLS / Cryptography',
        'network_security' => 'Network Security',
        'app_hardening'    => 'Application Hardening',
        'vuln_exposure'    => 'Vulnerability Exposure',
        'email_security'   => 'Email Security',
    ];

    private const BANNER_MAX_AGE_DAYS = 7;

    private ?array $categoryWeights = null;

    // Ports that make security people nervous
    private const HIGH_RISK_PORTS = [
        21   => 'FTP',
        23   => 'Telnet',
        135  => 'MSRPC',
        139  => 'NetBIOS',
        445  => 'SMB',
        3389 => 'RDP',
        5900 => 'VNC',
    ];

    // Database ports -- separate from high-risk for granular scoring
    private const DATABASE_PORTS = [
        1433  => 'MSSQL',
        1434  => 'MSSQL Browser',
        3306  => 'MySQL',
        5432  => 'PostgreSQL',
        6379  => 'Redis',
        27017 => 'MongoDB',
        9200  => 'Elasticsearch',
        9300  => 'Elasticsearch Transport',
    ];

    // Standard web ports -- presence of only these is a positive signal
    private const STANDARD_WEB_PORTS = [80, 443, 8080, 8443];

    // Ports to keep on CDN/WAF IPs for scoring. Only standard web ports are
    // relevant to the vendor's security posture. Cloudflare-specific ports
    // (2052, 2082, 2083, 2086, 2087, 2095, 2096, 8880) are infrastructure
    // ports open on EVERY Cloudflare IP and do not represent vendor attack
    // surface -- including them inflates open port counts dramatically.
    private const CDN_PROXIED_PORTS = [80, 443];

    // Ports never subjected to active TCP re-verification. 80/443 are the standard
    // web ports; if Shodan reported one and it is actually filtered, the only effect
    // is a missed positive signal, never a penalty, so trusting them is safe and
    // avoids hammering every scanned host with an extra connect.
    private const ALWAYS_TRUST_PORTS = [80, 443];

    // WAF/CDN detection patterns
    private const WAF_CDN_PATTERNS = [
        'headers' => [
            'cf-ray'          => 'Cloudflare',
            'x-amz-cf-id'    => 'CloudFront',
            'x-amz-cf-pop'   => 'CloudFront',
            'x-cdn'          => 'CDN',
            'x-akamai'       => 'Akamai',
            'x-sucuri-id'    => 'Sucuri',
            'x-stackpath'    => 'StackPath',
        ],
        'server' => [
            'cloudflare'      => 'Cloudflare',
            'cloudfront'      => 'Amazon CloudFront',
            'akamaighost'     => 'Akamai',
            'amazons3'        => 'AWS S3',
            'awselb'          => 'AWS ELB',
            'bigip'           => 'F5 BIG-IP',
            'imperva'         => 'Imperva',
            'incapsula'       => 'Imperva Incapsula',
            'sucuri'          => 'Sucuri',
            'stackpath'       => 'StackPath',
            'fastly'          => 'Fastly',
        ],
        'asn_org' => [
            'cloudflare'      => 'Cloudflare',
            'akamai'          => 'Akamai',
            'fastly'          => 'Fastly',
            'incapsula'       => 'Imperva',
            'imperva'         => 'Imperva',
            'sucuri'          => 'Sucuri',
        ],
    ];

    // Multi-tenant CDN / edge providers. Shodan fingerprints these shared edge
    // fleets, never the vendor's origin, so ANY CVE attributed to one of their
    // IPs is a false positive regardless of port. Deliberately EXCLUDES
    // single-tenant load balancers (awselb, bigip): those front one specific
    // origin, so their findings are kept for triage.
    private const MULTI_TENANT_CDN = [
        'cloudflare', 'cloudfront', 'akamai', 'akamaighost',
        'fastly', 'incapsula', 'imperva', 'sucuri', 'stackpath', 'amazons3',
    ];

    // Infrastructure-mitigated / version-inference CVEs. On enterprise-cloud and
    // managed-edge hosts (AWS/Azure/GCP, CDN, LB) Shodan attaches these from
    // version banners, but the provider patches or mitigates them at the platform
    // layer, or they require preconditions a managed edge does not expose. They are
    // dropped ONLY on such hosts (see keepVuln); on an unmanaged origin they are
    // kept. Genuinely origin-exploitable CVEs are NOT in this list and always
    // survive. Extend at runtime via app_config key 'shodan_infra_mitigated_cves'
    // (JSON array of CVE IDs) -- no code change needed for new HTTP/2 DoS CVEs etc.
    private const INFRA_MITIGATED_CVES = [
        // HTTP/2 protocol DoS family -- availability-only, mitigated at the edge
        'CVE-2023-44487', // HTTP/2 Rapid Reset
        'CVE-2026-49975', // HTTP/2 "Bomb" (HPACK compression bomb + flow-control hold)
        'CVE-2019-9511', 'CVE-2019-9512', 'CVE-2019-9513', 'CVE-2019-9514',
        'CVE-2019-9515', 'CVE-2019-9516', 'CVE-2019-9517', 'CVE-2019-9518',
        // Slowloris-style slow-HTTP DoS
        'CVE-2007-6750',
        // nginx resolver off-by-one -- needs non-default 'resolver' + forged DNS;
        // managed nginx patched since 2021
        'CVE-2021-23017',
        // ALPACA TLS cross-protocol confusion -- needs active MITM + confusable
        // sibling service; ALPN/SNI on managed TLS terminators defeats it
        'CVE-2021-3618',
    ];

    // Reputable certificate authorities
    private const REPUTABLE_CAS = [
        'digicert', 'globalsign', 'sectigo', 'comodo', "let's encrypt",
        'amazon', 'google trust services', 'entrust', 'godaddy',
        'microsoft', 'apple', 'cloudflare',
    ];

    // Admin panel detection patterns (product or HTML title)
    private const ADMIN_PANELS = [
        'tomcat'      => 'Apache Tomcat Manager',
        'jboss'       => 'JBoss Admin',
        'jenkins'     => 'Jenkins',
        'gitlab'      => 'GitLab',
        'phpmyadmin'  => 'phpMyAdmin',
        'webmin'      => 'Webmin',
        'cpanel'      => 'cPanel',
        'plesk'       => 'Plesk',
        'directadmin' => 'DirectAdmin',
        'wp-login'    => 'WordPress Admin',
    ];

    // Database UI detection patterns
    private const DATABASE_UIS = [
        'kibana'           => 'Kibana',
        'grafana'          => 'Grafana',
        'elasticsearch'    => 'Elasticsearch',
        'redis commander'  => 'Redis Commander',
        'redis-commander'  => 'Redis Commander',
        'mongo express'    => 'Mongo Express',
        'adminer'          => 'Adminer',
        'pgadmin'          => 'pgAdmin',
    ];

    // Enterprise email gateway MX patterns
    private const ENTERPRISE_EMAIL_GATEWAYS = [
        'proofpoint'       => 'Proofpoint',
        'pphosted'         => 'Proofpoint',
        'mimecast'         => 'Mimecast',
        'protection.outlook' => 'Microsoft EOP',
        'google'           => 'Google Workspace',
        'googlemail'       => 'Google Workspace',
        'barracuda'        => 'Barracuda',
        'messagelabs'      => 'Broadcom/Symantec',
        'iphmx'            => 'Cisco IronPort',
    ];

    // Managed DNS provider NS patterns
    private const MANAGED_DNS_PROVIDERS = [
        'awsdns'           => 'Amazon Route 53',
        'azure-dns'        => 'Azure DNS',
        'cloudflare'       => 'Cloudflare DNS',
        'googledomains'    => 'Google Cloud DNS',
        'google'           => 'Google Cloud DNS',
        'dynect'           => 'Oracle Dyn',
        'ultradns'         => 'Neustar UltraDNS',
        'nsone'            => 'NS1',
    ];

    // Residential/consumer ISP org names (medium confidence)
    private const RESIDENTIAL_ISPS = [
        'comcast', 'charter', 'spectrum', 'cox communications',
        'at&t', 'verizon fios', 'centurylink', 'frontier',
        'virgin media', 'bt ', 'sky broadband', 'talktalk',
        'deutsche telekom', 'vodafone', 'orange', 'free sas',
    ];

    // Shared hosting indicator patterns
    private const SHARED_HOSTING_PRODUCTS = [
        'cpanel', 'whm', 'plesk', 'directadmin', 'webmin',
    ];
    private const SHARED_HOSTING_PORTS = [2082, 2083, 2086, 2087, 2095, 2096];

    // Common DKIM selectors to probe
    private const DKIM_SELECTORS = [
        'default', 'selector1', 'selector2', 'google', 's1', 'k1', 'dkim', 'mail',
    ];

    // Outdated/EOL software versions (product => minimum acceptable version)
    private const OUTDATED_SOFTWARE = [
        'apache'  => '2.4',
        'nginx'   => '1.16',
        'openssl' => '1.1',
        'php'     => '8.0',
        'iis'     => '10',
    ];

    // Default/welcome page title patterns
    private const DEFAULT_PAGES = [
        'apache2 ubuntu default page',
        'apache2 debian default page',
        'apache http server test page',
        'welcome to nginx',
        'test page for the nginx',
        'iis windows server',
        'it works!',
        'index of /',
        'default web site page',
        'congratulations',
    ];

    // Enterprise cloud hosting ASN/org patterns
    private const ENTERPRISE_CLOUD = [
        'amazon'       => 'AWS',
        'aws'          => 'AWS',
        'microsoft'    => 'Azure',
        'azure'        => 'Azure',
        'google cloud' => 'GCP',
        'google llc'   => 'GCP',
        'oracle'       => 'Oracle Cloud',
        'digitalocean' => 'DigitalOcean',
        'linode'       => 'Linode/Akamai',
        'vultr'        => 'Vultr',
        'hetzner'      => 'Hetzner',
        'ovh'          => 'OVH',
    ];

    // Default signal point values for all 5 categories.
    // Positive values = bonus points, negative values = deductions.
    // These can be overridden via admin settings (stored as JSON in app_config).
    public const DEFAULT_SIGNAL_POINTS = [
        'tls_crypto' => [
            'tls_1_3_supported'   => 10,
            'strong_ciphers_only' => 8,
            'valid_certificate'   => 8,
            'reputable_ca'        => 5,
            'hsts_enabled'        => 7,
            'ocsp_stapling'       => 4,
            'pqc_ready'           => 6,
            'tls_1_0_enabled'     => -12,
            'tls_1_1_enabled'     => -8,
            'sslv2v3_enabled'     => -15,
            'weak_ciphers'        => -10,
            'expired_certificate' => -20,
            'self_signed_cert'    => -15,
            'hostname_mismatch'   => -10,
            'short_rsa_key'       => -10,
            'sha1_signature'      => -8,
        ],
        'network_security' => [
            'waf_cdn_detected'    => 15,
            'enterprise_cloud'    => 8,
            'standard_ports_only' => 7,
            'minimal_ports'       => 5,
            'no_high_risk_ports'  => 5,
            'no_db_ports'         => 5,
            'high_risk_port'      => -8,
            'db_port'             => -7,
            'shared_hosting'      => -10,
            'residential_isp'     => -15,
            'many_open_ports'     => -8,
            'direct_origin'       => -5,
        ],
        'app_hardening' => [
            'no_version_disclosure' => 10,
            'csp_present'           => 8,
            'x_frame_options'       => 5,
            'x_content_type'        => 5,
            'referrer_policy'       => 3,
            'permissions_policy'    => 3,
            'no_default_page'       => 5,
            'no_admin_panels'       => 8,
            'version_disclosure'    => -8,
            'admin_panel'           => -12,
            'db_ui'                 => -10,
            'default_page'          => -8,
            'directory_listing'     => -8,
            'swagger_exposed'       => -5,
        ],
        'vuln_exposure' => [
            'no_cves'           => 30,
            'low_cve_count'     => 10,
            'critical_cve'      => -15,
            'high_cve'          => -10,
            'medium_cve'        => -4,
            'low_cve'           => -1,
            'outdated_software' => -8,
            'no_outdated_software' => 15,
        ],
        'email_security' => [
            'spf_hard_fail'            => 12,
            'spf_soft_fail'            => -6,
            'dmarc_reject'             => 15,
            'dmarc_quarantine'         => 10,
            'dmarc_none'               => 3,
            'dkim_found'               => 10,
            'enterprise_email_gateway' => 10,
            'mta_sts'                  => 5,
            'managed_dns'              => 5,
            'no_spf'                   => -12,
            'no_dmarc'                 => -10,
            'spf_plus_all'             => -15,
            'open_smtp'                => -8,
        ],
    ];

    // Human-readable labels for signal names (used by admin UI)
    public const SIGNAL_LABELS = [
        'tls_crypto' => [
            'tls_1_3_supported'   => 'TLS 1.3 Supported',
            'strong_ciphers_only' => 'Strong Ciphers Only',
            'valid_certificate'   => 'Valid Certificate',
            'reputable_ca'        => 'Reputable Certificate Authority',
            'hsts_enabled'        => 'HSTS Enabled',
            'ocsp_stapling'       => 'OCSP Stapling',
            'pqc_ready'           => 'PQC-Ready Infrastructure (TLS 1.3 + AES-256-GCM)',
            'tls_1_0_enabled'     => 'TLS 1.0 Enabled',
            'tls_1_1_enabled'     => 'TLS 1.1 Enabled',
            'sslv2v3_enabled'     => 'SSLv2/SSLv3 Enabled',
            'weak_ciphers'        => 'Weak Ciphers Detected',
            'expired_certificate' => 'Expired Certificate',
            'self_signed_cert'    => 'Self-Signed Certificate',
            'hostname_mismatch'   => 'Certificate Hostname Mismatch',
            'short_rsa_key'       => 'Short RSA Key (<2048 bits)',
            'sha1_signature'      => 'SHA-1 Signature Algorithm',
        ],
        'network_security' => [
            'waf_cdn_detected'    => 'WAF/CDN Detected',
            'enterprise_cloud'    => 'Enterprise Cloud Hosting',
            'standard_ports_only' => 'Standard Ports Only',
            'minimal_ports'       => 'Minimal Open Ports (≤3)',
            'no_high_risk_ports'  => 'No High-Risk Ports Detected',
            'no_db_ports'         => 'No Database Ports Exposed',
            'high_risk_port'      => 'High-Risk Port (per port, max 4x)',
            'db_port'             => 'Database Port Exposed (per port, max 4x)',
            'shared_hosting'      => 'Shared Hosting Detected',
            'residential_isp'     => 'Residential ISP',
            'many_open_ports'     => 'Many Open Ports (>10)',
            'direct_origin'       => 'Direct Origin Exposure',
        ],
        'app_hardening' => [
            'no_version_disclosure' => 'No Server Version Disclosure',
            'csp_present'           => 'Content Security Policy Header',
            'x_frame_options'       => 'X-Frame-Options Header',
            'x_content_type'        => 'X-Content-Type-Options Header',
            'referrer_policy'       => 'Referrer-Policy Header',
            'permissions_policy'    => 'Permissions-Policy Header',
            'no_default_page'       => 'No Default/Welcome Pages',
            'no_admin_panels'       => 'No Admin Interfaces Exposed',
            'version_disclosure'    => 'Server Version Disclosed',
            'admin_panel'           => 'Admin Panel Exposed (per panel, max 2x)',
            'db_ui'                 => 'Database UI Exposed (per UI, max 2x)',
            'default_page'          => 'Default/Welcome Page Detected',
            'directory_listing'     => 'Directory Listing Enabled',
            'swagger_exposed'       => 'Swagger/OpenAPI Exposed',
        ],
        'vuln_exposure' => [
            'no_cves'           => 'No CVEs Detected',
            'low_cve_count'     => 'Low CVE Count (1-3, non-critical)',
            'critical_cve'      => 'Critical CVE (per CVE, max 3x)',
            'high_cve'          => 'High CVE (per CVE, max 3x)',
            'medium_cve'        => 'Medium CVE (per CVE, max 5x)',
            'low_cve'           => 'Low CVE (per CVE, max 5x)',
            'outdated_software' => 'Outdated/EOL Software (per product)',
            'no_outdated_software' => 'No Outdated Software Detected',
        ],
        'email_security' => [
            'spf_hard_fail'            => 'SPF Hard Fail (-all)',
            'spf_soft_fail'            => 'SPF Soft Fail (~all)',
            'dmarc_reject'             => 'DMARC Reject Policy',
            'dmarc_quarantine'         => 'DMARC Quarantine Policy',
            'dmarc_none'               => 'DMARC Monitor-Only (none)',
            'dkim_found'               => 'DKIM Record Found',
            'enterprise_email_gateway' => 'Enterprise Email Gateway (MX)',
            'mta_sts'                  => 'MTA-STS Present',
            'managed_dns'              => 'Managed DNS Provider',
            'no_spf'                   => 'No SPF Record',
            'no_dmarc'                 => 'No DMARC Record',
            'spf_plus_all'             => 'SPF +all (Open Relay)',
            'open_smtp'                => 'Open SMTP (Port 25)',
        ],
    ];

    private ?string $apiKey = null;
    private bool $enabled = false;
    private ?string $lastError = null;
    private ?array $signalPoints = null;
    private int $maxSubdomains = self::MAX_SUBDOMAINS;
    private bool $randomizeSubdomains = false;
    private array $excludedDomains = [];
    private int $minCveYear = 0; // 0 = use default (5 years from current year)
    private int $bannerMaxAgeDays = self::BANNER_MAX_AGE_DAYS;
    private bool $onDemandScan = false;
    private bool $verifyOpenPorts = true;   // active TCP-verify reported ports before scoring
    private bool $verifyAttribution = true; // cross-check Shodan IPs against live DNS

    public function __construct()
    {
        $this->minCveYear = (int)date('Y') - 5; // Default: exclude CVEs older than 5 years
        $this->loadConfig();
    }

    private ?array $infraMitigatedCveCache = null;

    // =========================================================================
    // 4TH PARTY RISK — TECHNOLOGY EXTRACTION
    // =========================================================================

    /** Maps Shodan http.components categories to our technology_category values */
    private const COMPONENT_CATEGORY_MAP = [
        'JavaScript libraries'  => 'js_library',
        'JavaScript frameworks' => 'framework',
        'UI frameworks'         => 'framework',
        'Web frameworks'        => 'framework',
        'CMS'                   => 'cms',
        'Programming languages' => 'programming_language',
        'Web servers'           => 'web_server',
        'Databases'             => 'database',
        'Caching'               => 'other',
        'Security'              => 'cdn_waf',
        'CDN'                   => 'cdn_waf',
        'Analytics'             => 'other',
        'Font scripts'          => 'other',
        'Advertising'           => 'other',
        'Tag managers'          => 'other',
        'Maps'                  => 'other',
        'Photo galleries'       => 'other',
        'Widgets'               => 'other',
        'Miscellaneous'         => 'other',
    ];
}
