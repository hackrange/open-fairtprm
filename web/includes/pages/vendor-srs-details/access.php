<?php
// Security score details: who may open the page and in which mode. Page scope ($acl, $db, $auth, $session, $vendorId).
// Sets $canView (or stops with 403), $isAuditor, $isStakeholderView (the read-only view) and $canDelete.
// Permission check -- admins, cyber_tprm, super admins, and assigned stakeholders (read-only).
$canView = $acl->hasGroup('administrator') || $acl->hasGroup('cyber_tprm') || $acl->hasGroup('auditor') || $session->get('is_super_admin');
$isAuditor = $acl->hasGroup('auditor');
$isStakeholderView = false;
$isFullAdmin = $session->get('is_super_admin') || $auth->isAdmin() || $acl->hasGroup('administrator');

if (!$canView) {
    if ($acl->hasGroup('stakeholder') && $vendorId) {
        $stCheck = $db->fetchOne(
            'SELECT id FROM vendor_onboarding_stakeholders WHERE request_id = :rid AND user_id = :uid',
            [':rid' => $vendorId, ':uid' => $auth->getUser()['id']]
        );
        if (!empty($stCheck)) {
            $canView = true;
            $isStakeholderView = true;
        }
    }
}

// Legal reads any vendor's security score to weigh risk in contract negotiations: the same read-only view
// stakeholders get (no rescans, waivers, exclusions or edits; page POSTs refused).
if (!$canView && $acl->hasGroup('legal') && $acl->hasPermission('srs.view') && $acl->hasPermission('onboarding.read')) {
    $canView = true;
    $isStakeholderView = true;
}

if (!$canView) {
    accessDeniedPage(t('vendor-srs-details.access_denied'));
}

$canDelete = !$isStakeholderView && ($acl->hasPermission('onboarding.delete') || $acl->hasGroup('administrator') || $acl->hasGroup('cyber_tprm'));
