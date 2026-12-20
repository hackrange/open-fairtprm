<?php /*
   vendor-srs-list.php: Top bar, header, stat tiles, filters, grade distribution, bulk forms, report and re-tier
   modals. Included in place; runs in the page's scope.
*/ ?>
        <?php renderImpersonationBanner(); ?>

        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?>
                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                    <a href="admin.php?section=srs" class="btn-configure"><?php echo e(t('vendor-srs-list.configure_srs')); ?></a>
                <?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <?php $_savedPageNum = $currentPage; $currentPage = 'srs'; include __DIR__ . '/../../../sidebar_nav.php'; $currentPage = $_savedPageNum; ?>

            <main class="main-content">
        <?php if (!$srsAvailable && !$shodanAvailable): ?>
        <div class="alert alert-warning">
            <strong><?php echo e(t('vendor-srs-list.no_providers_title')); ?></strong> <?php echo e(t('vendor-srs-list.no_providers_desc')); ?>
            <?php if ($isAdmin): ?>
            <a href="admin.php?section=srs"><?php echo e(t('vendor-srs-list.configure_srs_settings')); ?></a> <?php echo e(t('vendor-srs-list.to_enable_scoring')); ?>
            <?php else: ?>
            <?php echo e(t('vendor-srs-list.contact_admin')); ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo e($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert alert-success"><?php echo e($success); ?></div>
        <?php endif; ?>

        <!-- Page Header Row -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 25px; flex-wrap: wrap; gap: 15px;">
            <div>
                <h1 class="page-title" style="margin: 0 0 10px 0;"><?php echo e(t('vendor-srs-list.heading')); ?></h1>
                <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                    <a href="vendor-srs-export.php<?php echo (!empty($tierFilter) || !empty($gradeFilter) || !empty($searchQuery)) ? '?' . http_build_query(array_filter(['tier' => $tierFilter, 'grade' => $gradeFilter, 'search' => $searchQuery])) : ''; ?>" class="btn" style="background: #6b7280; color: white; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 13px;"><?php echo e(t('vendor-srs-list.export_csv')); ?></a>
                    <a href="vendor-srs-import.php" class="btn" style="background: #059669; color: white; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 13px;"><?php echo e(t('vendor-srs-list.import_csv')); ?></a>
                    <button type="button" data-action="openComplianceReportModal" class="btn" style="background: var(--theme-button-color); color: white; padding: 8px 16px; border: none; border-radius: 6px; font-size: 13px; cursor: pointer;"><?php echo e(t('vendor-srs-list.compliance_report')); ?></button>
                </div>
            </div>
            <div class="vendor-search-container" style="position: relative; min-width: 375px;">
                <input
                    type="text"
                    id="vendorSearchInput"
                    placeholder="<?php echo e(t('vendor-srs-list.search_placeholder')); ?>"
                    class="focus-ring"
                    style="width: 100%; padding: 10px 40px 10px 15px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px; transition: all 0.2s;"
                >
                <span style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: #000; font-size: 18px; opacity: 0.1; pointer-events: none; filter: grayscale(100%);">&#128269;</span>
                <div id="vendorSearchResults" style="display: none; position: absolute; top: 100%; left: 0; right: 0; margin-top: 5px; background: white; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); max-height: 400px; overflow-y: auto; z-index: 1000;"></div>
            </div>
        </div>

        <!-- Stats (clickable tiles filter the table) -->
        <div class="stats-grid">
            <a href="vendor-srs-list.php" class="stat-card<?php echo empty($statFilter) && !$showNeedsRescore && empty($gradeFilter) ? ' stat-active' : ''; ?>" style="text-decoration: none; cursor: pointer;">
                <div class="value"><?php echo $stats['total']; ?></div>
                <div class="label"><?php echo e(t('vendor-srs-list.stat_total')); ?></div>
            </a>
            <a href="vendor-srs-list.php?filter=scored" class="stat-card success<?php echo $statFilter === 'scored' ? ' stat-active' : ''; ?>" style="text-decoration: none; cursor: pointer;">
                <div class="value"><?php echo $stats['scored']; ?></div>
                <div class="label"><?php echo e(t('vendor-srs-list.stat_scored')); ?></div>
            </a>
            <a href="vendor-srs-list.php?filter=not_scored" class="stat-card<?php echo $statFilter === 'not_scored' ? ' stat-active' : ''; ?>" style="text-decoration: none; cursor: pointer;">
                <div class="value"><?php echo $stats['unscored']; ?></div>
                <div class="label"><?php echo e(t('vendor-srs-list.stat_not_scored')); ?></div>
            </a>
            <a href="vendor-srs-list.php?filter=needs_rescore" class="stat-card warning<?php echo $statFilter === 'needs_rescore' || ($showNeedsRescore && empty($statFilter)) ? ' stat-active' : ''; ?>" style="text-decoration: none; cursor: pointer;">
                <div class="value"><?php echo $stats['needs_rescore']; ?></div>
                <div class="label"><?php echo e(t('vendor-srs-list.stat_needs_rescore')); ?></div>
            </a>
            <a href="vendor-srs-list.php?filter=evaluation" class="stat-card info<?php echo $statFilter === 'evaluation' ? ' stat-active' : ''; ?>" style="text-decoration: none; cursor: pointer;">
                <div class="value"><?php echo $stats['eval']; ?></div>
                <div class="label"><?php echo e(t('vendor-srs-list.stat_eval')); ?></div>
            </a>
            <a href="vendor-srs-list.php?filter=in_review" class="stat-card<?php echo $statFilter === 'in_review' ? ' stat-active' : ''; ?>" style="text-decoration: none; cursor: pointer;">
                <div class="value" style="color: #8b5cf6;"><?php echo $stats['in_review']; ?></div>
                <div class="label"><?php echo e(t('vendor-srs-list.stat_in_review')); ?></div>
            </a>
            <div class="stat-card">
                <div class="value"><?php echo $filteredAvgScore; ?>%</div>
                <div class="label"><?php echo e($avgScoreLabel); ?></div>
            </div>
            <?php if ($shadowSaasTotal > 0): ?>
            <a href="shadow-saas.php" class="stat-card warning" style="text-decoration: none; cursor: pointer;">
                <div class="value"><?php echo $shadowSaasTotal; ?></div>
                <div class="label"><?php echo e(t('vendor-srs-list.stat_shadow_saas')); ?></div>
            </a>
            <?php endif; ?>
        </div>

        <!-- Filters -->
        <form method="GET" class="filters-bar">
            <div class="filter-group">
                <label><?php echo e(t('vendor-srs-list.filter_search')); ?></label>
                <input type="text" name="search" value="<?php echo e($searchQuery); ?>" placeholder="<?php echo e(t('vendor-srs-list.filter_search_placeholder')); ?>">
            </div>
            <div class="filter-group">
                <label><?php echo e(t('vendor-srs-list.filter_tier')); ?></label>
                <select name="tier">
                    <option value=""><?php echo e(t('vendor-srs-list.all_tiers')); ?></option>
                    <option value="1" <?php echo $tierFilter === '1' ? 'selected' : ''; ?>>Tier 1 (<?php echo $scoringConfig['tier1_days']; ?> days)</option>
                    <option value="2" <?php echo $tierFilter === '2' ? 'selected' : ''; ?>>Tier 2 (<?php echo $scoringConfig['tier2_days']; ?> days)</option>
                    <option value="3" <?php echo $tierFilter === '3' ? 'selected' : ''; ?>>Tier 3 (<?php echo $scoringConfig['tier3_days']; ?> days)</option>
                    <option value="none" <?php echo $tierFilter === 'none' ? 'selected' : ''; ?>><?php echo e(t('vendor-srs-list.no_tier')); ?></option>
                </select>
            </div>
            <div class="filter-group">
                <label><?php echo e(t('vendor-srs-list.filter_grade')); ?></label>
                <select name="grade">
                    <option value=""><?php echo e(t('vendor-srs-list.all_grades')); ?></option>
                    <option value="A" <?php echo $gradeFilter === 'A' ? 'selected' : ''; ?>>A (<?php echo $scoringConfig['grade_a_min']; ?>+)</option>
                    <option value="B" <?php echo $gradeFilter === 'B' ? 'selected' : ''; ?>>B (<?php echo $scoringConfig['grade_b_min']; ?>+)</option>
                    <option value="C" <?php echo $gradeFilter === 'C' ? 'selected' : ''; ?>>C (<?php echo $scoringConfig['grade_c_min']; ?>+)</option>
                    <option value="D" <?php echo $gradeFilter === 'D' ? 'selected' : ''; ?>>D (<?php echo $scoringConfig['grade_d_min']; ?>+)</option>
                    <option value="F" <?php echo $gradeFilter === 'F' ? 'selected' : ''; ?>>F (Below <?php echo $scoringConfig['grade_d_min']; ?>)</option>
                </select>
            </div>
            <div class="filter-group">
                <label>
                    <input type="checkbox" name="needs_rescore" value="1" <?php echo $showNeedsRescore ? 'checked' : ''; ?>>
                    <?php echo e(t('vendor-srs-list.needs_rescore_only')); ?>
                </label>
            </div>
            <div class="filter-group">
                <label>
                    <input type="checkbox" name="uses_ai" value="1" <?php echo $showUsesAi ? 'checked' : ''; ?>>
                    <?php echo e(t('vendor-srs-list.uses_ai')); ?>
                </label>
            </div>
            <div class="filter-group">
                <label>
                    <input type="checkbox" name="show_inactive" value="1" <?php echo $showInactive ? 'checked' : ''; ?>>
                    <?php echo e(t('vendor-srs-list.show_inactive')); ?>
                </label>
            </div>
            <?php if ($shadowSaasTableExists): ?>
            <div class="filter-group">
                <label>
                    <input type="checkbox" name="show_shadow_saas" value="1" <?php echo $showShadowSaas ? 'checked' : ''; ?>>
                    <?php echo e(t('vendor-srs-list.include_shadow_saas')); ?>
                </label>
            </div>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary"><?php echo e(t('vendor-srs-list.filter_button')); ?></button>
            <a href="vendor-srs-list.php" class="btn btn-secondary"><?php echo e(t('vendor-srs-list.reset')); ?></a>

            <div class="per-page-group">
                <label><?php echo e(t('vendor-srs-list.show')); ?></label>
                <select data-action="changePerPage">
                    <option value="25" <?php echo $perPage == 25 ? 'selected' : ''; ?>>25</option>
                    <option value="50" <?php echo $perPage == 50 ? 'selected' : ''; ?>>50</option>
                    <option value="100" <?php echo $perPage == 100 ? 'selected' : ''; ?>>100</option>
                    <option value="500" <?php echo $perPage == 500 ? 'selected' : ''; ?>>500</option>
                </select>
                <label><?php echo e(t('vendor-srs-list.per_page')); ?></label>
            </div>
        </form>

        <!-- Grade Distribution -->
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-header">
                <h2><?php echo e(t('vendor-srs-list.grade_distribution')); ?></h2>
                <?php if (!empty($gradeFilter)): ?>
                <a href="vendor-srs-list.php<?php echo !empty($tierFilter) || !empty($searchQuery) ? '?' . http_build_query(array_filter(['tier' => $tierFilter, 'search' => $searchQuery])) : ''; ?>" style="font-size: 13px; color: #6b7280; text-decoration: none;"><?php echo e(t('vendor-srs-list.clear_grade_filter')); ?></a>
                <?php endif; ?>
            </div>
            <div style="padding: 20px; display: flex; gap: 15px; flex-wrap: wrap;">
                <?php foreach ($stats['grades'] as $grade => $count): ?>
                <a href="vendor-srs-list.php?grade=<?php echo $grade; ?><?php echo !empty($tierFilter) ? '&tier=' . urlencode($tierFilter) : ''; ?><?php echo !empty($searchQuery) ? '&search=' . urlencode($searchQuery) : ''; ?>"
                   style="text-align: center; min-width: 60px; text-decoration: none; padding: 10px; border-radius: 8px; transition: background 0.2s; <?php echo $gradeFilter === $grade ? 'background: #e5e7eb;' : ''; ?>"
                   class="grade-filter-item"
                   title="<?php echo e(t('vendor-srs-list.filter_by_grade', $grade)); ?>">
                    <div class="score-grade grade-<?php echo strtolower($grade); ?>" style="width: 40px; height: 40px; font-size: 18px; margin: 0 auto 5px;">
                        <?php echo $grade; ?>
                    </div>
                    <div style="font-size: 18px; font-weight: 600; color: #333;"><?php echo $count; ?></div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (!$isAuditor): ?>
        <!-- Hidden form for Score Selected -->
        <form id="scoreSelectedForm" method="POST" style="display: none;">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="score_selected" value="1">
            <input type="hidden" name="selected_vendor_ids" id="selectedVendorIds" value="">
        </form>

        <!-- Hidden form for Eval Selected -->
        <form id="evalSelectedForm" method="POST" style="display: none;">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="eval_selected" value="1">
            <input type="hidden" name="eval_vendor_ids" id="evalVendorIds" value="">
        </form>
        <?php endif; ?>

        <!-- 90-Day Compliance Report Modal -->
        <div id="complianceReportModal" data-modal-backdrop style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
            <div style="background: white; border-radius: 12px; padding: 0; width: 460px; max-width: 95vw; box-shadow: 0 20px 60px rgba(0,0,0,0.3);" data-stop-propagation>
                <div style="padding: 20px 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="margin: 0; font-size: 16px; font-weight: 600; color: #333;"><?php echo e(t('vendor-srs-list.compliance_modal_title')); ?></h3>
                    <button type="button" data-close="compliance" style="background: none; border: none; font-size: 20px; color: #9ca3af; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
                </div>
                <form id="complianceReportForm" method="GET" action="vendor-srs-compliance-report.php" target="_blank">
                    <div style="padding: 24px;">
                        <p style="margin: 0 0 18px; font-size: 13px; color: #666;">
                            <?php echo t('vendor-srs-list.compliance_modal_desc'); ?>
                        </p>
                        <div style="margin-bottom: 18px;">
                            <label style="display: block; font-size: 13px; font-weight: 500; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-srs-list.fiscal_quarter')); ?></label>
                            <select name="quarter" required style="width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px;">
                                <option value="Q1"><?php echo e(t('vendor-srs-list.quarter_q1')); ?></option>
                                <option value="Q2"><?php echo e(t('vendor-srs-list.quarter_q2')); ?></option>
                                <option value="Q3"><?php echo e(t('vendor-srs-list.quarter_q3')); ?></option>
                                <option value="Q4"><?php echo e(t('vendor-srs-list.quarter_q4')); ?></option>
                            </select>
                        </div>
                        <div style="margin-bottom: 0;">
                            <label style="display: block; font-size: 13px; font-weight: 500; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-srs-list.year')); ?></label>
                            <input type="number" name="year" required min="2020" max="2099" value="<?php echo (int)date('Y'); ?>" style="width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px;">
                        </div>
                    </div>
                    <div style="padding: 16px 24px; border-top: 1px solid #e5e7eb; display: flex; justify-content: flex-end; gap: 10px; background: #f9fafb; border-radius: 0 0 12px 12px;">
                        <button type="button" data-close="compliance" style="padding: 8px 18px; border: 1px solid #d1d5db; border-radius: 6px; background: white; font-size: 13px; cursor: pointer; color: #374151;"><?php echo e(t('vendor-srs-list.cancel')); ?></button>
                        <button type="submit" style="padding: 8px 18px; border: none; border-radius: 6px; background: var(--theme-button-color); color: white; font-size: 13px; font-weight: 500; cursor: pointer;"><?php echo e(t('vendor-srs-list.generate_report')); ?></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Re-Tier Modal -->
        <div id="retierModal" data-modal-backdrop style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
            <div style="background: white; border-radius: 12px; padding: 0; width: 460px; max-width: 95vw; box-shadow: 0 20px 60px rgba(0,0,0,0.3);" data-stop-propagation>
                <div style="padding: 20px 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="margin: 0; font-size: 16px; font-weight: 600; color: #333;"><?php echo e(t('vendor-srs-list.retier_modal_title')); ?></h3>
                    <button type="button" data-action="closeRetierModal" style="background: none; border: none; font-size: 20px; color: #9ca3af; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
                </div>
                <form id="retierForm" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="retier_selected" value="1">
                    <input type="hidden" name="retier_vendor_ids" id="retierVendorIds" value="">
                    <div style="padding: 24px;">
                        <p id="retierCountLabel" style="margin: 0 0 20px; font-size: 13px; color: #666;"><?php echo e(t('vendor-srs-list.retier_count_default')); ?></p>
                        <div style="margin-bottom: 18px;">
                            <label style="display: block; font-size: 13px; font-weight: 500; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-srs-list.new_tier')); ?></label>
                            <select name="new_tier" id="retierTierSelect" required style="width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px;">
                                <option value=""><?php echo e(t('vendor-srs-list.select_tier')); ?></option>
                                <option value="1">Tier 1 (<?php echo $scoringConfig['tier1_days']; ?>-day rescore)</option>
                                <option value="2">Tier 2 (<?php echo $scoringConfig['tier2_days']; ?>-day rescore)</option>
                                <option value="3">Tier 3 (<?php echo $scoringConfig['tier3_days']; ?>-day rescore)</option>
                            </select>
                        </div>
                        <div style="margin-bottom: 0;">
                            <label style="display: block; font-size: 13px; font-weight: 500; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-srs-list.justification')); ?></label>
                            <textarea name="tier_justification" id="retierJustification" required rows="3" placeholder="<?php echo e(t('vendor-srs-list.justification_placeholder')); ?>" style="width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; resize: vertical; font-family: inherit;"></textarea>
                        </div>
                    </div>
                    <div style="padding: 16px 24px; border-top: 1px solid #e5e7eb; display: flex; justify-content: flex-end; gap: 10px; background: #f9fafb; border-radius: 0 0 12px 12px;">
                        <button type="button" data-action="closeRetierModal" style="padding: 8px 18px; border: 1px solid #d1d5db; border-radius: 6px; background: white; font-size: 13px; cursor: pointer; color: #374151;"><?php echo e(t('vendor-srs-list.cancel')); ?></button>
                        <button type="submit" style="padding: 8px 18px; border: none; border-radius: 6px; background: #6366f1; color: white; font-size: 13px; font-weight: 500; cursor: pointer;"><?php echo e(t('vendor-srs-list.apply_tier_change')); ?></button>
                    </div>
                </form>
            </div>
        </div>

