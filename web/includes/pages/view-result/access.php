<?php
// FAIR result page: which analysis this user may open. Page scope ($db, $acl, $auth, $user, $analysisId, role flags).
// Sets $analysis (null when not allowed) and $legalVendorId (non-zero for legal's read-only view of a vendor's analysis).
// SECURITY (IDOR): FAIR analyses are per-user owned -- the list page (fair_results.php)
// scopes every role to its own user_id. Only the oversight roles (administrator /
// cyber_tprm) may open another user's analysis by id; procurement, auditor, and all
// other roles are limited to their own, matching the list. This closes the cross-user
// FAIR-analysis disclosure (procurement/auditor reading any analysis by id).
if ($isAdmin || $isCyberTPRM) {
    $analysis = $db->fetchOne(
        'SELECT * FROM tprm_results WHERE id = :id',
        [':id' => $analysisId]
    );
} else {
    $analysis = $db->fetchOne(
        'SELECT * FROM tprm_results WHERE id = :id AND user_id = :user_id',
        [':id' => $analysisId, ':user_id' => $user['id']]
    );
}
// Legal reads (never edits) the FAIR analyses of onboarded vendors: the same name-or-domain match the vendor page's
// FAIR tab lists. Anything not tied to a vendor stays owner-only.
$legalVendorId = 0;
if (!$analysis && $acl->hasGroup('legal') && $acl->hasPermission('analysis.read') && $acl->hasPermission('onboarding.read')) {
    $cand = $db->fetchOne('SELECT * FROM tprm_results WHERE id = :id', [':id' => $analysisId]);
    if ($cand) {
        $vn = trim((string)($cand['vendor_name'] ?? ''));
        $vd = trim((string)($cand['vendor_domain'] ?? ''));
        $match = $db->fetchOne(
            "SELECT id FROM vendor_onboarding_requests
              WHERE (:n1 <> '' AND vendor_name = :n2) OR (:d1 <> '' AND vendor_domain = :d2) ORDER BY id LIMIT 1",
            [':n1' => $vn, ':n2' => $vn, ':d1' => $vd, ':d2' => $vd]
        );
        if ($match) {
            $analysis = $cand;
            $legalVendorId = (int)$match['id'];
            $auth->audit($user['id'], 'fair_analysis_view_legal', 'tprm_results', $analysisId, ['vendor_request' => $legalVendorId]);
        }
    }
}
