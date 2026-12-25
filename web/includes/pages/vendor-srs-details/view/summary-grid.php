<?php /*
   vendor-srs-details.php: Score cards and vendor information grid. Included in place; runs in the page's scope.
*/ ?>
            <div class="grid">
                <?php if ($latestScore): ?>
                <div class="card">
                    <h3><?php echo e($upguardName); ?> Score</h3>
                    <div class="score-display">
                        <?php
                        $score = intval($latestScore['score']);
                        // Recalculate grade using current configurable thresholds
                        $grade = $srsService->calculateGrade($score);
                        $gradeClass = 'grade-' . strtolower($grade);
                        ?>
                        <span class="score-value"><?php echo displayUpguardScore($score, $upguardDisplayMode, $upguardMaxScore); ?></span>
                        <span class="score-grade <?php echo $gradeClass; ?>"><?php echo $grade; ?></span>
                        <div class="score-label"><?php echo $upguardDisplayMode === 'percentage' ? 'percentage score' : 'out of ' . e($upguardMaxScore); ?></div>
                        <div class="score-date"><?php echo e(t('vendor-srs-details.scored_on_prefix')); ?> <?php echo date('M j, Y g:i A', strtotime($latestScore['scored_at'])); ?></div>
                    </div>

                    <div class="risk-counts">
                        <div class="risk-count critical" style="cursor: pointer;" data-action="scrollToSection" data-arg="upguard-risks" title="Jump to Identified Risks">
                            <div class="count"><?php echo intval($latestScore['critical_risks'] ?? 0); ?></div>
                            <div class="label"><?php echo e(t('vendor-srs-details.col_critical')); ?></div>
                        </div>
                        <div class="risk-count high" style="cursor: pointer;" data-action="scrollToSection" data-arg="upguard-risks" title="Jump to Identified Risks">
                            <div class="count"><?php echo intval($latestScore['high_risks']); ?></div>
                            <div class="label"><?php echo e(t('vendor-srs-details.col_high')); ?></div>
                        </div>
                        <div class="risk-count medium" style="cursor: pointer;" data-action="scrollToSection" data-arg="upguard-risks" title="Jump to Identified Risks">
                            <div class="count"><?php echo intval($latestScore['medium_risks']); ?></div>
                            <div class="label"><?php echo e(t('vendor-srs-details.col_medium')); ?></div>
                        </div>
                        <div class="risk-count low" style="cursor: pointer;" data-action="scrollToSection" data-arg="upguard-risks" title="Jump to Identified Risks">
                            <div class="count"><?php echo intval($latestScore['low_risks']); ?></div>
                            <div class="label"><?php echo e(t('vendor-srs-details.col_low')); ?></div>
                        </div>
                        <div class="risk-count info" style="cursor: pointer;" data-action="scrollToSection" data-arg="upguard-risks" title="Jump to Identified Risks">
                            <div class="count"><?php echo intval($latestScore['info_risks']); ?></div>
                            <div class="label"><?php echo e(t('vendor-srs-details.col_info')); ?></div>
                        </div>
                    </div>

                    <?php
                    // Display category scores if available
                    $categoryScores = [];
                    if (!empty($latestScore['category_scores'])) {
                        $categoryScores = is_string($latestScore['category_scores'])
                            ? json_decode($latestScore['category_scores'], true)
                            : $latestScore['category_scores'];
                    }
                    if (!empty($categoryScores)):
                    ?>
                    <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid #f0f0f0;">
                        <h4 style="font-size: 11px; color: #666; margin: 0 0 8px 0; font-weight: 600;"><?php echo e(t('vendor-srs-details.category_scores')); ?></h4>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(100px, 1fr)); gap: 6px;">
                            <?php foreach ($categoryScores as $category => $catScore): ?>
                                <?php
                                // Convert camelCase to Title Case
                                $categoryName = preg_replace('/([a-z])([A-Z])/', '$1 $2', $category);
                                $categoryName = ucwords($categoryName);

                                $catScoreInt = is_numeric($catScore) ? intval($catScore) : 0;
                                // Convert category score for display
                                $catDisplayVal = ($upguardDisplayMode === 'percentage' && $upguardMaxScore > 0)
                                    ? (int)floor(($catScoreInt / $upguardMaxScore) * 100)
                                    : $catScoreInt;

                                // Use percentage for coloring (normalize to 0-100 for consistent color mapping)
                                $catPct = $upguardMaxScore > 0 ? ($catScoreInt / $upguardMaxScore) * 100 : 0;
                                $scoreColor = '#6b7280';
                                if ($catPct >= 85) {
                                    $scoreColor = '#166534'; // Green
                                } elseif ($catPct >= 65) {
                                    $scoreColor = '#15803d'; // Light green
                                } elseif ($catPct >= 45) {
                                    $scoreColor = '#ca8a04'; // Yellow
                                } elseif ($catPct >= 25) {
                                    $scoreColor = '#ea580c'; // Orange
                                } else {
                                    $scoreColor = '#dc2626'; // Red
                                }
                                ?>
                                <div style="background: #f8f9fa; padding: 6px; border-radius: 4px; text-align: center;">
                                    <div style="font-size: 9px; color: #666; margin-bottom: 2px; text-transform: uppercase; letter-spacing: 0.3px;">
                                        <?php echo e($categoryName); ?>
                                    </div>
                                    <div style="font-size: 16px; font-weight: 700; color: <?php echo $scoreColor; ?>;">
                                        <?php echo $catDisplayVal; ?><?php echo $upguardDisplayMode === 'percentage' ? '%' : ''; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($shodanLatestScore): ?>
                <div class="card">
                    <h3><?php echo e($shodanName); ?> Score</h3>
                    <div class="score-display">
                        <?php
                        $shodanScore = intval($shodanLatestScore['score']);
                        $shodanGrade = $shodanService->gradeOf($shodanLatestScore); // null: too little was checked
                        $shodanGradeClass = 'grade-' . strtolower((string)$shodanGrade);
                        $shodanTrafficLight = $shodanLatestScore['traffic_light'] ?? null;
                        $tlColors = ['green' => '#16a34a', 'yellow' => '#eab308', 'red' => '#dc2626'];
                        $tlLabels = ['green' => t('vendor-srs-details.tl_acceptable'), 'yellow' => t('vendor-srs-details.tl_needs_improvement'), 'red' => t('vendor-srs-details.tl_unacceptable')];
                        ?>
                        <?php if ($shodanGrade !== null): ?>
                        <span class="score-value"><?php echo $shodanScore; ?>%</span>
                        <span class="score-grade <?php echo $shodanGradeClass; ?>"><?php echo $shodanGrade; ?></span>
                        <?php else: ?>
                        <span class="score-value" style="font-size: 20px;" data-not-enough><?php echo e(t('vendor-srs-details.not_enough')); ?></span>
                        <?php endif; ?>
                        <?php if ($shodanTrafficLight): ?>
                        <span style="display: inline-block; width: 18px; height: 18px; border-radius: 50%; background: <?php echo $tlColors[$shodanTrafficLight] ?? '#9ca3af'; ?>; vertical-align: middle; margin-left: 8px; box-shadow: 0 0 6px <?php echo $tlColors[$shodanTrafficLight] ?? '#9ca3af'; ?>;" title="Risk: <?php echo e($tlLabels[$shodanTrafficLight] ?? 'Unknown'); ?>"></span>
                        <?php endif; ?>
                        <?php if ($shodanGrade !== null): ?>
                        <div class="score-label">percentage score (<?php echo e($shodanName); ?>)</div>
                        <?php endif; if (isset($shodanLatestScore['coverage'])): ?>
                        <div style="font-size: 11px; color: #6b7280; margin-top: 2px;" data-coverage="<?php echo (int)$shodanLatestScore['coverage']; ?>"><?php echo e(t('vendor-srs-details.checked_share', (int)$shodanLatestScore['coverage'])); if ($shodanGrade === null) echo '<br>' . e(t('vendor-srs-details.not_enough_why', ShodanClient::MIN_COVERAGE)); ?></div>
                        <?php endif; ?>
                        <div class="score-date"><?php echo e(t('vendor-srs-details.scored_on_prefix')); ?> <?php echo date('M j, Y g:i A', strtotime($shodanLatestScore['scored_at'])); ?></div>
                    </div>

                    <?php
                    // Enhanced category scores display
                    $shodanCategoryScores = null;
                    if (!empty($shodanLatestScore['category_scores'])) {
                        $shodanCategoryScores = is_string($shodanLatestScore['category_scores'])
                            ? json_decode($shodanLatestScore['category_scores'], true)
                            : $shodanLatestScore['category_scores'];
                    }

                    if ($shodanCategoryScores):
                        $categoryLabels = [
                            'tls_crypto' => 'TLS / Crypto',
                            'network_security' => 'Network Security',
                            'app_hardening' => 'App Hardening',
                            'vuln_exposure' => 'Vulnerability Exposure',
                            'email_security' => 'Email Security',
                        ];
                        $shodanWeights = $shodanService->getCategoryWeights();
                        $shodanCategoryScores += array_fill_keys(array_keys($shodanWeights), null); // null: not checked
                        $categoryWeights = [];
                        foreach ($shodanWeights as $wk => $wv) {
                            $categoryWeights[$wk] = $wv . '%';
                        }
                    ?>
                    <div style="margin-top: 15px; padding-top: 12px; border-top: 1px solid #f0f0f0;">
                        <h4 style="font-size: 12px; color: #666; margin: 0 0 10px 0; font-weight: 600;"><?php echo e(t('vendor-srs-details.category_scores')); ?></h4>
                        <?php foreach ($shodanCategoryScores as $catKey => $catScore):
                            $catScoreInt = intval($catScore);
                            $barColor = '#6b7280';
                            if ($catScoreInt >= 80) $barColor = '#16a34a';
                            elseif ($catScoreInt >= 60) $barColor = '#65a30d';
                            elseif ($catScoreInt >= 40) $barColor = '#eab308';
                            elseif ($catScoreInt >= 20) $barColor = '#ea580c';
                            else $barColor = '#dc2626';
                        ?>
                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px; cursor: pointer;" data-action="scrollToCategory" data-arg="<?php echo e($catKey); ?>" title="Click to jump to <?php echo e($categoryLabels[$catKey] ?? $catKey); ?> signals">
                            <div style="width: 120px; font-size: 11px; color: #555; text-align: right;">
                                <?php echo e($categoryLabels[$catKey] ?? ucwords(str_replace('_', ' ', $catKey))); ?>
                                <span style="color: #999; font-size: 9px;">(<?php echo e($categoryWeights[$catKey] ?? ''); ?>)</span>
                            </div>
                            <?php if ($catScore === null): ?>
                            <div style="flex: 1; font-size: 11px; color: #6b7280;"><?php echo e(t('vendor-srs-details.area_unchecked')); ?></div>
                            <?php else: ?>
                            <div style="flex: 1; background: #f3f4f6; border-radius: 4px; height: 16px; overflow: hidden;">
                                <div style="width: <?php echo $catScoreInt; ?>%; height: 100%; background: <?php echo $barColor; ?>; border-radius: 4px; transition: width 0.5s;"></div>
                            </div>
                            <div style="width: 36px; font-size: 12px; font-weight: 700; color: <?php echo $barColor; ?>; text-align: right;"><?php echo $catScoreInt; ?>%</div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-top: 15px;">
                        <?php
                        $shodanPositive = intval($shodanLatestScore['positive_count'] ?? 0);
                        $shodanNegative = intval($shodanLatestScore['negative_count'] ?? 0);
                        if ($shodanPositive > 0 || $shodanNegative > 0):
                        ?>
                        <div style="text-align: center; padding: 10px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; cursor: pointer;" data-action="scrollToSection" data-arg="shodan-signals" title="Jump to Security Signals">
                            <div style="font-size: 24px; font-weight: 700; color: #16a34a;"><?php echo $shodanPositive; ?></div>
                            <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-srs-details.positive_signals')); ?></div>
                        </div>
                        <div style="text-align: center; padding: 10px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; cursor: pointer;" data-action="scrollToSection" data-arg="shodan-signals" title="Jump to Security Signals">
                            <div style="font-size: 24px; font-weight: 700; color: #dc2626;"><?php echo $shodanNegative; ?></div>
                            <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-srs-details.negative_signals')); ?></div>
                        </div>
                        <div style="text-align: center; padding: 10px; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; cursor: pointer;" data-action="scrollToSection" data-arg="shodan-findings" title="Jump to Raw Findings">
                            <div style="font-size: 24px; font-weight: 700; color: #0284c7;"><?php echo intval($shodanLatestScore['open_ports_count']); ?></div>
                            <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-srs-details.col_open_ports')); ?></div>
                        </div>
                        <?php if (!empty($shodanWaivers)): ?>
                        <div style="text-align: center; padding: 10px; background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 8px; cursor: pointer;" data-action="scrollToSection" data-arg="shodan-signals" title="Jump to Security Signals">
                            <div style="font-size: 24px; font-weight: 700; color: #4f46e5;"><?php echo count($shodanWaivers); ?></div>
                            <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-srs-details.waived_risks_label')); ?></div>
                        </div>
                        <?php else: ?>
                        <div style="text-align: center; padding: 10px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; cursor: pointer;" data-action="scrollToSection" data-arg="cat_section_vuln_exposure" title="Jump to Vulnerability Exposure">
                            <div style="font-size: 24px; font-weight: 700; color: #dc2626;"><?php echo intval($shodanLatestScore['vuln_count']); ?></div>
                            <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-srs-details.total_cves_label')); ?></div>
                        </div>
                        <?php endif; ?>
                        <?php else: ?>
                        <div style="text-align: center; padding: 10px; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; cursor: pointer;" data-action="scrollToSection" data-arg="shodan-findings" title="Jump to Findings">
                            <div style="font-size: 24px; font-weight: 700; color: #0284c7;"><?php echo intval($shodanLatestScore['open_ports_count']); ?></div>
                            <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-srs-details.col_open_ports')); ?></div>
                        </div>
                        <div style="text-align: center; padding: 10px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; cursor: pointer;" data-action="scrollToSection" data-arg="shodan-findings" title="Jump to Findings">
                            <div style="font-size: 24px; font-weight: 700; color: #dc2626;"><?php echo intval($shodanLatestScore['critical_vulns']); ?></div>
                            <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-srs-details.critical_cves_label')); ?></div>
                        </div>
                        <div style="text-align: center; padding: 10px; background: #fff7ed; border: 1px solid #fed7aa; border-radius: 8px; cursor: pointer;" data-action="scrollToSection" data-arg="shodan-findings" title="Jump to Findings">
                            <div style="font-size: 24px; font-weight: 700; color: #ea580c;"><?php echo intval($shodanLatestScore['high_vulns']); ?></div>
                            <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-srs-details.high_cves_label')); ?></div>
                        </div>
                        <div style="text-align: center; padding: 10px; background: #fefce8; border: 1px solid #fef08a; border-radius: 8px; cursor: pointer;" data-action="scrollToSection" data-arg="shodan-findings" title="Jump to Findings">
                            <div style="font-size: 24px; font-weight: 700; color: #ca8a04;"><?php echo intval($shodanLatestScore['medium_vulns'] + $shodanLatestScore['low_vulns']); ?></div>
                            <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-srs-details.medlow_cves_label')); ?></div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php
                    // Subdomains scanned
                    $shodanSubdomains = [];
                    if (!empty($shodanLatestScore['subdomains_scanned'])) {
                        $shodanSubdomains = is_string($shodanLatestScore['subdomains_scanned'])
                            ? json_decode($shodanLatestScore['subdomains_scanned'], true) ?: []
                            : $shodanLatestScore['subdomains_scanned'];
                    }
                    if (!empty($shodanSubdomains)):
                    ?>
                    <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid #f0f0f0;">
                        <span style="font-size: 11px; color: #666; font-weight: 600; cursor: pointer; user-select: none;" data-toggle="shodanSubsList" data-toggle-arrow="shodanSubsArrow">
                            <span id="shodanSubsArrow" style="font-size: 9px; margin-right: 3px; display: inline-block;">&#9654;</span>
                            <?php echo e(t('vendor-srs-details.subdomains_scanned_label')); ?> (<?php echo count($shodanSubdomains); ?>)
                        </span>
                        <div id="shodanSubsList" style="display: none; margin-top: 6px; font-size: 12px; color: #333; font-family: monospace; padding: 6px 8px; background: #f9fafb; border-radius: 4px; line-height: 1.8;">
                            <?php echo e(implode(', ', $shodanSubdomains)); ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php
                    $shodanIPs = [];
                    if (!empty($shodanLatestScore['ip_addresses'])) {
                        $shodanIPs = json_decode($shodanLatestScore['ip_addresses'], true) ?: [];
                    }
                    if (!empty($shodanIPs)):
                    ?>
                    <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #f0f0f0;">
                        <span style="font-size: 11px; color: #666; font-weight: 600; cursor: pointer; user-select: none;" data-toggle="shodanIPsList" data-toggle-arrow="shodanIPsArrow">
                            <span id="shodanIPsArrow" style="font-size: 9px; margin-right: 3px; display: inline-block;">&#9654;</span>
                            <?php echo e(t('vendor-srs-details.ips_scanned_label')); ?> (<?php echo count($shodanIPs); ?>)
                        </span>
                        <div id="shodanIPsList" style="display: none; margin-top: 6px; font-size: 12px; color: #333; font-family: monospace; padding: 6px 8px; background: #f9fafb; border-radius: 4px; line-height: 1.8;">
                            <?php echo e(implode(', ', $shodanIPs)); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php
                // Custom Score Card
                $customScoringEnabled = getAppConfig('custom_scoring_enabled', '0') === '1';
                if ($customScoringEnabled):
                    $customScore = $vendor['custom_score'] ?? null;
                    $customGrade = null;
                    if ($customScore !== null && (int)$customScore > 0) {
                        $customGrade = ScoreGrade::forPercent((int)$customScore);
                    }
                ?>
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <h3 style="margin: 0;"><?php echo e(t('vendor-srs-details.custom_score')); ?></h3>
                    </div>
                    <?php if ($customScore !== null && (int)$customScore > 0): ?>
                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">
                        <span style="font-size: 32px; font-weight: 700; color: #1f2937;"><?php echo (int)$customScore; ?>%</span>
                        <?php
                        $cgColor = $customGrade === 'A' ? '#166534' : ($customGrade === 'B' ? '#15803d' : ($customGrade === 'C' ? '#ca8a04' : ($customGrade === 'D' ? '#ea580c' : '#dc2626')));
                        $cgBg = $customGrade === 'A' ? '#f0fdf4' : ($customGrade === 'B' ? '#f0fdf4' : ($customGrade === 'C' ? '#fefce8' : ($customGrade === 'D' ? '#fff7ed' : '#fef2f2')));
                        ?>
                        <span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 50%; font-weight: 700; font-size: 16px; background: <?php echo $cgBg; ?>; color: <?php echo $cgColor; ?>;"><?php echo $customGrade; ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!$isStakeholderView): ?>
                    <form method="POST" style="margin: 0;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="_scroll" value="0" class="scroll-tracker">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <input type="number" name="custom_score" min="1" max="100" class="form-control" style="width: 100px;" value="<?php echo $customScore !== null ? (int)$customScore : ''; ?>" placeholder="1-100">
                            <button type="submit" name="update_custom_score" class="btn btn-primary" style="padding: 6px 14px; font-size: 12px;"><?php echo e(t('vendor-srs-details.save')); ?></button>
                            <?php if ($customScore !== null): ?>
                            <button type="submit" name="update_custom_score" class="btn btn-secondary" style="padding: 6px 14px; font-size: 12px;" data-set-field="custom_score" data-set-value="null"><?php echo e(t('vendor-srs-details.un_score')); ?></button>
                            <?php endif; ?>
                        </div>
                        <div style="font-size: 11px; color: #9ca3af; margin-top: 4px;"><?php echo e(t('vendor-srs-details.custom_score_hint')); ?></div>
                    </form>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php
                // Combined Score Summary Card -- only show when 2+ score sources exist
                $combined = $srsService->getCombinedScore($vendor);
                if ($combined['source_count'] >= 2):
                    $combGrade = $combined['grade'];
                    $combScore = $combined['score'];
                    $combColor = $combGrade === 'A' ? '#166534' : ($combGrade === 'B' ? '#15803d' : ($combGrade === 'C' ? '#ca8a04' : ($combGrade === 'D' ? '#ea580c' : '#dc2626')));
                    $combBg = $combGrade === 'A' ? '#f0fdf4' : ($combGrade === 'B' ? '#f0fdf4' : ($combGrade === 'C' ? '#fefce8' : ($combGrade === 'D' ? '#fff7ed' : '#fef2f2')));

                    // Build source labels
                    $sources = [];
                    if (!empty($vendor['current_srs_score']) && (int)$vendor['current_srs_score'] > 0) $sources[] = $upguardName;
                    if (!empty($vendor['current_shodan_score']) && (int)$vendor['current_shodan_score'] > 0) $sources[] = $shodanName;
                    if (!empty($vendor['custom_score']) && (int)$vendor['custom_score'] > 0) $sources[] = 'Custom';
                ?>
                <div class="card" style="background: linear-gradient(135deg, #f8fafc 0%, #f0f4ff 100%); border: 1px solid #c7d2fe;">
                    <h3 style="margin: 0 0 12px 0;"><?php echo e(t('vendor-srs-details.combined_srs_score')); ?></h3>
                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
                        <span style="font-size: 36px; font-weight: 700; color: #1f2937;"><?php echo $combScore; ?>%</span>
                        <span style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 50%; font-weight: 700; font-size: 18px; background: <?php echo $combBg; ?>; color: <?php echo $combColor; ?>;"><?php echo $combGrade; ?></span>
                    </div>
                    <div style="font-size: 12px; color: #6b7280;"><?php echo e(t('vendor-srs-details.average_of_prefix')); ?> <?php echo e(implode(' + ', $sources)); ?></div>
                </div>
                <?php endif; ?>

                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <h3 style="margin: 0;"><?php echo e(t('vendor-srs-details.vendor_information')); ?></h3>
                        <a href="vendor-onboarding.php?id=<?php echo $vendorId; ?>" class="btn btn-secondary" style="padding: 5px 14px; font-size: 12px; text-decoration: none;"><?php echo e(t('vendor-srs-details.view')); ?></a>
                    </div>
                    <div class="info-grid" style="margin-top: 12px;">
                        <div class="info-item">
                            <label><?php echo e(t('vendor-srs-details.lbl_vendor_name')); ?></label>
                            <div class="value">
                                <?php echo e($vendor['vendor_name'] ?? 'Not specified'); ?>
                                <?php if (!$isStakeholderView && !$isAuditor): ?><a href="#" data-action="openVendorNameModal" style="margin-left: 8px; color: var(--theme-header-color); text-decoration: none; font-size: 12px; font-weight: 500;" title="<?php echo e(t('vendor-srs-details.edit_vendor_name')); ?>"><?php echo e(t('vendor-srs-details.edit')); ?></a><?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <label><?php echo e(t('vendor-srs-details.lbl_domain')); ?></label>
                            <div class="value"><?php echo e($vendor['vendor_domain'] ?? 'Not specified'); ?></div>
                        </div>
                        <div class="info-item">
                            <label><?php echo e(t('vendor-srs-details.lbl_vendor_tier')); ?></label>
                            <div class="value">
                                <?php if (!empty($vendor['vendor_tier'])): ?>
                                    <?php echo e($srsService->getTierDisplayName($vendor['vendor_tier'])); ?>
                                <?php else: ?>
                                    <span style="color: #dc3545; font-weight: 600;"><?php echo e(t('vendor-srs-details.not_tiered_yet')); ?></span>
                                <?php endif; ?>
                                <?php if (!$isStakeholderView && !$isAuditor): ?><a href="#" data-action="openTierModal" style="margin-left: 8px; color: var(--theme-header-color); text-decoration: none; font-size: 12px; font-weight: 500;" title="<?php echo e(t('vendor-srs-details.edit_vendor_tier')); ?>"><?php echo e(t('vendor-srs-details.edit')); ?></a><?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <label><?php echo e(t('vendor-srs-details.lbl_rescore_schedule')); ?></label>
                            <div class="value">
                                <?php if (!empty($vendor['vendor_tier'])): ?>
                                    <?php echo e($srsService->getTierIntervalDescription($vendor['vendor_tier'])); ?>
                                <?php else: ?>
                                    <span style="color: #999;"><?php echo e(t('vendor-srs-details.no_auto_rescore')); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <label><?php echo e(t('vendor-srs-details.lbl_vendor_type')); ?></label>
                            <div class="value">
                                <?php echo e($vendor['vendor_type'] ?? 'Not specified'); ?>
                                <?php if (!$isStakeholderView && !$isAuditor): ?><a href="#" data-action="openVendorTypeModal" style="margin-left: 8px; color: var(--theme-header-color); text-decoration: none; font-size: 12px; font-weight: 500;" title="<?php echo e(t('vendor-srs-details.edit_vendor_type')); ?>"><?php echo e(t('vendor-srs-details.edit')); ?></a><?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <label><?php echo e(t('vendor-srs-details.lbl_status')); ?></label>
                            <div class="value">
                                <?php echo e(ucfirst(str_replace('_', ' ', $vendor['status'] ?? 'Unknown'))); ?>
                                <?php if (!$isStakeholderView && !$isAuditor): ?><a href="#" data-action="openStatusModal" style="margin-left: 8px; color: var(--theme-header-color); text-decoration: none; font-size: 12px; font-weight: 500;" title="<?php echo e(t('vendor-srs-details.edit_vendor_status')); ?>"><?php echo e(t('vendor-srs-details.edit')); ?></a><?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <label><?php echo e(t('vendor-srs-details.lbl_stakeholder')); ?></label>
                            <div class="value">
                                <?php if ($assignedStakeholder): ?>
                                    <?php echo e($assignedStakeholder['full_name'] ?? $assignedStakeholder['username']); ?>
                                <?php else: ?>
                                    <span style="color: #999;"><?php echo e(t('vendor-srs-details.not_assigned')); ?></span>
                                <?php endif; ?>
                                <?php if (!$isStakeholderView && !$isAuditor): ?><a href="#" data-action="openStakeholderModal" style="margin-left: 8px; color: var(--theme-header-color); text-decoration: none; font-size: 12px; font-weight: 500;" title="<?php echo e(t('vendor-srs-details.edit_stakeholder')); ?>"><?php echo e(t('vendor-srs-details.edit')); ?></a><?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if (true): // Contact Information - always show ?>
                    <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #e5e7eb;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <h4 style="font-size: 14px; color: #666; margin: 0 0 10px 0;"><?php echo e(t('vendor-srs-details.contact_information')); ?></h4>
                            <?php if (!$isStakeholderView && !$isAuditor): ?><a href="#" data-action="openContactModal" style="color: var(--theme-header-color); text-decoration: none; font-size: 12px; font-weight: 500;" title="<?php echo e(t('vendor-srs-details.edit_contact')); ?>"><?php echo e(t('vendor-srs-details.edit')); ?></a><?php endif; ?>
                        </div>
                        <div class="info-grid">
                            <div class="info-item">
                                <label><?php echo e(t('vendor-srs-details.lbl_primary_contact')); ?></label>
                                <div class="value"><?php echo e($vendor['primary_contact_details'] ?? ''); ?><?php if (empty($vendor['primary_contact_details'])): ?><span style="color: #999;"><?php echo e(t('vendor-srs-details.not_specified')); ?></span><?php endif; ?></div>
                            </div>
                            <div class="info-item">
                                <label><?php echo e(t('vendor-srs-details.lbl_title')); ?></label>
                                <div class="value"><?php echo e($vendor['primary_contact_title'] ?? ''); ?><?php if (empty($vendor['primary_contact_title'])): ?><span style="color: #999;"><?php echo e(t('vendor-srs-details.not_specified')); ?></span><?php endif; ?></div>
                            </div>
                            <div class="info-item">
                                <label><?php echo e(t('vendor-srs-details.lbl_email')); ?></label>
                                <div class="value"><?php if (!empty($vendor['primary_contact_email'])): ?><a href="mailto:<?php echo e($vendor['primary_contact_email']); ?>" style="color: var(--theme-header-color); text-decoration: none;"><?php echo e($vendor['primary_contact_email']); ?></a><?php else: ?><span style="color: #999;"><?php echo e(t('vendor-srs-details.not_specified')); ?></span><?php endif; ?></div>
                            </div>
                            <div class="info-item">
                                <label><?php echo e(t('vendor-srs-details.lbl_phone')); ?></label>
                                <div class="value"><?php echo e($vendor['primary_contact_phone'] ?? ''); ?><?php if (empty($vendor['primary_contact_phone'])): ?><span style="color: #999;"><?php echo e(t('vendor-srs-details.not_specified')); ?></span><?php endif; ?></div>
                            </div>
                            <?php if (!empty($vendor['relationship_manager'])): ?>
                            <div class="info-item">
                                <label><?php echo e(t('vendor-srs-details.lbl_relationship_manager')); ?></label>
                                <div class="value"><?php echo e($vendor['relationship_manager']); ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($vendorAssessments)): ?>
                    <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #e5e7eb;">
                        <h4 style="font-size: 14px; color: #666; margin: 0 0 10px 0;"><?php echo e(t('vendor-srs-details.recent_assessments')); ?></h4>
                        <table style="font-size: 12px;">
                            <thead>
                                <tr>
                                    <th><?php echo e(t('vendor-srs-details.col_template')); ?></th>
                                    <th><?php echo e(t('vendor-srs-details.col_status')); ?></th>
                                    <th><?php echo e(t('vendor-srs-details.col_completed')); ?></th>
                                    <th><?php echo e(t('vendor-srs-details.col_action')); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vendorAssessments as $assessment): ?>
                                <tr>
                                    <td><?php echo e($assessment['template_name']); ?></td>
                                    <td>
                                        <span class="badge" style="background: <?php echo $assessment['status'] === 'completed' ? '#dcfce7' : ($assessment['status'] === 'in_progress' ? '#fef3c7' : '#f3f4f6'); ?>; color: <?php echo $assessment['status'] === 'completed' ? '#166534' : ($assessment['status'] === 'in_progress' ? '#92400e' : '#6b7280'); ?>;">
                                            <?php echo e(ucfirst(str_replace('_', ' ', $assessment['status']))); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $assessment['completed_at'] ? date('M j, Y', strtotime($assessment['completed_at'])) : '-'; ?></td>
                                    <td>
                                        <a href="vendor-assessment-view.php?id=<?php echo $assessment['id']; ?>" target="_blank" style="color: var(--theme-header-color); text-decoration: none; font-weight: 500;"><?php echo e(t('vendor-srs-details.view')); ?></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
