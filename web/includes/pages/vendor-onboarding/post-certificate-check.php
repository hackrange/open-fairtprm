<?php
// vendor-onboarding: ISO 27001 certificates on the Documents tab. Everyone with the tab reads who confirmed one; only Cyber
// TPRM and administrators confirm it or take that back. Included in place; runs in the page's scope.
$canCheckCertificates = $isAdmin || $isCyberTPRM;
$vendorCertificates = [];
if ($editMode && $requestId > 0 && !empty($tabAllowed['documents'])) {
    try {
        $certificateEvidence = new CertificateEvidence($db);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['certificate_check'])) {
            $certAction = $_POST['certificate_action'] ?? '';
            if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
                $error = t('vendor-onboarding.err_csrf');
            } elseif (!$canCheckCertificates || !is_string($_POST['certificate_check']) || !in_array($certAction, ['confirm', 'undo'], true)
                || !$certificateEvidence->decide((int)$requestId, $_POST['certificate_check'], $certAction === 'confirm', (int)$user['id'], is_string($_POST['certificate_print'] ?? null) ? $_POST['certificate_print'] : '')) {
                $error = t($canCheckCertificates ? 'vendor-onboarding.cert_check_again' : 'vendor-onboarding.cert_refused');
            } else {
                $success = t('vendor-onboarding.cert_saved');
            }
        }
        $vendorCertificates = $certificateEvidence->all((int)$requestId);
    } catch (Throwable $e) {
        error_log('vendor-onboarding certificates: ' . $e->getMessage());
    }
}
