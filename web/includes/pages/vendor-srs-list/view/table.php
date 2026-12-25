<?php /*
   vendor-srs-list.php: Vendors table and pagination. Included in place; runs in the page's scope.
*/ ?>
        <!-- Vendors Table -->
        <div class="card">
            <div class="card-header">
                <h2><?php echo e(t('vendor-srs-list.vendors')); ?> (<?php echo $displayTotalVendors; ?>)</h2>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span id="selectedCount" style="font-size: 13px; color: #666; display: none;">0 selected</span>
                    <?php if (!$isAuditor): ?>
                    <button type="button" id="evalSelectedBtn" style="display: none; background: #0ea5e9; color: white; padding: 6px 14px; border: none; border-radius: 6px; font-size: 13px; cursor: pointer;" data-action="evalSelected"><?php echo e(t('vendor-srs-list.mark_as_eval')); ?></button>
                    <button type="button" id="retierSelectedBtn" style="display: none; background: #6366f1; color: white; padding: 6px 14px; border: none; border-radius: 6px; font-size: 13px; cursor: pointer;" data-action="openRetierModal"><?php echo e(t('vendor-srs-list.retier_selected')); ?></button>
                    <?php if ($srsAvailable || $shodanAvailable): ?>
                    <button type="button" id="scoreSelectedBtn" style="display: none; background: #059669; color: white; padding: 6px 14px; border: none; border-radius: 6px; font-size: 13px; cursor: pointer;" data-action="scoreSelected"><?php echo e(t('vendor-srs-list.score_selected')); ?></button>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php if (empty($paginatedVendors)): ?>
            <div class="empty-state">
                <div class="icon"><img src="app/icons/file-shield-02.svg" alt="" width="32" height="32"></div>
                <p><?php echo e(t('vendor-srs-list.empty_no_vendors')); ?></p>
                <p style="margin-top: 8px; font-size: 13px;"><?php echo e(t('vendor-srs-list.empty_add_domains')); ?></p>
            </div>
            <?php else: ?>
            <?php if ($isCveSearch): ?>
            <div style="background: #fef2f2; border: 1px solid #fca5a5; border-radius: 8px; padding: 12px 16px; margin-bottom: 15px; font-size: 13px; color: #991b1b; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                <span><?php echo t('vendor-srs-list.cve_search_result', count($vendors), e($cveSearchQuery)); ?></span>
                <?php if (preg_match('/^CVE-\d{4}-\d+$/', $cveSearchQuery)): ?>
                <a href="https://nvd.nist.gov/vuln/detail/<?php echo urlencode($cveSearchQuery); ?>" target="_blank" rel="noopener" style="padding: 4px 12px; background: #991b1b; color: white; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 600;"><?php echo e(t('vendor-srs-list.view_on_nvd')); ?></a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <table>
                <thead>
                    <tr>
                        <th style="width: 30px; text-align: center;"><input type="checkbox" id="selectAllVendors" title="<?php echo e(t('vendor-srs-list.select_all')); ?>"></th>
                        <th class="sortable <?php echo $sortColumn === 'vendor_name' ? 'active' : ''; ?>">
                            <a href="<?php echo buildSortUrl('vendor_name', $sortColumn, $sortOrder); ?>">
                                <?php echo e(t('vendor-srs-list.col_vendor')); ?><span class="sort-icon"><?php echo getSortIndicator('vendor_name', $sortColumn, $sortOrder); ?></span>
                            </a>
                        </th>
                        <th class="sortable <?php echo $sortColumn === 'vendor_tier' ? 'active' : ''; ?>">
                            <a href="<?php echo buildSortUrl('vendor_tier', $sortColumn, $sortOrder); ?>">
                                <?php echo e(t('vendor-srs-list.col_tier')); ?><span class="sort-icon"><?php echo getSortIndicator('vendor_tier', $sortColumn, $sortOrder); ?></span>
                            </a>
                        </th>
                        <?php if ($showOutside): ?>
                        <th class="sortable <?php echo $sortColumn === 'current_srs_score' ? 'active' : ''; ?>">
                            <a href="<?php echo buildSortUrl('current_srs_score', $sortColumn, $sortOrder); ?>">
                                <?php echo e($upguardName); ?><span class="sort-icon"><?php echo getSortIndicator('current_srs_score', $sortColumn, $sortOrder); ?></span>
                            </a>
                        </th>
                        <?php endif; ?>
                        <?php if ($shodanColumnsExist): ?>
                        <th class="sortable <?php echo $sortColumn === 'current_shodan_score' ? 'active' : ''; ?>">
                            <a href="<?php echo buildSortUrl('current_shodan_score', $sortColumn, $sortOrder); ?>">
                                <?php echo e($shodanName); ?><span class="sort-icon"><?php echo getSortIndicator('current_shodan_score', $sortColumn, $sortOrder); ?></span>
                            </a>
                        </th>
                        <?php endif; ?>
                        <?php if ($sscColumn): ?>
                        <th class="sortable <?php echo $sortColumn === 'security_scorecard_rating' ? 'active' : ''; ?>" title="SecurityScorecard rating (Grip)">
                            <a href="<?php echo buildSortUrl('security_scorecard_rating', $sortColumn, $sortOrder); ?>">
                                SSC<span class="sort-icon"><?php echo getSortIndicator('security_scorecard_rating', $sortColumn, $sortOrder); ?></span>
                            </a>
                        </th>
                        <?php endif; ?>
                        <th class="sortable <?php echo $sortColumn === 'avg_score' ? 'active' : ''; ?>">
                            <a href="<?php echo buildSortUrl('avg_score', $sortColumn, $sortOrder); ?>">
                                <?php echo e(t('vendor-srs-list.col_avg_score')); ?><span class="sort-icon"><?php echo getSortIndicator('avg_score', $sortColumn, $sortOrder); ?></span>
                            </a>
                        </th>
                        <th class="sortable <?php echo $sortColumn === 'last_srs_score_at' ? 'active' : ''; ?>">
                            <a href="<?php echo buildSortUrl('last_srs_score_at', $sortColumn, $sortOrder); ?>">
                                <?php echo e(t('vendor-srs-list.col_last_scored')); ?><span class="sort-icon"><?php echo getSortIndicator('last_srs_score_at', $sortColumn, $sortOrder); ?></span>
                            </a>
                        </th>
                        <th class="sortable <?php echo $sortColumn === 'scheduled_score_at' ? 'active' : ''; ?>">
                            <a href="<?php echo buildSortUrl('scheduled_score_at', $sortColumn, $sortOrder); ?>">
                                <?php echo e(t('vendor-srs-list.col_scheduled_score')); ?><span class="sort-icon"><?php echo getSortIndicator('scheduled_score_at', $sortColumn, $sortOrder); ?></span>
                            </a>
                        </th>
                        <th><?php echo e(t('vendor-srs-list.col_status')); ?></th>
                        <th><?php echo e(t('vendor-srs-list.col_actions')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($paginatedVendors as $vendor):
                        $isShadowSaas = !empty($vendor['is_shadow_saas']);
                        $hasScore = !empty($vendor['current_srs_score']);
                        $grade = $hasScore ? $srsService->calculateGrade((int)$vendor['current_srs_score']) : null;
                        $needsRescore = !$isShadowSaas ? $srsService->needsRescore($vendor) : false;
                    ?>
                    <tr class="vendor-row<?php echo $isShadowSaas ? '' : ''; ?>" data-vendor-id="<?php echo (int)$vendor['id']; ?>"<?php echo $isShadowSaas ? ' style="background: #fffbeb;"' : ''; ?>>
                        <td style="text-align: center;" data-stop-propagation>
                            <?php if (!$isShadowSaas && !empty($vendor['vendor_domain'])): ?>
                            <input type="checkbox" class="vendor-checkbox" value="<?php echo (int)$vendor['id']; ?>">
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="vendor-name">
                                <?php if ($isShadowSaas): ?>
                                <img src="app/icons/alert-square.svg"
                                     alt="<?php echo e(t('vendor-srs-list.shadow_saas_alt')); ?>" width="16" height="16"
                                     style="vertical-align: middle; margin-right: 4px; opacity: 0.7;">
                                <?php else: ?>
                                <img src="api/vendor-favicon.php?vendor_id=<?php echo (int)$vendor['id']; ?>"
                                     alt="" width="16" height="16"
                                     style="vertical-align: middle; margin-right: 4px;"
                                     data-hide-on-error>
                                <?php endif; ?>
                                <?php echo e($vendor['vendor_name'] ?? t('vendor-srs-list.unnamed')); ?>
                                <?php if (($vendor['status'] ?? '') === 'evaluation'): ?>
                                <span style="font-size: 10px; background: #e0f2fe; color: #0369a1; padding: 1px 6px; border-radius: 8px; margin-left: 4px; font-weight: 500;"><?php echo e(t('vendor-srs-list.badge_eval')); ?></span>
                                <?php endif; ?>
                                <?php if (($vendor['vendor_use_ai'] ?? '') === 'yes'): ?>
                                <span title="<?php echo e(t('vendor-srs-list.services_use_ai')); ?>" style="display: inline-flex; align-items: center; gap: 2px; font-size: 10px; background: linear-gradient(135deg, #ede9fe, #fce7f3); color: #6d28d9; padding: 1px 6px; border-radius: 8px; margin-left: 4px; font-weight: 600; vertical-align: middle;"><svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l1.8 5.2L19 9l-5.2 1.8L12 16l-1.8-5.2L5 9l5.2-1.8L12 2zm6 10l.9 2.6L21.5 15.5l-2.6.9L18 19l-.9-2.6L14.5 15.5l2.6-.9L18 12zM6 14l.7 2L8.5 16.5l-1.8.5L6 19l-.7-2L3.5 16.5l1.8-.5L6 14z"/></svg>AI</span>
                                <?php endif; ?>
                                <?php if ($isShadowSaas): ?>
                                <span style="font-size: 10px; background: #fef3c7; color: #92400e; padding: 1px 6px; border-radius: 8px; margin-left: 4px; font-weight: 500;"><?php echo e(t('vendor-srs-list.badge_shadow')); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($subprocessorVendorIds[(int)$vendor['id']])): ?>
                                <span style="font-size: 10px; background: #f3e8ff; color: #7c3aed; padding: 1px 6px; border-radius: 8px; margin-left: 4px; font-weight: 500;"><?php echo e(t('vendor-srs-list.badge_subprocessor')); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="vendor-domain"><?php echo e($vendor['vendor_domain']); ?></div>
                        </td>
                        <td>
                            <?php if (!empty($vendor['vendor_tier'])): ?>
                            <span class="tier-badge tier-<?php echo e($vendor['vendor_tier']); ?>">
                                <?php echo e($srsService->getTierDisplayName($vendor['vendor_tier'])); ?>
                            </span>
                            <?php else: ?>
                            <span class="tier-badge tier-none"><?php echo e(t('vendor-srs-list.no_tier_badge')); ?></span>
                            <?php endif; ?>
                        </td>
                        <?php if ($showOutside): ?>
                        <td>
                            <?php if ($hasScore): ?>
                            <div class="score-display">
                                <span class="score-value"><?php echo displayUpguardScore((int)$vendor['current_srs_score'], $upguardDisplayMode, $upguardMaxScore); ?></span>
                                <span class="score-grade grade-<?php echo strtolower($grade); ?>"><?php echo $grade; ?></span>
                            </div>
                            <?php else: ?>
                            <span class="no-score"><?php echo e(t('vendor-srs-list.not_scored')); ?></span>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                        <?php if ($shodanColumnsExist): ?>
                        <td>
                            <?php
                            $hasShodanScore = !empty($vendor['current_shodan_score']);
                            $shodanGrade = $hasShodanScore ? $shodanService->calculateGrade((int)$vendor['current_shodan_score']) : null;
                            $vendorTL = $vendor['shodan_traffic_light'] ?? null;
                            $tlDotColors = ['green' => '#16a34a', 'yellow' => '#eab308', 'red' => '#dc2626'];
                            ?>
                            <?php if ($hasShodanScore): ?>
                            <div class="score-display">
                                <?php if ($vendorTL && isset($tlDotColors[$vendorTL])): ?>
                                <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: <?php echo $tlDotColors[$vendorTL]; ?>; box-shadow: 0 0 4px <?php echo $tlDotColors[$vendorTL]; ?>; flex-shrink: 0;" title="<?php echo e(ucfirst($vendorTL)); ?>"></span>
                                <?php endif; ?>
                                <span class="score-value"><?php echo e($vendor['current_shodan_score']); ?>%</span>
                                <span class="score-grade grade-<?php echo strtolower($shodanGrade); ?>"><?php echo $shodanGrade; ?></span>
                            </div>
                            <?php elseif (isset($vendor['shodan_coverage']) && (int)$vendor['shodan_coverage'] < ShodanClient::MIN_COVERAGE): ?>
                            <span class="no-score" data-not-enough title="<?php echo e(t('vendor-srs-details.checked_share', (int)$vendor['shodan_coverage'])); ?>"><?php echo e(t('vendor-srs-details.not_enough')); ?></span>
                            <?php else: ?>
                            <span class="no-score">-</span>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                        <?php if ($sscColumn): ?>
                        <td style="text-align: center;"><?php echo sscBadge($vendor['security_scorecard_rating'] ?? null); ?></td>
                        <?php endif; ?>
                        <td>
                            <?php
                            $avgScore = $vendor['avg_score'];
                            $avgGrade = ScoreGrade::forPercent($avgScore);
                            ?>
                            <?php if ($avgScore !== null): ?>
                            <div class="score-display">
                                <span class="score-value"><?php echo $avgScore; ?>%</span>
                                <span class="score-grade grade-<?php echo strtolower($avgGrade); ?>"><?php echo $avgGrade; ?></span>
                            </div>
                            <?php else: ?>
                            <span class="no-score"><?php echo e(t('vendor-srs-list.not_scored')); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($vendor['last_scored_at'])): ?>
                            <?php echo date('M j, Y', strtotime($vendor['last_scored_at'])); ?>
                            <?php else: ?>
                            <span style="color: #9ca3af;"><?php echo e(t('vendor-srs-list.never')); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($vendor['scheduled_score_at'])): ?>
                                <?php
                                $scheduledDate = strtotime($vendor['scheduled_score_at']);
                                $isPastDue = $scheduledDate < time();
                                ?>
                                <span style="<?php echo $isPastDue ? 'color: #dc2626; font-weight: 500;' : 'color: #374151;'; ?>">
                                    <?php echo date('M j, Y', $scheduledDate); ?>
                                </span>
                            <?php elseif (empty($vendor['vendor_tier'])): ?>
                                <span style="color: #9ca3af;"><?php echo e(t('vendor-srs-list.no_tier_set')); ?></span>
                            <?php elseif (empty($vendor['last_scored_at'])): ?>
                                <span style="color: #9ca3af;"><?php echo e(t('vendor-srs-list.not_yet_scored')); ?></span>
                            <?php else: ?>
                                <span style="color: #9ca3af;">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isShadowSaas): ?>
                            <span class="status-badge" style="background: #fef3c7; color: #92400e;"><?php echo e(t('vendor-srs-list.status_shadow_saas')); ?></span>
                            <?php elseif (($vendor['status'] ?? '') === 'inactive'): ?>
                            <span class="status-badge" style="background: #f3f4f6; color: #6b7280;"><?php echo e(t('vendor-srs-list.status_inactive')); ?></span>
                            <?php elseif (($vendor['status'] ?? '') === 'in_review'): ?>
                            <span class="status-badge" style="background: #ede9fe; color: #6d28d9;"><?php echo e(t('vendor-srs-list.status_in_review')); ?></span>
                            <?php elseif ($needsRescore): ?>
                            <span class="status-badge status-needs-rescore"><?php echo e(t('vendor-srs-list.status_needs_rescore')); ?></span>
                            <?php elseif ($hasScore): ?>
                            <span class="status-badge status-current"><?php echo e(t('vendor-srs-list.status_current')); ?></span>
                            <?php endif; ?>
                        </td>
                        <td data-stop-propagation>
                            <?php if ($isShadowSaas): ?>
                            <a href="shadow-saas.php?search=<?php echo urlencode($vendor['vendor_domain']); ?>" class="btn-sm btn-view"><?php echo e(t('vendor-srs-list.manage')); ?></a>
                            <?php else: ?>
                            <a href="vendor-srs-details.php?id=<?php echo $vendor['id']; ?>" class="btn-sm btn-view"><?php echo e(t('vendor-srs-list.view_score')); ?></a>
                            <a href="vendor-onboarding.php?id=<?php echo $vendor['id']; ?>" class="btn-sm btn-view"><?php echo e(t('vendor-srs-list.view_vendor')); ?></a>
                            <?php endif; ?>
                            <?php if (!$isShadowSaas && ($vendor['vendor_use_ai'] ?? '') === 'yes' && ($isAdmin || $isCyberTPRM || $acl->hasGroup('cyber_grc'))): ?>
                            <?php $existingAiBtn = $aiRiskMap[(int)$vendor['id']] ?? null; ?>
                            <a href="#" class="ai-risk-link btn-sm"
                               data-vendor-id="<?php echo (int)$vendor['id']; ?>"
                               data-vendor-name="<?php echo e($vendor['vendor_name'] ?? ''); ?>"
                               data-existing="<?php echo $existingAiBtn ? '1' : '0'; ?>"
                               title="<?php echo e($existingAiBtn ? t('vendor-srs-list.ai_update_title') : t('vendor-srs-list.ai_add_title')); ?>"
                               style="background: <?php echo $existingAiBtn ? '#ede9fe' : '#f5f3ff'; ?>; color: #6d28d9; border: 1px solid #ddd6fe; text-decoration: none; margin-left: 4px; display: inline-flex; align-items: center; gap: 3px;">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l1.8 5.2L19 9l-5.2 1.8L12 16l-1.8-5.2L5 9l5.2-1.8L12 2zm6 10l.9 2.6L21.5 15.5l-2.6.9L18 19l-.9-2.6L14.5 15.5l2.6-.9L18 12z"/></svg>
                                <?php echo e($existingAiBtn ? t('vendor-srs-list.ai_update_btn') : t('vendor-srs-list.ai_add_btn')); ?>
                            </a>
                            <?php endif; ?>
                            <?php if (!$isAuditor): ?>
                            <?php if (!$isShadowSaas && ($srsAvailable || $shodanAvailable) && !empty($vendor['vendor_domain'])): ?>
                            <?php if ($srsAvailable && $shodanAvailable): ?>
                            <div style="display: inline-block; position: relative;" class="vendor-score-dropdown">
                                <button type="button" class="btn-sm btn-rescore" data-action="toggleVendorScoreMenu">Score &#9662;</button>
                                <div class="vendor-score-menu" style="display: none; position: absolute; right: 0; top: 100%; margin-top: 2px; background: white; border: 1px solid #d1d5db; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 100; min-width: 150px; overflow: hidden;">
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="rescore_vendor_id" value="<?php echo $vendor['id']; ?>">
                                        <button type="submit" name="rescore_provider" value="all" data-confirm="<?php echo e(t('vendor-srs-list.confirm_score_all_providers', $vendor['vendor_name'])); ?>" style="display: block; width: 100%; padding: 6px 12px; border: none; background: none; text-align: left; cursor: pointer; font-size: 12px; color: #374151; border-bottom: 1px solid #f3f4f6;" class="hover-bg-gray"><?php echo e(t('vendor-srs-list.score_all')); ?></button>
                                        <button type="submit" name="rescore_provider" value="upguard" data-confirm="<?php echo e(t('vendor-srs-list.confirm_score_with_provider', $vendor['vendor_name'], $upguardName)); ?>" style="display: block; width: 100%; padding: 6px 12px; border: none; background: none; text-align: left; cursor: pointer; font-size: 12px; color: #374151; border-bottom: 1px solid #f3f4f6;" class="hover-bg-gray"><?php echo e($upguardName); ?></button>
                                        <button type="submit" name="rescore_provider" value="shodan" data-confirm="<?php echo e(t('vendor-srs-list.confirm_score_with_provider', $vendor['vendor_name'], $shodanName)); ?>" style="display: block; width: 100%; padding: 6px 12px; border: none; background: none; text-align: left; cursor: pointer; font-size: 12px; color: #374151;" class="hover-bg-gray"><?php echo e($shodanName); ?></button>
                                    </form>
                                </div>
                            </div>
                            <?php else: ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="rescore_vendor_id" value="<?php echo $vendor['id']; ?>">
                                <input type="hidden" name="rescore_provider" value="all">
                                <button type="submit" class="btn-sm btn-rescore" data-confirm="<?php echo e(t('vendor-srs-list.confirm_score_vendor', $vendor['vendor_name'])); ?>"><?php echo e(t('vendor-srs-list.score')); ?></button>
                            </form>
                            <?php endif; ?>
                            <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php
                        // Prepare detail row data
                        $colCount = 8 + ($showOutside ? 1 : 0) + ($shodanColumnsExist ? 1 : 0) + ($sscColumn ? 1 : 0);
                        $contactName = $vendor['primary_contact_details'] ?? '';
                        $contactTitle = $vendor['primary_contact_title'] ?? '';
                        $contactPhone = $vendor['primary_contact_phone'] ?? '';
                        $contactEmail = $vendor['primary_contact_email'] ?? '';
                        $productService = $vendor['product_service_description'] ?? '';
                        $stk = $vendor['stakeholder_name'] ?? '';
                        $stkEmail = $vendor['stakeholder_email'] ?? '';
                    ?>
                    <tr class="vendor-detail-row" data-detail-for="<?php echo (int)$vendor['id']; ?>">
                        <td colspan="<?php echo $colCount; ?>">
                            <div class="detail-panel">
                                <div class="detail-item">
                                    <div class="detail-label"><?php echo e(t('vendor-srs-list.detail_domain')); ?></div>
                                    <div class="detail-value<?php echo empty($vendor['vendor_domain']) ? ' empty' : ''; ?>"><?php echo !empty($vendor['vendor_domain']) ? e($vendor['vendor_domain']) : e(t('vendor-srs-list.not_set')); ?></div>
                                    <?php if ($isAdmin || $isCyberTPRM): ?>
                                    <a href="#" class="add-case-link" data-vendor-id="<?php echo (int)$vendor['id']; ?>" data-vendor-name="<?php echo e($vendor['vendor_name'] ?? ''); ?>" style="display: inline-block; margin-top: 6px; font-size: 12px; color: var(--theme-header-color, #35a0a3); text-decoration: none; font-weight: 500;">+ <?php echo e(t('vendor-srs-list.add_case')); ?></a>
                                    <?php endif; ?>
                                    <?php if (($vendor['vendor_use_ai'] ?? '') === 'yes' && ($isAdmin || $isCyberTPRM || $acl->hasGroup('cyber_grc'))): ?>
                                    <?php $existingAi = $aiRiskMap[(int)$vendor['id']] ?? null; ?>
                                    <a href="#" class="ai-risk-link" data-vendor-id="<?php echo (int)$vendor['id']; ?>" data-vendor-name="<?php echo e($vendor['vendor_name'] ?? ''); ?>" data-existing="<?php echo $existingAi ? '1' : '0'; ?>" style="display: inline-block; margin-top: 6px; margin-left: 10px; font-size: 12px; color: #6d28d9; text-decoration: none; font-weight: 500;"><?php echo e($existingAi ? t('vendor-srs-list.ai_update_link') : t('vendor-srs-list.ai_add_link')); ?></a>
                                    <?php endif; ?>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label"><?php echo e(t('vendor-srs-list.detail_stakeholder')); ?></div>
                                    <div class="detail-value<?php echo empty($stk) ? ' empty' : ''; ?>">
                                        <?php if (!empty($stk)): ?>
                                            <?php echo e($stk); ?>
                                            <?php if (!empty($stkEmail)): ?><br><span style="font-size: 12px; color: #6b7280;"><?php echo e($stkEmail); ?></span><?php endif; ?>
                                        <?php else: ?>
                                            <?php echo e(t('vendor-srs-list.not_assigned')); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label"><?php echo e(t('vendor-srs-list.detail_contact')); ?></div>
                                    <div class="detail-value<?php echo (empty($contactName) && empty($contactEmail)) ? ' empty' : ''; ?>">
                                        <?php if (!empty($contactName) || !empty($contactEmail)): ?>
                                            <?php if (!empty($contactName)): ?><?php echo e($contactName); ?><?php endif; ?>
                                            <?php if (!empty($contactTitle)): ?><br><span style="font-size: 12px; color: #6b7280;"><?php echo e($contactTitle); ?></span><?php endif; ?>
                                            <?php if (!empty($contactEmail)): ?><br><span style="font-size: 12px; color: #6b7280;"><?php echo e($contactEmail); ?></span><?php endif; ?>
                                            <?php if (!empty($contactPhone)): ?><br><span style="font-size: 12px; color: #6b7280;"><?php echo e($contactPhone); ?></span><?php endif; ?>
                                        <?php else: ?>
                                            <?php echo e(t('vendor-srs-list.not_provided')); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label"><?php echo e(t('vendor-srs-list.detail_product')); ?></div>
                                    <div class="detail-value scrollable<?php echo empty($productService) ? ' empty' : ''; ?>"><?php echo !empty($productService) ? e($productService) : e(t('vendor-srs-list.not_provided')); ?></div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ($totalPages > 1 || $totalVendors > 0): ?>
            <div class="pagination-bar">
                <div class="pagination-info">
                    <?php echo e(t('vendor-srs-list.pagination_showing', $offset + 1, min($offset + $perPage, $totalVendors), $totalVendors)); ?><?php if ($shadowSaasTotal > 0): ?><?php echo e(t('vendor-srs-list.pagination_incl_shadow', $shadowSaasTotal)); ?><?php endif; ?>
                </div>
                <?php if ($totalPages > 1): ?>
                <ul class="pagination">
                    <?php if ($currentPage > 1): ?>
                    <li><a href="<?php echo buildPageUrl(1); ?>">&laquo;</a></li>
                    <li><a href="<?php echo buildPageUrl($currentPage - 1); ?>">&lsaquo;</a></li>
                    <?php else: ?>
                    <li class="disabled"><span>&laquo;</span></li>
                    <li class="disabled"><span>&lsaquo;</span></li>
                    <?php endif; ?>

                    <?php
                    // Show page numbers
                    $startPage = max(1, $currentPage - 2);
                    $endPage = min($totalPages, $currentPage + 2);

                    if ($startPage > 1): ?>
                    <li><a href="<?php echo buildPageUrl(1); ?>">1</a></li>
                    <?php if ($startPage > 2): ?><li class="disabled"><span>...</span></li><?php endif; ?>
                    <?php endif; ?>

                    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                    <li class="<?php echo $i === $currentPage ? 'active' : ''; ?>">
                        <?php if ($i === $currentPage): ?>
                        <span><?php echo $i; ?></span>
                        <?php else: ?>
                        <a href="<?php echo buildPageUrl($i); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    </li>
                    <?php endfor; ?>

                    <?php if ($endPage < $totalPages): ?>
                    <?php if ($endPage < $totalPages - 1): ?><li class="disabled"><span>...</span></li><?php endif; ?>
                    <li><a href="<?php echo buildPageUrl($totalPages); ?>"><?php echo $totalPages; ?></a></li>
                    <?php endif; ?>

                    <?php if ($currentPage < $totalPages): ?>
                    <li><a href="<?php echo buildPageUrl($currentPage + 1); ?>">&rsaquo;</a></li>
                    <li><a href="<?php echo buildPageUrl($totalPages); ?>">&raquo;</a></li>
                    <?php else: ?>
                    <li class="disabled"><span>&rsaquo;</span></li>
                    <li class="disabled"><span>&raquo;</span></li>
                    <?php endif; ?>
                </ul>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
