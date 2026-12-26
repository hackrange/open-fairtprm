<?php /*
   profile.php: Left column: user information, language, password, appearance and theme customization. Included in
   place; runs in the page's scope.
*/ ?>
                        <div class="card">
                            <h3><?php echo e(t('profile.user_information')); ?></h3>
                            <form method="POST" action="profile.php">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                                <div class="form-group">
                                    <label for="username_display"><?php echo e(t('profile.username')); ?></label>
                                    <input type="text" id="username_display" class="form-control" value="<?php echo e($userDetails['username']); ?>" disabled>
                                    <small style="color: #666;"><?php echo e(t('profile.username_cannot_change')); ?></small>
                                </div>

                                <div class="form-group">
                                    <label for="full_name"><?php echo e(t('profile.full_name')); ?></label>
                                    <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo e($userDetails['full_name']); ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="email"><?php echo e(t('profile.email_address')); ?></label>
                                    <input type="email" id="email" class="form-control" value="<?php echo e($userDetails['email']); ?>" readonly disabled aria-describedby="emailHelp">
                                    <small id="emailHelp" class="form-text text-muted"><?php echo e(t('profile.email_admin_only')); ?></small>
                                </div>

                                <div class="form-group">
                                    <label><?php echo e(t('profile.role')); ?></label>
                                    <div style="margin-top: 8px;">
                                        <?php echo $userDetails['is_admin'] ? '<span class="badge badge-success">' . e(t('profile.administrator')) . '</span>' : '<span class="badge badge-secondary">' . e(t('profile.user')) . '</span>'; ?>
                                    </div>
                                    <small style="color: #666;"><?php echo e(t('profile.role_admin_only')); ?></small>
                                </div>

                                <div class="info-row" style="margin-top: 15px;">
                                    <div class="info-label"><?php echo e(t('profile.last_login')); ?></div>
                                    <div class="info-value"><?php echo $userDetails['last_login'] ? date('M d, Y H:i', strtotime($userDetails['last_login'])) : e(t('profile.never')); ?></div>
                                </div>

                                <button type="submit" name="update_profile" class="btn btn-primary" style="margin-top: 15px;"><?php echo e(t('profile.update_profile')); ?></button>
                            </form>
                        </div>

                        <div class="card" id="pictureCard">
                            <h3><?php echo e(t('profile.picture_title')); ?></h3>
                            <p style="color: #666; margin-bottom: 15px;"><?php echo e(t('profile.picture_intro')); ?></p>
                            <?php $myPicture = (new UserPicture($db))->circle((int)$user['id'], 96); ?>
                            <form method="POST" action="profile.php" enctype="multipart/form-data">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <?php if ($myPicture): ?><div style="margin-bottom: 15px;"><?php echo $myPicture; ?></div><?php endif; ?>
                                <div class="form-group">
                                    <label for="picture"><?php echo e(t('profile.picture_label')); ?></label>
                                    <input type="file" id="picture" name="picture" class="form-control" accept="image/jpeg,image/png,image/webp">
                                </div>
                                <button type="submit" name="save_picture" class="btn btn-primary"><?php echo e(t('profile.picture_save')); ?></button>
                                <?php if ($myPicture): ?><button type="submit" name="remove_picture" class="btn btn-secondary"><?php echo e(t('profile.picture_remove')); ?></button><?php endif; ?>
                            </form>
                        </div>

                        <div class="card">
                            <h3><?php echo e(t('profile.lang.title')); ?></h3>
                            <p style="color: #666; margin-bottom: 15px;"><?php echo e(t('profile.lang.intro')); ?></p>
                            <form method="POST" action="profile.php">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <div class="form-group">
                                    <label for="preferred_language"><?php echo e(t('profile.lang.label')); ?></label>
                                    <?php
                                    $langNames = i18nLanguages();
                                    $enabledLangs = i18nEnabledLanguages();
                                    $userLang = $userDetails['preferred_language'] ?? '';
                                    ?>
                                    <select id="preferred_language" name="preferred_language" class="form-control">
                                        <option value="" <?php echo $userLang === '' ? 'selected' : ''; ?>><?php echo e(t('profile.lang.system_default')); ?></option>
                                        <?php foreach ($enabledLangs as $code): ?>
                                        <option value="<?php echo e($code); ?>" <?php echo $userLang === $code ? 'selected' : ''; ?>><?php echo e($langNames[$code] ?? $code); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="submit" name="update_language" class="btn btn-primary"><?php echo e(t('profile.lang.button')); ?></button>
                            </form>
                        </div>

                        <div class="card">
                            <h3><?php echo e(t('profile.change_password')); ?></h3>
                            <form method="POST" action="profile.php">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                                <div class="form-group">
                                    <label for="current_password"><?php echo e(t('profile.current_password')); ?></label>
                                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                                </div>

                                <div class="form-group">
                                    <label for="new_password"><?php echo e(t('profile.new_password')); ?></label>
                                    <div class="password-wrapper">
                                        <input type="password" id="new_password" name="new_password" class="form-control" required>
                                        <button type="button" class="password-toggle" data-target="new_password" title="<?php echo e(t('profile.show_password')); ?>">
                                            <svg class="eye-open" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <svg class="eye-closed" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/></svg>
                                        </button>
                                    </div>
                                    <?php
                                    $pwReqs = $config->get('auth.password_requirements');
                                    ?>
                                    <div class="password-hints" id="password-hints">
                                        <div class="hint" data-rule="length"><?php echo e(t('profile.pw_min_length', $pwReqs['min_length'])); ?></div>
                                        <?php if ($pwReqs['require_uppercase']): ?>
                                        <div class="hint" data-rule="uppercase"><?php echo e(t('profile.pw_uppercase')); ?></div>
                                        <?php endif; ?>
                                        <?php if ($pwReqs['require_lowercase']): ?>
                                        <div class="hint" data-rule="lowercase"><?php echo e(t('profile.pw_lowercase')); ?></div>
                                        <?php endif; ?>
                                        <?php if ($pwReqs['require_numbers']): ?>
                                        <div class="hint" data-rule="number"><?php echo e(t('profile.pw_number')); ?></div>
                                        <?php endif; ?>
                                        <?php if ($pwReqs['require_special_chars']): ?>
                                        <div class="hint" data-rule="special"><?php echo e(t('profile.pw_special')); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="confirm_password"><?php echo e(t('profile.confirm_new_password')); ?></label>
                                    <div class="password-wrapper">
                                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                                        <button type="button" class="password-toggle" data-target="confirm_password" title="<?php echo e(t('profile.show_password')); ?>">
                                            <svg class="eye-open" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <svg class="eye-closed" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/></svg>
                                        </button>
                                    </div>
                                </div>

                                <button type="submit" name="change_password" class="btn btn-primary"><?php echo e(t('profile.change_password')); ?></button>
                            </form>
                        </div>

                        <div class="card" id="appearanceCard">
                            <h3><?php echo e(t('profile.appearance')); ?></h3>
                            <p class="appearance-intro"><?php echo e(t('profile.appearance_intro')); ?></p>
                            <form method="POST" action="profile.php">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <?php $apMode = in_array((string)($userDetails['theme_mode'] ?? ''), ['light', 'dark'], true) ? (string)$userDetails['theme_mode'] : 'system'; ?>
                                <div class="appearance-options" role="radiogroup" aria-label="<?php echo e(t('profile.appearance')); ?>">
                                    <?php foreach (['light' => t('profile.appearance_light'), 'dark' => t('profile.appearance_dark'), 'system' => t('profile.appearance_system')] as $apKey => $apLabel): ?>
                                    <label class="appearance-option<?php echo $apMode === $apKey ? ' selected' : ''; ?>">
                                        <input type="radio" name="theme_mode" value="<?php echo e($apKey); ?>"<?php echo $apMode === $apKey ? ' checked' : ''; ?>>
                                        <span class="appearance-swatch appearance-swatch-<?php echo e($apKey); ?>" aria-hidden="true"><span></span></span>
                                        <span class="appearance-label"><?php echo e($apLabel); ?></span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>
                                <button type="submit" name="update_appearance" value="1" class="btn btn-primary"><?php echo e(t('profile.appearance_save')); ?></button>
                            </form>
                        </div>

                        <div class="card">
                            <h3><?php echo e(t('profile.theme_customization')); ?></h3>
                            <p style="color: #666; margin-bottom: 20px;"><?php echo e(t('profile.theme_intro')); ?></p>

                            <form method="POST" action="profile.php">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                                <div class="form-group">
                                    <label for="theme_header_color"><?php echo e(t('profile.header_color')); ?></label>
                                    <div style="display: flex; gap: 10px; align-items: center;">
                                        <input type="color" id="theme_header_color" name="theme_header_color"
                                               value="<?php echo e($userDetails['theme_header_color'] ?: $defaultTheme['header_color']); ?>"
                                               style="width: 60px; height: 40px; border: 2px solid #ddd; border-radius: 4px; cursor: pointer;">
                                        <input type="text" id="theme_header_color_text" class="form-control"
                                               value="<?php echo e($userDetails['theme_header_color'] ?: $defaultTheme['header_color']); ?>"
                                               readonly style="flex: 1;">
                                    </div>
                                    <small>Default: <span style="color: <?php echo e($defaultTheme['header_color']); ?>;">●</span> <?php echo e($defaultTheme['header_color']); ?></small>
                                </div>

                                <div class="form-group">
                                    <label for="theme_footer_color"><?php echo e(t('profile.footer_color')); ?></label>
                                    <div style="display: flex; gap: 10px; align-items: center;">
                                        <input type="color" id="theme_footer_color" name="theme_footer_color"
                                               value="<?php echo e($userDetails['theme_footer_color'] ?: $defaultTheme['footer_color']); ?>"
                                               style="width: 60px; height: 40px; border: 2px solid #ddd; border-radius: 4px; cursor: pointer;">
                                        <input type="text" id="theme_footer_color_text" class="form-control"
                                               value="<?php echo e($userDetails['theme_footer_color'] ?: $defaultTheme['footer_color']); ?>"
                                               readonly style="flex: 1;">
                                    </div>
                                    <small>Default: <span style="color: <?php echo e($defaultTheme['footer_color']); ?>;">●</span> <?php echo e($defaultTheme['footer_color']); ?></small>
                                </div>

                                <div class="form-group">
                                    <label for="theme_button_color"><?php echo e(t('profile.button_color')); ?></label>
                                    <div style="display: flex; gap: 10px; align-items: center;">
                                        <input type="color" id="theme_button_color" name="theme_button_color"
                                               value="<?php echo e($userDetails['theme_button_color'] ?: $defaultTheme['button_color']); ?>"
                                               style="width: 60px; height: 40px; border: 2px solid #ddd; border-radius: 4px; cursor: pointer;">
                                        <input type="text" id="theme_button_color_text" class="form-control"
                                               value="<?php echo e($userDetails['theme_button_color'] ?: $defaultTheme['button_color']); ?>"
                                               readonly style="flex: 1;">
                                    </div>
                                    <small>Default: <span style="color: <?php echo e($defaultTheme['button_color']); ?>;">●</span> <?php echo e($defaultTheme['button_color']); ?></small>
                                </div>

                                <hr style="margin: 25px 0; border: none; border-top: 1px solid #e5e7eb;">
                                <h4 style="margin-bottom: 15px; color: #333; font-size: 14px; font-weight: 600;"><?php echo e(t('profile.navigation_settings')); ?></h4>

                                <div class="form-group">
                                    <label for="theme_nav_fill_color"><?php echo e(t('profile.nav_fill_color')); ?></label>
                                    <div style="display: flex; gap: 10px; align-items: center;">
                                        <input type="color" id="theme_nav_fill_color" name="theme_nav_fill_color"
                                               value="<?php echo e(($userDetails['theme_nav_fill_color'] ?? '') ?: $defaultTheme['nav_fill_color']); ?>"
                                               style="width: 60px; height: 40px; border: 2px solid #ddd; border-radius: 4px; cursor: pointer;">
                                        <input type="text" id="theme_nav_fill_color_text" class="form-control"
                                               value="<?php echo e(($userDetails['theme_nav_fill_color'] ?? '') ?: $defaultTheme['nav_fill_color']); ?>"
                                               readonly style="flex: 1;">
                                    </div>
                                    <small>Default: <span style="color: <?php echo e($defaultTheme['nav_fill_color']); ?>;">●</span> <?php echo e($defaultTheme['nav_fill_color']); ?></small>
                                </div>

                                <div class="form-group">
                                    <label for="theme_nav_font_color"><?php echo e(t('profile.nav_font_color')); ?></label>
                                    <div style="display: flex; gap: 10px; align-items: center;">
                                        <input type="color" id="theme_nav_font_color" name="theme_nav_font_color"
                                               value="<?php echo e(($userDetails['theme_nav_font_color'] ?? '') ?: $defaultTheme['nav_font_color']); ?>"
                                               style="width: 60px; height: 40px; border: 2px solid #ddd; border-radius: 4px; cursor: pointer;">
                                        <input type="text" id="theme_nav_font_color_text" class="form-control"
                                               value="<?php echo e(($userDetails['theme_nav_font_color'] ?? '') ?: $defaultTheme['nav_font_color']); ?>"
                                               readonly style="flex: 1;">
                                    </div>
                                    <small>Default: <span style="color: <?php echo e($defaultTheme['nav_font_color']); ?>;">●</span> <?php echo e($defaultTheme['nav_font_color']); ?></small>
                                </div>

                                <div class="form-group">
                                    <label for="theme_nav_width"><?php echo e(t('profile.nav_width')); ?></label>
                                    <div style="display: flex; gap: 10px; align-items: center;">
                                        <input type="range" id="theme_nav_width_range" min="150" max="400" step="10"
                                               value="<?php echo e(($userDetails['theme_nav_width'] ?? '') ?: $defaultTheme['nav_width']); ?>"
                                               style="flex: 1; cursor: pointer;">
                                        <input type="number" id="theme_nav_width" name="theme_nav_width" class="form-control"
                                               value="<?php echo e(($userDetails['theme_nav_width'] ?? '') ?: $defaultTheme['nav_width']); ?>"
                                               min="150" max="400" style="width: 80px;">
                                        <span>px</span>
                                    </div>
                                    <small>Default: <?php echo e($defaultTheme['nav_width']); ?>px (Range: 150-400px)</small>
                                </div>

                                <div style="display: flex; gap: 10px; margin-top: 20px;">
                                    <button type="submit" name="update_theme" class="btn btn-primary"><?php echo e(t('profile.save_theme')); ?></button>
                                    <button type="submit" name="update_theme" value="1" id="resetThemeBtn" class="btn btn-secondary" style="background: #6c757d; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;"><?php echo e(t('profile.reset_to_defaults')); ?></button>
                                    <script nonce="<?php echo cspNonce(); ?>">document.getElementById('resetThemeBtn').addEventListener('click', function() { document.querySelector('input[name=reset_theme]').value='1'; });</script>
                                    <input type="hidden" name="reset_theme" value="0">
                                </div>
                            </form>
                        </div>
                    </div>

