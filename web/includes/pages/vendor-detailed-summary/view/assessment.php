<?php /*
   vendor-detailed-summary.php: Vendor provided assessment overview. Included in place; runs in the page's scope.
*/ ?>
    <!-- Vendor Provided Assessment Overview -->
    <?php if ($showVendorEvidence && (!empty($certifications) || !empty($assessmentMeta) || !empty($shCategoryScores))): ?>
    <div class="avoid-break">
        <h3 class="section-title" style="page-break-before: always;"><?php echo e(t('vendor-detailed-summary.vendor_provided_overview')); ?></h3>

        <?php if (!empty($certifications)): ?>
        <h4 class="section-title-sm"><?php echo e(t('vendor-detailed-summary.active_certifications')); ?></h4>
        <table class="risk-table">
            <thead>
                <tr><th><?php echo e(t('vendor-detailed-summary.col_certification')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_expiration')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_status')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_document')); ?></th></tr>
            </thead>
            <tbody>
                <?php foreach ($certifications as $cert):
                    $expDate = $cert['certification_expiration_date'] ?? null;
                    $certStatus = t('vendor-detailed-summary.cert_unknown');
                    $certColor = '#6b7280';
                    if ($expDate) {
                        $expTs = strtotime($expDate);
                        $now = time();
                        $daysLeft = ($expTs - $now) / 86400;
                        if ($daysLeft < 0) {
                            $certStatus = t('vendor-detailed-summary.cert_expired');
                            $certColor = '#dc2626';
                        } elseif ($daysLeft < 30) {
                            $certStatus = t('vendor-detailed-summary.cert_expiring_soon');
                            $certColor = '#d97706';
                        } else {
                            $certStatus = t('vendor-detailed-summary.cert_valid');
                            $certColor = '#16a34a';
                        }
                    }
                ?>
                <tr>
                    <td><?php echo e($cert['certification_type'] ?? 'N/A'); ?></td>
                    <td><?php echo $expDate ? date('M j, Y', strtotime($expDate)) : 'N/A'; ?></td>
                    <td><span style="color: <?php echo $certColor; ?>; font-weight: 600;"><?php echo $certStatus; ?></span></td>
                    <td><?php echo e($cert['original_filename'] ?? '—'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <?php if (!empty($assessmentMeta)): ?>
        <h4 class="section-title-sm" style="margin-top: 18px;"><?php echo e(t('vendor-detailed-summary.assessment_completion_summary')); ?></h4>
        <table class="risk-table">
            <thead>
                <tr><th><?php echo e(t('vendor-detailed-summary.col_assessment')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_completed')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_sections')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_questions_answered')); ?></th></tr>
            </thead>
            <tbody>
                <?php foreach ($assessmentMeta as $am): ?>
                <tr>
                    <td><?php echo e($am['template_name']); ?></td>
                    <td><?php echo date('M j, Y', strtotime($am['completed_at'])); ?></td>
                    <td><?php echo (int)$am['sections']; ?></td>
                    <td><?php echo (int)$am['answered']; ?> / <?php echo (int)$am['total']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <?php
        // --- Vendor Claims vs. External Evidence (Reality Check Matrix) ---
        $domainLabels = [
            'tls_crypto'       => t('vendor-detailed-summary.domain_encryption_tls'),
            'network_security' => t('vendor-detailed-summary.domain_network_security'),
            'app_hardening'    => t('vendor-detailed-summary.domain_app_hardening'),
            'email_security'   => t('vendor-detailed-summary.domain_email_security'),
            'vuln_exposure'    => t('vendor-detailed-summary.domain_vuln_exposure'),
        ];

        // Build external evidence summaries per domain from Shodan findings (exclude waived)
        $domainEvidence = [];
        if (!empty($shodanFindings)) {
            foreach ($shodanFindings as $f) {
                $cat = $f['category'] ?? $f['finding_type'] ?? '';
                if (!isset($domainLabels[$cat])) continue;
                $waiverKey = ($f['service_name'] ?? '') . ':' . ($f['subdomain'] ?? '');
                if (isset($shodanWaiverLookup[$waiverKey])) continue;
                $type = $f['signal_type'] ?? '';
                if (!isset($domainEvidence[$cat])) {
                    $domainEvidence[$cat] = ['positive' => 0, 'negative' => 0, 'details' => []];
                }
                if ($type === 'positive') {
                    $domainEvidence[$cat]['positive']++;
                } elseif ($type === 'negative') {
                    $domainEvidence[$cat]['negative']++;
                    if (count($domainEvidence[$cat]['details']) < 3) {
                        $detail = trim($f['description'] ?? $f['service_name'] ?? '');
                        if ($detail !== '') {
                            $domainEvidence[$cat]['details'][] = mb_substr($detail, 0, 80);
                        }
                    }
                }
            }
        }

        // UpGuard risk summary for vuln_exposure
        $ugRiskSummary = '';
        if (!empty($risks)) {
            $sevCounts = ['critical' => 0, 'high' => 0];
            foreach ($risks as $r) {
                $sev = strtolower($r['severity'] ?? '');
                if (isset($sevCounts[$sev])) $sevCounts[$sev]++;
            }
            $parts = [];
            if ($sevCounts['critical'] > 0) $parts[] = $sevCounts['critical'] . ' critical';
            if ($sevCounts['high'] > 0) $parts[] = $sevCounts['high'] . ' high';
            if (!empty($parts)) $ugRiskSummary = $upguardName . ': ' . implode(', ', $parts) . ' risks';
        }

        // Certifications summary for the matrix
        $certValid = 0;
        $certExpired = 0;
        $certTypes = [];
        foreach ($certifications as $cert) {
            $certTypes[] = $cert['certification_type'] ?? 'Unknown';
            $expDate = $cert['certification_expiration_date'] ?? null;
            if ($expDate && strtotime($expDate) < time()) {
                $certExpired++;
            } else {
                $certValid++;
            }
        }

        $hasExternalData = !empty($shCategoryScores) || !empty($risks);
        $hasAnyClaims = !empty($vendorClaims) || !empty($assessmentMeta);
        ?>

        <?php if ($hasExternalData || $hasAnyClaims): ?>
        <h4 class="section-title-sm" style="margin-top: 18px;"><?php echo e(t('vendor-detailed-summary.claims_vs_evidence')); ?></h4>
        <table class="risk-table" style="font-size: 0.85em;">
            <thead>
                <tr>
                    <th style="width: 16%;"><?php echo e(t('vendor-detailed-summary.col_security_domain')); ?></th>
                    <th style="width: 10%; text-align: center;"><?php echo e(t('vendor-detailed-summary.col_score')); ?></th>
                    <th style="width: 26%;"><?php echo e(t('vendor-detailed-summary.col_external_evidence')); ?></th>
                    <th style="width: 28%;"><?php echo e(t('vendor-detailed-summary.col_vendor_claim')); ?></th>
                    <th style="width: 20%; text-align: center;"><?php echo e(t('vendor-detailed-summary.col_assessment')); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($domainLabels as $domainKey => $domainLabel):
                    $score = isset($shCategoryScores[$domainKey]) ? (int)$shCategoryScores[$domainKey] : null;

                    // Build external evidence text
                    $evidenceText = '';
                    if (isset($domainEvidence[$domainKey])) {
                        $ev = $domainEvidence[$domainKey];
                        $evidenceParts = [];
                        if ($ev['negative'] > 0) $evidenceParts[] = $ev['negative'] . ' negative signal' . ($ev['negative'] > 1 ? 's' : '');
                        if ($ev['positive'] > 0) $evidenceParts[] = $ev['positive'] . ' positive signal' . ($ev['positive'] > 1 ? 's' : '');
                        $evidenceText = $shodanName . ': ' . implode(', ', $evidenceParts);
                        if (!empty($ev['details'])) {
                            $evidenceText .= ' — ' . implode('; ', $ev['details']);
                        }
                    }
                    // Add UpGuard risk data for vuln_exposure
                    if ($domainKey === 'vuln_exposure' && !empty($ugRiskSummary)) {
                        $evidenceText = $evidenceText ? $evidenceText . '. ' . $ugRiskSummary : $ugRiskSummary;
                    }
                    if (empty($evidenceText) && $score !== null) {
                        $evidenceText = $shodanName . ': Score ' . $score . '/100';
                    }

                    // Vendor claim — combine Assessment + VSM sources
                    $claimText = t('vendor-detailed-summary.claim_no_response');
                    $hasPositiveClaim = false;
                    $isNegative = false;
                    if (isset($vendorClaims[$domainKey])) {
                        $claim = $vendorClaims[$domainKey];
                        $claimParts = [];

                        // Assessment-sourced claim
                        if (!empty($claim['answer'])) {
                            $claimParts[] = '[Assessment] ' . $claim['answer'];
                        }
                        // VSM-sourced claim
                        if (!empty($claim['vsm_answer'])) {
                            $vsmLabel = !empty($claim['vsm_source']) ? $claim['vsm_source'] : 'Document';
                            $claimParts[] = '[VSM] "' . $claim['vsm_answer'] . '" (' . $vsmLabel . ')';
                        }

                        $claimText = !empty($claimParts) ? implode("\n", $claimParts) : t('vendor-detailed-summary.claim_no_response');

                        // Determine if positive claim exists (from either source)
                        $assessAnswer = strtolower($claim['answer'] ?? '');
                        $negativeIndicators = ['no', 'n/a', 'none', 'not applicable', 'not implemented', 'false'];
                        $isNegative = in_array($assessAnswer, $negativeIndicators);
                        $hasPositiveClaim = (!$isNegative && $assessAnswer !== '' && $assessAnswer !== '(no response)')
                                         || !empty($claim['vsm_answer']);
                    }

                    // Alignment assessment — considers score + negative evidence count
                    $negCount = isset($domainEvidence[$domainKey]) ? $domainEvidence[$domainKey]['negative'] : 0;
                    $alignIcon = t('vendor-detailed-summary.align_no_data');
                    $alignColor = '#6b7280';
                    if ($score !== null && isset($vendorClaims[$domainKey])) {
                        if ($score < 30 && $hasPositiveClaim) {
                            $alignIcon = t('vendor-detailed-summary.align_contradiction');
                            $alignColor = '#dc2626';
                        } elseif (($score < 50 || $negCount >= 3) && $hasPositiveClaim) {
                            $alignIcon = t('vendor-detailed-summary.align_discrepancy');
                            $alignColor = '#d97706';
                        } elseif ($score >= 70 && $hasPositiveClaim) {
                            $alignIcon = t('vendor-detailed-summary.align_aligned');
                            $alignColor = '#16a34a';
                        } elseif ($hasPositiveClaim) {
                            $alignIcon = t('vendor-detailed-summary.align_partial');
                            $alignColor = '#d97706';
                        } elseif ($isNegative ?? false) {
                            $alignIcon = t('vendor-detailed-summary.align_acknowledged');
                            $alignColor = '#6b7280';
                        } else {
                            $alignIcon = t('vendor-detailed-summary.align_review');
                            $alignColor = '#6b7280';
                        }
                    } elseif ($score !== null && !isset($vendorClaims[$domainKey])) {
                        $alignIcon = t('vendor-detailed-summary.align_unverified');
                        $alignColor = '#6b7280';
                    }
                ?>
                <tr>
                    <td style="font-weight: 600;"><?php echo $domainLabel; ?></td>
                    <td style="text-align: center;">
                        <?php if ($score !== null): ?>
                        <span style="font-weight: 700; color: <?php echo $score >= 70 ? '#16a34a' : ($score >= 50 ? '#d97706' : '#dc2626'); ?>;"><?php echo $score; ?>/100</span>
                        <?php else: ?>
                        <span style="color: #9ca3af;">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size: 0.9em; color: #374151;"><?php echo !empty($evidenceText) ? e($evidenceText) : '<span style="color:#9ca3af;">No data</span>'; ?></td>
                    <td style="font-size: 0.9em;"><?php echo nl2br(e($claimText)); ?></td>
                    <td style="text-align: center; font-weight: 600; color: <?php echo $alignColor; ?>;"><?php echo $alignIcon; ?></td>
                </tr>
                <?php endforeach; ?>

                <!-- Certifications row -->
                <tr>
                    <td style="font-weight: 600;"><?php echo e(t('vendor-detailed-summary.certifications')); ?></td>
                    <td style="text-align: center;"><span style="color: #9ca3af;">—</span></td>
                    <td style="font-size: 0.9em; color: #374151;">
                        <?php if (!empty($certifications)):
                            $certParts = [];
                            if ($certValid > 0) $certParts[] = $certValid . ' valid';
                            if ($certExpired > 0) $certParts[] = $certExpired . ' expired';
                            echo e(implode(', ', $certParts) . ' on file');
                        else: ?>
                        <span style="color:#9ca3af;"><?php echo e(t('vendor-detailed-summary.none_on_file')); ?></span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size: 0.9em;">
                        <?php
                        $certClaimParts = [];
                        if (isset($vendorClaims['certifications'])) {
                            if (!empty($vendorClaims['certifications']['answer'])) {
                                $certClaimParts[] = '[Assessment] ' . $vendorClaims['certifications']['answer'];
                            }
                            if (!empty($vendorClaims['certifications']['vsm_answer'])) {
                                $vsmSrc = $vendorClaims['certifications']['vsm_source'] ?? 'Document';
                                $certClaimParts[] = '[VSM] "' . $vendorClaims['certifications']['vsm_answer'] . '" (' . $vsmSrc . ')';
                            }
                        }
                        if (!empty($certClaimParts)):
                            echo nl2br(e(implode("\n", $certClaimParts)));
                        elseif (!empty($certTypes)):
                            echo e(implode(', ', array_slice($certTypes, 0, 3)) . ' provided');
                        else: ?>
                        <?php echo e(t('vendor-detailed-summary.no_response')); ?>
                        <?php endif; ?>
                    </td>
                    <td style="text-align: center; font-weight: 600; color: <?php
                        if (!empty($certifications) && $certExpired > 0 && $certValid > 0) {
                            echo '#d97706;">&#9888; Partial';
                        } elseif (!empty($certifications) && $certExpired === 0) {
                            echo '#16a34a;">&#10003; Aligned';
                        } elseif (!empty($certifications) && $certValid === 0) {
                            echo '#dc2626;">&#10007; Expired';
                        } else {
                            echo '#6b7280;">— No Data';
                        }
                    ?></td>
                </tr>
            </tbody>
        </table>

        <div style="margin-top: 6px; font-size: 0.8em; color: #6b7280;">
            <strong><?php echo e(t('vendor-detailed-summary.legend')); ?></strong>
            <?php echo t('vendor-detailed-summary.legend_body'); ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

