<?php
// shadow-saas.php: CSV export of the filtered rows. Included in place; runs in the page's scope.
if (isset($_GET['export']) && $_GET['export'] === 'csv' && $tableExists) {
    $orderMap = [
        'vendor_name' => 's.vendor_name',
        'vendor_domain' => 's.vendor_domain',
        'description' => 's.description',
        'risk_score' => 's.risk_score',
        'risk_type' => 's.risk_type',
        'relationship_manager' => 's.relationship_manager',
        'number_of_users' => 's.number_of_users',
        'application_category' => 's.application_category',
        'breaches_in_three_years' => 's.breaches_in_three_years',
        'downloadbytes' => 's.downloadbytes',
        'uploadbytes' => 's.uploadbytes',
        'filesharing' => 's.filesharing',
        'mfasupport' => 's.mfasupport',
        'current_srs_score' => 's.current_srs_score',
        'current_shodan_score' => 's.current_shodan_score',
        'status' => 's.status',
        'created_at' => 's.created_at',
    ];
    $sqlExportOrderCol = $orderMap[$sortColumn] ?? 's.created_at';
    if (in_array($sortColumn, ['avg_score', 'security_scorecard_rating'], true)) $sqlExportOrderCol = "({$sqlExportOrderCol}) IS NULL, ({$sqlExportOrderCol})";
    try {
        $exportRows = $db->fetchAll("
            SELECT s.*
            FROM shadow_saas s
            {$whereClause}
            ORDER BY {$sqlExportOrderCol} {$sortOrder}
        ", $params);
    } catch (Exception $e) {
        $exportRows = [];
    }

    $csvHeaders = [
        'vendor_name', 'vendor_domain', 'description', 'risk_score', 'risk_type',
        'relationship_manager', 'number_of_users', 'application_category',
        'breaches_in_three_years', 'downloadbytes', 'uploadbytes',
        'filesharing', 'mfasupport', 'status', 'created_at',
    ];
    if ($shodanColumnsExist) {
        $csvHeaders[] = 'current_srs_score';
        $csvHeaders[] = 'current_shodan_score';
    }
    if ($gripEnabled) {
        $csvHeaders[] = 'grip_sanction_tag';
    }

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="shadow-saas-export-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $csvHeaders);
    foreach ($exportRows as $row) {
        $csvRow = [];
        foreach ($csvHeaders as $col) {
            $csvRow[] = $row[$col] ?? '';
        }
        fputcsv($out, array_map('csvSafeCell', $csvRow)); // SECURITY: neutralize CSV formula injection
    }
    fclose($out);
    exit;
}
