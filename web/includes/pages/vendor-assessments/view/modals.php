<?php /*
   vendor-assessments.php: The create assessment and email recipients modals. Included in place; runs in the page's
   scope.
*/ ?>
    <!-- Create Assessment Modal -->
    <?php if ($canStartAssessment): ?>
    <div id="createModal" class="modal">
        <div class="modal-content">
            <span class="close" data-close="createModal">&times;</span>
            <h3 style="margin-top: 0; color: var(--theme-header-color);"><?php echo ($isStakeholder && !$isAdmin && !$isCyberTPRM) ? e(t('vendor-assessments.new_vendor_request')) : e(t('vendor-assessments.create_new_assessment')); ?></h3>
            <form method="POST" id="createAssessmentForm">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                <div class="form-group">
                    <label><?php echo e(t('vendor-assessments.label_assessment_type')); ?> <span class="required">*</span></label>
                    <select name="template_id" class="form-control" required>
                        <option value=""><?php echo e(t('vendor-assessments.select_type')); ?></option>
                        <?php
                        // Group templates by category
                        $categoryLabels = [
                            'vendor_assessment' => t('vendor-assessments.cat_vendor_assessment'),
                            'procurement' => t('vendor-assessments.cat_procurement'),
                            'onboarding' => t('vendor-assessments.cat_onboarding'),
                        ];
                        $grouped = [];
                        foreach ($templates as $t) {
                            $cat = $t['category'] ?? 'vendor_assessment';
                            $grouped[$cat][] = $t;
                        }
                        foreach ($grouped as $cat => $catTemplates): ?>
                        <optgroup label="<?php echo e($categoryLabels[$cat] ?? ucfirst($cat)); ?>">
                            <?php foreach ($catTemplates as $t): ?>
                            <option value="<?php echo $t['id']; ?>" data-category="<?php echo e($cat); ?>"><?php echo e($t['name']); ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <input type="hidden" name="is_new_vendor" id="isNewVendor" value="">

                <!-- Existing vendor search (shown for non-onboarding templates) -->
                <div id="existingVendorSection" class="form-group" style="position: relative;">
                    <label><?php echo e(t('vendor-assessments.label_link_existing_vendor')); ?> <span class="required">*</span></label>
                    <input type="hidden" name="vendor_request_id" id="vendorRequestId" value="<?php echo $preselectedVendor ? $preselectedVendor['id'] : ''; ?>">
                    <input type="text" class="form-control" id="vendorSearch" placeholder="<?php echo e(t('vendor-assessments.vendor_search_placeholder')); ?>" autocomplete="off" value="<?php echo $preselectedVendor ? e($preselectedVendor['vendor_name'] . ($preselectedVendor['vendor_domain'] ? ' (' . $preselectedVendor['vendor_domain'] . ')' : '')) : ''; ?>">
                    <div id="vendorSuggestions" style="display:none; position:absolute; top:100%; left:0; right:0; background:white; border:1px solid #ddd; border-top:none; border-radius:0 0 4px 4px; max-height:200px; overflow-y:auto; z-index:100; box-shadow:0 4px 6px rgba(0,0,0,0.1);"></div>
                    <div class="form-help"><?php echo e(t('vendor-assessments.help_search_vendor')); ?></div>
                </div>

                <!-- New vendor fields (shown for onboarding templates) -->
                <div id="newVendorSection" style="display: none;">
                    <div class="form-group">
                        <label><?php echo e(t('vendor-assessments.label_vendor_domain')); ?></label>
                        <input type="text" name="vendor_domain" id="newVendorDomain" class="form-control" data-domain-input autocomplete="off" spellcheck="false" placeholder="<?php echo e(t('vendor-assessments.placeholder_domain_example')); ?>">
                        <div class="form-help"><?php echo e(t('vendor-assessments.help_vendor_domain')); ?></div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><?php echo e(t('vendor-assessments.label_vendor_name')); ?> <span class="required">*</span></label>
                        <input type="text" name="vendor_name" id="vendorName" class="form-control" required value="<?php echo $preselectedVendor ? e($preselectedVendor['vendor_name']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label><?php echo e(t('vendor-assessments.label_vendor_contact_name')); ?> <span class="required">*</span></label>
                        <input type="text" name="vendor_contact" id="vendorContact" class="form-control" required value="<?php echo $preselectedVendor ? e($preselectedVendor['vendor_contact']) : ''; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><?php echo e(t('vendor-assessments.label_vendor_contact_email')); ?> <span class="required">*</span></label>
                        <input type="email" name="vendor_contact_email" id="vendorContactEmail" class="form-control" required value="<?php echo $preselectedVendor ? e($preselectedVendor['vendor_contact_email']) : ''; ?>">
                        <div class="form-help"><?php echo e(t('vendor-assessments.help_contact_email')); ?></div>
                    </div>
                    <div class="form-group">
                        <label><?php echo e(t('vendor-assessments.label_requester_email')); ?></label>
                        <input type="email" name="vendor_email" id="vendorEmail" class="form-control" value="<?php echo $preselectedVendor ? e($preselectedVendor['vendor_email']) : e($user['email']); ?>">
                        <div class="form-help"><?php echo e(t('vendor-assessments.help_requester_email')); ?></div>
                    </div>
                </div>

                <div class="form-group">
                    <label><?php echo e(t('vendor-assessments.label_link_expires_in')); ?></label>
                    <select name="expires_in_days" class="form-control">
                        <option value="7"><?php echo e(t('vendor-assessments.expires_7_days')); ?></option>
                        <option value="14"><?php echo e(t('vendor-assessments.expires_14_days')); ?></option>
                        <option value="30" selected><?php echo e(t('vendor-assessments.expires_30_days')); ?></option>
                        <option value="60"><?php echo e(t('vendor-assessments.expires_60_days')); ?></option>
                        <option value="90"><?php echo e(t('vendor-assessments.expires_90_days')); ?></option>
                    </select>
                </div>

                <?php
                    $snTemplate = VendorAssessmentService::defaultStakeholderNote();
                    $snInitial = $preselectedVendor
                        ? VendorAssessmentService::renderStakeholderNote($snTemplate, (string)$preselectedVendor['vendor_name'], (string)$preselectedVendor['vendor_contact_email'])
                        : $snTemplate;
                ?>
                <div class="form-group" id="stakeholderSection" style="border:1px solid #e5e7eb; border-radius:6px; padding:12px 14px; background:#f9fafb;">
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer; margin:0;">
                        <input type="checkbox" name="include_stakeholder" id="includeStakeholder" value="1" checked>
                        <span><?php echo e(t('vendor-assessments.label_include_stakeholder')); ?></span>
                        <span id="stakeholderNameHint" style="color:#6b7280; font-weight:normal;"><?php echo ($preselectedVendor && !empty($preselectedVendor['stakeholder_name'])) ? e('(' . $preselectedVendor['stakeholder_name'] . ')') : ''; ?></span>
                    </label>
                    <div id="alternateStakeholdersWrap" style="display:none; margin-top:10px;">
                        <div style="font-weight:600; font-size:13px; color:#374151; margin-bottom:4px;"><?php echo e(t('vendor-assessments.label_alternate_stakeholders')); ?></div>
                        <div id="alternateStakeholdersList" data-no-email="<?php echo e(t('vendor-assessments.alternate_no_email')); ?>"></div>
                        <div class="form-help"><?php echo e(t('vendor-assessments.help_alternate_stakeholders')); ?></div>
                    </div>
                    <div id="stakeholderNoteWrap" style="margin-top:10px;">
                        <label for="stakeholderNote"><?php echo e(t('vendor-assessments.label_for_the_stakeholder')); ?></label>
                        <textarea name="stakeholder_note" id="stakeholderNote" class="form-control" rows="5" maxlength="<?php echo (int)VendorAssessmentService::STAKEHOLDER_NOTE_MAX; ?>" data-template="<?php echo e($snTemplate); ?>"><?php echo e($snInitial); ?></textarea>
                        <div class="form-help"><?php echo e(t('vendor-assessments.help_for_the_stakeholder')); ?></div>
                    </div>
                </div>

                <div id="vendorError" style="display:none; color:#991b1b; background:#fef2f2; border:1px solid #fecaca; padding:8px 12px; border-radius:4px; margin-bottom:15px; font-size:13px;">
                    <?php echo e(t('vendor-assessments.select_valid_vendor_results')); ?>
                </div>

                <input type="hidden" name="download_pdf" id="downloadPdfFlag" value="0">
                <div class="modal-actions" style="display: flex; gap: 10px; margin-top: 20px; flex-wrap: wrap;">
                    <button type="submit" name="create_assessment" class="btn btn-primary" id="createAssessmentBtn"><?php echo e(t('vendor-assessments.btn_create_assessment')); ?></button>
                    <button type="submit" name="create_assessment" class="btn" id="downloadPdfBtn" style="background:#b91c1c;color:white;" title="<?php echo e(t('vendor-assessments.btn_download_pdf_title')); ?>">
                        <span style="display:inline-block;margin-right:6px;font-weight:700;">PDF</span> <?php echo e(t('vendor-assessments.btn_download_fillable_pdf')); ?>
                    </button>
                    <button type="button" class="btn btn-secondary" data-close="createModal"><?php echo e(t('vendor-assessments.btn_cancel')); ?></button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Email Recipients Modal -->
    <div id="emailModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:10000; align-items:center; justify-content:center;">
        <div style="background:white; padding:30px; border-radius:8px; max-width:520px; width:90%; box-shadow:0 4px 20px rgba(0,0,0,0.3); max-height:calc(100vh - 32px); overflow-y:auto; box-sizing:border-box;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h3 style="margin:0; color:#333; font-size:18px;"><?php echo e(t('vendor-assessments.send_assessment_email')); ?></h3>
                <button type="button" id="emailModalCloseX" style="background:none; border:none; font-size:22px; cursor:pointer; color:#999; line-height:1;">&times;</button>
            </div>
            <p style="margin:0 0 6px; color:#666; font-size:14px;"><?php echo e(t('vendor-assessments.vendor_label')); ?> <strong id="emailModalVendorName"></strong></p>
            <label style="display:block; margin:12px 0 6px; font-weight:600; color:#333; font-size:14px;"><?php echo e(t('vendor-assessments.recipients')); ?></label>
            <div id="emailModalTags" style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:8px; min-height:10px;"></div>
            <div style="display:flex; gap:6px;">
                <input type="email" id="emailModalNewAddr" placeholder="<?php echo e(t('vendor-assessments.add_email_placeholder')); ?>" style="flex:1; padding:8px 10px; border:1px solid #d1d5db; border-radius:4px; font-size:14px;">
                <button type="button" id="emailModalAddBtn" class="btn btn-sm" style="background:#3b82f6; color:white; padding:8px 14px; white-space:nowrap;"><?php echo e(t('vendor-assessments.btn_add')); ?></button>
            </div>
            <p style="margin:4px 0 0; color:#999; font-size:12px;"><?php echo e(t('vendor-assessments.separate_addresses')); ?></p>
            <div id="emailModalStatus" style="display:none; margin-top:12px; padding:8px 10px; background:#f9fafb; border-radius:4px; font-size:13px;"></div>
            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                <button type="button" id="emailModalCancelBtn" class="btn btn-sm btn-secondary" style="padding:8px 18px;"><?php echo e(t('vendor-assessments.btn_cancel')); ?></button>
                <button type="button" id="emailModalSendBtn" class="btn btn-sm" style="background:#10b981; color:white; padding:8px 18px;"><?php echo e(t('vendor-assessments.btn_send')); ?></button>
            </div>
        </div>
    </div>
    <style>
        .email-recipient-tag {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #e0f2fe;
            color: #0369a1;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 13px;
            line-height: 1.4;
        }
        .email-tag-remove {
            background: none;
            border: none;
            color: #0369a1;
            cursor: pointer;
            font-size: 16px;
            line-height: 1;
            padding: 0 2px;
            opacity: 0.7;
        }
        .email-tag-remove:hover {
            opacity: 1;
            color: #dc2626;
        }
    </style>

