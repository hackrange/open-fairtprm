<?php
// vendor-onboarding: permissions, the request being viewed, stakeholders, alternates, assessments, scoring config.

/**
 * Normalize a comma-separated list of notification email addresses: trim, drop
 * blanks and anything that isn't a valid email, de-dupe, and re-join. Returns a
 * clean comma-separated string (empty string if none valid).
 */
if (!function_exists('sanitizeNotifyEmails')) {
    function sanitizeNotifyEmails($raw): string {
        $raw = trim((string)$raw);
        if ($raw === '') { return ''; }
        $valid = [];
        foreach (explode(',', $raw) as $part) {
            $p = trim($part);
            if ($p !== '' && filter_var($p, FILTER_VALIDATE_EMAIL)) { $valid[$p] = $p; }
        }
        return implode(', ', array_values($valid));
    }
}

// Load the SRS (Security Rating Service) integration -- this talks to UpGuard
// to get vendor security scores. Because trusting vendors at their word is so 2005.
require_once APP_ROOT . '/includes/classes/SRSService.php';
require_once APP_ROOT . '/includes/classes/ShodanService.php';
$srsService = new SRSService();
$shodanService = new ShodanService();

// ============================================================
// PERMISSION CHECKS
// The permission model here is... thorough. We've got granular perms for
// creating, updating (own/assigned/all), deactivating, deleting, and approving.
// It's like an onion -- layers upon layers, and it might make you cry.
// ============================================================
$acl = ACL::getInstance();
$canCreate = $acl->hasPermission('onboarding.create') || $acl->hasGroup(['administrator', 'cyber_tprm', 'procurement', 'legal', 'stakeholder']);
$canUpdateOwn = $acl->hasPermission('onboarding.update_own');
$canUpdateAssigned = $acl->hasPermission('onboarding.update_assigned');
$canUpdateAll = $acl->hasPermission('onboarding.update');
$canDeactivate = $acl->hasPermission('onboarding.deactivate') || $acl->hasGroup('administrator') || $acl->hasGroup('cyber_tprm');
$canDeleteAll = $acl->hasPermission('onboarding.delete') || $acl->hasGroup('administrator') || $acl->hasGroup('cyber_tprm');
$canDelete = $canDeleteAll; // updated below to include owner-of-draft
$canApprove = $acl->hasGroup('administrator') || $acl->hasGroup('cyber_tprm');
$canAssignStakeholder = $acl->hasPermission('onboarding.assign_stakeholder');

// Grab our usual gang of singleton services
$auth = Auth::getInstance();
$db = Database::getInstance();
$security = Security::getInstance();
$session = Session::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();

// Auto-migration: ensure vendor_sisterdomains column exists
try {
    $db->fetchOne("SELECT vendor_sisterdomains FROM vendor_onboarding_requests LIMIT 0");
} catch (Exception $e) {
    try { $db->getConnection()->exec("ALTER TABLE vendor_onboarding_requests ADD COLUMN vendor_sisterdomains TEXT COMMENT 'Related/sister domains for Shodan scanning (one per line)' AFTER vendor_domain"); } catch (Exception $e2) {}
}

// Figure out what kind of power user we're dealing with
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || $acl->hasGroup('administrator');
$isProcurement = $acl->hasGroup(['procurement', 'legal']);
$isCyberTPRM = $acl->hasGroup('cyber_tprm');
$isStakeholderGroup = $acl->hasGroup('stakeholder');
$isAuditor = $acl->hasGroup('auditor');
$isStakeholderOnly = $isStakeholderGroup && !$isAdmin && !$isProcurement && !$isCyberTPRM && !$isAuditor;
// An auditor reads the vendor record with its tabs and changes nothing.
$isAuditorOnly = $isAuditor && !$isAdmin && !$isProcurement && !$isCyberTPRM;
$isProcurementOnly = $isProcurement && !$isAdmin && !$isCyberTPRM;
// Legal (and any group granted assessment.send_assigned) sends the templates
// assigned to it, so it keeps the Assessments tab that procurement-only lacks.
$canSeeAssessmentsTab = !$isProcurementOnly || $acl->hasPermission('assessment.send_assigned');
// Legal reads the vendor's FAIR assessments (read-only); procurement-only and stakeholder-only users do not.
// Auditors neither: a FAIR result opens for its owner, administrators, Cyber TPRM and legal only.
$canSeeFairTab = !$isStakeholderOnly && !$isAuditorOnly && (!$isProcurementOnly || ($acl->hasGroup('legal') && $acl->hasPermission('analysis.read')));

// Sidebar navigation permission flags (same as index.php)
$showOnboarding = $acl->hasPermission('onboarding.create') ||
                  $acl->hasPermission('onboarding.read') ||
                  $acl->hasPermission('onboarding.read_own') ||
                  $acl->hasPermission('onboarding.read_assigned') ||
                  $isStakeholderGroup || $isProcurement;
$showFairModule = ($acl->hasPermission('analysis.create') ||
                  $acl->hasPermission('analysis.read') ||
                  $isCyberTPRM ||
                  $isAdmin) && !$isStakeholderOnly && !$isProcurementOnly;
$showSRSModule = ($isCyberTPRM || $isAdmin) && !$isStakeholderOnly;

// Only admins and cyber TPRM folks can mess with vendor tier assignments.
// Tiers control how often the vendor gets re-scored by UpGuard (daily/monthly/quarterly).
$canEditTier = $isAdmin || $isCyberTPRM;

$error = '';
$success = '';
$editMode = false;
$requestId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$request = null;
$canEdit = false;
$isStakeholder = false;
// Alternate stakeholder: a backup for the stakeholder. Counts as a stakeholder
// ($isStakeholder) for viewing and working the vendor, but may NOT reassign the
// stakeholder or manage the alternates ($canAssignStakeholders below).
$isAlternate = false;
$isOwner = false;
// Page is always read-only for existing vendors (data entry happens via vendor-assessment.php)
$showTemplateSelection = false;

// ============================================================
// EDIT MODE vs NEW MODE
// If we have an ID in the URL, we're editing an existing request.
// Otherwise, we're creating a brand new one. Simple concept, but
// the permission logic below makes it look like a tax return.
// ============================================================
if ($requestId > 0) {
    $editMode = true;

    // Try to fetch the existing request from the database
    $request = $db->fetchOne(
        'SELECT * FROM vendor_onboarding_requests WHERE id = :id',
        [':id' => $requestId]
    );

    // If the request doesn't exist, boot them back to the list. No request, no party.
    if (!$request) {
        redirect('vendor-onboarding-list.php?error=not_found');
    }

    // Figure out the user's relationship to this request
    $isOwner = ($request['created_by'] == $user['id']);

    // Check if the current user is an assigned stakeholder on this request
    $stakeholderCheck = $db->fetchOne(
        'SELECT id, role FROM vendor_onboarding_stakeholders WHERE request_id = :request_id AND user_id = :user_id',
        [':request_id' => $requestId, ':user_id' => $user['id']]
    );
    $isAlternate = !empty($stakeholderCheck) && ($stakeholderCheck['role'] ?? '') === 'alternate';
    $isStakeholder = !empty($stakeholderCheck);

    // Grab who created this request (for display purposes)
    $creatorInfo = $db->fetchOne(
        'SELECT id, full_name, username FROM users WHERE id = :id',
        [':id' => $request['created_by']]
    );

    // Find the primary stakeholder -- the person actually responsible for managing
    // this vendor relationship. Grab the most recently assigned one.
    $assignedStakeholder = $db->fetchOne(
        "SELECT u.id, u.full_name, u.username
         FROM vendor_onboarding_stakeholders vs
         JOIN users u ON vs.user_id = u.id
         WHERE vs.request_id = :request_id AND vs.role = 'stakeholder'
         ORDER BY vs.assigned_at DESC
         LIMIT 1",
        [':request_id' => $requestId]
    );

    // No stakeholder assigned? Fall back to the creator. Someone's gotta own this thing.
    if (!$assignedStakeholder) {
        $assignedStakeholder = $creatorInfo;
    }

    // The great "can you edit this?" decision tree.
    // Full update perms trump everything, then own-record, then assigned-record.
    if ($canUpdateAll) {
        $canEdit = true;
    } elseif ($canUpdateOwn && $isOwner) {
        $canEdit = true;
    } elseif ($canUpdateAssigned && $isStakeholder) {
        $canEdit = true;
    }

    // Creators can delete their own drafts
    if ($isOwner && $request['status'] === 'draft') {
        $canDelete = true;
    }

    // Procurement users can read all records but cannot edit (except limited fields)
    if ($isProcurement && !$isAdmin && !$isCyberTPRM) {
        $canEdit = false;
    }
    $canEditProcurementFields = ($isProcurementOnly && $editMode && $requestId > 0);

    // Read permission check -- even viewing requires the right access level.
    // We've got read, read_own, and read_assigned flavors.
    // Procurement gets read-all access to every vendor record.
    $canRead = $acl->hasPermission('onboarding.read') ||
               ($acl->hasPermission('onboarding.read_own') && $isOwner) ||
               ($acl->hasPermission('onboarding.read_assigned') && $isStakeholder) ||
               $isProcurement;

    if (!$canRead) {
        accessDeniedPage(t('vendor-onboarding.denied_view'), 'vendor-onboarding-list.php');
    }

    // Inactive requests are read-only for non-admins. You broke it, only an admin can fix it.
    if ($request['status'] === 'inactive' && !$acl->hasPermission('onboarding.update')) {
        $canEdit = false;
    }
} else {
    // NEW REQUEST MODE -- make sure they have create permission
    if (!$canCreate) {
        accessDeniedPage(t('vendor-onboarding.denied_create'));
    }
    $canEdit = true;
    $creatorInfo = null;          // Will use current user for new requests
    $assignedStakeholder = null;

    // Check for onboarding templates -- always show template picker for new vendors
    require_once APP_ROOT . '/includes/classes/VendorAssessmentService.php';
    $onboardingAssessmentService = new VendorAssessmentService();
    $onboardingTemplates = $onboardingAssessmentService->getTemplates(true, 'onboarding');
    $showTemplateSelection = true; // Always show template picker (no built-in form)
}

// The vendor tab is always read-only now -- data entry is done via vendor-assessment.php.
// $canEdit is still used for workflow action permissions (submit, approve, etc.).

// Stakeholder assignment permissions -- who can assign or reassign the responsible party?
// Admins and procurement are always in control. If you're the current stakeholder,
// you can also hand it off to someone else (hot potato style). An alternate
// stakeholder cannot: a backup must not be able to take the vendor over.
$canAssignStakeholders = $isAdmin || $isProcurement || $canAssignStakeholder;
if (!$canAssignStakeholders && $editMode && $isStakeholder && !$isAlternate) {
    $canAssignStakeholders = true;
}

// Build the stakeholder display string for the form -- "Jane Doe (jdoe)" format
if ($editMode && $assignedStakeholder) {
    $stakeholderDisplayName = !empty($assignedStakeholder['full_name'])
        ? $assignedStakeholder['full_name'] . ' (' . $assignedStakeholder['username'] . ')'
        : $assignedStakeholder['username'];
    $stakeholderUserId = $assignedStakeholder['id'];
} else {
    // New request - use current user
    $stakeholderDisplayName = !empty($user['full_name'])
        ? $user['full_name'] . ' (' . $user['username'] . ')'
        : $user['username'];
    $stakeholderUserId = $user['id'];
}

// ============================================================
// ALTERNATE STAKEHOLDERS
// Any number of users who can SEE this vendor (read-only) and may be copied on
// assessments. Managed by the same people who may reassign the stakeholder
// ($canAssignStakeholders: admin / procurement / assign permission / the current
// stakeholder -- never an alternate, see above).
// ============================================================
$canManageAlternates = $editMode && $requestId > 0 && $canAssignStakeholders;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManageAlternates
    && in_array($_POST['alternate_action'] ?? '', ['add', 'remove'], true)) {
    $altStatus = 'failed';
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $altStatus = 'csrf';
    } else {
        $altUserId = intval($_POST['alternate_user_id'] ?? 0);
        $altUser = $altUserId > 0 ? $db->fetchOne(
            'SELECT id, full_name, username FROM users WHERE id = :id AND is_active = 1',
            [':id' => $altUserId]
        ) : null;
        if (!$altUser) {
            $altStatus = 'invalid';
        } elseif ($_POST['alternate_action'] === 'add') {
            // The (request_id, user_id) key is unique: a user already linked in any
            // role (stakeholder, owner, reviewer, alternate) is not added again.
            $existingLink = $db->fetchOne(
                'SELECT role FROM vendor_onboarding_stakeholders WHERE request_id = :rid AND user_id = :uid',
                [':rid' => $requestId, ':uid' => $altUserId]
            );
            if ($existingLink) {
                $altStatus = ($existingLink['role'] ?? '') === 'alternate' ? 'exists' : 'linked';
            } else {
                try {
                    $db->insert('vendor_onboarding_stakeholders', [
                        'request_id' => $requestId,
                        'user_id' => $altUserId,
                        'role' => 'alternate',
                        'assigned_by' => $user['id'],
                    ]);
                    $auth->audit($user['id'], 'vendor_alternate_stakeholder_add', 'vendor_onboarding_requests', $requestId, [
                        'new' => ['alternate_user_id' => $altUserId, 'vendor_name' => $request['vendor_name'] ?? '']
                    ]);
                    $altStatus = 'added';
                } catch (Exception $e) {
                    error_log('Add alternate stakeholder error: ' . $e->getMessage());
                    $altStatus = 'failed';
                }
            }
        } else {
            try {
                // Only ever removes an ALTERNATE link; the stakeholder/owner rows are
                // untouchable from here whatever id is posted.
                $db->delete(
                    'vendor_onboarding_stakeholders',
                    "request_id = :rid AND user_id = :uid AND role = 'alternate'",
                    [':rid' => $requestId, ':uid' => $altUserId]
                );
                $auth->audit($user['id'], 'vendor_alternate_stakeholder_remove', 'vendor_onboarding_requests', $requestId, [
                    'old' => ['alternate_user_id' => $altUserId, 'vendor_name' => $request['vendor_name'] ?? '']
                ]);
                $altStatus = 'removed';
            } catch (Exception $e) {
                error_log('Remove alternate stakeholder error: ' . $e->getMessage());
                $altStatus = 'failed';
            }
        }
    }
    // PRG: the CSRF token is single-use, so later handlers on this page must not
    // see this POST; a refresh must not repeat it either.
    redirect('vendor-onboarding.php?id=' . $requestId . '&alt=' . $altStatus);
}
// Result of an alternate add/remove (PRG target). Fixed codes only -> fixed strings.
$altMessages = [
    'added'   => ['ok',  'vendor-onboarding.ok_alternate_added'],
    'removed' => ['ok',  'vendor-onboarding.ok_alternate_removed'],
    'exists'  => ['err', 'vendor-onboarding.err_alternate_exists'],
    'linked'  => ['err', 'vendor-onboarding.err_alternate_already_linked'],
    'invalid' => ['err', 'vendor-onboarding.err_select_valid_stakeholder'],
    'csrf'    => ['err', 'vendor-onboarding.err_csrf'],
    'failed'  => ['err', 'vendor-onboarding.err_alternate_save_failed'],
];
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($altMessages[$_GET['alt'] ?? ''])) {
    [$altKind, $altKey] = $altMessages[$_GET['alt']];
    if ($altKind === 'ok') { $success = t($altKey); } else { $error = t($altKey); }
}
$alternateStakeholders = [];
if ($editMode && $requestId > 0) {
    $alternateStakeholders = $db->fetchAll(
        "SELECT u.id, u.full_name, u.username, u.email
         FROM vendor_onboarding_stakeholders vs JOIN users u ON u.id = vs.user_id
         WHERE vs.request_id = :rid AND vs.role = 'alternate'
         ORDER BY COALESCE(NULLIF(u.full_name, ''), u.username)",
        [':rid' => $requestId]
    );
}

// Grab any security assessments that have been linked to this vendor.
// These are questionnaires we've sent out to evaluate the vendor's security posture.
$linkedAssessments = [];
$onboardingAssessmentId = null;
$onboardingAssessmentUUID = null;
if ($editMode && $requestId) {
    $linkedAssessments = $db->fetchAll(
        "SELECT va.*, t.name as template_name, t.category as template_category
         FROM vendor_assessments va
         JOIN assessment_templates t ON va.template_id = t.id
         WHERE va.vendor_request_id = :request_id
         ORDER BY va.created_at DESC",
        [':request_id' => $requestId]
    );
    // Find the most recent onboarding assessment for the Edit button
    foreach ($linkedAssessments as $la) {
        if ($la['template_category'] === 'onboarding') {
            $onboardingAssessmentId = $la['id'];
            $onboardingAssessmentUUID = $la['uuid'];
            break;
        }
    }
}

// Copy link / Email on each open assessment, and when (and to whom) each was
// last emailed. The Email button posts to api/send-assessment-email.php, which
// re-checks the same rule per assessment (VendorAssessmentService::canSendAssessment).
// Auditors are read-only on assessments.
$vaSendOutcomes = [];
$vaEmailEnabled = false;
$vaCanSendVendor = false;
$vaViewerId = (int)($user['id'] ?? 0);
$vaMayUseSend = false;
$vaDefaultRecipient = '';
if ($linkedAssessments) {
    require_once APP_ROOT . '/includes/classes/VendorAssessmentService.php';
    $vaSendOutcomes = VendorAssessmentService::lastSendOutcomes($db, array_column($linkedAssessments, 'id'));
    $vaIsReviewer = $isAdmin || $isCyberTPRM || $isProcurement;
    $vaMayUseSend = !$acl->hasGroup('auditor')
        && ($vaIsReviewer || $isStakeholderGroup || $acl->hasPermission('assessment.send_assigned'));
    $vaCanSendVendor = $vaMayUseSend && ($vaIsReviewer || $isOwner || $isStakeholder);
    // Per assessment, the same rule the send API applies (template send groups
    // included), so a button is never offered that the server would refuse.
    $vaSendCtx = VendorAssessmentService::sendContext();
    $vaSendable = [];
    foreach ($linkedAssessments as $vaA) {
        $vaSendable[(int)$vaA['id']] = $vaMayUseSend
            && VendorAssessmentService::canSendAssessment($db, $vaA, $vaViewerId, $vaIsReviewer, $vaSendCtx);
    }
    // The link is the key to the vendor form: only people who may send an assessment are handed it.
    $linkedAssessments = VendorAssessmentService::withholdLinks($db, $linkedAssessments);
    try {
        $vaEmailRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'email_enabled'");
        $vaEmailEnabled = ($vaEmailRow && $vaEmailRow['config_value'] === '1');
    } catch (Exception $e) {
        $vaEmailEnabled = false;
    }
    $vaRcpt = VendorAssessmentService::assessmentRecipientFor($db, $request);
    $vaDefaultRecipient = filter_var($vaRcpt['email'] ?? '', FILTER_VALIDATE_EMAIL) ? (string)$vaRcpt['email'] : '';
}

// Viewer role context for onboarding role-based field visibility (section + question
// gates). Empty group list + non-super (e.g. the vendor) only sees unrestricted items.
$viewerGroups = $acl->getUserGroups();
$viewerSuper = (bool)$session->get('is_super_admin');

// For completed assessments, load responses that aren't mapped to built-in fields
$assessmentExtraData = [];
if (!empty($linkedAssessments)) {
    require_once APP_ROOT . '/includes/classes/VendorAssessmentService.php';
    $vasForExtras = new VendorAssessmentService();
    foreach ($linkedAssessments as $la) {
        if ($la['status'] === 'completed') {
            $sections = $vasForExtras->getSections($la['template_id']);
            $extraMaps = $vasForExtras->getOnboardingCustomMaps($la['template_id']);
            $extras = [];
            foreach ($sections as $sec) {
                // Section role gate — restricted sections are hidden from viewers who lack the role.
                if (!VendorAssessmentService::roleCanSee($sec['visible_roles'] ?? null, $sec['editable_roles'] ?? null, $viewerGroups, $viewerSuper, isset($extraMaps['sections'][(int)$sec['id']]))) continue;
                $questions = $vasForExtras->getQuestions($sec['id']);
                $responses = $vasForExtras->getResponses($la['id']);
                $sectionExtras = [];
                foreach ($questions as $q) {
                    if (!VendorAssessmentService::roleCanSee($q['visible_roles'] ?? null, $q['editable_roles'] ?? null, $viewerGroups, $viewerSuper, isset($extraMaps['questions'][(int)$q['id']]))) continue;
                    if (empty($q['field_name'])) {
                        $resp = $responses[$q['id']] ?? null;
                        $val = $resp ? $resp['response_value'] : '';
                        if ($val !== '' && $val !== null) {
                            if ($q['question_type'] === 'checkbox' && $val) {
                                $decoded = json_decode($val, true);
                                if (is_array($decoded)) $val = implode(', ', $decoded);
                            }
                            $sectionExtras[] = ['question' => $q['question_text'], 'value' => $val, 'type' => $q['question_type']];
                        }
                    }
                }
                if (!empty($sectionExtras)) {
                    $extras[] = ['section_name' => $sec['name'], 'items' => $sectionExtras];
                }
            }
            if (!empty($extras)) {
                $assessmentExtraData[$la['id']] = $extras;
            }
        }
    }
}

// Custom onboarding fields: questions on this vendor's onboarding template(s) whose
// field_name is a NEW custom field (no vendor_onboarding_requests column). Surfaced
// in the "Custom Data" tab. Shares one source of truth with the CSV export/import
// and the /vendors/{id} API (VendorAssessmentService::getCustomOnboardingData).
$customOnboardingData = [];
$hiddenOnboardingFields = [];
if ($requestId) {
    if (!isset($vasForExtras)) {
        require_once APP_ROOT . '/includes/classes/VendorAssessmentService.php';
        $vasForExtras = new VendorAssessmentService();
    }
    // Role-gated by the current user (super admins see all). Restricted fields the
    // viewer can't see are dropped from the Custom Data tab and the Vendor tab.
    // Template-driven so every custom field shows up (editable, empty when unanswered)
    // even for onboarding requests that have no assessment yet.
    $customOnboardingData = $vasForExtras->getOnboardingCustomFields($requestId, ['groups' => $viewerGroups, 'super' => $viewerSuper]);
    $hiddenOnboardingFields = $vasForExtras->getHiddenOnboardingFieldNames($requestId, $viewerGroups, $viewerSuper);
}

// SRS integration display names and scoring config
$upguardConfig = $srsService->getScoringConfig();
$shodanConfig = $shodanService->getScoringConfig();
$upguardDisplayName = $upguardConfig['display_name'] ?? 'UpGuard';
$shodanDisplayName = $shodanConfig['display_name'] ?? 'Shodan';
$upguardDisplayMode = $upguardConfig['display_mode'] ?? 'raw';
$upguardMaxScore = (int)($upguardConfig['max_score'] ?? 950);
$upguardAvailable = $srsService->isAvailable();
$shodanAvailable = $shodanService->isAvailable();

/**
 * Converts a raw UpGuard score for display based on the configured display mode.
 */
if (!function_exists('displayUpguardScore')) {
    function displayUpguardScore(int $rawScore, string $mode, int $maxScore): string
    {
        if ($mode === 'percentage') {
            $pct = $maxScore > 0 ? (int)floor(($rawScore / $maxScore) * 100) : 0;
            return $pct . '%';
        }
        return (string)$rawScore;
    }
}

$_cronRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'upguard_use_cron'");
$upguardUseCron = ($_cronRow && $_cronRow['config_value'] === '1');
$_cronRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'shodan_use_cron'");
$shodanUseCron = ($_cronRow && $_cronRow['config_value'] === '1');


// Tab data for admin/procurement/cyber_tprm/stakeholder users
$showVendorTabs = $editMode && $requestId && ($isAdmin || $isProcurement || $isCyberTPRM || $isStakeholder || $isAuditor);
// Vendor documents: these roles upload and change them; an auditor only opens them.
$canManageDocs = $isAdmin || $isProcurement || $isCyberTPRM;
$canAddNotes = $editMode && $requestId > 0 && ($isAdmin || $isProcurement || $isCyberTPRM || $isStakeholder) && !$isProcurementOnly;

// Action Plan (Vendor Remediation Schedule) is restricted to admin / cyber_tprm.
$canManageScheduledActions = $editMode && $requestId > 0 && ($isAdmin || $isCyberTPRM);

// Role-based assignee group restrictions for case management
$allowedNoteGroups = '';
if ($isAdmin || $isCyberTPRM || $isProcurement) {
    $allowedNoteGroups = 'procurement,cyber_tprm,administrator';
} elseif ($isStakeholder) {
    $allowedNoteGroups = 'cyber_tprm,administrator';
}

$vendorNotes = [];
$vendorNotesCount = 0;
$scheduledActions = [];
$scheduledActionsCount = 0;
$scheduledActionAssessments = [];
$scheduledActionAssignees = [];
$scheduledActionNotesByAction = [];
$openCasesCount = 0;
$closedCasesCount = 0;
$vendorRisksCount = 0;
$vendorSrsRisks = [];
$vendorSrsRiskDetails = [];
$vendorShodanFindings = [];
$vendorShodanFindingDetails = [];
$vendorFairAnalyses = [];
$vendorDocuments = [];
$vendorDocumentsCount = 0;

// Score data: used by Vendor tab header to show "Security Score Details" link
$vendorLatestSrsScore = null;
$vendorLatestShodanScore = null;
$hasScoreData = false;
