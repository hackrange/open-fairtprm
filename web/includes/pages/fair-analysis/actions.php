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

        $counts = [];
        foreach (['pii_record_count', 'spii_record_count', 'sox_record_count'] as $f) $counts[$f] = FairCalculator::recordCount($_POST[$f] ?? null);

        // One analysis for each vendor: a second one is refused, or saved over the first when that was chosen
        $locked = $onePerVendor->tryLock();
        $vendorHas = $vendorName === '' ? null : $onePerVendor->existing((string)$vendorName, (string)$vendorDomain, $analysisId);
        if ($vendorHas && $editMode && $onePerVendor->staysWith($analysisId, (string)$vendorName, (string)$vendorDomain)) $vendorHas = null;
        if ($vendorHas && !$editMode && FairAnalysisAccess::mayEdit((int)$vendorHas['user_id'], (int)$user['id'])) {
            if ((string)($_POST['update_existing'] ?? '') === (string)$vendorHas['id']) {
                [$editMode, $analysisId, $vendorHas] = [true, (int)$vendorHas['id'], null];
            } else $vendorHasOne = (int)$vendorHas['id'];
        }
        $changedBy = $editMode && is_string($_POST['seen'] ?? null) && !hash_equals($pendingDrafts->stamp($analysisId), $_POST['seen']) ? $pendingDrafts->lastBy($analysisId) : null;

        // An amount that cannot be read for certain is asked for, not guessed: the rule of the import
        $unclear = array_filter(['business_impact', 'vendor_cyber_insurance_coverage'], fn($f) => trim((string)($_POST[$f] ?? '')) !== '' && FairCalculator::plainAmount((string)$_POST[$f]) === null);

        // A blank grade is taken from the vendor's own scores, never assumed
        if (!isset($_POST['save_draft'])) $_POST['security_score'] = FairCalculator::gradeFor($_POST['security_score'] ?? null, FairCalculator::vendorIdByName((string)$vendorName)) ?? '';
        $isoRefused = isset($_POST['iso_27001_certified']) && !isset($_POST['save_draft']) && !FairEvidence::isoBoxCounts($db, FairCalculator::vendorIdByName((string)$vendorName));
        if (!$locked) {
            $error = t('fair-analysis.save_failed');
        } elseif (empty($vendorName)) {
            $error = t('fair-analysis.vendor_name_required');
        } elseif ($vendorHas) {
            $error = t($vendorHasOne ? 'fair-analysis.one_exists' : 'fair-analysis.one_exists_not_yours', $vendorName);
        } elseif ($changedBy !== null) {
            $error = t('fair-analysis.changed_meanwhile', $changedBy ?: '-');
        } elseif (!isset($_POST['save_draft']) && in_array(null, $counts, true)) {
            $error = t('fair-analysis.counts_required');
        } elseif (!isset($_POST['save_draft']) && !in_array($_POST['security_score'] ?? '', ['A', 'B', 'C', 'D', 'F'], true)) {
            $error = t('fair-analysis.grade_required');
        } elseif (!isset($_POST['save_draft']) && FairCalculator::reasonText($_POST['grade_reason'] ?? '') === '' && ($onFile = FairCalculator::gradeReplaced($_POST['security_score'], FairCalculator::vendorIdByName((string)$vendorName))) !== null) {
            $error = t('fair-analysis.grade_reason_required', $onFile, $_POST['security_score']);
        } elseif ($isoRefused) {
            $error = t('fair-analysis.iso_not_confirmed');
        } elseif (!isset($_POST['save_draft']) && FairCalculator::lossUnknown($counts + $_POST)) {
            $error = t('fair-analysis.impact_required');
        } elseif ($unclear) {
            $f = reset($unclear);
            $error = t('fair_import-analysis.amount_unclear', $f, mb_substr((string)$_POST[$f], 0, 60));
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
                    'vendor_cyber_insurance_coverage',
                    'data_classification', 'data_sharing' // answered by an import; both count in the figure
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
                $encryptedData = $counts + $encryptedData; // null: not answered (drafts only)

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
                    $vendorOnboardingId = FairCalculator::vendorIdByName((string)$vendorName);

                    // Calculate FAIR metrics with real security intelligence
                    $fairResults = FairCalculator::withGradeReason(FairCalculator::calculate($decryptedData, $vendorOnboardingId), FairCalculator::reasonText($_POST['grade_reason'] ?? ''), $user);

                    $encryptedData = array_replace($encryptedData, FairCalculator::savedResults($fairResults, $encryption));
                }

                // The analysis and its version are saved together or not at all
                $versions = new FairAnalysisVersions($db, $encryption);
                $basis = $status === 'completed' ? FairCalculator::basis($fairResults, $vendorOnboardingId) : [];
                $db->beginTransaction();
                $savedId = $analysisId;
                if ($editMode) unset($encryptedData['user_id']); // the author stays; the version says who saved
                if ($editMode && $status === 'draft' && $db->fetchOne('SELECT status FROM tprm_results WHERE id = :id FOR UPDATE', [':id' => $analysisId])['status'] === 'completed') {
                    // The completed result stays in use until the changes are submitted
                    $shown = $counts + ['vendor_name' => $vendorName, 'vendor_domain' => $vendorDomain,
                        'security_score' => $encryptedData['security_score'], 'iso_27001_certified' => $encryptedData['iso_27001_certified']];
                    foreach ([...$fields, 'grade_reason'] as $f) $shown[$f] = is_string($_POST[$f] ?? null) ? $_POST[$f] : '';
                    $pendingDrafts->save($analysisId, (int)$user['id'], $shown);
                    $auth->audit($user['id'], 'fair_analysis_draft', 'tprm_results', $analysisId, ['new' => ['vendor_name' => $vendorName]]);
                    $success = t('fair-analysis.draft_kept');
                } elseif ($editMode) {
                    $versions->keepOriginal($analysisId);
                    $pendingDrafts->drop($analysisId);
                    $db->update('tprm_results', $encryptedData, 'id = :id', [':id' => $analysisId]);
                    $auth->audit($user['id'], 'fair_analysis_update', 'tprm_results', $analysisId, [
                        'new' => ['vendor_name' => $vendorName ?? '', 'status' => $status]
                    ]);
                    $versions->record($analysisId, (int)$user['id'], 'edited', $basis);
                    $success = t('fair-analysis.update_success');
                } else {
                    $savedId = (int)$db->insert('tprm_results', $encryptedData);
                    $versions->record($savedId, (int)$user['id'], 'created', $basis);
                    $auth->audit($user['id'], 'fair_analysis_create', 'tprm_results', $savedId, [
                        'new' => ['vendor_name' => $vendorName ?? '', 'status' => $status]
                    ]);
                    $success = t('fair-analysis.save_success');
                }
                $db->commit();
                $onePerVendor->unlock();
                if ($status === 'draft') { // opened again, so that saving once more changes this one
                    $_SESSION['success_message'] = $success;
                    redirect('fair-analysis.php?id=' . $savedId);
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
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollback();
                error_log('Error saving analysis: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
                error_log('Stack trace: ' . $e->getTraceAsString());
                $error = t('fair-analysis.save_failed');
            }
        }
        $onePerVendor->unlock();
    }
}

// Refused: the form shows what was typed again, for correction
if ($error !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $typed = array_filter(array_diff_key($_POST, array_flip(['csrf_token', 'save_draft', 'id', 'user_id', 'status'])), 'is_string');
    $analysis = ['iso_27001_certified' => isset($_POST['iso_27001_certified']) ? 1 : 0] + $typed + ($analysis ?: []);
}
