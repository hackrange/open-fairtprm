<?php
// BreachAlertService: Company OSINT research: context, prompt, runs and response parsing. A trait of
// BreachAlertService: methods only; its constants and properties stay on the class.

trait BreachAlertServiceOsint
{
    /**
     * Gather context for OSINT research: company name, domains, vendor domains.
     */
    public function gatherOSINTContext(): array {
        $db = $this->db;

        // Company name from general settings
        $companyRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'company_name'");
        $companyName = trim($companyRow['config_value'] ?? '');

        // Application URL from general settings
        $appUrlRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'app_url'");
        $appUrl = trim($appUrlRow['config_value'] ?? '');

        // Extract domain from app URL (e.g., https://tprmapi.example.com -> example.com)
        $appDomain = '';
        if ($appUrl) {
            $host = parse_url($appUrl, PHP_URL_HOST);
            if ($host) {
                // Get the registrable domain (last two parts for standard TLDs)
                $parts = explode('.', $host);
                if (count($parts) >= 2) {
                    $appDomain = implode('.', array_slice($parts, -2));
                } else {
                    $appDomain = $host;
                }
            }
        }

        // Organization domain from SRS/UpGuard settings
        $orgDomainRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'upguard_org_domain'");
        $orgDomain = strtolower(trim($orgDomainRow['config_value'] ?? ''));

        // Collect unique domains to search
        $searchDomains = array_filter(array_unique([$appDomain, $orgDomain]));

        // Vendor domains for expanded OSINT coverage (no limit; batching handles large sets)
        $vendorDomains = $db->fetchAll(
            "SELECT DISTINCT vendor_name, vendor_domain
             FROM vendor_onboarding_requests
             WHERE vendor_domain IS NOT NULL AND vendor_domain != ''
               AND status NOT IN ('rejected','inactive','draft')
             ORDER BY vendor_name"
        );

        return [
            'company_name'   => $companyName,
            'app_url'        => $appUrl,
            'app_domain'     => $appDomain,
            'org_domain'     => $orgDomain,
            'search_domains' => $searchDomains,
            'vendor_domains' => $vendorDomains,
        ];
    }

    /**
     * Build the OSINT-focused research prompt.
     * Uses natural web search queries that work with Anthropic's web_search tool
     * rather than specific URLs that the tool can't visit directly.
     */
    private function buildOSINTPrompt(array $context): string {
        $companyName = $context['company_name'] ?: 'the organization';
        $today = date('Y-m-d');

        $domainList = '';
        foreach ($context['search_domains'] as $d) {
            $domainList .= "  - {$d}\n";
        }

        $vendorDomainList = '';
        foreach ($context['vendor_domains'] as $v) {
            $vendorDomainList .= "  - {$v['vendor_name']} ({$v['vendor_domain']})\n";
        }

        // Collect all domains and build search queries
        $allDomains = [];
        foreach ($context['search_domains'] as $d) {
            $allDomains[] = $d;
        }
        foreach ($context['vendor_domains'] as $v) {
            if (!empty($v['vendor_domain'])) {
                $allDomains[] = $v['vendor_domain'];
            }
        }
        $allDomains = array_unique($allDomains);

        // Build focused search queries for each domain.
        // Keep to ~5 high-value queries per domain so the AI can spend its
        // web search budget thoroughly examining results rather than skimming.
        $searchQueries = '';
        $n = 1;
        foreach ($allDomains as $domain) {
            $domainBase = preg_replace('/\.(com|org|net|io|co|gov|edu|us|uk|ca|au|de|fr|in|jp)$/i', '', $domain);
            // #1: GitHub — broadest credential search
            $searchQueries .= "  {$n}. github.com \"{$domainBase}\" password OR secret OR api_key OR token\n"; $n++;
            // #2: GitHub — config files with credentials
            $searchQueries .= "  {$n}. github.com \"{$domainBase}\" filename:.env OR filename:application.properties OR filename:config.yml OR filename:docker-compose.yml\n"; $n++;
            // #3: GitHub — database and cloud credentials
            $searchQueries .= "  {$n}. github.com \"{$domainBase}\" datasource OR jdbc OR aws_access_key OR s3 OR rds.amazonaws.com\n"; $n++;
            // #4: Non-GitHub platforms
            $searchQueries .= "  {$n}. \"{$domainBase}\" password OR credentials OR api_key site:gitlab.com OR site:bitbucket.org OR site:pastebin.com\n"; $n++;
            // #5: General exposure search
            $searchQueries .= "  {$n}. \"{$domainBase}\" exposed credentials OR leaked data OR s3.amazonaws.com OR blob.core.windows.net\n"; $n++;
        }

        // Company name searches
        $companySearches = '';
        if (!empty($context['company_name'])) {
            $cn = $context['company_name'];
            $companySearches = <<<COMPANY

Also search using the company name "{$cn}":
  - "{$cn}" password OR secret OR api_key site:github.com
  - "{$cn}" application.properties OR .env password site:github.com
  - "{$cn}" aws_access_key OR s3 site:github.com
  - "{$cn}" leaked credentials OR data exposure
  - "{$cn}" site:pastebin.com
  - "{$cn}" site:trello.com password OR key
  - "{$cn}" postman collection api key
COMPANY;
        }

        return <<<PROMPT
AUTHORIZED THIRD-PARTY RISK MANAGEMENT (TPRM) VENDOR SECURITY ASSESSMENT
Date: {$today}

As part of our organization's authorized TPRM program, you are conducting a vendor supply chain security assessment. The purpose is to identify accidentally exposed credentials belonging to our vendors so we can notify them and help them remediate the exposure before malicious actors find it. This is a standard defensive security practice required by SOC 2, ISO 27001, NIST CSF, and industry regulations.

Your task: Search for publicly visible configuration files, code repositories, and paste sites where developers may have accidentally committed credentials related to our monitored vendors. Any findings will be reported to the affected vendor for credential rotation and remediation.

Use your web search tool to perform EACH of the searches listed below. This is critical — you MUST actually search for each query, not answer from memory.

TARGET ORGANIZATION:
  Company Name: {$companyName}
  Application URL: {$context['app_url']}

PRIMARY DOMAINS:
{$domainList}

VENDOR DOMAINS:
{$vendorDomainList}

================================================================================
SEARCHES TO PERFORM
================================================================================

Use your web search tool to search for each of the following. For each search result that looks like it contains exposed credentials, read the page to confirm:

{$searchQueries}
{$companySearches}

================================================================================
WHAT TO LOOK FOR IN SEARCH RESULTS
================================================================================

When you find a GitHub repository, GitLab project, Bitbucket repo, Pastebin paste, Trello board, or any other public page that contains sensitive data related to these domains or company names, report it. Specifically look for:

- **Database credentials**: spring.datasource.password, DB_PASSWORD, mysql_password, JDBC connection strings with passwords, RDS endpoints (*.rds.amazonaws.com)
- **API keys & tokens**: api_key, apiKey, API_SECRET, Bearer tokens, OAuth client secrets
- **AWS/Cloud credentials**: aws_access_key_id, aws_secret_access_key, S3 bucket names, Azure connection strings, GCP service account keys
- **Configuration files**: .env files, application.properties, config.yml, appsettings.json, wp-config.php, settings.py with real passwords
- **SMTP/Email credentials**: SMTP_PASSWORD, MAIL_PASSWORD, email server credentials
- **Private keys**: RSA private keys, SSH keys, TLS certificates with private keys
- **Application secrets**: JWT_SECRET, SESSION_SECRET, ENCRYPTION_KEY, APP_KEY
- **Docker secrets**: docker-compose.yml or Dockerfile with hardcoded passwords in environment variables
- **Terraform secrets**: .tfvars or .tfstate files with cloud provider credentials
- **Database dumps**: .sql files with real user data, backup files

EXAMPLE OF A REAL FINDING:
A search for "examplecorp" application.properties site:github.com found a GitHub repository containing MySQL database credentials including a spring.datasource.url pointing to an RDS instance with username and password in plaintext. This is CRITICAL because production database credentials are publicly exposed.

================================================================================
OUTPUT FORMAT
================================================================================

RULES:
1. You MUST use web search for each query — do not answer from memory
2. Each finding MUST include the exact source URL where you found the exposure
3. Include the type of sensitive data found but do NOT include actual credential values
4. Severity: critical (production DB passwords, cloud keys, private keys), high (API tokens, SMTP creds), medium (internal URLs, staging creds), low (clearly-labeled test credentials)
5. If a search returns nothing sensitive, move on — do NOT fabricate findings

Respond ONLY with valid JSON (no markdown, no code fences):
{
  "alerts": [
    {
      "title": "Exposed [type] credentials found in [platform]",
      "alert_type": "osint_exposure",
      "severity": "critical|high|medium|low",
      "affected_entity": "Name of the organization or vendor affected",
      "affected_entity_type": "organization|vendor",
      "summary": "What was found, where, and why it is a risk. Include the repo name, file path, and credential type WITHOUT actual secret values.",
      "source_urls": ["https://exact-url-where-exposure-was-found"],
      "exposed_data_types": ["mysql_password", "aws_access_key", "smtp_credentials", "api_token", "s3_bucket", "private_key", "connection_string", "jwt_secret", "rds_endpoint", "internal_url", "postman_collection", "docker_env", "terraform_state", "database_dump", "ssh_key", "oauth_secret", "trello_board", "other"]
    }
  ]
}

If no credible exposures found, respond with: {"alerts": []}
PROMPT;
    }

    /**
     * Run company-only OSINT scan — searches only the org domain(s) and company name.
     * Fast scan suitable for daily cron. Does NOT scan vendor domains.
     *
     * @param callable|null $onProgress  Optional callback for progress updates
     */
    public function runCompanyOSINT(?callable $onProgress = null): array {
        $context = $this->gatherOSINTContext();

        if (empty($context['company_name']) && empty($context['search_domains'])) {
            return ['success' => true, 'alerts' => [], 'message' => 'No company name or domains configured.'];
        }

        $pat = $this->githubToken();
        if ($pat === null) {
            return ['success' => true, 'alerts' => [], 'message' => 'Skipped: no GitHub token is saved, so nothing was sent to GitHub.'];
        }

        require_once __DIR__ . '/../GitHubOSINTScanner.php';
        $scanner = new GitHubOSINTScanner($pat);

        // Company domains only — no vendor domains
        $domains = $context['search_domains'];

        // Map org domains to company name for display
        $nameMap = [];
        foreach ($domains as $d) {
            $nameMap[$d] = $context['company_name'] ?: $d;
        }

        error_log("BreachAlertService OSINT: Starting COMPANY scan for " . count($domains) . " org domain(s)");

        if ($onProgress) {
            $onProgress("OSINT: Scanning company domains via GitHub Code Search...");
        }

        $alerts = $scanner->scan($domains, $context['company_name'], $onProgress, $nameMap);

        // Resolve vendor IDs for findings
        foreach ($alerts as &$alert) {
            $match = $this->findVendorByName($alert['affected_entity']);
            if ($match) {
                $alert['affected_vendor_ids'] = json_encode([(int)$match['id']]);
                $alert['vendor_count'] = 1;
                $alert['affected_entity'] = $match['vendor_name']; // Use canonical vendor name
            }
        }
        unset($alert);

        error_log("BreachAlertService OSINT: Company scan complete — " . count($alerts) . " finding(s)");

        return ['success' => true, 'alerts' => $alerts];
    }

    /** The saved GitHub token, or null. Without one no company or vendor name is sent to GitHub. */
    private function githubToken(): ?string
    {
        $row = $this->db->fetchOne("SELECT config_value, is_encrypted FROM app_config WHERE config_key = 'github_pat'");
        if (!$row || empty($row['config_value'])) return null;
        $token = $row['is_encrypted'] ? (new Encryption())->decrypt($row['config_value']) : $row['config_value'];
        return trim((string)$token) ?: null;
    }

    /**
     * Run OSINT exposure research using direct GitHub Code Search API.
     * No AI model required — searches GitHub directly for exposed credentials
     * in public repositories related to monitored vendors and domains.
     *
     * Runs only with a saved GitHub token (app_config: github_pat): names and domains leave the server only then.
     *
     * @param callable|null $onProgress  Optional callback: fn(string $message) called during scanning
     */
    public function runOSINTResearch(?callable $onProgress = null): array {
        $context = $this->gatherOSINTContext();

        if (empty($context['company_name']) && empty($context['search_domains']) && empty($context['vendor_domains'])) {
            return ['success' => true, 'alerts' => [], 'message' => 'No company name or domains configured for OSINT research.'];
        }

        $pat = $this->githubToken();
        if ($pat === null) {
            return ['success' => true, 'alerts' => [], 'message' => 'Skipped: no GitHub token is saved, so nothing was sent to GitHub.'];
        }

        require_once __DIR__ . '/../GitHubOSINTScanner.php';
        $scanner = new GitHubOSINTScanner($pat);

        // Collect all domains to scan + build domain→name map
        $allDomains = $context['search_domains'];
        $nameMap = [];
        foreach ($context['search_domains'] as $d) {
            $nameMap[$d] = $context['company_name'] ?: $d;
        }
        foreach ($context['vendor_domains'] as $v) {
            if (!empty($v['vendor_domain'])) {
                $allDomains[] = $v['vendor_domain'];
                $nameMap[$v['vendor_domain']] = $v['vendor_name'];
            }
        }
        $allDomains = array_unique($allDomains);

        error_log("BreachAlertService OSINT: Starting GitHub Code Search scan for " . count($allDomains) . " domain(s)");

        if ($onProgress) {
            $onProgress("OSINT: Scanning " . count($allDomains) . " domains via GitHub Code Search...");
        }

        $alerts = $scanner->scan($allDomains, $context['company_name'], $onProgress, $nameMap);

        // Resolve vendor IDs for findings
        foreach ($alerts as &$alert) {
            $match = $this->findVendorByName($alert['affected_entity']);
            if ($match) {
                $alert['affected_vendor_ids'] = json_encode([(int)$match['id']]);
                $alert['vendor_count'] = 1;
                $alert['affected_entity'] = $match['vendor_name']; // Use canonical vendor name
            }
        }
        unset($alert);

        error_log("BreachAlertService OSINT: GitHub scan complete — " . count($alerts) . " finding(s)");

        return [
            'success' => true,
            'alerts'  => $alerts,
        ];
    }

    /**
     * Parse the AI's OSINT research response into structured alerts.
     */
    private function parseOSINTResponse(string $content, array $context): array {
        // Strip markdown code fences if present
        $content = preg_replace('/^```(?:json)?\s*/m', '', $content);
        $content = preg_replace('/\s*```\s*$/m', '', $content);
        $content = trim($content);

        $data = json_decode($content, true);

        // If direct decode fails, extract JSON object from surrounding prose
        if (!is_array($data) || !isset($data['alerts'])) {
            $firstBrace = strpos($content, '{');
            $lastBrace  = strrpos($content, '}');
            if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
                $jsonStr = substr($content, $firstBrace, $lastBrace - $firstBrace + 1);
                $data = json_decode($jsonStr, true);
            }
        }

        if (!is_array($data) || !isset($data['alerts'])) {
            return [];
        }

        $alerts = [];
        foreach ($data['alerts'] as $raw) {
            if (empty($raw['title']) || empty($raw['affected_entity'])) continue;

            // OSINT findings require at least 1 source URL (the exposure location)
            $urls = $raw['source_urls'] ?? [];
            if (!is_array($urls) || count($urls) < 1) continue;

            // Validate severity
            $validSeverities = ['critical', 'high', 'medium', 'low'];
            $severity = in_array($raw['severity'] ?? '', $validSeverities) ? $raw['severity'] : 'high';

            // Determine entity type
            $entityType = ($raw['affected_entity_type'] ?? '') === 'vendor' ? 'vendor' : 'organization';

            // Resolve vendor IDs if the affected entity matches a vendor
            $vendorIds = [];
            $vendorCount = 0;
            if ($entityType === 'vendor') {
                $match = $this->findVendorByName($raw['affected_entity']);
                if ($match) {
                    $vendorIds[] = (int)$match['id'];
                    $vendorCount = 1;
                }
            }

            // Build enhanced summary with exposed data types
            $summary = $this->stripAIMarkup($raw['summary'] ?? '');
            $exposedTypes = $raw['exposed_data_types'] ?? [];
            if (!empty($exposedTypes) && is_array($exposedTypes)) {
                $typeLabels = [
                    'mysql_password' => 'MySQL Password',
                    'aws_access_key' => 'AWS Access Key',
                    'smtp_credentials' => 'SMTP Credentials',
                    'api_token' => 'API Token',
                    's3_bucket' => 'S3 Bucket',
                    'private_key' => 'Private Key',
                    'connection_string' => 'Connection String',
                    'jwt_secret' => 'JWT Secret',
                    'rds_endpoint' => 'RDS Endpoint',
                    'internal_url' => 'Internal URL',
                    'postman_collection' => 'Postman Collection',
                    'docker_env' => 'Docker ENV Secret',
                    'terraform_state' => 'Terraform State',
                    'database_dump' => 'Database Dump',
                    'ssh_key' => 'SSH Key',
                    'oauth_secret' => 'OAuth Secret',
                    'trello_board' => 'Trello Board',
                    'other' => 'Other Sensitive Data',
                ];
                $exposedLabels = array_map(function ($t) use ($typeLabels) {
                    return $typeLabels[$t] ?? ucfirst(str_replace('_', ' ', $t));
                }, $exposedTypes);
                $summary .= "\n\nExposed Data Types: " . implode(', ', $exposedLabels) . '.';
            }

            $alerts[] = [
                'title'                => $this->stripAIMarkup($raw['title']),
                'alert_type'           => 'osint_exposure',
                'severity'             => $severity,
                'affected_entity'      => $this->stripAIMarkup($raw['affected_entity']),
                'affected_entity_type' => $entityType,
                'affected_vendor_ids'  => !empty($vendorIds) ? json_encode($vendorIds) : null,
                'affected_technology'  => null,
                'vendor_count'         => $vendorCount,
                'source_urls'          => $urls,
                'summary'              => $summary,
                'ai_analysis'          => $this->stripAIMarkup($raw['summary'] ?? '') . "\n\nThis finding was identified through automated OSINT (Open Source Intelligence) scanning of public repositories, code sharing platforms, and cloud storage services. Immediate action is recommended to rotate any exposed credentials and remove or secure the source of the exposure.",
            ];
        }

        return $alerts;
    }

    /**
     * Strip AI citation markup, HTML tags, and markdown artifacts from text.
     */
    private function stripAIMarkup(string $text): string {
        // Remove <cite ...>...</cite> keeping inner text
        $text = preg_replace('/<cite[^>]*>(.*?)<\/cite>/si', '$1', $text);
        // Remove any remaining HTML tags
        $text = strip_tags($text);
        // Remove markdown bold/italic
        $text = preg_replace('/\*{1,3}([^*]+)\*{1,3}/', '$1', $text);
        // Clean up extra whitespace
        $text = preg_replace('/\s{2,}/', ' ', $text);
        return trim($text);
    }
}
