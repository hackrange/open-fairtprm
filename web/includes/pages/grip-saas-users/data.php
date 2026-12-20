<?php
// grip-saas-users.php: Latest requests and justifications, the user roster with filters, search, sorting and paging.
// Included in place; runs in the page's scope.
$ssrLatest = [];
if ($ssrFairTprm) {
    try { $ssrLatest = (new ShadowSaasRequestService($db))->latestByEmailForGripApp($gripId); } catch (Throwable $e) {}
}
$justifications = [];
if (!$ssrFairTprm && ($canJustify || $isAuditor || $isAdmin || $isCyberTPRM)) {
    // Live mode: refresh this app's open requests before showing them.
    if ($useLive && $grip->isEnabled()) {
        try { $grip->refreshJustificationStatuses($gripId, 50); } catch (Throwable $e) { error_log('justification status refresh failed: ' . $e->getMessage()); }
    }
    foreach ($grip->getJustifications($gripId) as $j) {
        $k = strtolower((string)$j['user_grip_id']);
        if (!isset($justifications[$k])) $justifications[$k] = $j; // newest first
    }
}
$csrfToken = $security->generateCSRFToken();

$snapCount = (int)($db->fetchOne(
    "SELECT COUNT(*) AS c FROM shadow_saas_grip_app_users WHERE grip_saas_id = :g",
    [':g' => $gripId]
)['c'] ?? 0);

$users = [];
$total = 0;
$usedFast = false;

if (!$needsSnapshot && $useLive) {
    // FAST PATH - fetch only the requested page live from Grip (e.g. 100 of
    // 4862). Total comes from the app's user telemetry so paging is correct
    // without loading the whole roster. Falls through to the snapshot if the
    // live fetch yields nothing (Grip unreachable).
    $total = ($appUsers !== null && (int)$appUsers > 0) ? (int)$appUsers : $snapCount;
    $pg = Pagination::paginate($total, $params['per_page'], $params['page']);
    try {
        $users = $grip->getAppUsersPage($gripId, $pg['offset'], $params['per_page']);
    } catch (Throwable $e) {
        error_log('grip-saas-users live page fetch failed: ' . $e->getMessage());
    }
    if (!empty($users)) {
        $usedFast = true;
        if ($total === 0) { // telemetry unknown — reflect at least what we fetched
            $total = $pg['offset'] + count($users);
            $pg = Pagination::paginate($total, $params['per_page'], $params['page']);
        }
    }
}

if (!$usedFast) {
    // SNAPSHOT PATH - read the roster from the hydrated DB snapshot.
    //
    // The on-demand build is gated on $useLive so it ONLY runs in Live mode (where
    // sorting / SSO-filtering the full roster legitimately needs a live fetch). In
    // Local (Hydrated/cached) mode we never call the Grip API on a page view: an
    // empty snapshot stays empty and renders an empty roster until the next sync
    // repopulates it. This is what makes "serve only from the database" hold.
    if ($snapCount === 0 && $useLive) {
        try { $grip->refreshAppUsers($gripId); }
        catch (Throwable $e) { error_log('grip-saas-users snapshot build failed: ' . $e->getMessage()); }
    }

    // PII columns (mail, full_name, organizational_unit, manager_email, …) are
    // encrypted at rest with a random IV, so they cannot be ORDER BY'd or matched
    // in SQL. The non-PII auth filters ($authWhere: sso / authentication_type) DO
    // run in SQL; we then fetch the whole (filtered) roster for this app, decrypt
    // each row, and sort + paginate in PHP. Rosters are per-app and bounded, so
    // this stays cheap. raw_payload is no longer stored on this table (it was a
    // large blob we never render); the unset below is just defensive for any
    // legacy rows that predate the column drop.
    $allRows = $db->fetchAll(
        "SELECT * FROM shadow_saas_grip_app_users WHERE grip_saas_id = :g{$authWhere}",
        $authParams
    );
    foreach ($allRows as &$__row) {
        unset($__row['raw_payload']);
        $__row = $grip->decryptGripRow('shadow_saas_grip_app_users', $__row);
    }
    unset($__row);

    // Free-text search on the decrypted PII: a case-insensitive substring match
    // against the full name (covers first or last name) and the email address.
    if ($search !== '') {
        $needle = $search;
        $allRows = array_values(array_filter($allRows, function ($r) use ($needle) {
            $name = (string)($r['full_name'] ?? ($r['display_name'] ?? ''));
            $mail = (string)($r['mail'] ?? '');
            return mb_stripos($name, $needle) !== false || mb_stripos($mail, $needle) !== false;
        }));
    }

    // Sort by the chosen column on the decrypted values. NULL/empty always sort
    // last (matches the previous "ORDER BY (col IS NULL), col" SQL behaviour).
    usort($allRows, function ($a, $b) use ($sortCol, $sortDir) {
        $av = $a[$sortCol] ?? null; $bv = $b[$sortCol] ?? null;
        $aEmpty = ($av === null || $av === ''); $bEmpty = ($bv === null || $bv === '');
        if ($aEmpty && $bEmpty) return 0;
        if ($aEmpty) return 1;
        if ($bEmpty) return -1;
        $cmp = strcasecmp((string)$av, (string)$bv);   // ISO dates compare correctly too
        return $sortDir === 'DESC' ? -$cmp : $cmp;
    });

    $total = count($allRows);
    $pg = Pagination::paginate($total, $params['per_page'], $params['page']);
    $users = array_slice($allRows, $pg['offset'], $params['per_page']);
}
