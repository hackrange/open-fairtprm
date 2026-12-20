<?php
require_once __DIR__ . '/PolicyService/Policies.php';
require_once __DIR__ . '/PolicyService/Versions.php';
require_once __DIR__ . '/PolicyService/Lifecycle.php';

/**
 * Policy Management Service - The "Living Document" Engine
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Manages the complete policy lifecycle: draft, review, approve, publish, and retire.
 * Tracks version history with full Markdown content, employee acknowledgments
 * (digital signatures), and annual review schedules. Because auditors love
 * seeing that your acceptable use policy was actually read by someone.
 *
 * Policies link to frameworks and controls, so when an auditor asks
 * "show me your access control policy," you can also show every framework
 * requirement it satisfies and every control that implements it.
 */

class PolicyService {
    use PolicyServicePolicies,
        PolicyServiceVersions,
        PolicyServiceLifecycle;

    private static $instance = null;
    private $db;

    private function __construct() {
        $this->db = Database::getInstance();
    }

    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

}
