<?php
// vendor-annual-reviews-list.php: Permission checks, flash messages, the filter, the review list with stakeholders,
// counts and helpers. Included in place; runs in the page's scope.
// ============================================================================
// PERMISSION CHECKS
// Two tiers: read-all (admins see everything) and read-assigned (stakeholders
// only see their vendors). Also check if the user can actually submit reviews.
// ============================================================================
$canReadAll = $acl->hasPermission('annual_review.read');
$canReadAssigned = $acl->hasPermission('annual_review.read_assigned');
$canCreate = $acl->hasPermission('annual_review.create');

// Figure out what kind of user we're dealing with -- stakeholder-only gets
// a simplified sidebar, while admins get the full enchilada
$session = Session::getInstance();
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || $acl->hasGroup('administrator');
$isProcurement = $acl->hasGroup(['procurement', 'legal']);
$isCyberTPRM = $acl->hasGroup('cyber_tprm');
$isStakeholderGroup = $acl->hasGroup('stakeholder');
$isStakeholderOnly = $isStakeholderGroup && !$isAdmin && !$isProcurement && !$isCyberTPRM;

// Navigation visibility flags -- controls what shows up in the sidebar
$showFairModule = (hasPermission('analysis.create') ||
                  hasPermission('analysis.read') ||
                  $isCyberTPRM ||
                  $isAdmin) && !$isStakeholderOnly;

$showSRSModule = ($isCyberTPRM || $isAdmin) && !$isStakeholderOnly;
$showOnboarding = $canReadAll || $canReadAssigned;

// If you can't read any reviews at all, you're in the wrong place
if (!$canReadAll && !$canReadAssigned) {
    http_response_code(403);
    die(e(t('vendor-annual-reviews-list.access_denied')));
}

// ============================================================================
// SUCCESS/ERROR MESSAGES FROM REDIRECTS
// These come from query params set by other pages (like the review form)
// ============================================================================
$success = '';
$error = '';
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'reviewed':
            $success = t('vendor-annual-reviews-list.success_reviewed');
            break;
    }
}
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'not_found':
            $error = t('vendor-annual-reviews-list.error_not_found');
            break;
        case 'permission_denied':
            $error = t('vendor-annual-reviews-list.error_permission');
            break;
    }
}

// Filter parameters -- default to showing overdue first because those need attention
$statusFilter = isset($_GET['filter']) && in_array($_GET['filter'], ['overdue', 'due_soon', 'all', 'completed'], true) ? $_GET['filter'] : 'overdue';
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

// ============================================================================
// DUE DATE CALCULATOR
// Figures out when a vendor's next annual review is due.
// Checks last review + 365 days first, then falls back to approval date + 365.
// Why 365 and not "one year"? Because leap years are someone else's problem.
// ============================================================================
function calculateReviewDueDate($vendor) {
    if ($vendor['status'] !== 'approved') return null;

    // Last review + 365 days is the most common case
    if (!empty($vendor['last_annual_review'])) {
        return date('Y-m-d', strtotime($vendor['last_annual_review'] . ' +365 days'));
    }

    // No reviews yet -- use the approval/submission date
    $approvalDate = $vendor['submitted_at'] ?? $vendor['created_at'];
    if (empty($approvalDate)) return null;

    return date('Y-m-d', strtotime($approvalDate . ' +365 days'));
}

// ============================================================================
// REVIEW STATUS CALCULATOR
// Takes a vendor and returns a status object with label, CSS class, and days.
// Three states: overdue (you're in trouble), due soon (tick tock), or OK (chill).
// ============================================================================
function getReviewStatus($vendor) {
    // Use the stored due date if available, otherwise calculate it
    $dueDate = !empty($vendor['last_annual_review_due'])
        ? $vendor['last_annual_review_due']
        : calculateReviewDueDate($vendor);

    if (empty($dueDate)) {
        return ['label' => 'N/A', 'class' => 'status-na', 'days' => 0, 'due_date' => null];
    }

    $now = strtotime(date('Y-m-d'));
    $due = strtotime($dueDate);
    $daysDiff = floor(($due - $now) / 86400);

    if ($daysDiff < 0) {
        // Overdue -- time to send angry emails
        $daysOverdue = abs($daysDiff);
        return [
            'label' => $daysOverdue . ' days overdue',
            'class' => 'status-overdue',
            'days' => $daysDiff,
            'due_date' => $dueDate
        ];
    } elseif ($daysDiff <= 30) {
        // Due soon -- gentle nudge territory
        return [
            'label' => 'Due in ' . $daysDiff . ' days',
            'class' => 'status-due-soon',
            'days' => $daysDiff,
            'due_date' => $dueDate
        ];
    } else {
        // All good -- nothing to see here
        return [
            'label' => 'Due ' . date('M j, Y', strtotime($dueDate)),
            'class' => 'status-ok',
            'days' => $daysDiff,
            'due_date' => $dueDate
        ];
    }
}

// ============================================================================
// BUILD THE MAIN QUERY
// Pull all approved vendors with their review info. If user is stakeholder-only,
// add a WHERE clause to filter to just their assigned vendors.
// ============================================================================
$params = [];
$whereConditions = ['r.status = :approved_status'];
$params[':approved_status'] = 'approved';

if ($canReadAll) {
    // Admins see everything -- no additional filters needed
} elseif ($canReadAssigned) {
    // Stakeholders only see their vendors -- check the junction table
    $whereConditions[] = "EXISTS (
        SELECT 1 FROM vendor_onboarding_stakeholders s
        WHERE s.request_id = r.id AND s.user_id = :user_id
    )";
    $params[':user_id'] = $user['id'];
}

// Search filter -- matches vendor name or type
if (!empty($searchQuery)) {
    $whereConditions[] = "(r.vendor_name LIKE :search OR r.vendor_type LIKE :search2)";
    $params[':search'] = '%' . $searchQuery . '%';
    $params[':search2'] = '%' . $searchQuery . '%';
}

$whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

// The big query -- pulls vendor info, creator info, last review date, and stakeholder names
// Uses subqueries because JOINs would give us duplicate rows for multi-stakeholder vendors
$query = "
    SELECT r.*,
           u.full_name as created_by_name,
           u.email as created_by_email,
           (SELECT MAX(review_date) FROM vendor_annual_reviews WHERE vendor_request_id = r.id) as last_review_date,
           (SELECT GROUP_CONCAT(CONCAT(us.full_name, ' (', us.email, ')') SEPARATOR ', ')
            FROM vendor_onboarding_stakeholders s
            LEFT JOIN users us ON s.user_id = us.id
            WHERE s.request_id = r.id AND s.role <> 'alternate') as stakeholders
    FROM vendor_onboarding_requests r
    LEFT JOIN users u ON r.created_by = u.id
    {$whereClause}
    ORDER BY r.last_annual_review_due ASC, r.updated_at DESC
";

$allRequests = $db->fetchAll($query, $params);

// ============================================================================
// CALCULATE STATUSES AND APPLY FILTERS
// Loop through all vendors, calculate their review status, count them up
// for the filter badges, and then apply the selected filter.
// ============================================================================
$requests = [];
$dueSoonCount = 0;
$overdueCount = 0;
$completedRecentCount = 0;

foreach ($allRequests as $request) {
    $status = getReviewStatus($request);
    $request['review_status'] = $status;

    // Count for the filter tab badges
    if ($status['days'] < 0) {
        $overdueCount++;
    } elseif ($status['days'] <= 30) {
        $dueSoonCount++;
    }

    // Check if this vendor was reviewed in the last 30 days
    if (!empty($request['last_review_date'])) {
        $reviewDate = strtotime($request['last_review_date']);
        $thirtyDaysAgo = strtotime('-30 days');
        if ($reviewDate >= $thirtyDaysAgo) {
            $completedRecentCount++;
        }
    }

    // Apply the selected status filter -- each tab shows different vendors
    switch ($statusFilter) {
        case 'overdue':
            if ($status['days'] < 0) {
                $requests[] = $request;
            }
            break;
        case 'due_soon':
            if ($status['days'] >= 0 && $status['days'] <= 30) {
                $requests[] = $request;
            }
            break;
        case 'all':
            // "All Action Needed" = overdue + due soon combined
            if ($status['days'] <= 30) {
                $requests[] = $request;
            }
            break;
        case 'completed':
            // Recently completed = reviewed in last 30 days
            if (!empty($request['last_review_date'])) {
                $reviewDate = strtotime($request['last_review_date']);
                $thirtyDaysAgo = strtotime('-30 days');
                if ($reviewDate >= $thirtyDaysAgo) {
                    $requests[] = $request;
                }
            }
            break;
    }
}

$totalActionableCount = $dueSoonCount + $overdueCount;

// ============================================================================
// HELPER: EXTRACT STAKEHOLDER NAMES
// The stakeholders column comes back as "Name (email), Name (email)".
// This helper strips out the emails for a cleaner display in the table.
// ============================================================================
function getStakeholderNames($stakeholdersString) {
    if (empty($stakeholdersString)) return 'None assigned';

    $names = [];
    $parts = explode(', ', $stakeholdersString);
    foreach ($parts as $part) {
        if (preg_match('/^(.+?)\s*\(/', $part, $matches)) {
            $names[] = $matches[1];
        }
    }
    return !empty($names) ? implode(', ', $names) : $stakeholdersString;
}
