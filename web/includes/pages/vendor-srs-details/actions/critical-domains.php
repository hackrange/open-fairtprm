<?php
// vendor-srs-details.php: POST action: which of the vendor's domains are business-critical. Administrators only.
// Included in place; the token was checked before.
if (!$isFullAdmin) {
    http_response_code(403);
    $error = t('vendor-srs-details.access_denied');
} else {
    try {
        $old = ShodanService::criticalDomains($vendor);
        $new = $shodanService->saveCriticalDomains((int)$vendorId, (array)($_POST['critical_domains'] ?? []));
        if ($old !== $new) {
            $auth->audit($user['id'], 'vendor_critical_domains_updated', 'vendor_onboarding_requests', $vendorId, ['old' => ['critical_domains' => $old], 'new' => ['critical_domains' => $new]]);
        }
        $success = t('vendor-srs-details.critical_saved');
        $vendor = $db->fetchOne('SELECT * FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorId]);
    } catch (Throwable $e) {
        error_log('Business-critical domains not saved for vendor ' . (int)$vendorId . ': ' . $e->getMessage());
        $error = t('vendor-srs-details.err_invalid_request');
    }
}
