<?php
// fair-analysis.php: A vendor has one analysis. Starting a new one for a vendor opens the one it has; also discards a
// draft of changes. Included in place, before the page loads its data; runs in the page's scope.
$onePerVendor = new FairOnePerVendor($db, $encryption);
$pendingDrafts = new FairPendingDrafts($db, $encryption);
$pendingDraft = null;   // the draft shown in the form
$vendorHasOne = 0;      // id of the analysis in the way of a new one, for the choice to save over it
foreach (['success' => 'success_message', 'error' => 'error_message'] as $fairVar => $fairKey) {
    if (isset($_SESSION[$fairKey])) { $$fairVar = (string)$_SESSION[$fairKey]; unset($_SESSION[$fairKey]); }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $onboardingId > 0 && !$analysisId && ACL::getInstance()->hasGroup(['administrator', 'cyber_tprm', 'legal'])) {
    $fairVendor = $db->fetchOne('SELECT vendor_name, vendor_domain FROM vendor_onboarding_requests WHERE id = :id', [':id' => $onboardingId]);
    $fairHas = $fairVendor ? $onePerVendor->existing((string)$fairVendor['vendor_name'], (string)$fairVendor['vendor_domain']) : null;
    if ($fairHas) {
        $fairMayEdit = FairAnalysisAccess::mayEdit((int)$fairHas['user_id'], (int)$user['id']);
        $_SESSION[$fairMayEdit ? 'success_message' : 'error_message'] = t($fairMayEdit ? 'fair-analysis.opened_existing' : 'fair-analysis.one_exists_not_yours');
        redirect(($fairMayEdit ? 'fair-analysis.php?id=' : 'view-result.php?id=') . (int)$fairHas['id']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $analysisId && isset($_POST['discard_draft'])) {
    $fairRow = $db->fetchOne('SELECT user_id FROM tprm_results WHERE id = :id', [':id' => $analysisId]);
    $fairToken = $_POST['csrf_token'] ?? '';
    $fairOk = $fairRow && is_string($fairToken) && $security->validateCSRFToken($fairToken) && hasPermission('analysis.create')
        && FairAnalysisAccess::mayEdit((int)$fairRow['user_id'], (int)$user['id']);
    if ($fairOk && $pendingDrafts->drop($analysisId)) $auth->audit($user['id'], 'fair_analysis_draft_discard', 'tprm_results', $analysisId);
    $_SESSION[$fairOk ? 'success_message' : 'error_message'] = t($fairOk ? 'fair-analysis.draft_discarded' : 'fair-analysis.invalid_request');
    redirect('fair-analysis.php?id=' . $analysisId);
}
