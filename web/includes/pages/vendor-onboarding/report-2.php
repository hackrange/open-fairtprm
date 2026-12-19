<?php // vendor-onboarding: procurement summary report (part 2). ?>

                            <!-- Vendor Provided Assessment Overview -->
                            <?php if (!empty($certifications) || !empty($assessmentMeta) || !empty($shCategoryScores)): ?>
                            <div style="page-break-before: always;"></div>
                            <div class="proc-avoid-break">
                                <h3 class="proc-section-title"><?php echo e(t('vendor-onboarding.section_vendor_assessment_overview')); ?></h3>

                                <?php if (!empty($certifications)): ?>
                                <h4 class="proc-section-title-sm"><?php echo e(t('vendor-onboarding.section_active_certs')); ?></h4>
                                <table class="proc-table">
                                    <thead><tr><th><?php echo e(t('vendor-onboarding.th_certification')); ?></th><th><?php echo e(t('vendor-onboarding.th_expiration')); ?></th><th><?php echo e(t('vendor-onboarding.label_status')); ?></th><th><?php echo e(t('vendor-onboarding.th_document')); ?></th></tr></thead>
                                    <tbody>
                                        <?php foreach ($certifications as $cert):
                                            $expDate = $cert['certification_expiration_date'] ?? null;
                                            $certStatus = t('vendor-onboarding.unknown'); $certColor = '#6b7280';
                                            if ($expDate) {
                                                $expTs = strtotime($expDate); $now = time(); $daysLeft = ($expTs - $now) / 86400;
                                                if ($daysLeft < 0) { $certStatus = t('vendor-onboarding.cert_expired'); $certColor = '#dc2626'; }
                                                elseif ($daysLeft < 30) { $certStatus = t('vendor-onboarding.cert_expiring_soon'); $certColor = '#d97706'; }
                                                else { $certStatus = t('vendor-onboarding.cert_valid'); $certColor = '#16a34a'; }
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
                                <h4 class="proc-section-title-sm" style="margin-top: 18px;"><?php echo e(t('vendor-onboarding.section_assessment_completion')); ?></h4>
                                <table class="proc-table">
                                    <thead><tr><th><?php echo e(t('vendor-onboarding.th_assessment')); ?></th><th><?php echo e(t('vendor-onboarding.th_completed')); ?></th><th><?php echo e(t('vendor-onboarding.th_sections')); ?></th><th><?php echo e(t('vendor-onboarding.th_questions_answered')); ?></th></tr></thead>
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
                                // Vendor Claims vs. External Evidence (Reality Check Matrix)
                                $domainLabels = [
                                    'tls_crypto'       => t('vendor-onboarding.dl_encryption_tls'),
                                    'network_security' => t('vendor-onboarding.cat_network_security'),
                                    'app_hardening'    => t('vendor-onboarding.dl_app_hardening'),
                                    'email_security'   => t('vendor-onboarding.cat_email_security'),
                                    'vuln_exposure'    => t('vendor-onboarding.dl_vuln_management'),
                                ];
                                $domainEvidence = [];
                                if (!empty($shodanFindings)) {
                                    foreach ($shodanFindings as $f) {
                                        $cat = $f['category'] ?? $f['finding_type'] ?? '';
                                        if (!isset($domainLabels[$cat])) continue;
                                        $type = $f['signal_type'] ?? '';
                                        if (!isset($domainEvidence[$cat])) {
                                            $domainEvidence[$cat] = ['positive' => 0, 'negative' => 0, 'details' => []];
                                        }
                                        if ($type === 'positive') { $domainEvidence[$cat]['positive']++; }
                                        elseif ($type === 'negative') {
                                            $domainEvidence[$cat]['negative']++;
                                            if (count($domainEvidence[$cat]['details']) < 3) {
                                                $detail = trim($f['description'] ?? $f['service_name'] ?? '');
                                                if ($detail !== '') $domainEvidence[$cat]['details'][] = mb_substr($detail, 0, 80);
                                            }
                                        }
                                    }
                                }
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
                                    if (!empty($parts)) $ugRiskSummary = $upguardDisplayName . ': ' . implode(', ', $parts) . ' risks';
                                }
                                $certValid = 0; $certExpired = 0; $certTypes = [];
                                foreach ($certifications as $cert) {
                                    $certTypes[] = $cert['certification_type'] ?? 'Unknown';
                                    $expDate = $cert['certification_expiration_date'] ?? null;
                                    if ($expDate && strtotime($expDate) < time()) { $certExpired++; } else { $certValid++; }
                                }
                                $hasExternalData = !empty($shCategoryScores) || !empty($risks);
                                $hasAnyClaims = !empty($vendorClaims) || !empty($assessmentMeta);
                                ?>

                                <?php if ($hasExternalData || $hasAnyClaims): ?>
                                <h4 class="proc-section-title-sm" style="margin-top: 18px;"><?php echo e(t('vendor-onboarding.section_claims_vs_evidence')); ?></h4>
                                <table class="proc-table" style="font-size: 0.85em;">
                                    <thead>
                                        <tr>
                                            <th style="width: 16%;"><?php echo e(t('vendor-onboarding.th_security_domain')); ?></th>
                                            <th style="width: 10%; text-align: center;"><?php echo e(t('vendor-onboarding.score_suffix')); ?></th>
                                            <th style="width: 26%;"><?php echo e(t('vendor-onboarding.th_external_evidence')); ?></th>
                                            <th style="width: 28%;"><?php echo e(t('vendor-onboarding.th_vendor_claim')); ?></th>
                                            <th style="width: 20%; text-align: center;"><?php echo e(t('vendor-onboarding.th_assessment')); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($domainLabels as $domainKey => $domainLabel):
                                            $score = isset($shCategoryScores[$domainKey]) ? (int)$shCategoryScores[$domainKey] : null;
                                            $evidenceText = '';
                                            if (isset($domainEvidence[$domainKey])) {
                                                $ev = $domainEvidence[$domainKey];
                                                $evidenceParts = [];
                                                if ($ev['negative'] > 0) $evidenceParts[] = $ev['negative'] . ' negative signal' . ($ev['negative'] > 1 ? 's' : '');
                                                if ($ev['positive'] > 0) $evidenceParts[] = $ev['positive'] . ' positive signal' . ($ev['positive'] > 1 ? 's' : '');
                                                $evidenceText = $shodanDisplayName . ': ' . implode(', ', $evidenceParts);
                                                if (!empty($ev['details'])) $evidenceText .= ' — ' . implode('; ', $ev['details']);
                                            }
                                            if ($domainKey === 'vuln_exposure' && !empty($ugRiskSummary)) {
                                                $evidenceText = $evidenceText ? $evidenceText . '. ' . $ugRiskSummary : $ugRiskSummary;
                                            }
                                            if (empty($evidenceText) && $score !== null) {
                                                $evidenceText = $shodanDisplayName . ': Score ' . $score . '/100';
                                            }
                                            $claimText = '(No response)';
                                            $hasPositiveClaim = false;
                                            $isNegative = false;
                                            if (isset($vendorClaims[$domainKey])) {
                                                $claim = $vendorClaims[$domainKey];
                                                $claimParts = [];
                                                if (!empty($claim['answer'])) $claimParts[] = '[Assessment] ' . $claim['answer'];
                                                if (!empty($claim['vsm_answer'])) {
                                                    $vsmLabel = !empty($claim['vsm_source']) ? $claim['vsm_source'] : 'Document';
                                                    $claimParts[] = '[VSM] "' . $claim['vsm_answer'] . '" (' . $vsmLabel . ')';
                                                }
                                                $claimText = !empty($claimParts) ? implode("\n", $claimParts) : '(No response)';
                                                $assessAnswer = strtolower($claim['answer'] ?? '');
                                                $negativeIndicators = ['no', 'n/a', 'none', 'not applicable', 'not implemented', 'false'];
                                                $isNegative = in_array($assessAnswer, $negativeIndicators);
                                                $hasPositiveClaim = (!$isNegative && $assessAnswer !== '' && $assessAnswer !== '(no response)') || !empty($claim['vsm_answer']);
                                            }
                                            $negCount = isset($domainEvidence[$domainKey]) ? $domainEvidence[$domainKey]['negative'] : 0;
                                            $alignIcon = '— No Data'; $alignColor = '#6b7280';
                                            if ($score !== null && isset($vendorClaims[$domainKey])) {
                                                if ($score < 30 && $hasPositiveClaim) { $alignIcon = '&#10007; Contradiction'; $alignColor = '#dc2626'; }
                                                elseif (($score < 50 || $negCount >= 3) && $hasPositiveClaim) { $alignIcon = '&#9888; Discrepancy'; $alignColor = '#d97706'; }
                                                elseif ($score >= 70 && $hasPositiveClaim) { $alignIcon = '&#10003; Aligned'; $alignColor = '#16a34a'; }
                                                elseif ($hasPositiveClaim) { $alignIcon = '&#9888; Partial'; $alignColor = '#d97706'; }
                                                elseif ($isNegative ?? false) { $alignIcon = '&#10003; Acknowledged'; $alignColor = '#6b7280'; }
                                                else { $alignIcon = '— Review'; $alignColor = '#6b7280'; }
                                            } elseif ($score !== null && !isset($vendorClaims[$domainKey])) {
                                                $alignIcon = '— Unverified'; $alignColor = '#6b7280';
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
                                            <td style="font-size: 0.9em; color: #374151;"><?php echo !empty($evidenceText) ? e($evidenceText) : '<span style="color:#9ca3af;">' . e(t('vendor-onboarding.no_data')) . '</span>'; ?></td>
                                            <td style="font-size: 0.9em;"><?php echo nl2br(e($claimText)); ?></td>
                                            <td style="text-align: center; font-weight: 600; color: <?php echo $alignColor; ?>;"><?php echo $alignIcon; ?></td>
                                        </tr>
                                        <?php endforeach; ?>

                                        <!-- Certifications row -->
                                        <tr>
                                            <td style="font-weight: 600;"><?php echo e(t('vendor-onboarding.label_certifications')); ?></td>
                                            <td style="text-align: center;"><span style="color: #9ca3af;">—</span></td>
                                            <td style="font-size: 0.9em; color: #374151;">
                                                <?php if (!empty($certifications)):
                                                    $certParts = [];
                                                    if ($certValid > 0) $certParts[] = $certValid . ' valid';
                                                    if ($certExpired > 0) $certParts[] = $certExpired . ' expired';
                                                    echo e(implode(', ', $certParts) . ' on file');
                                                else: ?>
                                                <span style="color:#9ca3af;"><?php echo e(t('vendor-onboarding.none_on_file')); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="font-size: 0.9em;">
                                                <?php
                                                $certClaimParts = [];
                                                if (isset($vendorClaims['certifications'])) {
                                                    if (!empty($vendorClaims['certifications']['answer'])) $certClaimParts[] = '[Assessment] ' . $vendorClaims['certifications']['answer'];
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
                                                (No response)
                                                <?php endif; ?>
                                            </td>
                                            <td style="text-align: center; font-weight: 600; color: <?php
                                                if (!empty($certifications) && $certExpired > 0 && $certValid > 0) { echo '#d97706;">&#9888; Partial'; }
                                                elseif (!empty($certifications) && $certExpired === 0) { echo '#16a34a;">&#10003; Aligned'; }
                                                elseif (!empty($certifications) && $certValid === 0) { echo '#dc2626;">&#10007; Expired'; }
                                                else { echo '#6b7280;">— No Data'; }
                                            ?></td>
                                        </tr>
                                    </tbody>
                                </table>
                                <div style="margin-top: 6px; font-size: 0.8em; color: #6b7280;">
                                    <strong>Legend:</strong>
                                    <span style="color: #16a34a;">&#10003; Aligned</span> = Score &ge; 70 &amp; positive claim |
                                    <span style="color: #d97706;">&#9888; Discrepancy</span> = Score &lt; 50 &amp; positive claim |
                                    <span style="color: #dc2626;">&#10007; Contradiction</span> = Score &lt; 30 &amp; positive claim |
                                    <span style="color: #6b7280;">— Unverified</span> = No vendor response
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>

                            <!-- Category Scores (Horizontal Bars) -->
                            <?php if (!empty($ugCategoryScores) || !empty($shCategoryScores)): ?>
                            <div class="proc-avoid-break">
                                <h3 class="proc-section-title"><?php echo e(t('vendor-onboarding.category_scores_heading')); ?></h3>
                                <div class="proc-chart-container">
                                    <canvas id="procCategoryChart"></canvas>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Technology Inventory -->
                            <?php if (!empty($technologies)): ?>
                            <div class="proc-avoid-break">
                                <h3 class="proc-section-title"><?php echo e(t('vendor-onboarding.section_tech_inventory')); ?></h3>
                                <?php
                                $techByCategory = [];
                                foreach (array_slice($technologies, 0, 20) as $tech) {
                                    $cat = $tech['technology_category'] ?? 'other';
                                    $techByCategory[$cat][] = $tech;
                                }
                                ?>
                                <div class="proc-tech-grid">
                                    <?php foreach ($techByCategory as $cat => $techs): ?>
                                    <div>
                                        <div class="proc-tech-category"><?php echo e(ucwords(str_replace('_', ' ', $cat))); ?></div>
                                        <?php foreach ($techs as $t): ?>
                                        <div class="proc-tech-item"><?php echo e($t['technology_name']); ?><?php echo !empty($t['technology_version']) ? ' <span style="color:#9ca3af;">v' . e($t['technology_version']) . '</span>' : ''; ?></div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Footer -->
                            <div class="proc-report-footer">
                                <?php echo e(t('vendor-onboarding.footer_confidential_prefix')); ?> <?php echo e($reportDate); ?> <?php echo e(t('vendor-onboarding.footer_generated_suffix')); ?><br>
                                <?php echo e(t('vendor-onboarding.footer_nist_disclaimer')); ?>
                            </div>
