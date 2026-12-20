<?php
// fair_dashboard.php: POST: delete an analysis (CSRF, owner or admin only; auditors refused), then redirect. Included
// in place; runs in the page's scope.
// Handle delete request -- someone clicked the little trash can icon.
// We do a POST-redirect-GET to avoid the "resubmit form?" browser dialog
// that everyone accidentally clicks "yes" on and deletes things twice.
$acl = ACL::getInstance();
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"]) && $acl->hasGroup("auditor")) {
    $_SESSION["error_message"] = t('fair_dashboard.access_denied_auditor');
    header("Location: fair_dashboard.php");
    exit;
} elseif ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $_SESSION['error_message'] = t('fair_dashboard.invalid_request');
        header('Location: fair_dashboard.php');
        exit;
    }
    $db = Database::getInstance();
    $deleteId = intval($_POST['delete_id']);

    // Permission check: you can only delete your own stuff (or everything if you're admin)
    $analysis = $db->fetchOne(
        "SELECT id, user_id FROM tprm_results WHERE id = :id",
        [':id' => $deleteId]
    );

    if ($analysis && ($auth->isAdmin() || $analysis['user_id'] == $user['id'])) {
        $auth->audit($user['id'], 'fair_analysis_delete', 'tprm_results', $deleteId);
        $db->delete('tprm_results', 'id = :id', [':id' => $deleteId]);
        $_SESSION['success_message'] = t('fair_dashboard.delete_success');
    } else {
        $_SESSION['error_message'] = t('fair_dashboard.delete_no_permission');
    }

    // Redirect to avoid the dreaded form resubmission on refresh
    header('Location: fair_dashboard.php');
    exit;
}
