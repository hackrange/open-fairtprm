<?php
// fourth-party-risk.php: Subprocessors > Seen in DNS: add findings to the subprocessors, dismiss them, take them back.
// Included in place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'fp_dns') {
    // Back to where the form was: the vendor's page or this list with its filters.
    $fpVendor = max(0, (int)($_POST['vendor'] ?? 0));
    $fpBack = $fpVendor ? 'vendor-onboarding.php?id=' . $fpVendor . '&tab=subprocessors'
        : 'fourth-party-risk.php?' . http_build_query(['mode' => 'subprocessors', 'view' => 'dns'] + fpDnsFilter($_POST));
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        redirect($fpBack . '&fp=expired');
    }
    if (!$isAdmin && !$isCyberTPRM && !$isSuperAdmin) {
        http_response_code(403);
        exit(e(t('reports.auditor_read_only')));
    }
    $fpIds = is_array($_POST['ids'] ?? null) ? $_POST['ids'] : [];
    $fpDo = (string)($_POST['do'] ?? '');
    try {
        $fpService = new FourthPartyService($db);
        if (!$fpIds) redirect($fpBack . '&fp=none');
        if ($fpDo === 'add') {
            $fpSt = $fpService->addToSubprocessors($fpIds, (int)$user['id']);
            redirect($fpBack . '&fp=added&n=' . $fpSt['added'] . '&c=' . $fpSt['companies']);
        }
        if ($fpDo === 'dismiss' || $fpDo === 'restore') {
            redirect($fpBack . '&fp=' . $fpDo . '&n=' . $fpService->dismiss($fpIds, (int)$user['id'], $fpDo === 'dismiss'));
        }
    } catch (Exception $ex) {
        error_log('Fourth party DNS findings: ' . $ex->getMessage());
        redirect($fpBack . '&fp=failed');
    }
    redirect($fpBack);
}

/** The filters of the list, from a query or a form: only known values. */
function fpDnsFilter(array $in): array
{
    $s = fn($k) => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
    return [
        'd_q' => mb_substr($s('d_q'), 0, 100),
        'd_c' => in_array($s('d_c'), ['high', 'all'], true) ? $s('d_c') : 'usual',
        'd_t' => $s('d_t') === '1' ? '1' : '',
        'd_s' => in_array($s('d_s'), ['listed', 'dismissed', 'all'], true) ? $s('d_s') : 'open',
    ];
}
