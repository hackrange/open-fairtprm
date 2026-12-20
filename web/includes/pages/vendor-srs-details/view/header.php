<?php /*
   vendor-srs-details.php: Top bar, sidebar, page header, alerts and action buttons. Included in place; runs in the
   page's scope.
*/ ?>
        <?php renderImpersonationBanner(); ?>

        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($acl->hasGroup('administrator')): ?>
                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                    <a href="admin.php?section=srs" class="btn-configure"><?php echo e(t('vendor-srs-details.configure_srs')); ?></a>
                <?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <?php $currentPage = 'srs'; include __DIR__ . '/../../../sidebar_nav.php'; ?>

            <main class="main-content">
        <a href="<?php echo e($backUrl); ?>" class="back-link">&larr; <?php echo e(t('vendor-srs-details.back_to', $backTitle)); ?></a>

        <!-- Page Header Row -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 25px; flex-wrap: wrap; gap: 15px;">
            <div>
                <h1 class="page-title" style="margin: 0 0 10px 0;"><?php echo e(t('vendor-srs-details.heading')); ?></h1>
                <div class="subtitle">
                    <?php echo e($vendor['vendor_name'] ?? 'Unknown Vendor'); ?>
                    <?php if (!empty($vendor['vendor_domain'])): ?>
                        &middot; <?php echo e($vendor['vendor_domain']); ?>
                    <?php endif; ?>
                    <?php if (!empty($vendor['vendor_tier'])): ?>
                        &middot;
                        <span class="tier-badge tier-<?php echo e($vendor['vendor_tier']); ?>">
                            Tier <?php echo e($vendor['vendor_tier']); ?>
                        </span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($vendor['last_srs_score_at'])): ?>
                <div style="color: #666; font-size: 13px; margin-top: 4px;">
                    <?php echo e(t('vendor-srs-details.last_scored_prefix')); ?> <?php echo date('M j, Y g:i A', strtotime($vendor['last_srs_score_at'])); ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="vendor-search-container" style="position: relative; min-width: 300px;">
                <input
                    type="text"
                    id="vendorSearchInput"
                    placeholder="<?php echo e(t('vendor-srs-details.search_placeholder')); ?>"
                    style="width: 100%; padding: 10px 40px 10px 15px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px; transition: all 0.2s;"
                    class="focus-ring"
                >
                <span style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: #000; font-size: 18px; opacity: 0.1; pointer-events: none; filter: grayscale(100%);">&#128269;</span>
                <div id="vendorSearchResults" style="display: none; position: absolute; top: 100%; left: 0; right: 0; margin-top: 5px; background: white; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); max-height: 400px; overflow-y: auto; z-index: 1000;"></div>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo e($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo e($success); ?></div>
        <?php endif; ?>
        <?php
        $isRescoring = !empty($vendor['rescore_status']);
        // Safety: if rescore_started_at is older than 10 minutes, assume it failed/hung
        if ($isRescoring && !empty($vendor['rescore_started_at'])) {
            $startedAt = strtotime($vendor['rescore_started_at']);
            if ($startedAt && (time() - $startedAt) > 600) {
                $isRescoring = false;
                $db->query('UPDATE vendor_onboarding_requests SET rescore_status = NULL, rescore_started_at = NULL, rescore_result = ? WHERE id = ?',
                    ['Timed out after 10 minutes', $vendorId]);
            }
        }
        // Show result from last background rescore (one-time flash)
        $rescoreResult = $vendor['rescore_result'] ?? '';
        if (!empty($rescoreResult) && !$isRescoring && empty($success)) {
            $isError = stripos($rescoreResult, 'ERROR') !== false;
            echo '<div class="alert ' . ($isError ? 'alert-danger' : 'alert-success') . '">' . e($rescoreResult) . '</div>';
            $db->query('UPDATE vendor_onboarding_requests SET rescore_result = NULL WHERE id = ?', [$vendorId]);
        }
        ?>
        <?php if ($isRescoring): ?>
            <div class="alert" id="rescoreStatusBanner" style="background: #eff6ff; color: #1e40af; border: 1px solid #93c5fd; display: flex; align-items: center; gap: 10px;">
                <span class="rescore-spinner"></span>
                <span>Scoring queued<?php
                    $rs = $vendor['rescore_status'];
                    if ($rs === 'rescoring_shodan') echo ' (' . e($shodanName) . ')';
                    elseif ($rs === 'rescoring_upguard') echo ' (' . e($upguardName) . ')';
                    $isProcessing = (strpos($rs, 'processing') === 0);
                    if ($isProcessing) {
                        echo '... Scoring in progress';
                    } else {
                        echo '... Waiting for background processor';
                    }
                ?>. This page will refresh automatically when complete.</span>
                <?php if (!$isProcessing && !$isStakeholderView): ?>
                <form method="POST" style="margin-left: auto;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <button type="submit" name="cancel_rescore" id="cancelRescoreBtn" class="btn" style="padding: 4px 12px; font-size: 12px; background: #fff; color: #dc2626; border: 1px solid #fca5a5; border-radius: 4px; cursor: pointer;"><?php echo e(t('vendor-srs-details.cancel')); ?></button>
                </form>
                <?php endif; ?>
            </div>
            <style nonce="<?php echo cspNonce(); ?>">
                @keyframes rescore-spin { to { transform: rotate(360deg); } }
                .rescore-spinner {
                    display: inline-block; width: 16px; height: 16px;
                    border: 2px solid #93c5fd; border-top-color: #1e40af;
                    border-radius: 50%; animation: rescore-spin 0.8s linear infinite;
                }
            </style>
        <?php endif; ?>

        <?php if (!$srsService->isAvailable() && !$shodanAvailable): ?>
            <div class="alert alert-warning">
                No SRS integration is configured. Please configure <a href="admin.php?section=srs">UpGuard</a> or <a href="admin.php?section=shodan">Shodan</a> in Administration > Integrations.
            </div>
        <?php endif; ?>

        <div class="action-bar">
            <?php
            $hasDomain = !empty($vendor['vendor_domain']);
            $ugAvail = $srsService->isAvailable();
            $shAvail = $shodanAvailable;
            $bothAvail = $ugAvail && $shAvail;
            ?>
            <?php if (!$isStakeholderView && !$isAuditor): ?>
            <?php if ($bothAvail): ?>
            <div style="display: inline-block; position: relative;" id="scoreDropdown">
                <button type="button" class="btn btn-primary" data-toggle="scoreMenu" <?php echo (!$hasDomain || $isRescoring) ? 'disabled' : ''; ?>>
                    <?php echo $isRescoring ? '<img src="app/icons/hourglass-01.svg" alt="" width="16" height="16" style="vertical-align: middle;"> Scoring...' : '<img src="app/icons/graduation-hat-02.svg" alt="" width="16" height="16" style="vertical-align: middle;"> Score &#9662;'; ?>
                </button>
                <div id="scoreMenu" style="display: none; position: absolute; top: 100%; left: 0; margin-top: 4px; background: white; border: 1px solid #d1d5db; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 100; min-width: 180px; overflow: hidden;">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <button type="submit" name="rescore" style="display: block; width: 100%; padding: 8px 14px; border: none; background: none; text-align: left; cursor: pointer; font-size: 13px; color: #374151; border-bottom: 1px solid #f3f4f6;" class="hover-bg-gray">
                            <?php echo e(t('vendor-srs-details.score_all')); ?>
                        </button>
                        <button type="submit" name="rescore_upguard" style="display: block; width: 100%; padding: 8px 14px; border: none; background: none; text-align: left; cursor: pointer; font-size: 13px; color: #374151; border-bottom: 1px solid #f3f4f6;" class="hover-bg-gray">
                            <?php echo e($upguardName); ?>
                        </button>
                        <button type="submit" name="rescore_shodan" style="display: block; width: 100%; padding: 8px 14px; border: none; background: none; text-align: left; cursor: pointer; font-size: 13px; color: #374151;" class="hover-bg-gray">
                            <?php echo e($shodanName); ?>
                        </button>
                    </form>
                </div>
            </div>
            <?php else: ?>
            <form method="POST" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <button type="submit" name="rescore" class="btn btn-primary" <?php echo !$hasDomain || (!$ugAvail && !$shAvail) || $isRescoring ? 'disabled' : ''; ?>>
                    <?php echo $isRescoring ? '<img src="app/icons/hourglass-01.svg" alt="" width="16" height="16" style="vertical-align: middle;"> Scoring...' : '<img src="app/icons/graduation-hat-02.svg" alt="" width="16" height="16" style="vertical-align: middle;"> Score Now'; ?>
                </button>
            </form>
            <?php endif; ?>
            <?php if ($fairAnalysis): ?>
                <a href="download-pdf.php?id=<?php echo intval($fairAnalysis['id']); ?>" class="btn btn-secondary" target="_blank">
                    <img src="app/icons/bar-chart-square-02.svg" alt="" width="16" height="16" style="vertical-align: middle;"> <?php echo e(t('vendor-srs-details.review_fair')); ?>
                </a>
            <?php elseif (!$isAuditor): ?>
                <a href="fair-analysis.php?from_onboarding=<?php echo $vendorId; ?>" class="btn btn-secondary">
                    <img src="app/icons/plus-square.svg" alt="" width="16" height="16" style="vertical-align: middle;"> <?php echo e(t('vendor-srs-details.create_fair')); ?>
                </a>
            <?php endif; ?>
            <?php if ($aiEnabled && ($latestScore || $shodanLatestScore)): ?>
                <button type="button" class="btn btn-secondary" data-action="generateExecSummary" id="execSummaryBtn">
                    <img src="app/icons/file-check-02.svg" alt="" width="16" height="16" style="vertical-align: middle;"> <?php echo e(t('vendor-srs-details.executive_summary')); ?>
                </button>
            <?php endif; ?>
            <?php endif; ?>
            <?php if ($latestScore || $shodanLatestScore): ?>
                <a href="vendor-detailed-summary.php?id=<?php echo $vendorId; ?>" class="btn btn-secondary" target="_blank">
                    <img src="app/icons/file-06.svg" alt="" width="16" height="16" style="vertical-align: middle;"> <?php echo e(t('vendor-srs-details.detailed_summary')); ?>
                </a>
                <button type="button" data-action="exportRawData" class="btn btn-secondary" style="margin-left: 4px;">
                    <img src="app/icons/dataflow-02.svg" alt="" width="14" height="14" style="vertical-align: middle;"> <?php echo e(t('vendor-srs-details.export_raw_data')); ?>
                </button>
            <?php endif; ?>
            <?php if (!$isStakeholderView && !$isAuditor): ?>
                <a href="vendor-assessments.php?link_vendor=<?php echo (int)$vendorId; ?>" class="btn btn-secondary">
                    <img src="app/icons/mail-01.svg" alt="" width="16" height="16" style="vertical-align: middle;"> <?php echo e(t('vendor-srs-details.send_assessment')); ?>
                </a>
            <?php if ($canDelete && ($latestScore || $shodanLatestScore)): ?>
                <form id="clearScoreHistoryForm" method="POST" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="clear_score_history" value="1">
                    <button type="button" class="btn btn-secondary" data-action="clearScoreHistory" style="margin-left: 4px;">
                        <img src="app/icons/trash-01.svg" alt="" width="16" height="16" style="vertical-align: middle;"> <?php echo e(t('vendor-srs-details.clear_score_history')); ?>
                    </button>
                </form>
            <?php endif; ?>
            <?php if ($canDelete): ?>
                <form id="deleteVendorForm" method="POST" style="display: inline; margin-left: auto;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="delete_vendor" value="1">
                    <button type="button" class="btn btn-danger" data-action="deleteVendor">
                        <img src="app/icons/trash-01.svg" alt="" width="16" height="16" style="vertical-align: middle;"> <?php echo e(t('vendor-srs-details.delete_vendor')); ?>
                    </button>
                </form>
            <?php endif; ?>
            <?php endif; ?>
        </div>
