<?php
declare(strict_types=1);

require_once __DIR__ . '/CyberTodoService/Sources.php';
require_once __DIR__ . '/CyberTodoService/Activities.php';
require_once __DIR__ . '/CyberTodoService/ActivityEdits.php';
require_once __DIR__ . '/CyberTodoService/ScheduledActions.php';

/**
 * Cyber To-Do Service - The brain behind the TPRM team's paranoid task manager
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Consolidates all the todo item assembly, CRUD operations, and filtering logic
 * that used to live inline in cyber-todo.php. Each "source" of todo items
 * (cert expirations, SRS rescores, score drops, annual reviews, unapproved vendors,
 * untiered vendors, and custom user todos) is its own method, making it possible
 * to test and extend without scrolling through 2400 lines of mixed PHP and HTML.
 */
class CyberTodoService
{
    use CyberTodoServiceSources,
        CyberTodoServiceActivities,
        CyberTodoServiceActivityEdits,
        CyberTodoServiceScheduledActions;

    private Database $db;
    private SRSService $srsService;
    private static ?array $allItems = null;

    public function __construct(Database $db, SRSService $srsService)
    {
        $this->db = $db;
        $this->srsService = $srsService;
    }

    // ========================================================================
    // Todo Item Assembly -- each method returns items in a consistent format
    // ========================================================================

    // ========================================================================
    // Activity & Status Enrichment
    // ========================================================================

    /**
     * Activity types that are free-form, user-authored entries and therefore
     * editable/deletable by their author. System-generated bookkeeping rows
     * (status_change, import, revert) are deliberately excluded -- those form
     * the audit trail and must not be rewritten or removed from the UI.
     */
    private const EDITABLE_ACTIVITY_TYPES = ['note', 'action', 'reminder'];

    // ========================================================================
    // Scheduled Actions (Action Plan tab) -- shared executor used by BOTH the
    // "Run Onboarding Scheduled Actions" cron and the manual Create To-Do modal.
    // Each supported action is tied to a vendor and, when it fires, leaves a
    // Cyber To-Do trail linking back to that vendor's Action Plan tab.
    // ========================================================================

    /** Action keys understood by executeScheduledAction(). */
    public const SCHEDULED_ACTION_LABELS = [
        'contact_vendor'      => 'Contact Vendor',
        'contact_stakeholder' => 'Contact Stakeholder',
        'send_assessment'     => 'Send Assessment',
        'force_annual_review' => 'Force Annual Review',
    ];

}
