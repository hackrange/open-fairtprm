<?php /*
   includes/sidebar_nav.php: The GRC module of the full menu. Included in place; runs in the page's scope.
*/ ?>
    <?php if ($showGRCModule): ?>
    <!-- ═══════════ GRC Module (collapsible) ═══════════ -->
    <?php $_grcOpen = strncmp((string)$currentPage, 'grc_', 4) === 0 || (!$isAdmin && !$isCyberTPRM && !$isProcurement && !$isAuditor); ?>
    <details class="sidebar-module" id="module-grc"<?php echo $_grcOpen ? ' open' : ''; ?>>
        <summary class="sidebar-module-header">
            <span class="module-label"><?php echo e(t('nav.module.grc')); ?></span>
        </summary>
        <div class="sidebar-module-body">

    <details class="sidebar-section"<?php echo $_isActive(['grc_dashboard', 'grc_frameworks', 'grc_controls', 'grc_crosswalk']) ? ' open' : ''; ?>>
        <summary class="sidebar-section-title"><?php echo e(t('nav.section.compliance')); ?><?php echo navSettingsGear('nav.section.compliance'); ?></summary>
        <ul class="sidebar-nav">
            <li>
                <a href="grc-dashboard.php"<?php echo $_isActive('grc_dashboard') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/home-03.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.grc_dashboard')); ?></span>
                </a>
            </li>
            <li>
                <a href="grc-frameworks.php"<?php echo $_isActive('grc_frameworks') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/file-shield-02.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.frameworks')); ?></span>
                </a>
            </li>
            <li>
                <a href="grc-controls.php"<?php echo $_isActive('grc_controls') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/key-01.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.internal_controls')); ?></span>
                </a>
            </li>
            <li>
                <a href="grc-crosswalk.php"<?php echo $_isActive('grc_crosswalk') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/globe-01.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.framework_crosswalk')); ?></span>
                </a>
            </li>
        </ul>
    </details>

    <details class="sidebar-section"<?php echo $_isActive(['grc_evidence', 'grc_monitors']) ? ' open' : ''; ?>>
        <summary class="sidebar-section-title"><?php echo e(t('nav.section.evidence_monitoring')); ?><?php echo navSettingsGear('nav.section.evidence_monitoring'); ?></summary>
        <ul class="sidebar-nav">
            <li>
                <a href="grc-evidence.php"<?php echo $_isActive('grc_evidence') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/file-07.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.evidence_library')); ?></span>
                    <?php if ($grcEvidenceExpiring > 0): ?>
                    <span class="badge"><?php echo $grcEvidenceExpiring; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="grc-monitors.php"<?php echo $_isActive('grc_monitors') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/search-refraction.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.continuous_monitors')); ?></span>
                    <?php if ($grcMonitorsFailing > 0): ?>
                    <span class="badge badge-danger"><?php echo $grcMonitorsFailing; ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>
    </details>

    <details class="sidebar-section"<?php echo $_isActive(['grc_policies']) ? ' open' : ''; ?>>
        <summary class="sidebar-section-title"><?php echo e(t('nav.section.policy_management')); ?><?php echo navSettingsGear('nav.section.policy_management'); ?></summary>
        <ul class="sidebar-nav">
            <li>
                <a href="grc-policies.php"<?php echo $_isActive('grc_policies') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/book-open-01.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.policies')); ?></span>
                    <?php if ($grcPoliciesDueReview > 0): ?>
                    <span class="badge"><?php echo $grcPoliciesDueReview; ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>
    </details>

    <details class="sidebar-section"<?php echo $_isActive(['grc_assessment', 'grc_tasks', 'grc_audits', 'grc_findings', 'grc_risks', 'grc_gaps']) ? ' open' : ''; ?>>
        <summary class="sidebar-section-title"><?php echo e(t('nav.section.assessment_audit')); ?><?php echo navSettingsGear('nav.section.assessment_audit'); ?></summary>
        <ul class="sidebar-nav">
            <li>
                <a href="grc-fairscore.php"<?php echo $_isActive('grc_fairscore') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/csf-maturity.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.csf_maturity_score')); ?></span>
                </a>
            </li>
            <li>
                <a href="grc-assessment.php"<?php echo $_isActive('grc_assessment') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/check-square-broken.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.assessment_questionnaire')); ?></span>
                </a>
            </li>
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
                <a href="grc-audits.php"<?php echo $_isActive('grc_audits') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/check-square-broken.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.audits')); ?></span>
                    <?php if ($grcOpenFindings > 0): ?>
                    <span class="badge"><?php echo $grcOpenFindings; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="grc-risks.php"<?php echo $_isActive('grc_risks') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/alert-square.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.risk_register')); ?></span>
                </a>
            </li>
            <li>
                <a href="grc-gaps.php"<?php echo $_isActive('grc_gaps') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/search-refraction.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.gaps')); ?></span>
                    <?php if ($grcGapCount > 0): ?>
                    <span class="badge"><?php echo $grcGapCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>
    </details>

    </div><!-- /.sidebar-module-body -->
    </details><!-- /#module-grc -->
    <?php elseif ($isGrcContributor): ?>
<?php require __DIR__ . '/grc-contributor.php'; ?>
    <?php endif; ?>
