<?php /*
   shadow-saas.php: Edit and add modals. Included in place; runs in the page's scope.
*/ ?>
    <!-- Edit Modal -->
    <div id="editModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 10px; padding: 25px; max-width: 550px; width: 90%; margin: auto; position: relative; top: 50%; transform: translateY(-50%); max-height: 90vh; overflow-y: auto;">
            <h3 style="margin: 0 0 20px 0; font-size: 16px; font-weight: 600;"><?php echo e(t('shadow-saas.edit_modal_title')); ?></h3>
            <form method="POST" id="editForm">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="action" value="edit_entry">
                <input type="hidden" name="edit_id" id="editId">
                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_vendor_name')); ?> *</label>
                    <input type="text" name="edit_vendor_name" id="editVendorName" required style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_domain')); ?></label>
                    <input type="text" name="edit_vendor_domain" id="editVendorDomain" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_description')); ?></label>
                    <textarea name="edit_description" id="editDescription" rows="3" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; resize: vertical;"></textarea>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_risk_score')); ?></label>
                        <input type="number" name="edit_risk_score" id="editRiskScore" min="1" max="5" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_risk_type')); ?></label>
                        <input type="text" name="edit_risk_type" id="editRiskType" placeholder="<?php echo e(t('shadow-saas.risk_type_placeholder')); ?>" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                    </div>
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_rm')); ?></label>
                    <input type="text" name="edit_relationship_manager" id="editRm" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_num_users')); ?></label>
                    <input type="number" name="edit_number_of_users" id="editUsers" min="0" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_app_category')); ?></label>
                    <input type="text" name="edit_application_category" id="editCategory" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_breaches')); ?></label>
                    <input type="number" name="edit_breaches_in_three_years" id="editBreaches" min="0" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_download_bytes')); ?></label>
                        <input type="number" name="edit_downloadbytes" id="editDl" min="0" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_upload_bytes')); ?></label>
                        <input type="number" name="edit_uploadbytes" id="editUl" min="0" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px;">
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_file_sharing')); ?></label>
                        <select name="edit_filesharing" id="editFs" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                            <option value="">—</option>
                            <option value="Yes"><?php echo e(t('shadow-saas.opt_yes')); ?></option>
                            <option value="No"><?php echo e(t('shadow-saas.opt_no')); ?></option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_mfa_support')); ?></label>
                        <select name="edit_mfasupport" id="editMfa" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                            <option value="">—</option>
                            <option value="Yes"><?php echo e(t('shadow-saas.opt_yes')); ?></option>
                            <option value="No"><?php echo e(t('shadow-saas.opt_no')); ?></option>
                        </select>
                    </div>
                </div>
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" id="editCancelBtn" class="btn-sm btn-secondary" style="padding: 8px 16px;"><?php echo e(t('shadow-saas.btn_cancel')); ?></button>
                    <button type="submit" class="btn-sm btn-primary" style="padding: 8px 16px;"><?php echo e(t('shadow-saas.btn_save')); ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Modal -->
    <div id="addModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 10px; padding: 25px; max-width: 550px; width: 90%; margin: auto; position: relative; top: 50%; transform: translateY(-50%); max-height: 90vh; overflow-y: auto;">
            <h3 style="margin: 0 0 20px 0; font-size: 16px; font-weight: 600;"><?php echo e(t('shadow-saas.add_modal_title')); ?></h3>
            <form method="POST" id="addForm">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="action" value="add_entry">
                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_vendor_name')); ?> *</label>
                    <input type="text" name="add_vendor_name" required style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_domain')); ?></label>
                    <input type="text" name="add_vendor_domain" placeholder="<?php echo e(t('shadow-saas.placeholder_domain_example')); ?>" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_description')); ?></label>
                    <textarea name="add_description" rows="3" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; resize: vertical;"></textarea>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.add_label_risk_score')); ?></label>
                        <input type="number" name="add_risk_score" min="1" max="5" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_risk_type')); ?></label>
                        <input type="text" name="add_risk_type" placeholder="<?php echo e(t('shadow-saas.add_risk_type_placeholder')); ?>" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                    </div>
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_rm')); ?></label>
                    <input type="text" name="add_relationship_manager" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_num_users')); ?></label>
                    <input type="number" name="add_number_of_users" min="0" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_app_category')); ?></label>
                    <input type="text" name="add_application_category" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_breaches')); ?></label>
                    <input type="number" name="add_breaches_in_three_years" min="0" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_download_bytes')); ?></label>
                        <input type="number" name="add_downloadbytes" min="0" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_upload_bytes')); ?></label>
                        <input type="number" name="add_uploadbytes" min="0" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px;">
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_file_sharing')); ?></label>
                        <select name="add_filesharing" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                            <option value="">—</option>
                            <option value="Yes"><?php echo e(t('shadow-saas.opt_yes')); ?></option>
                            <option value="No"><?php echo e(t('shadow-saas.opt_no')); ?></option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('shadow-saas.label_mfa_support')); ?></label>
                        <select name="add_mfasupport" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                            <option value="">—</option>
                            <option value="Yes"><?php echo e(t('shadow-saas.opt_yes')); ?></option>
                            <option value="No"><?php echo e(t('shadow-saas.opt_no')); ?></option>
                        </select>
                    </div>
                </div>
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" id="addCancelBtn" class="btn-sm btn-secondary" style="padding: 8px 16px;"><?php echo e(t('shadow-saas.btn_cancel')); ?></button>
                    <button type="submit" class="btn-sm btn-success" style="padding: 8px 16px;"><?php echo e(t('shadow-saas.btn_add_entry')); ?></button>
                </div>
            </form>
        </div>
    </div>

