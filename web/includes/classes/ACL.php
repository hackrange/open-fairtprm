<?php
require_once __DIR__ . '/ACL/Membership.php';
require_once __DIR__ . '/ACL/Groups.php';
require_once __DIR__ . '/ACL/Manage.php';
require_once __DIR__ . '/ACL/Sync.php';

/**
 * Access Control List (ACL) Manager - The Velvet Rope of Permissions
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Group-based permissions system that figures out who can do what. Users get
 * assigned to groups, groups get permissions, and this class is the middleman
 * that answers the eternal question: "am I allowed to do this?" It's like a
 * nightclub bouncer with a clipboard, except the clipboard is a database and
 * the nightclub is your application. Features an in-memory cache so we're not
 * hammering the DB with permission checks on every single request. Because
 * nobody likes a slow bouncer.
 */

class ACL {
    use ACLMembership,
        ACLGroups,
        ACLManage,
        ACLSync;

    // Singleton -- one permissions gatekeeper to rule them all
    private static $instance = null;

    // Database and session references
    private $db;
    private $session;

    // In-memory cache for user groups and permissions.
    // Saves us from hitting the DB repeatedly in a single request.
    // Gets cleared when group memberships or permissions change.
    private $cache = [];

    // Group names reserved for the shipped/system groups. A custom (admin-created)
    // group may NEVER use one of these. The names aren't just labels -- they carry
    // hard-coded authorization meaning all over the app (e.g. hasGroup('administrator'),
    // hasGroup('cyber_tprm')), so letting someone mint a group with one of these names
    // would be a privilege-escalation path. Kept lowercase for case-insensitive checks.
    const RESERVED_GROUP_NAMES = [
        'administrator', 'cyber_tprm', 'procurement', 'stakeholder',
        'auditor', 'cyber_grc', 'grc_contributors', 'legal', 'posture_management',
        'super_admin', 'superadmin', 'admin', 'root',
        'employee_nda_hr', 'employee_nda_legal',
    ];

    // Permission actions considered "read-like". Everything else is treated as a
    // write/mutate capability. The admin UI uses this to offer Read vs Read & Write
    // capability presets per resource, while still persisting individual codes.
    // (A read grant must NEVER imply write; write implies read by also including
    // the read-tier codes.)
    const READ_ACTIONS = [
        'read', 'read_own', 'read_assigned', 'view', 'list', 'export', 'download',
    ];

    /**
     * Private constructor -- grabs DB and session instances.
     * Nothing fancy here, just wiring up dependencies.
     */
    private function __construct() {
        $this->db = Database::getInstance();
        $this->session = Session::getInstance();
    }

    /**
     * Singleton accessor. Same pattern as everywhere else in this codebase.
     * One ACL instance per request is plenty.
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // ========================================================================
    // Group management (custom groups, cloning, and the permission matrix)
    //
    // These power the admin "ACL Group Management" page. The shipped default
    // groups are flagged is_system = 1 and are protected here: they cannot be
    // renamed, deleted, or have their permission set rewritten. Admins create
    // custom groups (is_system = 0), optionally copying ("cloning") an existing
    // group's permissions as a starting point, then tune the permission matrix.
    // ========================================================================

}
