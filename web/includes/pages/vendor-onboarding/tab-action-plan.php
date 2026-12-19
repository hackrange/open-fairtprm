<?php // vendor-onboarding: Action Plan tab and its modals. ?>
                <?php if ($canManageScheduledActions): ?>
                <?php
                    $saActionLabels = [
                        'contact_vendor'      => t('vendor-onboarding.sa_action_contact_vendor'),
                        'contact_stakeholder' => t('vendor-onboarding.sa_action_contact_stakeholder'),
                        'send_assessment'     => t('vendor-onboarding.sa_action_send_assessment'),
                        'force_annual_review' => t('vendor-onboarding.sa_action_force_annual_review'),
                    ];
                    $saStatusLabels = [
                        'pending'     => t('vendor-onboarding.sa_status_pending'),
                        'in_progress' => t('vendor-onboarding.sa_status_in_progress'),
                        'problem'     => t('vendor-onboarding.sa_status_problem'),
                        'completed'   => t('vendor-onboarding.sa_status_completed'),
                        'cancelled'   => t('vendor-onboarding.sa_status_cancelled'),
                    ];
                    $saStatusColors = [
                        'pending'     => '#2563eb',
                        'in_progress' => '#d97706',
                        'problem'     => '#dc2626',
                        'completed'   => '#16a34a',
                        'cancelled'   => '#6b7280',
                    ];
                    // id => display name / email lookup for assignee chips + prefill
                    $saAssigneeNames = [];
                    $saAssigneeEmails = [];
                    foreach ($scheduledActionAssignees as $u) {
                        $saAssigneeNames[(int)$u['id']] = $u['full_name'] ?: $u['username'];
                        if (!empty($u['email'])) { $saAssigneeEmails[(int)$u['id']] = $u['email']; }
                    }
                ?>
                <div id="vendorTabContent_action_plan" style="<?php echo $activeTab !== 'action_plan' ? 'display: none;' : ''; ?>">
                    <div style="background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 25px;">
                        <?php if ($selectedAction):
                            $selStatus = $selectedAction['status'];
                            $selFired = !empty($selectedAction['executed_at']);
                            $selAssigneeIds = !empty($selectedAction['assignees']) ? array_map('intval', (json_decode($selectedAction['assignees'], true) ?: [])) : [];
                            $selActionLabel = $saActionLabels[$selectedAction['action']] ?? $selectedAction['action'];
                            $selColor = $saStatusColors[$selectedAction['status']] ?? '#6b7280';
                        ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                            <h3 style="margin: 0; font-size: 18px; font-weight: 600; color: #333;"><?php echo e($selActionLabel); ?></h3>
                            <a href="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=action_plan" style="font-size: 13px; color: var(--theme-header-color); text-decoration: none;"><?php echo t('vendor-onboarding.back_to_action_plan'); ?></a>
                        </div>

                        <div style="display: flex; flex-wrap: wrap; gap: 18px; margin-bottom: 20px; font-size: 13px; color: #374151;">
                            <div><span style="color:#6b7280;"><?php echo e(t('vendor-onboarding.label_due_date_colon')); ?></span> <strong><?php echo e(date('M j, Y', strtotime($selectedAction['scheduled_date']))); ?></strong></div>
                            <div><span style="color:#6b7280;"><?php echo e(t('vendor-onboarding.label_status_colon')); ?></span> <span style="display: inline-block; padding: 2px 9px; border-radius: 10px; font-size: 11px; font-weight: 600; color: white; background: <?php echo $selColor; ?>;"><?php echo e($saStatusLabels[$selStatus] ?? ucfirst($selStatus)); ?></span></div>
                            <?php if ($selectedAction['action'] === 'send_assessment' && !empty($selectedAction['assessment_name'])): ?>
                            <div><span style="color:#6b7280;"><?php echo e(t('vendor-onboarding.label_assessment_colon')); ?></span> <strong><?php echo e($selectedAction['assessment_name']); ?></strong></div>
                            <?php endif; ?>
                            <?php if ($selFired): ?>
                            <div style="color:#16a34a;"><?php echo e(t('vendor-onboarding.fired_prefix')); ?> <?php echo e(formatLocalTime($selectedAction['executed_at'])); ?></div>
                            <?php endif; ?>
                        </div>
                        <?php if ($selStatus === 'problem' && !empty($selectedAction['error'])): ?>
                        <div style="background:#fef2f2; border:1px solid #fecaca; color:#dc2626; padding:10px 12px; border-radius:6px; font-size:13px; margin-bottom:18px;"><?php echo e(t('vendor-onboarding.error_prefix')); ?> <?php echo e($selectedAction['error']); ?></div>
                        <?php endif; ?>

                        <!-- Edit / status form -->
                        <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=action_plan&action_id=<?php echo (int)$selectedAction['id']; ?>" style="border:1px solid #e5e7eb; border-radius:8px; padding:18px; margin-bottom:22px;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="edit_scheduled_action" value="1">
                            <input type="hidden" name="scheduled_action_id" value="<?php echo (int)$selectedAction['id']; ?>">
                            <div style="font-weight:600; font-size:14px; color:#333; margin-bottom:14px;"><?php echo $selFired ? t('vendor-onboarding.btn_update_status') : t('vendor-onboarding.btn_edit_action'); ?></div>

                            <?php if (!$selFired): ?>
                            <div style="margin-bottom: 14px;">
                                <label style="display:block; font-size:13px; font-weight:500; color:#333; margin-bottom:6px;"><?php echo e(t('vendor-onboarding.label_action')); ?> <span style="color:#dc2626;">*</span></label>
                                <select name="sa_action" id="saEditActionSelect" required style="width:100%; padding:10px 12px; border:1px solid #ddd; border-radius:6px; font-size:14px; background:white;">
                                    <?php foreach ($saActionLabels as $akey => $alabel): ?>
                                    <option value="<?php echo e($akey); ?>" <?php echo $selectedAction['action'] === $akey ? 'selected' : ''; ?>><?php echo e($alabel); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div style="margin-bottom: 14px; <?php echo $selectedAction['action'] === 'send_assessment' ? '' : 'display:none;'; ?>" id="saEditAssessmentGroup">
                                <label style="display:block; font-size:13px; font-weight:500; color:#333; margin-bottom:6px;"><?php echo e(t('vendor-onboarding.label_vendor_assessment')); ?> <span style="color:#dc2626;">*</span></label>
                                <select name="sa_assessment_template_id" id="saEditAssessmentSelect" style="width:100%; padding:10px 12px; border:1px solid #ddd; border-radius:6px; font-size:14px; background:white;">
                                    <option value=""><?php echo e(t('vendor-onboarding.opt_select_assessment')); ?></option>
                                    <?php foreach ($scheduledActionAssessments as $tpl): ?>
                                    <option value="<?php echo (int)$tpl['id']; ?>" <?php echo (int)$selectedAction['assessment_template_id'] === (int)$tpl['id'] ? 'selected' : ''; ?>><?php echo e($tpl['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div style="margin-bottom: 14px;">
                                <label style="display:block; font-size:13px; font-weight:500; color:#333; margin-bottom:6px;"><?php echo e(t('vendor-onboarding.label_due_date')); ?> <span style="color:#dc2626;">*</span></label>
                                <input type="date" name="sa_date" required value="<?php echo e($selectedAction['scheduled_date']); ?>" style="width:100%; padding:10px 12px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                            </div>
                            <div style="margin-bottom: 14px;">
                                <label style="display:block; font-size:13px; font-weight:500; color:#333; margin-bottom:6px;"><?php echo e(t('vendor-onboarding.label_assign_cyber')); ?></label>
                                <?php if (empty($scheduledActionAssignees)): ?>
                                    <div style="font-size:12px; color:#9ca3af;"><?php echo e(t('vendor-onboarding.no_cyber_users')); ?></div>
                                <?php else: ?>
                                    <div style="max-height:140px; overflow-y:auto; border:1px solid #ddd; border-radius:6px; padding:8px 10px;">
                                        <?php foreach ($scheduledActionAssignees as $u): ?>
                                        <label style="display:flex; align-items:center; gap:8px; font-size:13px; color:#333; padding:3px 0; cursor:pointer;">
                                            <input type="checkbox" name="sa_assignees[]" value="<?php echo (int)$u['id']; ?>" <?php echo in_array((int)$u['id'], $selAssigneeIds, true) ? 'checked' : ''; ?>>
                                            <?php echo e($u['full_name'] ?: $u['username']); ?>
                                        </label>
                                        <?php endforeach; ?>
                                    </div>
                                    <label style="display:flex; align-items:center; gap:8px; font-size:13px; color:#333; margin-top:8px; cursor:pointer;">
                                        <input type="checkbox" name="sa_notify" value="1" <?php echo !empty($selectedAction['notify_assignees']) ? 'checked' : ''; ?>> <?php echo e(t('vendor-onboarding.email_on_fire_label')); ?>
                                    </label>
                                <?php endif; ?>
                            </div>
                            <?php
                                $selNotifyEmails = trim((string)($selectedAction['notify_emails'] ?? ''));
                                if ($selNotifyEmails === '' && !empty($selAssigneeIds)) {
                                    $tmpEmails = [];
                                    foreach ($selAssigneeIds as $aid) { if (!empty($saAssigneeEmails[$aid])) { $tmpEmails[] = $saAssigneeEmails[$aid]; } }
                                    $selNotifyEmails = implode(', ', $tmpEmails);
                                }
                            ?>
                            <div style="margin-bottom: 14px;">
                                <label style="display:block; font-size:13px; font-weight:500; color:#333; margin-bottom:6px;"><?php echo e(t('vendor-onboarding.label_notify_emails')); ?></label>
                                <input type="text" name="sa_notify_emails" value="<?php echo e($selNotifyEmails); ?>" placeholder="<?php echo e(t('vendor-onboarding.placeholder_notify_emails')); ?>" style="width:100%; padding:10px 12px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                                <div style="font-size:11px; color:#9ca3af; margin-top:4px;"><?php echo e(t('vendor-onboarding.notify_emails_hint')); ?></div>
                            </div>
                            <div style="margin-bottom: 14px;">
                                <label style="display:block; font-size:13px; font-weight:500; color:#333; margin-bottom:6px;"><?php echo e(t('vendor-onboarding.label_description')); ?> <span style="color:#dc2626;">*</span></label>
                                <textarea name="sa_description" required rows="3" style="width:100%; padding:10px 12px; border:1px solid #ddd; border-radius:6px; font-size:14px; resize:vertical;"><?php echo e($selectedAction['description'] ?? ''); ?></textarea>
                            </div>
                            <?php else: ?>
                            <p style="font-size:12px; color:#6b7280; margin:0 0 14px 0;"><?php echo e(t('vendor-onboarding.action_fired_note')); ?></p>
                            <?php endif; ?>

                            <div style="margin-bottom: 16px;">
                                <label style="display:block; font-size:13px; font-weight:500; color:#333; margin-bottom:6px;"><?php echo e(t('vendor-onboarding.label_status')); ?></label>
                                <select name="sa_status" style="width:100%; max-width:260px; padding:10px 12px; border:1px solid #ddd; border-radius:6px; font-size:14px; background:white;">
                                    <?php foreach ($saStatusLabels as $skey => $slabel): ?>
                                    <option value="<?php echo e($skey); ?>" <?php echo $selStatus === $skey ? 'selected' : ''; ?>><?php echo e($slabel); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" style="padding:9px 18px; background:var(--theme-button-color); color:white; border:none; border-radius:6px; font-size:14px; font-weight:500; cursor:pointer;"><?php echo e(t('vendor-onboarding.btn_save_changes')); ?></button>
                        </form>

                        <!-- Status notes thread -->
                        <div style="font-weight:600; font-size:14px; color:#333; margin-bottom:10px;"><?php echo e(t('vendor-onboarding.status_notes_heading')); ?></div>
                        <?php if (empty($selectedActionNotes)): ?>
                            <div style="color:#9ca3af; font-size:13px; margin-bottom:14px;"><?php echo e(t('vendor-onboarding.no_status_notes')); ?></div>
                        <?php else: ?>
                            <div style="margin-bottom:14px;">
                                <?php foreach ($selectedActionNotes as $n):
                                    $canManageNote = $isAdmin || (int)$n['created_by'] === (int)$user['id'];
                                ?>
                                <div style="border-left:3px solid #e5e7eb; padding:6px 12px; margin-bottom:10px;">
                                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
                                        <div style="font-size:12px; color:#6b7280; margin-bottom:3px;"><?php echo e($n['created_by_name'] ?? 'User'); ?> &middot; <?php echo e(formatLocalTime($n['created_at'])); ?></div>
                                        <?php if ($canManageNote): ?>
                                        <div style="display:flex; gap:10px; white-space:nowrap;">
                                            <button type="button" data-toggle="editSaNote_<?php echo (int)$n['id']; ?>" style="font-size:11px; color:#6b7280; background:none; border:none; cursor:pointer; padding:0;"><?php echo e(t('vendor-onboarding.btn_edit')); ?></button>
                                            <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=action_plan&action_id=<?php echo (int)$selectedAction['id']; ?>" style="display:inline; margin:0;" data-confirm="<?php echo e(t('vendor-onboarding.confirm_delete_status_note')); ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                                <input type="hidden" name="delete_scheduled_action_note" value="1">
                                                <input type="hidden" name="scheduled_action_id" value="<?php echo (int)$selectedAction['id']; ?>">
                                                <input type="hidden" name="note_id" value="<?php echo (int)$n['id']; ?>">
                                                <button type="submit" style="font-size:11px; color:#dc2626; background:none; border:none; cursor:pointer; padding:0;"><?php echo e(t('vendor-onboarding.btn_delete')); ?></button>
                                            </form>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size:13px; color:#374151; word-break:break-word;"><?php echo nl2br(e($n['description'] ?? '')); ?></div>
                                    <?php if ($canManageNote): ?>
                                    <div id="editSaNote_<?php echo (int)$n['id']; ?>" style="display:none; margin-top:8px;">
                                        <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=action_plan&action_id=<?php echo (int)$selectedAction['id']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="edit_scheduled_action_note" value="1">
                                            <input type="hidden" name="scheduled_action_id" value="<?php echo (int)$selectedAction['id']; ?>">
                                            <input type="hidden" name="note_id" value="<?php echo (int)$n['id']; ?>">
                                            <textarea name="sa_note" required rows="2" style="width:100%; padding:8px 10px; border:1px solid #d1d5db; border-radius:6px; font-size:13px; resize:vertical; box-sizing:border-box; margin-bottom:6px;"><?php echo e($n['description'] ?? ''); ?></textarea>
                                            <div style="display:flex; gap:8px; justify-content:flex-end;">
                                                <button type="button" data-close="editSaNote_<?php echo (int)$n['id']; ?>" style="padding:5px 12px; border:1px solid #d1d5db; background:#fff; color:#666; border-radius:6px; cursor:pointer; font-size:12px;"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></button>
                                                <button type="submit" style="padding:5px 12px; border:none; background:var(--theme-button-color); color:white; border-radius:6px; cursor:pointer; font-size:12px; font-weight:500;"><?php echo e(t('vendor-onboarding.btn_save')); ?></button>
                                            </div>
                                        </form>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=action_plan&action_id=<?php echo (int)$selectedAction['id']; ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="add_scheduled_action_note" value="1">
                            <input type="hidden" name="scheduled_action_id" value="<?php echo (int)$selectedAction['id']; ?>">
                            <textarea name="sa_note" required rows="2" placeholder="<?php echo e(t('vendor-onboarding.placeholder_add_status_note')); ?>" style="width:100%; padding:10px 12px; border:1px solid #ddd; border-radius:6px; font-size:14px; resize:vertical; margin-bottom:8px;"></textarea>
                            <button type="submit" style="padding:8px 16px; background:#374151; color:white; border:none; border-radius:6px; font-size:13px; cursor:pointer;"><?php echo e(t('vendor-onboarding.btn_add_note')); ?></button>
                        </form>

                        <script nonce="<?php echo cspNonce(); ?>">
                        (function() {
                            var sel = document.getElementById('saEditActionSelect');
                            var grp = document.getElementById('saEditAssessmentGroup');
                            var asel = document.getElementById('saEditAssessmentSelect');
                            if (!sel || !grp) return;
                            sel.addEventListener('change', function() {
                                var isSend = sel.value === 'send_assessment';
                                grp.style.display = isSend ? 'block' : 'none';
                                if (asel) asel.required = isSend;
                            });
                        })();
                        </script>
                        <?php else: ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                            <h3 style="margin: 0; font-size: 18px; font-weight: 600; color: #333;"><?php echo e(t('vendor-onboarding.tab_action_plan')); ?></h3>
                            <button type="button" id="createScheduledActionBtn" class="btn btn-primary" style="padding: 8px 18px; font-size: 13px;"><?php echo e(t('vendor-onboarding.btn_create_action')); ?></button>
                        </div>
                        <p style="margin: 0 0 20px 0; font-size: 13px; color: #6b7280;"><?php echo t('vendor-onboarding.action_plan_intro_html'); ?></p>

                        <?php if (empty($scheduledActions)): ?>
                            <div style="text-align: center; padding: 40px 20px; color: #9ca3af; font-size: 14px;"><?php echo t('vendor-onboarding.no_scheduled_actions_html'); ?></div>
                        <?php else: ?>
                            <div style="overflow-x: auto;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                                <thead>
                                    <tr style="text-align: left; color: #6b7280; border-bottom: 1px solid #e5e7eb;">
                                        <th style="padding: 8px 10px;"><?php echo e(t('vendor-onboarding.label_due_date')); ?></th>
                                        <th style="padding: 8px 10px;"><?php echo e(t('vendor-onboarding.label_action')); ?></th>
                                        <th style="padding: 8px 10px;"><?php echo e(t('vendor-onboarding.label_description')); ?></th>
                                        <th style="padding: 8px 10px;"><?php echo e(t('vendor-onboarding.th_assignees')); ?></th>
                                        <th style="padding: 8px 10px;"><?php echo e(t('vendor-onboarding.label_status')); ?></th>
                                        <th style="padding: 8px 10px; text-align: right;"><?php echo e(t('vendor-onboarding.th_manage')); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($scheduledActions as $sa):
                                    $saLabel = $saActionLabels[$sa['action']] ?? $sa['action'];
                                    $saColor = $saStatusColors[$sa['status']] ?? '#6b7280';
                                ?>
                                    <?php
                                        $saDetailUrl = 'vendor-onboarding.php?id=' . $requestId . '&tab=action_plan&action_id=' . (int)$sa['id'];
                                        $saRowNotes = $scheduledActionNotesByAction[(int)$sa['id']] ?? [];
                                        $saToggle = 'saRowNotes_' . (int)$sa['id'];
                                        $saAssigneeIds = !empty($sa['assignees']) ? (json_decode($sa['assignees'], true) ?: []) : [];
                                        $saNames = [];
                                        foreach ($saAssigneeIds as $aid) { if (isset($saAssigneeNames[(int)$aid])) { $saNames[] = $saAssigneeNames[(int)$aid]; } }
                                    ?>
                                    <tr style="border-bottom: 1px solid #f3f4f6; vertical-align: top;">
                                        <td data-toggle="<?php echo $saToggle; ?>" style="padding: 10px; cursor: pointer;"><?php echo e(date('M j, Y', strtotime($sa['scheduled_date']))); ?></td>
                                        <td data-toggle="<?php echo $saToggle; ?>" style="padding: 10px; cursor: pointer;">
                                            <span style="color: var(--theme-header-color); font-weight: 500;"><?php echo e($saLabel); ?></span>
                                            <?php if (!empty($saRowNotes)): ?><span style="font-size:11px; color:#6b7280;"> (<?php echo count($saRowNotes); ?> note<?php echo count($saRowNotes) === 1 ? '' : 's'; ?>)</span><?php endif; ?>
                                            <?php if ($sa['action'] === 'send_assessment' && !empty($sa['assessment_name'])): ?>
                                                <div style="color: #6b7280; font-size: 12px;"><?php echo e($sa['assessment_name']); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td data-toggle="<?php echo $saToggle; ?>" style="padding: 10px; max-width: 320px; word-break: break-word; color: #374151; cursor: pointer;"><?php echo nl2br(e($sa['description'] ?? '')); ?>
                                            <?php if ($sa['status'] === 'problem' && !empty($sa['error'])): ?>
                                                <div style="color: #dc2626; font-size: 12px; margin-top: 4px;"><?php echo e(t('vendor-onboarding.error_prefix')); ?> <?php echo e($sa['error']); ?></div>
                                            <?php elseif (!empty($sa['executed_at'])): ?>
                                                <div style="color: #16a34a; font-size: 12px; margin-top: 4px;"><?php echo e(t('vendor-onboarding.fired_prefix')); ?> <?php echo e(formatLocalTime($sa['executed_at'])); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td data-toggle="<?php echo $saToggle; ?>" style="padding: 10px; color: #374151; cursor: pointer;">
                                            <?php if (!empty($saNames)): ?>
                                                <?php echo e(implode(', ', $saNames)); ?>
                                                <?php if (!empty($sa['notify_assignees'])): ?>
                                                    <div style="color: #2563eb; font-size: 11px; margin-top: 2px;"><?php echo t('vendor-onboarding.email_on_fire_badge'); ?></div>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span style="color: #9ca3af; font-size: 12px;"><?php echo e(t('vendor-onboarding.label_stakeholder')); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-toggle="<?php echo $saToggle; ?>" style="padding: 10px; cursor: pointer;"><span style="display: inline-block; padding: 2px 9px; border-radius: 10px; font-size: 11px; font-weight: 600; color: white; background: <?php echo $saColor; ?>;"><?php echo e($saStatusLabels[$sa['status']] ?? ucfirst($sa['status'])); ?></span></td>
                                        <td style="padding: 10px; text-align: right; white-space: nowrap;">
                                            <a href="<?php echo e($saDetailUrl); ?>" style="padding: 4px 10px; font-size: 12px; border: 1px solid #d1d5db; background: white; color: #374151; border-radius: 4px; cursor: pointer; text-decoration: none;"><?php echo e(t('vendor-onboarding.btn_edit')); ?></a>
                                            <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=action_plan" style="display: inline;" data-confirm="<?php echo e(t('vendor-onboarding.confirm_delete_scheduled_action')); ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                                <input type="hidden" name="delete_scheduled_action" value="1">
                                                <input type="hidden" name="scheduled_action_id" value="<?php echo (int)$sa['id']; ?>">
                                                <button type="submit" style="padding: 4px 10px; font-size: 12px; border: 1px solid #fecaca; background: white; color: #dc2626; border-radius: 4px; cursor: pointer;"><?php echo e(t('vendor-onboarding.btn_delete')); ?></button>
                                            </form>
                                        </td>
                                    </tr>
                                    <tr id="<?php echo $saToggle; ?>" style="display: none; background: #f9fafb;">
                                        <td colspan="6" style="padding: 12px 16px;">
                                            <div style="font-size: 12px; font-weight: 600; color: #666; margin-bottom: 8px;"><?php echo e(t('vendor-onboarding.status_notes_heading')); ?></div>
                                            <?php if (empty($saRowNotes)): ?>
                                                <div style="font-size: 13px; color: #9ca3af; margin-bottom: 8px;"><?php echo e(t('vendor-onboarding.no_status_notes')); ?></div>
                                            <?php else: ?>
                                                <?php foreach ($saRowNotes as $rn): ?>
                                                <div style="border-left: 3px solid #e5e7eb; padding: 4px 10px; margin-bottom: 8px;">
                                                    <div style="font-size: 11px; color: #6b7280;"><?php echo e($rn['created_by_name'] ?? 'User'); ?> &middot; <?php echo e(formatLocalTime($rn['created_at'])); ?></div>
                                                    <div style="font-size: 13px; color: #374151; word-break: break-word;"><?php echo nl2br(e($rn['description'] ?? '')); ?></div>
                                                </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                            <a href="<?php echo e($saDetailUrl); ?>" style="font-size: 12px; color: var(--theme-header-color); text-decoration: none;"><?php echo t('vendor-onboarding.edit_manage_notes_link'); ?></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            </div>
                        <?php endif; ?>
                        <?php endif; /* end selectedAction detail vs list */ ?>
                    </div>

                    <!-- Create Scheduled Action Modal -->
                    <div id="scheduledActionModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center;">
                        <div style="background: white; padding: 30px; border-radius: 8px; max-width: 560px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.3); max-height: 90vh; overflow-y: auto;">
                            <h3 style="margin: 0 0 20px 0; color: #333; font-size: 20px;"><?php echo e(t('vendor-onboarding.modal_create_scheduled_action')); ?></h3>
                            <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=action_plan" id="scheduledActionForm">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="create_scheduled_action" value="1">

                                <div style="margin-bottom: 16px;">
                                    <label style="display: block; font-size: 13px; font-weight: 500; color: #333; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_action')); ?> <span style="color: #dc2626;">*</span></label>
                                    <select name="sa_action" id="saActionSelect" required style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; background: white;">
                                        <option value=""><?php echo e(t('vendor-onboarding.opt_select_action')); ?></option>
                                        <option value="contact_vendor"><?php echo e(t('vendor-onboarding.sa_action_contact_vendor')); ?></option>
                                        <option value="contact_stakeholder"><?php echo e(t('vendor-onboarding.sa_action_contact_stakeholder')); ?></option>
                                        <option value="send_assessment"><?php echo e(t('vendor-onboarding.sa_action_send_assessment')); ?></option>
                                        <option value="force_annual_review"><?php echo e(t('vendor-onboarding.sa_action_force_annual_review')); ?></option>
                                    </select>
                                </div>

                                <div style="margin-bottom: 16px; display: none;" id="saAssessmentGroup">
                                    <label style="display: block; font-size: 13px; font-weight: 500; color: #333; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_vendor_assessment')); ?> <span style="color: #dc2626;">*</span></label>
                                    <select name="sa_assessment_template_id" id="saAssessmentSelect" style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; background: white;">
                                        <option value=""><?php echo e(t('vendor-onboarding.opt_select_assessment')); ?></option>
                                        <?php foreach ($scheduledActionAssessments as $tpl): ?>
                                        <option value="<?php echo (int)$tpl['id']; ?>"><?php echo e($tpl['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div style="margin-bottom: 16px;">
                                    <label style="display: block; font-size: 13px; font-weight: 500; color: #333; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_due_date')); ?> <span style="color: #dc2626;">*</span></label>
                                    <input type="date" name="sa_date" required style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px;">
                                </div>

                                <div style="margin-bottom: 16px;">
                                    <label style="display: block; font-size: 13px; font-weight: 500; color: #333; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_assign_cyber')); ?></label>
                                    <?php if (empty($scheduledActionAssignees)): ?>
                                        <div style="font-size: 12px; color: #9ca3af;"><?php echo e(t('vendor-onboarding.no_cyber_users_fallback')); ?></div>
                                    <?php else: ?>
                                        <div style="max-height: 140px; overflow-y: auto; border: 1px solid #ddd; border-radius: 6px; padding: 8px 10px;">
                                            <?php foreach ($scheduledActionAssignees as $u): ?>
                                            <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #333; padding: 3px 0; cursor: pointer;">
                                                <input type="checkbox" name="sa_assignees[]" value="<?php echo (int)$u['id']; ?>">
                                                <?php echo e($u['full_name'] ?: $u['username']); ?>
                                            </label>
                                            <?php endforeach; ?>
                                        </div>
                                        <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #333; margin-top: 8px; cursor: pointer;">
                                            <input type="checkbox" name="sa_notify" value="1"> <?php echo e(t('vendor-onboarding.email_on_fire_label')); ?>
                                        </label>
                                    <?php endif; ?>
                                </div>

                                <div style="margin-bottom: 16px;">
                                    <label style="display: block; font-size: 13px; font-weight: 500; color: #333; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_notify_emails')); ?></label>
                                    <input type="text" name="sa_notify_emails" placeholder="<?php echo e(t('vendor-onboarding.placeholder_notify_emails')); ?>" style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px;">
                                    <div style="font-size: 11px; color: #9ca3af; margin-top: 4px;"><?php echo e(t('vendor-onboarding.notify_emails_hint')); ?></div>
                                </div>

                                <div style="margin-bottom: 20px;">
                                    <label style="display: block; font-size: 13px; font-weight: 500; color: #333; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.label_description')); ?> <span style="color: #dc2626;">*</span></label>
                                    <textarea name="sa_description" required rows="4" style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; resize: vertical;" placeholder="<?php echo e(t('vendor-onboarding.placeholder_describe_action')); ?>"></textarea>
                                </div>

                                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                                    <button type="button" id="scheduledActionCancelBtn" style="padding: 10px 20px; background: #6b7280; color: white; border: none; border-radius: 6px; font-size: 14px; cursor: pointer;"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></button>
                                    <button type="submit" style="padding: 10px 20px; background: var(--theme-button-color); color: white; border: none; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer;"><?php echo e(t('vendor-onboarding.btn_create_action_submit')); ?></button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <script nonce="<?php echo cspNonce(); ?>">
                (function() {
                    var modal = document.getElementById('scheduledActionModal');
                    var openBtn = document.getElementById('createScheduledActionBtn');
                    var cancelBtn = document.getElementById('scheduledActionCancelBtn');
                    var actionSelect = document.getElementById('saActionSelect');
                    var assessmentGroup = document.getElementById('saAssessmentGroup');
                    var assessmentSelect = document.getElementById('saAssessmentSelect');
                    if (!modal || !openBtn) return;

                    function toggleAssessment() {
                        var isSend = actionSelect.value === 'send_assessment';
                        assessmentGroup.style.display = isSend ? 'block' : 'none';
                        assessmentSelect.required = isSend;
                        if (!isSend) assessmentSelect.value = '';
                    }
                    function openModal() { modal.style.display = 'flex'; }
                    function closeModal() { modal.style.display = 'none'; }

                    openBtn.addEventListener('click', openModal);
                    cancelBtn.addEventListener('click', closeModal);
                    actionSelect.addEventListener('change', toggleAssessment);
                    modal.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });
                    document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeModal(); });
                    toggleAssessment();
                })();
                </script>
                <?php endif; ?>

                <!-- Tab: Assessments -->
