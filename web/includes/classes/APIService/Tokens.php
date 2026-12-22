<?php
// APIService: API tokens: create, authenticate, rate limit, module and write access, request log, IP allowlist, revoke
// and delete. A trait of APIService: methods only; its constants and properties stay on the class.

trait APIServiceTokens
{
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

        // A token acts for a user: it stops working when that account is switched off, departed or removed.
        if (!empty($token['user_id'])) {
            $owner = $this->db->fetchOne('SELECT * FROM users WHERE id = :id', [':id' => (int)$token['user_id']]);
            if (!$owner || (int)$owner['is_active'] !== 1 || ($owner['departed_at'] ?? null) !== null) {
                $this->logRequest($token['id'], $_SERVER['REQUEST_METHOD'] ?? 'GET',
                    $_SERVER['REQUEST_URI'] ?? '/', $clientIp, 401, null,
                    'Token user is not active');
                return null;
            }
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
}
