<?php
// fair-analysis.php: New analysis from a vendor: prefill from onboarding, SRS, COI and assessments. Included in place;
// runs in the page's scope.
if ($onboardingId > 0 && !$analysisId) {
    $acl = ACL::getInstance();
    $canCreateFromOnboarding = $acl->hasGroup(['administrator', 'cyber_tprm', 'legal']);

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
                // A stored 0 may mean "never answered" (the default of earlier versions): the form asks for it
                'pii_record_count' => $onboardingSource['pii_record_count'] ?: null,
                'spii_record_count' => $onboardingSource['spii_record_count'] ?: null,
                'sox_record_count' => $onboardingSource['sox_record_count'] ?: null,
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
            // Completed assessments and certificates
            $evidence = new FairEvidence($db, $onboardingId);
            $isoCertificate = $evidence->isoCertificate();
            $analysis['iso_27001_certified'] = $isoCertificate['state'] === 'valid' ? 1 : 0;
            foreach ($evidence->fields() as $field => $value) {
                if (empty($analysis[$field])) $analysis[$field] = $value;
            }
            if ($evidence->storesOurData()) $analysis['_show_data_warning'] = true;
            if (($summary = $evidence->summary()) !== '') {
                $analysis['vendor_risk_assessment'] = ($analysis['vendor_risk_assessment'] ?? '') . "\n\n" . $summary;
            }
        }
    }
}
