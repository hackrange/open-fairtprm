<?php /*
   includes/sidebar_nav.php: The GRC module for a GRC contributor: the questionnaire, their tasks and the risks they
   own. Included in place; runs in the page's scope.
*/ ?>
    <details class="sidebar-module" id="module-grc" open>
        <summary class="sidebar-module-header">
            <span class="module-label"><?php echo e(t('nav.module.grc')); ?></span>
        </summary>
        <div class="sidebar-module-body">
    <details class="sidebar-section" open>
        <summary class="sidebar-section-title"><?php echo e(t('nav.section.assessment_audit')); ?></summary>
        <ul class="sidebar-nav">
            <li>
                <a href="grc-tasks.php"<?php echo $_isActive('grc_tasks') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/calendar-check-01.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.task_inbox')); ?></span>
                    <?php if ($grcMyTaskCount > 0): ?>
                    <span class="badge"><?php echo $grcMyTaskCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="grc-assessment.php"<?php echo $_isActive('grc_assessment') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/check-square-broken.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.assessment_questionnaire')); ?></span>
                </a>
            </li>
            <li>
                <a href="grc-risks.php"<?php echo $_isActive('grc_risks') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/alert-square.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.risk_register')); ?></span>
                </a>
            </li>
        </ul>
    </details>
    </div><!-- /.sidebar-module-body -->
    </details><!-- /#module-grc -->
