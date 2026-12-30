<?php /*
   includes/sidebar_nav.php: The TPRM module of the full menu. Included in place; runs in the page's scope.
*/ ?>
<?php ob_start(); // Kept back below when this user has no link in the module. ?>
    <!-- ═══════════ TPRM Module (collapsible) ═══════════ -->
    <details class="sidebar-module" id="module-tprm" open>
        <summary class="sidebar-module-header">
            <span class="module-label"><?php echo e(t('nav.module.tprm')); ?></span>
            <?php if ($breachAlertCount > 0): ?>
            <span style="background:#dc2626;color:#fff;font-size:10px;padding:2px 7px;border-radius:10px;margin-left:6px;font-weight:600;"><?php echo $breachAlertCount; ?> Breach<?php echo $breachAlertCount > 1 ? 'es' : ''; ?></span>
            <?php endif; ?>
        </summary>
        <div class="sidebar-module-body">

    <!-- Breach / Cyber Alerts (prominent, above Stakeholders) -->
    <?php if ($isAdmin || $isCyberTPRM || $isAuditor): ?>
    <details class="sidebar-section"<?php echo $_isActive('breach_alerts') || $breachAlertCount > 0 ? ' open' : ''; ?>>
        <summary class="sidebar-section-title"><?php echo e(t('nav.section.breach_alerts')); ?><?php echo navSettingsGear('nav.section.breach_alerts'); ?></summary>
        <ul class="sidebar-nav">
            <li>
                <a href="breach-alerts.php"<?php echo $_isActive('breach_alerts') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/announcement-03.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.breach_alerts')); ?></span>
                    <?php if ($breachAlertCount > 0): ?>
                    <span class="badge" style="background:#dc2626;"><?php echo $breachAlertCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>
    </details>
    <?php endif; ?>

    <?php if ($showOnboarding): ?>
    <details class="sidebar-section"<?php echo $_isActive(['vendor_onboarding', 'vendor_onboarding_tasks', 'new_request']) ? ' open' : ''; ?>>
        <summary class="sidebar-section-title"><?php echo e(t('nav.section.stakeholders')); ?><?php echo navSettingsGear('nav.section.stakeholders'); ?></summary>
        <ul class="sidebar-nav">
            <li>
                <a href="vendor-onboarding-list.php"<?php echo $_isActive('vendor_onboarding') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/book-open-01.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.vendor_onboarding')); ?></span>
                </a>
            </li>
            <?php if (!$isAuditor || $isStakeholderGroup): ?>
            <li>
                <a href="vendor-onboarding.php"<?php echo $_isActive('new_request') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/plus-square.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.new_request')); ?></span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </details>
    <?php endif; ?>

    <!-- Annual Reviews Section -->
    <?php if ($showOnboarding || $isCyberTPRM || $isAdmin): ?>
    <details class="sidebar-section"<?php echo $_isActive('annual_reviews') ? ' open' : ''; ?>>
        <summary class="sidebar-section-title"><?php echo e(t('nav.section.annual_reviews')); ?><?php echo navSettingsGear('nav.section.annual_reviews'); ?></summary>
        <ul class="sidebar-nav">
            <li>
                <a href="vendor-annual-reviews-list.php"<?php echo $_isActive('annual_reviews') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/calendar-check-01.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.vendor_reviews')); ?></span>
                    <?php if ($annualReviewCount > 0): ?>
                    <span class="badge"><?php echo $annualReviewCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>
    </details>
    <?php endif; ?>

    <?php if ($_canOpenCases): ?>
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
            <?php if ($grcMyTaskCount > 0 && !$showGRCModule && !$isGrcContributor): ?>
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
    <?php endif; ?>

    <?php if ($isAdmin || $isProcurement || $isCyberTPRM || $isAuditor): ?>
    <details class="sidebar-section"<?php echo $_isActive(['contracts', 'cyber_status']) ? ' open' : ''; ?>>
        <summary class="sidebar-section-title"><?php echo e(t('nav.section.procurement')); ?><?php echo navSettingsGear('nav.section.procurement'); ?></summary>
        <ul class="sidebar-nav">
            <li>
                <a href="procurement-contracts.php"<?php echo $_isActive('contracts') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/file-06.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.contracts')); ?></span>
                    <?php if ($expiringContractsCount > 0): ?>
                    <span class="badge"><?php echo $expiringContractsCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php if ($isAdmin || $isProcurement || $isCyberTPRM): ?>
            <li>
                <a href="procurement-cyber-status.php"<?php echo $_isActive('cyber_status') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/file-shield-02.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.cyber_status')); ?></span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </details>
    <?php endif; ?>

    <?php
        // Legal, while an optional legal module (Admin > Features) is on:
        // CCPA Vendors (CCPA module) for admin, cyber_tprm and the legal group;
        // Contracts (CLM module) for them and procurement, who open requests.
        $_legalSide = ($isAdmin || $isCyberTPRM || hasGroup('legal'));
        $_legalCcpaOn = $_legalSide && class_exists('VendorAssessmentService') && VendorAssessmentService::moduleEnabled('ccpa');
        $_legalClmOn = ($_legalSide || hasGroup('procurement')) && class_exists('VendorAssessmentService') && VendorAssessmentService::moduleEnabled('clm');
        $_legalNav = $_legalCcpaOn || $_legalClmOn;
    ?>
    <?php if ($_legalNav): ?>
    <details class="sidebar-section"<?php echo $_isActive(['legal_ccpa', 'legal_contracts', 'legal_clm_dashboard', 'contract_terms', 'legal_obligations', 'legal_service_credits', 'legal_templates']) ? ' open' : ''; ?>>
        <summary class="sidebar-section-title"><?php echo e(t('nav.section.legal')); ?><?php if (($_ctReview ?? 0) > 0): ?><span class="nav-inside" data-n="<?php echo (int)$_ctReview; ?>" title="<?php echo e(t('nav.contracts_waiting', $_ctReview)); ?>"></span><?php endif; ?><?php echo navSettingsGear('nav.section.legal'); ?></summary>
        <ul class="sidebar-nav">
            <?php if ($_legalClmOn): ?>
            <li>
                <a href="legal-contracts.php"<?php echo $_isActive('legal_contracts') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/file-07.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.contracts_clm')); ?></span>
                    <?php if (($_ctReview ?? 0) > 0): ?><span class="badge" id="navContractsCount" title="<?php echo e(t('nav.contracts_waiting', $_ctReview)); ?>"><?php echo (int)$_ctReview; ?></span><?php endif; ?>
                </a>
            </li>
            <li>
                <a href="legal-clm-dashboard.php"<?php echo $_isActive('legal_clm_dashboard') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/bar-chart-square-02.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.clm_dashboard')); ?></span>
                </a>
            </li>
            <li>
                <a href="contract-terms.php" id="navContractTerms"<?php echo $_isActive('contract_terms') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/search-refraction.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('contracts.ts_heading')); ?></span>
                </a>
            </li>
            <li>
                <a href="legal-obligations.php" id="navObligations"<?php echo $_isActive('legal_obligations') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/calendar-date.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('contracts.ob_heading')); ?></span>
                </a>
            </li>
            <li>
                <a href="legal-service-credits.php" id="navServiceCredits"<?php echo $_isActive('legal_service_credits') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/clock.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('contracts.sl_heading')); ?></span>
                </a>
            </li>
            <li>
                <a href="legal-templates.php" id="navTemplates"<?php echo $_isActive('legal_templates') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/file-07.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('contracts.lib_heading')); ?></span>
                </a>
            </li>
            <?php endif; ?>
            <?php if ($_legalCcpaOn): ?>
            <li>
                <a href="legal-ccpa-vendors.php"<?php echo $_isActive('legal_ccpa') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/file-shield-02.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.ccpa_vendors')); ?></span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </details>
    <?php endif; ?>

    <?php
        // Tenant-scoped posture users (posture.view: the Posture Management group
        // or a custom group given it) get just the Posture Management and ITDR
        // links, and only while Grip is enabled.
        $_ssPostureNav = !($isAdmin || $isCyberTPRM || $isAuditor)
            && function_exists('getAppConfig') && getAppConfig('grip_enabled', '0') === '1'
            && hasPermission('posture.view');
    ?>
    <?php if ($showFairModule || $showSRSModule || $_ssPostureNav): ?>
    <details class="sidebar-section"<?php echo $_isActive(['fair', 'fair_scenarios', 'srs', 'vendor_domains', '4th_party', 'cve_search', 'shadow_saas', 'shadow_saas_new', 'shadow_saas_posture', 'shadow_saas_itdr', 'shadow_saas_ai_apps', 'shadow_saas_ai_agents', 'shadow_saas_ai_dashboard', 'shadow_saas_compliance', 'shadow_saas_requests']) ? ' open' : ''; ?>>
        <summary class="sidebar-section-title"><?php echo e(t('nav.section.modules')); ?><?php echo navSettingsGear('nav.section.modules'); ?></summary>
        <ul class="sidebar-nav">
            <?php if ($showFairModule): ?>
            <li>
                <a href="fair_dashboard.php"<?php echo $_isActive('fair') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/file-07.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.fair_analysis')); ?></span>
                </a>
            </li>
            <?php if (canUseFairScenarios()): ?>
            <li>
                <a href="fair-scenarios.php"<?php echo $_isActive('fair_scenarios') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/bar-chart-11.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.fair_scenarios')); ?></span>
                </a>
            </li>
            <?php endif; ?>
            <?php endif; ?>
            <?php if ($showSRSModule): ?>
            <li>
                <a href="vendor-srs-list.php"<?php echo $_isActive('srs') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/file-shield-02.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.srs_scoring')); ?></span>
                    <?php if ($srsStats['needs_rescore'] > 0): ?>
                    <span class="badge"><?php echo $srsStats['needs_rescore']; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endif; ?>
            <?php if ($showVendorDomains): ?>
            <li>
                <a href="vendor-domains.php"<?php echo $_isActive('vendor_domains') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/globe-01.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e($vendorDomainsDisplayName); ?></span>
                </a>
            </li>
            <?php endif; ?>
            <?php if ($showSRSModule): ?>
            <li>
                <a href="fourth-party-risk.php"<?php echo $_isActive('4th_party') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/dice-6.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.fourth_party_risk')); ?></span>
                </a>
            </li>
            <li>
                <a href="fourth-party-risk.php?mode=cve"<?php echo $_isActive('cve_search') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/search-refraction.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.cve_search')); ?></span>
                </a>
            </li>
            <li>
                <a href="fourth-party-risk.php?mode=subprocessors"<?php echo $_isActive('subprocessors') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/users-01.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.subprocessors')); ?></span>
                    <?php if ($fourthPartyWaitingCount > 0): ?>
                    <span class="badge" title="<?php echo e(t('fourth-party-risk.fp_waiting')); ?>"><?php echo $fourthPartyWaitingCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endif; ?>
            <?php if ($isAdmin || $isCyberTPRM || $isAuditor): ?>
            <?php
                // With Grip connected, Shadow SaaS becomes a collapsible group of the
                // Grip-backed views. Native <details>, so no script (CSP-safe).
                $_gripNav = function_exists('getAppConfig') && getAppConfig('grip_enabled', '0') === '1';
                $_ssAiPages = ['shadow_saas_ai_dashboard', 'shadow_saas_ai_apps', 'shadow_saas_ai_agents'];
                $_ssPosturePages = ['shadow_saas_compliance', 'shadow_saas_posture'];
                $_ssPages = array_merge(['shadow_saas', 'shadow_saas_new', 'shadow_saas_itdr', 'shadow_saas_requests'], $_ssAiPages, $_ssPosturePages);
                // Posture waiver requests awaiting an approver (admin / cyber_tprm).
                $_ssPostureReqCount = 0;
                if ($_gripNav && ($isAdmin || $isCyberTPRM)) {
                    try {
                        $_ssPostureReqCount = (int)(Database::getInstance()->fetchOne("SELECT COUNT(*) AS n FROM shadow_saas_posture_waiver_requests WHERE status = 'pending'")['n'] ?? 0);
                    } catch (Throwable $e) { $_ssPostureReqCount = 0; }
                }
            ?>
            <?php if ($_gripNav): ?>
            <li class="sb-group">
                <details<?php echo $_isActive($_ssPages) ? ' open' : ''; ?>>
                    <summary class="sb-group-head<?php echo $_isActive($_ssPages) ? ' sb-group-active' : ''; ?>">
                        <span class="icon"><img src="app/icons/alert-square.svg" alt="" width="18" height="18"></span>
                        <span><?php echo e(t('nav.shadow_saas')); ?></span>
                        <?php if ($shadowSaasCount > 0): ?>
                        <span class="badge"><?php echo $shadowSaasCount; ?></span>
                        <?php endif; ?>
                    </summary>
                    <ul class="sidebar-nav sb-sub">
                        <li><a href="shadow-saas.php"<?php echo $_isActive('shadow_saas') ? ' class="active"' : ''; ?>><span><?php echo e(t('nav.ss_applications')); ?></span></a></li>
                        <li><a href="shadow-saas-new.php"<?php echo $_isActive('shadow_saas_new') ? ' class="active"' : ''; ?>><span><?php echo e(t('nav.ss_new')); ?></span></a></li>
                        <li class="sb-group">
                            <details<?php echo $_isActive($_ssAiPages) ? ' open' : ''; ?>>
                                <summary class="sb-group-head"><span><?php echo e(t('nav.ss_ai_security')); ?></span></summary>
                                <ul class="sidebar-nav sb-sub">
                                    <li><a href="shadow-saas-ai-dashboard.php"<?php echo $_isActive('shadow_saas_ai_dashboard') ? ' class="active"' : ''; ?>><span><?php echo e(t('nav.ss_ai_dashboard')); ?></span></a></li>
                                    <li><a href="shadow-saas-ai-apps.php"<?php echo $_isActive('shadow_saas_ai_apps') ? ' class="active"' : ''; ?>><span><?php echo e(t('nav.ss_ai_apps')); ?></span></a></li>
                                    <li><a href="shadow-saas-ai-agents.php"<?php echo $_isActive('shadow_saas_ai_agents') ? ' class="active"' : ''; ?>><span><?php echo e(t('nav.ss_ai_agents')); ?></span></a></li>
                                </ul>
                            </details>
                        </li>
                        <li class="sb-group">
                            <details<?php echo $_isActive($_ssPosturePages) ? ' open' : ''; ?>>
                                <summary class="sb-group-head"><span><?php echo e(t('nav.ss_posture')); ?></span></summary>
                                <ul class="sidebar-nav sb-sub">
                                    <li><a href="shadow-saas-compliance.php"<?php echo $_isActive('shadow_saas_compliance') ? ' class="active"' : ''; ?>><span><?php echo e(t('nav.ss_compliance_posture')); ?></span></a></li>
                                    <li><a href="shadow-saas-posture.php"<?php echo $_isActive('shadow_saas_posture') ? ' class="active"' : ''; ?>><span><?php echo e(t('nav.ss_posture_management')); ?></span><?php if ($_ssPostureReqCount > 0): ?><span class="badge" title="<?php echo e(t('shadow-saas-waiver.pending_approval')); ?>"><?php echo $_ssPostureReqCount; ?></span><?php endif; ?></a></li>
                                </ul>
                            </details>
                        </li>
                        <li><a href="shadow-saas-itdr.php"<?php echo $_isActive('shadow_saas_itdr') ? ' class="active"' : ''; ?>><span><?php echo e(t('nav.ss_itdr')); ?></span></a></li>
                        <?php if ($shadowSaasRequestsNav): ?>
                        <li><a href="shadow-saas-requests.php"<?php echo $_isActive('shadow_saas_requests') ? ' class="active"' : ''; ?>><span><?php echo e(t('nav.ss_requests')); ?></span><?php if ($shadowSaasRequestCount > 0): ?><span class="badge"><?php echo (int)$shadowSaasRequestCount; ?></span><?php endif; ?></a></li>
                        <?php endif; ?>
                    </ul>
                </details>
            </li>
            <?php elseif ($shadowSaasRequestsNav): ?>
            <li class="sb-group">
                <details<?php echo $_isActive(['shadow_saas', 'shadow_saas_requests']) ? ' open' : ''; ?>>
                    <summary class="sb-group-head<?php echo $_isActive(['shadow_saas', 'shadow_saas_requests']) ? ' sb-group-active' : ''; ?>">
                        <span class="icon"><img src="app/icons/alert-square.svg" alt="" width="18" height="18"></span>
                        <span><?php echo e(t('nav.shadow_saas')); ?></span>
                        <?php if ($shadowSaasCount + $shadowSaasRequestCount > 0): ?>
                        <span class="badge"><?php echo $shadowSaasCount + $shadowSaasRequestCount; ?></span>
                        <?php endif; ?>
                    </summary>
                    <ul class="sidebar-nav sb-sub">
                        <li><a href="shadow-saas.php"<?php echo $_isActive('shadow_saas') ? ' class="active"' : ''; ?>><span><?php echo e(t('nav.ss_applications')); ?></span><?php if ($shadowSaasCount > 0): ?><span class="badge"><?php echo (int)$shadowSaasCount; ?></span><?php endif; ?></a></li>
                        <li><a href="shadow-saas-requests.php"<?php echo $_isActive('shadow_saas_requests') ? ' class="active"' : ''; ?>><span><?php echo e(t('nav.ss_requests')); ?></span><?php if ($shadowSaasRequestCount > 0): ?><span class="badge"><?php echo (int)$shadowSaasRequestCount; ?></span><?php endif; ?></a></li>
                    </ul>
                </details>
            </li>
            <?php else: ?>
            <li>
                <a href="shadow-saas.php"<?php echo $_isActive('shadow_saas') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/alert-square.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.shadow_saas')); ?></span>
                    <?php if ($shadowSaasCount > 0): ?>
                    <span class="badge"><?php echo $shadowSaasCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endif; ?>
            <?php elseif ($_ssPostureNav): ?>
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
            <?php endif; ?>
        </ul>
    </details>
    <?php endif; ?>

    <?php if ($isAdmin || $isCyberTPRM || $isAuditor || (!$isProcurementOnly && $isProcurement) || $isStakeholderGroup || hasPermission('assessment.send_assigned')): ?>
    <details class="sidebar-section"<?php echo $_isActive(['assessments', 'assessments_pending', 'assessments_in_progress', 'assessments_completed']) ? ' open' : ''; ?>>
        <summary class="sidebar-section-title"><?php echo e(t('nav.section.vendor_assessments')); ?><?php echo navSettingsGear('nav.section.vendor_assessments'); ?></summary>
        <ul class="sidebar-nav">
            <li>
                <a href="vendor-assessments.php"<?php echo $_isActive('assessments') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/file-shield-02.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.all_assessments')); ?></span>
                </a>
            </li>
            <li>
                <a href="vendor-assessments.php?status=pending"<?php echo $_isActive('assessments_pending') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/calendar-date.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.pending')); ?></span>
                </a>
            </li>
            <li>
                <a href="vendor-assessments.php?status=in_progress"<?php echo $_isActive('assessments_in_progress') ? ' class="active"' : ''; ?>>
                    <span class="icon"><img src="app/icons/hourglass-01.svg" alt="" width="18" height="18"></span>
                    <span><?php echo e(t('nav.in_progress')); ?></span>
                </a>
            </li>
        </ul>
    </details>
    <?php endif; ?>

    </div><!-- /.sidebar-module-body -->
    </details><!-- /#module-tprm -->
<?php $_tprmHtml = (string)ob_get_clean(); if (str_contains($_tprmHtml, '<li>')) echo $_tprmHtml; unset($_tprmHtml); ?>
