<?php
// vendor-domains.php: CSV export of the vendor domains. Included in place; runs in the page's scope.
// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="vendor-domains-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    csvPutRow($out, ['Vendor Name', 'Parent Domain', 'Subdomain', 'Score', 'Grade', 'Status', 'Last Scanned']);
    foreach ($allRisks as $r) {
        csvPutRow($out, [
            $r['vendor_name'] ?? '',
            $r['parent_domain'] ?? $r['vendor_domain'],
            $r['subdomain'],
            $r['score'] ?? '',
            $r['score_grade'] ?? '',
            $r['is_active'] ? 'Active' : 'Inactive',
            $r['last_scanned'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}
