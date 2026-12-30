<?php /*
   cyber-todo.php: Completed actions section. Included in place; runs in the page's scope.
*/ ?>
            <!-- Completed Actions Section -->
            <?php if (!empty($completedActions) || $searchingAllHistory): ?>
            <details id="completed-section" style="margin-top: 40px; scroll-margin-top: 20px;"<?php echo $searchingAllHistory ? ' open' : ''; ?>>
                <summary style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding-bottom: 10px; border-bottom: 2px solid #e5e7eb; margin-bottom: 20px; list-style: none;">
                    <span style="color: #999; font-size: 12px; transition: transform 0.2s; display: inline-block;" class="completed-arrow">&#9654;</span>
                    <h2 style="font-size: 18px; color: #333; margin: 0;">
                        <?php if ($searchingAllHistory): ?>
                            <?php echo e(t('cyber-todo.all_completed_activities_heading')); ?>
                            <span style="font-size: 12px; font-weight: 400; color: #666; margin-left: 8px;"><?php echo e(t('cyber-todo.full_history_label')); ?></span>
                        <?php else: ?>
                            <?php echo e(t('cyber-todo.recently_completed_heading')); ?>
                            <span style="font-size: 12px; font-weight: 400; color: #666; margin-left: 8px;">(<?php echo count($completedActions); ?>)</span>
                        <?php endif; ?>
                    </h2>
                </summary>
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px;">
                    <div>
                        <h2 style="font-size: 0; margin: 0;"></h2>
                        <?php if ($searchingAllHistory): ?>
                        <div style="margin-top: 5px; font-size: 12px; color: #666;">
                            <?php echo e(t('cyber-todo.searching_for_label')); ?> <strong>"<?php echo e($searchQuery); ?>"</strong>
                            <span style="color: #999; margin-left: 8px;">•</span>
                            <span style="margin-left: 8px;"><?php echo count($completedActions); ?> result<?php echo count($completedActions) != 1 ? 's' : ''; ?> found</span>
                            <a href="<?php echo e($_SERVER['SCRIPT_NAME']); ?>#completed-section" style="margin-left: 10px; color: var(--theme-header-color); text-decoration: none; font-weight: 500;">× <?php echo e(t('cyber-todo.clear_search_link')); ?></a>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div style="position: relative;">
                        <form method="GET" action="<?php echo e($_SERVER['SCRIPT_NAME']); ?>#completed-section" id="completedSearchForm">
                            <?php
                            // Preserve other GET parameters
                            foreach ($_GET as $key => $value) {
                                if ($key !== 'completed_search' && is_string($value)) {
                                    echo '<input type="hidden" name="' . e($key) . '" value="' . e($value) . '">';
                                }
                            }
                            ?>
                            <input
                                type="text"
                                name="completed_search"
                                id="completedActionsSearch"
                                value="<?php echo e($searchQuery); ?>"
                                placeholder="<?php echo e(t('cyber-todo.filter_placeholder')); ?>"
                                autocomplete="off"
                                style="width: 450px; padding: 8px 145px 8px 12px; border: 2px solid #e5e7eb; border-radius: 6px; font-size: 13px; transition: all 0.2s;"
                                class="focus-ring"
                            >
                            <div style="position: absolute; right: 5px; top: 50%; transform: translateY(-50%); display: flex; gap: 5px;">
                                <?php if ($searchingAllHistory): ?>
                                <a href="<?php echo e($_SERVER['SCRIPT_NAME']); ?>#completed-section" style="background: #6b7280; color: white; border: none; padding: 6px 10px; border-radius: 4px; font-size: 12px; font-weight: 500; cursor: pointer; text-decoration: none; display: inline-block; line-height: 1.5;">
                                    <?php echo e(t('cyber-todo.clear_btn')); ?>
                                </a>
                                <?php endif; ?>
                                <button type="submit" class="hover-opacity" style="background: var(--theme-header-color); color: white; border: none; padding: 6px 14px; border-radius: 4px; font-size: 12px; font-weight: 500; cursor: pointer; transition: all 0.2s;">
                                    <?php echo e(t('cyber-todo.search_all_btn')); ?>
                                </button>
                            </div>
                        </form>
                        <div id="completedSearchHint" style="display: none; position: absolute; top: 100%; left: 0; margin-top: 5px; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 6px; padding: 8px 12px; font-size: 12px; color: #0c4a6e; z-index: 10;">
                            <span id="completedFilterCount">0</span> <?php echo t('cyber-todo.filter_hint_suffix'); ?>
                        </div>
                    </div>
                </div>
                <?php if ($searchingAllHistory): ?>
                    <?php if (empty($completedActions)): ?>
                    <div style="background: #fef3c7; border: 1px solid #fde68a; border-radius: 8px; padding: 20px; margin-bottom: 20px;">
                        <div style="font-size: 14px; color: #92400e; text-align: center;">
                            <?php echo e(t('cyber-todo.no_completed_matching')); ?> "<strong><?php echo e($searchQuery); ?></strong>"
                        </div>
                        <div style="font-size: 13px; color: #b45309; margin-top: 8px; text-align: center;">
                            <?php echo e(t('cyber-todo.try_different_term')); ?> <a href="<?php echo e($_SERVER['SCRIPT_NAME']); ?>#completed-section" style="color: var(--theme-header-color); text-decoration: underline;"><?php echo e(t('cyber-todo.view_last_30_days')); ?></a>
                        </div>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
                <div class="completed-actions-list" style="background: white; border: 1px solid #e5e7eb; border-radius: 10px; overflow: hidden;">
                    <table id="completedActionsTable" style="width: 100%; border-collapse: collapse; font-size: 13px;">
                        <thead>
                            <tr style="background: #f8f9fa;">
                                <th style="padding: 12px 15px; text-align: left; font-weight: 500; border-bottom: 2px solid #e5e7eb; width: 25%;"><?php echo e(t('cyber-todo.th_vendor')); ?></th>
                                <th style="padding: 12px 15px; text-align: left; font-weight: 500; border-bottom: 2px solid #e5e7eb;"><?php echo e(t('cyber-todo.description_label')); ?></th>
                                <th style="padding: 12px 15px; text-align: left; font-weight: 500; border-bottom: 2px solid #e5e7eb; width: 120px;"><?php echo e(t('cyber-todo.th_closed_by')); ?></th>
                                <th style="padding: 12px 15px; text-align: left; font-weight: 500; border-bottom: 2px solid #e5e7eb; width: 140px;"><?php echo e(t('cyber-todo.th_closed_date')); ?></th>
                                <th style="padding: 12px 15px; text-align: left; font-weight: 500; border-bottom: 2px solid #e5e7eb; width: 120px;"><?php echo e(t('cyber-todo.th_type')); ?></th>
                                <th style="padding: 12px 15px; text-align: center; font-weight: 500; border-bottom: 2px solid #e5e7eb; width: 50px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($completedActions as $actionIndex => $action): ?>
                            <tr style="border-bottom: 1px solid #f3f4f6; cursor: pointer; transition: background 0.2s;"
                                data-vendor="<?php echo e($action['vendor_name'] ?? ''); ?>"
                                data-domain="<?php echo e($action['vendor_domain'] ?? ''); ?>"
                                data-stakeholder="<?php echo e($action['stakeholder_name'] ?? ''); ?>"
                                data-stakeholder-email="<?php echo e($action['stakeholder_email'] ?? ''); ?>"
                                data-action="toggleCompletedAction" data-arg="<?php echo $actionIndex; ?>"
                                id="completed-row-<?php echo $actionIndex; ?>">
                                <td style="padding: 12px 15px;" data-stop-propagation>
                                    <?php if (!empty($action['vendor_id']) && !empty($action['vendor_name'])): ?>
                                        <a href="vendor-onboarding.php?id=<?php echo $action['vendor_id']; ?>" class="hover-underline" style="color: var(--theme-header-color); text-decoration: none; font-weight: 500;">
                                            <?php echo e($action['vendor_name']); ?>
                                        </a>
                                        <?php if (!empty($action['vendor_domain'])): ?>
                                        <div style="font-size: 11px; color: #6b7280; margin-top: 2px;"><?php echo e($action['vendor_domain']); ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($action['stakeholder_name'])): ?>
                                        <div style="font-size: 11px; color: #9ca3af; margin-top: 2px;">
                                            <?php echo e(t('cyber-todo.stakeholder_label')); ?> <?php echo e($action['stakeholder_name']); ?>
                                            <?php if (!empty($action['stakeholder_email'])): ?>
                                            <span style="color: #d1d5db;">(<?php echo e($action['stakeholder_email']); ?>)</span>
                                            <?php endif; ?>
                                        </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: #9ca3af; font-style: italic;"><?php echo e(t('cyber-todo.na_label')); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 12px 15px;">
                                    <div style="color: #333; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 300px;">
                                        <?php echo e($action['description'] ?: t('cyber-todo.marked_as_complete')); ?>
                                    </div>
                                    <?php if (!empty($action['related_activities'])): ?>
                                    <div style="font-size: 11px; color: #9ca3af; margin-top: 3px;">
                                        <?php echo count($action['related_activities']); ?> related note<?php echo count($action['related_activities']) != 1 ? 's' : ''; ?>
                                    </div>
                                    <?php endif; ?>
                                    <div class="mobile-closed-date" style="display: none; font-size: 11px; color: #6b7280; margin-top: 4px;">
                                        <?php echo e(t('cyber-todo.closed_prefix')); ?> <?php echo formatLocalTime($action['closed_at']); ?>
                                    </div>
                                </td>
                                <td style="padding: 12px 15px;">
                                    <span style="font-weight: 500; color: #333;"><?php echo e($action['closed_by_name'] ?? $action['created_by_name'] ?? t('cyber-todo.unknown')); ?></span>
                                </td>
                                <td style="padding: 12px 15px; color: #666;">
                                    <?php echo formatLocalTime($action['closed_at']); ?>
                                </td>
                                <td style="padding: 12px 15px;">
                                    <?php
                                    $typeLabels = [
                                        'cert_expiry' => [t('cyber-todo.type_cert_expiry'), '#f59e0b'],
                                        'srs_rescore' => [t('cyber-todo.type_srs_rescore'), '#f59e0b'],
                                        'score_drop' => [t('cyber-todo.type_score_drop'), '#dc2626'],
                                        'annual_review' => [t('cyber-todo.type_annual_review'), '#8b5cf6'],
                                        'not_approved' => [t('cyber-todo.type_not_approved'), '#3b82f6'],
                                        'not_tiered' => [t('cyber-todo.type_not_tiered'), '#dc2626'],
                                        'fourth_party' => [t('cyber-todo.type_fourth_party'), '#0e7490'],
                                        'custom' => [t('cyber-todo.type_custom'), '#10b981']
                                    ];
                                    $typeInfo = $typeLabels[$action['todo_type']] ?? [t('cyber-todo.type_other'), '#6b7280'];
                                    ?>
                                    <span style="font-size: 10px; padding: 3px 8px; border-radius: 10px; background: <?php echo $typeInfo[1]; ?>20; color: <?php echo $typeInfo[1]; ?>; font-weight: 500;">
                                        <?php echo $typeInfo[0]; ?>
                                    </span>
                                </td>
                                <td style="padding: 12px 15px; text-align: center;">
                                    <span class="expand-icon" style="color: #999; transition: transform 0.2s; display: inline-block;">&#9660;</span>
                                </td>
                            </tr>
                            <!-- Expandable Details Row -->
                            <tr id="completed-details-<?php echo $actionIndex; ?>" style="display: none; background: #f9fafb; border-bottom: 1px solid #e5e7eb;"
                                data-vendor="<?php echo e($action['vendor_name'] ?? ''); ?>"
                                data-domain="<?php echo e($action['vendor_domain'] ?? ''); ?>"
                                data-stakeholder="<?php echo e($action['stakeholder_name'] ?? ''); ?>"
                                data-stakeholder-email="<?php echo e($action['stakeholder_email'] ?? ''); ?>">
                                <td colspan="6" style="padding: 20px;">
                                    <div style="max-width: 900px;">
                                        <!-- Action Buttons -->
                                        <div style="margin-bottom: 20px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                                            <?php if (!empty($action['vendor_id'])): ?>
                                            <a href="vendor-srs-details.php?id=<?php echo $action['vendor_id']; ?>" target="_blank" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 6px;">
                                                <span><?php echo e(t('cyber-todo.view_srs_details_btn')); ?></span>
                                                <span style="font-size: 11px;">↗</span>
                                            </a>
                                            <a href="vendor-onboarding.php?id=<?php echo $action['vendor_id']; ?>" target="_blank" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 6px;">
                                                <span><?php echo e(t('cyber-todo.view_onboarding_btn')); ?></span>
                                                <span style="font-size: 11px;">↗</span>
                                            </a>
                                            <?php endif; ?>
                                            <?php if (!$isAuditor): ?>
                                            <!-- Reopen Button -->
                                            <form method="POST" style="display: inline-block;" data-confirm="<?php echo e(t('cyber-todo.reopen_confirm')); ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                                <input type="hidden" name="todo_type" value="<?php echo e($action['todo_type']); ?>">
                                                <input type="hidden" name="reference_type" value="<?php echo e($action['reference_type']); ?>">
                                                <input type="hidden" name="reference_id" value="<?php echo e($action['reference_id']); ?>">
                                                <button type="submit" name="reopen_todo" class="btn" style="background: #f59e0b; color: white; display: inline-flex; align-items: center; gap: 6px;">
                                                    <span>↻</span>
                                                    <span><?php echo e(t('cyber-todo.reopen_item_btn')); ?></span>
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Status Before Closure Banner -->
                                        <?php
                                        $statusLabels = [
                                            'cert_expiry' => [t('cyber-todo.type_cert_expiry'), '#f59e0b', t('cyber-todo.status_was_resolved')],
                                            'srs_rescore' => [t('cyber-todo.status_srs_rescore_needed'), '#f59e0b', t('cyber-todo.status_was_completed')],
                                            'score_drop' => [t('cyber-todo.type_score_drop'), '#dc2626', t('cyber-todo.status_was_addressed')],
                                            'annual_review' => [t('cyber-todo.status_annual_review_due'), '#8b5cf6', t('cyber-todo.status_was_completed')],
                                            'not_approved' => [t('cyber-todo.status_pending_approval'), '#3b82f6', t('cyber-todo.status_was_processed')],
                                            'not_tiered' => [t('cyber-todo.type_not_tiered'), '#dc2626', t('cyber-todo.status_was_completed')],
                                            'fourth_party' => [t('cyber-todo.type_fourth_party'), '#0e7490', t('cyber-todo.status_was_completed')]
                                        ];
                                        $statusInfo = $statusLabels[$action['todo_type']] ?? [t('cyber-todo.status_todo_item'), '#6b7280', t('cyber-todo.status_was_closed')];
                                        ?>
                                        <div style="background: <?php echo $statusInfo[1]; ?>15; border-left: 4px solid <?php echo $statusInfo[1]; ?>; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                                                <span style="font-size: 20px;">✓</span>
                                                <div style="flex: 1;">
                                                    <div style="font-weight: 600; color: #333; font-size: 14px; margin-bottom: 4px;">
                                                        <?php echo e($statusInfo[0]); ?> <?php echo $statusInfo[2]; ?>
                                                    </div>
                                                    <div style="color: #666; font-size: 13px;">
                                                        <strong><?php echo e($action['vendor_name'] ?? t('cyber-todo.unknown_vendor')); ?></strong>
                                                        <?php if (!empty($action['vendor_domain'])): ?>
                                                        <span style="color: #999;"> • <?php echo e($action['vendor_domain']); ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <span style="font-size: 10px; padding: 4px 10px; border-radius: 12px; background: <?php echo $statusInfo[1]; ?>; color: white; font-weight: 500;">
                                                    <?php echo e(t('cyber-todo.closed_badge')); ?>
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Full Description -->
                                        <div style="background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                                            <h4 style="font-size: 13px; color: #666; margin: 0 0 10px 0; font-weight: 500;"><?php echo e(t('cyber-todo.closure_note_heading')); ?></h4>
                                            <div style="color: #333; font-size: 13px; line-height: 1.6; white-space: pre-wrap; word-wrap: break-word;">
                                                <?php echo e($action['description'] ?: t('cyber-todo.marked_as_complete')); ?>
                                            </div>
                                            <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #f3f4f6; font-size: 11px; color: #999;">
                                                <?php echo e(t('cyber-todo.closed_by_prefix')); ?> <?php echo e($action['closed_by_name'] ?? $action['created_by_name'] ?? t('cyber-todo.unknown')); ?> <?php echo e(t('cyber-todo.on_label')); ?> <?php echo $action['closed_at'] ? formatLocalTime($action['closed_at']) : t('cyber-todo.unknown_date'); ?>
                                            </div>
                                        </div>

                                        <!-- Related Activities/Notes -->
                                        <?php if (!empty($action['related_activities'])): ?>
                                        <div style="background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px;">
                                            <h4 style="font-size: 13px; color: #666; margin: 0 0 15px 0; font-weight: 500;">
                                                <?php echo e(t('cyber-todo.related_notes_heading')); ?> (<?php echo count($action['related_activities']); ?>):
                                            </h4>
                                            <?php foreach ($action['related_activities'] as $relActivity): ?>
                                            <div style="background: #f9fafb; border-left: 3px solid #3b82f6; border-radius: 4px; padding: 12px; margin-bottom: 10px;">
                                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 8px;">
                                                    <div>
                                                        <span style="font-weight: 500; color: #333; font-size: 12px;">
                                                            <?php echo e($relActivity['created_by_name'] ?? t('cyber-todo.unknown')); ?>
                                                        </span>
                                                        <span style="color: #999; font-size: 11px; margin-left: 8px;">
                                                            <?php echo formatLocalTime($relActivity['created_at']); ?>
                                                        </span>
                                                    </div>
                                                    <span style="font-size: 10px; padding: 2px 8px; border-radius: 10px; background: #dbeafe; color: #1e40af; font-weight: 500;">
                                                        <?php echo ucfirst(str_replace('_', ' ', $relActivity['activity_type'])); ?>
                                                    </span>
                                                </div>
                                                <div style="color: #333; font-size: 13px; line-height: 1.5; white-space: pre-wrap; word-wrap: break-word;">
                                                    <?php echo e($relActivity['description']); ?>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php else: ?>
                                        <div style="background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px; text-align: center; color: #999; font-size: 13px;">
                                            <?php echo e(t('cyber-todo.no_additional_notes')); ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div id="noResultsMessage" style="display: none; padding: 40px; text-align: center; color: #999; font-size: 14px;">
                        <?php echo e(t('cyber-todo.no_completed_match')); ?>
                    </div>
                </div>
            </details>
            <?php endif; ?>
