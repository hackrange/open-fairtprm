<?php
// includes/admin/email.php: Loading email, procurement and stakeholder note settings, and the stakeholder note handler.
// Included in place; runs in the page's scope.
// ============================================================================
// Data Loading: Email/SMTP configuration
// ============================================================================
$emailConfig = [];
$encryption = new Encryption();
$emailRows = $db->fetchAll('SELECT config_key, config_value, is_encrypted FROM app_config WHERE config_key LIKE ? OR config_key LIKE ?', ['email_%', 'smtp_%']);
foreach ($emailRows as $row) {
    $key = $row['config_key'];
    // Don't decrypt secrets for display (show placeholder)
    if (($key === 'smtp_password' || $key === 'email_ms_client_secret') && !empty($row['config_value'])) {
        $emailConfig[$key] = '********'; // Show masked
    } elseif ($row['is_encrypted'] && !empty($row['config_value'])) {
        $emailConfig[$key] = $encryption->decrypt($row['config_value']);
    } else {
        $emailConfig[$key] = $row['config_value'];
    }
}
// Set defaults if not configured
if (!isset($emailConfig['email_enabled'])) $emailConfig['email_enabled'] = '0';
if (!isset($emailConfig['smtp_host'])) $emailConfig['smtp_host'] = 'localhost';
if (!isset($emailConfig['smtp_port'])) $emailConfig['smtp_port'] = '25';
if (!isset($emailConfig['smtp_encryption'])) $emailConfig['smtp_encryption'] = 'none';
if (!isset($emailConfig['smtp_username'])) $emailConfig['smtp_username'] = '';
if (!isset($emailConfig['smtp_password'])) $emailConfig['smtp_password'] = '';
if (!isset($emailConfig['email_from_email'])) $emailConfig['email_from_email'] = 'noreply@example.com';
if (!isset($emailConfig['email_from_name'])) $emailConfig['email_from_name'] = 'TPRM System';
if (!isset($emailConfig['email_method'])) $emailConfig['email_method'] = 'smtp';
if (!isset($emailConfig['email_ms_tenant_id'])) $emailConfig['email_ms_tenant_id'] = '';
if (!isset($emailConfig['email_ms_client_id'])) $emailConfig['email_ms_client_id'] = '';
if (!isset($emailConfig['email_ms_client_secret'])) $emailConfig['email_ms_client_secret'] = '';
if (!isset($emailConfig['email_ms_sender'])) $emailConfig['email_ms_sender'] = '';

// ============================================================================
// Data Loading: Email templates
// ============================================================================
$emailTemplates = [];
try {
    $templateRows = $db->fetchAll(
        "SELECT et.*, at.name as assessment_name, at.slug as assessment_slug
         FROM email_templates et
         LEFT JOIN assessment_templates at ON et.assessment_template_id = at.id
         ORDER BY et.template_category, et.display_name"
    );

    // Seed defaults on first access after migration (table exists but is empty),
    // or update available_variables on existing rows to pick up new placeholders
    $seeded = EmailService::seedDefaultTemplates($db);
    if ($seeded || empty($templateRows)) {
        $templateRows = $db->fetchAll(
            "SELECT et.*, at.name as assessment_name, at.slug as assessment_slug
             FROM email_templates et
             LEFT JOIN assessment_templates at ON et.assessment_template_id = at.id
             ORDER BY et.template_category, et.display_name"
        );
    }

    foreach ($templateRows as $row) {
        $emailTemplates[$row['template_category']][] = $row;
    }
} catch (Exception $e) {
    // Table might not exist yet -- silently handle
    $emailTemplates = [];
}

// ============================================================================
// Data Loading: Procurement notification settings
// ============================================================================
$procConfig = [];
try {
    $procRows = $db->fetchAll("SELECT config_key, config_value FROM app_config WHERE config_key LIKE 'procurement_%'");
    foreach ($procRows as $row) {
        $procConfig[$row['config_key']] = $row['config_value'];
    }
} catch (Exception $e) {}

// Defaults
if (!isset($procConfig['procurement_notifications_enabled'])) $procConfig['procurement_notifications_enabled'] = '0';
if (!isset($procConfig['procurement_notification_recipients'])) $procConfig['procurement_notification_recipients'] = 'all';
if (!isset($procConfig['procurement_notification_warning_days'])) $procConfig['procurement_notification_warning_days'] = '30';
if (!isset($procConfig['procurement_notification_selected_users'])) $procConfig['procurement_notification_selected_users'] = '[]';

$procSelectedUsers = json_decode($procConfig['procurement_notification_selected_users'], true) ?: [];

// Fetch procurement group members for the multi-select
$procurementUsers = [];
try {
    $procurementUsers = $db->fetchAll(
        "SELECT DISTINCT u.id, u.full_name, u.email
         FROM users u
         JOIN user_acl_groups uag ON u.id = uag.user_id
         JOIN acl_groups ag ON uag.group_id = ag.id
         WHERE ag.group_name IN ('procurement', 'administrator', 'cyber_tprm')
           AND u.is_active = 1
         ORDER BY u.full_name"
    );
} catch (Exception $e) {}

// Determine which tab to show after POST.
// Note: admin.php includes this file twice (first for POST handling, second for
// rendering) and sets $_SERVER['REQUEST_METHOD'] to GET between passes. We check
// $_POST keys directly since $_POST persists across both includes.
// ============================================================================
// POST Handler: save_stakeholder_note_settings / reset_stakeholder_note
// The default "For the Stakeholder" text that prefills the Send Assessment
// forms (vendor-assessments.php, fourth-party-risk.php). Saving it empty is
// allowed: the stakeholder then defaults to a plain CC of the vendor email.
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['save_stakeholder_note_settings']) || isset($_POST['reset_stakeholder_note']))) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_email.invalid_request');
    } else {
        require_once __DIR__ . '/../../classes/VendorAssessmentService.php';
        $snKey = VendorAssessmentService::STAKEHOLDER_NOTE_CONFIG_KEY;
        if (isset($_POST['reset_stakeholder_note'])) {
            $snVal = VendorAssessmentService::STAKEHOLDER_NOTE_BUILTIN;
        } else {
            $snVal = trim(str_replace(["\r\n", "\r"], "\n", (string)($_POST['stakeholder_default_note'] ?? '')));
        }
        if (mb_strlen($snVal) > VendorAssessmentService::STAKEHOLDER_NOTE_MAX) {
            $error = t('admin_email.sn_too_long', VendorAssessmentService::STAKEHOLDER_NOTE_MAX);
        } else {
            if ($db->fetchOne('SELECT id FROM app_config WHERE config_key = :k', [':k' => $snKey])) {
                $db->update('app_config', ['config_value' => $snVal], 'config_key = :k', [':k' => $snKey]);
            } else {
                $db->insert('app_config', ['config_key' => $snKey, 'config_value' => $snVal, 'is_encrypted' => 0]);
            }
            $auth->audit($user['id'], 'config_update_stakeholder_note', 'app_config', null, ['new' => [$snKey => $snVal]]);
            $success = t('admin_email.sn_saved');
        }
    }
}

$activeTab = 'settings';
if (isset($_POST['save_stakeholder_note_settings']) || isset($_POST['reset_stakeholder_note'])) {
    $activeTab = 'stakeholder';
} elseif (isset($_POST['save_breach_alert_settings'])) {
    $activeTab = 'breach_alert';
} elseif (isset($_POST['update_procurement_settings']) || isset($_POST['save_procurement_digest_settings']) || isset($_POST['send_procurement_digest_now'])) {
    $activeTab = 'procurement';
} elseif (isset($_POST['save_shadow_saas_alert_settings']) || isset($_POST['send_shadow_saas_alert_test']) || isset($_POST['save_shadow_saas_request_settings']) || isset($_POST['save_posture_waiver_email_settings'])) {
    $activeTab = 'shadow_saas';
} elseif (isset($_POST['update_email_template']) || isset($_POST['reset_email_template'])) {
    // Figure out which tab the template belongs to
    $postTemplateId = intval($_POST['template_id'] ?? 0);
    if ($postTemplateId) {
        try {
            $postTpl = $db->fetchOne("SELECT template_category FROM email_templates WHERE id = ?", [$postTemplateId]);
            if ($postTpl) $activeTab = $postTpl['template_category'];
        } catch (Exception $e) {}
    }
} elseif (isset($_POST['waf_action']) && isset($_POST['email_tab'])) {
    // Stay on the template tab the admin toggled the WAF from.
    $wafTabs = ['vendor', 'stakeholder', 'procurement', 'grc', 'breach_alert', 'shadow_saas'];
    if (in_array($_POST['email_tab'], $wafTabs, true)) {
        $activeTab = $_POST['email_tab'];
    }
}

// ============================================================================
// WAF status + reusable convenience banner for the template editors
// ============================================================================
require_once __DIR__ . '/../../classes/LockdownService.php';
$wafService  = new LockdownService($db);
$wafAvailable = false;
$wafModeNow   = 'disabled';
try {
    $wafAvailable = $wafService->isModSecurityAvailable();
    $wafModeNow   = $wafService->getStatus()['mode'] ?? 'disabled';
} catch (Exception $e) {}
$wafActive = ($wafModeNow !== 'disabled');

// Renders the disable/enable WAF helper banner for a given template tab. Returns
// '' when ModSecurity is not installed (nothing to toggle).
$renderWafNotice = function (string $tabKey) use ($wafAvailable, $wafActive, $wafModeNow, $csrfToken) {
    if (!$wafAvailable) {
        return '';
    }
    ob_start();
    ?>
    <div class="card" style="border-left: 4px solid #f59e0b; background: #fffbeb; margin-bottom: 16px;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 12px; justify-content: space-between;">
            <div style="flex: 1; min-width: 260px;">
                <strong style="color: #92400e;"><?php echo e(t('admin_email.waf_notice_title')); ?></strong>
                <p style="margin: 6px 0 0; color: #78350f; font-size: 13px; line-height: 1.5;">
                    <?php echo t('admin_email.waf_notice_body'); ?>
                </p>
                <div style="margin-top: 8px; font-size: 12px; color: #78350f;">
                    <?php echo e(t('admin_email.waf_current_status')); ?>
                    <span style="font-weight: 600; padding: 1px 8px; border-radius: 10px; color: #fff; background: <?php echo $wafActive ? '#16a34a' : '#dc2626'; ?>;">
                        <?php echo $wafActive ? e(t('admin_email.status_enabled')) . ' (' . e($wafModeNow) . ')' : e(t('admin_email.status_disabled')); ?>
                    </span>
                </div>
            </div>
            <div style="display: flex; gap: 8px; align-items: center;">
                <form method="POST" action="admin.php?section=email" style="display: inline; margin: 0;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="email_tab" value="<?php echo e($tabKey); ?>">
                    <input type="hidden" name="waf_action" value="disable_waf">
                    <button type="submit" class="btn btn-sm" data-confirm="<?php echo e(t('admin_email.confirm_disable_waf')); ?>"
                        style="background: #dc2626; color: #fff; padding: 8px 14px; white-space: nowrap; <?php echo $wafActive ? '' : 'opacity: 0.5; cursor: not-allowed;'; ?>"
                        <?php echo $wafActive ? '' : 'disabled'; ?>><?php echo e(t('admin_email.btn_disable_waf')); ?></button>
                </form>
                <form method="POST" action="admin.php?section=email" style="display: inline; margin: 0;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="email_tab" value="<?php echo e($tabKey); ?>">
                    <input type="hidden" name="waf_action" value="enable_waf">
                    <button type="submit" class="btn btn-sm"
                        style="background: #16a34a; color: #fff; padding: 8px 14px; white-space: nowrap; <?php echo $wafActive ? 'opacity: 0.5; cursor: not-allowed;' : ''; ?>"
                        <?php echo $wafActive ? 'disabled' : ''; ?>><?php echo e(t('admin_email.btn_enable_waf')); ?></button>
                </form>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
};

