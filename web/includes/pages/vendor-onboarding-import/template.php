<?php
// vendor-onboarding-import.php: The CSV template download (?download_template=1). Included in place; runs in the page's
// scope.
// ============================================================================
// CSV TEMPLATE DOWNLOAD HANDLER
// When someone hits ?download_template=1, spit out a CSV with headers and
// one sample row so they know exactly what format we expect.
// ============================================================================
if (isset($_GET['download_template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=vendor_onboarding_import_template.csv');

    $output = fopen('php://output', 'w');

    // All the columns we accept -- matches the export format minus read-only fields
    $headers = [
        'vendor_name',
        'vendor_domain',
        'vendor_id',
        'vendor_type',
        'relationship_manager',
        'expected_procurement_date',
        'product_service_description',
        'target_user_count',
        'primary_contact_email',
        'primary_contact_details',
        'primary_contact_title',
        'primary_contact_phone',
        'billing_contact_name',
        'billing_contact_email',
        'billing_contact_phone',
        'nda_in_place',
        'vendor_competitors',
        'pii_phi_exchange',
        'pii_phi_justification',
        'confidential_info_shared',
        'confidential_info_justification',
        'cross_border_transfer',
        'cross_border_justification',
        'offsite_data_hosting',
        'offsite_data_justification',
        'remote_network_access',
        'remote_access_justification',
        'source_code_access',
        'source_code_justification',
        'critical_business_function',
        'critical_function_justification',
        'unauthorized_disclosure_impact',
        'unauthorized_disclosure_justification',
        'unauthorized_modification_impact',
        'disruption_impact',
        'saml_sso_support',
        'is_saas',
        'pii_record_count',
        'spii_record_count',
        'sox_record_count',
        'business_impact',
        'vsu_onboarded',
        'vendor_tier',
        'vendor_tier_justification',
        'additional_information',
        'status',
        'stakeholder_username',
        'alternate_stakeholder_usernames'
    ];

    // Append a custom:<field_name> column for each custom field defined on any
    // onboarding template, so importers know exactly which custom fields exist.
    require_once __DIR__ . '/../../classes/VendorAssessmentService.php';
    $tplCustomFields = (new VendorAssessmentService())->getOnboardingCustomFieldNames();
    foreach ($tplCustomFields as $fn) {
        $headers[] = 'custom:' . $fn;
    }

    fputcsv($output, $headers, ',', '"', '');

    // A realistic-looking sample row so people don't have to guess the format
    $sampleData = [
        'Acme Cloud Services',           // vendor_name
        'acmecloud.com',                  // vendor_domain
        '1234',                           // vendor_id
        'TECHNOLOGY',                     // vendor_type
        'John Smith',                     // relationship_manager
        '2025-06-01',                     // expected_procurement_date
        'Cloud storage and backup services for enterprise data', // product_service_description
        '100-500',                        // target_user_count
        'vendor@acmecloud.com',           // primary_contact_email
        'Jane Doe',                           // primary_contact_details
        'VP Sales',                           // primary_contact_title
        '555-123-4567',                       // primary_contact_phone
        'Sam Lee',                            // billing_contact_name
        'billing@acmecloud.com',              // billing_contact_email
        '555-123-4568',                       // billing_contact_phone
        'yes',                                // nda_in_place
        'CloudCorp, DataSafe Inc',        // vendor_competitors
        'yes',                            // pii_phi_exchange
        'Customer data for backup',       // pii_phi_justification
        'yes',                            // confidential_info_shared
        'Internal documents backed up',   // confidential_info_justification
        'no',                             // cross_border_transfer
        '',                               // cross_border_justification
        'yes',                            // offsite_data_hosting
        'AWS US-East region',             // offsite_data_justification
        'no',                             // remote_network_access
        '',                               // remote_access_justification
        'no',                             // source_code_access
        '',                               // source_code_justification
        'yes',                            // critical_business_function
        'Business continuity depends on backups', // critical_function_justification
        'high',                           // unauthorized_disclosure_impact
        'Contains customer PII',          // unauthorized_disclosure_justification
        'moderate',                       // unauthorized_modification_impact
        'high',                           // disruption_impact
        'yes',                            // saml_sso_support
        'yes',                            // is_saas
        '50000',                          // pii_record_count
        '5000',                           // spii_record_count
        '1000',                           // sox_record_count
        '100000',                         // business_impact
        'yes',                            // vsu_onboarded
        '1',                              // vendor_tier
        'Critical vendor - handles customer PII', // vendor_tier_justification
        'Priority vendor for Q2 rollout', // additional_information
        'draft',                          // status
        'jsmith',                         // stakeholder_username
        'mjones;akhan'                    // alternate_stakeholder_usernames
    ];

    // One (blank) sample cell per custom field column, keeping the row aligned
    // with the header. Custom values are only written to vendors that already have
    // a matching onboarding assessment question.
    foreach ($tplCustomFields as $fn) {
        $sampleData[] = '';
    }

    fputcsv($output, $sampleData, ',', '"', '');
    fclose($output);
    exit;
}

