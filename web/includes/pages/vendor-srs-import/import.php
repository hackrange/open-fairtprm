<?php
// vendor-srs-import.php: The CSV import (CSRF checked): file checks, row validation and updating the matching vendors,
// in one transaction. Included in place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    // First things first: CSRF check to prevent shenanigans
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('vendor-srs-import.err_invalid_request');
    } else {
        $file = $_FILES['csv_file'];

        // Validate file
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = t('vendor-srs-import.err_upload');
        } elseif ($file['size'] > 10485760) { // 10MB limit
            $error = t('vendor-srs-import.err_too_large');
        } elseif (!in_array(pathinfo($file['name'], PATHINFO_EXTENSION), ['csv', 'txt'])) {
            $error = t('vendor-srs-import.err_invalid_type');
        } else {
            // Alright, the file checks out -- let's crack it open and see what we've got
            $handle = fopen($file['tmp_name'], 'r');

            // Read the header row. An empty file gives false and a blank first line gives [null]; neither is a CSV.
            $headers = $handle !== false ? fgetcsv($handle, 0, ',', '"', '\\') : false;
            if ($handle !== false && (!is_array($headers) || !array_filter($headers, fn($h) => trim((string)$h) !== ''))) {
                fclose($handle);
                $handle = false;
            }

            if ($handle !== false) {
                // Normalize headers to lowercase
                $headers = array_map('strtolower', array_map('trim', $headers));

                $rowNumber = 1;
                $successCount = 0;
                $errorCount = 0;

                // Tier values: 1, 2, 3, or empty (to clear the tier). That's it.
                // No tier 4, no tier "potato", just 1-2-3 or nothing.
                $validTiers = ['1', '2', '3', ''];

                // Wrap everything in a transaction -- if row 87 out of 200 blows up,
                // we don't want the first 86 to be committed with the rest abandoned
                $db->beginTransaction();

                try {
                    while (($data = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                        $rowNumber++;

                        // Skip empty rows
                        if (empty(array_filter($data))) {
                            continue;
                        }

                        try {
                            // Combine headers with data
                            if (count($headers) !== count($data)) {
                                throw new Exception('Column count mismatch. Expected ' . count($headers) . ' columns, got ' . count($data));
                            }
                            $row = array_combine($headers, $data);

                            // Get values
                            $id = !empty($row['id']) ? intval($row['id']) : null;
                            $vendorName = trim($row['vendor_name'] ?? '');
                            $vendorDomain = trim($row['vendor_domain'] ?? '');
                            $vendorTier = trim($row['vendor_tier'] ?? '');

                            // Validate tier
                            if (!empty($vendorTier) && !in_array($vendorTier, $validTiers)) {
                                throw new Exception("Invalid tier value: '{$vendorTier}'. Must be 1, 2, 3, or empty.");
                            }

                            // Find existing vendor
                            $existingVendor = null;

                            if ($id) {
                                // Try to find by ID first
                                $existingVendor = $db->fetchOne(
                                    'SELECT id, vendor_name, vendor_domain, vendor_tier, last_srs_score_at FROM vendor_onboarding_requests WHERE id = :id',
                                    [':id' => $id]
                                );
                            }

                            if (!$existingVendor && !empty($vendorName)) {
                                // Try to find by exact vendor name match
                                $existingVendor = $db->fetchOne(
                                    'SELECT id, vendor_name, vendor_domain, vendor_tier, last_srs_score_at FROM vendor_onboarding_requests WHERE vendor_name = :name',
                                    [':name' => $vendorName]
                                );
                            }

                            if (!$existingVendor && !empty($vendorDomain)) {
                                // Try to find by domain
                                $existingVendor = $db->fetchOne(
                                    'SELECT id, vendor_name, vendor_domain, vendor_tier, last_srs_score_at FROM vendor_onboarding_requests WHERE vendor_domain = :domain',
                                    [':domain' => $vendorDomain]
                                );
                            }

                            if (!$existingVendor) {
                                throw new Exception("Vendor not found. Provide a valid ID, vendor name, or domain.");
                            }

                            // Build update data
                            $updateData = [];

                            // Update domain if provided and different
                            if (!empty($vendorDomain) && $vendorDomain !== $existingVendor['vendor_domain']) {
                                $updateData['vendor_domain'] = $vendorDomain;
                            }

                            // Update tier
                            if ($vendorTier !== '' && $vendorTier !== $existingVendor['vendor_tier']) {
                                $updateData['vendor_tier'] = $vendorTier ?: null;
                            } elseif ($vendorTier === '' && !empty($existingVendor['vendor_tier'])) {
                                // Clear tier if empty string provided
                                $updateData['vendor_tier'] = null;
                            }

                            // Stagger SRS assessment dates to prevent thundering herd.
                            // When assigning a tier to a vendor that has never been scored,
                            // set last_srs_score_at to a random date within the tier interval
                            // so vendors become due for rescoring at naturally staggered times.
                            if (!empty($vendorTier) && empty($existingVendor['last_srs_score_at'])) {
                                $tierDays = match($vendorTier) {
                                    '1' => 30, '2' => 90, '3' => 365, default => 90
                                };
                                $randomDaysAgo = rand(1, $tierDays);
                                $updateData['last_srs_score_at'] = date('Y-m-d H:i:s', strtotime("-{$randomDaysAgo} days"));
                            }

                            if (empty($updateData)) {
                                $importResults[] = [
                                    'row' => $rowNumber,
                                    'vendor' => $existingVendor['vendor_name'],
                                    'status' => 'skipped',
                                    'message' => 'No changes needed'
                                ];
                                continue;
                            }

                            // Update the vendor
                            $db->update(
                                'vendor_onboarding_requests',
                                $updateData,
                                'id = :id',
                                [':id' => $existingVendor['id']]
                            );

                            $successCount++;
                            $changes = [];
                            if (isset($updateData['vendor_domain'])) {
                                $changes[] = "domain set to '{$updateData['vendor_domain']}'";
                            }
                            if (array_key_exists('vendor_tier', $updateData)) {
                                $tierLabel = $updateData['vendor_tier'] ? "Tier {$updateData['vendor_tier']}" : "unassigned";
                                $changes[] = "tier set to {$tierLabel}";
                            }

                            $importResults[] = [
                                'row' => $rowNumber,
                                'vendor' => $existingVendor['vendor_name'],
                                'status' => 'success',
                                'message' => 'Updated: ' . implode(', ', $changes)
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

                    $db->commit();

                    $auth->audit($user['id'], 'vendor_srs_import', 'vendor_onboarding_requests', null, [
                        'new' => ['updated' => $successCount, 'errors' => $errorCount]
                    ]);

                    $success = "Import completed: {$successCount} records updated successfully";
                    if ($errorCount > 0) {
                        $success .= ", {$errorCount} records failed";
                    }

                } catch (Exception $e) {
                    $db->rollback();
                    $error = 'Import failed: ' . $e->getMessage();
                }

                fclose($handle);
            } else {
                $error = t('vendor-srs-import.err_unreadable');
            }
        }
    }
}
