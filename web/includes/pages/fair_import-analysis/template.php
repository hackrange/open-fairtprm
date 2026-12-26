<?php
// fair_import-analysis.php: Download of the CSV import template. Included in place; runs in the page's scope.
if (isset($_GET['download_template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=fair_analysis_import_template.csv');

    $output = fopen('php://output', 'w');

    // All the column headers -- there's a ton of them because FAIR analysis
    // is thorough like that. Each one maps to a field in the tprm_results table.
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
        'insurance_premiums', 'grade_reason'
    ];

    fputcsv($output, $headers, ',', '"', '');

    // A sample data row so users know what "good" data looks like.
    // This is basically a fictional vendor that has their act together.
    $sampleData = [
        'Acme Cloud Services', 'acmecloud.com', 'Yes - Signed 2025-01-15',
        'Cloud storage and backup services for customer data',
        'Encrypted API, SFTP', 'ISO 27001, SOC 2 Type II',
        'GDPR, HIPAA, PCI-DSS compliant', 'CISO-led security committee, quarterly reviews',
        'Documented 24/7 incident response team', 'SIEM monitoring, quarterly audits',
        'Vendor risk assessments, SLA monitoring', 'Monthly security awareness training',
        'Quarterly vulnerability scans', 'Automated monthly patching',
        'MFA enforced, role-based access control', 'AES-256 encryption at rest and in transit',
        'Firewall, IDS/IPS, network segmentation', '50000',
        'B', 'Low severity vulnerabilities identified', 'Strong security configuration',
        'GDPR, HIPAA compliant', 'Medium risk - adequate controls',
        'Medium threat level', '1', 'B', '100000', '50000', '10000',
        'Completed - Medium risk rating', 'Completed - Satisfactory controls',
        'Completed - Compliant', 'Confidential', 'Yes', '100000',
        'Good - 99.9% uptime', 'AWS, Google Cloud', 'Subcontractors assessed',
        'Security questionnaires completed', 'Compliance verified',
        '5000000', '250000', '100000', '50000', '75000', '25000', ''
    ];

    fputcsv($output, $sampleData, ',', '"', '');
    fclose($output);
    exit; // Template delivered. Our work here is done.
}
