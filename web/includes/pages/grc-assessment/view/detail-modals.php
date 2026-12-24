<?php /*
   grc-assessment.php: Assessment detail: assigned tasks and the edit, task, risk and framework modals. Included in
   place; runs in the page's scope.
*/ ?>
    <!-- Assigned Tasks Section -->
    <?php
    $displayTasks = $assessmentTasks;
    if ($myTasksFilter) {
        $displayTasks = array_values(array_filter($assessmentTasks, function($tk) use ($user) {
            return (int)($tk['assigned_to'] ?? 0) === (int)$user['id'];
        }));
    }
    ?>
    <?php if (!empty($displayTasks)): ?>
    <div style="margin-top:24px;">
        <h3 style="font-size:16px;font-weight:600;color:#111827;margin:0 0 12px;display:flex;align-items:center;gap:8px;">
            <?php echo $myTasksFilter ? e(t('grc-assessment.my_tasks')) : e(t('grc-assessment.assigned_tasks')); ?>
            <span style="background:#3b82f6;color:#fff;font-size:11px;font-weight:600;padding:2px 8px;border-radius:10px;"><?php echo count($displayTasks); ?></span>
        </h3>
        <div style="display:grid;gap:8px;">
            <?php
            $todayDate = date('Y-m-d');
            foreach ($displayTasks as $tk):
                $tkLate = !empty($tk['due_date']) && $tk['due_date'] < $todayDate && in_array($tk['status'], ['open', 'in_progress']);
                $priColors = ['critical' => '#dc3545', 'high' => '#f59e0b', 'medium' => '#3b82f6', 'low' => '#6b7280'];
                $pc = $priColors[$tk['priority']] ?? '#6b7280';
                $isDone = in_array($tk['status'], ['completed', 'cancelled']);
            ?>
            <?php
                $isMyTask = (int)($tk['assigned_to'] ?? 0) === (int)$user['id'];
                [$stBg, $stFg] = ['in_progress' => ['#dbeafe', '#1e40af'], 'completed' => ['#d1fae5', '#065f46']][$tk['status']] ?? ['#f3f4f6', '#374151'];
            ?>
            <div id="task-row-<?php echo (int)$tk['id']; ?>" style="background:#fff;border:1px solid <?php echo $tkLate ? '#fecaca' : '#e5e7eb'; ?>;border-radius:8px;padding:14px 18px;<?php if ($tkLate) echo 'border-left:3px solid #dc3545;'; ?><?php if ($isDone) echo 'opacity:0.6;'; ?>">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;flex-wrap:wrap;">
                    <span style="font-weight:600;font-size:13px;color:#374151;"><?php echo e($tk['task_ref']); ?></span>
                    <span style="font-size:10px;font-weight:600;padding:1px 8px;border-radius:10px;background:<?php echo $pc; ?>20;color:<?php echo $pc; ?>;"><?php echo e(GRCService::priorityLabel($tk['priority'])); ?></span>
                    <span style="font-size:10px;font-weight:600;padding:1px 8px;border-radius:10px;background:<?php echo $stBg; ?>;color:<?php echo $stFg; ?>;"><?php echo e(GRCService::taskStatusLabel($tk['status'])); ?></span>
                    <span style="font-size:10px;font-weight:500;padding:1px 8px;border-radius:10px;background:#f3f4f6;color:#6b7280;"><?php echo e(GRCService::taskTypeLabel($tk['task_type'])); ?></span>
                    <?php if ($tkLate): ?>
                    <span class="assigned-late-badge"><?php echo e(t('grc-assessment.past_due')); ?></span>
                    <?php endif; ?>
                </div>

                <div style="font-size:14px;font-weight:500;color:#111827;margin-bottom:4px;"><?php echo e($tk['title']); ?></div>

                <?php if (!empty($tk['description'])): ?>
                <div style="font-size:13px;color:#4b5563;margin-bottom:6px;padding:8px 10px;background:#f9fafb;border-radius:6px;border-left:3px solid #d1d5db;"><?php echo nl2br(e($tk['description'])); ?></div>
                <?php endif; ?>

                <?php if (!empty($tk['notes'])): ?>
                <div style="font-size:12px;color:#6b7280;margin-bottom:6px;font-style:italic;"><?php echo e(t('grc-assessment.notes')); ?>: <?php echo nl2br(e($tk['notes'])); ?></div>
                <?php endif; ?>

                <div style="font-size:11px;color:#6b7280;margin-bottom:8px;">
                    <?php echo e(t('grc-assessment.assigned_to')); ?> <strong id="task-assignee-<?php echo (int)$tk['id']; ?>"><?php echo e($tk['assigned_to_name'] ?? t('grc-assessment.unassigned')); ?></strong>
                    &middot; <?php echo e(t('grc-assessment.from')); ?> <?php echo e($tk['assigned_by_name'] ?? '—'); ?>
                    <?php if (!empty($tk['due_date'])): ?>
                    &middot; <?php echo e(t('grc-assessment.due')); ?> <strong><?php echo date('M j, Y', strtotime($tk['due_date'])); ?></strong>
                    <?php endif; ?>
                    <?php if (!empty($tk['question_ref'])): ?>
                    &middot; <?php echo e(t('grc-assessment.question_label')); ?> <?php echo e($tk['question_ref']); ?>
                    <?php endif; ?>
                </div>

                <?php if (!$isDone): ?>
                <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;padding-top:6px;border-top:1px solid #f3f4f6;">
                    <?php if ($isMyTask || $canManage): ?>
                    <?php if ($tk['status'] === 'open'): ?>
                    <button data-action="update-task-status" data-task-id="<?php echo (int)$tk['id']; ?>" data-status="in_progress" class="btn btn-xs" style="font-size:11px;padding:3px 10px;background:#f59e0b;color:#fff;border:none;border-radius:4px;cursor:pointer;"><?php echo e(t('grc-assessment.start_working')); ?></button>
                    <?php endif; ?>
                    <button data-action="update-task-status" data-task-id="<?php echo (int)$tk['id']; ?>" data-status="completed" class="btn btn-xs" style="font-size:11px;padding:3px 10px;background:#28a745;color:#fff;border:none;border-radius:4px;cursor:pointer;"><?php echo e(t('grc-assessment.mark_complete')); ?></button>
                    <?php endif; ?>

                    <?php if ($canManage): ?>
                    <button data-action="update-task-status" data-task-id="<?php echo (int)$tk['id']; ?>" data-status="cancelled" class="btn btn-xs" style="font-size:11px;padding:3px 10px;background:#6b7280;color:#fff;border:none;border-radius:4px;cursor:pointer;"><?php echo e(t('grc-tasks.cancel_task')); ?></button>
                    <select aria-label="<?php echo e(t('grc-tasks.reassign_placeholder') . ' ' . $tk['task_ref']); ?>" data-action="reassign-task" data-task-id="<?php echo (int)$tk['id']; ?>" style="font-size:11px;padding:2px 6px;border:1px solid #d1d5db;border-radius:4px;background:#fff;">
                        <option value=""><?php echo e(t('grc-assessment.reassign')); ?></option>
                        <?php foreach ($users_list as $u): ?>
                        <option value="<?php echo (int)$u['id']; ?>" <?php echo (int)$u['id'] === (int)($tk['assigned_to'] ?? 0) ? 'disabled' : ''; ?>><?php echo e($u['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button data-action="delete-task" data-task-id="<?php echo (int)$tk['id']; ?>" data-task-ref="<?php echo e($tk['task_ref']); ?>" class="btn btn-xs btn-danger" style="font-size:10px;padding:3px 8px;" title="<?php echo e(t('grc-assessment.delete_task')); ?>"><?php echo e(t('grc-assessment.delete')); ?></button>
                    <?php endif; ?>
                </div>
                <?php elseif ($canManage): ?>
                <div style="padding-top:6px;border-top:1px solid #f3f4f6;">
                    <button data-action="update-task-status" data-task-id="<?php echo (int)$tk['id']; ?>" data-status="open" class="btn btn-xs" style="font-size:11px;padding:3px 10px;background:#3b82f6;color:#fff;border:none;border-radius:4px;cursor:pointer;"><?php echo e(t('grc-tasks.reopen')); ?></button>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Edit Assessment Modal -->
    <?php if ($canManage): ?>
    <div class="grc-modal-overlay" id="editAssessmentOverlay">
        <form method="POST" class="grc-modal">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="action" value="update_assessment">
            <input type="hidden" name="assessment_id" value="<?php echo $viewId; ?>">
            <div class="grc-modal-header">
                <h4><?php echo e(t('grc-assessment.edit_assessment')); ?></h4>
                <button type="button" class="grc-modal-close" data-action="close-edit-assessment">&times;</button>
            </div>
                <div class="grc-modal-body">
                    <div class="grc-form" style="border:none;padding:0;margin:0;">
                        <label for="as-title"><?php echo e(t('grc-assessment.title')); ?> <span style="color:#dc3545;">*</span></label>
                        <input id="as-title" type="text" name="title" value="<?php echo e($assessmentDetail['title']); ?>" required>
                        <label for="editDescription"><?php echo e(t('grc-assessment.description')); ?></label>
                        <div style="display:flex;gap:6px;align-items:flex-start;">
                            <textarea name="description" id="editDescription" rows="2" style="flex:1;"><?php echo e($assessmentDetail['description'] ?? ''); ?></textarea>
                            <button type="button" class="btn-rewrite" data-action="modal-assist" data-target="editDescription" data-field="description" title="<?php echo e(t('grc-assessment.assistant_rewrite')); ?>"><?php echo e(t('grc-assessment.rewrite')); ?></button>
                        </div>
                        <div class="form-row">
                            <div>
                                <label for="as-assessment-type"><?php echo e(t('grc-assessment.type')); ?></label>
                                <select id="as-assessment-type" name="assessment_type">
                                    <?php foreach (['initial','periodic','targeted','pre_audit','certification'] as $at): ?>
                                    <option value="<?php echo $at; ?>" <?php echo $assessmentDetail['assessment_type'] === $at ? 'selected' : ''; ?>><?php echo e(GRCService::assessmentTypeLabel($at)); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="as-status"><?php echo e(t('grc-assessment.status')); ?></label>
                                <select id="as-status" name="status">
                                    <?php foreach (['draft','in_progress','under_review','completed','archived'] as $s): ?>
                                    <option value="<?php echo $s; ?>" <?php echo $assessmentDetail['status'] === $s ? 'selected' : ''; ?>><?php echo e(GRCService::assessmentStatusLabel($s)); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <label for="editScopeSelect"><?php echo e(t('grc-assessment.scope')); ?></label>
                        <select name="scope_id" id="editScopeSelect">
                            <option value=""><?php echo e(t('grc-assessment.select_scope')); ?></option>
                            <?php foreach ($scopes as $sc): ?>
                            <option value="<?php echo (int)$sc['id']; ?>" <?php echo (int)($assessmentDetail['scope_id'] ?? 0) === (int)$sc['id'] ? 'selected' : ''; ?>><?php echo e($sc['name']); ?></option>
                            <?php endforeach; ?>
                            <option value="__new__"><?php echo e(t('grc-assessment.add_new_scope')); ?></option>
                        </select>
                        <div id="editNewScopeFields" style="display:none;margin-top:8px;padding:10px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;">
                            <label for="as-new-scope" style="font-size:12px;"><?php echo e(t('grc-assessment.new_scope_name')); ?></label>
                            <input id="as-new-scope" type="text" name="new_scope_name" placeholder="<?php echo e(t('grc-assessment.scope_name_placeholder')); ?>">
                        </div>
                        <label for="editScope" style="margin-top:8px;"><?php echo e(t('grc-assessment.scope_notes')); ?></label>
                        <div style="display:flex;gap:6px;align-items:flex-start;">
                            <textarea name="scope" id="editScope" rows="2" style="flex:1;"><?php echo e($assessmentDetail['scope'] ?? ''); ?></textarea>
                            <button type="button" class="btn-rewrite" data-action="modal-assist" data-target="editScope" data-field="scope" title="<?php echo e(t('grc-assessment.assistant_rewrite')); ?>"><?php echo e(t('grc-assessment.rewrite')); ?></button>
                        </div>
                        <label for="as-lead-auditor-id"><?php echo e(t('grc-assessment.lead_auditor')); ?></label>
                        <select id="as-lead-auditor-id" name="lead_auditor_id">
                            <option value=""><?php echo e(t('grc-assessment.select')); ?></option>
                            <?php if ($assessmentDetail['lead_auditor_id'] && !in_array($assessmentDetail['lead_auditor_id'], array_column($users_list, 'id'))): ?>
                            <option value="<?php echo (int)$assessmentDetail['lead_auditor_id']; ?>" selected><?php echo e($assessmentDetail['lead_auditor_name'] ?? '#' . $assessmentDetail['lead_auditor_id']); ?></option>
                            <?php endif; ?>
                            <?php foreach ($users_list as $u): ?>
                            <option value="<?php echo $u['id']; ?>" <?php echo (int)$assessmentDetail['lead_auditor_id'] === (int)$u['id'] ? 'selected' : ''; ?>><?php echo e($u['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-row">
                            <div><label for="as-planned-start"><?php echo e(t('grc-assessment.planned_start')); ?></label><input id="as-planned-start" type="date" name="planned_start" value="<?php echo e($assessmentDetail['planned_start'] ?? ''); ?>"></div>
                            <div><label for="as-planned-end"><?php echo e(t('grc-assessment.planned_end')); ?></label><input id="as-planned-end" type="date" name="planned_end" value="<?php echo e($assessmentDetail['planned_end'] ?? ''); ?>"></div>
                        </div>
                    </div>
                </div>
                <div class="grc-modal-footer">
                    <?php if ($isAdmin): ?>
                    <button type="submit" name="action" value="delete_assessment" class="btn btn-danger" style="margin-right:auto;" data-confirm="<?php echo e(t('grc-assessment.confirm_delete_assessment')); ?>"><?php echo e(t('grc-assessment.delete')); ?></button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-warning" data-action="close-edit-assessment"><?php echo e(t('grc-assessment.cancel')); ?></button>
                    <button type="submit" class="btn btn-primary"><?php echo e(t('grc-assessment.save_changes')); ?></button>
                </div>
        </form>
    </div>
    <?php endif; ?>

    <!-- Task Modal -->
    <div class="grc-modal-overlay" id="taskOverlay">
        <div class="grc-modal">
            <div class="grc-modal-header">
                <h4><?php echo e(t('grc-assessment.assign_task')); ?></h4>
                <button class="grc-modal-close" data-action="close-task">&times;</button>
            </div>
            <div class="grc-modal-body">
                <input type="hidden" id="taskQuestionId">
                <div class="grc-form" style="border:none;padding:0;margin:0;">
                    <label for="taskTitle"><?php echo e(t('grc-assessment.task_title')); ?> <span style="color:#dc3545;">*</span></label>
                    <input type="text" id="taskTitle" required>
                    <label for="taskDescription"><?php echo e(t('grc-assessment.description')); ?></label>
                    <textarea id="taskDescription" rows="2"></textarea>
                    <div class="form-row">
                        <div>
                            <label for="taskType"><?php echo e(t('grc-assessment.type')); ?></label>
                            <select id="taskType">
                                <option value="evidence_request"><?php echo e(t('grc-assessment.evidence_request')); ?></option>
                                <option value="remediation"><?php echo e(t('grc-assessment.remediation')); ?></option>
                                <option value="review"><?php echo e(t('grc-assessment.review')); ?></option>
                                <option value="documentation"><?php echo e(t('grc-assessment.documentation')); ?></option>
                                <option value="implementation"><?php echo e(t('grc-assessment.implementation')); ?></option>
                            </select>
                        </div>
                        <div>
                            <label for="taskPriority"><?php echo e(t('grc-assessment.priority')); ?></label>
                            <select id="taskPriority">
                                <option value="low"><?php echo e(t('grc-assessment.low')); ?></option>
                                <option value="medium" selected><?php echo e(t('grc-assessment.medium')); ?></option>
                                <option value="high"><?php echo e(t('grc-assessment.high')); ?></option>
                                <option value="critical"><?php echo e(t('grc-assessment.critical')); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div>
                            <label for="taskAssignedTo"><?php echo e(t('grc-assessment.assign_to')); ?></label>
                            <select id="taskAssignedTo">
                                <option value=""><?php echo e(t('grc-assessment.select')); ?></option>
                                <?php foreach ($users_list as $u): ?>
                                <option value="<?php echo $u['id']; ?>"><?php echo e($u['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="taskDueDate"><?php echo e(t('grc-assessment.due_date')); ?></label>
                            <input type="date" id="taskDueDate">
                        </div>
                    </div>
                </div>
            </div>
            <div class="grc-modal-footer">
                <button type="button" class="btn btn-outline" data-action="close-task"><?php echo e(t('grc-assessment.cancel')); ?></button>
                <button type="button" class="btn btn-primary" data-action="submit-task"><?php echo e(t('grc-assessment.create_task')); ?></button>
            </div>
        </div>
    </div>

    <!-- Risk Register Modal -->
    <div class="grc-modal-overlay" id="riskOverlay">
        <div class="grc-modal">
            <div class="grc-modal-header">
                <h4><?php echo e(t('grc-assessment.log_risk')); ?></h4>
                <button class="grc-modal-close" data-action="close-risk">&times;</button>
            </div>
            <div class="grc-modal-body">
                <input type="hidden" id="riskQuestionId">
                <div class="grc-form" style="border:none;padding:0;margin:0;">
                    <label for="riskTitle"><?php echo e(t('grc-assessment.risk_title')); ?> <span style="color:#dc3545;">*</span></label>
                    <input type="text" id="riskTitle" required>
                    <label for="riskDescription"><?php echo e(t('grc-assessment.description')); ?></label>
                    <textarea id="riskDescription" rows="2"></textarea>
                    <div class="form-row">
                        <div>
                            <label for="riskCategory"><?php echo e(t('grc-assessment.category')); ?> <span style="color:#dc3545;">*</span></label>
                            <select id="riskCategory">
                                <option value="compliance"><?php echo e(t('grc-assessment.cat_compliance')); ?></option>
                                <option value="strategic"><?php echo e(t('grc-assessment.cat_strategic')); ?></option>
                                <option value="operational"><?php echo e(t('grc-assessment.cat_operational')); ?></option>
                                <option value="financial"><?php echo e(t('grc-assessment.cat_financial')); ?></option>
                                <option value="reputational"><?php echo e(t('grc-assessment.cat_reputational')); ?></option>
                                <option value="technology"><?php echo e(t('grc-assessment.cat_technology')); ?></option>
                                <option value="third_party"><?php echo e(t('grc-assessment.cat_third_party')); ?></option>
                            </select>
                        </div>
                        <div>
                            <label for="riskStatus"><?php echo e(t('grc-assessment.status')); ?></label>
                            <select id="riskStatus">
                                <option value="identified" selected><?php echo e(t('grc-assessment.identified')); ?></option>
                                <option value="assessing"><?php echo e(t('grc-assessment.assessing')); ?></option>
                                <option value="treating"><?php echo e(t('grc-assessment.treating')); ?></option>
                                <option value="monitoring"><?php echo e(t('grc-assessment.monitoring')); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div>
                            <label for="riskLikelihood"><?php echo e(t('grc-assessment.likelihood')); ?> <span style="color:#dc3545;">*</span></label>
                            <select id="riskLikelihood">
                                <option value="rare"><?php echo e(t('grc-assessment.rare')); ?></option>
                                <option value="unlikely"><?php echo e(t('grc-assessment.unlikely')); ?></option>
                                <option value="possible" selected><?php echo e(t('grc-assessment.possible')); ?></option>
                                <option value="likely"><?php echo e(t('grc-assessment.likely')); ?></option>
                                <option value="almost_certain"><?php echo e(t('grc-assessment.almost_certain')); ?></option>
                            </select>
                        </div>
                        <div>
                            <label for="riskImpact"><?php echo e(t('grc-assessment.impact')); ?> <span style="color:#dc3545;">*</span></label>
                            <select id="riskImpact">
                                <option value="insignificant"><?php echo e(t('grc-assessment.insignificant')); ?></option>
                                <option value="minor"><?php echo e(t('grc-assessment.minor')); ?></option>
                                <option value="moderate" selected><?php echo e(t('grc-assessment.moderate')); ?></option>
                                <option value="major"><?php echo e(t('grc-assessment.major')); ?></option>
                                <option value="catastrophic"><?php echo e(t('grc-assessment.catastrophic')); ?></option>
                            </select>
                        </div>
                    </div>
                    <label for="riskOwner"><?php echo e(t('grc-assessment.risk_owner')); ?></label>
                    <select id="riskOwner">
                        <option value=""><?php echo e(t('grc-assessment.select')); ?></option>
                        <?php foreach ($users_list as $u): ?>
                        <option value="<?php echo $u['id']; ?>"><?php echo e($u['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grc-modal-footer">
                <button type="button" class="btn btn-outline" data-action="close-risk"><?php echo e(t('grc-assessment.cancel')); ?></button>
                <button type="button" class="btn btn-danger" data-action="submit-risk"><?php echo e(t('grc-assessment.log_risk')); ?></button>
            </div>
        </div>
    </div>

    <!-- Framework Detail Modal -->
    <div class="grc-modal-overlay" id="frameworkOverlay">
        <div class="grc-modal modal-lg">
            <div class="grc-modal-header">
                <h4><?php echo e(t('grc-assessment.framework_mappings')); ?></h4>
                <button class="grc-modal-close" data-action="close-frameworks">&times;</button>
            </div>
            <div class="grc-modal-body" id="frameworkDetailBody">
                <p style="color:#6b7280;"><?php echo e(t('grc-assessment.loading')); ?></p>
            </div>
        </div>
    </div>

