<?php // vendor-onboarding: Case Management tab and its modals. ?>
                <!-- Tab: Case Management -->
                <div id="vendorTabContent_notes" style="<?php echo $activeTab !== 'notes' ? 'display: none;' : ''; ?>">
                    <div style="background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 25px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <h3 style="margin: 0; font-size: 18px; font-weight: 600; color: #333;"><?php echo e(t('vendor-onboarding.tab_case_management')); ?><?php if (!empty($request['vendor_name'])): ?> (<?php echo e($request['vendor_name']); ?>)<?php endif; ?></h3>
                            <?php if ($canAddNotes): ?>
                            <button type="button" id="createCaseNoteBtn" class="btn btn-primary" style="padding: 8px 18px; font-size: 13px;"><?php echo e(t('vendor-onboarding.btn_create_case')); ?></button>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($caseStatusFilter)): ?>
                        <div style="margin-bottom: 15px; display: flex; gap: 8px; align-items: center;">
                            <span style="font-size: 12px; color: #666;"><?php echo e(t('vendor-onboarding.showing_label')); ?></span>
                            <span style="font-size: 12px; padding: 3px 10px; border-radius: 10px; background: <?php echo $caseStatusFilter === 'open' ? '#dbeafe' : '#dcfce7'; ?>; color: <?php echo $caseStatusFilter === 'open' ? '#1e40af' : '#166534'; ?>; font-weight: 500;">
                                <?php echo $caseStatusFilter === 'open' ? t('vendor-onboarding.filter_open_cases') : t('vendor-onboarding.filter_closed_cases'); ?>
                            </span>
                            <a href="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=notes" style="font-size: 12px; color: #6b7280; text-decoration: none;"><?php echo e(t('vendor-onboarding.btn_show_all')); ?></a>
                        </div>
                        <?php endif; ?>

                        <?php if (empty($vendorNotes)): ?>
                            <p style="color: #999; text-align: center; padding: 30px 0;"><?php echo e(t('vendor-onboarding.no_cases_found')); ?></p>
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; gap: 16px;">
                            <?php foreach ($vendorNotes as $note):
                                $noteStatusColors = [
                                    'open' => ['bg' => '#dbeafe', 'color' => '#1e40af'],
                                    'in_progress' => ['bg' => '#fef3c7', 'color' => '#92400e'],
                                    'closed' => ['bg' => '#dcfce7', 'color' => '#166534'],
                                    'deferred' => ['bg' => '#f3f4f6', 'color' => '#6b7280'],
                                ];
                                $nsc = $noteStatusColors[$note['status']] ?? ['bg' => '#f3f4f6', 'color' => '#333'];
                                $replies = $noteReplies[$note['id']] ?? [];
                                $replyCount = count($replies);
                                // Author may delete a case only if nobody else has replied to it
                                // (closing is the alternative once a thread is shared).
                                $caseHasOtherReplies = false;
                                foreach ($replies as $rr) {
                                    if ((int)$rr['created_by'] !== (int)$note['created_by']) { $caseHasOtherReplies = true; break; }
                                }
                            ?>
                                <div style="background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; border-left: 4px solid <?php echo $nsc['color']; ?>;">
                                    <!-- Structured case fields -->
                                    <div style="padding: 16px 16px 12px 16px;">
                                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
                                            <div style="font-size: 14px; color: #333;"><strong><?php echo e(t('vendor-onboarding.label_title_colon')); ?></strong> <?php echo e($note['title']); ?></div>
                                            <div style="display: flex; gap: 6px; align-items: center;">
                                                <span style="font-size: 10px; padding: 2px 8px; border-radius: 10px; background: <?php echo $nsc['bg']; ?>; color: <?php echo $nsc['color']; ?>; font-weight: 500; text-transform: uppercase; white-space: nowrap;"><?php echo e(str_replace('_', ' ', $note['status'])); ?></span>
                                                <?php if ($canAddNotes): ?>
                                                <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=notes" style="display: inline; margin: 0;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                                    <input type="hidden" name="toggle_case_status" value="1">
                                                    <input type="hidden" name="case_id" value="<?php echo intval($note['id']); ?>">
                                                    <button type="submit" style="font-size: 10px; padding: 2px 8px; border-radius: 10px; border: 1px solid #d1d5db; background: #fff; color: #666; cursor: pointer; white-space: nowrap;" title="<?php echo $note['status'] === 'closed' ? t('vendor-onboarding.title_reopen_case') : t('vendor-onboarding.title_close_case'); ?>">
                                                        <?php echo $note['status'] === 'closed' ? t('vendor-onboarding.btn_reopen') : t('vendor-onboarding.btn_close'); ?>
                                                    </button>
                                                </form>
                                                <?php endif; ?>
                                                <?php if ($canAddNotes && ($isAdmin || (int)$note['created_by'] === (int)$user['id']) && $note['status'] !== 'closed'): ?>
                                                <button type="button" data-toggle="editCase_<?php echo intval($note['id']); ?>" style="font-size: 10px; padding: 2px 8px; border-radius: 10px; border: 1px solid #d1d5db; background: #fff; color: #666; cursor: pointer; white-space: nowrap;" title="<?php echo e(t('vendor-onboarding.title_edit_case')); ?>"><?php echo e(t('vendor-onboarding.btn_edit')); ?></button>
                                                <?php if (!$caseHasOtherReplies || $isAdmin): ?>
                                                <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=notes" style="display: inline; margin: 0;" data-confirm="<?php echo e(t('vendor-onboarding.confirm_delete_case')); ?>">
                                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                                    <input type="hidden" name="delete_case" value="1">
                                                    <input type="hidden" name="case_id" value="<?php echo intval($note['id']); ?>">
                                                    <button type="submit" style="font-size: 10px; padding: 2px 8px; border-radius: 10px; border: 1px solid #fecaca; background: #fff; color: #991b1b; cursor: pointer; white-space: nowrap;" title="<?php echo e(t('vendor-onboarding.title_delete_case')); ?>"><?php echo e(t('vendor-onboarding.btn_delete')); ?></button>
                                                </form>
                                                <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php if (!empty($note['description'])): ?>
                                        <div style="font-size: 13px; color: #555; margin-bottom: 8px; line-height: 1.5;"><strong><?php echo e(t('vendor-onboarding.label_description_colon')); ?></strong> <?php echo nl2br(e($note['description'])); ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($note['due_date'])): ?>
                                        <div style="font-size: 13px; color: #555; margin-bottom: 4px;">
                                            <strong><?php echo e(t('vendor-onboarding.label_due_date_colon')); ?></strong> <?php echo date('M j, Y', strtotime($note['due_date'])); ?>
                                            <?php if ($note['status'] !== 'closed' && strtotime($note['due_date']) < strtotime('today')): ?>
                                                <span style="color: #dc2626; font-weight: 500;"><?php echo e(t('vendor-onboarding.overdue')); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php endif; ?>
                                        <div style="font-size: 13px; color: #555; margin-bottom: 4px;"><strong><?php echo e(t('vendor-onboarding.label_opened_by')); ?></strong> <?php echo e($note['created_by_name'] ?? t('vendor-onboarding.unknown')); ?></div>
                                        <div style="font-size: 13px; color: #555; margin-bottom: 4px;">
                                            <strong><?php echo e(t('vendor-onboarding.label_assigned_to')); ?></strong>
                                            <?php if (!empty($note['assigned_to_name'])): ?>
                                                <?php echo e($note['assigned_to_name']); ?>
                                            <?php else: ?>
                                                <span style="color: #999;"><?php echo e(t('vendor-onboarding.unassigned')); ?></span>
                                            <?php endif; ?>
                                            <?php if ($canAddNotes): ?>
                                                <button type="button" data-action="openCaseReassignModal" data-case-id="<?php echo intval($note['id']); ?>" data-current-assignee="<?php echo e($note['assigned_to_name'] ?? ''); ?>" style="padding: 2px 8px; font-size: 11px; background: #6b7280; color: white; border: none; border-radius: 4px; cursor: pointer; margin-left: 6px;"><?php echo !empty($note['assigned_to']) ? t('vendor-onboarding.btn_reassign') : t('vendor-onboarding.btn_assign'); ?></button>
                                            <?php endif; ?>
                                        </div>
                                        <div style="font-size: 12px; color: #999; margin-top: 6px;">
                                            <?php echo date('M j, Y g:i A', strtotime($note['created_at'])); ?>
                                        </div>
                                    </div>

                                    <!-- Inline case edit form (author only, hidden by default; frozen once closed) -->
                                    <?php if ($canAddNotes && ($isAdmin || (int)$note['created_by'] === (int)$user['id']) && $note['status'] !== 'closed'): ?>
                                    <div id="editCase_<?php echo intval($note['id']); ?>" style="display: none; padding: 0 16px 14px 16px;">
                                        <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=notes">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="edit_case" value="1">
                                            <input type="hidden" name="case_id" value="<?php echo intval($note['id']); ?>">
                                            <label style="display: block; font-size: 12px; font-weight: 500; color: #333; margin-bottom: 4px;"><?php echo e(t('vendor-onboarding.field_title')); ?> <span style="color: #dc3545;">*</span></label>
                                            <input type="text" name="note_title" required value="<?php echo e($note['title']); ?>" style="width: 100%; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box; margin-bottom: 8px;">
                                            <label style="display: block; font-size: 12px; font-weight: 500; color: #333; margin-bottom: 4px;"><?php echo e(t('vendor-onboarding.label_description')); ?></label>
                                            <textarea name="note_description" rows="3" style="width: 100%; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; font-family: inherit; resize: vertical; box-sizing: border-box; margin-bottom: 8px;"><?php echo e($note['description']); ?></textarea>
                                            <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                                <button type="button" data-close="editCase_<?php echo intval($note['id']); ?>" style="padding: 6px 14px; border: 1px solid #d1d5db; background: #fff; color: #666; border-radius: 6px; cursor: pointer; font-size: 12px;"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></button>
                                                <button type="submit" style="padding: 6px 14px; border: none; background: var(--theme-button-color, #35a0a3); color: white; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 500;"><?php echo e(t('vendor-onboarding.btn_save_changes')); ?></button>
                                            </div>
                                        </form>
                                    </div>
                                    <?php endif; ?>

                                    <!-- Responses section -->
                                    <?php if ($replyCount > 0): ?>
                                    <div style="border-top: 1px solid #e5e7eb; padding: 12px 16px; background: #f9fafb;">
                                        <div style="font-size: 12px; font-weight: 600; color: #666; margin-bottom: 10px;"><?php echo e(t('vendor-onboarding.responses_label')); ?> (<?php echo $replyCount; ?>)</div>
                                        <div style="display: flex; flex-direction: column; gap: 8px;">
                                        <?php foreach ($replies as $reply): ?>
                                            <div style="padding: 8px 12px; background: #fff; border: 1px solid #e5e7eb; border-radius: 6px; border-left: 3px solid #9ca3af;">
                                                <div style="font-size: 11px; color: #999; margin-bottom: 4px;">
                                                    <strong><?php echo e($reply['created_by_name'] ?? t('vendor-onboarding.unknown')); ?></strong>
                                                    &middot; <?php echo date('M j, Y g:i A', strtotime($reply['created_at'])); ?>
                                                </div>
                                                <div style="font-size: 13px; color: #333; line-height: 1.5;"><?php echo nl2br(e($reply['description'])); ?></div>
                                                <?php if ($canAddNotes && ($isAdmin || (int)$reply['created_by'] === (int)$user['id']) && $note['status'] !== 'closed'): ?>
                                                <div style="margin-top: 6px; display: flex; gap: 10px;">
                                                    <button type="button" data-toggle="editReply_<?php echo intval($reply['id']); ?>" style="font-size: 11px; color: #6b7280; background: none; border: none; cursor: pointer; padding: 0;"><?php echo e(t('vendor-onboarding.btn_edit')); ?></button>
                                                    <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=notes" style="display: inline; margin: 0;" data-confirm="<?php echo e(t('vendor-onboarding.confirm_delete_response')); ?>">
                                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                                        <input type="hidden" name="delete_reply" value="1">
                                                        <input type="hidden" name="reply_id" value="<?php echo intval($reply['id']); ?>">
                                                        <button type="submit" style="font-size: 11px; color: #991b1b; background: none; border: none; cursor: pointer; padding: 0;"><?php echo e(t('vendor-onboarding.btn_delete')); ?></button>
                                                    </form>
                                                </div>
                                                <div id="editReply_<?php echo intval($reply['id']); ?>" style="display: none; margin-top: 8px;">
                                                    <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=notes">
                                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                                        <input type="hidden" name="edit_reply" value="1">
                                                        <input type="hidden" name="reply_id" value="<?php echo intval($reply['id']); ?>">
                                                        <textarea name="reply_description" rows="2" required style="width: 100%; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; font-family: inherit; resize: vertical; box-sizing: border-box; margin-bottom: 8px;"><?php echo e($reply['description']); ?></textarea>
                                                        <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                                            <button type="button" data-close="editReply_<?php echo intval($reply['id']); ?>" style="padding: 6px 14px; border: 1px solid #d1d5db; background: #fff; color: #666; border-radius: 6px; cursor: pointer; font-size: 12px;"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></button>
                                                            <button type="submit" style="padding: 6px 14px; border: none; background: var(--theme-button-color, #35a0a3); color: white; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 500;"><?php echo e(t('vendor-onboarding.btn_save')); ?></button>
                                                        </div>
                                                    </form>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <!-- Reply link and inline form -->
                                    <?php if ($canAddNotes): ?>
                                    <div style="border-top: 1px solid #e5e7eb; padding: 10px 16px;">
                                        <button type="button" data-action="toggleReplyForm" data-arg="<?php echo intval($note['id']); ?>" style="font-size: 12px; color: var(--theme-header-color, #35a0a3); background: none; border: none; cursor: pointer; padding: 0; font-weight: 500;"><?php echo e(t('vendor-onboarding.btn_reply')); ?></button>
                                        <div id="replyForm_<?php echo intval($note['id']); ?>" style="display: none; margin-top: 10px;">
                                            <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=notes">
                                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                                <input type="hidden" name="add_reply" value="1">
                                                <input type="hidden" name="parent_case_id" value="<?php echo intval($note['id']); ?>">
                                                <textarea name="reply_description" rows="2" required placeholder="<?php echo e(t('vendor-onboarding.placeholder_write_response')); ?>" style="width: 100%; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; font-family: inherit; resize: vertical; box-sizing: border-box; margin-bottom: 8px;"></textarea>
                                                <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                                    <button type="button" data-action="toggleReplyForm" data-arg="<?php echo intval($note['id']); ?>" style="padding: 6px 14px; border: 1px solid #d1d5db; background: #fff; color: #666; border-radius: 6px; cursor: pointer; font-size: 12px;"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></button>
                                                    <button type="submit" style="padding: 6px 14px; border: none; background: var(--theme-button-color, #35a0a3); color: white; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 500;"><?php echo e(t('vendor-onboarding.btn_send_reply')); ?></button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>


                </div>

                <?php if ($canAddNotes): ?>
                <!-- Create Case Modal -->
                <div id="caseNoteModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center;">
                    <div style="background: white; padding: 30px; border-radius: 8px; max-width: 550px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.3); max-height: 90vh; overflow-y: auto;">
                        <h3 style="margin: 0 0 20px 0; color: #333; font-size: 20px;"><?php echo e(t('vendor-onboarding.modal_create_case')); ?></h3>
                        <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=notes" id="caseNoteForm">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="add_note" value="1">
                            <input type="hidden" name="note_assigned_to" id="caseNoteAssignedTo" value="">

                            <div style="margin-bottom: 16px;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.field_title')); ?> <span style="color: #dc3545;">*</span></label>
                                <input type="text" name="note_title" id="caseNoteTitle" required placeholder="<?php echo e(t('vendor-onboarding.placeholder_case_title')); ?>" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                            </div>

                            <div style="margin-bottom: 16px;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_description')); ?></label>
                                <textarea name="note_description" id="caseNoteDescription" rows="3" placeholder="<?php echo e(t('vendor-onboarding.placeholder_add_details')); ?>" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; font-family: inherit; resize: vertical; box-sizing: border-box;"></textarea>
                            </div>

                            <div style="margin-bottom: 16px;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_due_date')); ?></label>
                                <input type="date" name="note_due_date" id="caseNoteDueDate" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                            </div>

                            <div style="margin-bottom: 16px;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-onboarding.label_assign_to')); ?></label>
                                <div class="autocomplete-wrapper" style="position: relative;">
                                    <input type="text" id="caseNoteAssigneeInput" placeholder="<?php echo e(t('vendor-onboarding.placeholder_search_name_username')); ?>" autocomplete="off" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                                    <div id="caseNoteAssigneeSuggestions" class="autocomplete-suggestions" style="display: none;"></div>
                                </div>
                                <div style="font-size: 11px; color: #999; margin-top: 4px;"><?php echo e(t('vendor-onboarding.assign_search_hint')); ?></div>
                            </div>

                            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                                <button type="button" id="caseNoteCancelBtn" style="padding: 10px 20px; border: 1px solid #d1d5db; background: white; color: #666; border-radius: 6px; cursor: pointer; font-size: 13px;"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></button>
                                <button type="submit" style="padding: 10px 20px; border: none; background: var(--theme-button-color, #35a0a3); color: white; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 500;"><?php echo e(t('vendor-onboarding.modal_create_case')); ?></button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Case Reassignment Modal -->
                <div id="caseReassignModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center;">
                    <div style="background: white; padding: 30px; border-radius: 8px; max-width: 500px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.3);">
                        <h3 style="margin: 0 0 20px 0; color: #333; font-size: 20px;"><?php echo e(t('vendor-onboarding.modal_reassign_case')); ?></h3>
                        <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=notes" id="caseReassignForm">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="reassign_case" value="1">
                            <input type="hidden" name="reassign_case_id" id="caseReassignCaseId" value="">
                            <input type="hidden" name="reassign_case_user_id" id="caseReassignUserId" value="">

                            <div style="margin-bottom: 20px;">
                                <label style="display: block; margin-bottom: 8px; font-weight: 500; color: #333;"><?php echo e(t('vendor-onboarding.label_search_user')); ?></label>
                                <div class="autocomplete-wrapper" style="position: relative;">
                                    <input type="text" id="caseReassignSearch" placeholder="<?php echo e(t('vendor-onboarding.placeholder_type_name_username')); ?>" autocomplete="off" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; box-sizing: border-box;">
                                    <div id="caseReassignSuggestions" class="autocomplete-suggestions" style="display: none;"></div>
                                </div>
                            </div>
                            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                                <button type="button" id="caseReassignCancelBtn" style="padding: 10px 20px; border: 1px solid #ddd; background: white; color: #666; border-radius: 4px; cursor: pointer; font-size: 14px;"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></button>
                                <button type="submit" id="caseReassignSubmitBtn" style="padding: 10px 20px; border: none; background: #6b7280; color: white; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: 500; opacity: 0.5;" disabled><?php echo e(t('vendor-onboarding.btn_reassign')); ?></button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Tab: Action Plan (Vendor Remediation Schedule) -->
