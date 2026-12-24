<?php /*
   includes/admin/assessment-templates.php: Edit view: the sections and questions builder and its modals. Included in
   place; runs in the page's scope.
*/ ?>
<!-- Sections & Questions Builder -->
<div class="card" id="builderCard">
    <h3><?php echo e(t('admin_assessment-templates.sections_questions')); ?></h3>
    <div id="sectionsContainer">
        <?php foreach ($editTemplate['sections'] as $sIdx => $sec): ?>
        <div class="builder-section" data-section-id="<?php echo $sec['id']; ?>">
            <div class="section-header">
                <div class="section-header-left">
                    <strong class="section-title-text"><?php echo e($sec['name']); ?></strong>
                    <small style="color:#666; margin-left:10px;"><?php echo count($sec['questions']); ?> <?php echo e(t('admin_assessment-templates.questions_suffix')); ?></small>
                </div>
                <div class="section-header-right">
                    <?php if ($sIdx > 0): ?>
                    <button type="button" class="btn btn-sm btn-secondary" data-action="reorderSection" data-args="<?php echo e(json_encode([$sec['id'], 'up'])); ?>" title="<?php echo e(t('admin_assessment-templates.title_move_up')); ?>">&#9650;</button>
                    <?php endif; ?>
                    <?php if ($sIdx < count($editTemplate['sections']) - 1): ?>
                    <button type="button" class="btn btn-sm btn-secondary" data-action="reorderSection" data-args="<?php echo e(json_encode([$sec['id'], 'down'])); ?>" title="<?php echo e(t('admin_assessment-templates.title_move_down')); ?>">&#9660;</button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-sm btn-primary" data-action="editSection" data-args="<?php echo e(json_encode([$sec['id'], $sec['name'], $sec['description'] ?? '', $sec['visible_roles'] ?? '', $sec['editable_roles'] ?? ''])); ?>"><?php echo e(t('admin_assessment-templates.action_edit')); ?></button>
                    <button type="button" class="btn btn-sm" style="background:#ef4444;color:white;" data-action="deleteSection" data-arg="<?php echo $sec['id']; ?>"><?php echo e(t('admin_assessment-templates.action_delete')); ?></button>
                </div>
            </div>
            <?php if ($sec['description']): ?>
            <p style="color:#666; font-size:12px; margin:5px 0 10px 0;"><?php echo e($sec['description']); ?></p>
            <?php endif; ?>

            <div class="questions-list" data-section-id="<?php echo $sec['id']; ?>">
                <?php foreach ($sec['questions'] as $qIdx => $q): ?>
                <div class="question-row" data-question-id="<?php echo $q['id']; ?>">
                    <div class="question-row-left">
                        <span class="q-type-badge"><?php echo e($q['question_type']); ?></span>
                        <span class="q-text"><?php echo e(mb_strimwidth($q['question_text'], 0, 70, '...')); ?></span>
                        <?php if ($q['is_required']): ?>
                        <span class="badge badge-danger" style="font-size:10px;"><?php echo e(t('admin_assessment-templates.badge_required')); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($q['field_name'])): ?>
                        <span class="badge" style="font-size:10px; background:#dbeafe; color:#1e40af;" title="<?php echo e(t('admin_assessment-templates.maps_to_field')); ?> <?php echo e($q['field_name']); ?>"><?php echo e($q['field_name']); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($q['depends_on_question_id'])): ?>
                        <span class="badge badge-purple" style="font-size:10px;" title="<?php echo e(t('admin_assessment-templates.badge_conditional')); ?>"><?php echo e(t('admin_assessment-templates.badge_conditional')); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="question-row-right">
                        <?php if ($qIdx > 0): ?>
                        <button type="button" class="btn btn-sm btn-secondary" data-action="reorderQuestion" data-args="<?php echo e(json_encode([$q['id'], $sec['id'], 'up'])); ?>" title="<?php echo e(t('admin_assessment-templates.title_move_up')); ?>">&#9650;</button>
                        <?php endif; ?>
                        <?php if ($qIdx < count($sec['questions']) - 1): ?>
                        <button type="button" class="btn btn-sm btn-secondary" data-action="reorderQuestion" data-args="<?php echo e(json_encode([$q['id'], $sec['id'], 'down'])); ?>" title="<?php echo e(t('admin_assessment-templates.title_move_down')); ?>">&#9660;</button>
                        <?php endif; ?>
                        <button type="button" class="btn btn-sm btn-primary" data-action="editQuestion" data-arg="<?php echo $q['id']; ?>"><?php echo e(t('admin_assessment-templates.action_edit')); ?></button>
                        <button type="button" class="btn btn-sm" style="background:#ef4444;color:white;" data-action="deleteQuestion" data-args="<?php echo e(json_encode([$q['id'], $sec['id']])); ?>"><?php echo e(t('admin_assessment-templates.action_delete')); ?></button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-sm" style="background:#10b981;color:white; margin-top:10px;" data-action="addQuestion" data-arg="<?php echo $sec['id']; ?>"><?php echo e(t('admin_assessment-templates.btn_add_question')); ?></button>
        </div>
        <?php endforeach; ?>
    </div>
    <div style="margin-top:20px; padding-top:15px; border-top:1px solid #e5e7eb;">
        <button type="button" class="btn btn-primary" data-action="addSection"><?php echo e(t('admin_assessment-templates.btn_add_section')); ?></button>
    </div>
</div>

<?php
// Role visibility options for onboarding-template sections/questions. Keys are the
// role slugs persisted in visible_roles (matches VendorAssessmentService::VISIBILITY_ROLES).
// 'super_admin' is the is_super_admin flag, not an ACL group. Empty selection = visible to all.
$visibilityRoles = [
    'stakeholder'   => t('admin_assessment-templates.role_stakeholder'),
    'cyber_tprm'    => t('admin_assessment-templates.role_cyber_tprm'),
    'administrator' => t('admin_assessment-templates.role_administrator'),
    'auditor'       => t('admin_assessment-templates.role_auditor'),
    'procurement'   => t('admin_assessment-templates.role_procurement'),
    'legal'         => t('admin_assessment-templates.role_legal'),
    'super_admin'   => t('admin_assessment-templates.role_super_admin'),
];
?>
<!-- Section Modal -->
<div id="sectionModal" class="modal">
    <div class="modal-content">
        <span class="close" data-close="sectionModal">&times;</span>
        <h3 style="margin-top:0; color:var(--theme-header-color);" id="sectionModalTitle"><?php echo e(t('admin_assessment-templates.add_section_title')); ?></h3>
        <input type="hidden" id="sectionModalId" value="">
        <div class="form-group">
            <label><?php echo e(t('admin_assessment-templates.label_section_name')); ?> <span style="color:#ef4444;">*</span></label>
            <input type="text" id="sectionModalName" class="form-control" required>
        </div>
        <div class="form-group">
            <label><?php echo e(t('admin_assessment-templates.label_description')); ?></label>
            <textarea id="sectionModalDesc" class="form-control" rows="2"></textarea>
        </div>
        <?php if ($templateCategory === 'onboarding'): ?>
        <!-- Role controls apply only to custom (added) sections; JS hides them for standard sections. -->
        <div id="sectionModalRoleControls" style="display:none;">
        <div class="form-group" style="border-top:1px solid #e5e7eb; padding-top:12px;">
            <label style="font-weight:600; font-size:13px; display:block; margin-bottom:4px;"><?php echo e(t('admin_assessment-templates.label_visible_roles')); ?></label>
            <small style="color:#666; display:block; margin-bottom:8px;"><?php echo e(t('admin_assessment-templates.visible_roles_hint')); ?></small>
            <div id="sectionModalVisibleRoles" style="display:flex; flex-wrap:wrap; gap:14px;">
                <?php foreach ($visibilityRoles as $slug => $label): ?>
                <label style="display:flex; align-items:center; gap:5px; font-weight:normal; font-size:13px; cursor:pointer;">
                    <input type="checkbox" class="sec-visible-role" value="<?php echo e($slug); ?>"> <?php echo e($label); ?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="form-group">
            <label style="font-weight:600; font-size:13px; display:block; margin-bottom:4px;"><?php echo e(t('admin_assessment-templates.label_editable_roles')); ?></label>
            <small style="color:#666; display:block; margin-bottom:8px;"><?php echo e(t('admin_assessment-templates.editable_roles_hint')); ?></small>
            <div id="sectionModalEditableRoles" style="display:flex; flex-wrap:wrap; gap:14px;">
                <?php foreach ($visibilityRoles as $slug => $label): ?>
                <label style="display:flex; align-items:center; gap:5px; font-weight:normal; font-size:13px; cursor:pointer;">
                    <input type="checkbox" class="sec-editable-role" value="<?php echo e($slug); ?>"> <?php echo e($label); ?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        </div><!-- /sectionModalRoleControls -->
        <?php endif; ?>
        <div style="display:flex; gap:10px; margin-top:20px;">
            <button type="button" class="btn btn-primary" data-action="saveSection"><?php echo e(t('admin_assessment-templates.btn_save_section')); ?></button>
            <button type="button" class="btn btn-secondary" data-close="sectionModal"><?php echo e(t('admin_assessment-templates.btn_cancel')); ?></button>
        </div>
    </div>
</div>

<!-- Question Modal -->
<div id="questionModal" class="modal">
    <div class="modal-content" style="max-width:650px;">
        <span class="close" data-close="questionModal">&times;</span>
        <h3 style="margin-top:0; color:var(--theme-header-color);" id="questionModalTitle"><?php echo e(t('admin_assessment-templates.add_question_title')); ?></h3>
        <input type="hidden" id="qModalId" value="">
        <input type="hidden" id="qModalSectionId" value="">
        <div class="form-group">
            <label><?php echo e(t('admin_assessment-templates.label_question_text')); ?> <span style="color:#ef4444;">*</span></label>
            <textarea id="qModalText" class="form-control" rows="2" required></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label><?php echo e(t('admin_assessment-templates.label_question_type')); ?></label>
                <select id="qModalType" class="form-control" data-action="toggleOptionsEditor">
                    <option value="text"><?php echo e(t('admin_assessment-templates.qtype_text')); ?></option>
                    <option value="textarea"><?php echo e(t('admin_assessment-templates.qtype_textarea')); ?></option>
                    <option value="number"><?php echo e(t('admin_assessment-templates.qtype_number')); ?></option>
                    <option value="date"><?php echo e(t('admin_assessment-templates.qtype_date')); ?></option>
                    <option value="email"><?php echo e(t('admin_assessment-templates.qtype_email')); ?></option>
                    <option value="phone"><?php echo e(t('admin_assessment-templates.qtype_phone')); ?></option>
                    <option value="vat"><?php echo e(t('admin_assessment-templates.qtype_vat')); ?></option>
                    <option value="select"><?php echo e(t('admin_assessment-templates.qtype_dropdown')); ?></option>
                    <option value="radio"><?php echo e(t('admin_assessment-templates.qtype_radio')); ?></option>
                    <option value="checkbox"><?php echo e(t('admin_assessment-templates.qtype_checkbox')); ?></option>
                    <option value="button_group"><?php echo e(t('admin_assessment-templates.qtype_button_group')); ?></option>
                    <option value="button_group_multi"><?php echo e(t('admin_assessment-templates.qtype_button_group_multi')); ?></option>
                    <option value="file"><?php echo e(t('admin_assessment-templates.qtype_file')); ?></option>
                </select>
            </div>
            <div class="form-group">
                <label><?php echo e(t('admin_assessment-templates.label_required')); ?></label>
                <select id="qModalRequired" class="form-control">
                    <option value="1"><?php echo e(t('admin_assessment-templates.opt_yes')); ?></option>
                    <option value="0"><?php echo e(t('admin_assessment-templates.opt_no')); ?></option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label><?php echo e(t('admin_assessment-templates.label_help_text')); ?></label>
            <textarea id="qModalHelp" class="form-control" rows="4" placeholder="<?php echo e(t('admin_assessment-templates.placeholder_help_text')); ?>"></textarea>
            <small style="color:#666; display:block; margin-top:4px;"><?php echo e(t('admin_assessment-templates.help_text_hint')); ?></small>
        </div>
        <div class="form-group">
            <label><?php echo e(t('admin_assessment-templates.label_field_name')); ?> <small style="color:#666;"><?php echo e(t('admin_assessment-templates.field_name_hint')); ?></small>
                <a href="admin.php?section=field-reference" target="_blank" style="margin-left:8px; font-size:12px; font-weight:normal;"><?php echo e(t('admin_assessment-templates.view_field_reference')); ?></a>
            </label>
            <select id="qModalFieldName" class="form-control">
                <option value=""><?php echo e(t('admin_assessment-templates.opt_none')); ?></option>
                <?php
                $lastSection = '';
                foreach ($fieldReferences as $fr):
                    if ($fr['section'] !== $lastSection):
                        if ($lastSection !== '') echo '</optgroup>';
                        $lastSection = $fr['section'];
                        echo '<optgroup label="' . e($fr['section']) . '">';
                    endif;
                ?>
                <option value="<?php echo e($fr['field_name']); ?>" title="<?php echo e($fr['description']); ?>"><?php echo e($fr['field_name']); ?><?php if ($fr['description']): ?> — <?php echo e(mb_strimwidth($fr['description'], 0, 40, '...')); ?><?php endif; ?></option>
                <?php endforeach; ?>
                <?php if ($lastSection !== '') echo '</optgroup>'; ?>
            </select>
            <span id="fieldNameWarning" style="display:none; color:#b45309; font-size:12px; margin-top:4px;"></span>
        </div>
        <div class="form-group" id="optionsEditorGroup" style="display:none;">
            <label><?php echo e(t('admin_assessment-templates.label_options')); ?> <small style="color:#666;"><?php echo e(t('admin_assessment-templates.options_hint')); ?></small></label>
            <textarea id="qModalOptions" class="form-control" rows="4" placeholder="Yes&#10;No&#10;Not Applicable"></textarea>
        </div>
        <div style="border-top:1px solid #e5e7eb; padding-top:15px; margin-top:15px;">
            <label style="font-weight:600; font-size:13px; margin-bottom:10px; display:block;"><?php echo e(t('admin_assessment-templates.conditional_logic')); ?></label>
            <div class="form-row">
                <div class="form-group">
                    <label><?php echo e(t('admin_assessment-templates.label_show_when')); ?></label>
                    <select id="qModalDependsOn" class="form-control" data-action="loadDependsOnValues" data-need-answer="<?php echo e(t('admin_assessment-templates.condition_needs_answer')); ?>">
                        <option value=""><?php echo e(t('admin_assessment-templates.opt_always_visible')); ?></option>
                        <?php foreach ($allQuestionsFlat as $aq): ?>
                        <option value="<?php echo $aq['id']; ?>" data-type="<?php echo e($aq['type']); ?>" data-options="<?php echo e(json_encode($aq['options'])); ?>">
                            [<?php echo e($aq['section_name']); ?>] <?php echo e(mb_strimwidth($aq['text'], 0, 50, '...')); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><?php echo e(t('admin_assessment-templates.label_equals_any_value')); ?></label>
                    <div id="qModalDependsValues" class="qb-choice-list" style="display:flex; flex-direction:column; gap:4px; max-height:160px; overflow:auto;"></div>
                    <input type="text" id="qModalDependsText" class="form-control" style="display:none;" placeholder="<?php echo e(t('admin_assessment-templates.placeholder_depends_text')); ?>">
                    <small style="color:#666; display:block; margin-top:4px;"><?php echo e(t('admin_assessment-templates.depends_any_hint')); ?></small>
                </div>
            </div>
        </div>
        <div style="border-top:1px solid #e5e7eb; padding-top:15px; margin-top:15px;">
            <label style="font-weight:600; font-size:13px; margin-bottom:4px; display:block;"><?php echo e(t('admin_assessment-templates.gap_rule_heading')); ?></label>
            <small style="color:#666; display:block; margin-bottom:10px;"><?php echo e(t('admin_assessment-templates.gap_rule_hint')); ?></small>
            <div class="form-group" id="qModalCompliantGroup">
                <label><?php echo e(t('admin_assessment-templates.label_compliant_values')); ?></label>
                <div id="qModalCompliantValues" class="qb-choice-list" style="display:flex; flex-direction:column; gap:4px; max-height:160px; overflow:auto;"></div>
                <small id="qModalCompliantEmpty" style="color:#666;"><?php echo e(t('admin_assessment-templates.compliant_values_needs_options')); ?></small>
            </div>
            <div class="form-group">
                <label style="display:flex; align-items:center; gap:6px; font-weight:normal; cursor:pointer;">
                    <input type="checkbox" id="qModalGapUnanswered"> <?php echo e(t('admin_assessment-templates.label_gap_if_unanswered')); ?>
                </label>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label><?php echo e(t('admin_assessment-templates.label_gap_severity')); ?></label>
                    <select id="qModalGapSeverity" class="form-control">
                        <option value=""><?php echo e(t('admin_assessment-templates.opt_none')); ?></option>
                        <option value="high"><?php echo e(t('assessment-gaps.severity_high')); ?></option>
                        <option value="medium"><?php echo e(t('assessment-gaps.severity_medium')); ?></option>
                        <option value="low"><?php echo e(t('assessment-gaps.severity_low')); ?></option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label><?php echo e(t('admin_assessment-templates.label_gap_guidance')); ?></label>
                <textarea id="qModalGapGuidance" class="form-control" rows="3" placeholder="<?php echo e(t('admin_assessment-templates.placeholder_gap_guidance')); ?>"></textarea>
            </div>
        </div>
        <?php if ($templateCategory === 'onboarding'): ?>
        <!-- Role controls apply only to custom (added) questions; JS hides them for standard/default questions. -->
        <div id="qModalRoleControls" style="display:none;">
        <div class="form-group" style="border-top:1px solid #e5e7eb; padding-top:15px; margin-top:15px;">
            <label style="font-weight:600; font-size:13px; display:block; margin-bottom:4px;"><?php echo e(t('admin_assessment-templates.label_visible_roles')); ?></label>
            <small style="color:#666; display:block; margin-bottom:8px;"><?php echo e(t('admin_assessment-templates.visible_roles_hint')); ?></small>
            <div id="qModalVisibleRoles" style="display:flex; flex-wrap:wrap; gap:14px;">
                <?php foreach ($visibilityRoles as $slug => $label): ?>
                <label style="display:flex; align-items:center; gap:5px; font-weight:normal; font-size:13px; cursor:pointer;">
                    <input type="checkbox" class="q-visible-role" value="<?php echo e($slug); ?>"> <?php echo e($label); ?>
                </label>
                <?php endforeach; ?>
            </div>
            <label style="font-weight:600; font-size:13px; display:block; margin:14px 0 4px;"><?php echo e(t('admin_assessment-templates.label_editable_roles')); ?></label>
            <small style="color:#666; display:block; margin-bottom:8px;"><?php echo e(t('admin_assessment-templates.editable_roles_hint')); ?></small>
            <div id="qModalEditableRoles" style="display:flex; flex-wrap:wrap; gap:14px;">
                <?php foreach ($visibilityRoles as $slug => $label): ?>
                <label style="display:flex; align-items:center; gap:5px; font-weight:normal; font-size:13px; cursor:pointer;">
                    <input type="checkbox" class="q-editable-role" value="<?php echo e($slug); ?>"> <?php echo e($label); ?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        </div><!-- /qModalRoleControls -->
        <?php endif; ?>
        <div style="display:flex; gap:10px; margin-top:20px;">
            <button type="button" class="btn btn-primary" data-action="saveQuestion"><?php echo e(t('admin_assessment-templates.btn_save_question')); ?></button>
            <button type="button" class="btn btn-secondary" data-close="questionModal"><?php echo e(t('admin_assessment-templates.btn_cancel')); ?></button>
        </div>
    </div>
</div>

