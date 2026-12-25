<?php /*
   vendor-detailed-summary.php: Action bar, header, vendor, scores, NIST CSF, trend, severity, AI sections, findings,
   FAIR. Included in place; runs in the page's scope.
*/ ?>
    <!-- Action Bar (screen only) -->
    <div class="action-bar no-print">
        <a href="<?php echo $isStakeholderAccess ? 'vendor-onboarding.php?id=' . $vendorId . '&tab=score' : 'vendor-srs-details.php?id=' . $vendorId; ?>" class="btn btn-secondary"><?php echo e(t('vendor-detailed-summary.back_to_details')); ?></a>
        <?php if ($aiEnabled && !$isStakeholderAccess): ?>
        <button type="button" class="btn btn-primary" id="generateAiBtn">
            <?php echo e(t('vendor-detailed-summary.generate_commentary')); ?>
        </button>
        <?php endif; ?>
        <button type="button" class="btn btn-secondary" id="printBtn"><?php echo e(t('vendor-detailed-summary.print_save_pdf')); ?></button>
    </div>

    <!-- Report Header -->
    <div class="report-header">
        <img src="<?php echo e($logoUrl); ?>" alt="<?php echo e(t('vendor-detailed-summary.logo_alt')); ?>" class="logo">
        <div class="report-info">
            <h1><?php echo e(t('vendor-detailed-summary.report_heading')); ?></h1>
            <div class="subtitle"><?php echo e($vendor['vendor_name']); ?> | <?php echo e($vendor['vendor_domain'] ?? 'No domain'); ?></div>
            <p><?php echo e($reportDate); ?> at <?php echo e($reportTime); ?> | Confidential</p>
        </div>
    </div>

    <!-- Vendor Information -->
    <div class="vendor-bar">
        <h2><?php echo e($vendor['vendor_name']); ?></h2>
        <div class="sub"><?php echo e($vendor['vendor_domain'] ?? 'No domain specified'); ?></div>
    </div>

    <div class="info-grid">
        <div class="info-item">
            <div class="label"><?php echo e(t('vendor-detailed-summary.label_vendor_type')); ?></div>
            <div class="value"><?php echo e($vendor['vendor_type'] ?? 'Not set'); ?></div>
        </div>
        <div class="info-item">
            <div class="label"><?php echo e(t('vendor-detailed-summary.label_tier')); ?></div>
            <div class="value"><?php echo $vendor['vendor_tier'] ? 'Tier ' . e($vendor['vendor_tier']) : 'Not tiered'; ?></div>
        </div>
        <div class="info-item">
            <div class="label"><?php echo e(t('vendor-detailed-summary.label_status')); ?></div>
            <div class="value"><?php echo e(ucfirst(str_replace('_', ' ', $vendor['status'] ?? 'Unknown'))); ?></div>
        </div>
        <div class="info-item">
            <div class="label"><?php echo e(t('vendor-detailed-summary.label_assessments')); ?></div>
            <div class="value"><?php echo $assessmentCount; ?> <?php echo e(t('vendor-detailed-summary.completed_suffix')); ?></div>
        </div>
        <div class="info-item">
            <div class="label"><?php echo e(t('vendor-detailed-summary.label_technologies')); ?></div>
            <div class="value"><?php echo count($technologies); ?> <?php echo e(t('vendor-detailed-summary.detected_suffix')); ?></div>
        </div>
    </div>

    <!-- Score Overview -->
    <h3 class="section-title"><?php echo e(t('vendor-detailed-summary.score_overview')); ?></h3>
    <div class="score-grid">
        <?php if ($latestScore): ?>
        <div class="score-card">
            <div class="source"><?php echo e($upguardName); ?></div>
            <div class="score-value"><?php echo displayUgScore(intval($latestScore['score']), $upguardDisplayMode, $upguardMaxScore); ?></div>
            <div class="grade" style="background: <?php echo gradeClass($ugGrade); ?>"><?php echo $ugGrade; ?></div>
            <div class="scored-date"><?php echo e(t('vendor-detailed-summary.scored_prefix')); ?> <?php echo date('M j, Y', strtotime($latestScore['scored_at'])); ?></div>
        </div>
        <?php elseif ($srsService->isAvailable()): ?>
        <div class="score-card"><div class="source"><?php echo e($upguardName); ?></div><div class="ai-placeholder"><?php echo e(t('vendor-detailed-summary.no_score_available')); ?></div></div>
        <?php endif; ?>

        <?php if ($shodanLatestScore): ?>
        <div class="score-card">
            <div class="source"><?php echo e($shodanName); ?></div>
            <?php if ($shGrade !== null): ?>
            <div class="score-value"><?php echo intval($shodanLatestScore['score']); ?>%</div>
            <div class="grade" style="background: <?php echo gradeClass($shGrade); ?>"><?php echo $shGrade; ?></div>
            <?php else: ?>
            <div class="score-value" style="font-size: 14px;"><?php echo e(t('vendor-srs-details.not_enough')); ?></div>
            <div class="scored-date"><?php echo e(t('vendor-srs-details.checked_share', (int)$shodanLatestScore['coverage'])); ?></div>
            <?php endif; ?>
            <div class="scored-date"><?php echo e(t('vendor-detailed-summary.scored_prefix')); ?> <?php echo date('M j, Y', strtotime($shodanLatestScore['scored_at'])); ?></div>
        </div>
        <?php elseif ((string)getAppConfig('shodan_enabled', '0') === '1'): ?>
        <div class="score-card"><div class="source"><?php echo e($shodanName); ?></div><div class="ai-placeholder"><?php echo e(t('vendor-detailed-summary.no_score_available')); ?></div></div>
        <?php endif; ?>

        <div class="score-card">
            <div class="source"><?php echo e(t('vendor-detailed-summary.combined_score')); ?></div>
            <?php if ($combinedScore['score'] !== null): ?>
            <div class="score-value"><?php echo $combinedScore['score']; ?>%</div>
            <div class="grade" style="background: <?php echo gradeClass($combinedScore['grade']); ?>"><?php echo $combinedScore['grade']; ?></div>
            <div class="scored-date"><?php echo $combinedScore['source_count']; ?> <?php echo e(t('vendor-detailed-summary.source_suffix')); ?></div>
            <?php else: ?>
            <div class="ai-placeholder"><?php echo e(t('vendor-detailed-summary.no_scores_available')); ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- NIST CSF 2.0 Analysis -->
    <h3 class="section-title" style="page-break-before: always;"><?php echo e(t('vendor-detailed-summary.nist_framework_analysis')); ?></h3>

    <div class="chart-row avoid-break">
        <div class="chart-half">
            <canvas id="nistRadarChart"></canvas>
        </div>
        <div class="chart-half">
            <table>
                <thead>
                    <tr><th><?php echo e(t('vendor-detailed-summary.col_nist_function')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_score')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_key_data_sources')); ?></th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong><?php echo e(t('vendor-detailed-summary.nist_identify')); ?></strong></td>
                        <td>
                            <div class="score-bar">
                                <span><?php echo $nistScores['Identify']; ?></span>
                                <div class="score-bar-bg"><div class="score-bar-fill" style="width: <?php echo $nistScores['Identify']; ?>%"></div></div>
                            </div>
                        </td>
                        <td>Techs: <?php echo count($technologies); ?>, FAIR: <?php echo $fairAnalysis ? 'Yes' : 'No'; ?>, Tier: <?php echo $vendor['vendor_tier'] ?? 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php echo e(t('vendor-detailed-summary.nist_protect')); ?></strong></td>
                        <td>
                            <div class="score-bar">
                                <span><?php echo $nistScores['Protect']; ?></span>
                                <div class="score-bar-bg"><div class="score-bar-fill" style="width: <?php echo $nistScores['Protect']; ?>%"></div></div>
                            </div>
                        </td>
                        <td><?php echo e(t('vendor-detailed-summary.protect_sources')); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php echo e(t('vendor-detailed-summary.nist_detect')); ?></strong></td>
                        <td>
                            <div class="score-bar">
                                <span><?php echo $nistScores['Detect']; ?></span>
                                <div class="score-bar-bg"><div class="score-bar-fill" style="width: <?php echo $nistScores['Detect']; ?>%"></div></div>
                            </div>
                        </td>
                        <td><?php echo e(t('vendor-detailed-summary.detect_sources')); ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php echo e(t('vendor-detailed-summary.nist_respond')); ?></strong></td>
                        <td>
                            <div class="score-bar">
                                <span><?php echo $nistScores['Respond']; ?></span>
                                <div class="score-bar-bg"><div class="score-bar-fill" style="width: <?php echo $nistScores['Respond']; ?>%"></div></div>
                            </div>
                        </td>
                        <td>Assessments: <?php echo $assessmentCount; ?>, Governance: <?php echo $govAnswered > 0 ? 'Yes' : 'No'; ?></td>
                    </tr>
                    <tr>
                        <td><strong><?php echo e(t('vendor-detailed-summary.nist_recover')); ?></strong></td>
                        <td>
                            <div class="score-bar">
                                <span><?php echo $nistScores['Recover']; ?></span>
                                <div class="score-bar-bg"><div class="score-bar-fill" style="width: <?php echo $nistScores['Recover']; ?>%"></div></div>
                            </div>
                        </td>
                        <td>Insurance: <?php echo $fairAnalysis && !empty($fairAnalysis['vendor_cyber_insurance_coverage']) ? 'Yes' : 'No'; ?>, BC Plan: <?php echo $fairAnalysis ? 'Yes' : 'N/A'; ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Score Trend -->
    <?php if (!empty($trendLabels)): ?>
    <div class="avoid-break">
        <h4 class="section-title-sm"><?php echo e(t('vendor-detailed-summary.score_trend_1y')); ?></h4>
        <div class="chart-container">
            <canvas id="trendChart"></canvas>
        </div>
    </div>
    <?php endif; ?>

    <!-- Risk Severity Distribution -->
    <?php if (array_sum($severityCounts) > 0): ?>
    <div class="chart-row avoid-break">
        <div class="chart-half">
            <h4 class="section-title-sm"><?php echo e(t('vendor-detailed-summary.risk_severity_distribution')); ?></h4>
            <canvas id="severityChart"></canvas>
        </div>
        <div class="chart-half">
            <h4 class="section-title-sm"><?php echo e(t('vendor-detailed-summary.severity_breakdown')); ?></h4>
            <table>
                <thead><tr><th><?php echo e(t('vendor-detailed-summary.col_severity')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_count')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_percentage')); ?></th></tr></thead>
                <tbody>
                    <?php
                    $totalRisks = array_sum($severityCounts);
                    foreach ($severityCounts as $sev => $count):
                        $pct = $totalRisks > 0 ? round(($count / $totalRisks) * 100, 1) : 0;
                    ?>
                    <tr>
                        <td><span class="severity-<?php echo $sev; ?>"><?php echo ucfirst($sev); ?></span></td>
                        <td><?php echo $count; ?></td>
                        <td><?php echo $pct; ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                    <tr style="font-weight: 700; border-top: 2px solid #d1d5db;">
                        <td><?php echo e(t('vendor-detailed-summary.total')); ?></td>
                        <td><?php echo $totalRisks; ?></td>
                        <td>100%</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- AI-Generated Analysis Sections (hidden until populated) -->
    <div id="aiSection" style="display: none;">
        <h3 class="section-title" style="page-break-before: always;"><?php echo e(t('vendor-detailed-summary.summary')); ?></h3>
        <div class="ai-spinner" id="aiSpinner">
            <?php echo e(t('vendor-detailed-summary.generating_analysis')); ?>
        </div>
        <div id="aiResults"></div>
    </div>

    <!-- Risk Findings Summary -->
    <h3 class="section-title"><?php echo e(t('vendor-detailed-summary.risk_findings_summary')); ?></h3>

    <?php if (!empty($topRisks)): ?>
    <div class="avoid-break">
        <h4 class="section-title-sm"><?php echo e(t('vendor-detailed-summary.top_critical_high_risks', $upguardName)); ?></h4>
        <table>
            <thead><tr><th><?php echo e(t('vendor-detailed-summary.col_severity')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_risk')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_description')); ?></th></tr></thead>
            <tbody>
                <?php foreach (array_slice($topRisks, 0, 10) as $r): ?>
                <tr>
                    <td><span class="severity-<?php echo e($r['severity'] ?? 'info'); ?>"><?php echo ucfirst(e($r['severity'] ?? 'Info')); ?></span></td>
                    <td><strong><?php echo e($r['risk_name'] ?? 'Unknown'); ?></strong></td>
                    <td><?php echo e(mb_substr($r['description'] ?? '', 0, 120)); ?><?php echo strlen($r['description'] ?? '') > 120 ? '...' : ''; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if (!empty($negativeSignals)): ?>
    <div class="avoid-break">
        <h4 class="section-title-sm"><?php echo e(t('vendor-detailed-summary.top_negative_signals', $shodanName)); ?></h4>
        <table>
            <thead><tr><th><?php echo e(t('vendor-detailed-summary.col_category')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_signal')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_points')); ?></th></tr></thead>
            <tbody>
                <?php foreach (array_slice($negativeSignals, 0, 10) as $f): ?>
                <tr>
                    <td><?php echo e(ucwords(str_replace('_', ' ', $f['category'] ?? 'General'))); ?></td>
                    <td><?php echo e($f['description'] ?? $f['service_name'] ?? 'Unknown'); ?></td>
                    <td><?php echo (int)($f['points'] ?? 0); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if (!empty($highCVEs)): ?>
    <div class="avoid-break">
        <h4 class="section-title-sm"><?php echo e(t('vendor-detailed-summary.high_severity_cves')); ?></h4>
        <table>
            <thead><tr><th><?php echo e(t('vendor-detailed-summary.col_cve_id')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_cvss')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_service')); ?></th><th><?php echo e(t('vendor-detailed-summary.col_description')); ?></th></tr></thead>
            <tbody>
                <?php foreach (array_slice($highCVEs, 0, 10) as $c): ?>
                <tr>
                    <td><strong><?php echo e($c['cve_id']); ?></strong></td>
                    <td><span class="severity-<?php echo ($c['cvss_score'] ?? 0) >= 9 ? 'critical' : 'high'; ?>"><?php echo number_format((float)($c['cvss_score'] ?? 0), 1); ?></span></td>
                    <td><?php echo e($c['service_name'] ?? 'N/A'); ?></td>
                    <td><?php echo e(mb_substr($c['description'] ?? '', 0, 100)); ?><?php echo strlen($c['description'] ?? '') > 100 ? '...' : ''; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if (empty($topRisks) && empty($negativeSignals) && empty($highCVEs)): ?>
    <div class="ai-placeholder"><?php echo e(t('vendor-detailed-summary.no_risk_findings')); ?></div>
    <?php endif; ?>

    <!-- Financial Impact (FAIR) -->
    <h3 class="section-title" style="page-break-before: always;"><?php echo e(t('vendor-detailed-summary.financial_risk_impact')); ?></h3>
    <?php if ($fairAnalysis): ?>
    <div class="avoid-break">
        <div class="fair-grid">
            <div class="fair-metric">
                <div class="label"><?php echo e(t('vendor-detailed-summary.fair_risk_level')); ?></div>
                <div class="value"><?php echo e($fairAnalysis['risk_output'] ?? 'N/A'); ?></div>
                <div class="desc"><?php echo e(t('vendor-detailed-summary.fair_risk_level_desc')); ?></div>
            </div>
            <div class="fair-metric">
                <div class="label"><?php echo e(t('vendor-detailed-summary.fair_ale')); ?></div>
                <div class="value"><?php echo !empty($fairAnalysis['ale']) ? '$' . number_format((float)$fairAnalysis['ale'], 0) : 'N/A'; ?></div>
                <div class="desc"><?php echo e(t('vendor-detailed-summary.fair_ale_desc')); ?></div>
            </div>
            <div class="fair-metric">
                <div class="label"><?php echo e(t('vendor-detailed-summary.fair_lef')); ?></div>
                <div class="value"><?php echo !empty($fairAnalysis['loss_event_frequency']) ? $fairAnalysis['loss_event_frequency'] . ' events/yr' : 'N/A'; ?></div>
                <div class="desc"><?php echo e(t('vendor-detailed-summary.fair_lef_desc')); ?></div>
            </div>
            <div class="fair-metric">
                <div class="label"><?php echo e(t('vendor-detailed-summary.fair_primary_loss')); ?></div>
                <div class="value"><?php echo !empty($fairAnalysis['primary_loss_magnitude']) ? '$' . number_format((float)$fairAnalysis['primary_loss_magnitude'], 0) : 'N/A'; ?></div>
                <div class="desc"><?php echo e(t('vendor-detailed-summary.fair_primary_loss_desc')); ?></div>
            </div>
            <div class="fair-metric">
                <div class="label"><?php echo e(t('vendor-detailed-summary.fair_secondary_loss')); ?></div>
                <div class="value"><?php echo !empty($fairAnalysis['secondary_loss_magnitude']) ? '$' . number_format((float)$fairAnalysis['secondary_loss_magnitude'], 0) : 'N/A'; ?></div>
                <div class="desc"><?php echo e(t('vendor-detailed-summary.fair_secondary_loss_desc')); ?></div>
            </div>
            <div class="fair-metric">
                <div class="label"><?php echo e(t('vendor-detailed-summary.fair_recommended_insurance')); ?></div>
                <div class="value"><?php echo !empty($fairAnalysis['recommended_liability']) ? '$' . number_format((float)$fairAnalysis['recommended_liability'], 0) : 'N/A'; ?></div>
                <div class="desc"><?php echo e(t('vendor-detailed-summary.fair_recommended_insurance_desc')); ?></div>
            </div>
        </div>
        <?php
        $recIns = (float)($fairAnalysis['recommended_liability'] ?? 0);
        $actIns = (float)($fairAnalysis['vendor_cyber_insurance_coverage'] ?? 0);
        if ($recIns > 0 && $actIns <= 0): ?>
        <p class="desc" style="margin-top: 10px;"><?php echo e(t('view-result.coverage_unknown')); ?></p>
        <?php elseif ($recIns > 0):
            $gap = $recIns - $actIns;
            $gapPct = round(($gap / $recIns) * 100);
        ?>
        <div style="margin-top: 10px; padding: 10px; background: <?php echo $gap > 0 ? '#fef2f2' : '#f0fdf4'; ?>; border-radius: 6px; border: 1px solid <?php echo $gap > 0 ? '#fecaca' : '#bbf7d0'; ?>;">
            <strong><?php echo e(t('vendor-detailed-summary.insurance_gap_analysis')); ?></strong>
            Current coverage: $<?php echo number_format($actIns, 0); ?> |
            Recommended: $<?php echo number_format($recIns, 0); ?>
            <?php if ($gap > 0): ?>
            | <span style="color: #dc2626; font-weight: 700;">Gap: $<?php echo number_format($gap, 0); ?> (<?php echo $gapPct; ?>% undercovered)</span>
            <?php else: ?>
            | <span style="color: #16a34a; font-weight: 700;"><?php echo e(t('vendor-detailed-summary.adequately_covered')); ?></span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="ai-placeholder"><?php echo e(t($isStakeholderAccess ? 'vendor-detailed-summary.fair_not_shown' : 'vendor-detailed-summary.no_fair_analysis')); ?><?php if (!$isAuditor && !$isStakeholderAccess): ?> <a href="fair-analysis.php?from_onboarding=<?php echo $vendorId; ?>" class="no-print"><?php echo e(t('vendor-detailed-summary.create_fair_assessment')); ?></a><?php endif; ?></div>
    <?php endif; ?>

