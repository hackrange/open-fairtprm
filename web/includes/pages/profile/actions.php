<?php
// profile.php: POST actions: profile, language, password, appearance, theme, two-factor and dashboard modules. Included
// in place; runs in the page's scope.
// ============================================================================
// POST HANDLER -- The Big Switch Statement of Destiny
// Each form on the profile page submits with a different hidden field so we
// know which action to take. It's like a choose-your-own-adventure book.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // First things first: Origin/Referer + CSRF validation. No token, no dice.
    if (!$security->validateOrigin()) {
        http_response_code(403);
        $error = t('profile.invalid_origin');
    } elseif (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        http_response_code(403);
        $error = t('profile.invalid_request');

    // --- TOTP Setup: User wants to enable 2FA. Generate a secret and QR code. ---
    } elseif (isset($_POST['enable_totp'])) {
        $result = $auth->enableTOTP($user['id']);
        if ($result['success']) {
            $totpSetup = $result;
        } else {
            $error = $result['message'];
        }
    } elseif (isset($_POST['confirm_totp'])) {
        $totpCode = preg_replace('/[^0-9]/', '', $_POST['totp_code'] ?? '');
        $result = $auth->confirmTOTP($user['id'], $totpCode);
        if ($result['success']) {
            $success = $result['message'];
            header('Refresh: 2; url=profile.php');
        } else {
            $error = $result['message'];
            $result = $auth->enableTOTP($user['id']);
            if ($result['success']) {
                $totpSetup = $result;
            }
        }
    } elseif (isset($_POST['disable_totp'])
        && !$auth->reauthenticate((int)$user['id'], is_string($_POST['reauth_password'] ?? null) ? $_POST['reauth_password'] : '',
            is_string($_POST['reauth_code'] ?? null) ? trim($_POST['reauth_code']) : '')) {
        // Switching off two-factor sign-in weakens the account: the password or a current code, not only a session.
        $error = t('profile.totp_disable_reauth');
    } elseif (isset($_POST['disable_totp'])) {
        $result = $auth->disableTOTP($user['id']);
        if ($result['success']) {
            $success = $result['message'];
            header('Refresh: 2; url=profile.php');
        } else {
            $error = $result['message'];
        }
    } elseif (isset($_POST['save_picture'])) {
        try {
            (new UserPicture($db))->save((int)$user['id'], is_array($_FILES['picture'] ?? null) ? $_FILES['picture'] : []);
            $success = t('profile.picture_saved');
        } catch (Throwable $e) {
            $error = t(str_starts_with($e->getMessage(), 'profile.') ? $e->getMessage() : 'profile.picture_failed');
            if (!str_starts_with($e->getMessage(), 'profile.')) error_log('Profile picture: ' . $e->getMessage());
        }
    } elseif (isset($_POST['remove_picture'])) {
        if ((new UserPicture($db))->remove((int)$user['id'])) $auth->audit($user['id'], 'profile_picture_removed', 'users', $user['id']);
        $success = t('profile.picture_removed');
    } elseif (isset($_POST['update_profile'])) {
        $fullName = trim($_POST['full_name'] ?? '');
        // The email is the sign-in identity (SAML matches accounts on it): a user never changes their own. An
        // administrator does, in Admin > Users. A request that carries a different email is refused as a whole.
        $postedEmail = $_POST['email'] ?? '';
        $postedEmail = is_string($postedEmail) ? strtolower(trim($postedEmail)) : '?';
        if ($postedEmail !== '' && $postedEmail !== strtolower(trim((string)$userDetails['email']))) {
            $auth->audit($user['id'], 'profile_email_change_refused', 'users', $user['id']);
            $error = t('profile.email_admin_only');
        } elseif (empty($fullName)) {
            $error = t('profile.name_required');
        } else {
            try {
                $oldProfile = ['full_name' => $userDetails['full_name']];
                $db->update('users', ['full_name' => $fullName], 'id = :id', [':id' => $user['id']]);
                $auth->audit($user['id'], 'profile_update', 'users', $user['id'], [
                    'old' => $oldProfile,
                    'new' => ['full_name' => $fullName]
                ]);
                $user['full_name'] = $userDetails['full_name'] = $fullName;
                $success = t('profile.profile_updated');
            } catch (Exception $e) {
                error_log('Profile update failed: ' . $e->getMessage());
                $error = t('profile.profile_update_failed');
            }
        }
    } elseif (isset($_POST['change_password'])) {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $error = t('profile.all_password_required');
        } elseif ($newPassword !== $confirmPassword) {
            $error = t('profile.passwords_mismatch');
        } else {
            $encryption = new Encryption();

            if (!$encryption->verifyPassword($currentPassword, $userDetails['password_hash'])) {
                $auth->audit($user['id'], 'password_change_failed', 'users', $user['id'], [
                    'new' => ['reason' => 'invalid_current_password']
                ]);
                $error = t('profile.current_password_incorrect');
            } else {
                $validation = $security->validatePassword($newPassword);
                if (!$validation['valid']) {
                    $error = implode('<br>', $validation['errors']);
                } else {
                    $newHash = $encryption->hashPassword($newPassword);
                    $db->update('users', ['password_hash' => $newHash], 'id = :id', [':id' => $user['id']]);
                    // This session goes on with the new password; the user's other sessions end at their next request.
                    Session::getInstance()->set('cred_stamp', Auth::credStamp($newHash));
                    $auth->audit($user['id'], 'password_change', 'users', $user['id']);
                    $success = t('profile.password_changed');
                }
            }
        }
    } elseif (isset($_POST['update_dashboard_modules'])) {
        $selectedModules = $_POST['dashboard_modules'] ?? [];
        if (!is_array($selectedModules)) $selectedModules = [];
        // Whitelist valid module keys
        $validKeys = ['fair_analysis','vendor_onboarding','contracts','srs_scoring','vendor_assessments',
                      'annual_reviews','cyber_todo','grc_compliance','posture_management','system_admin'];
        $selectedModules = array_values(array_intersect($selectedModules, $validKeys));
        $selectedModules = array_slice($selectedModules, 0, DASHBOARD_MODULE_MAX);
        $jsonModules = !empty($selectedModules) ? json_encode($selectedModules) : null;
        try {
            $db->update('users', ['dashboard_modules' => $jsonModules], 'id = :id', [':id' => $user['id']]);
            $success = t('profile.modules_updated');
        } catch (Exception $e) {
            // Column may not exist yet — try adding it
            try {
                $db->query('ALTER TABLE users ADD COLUMN dashboard_modules TEXT DEFAULT NULL');
                $db->update('users', ['dashboard_modules' => $jsonModules], 'id = :id', [':id' => $user['id']]);
                $success = t('profile.modules_updated');
            } catch (Exception $e2) {
                error_log('Dashboard modules update failed: ' . $e2->getMessage());
                $error = t('profile.modules_update_failed');
            }
        }
    } elseif (isset($_POST['update_theme'])) {
        // Preserve existing logo paths (removed from form, managed by admin)
        $themeLogo = $userDetails['theme_logo_url'] ?? '';
        $themeFooterLogo = $userDetails['theme_footer_logo_url'] ?? '';
        $themeHeader = trim($_POST['theme_header_color'] ?? '');
        $themeFooter = trim($_POST['theme_footer_color'] ?? '');
        $themeButton = trim($_POST['theme_button_color'] ?? '');
        $themeNavFill = trim($_POST['theme_nav_fill_color'] ?? '');
        $themeNavFont = trim($_POST['theme_nav_font_color'] ?? '');
        $themeNavWidth = trim($_POST['theme_nav_width'] ?? '');
        $resetTheme = isset($_POST['reset_theme']) && $_POST['reset_theme'] === '1';

        // Validate color fields -- only allow valid CSS hex colors (#rgb or #rrggbb)
        if (!$error) {
            $colorFields = [
                'themeHeader' => 'Header Color',
                'themeFooter' => 'Footer Color',
                'themeButton' => 'Button Color',
                'themeNavFill' => 'Navigation Fill Color',
                'themeNavFont' => 'Navigation Font Color',
            ];
            foreach ($colorFields as $var => $label) {
                $val = $$var;
                if ($val !== '' && !preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $val)) {
                    $error = t('profile.invalid_hex_color', $label);
                    break;
                }
            }
        }

        // Validate nav width is a number between 150 and 400
        if (!$error && !empty($themeNavWidth) && (!is_numeric($themeNavWidth) || $themeNavWidth < 150 || $themeNavWidth > 400)) {
            $error = t('profile.invalid_nav_width');
        }

        if (!$error) {
            // Base theme data (always available)
            $baseThemeData = $resetTheme ? [
                'theme_logo_url' => null,
                'theme_footer_logo_url' => null,
                'theme_header_color' => null,
                'theme_footer_color' => null,
                'theme_button_color' => null
            ] : [
                'theme_logo_url' => $themeLogo ?: null,
                'theme_footer_logo_url' => $themeFooterLogo ?: null,
                'theme_header_color' => $themeHeader ?: null,
                'theme_footer_color' => $themeFooter ?: null,
                'theme_button_color' => $themeButton ?: null
            ];

            // Navigation theme data (may not exist in older schemas)
            $navThemeData = $resetTheme ? [
                'theme_nav_fill_color' => null,
                'theme_nav_font_color' => null,
                'theme_nav_width' => null
            ] : [
                'theme_nav_fill_color' => $themeNavFill ?: null,
                'theme_nav_font_color' => $themeNavFont ?: null,
                'theme_nav_width' => $themeNavWidth ?: null
            ];

            try {
                // Try to save all including nav columns
                $db->update('users', array_merge($baseThemeData, $navThemeData), 'id = :id', [':id' => $user['id']]);
                $success = $resetTheme ? t('profile.theme_reset') : t('profile.theme_saved');
            } catch (Exception $e) {
                // If that fails, try saving just the base theme (nav columns may not exist)
                try {
                    $db->update('users', $baseThemeData, 'id = :id', [':id' => $user['id']]);
                    $success = $resetTheme ? t('profile.theme_reset') : t('profile.theme_saved_nav_migration');
                } catch (Exception $e2) {
                    error_log('Theme update failed: ' . $e2->getMessage());
                    $error = t('profile.theme_update_failed');
                }
            }
        }

    // --- Language preference: store the user's chosen UI language, or NULL for "system default" ---
    } elseif (isset($_POST['update_appearance'])) {
        $mode = (string)($_POST['theme_mode'] ?? '');
        if (!in_array($mode, ['light', 'dark', 'system'], true)) {
            $error = t('profile.appearance_invalid');
        } else {
            try {
                // Light is stored as such: an empty value means the user has not chosen and follows the device.
                $db->update('users', ['theme_mode' => $mode], 'id = :id', [':id' => $user['id']]);
                // Reload so the page itself is drawn in the new appearance.
                header('Location: profile.php?saved=appearance#appearanceCard', true, 303);
                exit;
            } catch (Exception $e) {
                error_log('Appearance update failed: ' . $e->getMessage());
                $error = t('profile.appearance_failed');
            }
        }
    } elseif (isset($_POST['update_language'])) {
        $enabledLangs = i18nEnabledLanguages();
        $preferredLang = trim($_POST['preferred_language'] ?? '');

        if ($preferredLang === '') {
            $newLang = null; // empty selection means "use system default"
        } elseif (in_array($preferredLang, $enabledLangs, true)) {
            $newLang = $preferredLang;
        } else {
            $newLang = null;
            $error = t('profile.language_not_enabled');
        }

        if (!$error) {
            try {
                $db->update('users', ['preferred_language' => $newLang], 'id = :id', [':id' => $user['id']]);
                $auth->audit($user['id'], 'language_preference_update', 'users', $user['id'], [
                    'new' => ['preferred_language' => $newLang]
                ]);
                $success = t('profile.language_updated');
            } catch (Exception $e) {
                error_log('Language preference update failed: ' . $e->getMessage());
                $error = t('profile.language_update_failed');
            }
        }
    }

    if (!empty($success) || !empty($error)) {
        $userDetails = $db->fetchOne('SELECT * FROM users WHERE id = :id', [':id' => $user['id']]);
    }
}

// Generate CSRF token only for GET requests or after successful POST.
// We learned the hard way that regenerating the token on a failed POST
// means the retry will also fail. Don't ask how many hours that took to debug.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($success)) {
    $csrfToken = $security->generateCSRFToken();
} else {
    $csrfToken = $security->getCSRFToken() ?? $security->generateCSRFToken();
}
$theme = getUserTheme();
