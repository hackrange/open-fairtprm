<?php
// admin-users-import.php: Download of the CSV import template. Included in place; runs in the page's scope.
// ============================================================================
// HANDLE CSV TEMPLATE DOWNLOAD
// When someone clicks "Download Template", we generate a CSV with headers
// and sample data so they know what format we expect. It's like giving them
// the answer key but for spreadsheets.
// ============================================================================
if (isset($_GET['download_template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=user_import_template.csv');

    $output = fopen('php://output', 'w');

    // CSV column headers
    $headers = [
        'username',
        'full_name',
        'email',
        'password',
        'groups',
        'status'
    ];

    fputcsv($output, $headers, ',', '"', '');

    // Throw in some sample rows so people get the idea
    $sampleData = [
        [
            'jsmith',                              // username
            'John Smith',                          // full_name
            'jsmith@example.com',                  // email
            'SecurePass123!',                      // password (or leave empty for random)
            'stakeholder,procurement',             // groups (comma-separated group names)
            'active'                               // status
        ],
        [
            'jane.doe',                            // username
            'Jane Doe',                            // full_name
            'jane.doe@example.com',                // email
            '',                                    // password (empty = random 16-char)
            'cyber_tprm',                          // groups
            'active'                               // status
        ]
    ];

    foreach ($sampleData as $row) {
        fputcsv($output, $row, ',', '"', '');
    }

    fclose($output);
    exit;
}
