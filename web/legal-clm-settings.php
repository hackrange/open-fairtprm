<?php
/**
 * Legal > Contracts > CLM Settings (admins only)
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Microsoft 365: the SharePoint site and library where legal edits Word
 * versions together in Word for the web (ContractSharePoint). The client
 * secret and the certificate's private key are stored encrypted and never
 * shown again. Also the DocuSign and Acrobat Sign connectors. Other CLM
 * switches stay in Admin > Features.
 *
 * POSTs are CSRF-checked and redirect back (post/redirect/get).
 */

require_once __DIR__ . '/includes/pages/legal-clm-settings/adobesign-return.php';
require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$db = Database::getInstance();
$security = Security::getInstance();
$session = Session::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();

$clmCtx = ContractService::ctx();
// Administrators configure the module. The access policy card is also open to the people who manage contracts.
$csAdmin = !empty($clmCtx['admin']);
if (!ContractService::enabled() || !($csAdmin || ContractAccessService::mayConfigure($clmCtx))) {
    http_response_code(403);
    die(e(t('contracts.access_denied')));
}
$isAdmin = $csAdmin;
$isCyberTPRM = $clmCtx['cyber'];
$isProcurement = hasGroup(['procurement', 'legal']);
$isAuditor = hasGroup('auditor');
$isStakeholderGroup = hasGroup('stakeholder');
$isStakeholderOnly = false;
$showOnboarding = true;
$showFairModule = canUseFair();
$showSRSModule = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['ok', 'contracts.cs_saved', ''];
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $flash = ['err', 'contracts.err_csrf', ''];
    } else {
        try {
            $op = (string)($_POST['op'] ?? '');
            if (str_starts_with($op, 'policy_')) {
                $polSvc = new ContractAccessService($db);
                if ($op === 'policy_set') {
                    if (empty($_POST['confirm'])) throw new InvalidArgumentException('contracts.err_pol_ack');
                    $flash = [ 'ok', $polSvc->setPreset($clmCtx, (string)($_POST['preset'] ?? '')) === 'pending' ? 'contracts.pol_saved_pending' : 'contracts.pol_saved_applied', ''];
                } elseif ($op === 'policy_confirm') {
                    $polSvc->confirmPreset($clmCtx);
                    $flash = ['ok', 'contracts.pol_saved_applied', ''];
                } elseif ($op === 'policy_cancel') {
                    $polSvc->cancelPreset($clmCtx);
                    $flash = ['ok', 'contracts.pol_saved_cancelled', ''];
                } elseif ($op === 'policy_hours') {
                    $polSvc->setExceptionalHours($clmCtx, (int)($_POST['hours'] ?? 0));
                    $flash = ['ok', 'contracts.pol_saved_hours', ''];
                } elseif ($op === 'policy_review') {
                    $polSvc->review($clmCtx, (int)($_POST['entry_id'] ?? 0), (string)($_POST['note'] ?? ''));
                    $flash = ['ok', 'contracts.pol_saved_reviewed', ''];
                } else {
                    $flash = ['err', 'contracts.err_generic', ''];
                }
                $session->set('contracts_flash', $flash);
                header('Location: legal-clm-settings.php#policy');
                exit;
            }
            if (str_starts_with($op, 'aprule_')) {
                // Approval rules: the same people who may configure the access policy.
                $aprSvc = new ContractApprovalRouting($db);
                if ($op === 'aprule_add') {
                    $aprSvc->add($clmCtx, $_POST, (new ContractApprovalService($db))->candidates());
                    $flash = ['ok', 'contracts.apr_saved_added', ''];
                } elseif ($op === 'aprule_distinct') {
                    $aprSvc->setDistinct($clmCtx, ($_POST['distinct'] ?? '') === '1');
                    $flash = ['ok', 'contracts.apr_saved_distinct', ''];
                } elseif ($op === 'aprule_toggle' || $op === 'aprule_delete') {
                    $aprSvc->change($clmCtx, (int)($_POST['rule_id'] ?? 0), substr($op, 7));
                    $flash = ['ok', $op === 'aprule_delete' ? 'contracts.apr_saved_deleted' : 'contracts.apr_saved_toggled', ''];
                } else {
                    $flash = ['err', 'contracts.err_generic', ''];
                }
                $session->set('contracts_flash', $flash);
                header('Location: legal-clm-settings.php#approvalRules');
                exit;
            }
            // Everything below is module configuration: administrators only.
            if (!$csAdmin) throw new RuntimeException('contracts.err_denied');
            if ($op === 'save') {
                $errs = ContractSharePoint::saveSettings($db, $_POST);
                if ($errs) {
                    $flash = ['err', $errs[0], ''];
                    $session->set('clm_settings_errors', $errs);
                } else {
                    $cfg = ContractSharePoint::config();
                    Auth::recordEvent($clmCtx['uid'] ?: null, 'clm_m365_settings_saved', 'app_config', null,
                        ['enabled' => $cfg['enabled'], 'tenant' => $cfg['tenant'], 'client_id' => $cfg['client_id'], 'auth' => $cfg['auth'],
                         'site_url' => $cfg['site_url'], 'library' => $cfg['library'], 'folder' => $cfg['folder'], 'link_scope' => $cfg['link_scope'],
                         'secret_changed' => trim((string)($_POST['secret'] ?? '')) !== '', 'key_changed' => trim((string)($_POST['cert_key'] ?? '')) !== '']);
                    if ($cfg['enabled'] === '1') $op = 'test';
                }
            }
            if (str_starts_with($op, 'as_')) require __DIR__ . '/includes/pages/legal-clm-settings/adobesign-actions.php';
            if (str_starts_with($op, 'ds_')) {
                // DocuSign connector (the card is in includes/pages/legal-clm-settings/docusign-card.php).
                if ($op === 'ds_save') {
                    $dsErrs = DocuSignClient::saveSettings($db, $_POST);
                    if ($dsErrs) {
                        $flash = ['err', $dsErrs[0], ''];
                        $session->set('clm_settings_errors', $dsErrs);
                    } else {
                        $dsCfg = DocuSignClient::config();
                        Auth::recordEvent($clmCtx['uid'] ?: null, 'clm_docusign_settings_saved', 'app_config', null,
                            ['enabled' => $dsCfg['enabled'], 'env' => $dsCfg['env'], 'integration_key' => $dsCfg['integration_key'], 'user_id' => $dsCfg['user_id'],
                             'account_id' => $dsCfg['account_id'], 'webhook' => $dsCfg['webhook'],
                             'key_changed' => trim((string)($_POST['private_key'] ?? '')) !== '', 'hmac_changed' => trim((string)($_POST['hmac_key'] ?? '')) !== '']);
                        $flash = ['ok', 'contracts.ds_saved', ''];
                        if ($dsCfg['enabled'] === '1') $op = 'ds_test';
                    }
                }
                if ($op === 'ds_test') {
                    $dsRes = (new DocuSignClient($db))->testConnection();
                    $flash = $dsRes['ok'] ? ['ok', 'contracts.ds_test_ok', ''] : ['err', (string)$dsRes['error'], (string)$dsRes['detail']];
                } elseif ($op === 'ds_clear') {
                    if (empty($_POST['confirm_clear'])) throw new InvalidArgumentException('contracts.cs_err_confirm');
                    DocuSignClient::clearCredentials($db);
                    Auth::recordEvent($clmCtx['uid'] ?: null, 'clm_docusign_credentials_cleared', 'app_config', null, []);
                    $flash = ['ok', 'contracts.ds_cleared', ''];
                } elseif ($op !== 'ds_save') {
                    $flash = ['err', 'contracts.err_generic', ''];
                }
                $session->set('contracts_flash', $flash);
                header('Location: legal-clm-settings.php#docusign');
                exit;
            }
            if ($op === 'renewals') {
                $rsErrs = (new ContractRenewalService($db))->saveSettings($_POST);
                if ($rsErrs) {
                    $flash = ['err', $rsErrs[0], ''];
                } else {
                    Auth::recordEvent($clmCtx['uid'] ?: null, 'clm_renewal_settings_saved', 'app_config', null, ['new' => [
                        'enabled' => !empty($_POST['enabled']), 'alert_days' => (string)($_POST['alert_days'] ?? ''), 'groups' => (array)($_POST['groups'] ?? []),
                        'default_term' => (string)($_POST['default_term'] ?? '')]]);
                    $flash = ['ok', 'contracts.rs_saved', ''];
                }
            } elseif ($op === 'coi') {
                // Who receives the COI expiry emails: roles and/or addresses (none = the contracts' legal owners).
                $coiErrs = (new VendorCoiService($db))->saveNotifySettings($_POST, (int)$user['id']);
                $flash = $coiErrs ? ['err', $coiErrs[0], ''] : ['ok', 'contracts.coi_rs_saved', ''];
            } elseif ($op === 'final') {
                // Final review before signature: required (with a reason to override) or a warning only.
                $frOld = ContractReviewService::finalRequiredSetting();
                $frNew = !empty($_POST['required']);
                $db->query("INSERT INTO app_config (config_key, config_value, description) VALUES ('clm_final_review_required', :v, :d)
                            ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)",
                           [':v' => $frNew ? '1' : '0', ':d' => 'CLM: a passing final review is required before Ready for Signature (reason to override)']);
                getAppConfig('x', null, true);
                Auth::recordEvent($clmCtx['uid'] ?: null, 'clm_final_review_settings_saved', 'app_config', null,
                                  ['old' => ['required' => $frOld], 'new' => ['required' => $frNew]]);
                $flash = ['ok', 'contracts.fr_settings_saved', ''];
            } elseif ($op === 'holidays') {
                $hdN = ContractObligations::saveHolidays($db, is_string($_POST['holidays'] ?? null) ? $_POST['holidays'] : '');
                Auth::recordEvent($clmCtx['uid'] ?: null, 'clm_holidays_saved', 'app_config', null, ['new' => ['days' => $hdN]]);
                $flash = ['ok', 'contracts.ob_hd_saved', ''];
            } elseif ($op === 'test') {
                $res = (new ContractSharePoint($db))->testConnection();
                $flash = $res['ok'] ? ['ok', 'contracts.cs_test_ok', ''] : ['err', (string)$res['error'], (string)$res['detail']];
            } elseif ($op === 'clear') {
                if (empty($_POST['confirm_clear'])) throw new InvalidArgumentException('contracts.cs_err_confirm');
                ContractSharePoint::clearCredentials($db);
                Auth::recordEvent($clmCtx['uid'] ?: null, 'clm_m365_credentials_cleared', 'app_config', null, []);
                $flash = ['ok', 'contracts.cs_cleared', ''];
            } elseif (!in_array($op, ['save', 'renewals', 'final', 'coi', 'holidays'], true)) {
                $flash = ['err', 'contracts.err_generic', ''];
            }
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            if (!str_starts_with($msg, 'contracts.')) { error_log('legal-clm-settings: ' . $msg); $msg = 'contracts.err_generic'; }
            $flash = ['err', $msg, ($e instanceof ContractSharePointException || $e instanceof DocuSignException) ? $e->detail : ''];
        }
    }
    $session->set('contracts_flash', $flash);
    header('Location: legal-clm-settings.php');
    exit;
}

// Off to the Acrobat Sign sign-in page, or back from it (our own state starts with "as-").
if ($csAdmin && $_SERVER['REQUEST_METHOD'] === 'GET' && (isset($_GET['as_connect']) || str_starts_with(is_string($_GET['state'] ?? null) ? $_GET['state'] : '', 'as-'))) {
    require __DIR__ . '/includes/pages/legal-clm-settings/adobesign-actions.php';
}
// Back from DocuSign's consent page: test the connection at once and show the result on the DocuSign card. The
// code DocuSign appends is not used (the connector signs in with its key) and is dropped from the address.
if ($csAdmin && $_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['state'] ?? '') === DocuSignClient::CONSENT_STATE && (isset($_GET['code']) || isset($_GET['error']))) {
    $flash = ['err', 'contracts.ds_err_consent', ''];
    if (!isset($_GET['error']) && DocuSignClient::ready()) {
        try {
            $dsRes = (new DocuSignClient($db))->testConnection();
            $flash = $dsRes['ok'] ? ['ok', 'contracts.ds_test_ok', ''] : ['err', (string)$dsRes['error'], (string)$dsRes['detail']];
        } catch (Throwable $e) {
            error_log('legal-clm-settings consent return: ' . $e->getMessage());
        }
    }
    $session->set('contracts_flash', $flash);
    header('Location: legal-clm-settings.php#docusign');
    exit;
}

$csFlash = $session->get('contracts_flash');
if ($csFlash) $session->set('contracts_flash', null);
$csErrs = (array)$session->get('clm_settings_errors');
if ($csErrs) $session->set('clm_settings_errors', null);
$cs = ContractSharePoint::config();
$csReady = ContractSharePoint::ready($cs);
$csCheck = json_decode($cs['check_result'], true);
$rsSvc = new ContractRenewalService($db);
$rsGroups = $db->fetchAll("SELECT group_name, display_name FROM acl_groups WHERE is_active = 1 ORDER BY display_name, group_name");
$rsChosen = $rsSvc->notifyGroups();
$csrfToken = $security->generateCSRFToken();

function csMsg(string $key, string $detail): string
{
    if ($key === 'contracts.m365_err_no_library') return t($key, $detail);
    return t($key) . ($detail !== '' ? ' (' . $detail . ')' : '');
}
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="<?php echo e(currentLanguage()); ?>">
<head>
    <title><?php echo e(t('contracts.cs_heading')); ?> - <?php echo e(t('contracts.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php include __DIR__ . '/includes/partials/legal_page_styles.php'; ?>
    <style>
        .clm-back { font-size:13px; color:#6b7280; text-decoration:none; }
        .clm-note { font-size:13px; color:#6b7280; margin: -6px 0 16px; }
        .clm-pill { display:inline-block; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:600; white-space:nowrap; background:#f3f4f6; color:#374151; }
        .clm-risk-high { background:#fee2e2; color:#991b1b; }
        .clm-risk-medium { background:#fef3c7; color:#92400e; }
        .clm-risk-low { background:#f3f4f6; color:#4b5563; }
        .pb-item { background:#fff; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,.1); padding:12px 18px; margin-bottom:10px; }
        .pb-item summary { cursor:pointer; display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
        .pb-item summary strong { font-size:14px; color:#111827; }
        .pb-item.inactive summary strong { color:#9ca3af; text-decoration:line-through; }
        .pb-pos { font-size:13px; color:#374151; margin:8px 0 0; display:grid; grid-template-columns: 110px 1fr; gap:4px 12px; }
        .pb-pos dt { font-weight:600; color:#6b7280; }
        .pb-pos dd { margin:0; }
        .clm-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:12px 18px; margin-top:14px; }
        .clm-grid label, .pb-label { display:block; font-size:12px; font-weight:600; color:#555; margin-bottom:4px; }
        .clm-grid input, .clm-grid select, .clm-grid textarea { width:100%; padding:7px 9px; border:1px solid #d1d5db; border-radius:6px; font-size:13px; }
        .clm-grid .wide { grid-column: 1 / -1; }
        .pb-types { display:flex; flex-wrap:wrap; gap:4px 14px; }
        .pb-types label { font-weight:400; font-size:13px; display:flex; gap:5px; align-items:center; margin:0; }
        .pb-types input { width:auto; }
        .pb-delete { margin-top:12px; padding-top:10px; border-top:1px dashed #e5e7eb; display:flex; gap:10px; align-items:center; font-size:12px; color:#6b7280; }
        .clm-btn { background: var(--theme-button-color); color:#fff; border:0; border-radius:6px; padding:8px 16px; font-size:13px; cursor:pointer; }
        .clm-btn-danger { background:#b91c1c; padding:5px 12px; font-size:12px; }
        .clm-small { font-size:12px; color:#6b7280; }
        .clm-banner { padding:10px 14px; border-radius:6px; margin-bottom:16px; font-size:13px; border:1px solid; }
        .clm-banner-ok { background:#ecfdf5; border-color:#a7f3d0; color:#065f46; }
        .clm-banner-err { background:#fef2f2; border-color:#fecaca; color:#991b1b; }
        .cs-card { background:#fff; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,.1); padding:16px 20px; margin-bottom:16px; }
        .cs-card h2 { font-size:16px; margin:0 0 6px; }
        .cs-card h3 { font-size:14px; margin:14px 0 4px; }
        .clm-grid + .clm-btn { margin-top:14px; }
        .cs-radio { display:flex; gap:18px; font-size:13px; }
        .cs-radio label { font-weight:400; display:flex; gap:6px; align-items:center; }
        .cs-radio input { width:auto; }
        .cs-status { display:flex; gap:10px; align-items:center; flex-wrap:wrap; font-size:13px; margin:6px 0 10px; }
        .cs-on { background:#dcfce7; color:#166534; }
        .cs-off { background:#f3f4f6; color:#4b5563; }
        .cs-bad { background:#fee2e2; color:#991b1b; }
        .cs-steps { font-size:13px; color:#374151; }
        .cs-steps li { margin-bottom:6px; }
        .cs-steps code { font-size:12px; background:#f3f4f6; padding:1px 4px; border-radius:4px; word-break:break-all; }
        .clm-btn-outline { background:#fff; color:var(--theme-button-color); border:1px solid var(--theme-button-color); }
    </style>
</head>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?>
                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                <?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <?php $currentPage = 'legal_contracts'; include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <main class="main-content">
                <a class="clm-back" href="legal-contracts.php">&larr; <?php echo e(t('contracts.back')); ?></a>
                <div class="page-header-row">
                    <h1 class="page-title"><?php echo e(t('contracts.cs_heading')); ?></h1>
                </div>
                <p class="clm-note"><?php echo e(t('contracts.cs_intro')); ?> <a href="admin.php?section=features"><?php echo e(t('contracts.cs_features_link')); ?></a></p>

                <?php if (is_array($csFlash)): ?>
                <div class="clm-banner <?php echo $csFlash[0] === 'ok' ? 'clm-banner-ok' : 'clm-banner-err'; ?>" id="csFlash" role="status"><?php echo e(csMsg((string)$csFlash[1], (string)($csFlash[2] ?? ''))); ?>
                    <?php foreach (array_slice($csErrs, 1) as $ce): ?><div><?php echo e(t((string)$ce)); ?></div><?php endforeach; ?></div>
                <?php endif; ?>

<?php require __DIR__ . '/includes/pages/legal-clm-settings/policy-card.php'; ?>
<?php require __DIR__ . '/includes/pages/legal-clm-settings/approval-rules-card.php'; ?>

                <?php if ($csAdmin): ?>
                <section class="cs-card" id="renewalSettings">
                    <h2><?php echo e(t('contracts.rs_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.rs_intro')); ?></p>
                    <form method="post" action="legal-clm-settings.php" id="rsForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="renewals">
                        <label style="display:flex; gap:8px; align-items:center; margin:8px 0;"><input type="checkbox" name="enabled" value="1"<?php echo $rsSvc->alertsEnabled() ? ' checked' : ''; ?>> <?php echo e(t('contracts.rs_enabled')); ?></label>
                        <label for="rs_days"><?php echo e(t('contracts.rs_days')); ?></label>
                        <input id="rs_days" name="alert_days" maxlength="60" value="<?php echo e(implode(',', $rsSvc->alertDays())); ?>">
                        <p class="clm-small" style="margin:2px 0 10px;"><?php echo e(t('contracts.rs_days_help')); ?></p>
                        <fieldset style="border:0; padding:0; margin:0 0 10px;"><legend style="font-size:13px; font-weight:500;"><?php echo e(t('contracts.rs_groups')); ?></legend>
                            <?php foreach ($rsGroups as $rg): ?>
                            <label style="display:inline-flex; gap:6px; align-items:center; margin:4px 14px 0 0; font-size:13px;"><input type="checkbox" name="groups[]" value="<?php echo e($rg['group_name']); ?>"<?php echo in_array($rg['group_name'], $rsChosen, true) ? ' checked' : ''; ?>> <?php echo e($rg['display_name'] ?: $rg['group_name']); ?></label>
                            <?php endforeach; ?>
                            <p class="clm-small" style="margin:4px 0 0;"><?php echo e(t('contracts.rs_groups_help')); ?></p>
                        </fieldset>
                        <label for="rs_term"><?php echo e(t('contracts.rs_term')); ?></label>
                        <input id="rs_term" name="default_term" type="number" min="1" max="120" value="<?php echo (int)$rsSvc->defaultTermMonths(); ?>">
                        <div style="margin-top:12px;"><button type="submit" class="clm-btn"><?php echo e(t('contracts.save')); ?></button></div>
                    </form>
                </section>

<?php require __DIR__ . '/includes/pages/legal-clm-settings/coi-card.php'; ?>
<?php if ($csAdmin) require __DIR__ . '/includes/pages/legal-clm-settings/holidays-card.php'; ?>

                <section class="cs-card" id="finalSettings">
                    <h2><?php echo e(t('contracts.fr_settings_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.fr_settings_intro')); ?></p>
                    <form method="post" action="legal-clm-settings.php" id="frSettingsForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="final">
                        <label style="display:flex; gap:8px; align-items:center; margin:8px 0;"><input type="checkbox" name="required" value="1" id="frRequired"<?php echo ContractReviewService::finalRequiredSetting() ? ' checked' : ''; ?>> <?php echo e(t('contracts.fr_settings_required')); ?></label>
                        <p class="clm-small" style="margin:2px 0 10px;"><?php echo e(t('contracts.fr_settings_help')); ?></p>
                        <button type="submit" class="clm-btn"><?php echo e(t('contracts.save')); ?></button>
                    </form>
                </section>

                <section class="cs-card" id="m365">
                    <h2><?php echo e(t('contracts.cs_m365_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.cs_m365_intro')); ?></p>
                    <div class="cs-status" id="m365Status">
                        <?php if ($csReady): ?>
                        <span class="clm-pill cs-on"><?php echo e(t('contracts.cs_connected')); ?></span>
                        <span><?php echo e(t('contracts.cs_connected_to', $cs['site_name'] ?: $cs['site_url'], $cs['library'], $cs['folder'])); ?></span>
                        <?php elseif ($cs['enabled'] === '1'): ?>
                        <span class="clm-pill cs-bad"><?php echo e(t('contracts.cs_not_connected')); ?></span>
                        <?php if (is_array($csCheck) && empty($csCheck['ok'])): ?><span><?php echo e(csMsg((string)($csCheck['error'] ?? 'contracts.err_generic'), (string)($csCheck['detail'] ?? ''))); ?></span><?php endif; ?>
                        <?php else: ?>
                        <span class="clm-pill cs-off"><?php echo e(t('contracts.cs_off')); ?></span>
                        <?php endif; ?>
                        <?php if ($cs['checked_at'] !== ''): ?><span class="clm-small"><?php echo e(t('contracts.cs_checked', ContractService::localTime($cs['checked_at']))); ?></span><?php endif; ?>
                    </div>

                    <form method="post" action="legal-clm-settings.php" id="m365Form" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="save">
                        <div class="clm-grid">
                            <div class="wide"><label style="display:flex; gap:6px; align-items:center; font-weight:500;"><input type="checkbox" name="enabled" value="1" style="width:auto;"<?php echo $cs['enabled'] === '1' ? ' checked' : ''; ?>> <?php echo e(t('contracts.cs_f_enabled')); ?></label></div>
                            <div><label for="csTenant"><?php echo e(t('contracts.cs_f_tenant')); ?></label>
                                <input id="csTenant" name="tenant" maxlength="120" value="<?php echo e($cs['tenant']); ?>" placeholder="00000000-0000-0000-0000-000000000000"></div>
                            <div><label for="csClient"><?php echo e(t('contracts.cs_f_client')); ?></label>
                                <input id="csClient" name="client_id" maxlength="36" value="<?php echo e($cs['client_id']); ?>" placeholder="00000000-0000-0000-0000-000000000000"></div>
                            <div class="wide"><span class="pb-label"><?php echo e(t('contracts.cs_f_auth')); ?></span>
                                <div class="cs-radio">
                                    <label><input type="radio" name="auth" value="certificate"<?php echo $cs['auth'] === 'certificate' ? ' checked' : ''; ?>> <?php echo e(t('contracts.cs_auth_cert')); ?></label>
                                    <label><input type="radio" name="auth" value="secret"<?php echo $cs['auth'] !== 'certificate' ? ' checked' : ''; ?>> <?php echo e(t('contracts.cs_auth_secret')); ?></label>
                                </div>
                                <div class="clm-small"><?php echo e(t('contracts.cs_auth_help')); ?></div></div>
                            <div class="wide"><label for="csCertPem"><?php echo e(t('contracts.cs_f_cert')); ?></label>
                                <textarea id="csCertPem" name="cert_pem" rows="3" style="font-family:monospace; font-size:11px;" placeholder="<?php echo e($cs['cert_pem'] !== '' ? t('contracts.cs_saved_keep') : '-----BEGIN CERTIFICATE-----'); ?>"></textarea>
                                <?php if ($cs['cert_pem'] !== '' && ($th = ContractSharePoint::certThumb($cs['cert_pem']))): ?><div class="clm-small" id="csThumb"><?php echo e(t('contracts.cs_thumb', strtoupper(bin2hex($th)))); ?></div><?php endif; ?></div>
                            <div class="wide"><label for="csCertKey"><?php echo e(t('contracts.cs_f_key')); ?></label>
                                <textarea id="csCertKey" name="cert_key" rows="3" style="font-family:monospace; font-size:11px;" placeholder="<?php echo e($cs['cert_key'] !== '' ? t('contracts.cs_saved_keep') : '-----BEGIN PRIVATE KEY-----'); ?>"></textarea>
                                <div class="clm-small"><?php echo e(t('contracts.cs_secret_help')); ?></div></div>
                            <div class="wide"><label for="csSecret"><?php echo e(t('contracts.cs_f_secret')); ?></label>
                                <input id="csSecret" name="secret" type="password" autocomplete="new-password" maxlength="200" placeholder="<?php echo e($cs['secret'] !== '' ? t('contracts.cs_saved_keep') : ''); ?>"></div>
                            <div class="wide"><label for="csSite"><?php echo e(t('contracts.cs_f_site')); ?></label>
                                <input id="csSite" name="site_url" maxlength="300" value="<?php echo e($cs['site_url']); ?>" placeholder="https://contoso.sharepoint.com/sites/Legal">
                                <div class="clm-small"><?php echo e(t('contracts.cs_site_help')); ?></div></div>
                            <div><label for="csLib"><?php echo e(t('contracts.cs_f_library')); ?></label>
                                <input id="csLib" name="library" maxlength="120" value="<?php echo e($cs['library']); ?>"></div>
                            <div><label for="csFolder"><?php echo e(t('contracts.cs_f_folder')); ?></label>
                                <input id="csFolder" name="folder" maxlength="200" value="<?php echo e($cs['folder']); ?>"></div>
                            <div class="wide"><span class="pb-label"><?php echo e(t('contracts.cs_f_link')); ?></span>
                                <div class="cs-radio">
                                    <label><input type="radio" name="link_scope" value="site"<?php echo $cs['link_scope'] !== 'organization' ? ' checked' : ''; ?>> <?php echo e(t('contracts.cs_link_site')); ?></label>
                                    <label><input type="radio" name="link_scope" value="organization"<?php echo $cs['link_scope'] === 'organization' ? ' checked' : ''; ?>> <?php echo e(t('contracts.cs_link_org')); ?></label>
                                </div></div>
                        </div>
                        <div style="margin-top:14px; display:flex; gap:10px;">
                            <button type="submit" class="clm-btn"><?php echo e(t('contracts.cs_save')); ?></button>
                        </div>
                    </form>
                    <?php if ($cs['tenant'] !== '' && $cs['site_url'] !== ''): ?>
                    <form method="post" action="legal-clm-settings.php" id="m365Test" style="margin-top:10px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="test">
                        <button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.cs_test')); ?></button>
                    </form>
                    <?php endif; ?>
                    <?php if ($cs['secret'] !== '' || $cs['cert_key'] !== ''): ?>
                    <form method="post" action="legal-clm-settings.php" class="pb-delete" id="m365Clear">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="clear">
                        <label><input type="checkbox" name="confirm_clear" value="1" required> <?php echo e(t('contracts.cs_confirm_clear')); ?></label>
                        <button type="submit" class="clm-btn clm-btn-danger"><?php echo e(t('contracts.cs_clear')); ?></button>
                    </form>
                    <?php endif; ?>
                </section>

                <details class="cs-card" id="m365Steps">
                    <summary><strong><?php echo e(t('contracts.cs_steps_heading')); ?></strong></summary>
                    <ol class="cs-steps">
                        <li><?php echo e(t('contracts.cs_step1')); ?></li>
                        <li><?php echo e(t('contracts.cs_step2')); ?></li>
                        <li><?php echo e(t('contracts.cs_step3')); ?><br><code>Grant-PnPAzureADAppSitePermission -AppId &lt;client-id&gt; -DisplayName "FairTPRM CLM" -Site &lt;site-url&gt; -Permissions Write</code></li>
                        <li><?php echo e(t('contracts.cs_step4')); ?></li>
                        <li><?php echo e(t('contracts.cs_step5')); ?><br><code>login.microsoftonline.com</code> <code>graph.microsoft.com</code> <code>*.sharepoint.com</code></li>
                        <li><?php echo e(t('contracts.cs_step6')); ?></li>
                    </ol>
                </details>
<?php require __DIR__ . '/includes/pages/legal-clm-settings/docusign-card.php'; ?>
<?php require __DIR__ . '/includes/pages/legal-clm-settings/adobesign-card.php'; ?>
                <?php endif; ?>
            </main>
        </div>
<?php require __DIR__ . '/includes/partials/page_footer.php'; ?>
    </div>
    <script src="app/js/people-picker.js?v=1" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
