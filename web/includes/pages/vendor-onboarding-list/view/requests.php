<?php /*
   vendor-onboarding-list.php: Vendor requests view: filters, table, bulk bars, pagination. Included in place; runs
   in the page's scope.
*/ ?>

                <!-- Search/Filter Bar -->
                <form method="GET" class="filter-bar">
                    <?php if (!empty($statusFilter)): ?>
                        <input type="hidden" name="status" value="<?php echo e($statusFilter); ?>">
                    <?php endif; ?>
                    <?php if ($ccpaModuleOn): ?>
                        <label class="filter-check">
                            <input type="checkbox" name="ccpa" value="1" <?php echo $ccpaFilter ? 'checked' : ''; ?>> <?php echo e(t('ccpa.filter_in_scope')); ?>
                        </label>
                    <?php endif; ?>
                    <input type="text" name="search" placeholder="<?php echo e(t('vendor-onboarding-list.search_placeholder')); ?>"
                           value="<?php echo e($searchQuery); ?>">
                    <button type="submit" class="btn btn-outline"><?php echo e(t('vendor-onboarding-list.search')); ?></button>
                    <?php if (!empty($searchQuery) || !empty($statusFilter) || $ccpaFilter): ?>
                        <a href="vendor-onboarding-list.php" class="btn btn-outline"><?php echo e(t('vendor-onboarding-list.clear')); ?></a>
                    <?php endif; ?>
                </form>

                <?php if (empty($requests)): ?>
                    <!-- Empty state -- no requests match the current filters -->
                    <div class="empty-state">
                        <h3><?php echo e(t('vendor-onboarding-list.no_requests_found')); ?></h3>
                        <p>
                            <?php if (!empty($searchQuery) || !empty($statusFilter)): ?>
                                <?php echo e(t('vendor-onboarding-list.try_adjusting')); ?>
                            <?php else: ?>
                                <?php echo e(t('vendor-onboarding-list.get_started')); ?>
                            <?php endif; ?>
                        </p>
                        <?php if ($canCreate): ?>
                            <a href="vendor-onboarding.php" class="btn btn-primary"><?php echo e(t('vendor-onboarding-list.create_new_request')); ?></a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <!-- The big table -- vendor name, type, status, tier/SRS, creator, dates, review status, actions -->
                    <?php
                    // Check if any draft rows exist on this page (for showing select-all)
                    $hasDraftsOnPage = $canDelete && count(array_filter($requests, fn($r) => $r['status'] === 'draft')) > 0;
                    // Check if any In Review / AI Review rows exist (for the procurement-update select-all)
                    $hasReviewOnPage = $showProcurementSelect && count(array_filter($requests, fn($r) => in_array($r['status'], ['in_review', 'ai_review'], true))) > 0;
                    ?>
                    <table class="requests-table" id="vendorTable">
                        <thead>
                            <tr>
                                <?php if ($canDelete || $showProcurementSelect): ?>
                                <th style="width: 40px; text-align: center;">
                                    <?php if ($hasDraftsOnPage): ?>
                                    <input type="checkbox" id="selectAllDrafts" title="<?php echo e(t('vendor-onboarding-list.select_all_drafts_title')); ?>" style="cursor: pointer;">
                                    <?php elseif ($hasReviewOnPage): ?>
                                    <input type="checkbox" id="selectAllReview" title="<?php echo e(t('vendor-onboarding-list.select_all_vendors_title')); ?>" style="cursor: pointer;">
                                    <?php endif; ?>
                                </th>
                                <?php endif; ?>
                                <?php $sortableTh('vendor_name', t('vendor-onboarding-list.col_vendor')); ?>
                                <?php $sortableTh('vendor_type', t('vendor-onboarding-list.col_type')); ?>
                                <?php $sortableTh('status', t('vendor-onboarding-list.col_status')); ?>
                                <?php if ($canExportImport): ?>
                                <th><?php echo e(t('vendor-onboarding-list.col_tier_srs')); ?></th>
                                <?php endif; ?>
                                <?php $sortableTh('stakeholder_name', t('vendor-onboarding-list.col_stakeholder')); ?>
                                <?php $sortableTh('updated_at', t('vendor-onboarding-list.col_last_updated')); ?>
                                <th><?php echo e(t('vendor-onboarding-list.col_annual_review')); ?></th>
                                <th><?php echo e(t('vendor-onboarding-list.col_actions')); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $req): ?>
                                <tr>
                                    <?php if ($canDelete || $showProcurementSelect): ?>
                                    <td style="text-align: center;">
                                        <?php if ($canDelete && $req['status'] === 'draft'): ?>
                                        <input type="checkbox" class="draft-checkbox" value="<?php echo $req['id']; ?>" data-vendor="<?php echo e($req['vendor_name'] ?: t('vendor-onboarding-list.untitled')); ?>" style="cursor: pointer;">
                                        <?php elseif ($showProcurementSelect && in_array($req['status'], ['in_review', 'ai_review'], true)): ?>
                                        <input type="checkbox" class="review-checkbox" value="<?php echo $req['id']; ?>" data-vendor="<?php echo e($req['vendor_name'] ?: t('vendor-onboarding-list.untitled')); ?>" style="cursor: pointer;">
                                        <?php endif; ?>
                                    </td>
                                    <?php endif; ?>
                                    <td class="vendor-name">
                                        <a href="vendor-onboarding.php?id=<?php echo $req['id']; ?>">
                                            <?php echo e($req['vendor_name'] ?: t('vendor-onboarding-list.untitled_request')); ?>
                                        </a>
                                        <?php if (!empty($req['note_count'])): ?>
                                        <button type="button" class="notes-pill" data-action="viewNotes" data-request-id="<?php echo (int)$req['id']; ?>" data-vendor="<?php echo e($req['vendor_name'] ?: t('vendor-onboarding-list.untitled_request')); ?>" title="<?php echo e(t('vendor-onboarding-list.view_status_notes_title')); ?>" style="margin-left:6px; display:inline-flex; align-items:center; gap:4px; padding:1px 8px; border-radius:20px; border:1px solid #c7d2fe; background:#eef2ff; color:#3730a3; font-size:11px; font-weight:600; cursor:pointer; vertical-align:middle;">
                                            <?php echo e(t('vendor-onboarding-list.status_notes')); ?> <span style="background:#3730a3; color:#fff; border-radius:10px; padding:0 5px; font-size:10px;"><?php echo (int)$req['note_count']; ?></span>
                                        </button>
                                        <?php endif; ?>
                                        <?php if (!empty($req['expected_procurement_date'])): ?>
                                            <div class="meta-info">
                                                <?php echo e(t('vendor-onboarding-list.target')); ?> <?php echo date('M j, Y', strtotime($req['expected_procurement_date'])); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo e($req['vendor_type'] ?: '-'); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $req['status']; ?>">
                                            <?php echo e($statusLabels[$req['status']] ?? ucfirst(str_replace('_', ' ', $req['status']))); ?>
                                        </span>
                                        <?php if ($ccpaModuleOn && ($req['ccpa_in_scope'] ?? '') === 'yes'): ?>
                                            <span title="<?php echo e(t('ccpa.badge_in_scope') . (($req['ccpa_risk'] ?? '') === 'high' ? ' - ' . t('ccpa.risk_high') : '')); ?>" style="display:inline-block;margin-left:4px;font-size:11px;font-weight:600;padding:2px 7px;border-radius:10px;background:#ede9fe;color:#5b21b6;"><?php echo e(t('ccpa.badge_short')); ?><?php echo ($req['ccpa_risk'] ?? '') === 'high' ? ' !' : ''; ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($canExportImport): ?>
                                    <td>
                                        <?php // Vendor tier badge -- color-coded by risk level ?>
                                        <?php if (!empty($req['vendor_tier'])): ?>
                                            <span style="font-size: 11px; padding: 2px 8px; border-radius: 10px; background: <?php echo $req['vendor_tier'] === '1' ? '#fef2f2' : ($req['vendor_tier'] === '3' ? '#f0fdf4' : '#fef3c7'); ?>; color: <?php echo $req['vendor_tier'] === '1' ? '#991b1b' : ($req['vendor_tier'] === '3' ? '#166534' : '#92400e'); ?>;">
                                                T<?php echo e($req['vendor_tier']); ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php // SRS score + grade -- click to see full details ?>
                                        <?php if (!empty($req['current_srs_score'])): ?>
                                            <?php
                                            $srsScore = intval($req['current_srs_score']);
                                            $srsGrade = $srsService->calculateGrade($srsScore);
                                            $gradeColor = $srsGrade === 'A' ? '#166534' : ($srsGrade === 'B' ? '#15803d' : ($srsGrade === 'C' ? '#ca8a04' : ($srsGrade === 'D' ? '#ea580c' : '#dc2626')));
                                            ?>
                                            <a href="vendor-srs-details.php?id=<?php echo $req['id']; ?>" style="text-decoration: none; margin-left: 5px;">
                                                <span style="font-size: 11px; font-weight: 600; color: <?php echo $gradeColor; ?>;">
                                                    <?php echo $srsScore; ?> (<?php echo $srsGrade; ?>)
                                                </span>
                                            </a>
                                        <?php elseif (empty($req['vendor_tier'])): ?>
                                            <span style="color: #999; font-size: 11px;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php endif; ?>
                                    <td>
                                        <?php echo e($req['stakeholder_name'] ?: '-'); ?>
                                    </td>
                                    <td>
                                        <div class="meta-info">
                                            <?php echo e(formatLocalTime((string)$req['updated_at'])); // stored in UTC; the autosave time below is app-local ?>
                                            <?php if (!empty($req['last_autosave'])): ?>
                                                <br><?php echo e(t('vendor-onboarding-list.autosaved')); ?> <?php echo date('M j, g:i A', strtotime($req['last_autosave'])); ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php
                                        // Annual review badge -- overdue links to the review form
                                        $reviewStatus = calculateAnnualReviewStatus($req);
                                        if ($reviewStatus['link']):
                                        ?>
                                            <a href="vendor-annual-review.php?id=<?php echo $req['id']; ?>" style="text-decoration: none;">
                                                <span class="review-badge <?php echo $reviewStatus['class']; ?>">
                                                    <?php echo htmlspecialchars($reviewStatus['label']); ?>
                                                </span>
                                            </a>
                                        <?php else: ?>
                                            <span class="review-badge <?php echo $reviewStatus['class']; ?>">
                                                <?php echo htmlspecialchars($reviewStatus['label']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="action-links">
                                        <?php
                                        $isOwner = ($req['created_by'] == $user['id']);
                                        $reqLabel = trim((string)$req['vendor_name']) ?: '-';
                                        $isStakeholderOnReq = in_array($req['id'], $userStakeholderRequestIds);
                                        $reqCanEdit = $acl->hasPermission('onboarding.update') ||
                                                     ($acl->hasPermission('onboarding.update_own') && $isOwner) ||
                                                     ($acl->hasPermission('onboarding.update_assigned') && $isStakeholderOnReq);
                                        ?>
                                        <a href="vendor-onboarding.php?id=<?php echo $req['id']; ?>"><?php echo e(t('vendor-onboarding-list.action_view')); ?></a>
                                        <?php if ($reqCanEdit && $req['status'] !== 'inactive'): ?>
                                        <a href="vendor-onboarding.php?id=<?php echo $req['id']; ?>&edit=1"><?php echo e(t('vendor-onboarding-list.action_edit')); ?></a>
                                        <?php endif; ?>
                                        <?php if ($req['status'] === 'draft' && ($canDelete || $isOwner)): ?>
                                        <form method="POST" style="display: inline;" data-confirm="<?php echo e(t('vendor-onboarding-list.confirm_delete_draft')); ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                            <input type="hidden" name="action" value="delete_draft">
                                            <button type="submit" style="background: none; border: none; color: #ef4444; font-weight: 500; cursor: pointer; padding: 0; font-size: 13px;"><?php echo e(t('vendor-onboarding-list.action_delete')); ?></button>
                                        </form>
                                        <?php endif; ?>
                                        <?php // Admins/cyber_tprm can approve directly from draft ?>
                                        <?php if ($canApprove && $req['status'] === 'draft'): ?>
                                        <form method="POST" style="display: inline;" data-confirm="<?php echo e(t('vendor-onboarding-list.confirm_approve', $reqLabel)); ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                            <input type="hidden" name="action" value="set_approved">
                                            <button type="submit" style="background: none; border: none; color: #28a745; font-weight: 500; cursor: pointer; padding: 0; font-size: 13px;"><?php echo e(t('vendor-onboarding-list.action_approve')); ?></button>
                                        </form>
                                        <?php endif; ?>
                                        <?php // Inline status change buttons for admins -- submitted can go to in_review or approved ?>
                                        <?php if ($canApprove && $req['status'] === 'submitted'): ?>
                                        <form method="POST" style="display: inline;" data-confirm="<?php echo e(t('vendor-onboarding-list.confirm_in_review', $reqLabel)); ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                            <input type="hidden" name="action" value="set_in_review">
                                            <button type="submit" style="background: none; border: none; color: #6f42c1; font-weight: 500; cursor: pointer; padding: 0; font-size: 13px;"><?php echo e(t('vendor-onboarding-list.action_in_review')); ?></button>
                                        </form>
                                        <form method="POST" style="display: inline;" data-confirm="<?php echo e(t('vendor-onboarding-list.confirm_approve', $reqLabel)); ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                            <input type="hidden" name="action" value="set_approved">
                                            <button type="submit" style="background: none; border: none; color: #28a745; font-weight: 500; cursor: pointer; padding: 0; font-size: 13px;"><?php echo e(t('vendor-onboarding-list.action_approve')); ?></button>
                                        </form>
                                        <?php endif; ?>
                                        <?php // In-review can only go to approved ?>
                                        <?php if ($canApprove && $req['status'] === 'in_review'): ?>
                                        <form method="POST" style="display: inline;" data-confirm="<?php echo e(t('vendor-onboarding-list.confirm_approve', $reqLabel)); ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                            <input type="hidden" name="action" value="set_approved">
                                            <button type="submit" style="background: none; border: none; color: #28a745; font-weight: 500; cursor: pointer; padding: 0; font-size: 13px;"><?php echo e(t('vendor-onboarding-list.action_approve')); ?></button>
                                        </form>
                                        <?php endif; ?>
                                        <?php // Eval link -- sets status to evaluation and vendor_id to 99999 ?>
                                        <?php if ($canApprove && !in_array($req['status'], ['evaluation', 'approved', 'inactive'])): ?>
                                        <form method="POST" style="display: inline;" data-confirm="<?php echo e(t('vendor-onboarding-list.confirm_eval', $reqLabel)); ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                            <input type="hidden" name="action" value="set_evaluation">
                                            <button type="submit" style="background: none; border: none; color: #0ea5e9; font-weight: 500; cursor: pointer; padding: 0; font-size: 13px;"><?php echo e(t('vendor-onboarding-list.action_eval')); ?></button>
                                        </form>
                                        <?php endif; ?>
                                        <?php // Force Review -- sets last_annual_review_due to today ?>
                                        <?php if ($canApprove && $req['status'] === 'approved'): ?>
                                        <form method="POST" style="display: inline;" data-confirm="<?php echo e(t('vendor-onboarding-list.confirm_force_review')); ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                            <input type="hidden" name="action" value="force_review">
                                            <button type="submit" style="background: none; border: none; color: #f59e0b; font-weight: 500; cursor: pointer; padding: 0; font-size: 13px;"><?php echo e(t('vendor-onboarding-list.action_force_review')); ?></button>
                                        </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

                <?php if ($canDelete): ?>
                <!-- Mass Delete Action Bar (hidden until checkboxes are selected) -->
                <div id="massDeleteBar" style="display: none; position: sticky; bottom: 0; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 12px 20px; margin-top: 15px; box-shadow: 0 -2px 8px rgba(0,0,0,0.1); z-index: 10;">
                    <form method="POST" id="massDeleteForm" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="action" value="mass_delete_drafts">
                        <input type="hidden" name="request_id" value="0">
                        <input type="hidden" name="delete_ids" id="massDeleteIds" value="">
                        <span style="font-size: 14px; color: #991b1b; font-weight: 500;">
                            <span id="selectedCount">0</span> <?php echo e(t('vendor-onboarding-list.drafts_selected')); ?>
                        </span>
                        <div style="display: flex; gap: 8px;">
                            <button type="button" id="clearSelection" style="padding: 8px 16px; border: 1px solid #d1d5db; border-radius: 6px; background: white; color: #374151; font-size: 13px; cursor: pointer;">
                                <?php echo e(t('vendor-onboarding-list.clear_selection')); ?>
                            </button>
                            <button type="submit" style="padding: 8px 16px; border: none; border-radius: 6px; background: #dc2626; color: white; font-size: 13px; font-weight: 600; cursor: pointer;">
                                <?php echo e(t('vendor-onboarding-list.delete_selected')); ?>
                            </button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>

                <?php if ($showProcurementSelect): ?>
                <!-- Procurement Update Action Bar (hidden until vendors are selected) -->
                <div id="procUpdateBar" style="display: none; position: sticky; bottom: 0; background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 8px; padding: 12px 20px; margin-top: 15px; box-shadow: 0 -2px 8px rgba(0,0,0,0.1); z-index: 10; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                    <span style="font-size: 14px; color: #3730a3; font-weight: 500;">
                        <span id="procSelectedCount">0</span><?php echo e(t('vendor-onboarding-list.vendors_selected_suffix')); ?>
                    </span>
                    <div style="display: flex; gap: 8px;">
                        <button type="button" id="procClearSelection" style="padding: 8px 16px; border: 1px solid #d1d5db; border-radius: 6px; background: white; color: #374151; font-size: 13px; cursor: pointer;"><?php echo e(t('vendor-onboarding-list.clear_selection')); ?></button>
                        <button type="button" id="procProvideUpdateBtn" style="padding: 8px 16px; border: none; border-radius: 6px; background: #4f46e5; color: white; font-size: 13px; font-weight: 600; cursor: pointer;"><?php echo e(t('vendor-onboarding-list.provide_procurement_update')); ?></button>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Pagination Controls -->
                <?php if (!isset($_GET['view']) || $_GET['view'] !== 'expiring_contracts'): ?>
                <?php if ($onbTotalRows > 0): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; border-top: 1px solid #e5e7eb; flex-wrap: wrap; gap: 10px;">
                    <div style="font-size: 13px; color: #666;">
                        <?php echo e(t('vendor-onboarding-list.showing')); ?> <?php echo $onbPg['start_row']; ?>-<?php echo $onbPg['end_row']; ?> <?php echo e(t('vendor-onboarding-list.of')); ?> <?php echo $onbPg['total_rows']; ?> <?php echo e(t('vendor-onboarding-list.vendors')); ?>
                    </div>
                    <?php if ($onbPg['total_pages'] > 1): ?>
                    <ul style="display: flex; gap: 4px; list-style: none; margin: 0; padding: 0;">
                        <?php if ($onbPg['has_prev']): ?>
                        <li><a href="<?php echo Pagination::buildPageUrl(1); ?>" style="display: inline-block; padding: 6px 12px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333; font-size: 13px;">&laquo;</a></li>
                        <li><a href="<?php echo Pagination::buildPageUrl($onbPg['current_page'] - 1); ?>" style="display: inline-block; padding: 6px 12px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333; font-size: 13px;">&lsaquo;</a></li>
                        <?php endif; ?>
                        <?php
                        $startP = max(1, $onbPg['current_page'] - 2);
                        $endP = min($onbPg['total_pages'], $onbPg['current_page'] + 2);
                        for ($i = $startP; $i <= $endP; $i++): ?>
                        <li><?php if ($i === $onbPg['current_page']): ?>
                        <span style="display: inline-block; padding: 6px 12px; border: 1px solid var(--theme-header-color, #ff6543); border-radius: 4px; background: var(--theme-header-color, #ff6543); color: white; font-size: 13px;"><?php echo $i; ?></span>
                        <?php else: ?>
                        <a href="<?php echo Pagination::buildPageUrl($i); ?>" style="display: inline-block; padding: 6px 12px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333; font-size: 13px;"><?php echo $i; ?></a>
                        <?php endif; ?></li>
                        <?php endfor; ?>
                        <?php if ($onbPg['has_next']): ?>
                        <li><a href="<?php echo Pagination::buildPageUrl($onbPg['current_page'] + 1); ?>" style="display: inline-block; padding: 6px 12px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333; font-size: 13px;">&rsaquo;</a></li>
                        <li><a href="<?php echo Pagination::buildPageUrl($onbPg['total_pages']); ?>" style="display: inline-block; padding: 6px 12px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333; font-size: 13px;">&raquo;</a></li>
                        <?php endif; ?>
                    </ul>
                    <?php endif; ?>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <label style="font-size: 12px; color: #666;"><?php echo e(t('vendor-onboarding-list.show')); ?></label>
                        <select data-action="changePerPage" style="padding: 6px 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px;">
                            <option value="25" <?php echo $onbPerPage == 25 ? 'selected' : ''; ?>>25</option>
                            <option value="50" <?php echo $onbPerPage == 50 ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo $onbPerPage == 100 ? 'selected' : ''; ?>>100</option>
                        </select>
                        <label style="font-size: 12px; color: #666;"><?php echo e(t('vendor-onboarding-list.per_page')); ?></label>
                    </div>
                </div>
                <?php endif; ?>
                <?php endif; ?>

