<?php // vendor-onboarding: top bar, sidebar and page messages. ?>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
        <!-- Top Bar with Search and User Menu -->
        <div class="top-bar">
            <span style="color: #666; margin-right: auto;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?>
                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                <?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <!-- Left Sidebar Navigation -->
            <?php $currentPage = $editMode ? 'vendor_onboarding' : 'new_request'; include APP_ROOT . '/includes/sidebar_nav.php'; ?>

            <!-- Main Content Area -->
            <main class="main-content">
                <div class="page-title-row">
                    <div>
                        <h1 class="page-title" style="margin: 0;"><?php echo $editMode ? t('vendor-onboarding.title_dashboard') : t('vendor-onboarding.title_new'); ?></h1>
                        <?php if ($editMode && $request): ?>
                            <p style="color: #666; margin: 5px 0 0 0; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                <?php if (!empty($request['vendor_name'])): ?>
                                    <?php echo e($request['vendor_name']); ?>
                                <?php endif; ?>
                                <?php if (!empty($request['vendor_tier'])): ?>
                                    &nbsp;&middot;&nbsp;
                                    <span style="font-size: 11px; padding: 2px 8px; border-radius: 10px; background: <?php echo $request['vendor_tier'] === '1' ? '#fef2f2' : ($request['vendor_tier'] === '3' ? '#f0fdf4' : '#fef3c7'); ?>; color: <?php echo $request['vendor_tier'] === '1' ? '#991b1b' : ($request['vendor_tier'] === '3' ? '#166534' : '#92400e'); ?>;">
                                        <?php echo e(t('vendor-onboarding.tier_label')); ?> <?php echo e($request['vendor_tier']); ?>
                                    </span>
                                <?php endif; ?>
                                <?php
                                    $hasUpguard = !empty($request['current_srs_score']);
                                    $hasShodan = !empty($request['current_shodan_score']);
                                    $hasCustom = !empty($request['custom_score']);
                                    if ($hasUpguard || $hasShodan || $hasCustom):
                                        $combined = $srsService->getCombinedScore($request);
                                        if ($combined['score'] !== null):
                                            $displayScore = $combined['score'] . '%';
                                            $displayGrade = $combined['grade'];
                                            $displayLabel = $combined['source_count'] >= 2 ? t('vendor-onboarding.label_combined_srs') : ($hasUpguard ? $upguardDisplayName : ($hasShodan ? $shodanDisplayName : t('vendor-onboarding.label_custom')));
                                            $gradeColor = $displayGrade === 'A' ? '#166534' : ($displayGrade === 'B' ? '#15803d' : ($displayGrade === 'C' ? '#ca8a04' : ($displayGrade === 'D' ? '#ea580c' : '#dc2626')));
                                            $gradeBg = $displayGrade === 'A' ? '#f0fdf4' : ($displayGrade === 'B' ? '#f0fdf4' : ($displayGrade === 'C' ? '#fefce8' : ($displayGrade === 'D' ? '#fff7ed' : '#fef2f2')));
                                ?>
                                    &nbsp;&middot;&nbsp;
                                    <span style="font-size: 11px; padding: 2px 8px; border-radius: 10px; background: <?php echo $gradeBg; ?>; color: <?php echo $gradeColor; ?>;">
                                        <?php echo e($displayLabel); ?>: <?php echo $displayScore; ?> (<?php echo $displayGrade; ?>)
                                    </span>
                                <?php endif; endif; ?>
                                &nbsp;&middot;&nbsp;
                                <span class="status-badge status-<?php echo e($request['status']); ?>">
                                    <?php echo e(ucfirst(str_replace('_', ' ', $request['status']))); ?>
                                </span>
                            </p>
                        <?php endif; ?>
                    </div>
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <?php if ($editMode && ($isAdmin || $isCyberTPRM || $isProcurement)): ?>
                            <div class="vendor-search-container" style="position: relative; min-width: 260px;">
                                <input
                                    type="text"
                                    id="vendorSearchInput"
                                    placeholder="<?php echo e(t('vendor-onboarding.search_vendors_placeholder')); ?>"
                                    class="focus-ring"
                                    style="width: 100%; padding: 8px 35px 8px 12px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 13px; transition: all 0.2s;"
                                    <?php if ($isProcurement && !$isAdmin && !$isCyberTPRM): ?>data-link-base="vendor-onboarding.php"<?php endif; ?>
                                >
                                <span style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #000; font-size: 16px; opacity: 0.1; pointer-events: none; filter: grayscale(100%);">&#128269;</span>
                                <div id="vendorSearchResults" style="display: none; position: absolute; top: 100%; left: 0; right: 0; margin-top: 5px; background: white; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); max-height: 400px; overflow-y: auto; z-index: 1000;"></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo e($success); ?></div>
                <?php endif; ?>

                <?php if (isset($_GET['success_note'])): ?>
                    <div class="alert alert-success"><?php echo e(t('vendor-onboarding.note_added')); ?></div>
                <?php endif; ?>
                <?php if (isset($_GET['success_action'])): ?>
                    <div class="alert alert-success"><?php
                        $saMsgs = ['1' => t('vendor-onboarding.sa_created'), '2' => t('vendor-onboarding.sa_cancelled'), '3' => t('vendor-onboarding.sa_deleted'), '4' => t('vendor-onboarding.sa_updated'), '5' => t('vendor-onboarding.sn_added'), '6' => t('vendor-onboarding.sn_updated'), '7' => t('vendor-onboarding.sn_deleted')];
                        echo $saMsgs[$_GET['success_action']] ?? t('vendor-onboarding.sa_saved');
                    ?></div>
                <?php endif; ?>

                <?php if ($editMode && $request && $request['status'] === 'inactive'): ?>
                    <div class="alert alert-warning"><?php echo e(t('vendor-onboarding.vendor_inactive_notice')); ?></div>
                <?php endif; ?>

