<?php
// fair-analysis.php: New analysis from a vendor: prefill from onboarding, SRS, COI and assessments. Included in place;
// runs in the page's scope.
if ($onboardingId > 0 && !$analysisId) {
    $acl = ACL::getInstance();
    $canCreateFromOnboarding = $acl->hasGroup('administrator') || $acl->hasGroup('cyber_tprm');

    if ($canCreateFromOnboarding) {
        $onboardingSource = $db->fetchOne(
            'SELECT * FROM vendor_onboarding_requests WHERE id = :id',
            [':id' => $onboardingId]
        );

        if ($onboardingSource) {
            // Map onboarding fields to FAIR analysis fields
            $analysis = [
                'vendor_name' => $onboardingSource['vendor_name'] ?? '',
                'vendor_domain' => $onboardingSource['vendor_domain'] ?? '',
                'pii_record_count' => $onboardingSource['pii_record_count'] ?? 0,
                'spii_record_count' => $onboardingSource['spii_record_count'] ?? 0,
                'sox_record_count' => $onboardingSource['sox_record_count'] ?? 0,
                'business_impact' => $onboardingSource['business_impact'] ?? '',
                'scope_of_work' => $onboardingSource['product_service_description'] ?? '',
            ];

            // Pre-populate security score grade from combined score if available
            $combined = $srsService->getCombinedScore($onboardingSource);
            if ($combined['grade']) {
                $analysis['security_score'] = $combined['grade'];
            }

            // Build additional context from onboarding answers
            $additionalContext = [];
            if (!empty($onboardingSource['confidential_info_shared']) && $onboardingSource['confidential_info_shared'] === 'yes') {
                $additionalContext[] = "Confidential Info Shared: Yes" .
                    (!empty($onboardingSource['confidential_info_justification']) ? " - " . $onboardingSource['confidential_info_justification'] : '');
            }
            if (!empty($onboardingSource['cross_border_transfer']) && $onboardingSource['cross_border_transfer'] === 'yes') {
                $additionalContext[] = "Cross-Border Data Transfer: Yes" .
                    (!empty($onboardingSource['cross_border_justification']) ? " - " . $onboardingSource['cross_border_justification'] : '');
            }
            if (!empty($onboardingSource['offsite_data_hosting']) && $onboardingSource['offsite_data_hosting'] === 'yes') {
                $additionalContext[] = "Off-site Data Hosting: Yes" .
                    (!empty($onboardingSource['offsite_data_justification']) ? " - " . $onboardingSource['offsite_data_justification'] : '');
            }
            if (!empty($onboardingSource['remote_network_access']) && $onboardingSource['remote_network_access'] === 'yes') {
                $additionalContext[] = "Remote Network Access: Yes" .
                    (!empty($onboardingSource['remote_access_justification']) ? " - " . $onboardingSource['remote_access_justification'] : '');
            }
            if (!empty($onboardingSource['critical_business_function']) && $onboardingSource['critical_business_function'] === 'yes') {
                $additionalContext[] = "Critical Business Function: Yes" .
                    (!empty($onboardingSource['critical_function_justification']) ? " - " . $onboardingSource['critical_function_justification'] : '');
            }
            if (!empty($onboardingSource['is_saas']) && $onboardingSource['is_saas'] === 'yes') {
                $additionalContext[] = "SaaS Product: Yes";
            }

            // Add impact assessments
            if (!empty($onboardingSource['unauthorized_disclosure_impact'])) {
                $additionalContext[] = "Unauthorized Disclosure Impact: " . ucfirst($onboardingSource['unauthorized_disclosure_impact']);
            }
            if (!empty($onboardingSource['unauthorized_modification_impact'])) {
                $additionalContext[] = "Unauthorized Modification Impact: " . ucfirst($onboardingSource['unauthorized_modification_impact']);
            }
            if (!empty($onboardingSource['disruption_impact'])) {
                $additionalContext[] = "Disruption Impact: " . ucfirst($onboardingSource['disruption_impact']);
            }

            if (!empty($additionalContext)) {
                $analysis['vendor_risk_assessment'] = "From Vendor Onboarding Request #" . $onboardingId . ":\n\n" . implode("\n", $additionalContext);
            }

            if (!empty($onboardingSource['additional_information'])) {
                $analysis['vendor_risk_assessment'] = ($analysis['vendor_risk_assessment'] ?? '') .
                    "\n\nAdditional Information:\n" . $onboardingSource['additional_information'];
            }

            // A certificate of insurance on file gives the real cyber limit.
            if (($coiCyber = (new VendorCoiService($db))->cyberLimit($onboardingId)) !== null) $analysis['vendor_cyber_insurance_coverage'] = $coiCyber;
            // Check for completed vendor assessments with certificates
            $completedAssessment = $db->fetchOne(
                "SELECT va.*, t.slug as template_slug, t.name as template_name
                 FROM vendor_assessments va
                 JOIN assessment_templates t ON va.template_id = t.id
                 WHERE va.vendor_request_id = :vendor_id
                   AND va.status = 'completed' AND t.slug <> 'coi-certificate-of-insurance'
                 ORDER BY va.completed_at DESC
                 LIMIT 1",
                [':vendor_id' => $onboardingId]
            );

            if ($completedAssessment) {
                // Check if it's an ISO 27001 assessment with certificate uploaded
                if ($completedAssessment['template_slug'] === 'iso-27001-2022' && $completedAssessment['certificate_uploaded']) {
                    $certExpiry = $completedAssessment['certificate_expiry']
                        ? ' (Expires: ' . date('M j, Y', strtotime($completedAssessment['certificate_expiry'])) . ')'
                        : '';
                    $isoValue = 'Valid ISO 27001:2022 Certificate' . $certExpiry;

                    // Check the ISO 27001 Certified checkbox (#7 in Vendor Risk section)
                    $analysis['iso_27001_certified'] = 1;

                    // Populate questions 4-15 with ISO certification info
                    $analysis['certifications'] = $isoValue;
                    $analysis['compliance'] = $isoValue;
                    $analysis['security_governance'] = $isoValue;
                    $analysis['incident_response_plan'] = $isoValue;
                    $analysis['continuous_monitoring'] = $isoValue;
                    $analysis['supply_chain_risk_mgmt'] = $isoValue;
                    $analysis['security_awareness_training'] = $isoValue;
                    $analysis['vulnerability_management'] = $isoValue;
                    $analysis['patch_management'] = $isoValue;
                    $analysis['access_controls'] = $isoValue;
                    $analysis['data_encryption'] = $isoValue;
                    $analysis['network_security'] = $isoValue;
                } elseif ($completedAssessment['status'] === 'completed' && !$completedAssessment['certificate_uploaded']) {
                    // Assessment was completed via questionnaire - fetch responses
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
                        // Build summary from assessment responses by section
                        $sectionSummaries = [];
                        foreach ($assessmentResponses as $resp) {
                            if (!empty($resp['response_value'])) {
                                $sectionSummaries[$resp['section_name']][] = $resp['question_text'] . ': ' . $resp['response_value'];

                                // Map Tier 2 assessment responses to FAIR analysis fields
                                if ($completedAssessment['template_slug'] === 'tier-2-vendor') {
                                    $questionText = strtolower($resp['question_text']);
                                    $responseValue = $resp['response_value'];

                                    // Security awareness training -> #10
                                    if (strpos($questionText, 'security awareness training') !== false) {
                                        if ($responseValue === 'Yes') {
                                            $analysis['security_awareness_training'] = 'Yes - Employees are required to complete security awareness training.';
                                        } else {
                                            $analysis['security_awareness_training'] = 'No - Security awareness training not required.';
                                        }
                                    }

                                    // Firewall -> #15 Network Security
                                    if (strpos($questionText, 'use a firewall') !== false) {
                                        if ($responseValue === 'Yes') {
                                            $analysis['network_security'] = 'Firewalls are used.';
                                        } else {
                                            $analysis['network_security'] = 'No firewall in use.';
                                        }
                                    }

                                    // Security patches -> #12 Patch Management
                                    if (strpos($questionText, 'applying security patches') !== false) {
                                        if ($responseValue === 'Yes, automated') {
                                            $analysis['patch_management'] = 'Yes, automated - Vendor has automated patch management process.';
                                        } elseif ($responseValue === 'Yes, manual') {
                                            $analysis['patch_management'] = 'Yes, manual - Vendor has manual patch management process.';
                                        } else {
                                            $analysis['patch_management'] = 'No - No formal patch management process.';
                                        }
                                    }

                                    // Information security policy -> #6 Security Governance
                                    if (strpos($questionText, 'information security policy') !== false) {
                                        if ($responseValue === 'Yes') {
                                            $analysis['security_governance'] = 'Yes - Vendor has a documented information security policy.';
                                        } elseif ($responseValue === 'In Development') {
                                            $analysis['security_governance'] = 'In Development - Information security policy is being developed.';
                                        } else {
                                            $analysis['security_governance'] = 'No - No documented information security policy.';
                                        }
                                    }

                                    // Antivirus/anti-malware -> #11 Vulnerability Management
                                    if (strpos($questionText, 'antivirus') !== false || strpos($questionText, 'anti-malware') !== false) {
                                        if ($responseValue === 'Yes') {
                                            $analysis['vulnerability_management'] = 'Antivirus/anti-malware software is in use.';
                                        } else {
                                            $analysis['vulnerability_management'] = 'No antivirus/anti-malware software.';
                                        }
                                    }

                                    // Data encryption -> #14
                                    if (strpos($questionText, 'encrypt data at rest and in transit') !== false) {
                                        $analysis['data_encryption'] = $responseValue;
                                    }

                                    // Will you store or process any of our data? -> Show warning modal
                                    if (strpos($questionText, 'store or process any of our data') !== false) {
                                        if ($responseValue === 'Yes') {
                                            $analysis['_show_data_warning'] = true;
                                        }
                                    }

                                    // Where will the data be stored? -> #3 Medium of Data
                                    if (strpos($questionText, 'where will the data be stored') !== false) {
                                        if (!empty($responseValue) && $responseValue !== 'Not Applicable') {
                                            $analysis['medium_of_data'] = $responseValue;
                                        }
                                    }

                                    // Cyber liability insurance: a placeholder limit unless the COI gave the real one.
                                    if (strpos($questionText, 'cyber liability insurance') !== false && $responseValue === 'Yes' && empty($analysis['vendor_cyber_insurance_coverage'])) $analysis['vendor_cyber_insurance_coverage'] = 500000;
                                }
                            }
                        }

                        $summaryText = "From " . $completedAssessment['template_name'] . " Assessment (Completed: " .
                            date('M j, Y', strtotime($completedAssessment['completed_at'])) . "):\n\n";

                        foreach ($sectionSummaries as $section => $items) {
                            $summaryText .= "[$section]\n" . implode("\n", $items) . "\n\n";
                        }

                        // Add to vendor risk assessment notes
                        $analysis['vendor_risk_assessment'] = ($analysis['vendor_risk_assessment'] ?? '') .
                            "\n\n" . $summaryText;
                    }
                }
            }
        }
    }
}
