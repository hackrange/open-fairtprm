<?php
/**
 * Grip SaaS App - Affected Users drill-down.
 *
 * Opened from the Shadow SaaS module list (the user-count on a Grip-sourced row
 * links here) and from a Grip breach entry on breach-alerts.php. Lists the users
 * Grip observed for a SaaS application - the people potentially impacted by a
 * breach - from the shadow_saas_grip_app_users snapshot. In Live mode an empty
 * snapshot is lazily populated from Grip on first view; in Local (Hydrated/cached)
 * mode the page serves EXCLUSIVELY from the database and shows nothing when the
 * snapshot is empty (it waits for the next sync - no per-view API calls).
 *
 * Same view access as breach alerts (admin / cyber_tprm / auditor). Admins and
 * Cyber TPRM can also send Grip justification requests ("why do you use this
 * app?") to selected users by Email, Slack or Microsoft Teams; the latest request
 * per user is shown in the Justification column. Auditors stay read-only.
 * Param: ?id=<grip SaaS application id>. Large lists are paginated (100/500/1000).
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */

require_once 'includes/init.php';
requireAuth();
require_once __DIR__ . '/includes/classes/Pagination.php';
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$auth    = Auth::getInstance();
$user    = $auth->getUser();
$session = Session::getInstance();
$db      = Database::getInstance();
$theme   = getUserTheme();

$isAdmin     = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberTPRM = hasGroup('cyber_tprm');
$isAuditor   = hasGroup('auditor');
if (!$isAdmin && !$isCyberTPRM && !$isAuditor) {
    http_response_code(403);
    die(t('breach-alerts.access_denied'));
}

// The Grip SaaS application id. Named "id" so Pagination::buildPageUrl (which
// whitelists query keys) preserves it across page links.
$gripId = (string)($_GET['id'] ?? '');
if (!preg_match('/^[A-Za-z0-9._-]{1,64}$/', $gripId)) {
    http_response_code(400);
    die(t('grip-saas-users.invalid_app_id'));
}

// App context - vendor name / domain / user count. The Shadow SaaS list row the
// user clicked from is the authoritative source (vendor_name / vendor_domain);
// fall back to the Grip apps mirror if this id isn't in shadow_saas.
$appName     = '';
$appDomain   = '';
$appUsers    = null;
$ssRow = $db->fetchOne(
    "SELECT vendor_name, vendor_domain, number_of_users FROM shadow_saas WHERE grip_id = :g LIMIT 1",
    [':g' => $gripId]
);
if ($ssRow) {
    $appName   = (string)($ssRow['vendor_name'] ?? '');
    $appDomain = (string)($ssRow['vendor_domain'] ?? '');
    $appUsers  = $ssRow['number_of_users'] ?? null;
}
if ($appName === '' || $appDomain === '') {
    $mirror = $db->fetchOne(
        "SELECT name, domain, number_of_users FROM shadow_saas_grip_apps WHERE grip_id = :g",
        [':g' => $gripId]
    );
    if ($mirror) {
        if ($appName === '')   $appName   = (string)($mirror['name'] ?? '');
        if ($appDomain === '') $appDomain = (string)($mirror['domain'] ?? '');
        if ($appUsers === null) $appUsers = $mirror['number_of_users'] ?? null;
    }
}
// Onboarded vendors are excluded from the Shadow SaaS tables, so resolve the
// name/domain from the vendor record whose curated Grip telemetry carries this
// app id (grip_app_data JSON, stamped during sync). json_encode emits the key
// without spaces, so a LIKE on "grip_id":"<id>" is an exact, safe match.
if ($appName === '' || $appDomain === '') {
    $vr = $db->fetchOne(
        "SELECT vendor_name, vendor_domain, grip_app_data FROM vendor_onboarding_requests
         WHERE grip_app_data LIKE :pat AND status != 'inactive' ORDER BY id LIMIT 1",
        [':pat' => '%"grip_id":"' . $gripId . '"%']
    );
    if ($vr) {
        if ($appName === '')   $appName   = trim((string)($vr['vendor_name'] ?? ''));
        if ($appDomain === '') $appDomain = trim((string)($vr['vendor_domain'] ?? ''));
        if ($appUsers === null && !empty($vr['grip_app_data'])) {
            $gad = json_decode($vr['grip_app_data'], true);
            if (is_array($gad) && isset($gad['number_of_users'])) $appUsers = (int)$gad['number_of_users'];
        }
    }
}
// Last resort: a breach alert linked to this app (e.g. a vendor breach enriched
// with Grip telemetry) carries the entity name + domain even when the app isn't
// in the Shadow SaaS tables.
if ($appName === '' || $appDomain === '') {
    $br = $db->fetchOne(
        "SELECT affected_entity, affected_domain, impacted_user_count FROM cyber_breach_alerts WHERE grip_saas_id = :g AND affected_entity IS NOT NULL ORDER BY id LIMIT 1",
        [':g' => $gripId]
    );
    if ($br) {
        if ($appName === '')   $appName   = trim((string)($br['affected_entity'] ?? ''));
        if ($appDomain === '') $appDomain = trim((string)($br['affected_domain'] ?? ''));
        if ($appUsers === null && isset($br['impacted_user_count'])) $appUsers = $br['impacted_user_count'];
    }
}
// (Final live-API fallback + gripId default happen below, once GripService is up.)

// Pagination - 100/500/1000 per page for large datasets.
$validSort = ['full_name', 'mail', 'organizational_unit', 'manager_email', 'first_event_time', 'latest_event_time', 'last_usage'];
$params = Pagination::getParams([
    'per_page'           => 100,
    'per_page_options'   => [100, 500, 1000],
    'sort_column'        => 'full_name',
    'sort_dir'           => 'ASC',
    'valid_sort_columns' => $validSort,
]);
$sortCol = in_array($params['sort_column'], $validSort, true) ? $params['sort_column'] : 'full_name';
$sortDir = $params['sort_dir'] === 'DESC' ? 'DESC' : 'ASC';
// A sort (?sort=) or an SSO filter (?filter=) narrows/orders across the whole
// roster, so those views read from the local snapshot. The unfiltered, unsorted
// default view serves a single page straight from Grip (fast).
$sortActive = isset($_GET['sort']);
$authFilter = (string)($_GET['filter'] ?? '');     // '', 'sso', 'nosso', 'saml', 'credentials'
if (!in_array($authFilter, ['sso', 'nosso', 'saml', 'credentials'], true)) $authFilter = '';
$authWhere  = '';
$authParams = [':g' => $gripId];
if ($authFilter === 'sso')             { $authWhere = ' AND sso = 1'; }
elseif ($authFilter === 'nosso')       { $authWhere = ' AND (sso = 0 OR sso IS NULL)'; }
elseif ($authFilter === 'saml')        { $authWhere = ' AND authentication_type LIKE :auth'; $authParams[':auth'] = 'SAML%'; }
elseif ($authFilter === 'credentials') { $authWhere = ' AND authentication_type = :auth'; $authParams[':auth'] = 'Credentials'; }
// Free-text search over the PII columns (first or last name, or email address).
// Those columns are encrypted at rest with a random IV, so the match cannot run
// in SQL; like sorting, a search forces the snapshot path so we can filter the
// decrypted rows in PHP. Bounded to 128 chars.
$search = trim((string)($_GET['q'] ?? ''));
if (mb_strlen($search) > 128) $search = mb_substr($search, 0, 128);
$needsSnapshot = $sortActive || $authFilter !== '' || $search !== '';

require_once CLASSES_PATH . '/GripService.php';
$grip = new GripService();
$gripReady = $grip->isConfigured();
// Data-source mode. In 'local' (Hydrated/cached) mode the page reads EXCLUSIVELY
// from the hydrated DB snapshot - no per-view live API calls at all. If the
// snapshot is empty (e.g. after a Truncate), nothing is shown until the next sync
// repopulates it. Every live API call below (app detail, fast page fetch, and the
// read-through snapshot build) is gated on $useLive, so none of them fire in Local
// mode - that is what keeps "serve from the database only" actually true.
$useLive = $gripReady && !$grip->useLocalData();

// Final fallback: ask Grip directly for the app's name/domain. Covers apps that
// aren't in any local table (e.g. an onboarded vendor's app excluded from the
// Shadow SaaS mirror, with no linked breach). Only when still unresolved.
if (($appName === '' || $appDomain === '') && $useLive) {
    $detail = $grip->getAppDetail($gripId);
    if (is_array($detail)) {
        if ($appName === '' && !empty($detail['name'])) $appName = (string)$detail['name'];
        if ($appDomain === '' && !empty($detail['url'])) $appDomain = (string)GripService::extractDomain($detail['url']);
        if ($appUsers === null && isset($detail['gripData']['numberOfUsers'])) $appUsers = (int)$detail['gripData']['numberOfUsers'];
    }
}
if ($appName === '') $appName = $gripId;

// ---- Justification requests -------------------------------------------------
// A write into the customer's Grip tenant that messages real people, so: admin or
// Cyber TPRM only (never auditors), CSRF-checked, Grip enabled, and every user id
// re-checked server-side against this app's roster (the checkboxes are only a UI
// hint). At most 50 users per request.
$canJustify = ($isAdmin || $isCyberTPRM) && $grip->isEnabled() && GripService::isGripUuid($gripId);
// With the FairTPRM request method (Admin > Shadow SaaS) the same selection
// sends FairTPRM's own request email instead of Grip's justification, so it
// needs the roster but not a Grip write.
require_once CLASSES_PATH . '/ShadowSaasRequestService.php';
$ssrFairTprm = ShadowSaasRequestService::usesFairTprm();
if ($ssrFairTprm) $canJustify = ($isAdmin || $isCyberTPRM) && GripService::isGripUuid($gripId);
$security   = Security::getInstance();
$justifyMsg = null;
$justifyErr = null;
require __DIR__ . '/includes/pages/grip-saas-users/actions.php';
require __DIR__ . '/includes/pages/grip-saas-users/data.php';

require __DIR__ . '/includes/pages/grip-saas-users/helpers.php';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($appName); ?> - <?php echo e(t('grip-saas-users.affected_users')); ?> - <?php echo e($theme['system_title'] ?? 'FairTPRM'); ?></title>
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php require __DIR__ . '/includes/pages/grip-saas-users/view/styles.php'; ?>
</head>
<body>
    <div class="page">
        <div class="top-bar">
            <div class="user-menu">
                <span style="font-size: 13px; color: #666;"><?php echo e($user['full_name'] ?? ($user['email'] ?? '')); ?></span>
                <?php if ($isAdmin): ?><a href="admin.php"><?php echo e(t('chrome.admin')); ?></a><?php endif; ?>
                <a href="shadow-saas.php"><?php echo e(t('chrome.dashboard') ?: 'Shadow SaaS'); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <?php $currentPage = 'shadow_saas'; include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <main class="main-content">
                <!-- Page Header: Vendor name + domain -->
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 22px; flex-wrap: wrap; gap: 15px;">
                    <div class="app-head">
                        <div class="app-logo"><?php echo e(gsuInitials($appName, $appDomain)); ?></div>
                        <div>
                            <h1 class="page-title" style="margin: 0;"><?php echo e($appName); ?><span class="grip-tag">Grip</span></h1>
                            <p class="app-meta" style="margin: 4px 0 0;">
                                <?php if ($appDomain !== ''): ?>
                                    <a href="https://<?php echo e($appDomain); ?>" target="_blank" rel="noopener"><?php echo e($appDomain); ?></a>
                                    &middot;
                                <?php endif; ?>
                                <?php if ($search !== '' || $authFilter !== ''): ?><?php echo number_format($total); ?> <?php echo e($total === 1 ? t('grip-saas-users.matching_user_one') : t('grip-saas-users.matching_user_many')); ?><?php else: ?><?php echo number_format($total); ?> <?php echo e($total === 1 ? t('grip-saas-users.user_observed_one') : t('grip-saas-users.user_observed_many')); ?><?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <a href="shadow-saas.php" style="background: #6b7280; color: white; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 13px;">&larr; <?php echo e(t('grip-saas-users.back_to_shadow_saas')); ?></a>
                    </div>
                </div>

                <p style="color:#6b7280;font-size:13px;margin:-8px 0 18px;"><?php echo e(t('grip-saas-users.page_intro')); ?></p>

                <?php $filterOpts = ['' => t('grip-saas-users.filter_all'), 'sso' => 'SSO', 'nosso' => t('grip-saas-users.no_sso'), 'saml' => 'SAML 2.0', 'credentials' => t('grip-saas-users.filter_credentials')]; ?>
                <!-- Authentication filters (left) and name/email search (right) share one
                     row to save vertical space; they stack when the viewport is narrow. -->
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px 20px;flex-wrap:wrap;margin-bottom:16px;">
                    <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                        <span style="font-size:11px;color:#6b7280;text-transform:uppercase;letter-spacing:.05em;font-weight:600;margin-right:4px;"><?php echo e(t('grip-saas-users.authentication_label')); ?></span>
                        <?php foreach ($filterOpts as $fk => $fl):
                            $fActive = ($authFilter === $fk);
                            $fq = ['id' => $gripId, 'per_page' => (int)$params['per_page']];
                            if ($fk !== '') $fq['filter'] = $fk;
                            if ($search !== '') $fq['q'] = $search;
                        ?>
                        <a href="?<?php echo e(http_build_query($fq)); ?>" style="font-size:13px;padding:5px 12px;border-radius:6px;text-decoration:none;border:1px solid #e5e7eb;<?php echo $fActive ? 'background:var(--theme-button-color);color:#fff;border-color:var(--theme-button-color);font-weight:600;' : 'background:#fff;color:#374151;'; ?>"><?php echo e($fl); ?></a>
                        <?php endforeach; ?>
                    </div>

                    <!-- Search by first/last name or email address. Submits as ?q=; keeps
                         the active auth filter and page size but resets to page 1. -->
                    <form method="get" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                        <input type="hidden" name="id" value="<?php echo e($gripId); ?>">
                        <?php if ($authFilter !== ''): ?><input type="hidden" name="filter" value="<?php echo e($authFilter); ?>"><?php endif; ?>
                        <input type="hidden" name="per_page" value="<?php echo (int)$params['per_page']; ?>">
                        <input type="search" name="q" value="<?php echo e($search); ?>" placeholder="<?php echo e(t('grip-saas-users.search_placeholder')); ?>" autocomplete="off" style="width:240px;max-width:100%;padding:8px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:14px;">
                        <button type="submit" style="background:var(--theme-button-color);color:#fff;border:none;padding:8px 16px;border-radius:6px;font-size:13px;cursor:pointer;"><?php echo e(t('grip-saas-users.search_button')); ?></button>
                        <?php if ($search !== ''): ?><a href="?<?php echo e(http_build_query(array_filter(['id' => $gripId, 'per_page' => (int)$params['per_page'], 'filter' => $authFilter]))); ?>" style="font-size:13px;color:#6b7280;text-decoration:none;padding:8px 4px;"><?php echo e(t('grip-saas-users.clear')); ?></a><?php endif; ?>
                    </form>
                </div>

                <?php if ($justifyMsg): ?><div class="gsu-flash gsu-flash-ok"><?php echo e($justifyMsg); ?></div><?php endif; ?>
                <?php if ($justifyErr): ?><div class="gsu-flash gsu-flash-err"><?php echo e($justifyErr); ?></div><?php endif; ?>

                <?php if (empty($users) && ($search !== '' || $authFilter !== '')): ?>
                    <div class="empty-state">
                        <h3><?php echo e(t('grip-saas-users.no_matching_users')); ?></h3>
                        <div><?php echo e(t('grip-saas-users.no_users_match_prefix')); ?> <?php
                            if ($search !== '' && $authFilter !== '') echo e(t('grip-saas-users.match_search_and_filter'));
                            elseif ($search !== '') echo e(t('grip-saas-users.match_search')) . ' "' . e($search) . '"';
                            else echo e(t('grip-saas-users.match_filter'));
                        ?> <?php echo e(t('grip-saas-users.no_users_match_suffix')); ?></div>
                    </div>
                <?php elseif (empty($users)): ?>
                    <div class="empty-state">
                        <h3><?php echo e(t('grip-saas-users.no_users_available')); ?></h3>
                        <div><?php echo t('grip-saas-users.no_roster_body'); ?></div>
                    </div>
                <?php else: ?>
                    <?php Pagination::renderControls($pg, 'users', [100, 500, 1000]); ?>
                    <?php if ($canJustify): ?>
                    <form method="post" id="justifyForm">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <?php if ($ssrFairTprm): ?>
                    <input type="hidden" name="action" value="send_fairtprm_request">
                    <div class="gsu-justify-bar">
                        <span><?php echo e(t('grip-saas-users.ssr_intro')); ?></span>
                        <input type="text" name="message" maxlength="2000" placeholder="<?php echo e(t('grip-saas-users.ssr_message_placeholder')); ?>" aria-label="<?php echo e(t('shadow-saas-requests.message')); ?>" style="padding:6px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;min-width:240px;flex:1;">
                        <button type="submit" id="justifyBtn" data-confirm="<?php echo e(t('grip-saas-users.ssr_confirm')); ?>"><?php echo e(t('grip-saas-users.ssr_button')); ?></button>
                        <a class="gsu-sub" href="shadow-saas-requests.php" style="color:var(--theme-button-color);"><?php echo e(t('grip-saas-users.ssr_view_requests')); ?></a>
                    </div>
                    <?php else: ?>
                    <input type="hidden" name="action" value="send_justification">
                    <div class="gsu-justify-bar">
                        <span><?php echo e(t('grip-saas-users.justify_intro')); ?></span>
                        <label for="justifyPlatform"><?php echo e(t('grip-saas-users.justify_via')); ?></label>
                        <select name="platform" id="justifyPlatform">
                            <?php foreach (GripService::JUSTIFICATION_PLATFORMS as $jp): ?>
                            <option value="<?php echo e($jp); ?>"><?php echo e($jp); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" id="justifyBtn" data-confirm="<?php echo e(t('grip-saas-users.justify_confirm')); ?>"><?php echo e(t('grip-saas-users.justify_button')); ?></button>
                        <span class="gsu-sub"><?php echo e(t('grip-saas-users.justify_channel_help')); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                    <div style="overflow-x:auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <?php if ($canJustify): ?><th style="width:36px;"><input type="checkbox" id="justifyAll" aria-label="<?php echo e(t('grip-saas-users.justify_select_all')); ?>"></th><?php endif; ?>
                                <?php
                                    $pp = (int)$params['per_page'];
                                    echo gsuSortHeader(t('grip-saas-users.col_user'), 'full_name', $gripId, $sortCol, $sortDir, $pp, $authFilter, $search);
                                    echo gsuSortHeader(t('grip-saas-users.col_org_unit'), 'organizational_unit', $gripId, $sortCol, $sortDir, $pp, $authFilter, $search);
                                    echo gsuSortHeader(t('grip-saas-users.col_manager'), 'manager_email', $gripId, $sortCol, $sortDir, $pp, $authFilter, $search);
                                ?>
                                <th><?php echo e(t('grip-saas-users.col_auth')); ?></th>
                                <th>SSO</th>
                                <?php
                                    echo gsuSortHeader(t('grip-saas-users.col_first_event'), 'first_event_time', $gripId, $sortCol, $sortDir, $pp, $authFilter, $search);
                                    echo gsuSortHeader(t('grip-saas-users.col_latest_event'), 'latest_event_time', $gripId, $sortCol, $sortDir, $pp, $authFilter, $search);
                                    echo gsuSortHeader(t('grip-saas-users.col_last_usage'), 'last_usage', $gripId, $sortCol, $sortDir, $pp, $authFilter, $search);
                                ?>
                                <th><?php echo e(t('grip-saas-users.col_platforms')); ?></th>
                                <th># SaaS</th>
                                <th><?php echo e(t('grip-saas-users.col_justification')); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u):
                                $name = (string)($u['full_name'] ?? ($u['display_name'] ?? ''));
                                $mail = (string)($u['mail'] ?? '');
                                $initials = gsuInitials($name, $mail);
                                $color = gsuColor($mail !== '' ? $mail : $name);
                                $platforms = [];
                                if (!empty($u['platforms_activity'])) {
                                    $pa = json_decode($u['platforms_activity'], true);
                                    if (is_array($pa)) {
                                        foreach ($pa as $p) {
                                            if (is_array($p) && !empty($p['platform'])) $platforms[] = $p['platform'];
                                        }
                                    }
                                }
                                $sso = $u['sso'];
                            ?>
                            <tr>
                                <?php if ($canJustify): ?>
                                <td><?php if (GripService::isGripUuid((string)($u['user_grip_id'] ?? ''))): ?><input type="checkbox" class="justify-box" name="justify_users[]" value="<?php echo e($u['user_grip_id']); ?>" aria-label="<?php echo e(t('grip-saas-users.justify_select_user')); ?>"><?php endif; ?></td>
                                <?php endif; ?>
                                <td>
                                    <div class="gsu-user">
                                        <div class="gsu-avatar" style="background:<?php echo $color; ?>;"><?php echo e($initials); ?></div>
                                        <div>
                                            <div class="gsu-name"><?php echo gsuText($name !== '' ? $name : $mail); ?></div>
                                            <?php if ($name !== '' && $mail !== ''): ?>
                                            <div class="gsu-sub"><?php echo e($mail); ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo gsuText($u['organizational_unit'] ?? ''); ?></td>
                                <td><?php echo gsuText($u['manager_email'] ?? ''); ?></td>
                                <td><?php echo gsuText($u['authentication_type'] ?? ''); ?></td>
                                <td>
                                    <?php if ($sso === null || $sso === ''): ?><span style="color:#9ca3af;">—</span>
                                    <?php elseif ((int)$sso === 1): ?><span class="gsu-pill gsu-yes">SSO</span>
                                    <?php else: ?><span class="gsu-pill gsu-no"><?php echo e(t('grip-saas-users.no_sso')); ?></span><?php endif; ?>
                                </td>
                                <td><?php echo gsuDate($u['first_event_time'] ?? null); ?></td>
                                <td><?php echo gsuDate($u['latest_event_time'] ?? null); ?></td>
                                <td><?php echo gsuDate($u['last_usage'] ?? null); ?></td>
                                <td><?php echo $platforms ? e(implode(', ', $platforms)) : '<span style="color:#9ca3af;">—</span>'; ?></td>
                                <td><?php echo isset($u['number_of_saas']) && $u['number_of_saas'] !== null ? (int)$u['number_of_saas'] : '<span style="color:#9ca3af;">—</span>'; ?></td>
                                <td>
                                    <?php $sr = $ssrFairTprm ? ($ssrLatest[strtolower($mail)] ?? null) : null; if ($sr): ?>
                                    <a class="gsu-pill gsu-j-<?php echo e(preg_replace('/[^a-z]/', '', ShadowSaasRequestService::displayStatus($sr))); ?>" href="shadow-saas-requests.php?id=<?php echo (int)$sr['id']; ?>" style="text-decoration:none;"><?php echo e(t('shadow-saas-requests.status_' . ShadowSaasRequestService::displayStatus($sr))); ?></a>
                                    <div class="gsu-sub">FairTPRM &middot; <?php echo gsuDate($sr['sent_at'] ?? null); ?></div>
                                    <?php elseif ($ssrFairTprm): ?><span style="color:#9ca3af;">—</span>
                                    <?php elseif (($jr = $justifications[strtolower((string)($u['user_grip_id'] ?? ''))] ?? null)): ?>
                                    <span class="gsu-pill gsu-j-<?php echo e(strtolower(preg_replace('/[^a-z]/i', '', (string)$jr['status']))); ?>" title="<?php echo e(trim(($jr['sent_by_name'] ?? '') . ' ' . ($jr['last_error'] ?? ''))); ?>"><?php echo e(t('grip-saas-users.justify_status_' . strtolower(preg_replace('/[^a-z]/i', '', (string)$jr['status'])))); ?></span>
                                    <div class="gsu-sub"><?php echo e($jr['platform']); ?> &middot; <?php echo gsuDate($jr['created_at'] ?? null); ?></div>
                                    <?php else: ?><span style="color:#9ca3af;">—</span><?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                    <?php if ($canJustify): ?></form><?php endif; ?>
                    <?php Pagination::renderControls($pg, 'users', [100, 500, 1000]); ?>
                <?php endif; ?>
            </main>
        </div>

        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme['footer_logo_url'])): ?>
                            <a class="brand" href="index.php"><img src="<?php echo e($theme['footer_logo_url']); ?>" alt="Footer Logo" style="max-height: 45px;"></a>
                        <?php endif; ?>
                        <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                    </div>
                    <p class="rights" style="margin: 0;">
                        <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                        <span class="copyright-year"><?php echo date('Y'); ?></span>
                        <span>.&nbsp;</span>
                        <span><?php echo e(t('vendor-domains.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>

<?php require __DIR__ . '/includes/pages/grip-saas-users/view/script.php'; ?>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
