<?php
/**
 * User Profile Page - Your Personal Corner of the App
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * This is where users come to change their password, set up TOTP two-factor
 * authentication (you know, for those who actually care about security), and
 * customize their theme colors and logos. Yes, every user can have their own
 * color scheme. It's like MySpace for risk management professionals.
 *
 * Handles: profile updates, password changes, TOTP enable/disable/verify,
 * theme customization (logo URLs, header/footer/button/nav colors, nav width),
 * and resetting themes back to defaults when users inevitably pick awful colors.
 */

require_once 'includes/init.php';
requireAuth(); // Must be logged in to see your own profile. Makes sense, right?

// The usual suspects -- singletons assemble!
$auth = Auth::getInstance();
$db = Database::getInstance();
$security = Security::getInstance();
$user = $auth->getUser();

// These track form submission results to display success/error messages
$error = '';
$success = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && ($_GET['saved'] ?? '') === 'appearance') $success = t('profile.appearance_saved');
$totpSetup = null;  // Will hold QR code data if user is setting up TOTP

// Fetch the full user record from the database -- we need everything for the form fields
$userDetails = $db->fetchOne(
    'SELECT * FROM users WHERE id = :id',
    [':id' => $user['id']]
);

// Load the application-wide default theme settings from app_config.
// These are the "factory defaults" that users see before they go color-crazy.
$defaultTheme = [
    'logo_url' => '',
    'header_color' => '#35a0a3',
    'footer_color' => '#1a365d',
    'button_color' => '#35a0a3',
    'nav_fill_color' => '#e9ecef',
    'nav_font_color' => '#1f1e1e',
    'nav_width' => '220'
];

try {
    // Pull the actual configured defaults from the database (admin may have changed them)
    $themeSettings = $db->fetchAll('SELECT config_key, config_value FROM app_config WHERE config_key IN (?, ?, ?, ?, ?, ?, ?)',
        ['logo_url', 'header_color', 'footer_color', 'button_color', 'nav_fill_color', 'nav_font_color', 'nav_width']);

    foreach ($themeSettings as $setting) {
        $defaultTheme[$setting['config_key']] = $setting['config_value'];
    }
} catch (Exception $e) {
    // If app_config doesn't have theme settings yet, we just use the hardcoded defaults above
    error_log('Failed to load theme settings: ' . $e->getMessage());
}

require __DIR__ . '/includes/pages/profile/actions.php';
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title>Profile - TPRM FAIR Analysis</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
    <link rel="stylesheet" href="app/css/style.css">
<?php require __DIR__ . '/includes/pages/profile/view/styles.php'; ?>
</head>
<body style="background: #fff;">
    <?php renderImpersonationBanner(); ?>
    <div class="page" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
        <header class="section page-header">
            <div class="rd-navbar-wrap">
                <nav class="rd-navbar rd-navbar-modern rd-navbar-modern-1">
                    <div class="rd-navbar-main-outer">
                        <div class="rd-navbar-main">
                            <div class="rd-navbar-panel">
                                <div class="rd-navbar-brand">
                                    <a class="brand" href="index.php">
                                        <img class="brand-logo-dark" src="<?php echo e($theme['logo_url']); ?>" alt="" width="209" height="39"/>
                                    </a>
                                    <div style="margin-top: 5px; color: #333; font-size: 16px; font-weight: 500;">
                                        <?php echo e(t('profile.profile_settings')); ?>
                                    </div>
                                </div>
                            </div>
                            <div style="flex: 1;"></div>
                            <div class="user-menu">
                                <span style="color: var(--nav-font-color);"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
                                <a href="index.php"><?php echo e(t('profile.dashboard')); ?></a>
                                <?php if ($auth->isAdmin()): ?>
                                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                                <?php endif; ?>
                                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
                            </div>
                        </div>
                    </div>
                </nav>
            </div>
        </header>

        <div class="profile-container" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
            <div class="container" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
                <h1 class="page-title" style="margin-bottom: 30px;"><?php echo e(t('profile.profile_settings')); ?></h1>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo e($success); ?></div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-6">
<?php require __DIR__ . '/includes/pages/profile/view/account.php'; ?>
                    <div class="col-md-6">
<?php require __DIR__ . '/includes/pages/profile/view/security.php'; ?>
                    </div>
                </div>

                <div style="margin-top: 30px;">
                    <a href="index.php" style="color: #ff6543; text-decoration: none;">&larr; <?php echo e(t('profile.back_to_dashboard')); ?></a>
                </div>
            </div>
        </div>

        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body section-lg">
                <div class="container wow fadeInUp">
                    <div class="row row-30 row-md-50 justify-content-md-between">
                        <div class="col-md-6 col-lg-4">
                            <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                                <?php if (!empty($theme['footer_logo_url'])): ?>
                                    <a class="brand" href="index.php">
                                        <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="Footer Logo" style="max-height: 60px;">
                                    </a>
                                <?php endif; ?>
                                <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                            </div>
                            <p class="rights">
                                <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                                <span class="copyright-year"><?php echo date('Y'); ?></span>
                                <span>.&nbsp;</span>
                                <span><?php echo e(t('profile.all_rights_reserved')); ?></span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </footer>
    </div>
    <script src="app/js/core.min.js"></script>
    <script src="app/js/script.js"></script>
<?php require __DIR__ . '/includes/pages/profile/view/script-main.php'; ?>
    <?php if ($totpSetup && !empty($totpSetup['qr_url'])): ?>
<?php require __DIR__ . '/includes/pages/profile/view/script-totp.php'; ?>
    <?php endif; ?>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
<?php $cmdpRemote = true; include __DIR__ . '/includes/partials/command-palette.php'; ?>
</body>
</html>
