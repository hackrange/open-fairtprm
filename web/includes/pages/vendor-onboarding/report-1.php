<?php // vendor-onboarding: procurement summary report (part 1). ?>
                    <!-- ============================================================ -->
                    <!-- PROCUREMENT: Embedded Vendor Detailed Summary Report         -->
                    <!-- ============================================================ -->
                    <style>
                        /* Scoped report styles for procurement detailed summary */
                        @media print {
                            @page {
                                size: letter;
                                margin: 0.6in 0.5in 0.8in 0.5in;
                            }
                            body { margin: 0; padding: 0; }
                            .no-print { display: none !important; }
                            .proc-page-break { page-break-after: always; }
                            .proc-avoid-break { page-break-inside: avoid; }
                            .proc-report-footer { display: none; }
                            canvas { max-width: 100% !important; max-height: 250px !important; }
                            /* Hide everything except the report during print */
                            .main-sidebar, .top-header, .vendor-section-tab, #vendorTabContent_vendor,
                            #vendorTabContent_notes, #vendorTabContent_assessments, #vendorTabContent_fair,
                            #vendorTabContent_documents, #vendorTabContent_action_plan { display: none !important; }
                        }
                        .proc-report .proc-container { max-width: 8.5in; margin: 0 auto; padding: 20px; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; font-size: 10pt; line-height: 1.5; color: #1f2937; }
                        .proc-report .proc-report-header { display: flex; justify-content: space-between; align-items: center; padding-bottom: 12px; border-bottom: 3px solid <?php echo e($headerColor); ?>; margin-bottom: 16px; }
                        .proc-report .proc-report-header .logo { width: 200px; height: 38px; object-fit: contain; }
                        .proc-report .proc-report-header .report-info { text-align: right; }
                        .proc-report .proc-report-header .report-info h1 { font-size: 18pt; color: #111827; margin-bottom: 2px; }
                        .proc-report .proc-report-header .report-info .subtitle { font-size: 11pt; color: #4b5563; font-weight: 600; }
                        .proc-report .proc-report-header .report-info p { font-size: 8pt; color: #9ca3af; margin-top: 2px; }
                        .proc-report .proc-section-title { font-size: 13pt; font-weight: 700; color: #111827; border-bottom: 2px solid <?php echo e($headerColor); ?>; padding-bottom: 4px; margin: 18px 0 10px 0; }
                        .proc-report .proc-section-title-sm { font-size: 11pt; font-weight: 700; color: #374151; margin: 14px 0 8px 0; }
                        .proc-report .proc-vendor-bar { background: #111827; color: white; padding: 12px 18px; border-radius: 6px; margin-bottom: 16px; text-align: center; }
                        .proc-report .proc-vendor-bar h2 { color: #fff; font-size: 16pt; margin-bottom: 2px; }
                        .proc-report .proc-vendor-bar .sub { font-size: 9pt; opacity: 0.85; }
                        .proc-report .proc-info-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; margin-bottom: 16px; }
                        .proc-report .proc-info-item { background: #f9fafb; padding: 8px 10px; border-radius: 4px; border-left: 3px solid <?php echo e($headerColor); ?>; }
                        .proc-report .proc-info-item .label { font-size: 7pt; text-transform: uppercase; color: #6b7280; letter-spacing: 0.5px; }
                        .proc-report .proc-info-item .value { font-size: 10pt; font-weight: 600; color: #111827; }
                        .proc-report .proc-score-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 16px; }
                        .proc-report .proc-score-card { background: #f9fafb; border: 2px solid #e5e7eb; border-radius: 8px; padding: 14px; text-align: center; }
                        .proc-report .proc-score-card .source { font-size: 8pt; text-transform: uppercase; color: #6b7280; letter-spacing: 0.5px; margin-bottom: 6px; }
                        .proc-report .proc-score-card .score-value { font-size: 24pt; font-weight: 800; color: #111827; }
                        .proc-report .proc-score-card .grade { display: inline-block; font-size: 14pt; font-weight: 800; width: 36px; height: 36px; line-height: 36px; border-radius: 50%; color: white; margin-top: 4px; }
                        .proc-report .proc-score-card .scored-date { font-size: 7pt; color: #9ca3af; margin-top: 4px; }
                        .proc-report .proc-chart-container { margin-bottom: 16px; }
                        .proc-report .proc-chart-container canvas { max-height: 260px; }
                        .proc-report .proc-chart-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
                        .proc-report .proc-chart-half { position: relative; }
                        .proc-report .proc-chart-half canvas { max-height: 220px; width: 100% !important; height: auto !important; }
                        .proc-report table.proc-table { width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 12px; }
                        .proc-report table.proc-table th, .proc-report table.proc-table td { padding: 6px 8px; text-align: left; border-bottom: 1px solid #e5e7eb; }
                        .proc-report table.proc-table th { background: #f3f4f6; font-weight: 700; color: #374151; font-size: 8pt; text-transform: uppercase; letter-spacing: 0.3px; }
                        .proc-report table.proc-table td { color: #4b5563; }
                        .proc-report .severity-critical { color: #dc2626; font-weight: 700; }
                        .proc-report .severity-high { color: #ea580c; font-weight: 700; }
                        .proc-report .severity-medium { color: #d97706; font-weight: 600; }
                        .proc-report .severity-low { color: #2563eb; }
                        .proc-report .severity-info { color: #6b7280; }
                        .proc-report .proc-score-bar { display: flex; align-items: center; gap: 6px; }
                        .proc-report .proc-score-bar-bg { flex: 1; height: 10px; border-radius: 5px; background: #e5e7eb; overflow: hidden; }
                        .proc-report .proc-score-bar-fill { height: 10px; border-radius: 5px; background: <?php echo e($headerColor); ?>; }
                        .proc-report .proc-fair-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
                        .proc-report .proc-fair-metric { background: #fff; padding: 10px 12px; border-radius: 4px; border-left: 4px solid <?php echo e($headerColor); ?>; border: 1px solid #e5e7eb; }
                        .proc-report .proc-fair-metric .label { font-size: 7pt; text-transform: uppercase; color: #6b7280; letter-spacing: 0.3px; }
                        .proc-report .proc-fair-metric .value { font-size: 13pt; font-weight: 700; color: #111827; }
                        .proc-report .proc-fair-metric .desc { font-size: 7pt; color: #9ca3af; font-style: italic; }
                        .proc-report .proc-tech-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; }
                        .proc-report .proc-tech-category { font-size: 8pt; font-weight: 700; color: #374151; text-transform: uppercase; margin-bottom: 3px; letter-spacing: 0.3px; }
                        .proc-report .proc-tech-item { font-size: 8.5pt; color: #4b5563; padding: 2px 0; }
                        .proc-report .proc-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border: none; border-radius: 6px; font-size: 10pt; font-weight: 600; cursor: pointer; text-decoration: none; }
                        .proc-report .proc-btn-secondary { background: #f3f4f6; color: #374151; border: 1px solid #d1d5db; }
                        .proc-report .proc-btn-secondary:hover { background: #e5e7eb; }
                        .proc-report .proc-action-bar { display: flex; gap: 8px; margin-bottom: 16px; }
                        .proc-report .proc-report-footer { margin-top: 24px; padding-top: 10px; border-top: 2px solid #e5e7eb; font-size: 7pt; color: #9ca3af; text-align: center; }
                        .proc-report .proc-placeholder { color: #94a3b8; font-style: italic; font-size: 9pt; padding: 12px; text-align: center; }
                    </style>

                    <div class="proc-report">
                        <div class="proc-container">

                            <!-- Action Bar (screen only) -->
                            <div class="proc-action-bar no-print">
                                <button type="button" class="proc-btn proc-btn-secondary" id="procPrintBtn"><?php echo e(t('vendor-onboarding.btn_print_pdf')); ?></button>
                                <?php
                                // Check if AI commentary is available (OpenWebUI or LibreChat)
                                $procAiEnabled = false;
                                try {
                                    $procAiEnabled = AIPlatformService::getInstance()->isEnabled();
                                } catch (Exception $e) {}
                                ?>
                                <?php if ($procAiEnabled && ($latestScore || $shodanLatestScore)): ?>
                                <button type="button" class="proc-btn proc-btn-secondary" id="procCommentaryBtn"><?php echo e(t('vendor-onboarding.btn_generate_commentary')); ?></button>
                                <?php endif; ?>
                            </div>

                            <!-- Report Header -->
                            <div class="proc-report-header">
                                <img src="<?php echo e($logoUrl); ?>" alt="<?php echo e(t('vendor-onboarding.alt_logo')); ?>" class="logo">
                                <div class="report-info">
                                    <h1><?php echo e(t('vendor-onboarding.report_title')); ?></h1>
                                    <div class="subtitle"><?php echo e($request['vendor_name']); ?> | <?php echo e($request['vendor_domain'] ?? t('vendor-onboarding.no_domain')); ?></div>
                                    <p><?php echo e($reportDate); ?> <?php echo e(t('vendor-onboarding.at_connector')); ?> <?php echo e($reportTime); ?> | <?php echo e(t('vendor-onboarding.confidential')); ?></p>
                                </div>
                            </div>

                            <!-- Vendor Information -->
                            <div class="proc-vendor-bar">
                                <h2><?php echo e($request['vendor_name']); ?></h2>
                                <div class="sub"><?php echo e($request['vendor_domain'] ?? t('vendor-onboarding.no_domain_specified')); ?></div>
                            </div>

                            <div class="proc-info-grid">
                                <div class="proc-info-item">
                                    <div class="label"><?php echo e(t('vendor-onboarding.field_vendor_type')); ?></div>
                                    <div class="value"><?php echo e($request['vendor_type'] ?? t('vendor-onboarding.not_set')); ?></div>
                                </div>
                                <div class="proc-info-item">
                                    <div class="label"><?php echo e(t('vendor-onboarding.tier_label')); ?></div>
                                    <div class="value"><?php echo $request['vendor_tier'] ? 'Tier ' . e($request['vendor_tier']) : 'Not tiered'; ?></div>
                                </div>
                                <div class="proc-info-item">
                                    <div class="label"><?php echo e(t('vendor-onboarding.label_status')); ?></div>
                                    <div class="value"><?php echo e(ucfirst(str_replace('_', ' ', $request['status'] ?? t('vendor-onboarding.unknown')))); ?></div>
                                </div>
                                <div class="proc-info-item">
                                    <div class="label"><?php echo e(t('vendor-onboarding.tab_assessments')); ?></div>
                                    <div class="value"><?php echo $assessmentCount; ?> <?php echo e(t('vendor-onboarding.completed_suffix')); ?></div>
                                </div>
                                <div class="proc-info-item">
                                    <div class="label"><?php echo e(t('vendor-onboarding.label_technologies')); ?></div>
                                    <div class="value"><?php echo count($technologies); ?> <?php echo e(t('vendor-onboarding.detected_suffix')); ?></div>
                                </div>
                            </div>

                            <!-- Score Overview -->
                            <h3 class="proc-section-title"><?php echo e(t('vendor-onboarding.section_score_overview')); ?></h3>
                            <div class="proc-score-grid">
                                <?php if ($latestScore): ?>
                                <div class="proc-score-card">
                                    <div class="source"><?php echo e($upguardDisplayName); ?></div>
                                    <div class="score-value"><?php echo displayUpguardScore(intval($latestScore['score']), $upguardDisplayMode, $upguardMaxScore); ?></div>
                                    <div class="grade" style="background: <?php echo gradeClass($ugGrade); ?>"><?php echo $ugGrade; ?></div>
                                    <div class="scored-date"><?php echo e(t('vendor-onboarding.scored_prefix')); ?> <?php echo date('M j, Y', strtotime($latestScore['scored_at'])); ?></div>
                                </div>
                                <?php elseif ($srsService->isAvailable()): ?>
                                <div class="proc-score-card"><div class="source"><?php echo e($upguardDisplayName); ?></div><div class="proc-placeholder"><?php echo e(t('vendor-onboarding.no_score_available')); ?></div></div>
                                <?php endif; ?>

                                <?php if ($shodanLatestScore): ?>
                                <div class="proc-score-card">
                                    <div class="source"><?php echo e($shodanDisplayName); ?></div>
                                    <?php if ($shGrade !== null): ?>
                                    <div class="score-value"><?php echo intval($shodanLatestScore['score']); ?>%</div>
                                    <div class="grade" style="background: <?php echo gradeClass($shGrade); ?>"><?php echo $shGrade; ?></div>
                                    <?php else: ?>
                                    <div class="score-value" style="font-size: 14px;"><?php echo e(t('vendor-srs-details.not_enough')); ?></div>
                                    <div class="scored-date"><?php echo e(t('vendor-srs-details.checked_share', (int)$shodanLatestScore['coverage'])); ?></div>
                                    <?php endif; ?>
                                    <div class="scored-date"><?php echo e(t('vendor-onboarding.scored_prefix')); ?> <?php echo date('M j, Y', strtotime($shodanLatestScore['scored_at'])); ?></div>
                                </div>
                                <?php else: ?>
                                <div class="proc-score-card"><div class="source"><?php echo e($shodanDisplayName); ?></div><div class="proc-placeholder"><?php echo e(t('vendor-onboarding.no_score_available')); ?></div></div>
                                <?php endif; ?>

                                <div class="proc-score-card">
                                    <div class="source"><?php echo e(t('vendor-onboarding.label_combined_score')); ?></div>
                                    <?php if ($combinedScore['score'] !== null): ?>
                                    <div class="score-value"><?php echo $combinedScore['score']; ?>%</div>
                                    <div class="grade" style="background: <?php echo gradeClass($combinedScore['grade']); ?>"><?php echo $combinedScore['grade']; ?></div>
                                    <div class="scored-date"><?php echo $combinedScore['source_count']; ?> <?php echo e(t('vendor-onboarding.sources_suffix')); ?></div>
                                    <?php else: ?>
                                    <div class="proc-placeholder"><?php echo e(t('vendor-onboarding.no_scores_available')); ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- PAGE BREAK -->
                            <div class="proc-page-break"></div>

                            <!-- NIST CSF 2.0 Analysis -->
                            <h3 class="proc-section-title"><?php echo e(t('vendor-onboarding.section_nist')); ?></h3>
                            <div class="proc-chart-row proc-avoid-break">
                                <div class="proc-chart-half">
                                    <canvas id="procNistRadarChart"></canvas>
                                </div>
                                <div class="proc-chart-half">
                                    <table class="proc-table">
                                        <thead><tr><th><?php echo e(t('vendor-onboarding.th_nist_function')); ?></th><th><?php echo e(t('vendor-onboarding.score_suffix')); ?></th><th><?php echo e(t('vendor-onboarding.th_key_data_sources')); ?></th></tr></thead>
                                        <tbody>
                                            <tr>
                                                <td><strong><?php echo e(t('vendor-onboarding.nist_identify')); ?></strong></td>
                                                <td><div class="proc-score-bar"><span><?php echo $nistScores['Identify']; ?></span><div class="proc-score-bar-bg"><div class="proc-score-bar-fill" style="width: <?php echo $nistScores['Identify']; ?>%"></div></div></div></td>
                                                <td>Techs: <?php echo count($technologies); ?>, FAIR: <?php echo $fairAnalysis ? 'Yes' : 'No'; ?>, Tier: <?php echo $request['vendor_tier'] ?? 'N/A'; ?></td>
                                            </tr>
                                            <tr>
                                                <td><strong><?php echo e(t('vendor-onboarding.nist_protect')); ?></strong></td>
                                                <td><div class="proc-score-bar"><span><?php echo $nistScores['Protect']; ?></span><div class="proc-score-bar-bg"><div class="proc-score-bar-fill" style="width: <?php echo $nistScores['Protect']; ?>%"></div></div></div></td>
                                                <td><?php echo e(t('vendor-onboarding.nist_protect_sources')); ?></td>
                                            </tr>
                                            <tr>
                                                <td><strong><?php echo e(t('vendor-onboarding.nist_detect')); ?></strong></td>
                                                <td><div class="proc-score-bar"><span><?php echo $nistScores['Detect']; ?></span><div class="proc-score-bar-bg"><div class="proc-score-bar-fill" style="width: <?php echo $nistScores['Detect']; ?>%"></div></div></div></td>
                                                <td><?php echo e(t('vendor-onboarding.nist_detect_sources')); ?></td>
                                            </tr>
                                            <tr>
                                                <td><strong><?php echo e(t('vendor-onboarding.nist_respond')); ?></strong></td>
                                                <td><div class="proc-score-bar"><span><?php echo $nistScores['Respond']; ?></span><div class="proc-score-bar-bg"><div class="proc-score-bar-fill" style="width: <?php echo $nistScores['Respond']; ?>%"></div></div></div></td>
                                                <td>Assessments: <?php echo $assessmentCount; ?>, Governance: <?php echo $govAnswered > 0 ? 'Yes' : 'No'; ?></td>
                                            </tr>
                                            <tr>
                                                <td><strong><?php echo e(t('vendor-onboarding.nist_recover')); ?></strong></td>
                                                <td><div class="proc-score-bar"><span><?php echo $nistScores['Recover']; ?></span><div class="proc-score-bar-bg"><div class="proc-score-bar-fill" style="width: <?php echo $nistScores['Recover']; ?>%"></div></div></div></td>
                                                <td>Insurance: <?php echo $fairAnalysis && !empty($fairAnalysis['vendor_cyber_insurance_coverage']) ? 'Yes' : 'No'; ?>, BC Plan: <?php echo $fairAnalysis ? 'Yes' : 'N/A'; ?></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Score Trend -->
                            <?php if (!empty($trendLabels)): ?>
                            <div class="proc-avoid-break">
                                <h4 class="proc-section-title-sm"><?php echo e(t('vendor-onboarding.section_score_trend')); ?></h4>
                                <div class="proc-chart-container">
                                    <canvas id="procTrendChart"></canvas>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Risk Severity Distribution -->
                            <?php if (array_sum($severityCounts) > 0): ?>
                            <div class="proc-chart-row proc-avoid-break">
                                <div class="proc-chart-half">
                                    <h4 class="proc-section-title-sm"><?php echo e(t('vendor-onboarding.section_severity_dist')); ?></h4>
                                    <canvas id="procSeverityChart"></canvas>
                                </div>
                                <div class="proc-chart-half">
                                    <h4 class="proc-section-title-sm"><?php echo e(t('vendor-onboarding.section_severity_breakdown')); ?></h4>
                                    <table class="proc-table">
                                        <thead><tr><th><?php echo e(t('vendor-onboarding.th_severity')); ?></th><th><?php echo e(t('vendor-onboarding.th_count')); ?></th><th><?php echo e(t('vendor-onboarding.th_percentage')); ?></th></tr></thead>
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
                                                <td><?php echo e(t('vendor-onboarding.label_total')); ?></td>
                                                <td><?php echo $totalRisks; ?></td>
                                                <td>100%</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Commentary placeholder (populated by Generate Commentary) -->
                            <div id="procCommentaryPlaceholder"></div>

                            <!-- Risk Findings Summary -->
                            <h3 class="proc-section-title"><?php echo e(t('vendor-onboarding.section_risk_findings')); ?></h3>

                            <?php if (!empty($topRisks)): ?>
                            <div class="proc-avoid-break">
                                <h4 class="proc-section-title-sm"><?php echo t('vendor-onboarding.top_critical_high_prefix'); ?> <?php echo e($upguardDisplayName); ?> <?php echo e(t('vendor-onboarding.risks_suffix')); ?></h4>
                                <table class="proc-table">
                                    <thead><tr><th><?php echo e(t('vendor-onboarding.th_severity')); ?></th><th><?php echo e(t('vendor-onboarding.risk_suffix')); ?></th><th><?php echo e(t('vendor-onboarding.label_description')); ?></th></tr></thead>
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
                            <div class="proc-avoid-break">
                                <h4 class="proc-section-title-sm"><?php echo e(t('vendor-onboarding.top_negative_prefix')); ?> <?php echo e($shodanDisplayName); ?> <?php echo e(t('vendor-onboarding.signals_suffix')); ?></h4>
                                <table class="proc-table">
                                    <thead><tr><th><?php echo e(t('vendor-onboarding.grip_category')); ?></th><th><?php echo e(t('vendor-onboarding.th_signal')); ?></th><th><?php echo e(t('vendor-onboarding.th_points')); ?></th></tr></thead>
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
                            <div class="proc-avoid-break">
                                <h4 class="proc-section-title-sm"><?php echo t('vendor-onboarding.section_high_cves'); ?></h4>
                                <table class="proc-table">
                                    <thead><tr><th><?php echo e(t('vendor-onboarding.th_cve_id')); ?></th><th><?php echo e(t('vendor-onboarding.th_cvss')); ?></th><th><?php echo e(t('vendor-onboarding.th_service')); ?></th><th><?php echo e(t('vendor-onboarding.label_description')); ?></th></tr></thead>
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
                            <div class="proc-placeholder"><?php echo e(t('vendor-onboarding.no_risk_findings')); ?></div>
                            <?php endif; ?>

                            <!-- Financial Impact (FAIR) -->
                            <div class="proc-page-break"></div>
                            <h3 class="proc-section-title"><?php echo e(t('vendor-onboarding.section_financial_impact')); ?></h3>
                            <?php if ($fairAnalysis): ?>
                            <div class="proc-avoid-break">
                                <div class="proc-fair-grid">
                                    <div class="proc-fair-metric">
                                        <div class="label"><?php echo e(t('vendor-onboarding.label_risk_level')); ?></div>
                                        <div class="value"><?php echo e($fairAnalysis['risk_output'] ?? 'N/A'); ?></div>
                                        <div class="desc"><?php echo e(t('vendor-onboarding.desc_fair_risk_output')); ?></div>
                                    </div>
                                    <div class="proc-fair-metric">
                                        <div class="label"><?php echo e(t('vendor-onboarding.label_ale')); ?></div>
                                        <div class="value"><?php echo !empty($fairAnalysis['ale']) ? '$' . number_format((float)$fairAnalysis['ale'], 0) : 'N/A'; ?></div>
                                        <div class="desc"><?php echo e(t('vendor-onboarding.desc_ale')); ?></div>
                                    </div>
                                    <div class="proc-fair-metric">
                                        <div class="label"><?php echo e(t('vendor-onboarding.label_lef')); ?></div>
                                        <div class="value"><?php echo !empty($fairAnalysis['loss_event_frequency']) ? formatFrequency($fairAnalysis['loss_event_frequency']) . t('vendor-onboarding.events_yr_suffix') : 'N/A'; ?></div>
                                        <div class="desc"><?php echo e(t('vendor-onboarding.desc_lef')); ?></div>
                                    </div>
                                    <div class="proc-fair-metric">
                                        <div class="label"><?php echo e(t('vendor-onboarding.label_plm')); ?></div>
                                        <div class="value"><?php echo !empty($fairAnalysis['primary_loss_magnitude']) ? '$' . number_format((float)$fairAnalysis['primary_loss_magnitude'], 0) : 'N/A'; ?></div>
                                        <div class="desc"><?php echo e(t('vendor-onboarding.desc_plm')); ?></div>
                                    </div>
                                    <div class="proc-fair-metric">
                                        <div class="label"><?php echo e(t('vendor-onboarding.label_slm')); ?></div>
                                        <div class="value"><?php echo !empty($fairAnalysis['secondary_loss_magnitude']) ? '$' . number_format((float)$fairAnalysis['secondary_loss_magnitude'], 0) : 'N/A'; ?></div>
                                        <div class="desc"><?php echo e(t('vendor-onboarding.desc_slm')); ?></div>
                                    </div>
                                    <div class="proc-fair-metric">
                                        <div class="label"><?php echo e(t('vendor-onboarding.label_rec_insurance')); ?></div>
                                        <div class="value"><?php echo !empty($fairAnalysis['recommended_liability']) ? '$' . number_format((float)$fairAnalysis['recommended_liability'], 0) : 'N/A'; ?></div>
                                        <div class="desc"><?php echo e(t('vendor-onboarding.desc_rec_insurance')); ?></div>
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
                                    <strong><?php echo e(t('vendor-onboarding.label_gap_analysis')); ?></strong>
                                    <?php echo e(t('vendor-onboarding.gap_current_prefix')); ?> $<?php echo number_format($actIns, 0); ?> |
                                    <?php echo e(t('vendor-onboarding.gap_recommended_prefix')); ?> $<?php echo number_format($recIns, 0); ?>
                                    <?php if ($gap > 0): ?>
                                    | <span style="color: #dc2626; font-weight: 700;"><?php echo e(t('vendor-onboarding.gap_prefix')); ?> $<?php echo number_format($gap, 0); ?> (<?php echo $gapPct; ?>% <?php echo e(t('vendor-onboarding.undercovered_suffix')); ?>)</span>
                                    <?php else: ?>
                                    | <span style="color: #16a34a; font-weight: 700;"><?php echo e(t('vendor-onboarding.adequately_covered')); ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                            <div class="proc-placeholder"><?php echo e(t('vendor-onboarding.no_fair_completed')); ?></div>
                            <?php endif; ?>
