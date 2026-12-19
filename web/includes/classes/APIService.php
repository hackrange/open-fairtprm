<?php
/**
 * RESTful API Service - Token Auth, IP Whitelisting, Rate Limiting
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Provides secure API authentication using bearer tokens with SHA-512 hashing,
 * per-token IP whitelisting (single IPs only, no CIDR), per-minute rate
 * limiting, and comprehensive request logging. The token is shown exactly
 * once at creation and stored as a hash -- if you lose it, generate a new one.
 *
 * Supports both TPRM and GRC module access with read or read_write scopes.
 * Every request is logged for audit trail purposes.
 */

class APIService {
    private static $instance = null;
    private $db;
    private $encryption;

    private function __construct() {
        $this->db = Database::getInstance();
        $this->encryption = new Encryption();
    }

    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Generate a new API token. Returns the raw token (shown once) and the token record.
     */
    public function createToken(array $data, int $createdBy): array {
        $rawToken = 'tprm_' . bin2hex(random_bytes(32));
        $tokenHash = hash('sha512', $rawToken);
        $tokenPrefix = substr($rawToken, 0, 8);

        $this->db->insert('api_tokens', [
            'token_hash' => $tokenHash,
            'token_prefix' => $tokenPrefix,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'scope' => $data['scope'] ?? 'read',
            'module_access' => json_encode($data['module_access'] ?? ['both']),
            'user_id' => $data['user_id'] ?? $createdBy,
            'rate_limit_per_minute' => $data['rate_limit_per_minute'] ?? 60,
            'expires_at' => $data['expires_at'] ?? null,
            'created_by' => $createdBy,
        ]);

        $tokenId = (int)$this->db->lastInsertId();

        // Add IP whitelist entries (single IPs only)
        if (!empty($data['allowed_ips'])) {
            foreach ($data['allowed_ips'] as $ip) {
                $ip = trim($ip);
                // Reject CIDR notation - single IPs only
                if (strpos($ip, '/') !== false) {
                    continue;
                }
                if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                    continue;
                }
                $this->db->insert('api_token_ips', [
                    'token_id' => $tokenId,
                    'ip_address' => $ip,
                    'label' => $data['ip_labels'][$ip] ?? null,
                ]);
            }
        }

        return [
            'token_id' => $tokenId,
            'raw_token' => $rawToken,
            'token_prefix' => $tokenPrefix,
        ];
    }

    /**
     * Authenticate a bearer token and verify IP whitelist.
     * Returns the token record if valid, null otherwise.
     */
    public function authenticateToken(string $bearerToken, string $clientIp): ?array {
        $tokenHash = hash('sha512', $bearerToken);

        $token = $this->db->fetchOne(
            'SELECT * FROM api_tokens WHERE token_hash = :hash AND is_active = 1',
            [':hash' => $tokenHash]
        );

        if (!$token) return null;

        // Check expiry
        if ($token['expires_at'] && strtotime($token['expires_at']) < time()) {
            return null;
        }

        // Check IP whitelist -- MANDATORY, no IPs = token is useless
        $allowedIps = $this->db->fetchAll(
            'SELECT ip_address FROM api_token_ips WHERE token_id = :tid',
            [':tid' => $token['id']]
        );

        if (empty($allowedIps)) {
            // No IPs configured = token is locked out (security by default)
            return null;
        }

        $ipList = array_column($allowedIps, 'ip_address');
        if (!in_array($clientIp, $ipList, true)) {
            $this->logRequest($token['id'], $_SERVER['REQUEST_METHOD'] ?? 'GET',
                $_SERVER['REQUEST_URI'] ?? '/', $clientIp, 403, null,
                'IP not in whitelist');
            return null;
        }

        // Rate limiting
        if (!$this->checkRateLimit($token)) {
            $this->logRequest($token['id'], $_SERVER['REQUEST_METHOD'] ?? 'GET',
                $_SERVER['REQUEST_URI'] ?? '/', $clientIp, 429, null,
                'Rate limit exceeded');
            return null;
        }

        // Update last used
        $this->db->update('api_tokens', [
            'last_used_at' => date('Y-m-d H:i:s'),
            'last_used_ip' => $clientIp,
            'request_count' => (int)$token['request_count'] + 1,
        ], 'id = :id', [':id' => $token['id']]);

        return $token;
    }

    /**
     * Check if the token has exceeded its rate limit.
     */
    private function checkRateLimit(array $token): bool {
        $limit = (int)($token['rate_limit_per_minute'] ?? 60);
        $count = (int)($this->db->fetchOne(
            'SELECT COUNT(*) as c FROM api_request_log
             WHERE token_id = :tid AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)',
            [':tid' => $token['id']]
        )['c'] ?? 0);

        return $count < $limit;
    }

    /**
     * Check if token has access to the requested module.
     */
    public function hasModuleAccess(array $token, string $module): bool {
        $access = json_decode($token['module_access'] ?? '["both"]', true);
        return in_array('both', $access) || in_array($module, $access);
    }

    /**
     * Check if token has write access.
     */
    public function hasWriteAccess(array $token): bool {
        return $token['scope'] === 'read_write';
    }

    /**
     * Log an API request for audit trail.
     */
    public function logRequest(?int $tokenId, string $method, string $endpoint, string $ip,
                               int $responseCode, ?int $responseTimeMs = null, ?string $errorMessage = null): void {
        $this->db->insert('api_request_log', [
            'token_id' => $tokenId,
            'method' => $method,
            'endpoint' => substr($endpoint, 0, 500),
            'request_ip' => $ip,
            'response_code' => $responseCode,
            'response_time_ms' => $responseTimeMs,
            'error_message' => $errorMessage,
            'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
        ]);
    }

    /**
     * Get a single token by ID (for editing).
     */
    public function getToken(int $tokenId): ?array {
        $token = $this->db->fetchOne(
            'SELECT t.*, u.full_name as user_name, u.email as user_email
             FROM api_tokens t JOIN users u ON u.id = t.user_id WHERE t.id = :id',
            [':id' => $tokenId]
        );
        return $token ?: null;
    }

    /**
     * Update token metadata (name, description, scope, module access, rate limit, expiry, user).
     */
    public function updateToken(int $tokenId, array $data): void {
        $allowed = ['name', 'description', 'scope', 'module_access', 'user_id', 'rate_limit_per_minute', 'expires_at'];
        $update = [];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $update[$field] = $data[$field];
            }
        }
        if (!empty($update)) {
            $this->db->update('api_tokens', $update, 'id = :id', [':id' => $tokenId]);
        }
    }

    /**
     * Remove an IP from a token's whitelist.
     */
    public function removeTokenIp(int $ipId): void {
        $this->db->delete('api_token_ips', 'id = :id', [':id' => $ipId]);
    }

    /**
     * Get all tokens (for admin management).
     */
    public function getTokens(): array {
        return $this->db->fetchAll(
            'SELECT t.*, u.full_name as user_name, u.email as user_email,
                    (SELECT COUNT(*) FROM api_token_ips WHERE token_id = t.id) as ip_count,
                    (SELECT COUNT(*) FROM api_request_log WHERE token_id = t.id AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) as requests_24h
             FROM api_tokens t
             JOIN users u ON u.id = t.user_id
             ORDER BY t.created_at DESC'
        );
    }

    /**
     * Get IPs for a specific token.
     */
    public function getTokenIps(int $tokenId): array {
        return $this->db->fetchAll(
            'SELECT * FROM api_token_ips WHERE token_id = :tid ORDER BY ip_address',
            [':tid' => $tokenId]
        );
    }

    /**
     * Add an IP to a token's whitelist (single IP only).
     */
    public function addTokenIp(int $tokenId, string $ip, ?string $label = null): bool {
        $ip = trim($ip);
        if (strpos($ip, '/') !== false) return false; // No CIDR
        if (!filter_var($ip, FILTER_VALIDATE_IP)) return false;

        $exists = $this->db->fetchOne(
            'SELECT id FROM api_token_ips WHERE token_id = :tid AND ip_address = :ip',
            [':tid' => $tokenId, ':ip' => $ip]
        );
        if ($exists) return false;

        $this->db->insert('api_token_ips', [
            'token_id' => $tokenId,
            'ip_address' => $ip,
            'label' => $label,
        ]);
        return true;
    }

    /**
     * Revoke (deactivate) a token.
     */
    public function revokeToken(int $tokenId): void {
        $this->db->update('api_tokens', ['is_active' => 0], 'id = :id', [':id' => $tokenId]);
    }

    /**
     * Reactivate a revoked token.
     */
    public function reactivateToken(int $tokenId): void {
        $this->db->update('api_tokens', ['is_active' => 1], 'id = :id', [':id' => $tokenId]);
    }

    /**
     * Permanently delete a token and its IP whitelist and request logs.
     */
    public function deleteToken(int $tokenId): void {
        $this->db->delete('api_request_log', 'token_id = :id', [':id' => $tokenId]);
        $this->db->delete('api_token_ips', 'token_id = :id', [':id' => $tokenId]);
        $this->db->delete('api_tokens', 'id = :id', [':id' => $tokenId]);
    }

    /**
     * Get API request logs (for audit).
     */
    public function getRequestLogs(array $filters = [], int $limit = 100, int $offset = 0): array {
        $sql = 'SELECT arl.*, t.name as token_name, t.token_prefix
                FROM api_request_log arl
                LEFT JOIN api_tokens t ON t.id = arl.token_id';

        $where = [];
        $params = [];

        if (!empty($filters['token_id'])) {
            $where[] = 'arl.token_id = :tid';
            $params[':tid'] = $filters['token_id'];
        }
        if (!empty($filters['response_code'])) {
            $where[] = 'arl.response_code = :code';
            $params[':code'] = $filters['response_code'];
        }

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY arl.created_at DESC LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset;
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Generate OpenAPI 3.1 / Swagger specification.
     */
    public function getSwaggerSpec(string $baseUrl): array {
        return [
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'TPRM & GRC Unified API',
                'description' => 'RESTful API for Third-Party Risk Management and Governance, Risk & Compliance.',
                'version' => '2.6.2',
                'contact' => ['name' => 'API Support'],
            ],
            'servers' => [['url' => rtrim($baseUrl, '/') . '/api/v2']],
            'security' => [['bearerAuth' => []]],
            'components' => [
                'schemas' => [
                    'ContractWrite' => ['type' => 'object', 'additionalProperties' => false, 'properties' => [
                        'title' => ['type' => 'string', 'maxLength' => 200],
                        'contract_type' => ['type' => 'string', 'enum' => ['msa', 'psa', 'sow', 'order_form', 'dpa', 'nda', 'baa', 'amendment', 'renewal', 'side_letter', 'license', 'other']],
                        'vendor_id' => ['type' => 'integer', 'nullable' => true],
                        'counterparty_name' => ['type' => 'string', 'maxLength' => 255, 'description' => 'Needed when there is no vendor_id'],
                        'contract_value' => ['type' => 'number', 'nullable' => true],
                        'currency' => ['type' => 'string', 'pattern' => '^[A-Z]{3}$'],
                        'effective_date' => ['type' => 'string', 'format' => 'date', 'nullable' => true],
                        'expiration_date' => ['type' => 'string', 'format' => 'date', 'nullable' => true],
                        'description' => ['type' => 'string', 'maxLength' => 5000],
                        'external_ref' => ['type' => 'string', 'maxLength' => 100, 'nullable' => true, 'description' => 'The ERP or procurement reference; unique'],
                        'renewal_type' => ['type' => 'string', 'enum' => ['fixed', 'auto', 'evergreen']],
                        'renewal_term_months' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 120, 'nullable' => true],
                        'notice_period_days' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 730, 'nullable' => true, 'description' => 'The notice deadline is worked out from it'],
                        'parent_id' => ['type' => 'integer', 'nullable' => true, 'description' => 'The agreement this one sits under (no loops)'],
                    ]],
                ],
                'securitySchemes' => [
                    'bearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'API Token',
                        'description' => 'API token prefixed with tprm_. Must be accompanied by whitelisted source IP.',
                    ],
                ],
            ],
            'paths' => $this->getSwaggerPaths(),
        ];
    }

    private function getSwaggerPaths(): array {
        return [
            '/vendors' => [
                'get' => [
                    'summary' => 'List vendors',
                    'description' => 'Retrieve a paginated list of vendor onboarding requests. Supports filtering by status and keyword search.',
                    'tags' => ['TPRM'],
                    'parameters' => [
                        ['name' => 'status', 'in' => 'query', 'description' => 'Filter by vendor status', 'schema' => ['type' => 'string']],
                        ['name' => 'search', 'in' => 'query', 'description' => 'Search vendor name or domain', 'schema' => ['type' => 'string']],
                        ['name' => 'limit', 'in' => 'query', 'description' => 'Max results per page (1-200)', 'schema' => ['type' => 'integer', 'default' => 50]],
                        ['name' => 'offset', 'in' => 'query', 'description' => 'Pagination offset', 'schema' => ['type' => 'integer', 'default' => 0]],
                    ],
                    'responses' => ['200' => ['description' => 'List of vendors with pagination metadata']],
                ],
            ],
            '/vendors/{id}' => [
                'get' => [
                    'summary' => 'Get vendor details',
                    'description' => 'Retrieve full details for a single vendor by ID. The response also includes a "custom_onboarding_data" array: custom fields defined on the vendor\'s onboarding template that have no standard vendor column (each entry has field_name, label, value, type, section, template_name).',
                    'tags' => ['TPRM'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Vendor ID', 'schema' => ['type' => 'integer']]],
                    'responses' => ['200' => ['description' => 'Vendor details, including custom_onboarding_data[]'], '404' => ['description' => 'Vendor not found']],
                ],
                'put' => [
                    'summary' => 'Update vendor',
                    'description' => 'Update vendor fields. Requires read_write scope with TPRM access.',
                    'tags' => ['TPRM'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Vendor ID', 'schema' => ['type' => 'integer']]],
                    'requestBody' => [
                        'required' => true,
                        'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => [
                            'vendor_name' => ['type' => 'string', 'description' => 'Vendor name'],
                            'vendor_domain' => ['type' => 'string', 'description' => 'Primary domain'],
                            'status' => ['type' => 'string', 'description' => 'Vendor status', 'enum' => ['draft', 'submitted', 'in_review', 'approved', 'rejected', 'inactive', 'evaluation']],
                            'vendor_tier' => ['type' => 'string', 'description' => 'Risk tier', 'enum' => ['1', '2', '3']],
                            'vendor_type' => ['type' => 'string', 'description' => 'Vendor type/category'],
                            'relationship_manager' => ['type' => 'string', 'description' => 'Relationship manager name'],
                            'product_service_description' => ['type' => 'string', 'description' => 'Product/service description'],
                            'primary_contact_email' => ['type' => 'string', 'description' => 'Primary contact email'],
                            'status_notes' => ['type' => 'string', 'description' => 'Status change notes'],
                            'erp_supplier_id' => ['type' => 'string', 'nullable' => true, 'maxLength' => 100, 'description' => 'The ERP or procurement system supplier ID (unique; 409 if another vendor has it). Fields hidden from the token user cannot be written (403) and are blanked in the response.'],
                        ]]]],
                    ],
                    'responses' => ['200' => ['description' => 'Vendor updated'], '403' => ['description' => 'Write access required'], '404' => ['description' => 'Vendor not found']],
                ],
            ],
            '/vendors/{id}/srs' => [
                'get' => [
                    'summary' => 'Get vendor SRS scores',
                    'description' => 'Retrieve the last 10 Security Rating Service scores for a vendor.',
                    'tags' => ['TPRM'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Vendor ID', 'schema' => ['type' => 'integer']]],
                    'responses' => ['200' => ['description' => 'SRS score history']],
                ],
            ],
            '/vendors/score-history' => [
                'get' => [
                    'summary' => 'Vendor score history',
                    'description' => 'Read-only score history for every vendor the token user may see (same scoping as GET /vendors), ordered by vendor id, so the combined security score percentage can be worked out as of any date. '
                        . 'For each vendor: every UpGuard, Shodan and custom score from `since` on, plus the last one before `since`, oldest first. UpGuard and Shodan rows only where score > 0. '
                        . 'Custom entries are changes: score null means the custom score was cleared at changed_at. '
                        . 'The combined percentage (as shown on the vendor) is the average of upguard / upguard_max_score * 100, shodan (0-100) and custom (1-100), counting only those set and above 0, rounded to a whole number. '
                        . '"current" holds the vendor\'s current scores with combined_pct and grade (null when unscored). '
                        . 'Times are in the server time zone given by the top-level "timezone". Each list holds at most 1000 rows (newest kept); a vendor with a cut list carries "truncated": true. '
                        . 'Response: {data: [{id, vendor_name, vendor_tier, status, current: {upguard, shodan, custom, combined_pct, grade}, upguard: [{score, scored_at}], shodan: [{score, scored_at}], custom: [{score, changed_at}], truncated?}], upguard_max_score, timezone, since, total, limit, offset}.',
                    'tags' => ['TPRM'],
                    'parameters' => [
                        ['name' => 'since', 'in' => 'query', 'description' => 'YYYY-MM-DD (server time zone); default January 1 of last year', 'schema' => ['type' => 'string', 'format' => 'date']],
                        ['name' => 'tier', 'in' => 'query', 'description' => 'Only vendors of this tier', 'schema' => ['type' => 'string', 'enum' => ['1', '2', '3']]],
                        ['name' => 'limit', 'in' => 'query', 'description' => 'Vendors per page (1-200)', 'schema' => ['type' => 'integer', 'default' => 100, 'minimum' => 1, 'maximum' => 200]],
                        ['name' => 'offset', 'in' => 'query', 'description' => 'Pagination offset', 'schema' => ['type' => 'integer', 'default' => 0, 'minimum' => 0]],
                    ],
                    'responses' => [
                        '200' => ['description' => 'Score history per vendor with pagination metadata'],
                        '400' => ['description' => 'Invalid since, tier, limit or offset ({"error": "<which parameter and why>"})'],
                        '403' => ['description' => 'No access to TPRM module'],
                    ],
                ],
            ],
            '/vendors/{id}/assessments' => [
                'get' => [
                    'summary' => 'Get vendor assessments',
                    'description' => 'List all assessments submitted for a specific vendor.',
                    'tags' => ['TPRM'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Vendor ID', 'schema' => ['type' => 'integer']]],
                    'responses' => ['200' => ['description' => 'Assessment list']],
                ],
            ],
            '/fair/analyses' => [
                'get' => [
                    'summary' => 'List FAIR analyses',
                    'description' => 'Retrieve a paginated list of FAIR risk analyses with risk level and ALE (decrypted). Administrators and cyber_tprm see every analysis; other token owners only their own.',
                    'tags' => ['TPRM'],
                    'parameters' => [
                        ['name' => 'limit', 'in' => 'query', 'description' => 'Max results (1-200)', 'schema' => ['type' => 'integer', 'default' => 50]],
                        ['name' => 'offset', 'in' => 'query', 'description' => 'Pagination offset', 'schema' => ['type' => 'integer', 'default' => 0]],
                    ],
                    'responses' => ['200' => ['description' => 'FAIR analysis list']],
                ],
            ],
            '/contracts' => [
                'get' => [
                    'summary' => 'List contracts',
                    'description' => 'CLM contracts for ERP and procurement sync. Needs a token with the "clm" module (not covered by "both") whose user has a CLM role (legal, procurement, Cyber TPRM or administrator). Sorted by updated_at then id; poll with updated_since for changes only.',
                    'tags' => ['CLM'],
                    'parameters' => [
                        ['name' => 'status', 'in' => 'query', 'description' => 'Comma-separated: intake, drafting, legal_review, negotiation, approval, ready_for_signature, executed, expired, terminated', 'schema' => ['type' => 'string']],
                        ['name' => 'contract_type', 'in' => 'query', 'description' => 'Comma-separated: msa, psa, sow, order_form, dpa, nda, baa, amendment, renewal, side_letter, license, other', 'schema' => ['type' => 'string']],
                        ['name' => 'renewal_type', 'in' => 'query', 'description' => 'Comma-separated: fixed, auto, evergreen', 'schema' => ['type' => 'string']],
                        ['name' => 'vendor_id', 'in' => 'query', 'schema' => ['type' => 'integer']],
                        ['name' => 'erp_supplier_id', 'in' => 'query', 'description' => 'Contracts of the vendor linked to this ERP supplier ID', 'schema' => ['type' => 'string']],
                        ['name' => 'external_ref', 'in' => 'query', 'description' => 'The ERP or procurement reference of the contract', 'schema' => ['type' => 'string']],
                        ['name' => 'search', 'in' => 'query', 'description' => 'Title, counterparty or vendor name contains', 'schema' => ['type' => 'string']],
                        ['name' => 'expires_before', 'in' => 'query', 'schema' => ['type' => 'string', 'format' => 'date']],
                        ['name' => 'expires_after', 'in' => 'query', 'schema' => ['type' => 'string', 'format' => 'date']],
                        ['name' => 'updated_since', 'in' => 'query', 'description' => 'ISO 8601 time; only contracts changed at or after it', 'schema' => ['type' => 'string', 'format' => 'date-time']],
                        ['name' => 'limit', 'in' => 'query', 'schema' => ['type' => 'integer', 'default' => 50, 'maximum' => 200]],
                        ['name' => 'offset', 'in' => 'query', 'schema' => ['type' => 'integer', 'default' => 0]],
                    ],
                    'responses' => ['200' => ['description' => 'data[], total, limit, offset, next_offset (null on the last page)'], '400' => ['description' => 'Invalid filter'], '403' => ['description' => 'No CLM access']],
                ],
                'post' => [
                    'summary' => 'Create a contract record',
                    'description' => 'Creates a contract in intake status. Requires read_write. A repeat external_ref returns 409 with the existing id. Unknown fields are refused (400).',
                    'tags' => ['CLM'],
                    'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/ContractWrite']]]],
                    'responses' => ['201' => ['description' => 'Created'], '400' => ['description' => 'Invalid field'], '409' => ['description' => 'external_ref already exists (id returned)'], '413' => ['description' => 'Body over 64 KB'], '415' => ['description' => 'Not JSON']],
                ],
            ],
            '/contracts/renewals' => [
                'get' => [
                    'summary' => 'Contracts coming up for renewal',
                    'description' => 'Signed contracts whose notice deadline or expiration falls within within_days, or has passed, soonest first.',
                    'tags' => ['CLM'],
                    'parameters' => [['name' => 'within_days', 'in' => 'query', 'schema' => ['type' => 'integer', 'default' => 120, 'minimum' => 1, 'maximum' => 365]]],
                    'responses' => ['200' => ['description' => 'data[]']],
                ],
            ],
            '/contracts/{id}' => [
                'get' => [
                    'summary' => 'Get a contract',
                    'description' => 'One contract with its renewal terms, parent and child agreements and latest version.',
                    'tags' => ['CLM'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                    'responses' => ['200' => ['description' => 'Contract'], '404' => ['description' => 'Not found']],
                ],
                'patch' => [
                    'summary' => 'Update a contract',
                    'description' => 'Change details and renewal terms. Requires read_write. The same rules as the pages apply: details lock for procurement once legal review starts (409); renewal terms stay editable. Status and owners cannot be set through the API.',
                    'tags' => ['CLM'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                    'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/ContractWrite']]]],
                    'responses' => ['200' => ['description' => 'Updated'], '400' => ['description' => 'Invalid field'], '404' => ['description' => 'Not found'], '409' => ['description' => 'Locked, or external_ref taken']],
                ],
            ],
            '/grc/dashboard' => [
                'get' => [
                    'summary' => 'Get GRC dashboard statistics',
                    'description' => 'Retrieve aggregated compliance statistics across all frameworks, controls, and risks.',
                    'tags' => ['GRC'],
                    'responses' => ['200' => ['description' => 'Dashboard analytics data']],
                ],
            ],
            '/grc/frameworks' => [
                'get' => [
                    'summary' => 'List compliance frameworks',
                    'description' => 'Retrieve all compliance frameworks with their compliance status percentages.',
                    'tags' => ['GRC'],
                    'responses' => ['200' => ['description' => 'Framework list with compliance status']],
                ],
            ],
            '/grc/frameworks/{id}' => [
                'get' => [
                    'summary' => 'Get framework details',
                    'description' => 'Retrieve a single compliance framework by ID.',
                    'tags' => ['GRC'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Framework ID', 'schema' => ['type' => 'integer']]],
                    'responses' => ['200' => ['description' => 'Framework details'], '404' => ['description' => 'Framework not found']],
                ],
                'put' => [
                    'summary' => 'Update framework',
                    'description' => 'Update framework metadata. Requires read_write scope.',
                    'tags' => ['GRC'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Framework ID', 'schema' => ['type' => 'integer']]],
                    'requestBody' => [
                        'required' => true,
                        'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => [
                            'name' => ['type' => 'string', 'description' => 'Framework name'],
                            'description' => ['type' => 'string'],
                            'is_active' => ['type' => 'boolean'],
                            'compliance_year' => ['type' => 'integer'],
                            'scope_id' => ['type' => 'integer', 'description' => 'Scope ID or null'],
                        ]]]],
                    ],
                    'responses' => ['200' => ['description' => 'Framework updated'], '403' => ['description' => 'Write access required']],
                ],
            ],
            '/grc/frameworks/{id}/requirements' => [
                'get' => [
                    'summary' => 'Get framework requirements',
                    'description' => 'List all requirements for a framework with their control mappings and compliance status.',
                    'tags' => ['GRC'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Framework ID', 'schema' => ['type' => 'integer']]],
                    'responses' => ['200' => ['description' => 'Requirement list with control mappings']],
                ],
            ],
            '/grc/requirements/{id}' => [
                'put' => [
                    'summary' => 'Update requirement status',
                    'description' => 'Update a requirement compliance status or notes. Requires read_write scope.',
                    'tags' => ['GRC'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Requirement ID', 'schema' => ['type' => 'integer']]],
                    'requestBody' => [
                        'required' => true,
                        'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => [
                            'title' => ['type' => 'string', 'description' => 'Requirement title'],
                            'description' => ['type' => 'string', 'description' => 'Requirement description'],
                            'guidance' => ['type' => 'string', 'description' => 'Implementation guidance'],
                            'is_required' => ['type' => 'boolean', 'description' => 'Whether requirement is mandatory'],
                            'sort_order' => ['type' => 'integer', 'description' => 'Display sort order'],
                        ]]]],
                    ],
                    'responses' => ['200' => ['description' => 'Requirement updated'], '403' => ['description' => 'Write access required']],
                ],
            ],
            '/grc/frameworks/{id}/status' => [
                'get' => [
                    'summary' => 'Get framework compliance status',
                    'description' => 'Retrieve compliance statistics (total, compliant, non-compliant, N/A) for a framework.',
                    'tags' => ['GRC'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Framework ID', 'schema' => ['type' => 'integer']]],
                    'responses' => ['200' => ['description' => 'Compliance status breakdown']],
                ],
            ],
            '/grc/controls' => [
                'get' => [
                    'summary' => 'List internal controls',
                    'description' => 'Retrieve all active internal controls. Supports filtering by status, framework, type, and keyword. Each control carries effectiveness, last_tested_at, next_test_due (YYYY-MM-DD), tests_count and last_test ({result, tested_at, tested_by} of its newest test, or null).',
                    'tags' => ['GRC'],
                    'parameters' => [
                        ['name' => 'status', 'in' => 'query', 'description' => 'Filter by control status', 'schema' => ['type' => 'string']],
                        ['name' => 'framework_id', 'in' => 'query', 'description' => 'Filter by framework ID', 'schema' => ['type' => 'integer']],
                        ['name' => 'type', 'in' => 'query', 'description' => 'Filter by control type', 'schema' => ['type' => 'string']],
                        ['name' => 'search', 'in' => 'query', 'description' => 'Search control title', 'schema' => ['type' => 'string']],
                    ],
                    'responses' => ['200' => ['description' => 'Control list']],
                ],
                'post' => [
                    'summary' => 'Create internal control',
                    'description' => 'Create a new internal control. Requires read_write scope and a token user who may edit controls (admin or cyber_grc). effectiveness, last_tested_at and next_test_due are set only by control tests and monitor runs and are refused with 400. Other unknown fields are ignored. Audit-logged.',
                    'tags' => ['GRC'],
                    'requestBody' => [
                        'required' => true,
                        'content' => ['application/json' => ['schema' => ['type' => 'object', 'required' => ['title'], 'properties' => [
                            'title' => ['type' => 'string', 'maxLength' => 500],
                            'description' => ['type' => 'string', 'maxLength' => 10000, 'nullable' => true],
                            'notes' => ['type' => 'string', 'maxLength' => 10000, 'nullable' => true],
                            'control_type' => ['type' => 'string', 'enum' => ['preventive', 'detective', 'corrective', 'directive']],
                            'control_category' => ['type' => 'string', 'enum' => ['technical', 'administrative', 'physical']],
                            'implementation_status' => ['type' => 'string', 'enum' => ['planned', 'in_progress', 'implemented', 'not_applicable']],
                            'frequency' => ['type' => 'string', 'enum' => ['continuous', 'daily', 'weekly', 'monthly', 'quarterly', 'annually', 'ad_hoc']],
                            'risk_level' => ['type' => 'string', 'enum' => ['low', 'medium', 'high', 'critical']],
                            'owner_user_id' => ['type' => 'integer', 'nullable' => true, 'description' => 'An active administrator or cyber_grc user'],
                        ]]]],
                    ],
                    'responses' => ['201' => ['description' => 'Control created'], '400' => ['description' => 'Validation error naming the field'], '403' => ['description' => 'Write access required, or the token user cannot edit controls']],
                ],
            ],
            '/grc/controls/{id}' => [
                'get' => [
                    'summary' => 'Get control details',
                    'description' => 'Retrieve a single control with its framework and requirement mappings, effectiveness, last_tested_at, next_test_due, tests_count and last_test ({result, tested_at, tested_by} or null).',
                    'tags' => ['GRC'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Control ID', 'schema' => ['type' => 'integer']]],
                    'responses' => ['200' => ['description' => 'Control details with mappings'], '404' => ['description' => 'Control not found']],
                ],
                'put' => [
                    'summary' => 'Update control',
                    'description' => 'Update an existing control. Requires read_write scope and a token user who may edit controls (admin or cyber_grc). effectiveness, last_tested_at and next_test_due are set only by control tests and monitor runs (newest event wins) and are refused with 400. Other unknown fields are ignored. Changed fields are audit-logged with before and after values.',
                    'tags' => ['GRC'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Control ID', 'schema' => ['type' => 'integer']]],
                    'requestBody' => [
                        'required' => true,
                        'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => [
                            'title' => ['type' => 'string', 'maxLength' => 500],
                            'description' => ['type' => 'string', 'maxLength' => 10000, 'nullable' => true],
                            'notes' => ['type' => 'string', 'maxLength' => 10000, 'nullable' => true],
                            'control_type' => ['type' => 'string', 'enum' => ['preventive', 'detective', 'corrective', 'directive']],
                            'control_category' => ['type' => 'string', 'enum' => ['technical', 'administrative', 'physical']],
                            'implementation_status' => ['type' => 'string', 'enum' => ['planned', 'in_progress', 'implemented', 'not_applicable']],
                            'frequency' => ['type' => 'string', 'enum' => ['continuous', 'daily', 'weekly', 'monthly', 'quarterly', 'annually', 'ad_hoc']],
                            'risk_level' => ['type' => 'string', 'enum' => ['low', 'medium', 'high', 'critical']],
                            'owner_user_id' => ['type' => 'integer', 'nullable' => true, 'description' => 'An active administrator or cyber_grc user'],
                        ]]]],
                    ],
                    'responses' => ['200' => ['description' => 'Control updated'], '400' => ['description' => 'Validation error naming the field'], '403' => ['description' => 'Write access required, or the token user cannot edit controls'], '404' => ['description' => 'Control not found']],
                ],
            ],
            '/grc/controls/{id}/tests' => [
                'get' => [
                    'summary' => 'List control test attestations',
                    'description' => 'The control\'s tests, newest first (by tested_at), with every stored field. Read access is enough. tested_at is ISO 8601 UTC. 404 when the control is unknown or inactive.',
                    'tags' => ['GRC'],
                    'parameters' => [
                        ['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Control ID', 'schema' => ['type' => 'integer']],
                        ['name' => 'limit', 'in' => 'query', 'required' => false, 'description' => 'Max results (1-100)', 'schema' => ['type' => 'integer', 'default' => 100, 'maximum' => 100]],
                        ['name' => 'offset', 'in' => 'query', 'required' => false, 'description' => 'Pagination offset', 'schema' => ['type' => 'integer', 'default' => 0]],
                    ],
                    'responses' => ['200' => ['description' => 'data: [{id, control_id, source, external_ref, tested_at, tested_by, what_tested, expected_result, outcome, result, failure_reason, next_test_due, frequency_days, evidence_id, created_at, updated_at}], total, limit, offset'], '404' => ['description' => 'Control not found']],
                ],
                'post' => [
                    'summary' => 'Record a control test attestation',
                    'description' => 'Records a test of the control run in another tool (e.g. open-ctem). Requires read_write scope and GRC access. Idempotent by (source, external_ref): repeating an external_ref updates that test and its evidence (200) instead of adding a second one (201). A repeat must come from the same token user and name the same control (409 otherwise). When this is now the control\'s newest test (by tested_at), the control\'s next_test_due follows it, and so do last_tested_at and effectiveness (pass = effective, fail = ineffective) unless a monitor covering the control ran later (newest event wins); no other control field changes. Only the newest test\'s evidence stays current; older test evidence is marked superseded and stays linked. Each test is also stored as evidence (evidence_type control_test, collection_method attestation, collected_at = tested_at) linked to the control, so audits and evidence packages include it. Every write is audit-logged. Unknown fields are ignored. A tested_at without an offset is read as UTC.',
                    'tags' => ['GRC'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'FairTPRM control ID', 'schema' => ['type' => 'integer']]],
                    'requestBody' => [
                        'required' => true,
                        'content' => ['application/json' => ['schema' => ['type' => 'object',
                            'required' => ['source', 'external_ref', 'tested_at', 'tested_by', 'what_tested', 'expected_result', 'outcome', 'result'],
                            'properties' => [
                                'source' => ['type' => 'string', 'pattern' => '^[a-z0-9_-]{1,32}$', 'description' => 'Calling system, e.g. open-ctem'],
                                'external_ref' => ['type' => 'string', 'format' => 'uuid', 'description' => 'The attestation\'s id in the calling system'],
                                'tested_at' => ['type' => 'string', 'format' => 'date-time', 'description' => 'ISO 8601; not more than 1 day in the future'],
                                'tested_by' => ['type' => 'string', 'maxLength' => 128, 'description' => 'Letters, digits, spaces and . @ , ( ) \' - only, e.g. jdoe (Doe, Jane)'],
                                'what_tested' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 5000],
                                'expected_result' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 5000],
                                'outcome' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 5000],
                                'result' => ['type' => 'string', 'enum' => ['pass', 'fail']],
                                'failure_reason' => ['type' => 'string', 'maxLength' => 5000, 'nullable' => true, 'description' => 'Required (1-5000 characters) when result is fail; ignored and stored as null on a pass'],
                                'next_test_due' => ['type' => 'string', 'format' => 'date', 'nullable' => true],
                                'frequency_days' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 3650, 'nullable' => true],
                            ]]]],
                    ],
                    'responses' => [
                        '201' => ['description' => 'Created. data: {id, control_id, source, external_ref, tested_at, tested_by, result, failure_reason, next_test_due, evidence_id, created: true}'],
                        '200' => ['description' => 'Existing test (same source and external_ref) updated; created: false'],
                        '400' => ['description' => 'Validation error naming the field'],
                        '403' => ['description' => 'Write access required'],
                        '404' => ['description' => 'Control not found (unknown or inactive)'],
                        '409' => ['description' => 'external_ref belongs to another integration user or another control, or a concurrent write; retry'],
                    ],
                ],
            ],
            '/grc/evidence' => [
                'get' => [
                    'summary' => 'List evidence artifacts',
                    'description' => 'Retrieve evidence metadata (never file content) with expiration status, linked control ids, and SHA-256 / signing key id for signed evidence.',
                    'tags' => ['GRC'],
                    'parameters' => [
                        ['name' => 'limit', 'in' => 'query', 'description' => 'Max results (1-200)', 'schema' => ['type' => 'integer', 'default' => 50]],
                        ['name' => 'offset', 'in' => 'query', 'description' => 'Pagination offset', 'schema' => ['type' => 'integer', 'default' => 0]],
                        ['name' => 'updated_since', 'in' => 'query', 'description' => 'ISO 8601; only rows updated at or after it', 'schema' => ['type' => 'string', 'format' => 'date-time']],
                    ],
                    'responses' => ['200' => ['description' => 'Evidence list']],
                ],
            ],
            '/grc/policies' => [
                'get' => [
                    'summary' => 'List policies',
                    'description' => 'Retrieve all governance policies with version and approval status.',
                    'tags' => ['GRC'],
                    'responses' => ['200' => ['description' => 'Policy list']],
                ],
            ],
            '/grc/policies/{id}' => [
                'get' => [
                    'summary' => 'Get policy details',
                    'description' => 'Retrieve a single policy by ID.',
                    'tags' => ['GRC'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Policy ID', 'schema' => ['type' => 'integer']]],
                    'responses' => ['200' => ['description' => 'Policy details'], '404' => ['description' => 'Policy not found']],
                ],
            ],
            '/shadow-saas/apps' => [
                'get' => [
                    'summary' => 'List Shadow SaaS and Shadow AI apps',
                    'description' => 'Read-only app inventory: name, domain, category, user count, risk score, source, status, Grip sanction tag (lowercase) and AI depth. ai=1 returns AI apps only (AI depth present and not "No AI"). No owners, contacts or user rosters. Needs TPRM module access, and the token user must be a super admin or in the administrator, cyber_tprm or auditor group.',
                    'tags' => ['Shadow SaaS'],
                    'parameters' => [
                        ['name' => 'ai', 'in' => 'query', 'required' => false, 'description' => '1 = AI apps only', 'schema' => ['type' => 'integer', 'enum' => [0, 1]]],
                        ['name' => 'limit', 'in' => 'query', 'required' => false, 'description' => 'Max results (1-1000)', 'schema' => ['type' => 'integer', 'default' => 500, 'maximum' => 1000]],
                        ['name' => 'offset', 'in' => 'query', 'required' => false, 'description' => 'Pagination offset', 'schema' => ['type' => 'integer', 'default' => 0]],
                        ['name' => 'updated_since', 'in' => 'query', 'required' => false, 'description' => 'ISO 8601; only rows updated at or after it', 'schema' => ['type' => 'string', 'format' => 'date-time']],
                    ],
                    'responses' => ['200' => ['description' => 'App list with total, limit and offset'], '400' => ['description' => 'Invalid query parameter'], '403' => ['description' => 'No TPRM access, or the token user cannot view Shadow SaaS']],
                ],
            ],
            '/grc/assessments' => [
                'get' => [
                    'summary' => 'List maturity assessments',
                    'description' => 'Unified (CSF maturity) assessments, newest first (at most 500), with overall FairScore, compliance percentage and progress (progress_pct, validation_pct, avg_maturity). Read-only; never the report PDF or assessor notes. The token user must be an admin or in the administrator, cyber_grc, auditor or grc_contributors group.',
                    'tags' => ['GRC'],
                    'parameters' => [
                        ['name' => 'updated_since', 'in' => 'query', 'required' => false, 'description' => 'ISO 8601; only rows updated at or after it', 'schema' => ['type' => 'string', 'format' => 'date-time']],
                    ],
                    'responses' => ['200' => ['description' => 'Assessment list'], '403' => ['description' => 'The token user cannot view GRC assessments']],
                ],
            ],
            '/grc/assessments/{id}' => [
                'get' => [
                    'summary' => 'Get assessment results',
                    'description' => 'One assessment with per-domain scores against the newest maturity target, per-framework compliance, and up to 500 gaps (non-conforming, then partial questions). Scores and statuses only: no assessor notes, remediation text or names.',
                    'tags' => ['GRC'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Assessment ID', 'schema' => ['type' => 'integer']]],
                    'responses' => ['200' => ['description' => 'Assessment results'], '403' => ['description' => 'The token user cannot view GRC assessments'], '404' => ['description' => 'Assessment not found']],
                ],
            ],
            '/grc/audits' => [
                'get' => [
                    'summary' => 'List audits',
                    'description' => 'Retrieve all audits with framework association and finding counts.',
                    'tags' => ['GRC'],
                    'responses' => ['200' => ['description' => 'Audit list']],
                ],
            ],
            '/grc/audits/{id}' => [
                'get' => [
                    'summary' => 'Get audit details with findings',
                    'description' => 'Retrieve a single audit by ID including all findings sorted by severity.',
                    'tags' => ['GRC'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Audit ID', 'schema' => ['type' => 'integer']]],
                    'responses' => ['200' => ['description' => 'Audit details with findings'], '404' => ['description' => 'Audit not found']],
                ],
                'put' => [
                    'summary' => 'Update audit',
                    'description' => 'Update audit status and details. Requires read_write scope.',
                    'tags' => ['GRC'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Audit ID', 'schema' => ['type' => 'integer']]],
                    'requestBody' => [
                        'required' => true,
                        'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => [
                            'title' => ['type' => 'string', 'description' => 'Audit title'],
                            'status' => ['type' => 'string', 'description' => 'Audit status', 'enum' => ['planning', 'fieldwork', 'reporting', 'remediation', 'closed']],
                            'description' => ['type' => 'string', 'description' => 'Audit description'],
                            'audit_type' => ['type' => 'string', 'description' => 'Audit type', 'enum' => ['internal', 'external', 'certification', 'surveillance', 'readiness']],
                            'planned_start' => ['type' => 'string', 'format' => 'date', 'description' => 'Planned start date (YYYY-MM-DD)'],
                            'planned_end' => ['type' => 'string', 'format' => 'date', 'description' => 'Planned end date (YYYY-MM-DD)'],
                        ]]]],
                    ],
                    'responses' => ['200' => ['description' => 'Audit updated'], '403' => ['description' => 'Write access required']],
                ],
            ],
            '/grc/risks' => [
                'get' => [
                    'summary' => 'List risk register entries',
                    'description' => 'Risk register entries with owner display name, vendor_id, source/external_ref and control_id_list.',
                    'tags' => ['GRC'],
                    'parameters' => [
                        ['name' => 'limit', 'in' => 'query', 'description' => 'Max results (1-1000)', 'schema' => ['type' => 'integer', 'default' => 500]],
                        ['name' => 'offset', 'in' => 'query', 'description' => 'Pagination offset', 'schema' => ['type' => 'integer', 'default' => 0]],
                        ['name' => 'updated_since', 'in' => 'query', 'description' => 'ISO 8601; only rows updated at or after it', 'schema' => ['type' => 'string', 'format' => 'date-time']],
                        ['name' => 'status', 'in' => 'query', 'description' => 'identified, assessing, treating, monitoring, closed', 'schema' => ['type' => 'string']],
                        ['name' => 'source', 'in' => 'query', 'description' => 'Integration that created the risk (open_ctem)', 'schema' => ['type' => 'string']],
                    ],
                    'responses' => ['200' => ['description' => 'Risk register list']],
                ],
                'post' => [
                    'summary' => 'Create or re-sync an integration risk',
                    'description' => 'Requires a read/write token with GRC access. Idempotent by (source, external_ref): a repeat updates title, description, treatment_plan, status and review_date only. Fields: source (open_ctem), external_ref, title, description, risk_category, likelihood, impact, risk_treatment, treatment_plan, status, review_date (YYYY-MM-DD), vendor_id, control_ids. owner_user_id is never accepted.',
                    'tags' => ['GRC'],
                    'responses' => ['201' => ['description' => 'Created'], '200' => ['description' => 'Existing risk updated'], '400' => ['description' => 'Validation error'], '409' => ['description' => 'external_ref owned by another integration user']],
                ],
            ],
            '/grc/risks/{id}' => [
                'get' => [
                    'summary' => 'Get a risk',
                    'tags' => ['GRC'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                    'responses' => ['200' => ['description' => 'Risk'], '404' => ['description' => 'Not found']],
                ],
                'put' => [
                    'summary' => 'Update an integration risk',
                    'description' => 'Only a risk created through the API by this token\'s user (same source). Updatable: title, description, treatment_plan, status, review_date. Any other field is refused with 400; any other risk answers 404.',
                    'tags' => ['GRC'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                    'responses' => ['200' => ['description' => 'Updated'], '400' => ['description' => 'Validation error'], '404' => ['description' => 'Not found']],
                ],
            ],
            '/grc/risks/{id}/review' => [
                'put' => [
                    'summary' => 'Review update on any risk',
                    'description' => 'Change status, review_date and/or treatment_plan on any risk, including ones people created. Requires read_write scope, a token user who may edit risks (admin or cyber_grc), and acting_user (who made the change in the calling tool, 1-128 characters). Every other field stays FairTPRM-only and is refused with 400. The audit log keeps the token, acting_user and the before and after values.',
                    'tags' => ['GRC'],
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'description' => 'Risk ID', 'schema' => ['type' => 'integer']]],
                    'requestBody' => [
                        'required' => true,
                        'content' => ['application/json' => ['schema' => ['type' => 'object', 'required' => ['acting_user'], 'properties' => [
                            'acting_user' => ['type' => 'string', 'maxLength' => 128, 'description' => 'Person who made the change in the calling tool, e.g. jdoe (Doe, Jane)'],
                            'status' => ['type' => 'string', 'enum' => ['identified', 'assessing', 'treating', 'monitoring', 'closed']],
                            'review_date' => ['type' => 'string', 'format' => 'date', 'nullable' => true],
                            'treatment_plan' => ['type' => 'string', 'maxLength' => 10000, 'nullable' => true],
                        ]]]],
                    ],
                    'responses' => ['200' => ['description' => 'Updated risk (same shape as GET /grc/risks/{id})'], '400' => ['description' => 'Invalid field or missing acting_user'], '403' => ['description' => 'Write access required, or the token user cannot edit risks'], '404' => ['description' => 'Risk not found'], '405' => ['description' => 'Method not allowed']],
                ],
            ],
            '/grc/crosswalk' => [
                'get' => [
                    'summary' => 'Get framework crosswalk',
                    'description' => 'Retrieve the requirement-level mapping between two compliance frameworks.',
                    'tags' => ['GRC'],
                    'parameters' => [
                        ['name' => 'source_framework_id', 'in' => 'query', 'required' => true, 'description' => 'Source framework ID', 'schema' => ['type' => 'integer']],
                        ['name' => 'target_framework_id', 'in' => 'query', 'required' => true, 'description' => 'Target framework ID', 'schema' => ['type' => 'integer']],
                    ],
                    'responses' => ['200' => ['description' => 'Crosswalk mapping data']],
                ],
            ],
            '/grc/monitors' => [
                'get' => [
                    'summary' => 'List continuous monitors',
                    'description' => 'Continuous monitors with check_type, collector_class, control_ids, last_result and last_run_at. Never returns collector config or integration credentials.',
                    'tags' => ['GRC'],
                    'parameters' => [
                        ['name' => 'updated_since', 'in' => 'query', 'description' => 'ISO 8601; only rows updated at or after it', 'schema' => ['type' => 'string', 'format' => 'date-time']],
                    ],
                    'responses' => ['200' => ['description' => 'Monitor list with status']],
                ],
            ],
        ];
    }
}
