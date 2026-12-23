<?php
/**
 * Shadow SaaS - Posture (Grip SSPM posture management).
 *
 * Mirrors Grip's Posture Management view inside FairTPRM: the general posture
 * score (Pass / (Pass + Fail), the same figure Grip shows), the lowest-scoring
 * tenants, the security domains with the most failed checks, and every posture
 * check with its risk description, mitigation steps and compliance mappings.
 *
 * Checks come from shadow_saas_grip_posture_checks, refreshed on every Grip
 * sync (or on demand with "Refresh from Grip"). Opening a check (?id=<uuid>)
 * lists its violating entities, fetched live from Grip and never stored,
 * because findings name users and resources.
 *
 * Waivers: admin / cyber_tprm can waive findings of a check with a written
 * justification and an optional expiry (shadow_saas_grip_waivers), and revoke
 * them. A failing check whose current findings are all waived shows as Waived
 * and leaves the score (like Grip's own Excluded). Coverage is re-checked
 * against Grip's live findings after every change and on every sync, so a new
 * finding on a waived check makes it fail again.
 *
 * Access: administrator / cyber_tprm / auditor (auditors are read-only) see
 * every tenant. While Grip is enabled, members of the Posture Management group
 * (posture_management) see only the connected SaaS tenants an administrator
 * granted them in Admin > Users (shadow_saas_posture_tenant_access), read-only:
 * the score, tenant and domain cards, the list and a check's live findings are
 * all computed from their tenants' checks, and a check of any other tenant is
 * a 404.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */

require_once 'includes/init.php';
requireAuth();
require_once __DIR__ . '/includes/classes/GripService.php';
header('Cache-Control: no-cache, no-store, must-revalidate');

$auth     = Auth::getInstance();
$db       = Database::getInstance();
$acl      = ACL::getInstance();
$security = Security::getInstance();
$user     = $auth->getUser();
$theme    = getUserTheme();

$isAdmin     = $acl->hasGroup('administrator');
$isCyberTPRM = $acl->hasGroup('cyber_tprm');
$isAuditor   = $acl->hasGroup('auditor');

$grip        = new GripService();
$gripEnabled = $grip->isEnabled();

// null = every tenant; array = Posture Management member's granted tenant keys.
$postureScope = $grip->postureScopeForCurrentUser();
if ($postureScope === false) {
    http_response_code(403);
    die(e(t('shadow-saas.access_denied')));
}
$postureScoped = is_array($postureScope);
// Auditors read; only admin / cyber_tprm may refresh from Grip or waive
// findings directly. Waiver requests and approvals follow the ACL permissions
// (Admin > ACL Group Management > Posture Management): posture.waiver_request
// lets a tenant-scoped user ask, posture.waiver_approve lets a user decide
// (admin / cyber_tprm always can). A scoped approver only decides requests of
// their own tenants.
$canManage  = $isAdmin || $isCyberTPRM;
$canRequest = $postureScoped && !$canManage && $acl->hasPermission(GripService::PERM_WAIVER_REQUEST);
$canApprove = $canManage || $acl->hasPermission(GripService::PERM_WAIVER_APPROVE);

/** The posture check $uuid if it exists and is inside the user's tenant scope, else null. */
$checkInScope = function (string $uuid) use ($db, $postureScoped, $postureScope): ?array {
    if (!preg_match('/^[0-9a-f-]{36}$/i', $uuid)) return null;
    $r = $db->fetchOne('SELECT uuid, posture_check_id, integration_type, tenant_id, tenant_name FROM shadow_saas_grip_posture_checks WHERE uuid = :u', [':u' => $uuid]);
    if (!$r) return null;
    if ($postureScoped && !in_array(GripService::postureTenantKey($r['integration_type'] ?? '', $r['tenant_id'] ?? ''), $postureScope, true)) return null;
    return $r;
};

/** Posted finding keys narrowed to findings Grip currently reports for $uuid: [[key, label], ...] or null when Grip is unreachable. */
$currentFindingEntities = function (GripService $grip, string $uuid, array $keys): ?array {
    $live = $grip->getAllPostureFindings($uuid);
    if ($live === null) return null;
    $byKey = [];
    foreach ($live as $f) $byKey[GripService::findingKey($f)] = $f;
    $ents = [];
    foreach ($keys as $k) {
        if (!isset($byKey[$k])) continue;
        $ents[] = ['key' => $k, 'label' => (string)($byKey[$k]['displayName'] ?? ($byKey[$k]['entityIdentifier'] ?? ''))];
    }
    return $ents;
};
$error   = '';
$success = '';

require __DIR__ . '/includes/pages/shadow-saas-posture/actions.php';
require __DIR__ . '/includes/pages/shadow-saas-posture/data.php';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e(t('shadow-saas-posture.title')); ?> - <?php echo e($theme['system_title'] ?? 'FairTPRM'); ?></title>
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php require __DIR__ . '/includes/pages/shadow-saas-posture/view/styles.php'; ?>
</head>
<?php require __DIR__ . '/includes/pages/shadow-saas-posture/view/body.php'; ?>
    <script nonce="<?php echo cspNonce(); ?>">
        // Waive findings: header checkbox selects every unwaived finding on this
        // page; the button refuses to submit with none selected (capture phase,
        // ahead of the shared data-confirm handler).
        document.addEventListener('change', function (e) {
            if (e.target.id !== 'ppWaiveAll') return;
            document.querySelectorAll('.pp-waive-box').forEach(function (b) { b.checked = e.target.checked; });
        });
        document.addEventListener('click', function (e) {
            if (!e.target || e.target.id !== 'ppWaiveBtn') return;
            if (!document.querySelector('.pp-waive-box:checked')) {
                e.preventDefault();
                e.stopImmediatePropagation();
                alert(<?php echo json_encode(t('shadow-saas-waiver.none_selected')); ?>);
            }
        }, true);
    </script>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
