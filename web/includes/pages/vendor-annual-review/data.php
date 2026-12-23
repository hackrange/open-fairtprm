<?php
// vendor-annual-review.php: The vendor request, stakeholder access, prior review, due date and contact details.
// Included in place; runs in the page's scope.
// ============================================================================
// GET THE VENDOR REQUEST
// Grab the request ID from the URL. No ID = back to the list with you.
// ============================================================================
$requestId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($requestId <= 0) {
    redirect('vendor-annual-reviews-list.php?error=not_found');
}

// Fetch the vendor request from the database, including who created it
$request = $db->fetchOne(
    "SELECT r.*, u.full_name as created_by_name, u.email as created_by_email
     FROM vendor_onboarding_requests r
     LEFT JOIN users u ON r.created_by = u.id
     WHERE r.id = :id",
    [':id' => $requestId]
);

// No request found? Back to the list. Do not pass Go, do not collect $200.
if (!$request) {
    redirect('vendor-annual-reviews-list.php?error=not_found');
}

// ============================================================================
// STAKEHOLDER ACCESS CHECK
// If you can't read all reviews, we check if you're a stakeholder for this
// specific vendor. No stakeholder relationship = no entry. It's like a VIP list.
// ============================================================================
if (!$canReadAll) {
    $isStakeholder = $db->fetchOne(
        "SELECT 1 FROM vendor_onboarding_stakeholders WHERE request_id = :request_id AND user_id = :user_id",
        [':request_id' => $requestId, ':user_id' => $user['id']]
    );

    if (!$isStakeholder) {
        redirect('vendor-annual-reviews-list.php?error=permission_denied');
    }
}

// An alternate stakeholder reviews on the stakeholder's behalf but cannot hand
// the stakeholder role to someone else (api/annual-review-submit.php refuses
// it), so question 1 is answered "yes" for them and hidden.
$viewerLink = $db->fetchOne(
    "SELECT role FROM vendor_onboarding_stakeholders WHERE request_id = :request_id AND user_id = :user_id",
    [':request_id' => $requestId, ':user_id' => $user['id']]
);
$viewerIsAlternate = $viewerLink && ($viewerLink['role'] ?? '') === 'alternate'
    && !($acl->hasGroup('administrator') || $acl->hasGroup('cyber_tprm') || Session::getInstance()->get('is_super_admin'));

// api/search-users.php wants 3 characters from a stakeholder, 2 from those who may assign stakeholders.
$userSearchMin = ($acl->hasPermission('onboarding.assign_stakeholder') || $acl->hasGroup(['administrator', 'procurement', 'legal'])
    || Auth::getInstance()->isAdmin() || Session::getInstance()->get('is_super_admin')) ? 2 : 3;

// Only approved vendors get annual reviews -- if it's not approved, bail out
if ($request['status'] !== 'approved') {
    redirect('vendor-annual-reviews-list.php?error=not_approved');
}

// Fetch the current stakeholders for this vendor -- we show them in the context box
$stakeholders = $db->fetchAll(
    "SELECT s.*, u.full_name, u.email
     FROM vendor_onboarding_stakeholders s
     LEFT JOIN users u ON s.user_id = u.id
     WHERE s.request_id = :request_id AND s.role <> 'alternate'
     ORDER BY u.full_name",
    [':request_id' => $requestId]
);

// Get the last review for this vendor, if one exists.
// We pre-fill some fields from the last review because we're nice like that.
$lastReview = $db->fetchOne(
    "SELECT r.*, u.full_name as reviewer_name
     FROM vendor_annual_reviews r
     LEFT JOIN users u ON r.reviewer_user_id = u.id
     WHERE r.vendor_request_id = :request_id
     ORDER BY r.review_date DESC
     LIMIT 1",
    [':request_id' => $requestId]
);

// ============================================================================
// DUE DATE CALCULATOR
// Same logic as the list page -- figures out when the review is actually due.
// Priority: stored due date > last review + 365 days > approval date + 365 days.
// Because apparently "one year" means 365 days, not "next January" or whatever.
// ============================================================================
function calculateReviewDueDate($request) {
    if ($request['status'] !== 'approved') return null;

    // Check if there's a manually set due date first
    if (!empty($request['last_annual_review_due'])) {
        return $request['last_annual_review_due'];
    }

    // Last review date + 365 days -- the most common scenario
    if (!empty($request['last_annual_review'])) {
        return date('Y-m-d', strtotime($request['last_annual_review'] . ' +365 days'));
    }

    // No reviews yet? Use the approval/submission date as day zero
    $approvalDate = $request['submitted_at'] ?? $request['created_at'];
    if (empty($approvalDate)) return null;

    return date('Y-m-d', strtotime($approvalDate . ' +365 days'));
}

// Calculate how many days until the review is due (negative = overdue)
$dueDate = calculateReviewDueDate($request);
$isOverdue = false;
$daysUntilDue = 0;

if ($dueDate) {
    $now = strtotime(date('Y-m-d'));
    $due = strtotime($dueDate);
    $daysUntilDue = floor(($due - $now) / 86400); // 86400 seconds in a day, for the uninitiated
    $isOverdue = $daysUntilDue < 0;
}

// Parse vendor contact information -- might be JSON, might not, who knows
$contactInfo = [];
if (!empty($request['vendor_contacts'])) {
    $decoded = json_decode($request['vendor_contacts'], true);
    if (is_array($decoded)) {
        $contactInfo = $decoded;
    }
}

// CSRF token to protect the form submission -- because paranoia is a feature
$csrfToken = $security->generateCSRFToken();
