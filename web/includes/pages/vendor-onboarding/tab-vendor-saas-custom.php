<?php // vendor-onboarding: tier card and admin actions, SaaS Data and Custom Data tabs. ?>
                    <?php [$addlInfo, $tierLog] = splitTierLog(getFieldValue($request, 'additional_information')); ?>
                    <?php if ($tierLog !== ''): ?>
                    <!-- Tier Justification Card (full-width): the log every tier change appends -->
                    <div class="vendor-card vendor-card-full" id="tierJustificationCard">
                        <div class="vendor-card-header"><?php echo e(t('vendor-onboarding.card_tier_justification')); ?></div>
                        <div class="vendor-card-body">
                            <div style="font-size: 13px; color: #333; line-height: 1.6;"><?php echo nl2br(e($tierLog)); ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                    <!-- Additional Information Card (full-width) -->
                    <div class="vendor-card vendor-card-full" id="additionalInfoCard">
                        <div class="vendor-card-header"><?php echo e(t('vendor-onboarding.card_additional_information')); ?></div>
                        <div class="vendor-card-body">
                            <div<?php echo $canEditTier ? ' class="vendor-field-display"' : ''; ?>>
                                <?php if ($addlInfo !== ''): ?>
                                    <div style="font-size: 13px; color: #333; line-height: 1.6;"><?php echo nl2br(e($addlInfo)); ?></div>
                                <?php else: ?>
                                    <span class="vendor-field-value empty"><?php echo e(t('vendor-onboarding.not_provided')); ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ($canEditTier): ?>
                            <div class="vendor-field-edit" style="display:none;">
                                <textarea name="additional_information" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;font-size:13px;font-family:inherit;" rows="4"><?php echo e($addlInfo); ?></textarea>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if ($canEdit || $canEditProcurementFields): ?>
                <div id="editActions" style="display:none; margin: 15px 0; gap: 10px;">
                    <button type="submit" class="btn" style="background: var(--theme-header-color); color: white; padding: 8px 20px;" id="saveFieldsBtn"><?php echo e(t('vendor-onboarding.btn_save_changes')); ?></button>
                    <button type="button" class="btn btn-outline" style="padding: 8px 20px;" id="cancelEditBtn"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></button>
                </div>
                </form>
                <?php endif; ?>

                <?php if (!empty($ccpaModuleOn) && $canEditTier && $editMode): ?>
                <form id="ccpaFlagForm" method="POST" action="vendor-onboarding.php?id=<?php echo (int)$requestId; ?>&amp;tab=vendor" style="display:none;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="update_ccpa_flag" value="1">
                </form>
                <?php endif; ?>

                <?php // Separate form for the "Force AI Review" action, kept OUTSIDE vendorFieldsForm
                      // so it never nests (which would orphan the Save Changes button above). The
                      // Force AI Review button (in the Vendor Information card) targets this via form=. ?>
                <?php if ($canApprove && $editMode && ($request['vendor_use_ai'] ?? '') === 'yes' && ($request['status'] ?? '') !== 'ai_review'): ?>
                <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>" id="forceAiReviewForm" style="display:none;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="force_ai_review">
                </form>
                <?php endif; ?>

                <div style="margin-bottom: 10px;">
                    <a href="vendor-onboarding-list.php" class="btn btn-outline"><?php echo e(t('vendor-onboarding.btn_back_to_list')); ?></a>
                </div>


                <?php
                // Check if user can create FAIR analysis from this onboarding
                $canCreateFairAnalysis = canUseFair() && $acl->hasGroup(['administrator', 'cyber_tprm', 'legal']);
                ?>

                <?php if ($editMode && $canCreateFairAnalysis && in_array($request['status'], ['draft', 'submitted', 'in_review', 'approved'])): ?>
                <!-- FAIR Analysis Action -->
                <div style="margin-top: 20px; padding: 15px; background: #e7f3ff; border: 1px solid #b8daff; border-radius: 4px;">
                    <strong style="color: #004085;"><?php echo e(t('vendor-onboarding.risk_assessment_label')); ?></strong>
                    <div style="margin-top: 10px;">
                        <a href="fair-analysis.php?from_onboarding=<?php echo $requestId; ?>" class="btn btn-primary">
                            <?php echo e(t('vendor-onboarding.start_fair_analysis')); ?>
                        </a>
                        <small style="display: block; margin-top: 8px; color: #666;">
                            <?php echo e(t('vendor-onboarding.fair_analysis_hint')); ?>
                        </small>
                    </div>
                </div>
                <?php endif; ?>


                <?php if ($editMode && $canEditTier && !empty($request['vendor_domain'])): ?>
                <!-- SRS Security Rating -->
                <div style="margin-top: 20px; padding: 15px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 4px;">
                    <strong style="color: #166534;"><?php echo e(t('vendor-onboarding.srs_label')); ?></strong>
                    <div style="margin-top: 10px;">
                        <a href="vendor-srs-details.php?id=<?php echo $requestId; ?>" class="btn" style="background: #166534; color: white;">
                            <?php echo e(t('vendor-onboarding.view_srs_details')); ?>
                        </a>
                        <?php if (!empty($request['current_srs_score'])): ?>
                            <span style="margin-left: 15px; color: #333;">
                                <?php echo e($upguardDisplayName); ?>: <strong><?php echo intval($request['current_srs_score']); ?></strong>
                                (<span style="font-weight: 600;"><?php echo $srsService->calculateGrade(intval($request['current_srs_score'])); ?></span>)
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($request['current_shodan_score'])): ?>
                            <span style="margin-left: 15px; color: #333;">
                                <?php echo e($shodanDisplayName); ?>: <strong><?php echo intval($request['current_shodan_score']); ?></strong>
                                (<span style="font-weight: 600;"><?php echo $shodanService->calculateGrade(intval($request['current_shodan_score'])); ?></span>)
                            </span>
                        <?php endif; ?>
                        <small style="display: block; margin-top: 8px; color: #666;">
                            <?php echo e(t('vendor-onboarding.srs_hint')); ?>
                        </small>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($editMode && (($canEdit && $request['status'] === 'draft') || ($canDeactivate && $request['status'] !== 'inactive')
                          || $canDelete || $canApprove || $canEditTier)): ?>
                <!-- Administrative actions -->
                <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px;">
                    <strong style="color: #333;"><?php echo e(t('vendor-onboarding.admin_actions_label')); ?></strong>
                    <div style="margin-top: 10px; display: flex; gap: 10px; flex-wrap: wrap;">
                        <?php if ($canEdit && $request['status'] === 'draft'): ?>
                        <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="action" value="submit_for_review">
                            <button type="submit" class="btn btn-primary" data-confirm="<?php echo e(t('vendor-onboarding.confirm_submit_review')); ?>">
                                <?php echo e(t('vendor-onboarding.btn_submit_review')); ?>
                            </button>
                        </form>
                        <?php endif; ?>
                        <?php if ($canEditTier): ?>
                        <button type="button" class="btn" style="background: <?php echo empty($request['vendor_tier']) ? '#dc2626' : '#f59e0b'; ?>; color: white;" data-action="openTierModal">
                            <?php echo empty($request['vendor_tier']) ? t('vendor-onboarding.tier_label') : t('vendor-onboarding.btn_re_tier'); ?>
                        </button>
                        <?php endif; ?>
                        <?php if ($canApprove && VendorStatus::canSet((string)$request['status'], 'in_review')): ?>
                        <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="action" value="set_in_review">
                            <button type="submit" class="btn" style="background: #6f42c1; color: white;" data-confirm="<?php echo e(t('vendor-onboarding.confirm_mark_in_review')); ?>">
                                <?php echo e(t('vendor-onboarding.btn_mark_in_review')); ?>
                            </button>
                        </form>
                        <?php endif; ?>
                        <?php if ($canApprove && VendorStatus::canSet((string)$request['status'], 'approved')): ?>
                        <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="action" value="set_approved">
                            <button type="submit" class="btn" style="background: #28a745; color: white;" data-confirm="<?php echo e(t('vendor-onboarding.confirm_approve')); ?>">
                                <?php echo e(t('vendor-onboarding.btn_mark_approved')); ?>
                            </button>
                        </form>
                        <?php endif; ?>
                        <?php if ($canApprove && VendorStatus::canSet((string)$request['status'], 'rejected')): ?>
                        <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="action" value="set_rejected">
                            <button type="submit" id="rejectVendorBtn" class="btn btn-danger" data-confirm="<?php echo e(t('vendor-onboarding.confirm_reject', $request['vendor_name'] ?: '-')); ?>">
                                <?php echo e(t('vendor-onboarding.btn_reject')); ?>
                            </button>
                        </form>
                        <?php endif; ?>
                        <?php if ($canApprove && $request['status'] === 'inactive'): ?>
                        <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="action" value="set_draft">
                            <button type="submit" class="btn" style="background: #f59e0b; color: white;" data-confirm="<?php echo e(t('vendor-onboarding.confirm_back_to_draft')); ?>">
                                <?php echo e(t('vendor-onboarding.btn_mark_draft')); ?>
                            </button>
                        </form>
                        <?php endif; ?>
                        <?php if ($canDeactivate && $request['status'] !== 'inactive'): ?>
                        <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="action" value="deactivate">
                            <button type="submit" class="btn btn-danger" data-confirm="<?php echo e(t('vendor-onboarding.confirm_deactivate')); ?>">
                                <?php echo e(t('vendor-onboarding.btn_mark_inactive')); ?>
                            </button>
                        </form>
                        <?php endif; ?>
                        <?php if ($canDelete): ?>
                        <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" class="btn btn-danger" data-confirm="<?php echo e(t('vendor-onboarding.confirm_delete')); ?>">
                                <?php echo e(t('vendor-onboarding.btn_delete_permanently')); ?>
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                </div><!-- /vendorTabContent_vendor -->


                <?php if ($tabAllowed['saas_data']): ?>
                <!-- Tab: SaaS Data (Grip telemetry) -->
                <div id="vendorTabContent_saas_data" style="<?php echo $activeTab !== 'saas_data' ? 'display: none;' : ''; ?>">
                    <?php
                    // Display helper: scalar/array → escaped string or an em-dash.
                    $gripShow = function ($v) {
                        if ($v === null || $v === '' || $v === []) return '<span style="color:#9ca3af;">&mdash;</span>';
                        if (is_array($v)) $v = implode(', ', $v);
                        return e((string)$v);
                    };
                    $gripDate = function ($v) {
                        if (empty($v)) return '<span style="color:#9ca3af;">&mdash;</span>';
                        $ts = strtotime((string)$v);
                        return e($ts ? date('M j, Y', $ts) : (string)$v);
                    };
                    // Round SecurityScorecard badge (A/B/C/D/F), matching shadow-saas.php /
                    // vendor-srs-list.php. Grip exposes only a letter grade, no number.
                    $gripSscBadge = function ($rating) {
                        $r = strtoupper(trim((string)$rating));
                        if (!in_array($r, ['A', 'B', 'C', 'D', 'F'], true)) {
                            return '<span style="color:#9ca3af;">&mdash;</span>';
                        }
                        $map = ['A' => ['#dcfce7', '#166534'], 'B' => ['#d1fae5', '#065f46'], 'C' => ['#fef3c7', '#92400e'], 'D' => ['#ffedd5', '#9a3412'], 'F' => ['#fee2e2', '#991b1b']];
                        [$bg, $fg] = $map[$r];
                        return '<span title="SecurityScorecard rating ' . $r . '" style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;font-weight:700;font-size:11px;background:' . $bg . ';color:' . $fg . ';">' . $r . '</span>';
                    };
                    $rowStyle  = 'display:flex; justify-content:space-between; gap:16px; padding:10px 0; border-bottom:1px solid #f1f3f5;';
                    $lblStyle  = 'color:#6b7280; font-size:13px; font-weight:500;';
                    $valStyle  = 'color:#111827; font-size:13px; font-weight:600; text-align:right; word-break:break-word;';
                    $cardStyle = 'flex:1 1 320px; min-width:280px; background:white; border:1px solid #e5e7eb; border-radius:8px; padding:25px;';
                    $hdrStyle  = 'margin:0 0 16px; font-size:15px; font-weight:600; color:var(--theme-header-color); display:flex; align-items:center; gap:8px;';
                    ?>
                    <?php if ($vendorPrivacyReview || $canRequestPrivacyReview): $vpReview = $vendorPrivacyReview; ?>
                    <style nonce="<?php echo cspNonce(); ?>"><?php echo vendorPrivacyCss(); ?></style>
                    <div id="vendor-privacy-card" style="<?php echo $cardStyle; ?> margin-bottom:20px;">
                        <h3 style="<?php echo $hdrStyle; ?>"><?php echo e(t('vendor-privacy.heading')); ?></h3>
                        <?php if ($vendorPrivacyReview): ?>
                            <?php include APP_ROOT . '/includes/partials/vendor-privacy-review.php'; ?>
                        <?php else: ?>
                            <div class="vp-panel"><div class="vp-meta"><?php echo e(t('vendor-privacy.not_reviewed')); ?></div></div>
                        <?php endif; ?>
                        <?php if ($canRequestPrivacyReview): ?>
                        <form method="POST" action="vendor-onboarding.php?id=<?php echo (int)$requestId; ?>&amp;tab=saas_data" style="margin-top:12px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="review_privacy_now" value="1">
                            <button type="submit" class="btn btn-secondary" id="vendor-privacy-review-btn" style="padding:7px 16px;font-size:13px;" data-confirm="<?php echo e(t('vendor-privacy.confirm_one')); ?>" <?php echo $vendorPrivacyQueued ? 'disabled' : ''; ?>><?php echo e(t('vendor-privacy.review_now')); ?></button>
                            <?php if ($vendorPrivacyQueued): ?><span class="vp-badge vp-Unknown" data-vp="queued"><?php echo e(t('vendor-privacy.queued_pill')); ?></span><?php endif; ?>
                        </form>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($gripSaasData)): ?>
                    <div style="display:flex; flex-wrap:wrap; gap:20px;">
                        <!-- App Info -->
                        <div style="<?php echo $cardStyle; ?>">
                            <h3 style="<?php echo $hdrStyle; ?>"><?php echo e(t('vendor-onboarding.grip_app_info')); ?></h3>
                            <div style="<?php echo $rowStyle; ?>">
                                <span style="<?php echo $lblStyle; ?>"><?php echo e(t('vendor-onboarding.grip_first_discovered')); ?></span>
                                <span style="<?php echo $valStyle; ?>"><?php echo $gripDate($gripSaasData['first_event_time'] ?? null); ?></span>
                            </div>
                            <div style="<?php echo $rowStyle; ?>">
                                <span style="<?php echo $lblStyle; ?>"><?php echo e(t('vendor-onboarding.grip_active_accounts')); ?></span>
                                <span style="<?php echo $valStyle; ?>">
                                    <?php
                                    if (isset($gripSaasData['number_of_users']) && $gripSaasData['number_of_users'] !== null) {
                                        $accCount = number_format((int)$gripSaasData['number_of_users']);
                                        $accGripId = (string)($gripSaasData['grip_id'] ?? '');
                                        if ($accGripId !== '') {
                                            echo '<a href="grip-saas-users.php?id=' . urlencode($accGripId) . '" target="_blank" rel="noopener" style="color:var(--theme-header-color); text-decoration:none;">' . e($accCount) . '</a>';
                                        } else {
                                            echo e($accCount);
                                        }
                                    } else {
                                        echo '<span style="color:#9ca3af;">&mdash;</span>';
                                    }
                                    ?>
                                </span>
                            </div>
                            <div style="<?php echo $rowStyle; ?>">
                                <span style="<?php echo $lblStyle; ?>"><?php echo e(t('vendor-onboarding.grip_last_known_usage')); ?></span>
                                <span style="<?php echo $valStyle; ?>"><?php echo $gripDate($gripSaasData['last_known_usage'] ?? null); ?></span>
                            </div>
                            <div style="<?php echo $rowStyle; ?> border-bottom:none;">
                                <span style="<?php echo $lblStyle; ?>"><?php echo e(t('vendor-onboarding.grip_app_classification')); ?></span>
                                <span style="<?php echo $valStyle; ?>"><?php echo $gripShow($gripSaasData['sanction_tag'] ?? null); ?></span>
                            </div>
                        </div>
                        <!-- Vendor Information -->
                        <div style="<?php echo $cardStyle; ?>">
                            <h3 style="<?php echo $hdrStyle; ?>"><?php echo e(t('vendor-onboarding.card_vendor_info')); ?></h3>
                            <div style="<?php echo $rowStyle; ?>">
                                <span style="<?php echo $lblStyle; ?>"><?php echo e(t('vendor-onboarding.grip_security_scorecard')); ?></span>
                                <span style="<?php echo $valStyle; ?> display:inline-flex; align-items:center; justify-content:flex-end;"><?php echo $gripSscBadge($request['security_scorecard_rating'] ?? null); ?></span>
                            </div>
                            <div style="<?php echo $rowStyle; ?>">
                                <span style="<?php echo $lblStyle; ?>"><?php echo e(t('vendor-onboarding.grip_category')); ?></span>
                                <span style="<?php echo $valStyle; ?>"><?php echo $gripShow($gripSaasData['category'] ?? null); ?></span>
                            </div>
                            <div style="<?php echo $rowStyle; ?>">
                                <span style="<?php echo $lblStyle; ?>"><?php echo e(t('vendor-onboarding.grip_ai_depth')); ?></span>
                                <span style="<?php echo $valStyle; ?>"><?php echo $gripShow($gripSaasData['ai_depth'] ?? null); ?></span>
                            </div>
                            <div style="<?php echo $rowStyle; ?>">
                                <span style="<?php echo $lblStyle; ?>"><?php echo e(t('vendor-onboarding.grip_compliance')); ?></span>
                                <span style="<?php echo $valStyle; ?>"><?php echo $gripShow($gripSaasData['compliances'] ?? null); ?></span>
                            </div>
                            <div style="<?php echo $rowStyle; ?>">
                                <span style="<?php echo $lblStyle; ?>"><?php echo e(t('vendor-onboarding.grip_saml_support')); ?></span>
                                <span style="<?php echo $valStyle; ?>"><?php echo $gripShow($gripSaasData['saml_supported'] ?? null); ?></span>
                            </div>
                            <div style="<?php echo $rowStyle; ?> border-bottom:none;">
                                <span style="<?php echo $lblStyle; ?>"><?php echo e(t('vendor-onboarding.grip_mfa_support')); ?></span>
                                <span style="<?php echo $valStyle; ?>"><?php echo $gripShow($gripSaasData['mfa_supported'] ?? null); ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div><!-- /vendorTabContent_saas_data -->
                <?php endif; ?>


                <?php if ($showVendorTabs && (!empty($customOnboardingData) || ($editMode && $requestId > 0))): ?>
                <!-- Tab: Custom Data -->
                <div id="vendorTabContent_custom_data" style="<?php echo $activeTab !== 'custom_data' ? 'display: none;' : ''; ?>">
                    <div style="background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 25px;">
                        <div style="margin-bottom: 20px;">
                            <h3 style="margin: 0 0 4px; font-size: 18px; font-weight: 600; color: #333;"><?php echo e(t('vendor-onboarding.tab_custom_data')); ?><?php if (!empty($request['vendor_name'])): ?> (<?php echo e($request['vendor_name']); ?>)<?php endif; ?></h3>
                            <p style="margin: 0; color: #6b7280; font-size: 13px;"><?php echo e(t('vendor-onboarding.custom_data_intro')); ?></p>
                        </div>
                        <?php if (isset($_GET['qr_saved'])): ?><div class="alert alert-success"><?php echo e(t('vendor-onboarding.qr_saved')); ?></div><?php endif; ?>
                        <!-- Questionnaire respondent: built in, always shown -->
                        <div id="questionnaire-respondent" style="margin-bottom: 22px; padding: 14px 16px; border: 1px solid #e5e7eb; border-radius: 8px; background: #f9fafb;">
                            <div style="font-weight: 600; font-size: 13px; color: #444; margin-bottom: 4px;"><?php echo e(t('vendor-onboarding.qr_heading')); ?></div>
                            <div style="font-size: 12px; color: #6b7280; margin-bottom: 10px;"><?php echo e(t('vendor-onboarding.qr_intro')); ?></div>
                            <?php $qrNameNow = (string)($request['questionnaire_respondent_name'] ?? ''); $qrEmailNow = (string)($request['questionnaire_respondent_email'] ?? ''); $qrDefaultNow = (int)($request['questionnaire_respondent_default'] ?? 0) === 1; ?>
                            <?php if (!empty($canEdit) && $editMode): ?>
                            <form method="POST" action="vendor-onboarding.php?id=<?php echo (int)$requestId; ?>&amp;tab=custom_data" id="questionnaireRespondentForm" style="display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: flex-end;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="action" value="update_questionnaire_respondent">
                                <div style="flex: 1 1 220px; max-width: 300px;">
                                    <label for="questionnaire_respondent_name" style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('vendor-onboarding.qr_name_label')); ?></label>
                                    <input type="text" id="questionnaire_respondent_name" name="questionnaire_respondent_name" class="form-control" maxlength="255" value="<?php echo e($qrNameNow); ?>" style="width: 100%; font-size: 13px;">
                                </div>
                                <div style="flex: 1 1 260px; max-width: 360px;">
                                    <label for="questionnaire_respondent_email" style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;"><?php echo e(t('vendor-onboarding.qr_email_label')); ?></label>
                                    <input type="email" id="questionnaire_respondent_email" name="questionnaire_respondent_email" class="form-control" maxlength="255" value="<?php echo e($qrEmailNow); ?>" placeholder="name@vendor.com" style="width: 100%; font-size: 13px;">
                                </div>
                                <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer; padding-bottom: 8px;">
                                    <input type="checkbox" name="questionnaire_respondent_default" value="1" <?php echo $qrDefaultNow ? 'checked' : ''; ?>>
                                    <?php echo e(t('vendor-onboarding.qr_default_label')); ?>
                                </label>
                                <button type="submit" class="btn btn-primary" style="padding: 7px 18px; font-size: 13px; margin-bottom: 2px;"><?php echo e(t('vendor-onboarding.qr_save')); ?></button>
                            </form>
                            <div style="font-size: 12px; color: #6b7280; margin-top: 6px;"><?php echo e(t('vendor-onboarding.qr_default_help')); ?></div>
                            <?php else: ?>
                            <div style="font-size: 13px;">
                                <?php if ($qrNameNow !== ''): ?><strong><?php echo e($qrNameNow); ?></strong> <?php endif; ?>
                                <?php if ($qrEmailNow !== ''): ?><a href="mailto:<?php echo e($qrEmailNow); ?>"><?php echo e($qrEmailNow); ?></a><?php else: ?><span style="color: #9ca3af;">&mdash;</span><?php endif; ?>
                                <span style="color: #6b7280; margin-left: 10px;"><?php echo e($qrDefaultNow ? t('vendor-onboarding.qr_default_yes') : t('vendor-onboarding.qr_default_no')); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php
                        // Group the custom fields by their template section for display.
                        $customBySection = [];
                        foreach ($customOnboardingData as $cf) {
                            $customBySection[$cf['section'] !== '' ? $cf['section'] : t('vendor-onboarding.custom_fields_section')][] = $cf;
                        }
                        // Custom-field editing is grant-only: a field is editable only when the
                        // viewer holds an explicit edit grant (can_edit, computed per role in the
                        // service) AND can edit the vendor record. A view-only user (e.g. a
                        // stakeholder without an edit grant) gets no Edit button and read-only
                        // fields. The tab opens read-only; ?edit=1 switches to the edit form.
                        $anyCustomEditable = false;
                        if (!empty($canEdit) && $editMode) {
                            foreach ($customOnboardingData as $cf) {
                                if (!empty($cf['can_edit'])) { $anyCustomEditable = true; break; }
                            }
                        }
                        $customEditMode = $anyCustomEditable && (($_GET['edit'] ?? '') === '1');
                        // Parse a question's stored options into a flat list of choice strings.
                        $customOptionList = function ($raw) {
                            if (is_array($raw)) return array_values(array_filter(array_map('strval', $raw), function ($s) { return $s !== ''; }));
                            $raw = (string)$raw;
                            if ($raw === '') return [];
                            $decoded = json_decode($raw, true);
                            if (is_array($decoded)) {
                                $vals = [];
                                foreach ($decoded as $d) { $vals[] = is_array($d) ? (string)($d['value'] ?? $d['label'] ?? '') : (string)$d; }
                                return array_values(array_filter($vals, function ($s) { return $s !== ''; }));
                            }
                            return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw)), function ($s) { return $s !== ''; }));
                        };
                        ?>
                        <?php if (!$customEditMode && $anyCustomEditable): ?>
                        <div style="margin-bottom: 16px;">
                            <a href="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=custom_data&edit=1" class="btn btn-secondary" style="padding: 7px 18px; font-size: 13px;"><?php echo e(t('vendor-onboarding.btn_edit')); ?></a>
                        </div>
                        <?php endif; ?>
                        <?php if ($customEditMode): ?>
                        <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=custom_data" id="customDataForm">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="action" value="update_custom_onboarding">
                        <?php endif; ?>
                        <?php foreach ($customBySection as $sectionName => $fields): ?>
                        <div style="margin-bottom: 22px;">
                            <div style="font-weight: 600; font-size: 13px; color: #444; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid #f0f0f0;"><?php echo e($sectionName); ?></div>
                            <?php foreach ($fields as $cf):
                                $fieldEditable = $customEditMode && !empty($cf['can_edit']);
                            ?>
                            <div style="display: flex; gap: 12px; padding: 8px 0; border-bottom: 1px solid #f7f7f7; align-items: flex-start;">
                                <div style="min-width: 240px; max-width: 240px;">
                                    <div style="font-size: 13px; color: #333; font-weight: 500;"><?php echo e($cf['label']); ?></div>
                                </div>
                                <div style="flex: 1; word-break: break-word;">
                                    <?php if ($fieldEditable):
                                        $cfName = 'custom[' . e($cf['field_name']) . ']';
                                        // Raw (un-escaped) name for widget helpers, which
                                        // escape the name attribute themselves.
                                        $cfNameRaw = 'custom[' . $cf['field_name'] . ']';
                                        $cfType = $cf['type'] ?? 'text';
                                        $cfWidgetId = 'cf_' . preg_replace('/[^a-zA-Z0-9_]/', '_', (string)$cf['field_name']);
                                        if ($cfType === 'textarea'): ?>
                                        <textarea name="<?php echo $cfName; ?>" rows="3" class="form-control" style="width:100%; font-size:13px;"><?php echo e($cf['value']); ?></textarea>
                                        <?php elseif (in_array($cfType, ['select', 'radio', 'button_group'], true)):
                                            $opts = $customOptionList($cf['options'] ?? null); ?>
                                        <select name="<?php echo $cfName; ?>" class="form-control" style="width:100%; font-size:13px;">
                                            <option value=""><?php echo t('vendor-onboarding.opt_select_dash'); ?></option>
                                            <?php foreach ($opts as $opt): ?>
                                            <option value="<?php echo e($opt); ?>" <?php echo ($opt === $cf['value']) ? 'selected' : ''; ?>><?php echo e($opt); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php elseif (in_array($cfType, ['checkbox', 'button_group_multi'], true)):
                                            $opts = $customOptionList($cf['options'] ?? null);
                                            $selList = is_array($cf['value_list'] ?? null) ? $cf['value_list'] : array(); ?>
                                        <input type="hidden" name="custom_present[<?php echo e($cf['field_name']); ?>]" value="1">
                                        <div style="display:flex; flex-wrap:wrap; gap:6px 16px;">
                                            <?php foreach ($opts as $opt): ?>
                                            <label style="display:inline-flex; align-items:center; gap:6px; font-size:13px; cursor:pointer;">
                                                <input type="checkbox" name="<?php echo $cfName; ?>[]" value="<?php echo e($opt); ?>" <?php echo in_array($opt, $selList, true) ? 'checked' : ''; ?>>
                                                <?php echo e($opt); ?>
                                            </label>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php elseif ($cfType === 'phone'): ?>
                                        <?php echo phone_render_widget($cfNameRaw, $cf['value'], ['id' => $cfWidgetId]); ?>
                                        <?php elseif ($cfType === 'vat'): ?>
                                        <?php echo vat_render_widget($cfNameRaw, $cf['value'], ['id' => $cfWidgetId, 'vies_endpoint' => 'api/vat-validate.php']); ?>
                                        <?php else: ?>
                                        <input type="<?php echo ($cfType === 'number') ? 'number' : (($cfType === 'date') ? 'date' : (($cfType === 'email') ? 'email' : 'text')); ?>" name="<?php echo $cfName; ?>" value="<?php echo e($cf['value']); ?>" class="form-control" style="width:100%; font-size:13px;">
                                        <?php endif; ?>
                                    <?php else:
                                        $cfDispType = $cf['type'] ?? 'text';
                                        $cfRaw = (string)$cf['value'];
                                        if ($cfRaw === '') {
                                            $cfDisp = '&mdash;';
                                        } elseif ($cfDispType === 'phone') {
                                            $cfDisp = '<a href="tel:' . e(phone_normalize_e164($cfRaw)) . '">' . e(phone_display($cfRaw)) . '</a>';
                                        } else {
                                            $cfDisp = nl2br(e($cfRaw));
                                        }
                                    ?>
                                        <span style="font-size: 13px; color: <?php echo ($cf['value'] === '' ? '#9ca3af' : '#1f2937'); ?>;"><?php echo $cfDisp; ?></span>
                                        <?php if ($customEditMode && empty($cf['can_edit'])): ?><span style="font-size: 11px; color: #9ca3af; margin-left: 8px;"><?php echo e(t('vendor-onboarding.view_only')); ?></span><?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endforeach; ?>
                        <?php if ($customEditMode): ?>
                            <div style="margin-top: 18px; display: flex; gap: 10px;">
                                <button type="submit" class="btn btn-primary" style="padding: 9px 22px; font-size: 13px;"><?php echo e(t('vendor-onboarding.btn_save_custom_data')); ?></button>
                                <a href="vendor-onboarding.php?id=<?php echo $requestId; ?>&tab=custom_data" class="btn btn-secondary" style="padding: 9px 22px; font-size: 13px;"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></a>
                            </div>
                        </form>
                        <?php endif; ?>
                    </div>
                </div><!-- /vendorTabContent_custom_data -->
                <?php endif; ?>


