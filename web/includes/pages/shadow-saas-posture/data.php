<?php
// shadow-saas-posture.php: Display helpers, checks and findings, waiver requests, the overview and query URLs. Included
// in place; runs in the page's scope.
// Display helpers
// ---------------------------------------------------------------------------

/** Grip text fields can carry HTML. Keep the line structure, drop the markup, escape. */
function ppText(?string $s): string
{
    if ($s === null || trim($s) === '') return '';
    $s = preg_replace('#<\s*br\s*/?\s*>#i', "\n", $s);
    $s = preg_replace('#<\s*li[^>]*>#i', "\n- ", $s);
    $s = preg_replace('#</\s*(p|div|li|ul|ol|h[1-6]|tr|table)\s*>#i', "\n", $s);
    $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = trim(preg_replace("/\n{3,}/", "\n\n", preg_replace("/[ \t]+\n/", "\n", $s)));
    return nl2br(e($s));
}

/** Mitigation steps arrive as text, or as JSON {header, steps[]}. */
function ppMitigation(?string $s): string
{
    if ($s === null || trim($s) === '') return '';
    $j = json_decode($s, true);
    if (is_array($j)) {
        $items = isset($j['steps']) ? [$j] : (array_is_list($j) ? $j : [$j]);
        $out = '';
        foreach ($items as $it) {
            if (!is_array($it)) { $out .= '<p>' . ppText((string)$it) . '</p>'; continue; }
            if (!empty($it['header'])) $out .= '<p class="pp-sub">' . ppText((string)$it['header']) . '</p>';
            if (!empty($it['steps']) && is_array($it['steps'])) {
                $out .= '<ol>';
                foreach ($it['steps'] as $st) $out .= '<li>' . ppText(is_scalar($st) ? (string)$st : json_encode($st)) . '</li>';
                $out .= '</ol>';
            }
        }
        return $out;
    }
    return ppText($s);
}

/** reportDetails is free text, or occasionally JSON. */
function ppReport(?string $s): string
{
    if ($s === null || trim($s) === '') return '';
    $j = json_decode($s, true);
    if (is_array($j)) {
        $out = '<dl class="pp-kv">';
        foreach (array_slice($j, 0, 40, true) as $k => $v) {
            $out .= '<dt>' . e((string)$k) . '</dt><dd>' . e(is_scalar($v) ? (string)$v : json_encode($v, JSON_UNESCAPED_SLASHES)) . '</dd>';
        }
        return $out . '</dl>';
    }
    return ppText($s);
}

function ppDate(?string $d): string
{
    if (!$d) return '<span class="pp-muted">&mdash;</span>';
    $ts = strtotime($d);
    return $ts ? e(date('M j, Y', $ts)) : e($d);
}

function ppPct(int $pass, int $fail): int
{
    return ($pass + $fail) > 0 ? (int)round(100 * $pass / ($pass + $fail)) : 0;
}

const PP_STATUS_ORDER   = ['Fail' => 0, 'Pending' => 1, 'Pass' => 2, 'Waived' => 3, 'Excluded' => 4, 'Undetectable' => 5];
const PP_SEVERITY_ORDER = ['High' => 0, 'Medium' => 1, 'Low' => 2];

// ---------------------------------------------------------------------------
// Data
// ---------------------------------------------------------------------------
$checks = [];
$lastSynced = null;
if ($gripEnabled) {
    try {
        foreach ($db->fetchAll('SELECT * FROM shadow_saas_grip_posture_checks') as $r) {
            $r = $grip->decryptGripRow('shadow_saas_grip_posture_checks', $r);
            // FairTPRM status: a failing check with every current finding waived is 'Waived'.
            $r['grip_status'] = $r['status'];
            $r['status'] = GripService::effectivePostureStatus($r);
            $r['tenant_key'] = GripService::postureTenantKey($r['integration_type'] ?? '', $r['tenant_id'] ?? '');
            // Tenant scope is applied here, before anything is counted or shown.
            if ($postureScoped && !in_array($r['tenant_key'], $postureScope, true)) continue;
            $checks[$r['uuid']] = $r;
        }
        $lastSynced = $db->fetchOne('SELECT MAX(last_synced_at) AS t FROM shadow_saas_grip_posture_checks')['t'] ?? null;
    } catch (Throwable $e) {
        error_log('Posture page load failed: ' . $e->getMessage());
        $error = $error ?: t('shadow-saas-posture.load_failed');
    }
}

// ---- Single check: live findings -------------------------------------------
$viewId = (string)($_GET['id'] ?? '');
$check  = null;
if ($viewId !== '') {
    if (!preg_match('/^[0-9a-f-]{36}$/i', $viewId) || !isset($checks[$viewId])) {
        http_response_code(404);
        $error = t('shadow-saas-posture.check_not_found');
        $viewId = '';
    } else {
        $check = $checks[$viewId];
    }
}
$findings = [];
$findingsError = '';
$checkWaivers = ($check && $gripEnabled) ? ($grip->activeWaivers('posture', $viewId)[$viewId] ?? []) : [];
// Waiver requests: pending ones of this check (by finding key), and who asked for
// the waivers that came from an approved request (by waiver id).
$checkRequests = [];
$waiverRequesters = [];
if ($check && $gripEnabled) {
    foreach ($grip->postureWaiverRequests(['check' => $viewId, 'status' => 'pending']) as $rq) $checkRequests[(string)$rq['entity_key']] = $rq;
    if ($checkWaivers) {
        foreach ($grip->postureWaiverRequests(['waiver_ids' => array_column($checkWaivers, 'id'), 'status' => 'approved']) as $rq) $waiverRequesters[(int)$rq['waiver_id']] = $rq;
    }
}
// Overview: managers see every pending request (of checks still present);
// members see their own recent requests (of checks still in their scope).
$queueRequests = [];
$myRequests = [];
if (!$check && $gripEnabled) {
    if ($canApprove) {
        // $checks is already tenant-scoped, so a scoped approver sees only their tenants' requests.
        foreach ($grip->postureWaiverRequests(['status' => 'pending'], 500) as $rq) if (isset($checks[$rq['check_uuid']])) $queueRequests[] = $rq;
    }
    if (!$queueRequests && $canRequest) {
        foreach ($grip->postureWaiverRequests(['requested_by' => (int)$user['id']], 50) as $rq) if (isset($checks[$rq['check_uuid']])) $myRequests[] = $rq;
    }
}
$canSelectFindings = $canManage || $canRequest;
$fPage = max(1, (int)($_GET['page'] ?? 1));
$fPer  = 100;
if ($check) {
    $res = $grip->getPostureFindingsPage($viewId, ($fPage - 1) * $fPer, $fPer);
    if ($res['success']) {
        $findings = $res['rows'];
    } else {
        error_log('Posture findings fetch failed for ' . $viewId . ': ' . $res['error']);
        $findingsError = t('shadow-saas-posture.findings_failed');
    }
}

// ---- Aggregates (over every check, independent of filters) ------------------
$ppCounts = ['Pass' => 0, 'Fail' => 0, 'Waived' => 0, 'Undetectable' => 0, 'Excluded' => 0, 'Pending' => 0];
$tenants = [];
$domains = [];
$severities = [];
$modules = [];
foreach ($checks as $c) {
    $st = (string)($c['status'] ?? '');
    if (isset($ppCounts[$st])) $ppCounts[$st]++;
    $tk = $c['tenant_key'];
    if (!isset($tenants[$tk])) $tenants[$tk] = ['name' => $c['tenant_name'] ?? '', 'type' => $c['integration_type'] ?? '', 'pass' => 0, 'fail' => 0];
    $dm = (string)($c['security_domain'] ?? '');
    if ($dm !== '' && !isset($domains[$dm])) $domains[$dm] = ['pass' => 0, 'fail' => 0];
    if ($st === 'Pass') { $tenants[$tk]['pass']++; if ($dm !== '') $domains[$dm]['pass']++; }
    if ($st === 'Fail') { $tenants[$tk]['fail']++; if ($dm !== '') $domains[$dm]['fail']++; }
    if (!empty($c['severity'])) $severities[$c['severity']] = true;
    if (!empty($c['module']))   $modules[$c['module']] = true;
}
$score = ppPct($ppCounts['Pass'], $ppCounts['Fail']);
uasort($tenants, fn($a, $b) => ppPct($a['pass'], $a['fail']) <=> ppPct($b['pass'], $b['fail']));
$failedDomains = array_filter($domains, fn($d) => $d['fail'] > 0);
uasort($failedDomains, fn($a, $b) => [$b['fail'], $a['pass']] <=> [$a['fail'], $b['pass']]);
$domainNames = array_keys($domains);
sort($domainNames, SORT_NATURAL | SORT_FLAG_CASE);
$severityNames = array_keys($severities);
usort($severityNames, fn($a, $b) => (PP_SEVERITY_ORDER[$a] ?? 9) <=> (PP_SEVERITY_ORDER[$b] ?? 9));
$moduleNames = array_keys($modules);
sort($moduleNames, SORT_NATURAL | SORT_FLAG_CASE);

// ---- Filters (whitelisted against the values actually present) ------------
$fStatus = (string)($_GET['status'] ?? 'Fail');
if ($fStatus !== 'all' && !isset($ppCounts[$fStatus])) $fStatus = 'Fail';
$fSeverity = (string)($_GET['severity'] ?? '');
if (!in_array($fSeverity, $severityNames, true)) $fSeverity = '';
$fDomain = (string)($_GET['domain'] ?? '');
if (!in_array($fDomain, $domainNames, true)) $fDomain = '';
$fModule = (string)($_GET['module'] ?? '');
if (!in_array($fModule, $moduleNames, true)) $fModule = '';
$fQ = trim((string)($_GET['q'] ?? ''));
$fTenant = (string)($_GET['tenant'] ?? '');
if (!isset($tenants[$fTenant])) $fTenant = '';
$tenantNames = $tenants;
uasort($tenantNames, fn($a, $b) => strnatcasecmp($a['name'] . ' ' . $a['type'], $b['name'] . ' ' . $b['type']));

$list = array_filter($checks, function ($c) use ($fStatus, $fSeverity, $fDomain, $fModule, $fQ, $fTenant) {
    if ($fStatus !== 'all' && ($c['status'] ?? '') !== $fStatus) return false;
    if ($fTenant !== '' && $c['tenant_key'] !== $fTenant) return false;
    if ($fSeverity !== '' && ($c['severity'] ?? '') !== $fSeverity) return false;
    if ($fDomain !== '' && ($c['security_domain'] ?? '') !== $fDomain) return false;
    if ($fModule !== '' && ($c['module'] ?? '') !== $fModule) return false;
    if ($fQ !== '') {
        $hay = ($c['posture_check_id'] ?? '') . ' ' . ($c['description'] ?? '') . ' ' . ($c['security_domain'] ?? '');
        if (stripos($hay, $fQ) === false) return false;
    }
    return true;
});
usort($list, fn($a, $b) =>
    [PP_STATUS_ORDER[$a['status'] ?? ''] ?? 9, PP_SEVERITY_ORDER[$a['severity'] ?? ''] ?? 9, -(int)($a['findings_count'] ?? 0)]
    <=>
    [PP_STATUS_ORDER[$b['status'] ?? ''] ?? 9, PP_SEVERITY_ORDER[$b['severity'] ?? ''] ?? 9, -(int)($b['findings_count'] ?? 0)]
    ?: strnatcasecmp((string)($a['posture_check_id'] ?? ''), (string)($b['posture_check_id'] ?? ''))
);

function ppQuery(array $over = []): string
{
    global $fStatus, $fSeverity, $fDomain, $fModule, $fQ, $fTenant;
    $q = array_merge(['status' => $fStatus, 'tenant' => $fTenant, 'severity' => $fSeverity, 'domain' => $fDomain, 'module' => $fModule, 'q' => $fQ], $over);
    return '?' . http_build_query(array_filter($q, fn($v) => $v !== '' && $v !== null));
}
