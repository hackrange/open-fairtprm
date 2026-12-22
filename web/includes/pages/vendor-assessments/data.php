<?php
// vendor-assessments.php: Filters, sorting and paging, the assessment list query, URL helpers, and form data. Included
// in place; runs in the page's scope.
// ============================================================
// DATA FETCHING & FILTERING
// Grab all the templates and assessments, then let the user
// slice and dice them however they want. It's like a data buffet.
// ============================================================
$templates = $assessmentService->getTemplates(true, 'vendor_assessment');
// Offer only the templates this user may send (same rule as the POST handler):
// a template restricted to send groups for admin, cyber_tprm and its groups;
// an unrestricted one for everyone but procurement and legal.
$listSendCtx = VendorAssessmentService::sendContext();
$templates = array_values(array_filter($templates, function ($t) use ($listSendCtx, $isProcurement, $isAdmin, $isCyberTPRM) {
    $access = VendorAssessmentService::templateSendAccess($t, $listSendCtx);
    if ($access === 'deny') return false;
    if ($access === 'default' && $isProcurement && !$isAdmin && !$isCyberTPRM) return false;
    return true;
}));
$canStartAssessment = !$isAuditor && !empty($templates);

// Search, filter, sort, and pagination parameters -- the holy quartet of list pages
$statusFilter = $_GET['status'] ?? '';
$typeFilter = isset($_GET['type']) ? intval($_GET['type']) : 0;
$searchQuery = trim($_GET['search'] ?? '');
$sortColumn = $_GET['sort'] ?? 'created_at';
$sortOrder = strtoupper($_GET['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
$perPage = isset($_GET['per_page']) ? intval($_GET['per_page']) : 25;
$perPage = in_array($perPage, [25, 50, 100]) ? $perPage : 25;  // No, you can't show 10,000 per page
$currentPage = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

// Whitelist valid sort columns so nobody tries to SQL-inject via the sort param.
// I mean, we're using params anyway, but belt AND suspenders, people.
$validSortColumns = ['vendor_name', 'template_name', 'status', 'created_at', 'expires_at'];
if (!in_array($sortColumn, $validSortColumns)) {
    $sortColumn = 'created_at';
}

// Build the filters array from query string params
$filters = ['category' => 'vendor_assessment']; // Only show vendor assessment type
if ($statusFilter) {
    $filters['status'] = $statusFilter;
}
if ($typeFilter) {
    $filters['template_id'] = $typeFilter;
}

// SECURITY (BOLA): stakeholders are a scoped role -- they are excluded from the
// per-assessment view page (vendor-assessment-view.php returns 403 for them), so
// they must not receive the whole org's assessment inventory (and its bearer-token
// links) from the list either. Scope their list to assessments they created or are
// assigned to. Org-wide reviewer roles (admin/cyber_tprm/procurement/auditor) are
// unaffected and still see everything.
if ($isStakeholder && !$isAdmin && !$isCyberTPRM && !$isProcurement && !$isAuditor) {
    $filters['scope_user_id'] = (int)$user['id'];
}

// Fetch all assessments matching filters. Yes, we load them all into memory
// and handle search/pagination in PHP. Is it optimal? Nah. Does it work? You bet.
$allAssessments = $assessmentService->getAllAssessments($filters);

// Apply search filter -- basically a poor man's full-text search.
// Checks vendor name, email, template name, creator, and stakeholder fields.
// It ain't Elasticsearch but it gets the job done for reasonable dataset sizes.
if (!empty($searchQuery)) {
    $searchLower = strtolower($searchQuery);
    $allAssessments = array_filter($allAssessments, function($a) use ($searchLower) {
        return strpos(strtolower($a['vendor_name'] ?? ''), $searchLower) !== false ||
               strpos(strtolower($a['vendor_email'] ?? ''), $searchLower) !== false ||
               strpos(strtolower($a['template_name'] ?? ''), $searchLower) !== false ||
               strpos(strtolower($a['created_by_name'] ?? ''), $searchLower) !== false ||
               strpos(strtolower($a['stakeholder_name'] ?? ''), $searchLower) !== false ||
               strpos(strtolower($a['stakeholder_email'] ?? ''), $searchLower) !== false;
    });
    $allAssessments = array_values($allAssessments); // Re-index after filtering (array_filter leaves gaps)
}

// Sort the assessments using the spaceship operator (<=>). If you haven't
// seen this operator before, welcome to PHP 7+. It's basically strcmp on steroids.
usort($allAssessments, function($a, $b) use ($sortColumn, $sortOrder) {
    $aVal = $a[$sortColumn] ?? '';
    $bVal = $b[$sortColumn] ?? '';

    // Date columns need to be compared as timestamps, not strings.
    // "2025-01-01" < "2025-12-31" works as strings too, but let's be proper about it.
    if (in_array($sortColumn, ['created_at', 'expires_at'])) {
        $aVal = strtotime($aVal) ?: 0;
        $bVal = strtotime($bVal) ?: 0;
    } else {
        $aVal = strtolower($aVal);
        $bVal = strtolower($bVal);
    }

    if ($sortOrder === 'ASC') {
        return $aVal <=> $bVal;
    }
    return $bVal <=> $aVal;
});

// Pagination math -- the kind of math that makes you appreciate frameworks
$totalAssessments = count($allAssessments);
$totalPages = max(1, ceil($totalAssessments / $perPage));
$currentPage = min($currentPage, $totalPages);   // Don't let users request page 9999
$offset = ($currentPage - 1) * $perPage;
$assessments = array_slice($allAssessments, $offset, $perPage);
// The link is the key to the vendor form: only people who may send an assessment are handed it.
$assessments = VendorAssessmentService::withholdLinks($db, $assessments);

// Helper to build sort URL -- toggles direction if you click the same column twice.
// Because apparently that's a UX pattern people expect now. Thanks, every spreadsheet ever.
function buildSortUrl($column, $currentSort, $currentOrder) {
    $params = $_GET;
    $params['sort'] = $column;
    $params['order'] = ($currentSort === $column && $currentOrder === 'ASC') ? 'DESC' : 'ASC';
    $params['page'] = 1; // Reset to first page on sort
    return '?' . http_build_query($params);
}

// Helper to build pagination URL -- preserves all existing query params while swapping the page
function buildPageUrl($page) {
    $params = $_GET;
    $params['page'] = $page;
    return '?' . http_build_query($params);
}

// Helper to show those little triangle arrows next to the sorted column header
function getSortIndicator($column, $currentSort, $currentOrder) {
    if ($currentSort !== $column) return '';
    return $currentOrder === 'ASC' ? ' &#9650;' : ' &#9660;';
}

// Grab all vendors from the onboarding system that are in a "usable" state.
// We only show submitted, in_review, ai_review, and approved vendors because
// drafts and inactive ones aren't real vendors yet (or anymore). ai_review is
// the AI-usage review stage -- it's a sibling of in_review (a vendor actively
// under review), so assessments must be linkable to it just like in_review.
// SECURITY (OPE-036): reviewers (admin/cyber_tprm/procurement/auditor) may select any
// usable vendor; a stakeholder may only see/select vendors they created or are linked
// to, so the dropdown does not disclose other vendors' id/name/domain/contact email.
$isReviewer = $isAdmin || $isCyberTPRM || $isProcurement || $isAuditor;
$vendorScopeSql = '';
$vendorScopeParams = [];
if (!$isReviewer) {
    // Any stakeholder link counts, alternates included (vendorRequestOwnedBy()
    // re-checks the same scope on POST).
    $vendorScopeSql = " AND (created_by = :scope_uid OR id IN (SELECT request_id FROM vendor_onboarding_stakeholders WHERE user_id = :scope_uid2))";
    $vendorScopeParams = [':scope_uid' => $user['id'], ':scope_uid2' => $user['id']];
}
// Display name of the vendor's stakeholder (assigned stakeholder, else creator),
// the same person VendorAssessmentService::stakeholderFor() sends the copy to.
$stakeholderNameSql = "COALESCE("
    . "(SELECT COALESCE(NULLIF(su.full_name, ''), su.username) FROM vendor_onboarding_stakeholders svs JOIN users su ON su.id = svs.user_id WHERE svs.request_id = vendor_onboarding_requests.id AND svs.role = 'stakeholder' ORDER BY svs.assigned_at DESC LIMIT 1), "
    . "(SELECT COALESCE(NULLIF(cu.full_name, ''), cu.username) FROM users cu WHERE cu.id = vendor_onboarding_requests.created_by))";
$vendors = $db->fetchAll(
    "SELECT id, vendor_name, vendor_domain, primary_contact_email as vendor_email, primary_contact_details as vendor_contact, primary_contact_email, primary_contact_details, questionnaire_respondent_email, questionnaire_respondent_name, questionnaire_respondent_default, " . $stakeholderNameSql . " AS stakeholder_name FROM vendor_onboarding_requests WHERE status IN ('submitted', 'in_review', 'ai_review', 'approved')" . $vendorScopeSql . " ORDER BY vendor_name",
    $vendorScopeParams
);
// The assessment goes to the vendor's questionnaire respondent when that is set
// as the default, else the primary contact (VendorAssessmentService::assessmentRecipientFor).
$applyRecipient = function (array $v) use ($db): array {
    $r = VendorAssessmentService::assessmentRecipientFor($db, $v);
    $v['vendor_contact_email'] = $r['email'];
    if ($r['source'] === 'respondent') $v['vendor_contact'] = (string)($r['name'] ?? '');
    unset($v['primary_contact_email'], $v['primary_contact_details'], $v['questionnaire_respondent_email'], $v['questionnaire_respondent_name'], $v['questionnaire_respondent_default']);
    return $v;
};
$vendors = array_map($applyRecipient, $vendors);
// Alternate stakeholders of the vendors in the picker (and only those, so nothing
// outside the caller's scope is disclosed). Name + whether they can be emailed;
// the addresses themselves stay server-side.
if ($vendors) {
    $altByVendor = [];
    try {
        $vendorIdsIn = array_map('intval', array_column($vendors, 'id'));
        $altRows = $db->fetchAll(
            "SELECT vs.request_id, u.id, COALESCE(NULLIF(u.full_name, ''), u.username) AS name, u.email
             FROM vendor_onboarding_stakeholders vs JOIN users u ON u.id = vs.user_id
             WHERE vs.role = 'alternate' AND u.is_active = 1
               AND vs.request_id IN (" . implode(',', $vendorIdsIn) . ")
             ORDER BY name"
        );
        foreach ($altRows as $ar) {
            $altByVendor[(int)$ar['request_id']][] = [
                'id' => (int)$ar['id'],
                'name' => (string)$ar['name'],
                'has_email' => (bool)filter_var(trim((string)$ar['email']), FILTER_VALIDATE_EMAIL),
            ];
        }
    } catch (Exception $e) {
        error_log('Alternate stakeholder lookup failed: ' . $e->getMessage());
    }
    foreach ($vendors as &$vRow) {
        $vRow['alternates'] = $altByVendor[(int)$vRow['id']] ?? [];
    }
    unset($vRow);
}

// If someone arrived here from a vendor's onboarding page via "New Assessment" button,
// we pre-select that vendor in the create modal so they don't have to search for it again.
// It's the little things that keep users from throwing keyboards.
$linkVendorId = isset($_GET['link_vendor']) ? intval($_GET['link_vendor']) : 0;
$preselectedVendor = null;
if ($linkVendorId) {
    // SECURITY (IDOR): constrain the preselect lookup to the same "usable" vendor
    // set the create-modal dropdown ($vendors) already exposes. Without the status
    // filter, link_vendor=<any id> would disclose name/contact/email of draft or
    // inactive vendor records the user is not meant to see in this form.
    // SECURITY (OPE-036): apply the same stakeholder scope as the dropdown so a
    // stakeholder cannot preselect (and read) a vendor outside their scope.
    $preselectedVendor = $db->fetchOne(
        "SELECT id, vendor_name, vendor_domain, primary_contact_email as vendor_email, primary_contact_details as vendor_contact, primary_contact_email, primary_contact_details, questionnaire_respondent_email, questionnaire_respondent_name, questionnaire_respondent_default, " . $stakeholderNameSql . " AS stakeholder_name FROM vendor_onboarding_requests WHERE id = :id AND status IN ('submitted', 'in_review', 'ai_review', 'approved')" . $vendorScopeSql,
        array_merge([':id' => $linkVendorId], $vendorScopeParams)
    );
    if ($preselectedVendor) $preselectedVendor = $applyRecipient($preselectedVendor);
}

// link_vendor is a one-shot trigger: it pre-selects the vendor and auto-opens the
// Create modal exactly once, on arrival from a vendor's "New Assessment" button.
// Drop it now that it has been consumed so the param does NOT get carried into the
// sort/pagination links (built by copying $_GET) -- otherwise clicking a column
// header would reload with link_vendor still set and re-open the Create modal
// instead of just sorting. ($preselectedVendor already holds what we need.)
unset($_GET['link_vendor']);

$csrfToken = $security->getCSRFToken() ?? $security->generateCSRFToken();

// Check if email notifications are enabled for native email sending
$emailEnabled = false;
try {
    $emailEnabledRow = $db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'email_enabled'");
    $emailEnabled = ($emailEnabledRow && $emailEnabledRow['config_value'] === '1');
} catch (Exception $e) {
    // Table may not exist yet -- fall back to mailto
}
