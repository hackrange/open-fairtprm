<?php
// vendor-onboarding: which vendor tabs this viewer gets. The tab bar, the ?tab= choice and the tab bodies all read
// this one list, so a tab that is not offered is never sent to the browser either.
$tabAllowed = [
    'vendor'        => true,
    'saas_data'     => !empty($showGripSaasTab),
    'custom_data'   => $editMode && $requestId > 0,
    'notes'         => true,
    'action_plan'   => $canManageScheduledActions,
    'assessments'   => !$isStakeholderOnly && $canSeeAssessmentsTab,
    'fair'          => $canSeeFairTab && !empty($vendorFairAnalyses),
    'risks'         => !$isStakeholderOnly,
    'documents'     => !$isStakeholderOnly,
    'subprocessors' => !$isStakeholderOnly,
];
$activeTab = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : 'vendor';
if (empty($tabAllowed[$activeTab])) $activeTab = 'vendor';

// Who may open the security score details page: the rule of vendor-srs-details/access.php.
$canOpenScore = $isAdmin || $isCyberTPRM || $isAuditor || ($acl->hasGroup('stakeholder') && $isStakeholder)
    || ($acl->hasGroup('legal') && $acl->hasPermission('srs.view') && $acl->hasPermission('onboarding.read'));

$docAiEnabled = false; // set by the Documents tab when AI extraction is available
