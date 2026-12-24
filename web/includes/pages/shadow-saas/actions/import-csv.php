<?php
// shadow-saas.php: Action: import Shadow SaaS rows from CSV. Included in place; runs in the page's scope.
        // CSV Import
        $file = $_FILES['csv_file'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = t('shadow-saas.file_upload_failed');
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $error = t('shadow-saas.file_too_large');
        } else {
            $handle = fopen($file['tmp_name'], 'r');
            if (!$handle) {
                $error = t('shadow-saas.could_not_read');
            } else {
                // Read header row
                $header = fgetcsv($handle);
                if (!$header) {
                    $error = t('shadow-saas.csv_empty');
                } else {
                    $header = array_map(function($h) { return strtolower(trim($h)); }, $header);
                    $nameIdx = array_search('vendor_name', $header);
                    $domainIdx = array_search('vendor_domain', $header);
                    $rmIdx = array_search('relationship_manager', $header);
                    $usersIdx = array_search('number_of_users', $header);
                    $catIdx = array_search('application_category', $header);
                    $breachIdx = array_search('breaches_in_three_years', $header);
                    $dlIdx = array_search('downloadbytes', $header);
                    $ulIdx = array_search('uploadbytes', $header);
                    $fsIdx = array_search('filesharing', $header);
                    $mfaIdx = array_search('mfasupport', $header);
                    $descIdx = array_search('description', $header);
                    $riskIdx = array_search('risk', $header);
                    $riskTypeIdx = array_search('type of risk', $header);

                    if ($nameIdx === false || $domainIdx === false || $riskIdx === false) {
                        $error = t('shadow-saas.csv_missing_columns');
                    } else {
                        $imported = 0;
                        $updated = 0;
                        $skipped = 0;
                        $errors = [];
                        $rowNum = 1;

                        while (($row = fgetcsv($handle)) !== false) {
                            $rowNum++;
                            $vendorName = trim($row[$nameIdx] ?? '');
                            $vendorDomain = $domainIdx !== false ? trim($row[$domainIdx] ?? '') : '';
                            $rm = $rmIdx !== false ? trim($row[$rmIdx] ?? '') : '';
                            $numUsers = $usersIdx !== false ? trim($row[$usersIdx] ?? '') : '';
                            $csvCategory = $catIdx !== false ? trim($row[$catIdx] ?? '') : '';
                            $csvBreaches = $breachIdx !== false ? trim($row[$breachIdx] ?? '') : '';
                            $csvDl = $dlIdx !== false ? trim($row[$dlIdx] ?? '') : '';
                            $csvUl = $ulIdx !== false ? trim($row[$ulIdx] ?? '') : '';
                            $csvFs = $fsIdx !== false ? shadowSaasYesNo((string)($row[$fsIdx] ?? '')) : '';
                            $csvMfa = $mfaIdx !== false ? shadowSaasYesNo((string)($row[$mfaIdx] ?? '')) : '';
                            $csvDesc = $descIdx !== false ? trim($row[$descIdx] ?? '') : '';
                            $csvRisk = $riskIdx !== false ? trim($row[$riskIdx] ?? '') : '';
                            $csvRiskType = $riskTypeIdx !== false ? trim($row[$riskTypeIdx] ?? '') : '';

                            if ($vendorName === '') {
                                $skipped++;
                                continue;
                            }

                            if ($csvFs === null || $csvMfa === null) {
                                $errors[] = t('shadow-saas.import_yes_no', $rowNum);
                                continue;
                            }

                            // Clean domain (strip protocol/path)
                            if ($vendorDomain !== '') {
                                $vendorDomain = preg_replace('#^https?://#i', '', $vendorDomain);
                                $vendorDomain = preg_replace('#/.*$#', '', $vendorDomain);
                                $vendorDomain = strtolower(trim($vendorDomain));
                            }

                            if ($vendorDomain !== '') {
                                // Skip if an active vendor already exists with this domain
                                $existingVendor = $db->fetchOne(
                                    "SELECT id FROM vendor_onboarding_requests WHERE vendor_domain = :domain AND status != 'inactive'",
                                    [':domain' => $vendorDomain]
                                );
                                if ($existingVendor) {
                                    $skipped++;
                                    continue;
                                }

                                // Update existing shadow_saas entry if domain matches
                                $existing = $db->fetchOne(
                                    "SELECT id, vendor_name, vendor_domain, description, risk_score, risk_type, relationship_manager, number_of_users, application_category, breaches_in_three_years, downloadbytes, uploadbytes, filesharing, mfasupport FROM shadow_saas WHERE vendor_domain = :domain",
                                    [':domain' => $vendorDomain]
                                );
                                if ($existing) {
                                    $updateData = [];
                                    if ($vendorName !== '' && $vendorName !== $existing['vendor_name']) {
                                        $updateData['vendor_name'] = $vendorName;
                                    }
                                    if ($rm !== '' && $rm !== ($existing['relationship_manager'] ?? '')) {
                                        $updateData['relationship_manager'] = $rm;
                                    }
                                    $newUsers = ($numUsers !== '' && is_numeric($numUsers)) ? (int)$numUsers : null;
                                    if ($newUsers !== null && $newUsers !== (int)($existing['number_of_users'] ?? 0)) {
                                        $updateData['number_of_users'] = $newUsers;
                                    }
                                    if ($csvCategory !== '' && $csvCategory !== ($existing['application_category'] ?? '')) {
                                        $updateData['application_category'] = $csvCategory;
                                    }
                                    $newBreaches = ($csvBreaches !== '' && is_numeric($csvBreaches)) ? (int)$csvBreaches : null;
                                    if ($newBreaches !== null && $newBreaches !== (int)($existing['breaches_in_three_years'] ?? 0)) {
                                        $updateData['breaches_in_three_years'] = $newBreaches;
                                    }
                                    $newDl = ($csvDl !== '' && is_numeric($csvDl)) ? (int)$csvDl : null;
                                    if ($newDl !== null && $newDl !== (int)($existing['downloadbytes'] ?? 0)) {
                                        $updateData['downloadbytes'] = $newDl;
                                    }
                                    $newUl = ($csvUl !== '' && is_numeric($csvUl)) ? (int)$csvUl : null;
                                    if ($newUl !== null && $newUl !== (int)($existing['uploadbytes'] ?? 0)) {
                                        $updateData['uploadbytes'] = $newUl;
                                    }
                                    if ($csvFs !== '' && $csvFs !== ($existing['filesharing'] ?? '')) {
                                        $updateData['filesharing'] = $csvFs;
                                        // A person supplied it: the AI privacy review won't overwrite it.
                                        $updateData['filesharing_source'] = 'manual';
                                    }
                                    if ($csvMfa !== '' && $csvMfa !== ($existing['mfasupport'] ?? '')) {
                                        $updateData['mfasupport'] = $csvMfa;
                                    }
                                    if ($csvDesc !== '' && $csvDesc !== ($existing['description'] ?? '')) {
                                        $updateData['description'] = $csvDesc;
                                    }
                                    $newRisk = ($csvRisk !== '' && is_numeric($csvRisk)) ? (int)$csvRisk : null;
                                    if ($newRisk !== null && $newRisk !== (int)($existing['risk_score'] ?? 0)) {
                                        $updateData['risk_score'] = $newRisk;
                                    }
                                    if ($csvRiskType !== '' && $csvRiskType !== ($existing['risk_type'] ?? '')) {
                                        $updateData['risk_type'] = $csvRiskType;
                                    }
                                    if (!empty($updateData)) {
                                        try {
                                            $setClauses = [];
                                            $updateParams = [];
                                            foreach ($updateData as $col => $val) {
                                                $setClauses[] = "{$col} = ?";
                                                $updateParams[] = $val;
                                            }
                                            $updateParams[] = $existing['id'];
                                            $db->query(
                                                "UPDATE shadow_saas SET " . implode(', ', $setClauses) . " WHERE id = ?",
                                                $updateParams
                                            );
                                            $updated++;
                                        } catch (Exception $e) {
                                            error_log("Shadow SaaS import update row {$rowNum}: " . $e->getMessage());
                                            $errors[] = t('shadow-saas.import_row_failed', $rowNum);
                                        }
                                    } else {
                                        $skipped++;
                                    }
                                    continue;
                                }
                            }

                            try {
                                $insertData = [
                                    'vendor_name' => $vendorName,
                                    'vendor_domain' => $vendorDomain ?: null,
                                    'description' => $csvDesc ?: null,
                                    'risk_score' => ($csvRisk !== '' && is_numeric($csvRisk)) ? (int)$csvRisk : null,
                                    'risk_type' => $csvRiskType ?: null,
                                    'relationship_manager' => $rm ?: null,
                                    'number_of_users' => ($numUsers !== '' && is_numeric($numUsers)) ? (int)$numUsers : null,
                                    'application_category' => $csvCategory ?: null,
                                    'breaches_in_three_years' => ($csvBreaches !== '' && is_numeric($csvBreaches)) ? (int)$csvBreaches : null,
                                    'downloadbytes' => ($csvDl !== '' && is_numeric($csvDl)) ? (int)$csvDl : null,
                                    'uploadbytes' => ($csvUl !== '' && is_numeric($csvUl)) ? (int)$csvUl : null,
                                    'filesharing' => $csvFs ?: null,
                                    'filesharing_source' => $csvFs !== '' ? 'manual' : null,
                                    'mfasupport' => $csvMfa ?: null,
                                    'status' => 'pending',
                                    'created_by' => $user['id'],
                                ];
                                $db->insert('shadow_saas', $insertData);
                                $imported++;
                            } catch (Exception $e) {
                                error_log("Shadow SaaS import row {$rowNum}: " . $e->getMessage());
                                $errors[] = t('shadow-saas.import_row_failed', $rowNum);
                            }
                        }

                        fclose($handle);

                        if ($imported > 0 || $updated > 0) {
                            $auth->audit($user['id'], 'shadow_saas_import', 'shadow_saas', null, [
                                'new' => ['imported' => $imported, 'updated' => $updated, 'skipped' => $skipped]
                            ]);
                        }

                        $parts = [];
                        if ($imported > 0) $parts[] = "{$imported} imported";
                        if ($updated > 0) $parts[] = "{$updated} updated";
                        $msg = !empty($parts) ? implode(', ', $parts) . '.' : 'No changes.';
                        if ($skipped > 0) $msg .= " {$skipped} skipped (empty name, no changes, or already an active vendor).";
                        if (!empty($errors)) $msg .= ' ' . count($errors) . ' errors: ' . implode(' ', array_slice($errors, 0, 5)) . (count($errors) > 5 ? ' ...' : '');
                        $success = $msg;
                    }
                }
            }
        }

