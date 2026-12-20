<?php
// vendor-srs-details.php: Action: change the vendor tier (justification required). Included in place; runs in the
// page's scope.
        // Tier update -- changes how often this vendor gets rescored.
        // We log every tier change into the additional_information field
        // so there's an audit trail. Compliance people love audit trails.
        $newTier = $_POST['new_tier'] ?? '';
        $justification = trim($_POST['tier_justification'] ?? '');
        $oldTier = $vendor['vendor_tier'] ?? '';

        if (!in_array($newTier, ['', '1', '2', '3'])) {
            $error = t('vendor-srs-details.err_invalid_tier');
        } elseif (empty($justification)) {
            $error = t('vendor-srs-details.err_tier_justification_required');
        } else {
            // Build tier change log entry
            $currentDate = date('m/d/Y, h:i A');
            $userName = $user['full_name'] ?? $user['username'] ?? 'Unknown User';

            $tierMap = [
                '' => 'Not Assigned',
                '1' => 'Tier 1 - Critical (Monthly rescoring)',
                '2' => 'Tier 2 - Standard (90-day rescoring)',
                '3' => 'Tier 3 - Low Priority (Annual rescoring)'
            ];

            $oldTierText = $tierMap[$oldTier] ?? 'Unknown';
            $newTierText = $tierMap[$newTier] ?? 'Unknown';

            $logEntry = "\n\n--- Tier Change Log ---\nDate: {$currentDate}\nUser: {$userName}\nChanged From: {$oldTierText}\nChanged To: {$newTierText}\nReason: {$justification}\n-----------------------";

            // Get current additional_information and append log
            $currentAdditionalInfo = $vendor['additional_information'] ?? '';
            $newAdditionalInfo = $currentAdditionalInfo . $logEntry;

            // Update vendor tier and additional information
            try {
                $db->update('vendor_onboarding_requests', [
                    'vendor_tier' => $newTier === '' ? null : $newTier,
                    'additional_information' => $newAdditionalInfo
                ], 'id = :id', [':id' => $vendorId]);

                $auth->audit($user['id'], 'vendor_tier_update', 'vendor_onboarding_requests', $vendorId, [
                    'old' => ['vendor_tier' => $oldTier],
                    'new' => ['vendor_tier' => $newTier, 'justification' => $justification]
                ]);
                $success = t('vendor-srs-details.success_tier_updated');

                // Refresh vendor data
                $vendor = $db->fetchOne(
                    'SELECT * FROM vendor_onboarding_requests WHERE id = :id',
                    [':id' => $vendorId]
                );
            } catch (Exception $e) {
                error_log('Failed to update vendor tier: ' . $e->getMessage());
                $error = t('vendor-srs-details.err_tier_update_failed');
            }
        }
