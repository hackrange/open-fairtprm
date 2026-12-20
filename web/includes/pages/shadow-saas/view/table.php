<?php /*
   shadow-saas.php: Main table and pagination. Included in place; runs in the page's scope.
*/ ?>
        <!-- Main Table -->
        <form method="POST" id="onboardForm">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="action" id="bulkAction" value="onboard_selected">

            <div class="card">
                <div class="card-header">
                    <h2><?php echo e(t('shadow-saas.entries_heading')); ?> (<?php echo $totalEntries; ?>)</h2>
                    <?php if (!$isAuditor): ?>
                    <div style="display: flex; gap: 8px;">
                        <button type="button" class="btn-sm btn-primary" style="padding: 8px 16px;" id="scanBtn"><img src="app/icons/search-refraction.svg" alt="" width="14" height="14" style="vertical-align: middle; filter: brightness(0) invert(1); margin-right: 4px;"><?php echo e(t('shadow-saas.scan_selected')); ?></button>
                        <?php if ($statusFilter === 'dismissed' || $statusFilter === ''): ?>
                        <button type="button" class="btn-sm" style="padding: 8px 16px; background: #2563eb; color: white;" id="restoreSelectedBtn"><?php echo e(t('shadow-saas.restore_selected')); ?></button>
                        <?php endif; ?>
                        <button type="button" class="btn-sm" style="padding: 8px 16px; background: #6b7280; color: white;" id="dismissSelectedBtn"><?php echo e(t('shadow-saas.' . $dk . '_selected')); ?></button>
                        <?php if ($privacyReviewOn): ?>
                        <button type="button" class="btn-sm" style="padding: 8px 16px; background: #7c3aed; color: white;" id="privacyReviewBtn"><?php echo e(t('vendor-privacy.review_selected')); ?></button>
                        <?php endif; ?>
                        <button type="button" class="btn-sm btn-secondary" style="padding: 8px 16px;" id="deleteBtn"><?php echo e(t('shadow-saas.delete_selected')); ?></button>
                        <button type="button" class="btn-sm btn-success" style="padding: 8px 16px;" id="onboardBtn"><?php echo e(t('shadow-saas.onboard_selected')); ?></button>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if (empty($entries)): ?>
                <div style="text-align: center; padding: 60px 20px; color: #6b7280;">
                    <div style="font-size: 48px; margin-bottom: 15px; opacity: 0.5;">
                        <img src="app/icons/alert-square.svg" alt="" width="32" height="32">
                    </div>
                    <p style="margin: 0; font-size: 14px;"><?php echo e(t('shadow-saas.no_entries')); ?></p>
                    <p style="margin-top: 8px; font-size: 13px;"><?php echo e(t('shadow-saas.no_entries_hint')); ?></p>
                </div>
                <?php else: ?>
                <?php
                    // SecurityScorecard "SSC" column shows only when Grip is connected
                    // (Grip is the rating's data source). Letter grade A/B/C/D/F badge.
                    if (!function_exists('sscBadge')) {
                        function sscBadge($rating): string {
                            $r = strtoupper(trim((string)$rating));
                            if (!in_array($r, ['A', 'B', 'C', 'D', 'F'], true)) {
                                return '<span style="color:#9ca3af;font-size:11px;">—</span>';
                            }
                            $map = ['A' => ['#dcfce7', '#166534'], 'B' => ['#d1fae5', '#065f46'], 'C' => ['#fef3c7', '#92400e'], 'D' => ['#ffedd5', '#9a3412'], 'F' => ['#fee2e2', '#991b1b']];
                            [$bg, $fg] = $map[$r];
                            return '<span title="SecurityScorecard rating ' . $r . '" style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;font-weight:700;font-size:11px;background:' . $bg . ';color:' . $fg . ';">' . $r . '</span>';
                        }
                    }
                ?>
                <table>
                    <thead>
                        <tr>
                            <?php if (!$isAuditor): ?><th style="width: 40px;"><input type="checkbox" id="selectAll"></th><?php endif; ?>
                            <th class="sortable <?php echo $sortColumn === 'vendor_name' ? 'active' : ''; ?>">
                                <a href="<?php echo buildSortUrl('vendor_name', $sortColumn, $sortOrder); ?>">
                                    <?php echo e(t('shadow-saas.col_vendor_name')); ?><span class="sort-icon"><?php echo getSortIndicator('vendor_name', $sortColumn, $sortOrder); ?></span>
                                </a>
                            </th>
                            <th class="sortable <?php echo $sortColumn === 'vendor_domain' ? 'active' : ''; ?>">
                                <a href="<?php echo buildSortUrl('vendor_domain', $sortColumn, $sortOrder); ?>">
                                    <?php echo e(t('shadow-saas.col_domain')); ?><span class="sort-icon"><?php echo getSortIndicator('vendor_domain', $sortColumn, $sortOrder); ?></span>
                                </a>
                            </th>
                            <th class="sortable <?php echo $sortColumn === 'risk_score' ? 'active' : ''; ?>">
                                <a href="<?php echo buildSortUrl('risk_score', $sortColumn, $sortOrder); ?>">
                                    <?php echo e(t('shadow-saas.col_risk')); ?><span class="sort-icon"><?php echo getSortIndicator('risk_score', $sortColumn, $sortOrder); ?></span>
                                </a>
                            </th>
                            <th class="sortable <?php echo $sortColumn === 'risk_type' ? 'active' : ''; ?>">
                                <a href="<?php echo buildSortUrl('risk_type', $sortColumn, $sortOrder); ?>">
                                    <?php echo e(t('shadow-saas.col_risk_type')); ?><span class="sort-icon"><?php echo getSortIndicator('risk_type', $sortColumn, $sortOrder); ?></span>
                                </a>
                            </th>
                            <th class="sortable <?php echo $sortColumn === 'application_category' ? 'active' : ''; ?>">
                                <a href="<?php echo buildSortUrl('application_category', $sortColumn, $sortOrder); ?>">
                                    <?php echo e(t('shadow-saas.col_category')); ?><span class="sort-icon"><?php echo getSortIndicator('application_category', $sortColumn, $sortOrder); ?></span>
                                </a>
                            </th>
                            <th class="sortable <?php echo $sortColumn === 'number_of_users' ? 'active' : ''; ?>">
                                <a href="<?php echo buildSortUrl('number_of_users', $sortColumn, $sortOrder); ?>">
                                    <?php echo e(t('shadow-saas.col_users')); ?><span class="sort-icon"><?php echo getSortIndicator('number_of_users', $sortColumn, $sortOrder); ?></span>
                                </a>
                            </th>
                            <?php if ($gripEnabled): ?>
                            <th class="sortable <?php echo $sortColumn === 'security_scorecard_rating' ? 'active' : ''; ?>" title="SecurityScorecard rating (Grip)">
                                <a href="<?php echo buildSortUrl('security_scorecard_rating', $sortColumn, $sortOrder); ?>">
                                    SSC<span class="sort-icon"><?php echo getSortIndicator('security_scorecard_rating', $sortColumn, $sortOrder); ?></span>
                                </a>
                            </th>
                            <?php endif; ?>
                            <th class="sortable <?php echo $sortColumn === 'avg_score' ? 'active' : ''; ?>">
                                <a href="<?php echo buildSortUrl('avg_score', $sortColumn, $sortOrder); ?>">
                                    <?php echo e(t('shadow-saas.col_avg_score')); ?><span class="sort-icon"><?php echo getSortIndicator('avg_score', $sortColumn, $sortOrder); ?></span>
                                </a>
                            </th>
                            <th class="sortable <?php echo $sortColumn === 'status' ? 'active' : ''; ?>">
                                <a href="<?php echo buildSortUrl('status', $sortColumn, $sortOrder); ?>">
                                    <?php echo e(t('shadow-saas.col_status')); ?><span class="sort-icon"><?php echo getSortIndicator('status', $sortColumn, $sortOrder); ?></span>
                                </a>
                            </th>
                            <th><?php echo e(t('shadow-saas.col_actions')); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($entries as $entry):
                            $hasUpguard = !empty($entry['current_srs_score']);
                            $upguardGrade = $hasUpguard ? $srsService->calculateGrade((int)$entry['current_srs_score']) : null;
                            $hasShodan = $shodanColumnsExist && !empty($entry['current_shodan_score']);
                            $shodanGrade = $hasShodan ? $shodanService->calculateGrade((int)$entry['current_shodan_score']) : null;
                            $avgScore = computeAvgScore($entry, $shodanColumnsExist, $upguardMaxScore);
                            $avgGrade = calculateAvgGrade($avgScore, $shodanScoringConfig);
                            $isScoring = !empty($entry['rescore_status']) && $entry['rescore_status'] === 'rescoring';
                            // Unsanctioned in Grip shows (and acts) as Unsanctioned here.
                            $gripUnsanctioned = $gripEnabled && $entry['status'] === 'pending'
                                && ($entry['grip_sanction_tag'] ?? '') === 'unsanctioned';
                            $effStatus = $gripUnsanctioned ? 'unsanctioned' : $entry['status'];
                        ?>
                        <!-- Summary row -->
                        <tr data-row-id="<?php echo (int)$entry['id']; ?>">
                            <?php if (!$isAuditor): ?>
                            <td>
                                <?php if ($entry['status'] === 'pending' || $entry['status'] === 'dismissed'): ?>
                                <input type="checkbox" name="selected[]" value="<?php echo (int)$entry['id']; ?>" class="row-checkbox">
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                            <td style="font-weight: 500; color: #333;">
                                <?php echo e($entry['vendor_name']); ?>
                                <?php if ($gripEnabled && ($entry['grip_sanction_tag'] ?? '') === 'sanctioned'): ?>
                                <span class="grip-sanctioned-badge" title="<?php echo e(t('shadow-saas.grip_sanctioned_badge_title')); ?>"><?php echo e(t('shadow-saas.grip_sanctioned_badge')); ?></span>
                                <?php elseif ($gripEnabled && ($entry['grip_sanction_tag'] ?? '') === 'unsanctioned'): ?>
                                <span class="grip-unsanctioned-badge" title="<?php echo e(t('shadow-saas.grip_unsanctioned_title')); ?>"><?php echo e(t('shadow-saas.grip_unsanctioned_badge')); ?></span>
                                <?php endif; ?>
                                <?php if (($rowSubOf = shadowSaasSubprocessorOf($entry))): ?>
                                <span class="subproc-badge" title="<?php echo e(t('shadow-saas.subprocessor_badge_title', implode(', ', array_column($rowSubOf, 'name')))); ?>"><?php echo e(t('shadow-saas.subprocessor_badge')); ?></span>
                                <?php endif; ?>
                                <?php if (($rowAi = shadowSaasAiLevel($entry)) !== null): ?>
                                <span class="ai-badge" title="<?php echo e(t('shadow-saas.ai_badge_title', $rowAi)); ?>"><?php echo e(t('shadow-saas.ai_badge')); ?></span>
                                <?php endif; ?>
                                <?php echo vendorPrivacyBadges(vendorPrivacyReviewFor($entry['vendor_domain'] ?? '')); ?><?php echo vendorPrivacyQueuedPill($entry['vendor_domain'] ?? ''); ?>
                                <?php if ($gripEnabled && ($entry['grip_app_classification'] ?? '') === 'mixed_use'): ?>
                                <span class="grip-mixed-badge" title="<?php echo e(t('shadow-saas.grip_mixed_badge_title')); ?>"><?php echo e(t('shadow-saas.grip_usage_mixed_use')); ?></span>
                                <?php endif; ?>
                                <?php if ($gripEnabled && in_array($entry['grip_mfa_status'] ?? '', ['Not Enabled', 'Partial'], true)): ?>
                                <span class="grip-mfa-badge" title="<?php echo e(t('shadow-saas.grip_mfa_badge_title')); ?>"><?php echo e(t('shadow-saas.grip_mfa_badge_' . ($entry['grip_mfa_status'] === 'Partial' ? 'partial' : 'off'))); ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 12px; color: #6b7280;">
                                <?php if (!empty($entry['vendor_domain'])): ?>
                                <a href="https://<?php echo e($entry['vendor_domain']); ?>" target="_blank" rel="noopener noreferrer" style="color: var(--theme-button-color, #2563eb); text-decoration: none;"><?php echo e($entry['vendor_domain']); ?></a>
                                <?php else: ?>
                                —
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <?php if ($entry['risk_score'] !== null): ?>
                                <?php
                                    $rs = (int)$entry['risk_score'];
                                    // Scores are STORED on a 1-5 scale (Grip & Hero both bucket at write
                                    // time). This is only a defensive fallback for any legacy row still
                                    // holding a 0-100 value (i.e. > 5) that predates the migration.
                                    if ($rs > 5 && in_array(($entry['source'] ?? ''), ['grip', 'hero'], true)) {
                                        if      ($rs <= 20) { $rs = 1; }
                                        elseif  ($rs <= 40) { $rs = 2; }
                                        elseif  ($rs <= 60) { $rs = 3; }
                                        elseif  ($rs <= 80) { $rs = 4; }
                                        else                { $rs = 5; }
                                    }
                                    $riskColor = $rs <= 2 ? '#059669' : ($rs <= 3 ? '#d97706' : '#dc2626');
                                    $riskBg = $rs <= 2 ? '#d1fae5' : ($rs <= 3 ? '#fef3c7' : '#fee2e2');
                                ?>
                                <span style="display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 11px; font-weight: 600; background: <?php echo $riskBg; ?>; color: <?php echo $riskColor; ?>;"><?php echo $rs; ?></span>
                                <?php else: ?>
                                <span style="color: #9ca3af; font-size: 11px;">—</span>
                                <?php endif; ?>
                            </td>
                            <?php
                                // Strip the "Sanction:" label from the displayed Risk Type (data is unchanged).
                                $rtRaw = $entry['risk_type'] ?? '';
                                $rtClean = trim(preg_replace('/\bSanction:\s*/i', '', $rtRaw));
                                // Privacy review results read as Risk Types too.
                                $rtVp = vendorPrivacyReviewFor($entry['vendor_domain'] ?? '');
                                if ($rtVp && $rtVp['status'] !== 'error') {
                                    $rtAdd = [];
                                    if ($rtVp['privacy_risk'] !== 'Unknown') $rtAdd[] = t('vendor-privacy.badge_privacy', t('vendor-privacy.level_' . strtolower($rtVp['privacy_risk'])));
                                    if ($rtVp['sharing_risk'] !== 'Unknown') $rtAdd[] = t('vendor-privacy.badge_sharing', t('vendor-privacy.level_' . strtolower($rtVp['sharing_risk'])));
                                    if ($rtAdd) $rtClean = implode('; ', array_filter(array_merge([$rtClean], $rtAdd)));
                                }
                                if ($rtClean === '') { $rtClean = '—'; }
                            ?>
                            <td style="font-size: 12px; color: #374151; max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo e($rtClean); ?>"><?php echo e($rtClean); ?></td>
                            <td style="font-size: 12px; color: #374151;"><?php echo e($entry['application_category'] ?? '—'); ?></td>
                            <td style="text-align: center; font-size: 13px; color: #374151;"><?php
                                if ($entry['number_of_users'] !== null) {
                                    $userCount = number_format((int)$entry['number_of_users']);
                                    // Grip-sourced apps expose a per-app user roster; link the count to the
                                    // drill-down (new tab). Param is "id" so Pagination preserves it across pages.
                                    if (!empty($entry['grip_id']) && ($entry['source'] ?? '') === 'grip') {
                                        echo '<a href="grip-saas-users.php?id=' . urlencode($entry['grip_id']) . '" target="_blank" rel="noopener" title="' . e(t('shadow-saas.grip_users_title')) . '" style="color:#2563eb;font-weight:600;text-decoration:none;">' . $userCount . '</a>';
                                    } else {
                                        echo $userCount;
                                    }
                                } else {
                                    echo '—';
                                }
                            ?></td>
                            <?php if ($gripEnabled): ?>
                            <td style="text-align: center;"><?php echo sscBadge($entry['security_scorecard_rating'] ?? null); ?></td>
                            <?php endif; ?>
                            <td style="text-align: center;" class="avg-cell" data-avg="<?php echo $avgScore !== null ? (int)$avgScore : ''; ?>">
                                <?php if ($avgScore !== null): ?>
                                <span style="font-weight: 600; font-size: 13px; color: #374151;"><?php echo $avgScore; ?>%</span>
                                <span class="score-grade grade-<?php echo strtolower($avgGrade); ?>"><?php echo $avgGrade; ?></span>
                                <?php elseif ($isScoring): ?>
                                <span style="color: #9ca3af; font-size: 11px; font-style: italic;"><?php echo e(t('shadow-saas.scoring')); ?></span>
                                <?php else: ?>
                                <span style="color: #9ca3af; font-size: 11px;">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo e($effStatus); ?>"<?php if ($gripUnsanctioned): ?> title="<?php echo e(t('shadow-saas.grip_unsanctioned_title')); ?>"<?php endif; ?>>
                                    <?php echo e($gripUnsanctioned ? t('shadow-saas.status_grip_unsanctioned') : ($effStatus === 'dismissed' ? t('shadow-saas.status_' . $dkd) : ucfirst($effStatus))); ?>
                                </span>
                            </td>
                            <td style="white-space: nowrap;">
                                <?php if (!$isAuditor): ?>
                                <?php if ($entry['status'] === 'pending' || $entry['status'] === 'dismissed'): ?>
                                <button type="button" class="btn-sm btn-primary edit-btn" style="padding: 4px 8px; font-size: 11px;"
                                    data-id="<?php echo (int)$entry['id']; ?>"
                                    data-name="<?php echo e($entry['vendor_name']); ?>"
                                    data-domain="<?php echo e($entry['vendor_domain'] ?? ''); ?>"
                                    data-description="<?php echo e($entry['description'] ?? ''); ?>"
                                    data-risk="<?php echo e($entry['risk_score'] ?? ''); ?>"
                                    data-risktype="<?php echo e($entry['risk_type'] ?? ''); ?>"
                                    data-rm="<?php echo e($entry['relationship_manager'] ?? ''); ?>"
                                    data-users="<?php echo e($entry['number_of_users'] ?? ''); ?>"
                                    data-category="<?php echo e($entry['application_category'] ?? ''); ?>"
                                    data-breaches="<?php echo e($entry['breaches_in_three_years'] ?? ''); ?>"
                                    data-dl="<?php echo e($entry['downloadbytes'] ?? ''); ?>"
                                    data-ul="<?php echo e($entry['uploadbytes'] ?? ''); ?>"
                                    data-fs="<?php echo e($entry['filesharing'] ?? ''); ?>"
                                    data-mfa="<?php echo e($entry['mfasupport'] ?? ''); ?>"><?php echo e(t('shadow-saas.edit')); ?></button>
                                <?php endif; ?>
                                <?php if ($entry['status'] === 'pending'): ?>
                                <?php if (!empty($entry['is_zscaler_blocked'])): ?>
                                <button type="button" class="btn-sm allow-btn" style="padding: 4px 8px; font-size: 11px; background: #15803d; color: white;" data-id="<?php echo (int)$entry['id']; ?>" title="<?php echo e(t('shadow-saas.allow_title_blocked')); ?>"><?php echo e(t('shadow-saas.allow')); ?></button>
                                <?php else: ?>
                                <?php if ($gripUnsanctioned): ?>
                                <button type="button" class="btn-sm allow-btn" style="padding: 4px 8px; font-size: 11px; background: #15803d; color: white;" data-id="<?php echo (int)$entry['id']; ?>" title="<?php echo e(t('shadow-saas.allow_title_unsanctioned')); ?>"><?php echo e(t('shadow-saas.allow')); ?></button>
                                <?php endif; ?>
                                <button type="button" class="btn-sm deny-btn" style="padding: 4px 8px; font-size: 11px; background: #b91c1c; color: white;" data-id="<?php echo (int)$entry['id']; ?>" title="<?php echo e(t($gripUnsanctioned ? 'shadow-saas.unsanction_here_title' : 'shadow-saas.deny_title')); ?>"><?php echo e(t($gripUnsanctioned ? 'shadow-saas.unsanction_here' : 'shadow-saas.deny')); ?></button>
                                <?php endif; ?>
                                <button type="button" class="btn-sm btn-danger dismiss-btn" style="padding: 4px 8px; font-size: 11px;" data-id="<?php echo (int)$entry['id']; ?>"><?php echo e(t('shadow-saas.' . $dk)); ?></button>
                                <?php elseif ($entry['status'] === 'unsanctioned'): ?>
                                <button type="button" class="btn-sm allow-btn" style="padding: 4px 8px; font-size: 11px; background: #15803d; color: white;" data-id="<?php echo (int)$entry['id']; ?>" title="<?php echo e(t('shadow-saas.allow_title_unsanctioned')); ?>"><?php echo e(t('shadow-saas.allow')); ?></button>
                                <button type="button" class="btn-sm btn-danger dismiss-btn" style="padding: 4px 8px; font-size: 11px;" data-id="<?php echo (int)$entry['id']; ?>"><?php echo e(t('shadow-saas.' . $dk)); ?></button>
                                <?php elseif ($entry['status'] === 'dismissed'): ?>
                                <button type="button" class="btn-sm btn-secondary undismiss-btn" style="padding: 4px 8px; font-size: 11px;" data-id="<?php echo (int)$entry['id']; ?>"><?php echo e(t('shadow-saas.restore')); ?></button>
                                <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <!-- Detail row (hidden by default) -->
                        <tr class="detail-row">
                            <td colspan="<?php echo $gripEnabled ? 11 : 10; ?>">
                                <?php include __DIR__ . '/../../../partials/shadow-saas-detail.php'; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Pagination -->
                <?php if ($totalPages > 1 || $totalEntries > 0): ?>
                <div class="pagination-bar">
                    <div class="pagination-info">
                        Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $perPage, $totalEntries); ?> of <?php echo $totalEntries; ?> entries
                        <span style="margin-left: 15px;">
                            <select id="perPageSelect" style="padding: 3px 6px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px;">
                                <?php foreach ([100, 500, 1000] as $opt): ?>
                                <option value="<?php echo $opt; ?>" <?php echo $perPage == $opt ? 'selected' : ''; ?>><?php echo $opt; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span style="font-size: 12px; color: #999;"><?php echo e(t('shadow-saas.per_page')); ?></span>
                        </span>
                    </div>
                    <?php if ($totalPages > 1): ?>
                    <ul class="pagination">
                        <?php if ($currentPageNum > 1): ?>
                        <li><a href="<?php echo buildPageUrl(1); ?>">&laquo;</a></li>
                        <li><a href="<?php echo buildPageUrl($currentPageNum - 1); ?>">&lsaquo;</a></li>
                        <?php else: ?>
                        <li class="disabled"><span>&laquo;</span></li>
                        <li class="disabled"><span>&lsaquo;</span></li>
                        <?php endif; ?>

                        <?php
                        $startPage = max(1, $currentPageNum - 2);
                        $endPage = min($totalPages, $currentPageNum + 2);
                        if ($startPage > 1): ?>
                        <li><a href="<?php echo buildPageUrl(1); ?>">1</a></li>
                        <?php if ($startPage > 2): ?><li class="disabled"><span>...</span></li><?php endif; ?>
                        <?php endif; ?>

                        <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                        <li class="<?php echo $i === $currentPageNum ? 'active' : ''; ?>">
                            <?php if ($i === $currentPageNum): ?>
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

                        <?php if ($currentPageNum < $totalPages): ?>
                        <li><a href="<?php echo buildPageUrl($currentPageNum + 1); ?>">&rsaquo;</a></li>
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
            </div>
        </form>

