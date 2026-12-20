<?php /*
   grc-fairscore.php: Sidebar, header, the assessment selector, scores, domains and the heatmap. Included in place;
   runs in the page's scope.
*/ ?>
<body>
<div class="page">
    <div class="top-bar">
        <span style="margin-right:auto;font-size:14px;color:#333;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
        <div class="user-menu">
            <?php if ($isAdmin): ?><a href="admin.php"><?php echo e(t('chrome.admin')); ?></a><?php endif; ?>
            <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
            <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
        </div>
    </div>

    <div class="main-layout">
        <?php include __DIR__ . '/../../../sidebar_nav.php'; ?>

        <main class="main-content">
            <h1 style="font-size:26px;margin:0 0 6px;color:#333;font-weight:600;"><?php echo e(t('grc-fairscore.title')); ?></h1>
            <p style="color:#6b7280;margin:0 0 20px;"><?php echo e(t('grc-fairscore.subtitle')); ?></p>

            <!-- Assessment Selector -->
            <div class="assessment-selector">
                <label for="assessmentSelect"><?php echo e(t('grc-fairscore.assessment')); ?></label>
                <select id="assessmentSelect">
                    <?php if (empty($assessments)): ?>
                    <option value=""><?php echo e(t('grc-fairscore.no_assessments')); ?></option>
                    <?php else: ?>
                    <?php foreach ($assessments as $a): ?>
                    <option value="<?php echo (int)$a['id']; ?>" <?php echo $selectedId === (int)$a['id'] ? 'selected' : ''; ?>>
                        <?php echo e($a['assessment_ref'] . ' - ' . $a['title']); ?>
                    </option>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </select>
                <?php if ($assessment): ?>
                <div class="assessment-meta">
                    <span class="status-pill status-<?php echo e($assessment['status']); ?>"><?php echo e(ucfirst(str_replace('_', ' ', $assessment['status']))); ?></span>
                    <span><?php echo e(t('grc-fairscore.type', ucfirst(str_replace('_', ' ', $assessment['assessment_type'] ?? 'initial')))); ?></span>
                    <?php if (!empty($assessment['lead_auditor_name'])): ?>
                    <span><?php echo e(t('grc-fairscore.lead', $assessment['lead_auditor_name'])); ?></span>
                    <?php endif; ?>
                    <?php if ($isAdmin || $isCyberGRC): ?>
                    <a href="grc-assessment-report.php?id=<?php echo $selectedId; ?>" class="btn btn-sm btn-primary" style="padding:4px 14px;font-size:12px;border-radius:6px;text-decoration:none;"><?php echo e(t('grc-fairscore.generate_report')); ?></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <?php if (!$assessment): ?>
            <!-- Empty state -->
            <div class="empty-state">
                <div class="empty-icon">&#9776;</div>
                <p><?php echo e(t('grc-fairscore.no_assessment_selected')); ?></p>
                <a href="grc-assessment.php"><?php echo e(t('grc-fairscore.go_to_assessment')); ?></a>
            </div>
            <?php else: ?>

            <!-- Overview Stat Cards -->
            <div class="stat-grid">
                <div class="stat-card <?php echo $overallFairScore >= 3 ? 'success' : ($overallFairScore >= 2 ? 'warning' : ($overallFairScore > 0 ? 'danger' : 'neutral')); ?>">
                    <div class="stat-value" style="color:<?php echo fairScoreColor($overallFairScore); ?>;"><?php echo number_format($overallFairScore, 2); ?></div>
                    <div class="stat-label"><?php echo e(t('grc-fairscore.csf_maturity_score')); ?></div>
                    <div class="stat-sub"><?php echo fairScoreLabel($overallFairScore); ?> <?php echo e(t('grc-fairscore.scale_1_4')); ?></div>
                    <div class="fairscore-ring">
                        <?php
                        $ringPct = $overallFairScore > 0 ? ($overallFairScore / 4) * 100 : 0;
                        $ringCirc = 2 * M_PI * 22;
                        $ringOffset = $ringCirc - ($ringCirc * $ringPct / 100);
                        ?>
                        <svg viewBox="0 0 56 56">
                            <circle class="ring-track" cx="28" cy="28" r="22"/>
                            <circle class="ring-fill" cx="28" cy="28" r="22" stroke="<?php echo fairScoreColor($overallFairScore); ?>" stroke-dasharray="<?php echo round($ringCirc, 2); ?>" stroke-dashoffset="<?php echo round($ringOffset, 2); ?>"/>
                        </svg>
                    </div>
                </div>
                <div class="stat-card <?php echo $compliancePct >= 80 ? 'success' : ($compliancePct >= 50 ? 'warning' : 'danger'); ?>">
                    <div class="stat-value"><?php echo number_format($compliancePct, 1); ?>%</div>
                    <div class="stat-label"><?php echo e(t('grc-fairscore.compliance_rate')); ?></div>
                    <div class="stat-sub"><?php echo $totalConforming; ?> <?php echo e(t('grc-fairscore.of')); ?> <?php echo $totalApplicable; ?> <?php echo e(t('grc-fairscore.applicable_controls')); ?></div>
                </div>
                <div class="stat-card info">
                    <div class="stat-value"><?php echo number_format($answeredPct, 1); ?>%</div>
                    <div class="stat-label"><?php echo e(t('grc-fairscore.questions_answered')); ?></div>
                    <div class="stat-sub"><?php echo $totalAnswered; ?> <?php echo e(t('grc-fairscore.of')); ?> <?php echo $totalQuestions; ?> <?php echo e(t('grc-fairscore.total')); ?></div>
                </div>
                <div class="stat-card <?php echo $gapCount > 0 ? 'danger' : 'success'; ?>">
                    <div class="stat-value"><?php echo $gapCount; ?></div>
                    <div class="stat-label"><?php echo e(t('grc-fairscore.gaps_found')); ?></div>
                    <div class="stat-sub"><?php
                        $ncCount = 0; $pCount = 0;
                        foreach ($gaps as $g) {
                            if (($g['conformity_status'] ?? '') === 'non_conforming') $ncCount++;
                            else $pCount++;
                        }
                        echo $ncCount . t('grc-fairscore.non_conforming_sep') . $pCount . t('grc-fairscore.partial_sep');
                    ?></div>
                </div>
            </div>

            <!-- Radar Chart - Centerpiece -->
            <div class="chart-row">
                <div class="chart-card chart-full">
                    <h3><?php echo e(t('grc-fairscore.domain_maturity_radar')); ?></h3>
                    <div class="radar-container">
                        <div class="radar-wrap">
                            <canvas id="radarChart"></canvas>
                        </div>
                        <div class="radar-legend" id="radarLegend">
                            <?php foreach ($domainScores as $ds):
                                $score = $ds['average_score'] !== null ? (float)$ds['average_score'] : 0;
                                $color = fairScoreColor($score ?: null);
                            ?>
                            <div class="radar-legend-item">
                                <span class="radar-legend-dot" style="background:<?php echo $color; ?>;"></span>
                                <span><?php echo e($ds['domain_code']); ?></span>
                                <span class="radar-legend-score" style="color:<?php echo $color; ?>;"><?php echo $score > 0 ? number_format($score, 1) : '-'; ?></span>
                            </div>
                            <?php endforeach; ?>
                            <?php if (empty($domainScores)): ?>
                            <div style="font-size:13px;color:#6b7280;"><?php echo e(t('grc-fairscore.no_domain_scores_yet')); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Framework Compliance + Maturity Trend -->
            <div class="chart-row">
                <div class="chart-card">
                    <h3><?php echo e(t('grc-fairscore.framework_compliance')); ?></h3>
                    <?php if (empty($frameworkCompliance)): ?>
                    <p style="color:#6b7280;font-size:13px;text-align:center;padding:30px 0;"><?php echo e(t('grc-fairscore.no_framework_mappings')); ?></p>
                    <?php else: ?>
                    <div style="padding:8px 0;">
                        <?php foreach ($frameworkCompliance as $fc):
                            $pct = $fc['compliance_pct'] !== null ? (float)$fc['compliance_pct'] : 0;
                            $barColor = $pct >= 80 ? '#28a745' : ($pct >= 50 ? '#f59e0b' : '#dc3545');
                            $showInside = $pct >= 20;
                        ?>
                        <div class="fw-compliance-item">
                            <span class="fw-code"><?php echo e($fc['framework_code']); ?></span>
                            <div class="fw-bar-wrap">
                                <div class="fw-bar-fill" style="width:<?php echo max($pct, 2); ?>%;background:<?php echo $barColor; ?>;">
                                    <?php if ($showInside): ?>
                                    <span class="fw-bar-label"><?php echo number_format($pct, 1); ?>%</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if (!$showInside): ?>
                            <span class="fw-bar-label-outside"><?php echo number_format($pct, 1); ?>%</span>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="chart-card">
                    <h3><?php echo e(t('grc-fairscore.domain_score_distribution')); ?></h3>
                    <canvas id="domainBarChart"></canvas>
                </div>
            </div>

            <!-- Domain Score Cards -->
            <h2 class="section-header"><?php echo e(t('grc-fairscore.domain_scores')); ?></h2>
            <?php if (empty($domainScores)): ?>
            <p style="color:#6b7280;font-size:13px;"><?php echo e(t('grc-fairscore.no_domain_scores_calc')); ?> <a href="grc-assessment.php?id=<?php echo $selectedId; ?>" style="color:#3b82f6;"><?php echo e(t('grc-fairscore.complete_the_assessment')); ?></a> <?php echo e(t('grc-fairscore.to_generate_scores')); ?></p>
            <?php else: ?>
            <div class="domain-grid">
                <?php foreach ($domainScores as $ds):
                    $score = $ds['average_score'] !== null ? (float)$ds['average_score'] : 0;
                    $color = fairScoreColor($score ?: null);
                    $barPct = $score > 0 ? ($score / 4) * 100 : 0;
                    $conf = (int)($ds['conforming_count'] ?? 0);
                    $part = (int)($ds['partial_count'] ?? 0);
                    $nc = (int)($ds['non_conforming_count'] ?? 0);
                    $qTotal = (int)($ds['questions_total'] ?? 0);
                    $qAnswered = (int)($ds['questions_answered'] ?? 0);
                ?>
                <div class="domain-card">
                    <div class="domain-accent" style="background:<?php echo $color; ?>;"></div>
                    <div class="domain-code"><?php echo e($ds['domain_code']); ?></div>
                    <div class="domain-name"><?php echo e($ds['domain_name']); ?></div>
                    <div class="domain-score-big" style="color:<?php echo $color; ?>;"><?php echo $score > 0 ? number_format($score, 1) : '-'; ?></div>
                    <div class="domain-score-label"><?php echo fairScoreLabel($score ?: null); ?></div>
                    <div class="domain-bar">
                        <div class="domain-bar-fill" style="width:<?php echo $barPct; ?>%;background:<?php echo $color; ?>;"></div>
                    </div>
                    <div class="domain-stats">
                        <span><span class="dot" style="background:#28a745;"></span> <?php echo $conf; ?></span>
                        <span><span class="dot" style="background:#f59e0b;"></span> <?php echo $part; ?></span>
                        <span><span class="dot" style="background:#dc3545;"></span> <?php echo $nc; ?></span>
                        <span style="margin-left:auto;color:#9ca3af;"><?php echo $qAnswered; ?>/<?php echo $qTotal; ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Risk Heatmap -->
            <?php if ($totalRisks > 0): ?>
            <h2 class="section-header"><?php echo e(t('grc-fairscore.risk_heatmap')); ?></h2>
            <div class="heatmap-wrapper">
                <h3><?php echo e(t('grc-fairscore.heatmap_heading_prefix')); ?> (<?php echo $totalRisks; ?> <?php echo e($totalRisks !== 1 ? t('grc-fairscore.active_risks') : t('grc-fairscore.active_risk')); ?>)</h3>
                <div style="text-align:left;font-size:11px;color:#6b7280;margin-bottom:4px;"><?php echo e(t('grc-fairscore.impact')); ?> &rarr;</div>
                <div class="heatmap">
                    <?php
                    for ($l = 5; $l >= 1; $l--):
                    ?>
                    <div class="heatmap-label"><?php echo $l; ?></div>
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <div class="heatmap-cell <?php echo riskHeatColor($l, $i, $rc); ?>"><?php echo $heatmapData[$l][$i] > 0 ? $heatmapData[$l][$i] : ''; ?></div>
                    <?php endfor; ?>
                    <?php endfor; ?>
                    <div class="heatmap-label"></div>
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <div class="heatmap-label"><?php echo $i; ?></div>
                    <?php endfor; ?>
                </div>
                <div style="text-align:left;font-size:11px;color:#6b7280;margin-top:4px;"><?php echo e(t('grc-fairscore.likelihood')); ?> &uarr;</div>
                <p style="margin:12px 0 0;font-size:12px;"><a href="grc-risks.php" style="color:#3b82f6;text-decoration:none;"><?php echo e(t('grc-fairscore.view_risk_register')); ?> &rarr;</a></p>
            </div>
            <?php endif; ?>

            <!-- Gap Analysis Summary -->
            <?php if (!empty($gaps)): ?>
            <h2 class="section-header"><?php echo e(t('grc-fairscore.gap_analysis')); ?></h2>
            <div class="chart-card" style="margin-bottom:30px;">
                <table class="gap-table">
                    <thead>
                        <tr>
                            <th><?php echo e(t('grc-fairscore.severity')); ?></th>
                            <th><?php echo e(t('grc-fairscore.domain')); ?></th>
                            <th><?php echo e(t('grc-fairscore.question_ref')); ?></th>
                            <th><?php echo e(t('grc-fairscore.finding')); ?></th>
                            <th><?php echo e(t('grc-fairscore.framework_impact')); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $displayGaps = array_slice($gaps, 0, 20);
                        foreach ($displayGaps as $g):
                            $severity = $g['conformity_status'] ?? 'partial';
                            $fwImpact = [];
                            if (!empty($g['framework_impact'])) {
                                foreach ($g['framework_impact'] as $fi) {
                                    $fwImpact[] = e($fi['framework_code'] . ':' . $fi['requirement_ref']);
                                }
                            }
                        ?>
                        <tr>
                            <td><span class="severity-badge severity-<?php echo e($severity); ?>"><?php echo e(ucfirst(str_replace('_', ' ', $severity))); ?></span></td>
                            <td style="font-weight:500;"><?php echo e($g['domain_code']); ?></td>
                            <td><a href="grc-assessment.php?id=<?php echo $selectedId; ?>&question=<?php echo (int)$g['question_id']; ?>" style="color:#3b82f6;text-decoration:none;"><?php echo e($g['question_ref']); ?></a></td>
                            <td style="max-width:300px;"><?php echo e(mb_strimwidth($g['question_text'] ?? '', 0, 120, '...')); ?></td>
                            <td style="font-size:11px;color:#6b7280;"><?php echo implode(', ', $fwImpact) ?: '-'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (count($gaps) > 20): ?>
                <p style="font-size:12px;color:#6b7280;margin:12px 0 0;text-align:center;"><?php echo e(t('grc-fairscore.showing_20_of')); ?> <?php echo count($gaps); ?> <?php echo e(t('grc-fairscore.gaps_dot')); ?> <a href="grc-assessment.php?id=<?php echo $selectedId; ?>" style="color:#3b82f6;text-decoration:none;"><?php echo e(t('grc-fairscore.view_all_in_assessment')); ?></a></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Maturity Targets vs Actual -->
            <?php
            $hasTargets = false;
            foreach ($targets as $t) {
                if (!empty($t['target_score']) && $t['target_score'] > 0) { $hasTargets = true; break; }
            }
            ?>
            <?php if ($hasTargets): ?>
            <h2 class="section-header"><?php echo e(t('grc-fairscore.maturity_targets')); ?></h2>
            <div class="chart-row" style="margin-bottom:10px;">
                <div class="chart-card chart-full">
                    <h3><?php echo e(t('grc-fairscore.target_comparison_radar')); ?></h3>
                    <div style="max-width:520px;margin:0 auto;">
                        <canvas id="targetRadarChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="target-grid">
                <?php foreach ($targets as $t):
                    if (empty($t['target_score']) || $t['target_score'] <= 0) continue;
                    $targetScore = (float)$t['target_score'];
                    // Find actual score from domain scores
                    $actualScore = 0;
                    foreach ($domainScores as $ds) {
                        if ($ds['domain_code'] === $t['domain_code']) {
                            $actualScore = $ds['average_score'] !== null ? (float)$ds['average_score'] : 0;
                            break;
                        }
                    }
                    $actualPct = $targetScore > 0 ? min(($actualScore / $targetScore) * 100, 100) : 0;
                    $targetPctOf4 = ($targetScore / 4) * 100;
                    $actualPctOf4 = ($actualScore / 4) * 100;
                    $barColor = $actualScore >= $targetScore ? '#28a745' : ($actualScore >= $targetScore * 0.75 ? '#f59e0b' : '#dc3545');
                    $statusText = $actualScore >= $targetScore ? t('grc-fairscore.target_met') : t('grc-fairscore.below_target', number_format($targetScore - $actualScore, 1));
                    $statusColor = $actualScore >= $targetScore ? '#065f46' : '#991b1b';
                ?>
                <div class="target-card">
                    <div class="target-header">
                        <span class="target-domain"><?php echo e($t['domain_name']); ?></span>
                        <span class="target-code"><?php echo e($t['domain_code']); ?></span>
                    </div>
                    <div class="target-bar-wrap">
                        <div class="target-bar-actual" style="width:<?php echo $actualPctOf4; ?>%;background:<?php echo $barColor; ?>;opacity:0.7;"></div>
                        <div class="target-bar-marker" style="left:<?php echo $targetPctOf4; ?>%;" title="<?php echo e(t('grc-fairscore.target', number_format($targetScore, 1))); ?>"></div>
                    </div>
                    <div class="target-values">
                        <span class="target-actual-val" style="color:<?php echo $barColor; ?>;"><?php echo e(t('grc-fairscore.actual', number_format($actualScore, 1))); ?></span>
                        <span class="target-target-val"><?php echo e(t('grc-fairscore.target', number_format($targetScore, 1))); ?></span>
                    </div>
                    <div class="target-status" style="color:<?php echo $statusColor; ?>;"><?php echo e($statusText); ?></div>
                    <?php if (!empty($t['target_date'])): ?>
                    <div style="font-size:11px;color:#9ca3af;margin-top:2px;"><?php echo e(t('grc-fairscore.due', date('M j, Y', strtotime($t['target_date'])))); ?></div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php endif; /* end if $assessment */ ?>

        </main>
    </div>

    <!-- Footer -->
    <footer class="section footer-modern bg-gray-13">
        <div class="footer-modern-body">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                    <?php if (!empty($theme['footer_logo_url'])): ?>
                        <a class="brand" href="index.php">
                            <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="Footer Logo" style="max-height: 45px;">
                        </a>
                    <?php endif; ?>
                    <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                </div>
                <p class="rights" style="margin: 0;">
                    <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                    <span class="copyright-year"><?php echo date('Y'); ?></span>
                    <span>.&nbsp;</span>
                    <span><?php echo e(t('grc-fairscore.all_rights_reserved')); ?></span>
                </p>
            </div>
        </div>
    </footer>
</div>

