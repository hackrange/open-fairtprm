<?php /*
   shadow-saas.php: Top bar, header, import and Zscaler panels, stat tiles, filters. Included in place; runs in the
   page's scope.
*/ ?>
    <div class="page">
        <?php renderImpersonationBanner(); ?>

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
            <?php $currentPage = 'shadow_saas'; include __DIR__ . '/../../../sidebar_nav.php'; ?>

            <main class="main-content">
        <?php if ($gripEnabled || ShadowSaasRequestService::usesFairTprm()): ?>
        <?php $ssTab = 'applications'; include __DIR__ . '/../../../partials/shadow-saas-tabs.php'; ?>
        <?php endif; ?>
        <?php if (!$tableExists): ?>
        <div class="alert alert-warning">
            <strong><?php echo e(t('shadow-saas.table_not_found')); ?></strong> <?php echo e(t('shadow-saas.table_not_found_desc')); ?>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo e($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert alert-success"><?php echo e($success); ?></div>
        <?php endif; ?>

        <!-- Page Header -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 25px; flex-wrap: wrap; gap: 15px;">
            <div>
                <h1 class="page-title" style="margin: 0 0 10px 0;"><?php echo e(t('shadow-saas.heading')); ?></h1>
                <p style="margin: 0; font-size: 13px; color: #6b7280;"><?php echo e(t('shadow-saas.subtitle')); ?></p>
            </div>
            <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                <?php if (!$isAuditor): ?>
                <a href="data:text/csv;charset=utf-8,vendor_name,vendor_domain,description,risk,type%20of%20risk,relationship_manager,number_of_users,application_category,breaches_in_three_years,downloadbytes,uploadbytes,filesharing,mfasupport%0AExample%20Corp,example.com,Cloud%20CRM%20platform,3,Shadow%20IT%3B%20Data%20Leakage,John%20Doe,50,CRM,0,1024,512,Yes,Yes" download="shadow-saas-template.csv" class="btn-sm btn-secondary" style="padding: 8px 16px;"><?php echo e(t('shadow-saas.download_template')); ?></a>
                <button type="button" id="importToggleBtn" class="btn-sm btn-primary" style="padding: 8px 16px;"><?php echo e(t('shadow-saas.import_csv')); ?></button>
                <button type="button" id="zscalerToggleBtn" class="btn-sm btn-secondary" style="padding: 8px 16px;"><?php echo e(t('shadow-saas.zscaler')); ?></button>
                <button type="button" id="addEntryBtn" class="btn-sm btn-success" style="padding: 8px 16px;"><?php echo e(t('shadow-saas.add')); ?></button>
                <?php endif; ?>
                <a href="?export=csv<?php echo $statusFilter !== '' ? '&status=' . urlencode($statusFilter) : '&status=all'; ?><?php echo $searchQuery !== '' ? '&search=' . urlencode($searchQuery) : ''; ?><?php echo $riskFilter !== '' ? '&risk=' . urlencode($riskFilter) : ''; ?><?php echo $riskTypeFilter !== '' ? '&risk_type=' . urlencode($riskTypeFilter) : ''; ?><?php echo $mfaFilter !== '' ? '&mfa=' . urlencode($mfaFilter) : ''; ?><?php echo $gripSanctionFilter !== '' ? '&grip_sanction=' . urlencode($gripSanctionFilter) : ''; ?><?php echo $gripMfaFilter !== '' ? '&grip_mfa=' . urlencode($gripMfaFilter) : ''; ?><?php echo $gripUsageFilter !== '' ? '&grip_usage=' . urlencode($gripUsageFilter) : ''; ?><?php echo $aiFilter !== '' ? '&ai=' . urlencode($aiFilter) : ''; ?>" class="btn-sm btn-secondary" style="padding: 8px 16px;"><?php echo e(t('shadow-saas.export_csv')); ?></a>
            </div>
        </div>

        <?php if (!$isAuditor): ?>
        <!-- Import Section (hidden by default) -->
        <div id="importSection" style="display: none;">
            <div class="import-card">
                <h3><?php echo e(t('shadow-saas.import_heading')); ?></h3>
                <p style="font-size: 13px; color: #6b7280; margin: 0 0 15px 0;">
                    <?php echo t('shadow-saas.import_help'); ?>
                </p>
                <form method="POST" enctype="multipart/form-data" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="import_csv">
                    <input type="file" name="csv_file" accept=".csv" required style="font-size: 13px;">
                    <button type="submit" class="btn-sm btn-success" style="padding: 8px 16px;"><?php echo e(t('shadow-saas.upload_import')); ?></button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!$isAuditor): ?>
        <!-- Zscaler one-off URL Category Management (hidden by default) -->
        <div id="zscalerSection" style="display: none;">
            <div class="import-card">
                <h3><?php echo e(t('shadow-saas.zscaler_oneoff_heading')); ?></h3>
                <p style="font-size: 13px; color: #6b7280; margin: 0 0 15px 0;">
                    <?php echo t('shadow-saas.zscaler_oneoff_help'); ?>
                </p>
                <form method="POST" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" id="zscalerOneoffAction" value="">
                    <input type="text" name="oneoff_domain" id="zscalerOneoffDomain" placeholder="example.com" required style="font-size: 13px; padding: 6px 10px; min-width: 280px; border: 1px solid #d1d5db; border-radius: 4px;">
                    <button type="submit" class="btn-sm" style="padding: 8px 16px; background: #b91c1c; color: white;" data-action="deny_zscaler_oneoff"><?php echo e(t('shadow-saas.deny')); ?></button>
                    <button type="submit" class="btn-sm" style="padding: 8px 16px; background: #15803d; color: white;" data-action="allow_zscaler_oneoff"><?php echo e(t('shadow-saas.allow')); ?></button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Stats Tiles -->
        <div class="stats-grid">
            <a href="shadow-saas.php?status=all" class="stat-card<?php echo empty($statusFilter) ? ' stat-active' : ''; ?>">
                <div class="value"><?php echo $stats['total']; ?></div>
                <div class="label"><?php echo e(t('shadow-saas.stat_total')); ?></div>
            </a>
            <a href="shadow-saas.php?status=pending" class="stat-card warning<?php echo $statusFilter === 'pending' ? ' stat-active' : ''; ?>">
                <div class="value"><?php echo $stats['pending']; ?></div>
                <div class="label"><?php echo e(t('shadow-saas.stat_pending')); ?></div>
            </a>
            <a href="shadow-saas.php?status=unsanctioned" class="stat-card<?php echo $statusFilter === 'unsanctioned' ? ' stat-active' : ''; ?>">
                <div class="value"><?php echo $stats['unsanctioned']; ?></div>
                <div class="label"><?php echo e(t('shadow-saas.stat_unsanctioned')); ?></div>
            </a>
            <a href="shadow-saas.php?status=dismissed" class="stat-card<?php echo $statusFilter === 'dismissed' ? ' stat-active' : ''; ?>">
                <div class="value"><?php echo $stats['dismissed']; ?></div>
                <div class="label"><?php echo e(t('shadow-saas.stat_' . $dkd)); ?></div>
            </a>
            <?php if ($gripEnabled): ?>
            <a href="shadow-saas.php?status=all&amp;grip_sanction=sanctioned" class="stat-card<?php echo $stats['grip_sanctioned'] > 0 ? ' warning' : ''; ?><?php echo $gripSanctionFilter === 'sanctioned' ? ' stat-active' : ''; ?>" title="<?php echo e(t('shadow-saas.stat_grip_sanctioned_title')); ?>">
                <div class="value"><?php echo $stats['grip_sanctioned']; ?></div>
                <div class="label"><?php echo e(t('shadow-saas.stat_grip_sanctioned')); ?></div>
            </a>
            <?php endif; ?>
        </div>

        <!-- Filters -->
        <form method="GET" class="filters-bar">
            <div class="filter-group">
                <label><?php echo e(t('shadow-saas.search_label')); ?></label>
                <input type="text" name="search" value="<?php echo e($searchQuery); ?>" placeholder="<?php echo e(t('shadow-saas.search_placeholder')); ?>">
            </div>
            <div class="filter-group">
                <label><?php echo e(t('shadow-saas.status_label')); ?></label>
                <select name="status">
                    <option value="all" <?php echo empty($statusFilter) ? 'selected' : ''; ?>><?php echo e(t('shadow-saas.opt_all')); ?></option>
                    <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>><?php echo e(t('shadow-saas.opt_pending')); ?></option>
                    <option value="unsanctioned" <?php echo $statusFilter === 'unsanctioned' ? 'selected' : ''; ?>><?php echo e(t('shadow-saas.opt_unsanctioned')); ?></option>
                    <option value="dismissed" <?php echo $statusFilter === 'dismissed' ? 'selected' : ''; ?>><?php echo e(t('shadow-saas.opt_' . $dkd)); ?></option>
                </select>
            </div>
            <div class="filter-group">
                <label><?php echo e(t('shadow-saas.risk_label')); ?></label>
                <select name="risk">
                    <option value="" <?php echo $riskFilter === '' ? 'selected' : ''; ?>><?php echo e(t('shadow-saas.opt_all')); ?></option>
                    <option value="1" <?php echo $riskFilter === '1' ? 'selected' : ''; ?>><?php echo e(t('shadow-saas.risk_1')); ?></option>
                    <option value="2" <?php echo $riskFilter === '2' ? 'selected' : ''; ?>><?php echo e(t('shadow-saas.risk_2')); ?></option>
                    <option value="3" <?php echo $riskFilter === '3' ? 'selected' : ''; ?>><?php echo e(t('shadow-saas.risk_3')); ?></option>
                    <option value="4" <?php echo $riskFilter === '4' ? 'selected' : ''; ?>><?php echo e(t('shadow-saas.risk_4')); ?></option>
                    <option value="5" <?php echo $riskFilter === '5' ? 'selected' : ''; ?>><?php echo e(t('shadow-saas.risk_5')); ?></option>
                    <option value="unscored" <?php echo $riskFilter === 'unscored' ? 'selected' : ''; ?>><?php echo e(t('shadow-saas.risk_unscored')); ?></option>
                </select>
            </div>
            <?php if (!empty($allRiskTypes) || $privacyRiskTypes): ?>
            <div class="filter-group">
                <label><?php echo e(t('shadow-saas.risk_type_label')); ?></label>
                <select name="risk_type">
                    <option value=""><?php echo e(t('shadow-saas.opt_all')); ?></option>
                    <?php if ($privacyRiskTypes): ?>
                    <optgroup label="<?php echo e(t('vendor-privacy.heading')); ?>">
                    <?php foreach ($privacyRiskTypes as $tok => $lab): ?>
                    <option value="<?php echo e($tok); ?>" <?php echo $riskTypeFilter === $tok ? 'selected' : ''; ?>><?php echo e($lab); ?></option>
                    <?php endforeach; ?>
                    </optgroup>
                    <?php endif; ?>
                    <?php foreach ($allRiskTypes as $rt): ?>
                    <option value="<?php echo e($rt); ?>" <?php echo $riskTypeFilter === $rt ? 'selected' : ''; ?>><?php echo e($rt); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <?php if (!empty($allMfaValues)): ?>
            <div class="filter-group">
                <label><?php echo e(t('shadow-saas.mfa_label')); ?></label>
                <select name="mfa">
                    <option value=""><?php echo e(t('shadow-saas.opt_all')); ?></option>
                    <?php foreach ($allMfaValues as $mv): ?>
                    <option value="<?php echo e($mv); ?>" <?php echo $mfaFilter === $mv ? 'selected' : ''; ?>><?php echo e($mv); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="filter-group">
                <label for="ai_filter"><?php echo e(t('shadow-saas.filter_ai')); ?></label>
                <select name="ai" id="ai_filter">
                    <option value=""><?php echo e(t('shadow-saas.opt_all')); ?></option>
                    <option value="yes" <?php echo $aiFilter === 'yes' ? 'selected' : ''; ?>><?php echo e(t('shadow-saas.ai_filter_yes')); ?></option>
                    <option value="no" <?php echo $aiFilter === 'no' ? 'selected' : ''; ?>><?php echo e(t('shadow-saas.ai_filter_no')); ?></option>
                </select>
            </div>
            <?php if ($gripEnabled): ?>
            <div class="filter-group">
                <label for="grip_sanction"><?php echo e(t('shadow-saas.filter_grip_sanction')); ?></label>
                <select name="grip_sanction" id="grip_sanction">
                    <option value=""><?php echo e(t('shadow-saas.opt_all')); ?></option>
                    <?php foreach ($gripSanctionOptions as $gso): ?>
                    <option value="<?php echo e($gso); ?>" <?php echo $gripSanctionFilter === $gso ? 'selected' : ''; ?>><?php echo e(ucwords($gso)); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label for="grip_mfa"><?php echo e(t('shadow-saas.filter_grip_mfa')); ?></label>
                <select name="grip_mfa" id="grip_mfa">
                    <option value=""><?php echo e(t('shadow-saas.opt_all')); ?></option>
                    <?php foreach (GripService::MFA_STATUSES as $gm): ?>
                    <option value="<?php echo e($gm); ?>" <?php echo $gripMfaFilter === $gm ? 'selected' : ''; ?>><?php echo e(t('shadow-saas.grip_mfa_' . strtolower(str_replace(' ', '_', $gm)))); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label for="grip_usage"><?php echo e(t('shadow-saas.filter_grip_usage')); ?></label>
                <select name="grip_usage" id="grip_usage">
                    <option value=""><?php echo e(t('shadow-saas.opt_all')); ?></option>
                    <?php foreach (GripService::APP_CLASSIFICATIONS as $gu): ?>
                    <option value="<?php echo e($gu); ?>" <?php echo $gripUsageFilter === $gu ? 'selected' : ''; ?>><?php echo e(t('shadow-saas.grip_usage_' . $gu)); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary"><?php echo e(t('shadow-saas.filter')); ?></button>
            <a href="shadow-saas.php" class="btn btn-secondary"><?php echo e(t('shadow-saas.reset')); ?></a>
        </form>

