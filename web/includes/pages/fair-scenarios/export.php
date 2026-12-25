<?php
// fair-scenarios.php: The CSV file for the import: the newest version of every scenario, or an empty one with the column names.
// Included in place; runs in the page's scope.
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=fair_scenarios_' . date('Y-m-d') . '.csv');
    $out = fopen('php://output', 'w');
    csvPutRow($out, FairScenarioCsv::COLUMNS);
    if ($_GET['csv'] === 'all') {
        foreach ($db->fetchAll('SELECT MAX(id) id FROM fair_scenarios GROUP BY chain ORDER BY MIN(id)') as $r) {
            $s = $runs->scenario((int)$r['id']);
            foreach (FairScenarioCsv::rows($s['vendor_name'], $s['fields']) as $row) csvPutRow($out, $row);
        }
    }
    fclose($out);
    exit;
}
