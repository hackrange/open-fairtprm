<?php
// fourth-party-risk.php: Subprocessors > Seen in DNS: the findings by service. Included in place; runs in the page's scope.
$fpFilter = fpDnsFilter($_GET);
$fpServices = $fpPage = [];
$fpPgInfo = null;
$fpStatus = ['enabled' => false, 'checked' => 0, 'last' => null];
if ($searchMode === 'subprocessors' && $spView === 'dns') {
    $fpSvc = new FourthPartyService($db);
    $fpStatus = $fpSvc->status();
    $fpNeedle = mb_strtolower($fpFilter['d_q']);
    foreach ($fpSvc->findings() as $f) {
        if ($fpFilter['d_s'] !== 'all' && $f['state'] !== $fpFilter['d_s']) continue;
        if ($fpFilter['d_t'] === '1' && $f['tier'] !== '1') continue;
        if ($fpFilter['d_c'] === 'high' && $f['confidence'] !== 'high') continue;
        if ($fpFilter['d_c'] === 'usual' && $f['confidence'] === 'low') continue;
        if ($fpNeedle !== '' && !str_contains(mb_strtolower($f['service'] . "\n" . $f['service_domain'] . "\n" . $f['category'] . "\n" . $f['company'] . "\n" . $f['vendor_name'] . "\n" . $f['vendor_domain']), $fpNeedle)) continue;
        $fpServices[$f['key']] ??= ['key' => $f['key'], 'service' => $f['service'], 'domain' => $f['service_domain'], 'category' => $f['category'], 'company' => $f['company'], 'high' => 0, 'rows' => []];
        $fpServices[$f['key']]['rows'][] = $f;
        if ($f['confidence'] === 'high') $fpServices[$f['key']]['high']++;
    }
    usort($fpServices, fn($a, $b) => count($b['rows']) <=> count($a['rows']) ?: strcasecmp($a['service'], $b['service']));
    $fpParams = Pagination::getParams(['prefix' => 'd_', 'per_page' => 25, 'sort_column' => '', 'sort_dir' => 'DESC']);
    $fpPgInfo = Pagination::paginate(count($fpServices), $fpParams['per_page'], $fpParams['page']);
    $fpPage = array_slice($fpServices, $fpPgInfo['offset'], $fpParams['per_page']);

    if ($isExport) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="fourth-parties-dns-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        csvPutRow($out, ['Service', 'Service Domain', 'Category', 'Vendor', 'Vendor Domain', 'Confidence', 'Status', 'Recorded As', 'DNS Records', 'First Seen (UTC)', 'Last Seen (UTC)']);
        foreach ($fpServices as $s) {
            foreach ($s['rows'] as $f) {
                csvPutRow($out, [$f['service'], $f['service_domain'], $f['category'], $f['vendor_name'], $f['vendor_domain'], $f['confidence'], $f['state'], $f['company'],
                    implode('; ', array_map(fn($x) => strtoupper($x['kind']) . ' ' . $x['host'] . ' -> ' . $x['value'], $f['evidence'])), $f['first_seen_at'], $f['last_seen_at']]);
            }
        }
        fclose($out);
        exit;
    }
}
