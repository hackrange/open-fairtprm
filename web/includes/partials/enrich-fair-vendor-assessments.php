<?php
// api/enrich-fair-vendor.php: Step 5: reads completed assessment answers into the FAIR fields. Included in place; runs
// in the page's scope.
        // ---------------------------------------------------------------
        // 5. ASSESSMENT RESPONSES
        // Look for completed assessments (ISO 27001 or Tier 2) and
        // extract relevant answers for FAIR fields
        // ---------------------------------------------------------------
        try {
            $assessments = $db->fetchAll(
                "SELECT va.id, va.status, at.name as template_name, at.slug as template_slug, va.completed_at,
                        va.certificate_uploaded, va.certificate_expiry
                 FROM vendor_assessments va
                 JOIN assessment_templates at ON at.id = va.template_id
                 WHERE va.vendor_id = :vid AND va.status = 'completed'
                 ORDER BY va.completed_at DESC",
                [':vid' => $vendorId]
            );

            foreach ($assessments as $assessment) {
                $templateName = strtolower($assessment['template_name'] ?? '');
                $templateSlug = $assessment['template_slug'] ?? '';

                // Look for ISO 27001 assessments
                if (strpos($templateName, 'iso') !== false && strpos($templateName, '27001') !== false) {
                    $data['has_valid_iso_27001'] = true;
                }

                // Fetch and map assessment responses for each completed assessment
                $assessmentResponses = $db->fetchAll(
                    "SELECT q.question_text, r.response_value, s.name as section_name
                     FROM vendor_assessment_responses r
                     JOIN assessment_questions q ON r.question_id = q.id
                     JOIN assessment_sections s ON q.section_id = s.id
                     WHERE r.assessment_id = :assessment_id
                     ORDER BY s.sort_order, q.sort_order",
                    [':assessment_id' => $assessment['id']]
                );

                if (!$assessmentResponses) continue;

                // Build full questionnaire summary for security_questionnaire field
                $sectionSummaries = [];
                foreach ($assessmentResponses as $resp) {
                    if (!empty($resp['response_value'])) {
                        $sectionSummaries[$resp['section_name']][] = $resp['question_text'] . ': ' . $resp['response_value'];
                    }
                }

                if (!empty($sectionSummaries)) {
                    $summaryText = "From " . ($assessment['template_name'] ?? $templateSlug) . " Assessment";
                    if (!empty($assessment['completed_at'])) {
                        $summaryText .= " (Completed: " . date('M j, Y', strtotime($assessment['completed_at'])) . ")";
                    }
                    $summaryText .= ":\n\n";
                    foreach ($sectionSummaries as $section => $items) {
                        $summaryText .= "[$section]\n" . implode("\n", $items) . "\n\n";
                    }

                    // Append to security_questionnaire (accumulates across assessments)
                    $data['security_questionnaire'] = ($data['security_questionnaire'] ?? '') . $summaryText;

                    // Also append to vendor_risk_assessment for context
                    $data['vendor_risk_assessment'] = ($data['vendor_risk_assessment'] ?? '') . "\n\n" . $summaryText;
                }

                // Map individual responses to specific FAIR fields
                foreach ($assessmentResponses as $resp) {
                    if (empty($resp['response_value'])) continue;
                    $questionText = strtolower($resp['question_text']);
                    $responseValue = $resp['response_value'];

                    // --- Tier 2 Mappings ---
                    if ($templateSlug === 'tier-2-vendor') {
                        if (strpos($questionText, 'security awareness training') !== false && empty($data['security_awareness_training'])) {
                            $data['security_awareness_training'] = $responseValue === 'Yes'
                                ? 'Yes - Employees are required to complete security awareness training.'
                                : 'No - Security awareness training not required.';
                        }
                        if (strpos($questionText, 'use a firewall') !== false && empty($data['network_security'])) {
                            $data['network_security'] = $responseValue === 'Yes' ? 'Firewalls are used.' : 'No firewall in use.';
                        }
                        if (strpos($questionText, 'applying security patches') !== false && empty($data['patch_management'])) {
                            if ($responseValue === 'Yes, automated') {
                                $data['patch_management'] = 'Yes, automated - Vendor has automated patch management process.';
                            } elseif ($responseValue === 'Yes, manual') {
                                $data['patch_management'] = 'Yes, manual - Vendor has manual patch management process.';
                            } else {
                                $data['patch_management'] = 'No - No formal patch management process.';
                            }
                        }
                        if (strpos($questionText, 'information security policy') !== false && empty($data['security_governance'])) {
                            if ($responseValue === 'Yes') {
                                $data['security_governance'] = 'Yes - Vendor has a documented information security policy.';
                            } elseif ($responseValue === 'In Development') {
                                $data['security_governance'] = 'In Development - Information security policy is being developed.';
                            } else {
                                $data['security_governance'] = 'No - No documented information security policy.';
                            }
                        }
                        if ((strpos($questionText, 'antivirus') !== false || strpos($questionText, 'anti-malware') !== false) && empty($data['vulnerability_management'])) {
                            $data['vulnerability_management'] = $responseValue === 'Yes'
                                ? 'Antivirus/anti-malware software is in use.'
                                : 'No antivirus/anti-malware software.';
                        }
                        if (strpos($questionText, 'encrypt data at rest and in transit') !== false && empty($data['data_encryption'])) {
                            $data['data_encryption'] = $responseValue;
                        }
                        if (strpos($questionText, 'where will the data be stored') !== false && empty($data['medium_of_data'])) {
                            if (!empty($responseValue) && $responseValue !== 'Not Applicable') {
                                $data['medium_of_data'] = $responseValue;
                            }
                        }
                        // A placeholder limit unless the COI gave the real one (set above).
                        if (strpos($questionText, 'cyber liability insurance') !== false && $responseValue === 'Yes' && empty($data['vendor_cyber_insurance_coverage'])) $data['vendor_cyber_insurance_coverage'] = '500000';
                        if (strpos($questionText, 'data retention and disposal') !== false && empty($data['compliance_data'])) {
                            $data['compliance_data'] = "Data Retention Policy: {$responseValue}";
                        }
                        if (strpos($questionText, 'description of services') !== false && empty($data['scope_of_work'])) {
                            $data['scope_of_work'] = $responseValue;
                        }
                    }

                    // --- ISO 27001 Mappings ---
                    if ($templateSlug === 'iso-27001-2022') {
                        if (strpos($questionText, 'documented information security policy') !== false && empty($data['security_governance'])) {
                            $data['security_governance'] = "Information Security Policy: {$responseValue}";
                        }
                        if (strpos($questionText, 'security awareness training program') !== false && empty($data['security_awareness_training'])) {
                            $data['security_awareness_training'] = $responseValue;
                        }
                        if (strpos($questionText, 'data encrypted at rest') !== false && empty($data['data_encryption'])) {
                            $data['data_encryption'] = "At Rest: {$responseValue}";
                        }
                        if (strpos($questionText, 'data encrypted in transit') !== false) {
                            $existing = $data['data_encryption'] ?? '';
                            if (empty($existing)) {
                                $data['data_encryption'] = "In Transit: {$responseValue}";
                            } elseif (strpos($existing, 'In Transit') === false) {
                                $data['data_encryption'] = $existing . "; In Transit: {$responseValue}";
                            }
                        }
                        if (strpos($questionText, 'principle of least privilege') !== false && empty($data['access_controls'])) {
                            $data['access_controls'] = "Least Privilege: {$responseValue}";
                        }
                        if (strpos($questionText, 'multi-factor authentication') !== false) {
                            $existing = $data['access_controls'] ?? '';
                            if (empty($existing)) {
                                $data['access_controls'] = "MFA: {$responseValue}";
                            } elseif (strpos($existing, 'MFA') === false) {
                                $data['access_controls'] = $existing . "; MFA: {$responseValue}";
                            }
                        }
                        if (strpos($questionText, 'incident response plan') !== false && empty($data['incident_response_plan'])) {
                            $data['incident_response_plan'] = "Incident Response Plan: {$responseValue}";
                        }
                        if (strpos($questionText, 'notify affected parties') !== false) {
                            $existing = $data['incident_response_plan'] ?? '';
                            if (empty($existing)) {
                                $data['incident_response_plan'] = "Breach Notification: {$responseValue}";
                            } elseif (strpos($existing, 'Notification') === false) {
                                $data['incident_response_plan'] = $existing . "; Breach Notification: {$responseValue}";
                            }
                        }
                        if (strpos($questionText, 'vulnerability assessment') !== false && empty($data['vulnerability_management'])) {
                            $data['vulnerability_management'] = "Vulnerability Assessments: {$responseValue}";
                        }
                        if (strpos($questionText, 'penetration testing') !== false) {
                            $existing = $data['vulnerability_management'] ?? '';
                            if (empty($existing)) {
                                $data['vulnerability_management'] = "Penetration Testing: {$responseValue}";
                            } elseif (strpos($existing, 'Penetration') === false) {
                                $data['vulnerability_management'] = $existing . "; Penetration Testing: {$responseValue}";
                            }
                        }
                        if (strpos($questionText, 'business continuity plan') !== false && empty($data['continuous_monitoring'])) {
                            $data['continuous_monitoring'] = "Business Continuity Plan: {$responseValue}";
                        }
                        if (strpos($questionText, 'disaster recovery plan') !== false) {
                            $existing = $data['continuous_monitoring'] ?? '';
                            if (empty($existing)) {
                                $data['continuous_monitoring'] = "Disaster Recovery Plan: {$responseValue}";
                            } elseif (strpos($existing, 'Disaster Recovery') === false) {
                                $data['continuous_monitoring'] = $existing . "; Disaster Recovery Plan: {$responseValue}";
                            }
                        }
                        if (strpos($questionText, 'compliance frameworks') !== false && empty($data['compliance_data'])) {
                            $data['compliance_data'] = "Frameworks: {$responseValue}";
                        }
                        if (strpos($questionText, 'change management') !== false && empty($data['supply_chain_risk_mgmt'])) {
                            $data['supply_chain_risk_mgmt'] = "Change Management: {$responseValue}";
                        }
                    }
                }
            }
        } catch (Exception $e) {
            // Assessments are optional
        }

