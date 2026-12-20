<?php /*
   includes/admin/workflows.php: The Create/Edit Rule modal and its styles. Included in place; runs in the page's
   scope.
*/ ?>
<!-- Create/Edit Rule Modal -->
<style>
/* The modal fits the viewport on any screen size / zoom: the form body
   scrolls and the Create/Update + Cancel buttons stay pinned in view. */
#ruleModal .modal-content.rule-modal-content {
    max-width: 640px; margin: 3vh auto; padding: 0;
    max-height: 94vh; display: flex; flex-direction: column; overflow: hidden;
}
#ruleModal .rule-modal-header { padding: 20px 25px 10px; flex: 0 0 auto; }
#ruleModal #ruleForm { display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0; margin: 0; }
#ruleModal .rule-modal-body { padding: 0 25px; overflow-y: auto; flex: 1 1 auto; min-height: 0; }
#ruleModal .rule-modal-footer {
    display: flex; gap: 10px; padding: 14px 25px; flex: 0 0 auto;
    border-top: 1px solid #e5e7eb; background: #fff; border-radius: 0 0 8px 8px;
}
#ruleModal .rule-target-list {
    max-height: 190px; overflow-y: auto; border: 1px solid #d1d5db; border-radius: 6px;
    background: #fff; padding: 6px 10px;
}
#ruleModal .rule-target-list label { display: flex; align-items: flex-start; gap: 8px; font-weight: normal; margin: 4px 0; cursor: pointer; }
#ruleModal .rule-target-list input { margin-top: 3px; }
#ruleModal .rule-target-list label.is-source { opacity: .45; cursor: not-allowed; }
@media (max-height: 520px) {
    #ruleModal .modal-content.rule-modal-content { margin: 1vh auto; max-height: 98vh; }
}
</style>
<div id="ruleModal" class="modal">
    <div class="modal-content rule-modal-content">
        <div class="rule-modal-header">
            <span class="close" data-close="ruleModal">&times;</span>
            <h3 id="ruleModalTitle" style="margin:0; color:var(--theme-header-color);"><?php echo e(t('admin_workflows.modal_title_create')); ?></h3>
        </div>

        <form method="POST" action="admin.php?section=workflows" id="ruleForm">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="rule_id" id="ruleId" value="">

            <div class="rule-modal-body">
            <div class="form-group">
                <label for="ruleName"><?php echo e(t('admin_workflows.label_rule_name')); ?> <span style="color:#ef4444;">*</span></label>
                <input type="text" id="ruleName" name="rule_name" class="form-control" maxlength="255" placeholder="<?php echo e(t('admin_workflows.placeholder_rule_name')); ?>" required>
            </div>

            <div class="form-group">
                <label for="ruleDescription"><?php echo e(t('admin_workflows.label_description')); ?></label>
                <textarea id="ruleDescription" name="rule_description" class="form-control" rows="2" placeholder="<?php echo e(t('admin_workflows.placeholder_description')); ?>"></textarea>
            </div>

            <div style="border:1px solid #e5e7eb; border-radius:8px; padding:15px; margin:15px 0; background:#f9fafb;">
                <label style="font-weight:600; font-size:13px; margin-bottom:10px; display:block;"><?php echo e(t('admin_workflows.section_condition')); ?></label>

                <div class="form-group">
                    <label for="ruleTriggerEvent"><?php echo e(t('admin_workflows.label_trigger_event')); ?></label>
                    <select id="ruleTriggerEvent" name="trigger_event" class="form-control">
                        <option value="assessment_completed"><?php echo e(t('admin_workflows.event_assessment_completed')); ?></option>
                        <option value="vendor_approved"><?php echo e(t('admin_workflows.event_vendor_approved')); ?></option>
                    </select>
                    <div class="form-help" id="ruleApprovedHelp" style="font-size:11px; color:#888; margin-top:4px; display:none;"><?php echo e(t('admin_workflows.event_vendor_approved_help')); ?></div>
                </div>

                <div id="ruleCompletedFields">
                <div class="form-group">
                    <label for="ruleSourceTemplate"><?php echo e(t('admin_workflows.label_source_template')); ?></label>
                    <select id="ruleSourceTemplate" name="source_template_id" class="form-control" data-action="onSourceTemplateChange" required>
                        <option value=""><?php echo e(t('admin_workflows.opt_select_template')); ?></option>
                        <?php foreach ($allTemplates as $tpl): ?>
                        <option value="<?php echo (int)$tpl['id']; ?>"><?php echo e($tpl['name']); ?> (<?php echo e($categoryLabels[$tpl['category'] ?? 'vendor_assessment'] ?? $tpl['category']); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="ruleConditionOperator"><?php echo e(t('admin_workflows.label_condition_operator')); ?></label>
                    <select id="ruleConditionOperator" name="condition_operator" class="form-control">
                        <option value="always"><?php echo e(t('admin_workflows.condition_always')); ?></option>
                        <option value="equals"><?php echo e(t('admin_workflows.condition_equals')); ?></option>
                    </select>
                </div>

                <div class="form-row" id="ruleQuestionFields">
                    <div class="form-group">
                        <label for="ruleQuestion"><?php echo e(t('admin_workflows.label_question')); ?></label>
                        <select id="ruleQuestion" name="question_id" class="form-control" data-action="onQuestionChange">
                            <option value=""><?php echo e(t('admin_workflows.opt_select_template_first')); ?></option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="ruleConditionValue"><?php echo e(t('admin_workflows.label_condition_value')); ?></label>
                        <select id="ruleConditionValue" name="condition_value" class="form-control">
                            <option value=""><?php echo e(t('admin_workflows.opt_select_question_first')); ?></option>
                        </select>
                        <input type="text" id="ruleConditionValueText" name="condition_value_text" class="form-control" maxlength="255" placeholder="<?php echo e(t('admin_workflows.placeholder_enter_value')); ?>" style="display:none;">
                    </div>
                </div>
                </div>
            </div>

            <div style="border:1px solid #e5e7eb; border-radius:8px; padding:15px; margin:15px 0; background:#f0fdf4;">
                <label style="font-weight:600; font-size:13px; margin-bottom:10px; display:block;"><?php echo e(t('admin_workflows.section_action')); ?></label>

                <div class="form-group">
                    <label id="ruleTargetLabel"><?php echo e(t('admin_workflows.label_target_templates')); ?></label>
                    <div class="rule-target-list" id="ruleTargetList" role="group" aria-labelledby="ruleTargetLabel">
                        <?php foreach ($allTemplates as $tpl): ?>
                        <label data-target-id="<?php echo (int)$tpl['id']; ?>">
                            <input type="checkbox" name="target_template_ids[]" value="<?php echo (int)$tpl['id']; ?>">
                            <span><?php echo e($tpl['name']); ?> <span style="color:#888; font-size:12px;">(<?php echo e($categoryLabels[$tpl['category'] ?? 'vendor_assessment'] ?? $tpl['category']); ?>)</span></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-help" style="font-size:11px; color:#888; margin-top:4px;"><?php echo e(t('admin_workflows.target_templates_help')); ?></div>
                </div>

                <div class="form-group">
                    <label for="ruleAssignTo"><?php echo e(t('admin_workflows.label_assign_to')); ?></label>
                    <select id="ruleAssignTo" name="assign_to" class="form-control">
                        <option value="vendor"><?php echo e(t('admin_workflows.assign_option_vendor')); ?></option>
                        <option value="stakeholder"><?php echo e(t('admin_workflows.assign_option_stakeholder')); ?></option>
                        <option value="creator"><?php echo e(t('admin_workflows.assign_option_creator')); ?></option>
                    </select>
                    <div class="form-help" style="font-size:11px; color:#888; margin-top:4px;"><?php echo e(t('admin_workflows.assign_help')); ?></div>
                </div>
            </div>
            </div>

            <div class="rule-modal-footer">
                <button type="submit" id="ruleSubmitBtn" name="create_rule" class="btn btn-primary"><?php echo e(t('admin_workflows.create_rule_submit')); ?></button>
                <button type="button" class="btn btn-secondary" data-close="ruleModal"><?php echo e(t('admin_workflows.cancel')); ?></button>
            </div>
        </form>
    </div>
</div>

