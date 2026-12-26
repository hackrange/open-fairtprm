<?php /*
   index.php: Top bar, sidebar and the dashboard cards. Included in place; runs in the page's scope.
*/ ?>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
        <!-- Top Bar with User Menu -->
        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?>
                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                <?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <?php $currentPage = 'dashboard'; include __DIR__ . '/../../../sidebar_nav.php'; ?>

            <!-- Main Content Area -->
            <main class="main-content">
                <?php if ($isStakeholderOnly): ?>
                <!-- Stakeholder-Only Dashboard -->
                <div class="welcome-header" style="flex-direction: column; align-items: flex-start; gap: 6px;">
                    <h1 class="page-title"><?php echo e(t('index.onboarding_portal')); ?></h1>
                    <p><?php echo e(t('index.onboarding_portal_desc')); ?></p>
                </div>

                <?php if ($stakeholderAnnualReviewCount > 0): ?>
                <!-- Annual Review Warning Alert -->
                <div class="annual-review-alert" style="background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%); border: 1px solid #f5c6cb; border-left: 4px solid #f59e0b; border-radius: 8px; padding: 20px; margin-bottom: 25px; display: flex; align-items: flex-start; gap: 15px; box-shadow: 0 2px 8px rgba(245, 158, 11, 0.15);">
                    <div style="font-size: 32px; line-height: 1;">&#9888;</div>
                    <div style="flex: 1;">
                        <h3 style="margin: 0 0 8px 0; color: #92400e; font-size: 16px; font-weight: 600;"><?php echo e(t('index.annual_reviews_required')); ?></h3>
                        <p style="margin: 0 0 12px 0; color: #78350f; font-size: 14px; line-height: 1.5;">
                            You have <strong><?php echo $stakeholderAnnualReviewCount; ?></strong> vendor<?php echo $stakeholderAnnualReviewCount > 1 ? 's' : ''; ?>
                            that <?php echo $stakeholderAnnualReviewCount > 1 ? 'require' : 'requires'; ?> an annual review.
                            Please complete these reviews to maintain vendor compliance.
                        </p>
                        <a href="vendor-annual-reviews-list.php?filter=all" class="hover-bg-amber" style="display: inline-flex; align-items: center; gap: 6px; background: #f59e0b; color: white; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 500; transition: all 0.2s;"
                            <img src="app/icons/calendar-check-01.svg" alt="" width="16" height="16"> <?php echo e(t('index.review_now')); ?>
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($totalVendorCount > 0 && $dashShow('vendor_onboarding')): ?>
                <!-- Quick Stats for Stakeholders -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 15px; margin-bottom: 30px;">
                    <a href="vendor-onboarding-list.php?status=draft" class="hover-card" style="background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px; text-align: center; text-decoration: none; transition: all 0.2s; cursor: pointer;">
                        <div style="font-size: 28px; font-weight: 600; color: var(--theme-header-color);"><?php echo $draftRequestCount; ?></div>
                        <div style="color: #666; font-size: 13px; margin-top: 4px;"><?php echo e(t('index.draft_requests')); ?></div>
                    </a>
                    <a href="vendor-onboarding-list.php?status=pending" class="hover-card-amber" style="background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px; text-align: center; text-decoration: none; transition: all 0.2s; cursor: pointer;">
                        <div style="font-size: 28px; font-weight: 600; color: #f59e0b;"><?php echo $pendingRequestCount; ?></div>
                        <div style="color: #666; font-size: 13px; margin-top: 4px;"><?php echo e(t('index.pending_review')); ?></div>
                    </a>
                    <a href="vendor-onboarding-list.php?status=approved" class="hover-card-green" style="background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px; text-align: center; text-decoration: none; transition: all 0.2s; cursor: pointer;">
                        <div style="font-size: 28px; font-weight: 600; color: #28a745;"><?php echo $approvedVendorCount; ?></div>
                        <div style="color: #666; font-size: 13px; margin-top: 4px;"><?php echo e(t('index.approved_vendors')); ?></div>
                    </a>
                </div>
                <?php endif; ?>

                <?php if ($dashShow('vendor_onboarding')): ?>
                <div class="quick-actions">
                    <a href="vendor-onboarding.php" class="quick-action-btn">
                        <img src="app/icons/plus-square.svg" alt="" width="16" height="16" style="vertical-align: middle;"> <?php echo e(t('index.submit_new_vendor_request')); ?>
                    </a>
                    <?php if ($totalVendorCount > 0): ?>
                    <a href="vendor-onboarding-list.php" class="quick-action-btn secondary">
                        <img src="app/icons/book-open-01.svg" alt="" width="16" height="16" style="vertical-align: middle;"> <?php echo e(t('index.view_my_vendor_requests')); ?>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($dashShow('vendor_onboarding') || $dashShow('annual_reviews') || $isGrcContributor): ?>
                <h2 class="section-title"><?php echo e(t('index.quick_actions')); ?></h2>
                <?php endif; ?>
                <div class="module-grid">
                    <?php if ($dashShow('vendor_onboarding')): ?>
                    <a href="vendor-onboarding.php" class="module-card">
                        <div class="icon"><img src="app/icons/plus-square.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('index.new_vendor_request')); ?></h3>
                        <p><?php echo e(t('index.new_vendor_request_desc')); ?></p>
                        <span class="tag"><?php echo e(t('index.start_here')); ?></span>
                    </a>

                    <?php if ($totalVendorCount > 0): ?>
                    <a href="vendor-onboarding-list.php" class="module-card">
                        <div class="icon"><img src="app/icons/book-open-01.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('index.my_vendor_requests')); ?></h3>
                        <p><?php echo e(t('index.my_vendor_requests_desc')); ?></p>
                        <span class="tag"><?php echo e(t('index.my_submissions')); ?></span>
                    </a>
                    <?php endif; ?>

                    <?php if ($draftRequestCount > 0): ?>
                    <a href="vendor-onboarding-list.php?status=draft" class="module-card" style="border-color: #fbbf24;">
                        <div class="icon"><img src="app/icons/edit-04.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('index.continue_draft')); ?></h3>
                        <p>You have <?php echo $draftRequestCount; ?> unfinished draft<?php echo $draftRequestCount > 1 ? 's' : ''; ?>. Continue editing and submit when ready.</p>
                        <span class="tag" style="background: #fef3c7; color: #92400e;"><?php echo e(t('index.in_progress')); ?></span>
                    </a>
                    <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($dashShow('annual_reviews')): ?>
                    <a href="vendor-annual-reviews-list.php?filter=all" class="module-card" id="annual-reviews-card">
                        <div class="icon"><img src="app/icons/calendar-check-01.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('index.annual_reviews_module')); ?></h3>
                        <p><?php echo e(t('index.annual_reviews_module_desc')); ?></p>
                        <span class="tag"><?php echo e(t('index.annual_reviews_module_tag')); ?></span>
                    </a>
                    <?php endif; ?>
<?php require __DIR__ . '/grc-contributor-card.php'; ?>
                </div>

                <?php else: ?>
                <?php if ($isAdmin && file_exists(__DIR__ . '/../../../../setup.php')): ?>
                <!-- Security Warning: setup.php still exists -->
                <div id="setupWarningOverlay" style="background: #fef2f2; border: 2px solid #dc2626; border-radius: 10px; padding: 0; overflow: hidden; margin-bottom: 25px; box-shadow: 0 4px 12px rgba(220,38,38,0.15);">
                    <div style="background: #dc2626; color: #fff; padding: 14px 20px; display: flex; align-items: center; gap: 10px;">
                        <span style="font-size: 22px;">&#9888;</span>
                        <h3 style="margin: 0; font-size: 16px; font-weight: 600;"><?php echo e(t('index.security_warning')); ?></h3>
                        <button type="button" data-close="setupWarningOverlay" style="margin-left: auto; background: none; border: none; color: #fff; font-size: 20px; cursor: pointer; padding: 0 4px; opacity: 0.8;" title="<?php echo e(t('index.dismiss')); ?>">&times;</button>
                    </div>
                    <div style="padding: 18px 20px;">
                        <p style="color: #333; font-size: 14px; line-height: 1.6; margin: 0 0 12px;">
                            The file <code style="background: #fef3c7; color: #92400e; padding: 2px 8px; border-radius: 4px; font-weight: 600;">setup.php</code> still exists on the server. This is a <strong>critical security risk</strong> that could allow anyone to reconfigure your application.
                        </p>
                        <div style="background: #1e1e1e; color: #d4d4d4; padding: 10px 14px; border-radius: 6px; font-family: monospace; font-size: 13px;">
                            <code style="color: #ce9178;">rm</code> <code style="color: #9cdcfe;"><?php echo e(realpath(__DIR__ . '/../../../../setup.php')); ?></code>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Full Dashboard for Admins, Procurement, Cyber TPRM -->
                <div class="welcome-header">
                    <div style="flex: 1;">
                        <h1 class="page-title"><?php echo e(t('index.welcome_back')); ?> <?php echo e($user['full_name']); ?></h1>
                        <p><?php echo e(t($homeIntroKey)); ?></p>
                    </div>
                    <?php if ($isAdmin || $isCyberTPRM || $isProcurement || $isAuditor): ?>
                    <div class="vendor-search-container" style="position: relative; min-width: 300px;">
                        <input
                            type="text"
                            id="vendorSearchInput"
                            placeholder="<?php echo e(t('index.search_placeholder')); ?>"
                            class="focus-ring"
                            style="width: 100%; padding: 10px 40px 10px 15px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px; transition: all 0.2s;"
                            <?php if ($isProcurement && !$isAdmin && !$isCyberTPRM): ?>data-link-base="vendor-onboarding.php"<?php endif; ?>
                        >
                        <span style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: #000; font-size: 18px; opacity: 0.1; pointer-events: none; filter: grayscale(100%);">🔍</span>
                        <div id="vendorSearchResults" style="display: none; position: absolute; top: 100%; left: 0; right: 0; margin-top: 5px; background: white; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); max-height: 400px; overflow-y: auto; z-index: 1000;"></div>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if (($showOnboarding || $showFairModule) && !$isAuditor): ?>
                <div class="quick-actions">
                    <?php if ($showOnboarding && hasPermission('onboarding.create')): ?>
                        <a href="vendor-onboarding.php" class="quick-action-btn">
                            <img src="app/icons/plus-square.svg" alt="" width="16" height="16" style="vertical-align: middle;"> <?php echo e(t('index.new_vendor_request')); ?>
                        </a>
                    <?php endif; ?>
                    <?php if ($showFairModule): ?>
                        <a href="fair-analysis.php" class="quick-action-btn secondary">
                            <img src="app/icons/file-07.svg" alt="" width="18" height="18" style="vertical-align: middle;"> <?php echo e(t('index.new_fair_analysis')); ?>
                        </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Modules Section: no heading when this user has no module -->
                <?php ob_start(); ?>
                    <?php if ($dashShow('fair_analysis')): ?>
                    <a href="fair_dashboard.php" class="module-card">
                        <div class="icon"><img src="app/icons/file-07.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('index.fair_risk_analysis')); ?></h3>
                        <p><?php echo e(t('index.fair_risk_analysis_desc')); ?></p>
                        <span class="tag"><?php echo e(t('index.risk_assessment')); ?></span>
                    </a>
                    <?php endif; ?>

                    <?php if ($dashShow('vendor_onboarding')): ?>
                    <a href="vendor-onboarding-list.php" class="module-card">
                        <div class="icon"><img src="app/icons/book-open-01.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('index.vendor_onboarding')); ?></h3>
                        <p><?php echo e(t('index.vendor_onboarding_desc')); ?></p>
                        <span class="tag"><?php echo e(t('index.stakeholder_portal')); ?></span>
                    </a>
                    <?php endif; ?>

                    <?php if ($dashShow('contracts')): ?>
                    <a href="procurement-contracts.php" class="module-card">
                        <div class="icon"><img src="app/icons/file-06.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('index.contracts')); ?></h3>
                        <p><?php echo e(t('index.contracts_desc')); ?></p>
                        <span class="tag"><?php echo e(t('index.procurement')); ?></span>
                    </a>
                    <?php endif; ?>

                    <?php if ($dashShow('srs_scoring')): ?>
                    <a href="vendor-srs-list.php" class="module-card">
                        <div class="icon"><img src="app/icons/file-shield-02.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('index.srs_scoring')); ?></h3>
                        <p><?php echo e(t('index.srs_scoring_desc')); ?></p>
                        <?php if ($srsStats['vendors_with_scores'] > 0): ?>
                        <span class="tag" style="background: #ecfdf5; color: #065f46;"><?php echo $srsStats['vendors_with_scores']; ?> Vendors Scored</span>
                        <?php else: ?>
                        <span class="tag"><?php echo e(t('index.security_ratings')); ?></span>
                        <?php endif; ?>
                    </a>
                    <?php endif; ?>

                    <?php if (($isAdmin || $isCyberTPRM || $isAuditor) && ($ssRequestCounts['awaiting_review'] + $ssRequestCounts['awaiting_response']) > 0): ?>
                    <a href="shadow-saas-requests.php" class="module-card" id="ss-requests-card">
                        <div class="icon"><img src="app/icons/alert-square.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('index.saas_requests')); ?></h3>
                        <p><?php echo e(t('index.saas_requests_desc', (int)$ssRequestCounts['awaiting_response'])); ?></p>
                        <?php if ($ssRequestCounts['awaiting_review'] > 0): ?>
                        <span class="tag" style="background: #fef3c7; color: #92400e;"><?php echo e(t('index.saas_requests_review', (int)$ssRequestCounts['awaiting_review'])); ?></span>
                        <?php else: ?>
                        <span class="tag"><?php echo e(t('index.saas_requests_tag')); ?></span>
                        <?php endif; ?>
                    </a>
                    <?php endif; ?>

                    <?php if ($postureCard): ?>
                    <a href="shadow-saas-posture.php" class="module-card" id="posture-card">
                        <div class="icon"><img src="app/icons/alert-square.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('index.posture_management')); ?></h3>
                        <p><?php echo e(t('index.posture_management_desc', (int)$postureCard['score'], (int)$postureCard['fail'], (int)$postureCard['tenants'])); ?></p>
                        <?php if ($postureCard['pending'] > 0 && $postureCanApprove): ?>
                        <span class="tag" style="background: #fef3c7; color: #92400e;"><?php echo e(t('index.posture_waivers_pending', (int)$postureCard['pending'])); ?></span>
                        <?php elseif ($postureCard['high_fail'] > 0): ?>
                        <span class="tag" style="background: #fee2e2; color: #991b1b;"><?php echo e(t('index.posture_high_failing', (int)$postureCard['high_fail'])); ?></span>
                        <?php else: ?>
                        <span class="tag"><?php echo e(t('index.posture_tag')); ?></span>
                        <?php endif; ?>
                    </a>
                    <?php endif; ?>

                    <?php if ($dashShow('vendor_assessments')): ?>
                    <a href="vendor-assessments.php" class="module-card">
                        <div class="icon"><img src="app/icons/file-shield-02.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('index.vendor_assessments')); ?></h3>
                        <p><?php echo e(t('index.vendor_assessments_desc')); ?></p>
                        <span class="tag"><?php echo e(t('index.security_questionnaires')); ?></span>
                    </a>
                    <?php endif; ?>

                    <?php if ($dashShow('annual_reviews')): ?>
                    <a href="vendor-annual-reviews-list.php" class="module-card" id="annual-reviews-card">
                        <div class="icon"><img src="app/icons/calendar-check-01.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('index.annual_reviews_module')); ?></h3>
                        <p><?php echo e(t('index.annual_reviews_module_desc')); ?></p>
                        <span class="tag"><?php echo e(t('index.annual_reviews_module_tag')); ?></span>
                    </a>
                    <?php endif; ?>

                    <?php if ($dashShow('grc_compliance')): ?>
                    <a href="grc-dashboard.php" class="module-card" id="grc-card">
                        <div class="icon"><img src="app/icons/file-shield-02.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('index.grc_module')); ?></h3>
                        <p><?php echo e(t('index.grc_module_desc')); ?></p>
                        <span class="tag"><?php echo e(t('index.grc_module_tag')); ?></span>
                    </a>
                    <?php endif; ?>
<?php require __DIR__ . '/grc-contributor-card.php'; ?>
                    <?php if ($clmTasksWaiting > 0): ?>
                    <a href="my-clm-tasks.php" class="module-card" id="clm-tasks-card">
                        <div class="icon"><img src="app/icons/file-07.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('nav.my_clm_tasks')); ?></h3>
                        <p><?php echo e(t('contracts.tk_card')); ?></p>
                        <span class="tag"><?php echo e(t('index.signatures_waiting', $clmTasksWaiting)); ?></span>
                    </a>
                    <?php endif; ?>
                    <?php if ($signaturesWaiting !== null): ?>
                    <a href="signatures-pending.php" class="module-card" id="signatures-card">
                        <div class="icon"><img src="app/icons/edit-04.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('nav.pending_signatures')); ?></h3>
                        <p><?php echo e(t('index.signatures_desc')); ?></p>
                        <span class="tag"><?php echo e(t('index.signatures_waiting', $signaturesWaiting)); ?></span>
                    </a>
                    <?php endif; ?>
                <?php $moduleCards = ob_get_clean(); ?>
                <?php if (trim($moduleCards) !== ''): ?>
                <h2 class="section-title"><?php echo e(t('index.modules')); ?></h2>
                <div class="module-grid">
<?php echo $moduleCards; ?>
                </div>
                <?php endif; ?>

                <?php if ($dashShow('cyber_todo') && !empty($cyberTodoItems)): ?>
                <!-- Cyber To-Do Section -->
                <h2 class="section-title"><?php echo e(t('index.cyber_todo')); ?></h2>
                <div class="cyber-todo-section" style="background: white; border: 1px solid #e5e7eb; border-radius: 10px; padding: 20px; margin-bottom: 30px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <p style="margin: 0; color: #666; font-size: 13px;"><?php echo e(t('index.cyber_todo_desc')); ?></p>
                        <a href="cyber-todo.php" style="font-size: 13px; color: var(--theme-header-color); text-decoration: none;"><?php echo e(t('index.view_all')); ?> &rarr;</a>
                    </div>
                    <div class="todo-list" style="display: flex; flex-direction: column; gap: 10px;">
                        <?php
                        $displayedItems = array_slice($cyberTodoItems, 0, 8);
                        foreach ($displayedItems as $item):
                        ?>
                        <div class="todo-item" style="display: flex; align-items: center; gap: 12px; padding: 12px 15px; background: #f9fafb; border-radius: 8px; border-left: 4px solid <?php echo e($item['badge_color']); ?>;">
                            <div style="flex: 1; min-width: 0;">
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                    <span style="font-weight: 500; color: #333; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo e($item['title']); ?></span>
                                    <span style="font-size: 10px; padding: 2px 8px; border-radius: 10px; background: <?php echo e($item['badge_color']); ?>20; color: <?php echo e($item['badge_color']); ?>; font-weight: 500; white-space: nowrap;"><?php echo e($item['badge']); ?></span>
                                </div>
                                <div style="font-size: 12px; color: #666; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo e($item['description']); ?></div>
                            </div>
                            <?php if (!$isAuditor): ?>
                            <div style="position: relative;" class="snooze-wrapper">
                                <button type="button" class="snooze-toggle" style="padding: 5px 10px; background: #f3f4f6; color: #6b7280; border: 1px solid #d1d5db; border-radius: 4px; font-size: 11px; cursor: pointer; white-space: nowrap;" title="<?php echo e(t('index.snooze_this_item')); ?>">&#9716; <?php echo e(t('index.snooze')); ?> &#9662;</button>
                                <div class="snooze-dropdown" style="display: none; position: absolute; right: 0; top: 100%; margin-top: 4px; background: white; border: 1px solid #e5e7eb; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); z-index: 100; min-width: 130px;">
                                    <?php foreach ([5, 10, 30] as $days): ?>
                                    <form method="post" style="margin: 0;">
                                        <input type="hidden" name="snooze_todo" value="1">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="todo_type" value="<?php echo e($item['type'] ?? ''); ?>">
                                        <input type="hidden" name="reference_type" value="<?php echo e($item['reference_type'] ?? ''); ?>">
                                        <input type="hidden" name="reference_id" value="<?php echo intval($item['reference_id'] ?? 0); ?>">
                                        <input type="hidden" name="snooze_days" value="<?php echo $days; ?>">
                                        <button type="submit" style="display: block; width: 100%; padding: 8px 14px; background: none; border: none; text-align: left; font-size: 12px; color: #374151; cursor: pointer; white-space: nowrap;"
                                            onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='none'"><?php echo $days; ?> days</button>
                                    </form>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            <a href="<?php echo e($item['link']); ?>" style="padding: 6px 12px; background: var(--theme-header-color); color: white; border-radius: 4px; text-decoration: none; font-size: 12px; white-space: nowrap;"><?php echo e(t('index.view')); ?></a>
                        </div>
                        <?php endforeach; ?>
                        <?php if (count($cyberTodoItems) > 8): ?>
                        <div style="text-align: center; padding: 10px;">
                            <a href="cyber-todo.php" style="color: var(--theme-header-color); text-decoration: none; font-size: 13px;">
                                + <?php echo count($cyberTodoItems) - 8; ?> more items
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($isAdmin && $dashShow('system_admin')): ?>
                <!-- Admin Section -->
                <h2 class="section-title"><?php echo e(t('index.administration')); ?></h2>
                <div class="module-grid">
                    <a href="admin.php" class="module-card">
                        <div class="icon"><img src="app/icons/key-01.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('index.system_administration')); ?></h3>
                        <p><?php echo e(t('index.system_administration_desc')); ?></p>
                        <span class="tag"><?php echo e(t('index.admin_only')); ?></span>
                    </a>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </main>
        </div>

        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme['footer_logo_url'])): ?>
                            <a class="brand" href="index.php">
                                <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="<?php echo e(t('index.footer_logo_alt')); ?>" style="max-height: 45px;">
                            </a>
                        <?php endif; ?>
                        <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                    </div>
                    <p class="rights" style="margin: 0;">
                        <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                        <span class="copyright-year"><?php echo date('Y'); ?></span><span>.&nbsp;</span>
                        <span><?php echo e(t('index.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>
    <script src="app/js/vendor-search.js?v=3.1.0"></script>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
