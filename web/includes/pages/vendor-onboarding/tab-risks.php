<?php // vendor-onboarding: Risks tab: score cards. ?>
                    <div style="background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 25px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <h3 style="margin: 0; font-size: 18px; font-weight: 600; color: #333;"><?php echo e(t('vendor-onboarding.risk_overview_heading')); ?></h3>
                            <?php if (($isAdmin || $isCyberTPRM) && !empty($request['vendor_domain']) && ($upguardAvailable || $shodanAvailable)):
                                if (!isset($isRescoring)) {
                                    $isRescoring = !empty($request['rescore_status']);
                                    if ($isRescoring && !empty($request['rescore_started_at'])) {
                                        $startedAt = strtotime($request['rescore_started_at']);
                                        if ($startedAt && (time() - $startedAt) > 600) { $isRescoring = false; }
                                    }
                                }
                                $bothAvail = $upguardAvailable && $shodanAvailable;
                            ?>
                            <?php if ($bothAvail): ?>
                            <div style="display: inline-block; position: relative;" id="onbScoreDropdown">
                                <button type="button" class="btn btn-primary" style="padding: 6px 14px; font-size: 12px;" data-action="toggleOnbScoreMenu" <?php echo $isRescoring ? 'disabled' : ''; ?>>
                                    <?php echo $isRescoring ? t('vendor-onboarding.btn_scoring_html') : t('vendor-onboarding.btn_score_menu_html'); ?>
                                </button>
                                <div id="onbScoreMenu" style="display: none; position: absolute; top: 100%; right: 0; margin-top: 4px; background: white; border: 1px solid #d1d5db; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 100; min-width: 180px; overflow: hidden;">
                                    <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=risks">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <button type="submit" name="rescore" style="display: block; width: 100%; padding: 8px 14px; border: none; background: none; text-align: left; cursor: pointer; font-size: 13px; color: #374151; border-bottom: 1px solid #f3f4f6;" class="hover-bg-gray"><?php echo e(t('vendor-onboarding.btn_score_all')); ?></button>
                                        <button type="submit" name="rescore_upguard" style="display: block; width: 100%; padding: 8px 14px; border: none; background: none; text-align: left; cursor: pointer; font-size: 13px; color: #374151; border-bottom: 1px solid #f3f4f6;" class="hover-bg-gray"><?php echo e($upguardDisplayName); ?></button>
                                        <button type="submit" name="rescore_shodan" style="display: block; width: 100%; padding: 8px 14px; border: none; background: none; text-align: left; cursor: pointer; font-size: 13px; color: #374151;" class="hover-bg-gray"><?php echo e($shodanDisplayName); ?></button>
                                    </form>
                                </div>
                            </div>
                            <?php else: ?>
                            <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=risks" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <button type="submit" name="rescore" class="btn btn-primary" style="padding: 6px 14px; font-size: 12px;" <?php echo $isRescoring ? 'disabled' : ''; ?>>
                                    <?php echo $isRescoring ? t('vendor-onboarding.btn_scoring_html') : t('vendor-onboarding.btn_score_now_html'); ?>
                                </button>
                            </form>
                            <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <?php
                        // Recent breach alerts affecting this vendor
                        $vendorBreachAlerts = [];
                        if ($requestId > 0) {
                            try {
                                $vendorBreachAlerts = $db->fetchAll(
                                    "SELECT id, title, severity, alert_type, status, affected_entity, affected_vendor_ids, created_at
                                     FROM cyber_breach_alerts
                                     WHERE status NOT IN ('resolved', 'false_positive')
                                       AND (affected_vendor_ids LIKE :idPattern
                                            OR LOWER(affected_entity) LIKE LOWER(:vendorName))
                                     ORDER BY FIELD(severity, 'critical','high','medium','low'), created_at DESC
                                     LIMIT 5",
                                    [
                                        ':idPattern' => '%' . $requestId . '%',
                                        ':vendorName' => '%' . ($request['vendor_name'] ?? '') . '%',
                                    ]
                                );
                                // Filter to only alerts that actually contain this vendor ID or match by name
                                $vendorBreachAlerts = array_values(array_filter($vendorBreachAlerts, function($a) use ($requestId, $request) {
                                    $ids = json_decode($a['affected_vendor_ids'] ?? '[]', true) ?: [];
                                    if (in_array($requestId, $ids)) return true;
                                    if (stripos($a['affected_entity'], $request['vendor_name'] ?? '___') !== false) return true;
                                    return false;
                                }));
                            } catch (Exception $e) {}
                        }
                        ?>
                        <?php if (!empty($vendorBreachAlerts)): ?>
                        <div style="background:#fef2f2;border:1px solid #fecaca;border-left:4px solid #dc2626;border-radius:8px;padding:16px 20px;margin-bottom:20px;">
                            <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                                <img src="app/icons/announcement-03.svg" alt="" width="18" height="18" style="opacity:0.8;">
                                <h4 style="margin:0;font-size:14px;font-weight:600;color:#991b1b;"><?php echo e(t('vendor-onboarding.breach_alerts_heading')); ?></h4>
                                <span style="background:#dc2626;color:#fff;font-size:10px;padding:2px 7px;border-radius:10px;font-weight:600;"><?php echo count($vendorBreachAlerts); ?></span>
                            </div>
                            <?php
                            $severityBadgeColors = ['critical'=>'#dc2626','high'=>'#ea580c','medium'=>'#ca8a04','low'=>'#16a34a'];
                            $lastBreachAlert = end($vendorBreachAlerts);
                            foreach ($vendorBreachAlerts as $ba):
                                $bColor = $severityBadgeColors[$ba['severity']] ?? '#6b7280';
                            ?>
                            <div style="display:flex;align-items:center;gap:10px;padding:8px 0;<?php echo $ba['id'] !== $lastBreachAlert['id'] ? 'border-bottom:1px solid #fecaca;' : ''; ?>">
                                <span style="background:<?php echo $bColor; ?>;color:#fff;font-size:10px;padding:2px 8px;border-radius:10px;font-weight:700;text-transform:uppercase;flex-shrink:0;"><?php echo e($ba['severity']); ?></span>
                                <a href="breach-alerts.php" style="font-size:13px;color:#991b1b;font-weight:500;text-decoration:none;flex:1;"><?php echo e($ba['title']); ?></a>
                                <span style="font-size:11px;color:#b91c1c;flex-shrink:0;"><?php echo date('M j, Y', strtotime($ba['created_at'])); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <?php if ($latestScore || $shodanLatestScore): ?>
                        <!-- Score Cards -->
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px; margin-bottom: 20px;">
                            <?php if ($latestScore): ?>
                            <div class="card" style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px;">
                                <h3 style="margin: 0 0 12px 0; font-size: 15px; font-weight: 600; color: #333;"><?php echo e($upguardDisplayName); ?> <?php echo e(t('vendor-onboarding.score_suffix')); ?></h3>
                                <div class="score-display" style="text-align: center; margin-bottom: 12px;">
                                    <?php
                                    $score = intval($latestScore['score']);
                                    $grade = $srsService->calculateGrade($score);
                                    $gradeClass = 'grade-' . strtolower($grade);
                                    ?>
                                    <span class="score-value" style="font-size: 36px; font-weight: 700; color: #333;"><?php echo displayUpguardScore($score, $upguardDisplayMode, $upguardMaxScore); ?></span>
                                    <span class="score-grade <?php echo $gradeClass; ?>" style="font-size: 24px; font-weight: 700; margin-left: 8px;"><?php echo $grade; ?></span>
                                    <div style="font-size: 11px; color: #6b7280; margin-top: 2px;"><?php echo $upguardDisplayMode === 'percentage' ? t('vendor-onboarding.percentage_score') : t('vendor-onboarding.out_of_prefix') . e($upguardMaxScore); ?></div>
                                    <div style="font-size: 11px; color: #9ca3af;"><?php echo e(t('vendor-onboarding.scored_on_prefix')); ?> <?php echo date('M j, Y g:i A', strtotime($latestScore['scored_at'])); ?></div>
                                </div>

                                <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 6px; text-align: center;">
                                    <div style="padding: 6px; background: #fef2f2; border-radius: 6px;">
                                        <div style="font-size: 18px; font-weight: 700; color: #991b1b;"><?php echo intval($latestScore['critical_risks'] ?? 0); ?></div>
                                        <div style="font-size: 10px; color: #666;"><?php echo e(t('vendor-onboarding.sev_critical')); ?></div>
                                    </div>
                                    <div style="padding: 6px; background: #fef2f2; border-radius: 6px;">
                                        <div style="font-size: 18px; font-weight: 700; color: #dc2626;"><?php echo intval($latestScore['high_risks']); ?></div>
                                        <div style="font-size: 10px; color: #666;"><?php echo e(t('vendor-onboarding.sev_high')); ?></div>
                                    </div>
                                    <div style="padding: 6px; background: #fff7ed; border-radius: 6px;">
                                        <div style="font-size: 18px; font-weight: 700; color: #ea580c;"><?php echo intval($latestScore['medium_risks']); ?></div>
                                        <div style="font-size: 10px; color: #666;"><?php echo e(t('vendor-onboarding.sev_medium')); ?></div>
                                    </div>
                                    <div style="padding: 6px; background: #fefce8; border-radius: 6px;">
                                        <div style="font-size: 18px; font-weight: 700; color: #ca8a04;"><?php echo intval($latestScore['low_risks']); ?></div>
                                        <div style="font-size: 10px; color: #666;"><?php echo e(t('vendor-onboarding.sev_low')); ?></div>
                                    </div>
                                    <div style="padding: 6px; background: #f9fafb; border-radius: 6px;">
                                        <div style="font-size: 18px; font-weight: 700; color: #6b7280;"><?php echo intval($latestScore['info_risks']); ?></div>
                                        <div style="font-size: 10px; color: #666;"><?php echo e(t('vendor-onboarding.sev_info')); ?></div>
                                    </div>
                                </div>

                                <?php
                                $categoryScores = [];
                                if (!empty($latestScore['category_scores'])) {
                                    $categoryScores = is_string($latestScore['category_scores'])
                                        ? json_decode($latestScore['category_scores'], true)
                                        : $latestScore['category_scores'];
                                }
                                if (!empty($categoryScores)):
                                ?>
                                <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid #f0f0f0;">
                                    <h4 style="font-size: 11px; color: #666; margin: 0 0 8px 0; font-weight: 600;"><?php echo e(t('vendor-onboarding.category_scores_heading')); ?></h4>
                                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(100px, 1fr)); gap: 6px;">
                                        <?php foreach ($categoryScores as $category => $catScore): ?>
                                            <?php
                                            $categoryName = preg_replace('/([a-z])([A-Z])/', '$1 $2', $category);
                                            $categoryName = ucwords($categoryName);
                                            $catScoreInt = is_numeric($catScore) ? intval($catScore) : 0;
                                            $catDisplayVal = ($upguardDisplayMode === 'percentage' && $upguardMaxScore > 0)
                                                ? (int)floor(($catScoreInt / $upguardMaxScore) * 100)
                                                : $catScoreInt;
                                            $catPct = $upguardMaxScore > 0 ? ($catScoreInt / $upguardMaxScore) * 100 : 0;
                                            $scoreColor = '#6b7280';
                                            if ($catPct >= 85) $scoreColor = '#166534';
                                            elseif ($catPct >= 65) $scoreColor = '#15803d';
                                            elseif ($catPct >= 45) $scoreColor = '#ca8a04';
                                            elseif ($catPct >= 25) $scoreColor = '#ea580c';
                                            else $scoreColor = '#dc2626';
                                            ?>
                                            <div style="background: #f8f9fa; padding: 6px; border-radius: 4px; text-align: center;">
                                                <div style="font-size: 9px; color: #666; margin-bottom: 2px; text-transform: uppercase; letter-spacing: 0.3px;"><?php echo e($categoryName); ?></div>
                                                <div style="font-size: 16px; font-weight: 700; color: <?php echo $scoreColor; ?>;"><?php echo $catDisplayVal; ?><?php echo $upguardDisplayMode === 'percentage' ? '%' : ''; ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>

                            <?php if ($shodanLatestScore): ?>
                            <div class="card" style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px;">
                                <h3 style="margin: 0 0 12px 0; font-size: 15px; font-weight: 600; color: #333;"><?php echo e($shodanDisplayName); ?> <?php echo e(t('vendor-onboarding.score_suffix')); ?></h3>
                                <div class="score-display" style="text-align: center; margin-bottom: 12px;">
                                    <?php
                                    $shodanScore = intval($shodanLatestScore['score']);
                                    $shodanGrade = $shodanService->gradeOf($shodanLatestScore); // null: too little was checked
                                    $shodanGradeClass = 'grade-' . strtolower((string)$shodanGrade);
                                    $shodanTrafficLight = $shodanLatestScore['traffic_light'] ?? null;
                                    $tlColors = ['green' => '#16a34a', 'yellow' => '#eab308', 'red' => '#dc2626'];
                                    $tlLabels = ['green' => t('vendor-onboarding.tl_acceptable'), 'yellow' => t('vendor-onboarding.tl_needs_improvement'), 'red' => t('vendor-onboarding.tl_unacceptable')];
                                    ?>
                                    <?php if ($shodanGrade !== null): ?>
                                    <span class="score-value" style="font-size: 36px; font-weight: 700; color: #333;"><?php echo $shodanScore; ?>%</span>
                                    <span class="score-grade <?php echo $shodanGradeClass; ?>" style="font-size: 24px; font-weight: 700; margin-left: 8px;"><?php echo $shodanGrade; ?></span>
                                    <?php else: ?>
                                    <span class="score-value" style="font-size: 20px;" data-not-enough><?php echo e(t('vendor-srs-details.not_enough')); ?></span>
                                    <?php endif; ?>
                                    <?php if ($shodanTrafficLight): ?>
                                    <span style="display: inline-block; width: 18px; height: 18px; border-radius: 50%; background: <?php echo $tlColors[$shodanTrafficLight] ?? '#9ca3af'; ?>; vertical-align: middle; margin-left: 8px; box-shadow: 0 0 6px <?php echo $tlColors[$shodanTrafficLight] ?? '#9ca3af'; ?>;" title="<?php echo e(t('vendor-onboarding.title_risk_prefix')); ?> <?php echo e($tlLabels[$shodanTrafficLight] ?? t('vendor-onboarding.unknown')); ?>"></span>
                                    <?php endif; ?>
                                    <?php if ($shodanGrade !== null): ?>
                                    <div style="font-size: 11px; color: #6b7280; margin-top: 2px;"><?php echo e(t('vendor-onboarding.percentage_score')); ?> (<?php echo e($shodanDisplayName); ?>)</div>
                                    <?php endif; if (isset($shodanLatestScore['coverage'])): ?>
                                    <div style="font-size: 11px; color: #6b7280; margin-top: 2px;" data-coverage="<?php echo (int)$shodanLatestScore['coverage']; ?>"><?php echo e(t('vendor-srs-details.checked_share', (int)$shodanLatestScore['coverage'])); if ($shodanGrade === null) echo '<br>' . e(t('vendor-srs-details.not_enough_why', ShodanClient::MIN_COVERAGE)); ?></div>
                                    <?php endif; ?>
                                    <div style="font-size: 11px; color: #9ca3af;"><?php echo e(t('vendor-onboarding.scored_on_prefix')); ?> <?php echo date('M j, Y g:i A', strtotime($shodanLatestScore['scored_at'])); ?></div>
                                </div>

                                <?php
                                $shodanCategoryScores = null;
                                if (!empty($shodanLatestScore['category_scores'])) {
                                    $shodanCategoryScores = is_string($shodanLatestScore['category_scores'])
                                        ? json_decode($shodanLatestScore['category_scores'], true)
                                        : $shodanLatestScore['category_scores'];
                                }
                                if ($shodanCategoryScores):
                                    $categoryLabels = [
                                        'tls_crypto' => t('vendor-onboarding.cat_tls_crypto'),
                                        'network_security' => t('vendor-onboarding.cat_network_security'),
                                        'app_hardening' => t('vendor-onboarding.cat_app_hardening'),
                                        'vuln_exposure' => t('vendor-onboarding.cat_vuln_exposure'),
                                        'email_security' => t('vendor-onboarding.cat_email_security'),
                                    ];
                                    $shodanWeights = $shodanService->getCategoryWeights();
                                    $shodanCategoryScores += array_fill_keys(array_keys($shodanWeights), null); // null: not checked
                                    $categoryWeights = [];
                                    foreach ($shodanWeights as $wk => $wv) {
                                        $categoryWeights[$wk] = $wv . '%';
                                    }
                                ?>
                                <div style="margin-top: 15px; padding-top: 12px; border-top: 1px solid #f0f0f0;">
                                    <h4 style="font-size: 12px; color: #666; margin: 0 0 10px 0; font-weight: 600;"><?php echo e(t('vendor-onboarding.category_scores_heading')); ?></h4>
                                    <?php foreach ($shodanCategoryScores as $catKey => $catScore):
                                        $catScoreInt = intval($catScore);
                                        $barColor = '#6b7280';
                                        if ($catScoreInt >= 80) $barColor = '#16a34a';
                                        elseif ($catScoreInt >= 60) $barColor = '#65a30d';
                                        elseif ($catScoreInt >= 40) $barColor = '#eab308';
                                        elseif ($catScoreInt >= 20) $barColor = '#ea580c';
                                        else $barColor = '#dc2626';
                                    ?>
                                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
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
                                    <div style="text-align: center; padding: 10px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px;">
                                        <div style="font-size: 24px; font-weight: 700; color: #16a34a;"><?php echo $shodanPositive; ?></div>
                                        <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-onboarding.label_positive_signals')); ?></div>
                                    </div>
                                    <div style="text-align: center; padding: 10px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px;">
                                        <div style="font-size: 24px; font-weight: 700; color: #dc2626;"><?php echo $shodanNegative; ?></div>
                                        <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-onboarding.label_negative_signals')); ?></div>
                                    </div>
                                    <div style="text-align: center; padding: 10px; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px;">
                                        <div style="font-size: 24px; font-weight: 700; color: #0284c7;"><?php echo intval($shodanLatestScore['open_ports_count']); ?></div>
                                        <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-onboarding.label_open_ports')); ?></div>
                                    </div>
                                    <?php if (!empty($shodanWaivers)): ?>
                                    <div style="text-align: center; padding: 10px; background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 8px;">
                                        <div style="font-size: 24px; font-weight: 700; color: #4f46e5;"><?php echo count($shodanWaivers); ?></div>
                                        <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-onboarding.label_waived_risks')); ?></div>
                                    </div>
                                    <?php else: ?>
                                    <div style="text-align: center; padding: 10px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px;">
                                        <div style="font-size: 24px; font-weight: 700; color: #dc2626;"><?php echo intval($shodanLatestScore['vuln_count']); ?></div>
                                        <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-onboarding.label_total_cves')); ?></div>
                                    </div>
                                    <?php endif; ?>
                                    <?php else: ?>
                                    <div style="text-align: center; padding: 10px; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px;">
                                        <div style="font-size: 24px; font-weight: 700; color: #0284c7;"><?php echo intval($shodanLatestScore['open_ports_count']); ?></div>
                                        <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-onboarding.label_open_ports')); ?></div>
                                    </div>
                                    <div style="text-align: center; padding: 10px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px;">
                                        <div style="font-size: 24px; font-weight: 700; color: #dc2626;"><?php echo intval($shodanLatestScore['critical_vulns']); ?></div>
                                        <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-onboarding.label_critical_cves')); ?></div>
                                    </div>
                                    <div style="text-align: center; padding: 10px; background: #fff7ed; border: 1px solid #fed7aa; border-radius: 8px;">
                                        <div style="font-size: 24px; font-weight: 700; color: #ea580c;"><?php echo intval($shodanLatestScore['high_vulns']); ?></div>
                                        <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-onboarding.label_high_cves')); ?></div>
                                    </div>
                                    <div style="text-align: center; padding: 10px; background: #fefce8; border: 1px solid #fef08a; border-radius: 8px;">
                                        <div style="font-size: 24px; font-weight: 700; color: #ca8a04;"><?php echo intval($shodanLatestScore['medium_vulns'] + $shodanLatestScore['low_vulns']); ?></div>
                                        <div style="font-size: 11px; color: #666; margin-top: 4px;"><?php echo e(t('vendor-onboarding.label_medlow_cves')); ?></div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
