<?php
require_once __DIR__ . '/UnifiedAssessmentService/Catalog.php';
require_once __DIR__ . '/UnifiedAssessmentService/Assessments.php';
require_once __DIR__ . '/UnifiedAssessmentService/Responses.php';
require_once __DIR__ . '/UnifiedAssessmentService/Scoring.php';
require_once __DIR__ . '/UnifiedAssessmentService/Workflow.php';
require_once __DIR__ . '/UnifiedAssessmentService/Seeding.php';

/**
 * FairScore Unified Assessment Engine - Core Service
 *
 * Author: Tim Rice - Hack Range
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Handles the unified assessment lifecycle: creating assessments, recording
 * responses, calculating FairScore maturity ratings, managing assignments
 * and tasks, detecting gaps, and integrating with the risk register.
 */

class UnifiedAssessmentService {
    use UnifiedAssessmentServiceCatalog,
        UnifiedAssessmentServiceAssessments,
        UnifiedAssessmentServiceResponses,
        UnifiedAssessmentServiceScoring,
        UnifiedAssessmentServiceWorkflow,
        UnifiedAssessmentServiceSeeding;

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
