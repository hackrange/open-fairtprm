<?php
// fair-analysis.php: Edit mode: load the saved analysis and its calculation. Included in place; runs in the page's
// scope.
if ($editMode = ($analysisId > 0)) {
    $analysis = $db->fetchOne(
        'SELECT * FROM tprm_results WHERE id = :id AND user_id = :user_id',
        [':id' => $analysisId, ':user_id' => $user['id']]
    );

    if (!$analysis) {
        redirect('fair_results.php');
    }

    foreach ($analysis as $key => $value) {
        if (in_array($key, ['id', 'user_id', 'vendor_name', 'vendor_domain', 'security_score', 'securityscorecard_rating', 'iso_27001_certified', 'pii_record_count', 'spii_record_count', 'sox_record_count', 'risk_output', 'status', 'completed_at', 'created_at', 'updated_at', 'executive_summary'])) {
            continue;
        }
        if (!empty($value)) {
            $analysis[$key] = $encryption->decrypt($value);
        }
    }

    // In edit mode, check for completed vendor assessments and populate empty fields
    if (!empty($analysis['vendor_name']) || !empty($analysis['vendor_domain'])) {
        // Find the vendor onboarding request
        $vendorOnboarding = null;
        if (!empty($analysis['vendor_domain'])) {
            $vendorOnboarding = $db->fetchOne(
                'SELECT * FROM vendor_onboarding_requests WHERE vendor_domain = :domain ORDER BY created_at DESC LIMIT 1',
                [':domain' => $analysis['vendor_domain']]
            );
        }
        if (!$vendorOnboarding && !empty($analysis['vendor_name'])) {
            $vendorOnboarding = $db->fetchOne(
                'SELECT * FROM vendor_onboarding_requests WHERE vendor_name = :name ORDER BY created_at DESC LIMIT 1',
                [':name' => $analysis['vendor_name']]
            );
        }

        if ($vendorOnboarding) {
            // Populate empty fields from onboarding data
            if (empty($analysis['pii_record_count']) && !empty($vendorOnboarding['pii_record_count'])) {
                $analysis['pii_record_count'] = $vendorOnboarding['pii_record_count'];
            }
            if (empty($analysis['spii_record_count']) && !empty($vendorOnboarding['spii_record_count'])) {
                $analysis['spii_record_count'] = $vendorOnboarding['spii_record_count'];
            }
            if (empty($analysis['sox_record_count']) && !empty($vendorOnboarding['sox_record_count'])) {
                $analysis['sox_record_count'] = $vendorOnboarding['sox_record_count'];
            }
            if (empty($analysis['scope_of_work']) && !empty($vendorOnboarding['product_service_description'])) {
                $analysis['scope_of_work'] = $vendorOnboarding['product_service_description'];
            }
            if (empty($analysis['business_impact']) && !empty($vendorOnboarding['business_impact'])) {
                $analysis['business_impact'] = $vendorOnboarding['business_impact'];
            }

            // Get combined score and set security_score if empty
            if (empty($analysis['security_score'])) {
                $combined = $srsService->getCombinedScore($vendorOnboarding);
                if ($combined['grade']) {
                    $analysis['security_score'] = $combined['grade'];
                }
            }

            // The COI's cyber limit replaces an empty or placeholder value.
            $coiCyber = in_array((float)($analysis['vendor_cyber_insurance_coverage'] ?? 0), [0.0, 500000.0], true) ? (new VendorCoiService($db))->cyberLimit((int)$vendorOnboarding['id']) : null;
            if ($coiCyber !== null) $analysis['vendor_cyber_insurance_coverage'] = $coiCyber;
            // Check for completed vendor assessments
            $completedAssessment = $db->fetchOne(
                "SELECT va.*, t.slug as template_slug, t.name as template_name
                 FROM vendor_assessments va
                 JOIN assessment_templates t ON va.template_id = t.id
                 WHERE va.vendor_request_id = :vendor_id
                   AND va.status = 'completed' AND t.slug <> 'coi-certificate-of-insurance'
                 ORDER BY va.completed_at DESC
                 LIMIT 1",
                [':vendor_id' => $vendorOnboarding['id']]
            );

            if ($completedAssessment) {
                // Handle ISO 27001 certificate
                if ($completedAssessment['template_slug'] === 'iso-27001-2022' && $completedAssessment['certificate_uploaded']) {
                    $certExpiry = $completedAssessment['certificate_expiry']
                        ? ' (Expires: ' . date('M j, Y', strtotime($completedAssessment['certificate_expiry'])) . ')'
                        : '';
                    $isoValue = 'Valid ISO 27001:2022 Certificate' . $certExpiry;

                    if (empty($analysis['iso_27001_certified'])) {
                        $analysis['iso_27001_certified'] = 1;
                    }

                    // Only populate empty fields
                    $isoFields = ['certifications', 'compliance', 'security_governance', 'incident_response_plan',
                                  'continuous_monitoring', 'supply_chain_risk_mgmt', 'security_awareness_training',
                                  'vulnerability_management', 'patch_management', 'access_controls',
                                  'data_encryption', 'network_security'];
                    foreach ($isoFields as $field) {
                        if (empty($analysis[$field])) {
                            $analysis[$field] = $isoValue;
                        }
                    }
                } elseif (!$completedAssessment['certificate_uploaded']) {
                    // Assessment completed via questionnaire - fetch and map responses
                    $assessmentResponses = $db->fetchAll(
                        "SELECT q.question_text, r.response_value, s.name as section_name
                         FROM vendor_assessment_responses r
                         JOIN assessment_questions q ON r.question_id = q.id
                         JOIN assessment_sections s ON q.section_id = s.id
                         WHERE r.assessment_id = :assessment_id
                         ORDER BY s.sort_order, q.sort_order",
                        [':assessment_id' => $completedAssessment['id']]
                    );

                    if ($assessmentResponses) {
                        // Map assessment responses to FAIR fields (only if field is empty)
                        foreach ($assessmentResponses as $resp) {
                            if (empty($resp['response_value'])) continue;

                            $questionText = strtolower($resp['question_text']);
                            $responseValue = $resp['response_value'];

                            // === ISO 27001 Mappings ===
                            if ($completedAssessment['template_slug'] === 'iso-27001-2022') {
                                // Information Security Policy -> Security Governance
                                if (strpos($questionText, 'documented information security policy') !== false && empty($analysis['security_governance'])) {
                                    $analysis['security_governance'] = "Information Security Policy: {$responseValue}";
                                }

                                // Security awareness training program
                                if (strpos($questionText, 'security awareness training program') !== false && empty($analysis['security_awareness_training'])) {
                                    $analysis['security_awareness_training'] = $responseValue;
                                }

                                // Data encrypted at rest
                                if (strpos($questionText, 'data encrypted at rest') !== false && empty($analysis['data_encryption'])) {
                                    $analysis['data_encryption'] = "At Rest: {$responseValue}";
                                }
                                // Data encrypted in transit - append to existing
                                if (strpos($questionText, 'data encrypted in transit') !== false) {
                                    $existing = $analysis['data_encryption'] ?? '';
                                    if (empty($existing)) {
                                        $analysis['data_encryption'] = "In Transit: {$responseValue}";
                                    } elseif (strpos($existing, 'In Transit') === false) {
                                        $analysis['data_encryption'] = $existing . "; In Transit: {$responseValue}";
                                    }
                                }
                                // Encryption standards
                                if (strpos($questionText, 'encryption standards') !== false) {
                                    $existing = $analysis['data_encryption'] ?? '';
                                    if (!empty($responseValue)) {
                                        if (empty($existing)) {
                                            $analysis['data_encryption'] = "Standards: {$responseValue}";
                                        } else {
                                            $analysis['data_encryption'] = $existing . "; Standards: {$responseValue}";
                                        }
                                    }
                                }

                                // Least privilege access
                                if (strpos($questionText, 'principle of least privilege') !== false && empty($analysis['access_controls'])) {
                                    $analysis['access_controls'] = "Least Privilege: {$responseValue}";
                                }
                                // MFA
                                if (strpos($questionText, 'multi-factor authentication') !== false) {
                                    $existing = $analysis['access_controls'] ?? '';
                                    if (empty($existing)) {
                                        $analysis['access_controls'] = "MFA: {$responseValue}";
                                    } elseif (strpos($existing, 'MFA') === false) {
                                        $analysis['access_controls'] = $existing . "; MFA: {$responseValue}";
                                    }
                                }
                                // Password policy
                                if (strpos($questionText, 'password policy') !== false) {
                                    $existing = $analysis['access_controls'] ?? '';
                                    if (!empty($responseValue)) {
                                        if (empty($existing)) {
                                            $analysis['access_controls'] = "Password Policy: {$responseValue}";
                                        } else {
                                            $analysis['access_controls'] = $existing . "; Password Policy: {$responseValue}";
                                        }
                                    }
                                }

                                // Incident response plan
                                if (strpos($questionText, 'incident response plan') !== false && empty($analysis['incident_response_plan'])) {
                                    $analysis['incident_response_plan'] = "Incident Response Plan: {$responseValue}";
                                }
                                // Breach notification
                                if (strpos($questionText, 'notify affected parties') !== false) {
                                    $existing = $analysis['incident_response_plan'] ?? '';
                                    if (empty($existing)) {
                                        $analysis['incident_response_plan'] = "Breach Notification: {$responseValue}";
                                    } elseif (strpos($existing, 'Notification') === false) {
                                        $analysis['incident_response_plan'] = $existing . "; Breach Notification: {$responseValue}";
                                    }
                                }

                                // Vulnerability assessments
                                if (strpos($questionText, 'vulnerability assessment') !== false && empty($analysis['vulnerability_management'])) {
                                    $analysis['vulnerability_management'] = "Vulnerability Assessments: {$responseValue}";
                                }
                                // Penetration testing
                                if (strpos($questionText, 'penetration testing') !== false) {
                                    $existing = $analysis['vulnerability_management'] ?? '';
                                    if (empty($existing)) {
                                        $analysis['vulnerability_management'] = "Penetration Testing: {$responseValue}";
                                    } elseif (strpos($existing, 'Penetration') === false) {
                                        $analysis['vulnerability_management'] = $existing . "; Penetration Testing: {$responseValue}";
                                    }
                                }

                                // BCP/DRP -> Continuous Monitoring
                                if (strpos($questionText, 'business continuity plan') !== false && empty($analysis['continuous_monitoring'])) {
                                    $analysis['continuous_monitoring'] = "Business Continuity Plan: {$responseValue}";
                                }
                                if (strpos($questionText, 'disaster recovery plan') !== false) {
                                    $existing = $analysis['continuous_monitoring'] ?? '';
                                    if (empty($existing)) {
                                        $analysis['continuous_monitoring'] = "Disaster Recovery Plan: {$responseValue}";
                                    } elseif (strpos($existing, 'Disaster Recovery') === false) {
                                        $analysis['continuous_monitoring'] = $existing . "; Disaster Recovery Plan: {$responseValue}";
                                    }
                                }

                                // Compliance frameworks
                                if (strpos($questionText, 'compliance frameworks') !== false && empty($analysis['compliance'])) {
                                    $analysis['compliance'] = "Frameworks: {$responseValue}";
                                }

                                // Third-party data center certifications
                                if (strpos($questionText, 'certifications do they hold') !== false && empty($analysis['certifications'])) {
                                    $analysis['certifications'] = "Data Center Certifications: {$responseValue}";
                                }

                                // Change management -> Supply Chain Risk
                                if (strpos($questionText, 'change management') !== false && empty($analysis['supply_chain_risk_mgmt'])) {
                                    $analysis['supply_chain_risk_mgmt'] = "Change Management: {$responseValue}";
                                }
                            }

                            // === Tier 2 Mappings ===
                            if ($completedAssessment['template_slug'] === 'tier-2-vendor') {
                                // Security awareness training
                                if (strpos($questionText, 'security awareness training') !== false && empty($analysis['security_awareness_training'])) {
                                    $analysis['security_awareness_training'] = $responseValue === 'Yes'
                                        ? 'Yes - Employees are required to complete security awareness training.'
                                        : 'No - Security awareness training not required.';
                                }

                                // Firewall -> Network Security
                                if (strpos($questionText, 'use a firewall') !== false && empty($analysis['network_security'])) {
                                    $analysis['network_security'] = $responseValue === 'Yes' ? 'Firewalls are used.' : 'No firewall in use.';
                                }

                                // Security patches -> Patch Management
                                if (strpos($questionText, 'applying security patches') !== false && empty($analysis['patch_management'])) {
                                    if ($responseValue === 'Yes, automated') {
                                        $analysis['patch_management'] = 'Yes, automated - Vendor has automated patch management process.';
                                    } elseif ($responseValue === 'Yes, manual') {
                                        $analysis['patch_management'] = 'Yes, manual - Vendor has manual patch management process.';
                                    } else {
                                        $analysis['patch_management'] = 'No - No formal patch management process.';
                                    }
                                }

                                // Information security policy -> Security Governance
                                if (strpos($questionText, 'information security policy') !== false && empty($analysis['security_governance'])) {
                                    if ($responseValue === 'Yes') {
                                        $analysis['security_governance'] = 'Yes - Vendor has a documented information security policy.';
                                    } elseif ($responseValue === 'In Development') {
                                        $analysis['security_governance'] = 'In Development - Information security policy is being developed.';
                                    } else {
                                        $analysis['security_governance'] = 'No - No documented information security policy.';
                                    }
                                }

                                // Antivirus -> Vulnerability Management
                                if ((strpos($questionText, 'antivirus') !== false || strpos($questionText, 'anti-malware') !== false) && empty($analysis['vulnerability_management'])) {
                                    $analysis['vulnerability_management'] = $responseValue === 'Yes'
                                        ? 'Antivirus/anti-malware software is in use.'
                                        : 'No antivirus/anti-malware software.';
                                }

                                // Data encryption
                                if (strpos($questionText, 'encrypt data at rest and in transit') !== false && empty($analysis['data_encryption'])) {
                                    $analysis['data_encryption'] = $responseValue;
                                }

                                // Data storage location -> Medium of Data
                                if (strpos($questionText, 'where will the data be stored') !== false && empty($analysis['medium_of_data'])) {
                                    if (!empty($responseValue) && $responseValue !== 'Not Applicable') {
                                        $analysis['medium_of_data'] = $responseValue;
                                    }
                                }

                                // Cyber liability insurance: a placeholder limit unless the COI gave the real one.
                                if (strpos($questionText, 'cyber liability insurance') !== false && $responseValue === 'Yes' && empty($analysis['vendor_cyber_insurance_coverage'])) $analysis['vendor_cyber_insurance_coverage'] = 500000;

                                // Data retention policy
                                if (strpos($questionText, 'data retention and disposal') !== false) {
                                    $existing = $analysis['compliance'] ?? '';
                                    if (empty($existing)) {
                                        $analysis['compliance'] = "Data Retention Policy: {$responseValue}";
                                    }
                                }

                                // Brief description of services -> scope_of_work if empty
                                if (strpos($questionText, 'description of services') !== false && empty($analysis['scope_of_work'])) {
                                    $analysis['scope_of_work'] = $responseValue;
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}
