<?php
// vendor-onboarding: public registry matches on the Documents tab. Everyone with the tab reads them; only Cyber TPRM
// and administrators confirm or reject one. Included in place; runs in the page's scope.
$canDecideRegistry = $isAdmin || $isCyberTPRM;
$vendorRegistries = null;
if ($editMode && $requestId > 0 && !empty($tabAllowed['documents']) && PublicRegistries::enabled()) {
    try {
        $registries = new PublicRegistries($db);
        $regVendor = [(int)$requestId, (string)$request['vendor_name'], (string)$request['vendor_domain']];
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registry_entry'])) {
            $regChoice = ['confirm' => 'confirmed', 'reject' => 'rejected', 'undo' => null];
            $regAction = is_string($_POST['registry_action'] ?? null) ? $_POST['registry_action'] : '';
            if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
                $error = t('vendor-onboarding.err_csrf');
            } elseif (!$canDecideRegistry || !array_key_exists($regAction, $regChoice)
                || !$registries->decide(...[...$regVendor, (int)$_POST['registry_entry'], $regChoice[$regAction], (int)$user['id']])) {
                $error = t('vendor-onboarding.reg_refused');
            } else {
                $success = t('vendor-onboarding.reg_saved');
            }
        }
        $vendorRegistries = $registries->forVendor(...$regVendor);
    } catch (Throwable $e) {
        error_log('vendor-onboarding registries: ' . $e->getMessage());
    }
}
