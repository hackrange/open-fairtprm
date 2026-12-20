<?php /*
   includes/admin/assessment-templates.php: List view: templates with status and usage, the Create Template modal and
   its script. Included in place; runs in the page's scope.
*/ ?>
<!-- ============================================================ -->
<!-- LIST VIEW -->
<!-- ============================================================ -->
<div class="page-header-bar">
    <h1><?php echo e(t('admin_assessment-templates.builder_title')); ?></h1>
    <p><?php echo e(t('admin_assessment-templates.builder_desc')); ?></p>
</div>

<?php $inactiveTemplateCount = 0; foreach ($allTemplates as $__t) { if (empty($__t['is_active'])) { $inactiveTemplateCount++; } } ?>
<div style="margin-bottom: 20px; display: flex; gap: 10px;">
    <button class="btn btn-primary" data-toggle="createTemplateModal"><?php echo e(t('admin_assessment-templates.btn_new_template')); ?></button>
    <a href="?section=field-reference" class="btn btn-secondary"><?php echo e(t('admin_assessment-templates.field_reference')); ?></a>
    <?php if ($inactiveTemplateCount > 0): ?>
    <button type="button" id="toggleDeactivatedBtn" class="btn btn-secondary"
            data-show-label="<?php echo e(t('admin_assessment-templates.btn_show_deactivated') . ' (' . $inactiveTemplateCount . ')'); ?>"
            data-hide-label="<?php echo e(t('admin_assessment-templates.btn_hide_deactivated') . ' (' . $inactiveTemplateCount . ')'); ?>">
        <?php echo e(t('admin_assessment-templates.btn_show_deactivated') . ' (' . $inactiveTemplateCount . ')'); ?>
    </button>
    <?php endif; ?>
</div>

<div class="card">
    <?php if (empty($allTemplates)): ?>
    <div style="text-align:center; padding:40px; color:#666;">
        <div style="font-size:40px; margin-bottom:10px;">&#128221;</div>
        <h3><?php echo e(t('admin_assessment-templates.no_templates')); ?></h3>
        <p><?php echo e(t('admin_assessment-templates.no_templates_desc')); ?></p>
    </div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th><?php echo e(t('admin_assessment-templates.col_template')); ?></th>
                <th><?php echo e(t('admin_assessment-templates.col_category')); ?></th>
                <th><?php echo e(t('admin_assessment-templates.col_sections')); ?></th>
                <th><?php echo e(t('admin_assessment-templates.col_questions')); ?></th>
                <th><?php echo e(t('admin_assessment-templates.col_status')); ?></th>
                <th><?php echo e(t('admin_assessment-templates.col_actions')); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($allTemplates as $t): ?>
            <tr class="tpl-row<?php echo empty($t['is_active']) ? ' tpl-inactive' : ''; ?>"<?php echo empty($t['is_active']) ? ' style="display:none;"' : ''; ?>>
                <td>
                    <strong><?php echo e($t['name']); ?></strong>
                    <?php if ($t['description']): ?>
                    <br><small style="color:#666;"><?php echo e(mb_strimwidth($t['description'], 0, 80, '...')); ?></small>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="badge badge-blue"><?php echo e($categoryLabels[$t['category'] ?? 'vendor_assessment'] ?? $t['category']); ?></span>
                </td>
                <td><?php echo (int)($t['section_count'] ?? 0); ?></td>
                <td><?php echo (int)($t['question_count'] ?? 0); ?></td>
                <td>
                    <?php if ($t['is_active']): ?>
                    <span class="badge badge-success"><?php echo e(t('admin_assessment-templates.status_active')); ?></span>
                    <?php else: ?>
                    <span class="badge badge-danger"><?php echo e(t('admin_assessment-templates.status_inactive')); ?></span>
                    <?php endif; ?>
                </td>
                <td style="white-space:nowrap;">
                    <a href="?section=assessment-templates&action=edit&template_id=<?php echo $t['id']; ?>" class="btn btn-sm btn-primary"><?php echo e(t('admin_assessment-templates.action_edit')); ?></a>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="template_id" value="<?php echo $t['id']; ?>">
                        <button type="submit" name="toggle_template" class="btn btn-sm btn-secondary">
                            <?php echo $t['is_active'] ? e(t('admin_assessment-templates.action_deactivate')) : e(t('admin_assessment-templates.action_activate')); ?>
                        </button>
                    </form>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="template_id" value="<?php echo $t['id']; ?>">
                        <button type="submit" name="duplicate_template" class="btn btn-sm" style="background:#8b5cf6;color:white;"><?php echo e(t('admin_assessment-templates.action_duplicate')); ?></button>
                    </form>
                    <?php $builtinSlugs = ['iso-27001-2022','tier-2-vendor','vendor-onboarding','ai-usage','shadow-saas-personal-use'];
                    if (!in_array($t['slug'], $builtinSlugs) && $assessmentService->canDeleteTemplate($t['id'])): ?>
                    <form method="POST" style="display:inline;" data-confirm="<?php echo e(t('admin_assessment-templates.confirm_delete')); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="template_id" value="<?php echo $t['id']; ?>">
                        <button type="submit" name="delete_template" class="btn btn-sm" style="background:#ef4444;color:white;"><?php echo e(t('admin_assessment-templates.action_delete')); ?></button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Create Template Modal -->
<div id="createTemplateModal" class="modal">
    <div class="modal-content">
        <span class="close" data-close="createTemplateModal">&times;</span>
        <h3 style="margin-top:0; color:var(--theme-header-color);"><?php echo e(t('admin_assessment-templates.create_modal_title')); ?></h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <div class="form-group">
                <label><?php echo e(t('admin_assessment-templates.label_template_name')); ?> <span style="color:#ef4444;">*</span></label>
                <input type="text" name="name" class="form-control" required placeholder="<?php echo e(t('admin_assessment-templates.placeholder_template_name')); ?>">
            </div>
            <div class="form-group">
                <label><?php echo e(t('admin_assessment-templates.label_description')); ?></label>
                <textarea name="description" class="form-control" rows="3" placeholder="<?php echo e(t('admin_assessment-templates.placeholder_description')); ?>"></textarea>
            </div>
            <div class="form-group">
                <label><?php echo e(t('admin_assessment-templates.label_category')); ?></label>
                <select name="category" class="form-control">
                    <option value="vendor_assessment"><?php echo e(t('admin_assessment-templates.cat_vendor_assessment')); ?></option>
                    <option value="procurement"><?php echo e(t('admin_assessment-templates.cat_procurement')); ?></option>
                    <option value="onboarding"><?php echo e(t('admin_assessment-templates.cat_onboarding')); ?></option>
                    <option value="user_request"><?php echo e(t('admin_assessment-templates.cat_user_request')); ?></option>
                </select>
                <div class="form-help"><?php echo e(t('admin_assessment-templates.cat_user_request_help')); ?></div>
            </div>
            <div id="certUploadGroup">
                <div class="form-group">
                    <label><?php echo e(t('admin_assessment-templates.cert_mode_label')); ?></label>
                    <select name="certificate_upload_mode" class="form-control" id="createCertMode">
                        <option value="none"><?php echo e(t('admin_assessment-templates.cert_mode_none')); ?></option>
                        <option value="skip"><?php echo e(t('admin_assessment-templates.cert_mode_skip')); ?></option>
                        <option value="minimal"><?php echo e(t('admin_assessment-templates.cert_mode_minimal')); ?></option>
                    </select>
                    <small style="color:#666; display:block; margin-top:4px;"><?php echo e(t('admin_assessment-templates.cert_mode_help')); ?></small>
                </div>
                <div class="form-group" id="certPromptGroup" style="display:none;">
                    <label><?php echo e(t('admin_assessment-templates.label_cert_instructions')); ?></label>
                    <textarea name="certificate_upload_prompt" class="form-control" rows="3" placeholder="<?php echo e(t('admin_assessment-templates.placeholder_cert_instructions')); ?>"></textarea>
                </div>
                <p id="createMinimalHint" style="color:#666; font-size:12px; margin:4px 0 0 0; display:none;"><em><?php echo e(t('admin_assessment-templates.minimal_no_questions')); ?></em></p>
            </div>
            <div style="display:flex; gap:10px; margin-top:20px;">
                <button type="submit" name="create_template" class="btn btn-primary"><?php echo e(t('admin_assessment-templates.btn_create_template')); ?></button>
                <button type="button" class="btn btn-secondary" data-close="createTemplateModal"><?php echo e(t('admin_assessment-templates.btn_cancel')); ?></button>
            </div>
        </form>
    </div>
</div>

<script nonce="<?php echo cspNonce(); ?>">
(function() {
    var modeSel = document.getElementById('createCertMode');
    function syncCreateMode() {
        var mode = modeSel ? modeSel.value : 'none';
        var prompt = document.getElementById('certPromptGroup');
        var hint = document.getElementById('createMinimalHint');
        if (prompt) prompt.style.display = (mode === 'skip' || mode === 'minimal') ? 'block' : 'none';
        // Minimal questions are chosen on the edit screen (the template has no
        // questions until it exists), so just hint the admin when minimal is picked.
        if (hint) hint.style.display = (mode === 'minimal') ? 'block' : 'none';
    }
    modeSel?.addEventListener('change', syncCreateMode);
    syncCreateMode();
    document.querySelector('#createTemplateModal [name="category"]')?.addEventListener('change', function() {
        document.getElementById('certUploadGroup').style.display = this.value === 'vendor_assessment' ? '' : 'none';
    });

    // Deactivated templates are hidden by default; this button reveals/hides them.
    var deactBtn = document.getElementById('toggleDeactivatedBtn');
    if (deactBtn) {
        var deactShown = false;
        deactBtn.addEventListener('click', function() {
            deactShown = !deactShown;
            document.querySelectorAll('tr.tpl-inactive').forEach(function(row) {
                row.style.display = deactShown ? '' : 'none';
            });
            deactBtn.textContent = deactShown
                ? deactBtn.getAttribute('data-hide-label')
                : deactBtn.getAttribute('data-show-label');
        });
    }
})();
</script>
