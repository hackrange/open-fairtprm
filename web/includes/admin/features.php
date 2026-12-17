<?php
if (!defined('ADMIN_DISPATCH')) { http_response_code(403); exit('Forbidden'); }
/**
 * Admin Section: Features
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Optional modules an administrator turns on or off:
 *   - CCPA: CCPA scoping on the onboarding request, the CCPA vendor
 *     questionnaire, the CCPA flag on vendors and Legal > CCPA Vendors.
 *   - CLM: contract lifecycle management (Legal > Contracts).
 * A module that is off hides its templates, sections and pages, and its
 * templates cannot be sent. Turning a module off keeps its data.
 *
 * Settings: app_config <module>_module_enabled ('1' / '0'). Admin-only;
 * every change is audited (feature_module_toggle).
 *
 * Available from admin.php: $db, $auth, $security, $user, $isAdmin, $error, $success, $csrfToken
 */

if (!$isAdmin) {
    echo '<p>' . e(t('admin_features.admin_required')) . '</p>';
    return;
}

$featureModules = [
    'ccpa' => [
        'title' => t('admin_features.ccpa_title'),
        'desc'  => t('admin_features.ccpa_desc'),
    ],
    'clm' => [
        'title' => t('admin_features.clm_title'),
        'desc'  => t('admin_features.clm_desc'),
    ],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['features_save'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_features.invalid_request');
    } else {
        try {
            $changed = [];
            foreach ($featureModules as $key => $_) {
                $cfgKey = $key . '_module_enabled';
                $old = (string)getAppConfig($cfgKey, '0');
                $new = !empty($_POST['module_' . $key]) ? '1' : '0';
                if ($old === $new) continue;
                $db->query(
                    'INSERT INTO app_config (config_key, config_value) VALUES (:k, :v)
                     ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)',
                    [':k' => $cfgKey, ':v' => $new]
                );
                $auth->audit($user['id'] ?? null, 'feature_module_toggle', 'app_config', null, [
                    'old' => [$cfgKey => $old],
                    'new' => [$cfgKey => $new],
                ]);
                $changed[] = $key;
            }
            getAppConfig('ccpa_module_enabled', '0', true); // drop the cached values
            $success = $changed ? t('admin_features.saved') : t('admin_features.no_change');
        } catch (Exception $e) {
            error_log('Feature toggle save failed: ' . $e->getMessage());
            $error = t('admin_features.save_failed');
        }
    }
}

$featureState = [];
foreach ($featureModules as $key => $_) {
    $featureState[$key] = (string)getAppConfig($key . '_module_enabled', '0') === '1';
}
?>
<div class="card">
    <h2 style="margin-top:0;"><?php echo e(t('admin_features.heading')); ?></h2>
    <p style="color:#666; margin-top:0;"><?php echo e(t('admin_features.intro')); ?></p>
    <form method="POST" action="?section=features">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="features_save" value="1">
        <?php foreach ($featureModules as $key => $mod): ?>
        <div style="border:1px solid #e5e7eb; border-radius:8px; padding:16px 18px; margin-bottom:14px;">
            <label style="display:flex; align-items:flex-start; gap:10px; cursor:pointer; margin:0;">
                <input type="checkbox" name="module_<?php echo e($key); ?>" value="1" id="module_<?php echo e($key); ?>"
                       style="margin-top:4px;" <?php echo $featureState[$key] ? 'checked' : ''; ?>>
                <span>
                    <strong style="font-size:15px;"><?php echo e($mod['title']); ?></strong>
                    <span style="display:inline-block; margin-left:8px; font-size:11px; padding:2px 8px; border-radius:10px; <?php echo $featureState[$key] ? 'background:#dcfce7; color:#166534;' : 'background:#f3f4f6; color:#6b7280;'; ?>">
                        <?php echo e($featureState[$key] ? t('admin_features.state_on') : t('admin_features.state_off')); ?>
                    </span>
                    <span style="display:block; color:#555; font-size:13px; margin-top:4px; line-height:1.5;"><?php echo e($mod['desc']); ?></span>
                </span>
            </label>
        </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary"><?php echo e(t('admin_features.save')); ?></button>
    </form>
</div>
