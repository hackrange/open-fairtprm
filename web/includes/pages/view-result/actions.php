<?php
// view-result.php: POST: delete this analysis (form token; author or administrator, FairAnalysisAccess), then go to the
// dashboard. Included in place, after access.php; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !Security::getInstance()->validateCSRFToken($token)) {
        $_SESSION['error_message'] = t('fair_dashboard.invalid_request');
        redirect('view-result.php?id=' . $analysisId);
    }
    $gone = (int)$_POST['delete_id'] === $analysisId && FairAnalysisAccess::delete($db, $analysisId, (int)$user['id']);
    $_SESSION[$gone ? 'success_message' : 'error_message'] = t($gone ? 'fair_dashboard.delete_success' : 'fair_dashboard.delete_no_permission');
    redirect('fair_dashboard.php');
}
$mayDelete = !$legalVendorId && FairAnalysisAccess::mayDelete((int)$analysis['user_id'], (int)$user['id']);
$mayEdit = !$legalVendorId && hasPermission('analysis.create') && FairAnalysisAccess::mayEdit((int)$analysis['user_id'], (int)$user['id']);
