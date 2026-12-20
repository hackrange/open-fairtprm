<?php
require_once __DIR__ . '/BreachAlertService/Alerts.php';
require_once __DIR__ . '/BreachAlertService/Scans.php';
require_once __DIR__ . '/BreachAlertService/Research.php';
require_once __DIR__ . '/BreachAlertService/Osint.php';

/**
 * Breach / Cyber Alert Service
 *
 * Manages breach alert lifecycle: creation, deduplication, status transitions,
 * email notifications, and AI-powered breach research via the configured
 * AI platform (OpenWebUI / LibreChat).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */

class BreachAlertService {
    use BreachAlertServiceAlerts,
        BreachAlertServiceScans,
        BreachAlertServiceResearch,
        BreachAlertServiceOsint;

    private static ?BreachAlertService $instance = null;
    private Database $db;

    /** Flag set when completeScan() has been called — prevents the shutdown handler from overwriting the result. */
    private bool $scanCompleted = false;

    /** Lazily constructed evidence validator (see getValidator()). */
    private ?BreachEvidenceValidator $validator = null;

    private function __construct() {
        $this->db = Database::getInstance();
    }

    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // =========================================================================
    // ALERT CRUD
    // =========================================================================

    // =========================================================================
    // ON-DEMAND SCAN STATUS (background queue pattern)
    // =========================================================================

    // =========================================================================
    // AI-POWERED BREACH RESEARCH
    // =========================================================================

    // =========================================================================
    // OSINT EXPOSURE RESEARCH
    // =========================================================================

}
