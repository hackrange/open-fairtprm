<?php
/**
 * RESTful API v2 - CLM contracts (/api/v2/contracts), for ERP and procurement systems
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 *   GET   /contracts             list, filtered; delta sync with updated_since
 *   GET   /contracts/renewals    signed contracts with a notice deadline or expiration coming up
 *   GET   /contracts/{id}        one contract with its renewal terms and related agreements
 *   GET   /contracts/{id}/obligations  what has to be done under a signed contract
 *   GET   /contracts/{id}/service-credits  promised uptime, judged months and what the vendor owes for them
 *   POST  /contracts             create a contract record (intake), idempotent by external_ref
 *   PATCH /contracts/{id}        update details and renewal terms
 *
 * Access (all must hold):
 *   - the token's modules include "clm" explicitly ("both" is TPRM + GRC only)
 *   - CLM is turned on
 *   - the token's user is active and has a CLM role: legal side (administrator,
 *     cyber_tprm, legal) or procurement, the same people who see Legal > Contracts
 *   - writes need a read_write token and go through the same service methods
 *     as the pages, so the same rules apply: details lock once legal review
 *     starts for procurement, renewal terms stay editable, every change is
 *     written to the contract's tamper-evident activity log and the audit log
 *
 * Input: application/json objects up to 64 KB. Unknown fields are refused,
 * not ignored, so a typo or an attempt to set status or an owner fails loudly.
 * Values must be strings, numbers or null.
 *
 * Times are ISO 8601 UTC (Z); dates are YYYY-MM-DD.
 *
 * Included from the router's scope.
 */

if (!defined('API_V2_ROUTER')) { http_response_code(404); exit; }

const API_CLM_BODY_MAX = 65536;
const API_CLM_DETAIL_FIELDS = ['title', 'contract_type', 'vendor_id', 'counterparty_name', 'contract_value', 'currency',
                               'effective_date', 'expiration_date', 'description'];
const API_CLM_TERM_FIELDS = ['external_ref', 'renewal_type', 'renewal_term_months', 'notice_period_days', 'parent_id'];

/** The token's user as a CLM context, or null when the user may not use CLM. */
function apiClmCtx(Database $db, array $token, string $ip): ?array {
    $uid = (int)($token['user_id'] ?? 0);
    if ($uid <= 0) return null;
    $u = $db->fetchOne('SELECT id, full_name, username, is_admin, is_super_admin, is_active FROM users WHERE id = :id', [':id' => $uid]);
    if (!$u || (int)$u['is_active'] !== 1) return null;
    $groups = array_column($db->fetchAll('SELECT g.group_name FROM acl_groups g JOIN user_acl_groups ug ON ug.group_id = g.id
                                            WHERE ug.user_id = :u AND g.is_active = 1', [':u' => $uid]), 'group_name');
    $c = [
        'uid' => $uid,
        'name' => mb_substr(($u['full_name'] ?: $u['username']) . ' (API: ' . (string)($token['name'] ?? '') . ')', 0, 255),
        'ip' => $ip,
        'admin' => (int)$u['is_super_admin'] === 1 || (int)$u['is_admin'] === 1 || in_array('administrator', $groups, true),
        'cyber' => in_array('cyber_tprm', $groups, true),
        'legal' => in_array('legal', $groups, true),
        'procurement' => in_array('procurement', $groups, true),
        'auditor' => in_array('auditor', $groups, true),
        // An API token never reaches a restricted contract, whatever its user may open in the app.
        'api' => true,
    ];
    if (!ContractPolicy::roleCan($c, 'view')) return null;
    ContractPolicy::setActor($c);
    return $c;
}

/** A UTC DATETIME as ISO 8601 with Z. */
function apiClmIso(?string $utc): ?string {
    if (!$utc) return null;
    $d = DateTime::createFromFormat('Y-m-d H:i:s', $utc, new DateTimeZone('UTC'));
    return $d ? $d->format('Y-m-d\TH:i:s\Z') : null;
}

function apiClmExecution(array $r): ?array {
    $ex = explode(':', (string)($r['execution_evidence'] ?? ''), 3);
    if (count($ex) < 2 || !in_array($r['status'], ContractService::CLOSED, true)) return null;
    if (!class_exists('ContractExecutionService')) require_once CLASSES_PATH . '/ContractExecutionService.php';
    $f = ContractExecutionService::facts($ex[0], $ex[1], (string)($ex[2] ?? ''));
    return ['source' => $ex[0], 'assurance' => $ex[1], 'integrity' => $f['integrity'], 'certificate_trust' => $f['trust'], 'review' => $f['review']];
}

function apiClmOut(array $r, ?array $detail = null): array {
    $st = ContractRenewalService::standing($r);
    $out = [
        'id' => (int)$r['id'],
        'external_ref' => $r['external_ref'],
        'title' => $r['title'],
        'contract_type' => $r['contract_type'],
        'status' => $r['status'],
        'status_changed_at' => apiClmIso($r['status_changed_at']),
        'vendor' => $r['vendor_request_id'] ? ['id' => (int)$r['vendor_request_id'], 'name' => $r['vendor_name'], 'erp_supplier_id' => $r['erp_supplier_id']] : null,
        'counterparty_name' => $r['counterparty_name'],
        'value' => $r['contract_value'] === null ? null : (float)$r['contract_value'],
        'currency' => $r['currency'],
        'effective_date' => $r['effective_date'],
        'expiration_date' => $r['expiration_date'],
        'renewal' => [
            'type' => $r['renewal_type'],
            'term_months' => $r['renewal_term_months'] === null ? null : (int)$r['renewal_term_months'],
            'notice_period_days' => $r['notice_period_days'] === null ? null : (int)$r['notice_period_days'],
            'notice_deadline' => $r['notice_deadline'],
            'decision' => $r['renewal_decision'],
            'decided_at' => apiClmIso($r['renewal_decided_at']),
            'next_date' => $st['date'],
            'next_date_kind' => $st['key'],
            'days_until_next' => $st['days'],
            'urgency' => $st['level'],
        ],
        'parent_id' => $r['parent_contract_id'] === null ? null : (int)$r['parent_contract_id'],
        'legal_owner' => $r['legal_owner_id'] ? ['id' => (int)$r['legal_owner_id'], 'name' => $r['owner_name']] : null,
        'procurement_owner' => $r['procurement_owner_id'] ? ['id' => (int)$r['procurement_owner_id'], 'name' => $r['procurement_owner_name']] : null,
        // How it became Executed (null until it has been): verified, attested, overridden, exception_pending,
        // exception_reviewed or unknown.
        'execution' => apiClmExecution($r),
        'created_at' => apiClmIso($r['created_at']),
        'updated_at' => apiClmIso($r['updated_at']),
    ];
    if ($detail !== null) $out += $detail;
    return $out;
}

const API_CLM_SELECT = "SELECT c.id, c.external_ref, c.title, c.contract_type, c.status, c.status_changed_at, c.vendor_request_id,
        c.counterparty_name, c.contract_value, c.currency, c.effective_date, c.expiration_date, c.renewal_type, c.renewal_term_months,
        c.notice_period_days, c.notice_deadline, c.renewal_decision, c.renewal_decided_at, c.parent_contract_id, c.legal_owner_id,
        c.procurement_owner_id, c.description, c.created_at, c.updated_at,
        v.vendor_name, v.erp_supplier_id, o.full_name AS owner_name, po.full_name AS procurement_owner_name,
        (SELECT CONCAT(e.source, ':', e.assurance, ':', COALESCE(sr.external_verdict, '')) FROM contract_execution_evidence e
            LEFT JOIN contract_signature_requests sr ON sr.id = e.signature_request_id WHERE e.contract_id = c.id ORDER BY e.id DESC LIMIT 1) AS execution_evidence
   FROM contracts c
   LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id
   LEFT JOIN users o ON o.id = c.legal_owner_id
   LEFT JOIN users po ON po.id = c.procurement_owner_id";

/** The request body as a JSON object (64 KB at most). */
function apiClmBody(): array {
    $ct = strtolower(trim(explode(';', (string)($_SERVER['CONTENT_TYPE'] ?? ''))[0]));
    if ($ct !== 'application/json') apiError(415, 'Content-Type must be application/json');
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > API_CLM_BODY_MAX) apiError(413, 'Request body is larger than 64 KB');
    $raw = file_get_contents('php://input', false, null, 0, API_CLM_BODY_MAX + 1);
    if ($raw === false || strlen($raw) > API_CLM_BODY_MAX) apiError(413, 'Request body is larger than 64 KB');
    $in = json_decode($raw, true, 8);
    if (!is_array($in) || ($in !== [] && array_is_list($in))) apiError(400, 'The body must be a JSON object');
    foreach ($in as $k => $v) {
        if (!is_string($k)) apiError(400, 'The body must be a JSON object');
        if (!($v === null || is_string($v) || is_int($v) || is_float($v))) apiError(400, 'Field ' . json_encode(mb_substr($k, 0, 60)) . ' must be a string, number or null');
    }
    $unknown = array_diff(array_keys($in), API_CLM_DETAIL_FIELDS, API_CLM_TERM_FIELDS);
    if ($unknown) apiError(400, 'Unknown field(s): ' . implode(', ', array_map(fn($k) => json_encode(mb_substr((string)$k, 0, 60)), array_slice(array_values($unknown), 0, 10)))
                               . '. Allowed: ' . implode(', ', array_merge(API_CLM_DETAIL_FIELDS, API_CLM_TERM_FIELDS)));
    return $in;
}

/** API field names to the service's input names, as strings ('' for null). */
function apiClmMap(array $in, array $fields): array {
    $names = ['vendor_id' => 'vendor_request_id', 'parent_id' => 'parent_contract_id'];
    $out = [];
    foreach ($fields as $f) {
        if (!array_key_exists($f, $in)) continue;
        $v = $in[$f];
        $out[$names[$f] ?? $f] = $v === null ? '' : (is_float($v) ? rtrim(rtrim(sprintf('%.2f', $v), '0'), '.') : (string)$v);
    }
    return $out;
}

/** A service error as an API error: the key says what went wrong. */
function apiClmFail(Throwable $e): void {
    $key = $e->getMessage();
    if (!str_starts_with($key, 'contracts.')) {
        error_log('API contracts: ' . $key);
        apiError(500, 'Internal server error');
    }
    $code = $e instanceof InvalidArgumentException ? 400 : 403;
    if ($key === 'contracts.err_not_found' || $key === 'contracts.err_module_off') $code = 404;
    if ($key === 'contracts.err_locked') $code = 409;
    if ($key === 'contracts.err_external_ref_taken' || $key === 'contracts.err_rn_legal_decided') $code = 409;
    if ($key === 'contracts.err_busy') $code = 503;
    apiError($code, t($key) . ' [' . substr($key, 10) . ']');
}

$clmCtx = apiClmCtx($db, $token, $clientIp);
if (!$clmCtx) apiError(403, 'The token user has no CLM role (legal, procurement, Cyber TPRM or administrator)');
$clmSvc = new ContractService($db);
$clmRenew = new ContractRenewalService($db, $clmSvc);
$sub = $segments[1] ?? null;

if ($method === 'GET' && $sub === null) {
    $where = ['1=1'];
    $p = [];
    $list = function (string $param, array $allowed) {
        $v = $_GET[$param] ?? null;
        if ($v === null || $v === '') return null;
        if (!is_string($v)) apiError(400, "Invalid $param");
        $vals = array_values(array_unique(array_filter(array_map('trim', explode(',', $v)), 'strlen')));
        if (!$vals || array_diff($vals, $allowed)) apiError(400, "Invalid $param. Allowed: " . implode(', ', $allowed));
        return $vals;
    };
    $in = function (string $col, array $vals, string $tag) use (&$where, &$p) {
        $ph = [];
        foreach ($vals as $i => $v) { $ph[] = ":{$tag}{$i}"; $p[":{$tag}{$i}"] = $v; }
        $where[] = "$col IN (" . implode(', ', $ph) . ')';
    };
    $str = function (string $param, int $max) {
        $v = $_GET[$param] ?? null;
        if ($v === null || $v === '') return null;
        if (!is_string($v) || mb_strlen($v) > $max || preg_match('/[\x00-\x1f\x7f]/u', $v)) apiError(400, "Invalid $param");
        return $v;
    };
    $date = function (string $param) {
        $v = $_GET[$param] ?? null;
        if ($v === null || $v === '') return null;
        $d = is_string($v) ? DateTime::createFromFormat('!Y-m-d', $v) : false;
        if (!$d || $d->format('Y-m-d') !== $v) apiError(400, "Invalid $param (YYYY-MM-DD)");
        return $v;
    };
    if ($s = $list('status', ContractService::STATUSES)) $in('c.status', $s, 'st');
    if ($s = $list('contract_type', ContractService::TYPES)) $in('c.contract_type', $s, 'ty');
    if ($s = $list('renewal_type', ContractRenewalService::RENEWAL_TYPES)) $in('c.renewal_type', $s, 'rt');
    if (isset($_GET['vendor_id']) && $_GET['vendor_id'] !== '') {
        if (!is_string($_GET['vendor_id']) || !ctype_digit($_GET['vendor_id'])) apiError(400, 'Invalid vendor_id');
        $where[] = 'c.vendor_request_id = :vid'; $p[':vid'] = (int)$_GET['vendor_id'];
    }
    if (($v = $str('external_ref', 100)) !== null) { $where[] = 'c.external_ref = :xr'; $p[':xr'] = $v; }
    if (($v = $str('erp_supplier_id', 100)) !== null) { $where[] = 'v.erp_supplier_id = :es'; $p[':es'] = $v; }
    if (($v = $str('search', 100)) !== null) {
        $like = '%' . addcslashes($v, '%_\\') . '%';
        $where[] = '(c.title LIKE :q1 OR c.counterparty_name LIKE :q2 OR v.vendor_name LIKE :q3)';
        $p += [':q1' => $like, ':q2' => $like, ':q3' => $like];
    }
    if (($v = $date('expires_before')) !== null) { $where[] = 'c.expiration_date <= :eb'; $p[':eb'] = $v; }
    if (($v = $date('expires_after')) !== null) { $where[] = 'c.expiration_date >= :ea'; $p[':ea'] = $v; }
    if (isset($_GET['updated_since']) && $_GET['updated_since'] !== '') {
        $raw = $_GET['updated_since'];
        $d = null;
        if (is_string($raw) && strlen($raw) <= 40 && preg_match('/^\d{4}-\d{2}-\d{2}(T\d{2}:\d{2}(:\d{2}(\.\d{1,6})?)?(Z|[+-]\d{2}:?\d{2})?)?$/', $raw)) {
            try { $d = new DateTime($raw, new DateTimeZone('UTC')); } catch (Throwable $e) { $d = null; }
        }
        if (!$d) apiError(400, 'Invalid updated_since (ISO 8601, for example 2026-12-01T00:00:00Z)');
        $where[] = 'c.updated_at >= :us'; $p[':us'] = $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
    foreach (['limit', 'offset'] as $n) {
        if (isset($_GET[$n]) && (!is_string($_GET[$n]) || !ctype_digit($_GET[$n]))) apiError(400, "Invalid $n");
    }
    $limit = min(200, max(1, (int)($_GET['limit'] ?? 50)));
    $offset = min(1000000, max(0, (int)($_GET['offset'] ?? 0)));
    [$vis, $vp] = ContractPolicy::actorScope('c');
    $where[] = $vis; $p += $vp;
    $w = implode(' AND ', $where);
    $rows = $db->fetchAll(API_CLM_SELECT . " WHERE $w ORDER BY c.updated_at ASC, c.id ASC LIMIT $limit OFFSET $offset", $p);
    $total = (int)($db->fetchOne("SELECT COUNT(*) n FROM contracts c LEFT JOIN vendor_onboarding_requests v ON v.id = c.vendor_request_id WHERE $w", $p)['n'] ?? 0);
    apiSuccess(['data' => array_map('apiClmOut', $rows), 'total' => $total, 'limit' => $limit, 'offset' => $offset,
                'next_offset' => $offset + count($rows) < $total ? $offset + count($rows) : null]);
}

if ($method === 'GET' && $sub === 'renewals') {
    $within = $_GET['within_days'] ?? '120';
    if (!is_string($within) || !ctype_digit($within) || (int)$within < 1 || (int)$within > 365) apiError(400, 'Invalid within_days (1 to 365)');
    foreach (['limit' => '500', 'offset' => '0'] as $k => $d) if (!is_string($_GET[$k] ?? $d) || !ctype_digit($_GET[$k] ?? $d)) apiError(400, 'Invalid ' . $k);
    $limit = min(500, max(1, (int)($_GET['limit'] ?? 500)));
    $offset = min(1000000, (int)($_GET['offset'] ?? 0));
    // Pages by position (offset) can skip a contract when a date changes in between; 'after' continues behind the last one read.
    $after = $_GET['after'] ?? '';
    if ($after !== '' && (!is_string($after) || !preg_match('/^(\d{4}-\d{2}-\d{2})\.(\d{1,10})$/', $after, $am))) apiError(400, 'Invalid after');
    $keys = [];
    foreach ($clmRenew->upcoming((int)$within) as $r) $keys[(int)$r['id']] = ContractRenewalService::pageKey($r);
    $all = array_keys($keys);
    if ($after !== '') {
        $from = [$am[1], (int)$am[2]];
        $rest = array_values(array_filter($all, fn($id) => [$keys[$id], $id] > $from));
        usort($rest, fn($a, $b) => [$keys[$a], $a] <=> [$keys[$b], $b]);
        $ids = array_slice($rest, 0, $limit);
        $more = count($rest) > $limit;
    } else {
        $ids = array_slice($all, $offset, $limit);
        $more = $offset + $limit < count($all);
    }
    $last = $ids ? end($ids) : 0;
    $rows = [];
    if ($ids) {
        [$vis, $vp] = ContractPolicy::actorScope('c');
        $byId = array_column($db->fetchAll(API_CLM_SELECT . ' WHERE c.id IN (' . implode(',', $ids) . ") AND $vis", $vp), null, 'id');
        foreach ($ids as $id) if (isset($byId[$id])) $rows[] = apiClmOut($byId[$id]);
    }
    apiSuccess(['data' => $rows, 'total' => count($all), 'within_days' => (int)$within, 'limit' => $limit, 'offset' => $offset,
                'next_offset' => $after === '' && $more ? $offset + $limit : null, 'next_after' => $more ? $keys[$last] . '.' . $last : null]);
}

if ($sub !== null && !ctype_digit((string)$sub)) apiError(404, 'Contract resource not found');
$cid = $sub !== null ? (int)$sub : 0;
if ($method === 'GET' && $cid && ($segments[2] ?? '') === 'obligations' && !isset($segments[3])) {
    [$vis, $vp] = ContractPolicy::actorScope('c');
    if (!$db->fetchOne("SELECT c.id FROM contracts c WHERE c.id = :id AND $vis", [':id' => $cid] + $vp)) apiError(404, 'Contract not found');
    // Facts and dates only: no notes, no proof documents, no people.
    apiSuccess(['data' => array_map(fn($o) => ['id' => (int)$o['id'], 'title' => $o['title'], 'responsible' => $o['who'] === 'us' ? 'us' : 'counterparty', 'kind' => $o['kind'], 'status' => $o['status'],
        'first_due' => $o['first_due'], 'every_months' => $o['every_months'] !== null ? (int)$o['every_months'] : null, 'source_locator' => $o['source_locator'], 'proof_needed' => (bool)$o['proof_needed'],
        'items' => array_map(fn($i) => ['id' => (int)$i['id'], 'reference' => $i['item_key'], 'state' => $i['state'], 'due_at' => apiClmIso($i['due_at']), 'performed_at' => apiClmIso($i['performed_at']),
                                        'late' => $i['late'] !== null ? (bool)$i['late'] : null, 'overdue' => (bool)$i['overdue']], $o['items'])],
        (new ContractObligations($db, $clmSvc))->forContract($clmCtx, $cid))]);
}
if ($method === 'GET' && $cid && ($segments[2] ?? '') === 'service-credits' && !isset($segments[3])) {
    [$vis, $vp] = ContractPolicy::actorScope('c');
    if (!$db->fetchOne("SELECT c.id FROM contracts c WHERE c.id = :id AND $vis", [':id' => $cid] + $vp)) apiError(404, 'Contract not found');
    // Figures only: no notes, no reasons, no people. Amounts are text in units of the currency.
    $amt = fn($n, string $cur): string => str_replace(',', '', strtok(ContractSla::money((int)$n, $cur), ' '));
    apiSuccess(['data' => array_map(fn($s) => ['id' => (int)$s['chain'], 'service' => $s['rule']['title'], 'status' => $s['rule']['status'], 'target_percent' => ContractSla::pct((int)$s['rule']['target']), 'time_zone' => $s['rule']['zone'],
        'first_month' => $s['rules'][0]['first_month'], 'last_month' => $s['rule']['last_month'], 'months_to_close' => $s['waiting'],
        'months' => array_map(fn($m) => ['month' => $m['month'], 'state' => $m['state'], 'uptime_percent' => $m['eligible_s'] !== null ? ContractSlaMath::shown((int)$m['eligible_s'], (int)$m['down_s']) : null,
            'downtime_seconds' => $m['down_s'] !== null ? (int)$m['down_s'] : null, 'currency' => $m['currency'], 'credit' => $amt($m['credit_minor'], $m['currency']), 'received' => $amt($m['received'], $m['currency']),
            'outstanding' => $amt($m['owed'], $m['currency']), 'claim' => $m['claim'], 'claim_by' => $m['claim_due']], $s['months'])], (new ContractSla($db, $clmSvc))->forContract($clmCtx, $cid))]);
}
if (isset($segments[2])) apiError(404, 'Contract resource not found');

if ($method === 'GET' && $cid) {
    [$vis, $vp] = ContractPolicy::actorScope('c');
    $r = $db->fetchOne(API_CLM_SELECT . " WHERE c.id = :id AND $vis", [':id' => $cid] + $vp);
    if (!$r) apiError(404, 'Contract not found');
    $rel = $clmRenew->related($cid);
    $latest = $clmSvc->versions($cid)[0] ?? null;
    apiSuccess(['data' => apiClmOut($r, [
        'description' => $r['description'],
        'child_ids' => array_map(fn($k) => (int)$k['id'], $rel['children']),
        'latest_version' => $latest ? ['version_no' => (int)$latest['version_no'], 'filename' => $latest['original_filename'],
                                       'source' => $latest['source'], 'created_at' => apiClmIso($latest['created_at'] ?? null)] : null,
    ])]);
}

if ($method === 'POST' && !$cid) {
    if (!$apiService->hasWriteAccess($token)) apiError(403, 'Write access required');
    $in = apiClmBody();
    if (!isset($in['title'])) apiError(400, 'title is required');
    $ref = isset($in['external_ref']) && $in['external_ref'] !== null ? trim((string)$in['external_ref']) : '';
    $details = apiClmMap($in, API_CLM_DETAIL_FIELDS) + ['contract_type' => 'other', 'currency' => 'USD'];
    $terms = apiClmMap($in, API_CLM_TERM_FIELDS);
    $dup = null;
    try {
        // One request at a time per external_ref, so two retries of the same
        // ERP record cannot both create a contract.
        $id = $clmRenew->withRefLock($ref, function () use ($db, $ref, $terms, $details, $clmRenew, $clmSvc, $clmCtx, &$dup) {
            if ($ref !== '' && ($dup = $db->fetchOne('SELECT id FROM contracts WHERE external_ref = :r', [':r' => $ref]))) return 0;
            // Check the renewal terms first, so a bad one creates nothing.
            if ($terms) $clmRenew->cleanTerms(0, $terms, ['expiration_date' => $details['expiration_date'] ?? null, 'renewal_type' => 'fixed']);
            $id = $clmSvc->create($clmCtx, $details);
            if ($terms) $clmRenew->updateTerms($clmCtx, $id, $terms);
            return $id;
        });
    } catch (Throwable $e) {
        apiClmFail($e);
    }
    if ($dup) {
        http_response_code(409);
        $apiService->logRequest($token['id'] ?? null, $method, $path, $clientIp, 409, null, 'external_ref exists');
        echo json_encode(['success' => false, 'error' => 'A contract with this external_ref already exists', 'code' => 409, 'id' => (int)$dup['id']]);
        exit;
    }
    $r = $db->fetchOne(API_CLM_SELECT . ' WHERE c.id = :id', [':id' => $id]);
    apiSuccess(['data' => apiClmOut($r)], 201);
}

if ($method === 'PATCH' && $cid) {
    if (!$apiService->hasWriteAccess($token)) apiError(403, 'Write access required');
    $in = apiClmBody();
    if (!$in) apiError(400, 'No fields to update');
    $k = $clmSvc->get($cid);
    if (!$k) apiError(404, 'Contract not found');
    $details = apiClmMap($in, API_CLM_DETAIL_FIELDS);
    $terms = apiClmMap($in, API_CLM_TERM_FIELDS);
    try {
        if ($terms) $clmRenew->assertTermsAllowed($clmCtx, $k, $clmRenew->cleanTerms($cid, $terms, $k));
        if ($details) {
            $cur = ['title' => $k['title'], 'contract_type' => $k['contract_type'], 'vendor_request_id' => (string)$k['vendor_request_id'],
                    'counterparty_name' => $k['counterparty_name'], 'contract_value' => (string)$k['contract_value'], 'currency' => $k['currency'],
                    'effective_date' => (string)$k['effective_date'], 'expiration_date' => (string)$k['expiration_date'], 'description' => (string)$k['description']];
            // Only details that change need edit rights: an ERP that sends the
            // whole record back must still be able to update renewal terms on
            // a contract whose details are locked.
            $same = function (string $f, string $v) use ($cur): bool {
                if ($f === 'contract_value') return $v === '' ? $cur[$f] === '' : ($cur[$f] !== '' && is_numeric($v) && round((float)$v, 2) === round((float)$cur[$f], 2));
                if ($f === 'currency') return strtoupper(trim($v)) === $cur[$f];
                return trim($v) === trim((string)$cur[$f]);
            };
            $details = array_filter($details, fn($v, $f) => !$same($f, $v), ARRAY_FILTER_USE_BOTH);
            if ($details) $clmSvc->updateDetails($clmCtx, $cid, $details + $cur);
        }
        if ($terms) $clmRenew->updateTerms($clmCtx, $cid, $terms);
    } catch (Throwable $e) {
        apiClmFail($e);
    }
    $r = $db->fetchOne(API_CLM_SELECT . ' WHERE c.id = :id', [':id' => $cid]);
    apiSuccess(['data' => apiClmOut($r)]);
}

apiError(405, 'Method not allowed');
