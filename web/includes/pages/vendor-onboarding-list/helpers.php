<?php
// vendor-onboarding-list.php: Annual review status helper. Included in place; runs in the page's scope.
// ============================================================================
// ANNUAL REVIEW STATUS HELPER
// Calculates whether a vendor's annual review is overdue, due soon, or OK.
// Same logic as the annual reviews list page, but returns a simpler object
// with a link flag for making the badge clickable.
// ============================================================================
function calculateAnnualReviewStatus($vendor) {
    if ($vendor['status'] !== 'approved') {
        return ['label' => t('vendor-onboarding-list.na'), 'class' => 'na', 'days' => null];
    }

    // Figure out the due date -- stored > last review + 365 > approval + 365
    $dueDate = null;
    if (!empty($vendor['last_annual_review_due'])) {
        $dueDate = $vendor['last_annual_review_due'];
    } elseif (!empty($vendor['last_annual_review'])) {
        $dueDate = date('Y-m-d', strtotime($vendor['last_annual_review'] . ' +365 days'));
    } else {
        $approvalDate = $vendor['submitted_at'] ?? $vendor['created_at'];
        if (!empty($approvalDate)) {
            $dueDate = date('Y-m-d', strtotime($approvalDate . ' +365 days'));
        }
    }

    if (!$dueDate) {
        return ['label' => t('vendor-onboarding-list.na'), 'class' => 'na', 'days' => null];
    }

    $now = strtotime(date('Y-m-d'));
    $due = strtotime($dueDate);
    $daysDiff = floor(($due - $now) / 86400);

    if ($daysDiff < 0) {
        // Overdue -- red badge, clickable link to the review form
        $daysOverdue = abs($daysDiff);
        return [
            'label' => $daysOverdue . t('vendor-onboarding-list.review_days_overdue_suffix'),
            'class' => 'overdue',
            'days' => $daysDiff,
            'link' => true
        ];
    } elseif ($daysDiff <= 30) {
        // Due soon -- orange badge, also clickable
        return [
            'label' => t('vendor-onboarding-list.review_due_in_prefix') . $daysDiff . t('vendor-onboarding-list.review_days_suffix'),
            'class' => 'due-soon',
            'days' => $daysDiff,
            'link' => true
        ];
    } else {
        // All good -- green badge, no link needed
        return [
            'label' => t('vendor-onboarding-list.review_ok'),
            'class' => 'ok',
            'days' => $daysDiff,
            'link' => false
        ];
    }
}
