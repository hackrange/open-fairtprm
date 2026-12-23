<?php // vendor-onboarding: onboarding template selection. ?>
                <?php if (empty($onboardingTemplates)): ?>
                <!-- No onboarding templates configured -->
                <div class="alert alert-warning">
                    <?php echo e(t('vendor-onboarding.no_templates_configured')); ?>
                    <?php if ($isAdmin || $isCyberTPRM): ?>
                        <?php echo t('vendor-onboarding.no_templates_admin_html'); ?>
                    <?php else: ?>
                        <?php echo e(t('vendor-onboarding.no_templates_contact_admin')); ?>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <!-- Template Selection Cards -->
                <p style="color: #6b7280; margin: 0 0 4px 0; font-size: 14px;"><?php echo e(t('vendor-onboarding.choose_form_intro')); ?></p>
                <div class="template-cards-grid">
                    <?php foreach ($onboardingTemplates as $tpl):
                        [$tplSections, $tplQuestions] = $onboardingAssessmentService->formCounts((int)$tpl['id'], $viewerGroups, $viewerSuper);
                    ?>
                    <form method="POST" style="margin: 0;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($security->getCSRFToken()); ?>">
                        <input type="hidden" name="start_template_onboarding" value="1">
                        <input type="hidden" name="template_id" value="<?php echo intval($tpl['id']); ?>">
                        <button type="submit" class="template-card">
                            <div class="template-card-title"><?php echo e($tpl['name']); ?></div>
                            <div class="template-card-desc"><?php echo e($tpl['description'] ?? t('vendor-onboarding.template_default_desc')); ?></div>
                            <div class="template-card-meta"><?php echo e(t($tplSections === 1 ? 'vendor-onboarding.tpl_section_one' : 'vendor-onboarding.tpl_section_many', $tplSections)); ?> &middot; <?php echo e(t($tplQuestions === 1 ? 'vendor-onboarding.tpl_question_one' : 'vendor-onboarding.tpl_question_many', $tplQuestions)); ?></div>
                        </button>
                    </form>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
