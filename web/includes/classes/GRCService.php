<?php
require_once __DIR__ . '/GRCService/Frameworks.php';
require_once __DIR__ . '/GRCService/Controls.php';
require_once __DIR__ . '/GRCService/Compliance.php';
require_once __DIR__ . '/GRCService/Scopes.php';
require_once __DIR__ . '/GRCService/Catalog.php';
require_once __DIR__ . '/GRCService/Labels.php';

/**
 * GRC Unified Compliance Engine - Core Service
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The beating heart of the GRC module. Handles frameworks, internal controls,
 * requirement mappings, evidence, crosswalking between frameworks, and
 * compliance analytics. Think of it as Vanta + Drata + Apptega having a baby
 * that actually understands your database schema.
 *
 * The key architectural insight: a single Internal Control can map to multiple
 * Framework Requirements. Complete an audit for SOC 2 and those same controls
 * carry over when you start ISO 27001. No re-entering data, no duplicate work.
 */

class GRCService {
    use GRCServiceFrameworks,
        GRCServiceControls,
        GRCServiceCompliance,
        GRCServiceScopes,
        GRCServiceCatalog,
        GRCServiceLabels;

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
