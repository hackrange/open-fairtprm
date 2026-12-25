<?php /*
   vendor-assessment.php: Certificate, autosave, submit confirmation and incomplete-questions modals. Included in
   place; runs in the page's scope.
*/ ?>
    <?php if ($assessment['allow_certificate_upload'] && !$assessment['certificate_uploaded'] && !$completedView && !$isMinimal): ?>
    <!-- Certificate upload modal -- shown on first visit to ask if they have an ISO cert.
         Suppressed in minimal mode: there the certificate is a required step in the
         normal flow (not an either/or shortcut), so the "skip the assessment?" prompt
         would be misleading. -->
    <div class="cert-modal-overlay" id="certModalOverlay">
        <div class="cert-modal">
            <h2><?php echo e(t('vendor-assessment.modal_cert_question')); ?></h2>
            <p><?php
                // Prefer the per-template "Certificate Upload Instructions" so the modal can
                // describe whatever cert this template accepts (ISO 27001, SOC 2 Type 2, etc.).
                // Fall back to the generic description when no instructions were entered.
                $modalCertPrompt = trim((string)($assessment['certificate_upload_prompt'] ?? ''));
                echo $modalCertPrompt !== ''
                    ? htmlspecialchars($modalCertPrompt)
                    : e(t('vendor-assessment.modal_cert_desc'));
            ?></p>

            <div class="cert-modal-buttons" id="certModalButtons">
                <button type="button" class="btn btn-success" id="certYesBtn"><?php echo e(t('vendor-assessment.modal_yes_upload')); ?></button>
                <button type="button" class="btn btn-secondary" id="certNoBtn"><?php echo e(t('vendor-assessment.modal_no_complete')); ?></button>
            </div>

            <div class="cert-modal-upload" id="certModalUpload">
                <form id="modalCertificateForm" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <input type="hidden" name="assessment_uuid" value="<?php echo htmlspecialchars($uuid); ?>">

                    <div class="file-upload" id="modalCertUploadZone" style="margin-bottom: 15px;">
                        <input type="file" name="certificate" id="modalCertificateFile" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                        <div class="file-upload-icon">&#128196;</div>
                        <div class="file-upload-text">
                            <strong><?php echo e(t('vendor-assessment.click_to_upload')); ?></strong> <?php echo e(t('vendor-assessment.or_drag_drop')); ?><br>
                            <small><?php echo e(t('vendor-assessment.file_types_hint')); ?></small>
                        </div>
                    </div>

                    <div class="question" style="text-align: left; margin-bottom: 15px;">
                        <label class="question-label"><?php echo e(t('vendor-assessment.cert_expiry_date_optional')); ?></label>
                        <input type="date" name="certificate_expiry" id="modalCertExpiry" style="width: 100%;">
                    </div>
                    <div class="question" style="text-align: left; margin-bottom: 15px;">
                        <label class="question-label" for="modalCertFrom"><?php echo e(t('vendor-assessment.cert_valid_from')); ?></label>
                        <input type="date" name="certificate_valid_from" id="modalCertFrom" style="width: 100%;">
                    </div>

                    <div class="question" style="text-align: left; margin-bottom: 15px;">
                        <label class="question-label"><?php echo e(t('vendor-assessment.full_name')); ?> <span class="required">*</span></label>
                        <input type="text" name="submitter_name" class="form-control" style="width: 100%;" required autocomplete="name">
                    </div>
                    <div class="question" style="text-align: left; margin-bottom: 15px;">
                        <label class="question-label"><?php echo e(t('vendor-assessment.title')); ?> <span class="required">*</span></label>
                        <input type="text" name="submitter_title" class="form-control" style="width: 100%;" required autocomplete="organization-title">
                    </div>
                    <div class="question" style="text-align: left; margin-bottom: 15px;">
                        <label class="question-label"><?php echo e(t('vendor-assessment.email_address')); ?> <span class="required">*</span></label>
                        <input type="email" name="submitter_email" class="form-control" style="width: 100%;" required autocomplete="email" value="<?php echo htmlspecialchars(($assessment['vendor_contact_email'] ?? '') ?: ($assessment['vendor_email'] ?? '')); ?>">
                    </div>
                    <div class="question" style="text-align: left; margin-bottom: 15px;">
                        <label class="question-label"><?php echo e(t('vendor-assessment.phone_number')); ?> <span class="required">*</span></label>
                        <?php /* Phone type widget (country code + flag, E.164). Hidden canonical
                                 input keeps name="submitter_phone"; the modal cert form submits via
                                 FormData and required-ness is enforced server-side. */ ?>
                        <?php echo phone_render_widget('submitter_phone', '', ['id' => 'modal_cert_phone']); ?>
                    </div>
                    <label style="display:flex; align-items:flex-start; gap:8px; margin-bottom:15px; text-align:left; font-size:14px; line-height:1.4;">
                        <input type="checkbox" name="submitter_attested" value="1" required style="margin-top:3px; flex-shrink:0;">
                        <span><?php echo e(t('vendor-assessment.attestation_certify')); ?><?php if ($attestationExtra !== ''): ?><span class="attestation-extra" style="display:block; margin-top:6px;"><?php echo nl2br(e($attestationExtra)); ?></span><?php endif; ?></span>
                    </label>

                    <button type="submit" class="btn btn-success" style="width: 100%;"><?php echo e(t('vendor-assessment.upload_certificate')); ?></button>
                    <button type="button" class="btn btn-secondary" id="certBackBtn" style="width: 100%; margin-top: 10px;"><?php echo e(t('vendor-assessment.back')); ?></button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Autosave indicator -- the little floating toast that shows save status -->
    <div class="autosave-indicator" id="autosaveIndicator">
        <span class="indicator-icon"></span>
        <span class="indicator-text"></span>
    </div>

    <!-- Submit confirmation modal -->
    <div class="incomplete-modal-overlay" id="submitConfirmOverlay">
        <div class="incomplete-modal" style="max-width: 480px;">
            <h2><?php echo e(t('vendor-assessment.submit_assessment')); ?></h2>
            <p style="color: #666; margin: 0 0 16px 0; font-size: 0.95em;"><?php echo e(t('vendor-assessment.submit_modal_desc')); ?></p>
            <div style="text-align:left; display:grid; gap:12px;">
            <?php if ($isUserRequest): ?>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div>
                        <label for="att_first" style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;"><?php echo e(t('vendor-assessment.first_name')); ?> <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="att_first" class="form-control" style="width:100%;" autocomplete="given-name" maxlength="100">
                    </div>
                    <div>
                        <label for="att_last" style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;"><?php echo e(t('vendor-assessment.last_name')); ?> <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="att_last" class="form-control" style="width:100%;" autocomplete="family-name" maxlength="100">
                    </div>
                </div>
                <div>
                    <label for="att_email" style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;"><?php echo e(t('vendor-assessment.email_address')); ?></label>
                    <input type="email" id="att_email" class="form-control" style="width:100%; background:#f3f4f6;" readonly value="<?php echo e($assessment['vendor_email'] ?? ''); ?>">
                </div>
                <label style="display:flex; align-items:flex-start; gap:8px; font-size:13px; line-height:1.4;">
                    <input type="checkbox" id="att_agree" style="margin-top:3px; flex-shrink:0;">
                    <span><?php echo e($userRequestAttestation); ?></span>
                </label>
                <div style="font-size:12px; color:#6b7280;"><?php echo e(t('vendor-assessment.user_request_recorded')); ?></div>
            <?php else: ?>
                <div>
                    <label for="att_name" style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;"><?php echo e(t('vendor-assessment.full_name')); ?> <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="att_name" class="form-control" style="width:100%;" autocomplete="name" value="<?php echo e($staffRequester['full_name'] ?? ''); ?>">
                </div>
                <div>
                    <label for="att_title" style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;"><?php echo e(t('vendor-assessment.title')); ?> <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="att_title" class="form-control" style="width:100%;" autocomplete="organization-title" value="<?php echo e($staffRequester['job_title'] ?? ''); ?>">
                </div>
                <div>
                    <label for="att_email" style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;"><?php echo e(t('vendor-assessment.email_address')); ?> <span style="color:#ef4444;">*</span></label>
                    <input type="email" id="att_email" class="form-control" style="width:100%;" autocomplete="email" value="<?php echo e(($staffRequester['email'] ?? '') ?: (($assessment['vendor_contact_email'] ?? '') ?: ($assessment['vendor_email'] ?? ''))); ?>">
                </div>
                <div>
                    <label for="att_phone" style="display:block; font-size:13px; font-weight:600; margin-bottom:4px;"><?php echo e(t('vendor-assessment.phone_number')); ?> <span style="color:#ef4444;">*</span></label>
                    <?php /* Phone type widget: country code + flag, normalised to E.164.
                             The hidden canonical input carries id="att_phone" so the existing
                             attestation JS keeps reading its value unchanged. */ ?>
                    <?php echo phone_render_widget('submitter_phone', '', ['id' => 'att_phone']); ?>
                </div>
                <label style="display:flex; align-items:flex-start; gap:8px; font-size:13px; line-height:1.4;">
                    <input type="checkbox" id="att_agree" style="margin-top:3px; flex-shrink:0;">
                    <span><?php echo e(t('vendor-assessment.attestation_certify_assessment')); ?><?php if ($attestationExtra !== ''): ?><span class="attestation-extra" style="display:block; margin-top:6px;"><?php echo nl2br(e($attestationExtra)); ?></span><?php endif; ?></span>
                </label>
            <?php endif; ?>
                <div id="attError" style="display:none; color:#ef4444; font-size:13px;"></div>
            </div>
            <div class="modal-footer" style="margin-top:18px;">
                <button type="button" class="btn btn-secondary" id="cancelSubmitBtn"><?php echo e(t('vendor-assessment.cancel')); ?></button>
                <button type="button" class="btn btn-success" id="confirmSubmitBtn"><?php echo e(t('vendor-assessment.submit')); ?></button>
            </div>
        </div>
    </div>

    <!-- Incomplete questions modal -->
    <div class="incomplete-modal-overlay" id="incompleteModalOverlay">
        <div class="incomplete-modal">
            <h2><?php echo e(t('vendor-assessment.required_missing_title')); ?></h2>
            <p class="modal-subtitle" id="incompleteModalSubtitle"></p>
            <div class="modal-body" id="incompleteModalBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="incompleteModalClose"><?php echo e(t('vendor-assessment.close')); ?></button>
                <button type="button" class="btn btn-primary" id="incompleteModalGoFirst"><?php echo e(t('vendor-assessment.go_to_first_question')); ?> &rarr;</button>
            </div>
        </div>
    </div>

