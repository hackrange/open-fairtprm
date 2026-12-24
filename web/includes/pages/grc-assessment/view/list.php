<?php /*
   grc-assessment.php: Assessment list with the create and duplicate modals. Included in place; runs in the page's
   scope.
*/ ?>
    <!-- ═══════════ ASSESSMENT LIST VIEW ═══════════ -->

    <?php if ($questionCount === 0 && $isAdmin): ?>
    <div class="alert alert-warning">
        <strong><?php echo e(t('grc-assessment.question_bank_empty')); ?></strong> <?php echo e(t('grc-assessment.seed_to_start')); ?>
        <form method="POST" style="display:inline;">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="action" value="seed_questions">
            <button type="submit" class="btn btn-sm btn-success" style="margin-left:8px;"><?php echo e(t('grc-assessment.seed_questions')); ?></button>
        </form>
    </div>
    <?php endif; ?>

    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
        <div style="display:flex;gap:4px;">
            <a href="grc-assessment.php" class="domain-tab <?php echo !$statusFilter ? 'active' : ''; ?>"><?php echo e(t('grc-assessment.all')); ?></a>
            <?php foreach (['draft','in_progress','under_review','completed'] as $sf): ?>
            <a href="grc-assessment.php?status=<?php echo $sf; ?>" class="domain-tab <?php echo $statusFilter === $sf ? 'active' : ''; ?>">
                <?php echo e(GRCService::assessmentStatusLabel($sf)); ?>
            </a>
            <?php endforeach; ?>
            <a href="grc-assessment.php?status=archived" class="domain-tab <?php echo $statusFilter === 'archived' ? 'active' : ''; ?>" style="margin-left:8px;"><?php echo e(t('grc-assessment.archived')); ?></a>
        </div>
        <?php if ($canManage): ?>
        <button class="btn btn-sm btn-success" data-action="open-create-assessment"><?php echo e(t('grc-assessment.new_assessment')); ?></button>
        <?php endif; ?>
    </div>

    <?php if (empty($assessments)): ?>
    <div class="detail-card" style="text-align:center;padding:60px;color:#6b7280;"><?php echo e(t('grc-assessment.no_assessments')); ?></div>
    <?php else: ?>
    <table class="grc-table">
        <thead>
            <tr>
                <th><?php echo e(t('grc-assessment.col_ref')); ?></th><th><?php echo e(t('grc-assessment.col_title')); ?></th><th><?php echo e(t('grc-assessment.col_type')); ?></th><th><?php echo e(t('grc-assessment.col_status')); ?></th><th><?php echo e(t('grc-assessment.col_lead')); ?></th>
                <th><?php echo e(t('grc-assessment.col_csf_score')); ?></th><th><?php echo e(t('grc-assessment.col_compliance')); ?></th><th><?php echo e(t('grc-assessment.col_planned')); ?></th><th><?php echo e(t('grc-assessment.col_actions')); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($assessments as $a): ?>
            <tr>
                <td><strong><?php echo e($a['assessment_ref']); ?></strong></td>
                <td><?php echo e($a['title']); ?></td>
                <td><?php echo e(GRCService::assessmentTypeLabel($a['assessment_type'])); ?></td>
                <td><span class="status-badge status-<?php echo e($a['status']); ?>"><?php echo e(GRCService::assessmentStatusLabel($a['status'])); ?></span></td>
                <td><?php echo e($a['lead_auditor_name'] ?? '—'); ?></td>
                <td><?php echo $a['overall_fairscore'] ?? '—'; ?></td>
                <td><?php echo $a['overall_compliance_pct'] ? $a['overall_compliance_pct'] . '%' : '—'; ?></td>
                <td><?php echo e($a['planned_start'] ?? '—'); ?></td>
                <td style="white-space:nowrap;">
                    <?php if ($a['status'] === 'archived'): ?>
                        <?php if ($canManage): ?>
                        <form method="POST" style="display:inline;"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="assessment_id" value="<?php echo $a['id']; ?>"><button type="submit" name="action" value="unarchive_assessment" class="btn btn-xs btn-info" title="<?php echo e(t('grc-assessment.restore_from_archive')); ?>"><?php echo e(t('grc-assessment.unarchive')); ?></button></form>
                        <?php endif; ?>
                        <?php if ($isAdmin): ?>
                        <form method="POST" style="display:inline;"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="assessment_id" value="<?php echo $a['id']; ?>"><button type="submit" name="action" value="delete_assessment" class="btn btn-xs btn-danger" data-confirm="<?php echo e(t('grc-assessment.confirm_permanently_delete')); ?>" title="<?php echo e(t('grc-assessment.permanently_delete')); ?>"><?php echo e(t('grc-assessment.delete')); ?></button></form>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="grc-assessment.php?view=<?php echo $a['id']; ?>" class="btn btn-xs btn-info"><?php echo e(t('grc-assessment.open')); ?></a>
                        <?php if ($canManage): ?>
                        <form method="POST" style="display:inline;"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="assessment_id" value="<?php echo $a['id']; ?>"><button type="submit" name="action" value="archive_assessment" class="btn btn-xs" style="background:#6b7280;color:#fff;" data-confirm="<?php echo e(t('grc-assessment.confirm_archive_assessment')); ?>" title="<?php echo e(t('grc-assessment.archive_assessment')); ?>"><?php echo e(t('grc-assessment.archive')); ?></button></form>
                        <button class="btn btn-xs btn-warning" data-action="duplicate-assessment" data-id="<?php echo $a['id']; ?>" data-title="<?php echo e($a['title']); ?>" title="<?php echo e(t('grc-assessment.duplicate_assessment')); ?>"><?php echo e(t('grc-assessment.duplicate')); ?></button>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <!-- Create Assessment Modal -->
    <?php if ($canManage): ?>
    <div class="grc-modal-overlay" id="createAssessmentOverlay">
        <form method="POST" class="grc-modal">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="action" value="create_assessment">
            <div class="grc-modal-header">
                <h4><?php echo e(t('grc-assessment.new_csf_assessment')); ?></h4>
                <button type="button" class="grc-modal-close" data-action="close-create-assessment">&times;</button>
            </div>
                <div class="grc-modal-body">
                    <div class="grc-form" style="border:none;padding:0;margin:0;">
                        <label for="an-title"><?php echo e(t('grc-assessment.title')); ?> <span style="color:#dc3545;">*</span></label>
                        <input id="an-title" type="text" name="title" required placeholder="<?php echo e(t('grc-assessment.title_placeholder')); ?>">
                        <label for="createDescription"><?php echo e(t('grc-assessment.description')); ?></label>
                        <div style="display:flex;gap:6px;align-items:flex-start;">
                            <textarea name="description" id="createDescription" rows="2" placeholder="<?php echo e(t('grc-assessment.description_placeholder')); ?>" style="flex:1;"></textarea>
                            <button type="button" class="btn-rewrite" data-action="modal-assist" data-target="createDescription" data-field="description" title="<?php echo e(t('grc-assessment.assistant_rewrite')); ?>"><?php echo e(t('grc-assessment.rewrite')); ?></button>
                        </div>
                        <div class="form-row">
                            <div>
                                <label for="an-assessment-type"><?php echo e(t('grc-assessment.type')); ?></label>
                                <select id="an-assessment-type" name="assessment_type">
                                    <option value="initial"><?php echo e(t('grc-assessment.type_initial')); ?></option>
                                    <option value="periodic"><?php echo e(t('grc-assessment.type_periodic')); ?></option>
                                    <option value="targeted"><?php echo e(t('grc-assessment.type_targeted')); ?></option>
                                    <option value="pre_audit"><?php echo e(t('grc-assessment.type_pre_audit')); ?></option>
                                    <option value="certification"><?php echo e(t('grc-assessment.type_certification')); ?></option>
                                </select>
                            </div>
                            <div>
                                <label for="an-lead-auditor-id"><?php echo e(t('grc-assessment.lead_auditor')); ?></label>
                                <select id="an-lead-auditor-id" name="lead_auditor_id">
                                    <option value=""><?php echo e(t('grc-assessment.select')); ?></option>
                                    <?php foreach ($users_list as $u): ?>
                                    <option value="<?php echo $u['id']; ?>"><?php echo e($u['full_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <label for="createScopeSelect"><?php echo e(t('grc-assessment.scope')); ?></label>
                        <select name="scope_id" id="createScopeSelect">
                            <option value=""><?php echo e(t('grc-assessment.select_scope')); ?></option>
                            <?php foreach ($scopes as $s): ?>
                            <option value="<?php echo (int)$s['id']; ?>"><?php echo e($s['name']); ?></option>
                            <?php endforeach; ?>
                            <option value="__new__"><?php echo e(t('grc-assessment.add_new_scope')); ?></option>
                        </select>
                        <div id="createNewScopeFields" style="display:none;margin-top:8px;padding:10px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;">
                            <label for="an-new-scope" style="font-size:12px;"><?php echo e(t('grc-assessment.new_scope_name')); ?></label>
                            <input id="an-new-scope" type="text" name="new_scope_name" placeholder="<?php echo e(t('grc-assessment.scope_name_placeholder')); ?>">
                            <label style="font-size:12px;margin-top:4px;"><?php echo e(t('grc-assessment.description_optional')); ?></label>
                            <input type="text" name="new_scope_description" placeholder="<?php echo e(t('grc-assessment.scope_description_placeholder')); ?>">
                        </div>
                        <label for="createScope" style="margin-top:8px;"><?php echo e(t('grc-assessment.scope_notes')); ?></label>
                        <div style="display:flex;gap:6px;align-items:flex-start;">
                            <textarea name="scope" id="createScope" rows="2" placeholder="<?php echo e(t('grc-assessment.scope_details_placeholder')); ?>" style="flex:1;"></textarea>
                            <button type="button" class="btn-rewrite" data-action="modal-assist" data-target="createScope" data-field="scope" title="<?php echo e(t('grc-assessment.assistant_rewrite')); ?>"><?php echo e(t('grc-assessment.rewrite')); ?></button>
                        </div>
                        <div class="form-row">
                            <div><label for="an-planned-start"><?php echo e(t('grc-assessment.planned_start')); ?></label><input id="an-planned-start" type="date" name="planned_start"></div>
                            <div><label for="an-planned-end"><?php echo e(t('grc-assessment.planned_end')); ?></label><input id="an-planned-end" type="date" name="planned_end"></div>
                        </div>
                    </div>
                </div>
                <div class="grc-modal-footer">
                    <button type="button" class="btn btn-outline" data-action="close-create-assessment"><?php echo e(t('grc-assessment.cancel')); ?></button>
                    <button type="submit" class="btn btn-success"><?php echo e(t('grc-assessment.create_assessment')); ?></button>
                </div>
        </form>
    </div>
    <!-- Duplicate Assessment Confirmation Modal -->
    <div class="grc-modal-overlay" id="duplicateAssessmentOverlay">
        <form method="POST" class="grc-modal" style="max-width:480px;">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="action" value="duplicate_assessment">
            <input type="hidden" name="assessment_id" id="duplicateAssessmentId" value="">
            <div class="grc-modal-header">
                <h4><?php echo e(t('grc-assessment.duplicate_assessment')); ?></h4>
                <button type="button" class="grc-modal-close" data-action="close-duplicate">&times;</button>
            </div>
            <div class="grc-modal-body">
                <p style="margin:0 0 16px;color:#374151;font-size:14px;"><?php echo e(t('grc-assessment.create_copy_of')); ?> <strong id="duplicateAssessmentTitle"></strong>?</p>
                <div style="display:flex;flex-direction:column;gap:10px;">
                    <label style="display:flex;align-items:flex-start;gap:10px;padding:12px;border:2px solid #e5e7eb;border-radius:8px;cursor:pointer;transition:border-color 0.2s;" id="dupModeTemplate">
                        <input type="radio" name="duplicate_mode" value="template" checked style="margin-top:2px;">
                        <div>
                            <strong style="font-size:13px;color:#374151;"><?php echo e(t('grc-assessment.dup_template_title')); ?></strong>
                            <p style="margin:4px 0 0;font-size:12px;color:#6b7280;"><?php echo e(t('grc-assessment.dup_template_desc')); ?></p>
                        </div>
                    </label>
                    <label style="display:flex;align-items:flex-start;gap:10px;padding:12px;border:2px solid #e5e7eb;border-radius:8px;cursor:pointer;transition:border-color 0.2s;" id="dupModeFull">
                        <input type="radio" name="duplicate_mode" value="full" style="margin-top:2px;">
                        <div>
                            <strong style="font-size:13px;color:#374151;"><?php echo e(t('grc-assessment.dup_full_title')); ?></strong>
                            <p style="margin:4px 0 0;font-size:12px;color:#6b7280;"><?php echo e(t('grc-assessment.dup_full_desc')); ?></p>
                        </div>
                    </label>
                </div>
            </div>
            <div class="grc-modal-footer">
                <button type="button" class="btn btn-outline" data-action="close-duplicate"><?php echo e(t('grc-assessment.cancel')); ?></button>
                <button type="submit" class="btn btn-warning"><?php echo e(t('grc-assessment.duplicate')); ?></button>
            </div>
        </form>
    </div>
    <?php endif; ?>

