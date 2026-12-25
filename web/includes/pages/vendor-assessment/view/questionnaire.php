<?php /*
   vendor-assessment.php: Questionnaire: progress, section navigation, certificate upload, questions, navigation.
   Included in place; runs in the page's scope.
*/ ?>
        <?php
        // Calculate progress color: red (0%) -> yellow (50%) -> green (100%)
        // Using HSL: hue 0 = red, hue 60 = yellow, hue 120 = green
        $progressHue = round(($completionStatus['percentage'] / 100) * 120);
        $progressColor = "hsl({$progressHue}, 70%, 45%)";
        ?>
        <?php if ($staffRequester): ?>
        <p style="margin: 0 0 12px;"><a href="vendor-onboarding-list.php" id="backToVendors">&larr; <?php echo e(t('vendor-assessment.back_to_vendors')); ?></a></p>
        <?php endif; ?>
        <!-- Progress bar showing overall completion percentage -->
        <div class="progress-container">
            <div class="progress-header">
                <h3><?php echo e(t('vendor-assessment.overall_progress')); ?></h3>
                <span class="progress-percentage" style="color: <?php echo $progressColor; ?>"><?php echo $completionStatus['percentage']; ?>%</span>
            </div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo $completionStatus['percentage']; ?>%"></div>
            </div>
            <div style="margin-top:8px;text-align:right;font-size:13px;">
                <a href="api/assessment-report-pdf.php?token=<?php echo e(rawurlencode($assessment['uuid'])); ?>"><?php echo e(t('vendor-assessment.download_copy_pdf')); ?></a>
            </div>
        </div>

        <!-- Section navigation -- jump between sections without losing your place -->
        <div class="section-nav">
            <h3><?php echo e(t('vendor-assessment.sections')); ?></h3>
            <div class="section-list">
                <?php if ($assessment['allow_certificate_upload']): ?>
                <a href="?token=<?php echo urlencode($uuid); ?><?php echo $editQs; ?>&section=-1"
                   class="section-item <?php echo $currentSectionIndex === -1 ? 'active' : ''; ?> <?php echo $assessment['certificate_uploaded'] ? 'complete' : ''; ?>">
                    <?php if ($assessment['certificate_uploaded']): ?>
                    <span class="check">&#10003;</span>
                    <?php endif; ?>
                    <?php echo e(t('vendor-assessment.upload_certificate')); ?>
                </a>
                <?php endif; ?>

                <?php foreach ($sections as $i => $section): ?>
                <?php
                    // In minimal mode, only surface sections that carry selected questions.
                    if ($isMinimal && !isset($completionStatus['sections'][$section['id']])) continue;
                    $secState = $completionStatus['sections'][$section['id']] ?? null;
                    $sectionComplete = $secState && $secState['complete'] && ($secState['required'] > 0 || !empty($secState['started']));
                ?>
                <a href="?token=<?php echo urlencode($uuid); ?><?php echo $editQs; ?>&section=<?php echo $i; ?>"
                   class="section-item <?php echo $currentSectionIndex === $i ? 'active' : ''; ?> <?php echo $sectionComplete ? 'complete' : ''; ?>">
                    <?php if ($sectionComplete): ?>
                    <span class="check">&#10003;</span>
                    <?php endif; ?>
                    <?php echo htmlspecialchars($section['name']); ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Main form content area -->
        <div class="form-card">
            <?php if ($showCertificateUpload): ?>
            <!-- Certificate upload section -- the "easy way out" for vendors with ISO certs -->
            <div class="certificate-section">
                <h2><?php echo e(t('vendor-assessment.upload_iso_title')); ?></h2>
                <p><?php echo htmlspecialchars($assessment['certificate_upload_prompt']); ?></p>
                <?php if ($isMinimal): ?>
                <p style="background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af; padding:10px 12px; border-radius:6px; text-align:left;">
                    <?php echo e(t('vendor-assessment.minimal_cert_note')); ?>
                </p>
                <?php if ($assessment['certificate_uploaded']): ?>
                <p style="background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; padding:10px 12px; border-radius:6px; text-align:left;">
                    &#10003; <?php echo e(t('vendor-assessment.cert_uploaded_replace')); ?>
                </p>
                <?php endif; ?>
                <?php endif; ?>

                <form id="certificateForm" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <input type="hidden" name="assessment_uuid" value="<?php echo htmlspecialchars($uuid); ?>">

                    <div class="file-upload" id="certUploadZone">
                        <input type="file" name="certificate" id="certificateFile" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                        <div class="file-upload-icon">&#128196;</div>
                        <div class="file-upload-text">
                            <strong><?php echo e(t('vendor-assessment.click_to_upload')); ?></strong> <?php echo e(t('vendor-assessment.or_drag_drop')); ?><br>
                            <small><?php echo e(t('vendor-assessment.file_types_hint')); ?></small>
                        </div>
                    </div>

                    <div class="question" style="margin-top: 20px; text-align: left;">
                        <label class="question-label"><?php echo e(t('vendor-assessment.cert_expiry_date')); ?></label>
                        <input type="date" name="certificate_expiry" id="certExpiry">
                    </div>
                    <div class="question" style="margin-top: 16px; text-align: left;">
                        <label class="question-label" for="certValidFrom"><?php echo e(t('vendor-assessment.cert_valid_from')); ?></label>
                        <input type="date" name="certificate_valid_from" id="certValidFrom">
                    </div>

                    <?php if (!$isMinimal): ?>
                    <!-- Skip mode: the certificate completes the assessment, so the
                         certification/attestation details are captured here. In minimal
                         mode they're collected at final submission instead. -->
                    <div class="question" style="margin-top: 16px; text-align: left;">
                        <label class="question-label"><?php echo e(t('vendor-assessment.full_name')); ?> <span class="required">*</span></label>
                        <input type="text" name="submitter_name" class="form-control" required autocomplete="name">
                    </div>
                    <div class="question" style="margin-top: 16px; text-align: left;">
                        <label class="question-label"><?php echo e(t('vendor-assessment.title')); ?> <span class="required">*</span></label>
                        <input type="text" name="submitter_title" class="form-control" required autocomplete="organization-title">
                    </div>
                    <div class="question" style="margin-top: 16px; text-align: left;">
                        <label class="question-label"><?php echo e(t('vendor-assessment.email_address')); ?> <span class="required">*</span></label>
                        <input type="email" name="submitter_email" class="form-control" required autocomplete="email" value="<?php echo htmlspecialchars(($assessment['vendor_contact_email'] ?? '') ?: ($assessment['vendor_email'] ?? '')); ?>">
                    </div>
                    <div class="question" style="margin-top: 16px; text-align: left;">
                        <label class="question-label"><?php echo e(t('vendor-assessment.phone_number')); ?> <span class="required">*</span></label>
                        <?php /* Phone type widget: country code + flag, normalised to E.164.
                                 The hidden canonical input keeps name="submitter_phone" so the
                                 certificate form's FormData submit is unchanged; required-ness is
                                 enforced server-side in api/assessment-certificate-upload.php. */ ?>
                        <?php echo phone_render_widget('submitter_phone', '', ['id' => 'cert_phone']); ?>
                    </div>
                    <label style="display:flex; align-items:flex-start; gap:8px; margin-top:16px; text-align:left; font-size:14px; line-height:1.4;">
                        <input type="checkbox" name="submitter_attested" value="1" required style="margin-top:3px; flex-shrink:0;">
                        <span><?php echo e(t('vendor-assessment.attestation_certify')); ?><?php if ($attestationExtra !== ''): ?><span class="attestation-extra" style="display:block; margin-top:6px;"><?php echo nl2br(e($attestationExtra)); ?></span><?php endif; ?></span>
                    </label>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-success" style="margin-top: 20px;">
                        <?php echo e(t('vendor-assessment.upload_certificate')); ?>
                    </button>
                </form>

                <?php if ($isMinimal): ?>
                <?php if (!empty($navIndexes)): ?>
                <div class="or-divider">
                    <span><?php echo e(t('vendor-assessment.or')); ?></span>
                </div>
                <a href="?token=<?php echo urlencode($uuid); ?><?php echo $editQs; ?>&section=<?php echo $navIndexes[0]; ?>" class="btn btn-secondary">
                    <?php echo e(t('vendor-assessment.continue_to_questions')); ?> &rarr;
                </a>
                <?php endif; ?>
                <?php else: ?>
                <div class="or-divider">
                    <span><?php echo e(t('vendor-assessment.or')); ?></span>
                </div>

                <a href="?token=<?php echo urlencode($uuid); ?><?php echo $editQs; ?>&section=0" class="btn btn-secondary">
                    <?php echo e(t('vendor-assessment.complete_full_assessment')); ?>
                </a>
                <?php endif; ?>
            </div>

            <?php elseif ($currentSection): ?>
            <!-- Section questions -- the main questionnaire content -->
            <h2><?php echo htmlspecialchars($currentSection['name']); ?></h2>
            <?php if ($currentSection['description']): ?>
            <p class="section-desc"><?php echo htmlspecialchars($currentSection['description']); ?></p>
            <?php endif; ?>

            <?php /* Prefilled state = created 'pending' with responses copied from a prior
                     assessment. Offer a one-click clear so the vendor can start fresh.
                     Hidden once they begin answering (status flips to in_progress). */ ?>
            <?php if (($assessment['status'] ?? '') === 'pending' && !empty($responses)): ?>
            <div class="prefill-notice" style="margin: 0 0 16px; padding: 10px 14px; background: #fffbeb; border: 1px solid #fcd34d; border-radius: 6px; font-size: 13px; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
                <span>This assessment was pre-filled with answers from a previous assessment. Review and update them, or clear everything to start fresh.</span>
                <button type="button" id="clearPrevAnswersBtn" data-uuid="<?php echo htmlspecialchars($uuid); ?>" class="btn btn-secondary" style="font-size: 13px; white-space: nowrap;">Clear previous answers</button>
            </div>
            <?php endif; ?>

            <form id="assessmentForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                <input type="hidden" name="assessment_uuid" value="<?php echo htmlspecialchars($uuid); ?>">
                <input type="hidden" name="section_id" value="<?php echo $currentSection['id']; ?>">

                <?php foreach ($currentQuestions as $q): ?>
                <?php
                    // Check if there's an existing response for this question
                    $response = isset($responses[$q['id']]) ? $responses[$q['id']]['response_value'] : '';
                    $questionId = 'q_' . $q['id'];
                    // Determine if question is answered (for file uploads, check file_path)
                    $hasFileResponse = !empty($responses[$q['id']]['file_path']);
                    $isAnswered = VendorAssessmentService::hasAnswer($responses[$q['id']] ?? null);
                    // Conditional logic: check if this question should be visible
                    $isConditional = !empty($q['depends_on_question_id']);
                    $isVisible = !$isConditional || $assessmentService->isQuestionVisible($q, $responses);
                ?>
                <div class="question<?php echo $isAnswered ? ' answered' : ''; ?><?php echo ($isConditional && !$isVisible) ? ' conditional-hidden' : ''; ?>" data-question-id="<?php echo $q['id']; ?>"<?php if ($isConditional): ?> data-depends-on="<?php echo (int)$q['depends_on_question_id']; ?>" data-depends-value="<?php echo htmlspecialchars($q['depends_on_value'] ?? ''); ?>"<?php endif; ?> style="<?php echo ($isConditional && !$isVisible) ? 'display:none;' : ''; ?>">
                    <?php $qHelp = trim((string)($q['help_text'] ?? '')); ?>
                    <div class="question-label-row">
                    <label class="question-label" for="<?php echo $questionId; ?>">
                        <?php echo htmlspecialchars($q['question_text']); ?>
                        <?php if ($q['is_required']): ?>
                        <span class="required">*</span>
                        <?php endif; ?>
                    </label>
                    <?php if ($qHelp !== ''): ?>
                    <button type="button" class="qhelp-btn" aria-expanded="false" aria-controls="qhelp_<?php echo (int)$q['id']; ?>"
                            title="<?php echo e(t('vendor-assessment.help_button_title')); ?>" aria-label="<?php echo e(t('vendor-assessment.help_button_title')); ?>">?</button>
                    <?php endif; ?>
                    </div>

                    <?php if ($qHelp !== ''): ?>
                    <div class="question-help qhelp-panel" id="qhelp_<?php echo (int)$q['id']; ?>" role="note" hidden><?php echo renderQuestionHelp($qHelp); ?></div>
                    <?php endif; ?>

                    <!-- Render the right input type based on question_type -->
                    <?php if ($q['question_type'] === 'text'): ?>
                    <div class="input-wrapper">
                        <input type="text" id="<?php echo $questionId; ?>" name="responses[<?php echo $q['id']; ?>]"
                               value="<?php echo htmlspecialchars($response); ?>"
                               class="autosave-input" data-qid="<?php echo $q['id']; ?>"<?php if (($q['field_name'] ?? '') === 'vendor_domain'): ?> data-domain-input autocomplete="off" spellcheck="false"<?php endif; ?>>
                        <span class="question-check">&#10003;</span>
                    </div>

                    <?php elseif ($q['question_type'] === 'date'): ?>
                    <div class="input-wrapper">
                        <input type="date" id="<?php echo $questionId; ?>" name="responses[<?php echo $q['id']; ?>]"
                               value="<?php echo htmlspecialchars($response); ?>"
                               class="autosave-input" data-qid="<?php echo $q['id']; ?>">
                        <span class="question-check">&#10003;</span>
                    </div>

                    <?php elseif ($q['question_type'] === 'email'): ?>
                    <div class="input-wrapper">
                        <input type="email" id="<?php echo $questionId; ?>" name="responses[<?php echo $q['id']; ?>]"
                               value="<?php echo htmlspecialchars($response); ?>"
                               placeholder="name@example.com"
                               class="autosave-input" data-qid="<?php echo $q['id']; ?>">
                        <span class="email-validation-msg" style="display:none; font-size: 12px; color: #ef4444; margin-top: 4px;"></span>
                        <span class="question-check">&#10003;</span>
                    </div>

                    <?php elseif ($q['question_type'] === 'phone'): ?>
                    <div class="input-wrapper">
                        <?php echo phone_render_widget('responses[' . $q['id'] . ']', $response, [
                            'id'           => $questionId,
                            'hidden_class' => 'autosave-input',
                            'data_attrs'   => 'data-qid="' . e($q['id']) . '"',
                        ]); ?>
                        <span class="question-check">&#10003;</span>
                    </div>

                    <?php elseif ($q['question_type'] === 'vat'): ?>
                    <div class="input-wrapper">
                        <?php echo vat_render_widget('responses[' . $q['id'] . ']', $response, [
                            'id'            => $questionId,
                            'hidden_class'  => 'autosave-input',
                            'data_attrs'    => 'data-qid="' . e($q['id']) . '"',
                            'vies_endpoint' => 'api/vat-validate.php',
                        ]); ?>
                        <span class="question-check">&#10003;</span>
                    </div>

                    <?php elseif ($q['question_type'] === 'number'): ?>
                    <div class="input-wrapper">
                        <input type="number" id="<?php echo $questionId; ?>" name="responses[<?php echo $q['id']; ?>]"
                               value="<?php echo htmlspecialchars($response); ?>"
                               min="0" step="any"
                               class="autosave-input" data-qid="<?php echo $q['id']; ?>">
                        <span class="question-check">&#10003;</span>
                    </div>

                    <?php elseif ($q['question_type'] === 'textarea'): ?>
                    <div class="input-wrapper">
                        <textarea id="<?php echo $questionId; ?>" name="responses[<?php echo $q['id']; ?>]"
                                  class="autosave-input" data-qid="<?php echo $q['id']; ?>"><?php echo htmlspecialchars($response); ?></textarea>
                        <span class="question-check">&#10003;</span>
                    </div>

                    <?php elseif ($q['question_type'] === 'select'): ?>
                    <div class="input-wrapper">
                        <select id="<?php echo $questionId; ?>" name="responses[<?php echo $q['id']; ?>]"
                                class="autosave-input" data-qid="<?php echo $q['id']; ?>">
                            <option value=""><?php echo e(t('vendor-assessment.select_option')); ?></option>
                            <?php foreach ($q['options'] as $opt): ?>
                            <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo $response === $opt ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($opt); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="question-check">&#10003;</span>
                    </div>

                    <?php elseif ($q['question_type'] === 'radio'): ?>
                    <div class="input-wrapper">
                        <div class="radio-group">
                            <?php foreach ($q['options'] as $opt): ?>
                            <label class="radio-option <?php echo $response === $opt ? 'selected' : ''; ?>" title="<?php echo e(t('vendor-assessment.choose_again')); ?>">
                                <input type="radio" name="responses[<?php echo $q['id']; ?>]"
                                       value="<?php echo htmlspecialchars($opt); ?>"
                                       <?php echo $response === $opt ? 'checked' : ''; ?>
                                       class="autosave-input" data-qid="<?php echo $q['id']; ?>">
                                <?php echo htmlspecialchars($opt); ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <span class="question-check">&#10003;</span>
                    </div>

                    <?php elseif ($q['question_type'] === 'button_group'): ?>
                    <div class="input-wrapper">
                        <div class="button-group-container">
                            <?php foreach ($q['options'] as $opt): ?>
                            <label class="button-group-option <?php echo $response === $opt ? 'selected' : ''; ?>" title="<?php echo e(t('vendor-assessment.choose_again')); ?>">
                                <input type="radio" name="responses[<?php echo $q['id']; ?>]"
                                       value="<?php echo htmlspecialchars($opt); ?>"
                                       <?php echo $response === $opt ? 'checked' : ''; ?>
                                       class="autosave-input" data-qid="<?php echo $q['id']; ?>">
                                <?php echo htmlspecialchars($opt); ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <span class="question-check">&#10003;</span>
                    </div>

                    <?php elseif ($q['question_type'] === 'button_group_multi'): ?>
                    <?php $selectedOptions = $response ? json_decode($response, true) : []; if (!is_array($selectedOptions)) $selectedOptions = []; ?>
                    <div class="input-wrapper">
                        <div class="button-group-container">
                            <?php foreach ($q['options'] as $opt): ?>
                            <label class="button-group-option <?php echo in_array($opt, $selectedOptions) ? 'selected' : ''; ?>">
                                <input type="checkbox" name="responses[<?php echo $q['id']; ?>][]"
                                       value="<?php echo htmlspecialchars($opt); ?>"
                                       <?php echo in_array($opt, $selectedOptions) ? 'checked' : ''; ?>
                                       class="autosave-checkbox" data-qid="<?php echo $q['id']; ?>">
                                <?php echo htmlspecialchars($opt); ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <span class="question-check">&#10003;</span>
                    </div>

                    <?php elseif ($q['question_type'] === 'checkbox'): ?>
                    <?php $selectedOptions = $response ? json_decode($response, true) : []; ?>
                    <div class="input-wrapper">
                        <div class="checkbox-group">
                            <?php foreach ($q['options'] as $opt): ?>
                            <label class="checkbox-option <?php echo in_array($opt, $selectedOptions) ? 'selected' : ''; ?>">
                                <input type="checkbox" name="responses[<?php echo $q['id']; ?>][]"
                                       value="<?php echo htmlspecialchars($opt); ?>"
                                       <?php echo in_array($opt, $selectedOptions) ? 'checked' : ''; ?>
                                       class="autosave-checkbox" data-qid="<?php echo $q['id']; ?>">
                                <?php echo htmlspecialchars($opt); ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <span class="question-check">&#10003;</span>
                    </div>

                    <?php elseif ($q['question_type'] === 'file'): ?>
                    <div class="input-wrapper">
                        <div class="file-upload <?php echo !empty($responses[$q['id']]['file_path']) ? 'has-file' : ''; ?>"
                             data-qid="<?php echo $q['id']; ?>">
                            <input type="file" name="file_<?php echo $q['id']; ?>" id="file_<?php echo $q['id']; ?>"
                                   class="autosave-file" data-qid="<?php echo $q['id']; ?>">
                            <div class="file-upload-icon">&#128196;</div>
                            <div class="file-upload-text">
                                <?php if (!empty($responses[$q['id']]['file_path'])): ?>
                                <strong><?php echo e(t('vendor-assessment.file_uploaded')); ?></strong> <?php echo e(t('vendor-assessment.click_to_replace')); ?>
                                <?php else: ?>
                                <strong><?php echo e(t('vendor-assessment.click_to_upload')); ?></strong> <?php echo e(t('vendor-assessment.or_drag_drop')); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="question-check">&#10003;</span>
                    </div>
                    <?php endif; ?>

                    <?php /* Procurement Onboarding gate notice: when the vendor's
                             onboarding status is answered "No", warn that automated
                             vendor scoring stays disabled until it is completed. The
                             banner is server-rendered for the saved answer and toggled
                             live by JS as the selection changes. */ ?>
                    <?php if (($q['field_name'] ?? '') === 'vsu_onboarded'): ?>
                    <div class="procurement-scoring-banner" data-vsu-scoring-banner
                         style="display:<?php echo (strcasecmp((string)$response, 'no') === 0) ? 'flex' : 'none'; ?>; align-items:flex-start; gap:8px; margin-top:10px; padding:10px 14px; background:#fff3cd; border:1px solid #ffeeba; border-radius:6px; color:#856404; font-size:13px; line-height:1.4;">
                        <span aria-hidden="true">&#9888;</span>
                        <span>Automated vendor scoring will be disabled until this vendor has completed Procurement Onboarding.</span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>

                <!-- Navigation: Previous / Next / Submit buttons. Steps through the
                     navigable section indexes ($navIndexes), which in minimal mode
                     skip sections that have no selected questions. -->
                <?php
                    $navPos = array_search($currentSectionIndex, $navIndexes, true);
                    if ($navPos !== false && $navPos > 0) {
                        $prevTarget = $navIndexes[$navPos - 1];
                    } elseif ($assessment['allow_certificate_upload']) {
                        $prevTarget = -1; // step back to the certificate upload
                    } else {
                        $prevTarget = null;
                    }
                    $nextTarget = ($navPos !== false && $navPos < count($navIndexes) - 1)
                        ? $navIndexes[$navPos + 1]
                        : null;
                ?>
                <div class="nav-buttons">
                    <?php if ($prevTarget !== null): ?>
                    <a href="?token=<?php echo urlencode($uuid); ?><?php echo $editQs; ?>&section=<?php echo $prevTarget; ?>"
                       class="btn btn-secondary">
                        &larr; <?php echo e(t('vendor-assessment.previous')); ?>
                    </a>
                    <?php else: ?>
                    <div></div>
                    <?php endif; ?>

                    <?php if ($nextTarget !== null): ?>
                    <a href="?token=<?php echo urlencode($uuid); ?><?php echo $editQs; ?>&section=<?php echo $nextTarget; ?>"
                       class="btn btn-primary">
                        <?php echo e(t('vendor-assessment.next')); ?> &rarr;
                    </a>
                    <?php else: ?>
                    <button type="button" id="submitAssessment" class="btn btn-success">
                        <?php echo e(t('vendor-assessment.submit_assessment')); ?> &#10003;
                    </button>
                    <?php endif; ?>
                </div>
            </form>
            <?php endif; ?>
        </div>
