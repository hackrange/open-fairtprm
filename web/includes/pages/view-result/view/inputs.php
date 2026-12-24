<?php
// view-result.php: What was entered, section by section. A field without an answer is left out, and so is a section
// without one. Included in place; runs in the page's scope.
require_once __DIR__ . '/../../../FairCalculator.php';
$grade = (string)($analysis['security_score'] ?? '');
$gradeRisk = ['D' => FairCalculator::VULN_GRADE_D, 'F' => FairCalculator::VULN_GRADE_F][$grade] ?? null;
$moneyFields = ['daily_impact', 'business_impact', 'vendor_cyber_insurance_coverage', 'cost_of_breach', 'cost_of_outage', 'sec_fines', 'compliance_fines', 'insurance_premiums'];
// The form numbers these labels; the numbers mean nothing here
$plainLabel = fn(string $key): string => preg_replace('/^\d+\.\s*/', '', t($key)) ?? t($key);
$countFields = ['pii_record_count', 'spii_record_count', 'sox_record_count'];
$inputSections = [
    [t('view-result.vendor_information'), ['vendor_name' => t('view-result.vendor_name'), 'vendor_domain' => t('view-result.vendor_domain')]],
    [t('view-result.cyber_security'), [
        'msa' => 'MSA (Master Services Agreement)',
        'scope_of_work' => 'Scope of Work',
        'medium_of_data' => 'Medium of Data',
        'certifications' => 'Certifications',
        'compliance' => 'Compliance',
        'security_governance' => 'Security Governance',
        'incident_response_plan' => 'Incident Response Plan',
        'continuous_monitoring' => 'Continuous Monitoring',
        'supply_chain_risk_mgmt' => 'Supply Chain Risk Management',
        'security_awareness_training' => 'Security Awareness Training',
        'vulnerability_management' => 'Vulnerability Management',
        'patch_management' => 'Patch Management',
        'access_controls' => 'Access Controls',
        'data_encryption' => 'Data Encryption',
        'network_security' => 'Network Security',
        'daily_impact' => 'Daily Impact',
    ]],
    [t('view-result.vendor_risk'), [
        'security_score' => t('view-result.security_score'),
        'vulnerability_data' => 'Vulnerability Data',
        'configuration_data' => 'Configuration Data',
        'compliance_data' => 'Compliance Data',
        'risk_assessment' => 'Risk Assessment',
        'threat_intelligence' => 'Threat Intelligence',
        'iso_27001_certified' => t('view-result.iso_27001_certification'),
    ]],
    [t('view-result.srs_input'), [
        'vendor_risk_assessment' => 'Vendor Risk Assessment',
        'security_questionnaire' => 'Security Questionnaire',
        'compliance_questionnaire' => 'Compliance Questionnaire',
        'data_classification' => 'Data Classification',
        'data_sharing' => 'Data Sharing',
        'pii_record_count' => $plainLabel('fair-analysis.lbl_pii_records'),
        'spii_record_count' => $plainLabel('fair-analysis.lbl_spii_records'),
        'sox_record_count' => $plainLabel('fair-analysis.lbl_sox_records'),
        'business_impact' => 'Business Impact',
        'vendor_cyber_insurance_coverage' => $plainLabel('fair-analysis.lbl_cyber_insurance'),
        'vendor_performance' => 'Vendor Performance',
    ]],
    [t('view-result.third_party_vendors'), [
        'third_party_vendor_list' => 'Third-Party Vendor List',
        'third_party_risk_assessment' => 'Third-Party Vendor Risk Assessment',
        'third_party_security_questionnaire' => 'Third-Party Vendor Security Questionnaire',
        'third_party_compliance_questionnaire' => 'Third-Party Vendor Compliance Questionnaire',
    ]],
    [t('view-result.cost_financial_info'), [
        'cost_of_breach' => 'Cost of Breach',
        'cost_of_outage' => 'Cost of Outage',
        'sec_fines' => 'SEC Fines',
        'compliance_fines' => 'Compliance Fines',
        'insurance_premiums' => 'Insurance Premiums',
    ]],
];
foreach ($inputSections as [$sectionTitle, $sectionFields]):
    $sectionFields = array_filter($sectionFields, fn($f) => $f === 'iso_27001_certified' || trim((string)($analysis[$f] ?? '')) !== '', ARRAY_FILTER_USE_KEY);
    if (!$sectionFields) continue;
?>
                <section class="result-card">
                    <h2><?php echo e($sectionTitle); ?></h2>
                    <?php foreach ($sectionFields as $field => $label): ?>
                    <div class="field-row">
                        <div class="field-label"><?php echo e($label); ?></div>
                        <div class="field-value"><?php
                            $value = (string)($analysis[$field] ?? '');
                            if ($field === 'security_score') {
                                echo e(t('view-result.grade', $value));
                                if ($gradeRisk) echo ' <span class="field-note">' . e(t('view-result.grade_risk', number_format($gradeRisk, 1))) . '</span>';
                            } elseif ($field === 'iso_27001_certified') {
                                echo $value ? e(t('download-pdf.certified')) . ' <span class="field-note">' . e(t('view-result.certified_note')) . '</span>' : e(t('download-pdf.not_certified'));
                            } elseif (in_array($field, $moneyFields, true) && is_numeric($value)) {
                                echo e('$' . number_format((float)$value, 2));
                            } elseif (in_array($field, $countFields, true)) {
                                echo e(number_format((int)$value));
                            } else {
                                echo e($value);
                            }
                        ?></div>
                    </div>
                    <?php endforeach; ?>
                </section>
<?php endforeach; ?>
