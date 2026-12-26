<?php
// vendor-onboarding-import.php: The CSV import after the upload checks: parse, validate every field, insert, and
// summarize. The CSRF check stays in the page because it uses goto. Included in place; runs in the page's scope.
        // Open the file and start processing
        $handle = fopen($file['tmp_name'], 'r');

        if ($handle !== false) {
            // First row is headers
            $headers = fgetcsv($handle, 0, ',', '"', '');

            $rowNumber = 1;
            $successCount = 0;
            $createCount = 0;
            $updateCount = 0;
            $errorCount = 0;
            $importedVendorIds = []; // Track for audit trail
            // Custom onboarding field import (custom:<field_name> columns)
            $customWrittenCount = 0;
            $customSkippedCount = 0;
            require_once __DIR__ . '/../../classes/VendorAssessmentService.php';
            $vasImport = new VendorAssessmentService();

            // ================================================================
            // VALID ENUM VALUES
            // These are the only values we accept for constrained fields.
            // Anything else gets silently cleared to empty string.
            // ================================================================
            $validYesNo = ['yes', 'no', ''];
            $validYesNoUnknown = ['yes', 'no', 'unknown', ''];
            $validImpact = ['low', 'moderate', 'high', 'severe', ''];
            $validStatus = ['draft', 'submitted', 'in_review', 'approved', 'rejected', 'inactive'];
            $validVendorTypes = ['GENERAL OPERATIONS', 'TECHNOLOGY', 'OFFICE SERVICES', 'PROFESSIONAL SERVICES', 'HUMAN RESOURCES', 'FINANCIAL SERVICES', 'MARKETING', 'FACILITIES', 'LEGAL', 'OTHER'];
            $validTiers = ['1', '2', '3', ''];

            // Wrap everything in a transaction -- all or nothing
            $db->beginTransaction();

            try {
                while (($data = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                    $rowNumber++;

                    // Skip empty rows -- happens a lot with Excel exports
                    if (empty(array_filter($data))) {
                        continue;
                    }

                    try {
                        // Make sure the column count matches the header count
                        if (count($headers) !== count($data)) {
                            throw new Exception('Column count mismatch. Expected ' . count($headers) . ' columns, got ' . count($data));
                        }
                        $row = array_combine($headers, $data);

                        // Vendor name is the only truly required field
                        if (empty($row['vendor_name'])) {
                            throw new Exception('Vendor name is required');
                        }

                        // Validate and normalize the NDA field
                        $row['nda_in_place'] = strtolower(trim($row['nda_in_place'] ?? ''));
                        if (!empty($row['nda_in_place']) && !in_array($row['nda_in_place'], $validYesNo)) {
                            $row['nda_in_place'] = '';
                        }

                        // Validate all yes/no fields in bulk -- there are a lot of them
                        $yesNoFields = ['pii_phi_exchange', 'confidential_info_shared', 'cross_border_transfer',
                                       'offsite_data_hosting', 'remote_network_access', 'source_code_access',
                                       'critical_business_function', 'is_saas', 'vsu_onboarded'];
                        foreach ($yesNoFields as $field) {
                            $row[$field] = strtolower(trim($row[$field] ?? ''));
                            if (!empty($row[$field]) && !in_array($row[$field], $validYesNo)) {
                                $row[$field] = '';
                            }
                        }

                        // SAML/SSO has three valid values: yes, no, unknown
                        $row['saml_sso_support'] = strtolower(trim($row['saml_sso_support'] ?? ''));
                        if (!empty($row['saml_sso_support']) && !in_array($row['saml_sso_support'], $validYesNoUnknown)) {
                            $row['saml_sso_support'] = '';
                        }

                        // Impact fields -- low, moderate, high, severe
                        $impactFields = ['unauthorized_disclosure_impact', 'unauthorized_modification_impact', 'disruption_impact'];
                        foreach ($impactFields as $field) {
                            $row[$field] = strtolower(trim($row[$field] ?? ''));
                            if (!empty($row[$field]) && !in_array($row[$field], $validImpact)) {
                                $row[$field] = '';
                            }
                        }

                        // Vendor tier -- 1, 2, or 3
                        $row['vendor_tier'] = trim($row['vendor_tier'] ?? '');
                        if (!in_array($row['vendor_tier'], $validTiers)) {
                            $row['vendor_tier'] = '';
                        }

                        // Status defaults to draft if not specified or invalid
                        $row['status'] = strtolower(trim($row['status'] ?? 'draft'));
                        if (!in_array($row['status'], $validStatus)) {
                            $row['status'] = 'draft';
                        }

                        // Vendor type is uppercased for consistency
                        $row['vendor_type'] = strtoupper(trim($row['vendor_type'] ?? ''));
                        if (!empty($row['vendor_type']) && !in_array($row['vendor_type'], $validVendorTypes)) {
                            // Non-standard types are kept as-is -- we're not that strict
                        }

                        // Parse the procurement date -- accepts any format strtotime understands
                        $procDate = null;
                        if (!empty($row['expected_procurement_date'])) {
                            $parsedDate = strtotime($row['expected_procurement_date']);
                            if ($parsedDate !== false) {
                                $procDate = date('Y-m-d', $parsedDate);
                            }
                        }

                        // Build the insert data array -- the big mapping from CSV to database
                        $insertData = [
                            'created_by' => $user['id'],
                            'vendor_name' => trim($row['vendor_name']),
                            'vendor_domain' => normalizeVendorDomain($row['vendor_domain'] ?? '') ?: null,
                            'vendor_id' => trim($row['vendor_id'] ?? '') ?: null,
                            'vendor_type' => $row['vendor_type'] ?: null,
                            'relationship_manager' => trim($row['relationship_manager'] ?? '') ?: null,
                            'expected_procurement_date' => $procDate,
                            'product_service_description' => trim($row['product_service_description'] ?? '') ?: null,
                            'target_user_count' => trim($row['target_user_count'] ?? '') ?: null,
                            'primary_contact_email' => trim($row['primary_contact_email'] ?? '') ?: null,
                            'primary_contact_details' => trim($row['primary_contact_details'] ?? '') ?: null,
                            'primary_contact_title' => trim($row['primary_contact_title'] ?? '') ?: null,
                            'primary_contact_phone' => trim($row['primary_contact_phone'] ?? '') ?: null,
                            'nda_in_place' => $row['nda_in_place'] ?: '',
                            'vendor_competitors' => trim($row['vendor_competitors'] ?? '') ?: null,
                            // Data & Security questions
                            'pii_phi_exchange' => $row['pii_phi_exchange'] ?: '',
                            'pii_phi_justification' => trim($row['pii_phi_justification'] ?? '') ?: null,
                            'confidential_info_shared' => $row['confidential_info_shared'] ?: '',
                            'confidential_info_justification' => trim($row['confidential_info_justification'] ?? '') ?: null,
                            'cross_border_transfer' => $row['cross_border_transfer'] ?: '',
                            'cross_border_justification' => trim($row['cross_border_justification'] ?? '') ?: null,
                            'offsite_data_hosting' => $row['offsite_data_hosting'] ?: '',
                            'offsite_data_justification' => trim($row['offsite_data_justification'] ?? '') ?: null,
                            'remote_network_access' => $row['remote_network_access'] ?: '',
                            'remote_access_justification' => trim($row['remote_access_justification'] ?? '') ?: null,
                            'source_code_access' => $row['source_code_access'] ?: '',
                            'source_code_justification' => trim($row['source_code_justification'] ?? '') ?: null,
                            'critical_business_function' => $row['critical_business_function'] ?: '',
                            'critical_function_justification' => trim($row['critical_function_justification'] ?? '') ?: null,
                            'unauthorized_disclosure_impact' => $row['unauthorized_disclosure_impact'] ?: '',
                            'unauthorized_disclosure_justification' => trim($row['unauthorized_disclosure_justification'] ?? '') ?: null,
                            'unauthorized_modification_impact' => $row['unauthorized_modification_impact'] ?: '',
                            'disruption_impact' => $row['disruption_impact'] ?: '',
                            'saml_sso_support' => $row['saml_sso_support'] ?: '',
                            'is_saas' => $row['is_saas'] ?: '',
                            // FAIR fields -- numeric values clamped to 0 minimum
                            'pii_record_count' => trim((string)($row['pii_record_count'] ?? '')) === '' ? null : max(0, intval($row['pii_record_count'])),
                            'spii_record_count' => trim((string)($row['spii_record_count'] ?? '')) === '' ? null : max(0, intval($row['spii_record_count'])),
                            'sox_record_count' => trim((string)($row['sox_record_count'] ?? '')) === '' ? null : max(0, intval($row['sox_record_count'])),
                            'business_impact' => !empty($row['business_impact']) ? floatval($row['business_impact']) : null,
                            // VSU field
                            'vsu_onboarded' => $row['vsu_onboarded'] ?: '',
                            // Vendor Tier
                            'vendor_tier' => !empty($row['vendor_tier']) ? $row['vendor_tier'] : null,
                            // Additional info
                            'additional_information' => trim($row['additional_information'] ?? '') ?: null,
                            // Status
                            'status' => $row['status']
                        ];

                        // Only when the file has the column: a file made from an older template must not empty them
                        foreach (['billing_contact_name', 'billing_contact_email', 'billing_contact_phone'] as $f) {
                            if (!array_key_exists($f, $row)) continue;
                            $v = trim((string)$row[$f]);
                            if ($f === 'billing_contact_email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) continue;
                            $insertData[$f] = $v === '' ? null : $v;
                        }

                        // If status is anything other than draft, set the submitted timestamp
                        if ($row['status'] !== 'draft') {
                            $insertData['submitted_at'] = date('Y-m-d H:i:s');
                        }

                        // ====================================================
                        // UPSERT LOGIC
                        // Check if a vendor with this domain already exists.
                        // If so, update the existing record instead of creating
                        // a duplicate. Domain match is the key identifier.
                        // ====================================================
                        $existingVendor = null;
                        $isUpdate = false;
                        $vendorDomain = normalizeVendorDomain($row['vendor_domain'] ?? '');  // https://www.acme.com/ -> acme.com
                        if (!empty($vendorDomain)) {
                            $existingVendor = $db->fetchOne(
                                'SELECT id, vendor_tier, additional_information FROM vendor_onboarding_requests WHERE vendor_domain = :domain',
                                [':domain' => $vendorDomain]
                            );
                        }

                        // If a tier is specified with a justification, append a tier change log
                        // to additional_information (same format as the tier change modal)
                        $tierJustification = trim($row['vendor_tier_justification'] ?? '');
                        if (!empty($row['vendor_tier']) && !empty($tierJustification)) {
                            $tierMap = [
                                '' => 'Not Assigned',
                                '1' => 'Tier 1 - Critical (Monthly rescoring)',
                                '2' => 'Tier 2 - Standard (90-day rescoring)',
                                '3' => 'Tier 3 - Low Priority (Annual rescoring)'
                            ];
                            $oldTier = $existingVendor ? ($existingVendor['vendor_tier'] ?? '') : '';
                            $userName = $user['full_name'] ?? $user['username'] ?? 'Unknown User';
                            $logEntry = "\n\n--- Tier Change Log ---\nDate: " . date('m/d/Y, h:i A') . "\nUser: {$userName}\nChanged From: " . ($tierMap[$oldTier] ?? 'Not Assigned') . "\nChanged To: " . ($tierMap[$row['vendor_tier']] ?? 'Unknown') . "\nReason: {$tierJustification}\n-----------------------";

                            // Build the final additional_information with tier log appended
                            $csvAdditionalInfo = trim($row['additional_information'] ?? '');
                            if ($existingVendor) {
                                // For updates: start with existing info, append CSV info (if any), then tier log
                                $base = $existingVendor['additional_information'] ?? '';
                                if (!empty($csvAdditionalInfo)) {
                                    $base = $csvAdditionalInfo;
                                }
                                $insertData['additional_information'] = $base . $logEntry;
                            } else {
                                // For inserts: CSV info + tier log
                                $insertData['additional_information'] = ($csvAdditionalInfo ?: '') . $logEntry;
                            }
                        }

                        if ($existingVendor) {
                            // Update existing record -- don't overwrite created_by
                            $isUpdate = true;
                            $recordId = $existingVendor['id'];
                            unset($insertData['created_by']);
                            $db->update('vendor_onboarding_requests', $insertData, 'id = :id', [':id' => $recordId]);
                        } else {
                            // Insert new record
                            $recordId = $db->insert('vendor_onboarding_requests', $insertData);
                        }

                        // ====================================================
                        // STAKEHOLDER ASSIGNMENT
                        // Look up by username. If stakeholder_username is empty,
                        // default to the user performing the import.
                        // ====================================================
                        $stakeholderMessage = '';
                        $stakeholderUsername = trim($row['stakeholder_username'] ?? '');
                        $stakeholderUserId = null;

                        if (!empty($stakeholderUsername)) {
                            $stakeholderUser = $db->fetchOne(
                                'SELECT id FROM users WHERE username = :username AND is_active = 1',
                                [':username' => $stakeholderUsername]
                            );

                            if ($stakeholderUser) {
                                $stakeholderUserId = $stakeholderUser['id'];
                            } else {
                                $stakeholderMessage = ' (Stakeholder user not found: ' . $stakeholderUsername . ')';
                            }
                        } else {
                            // No stakeholder specified -- default to importing user
                            $stakeholderUserId = $user['id'];
                        }

                        if ($stakeholderUserId) {
                            try {
                                // Check if this stakeholder is already assigned
                                $existingStakeholder = $db->fetchOne(
                                    'SELECT id FROM vendor_onboarding_stakeholders WHERE request_id = :rid AND user_id = :uid',
                                    [':rid' => $recordId, ':uid' => $stakeholderUserId]
                                );
                                // Upsert: a user who is currently an alternate is promoted
                                // (UNIQUE (request_id, user_id) would otherwise leave them
                                // an alternate while the result said "Stakeholder").
                                $db->query(
                                    "INSERT INTO vendor_onboarding_stakeholders (request_id, user_id, role, assigned_by)
                                     VALUES (:rid, :uid, 'stakeholder', :by)
                                     ON DUPLICATE KEY UPDATE role = IF(role = 'alternate', 'stakeholder', role)",
                                    [':rid' => $recordId, ':uid' => $stakeholderUserId, ':by' => $user['id']]
                                );
                                $assignedName = !empty($stakeholderUsername) ? $stakeholderUsername : $user['username'];
                                $stakeholderMessage = ' (Stakeholder: ' . $assignedName . ')';
                            } catch (Exception $e) {
                                $stakeholderMessage = ' (Stakeholder assignment error: ' . $e->getMessage() . ')';
                            }
                        }

                        // ====================================================
                        // ALTERNATE STAKEHOLDERS
                        // ';' (or ',') separated usernames. Additive only: listed
                        // active users with no link to this vendor become
                        // alternates; anyone already linked (stakeholder, owner,
                        // reviewer, existing alternate) is left as they are, so an
                        // import can never demote the stakeholder. A blank cell
                        // changes nothing. Capped per row.
                        // ====================================================
                        $alternateMessage = '';
                        $altCell = trim((string)($row['alternate_stakeholder_usernames'] ?? ''));
                        if ($altCell !== '') {
                            $altNames = array_values(array_unique(array_filter(array_map('trim', preg_split('/[;,]/', $altCell)), 'strlen')));
                            $altAdded = []; $altSkipped = []; $altMissing = [];
                            if (count($altNames) > 25) {
                                $altSkipped[] = 'more than 25 listed, extra ignored';
                                $altNames = array_slice($altNames, 0, 25);
                            }
                            foreach ($altNames as $altName) {
                                $altUser = $db->fetchOne(
                                    'SELECT id FROM users WHERE username = :username AND is_active = 1',
                                    [':username' => $altName]
                                );
                                if (!$altUser) { $altMissing[] = $altName; continue; }
                                $altLink = $db->fetchOne(
                                    'SELECT role FROM vendor_onboarding_stakeholders WHERE request_id = :rid AND user_id = :uid',
                                    [':rid' => $recordId, ':uid' => (int)$altUser['id']]
                                );
                                if ($altLink) {
                                    if ($altLink['role'] !== 'alternate') $altSkipped[] = $altName . ' is already ' . $altLink['role'];
                                    continue;
                                }
                                $db->insert('vendor_onboarding_stakeholders', [
                                    'request_id' => $recordId,
                                    'user_id' => (int)$altUser['id'],
                                    'role' => 'alternate',
                                    'assigned_by' => $user['id']
                                ]);
                                $altAdded[] = $altName;
                                $auth->audit($user['id'], 'vendor_alternate_stakeholder_add', 'vendor_onboarding_requests', (int)$recordId, [
                                    'new' => ['alternate_user_id' => (int)$altUser['id'], 'vendor_name' => $insertData['vendor_name'], 'source' => 'csv_import']
                                ]);
                            }
                            if ($altAdded) $alternateMessage .= ' (Alternates added: ' . implode(', ', $altAdded) . ')';
                            if ($altMissing) $alternateMessage .= ' (Alternate user not found: ' . implode(', ', $altMissing) . ')';
                            if ($altSkipped) $alternateMessage .= ' (Alternates skipped: ' . implode('; ', $altSkipped) . ')';
                        }

                        // ====================================================
                        // CUSTOM ONBOARDING FIELDS
                        // Any "custom:<field_name>" column is written back to the
                        // vendor's existing onboarding assessment response (matched
                        // by question field_name). Update-existing-only: a value with
                        // no matching assessment/question is skipped and reported.
                        // Blank cells are left alone (never wipe existing answers).
                        // ====================================================
                        $customSkippedFields = [];
                        foreach ($row as $colKey => $colVal) {
                            if (strncmp((string)$colKey, 'custom:', 7) !== 0) continue;
                            $fieldName = trim(substr($colKey, 7));
                            $colVal = trim((string)$colVal);
                            if ($fieldName === '' || $colVal === '') continue;
                            if ($vasImport->setCustomOnboardingValue($recordId, $fieldName, $colVal)) {
                                $customWrittenCount++;
                            } else {
                                $customSkippedCount++;
                                $customSkippedFields[] = $fieldName;
                            }
                        }
                        $customMessage = '';
                        if (!empty($customSkippedFields)) {
                            $customMessage = ' (Custom fields skipped — no onboarding assessment/question: '
                                . implode(', ', array_slice($customSkippedFields, 0, 5))
                                . (count($customSkippedFields) > 5 ? '…' : '') . ')';
                        }

                        $actionLabel = $isUpdate ? 'Updated' : 'Imported';
                        $successCount++;
                        if ($isUpdate) { $updateCount++; } else { $createCount++; }
                        $importedVendorIds[] = $recordId;
                        $importResults[] = [
                            'row' => $rowNumber,
                            'vendor' => $row['vendor_name'],
                            'vendor_id' => $recordId,
                            'status' => 'success',
                            'message' => $actionLabel . ' successfully' . $stakeholderMessage . $alternateMessage . $customMessage
                        ];

                    } catch (Exception $e) {
                        $errorCount++;
                        $importResults[] = [
                            'row' => $rowNumber,
                            'vendor' => $row['vendor_name'] ?? 'Unknown',
                            'status' => 'error',
                            'message' => $e->getMessage()
                        ];
                    }
                }

                // Commit the transaction -- everything that didn't throw an exception is saved
                $db->commit();

                // ============================================================
                // AUDIT LOG
                // Record the import in cyber_todo_activities so there's a paper
                // trail. If this fails, we just log the error and move on --
                // the actual import already succeeded.
                // ============================================================
                if ($successCount > 0 && !empty($importedVendorIds)) {
                    try {
                        $importedVendorNames = [];
                        foreach ($importResults as $result) {
                            if ($result['status'] === 'success') {
                                $importedVendorNames[] = $result['vendor'];
                            }
                        }

                        $metadata = json_encode([
                            'vendor_ids' => $importedVendorIds,
                            'vendor_names' => $importedVendorNames,
                            'file_name' => $file['name'],
                            'total_rows' => $rowNumber - 1,
                            'success_count' => $successCount,
                            'created_count' => $createCount,
                            'updated_count' => $updateCount,
                            'error_count' => $errorCount
                        ]);

                        // Build a human-readable description with the first 20 vendor names
                        $description = "Processed {$successCount} vendors ({$createCount} created, {$updateCount} updated) from CSV file: {$file['name']}";
                        if ($errorCount > 0) {
                            $description .= " ({$errorCount} rows failed)";
                        }
                        $description .= "\n\nImported vendors: " . implode(', ', array_slice($importedVendorNames, 0, 20));
                        if (count($importedVendorNames) > 20) {
                            $description .= " and " . (count($importedVendorNames) - 20) . " more...";
                        }

                        $db->query(
                            "INSERT INTO cyber_todo_activities (todo_type, reference_type, reference_id, activity_type, title, description, metadata, status, created_by)
                             VALUES ('vendor_import', 'vendor_onboarding_requests', 0, 'import', :title, :description, :metadata, 'closed', :created_by)",
                            [
                                ':title' => "Vendor Import: {$createCount} created, {$updateCount} updated",
                                ':description' => $description,
                                ':metadata' => $metadata,
                                ':created_by' => $user['id']
                            ]
                        );

                        $auth->audit($user['id'], 'case_create', 'cyber_todo_activities', null, [
                            'new' => [
                                'todo_type' => 'vendor_import',
                                'title' => "Vendor Import: {$createCount} created, {$updateCount} updated",
                                'vendor_count' => $successCount,
                                'created_count' => $createCount,
                                'updated_count' => $updateCount,
                                'error_count' => $errorCount,
                            ]
                        ]);
                    } catch (Exception $e) {
                        error_log('Failed to log vendor import activity: ' . $e->getMessage());
                    }
                }

                $success = "Import completed: {$successCount} records processed ({$createCount} created, {$updateCount} updated)";
                if ($errorCount > 0) {
                    $success .= ", {$errorCount} records failed";
                }
                if ($customWrittenCount > 0 || $customSkippedCount > 0) {
                    $success .= ". Custom fields: {$customWrittenCount} updated";
                    if ($customSkippedCount > 0) {
                        $success .= ", {$customSkippedCount} skipped (no matching onboarding assessment/question)";
                    }
                }

            } catch (Exception $e) {
                // Something went really wrong -- rollback the whole transaction
                $db->rollback();
                $error = 'Import failed: ' . $e->getMessage();
            }

            fclose($handle);
        } else {
            $error = t('vendor-onboarding-import.unable_to_read');
        }
