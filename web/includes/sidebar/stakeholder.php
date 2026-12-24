<?php /*
   includes/sidebar_nav.php: The short menu shown to stakeholder-only users. Included in place; runs in the page's
   scope.
*/ ?>
    <!-- Simplified sidebar for stakeholder-only users -->
    <details class="sidebar-section" open>
        <summary class="sidebar-section-title"><?php echo e(t('nav.section.vendor_onboarding')); ?><?php echo navSettingsGear('nav.section.vendor_onboarding'); ?></summary>
        <ul class="sidebar-nav">
            <li>
                <a href="index.php"<?php echo $_isActive('dashboard') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/home-03.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.dashboard')); ?></span>
                </a>
            </li>
            <li>
                <a href="vendor-onboarding-list.php"<?php echo $_isActive('vendor_onboarding') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/book-open-01.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.my_vendors')); ?></span>
                    <?php if ($pendingRequestCount > 0): ?>
                    <span class="badge"><?php echo $pendingRequestCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="vendor-onboarding-list.php?view=tasks"<?php echo $_isActive('vendor_onboarding_tasks') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/book-open-01.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.vendor_tasks')); ?></span>
                    <?php if ($vendorTaskCount > 0): ?>
                    <span class="badge"><?php echo $vendorTaskCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php if (hasPermission('annual_review.read_assigned') || hasGroup('stakeholder')): ?>
            <li>
                <a href="vendor-annual-reviews-list.php?filter=all"<?php echo $_isActive('annual_reviews') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/calendar-check-01.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.required_annual_review')); ?></span>
                    <?php if ($stakeholderAnnualReviewCount > 0): ?>
                    <span class="badge"><?php echo $stakeholderAnnualReviewCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endif; ?>
            <li>
                <a href="vendor-onboarding.php"<?php echo $_isActive('new_request') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/plus-square.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.new_request')); ?></span>
                </a>
            </li>
        </ul>
    </details>

    <details class="sidebar-section"<?php echo $_isActive(['open_cases', 'assigned_to_me_cases', 'closed_cases', 'expiring_contracts_cases', 'cyber_todo', 'cyber_todo_assigned']) ? ' open' : ''; ?>>
        <summary class="sidebar-section-title"><?php echo e(t('nav.section.case_management')); ?><?php echo navSettingsGear('nav.section.case_management'); ?></summary>
        <ul class="sidebar-nav">
            <li>
                <a href="vendor-onboarding-list.php?view=open_cases"<?php echo $_isActive('open_cases') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/edit-04.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.opened_cases')); ?></span>
                    <?php if ($openCasesCount > 0): ?>
                    <span class="badge"><?php echo $openCasesCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="vendor-onboarding-list.php?view=assigned_to_me"<?php echo $_isActive('assigned_to_me_cases') ? ' class="active"' : ''; ?> style="padding-left: 32px;">
                    <span class="icon"><img src="app/icons/user-left-01.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.cases_assigned_to_me')); ?></span>
                    <?php if ($assignedToMeCasesCount > 0): ?>
                    <span class="badge"><?php echo $assignedToMeCasesCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="vendor-onboarding-list.php?view=closed_cases"<?php echo $_isActive('closed_cases') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/check-square-broken.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.closed_cases')); ?></span>
                    <?php if ($closedCasesCount > 0): ?>
                    <span class="badge"><?php echo $closedCasesCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php if ($isAdmin || $isProcurement || $isCyberTPRM || $isAuditor): ?>
            <li>
                <a href="vendor-onboarding-list.php?view=expiring_contracts"<?php echo $_isActive('expiring_contracts_cases') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/file-06.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.expiring_contracts')); ?></span>
                    <?php if ($expiringContractCasesCount > 0): ?>
                    <span class="badge"><?php echo $expiringContractCasesCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endif; ?>
            <?php if ($isCyberTPRM || $isAdmin || $isAuditor): ?>
            <li>
                <a href="cyber-todo.php"<?php echo $_isActive('cyber_todo') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/check-square-broken.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.cyber_todo')); ?></span>
                    <?php if (!empty($cyberTodoItems)): ?>
                    <span class="badge"><?php echo count($cyberTodoItems); ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="cyber-todo.php?assigned=<?php echo $user['id']; ?>"<?php echo $_isActive('cyber_todo_assigned') ? ' class="active"' : ''; ?> style="padding-left: 32px;">
                    <span class="icon"><img src="app/icons/user-left-01.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.todo_assigned_to_me')); ?></span>
                    <?php if ($cyberTodoAssignedCount > 0): ?>
                    <span class="badge"><?php echo $cyberTodoAssignedCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endif; ?>
            <?php if ($grcMyTaskCount > 0 && !$isGrcContributor): ?>
            <li>
                <a href="grc-tasks.php"<?php echo $_isActive('grc_tasks') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/calendar-check-01.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.grc_task_inbox')); ?></span>
                    <span class="badge"><?php echo $grcMyTaskCount; ?></span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </details>

    <?php if ($isGrcContributor) require __DIR__ . '/grc-contributor.php'; ?>

    <?php
        // A stakeholder who is also in Posture Management (posture.view) keeps
        // the Posture Management and ITDR links (same rule as the full sidebar).
        $_ssPostureNavStk = function_exists('getAppConfig') && getAppConfig('grip_enabled', '0') === '1' && hasPermission('posture.view');
    ?>
    <?php if ($_ssPostureNavStk): ?>
    <details class="sidebar-section"<?php echo $_isActive(['shadow_saas_posture', 'shadow_saas_itdr']) ? ' open' : ''; ?>>
        <summary class="sidebar-section-title"><?php echo e(t('nav.section.modules')); ?><?php echo navSettingsGear('nav.section.modules'); ?></summary>
        <ul class="sidebar-nav">
            <li>
                <a href="shadow-saas-posture.php"<?php echo $_isActive('shadow_saas_posture') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/alert-square.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.ss_posture_management')); ?></span>
                </a>
            </li>
            <li>
                <a href="shadow-saas-itdr.php"<?php echo $_isActive('shadow_saas_itdr') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/alert-square.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.ss_itdr')); ?></span>
                </a>
            </li>
        </ul>
    </details>
    <?php endif; ?>

    <details class="sidebar-section"<?php echo $_isActive('profile') ? ' open' : ''; ?>>
        <summary class="sidebar-section-title"><?php echo e(t('nav.section.account')); ?><?php echo navSettingsGear('nav.section.account'); ?></summary>
        <ul class="sidebar-nav">
            <li>
                <a href="profile.php"<?php echo $_isActive('profile') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/image-user.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.my_profile')); ?></span>
                </a>
            </li>
        </ul>
    </details>
