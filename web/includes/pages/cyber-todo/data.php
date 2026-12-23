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

// CyberTodoService gathers every source (certificates, rescores, score drops, annual reviews, approvals, tiers, custom
// to-dos, contracts). $openItems is what the cards, the sidebar and the dashboard count; the filters only narrow the list.
$allTodoItems = [];
$openItems = [];
try {
    $allTodoItems = $todoService->allItems();
    $openItems = $todoService->openItems();
} catch (Exception $e) {
    error_log('Cyber To-Do fetch error: ' . $e->getMessage());
    $error = t('cyber-todo.error_loading_items') . $e->getMessage();
}

$importActivities = [];
try {
    $importActivities = $todoService->getImportActivities();
} catch (Exception $e) {
    error_log('Import activities fetch error: ' . $e->getMessage());
}

// Snoozed items stay out of the list; the Snoozed card shows only them
$snoozedLookup = $todoService->snoozed();
$isSnoozed = fn($item) => isset($snoozedLookup[CyberTodoService::itemKey($item)]);
$snoozedItemCount = count(array_filter($todoService->filterAndSort($allTodoItems, '', 'open', '', ''), $isSnoozed));
$todoItems = $todoService->filterAndSort($allTodoItems, $typeFilter, $statusFilter, $priorityFilter, $pastDueFilter, $assignedFilter);
$todoItems = array_values(array_filter($todoItems, fn($i) => $isSnoozed($i) === $showSnoozed));

// The cards describe the whole open list, or the open list of one person on "Assigned to Me"
$cardItems = $assignedFilter === '' ? $openItems : CyberTodoService::assignedTo($openItems, (int)$assignedFilter);
$typeCounts = $todoService->countByType($cardItems);
$highCount = count(array_filter($cardItems, fn($i) => $i['priority'] <= 2));
$pastDueCount = count(array_filter($cardItems, [CyberTodoService::class, 'isPastDue']));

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
