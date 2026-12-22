<?php
// vendor-onboarding: restricted contracts on the Documents tab. A restricted, signed contract of this vendor is
// listed as a line with its type and dates (no title, no file) for the roles that see the vendor's contracts;
// from that line a person asks for temporary read access. Included in place; runs in the page's scope.
$vendorRestricted = [];
$canSeeRestrictedLines = $showVendorTabs && $requestId > 0 && ($isAdmin || $isCyberTPRM || $isProcurement || $acl->hasGroup('auditor'));
if ($canSeeRestrictedLines && class_exists('ContractService') && ContractService::enabled()) {
    $rcSvc = new ContractAccessService($db);
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ask_contract_access'])) {
        if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
            $error = t('vendor-onboarding.err_csrf');
        } else {
            try {
                $rcSvc->askRead(ContractService::ctx(), (int)($_POST['contract_id'] ?? 0), (int)$requestId, (string)($_POST['reason'] ?? ''));
                $success = t('vendor-onboarding.rc_asked_ok');
            } catch (Throwable $e) {
                $rcMsg = $e->getMessage();
                if (!str_starts_with($rcMsg, 'contracts.')) { error_log('vendor-onboarding contract access: ' . $rcMsg); $rcMsg = 'contracts.err_generic'; }
                $error = t($rcMsg);
            }
        }
    }
    try { $vendorRestricted = $rcSvc->vendorRestricted(ContractService::ctx(), (int)$requestId); } catch (Throwable $e) { error_log('vendor-onboarding restricted contracts: ' . $e->getMessage()); }
}
