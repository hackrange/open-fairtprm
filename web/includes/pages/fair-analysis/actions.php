<?php
// fair-analysis.php: POST: validate and save the analysis (draft or submit). Included in place; runs in the page's
// scope.
if ($_SERVER["REQUEST_METHOD"] === "POST" && !$acl->hasPermission("analysis.create")) {
    http_response_code(403);
    $error = t('fair-analysis.access_denied');
} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('fair-analysis.invalid_request');
    } else {
        $vendorName = $security->cleanInput($_POST['vendor_name'] ?? '');
        $vendorDomain = $security->cleanInput($_POST['vendor_domain'] ?? '');

        if (empty($vendorName)) {
            $error = t('fair-analysis.vendor_name_required');
        } else {
            try {
                // Fields that need encryption
                $fields = [
                    'msa', 'scope_of_work', 'medium_of_data', 'certifications', 'compliance',
                    'security_governance', 'incident_response_plan', 'continuous_monitoring',
                    'supply_chain_risk_mgmt', 'security_awareness_training', 'vulnerability_management',
                    'patch_management', 'access_controls', 'data_encryption', 'network_security',
                    'vulnerability_data', 'configuration_data', 'compliance_data',
                    'risk_assessment', 'threat_intelligence',
                    'vendor_risk_assessment', 'security_questionnaire', 'compliance_questionnaire',
                    'business_impact', 'vendor_performance',
                    'third_party_vendor_list', 'third_party_risk_assessment',
                    'third_party_security_questionnaire', 'third_party_compliance_questionnaire',
                    'vendor_cyber_insurance_coverage'
                ];

                $encryptedData = [
                    'vendor_name' => $vendorName,
                    'vendor_domain' => $vendorDomain,
                    'user_id' => $user['id']
                ];

                foreach ($fields as $field) {
                    $value = $_POST[$field] ?? '';
                    $encryptedData[$field] = !empty($value) ? $encryption->encrypt($value) : null;
                }

                // Non-encrypted fields
                $encryptedData['security_score'] = $_POST['security_score'] ?? null;
                $encryptedData['iso_27001_certified'] = isset($_POST['iso_27001_certified']) ? 1 : 0;
                $encryptedData['pii_record_count'] = max(0, intval($_POST['pii_record_count'] ?? 0));
                $encryptedData['spii_record_count'] = max(0, intval($_POST['spii_record_count'] ?? 0));
                $encryptedData['sox_record_count'] = max(0, intval($_POST['sox_record_count'] ?? 0));

                $status = isset($_POST['save_draft']) ? 'draft' : 'completed';
                $encryptedData['status'] = $status;

                if ($status === 'completed') {
                    // Always update completed_at when submitting
                    $encryptedData['completed_at'] = date('Y-m-d H:i:s');

                    // Calculate FAIR risk metrics
                    // Prepare decrypted data for FAIR calculator
                    $decryptedData = [
                        'security_score' => $encryptedData['security_score'],
                        'iso_27001_certified' => $encryptedData['iso_27001_certified'],
                        'pii_record_count' => $encryptedData['pii_record_count'],
                        'spii_record_count' => $encryptedData['spii_record_count'],
                        'sox_record_count' => $encryptedData['sox_record_count']
                    ];

                    // Add decrypted field values needed for FAIR calculations
                    foreach ($fields as $field) {
                        $value = $_POST[$field] ?? '';
                        $decryptedData[$field] = $value;
                    }

                    // Look up vendor onboarding ID for Shodan/UpGuard intelligence
                    $vendorOnboardingId = null;
                    if (!empty($vendorName)) {
                        $onboardingLookup = $db->fetchOne(
                            'SELECT id FROM vendor_onboarding_requests WHERE vendor_name = :name AND status != :status ORDER BY updated_at DESC LIMIT 1',
                            [':name' => $vendorName, ':status' => 'inactive']
                        );
                        if ($onboardingLookup) {
                            $vendorOnboardingId = intval($onboardingLookup['id']);
                        }
                    }

                    // Calculate FAIR metrics with real security intelligence
                    $fairResults = FairCalculator::calculate($decryptedData, $vendorOnboardingId);

                    // If AI estimates were applied, override FairCalculator financial results
                    $aiUsed = null;
                    $aiJob = ($_POST['ai_override_applied'] ?? '') === '1' && (int)($_POST['ai_job_id'] ?? 0) > 0
                        ? $db->fetchOne(
                            "SELECT id, result_payload FROM ai_job_queue WHERE id = :id AND user_id = :u AND job_type = 'fair_analysis'
                             AND status = 'completed' AND completed_at > NOW() - INTERVAL 1 DAY",
                            [':id' => (int)$_POST['ai_job_id'], ':u' => (int)$user['id']]
                        ) : null;
                    $aiEst = $aiJob ? (json_decode((string)$aiJob['result_payload'], true)['ai_estimates'] ?? null) : null;
                    if (is_array($aiEst)) {
                        $aiNum = fn($k) => max(0.0, (float)($aiEst[$k] ?? 0));
                        $fairResults['annualized_loss_expectancy'] = $aiNum('annualized_loss_expectancy');
                        $fairResults['loss_event_frequency'] = $aiNum('loss_event_frequency');
                        $fairResults['primary_loss'] = $aiNum('primary_loss_magnitude');
                        $fairResults['secondary_loss'] = $aiNum('secondary_loss_magnitude');
                        $fairResults['loss_magnitude'] = $fairResults['primary_loss'] + $fairResults['secondary_loss'];
                        $fairResults['recommended_liability'] = $aiNum('recommended_cyber_insurance');
                        $aiLevel = (string)($aiEst['risk_level'] ?? '');
                        $fairResults['risk_level'] = in_array($aiLevel, ['Very Low', 'Low', 'Medium', 'High', 'Very High', 'Critical'], true)
                            ? $aiLevel : $fairResults['risk_level'];
                        $aiUsed = ['ai_job_id' => (int)$aiJob['id'], 'ale' => $fairResults['annualized_loss_expectancy'],
                            'risk_level' => $fairResults['risk_level']];

                        // Tier-based LEF reduction also applies to AI-generated estimates.
                        // Tier 2: LEF x 0.30, Tier 3: LEF x 0.10. Recompute ALE from reduced LEF.
                        if ($vendorOnboardingId) {
                            $tierRow = $db->fetchOne(
                                'SELECT vendor_tier FROM vendor_onboarding_requests WHERE id = :id',
                                [':id' => $vendorOnboardingId]
                            );
                            $tier = $tierRow['vendor_tier'] ?? null;
                            $lefMultiplier = 1.0;
                            if ($tier === '2' || $tier === 2) {
                                $lefMultiplier = 0.30;
                            } elseif ($tier === '3' || $tier === 3) {
                                $lefMultiplier = 0.10;
                            }
                            if ($lefMultiplier < 1.0) {
                                $fairResults['loss_event_frequency'] *= $lefMultiplier;
                                $fairResults['annualized_loss_expectancy'] =
                                    $fairResults['loss_event_frequency'] * $fairResults['loss_magnitude'];
                            }
                        }
                    }

                    // Store FAIR calculation results (encrypted)
                    $encryptedData['loss_event_frequency'] = $encryption->encrypt((string)$fairResults['loss_event_frequency']);
                    $encryptedData['loss_magnitude'] = $encryption->encrypt((string)$fairResults['loss_magnitude']);
                    $encryptedData['primary_loss_magnitude'] = $encryption->encrypt((string)$fairResults['primary_loss']);
                    $encryptedData['secondary_loss_magnitude'] = $encryption->encrypt((string)$fairResults['secondary_loss']);
                    $encryptedData['ale'] = $encryption->encrypt((string)$fairResults['annualized_loss_expectancy']);
                    $encryptedData['recommended_liability'] = $encryption->encrypt((string)$fairResults['recommended_liability']);
                    $encryptedData['risk_output'] = $fairResults['risk_level'];
                    $encryptedData['calc_factors'] = $encryption->encrypt(FairCalculator::factorsRecord($fairResults, !empty($aiUsed)));

                    // Store auto-calculated financial fields (encrypted)
                    $encryptedData['cost_of_outage'] = $encryption->encrypt((string)$fairResults['cost_of_outage']);
                    $encryptedData['sec_fines'] = $encryption->encrypt((string)$fairResults['sec_fines']);
                    $encryptedData['compliance_fines'] = $encryption->encrypt((string)$fairResults['compliance_fines']);
                    $encryptedData['total_cost_of_breach'] = $encryption->encrypt((string)$fairResults['total_cost_of_breach']);
                    $encryptedData['pii_breach_cost'] = $encryption->encrypt((string)$fairResults['pii_breach_cost']);
                    $encryptedData['spii_breach_cost'] = $encryption->encrypt((string)$fairResults['spii_breach_cost']);
                    $encryptedData['sox_breach_cost'] = $encryption->encrypt((string)$fairResults['sox_breach_cost']);
                }

                if ($editMode) {
                    $db->update('tprm_results', $encryptedData, 'id = :id', [':id' => $analysisId]);
                    $auth->audit($user['id'], 'fair_analysis_update', 'tprm_results', $analysisId, [
                        'new' => ['vendor_name' => $vendorName ?? '', 'status' => $status] + (!empty($aiUsed) ? ['ai_estimates' => $aiUsed] : [])
                    ]);
                    $success = t('fair-analysis.update_success');
                } else {
                    $db->insert('tprm_results', $encryptedData);
                    $auth->audit($user['id'], 'fair_analysis_create', 'tprm_results', null, [
                        'new' => ['vendor_name' => $vendorName ?? '', 'status' => $status] + (!empty($aiUsed) ? ['ai_estimates' => $aiUsed] : [])
                    ]);
                    $success = t('fair-analysis.save_success');
                }

                if ($status === 'completed') {
                    // Check if user is admin or cyber_tprm, redirect to vendor SRS details if so
                    $acl = ACL::getInstance();
                    $isAdminOrCyber = $acl->hasGroup('administrator') || $acl->hasGroup('cyber_tprm');

                    if ($isAdminOrCyber && !empty($vendorName)) {
                        // Try to find the vendor onboarding record by name
                        $vendorRecord = $db->fetchOne(
                            'SELECT id FROM vendor_onboarding_requests WHERE vendor_name = :name ORDER BY created_at DESC LIMIT 1',
                            [':name' => $vendorName]
                        );

                        if ($vendorRecord) {
                            redirect('vendor-srs-details.php?id=' . $vendorRecord['id']);
                        }
                    }

                    // Default redirect for non-admin/cyber_tprm users or if vendor not found
                    redirect('fair_results.php');
                }
            } catch (Exception $e) {
                error_log('Error saving analysis: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
                error_log('Stack trace: ' . $e->getTraceAsString());
                $error = t('fair-analysis.save_failed');
            }
        }
    }
}
