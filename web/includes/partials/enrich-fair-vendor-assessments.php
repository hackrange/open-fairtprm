<?php
// api/enrich-fair-vendor.php: Step 5: completed assessments and the ISO 27001 certificate as FAIR fields, read by
// FairEvidence like the prefill of the page itself. Included in place; runs in the page's scope.
        $evidence = new FairEvidence($db, $vendorId);
        $data['has_valid_iso_27001'] = $evidence->isoCertificate()['state'] === 'valid';
        $data['iso_certificate'] = $evidence->isoCertificate();
        $data['iso_note'] = FairEvidence::isoNote($data['iso_certificate']);
        // The answers themselves only for someone who may read assessments
        if (hasPermission('assessment.read') || $acl->hasGroup(['administrator', 'cyber_tprm'])) {
            foreach ($evidence->fields() as $field => $value) {
                if (empty($data[$field])) $data[$field] = $value;
            }
            if (($summary = $evidence->summary()) !== '') {
                $data['security_questionnaire'] = ($data['security_questionnaire'] ?? '') . $summary;
                $data['vendor_risk_assessment'] = ($data['vendor_risk_assessment'] ?? '') . "\n\n" . $summary;
            }
        }
