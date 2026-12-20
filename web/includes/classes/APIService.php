<?php
require_once __DIR__ . '/APIService/Tokens.php';
require_once __DIR__ . '/APIService/Swagger.php';
require_once __DIR__ . '/APIService/SwaggerPaths.php';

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
    use APIServiceTokens,
        APIServiceSwagger,
        APIServiceSwaggerPaths;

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

}
