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
 *   - CLM: contract lifecycle management (Legal > Contracts), with one
 *     option: AI review of contracts (clm_ai_review_enabled), which sends
 *     contract text to the configured AI platform and so is off by default,
 *     and a setting: the RFC 3161 timestamp server for executed contracts
 *     (clm_tsa_url; blank = seal without a timestamp), and where the
 *     Certificate of Completion goes (clm_certificate_mode: attached to the
 *     executed agreement, or a separate document; each contract can override).
 * A module that is off hides its templates, sections and pages, and its
 * templates cannot be sent. Turning a module off keeps its data.
 *
 * Settings: app_config <module>_module_enabled ('1' / '0') and each
 * module's option keys. Admin-only; every change is audited
 * (feature_module_toggle).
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
        'desc'  => t('admin_features.clm_desc_v2'),
        'options' => [
            'clm_ai_review_enabled' => [
                'title' => t('admin_features.clm_ai_title'),
                'desc'  => t('admin_features.clm_ai_desc'),
            ],
            'clm_nda_enabled' => [
                'title' => t('nda.feature_title'),
                'desc'  => t('nda.feature_desc'),
            ],
            'clm_nda_start_enabled' => [
                'title' => t('nda.start_feature_title'),
                'desc'  => t('nda.start_feature_desc'),
            ],
            'clm_employee_nda_enabled' => [
                'title' => t('employee-nda.feature_title'),
                'desc'  => t('employee-nda.feature_desc'),
            ],
        ],
    ],
];
$featureKeys = [];
foreach ($featureModules as $key => $mod) {
    $featureKeys[$key . '_module_enabled'] = 'module_' . $key;
    foreach (array_keys($mod['options'] ?? []) as $opt) $featureKeys[$opt] = 'opt_' . $opt;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['features_save'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_features.invalid_request');
    } else {
        try {
            $changed = [];
            foreach ($featureKeys as $cfgKey => $field) {
                $old = (string)getAppConfig($cfgKey, '0');
                $new = !empty($_POST[$field]) ? '1' : '0';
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
                $changed[] = $cfgKey;
            }
            // Timestamp server for e-signed contracts: http(s) URL or blank.
            $tsaOld = trim((string)getAppConfig('clm_tsa_url', ''));
            $tsaNew = trim((string)($_POST['clm_tsa_url'] ?? $tsaOld));
            $tsaOk = $tsaNew === '' || (strlen($tsaNew) <= 500 && preg_match('#^https?://[^\s]+$#i', $tsaNew)
                     && filter_var($tsaNew, FILTER_VALIDATE_URL) && parse_url($tsaNew, PHP_URL_USER) === null
                     // Must resolve to public addresses only (re-checked and pinned at every use).
                     && ContractSeal::tsaTarget($tsaNew) !== null);
            if (!$tsaOk) {
                $error = t('admin_features.tsa_invalid');
            } elseif ($tsaNew !== $tsaOld) {
                if ($tsaNew === '') {
                    $db->query("DELETE FROM app_config WHERE config_key = 'clm_tsa_url'");
                } else {
                    $db->query(
                        'INSERT INTO app_config (config_key, config_value) VALUES (:k, :v)
                         ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)',
                        [':k' => 'clm_tsa_url', ':v' => $tsaNew]
                    );
                }
                $auth->audit($user['id'] ?? null, 'feature_setting_change', 'app_config', null, [
                    'old' => ['clm_tsa_url' => $tsaOld], 'new' => ['clm_tsa_url' => $tsaNew],
                ]);
                $changed[] = 'clm_tsa_url';
            }
            // Certificate of Completion: attached to the executed agreement, or its own document.
            $cmOld = (string)getAppConfig('clm_certificate_mode', 'attached');
            $cmNew = (string)($_POST['clm_certificate_mode'] ?? $cmOld);
            if (!in_array($cmNew, ContractSignatureService::CERT_MODES, true)) {
                $error = t('admin_features.cert_mode_invalid');
            } elseif ($cmNew !== $cmOld) {
                $db->query(
                    'INSERT INTO app_config (config_key, config_value) VALUES (:k, :v)
                     ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)',
                    [':k' => 'clm_certificate_mode', ':v' => $cmNew]
                );
                $auth->audit($user['id'] ?? null, 'feature_setting_change', 'app_config', null, [
                    'old' => ['clm_certificate_mode' => $cmOld], 'new' => ['clm_certificate_mode' => $cmNew],
                ]);
                $changed[] = 'clm_certificate_mode';
            }
            getAppConfig('ccpa_module_enabled', '0', true); // drop the cached values
            // The Signing Authorities role exists only while CLM is on.
            ContractSigningAuthority::ensureRole($db, getAppConfig('clm_module_enabled', '0') === '1');
            EmployeeNdaAccess::ensureRoles($db, EmployeeNdaAccess::enabled());
            if (!$error) $success = $changed ? t('admin_features.saved') : t('admin_features.no_change');
        } catch (Exception $e) {
            error_log('Feature toggle save failed: ' . $e->getMessage());
            $error = t('admin_features.save_failed');
        }
    }
}

$featureState = [];
foreach ($featureModules as $key => $mod) {
    $featureState[$key] = (string)getAppConfig($key . '_module_enabled', '0') === '1';
    foreach (array_keys($mod['options'] ?? []) as $opt) $featureState[$opt] = (string)getAppConfig($opt, '0') === '1';
}
$featureAiOn = AIPlatformService::getInstance()->isEnabled();
$featureTsa = trim((string)getAppConfig('clm_tsa_url', ''));
$featureCertMode = (string)getAppConfig('clm_certificate_mode', 'attached');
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
            <?php foreach ($mod['options'] ?? [] as $opt => $o): ?>
            <label style="display:flex; align-items:flex-start; gap:10px; cursor:pointer; margin:12px 0 0 28px; padding-top:10px; border-top:1px dashed #e5e7eb;">
                <input type="checkbox" name="opt_<?php echo e($opt); ?>" value="1" id="opt_<?php echo e($opt); ?>"
                       style="margin-top:4px;" <?php echo $featureState[$opt] ? 'checked' : ''; ?>>
                <span>
                    <strong style="font-size:14px;"><?php echo e($o['title']); ?></strong>
                    <span style="display:block; color:#555; font-size:13px; margin-top:4px; line-height:1.5;"><?php echo e($o['desc']); ?></span>
                    <?php if ($opt === 'clm_ai_review_enabled' && !$featureAiOn): ?>
                    <span style="display:block; color:#92400e; font-size:12px; margin-top:4px;"><?php echo e(t('admin_features.ai_not_configured')); ?></span>
                    <?php endif; ?>
                </span>
            </label>
            <?php endforeach; ?>
            <?php if ($key === 'clm'): ?>
            <div style="margin:12px 0 0 28px; padding-top:10px; border-top:1px dashed #e5e7eb;">
                <label for="clm_tsa_url" style="font-weight:600; font-size:14px;"><?php echo e(t('admin_features.tsa_title')); ?></label>
                <input type="url" name="clm_tsa_url" id="clm_tsa_url" maxlength="500" value="<?php echo e($featureTsa); ?>"
                       placeholder="https://" style="display:block; width:100%; max-width:520px; margin-top:6px;">
                <span style="display:block; color:#555; font-size:13px; margin-top:4px; line-height:1.5;"><?php echo e(t('admin_features.tsa_desc')); ?></span>
                <label for="clm_certificate_mode" style="font-weight:600; font-size:14px; display:block; margin-top:14px;"><?php echo e(t('admin_features.cert_mode_title')); ?></label>
                <select name="clm_certificate_mode" id="clm_certificate_mode" style="display:block; margin-top:6px; max-width:520px;">
                    <option value="attached"<?php echo $featureCertMode !== 'separate' ? ' selected' : ''; ?>><?php echo e(t('admin_features.cert_mode_attached')); ?></option>
                    <option value="separate"<?php echo $featureCertMode === 'separate' ? ' selected' : ''; ?>><?php echo e(t('admin_features.cert_mode_separate')); ?></option>
                </select>
                <span style="display:block; color:#555; font-size:13px; margin-top:4px; line-height:1.5;"><?php echo e(t('admin_features.cert_mode_desc')); ?></span>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary"><?php echo e(t('admin_features.save')); ?></button>
    </form>
</div>
