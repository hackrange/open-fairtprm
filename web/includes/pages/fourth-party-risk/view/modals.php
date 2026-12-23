<?php /*
   fourth-party-risk.php: Mass waive, bulk assign and subprocessor vendor-selector modals. Included in place; runs in
   the page's scope.
*/ ?>
        <?php if (!$fprReadOnly): ?>
        <!-- Waive one CVE, or remove its waiver -->
        <div id="cveWaiveModal" role="dialog" aria-modal="true" aria-labelledby="cveWaiveTitle" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
            <div style="background: white; border-radius: 12px; width: 95%; max-width: 560px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.25);">
                <div style="padding: 20px 24px; border-bottom: 1px solid #e5e7eb;">
                    <h3 id="cveWaiveTitle" style="margin: 0; font-size: 18px; color: #1f2937;"></h3>
                </div>
                <div style="padding: 24px;">
                    <p id="cveWaiveText" style="margin: 0 0 16px; font-size: 13px; color: #374151;"></p>
                    <div id="cveWaiveReasonRow">
                        <label for="cveWaiveReason" style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('fourth-party-risk.label_reason_required')); ?></label>
                        <input type="text" id="cveWaiveReason" maxlength="1000" placeholder="<?php echo e(t('fourth-party-risk.mass_waive_reason_placeholder')); ?>" style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box;">
                    </div>
                    <p id="cveWaiveError" role="alert" style="display: none; margin: 8px 0 0; font-size: 13px; color: #991b1b;"></p>
                </div>
                <div style="padding: 16px 24px; border-top: 1px solid #e5e7eb; display: flex; justify-content: flex-end; gap: 10px; background: #f9fafb; border-radius: 0 0 12px 12px;">
                    <button type="button" id="cveWaiveCancel" style="padding: 10px 20px; background: white; color: #374151; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; cursor: pointer;"><?php echo e(t('fourth-party-risk.cancel')); ?></button>
                    <button type="button" id="cveWaiveConfirm" style="padding: 10px 20px; background: #7c3aed; color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer;"></button>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Mass Waive CVEs Modal -->
        <div id="massWaiveModal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
            <div style="background: white; border-radius: 12px; width: 95%; max-width: 560px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.25);">
                <div style="padding: 20px 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="margin: 0; font-size: 18px; color: #1f2937;"><?php echo e(t('fourth-party-risk.mass_waive_cves')); ?></h3>
                    <button type="button" id="massWaiveClose" style="background: none; border: none; font-size: 24px; color: #9ca3af; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
                </div>
                <form method="post" action="?mode=cve<?php echo !empty($searchQuery) ? '&q=' . urlencode($searchQuery) : ''; ?>">
                    <input type="hidden" name="action" value="mass_waive_cves">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="vendor_id" id="massWaiveVendorId" value="">
                    <div style="padding: 24px;">
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('fourth-party-risk.label_vendor')); ?></label>
                            <div style="position: relative;">
                                <input type="text" id="massWaiveVendorSearch" placeholder="<?php echo e(t('fourth-party-risk.mass_waive_vendor_search_placeholder')); ?>" autocomplete="off" style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box;">
                                <div id="massWaiveVendorDropdown" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #d1d5db; border-top: none; border-radius: 0 0 8px 8px; max-height: 200px; overflow-y: auto; z-index: 10; box-shadow: 0 4px 12px rgba(0,0,0,0.1);"></div>
                            </div>
                            <div id="massWaiveVendorSelected" style="display: none; margin-top: 8px; padding: 8px 12px; background: #f0fdf4; border: 1px solid #86efac; border-radius: 6px; font-size: 13px; color: #166534;">
                                <span id="massWaiveVendorLabel"></span>
                                <button type="button" id="massWaiveVendorClear" style="float: right; background: none; border: none; color: #991b1b; cursor: pointer; font-size: 12px; padding: 0;"><?php echo e(t('fourth-party-risk.clear')); ?></button>
                            </div>
                        </div>
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('fourth-party-risk.label_cve_ids')); ?></label>
                            <textarea name="cve_ids" id="massWaiveCveIds" rows="6" placeholder="Enter CVE IDs or wildcard prefixes, one per line:&#10;CVE-2024-38474&#10;CVE-2007-*&#10;CVE-2023-12345" style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; font-family: monospace; outline: none; resize: vertical; box-sizing: border-box;"></textarea>
                            <p style="margin: 4px 0 0; font-size: 11px; color: #9ca3af;"><?php echo e(t('fourth-party-risk.mass_waive_help')); ?></p>
                        </div>
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('fourth-party-risk.label_reason_required')); ?></label>
                            <input type="text" name="reason" required maxlength="1000" placeholder="<?php echo e(t('fourth-party-risk.mass_waive_reason_placeholder')); ?>" style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box;">
                        </div>
                    </div>
                    <div style="padding: 16px 24px; border-top: 1px solid #e5e7eb; display: flex; justify-content: flex-end; gap: 10px; background: #f9fafb; border-radius: 0 0 12px 12px;">
                        <button type="button" id="massWaiveCancel" style="padding: 10px 20px; background: white; color: #374151; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; cursor: pointer;"><?php echo e(t('fourth-party-risk.cancel')); ?></button>
                        <button type="submit" style="padding: 10px 20px; background: #7c3aed; color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer;"><?php echo e(t('fourth-party-risk.waive_cves_btn')); ?></button>
                    </div>
                </form>
            </div>
        </div>

        <?php if (!$isAuditor): ?>
        <!-- Bulk Assign Assessment Modal -->
        <div id="bulkAssessmentModal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
            <div style="background: white; border-radius: 12px; width: 95%; max-width: 560px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.25);">
                <div style="padding: 20px 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="margin: 0; font-size: 18px; color: #1f2937;"><?php echo e(t('fourth-party-risk.assign_assessment')); ?></h3>
                    <button type="button" id="bulkAssessmentClose" style="background: none; border: none; font-size: 24px; color: #9ca3af; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
                </div>
                <form method="post" action="?mode=<?php echo urlencode($searchMode ?: 'technology'); ?>&q=<?php echo urlencode($searchQuery); ?>">
                    <input type="hidden" name="action" value="bulk_assign_assessment">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="vendor_ids" id="bulkAssessmentVendorIds" value="[]">
                    <div style="padding: 24px;">
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('fourth-party-risk.label_selected_vendors')); ?></label>
                            <div id="bulkAssessmentVendorSummary" style="font-size: 13px; font-weight: 600; color: #1f2937; margin-bottom: 6px;"></div>
                            <div id="bulkAssessmentVendorList" style="max-height: 150px; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 8px; padding: 8px 12px; font-size: 12px; color: #374151; background: #f9fafb;"></div>
                        </div>
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('fourth-party-risk.label_assessment_template')); ?></label>
                            <select name="template_id" id="bulkAssessmentTemplate" required style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box; background: white;">
                                <option value=""><?php echo e(t('fourth-party-risk.select_template_option')); ?></option>
                                <?php
                                $templatesByCategory = [];
                                foreach ($assessmentTemplates as $t) {
                                    $cat = $t['category'] ?? 'other';
                                    $templatesByCategory[$cat][] = $t;
                                }
                                foreach ($templatesByCategory as $cat => $templates): ?>
                                <optgroup label="<?php echo e(ucwords(str_replace('_', ' ', $cat))); ?>">
                                    <?php foreach ($templates as $t): ?>
                                    <option value="<?php echo (int)$t['id']; ?>"><?php echo e($t['name']); ?> (<?php echo (int)$t['question_count']; ?> <?php echo e(t('fourth-party-risk.questions_label')); ?>)</option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('fourth-party-risk.label_expires_in')); ?></label>
                            <select name="expires_in_days" style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box; background: white;">
                                <option value="14"><?php echo e(t('fourth-party-risk.expires_14_days')); ?></option>
                                <option value="30" selected><?php echo e(t('fourth-party-risk.expires_30_days')); ?></option>
                                <option value="60"><?php echo e(t('fourth-party-risk.expires_60_days')); ?></option>
                                <option value="90"><?php echo e(t('fourth-party-risk.expires_90_days')); ?></option>
                            </select>
                        </div>
                        <div style="margin-bottom: 4px; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px 14px; background: #f9fafb;">
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 13px; font-weight: 600; color: #374151; margin: 0;">
                                <input type="checkbox" name="include_stakeholder" id="bulkIncludeStakeholder" value="1" checked style="width: 16px; height: 16px; cursor: pointer;">
                                <?php echo e(t('fourth-party-risk.label_include_stakeholder')); ?>
                            </label>
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 13px; font-weight: 600; color: #374151; margin: 8px 0 0;">
                                <input type="checkbox" name="include_alternates" id="bulkIncludeAlternates" value="1" style="width: 16px; height: 16px; cursor: pointer;">
                                <?php echo e(t('fourth-party-risk.label_include_alternates')); ?>
                            </label>
                            <div id="bulkStakeholderNoteWrap" style="margin-top: 10px;">
                                <label for="bulkStakeholderNote" style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('fourth-party-risk.label_for_the_stakeholder')); ?></label>
                                <textarea name="stakeholder_note" id="bulkStakeholderNote" rows="5" maxlength="<?php echo (int)VendorAssessmentService::STAKEHOLDER_NOTE_MAX; ?>" style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; box-sizing: border-box; font-family: inherit; resize: vertical;"><?php echo e(VendorAssessmentService::defaultStakeholderNote()); ?></textarea>
                                <div style="font-size: 12px; color: #6b7280; margin-top: 4px;"><?php echo e(t('fourth-party-risk.help_for_the_stakeholder')); ?></div>
                            </div>
                        </div>
                    </div>
                    <div style="padding: 16px 24px; border-top: 1px solid #e5e7eb; display: flex; justify-content: flex-end; gap: 10px; background: #f9fafb; border-radius: 0 0 12px 12px;">
                        <button type="button" id="bulkAssessmentCancel" style="padding: 10px 20px; background: white; color: #374151; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; cursor: pointer;"><?php echo e(t('fourth-party-risk.cancel')); ?></button>
                        <button type="submit" id="bulkAssessmentSubmit" style="padding: 10px 20px; background: var(--theme-button-color); color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer;"><?php echo e(t('fourth-party-risk.assign_assessment')); ?></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Subprocessor "Send Assessment" vendor selector -->
        <div id="spVendorSelectModal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
            <div style="background: white; border-radius: 12px; width: 95%; max-width: 560px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.25);">
                <div style="padding: 20px 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="margin: 0; font-size: 18px; color: #1f2937;"><?php echo e(t('fourth-party-risk.send_assessment')); ?></h3>
                    <button type="button" id="spVendorSelectClose" style="background: none; border: none; font-size: 24px; color: #9ca3af; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
                </div>
                <div style="padding: 24px;">
                    <p style="margin: 0 0 6px 0; font-size: 13px; color: #6b7280;"><?php echo e(t('fourth-party-risk.select_vendors_to_assess')); ?></p>
                    <div id="spVendorSelectSubName" style="font-size: 14px; font-weight: 700; color: #1f2937; margin-bottom: 14px;"></div>
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 13px; font-weight: 600; color: #374151; margin: 0 0 8px 0; user-select: none;">
                        <input type="checkbox" id="spVendorSelectAll" style="width: 16px; height: 16px; cursor: pointer;">
                        <?php echo e(t('fourth-party-risk.select_all_visible')); ?>
                    </label>
                    <div id="spVendorSelectList" style="max-height: 260px; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 8px; padding: 8px 12px; background: #f9fafb;"></div>
                </div>
                <div style="padding: 16px 24px; border-top: 1px solid #e5e7eb; display: flex; justify-content: flex-end; gap: 10px; background: #f9fafb; border-radius: 0 0 12px 12px;">
                    <button type="button" id="spVendorSelectCancel" style="padding: 10px 20px; background: white; color: #374151; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; cursor: pointer;"><?php echo e(t('fourth-party-risk.cancel')); ?></button>
                    <button type="button" id="spVendorSelectContinue" disabled style="padding: 10px 20px; background: var(--theme-button-color); color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; opacity: 0.5;"><?php echo e(t('fourth-party-risk.assign_assessment')); ?> (<span id="spVendorSelectCount">0</span>)</button>
                </div>
            </div>
        </div>
        <?php endif; ?>
