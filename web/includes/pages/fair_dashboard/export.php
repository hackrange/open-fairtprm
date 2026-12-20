<?php
// fair_dashboard.php: CSV export of the user's FAIR analyses with encrypted fields decrypted. Included in place; runs
// in the page's scope.
// ============================================================================
// CSV EXPORT -- The "give me everything in a spreadsheet" feature.
// Downloads all FAIR analysis records for the current user, decrypts every
// encrypted field, and spits out a CSV. This is the full export, not the
// filtered/sorted version from the reports page.
// ============================================================================
if (isset($_GET['export_csv'])) {
    $db = Database::getInstance();
    $encryption = new Encryption();

    // Fetch all records for current user
    $results = $db->fetchAll(
        'SELECT * FROM tprm_results WHERE user_id = :user_id ORDER BY created_at DESC',
        [':user_id' => $user['id']]
    );

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=fair_analysis_export_' . date('Y-m-d') . '.csv');

    $output = fopen('php://output', 'w');

    // CSV Headers (same as import template)
    $headers = [
        'vendor_name', 'vendor_domain', 'msa', 'scope_of_work', 'medium_of_data',
        'certifications', 'compliance', 'security_governance', 'incident_response_plan',
        'continuous_monitoring', 'supply_chain_risk_mgmt', 'security_awareness_training',
        'vulnerability_management', 'patch_management', 'access_controls', 'data_encryption',
        'network_security', 'daily_impact', 'security_score', 'vulnerability_data',
        'configuration_data', 'compliance_data', 'risk_assessment', 'threat_intelligence',
        'iso_27001_certified', 'securityscorecard_rating', 'pii_record_count',
        'spii_record_count', 'sox_record_count', 'vendor_risk_assessment',
        'security_questionnaire', 'compliance_questionnaire', 'data_classification',
        'data_sharing', 'business_impact', 'vendor_performance', 'third_party_vendor_list',
        'third_party_risk_assessment', 'third_party_security_questionnaire',
        'third_party_compliance_questionnaire', 'vendor_cyber_insurance_coverage',
        'cost_of_breach', 'cost_of_outage', 'sec_fines', 'compliance_fines',
        'insurance_premiums'
    ];

    csvPutRow($output, $headers);

    // Export each record
    foreach ($results as $result) {
        $row = [];

        // Fields that need decryption
        $encryptedFields = [
            'msa', 'scope_of_work', 'medium_of_data', 'certifications',
            'compliance', 'security_governance', 'incident_response_plan', 'continuous_monitoring',
            'supply_chain_risk_mgmt', 'security_awareness_training', 'vulnerability_management',
            'patch_management', 'access_controls', 'data_encryption', 'network_security',
            'daily_impact', 'vulnerability_data', 'configuration_data', 'compliance_data',
            'risk_assessment', 'threat_intelligence', 'vendor_risk_assessment',
            'security_questionnaire', 'compliance_questionnaire', 'data_classification',
            'data_sharing', 'business_impact', 'vendor_performance', 'third_party_vendor_list',
            'third_party_risk_assessment', 'third_party_security_questionnaire',
            'third_party_compliance_questionnaire', 'vendor_cyber_insurance_coverage',
            'cost_of_breach', 'cost_of_outage', 'sec_fines', 'compliance_fines',
            'insurance_premiums'
        ];

        foreach ($headers as $header) {
            if (in_array($header, $encryptedFields)) {
                // Decrypt encrypted fields
                $value = $result[$header] ?? '';
                if (!empty($value)) {
                    $decrypted = $encryption->decrypt($value);
                    $row[] = $decrypted !== false ? $decrypted : '';
                } else {
                    $row[] = '';
                }
            } else {
                // Plain text fields
                $row[] = $result[$header] ?? '';
            }
        }

        csvPutRow($output, $row);
    }

    fclose($output);
    exit;
}
