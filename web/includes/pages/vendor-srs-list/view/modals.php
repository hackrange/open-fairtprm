<?php /*
   vendor-srs-list.php: Add case and AI risk register modals. Included in place; runs in the page's scope.
*/ ?>
            <?php if ($isAdmin || $isCyberTPRM): ?>
            <!-- Add Case Modal -->
            <div id="addCaseModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center;">
                <div style="background: white; padding: 30px; border-radius: 8px; max-width: 550px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.3); max-height: 90vh; overflow-y: auto;">
                    <h3 style="margin: 0 0 5px 0; color: #333; font-size: 20px;"><?php echo e(t('vendor-srs-list.create_case')); ?></h3>
                    <div id="addCaseVendorLabel" style="margin-bottom: 20px; font-size: 13px; color: #666;"></div>
                    <form method="POST" action="vendor-srs-list.php" id="addCaseForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="add_case" value="1">
                        <input type="hidden" name="case_vendor_id" id="addCaseVendorId" value="">
                        <input type="hidden" name="case_assigned_to" id="addCaseAssignedTo" value="">

                        <div style="margin-bottom: 16px;">
                            <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-srs-list.case_title')); ?> <span style="color: #dc3545;">*</span></label>
                            <input type="text" name="case_title" id="addCaseTitle" required placeholder="<?php echo e(t('vendor-srs-list.case_title_placeholder')); ?>" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                        </div>

                        <div style="margin-bottom: 16px;">
                            <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-srs-list.case_description')); ?></label>
                            <textarea name="case_description" id="addCaseDescription" rows="3" placeholder="<?php echo e(t('vendor-srs-list.case_description_placeholder')); ?>" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; font-family: inherit; resize: vertical; box-sizing: border-box;"></textarea>
                        </div>

                        <div style="margin-bottom: 16px;">
                            <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-srs-list.due_date')); ?></label>
                            <input type="date" name="case_due_date" id="addCaseDueDate" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                        </div>

                        <div style="margin-bottom: 16px;">
                            <label style="display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-srs-list.assign_to')); ?></label>
                            <div class="autocomplete-wrapper" style="position: relative;">
                                <input type="text" id="addCaseAssigneeInput" placeholder="<?php echo e(t('vendor-srs-list.assignee_placeholder')); ?>" autocomplete="off" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                                <div id="addCaseAssigneeSuggestions" class="autocomplete-suggestions" style="display: none;"></div>
                            </div>
                            <div style="font-size: 11px; color: #999; margin-top: 4px;"><?php echo e(t('vendor-srs-list.assignee_hint')); ?></div>
                        </div>

                        <div style="display: flex; gap: 10px; justify-content: flex-end;">
                            <button type="button" id="addCaseCancelBtn" style="padding: 10px 20px; border: 1px solid #d1d5db; background: white; color: #666; border-radius: 6px; cursor: pointer; font-size: 13px;"><?php echo e(t('vendor-srs-list.cancel')); ?></button>
                            <button type="submit" style="padding: 10px 20px; border: none; background: var(--theme-button-color, #35a0a3); color: white; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 500;"><?php echo e(t('vendor-srs-list.create_case')); ?></button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($isAdmin || $isCyberTPRM || $acl->hasGroup('cyber_grc')): ?>
            <!-- AI Risk Register Modal (does not close on backdrop click) -->
            <div id="aiRiskModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10001; align-items: center; justify-content: center;">
                <div style="background: white; padding: 28px 32px; border-radius: 8px; max-width: 720px; width: 92%; box-shadow: 0 4px 24px rgba(0,0,0,0.3); max-height: 92vh; overflow-y: auto;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 6px;">
                        <h3 id="aiRiskModalTitle" style="margin: 0; color: #333; font-size: 20px;"><?php echo e(t('vendor-srs-list.ai_modal_title')); ?></h3>
                        <button type="button" id="aiRiskCloseX" aria-label="<?php echo e(t('vendor-srs-list.close')); ?>" style="background: none; border: none; font-size: 22px; color: #9ca3af; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
                    </div>
                    <div id="aiRiskVendorLabel" style="margin-bottom: 18px; font-size: 13px; color: #666;"></div>
                    <form method="POST" action="vendor-srs-list.php" id="aiRiskForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="create_ai_risk" id="aiRiskActionCreate" value="1">
                        <input type="hidden" name="update_ai_risk" id="aiRiskActionUpdate" value="" disabled>
                        <input type="hidden" name="ai_risk_vendor_id" id="aiRiskVendorId" value="">
                        <input type="hidden" name="ai_risk_id" id="aiRiskId" value="">
                        <input type="hidden" name="ai_risk_owner_id" id="aiRiskOwnerId" value="">

                        <div style="margin-bottom: 14px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-srs-list.risk_title')); ?> <span style="color: #dc3545;">*</span></label>
                            <input type="text" name="ai_risk_title" id="aiRiskTitle" required style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box; background: #f9fafb;">
                        </div>

                        <div style="margin-bottom: 14px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-srs-list.description')); ?></label>
                            <textarea name="ai_risk_description" id="aiRiskDescription" rows="2" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; font-family: inherit; resize: vertical; box-sizing: border-box;"></textarea>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-srs-list.category')); ?></label>
                                <select name="ai_risk_category" id="aiRiskCategory" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                                    <option value="strategic"><?php echo e(t('vendor-srs-list.cat_strategic')); ?></option>
                                    <option value="operational"><?php echo e(t('vendor-srs-list.cat_operational')); ?></option>
                                    <option value="financial"><?php echo e(t('vendor-srs-list.cat_financial')); ?></option>
                                    <option value="compliance"><?php echo e(t('vendor-srs-list.cat_compliance')); ?></option>
                                    <option value="reputational"><?php echo e(t('vendor-srs-list.cat_reputational')); ?></option>
                                    <option value="technology" selected><?php echo e(t('vendor-srs-list.cat_technology')); ?></option>
                                    <option value="third_party"><?php echo e(t('vendor-srs-list.cat_third_party')); ?></option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-srs-list.risk_owner')); ?></label>
                                <div style="position: relative;">
                                    <input type="text" id="aiRiskOwnerInput" placeholder="<?php echo e(t('vendor-srs-list.risk_owner_placeholder')); ?>" autocomplete="off" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                                    <div id="aiRiskOwnerSuggestions" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #d1d5db; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); max-height: 220px; overflow-y: auto; z-index: 10; margin-top: 2px;"></div>
                                </div>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-srs-list.status')); ?></label>
                                <select name="ai_risk_status" id="aiRiskStatus" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                                    <option value="identified"><?php echo e(t('vendor-srs-list.st_identified')); ?></option>
                                    <option value="assessing"><?php echo e(t('vendor-srs-list.st_assessing')); ?></option>
                                    <option value="treating"><?php echo e(t('vendor-srs-list.st_treating')); ?></option>
                                    <option value="monitoring"><?php echo e(t('vendor-srs-list.st_monitoring')); ?></option>
                                    <option value="closed"><?php echo e(t('vendor-srs-list.st_closed')); ?></option>
                                </select>
                            </div>
                        </div>

                        <h4 style="font-size: 13px; color: #555; margin: 16px 0 8px; border-top: 1px solid #e5e7eb; padding-top: 14px;"><?php echo e(t('vendor-srs-list.risk_assessment')); ?></h4>
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-srs-list.likelihood')); ?></label>
                                <select name="ai_risk_likelihood" id="aiRiskLikelihood" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                                    <option value="rare"><?php echo e(t('vendor-srs-list.lk_rare')); ?></option>
                                    <option value="unlikely"><?php echo e(t('vendor-srs-list.lk_unlikely')); ?></option>
                                    <option value="possible" selected><?php echo e(t('vendor-srs-list.lk_possible')); ?></option>
                                    <option value="likely"><?php echo e(t('vendor-srs-list.lk_likely')); ?></option>
                                    <option value="almost_certain"><?php echo e(t('vendor-srs-list.lk_almost_certain')); ?></option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-srs-list.impact')); ?></label>
                                <select name="ai_risk_impact" id="aiRiskImpact" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                                    <option value="insignificant"><?php echo e(t('vendor-srs-list.im_insignificant')); ?></option>
                                    <option value="minor"><?php echo e(t('vendor-srs-list.im_minor')); ?></option>
                                    <option value="moderate" selected><?php echo e(t('vendor-srs-list.im_moderate')); ?></option>
                                    <option value="major"><?php echo e(t('vendor-srs-list.im_major')); ?></option>
                                    <option value="catastrophic"><?php echo e(t('vendor-srs-list.im_catastrophic')); ?></option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-srs-list.residual_score')); ?></label>
                                <input type="number" name="ai_risk_residual" id="aiRiskResidual" min="0" max="25" step="0.01" placeholder="<?php echo e(t('vendor-srs-list.auto')); ?>" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                            </div>
                        </div>

                        <h4 style="font-size: 13px; color: #555; margin: 16px 0 8px; border-top: 1px solid #e5e7eb; padding-top: 14px;"><?php echo e(t('vendor-srs-list.treatment')); ?></h4>
                        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 12px; margin-bottom: 14px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-srs-list.treatment_strategy')); ?></label>
                                <select name="ai_risk_treatment" id="aiRiskTreatment" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                                    <option value="accept"><?php echo e(t('vendor-srs-list.tr_accept')); ?></option>
                                    <option value="mitigate" selected><?php echo e(t('vendor-srs-list.tr_mitigate')); ?></option>
                                    <option value="transfer"><?php echo e(t('vendor-srs-list.tr_transfer')); ?></option>
                                    <option value="avoid"><?php echo e(t('vendor-srs-list.tr_avoid')); ?></option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-srs-list.treatment_plan')); ?></label>
                                <textarea name="ai_risk_treatment_plan" id="aiRiskTreatmentPlan" rows="2" style="width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; font-family: inherit; resize: vertical; box-sizing: border-box;"></textarea>
                            </div>
                        </div>

                        <div style="margin-bottom: 14px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-srs-list.mitigating_controls')); ?></label>
                            <select name="ai_risk_control_ids[]" id="aiRiskControls" multiple style="width: 100%; min-height: 110px; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 12px; box-sizing: border-box;">
                                <?php foreach ($aiAllControls as $ac): ?>
                                <option value="<?php echo (int)$ac['id']; ?>"><?php echo e($ac['control_ref']); ?> - <?php echo e($ac['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div style="font-size: 11px; color: #9ca3af; margin-top: 3px;"><?php echo e(t('vendor-srs-list.multiselect_hint')); ?></div>
                        </div>

                        <div style="margin-bottom: 18px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 500; font-size: 13px; color: #333;"><?php echo e(t('vendor-srs-list.next_review_date')); ?></label>
                            <input type="date" name="ai_risk_review_date" id="aiRiskReviewDate" style="width: 200px; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; box-sizing: border-box;">
                        </div>

                        <div style="display: flex; gap: 10px; justify-content: flex-end; border-top: 1px solid #e5e7eb; padding-top: 16px;">
                            <button type="button" id="aiRiskCancelBtn" style="padding: 10px 20px; border: 1px solid #d1d5db; background: white; color: #666; border-radius: 6px; cursor: pointer; font-size: 13px;"><?php echo e(t('vendor-srs-list.cancel')); ?></button>
                            <button type="submit" id="aiRiskSubmitBtn" style="padding: 10px 22px; border: none; background: #6d28d9; color: white; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 500;"><?php echo e(t('vendor-srs-list.create_risk')); ?></button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>
