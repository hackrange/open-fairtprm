<?php
// cyber-todo.php: Filters and the todo, completed and import data. Included in place; runs in the page's scope.
// Filter and display parameters -- the sidebar lets users narrow down by type,
// status, priority, and overdue items. Defaults to "open" because that's what
// you usually care about (nobody opens a todo list to admire completed work).
$typeFilter = $_GET['type'] ?? '';
$statusFilter = $_GET['status'] ?? 'open';
$priorityFilter = $_GET['priority'] ?? '';
$pastDueFilter = $_GET['past_due'] ?? '';
$assignedFilter = $_GET['assigned'] ?? '';
// SECURITY (IDOR): only administrators may filter the to-do list by an arbitrary
// assignee. Non-admins are clamped to their own user ID so they cannot enumerate
// another user's assigned cards by tampering with ?assigned=<other uid>. The only
// legitimate non-admin consumer is the "Assigned to Me" sidebar link, which always
// passes the current user's own ID.
if ($assignedFilter !== '' && !$isAdmin && (int)$assignedFilter !== (int)$user['id']) {
    $assignedFilter = (string)(int)$user['id'];
}
$showSnoozed = ($_GET['snoozed'] ?? '') === '1';

// Now for the main event: CyberTodoService gathers ALL the todo items from
// 7 different sources (certs, rescores, score drops, annual reviews, unapproved,
// untiered, and custom user todos), then enriches, filters, and sorts them.
$todoItems = [];

try {
    // One service call replaces ~500 lines of inline queries.
    // See CyberTodoService::gatherAllTodoItems() for all 7 sources.
    $todoItems = $todoService->gatherAllTodoItems();
} catch (Exception $e) {
    error_log('Cyber To-Do fetch error: ' . $e->getMessage());
    $error = t('cyber-todo.error_loading_items') . $e->getMessage();
}

// Import audit log data + activity enrichment + filtering + sorting.
// All the data assembly that used to take 500 lines now fits in a few calls.
$importActivities = [];
try {
    $importActivities = $todoService->getImportActivities();
} catch (Exception $e) {
    error_log('Import activities fetch error: ' . $e->getMessage());
}

// Enrich each item with its activity history (notes, status changes, etc.)
$todoService->enrichWithActivities($todoItems);

// Apply all the user's filters and sort by priority then date
$todoItems = $todoService->filterAndSort($todoItems, $typeFilter, $statusFilter, $priorityFilter, $pastDueFilter, $assignedFilter);

// Snooze filtering -- separate snoozed items from active ones
$snoozedItemCount = 0;
$snoozedLookup = [];
try {
    $dbSnooze = Database::getInstance();
    $snoozedRows = $dbSnooze->fetchAll(
        "SELECT todo_type, reference_type, reference_id, snoozed_until FROM cyber_todo_snoozes WHERE snoozed_until > NOW()"
    );
    foreach ($snoozedRows as $row) {
        $snoozedLookup[$row['todo_type'] . ':' . $row['reference_type'] . ':' . $row['reference_id']] = $row['snoozed_until'];
    }
} catch (Exception $e) {
    // Table may not exist yet
}
if (!empty($snoozedLookup)) {
    if ($showSnoozed) {
        // Show ONLY snoozed items
        $todoItems = array_values(array_filter($todoItems, function($item) use ($snoozedLookup) {
            $key = ($item['type'] ?? '') . ':' . ($item['reference_type'] ?? '') . ':' . ($item['reference_id'] ?? '');
            return isset($snoozedLookup[$key]);
        }));
        $snoozedItemCount = count($todoItems);
    } else {
        // Count snoozed items before filtering them out
        foreach ($todoItems as $item) {
            $key = ($item['type'] ?? '') . ':' . ($item['reference_type'] ?? '') . ':' . ($item['reference_id'] ?? '');
            if (isset($snoozedLookup[$key])) $snoozedItemCount++;
        }
        // Hide snoozed items from normal view
        $todoItems = array_values(array_filter($todoItems, function($item) use ($snoozedLookup) {
            $key = ($item['type'] ?? '') . ':' . ($item['reference_type'] ?? '') . ':' . ($item['reference_id'] ?? '');
            return !isset($snoozedLookup[$key]);
        }));
    }
}

// Count items by type for the sidebar filter badges (e.g. "SRS Rescore (12)")
$typeCounts = $todoService->countByType($todoItems);

// PHP-level pagination of the combined/filtered results
require_once __DIR__ . '/../../classes/Pagination.php';
$todoPgParams = Pagination::getParams(['per_page' => 25, 'sort_column' => 'priority', 'sort_dir' => 'ASC']);
$todoPerPage = $todoPgParams['per_page'];
$todoCurrentPage = $todoPgParams['page'];
$todoTotalItems = count($todoItems);
$todoPg = Pagination::paginate($todoTotalItems, $todoPerPage, $todoCurrentPage);
$paginatedTodoItems = array_slice($todoItems, $todoPg['offset'], $todoPerPage);

// Fetch completed/closed actions for the "Completed Actions" tab at the bottom.
$searchQuery = trim($_GET['completed_search'] ?? '');
$searchingAllHistory = !empty($searchQuery);
$completedActions = [];
try {
    $completedActions = $todoService->getCompletedActions($searchQuery);
} catch (Exception $e) {
    // Table may not exist yet
}

// Final stats for the header badges: how many open vs closed items do we have?
$openCount = count(array_filter($todoItems, function($i) { return empty($i['activities']) || $i['has_open_activities']; }));
$closedCount = count(array_filter($todoItems, function($i) { return !empty($i['activities']) && !$i['has_open_activities']; }));

// Active users for assignment dropdowns
$activeUsers = [];
try {
    $activeUsers = $db->fetchAll("
        SELECT DISTINCT u.id, u.username, u.full_name
        FROM users u
        INNER JOIN user_acl_groups uag ON u.id = uag.user_id
        INNER JOIN acl_groups ag ON uag.group_id = ag.id
        WHERE u.is_active = 1 AND ag.group_name IN ('cyber_tprm', 'administrator')
        ORDER BY u.full_name ASC, u.username ASC
    ");
} catch (Exception $e) {
    // Users table may not exist yet during initial setup
}

// Count items assigned to the current user (for sidebar badge)
$myAssignedCount = 0;
$currentUserId = (int)$user['id'];
foreach ($todoItems as $ti) {
    if (!empty($ti['assigned_to']) && (int)$ti['assigned_to'] === $currentUserId) {
        $myAssignedCount++;
        continue;
    }
    if (!empty($ti['activities'])) {
        foreach ($ti['activities'] as $act) {
            if (!empty($act['assigned_to']) && (int)$act['assigned_to'] === $currentUserId) {
                $myAssignedCount++;
                break;
            }
        }
    }
}
