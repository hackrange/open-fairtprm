<?php /*
   profile.php: Right column: two-factor authentication and dashboard modules. Included in place; runs in the page's
   scope.
*/ ?>
                        <div class="card">
                            <h3><?php echo e(t('profile.totp_title')); ?></h3>

                            <?php if ($userDetails['totp_enabled']): ?>
                                <p style="color: #155724; margin-bottom: 20px;">
                                    <strong><?php echo e(t('profile.status')); ?></strong> <span class="badge badge-success"><?php echo e(t('profile.enabled')); ?></span>
                                </p>
                                <p style="color: #666; margin-bottom: 20px;">
                                    <?php echo e(t('profile.totp_enabled_desc')); ?>
                                </p>
                                <form method="POST" action="profile.php" data-confirm="Are you sure you want to disable TOTP?">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <p style="color: #666; margin-bottom: 12px;"><?php echo e(t('profile.totp_disable_reauth')); ?></p>
                                    <div class="form-group" style="max-width: 360px;">
                                        <label for="reauth_password"><?php echo e(t('profile.current_password')); ?></label>
                                        <input type="password" id="reauth_password" name="reauth_password" class="form-control" autocomplete="current-password">
                                    </div>
                                    <div class="form-group" style="max-width: 360px;">
                                        <label for="reauth_code"><?php echo e(t('profile.totp_disable_code')); ?></label>
                                        <input type="text" id="reauth_code" name="reauth_code" class="form-control" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code">
                                    </div>
                                    <button type="submit" name="disable_totp" class="btn btn-danger"><?php echo e(t('profile.disable_totp')); ?></button>
                                </form>
                            <?php elseif ($totpSetup): ?>
                                <p style="color: #856404; margin-bottom: 20px;">
                                    <strong><?php echo e(t('profile.status')); ?></strong> <span class="badge" style="background: #fff3cd; color: #856404;"><?php echo e(t('profile.setup_required')); ?></span>
                                </p>
                                <p style="color: #666; margin-bottom: 20px;">
                                    <?php echo e(t('profile.totp_scan_desc')); ?>
                                </p>

                                <div class="qr-code">
                                    <div id="totp-qr-code" style="max-width: 200px;"></div>
                                    <noscript>
                                        <p style="margin-top: 10px; font-size: 13px; color: #856404;">
                                            <?php echo e(t('profile.qr_noscript')); ?>
                                        </p>
                                    </noscript>
                                    <p style="margin-top: 15px; font-size: 12px; color: #666;">
                                        <?php echo e(t('profile.totp_manual_key')); ?> <code><?php echo e($totpSetup['secret']); ?></code>
                                    </p>
                                </div>

                                <form method="POST" action="profile.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                                    <div class="form-group">
                                        <label for="totp_code"><?php echo e(t('profile.enter_6_digit')); ?></label>
                                        <input type="text" id="totp_code" name="totp_code" class="form-control"
                                               pattern="[0-9]{6}" maxlength="6" required autofocus>
                                    </div>

                                    <button type="submit" name="confirm_totp" class="btn btn-primary"><?php echo e(t('profile.verify_enable')); ?></button>
                                </form>
                            <?php else: ?>
                                <p style="color: #666; margin-bottom: 20px;">
                                    <strong><?php echo e(t('profile.status')); ?></strong> <span class="badge badge-secondary"><?php echo e(t('profile.disabled')); ?></span>
                                </p>
                                <p style="color: #666; margin-bottom: 20px;">
                                    <?php echo e(t('profile.totp_disabled_desc')); ?>
                                </p>
                                <form method="POST" action="profile.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <button type="submit" name="enable_totp" class="btn btn-primary"><?php echo e(t('profile.enable_totp')); ?></button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <?php
                        // --- Dashboard Module Selection ---
                        $session = Session::getInstance();
                        $acl = ACL::getInstance();
                        $_isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
                        $_isCyberTPRM = hasGroup('cyber_tprm');
                        $_isProcurement = hasGroup(['procurement', 'legal']);
                        $_isAuditor = hasGroup('auditor');
                        $_isCyberGRC = hasGroup('cyber_grc');
                        $_isStakeholderOnly = hasGroup('stakeholder') && !$_isAdmin && !$_isProcurement && !$_isCyberTPRM && !$_isAuditor && !$_isCyberGRC;
                        $_isProcurementOnly = $_isProcurement && !$_isAdmin && !$_isCyberTPRM;

                        // Master list of all dashboard modules
                        $allModules = [
                            'fair_analysis' => [
                                'name' => 'FAIR Risk Analysis',
                                'desc' => 'Quantify and analyze vendor risks using FAIR methodology.',
                                'icon' => 'app/icons/file-07.svg',
                                'tag' => 'Risk Assessment',
                            ],
                            'vendor_onboarding' => [
                                'name' => 'Vendor Onboarding',
                                'desc' => 'Submit and manage vendor intake requests.',
                                'icon' => 'app/icons/book-open-01.svg',
                                'tag' => 'Stakeholder Portal',
                            ],
                            'contracts' => [
                                'name' => 'Contracts',
                                'desc' => 'View and manage vendor contracts and procurement status.',
                                'icon' => 'app/icons/file-06.svg',
                                'tag' => 'Procurement',
                            ],
                            'srs_scoring' => [
                                'name' => 'SRS Scoring',
                                'desc' => 'Monitor vendor security ratings and scores.',
                                'icon' => 'app/icons/file-shield-02.svg',
                                'tag' => 'Security Ratings',
                            ],
                            'vendor_assessments' => [
                                'name' => 'Vendor Assessments',
                                'desc' => 'Send and manage security assessment questionnaires.',
                                'icon' => 'app/icons/file-shield-02.svg',
                                'tag' => 'Questionnaires',
                            ],
                            'annual_reviews' => [
                                'name' => 'Annual Reviews',
                                'desc' => 'Track vendor annual review schedules and completion.',
                                'icon' => 'app/icons/calendar-check-01.svg',
                                'tag' => 'Compliance',
                            ],
                            'cyber_todo' => [
                                'name' => 'Cyber To-Do',
                                'desc' => 'Action items requiring attention from the Cyber TPRM team.',
                                'icon' => 'app/icons/check-square-broken.svg',
                                'tag' => 'Task Management',
                            ],
                            'grc_compliance' => [
                                'name' => 'GRC Compliance',
                                'desc' => 'Governance, Risk, and Compliance framework management.',
                                'icon' => 'app/icons/file-shield-02.svg',
                                'tag' => 'GRC Module',
                            ],
                            'posture_management' => [
                                'name' => 'Posture Management',
                                'desc' => 'Grip SSPM posture score, failing checks and waiver requests for your connected SaaS tenants.',
                                'icon' => 'app/icons/alert-square.svg',
                                'tag' => 'Shadow SaaS',
                            ],
                            'system_admin' => [
                                'name' => 'System Administration',
                                'desc' => 'Manage users, settings, and system configuration.',
                                'icon' => 'app/icons/key-01.svg',
                                'tag' => 'Admin Only',
                            ],
                        ];

                        // Which modules this user may show: one shared definition with the
                        // dashboard (includes/init.php), so the picker matches the cards.
                        $accessibleModules = dashboardAccessibleModules();

                        // Load user's current module selection
                        $savedModules = [];
                        try {
                            $rawModules = $userDetails['dashboard_modules'] ?? null;
                            if ($rawModules) {
                                $decoded = json_decode($rawModules, true);
                                if (is_array($decoded)) $savedModules = $decoded;
                            }
                        } catch (Exception $e) {}
                        // If no saved preference, default to all accessible
                        if (empty($savedModules)) $savedModules = $accessibleModules;
                        ?>
                        <?php if (count($accessibleModules) > 0): ?>
                        <div class="card">
                            <h3><?php echo e(t('profile.dashboard_modules')); ?></h3>
                            <p style="color: #666; margin-bottom: 16px;"><?php echo e(t('profile.dashboard_modules_intro')); ?></p>
                            <form method="POST" action="profile.php">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <div id="module-selector" style="display: grid; grid-template-columns: 1fr; gap: 10px;">
                                    <?php foreach ($accessibleModules as $key):
                                        $mod = $allModules[$key];
                                        $isSelected = in_array($key, $savedModules);
                                    ?>
                                    <label class="mod-pick <?php echo $isSelected ? 'mod-pick-on' : ''; ?>" style="display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 2px solid <?php echo $isSelected ? 'var(--theme-button-color, #35a0a3)' : '#e5e7eb'; ?>; border-radius: 8px; cursor: pointer; transition: border-color 0.15s, background 0.15s; background: <?php echo $isSelected ? 'rgba(53,160,163,0.05)' : '#fff'; ?>;">
                                        <input type="checkbox" name="dashboard_modules[]" value="<?php echo e($key); ?>" <?php echo $isSelected ? 'checked' : ''; ?> style="display:none;">
                                        <div style="width: 32px; height: 32px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: #f3f4f6; border-radius: 6px;">
                                            <img src="<?php echo e($mod['icon']); ?>" alt="" width="20" height="20">
                                        </div>
                                        <div style="flex: 1; min-width: 0;">
                                            <div style="font-weight: 600; font-size: 13px; color: #333;"><?php echo e($mod['name']); ?></div>
                                            <div style="font-size: 11px; color: #6b7280; margin-top: 1px;"><?php echo e($mod['desc']); ?></div>
                                        </div>
                                        <span class="mod-check" style="width: 22px; height: 22px; border-radius: 4px; border: 2px solid <?php echo $isSelected ? 'var(--theme-button-color, #35a0a3)' : '#d1d5db'; ?>; display: flex; align-items: center; justify-content: center; flex-shrink: 0; background: <?php echo $isSelected ? 'var(--theme-button-color, #35a0a3)' : '#fff'; ?>; transition: all 0.15s;">
                                            <?php if ($isSelected): ?>
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                            <?php endif; ?>
                                        </span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 16px;">
                                    <span id="mod-count" style="font-size: 12px; color: #6b7280;"><span id="mod-selected"><?php echo count(array_intersect($savedModules, $accessibleModules)); ?></span> <?php echo e(t('profile.slash_9_selected')); ?></span>
                                    <button type="submit" name="update_dashboard_modules" class="btn btn-primary"><?php echo e(t('profile.save_modules')); ?></button>
                                </div>
                            </form>
                        </div>
                        <?php endif; ?>
