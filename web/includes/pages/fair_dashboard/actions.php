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

    if (FairAnalysisAccess::delete($db, $deleteId, (int)$user['id'])) {
        $_SESSION['success_message'] = t('fair_dashboard.delete_success');
    } else {
        $_SESSION['error_message'] = t('fair_dashboard.delete_no_permission');
    }

    // Redirect to avoid the dreaded form resubmission on refresh
    header('Location: fair_dashboard.php');
    exit;
}
// Keep one of several analyses of a vendor; the others join its history
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['keep_id'])) {
    $token = $_POST['csrf_token'] ?? '';
    $joined = null;
    if (!is_string($token) || !$security->validateCSRFToken($token)) $_SESSION['error_message'] = t('fair_dashboard.invalid_request');
    elseif (!FairAnalysisAccess::isAdministrator() || $acl->hasGroup('auditor')) $_SESSION['error_message'] = t('fair_dashboard.dup_not_allowed');
    else {
        try {
            $joined = (new FairOnePerVendor(Database::getInstance(), new Encryption()))->keep((int)$_POST['keep_id'], (int)$user['id']);
        } catch (Throwable $e) {
            error_log('FAIR dashboard, keep one analysis: ' . $e->getMessage());
        }
        $_SESSION[$joined ? 'success_message' : 'error_message'] = $joined ? t('fair_dashboard.dup_done', $joined) : t('fair_dashboard.dup_failed');
    }
    header('Location: fair_dashboard.php');
    exit;
}
