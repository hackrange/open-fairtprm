<?php /*
   cyber-todo.php: Page header, search, the todo list and its pagination. Included in place; runs in the page's
   scope.
*/ ?>
            <!-- Page Header with Search -->
            <div class="cyber-todo-header" style="display: flex; align-items: center; gap: 30px; margin-bottom: 25px; flex-wrap: wrap;">
                <div class="cyber-todo-title-row" style="flex: 1; display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                    <h2 style="margin: 0; font-size: 18px; font-weight: 600; color: #333;"><?php echo e(t('cyber-todo.heading_cyber_todo_items')); ?></h2>
                    <?php if ($isAdmin || $isCyberTPRM): ?>
                    <button type="button" id="createTodoBtn" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; background: var(--theme-button-color); color: white; border: none; border-radius: 6px; font-size: 13px; font-weight: 500; cursor: pointer; transition: all 0.2s;" class="hover-brightness">
                        <img src="app/icons/plus-square.svg" alt="" width="16" height="16" style="vertical-align: middle;"> <?php echo e(t('cyber-todo.create_todo_btn')); ?>
                    </button>
                    <?php endif; ?>
                </div>
                <div class="vendor-search-container" style="position: relative; min-width: 300px;">
                    <input
                        type="text"
                        id="vendorSearchInput"
                        placeholder="<?php echo e(t('cyber-todo.search_vendors_placeholder')); ?>"
                        class="focus-ring"
                        style="width: 100%; padding: 10px 40px 10px 15px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px; transition: all 0.2s;"
                    >
                    <span style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: #000; font-size: 18px; opacity: 0.1; pointer-events: none; filter: grayscale(100%);">🔍</span>
                    <div id="vendorSearchResults" style="display: none; position: absolute; top: 100%; left: 0; right: 0; margin-top: 5px; background: white; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); max-height: 400px; overflow-y: auto; z-index: 1000;"></div>
                </div>
            </div>

            <div class="stats-row">
                <a href="?status=all" class="stat-card">
                    <div class="value"><?php echo count($todoItems); ?></div>
                    <div class="label"><?php echo e(t('cyber-todo.total_items')); ?></div>
                </a>
                <a href="?status=open&priority=high" class="stat-card" style="border-left: 3px solid #dc2626;">
                    <div class="value" style="color: #dc2626;"><?php echo count(array_filter($todoItems, function($i) { return $i['priority'] <= 2; })); ?></div>
                    <div class="label"><?php echo e(t('cyber-todo.high_priority')); ?></div>
                </a>
                <a href="?status=open&past_due=1" class="stat-card" style="border-left: 3px solid #be123c;">
                    <div class="value" style="color: #be123c;"><?php echo count(array_filter($todoItems, function($i) {
                        // For custom todos, only count as past due if they have an explicit due_date that's past
                        if ($i['type'] === 'custom') {
                            return !empty($i['is_overdue']);
                        }
                        // For other types, check if date is in the past
                        return !empty($i['date']) && strtotime($i['date']) < strtotime('today');
                    })); ?></div>
                    <div class="label"><?php echo e(t('cyber-todo.past_due')); ?></div>
                </a>
                <a href="?status=open&type=cert_expiry" class="stat-card" style="border-left: 3px solid #f59e0b;">
                    <div class="value" style="color: #f59e0b;"><?php echo $typeCounts['cert_expiry']['count'] ?? 0; ?></div>
                    <div class="label"><?php echo e(t('cyber-todo.cert_expirations')); ?></div>
                </a>
                <a href="?status=open&type=annual_review" class="stat-card" style="border-left: 3px solid #8b5cf6;">
                    <div class="value" style="color: #8b5cf6;"><?php echo $typeCounts['annual_review']['count'] ?? 0; ?></div>
                    <div class="label"><?php echo e(t('cyber-todo.annual_reviews')); ?></div>
                </a>
                <a href="?status=open&type=custom" class="stat-card" style="border-left: 3px solid #10b981;">
                    <div class="value" style="color: #10b981;"><?php echo $typeCounts['custom']['count'] ?? 0; ?></div>
                    <div class="label"><?php echo e(t('cyber-todo.custom')); ?></div>
                </a>
                <?php if ($snoozedItemCount > 0 || $showSnoozed): ?>
                <a href="?snoozed=1" class="stat-card" style="border-left: 3px solid #6b7280;<?php echo $showSnoozed ? ' background: #f3f4f6; box-shadow: inset 0 0 0 2px #6b7280;' : ''; ?>">
                    <div class="value" style="color: #6b7280;"><?php echo $snoozedItemCount; ?></div>
                    <div class="label"><?php echo e(t('cyber-todo.snoozed')); ?></div>
                </a>
                <?php endif; ?>
            </div>

            <?php if (empty($todoItems)): ?>
            <div class="empty-state">
                <div class="icon"><img src="app/icons/check-square-broken.svg" alt="" width="32" height="32"></div>
                <?php if ($showSnoozed): ?>
                <h3><?php echo e(t('cyber-todo.no_snoozed_items_heading')); ?></h3>
                <p><?php echo e(t('cyber-todo.no_snoozed_items_body')); ?></p>
                <?php else: ?>
                <h3><?php echo e(t('cyber-todo.all_caught_up_heading')); ?></h3>
                <p><?php echo e(t('cyber-todo.no_pending_items_body')); ?></p>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <?php foreach ($paginatedTodoItems as $index => $item): ?>
            <div class="todo-card">
                <div class="todo-header" style="border-left-color: <?php echo e($item['badge_color']); ?>;" data-action="toggleTodo" data-arg="<?php echo $index; ?>" id="header-<?php echo $index; ?>">
                    <div class="title"><?php echo e($item['title']); ?></div>
                    <span class="badge" style="background: <?php echo e($item['badge_color']); ?>20; color: <?php echo e($item['badge_color']); ?>;">
                        <?php echo e($item['badge']); ?>
                    </span>
                    <span class="meta"><?php echo e($item['type_label']); ?></span>
                    <?php if (!empty($item['assigned_to_name'])): ?>
                    <span class="meta" style="color: #6366f1;">&#128100; <?php echo e($item['assigned_to_name']); ?></span>
                    <?php endif; ?>
                    <?php if ($item['activity_count'] > 0): ?>
                    <span class="activity-indicator">
                        <?php echo e($item['open_activity_count']); ?>/<?php echo e($item['activity_count']); ?> <?php echo e(t('cyber-todo.open_count_suffix')); ?>
                    </span>
                    <?php endif; ?>
                    <?php
                    $headerSnoozeKey = ($item['type'] ?? '') . ':' . ($item['reference_type'] ?? '') . ':' . ($item['reference_id'] ?? '');
                    if ($showSnoozed && isset($snoozedLookup[$headerSnoozeKey])):
                    ?>
                    <span style="font-size: 11px; color: #6b7280; margin-left: auto; margin-right: 8px; align-self: center;"><?php echo e(t('cyber-todo.snoozed_until_prefix')); ?> <?php echo date('M j, Y', strtotime($snoozedLookup[$headerSnoozeKey])); ?></span>
                    <form method="POST" style="display: inline; margin-right: 8px;" data-stop-propagation>
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="todo_type" value="<?php echo e($item['type']); ?>">
                        <input type="hidden" name="reference_type" value="<?php echo e($item['reference_type']); ?>">
                        <input type="hidden" name="reference_id" value="<?php echo e($item['reference_id']); ?>">
                        <button type="submit" name="unsnooze_todo" style="padding: 3px 10px; background: #6b7280; color: white; border: none; border-radius: 4px; font-size: 11px; cursor: pointer;"><?php echo e(t('cyber-todo.unsnooze_btn')); ?></button>
                    </form>
                    <?php endif; ?>
                    <span class="expand-icon">&#9660;</span>
                </div>
                <div class="todo-body" id="body-<?php echo $index; ?>">
                    <div class="todo-description"><?php echo e($item['description']); ?></div>

                    <div class="todo-actions">
                        <a href="<?php echo e($item['link']); ?>" class="btn btn-primary" target="_blank"><?php echo e(t('cyber-todo.view_btn')); ?></a>
                        <?php if (!$isAuditor): ?>
                        <button type="button" class="btn btn-secondary" data-toggle="comment-form-<?php echo $index; ?>"><?php echo e(t('cyber-todo.add_comment_btn')); ?></button>
                        <button type="button" class="btn" style="background: #6366f1; color: white;" data-toggle="assign-form-<?php echo $index; ?>">&#128100; <?php echo e(t('cyber-todo.assign_btn')); ?></button>
                        <?php if ($item['has_open_activities'] || empty($item['activities'])): ?>
                        <button type="button" class="btn btn-success" data-toggle="close-form-<?php echo $index; ?>"><?php echo e(t('cyber-todo.close_btn')); ?></button>
                        <?php else: ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="todo_type" value="<?php echo e($item['type']); ?>">
                            <input type="hidden" name="reference_type" value="<?php echo e($item['reference_type']); ?>">
                            <input type="hidden" name="reference_id" value="<?php echo e($item['reference_id']); ?>">
                            <button type="submit" name="reopen_todo" class="btn" style="background: #f59e0b; color: white;"><?php echo e(t('cyber-todo.reopen_btn')); ?></button>
                        </form>
                        <?php endif; ?>
                        <button type="button" class="btn" style="background: #6b7280; color: white;" data-toggle="snooze-form-<?php echo $index; ?>"><?php echo e(t('cyber-todo.snooze_btn')); ?></button>
                        <?php if ($item['type'] === 'not_tiered' && !empty($item['reference_id'])): ?>
                        <button type="button" class="btn" style="background: #dc2626; color: white;" data-action="openTierModal" data-args="[<?php echo (int)$item['reference_id']; ?>, <?php echo e(json_encode($item['title'])); ?>]"><?php echo e(t('cyber-todo.tier_btn')); ?></button>
                        <?php endif; ?>
                        <?php if (!empty($item['can_mark_reviewed'])): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="vendor_id" value="<?php echo e($item['reference_id']); ?>">
                            <button type="submit" name="mark_annual_review" class="btn" style="background: #8b5cf6; color: white;" data-confirm="<?php echo e(t('cyber-todo.mark_reviewed_confirm')); ?>">
                                <?php echo e(t('cyber-todo.mark_reviewed_btn')); ?>
                            </button>
                        </form>
                        <?php endif; ?>
                        <?php
                        $snoozeKey = ($item['type'] ?? '') . ':' . ($item['reference_type'] ?? '') . ':' . ($item['reference_id'] ?? '');
                        if ($showSnoozed && isset($snoozedLookup[$snoozeKey])):
                        ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="todo_type" value="<?php echo e($item['type']); ?>">
                            <input type="hidden" name="reference_type" value="<?php echo e($item['reference_type']); ?>">
                            <input type="hidden" name="reference_id" value="<?php echo e($item['reference_id']); ?>">
                            <button type="submit" name="unsnooze_todo" class="btn" style="background: #6b7280; color: white;"><?php echo e(t('cyber-todo.unsnooze_btn')); ?></button>
                        </form>
                        <span style="font-size: 12px; color: #6b7280; align-self: center;"><?php echo e(t('cyber-todo.snoozed_until_prefix')); ?> <?php echo date('M j, Y', strtotime($snoozedLookup[$snoozeKey])); ?></span>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Quick Comment Form (hidden by default) -->
                    <div id="comment-form-<?php echo $index; ?>" style="display: none; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 15px; margin-bottom: 15px;">
                        <?php if (!empty($item['vendor_name'])): ?>
                        <div style="margin-bottom: 10px; padding: 8px 12px; background: #e0f2fe; border-radius: 4px; font-size: 13px; color: #0369a1;">
                            <strong><?php echo e(t('cyber-todo.vendor_label')); ?></strong> <?php echo e($item['vendor_name']); ?>
                        </div>
                        <?php endif; ?>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="todo_type" value="<?php echo e($item['type']); ?>">
                            <input type="hidden" name="reference_type" value="<?php echo e($item['reference_type']); ?>">
                            <input type="hidden" name="reference_id" value="<?php echo e($item['reference_id']); ?>">
                            <?php if (!empty($item['vendor_id'])): ?>
                            <input type="hidden" name="vendor_id" value="<?php echo e($item['vendor_id']); ?>">
                            <input type="hidden" name="vendor_name" value="<?php echo e($item['vendor_name']); ?>">
                            <?php endif; ?>
                            <input type="hidden" name="activity_type" value="note">
                            <input type="hidden" name="activity_status" value="open">
                            <div style="margin-bottom: 10px;">
                                <textarea name="description" placeholder="<?php echo e(t('cyber-todo.comment_placeholder')); ?>" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 13px; min-height: 60px;"></textarea>
                            </div>
                            <div style="display: flex; gap: 10px;">
                                <button type="submit" name="add_activity" class="btn btn-primary btn-sm"><?php echo e(t('cyber-todo.save_comment_btn')); ?></button>
                                <button type="button" class="btn btn-sm" style="background: #e5e7eb; color: #333;" data-close="comment-form-<?php echo $index; ?>"><?php echo e(t('cyber-todo.cancel_btn')); ?></button>
                            </div>
                        </form>
                    </div>

                    <!-- Close Form (hidden by default) -->
                    <div id="close-form-<?php echo $index; ?>" style="display: none; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 15px; margin-bottom: 15px;">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="todo_type" value="<?php echo e($item['type']); ?>">
                            <input type="hidden" name="reference_type" value="<?php echo e($item['reference_type']); ?>">
                            <input type="hidden" name="reference_id" value="<?php echo e($item['reference_id']); ?>">
                            <div style="margin-bottom: 10px;">
                                <label style="font-size: 12px; color: #666; display: block; margin-bottom: 4px;"><?php echo e(t('cyber-todo.closure_note_label')); ?></label>
                                <textarea name="closure_note" placeholder="<?php echo e(t('cyber-todo.closure_note_placeholder')); ?>" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 13px; min-height: 60px;"></textarea>
                            </div>
                            <div style="display: flex; gap: 10px;">
                                <button type="submit" name="close_todo" class="btn btn-success btn-sm"><?php echo e(t('cyber-todo.close_todo_btn')); ?></button>
                                <button type="button" class="btn btn-sm" style="background: #e5e7eb; color: #333;" data-close="close-form-<?php echo $index; ?>"><?php echo e(t('cyber-todo.cancel_btn')); ?></button>
                            </div>
                        </form>
                    </div>

                    <!-- Quick Assign Form (hidden by default) -->
                    <div id="assign-form-<?php echo $index; ?>" style="display: none; background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 8px; padding: 15px; margin-bottom: 15px;">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="todo_type" value="<?php echo e($item['type']); ?>">
                            <input type="hidden" name="reference_type" value="<?php echo e($item['reference_type']); ?>">
                            <input type="hidden" name="reference_id" value="<?php echo e($item['reference_id']); ?>">
                            <input type="hidden" name="activity_type" value="note">
                            <input type="hidden" name="activity_status" value="open">
                            <div class="form-group" style="position: relative; margin-bottom: 10px;">
                                <label style="font-size: 12px; color: #4338ca; display: block; margin-bottom: 4px; font-weight: 500;"><?php echo e(t('cyber-todo.assign_to_label')); ?></label>
                                <input type="hidden" name="assigned_to" class="assign-to-id" value="">
                                <input type="text" class="assign-to-search" value="" autocomplete="off" placeholder="<?php echo e(t('cyber-todo.type_name_placeholder')); ?>" style="width: 100%; padding: 8px; border: 1px solid #c7d2fe; border-radius: 4px; font-size: 13px;">
                                <div class="assign-to-dropdown" style="display:none;"></div>
                            </div>
                            <div style="display: flex; gap: 10px;">
                                <button type="submit" name="add_activity" class="btn btn-sm" style="background: #6366f1; color: white;"><?php echo e(t('cyber-todo.save_assignment_btn')); ?></button>
                                <button type="button" class="btn btn-sm" style="background: #e5e7eb; color: #333;" data-close="assign-form-<?php echo $index; ?>"><?php echo e(t('cyber-todo.cancel_btn')); ?></button>
                            </div>
                        </form>
                    </div>

                    <!-- Snooze Form (hidden by default) -->
                    <div id="snooze-form-<?php echo $index; ?>" style="display: none; background: #f3f4f6; border: 1px solid #d1d5db; border-radius: 8px; padding: 15px; margin-bottom: 15px;">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="todo_type" value="<?php echo e($item['type']); ?>">
                            <input type="hidden" name="reference_type" value="<?php echo e($item['reference_type']); ?>">
                            <input type="hidden" name="reference_id" value="<?php echo e($item['reference_id']); ?>">
                            <div style="margin-bottom: 10px;">
                                <label style="font-size: 12px; color: #374151; display: block; margin-bottom: 4px; font-weight: 500;"><?php echo e(t('cyber-todo.snooze_for_label')); ?></label>
                                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                    <label style="cursor: pointer;"><input type="radio" name="snooze_days" value="1"> <?php echo e(t('cyber-todo.snooze_1_day')); ?></label>
                                    <label style="cursor: pointer;"><input type="radio" name="snooze_days" value="7" checked> <?php echo e(t('cyber-todo.snooze_7_days')); ?></label>
                                    <label style="cursor: pointer;"><input type="radio" name="snooze_days" value="14"> <?php echo e(t('cyber-todo.snooze_14_days')); ?></label>
                                    <label style="cursor: pointer;"><input type="radio" name="snooze_days" value="30"> <?php echo e(t('cyber-todo.snooze_30_days')); ?></label>
                                    <label style="cursor: pointer;"><input type="radio" name="snooze_days" value="90"> <?php echo e(t('cyber-todo.snooze_90_days')); ?></label>
                                </div>
                            </div>
                            <div style="display: flex; gap: 10px;">
                                <button type="submit" name="snooze_todo" class="btn btn-sm" style="background: #6b7280; color: white;"><?php echo e(t('cyber-todo.snooze_btn')); ?></button>
                                <button type="button" class="btn btn-sm" style="background: #e5e7eb; color: #333;" data-close="snooze-form-<?php echo $index; ?>"><?php echo e(t('cyber-todo.cancel_btn')); ?></button>
                            </div>
                        </form>
                    </div>

                    <?php if (!empty($item['activities'])): ?>
                    <div class="activities-section">
                        <h4><?php echo e(t('cyber-todo.activity_log_heading')); ?> (<?php echo count($item['activities']); ?>)</h4>
                        <div class="activity-list">
                            <?php foreach ($item['activities'] as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-header">
                                    <span class="activity-meta">
                                        <?php echo e($activity['created_by_name']); ?>
                                        <?php if (!empty($activity['assigned_to_name'])): ?>
                                        &rarr; <?php echo e($activity['assigned_to_name']); ?>
                                        <?php endif; ?>
                                        &bull; <?php echo formatLocalTime($activity['created_at']); ?>
                                    </span>
                                    <span class="status-badge status-<?php echo e($activity['status']); ?>">
                                        <?php echo e(ucfirst(str_replace('_', ' ', $activity['status']))); ?>
                                    </span>
                                </div>
                                <div class="activity-text"><?php echo nl2br(e($activity['description'])); ?></div>
                                <?php
                                // Author-only note controls. The server (CyberTodoService)
                                // re-enforces both checks; this just hides controls the
                                // current user has no business seeing.
                                $isNoteAuthor = isset($activity['created_by']) && (int)$activity['created_by'] === $currentUserId;
                                $isEditableNote = in_array(($activity['activity_type'] ?? ''), ['note', 'action', 'reminder'], true);
                                ?>
                                <div style="margin-top: 8px; display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                                    <?php if ($activity['status'] !== 'closed'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="activity_id" value="<?php echo e($activity['id']); ?>">
                                        <select name="new_status" class="btn btn-sm" style="padding: 4px 8px; font-size: 11px;" data-submit-form>
                                            <option value=""><?php echo e(t('cyber-todo.change_status_option')); ?></option>
                                            <option value="in_progress"><?php echo e(t('cyber-todo.status_in_progress')); ?></option>
                                            <option value="closed"><?php echo e(t('cyber-todo.status_closed')); ?></option>
                                            <option value="deferred"><?php echo e(t('cyber-todo.status_deferred')); ?></option>
                                        </select>
                                        <input type="hidden" name="update_activity_status" value="1">
                                    </form>
                                    <?php endif; ?>
                                    <?php if (!$isAuditor && $isNoteAuthor && $isEditableNote): ?>
                                    <?php if ($activity['status'] !== 'closed'): ?>
                                    <button type="button" class="btn btn-sm" style="background: #e5e7eb; color: #333;" data-toggle="edit-activity-<?php echo (int)$activity['id']; ?>"><?php echo e(t('cyber-todo.edit_btn')); ?></button>
                                    <?php endif; ?>
                                    <form method="POST" style="display: inline;" data-confirm="<?php echo e(t('cyber-todo.delete_note_confirm')); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="activity_id" value="<?php echo e($activity['id']); ?>">
                                        <button type="submit" name="delete_activity" class="btn btn-sm" style="background: #fee2e2; color: #991b1b;"><?php echo e(t('cyber-todo.delete_btn')); ?></button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                                <?php if (!$isAuditor && $isNoteAuthor && $isEditableNote && $activity['status'] !== 'closed'): ?>
                                <div id="edit-activity-<?php echo (int)$activity['id']; ?>" style="display: none; margin-top: 8px;">
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="activity_id" value="<?php echo e($activity['id']); ?>">
                                        <textarea name="activity_description" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 13px; min-height: 60px;"><?php echo e($activity['description']); ?></textarea>
                                        <div style="display: flex; gap: 8px; margin-top: 6px;">
                                            <button type="submit" name="edit_activity" class="btn btn-primary btn-sm"><?php echo e(t('cyber-todo.save_btn')); ?></button>
                                            <button type="button" class="btn btn-sm" style="background: #e5e7eb; color: #333;" data-close="edit-activity-<?php echo (int)$activity['id']; ?>"><?php echo e(t('cyber-todo.cancel_btn')); ?></button>
                                        </div>
                                    </form>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="add-activity-form">
                        <h4 style="margin: 0 0 12px 0; font-size: 13px; color: #666;"><?php echo e(t('cyber-todo.add_activity')); ?></h4>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="todo_type" value="<?php echo e($item['type']); ?>">
                            <input type="hidden" name="reference_type" value="<?php echo e($item['reference_type']); ?>">
                            <input type="hidden" name="reference_id" value="<?php echo e($item['reference_id']); ?>">

                            <div class="form-row">
                                <div class="form-group" style="flex: 2;">
                                    <label><?php echo e(t('cyber-todo.activity_type_label')); ?></label>
                                    <select name="activity_type">
                                        <option value="note"><?php echo e(t('cyber-todo.option_note')); ?></option>
                                        <option value="action"><?php echo e(t('cyber-todo.option_action_taken')); ?></option>
                                        <option value="reminder"><?php echo e(t('cyber-todo.option_reminder')); ?></option>
                                    </select>
                                </div>
                                <div class="form-group" style="flex: 2;">
                                    <label><?php echo e(t('cyber-todo.status_label')); ?></label>
                                    <select name="activity_status">
                                        <option value="open"><?php echo e(t('cyber-todo.status_open_option')); ?></option>
                                        <option value="in_progress"><?php echo e(t('cyber-todo.status_in_progress')); ?></option>
                                        <option value="closed"><?php echo e(t('cyber-todo.status_closed')); ?></option>
                                    </select>
                                </div>
                                <div class="form-group" style="flex: 2;">
                                    <label><?php echo e(t('cyber-todo.due_date_optional_label')); ?></label>
                                    <input type="date" name="due_date">
                                </div>
                                <div class="form-group" style="flex: 2; position: relative;">
                                    <label><?php echo e(t('cyber-todo.assign_to_label')); ?></label>
                                    <input type="hidden" name="assigned_to" class="assign-to-id" value="<?php echo $currentUserId; ?>">
                                    <input type="text" class="assign-to-search" value="<?php echo e($user['full_name'] ?? $user['username']); ?>" autocomplete="off" placeholder="<?php echo e(t('cyber-todo.type_to_search_placeholder')); ?>">
                                    <div class="assign-to-dropdown" style="display:none;"></div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label><?php echo e(t('cyber-todo.description_label')); ?> *</label>
                                <textarea name="description" placeholder="<?php echo e(t('cyber-todo.describe_activity_placeholder')); ?>"></textarea>
                            </div>
                            <button type="submit" name="add_activity" class="btn btn-primary"><?php echo e(t('cyber-todo.add_activity')); ?></button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- Todo Pagination -->
            <?php if ($todoTotalItems > 0): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 20px; padding: 15px 0; border-top: 1px solid #e5e7eb; flex-wrap: wrap; gap: 10px;">
                <div style="font-size: 13px; color: #666;">
                    <?php echo e(t('cyber-todo.showing_label')); ?> <?php echo $todoPg['start_row']; ?>-<?php echo $todoPg['end_row']; ?> <?php echo e(t('cyber-todo.of_label')); ?> <?php echo $todoPg['total_rows']; ?> <?php echo e(t('cyber-todo.items_label')); ?>
                </div>
                <?php if ($todoPg['total_pages'] > 1): ?>
                <div style="display: flex; gap: 4px;">
                    <?php if ($todoPg['has_prev']): ?>
                    <a href="<?php echo Pagination::buildPageUrl(1); ?>" style="padding: 6px 12px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333; font-size: 13px;">&laquo;</a>
                    <a href="<?php echo Pagination::buildPageUrl($todoPg['current_page'] - 1); ?>" style="padding: 6px 12px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333; font-size: 13px;">&lsaquo;</a>
                    <?php endif; ?>
                    <?php
                    $startP = max(1, $todoPg['current_page'] - 2);
                    $endP = min($todoPg['total_pages'], $todoPg['current_page'] + 2);
                    for ($i = $startP; $i <= $endP; $i++): ?>
                    <?php if ($i === $todoPg['current_page']): ?>
                    <span style="padding: 6px 12px; border: 1px solid var(--theme-header-color); border-radius: 4px; background: var(--theme-header-color); color: white; font-size: 13px;"><?php echo $i; ?></span>
                    <?php else: ?>
                    <a href="<?php echo Pagination::buildPageUrl($i); ?>" style="padding: 6px 12px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333; font-size: 13px;"><?php echo $i; ?></a>
                    <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($todoPg['has_next']): ?>
                    <a href="<?php echo Pagination::buildPageUrl($todoPg['current_page'] + 1); ?>" style="padding: 6px 12px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333; font-size: 13px;">&rsaquo;</a>
                    <a href="<?php echo Pagination::buildPageUrl($todoPg['total_pages']); ?>" style="padding: 6px 12px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333; font-size: 13px;">&raquo;</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <label style="font-size: 12px; color: #666;"><?php echo e(t('cyber-todo.show_label')); ?></label>
                    <select data-action="changePerPage" style="padding: 6px 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 12px;">
                        <option value="25" <?php echo $todoPerPage == 25 ? 'selected' : ''; ?>>25</option>
                        <option value="50" <?php echo $todoPerPage == 50 ? 'selected' : ''; ?>>50</option>
                        <option value="100" <?php echo $todoPerPage == 100 ? 'selected' : ''; ?>>100</option>
                    </select>
                    <label style="font-size: 12px; color: #666;"><?php echo e(t('cyber-todo.per_page_label')); ?></label>
                </div>
            </div>
            <?php endif; ?>

            <?php endif; ?>
