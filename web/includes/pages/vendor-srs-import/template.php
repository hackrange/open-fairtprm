<?php
// vendor-srs-import.php: Download of the CSV import template. Included in place; runs in the page's scope.
if (isset($_GET['download_template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=vendor_srs_import_template.csv');

    $output = fopen('php://output', 'w');

    // CSV Headers
    $headers = [
        'id',
        'vendor_name',
        'vendor_domain',
        'vendor_tier'
    ];

    fputcsv($output, $headers, ',', '"', '');

    // Sample data rows
    $sampleData = [
        ['1', 'Acme Cloud Services', 'acmecloud.com', '1'],
        ['', 'Example Corp', 'example.com', '2'],
        ['', 'Test Vendor Inc', 'testvendor.io', '3']
    ];

    foreach ($sampleData as $row) {
        fputcsv($output, $row, ',', '"', '');
    }

    fclose($output);
    exit;
}
