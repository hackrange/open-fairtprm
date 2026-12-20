<?php /*
   includes/admin/assessment-templates.php: Edit view: template data, usage warning and the metadata card. Included
   in place; runs in the page's scope.
*/ ?>
<!-- ============================================================ -->
<!-- EDIT / BUILDER VIEW -->
<!-- ============================================================ -->
<?php
$assessmentCount = $assessmentService->getAssessmentCountForTemplate($editTemplate['id']);
// Build flat list of all questions for conditional logic dropdowns
$allQuestionsFlat = [];
foreach ($editTemplate['sections'] as $sec) {
    foreach ($sec['questions'] as $q) {
        $allQuestionsFlat[] = [
            'id' => $q['id'],
            'text' => $q['question_text'],
            'section_name' => $sec['name'],
            'type' => $q['question_type'],
            'options' => $q['options'],
        ];
    }
}

// Load field references for the field_name dropdown
// Filter by template category + 'all', so only relevant fields show
$templateCategory = $editTemplate['category'] ?? 'vendor_assessment';
// Custom (added) section/question id maps — role controls in the builder only apply
// to these; standard/default onboarding questions never show the role controls.
$builderCustomMaps = $assessmentService->getOnboardingCustomMaps($editTemplate['id']);
try {
    $db->getConnection()->exec("CREATE TABLE IF NOT EXISTS field_references (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        field_name VARCHAR(100) NOT NULL,
        column_type VARCHAR(100) NOT NULL DEFAULT 'VARCHAR(500)',
        section VARCHAR(100) NOT NULL DEFAULT '',
        category VARCHAR(50) NOT NULL DEFAULT 'all',
        description TEXT,
        is_builtin TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uk_field_name (field_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {}
// Vendor assessment templates can also map to onboarding-category fields,
// since fields like vendor_use_ai live on vendor_onboarding_requests and the
// linked request is updated when the assessment is saved.
if ($templateCategory === 'vendor_assessment') {
    $fieldReferences = $db->fetchAll(
        "SELECT field_name, section, category, description FROM field_references
         WHERE category IN ('vendor_assessment', 'onboarding', 'all') ORDER BY section, field_name"
    );
} else {
    $fieldReferences = $db->fetchAll(
        "SELECT field_name, section, category, description FROM field_references
         WHERE category IN (?, 'all') ORDER BY section, field_name",
        [$templateCategory]
    );
}
// Build set of field_names already used in this template (for duplicate warning)
$usedFieldNames = [];
foreach ($editTemplate['sections'] as $sec) {
    foreach ($sec['questions'] as $q) {
        if (!empty($q['field_name'])) {
            $usedFieldNames[$q['field_name']] = $q['id'];
        }
    }
}
?>

<div class="page-header-bar">
    <h1>
        <a href="?section=assessment-templates" style="color:#666; text-decoration:none;">&larr;</a>
        <?php echo e(t('admin_assessment-templates.edit_prefix')); ?> <?php echo e($editTemplate['name']); ?>
    </h1>
    <p>
        <?php echo e($categoryLabels[$editTemplate['category'] ?? 'vendor_assessment'] ?? ''); ?> &middot;
        <?php echo $editTemplate['is_active'] ? '<span style="color:#166534;">' . t('admin_assessment-templates.status_active') . '</span>' : '<span style="color:#991b1b;">' . t('admin_assessment-templates.status_inactive') . '</span>'; ?>
        <?php if ($assessmentCount > 0): ?>
        &middot; <span style="color:#92400e;"><?php echo (int)$assessmentCount; ?> <?php echo e(t('admin_assessment-templates.linked_assessments_suffix')); ?></span>
        <?php endif; ?>
    </p>
</div>

<?php if ($assessmentCount > 0): ?>
<div class="alert" style="background:#fef3c7; color:#92400e; border:1px solid #fde68a;">
    <?php echo e(t('admin_assessment-templates.linked_warning_prefix')); ?> <?php echo (int)$assessmentCount; ?> <?php echo e(t('admin_assessment-templates.linked_warning_suffix')); ?>
</div>
<?php endif; ?>

<!-- Template Metadata Card -->
<div class="card">
    <h3><?php echo e(t('admin_assessment-templates.template_settings')); ?></h3>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="template_id" value="<?php echo (int)$editTemplate['id']; ?>">
        <div class="form-row">
            <div class="form-group">
                <label><?php echo e(t('admin_assessment-templates.label_template_name')); ?> <span style="color:#ef4444;">*</span></label>
                <input type="text" name="name" class="form-control" required value="<?php echo e($editTemplate['name']); ?>">
            </div>
            <div class="form-group">
                <label><?php echo e(t('admin_assessment-templates.label_category')); ?></label>
                <select name="category" class="form-control">
                    <option value="vendor_assessment" <?php echo ($editTemplate['category'] ?? '') === 'vendor_assessment' ? 'selected' : ''; ?>><?php echo e(t('admin_assessment-templates.cat_vendor_assessment')); ?></option>
                    <option value="procurement" <?php echo ($editTemplate['category'] ?? '') === 'procurement' ? 'selected' : ''; ?>><?php echo e(t('admin_assessment-templates.cat_procurement')); ?></option>
                    <option value="onboarding" <?php echo ($editTemplate['category'] ?? '') === 'onboarding' ? 'selected' : ''; ?>><?php echo e(t('admin_assessment-templates.cat_onboarding')); ?></option>
                    <option value="user_request" <?php echo ($editTemplate['category'] ?? '') === 'user_request' ? 'selected' : ''; ?>><?php echo e(t('admin_assessment-templates.cat_user_request')); ?></option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label><?php echo e(t('admin_assessment-templates.label_description')); ?></label>
            <textarea name="description" class="form-control" rows="2"><?php echo e($editTemplate['description'] ?? ''); ?></textarea>
        </div>
<?php
        $editCertMode = $assessmentService->normalizeCertificateMode(
            $editTemplate['certificate_upload_mode'] ?? null,
            $editTemplate['allow_certificate_upload'] ?? null
        );
        $minimalSelectedCount = 0;
        foreach ($editTemplate['sections'] as $sec) {
            foreach ($sec['questions'] as $q) {
                if (!empty($q['include_in_minimal'])) $minimalSelectedCount++;
            }
        }
        $totalQuestionCount = count($allQuestionsFlat);
?>
        <div id="editCertUploadGroup" style="<?php echo ($editTemplate['category'] ?? '') === 'vendor_assessment' ? '' : 'display:none;'; ?>">
            <!-- Marker so the update handler knows the minimal-set picker was submitted -->
            <input type="hidden" name="minimal_questions_submitted" value="1">
            <div class="form-group">
                <label><?php echo e(t('admin_assessment-templates.cert_mode_label')); ?></label>
                <select name="certificate_upload_mode" class="form-control" id="editCertMode">
                    <option value="none" <?php echo $editCertMode === 'none' ? 'selected' : ''; ?>><?php echo e(t('admin_assessment-templates.cert_mode_none')); ?></option>
                    <option value="skip" <?php echo $editCertMode === 'skip' ? 'selected' : ''; ?>><?php echo e(t('admin_assessment-templates.cert_mode_skip')); ?></option>
                    <option value="minimal" <?php echo $editCertMode === 'minimal' ? 'selected' : ''; ?>><?php echo e(t('admin_assessment-templates.cert_mode_minimal')); ?></option>
                </select>
                <small style="color:#666; display:block; margin-top:4px;"><?php echo e(t('admin_assessment-templates.cert_mode_help')); ?></small>
            </div>
            <div class="form-group" id="editCertPromptGroup" style="<?php echo $editCertMode !== 'none' ? '' : 'display:none;'; ?>">
                <label><?php echo e(t('admin_assessment-templates.label_cert_instructions')); ?></label>
                <textarea name="certificate_upload_prompt" class="form-control" rows="3" placeholder="<?php echo e(t('admin_assessment-templates.placeholder_cert_instructions')); ?>"><?php echo e($editTemplate['certificate_upload_prompt'] ?? ''); ?></textarea>
            </div>
            <?php
            $editSendGroups = VendorAssessmentService::templateSendGroups($editTemplate['send_groups'] ?? null);
            if (($editTemplate['category'] ?? '') === 'vendor_assessment'):
            ?>
            <input type="hidden" name="send_settings_submitted" value="1">
            <div class="form-group">
                <label><?php echo e(t('admin_assessment-templates.label_send_groups')); ?></label>
                <div style="display:flex; flex-wrap:wrap; gap:14px;">
                    <?php foreach ($sendGroupChoices as $sg): ?>
                    <label style="display:flex; align-items:center; gap:5px; font-weight:normal; font-size:13px; cursor:pointer;">
                        <input type="checkbox" name="send_groups[]" value="<?php echo e($sg['group_name']); ?>"
                               <?php echo in_array(strtolower($sg['group_name']), $editSendGroups, true) ? 'checked' : ''; ?>>
                        <?php echo e($sg['display_name'] ?: $sg['group_name']); ?>
                    </label>
                    <?php endforeach; ?>
                </div>
                <small style="color:#666; display:block; margin-top:4px;"><?php echo e(t('admin_assessment-templates.send_groups_help')); ?></small>
            </div>
            <div class="form-group">
                <label><?php echo e(t('admin_assessment-templates.label_attestation_statement')); ?></label>
                <textarea name="attestation_statement" class="form-control" rows="3" maxlength="2000"
                          placeholder="<?php echo e(t('admin_assessment-templates.placeholder_attestation_statement')); ?>"><?php echo e($editTemplate['attestation_statement'] ?? ''); ?></textarea>
                <small style="color:#666; display:block; margin-top:4px;"><?php echo e(t('admin_assessment-templates.attestation_statement_help')); ?></small>
            </div>
            <?php endif; ?>
            <div class="form-group" id="editMinimalGroup" style="<?php echo $editCertMode === 'minimal' ? '' : 'display:none;'; ?>">
                <button type="button" class="btn btn-secondary" data-toggle="minimalQuestionsModal"><?php echo e(t('admin_assessment-templates.minimal_pick_btn')); ?></button>
                <span id="minimalCountLabel" style="margin-left:10px; color:#666;"
                      data-count-template="<?php echo e(t('admin_assessment-templates.minimal_count')); ?>"
                      data-none="<?php echo e(t('admin_assessment-templates.minimal_none_selected')); ?>"></span>
            </div>

            <!-- Minimal-set picker. Rendered INSIDE the settings form so its checkboxes
                 submit; position:fixed (.modal) keeps it out of the layout flow. -->
            <div id="minimalQuestionsModal" class="modal">
                <div class="modal-content" style="max-width:640px;">
                    <span class="close" data-close="minimalQuestionsModal">&times;</span>
                    <h3 style="margin-top:0; color:var(--theme-header-color);"><?php echo e(t('admin_assessment-templates.minimal_modal_title')); ?></h3>
                    <p style="color:#666; font-size:13px;"><?php echo e(t('admin_assessment-templates.minimal_modal_desc')); ?></p>
                    <?php if ($totalQuestionCount === 0): ?>
                    <p><em><?php echo e(t('admin_assessment-templates.minimal_no_questions')); ?></em></p>
                    <?php else: ?>
                    <div style="margin-bottom:10px; display:flex; gap:10px;">
                        <button type="button" class="btn btn-sm btn-secondary" id="minimalSelectAll"><?php echo e(t('admin_assessment-templates.minimal_select_all')); ?></button>
                        <button type="button" class="btn btn-sm btn-secondary" id="minimalClearAll"><?php echo e(t('admin_assessment-templates.minimal_clear_all')); ?></button>
                    </div>
                    <div style="max-height:360px; overflow-y:auto; border:1px solid #e5e7eb; border-radius:6px; padding:10px;">
                        <?php foreach ($editTemplate['sections'] as $sec): ?>
                            <?php if (empty($sec['questions'])) continue; ?>
                            <div style="font-weight:600; color:#374151; margin:8px 0 4px;"><?php echo e($sec['name']); ?></div>
                            <?php foreach ($sec['questions'] as $q): ?>
                            <label style="display:flex; align-items:flex-start; gap:8px; padding:4px 0; font-size:14px;">
                                <input type="checkbox" class="minimal-q-checkbox" name="minimal_questions[]" value="<?php echo (int)$q['id']; ?>" <?php echo !empty($q['include_in_minimal']) ? 'checked' : ''; ?> style="margin-top:3px;">
                                <span>
                                    <span class="q-type-badge" style="font-size:10px;"><?php echo e($q['question_type']); ?></span>
                                    <?php echo e(mb_strimwidth($q['question_text'], 0, 90, '...')); ?>
                                    <?php if ($q['is_required']): ?><span class="badge badge-danger" style="font-size:9px;"><?php echo e(t('admin_assessment-templates.badge_required')); ?></span><?php endif; ?>
                                </span>
                            </label>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <div style="display:flex; gap:10px; margin-top:20px;">
                        <button type="button" class="btn btn-primary" data-close="minimalQuestionsModal"><?php echo e(t('admin_assessment-templates.minimal_done')); ?></button>
                    </div>
                </div>
            </div>
        </div>
        <button type="submit" name="update_template" class="btn btn-primary"><?php echo e(t('admin_assessment-templates.btn_save_settings')); ?></button>
    </form>
</div>

