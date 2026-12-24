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
            // Completed assessments and certificates fill what is still empty
            $evidence = new FairEvidence($db, (int)$vendorOnboarding['id']);
            $isoCertificate = $evidence->isoCertificate();
            foreach ($evidence->fields() as $field => $value) {
                if (empty($analysis[$field])) $analysis[$field] = $value;
            }
            // A certificate that ran out lowers nothing any more
            if ($isoCertificate['state'] === 'valid') $analysis['iso_27001_certified'] = 1;
            elseif ($isoCertificate['state'] === 'expired') $analysis['iso_27001_certified'] = 0;
        }
    }

    // Counts nobody has saved on this form since it tells 0 from "not answered": the form asks again
    if (!$db->fetchOne("SELECT id FROM fair_analysis_versions WHERE analysis_id = :a AND event IN ('created', 'edited', 'imported') LIMIT 1", [':a' => $analysisId])) {
        foreach (['pii_record_count', 'spii_record_count', 'sox_record_count'] as $f) {
            if (empty($analysis[$f])) $analysis[$f] = null;
        }
    }
}
