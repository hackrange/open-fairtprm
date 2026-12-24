<?php
/**
 * GRC Unified Compliance Engine - Continuous Monitors
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Lists continuous monitors with pass/fail status, configure monitors
 * (integration, check type, frequency), view execution history per monitor,
 * and trigger manual runs. Uses ContinuousMonitor::getInstance().
 */

require_once 'includes/init.php';
requireAuth();

$auth = Auth::getInstance();
$user = $auth->getUser();
$theme = getUserTheme();
$session = Session::getInstance();
$acl = ACL::getInstance();
$security = Security::getInstance();
$db = Database::getInstance();

// GRC access check
$isAdmin = $session->get('is_super_admin') || $auth->isAdmin() || hasGroup('administrator');
$isCyberGRC = hasGroup('cyber_grc');
$isAuditor = hasGroup('auditor');

if (!$isAdmin && !$isCyberGRC && !$isAuditor) {
    http_response_code(403);
    die('Access denied. GRC module requires cyber_grc, administrator, or auditor role.');
}

$readOnly = $isAuditor && !$isAdmin && !$isCyberGRC;

$cm = ContinuousMonitor::getInstance();
$msg = '';
$msgType = '';

/**
 * Validate the monitor form. Returns [fields, error]. Re-checks on the server
 * everything the form restricts: collector class (allow-list only), the
 * integration it needs, the check type (open-ctem: catalog only), frequency,
 * collector config (a small JSON object) and the linked control ids.
 */
$monitorFieldsFromPost = function () use ($db): array {
    $name = trim($_POST['name'] ?? '');
    if ($name === '') return [null, t('grc_monitors.monitor_name_required')];
    $collector = trim($_POST['collector_class'] ?? '');
    if (!in_array($collector, ContinuousMonitor::ALLOWED_COLLECTORS, true)) return [null, t('grc_monitors.invalid_collector')];
    // Every collector reads through an integration: a monitor without one can never run
    $integrationId = (int)($_POST['integration_id'] ?? 0);
    if ($integrationId <= 0) return [null, t('grc_monitors.integration_required')];
    $integration = $db->fetchOne('SELECT id, integration_type FROM grc_integrations WHERE id = :id', [':id' => $integrationId]);
    if (!$integration) return [null, t('grc_monitors.invalid_integration')];
    $checkType = trim($_POST['check_type'] ?? '');
    if (!preg_match('/^[a-z0-9_]{1,100}$/', $checkType)) return [null, t('grc_monitors.invalid_check_type')];
    if ($collector === 'OpenCtemEvidenceCollector') {
        if (!$integration || $integration['integration_type'] !== 'open_ctem') return [null, t('grc_monitors.ctem_needs_integration')];
        if (!isset(OpenCtemEvidenceCollector::catalog()[$checkType])) return [null, t('grc_monitors.invalid_check_type')];
    }
    $frequency = $_POST['frequency'] ?? 'daily';
    if (!in_array($frequency, ['hourly', 'daily', 'weekly', 'monthly'], true)) $frequency = 'daily';
    $config = trim($_POST['collector_config'] ?? '') ?: '{}';
    $decoded = json_decode($config, true);
    if (strlen($config) > 4096 || !is_array($decoded) || ($decoded && array_is_list($decoded))) return [null, t('grc_monitors.invalid_config')];
    $controlIds = [];
    foreach ((array)($_POST['control_ids'] ?? []) as $cid) {
        $cid = (int)$cid;
        if ($cid > 0 && $db->fetchOne('SELECT id FROM grc_internal_controls WHERE id = :id', [':id' => $cid])) $controlIds[] = $cid;
    }
    return [[
        'name' => $name,
        'description' => trim($_POST['description'] ?? '') ?: null,
        'integration_id' => $integrationId,
        'check_type' => $checkType,
        'collector_class' => $collector,
        'collector_config' => json_encode($decoded ?: new stdClass()),
        'frequency' => $frequency,
        'control_ids' => json_encode(array_values(array_unique($controlIds))),
        'is_enabled' => isset($_POST['is_enabled']) ? 1 : 0,
        'attach_report' => ($collector === 'OpenCtemEvidenceCollector' && isset($_POST['attach_report'])) ? 1 : 0,
    ], null];
};

// The words for a stored result and frequency
$monitorResultLabel = fn(?string $r): string => t('grc_monitors.result_' . (in_array($r, ['pass', 'fail', 'warning', 'error'], true) ? $r : 'not_run'));
$monitorFrequencyLabel = fn(?string $f): string => in_array($f, ['hourly', 'daily', 'weekly', 'monthly'], true) ? t('grc_monitors.freq_' . $f) : '-';

// POST handlers
require __DIR__ . '/includes/pages/grc-monitors/actions.php';

// Generate CSRF token for GET requests (POST handler above generates its own after validation)
if (!isset($csrfToken)) {
    $csrfToken = $security->generateCSRFToken();
}

// Load monitors
$monitors = $cm->getMonitors(false);

// Detail view
$viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$monitorDetail = null;
$monitorHistory = [];
if ($viewId > 0) {
    $monitorDetail = $db->fetchOne(
        'SELECT m.*, i.name as integration_name, i.integration_type
         FROM grc_continuous_monitors m
         LEFT JOIN grc_integrations i ON i.id = m.integration_id
         WHERE m.id = :id',
        [':id' => $viewId]
    );
    if ($monitorDetail) {
        $monitorHistory = $cm->getMonitorHistory($viewId, 50);
    }
}

// Edit mode
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editMonitor = null;
if ($editId > 0 && !$readOnly) {
    $editMonitor = $db->fetchOne('SELECT * FROM grc_continuous_monitors WHERE id = :id', [':id' => $editId]);
}
// A form that was refused comes back with what was typed, not with the stored values
$postedForm = $msgType === 'danger' && in_array($_POST['action'] ?? '', ['create_monitor', 'update_monitor'], true);
if ($postedForm) {
    $typed = array_map(fn($v) => is_string($v) ? $v : '', array_intersect_key($_POST, array_flip(
        ['name', 'description', 'integration_id', 'check_type', 'collector_class', 'collector_config', 'frequency'])));
    $editMonitor = $typed + ['id' => $editMonitor['id'] ?? null, 'is_enabled' => isset($_POST['is_enabled']) ? 1 : 0,
        'attach_report' => isset($_POST['attach_report']) ? 1 : 0,
        'control_ids' => json_encode(array_map('intval', (array)($_POST['control_ids'] ?? [])))];
}

// Get integrations and controls for forms
$integrations = $db->fetchAll('SELECT id, name, integration_type FROM grc_integrations ORDER BY name');
$allControls = $db->fetchAll('SELECT id, control_ref, title FROM grc_internal_controls WHERE is_active = 1 ORDER BY control_ref');
$ctemCatalog = OpenCtemEvidenceCollector::catalog();

$currentPage = 'grc_monitors';
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title><?php echo e(t('grc_monitors.page_title')); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
<?php require __DIR__ . '/includes/pages/grc-monitors/view/styles.php'; ?>
</head>
<body>
<div class="page">
    <div class="top-bar">
        <span style="margin-right:auto;font-size:14px;color:#333;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
        <div class="user-menu">
            <?php if ($isAdmin): ?><a href="admin.php"><?php echo e(t('chrome.admin')); ?></a><?php endif; ?>
            <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
            <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
        </div>
    </div>

    <div class="main-layout">
        <?php include __DIR__ . '/includes/sidebar_nav.php'; ?>

        <main class="main-content">
            <h1 style="font-size:26px;margin:0 0 6px;color:#333;font-weight:600;"><?php echo e(t('grc_monitors.heading')); ?></h1>
            <p style="color:#6b7280;margin:0 0 30px;"><?php echo e(t('grc_monitors.subheading')); ?></p>

            <?php if ($msg): ?>
            <div class="alert alert-<?php echo e($msgType); ?>"><?php echo e($msg); ?></div>
            <?php endif; ?>

            <?php if ($monitorDetail): ?>
            <!-- Monitor Detail -->
            <a href="grc-monitors.php" class="back-link">&larr; <?php echo e(t('grc_monitors.back_to_monitors')); ?></a>

            <div class="detail-card">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                    <h3>
                        <span class="monitor-dot <?php echo e($monitorDetail['last_result'] ?? 'not_run'); ?>"></span>
                        <?php echo e($monitorDetail['name']); ?>
                    </h3>
                    <div style="display:flex;gap:8px;">
                        <?php if (!$readOnly): ?>
                        <a href="grc-monitors.php?edit=<?php echo (int)$monitorDetail['id']; ?>" class="btn btn-sm btn-outline"><?php echo e(t('grc_monitors.configure')); ?></a>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="action" value="run_monitor">
                            <input type="hidden" name="monitor_id" value="<?php echo (int)$monitorDetail['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-success" data-confirm="<?php echo e(t('grc_monitors.confirm_run')); ?>"><?php echo e(t('grc_monitors.run_now')); ?></button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="detail-grid">
                    <div class="detail-item"><div class="label"><?php echo e(t('grc_monitors.label_status')); ?></div><div class="value"><span class="enabled-badge <?php echo $monitorDetail['is_enabled'] ? 'on' : 'off'; ?>"><?php echo e($monitorDetail['is_enabled'] ? t('grc_monitors.enabled') : t('grc_monitors.disabled')); ?></span></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc_monitors.label_last_result')); ?></div><div class="value"><?php echo e($monitorResultLabel($monitorDetail['last_result'])); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc_monitors.label_frequency')); ?></div><div class="value"><?php echo e($monitorFrequencyLabel($monitorDetail['frequency'])); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc_monitors.label_integration')); ?></div><div class="value"><?php echo e($monitorDetail['integration_name'] ?? t('grc_monitors.no_integration')); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc_monitors.label_check_type')); ?></div><div class="value"><?php echo e($monitorDetail['check_type'] ?? '-'); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc_monitors.label_last_run')); ?></div><div class="value"><?php echo $monitorDetail['last_run_at'] ? e(date('M j, Y g:i A', strtotime($monitorDetail['last_run_at']))) : e(t('grc_monitors.never')); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc_monitors.label_next_run')); ?></div><div class="value"><?php echo $monitorDetail['next_run_at'] ? e(date('M j, Y g:i A', strtotime($monitorDetail['next_run_at']))) : '-'; ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc_monitors.label_failure_count')); ?></div><div class="value"><?php echo (int)($monitorDetail['failure_count'] ?? 0); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc_monitors.label_collector')); ?></div><div class="value" style="font-size:11px;"><?php echo e($monitorDetail['collector_class'] ?? '-'); ?></div></div>
                </div>
                <?php if (!empty($monitorDetail['description'])): ?>
                <p style="font-size:13px;color:#374151;"><?php echo e($monitorDetail['description']); ?></p>
                <?php endif; ?>
            </div>

            <!-- Execution History -->
            <div class="detail-card">
                <h3><?php echo e(t('grc_monitors.execution_history')); ?></h3>
                <?php if (!empty($monitorHistory)): ?>
                <table class="grc-table">
                    <thead><tr><th><?php echo e(t('grc_monitors.col_run_at')); ?></th><th><?php echo e(t('grc_monitors.col_result')); ?></th><th><?php echo e(t('grc_monitors.col_duration')); ?></th><th><?php echo e(t('grc_monitors.col_error')); ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($monitorHistory as $h): ?>
                    <tr>
                        <td><?php echo e(date('M j, Y g:i A', strtotime($h['run_at']))); ?></td>
                        <td><span class="history-result <?php echo e($h['result']); ?>"><?php echo e($monitorResultLabel($h['result'])); ?></span></td>
                        <td><?php echo $h['duration_ms'] ? e($h['duration_ms'] . 'ms') : '-'; ?></td>
                        <td style="font-size:12px;color:#6b7280;"><?php echo e($h['error_message'] ?? '-'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p style="color:#6b7280;font-size:13px;"><?php echo e(t('grc_monitors.no_history')); ?></p>
                <?php endif; ?>
            </div>

            <?php elseif (($editMonitor || isset($_GET['new'])) && !$readOnly): $isEdit = !empty($editMonitor['id']); ?>
            <!-- Create/Edit Monitor -->
            <a href="grc-monitors.php" class="back-link">&larr; <?php echo e(t('grc_monitors.back_to_monitors')); ?></a>

            <div class="grc-form">
                <h3 style="margin:0 0 16px;font-size:16px;color:#333;"><?php echo e($isEdit ? t('grc_monitors.configure_monitor') : t('grc_monitors.create_monitor')); ?></h3>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="<?php echo $isEdit ? 'update_monitor' : 'create_monitor'; ?>">
                    <?php if ($isEdit): ?>
                    <input type="hidden" name="monitor_id" value="<?php echo (int)$editMonitor['id']; ?>">
                    <?php endif; ?>

                    <label for="name"><?php echo e(t('grc_monitors.monitor_name')); ?></label>
                    <input type="text" id="name" name="name" value="<?php echo e($editMonitor['name'] ?? ''); ?>" required>

                    <label for="description"><?php echo e(t('grc_monitors.description')); ?></label>
                    <textarea id="description" name="description"><?php echo e($editMonitor['description'] ?? ''); ?></textarea>

                    <div class="form-row-3">
                        <div>
                            <label for="integration_id"><?php echo e(t('grc_monitors.integration')); ?></label>
                            <select id="integration_id" name="integration_id" required>
                                <option value="">-- <?php echo e(t('grc_monitors.select_integration')); ?> --</option>
                                <?php foreach ($integrations as $intg): ?>
                                <option value="<?php echo (int)$intg['id']; ?>" <?php echo ((int)($editMonitor['integration_id'] ?? 0)) === (int)$intg['id'] ? 'selected' : ''; ?>><?php echo e($intg['name']); ?> (<?php echo e($intg['integration_type']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="check_type"><?php echo e(t('grc_monitors.check_type')); ?></label>
                            <input type="text" id="check_type" name="check_type" list="ctem_check_types" value="<?php echo e($editMonitor['check_type'] ?? ''); ?>" placeholder="<?php echo e(t('grc_monitors.check_type_placeholder')); ?>" required pattern="[a-z0-9_]{1,100}">
                            <datalist id="ctem_check_types">
                                <?php foreach ($ctemCatalog as $ct => $cc): ?><option value="<?php echo e($ct); ?>"><?php echo e($cc['name']); ?></option><?php endforeach; ?>
                            </datalist>
                        </div>
                        <div>
                            <label for="frequency"><?php echo e(t('grc_monitors.frequency')); ?></label>
                            <select id="frequency" name="frequency">
                                <?php foreach (['hourly', 'daily', 'weekly', 'monthly'] as $f): ?>
                                <option value="<?php echo e($f); ?>" <?php echo ($editMonitor['frequency'] ?? 'daily') === $f ? 'selected' : ''; ?>><?php echo e($monitorFrequencyLabel($f)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div>
                            <label for="collector_class"><?php echo e(t('grc_monitors.collector_class')); ?></label>
                            <select id="collector_class" name="collector_class" required>
                                <?php foreach (ContinuousMonitor::ALLOWED_COLLECTORS as $cc): ?>
                                <option value="<?php echo e($cc); ?>" <?php echo ($editMonitor['collector_class'] ?? '') === $cc ? 'selected' : ''; ?>><?php echo e($cc); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="collector_config"><?php echo e(t('grc_monitors.collector_config')); ?></label>
                            <textarea id="collector_config" name="collector_config" style="min-height:60px;font-family:monospace;font-size:12px;"><?php echo e($editMonitor['collector_config'] ?? '{}'); ?></textarea>
                        </div>
                    </div>

                    <label for="mn-control-ids"><?php echo e(t('grc_monitors.linked_controls')); ?></label>
                    <?php
                    $selectedControlIds = [];
                    if ($editMonitor && !empty($editMonitor['control_ids'])) {
                        $selectedControlIds = json_decode($editMonitor['control_ids'], true) ?: [];
                    }
                    ?>
                    <select id="mn-control-ids" name="control_ids[]" multiple style="min-height:100px;">
                        <?php foreach ($allControls as $ac): ?>
                        <option value="<?php echo (int)$ac['id']; ?>" <?php echo in_array((int)$ac['id'], $selectedControlIds) ? 'selected' : ''; ?>><?php echo e($ac['control_ref']); ?> - <?php echo e($ac['title']); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <div style="margin:12px 0;">
                        <label style="display:flex;align-items:center;gap:8px;">
                            <input type="checkbox" name="attach_report" <?php echo !empty($editMonitor['attach_report']) ? 'checked' : ''; ?> style="width:auto;margin:0;">
                            <?php echo e(t('grc_monitors.attach_report')); ?>
                        </label>
                        <div style="font-size:12px;color:#6b7280;margin:2px 0 0 24px;"><?php echo e(t('grc_monitors.attach_report_help')); ?></div>
                    </div>

                    <details style="margin:12px 0;">
                        <summary style="cursor:pointer;font-size:13px;font-weight:500;"><?php echo e(t('grc_monitors.ctem_checks_reference')); ?></summary>
                        <table class="grc-table" style="margin-top:8px;"><thead><tr><th><?php echo e(t('grc_monitors.col_check_type')); ?></th><th><?php echo e(t('grc_monitors.description')); ?></th><th><?php echo e(t('grc_monitors.ctem_suggested_controls')); ?></th></tr></thead><tbody>
                        <?php foreach ($ctemCatalog as $ct => $cc): ?>
                            <tr><td><code><?php echo e($ct); ?></code><br><?php echo e($cc['name']); ?></td><td style="font-size:12px;"><?php echo e($cc['description']); ?></td><td style="font-size:12px;"><?php echo e($cc['controls']); ?></td></tr>
                        <?php endforeach; ?>
                        </tbody></table>
                        <div style="font-size:12px;color:#6b7280;margin-top:6px;"><?php echo e(t('grc_monitors.ctem_setup_hint')); ?></div>
                    </details>

                    <div style="margin:12px 0;">
                        <label style="display:flex;align-items:center;gap:8px;">
                            <input type="checkbox" name="is_enabled" <?php echo ($editMonitor['is_enabled'] ?? 1) ? 'checked' : ''; ?> style="width:auto;margin:0;">
                            <?php echo e(t('grc_monitors.enabled')); ?>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary"><?php echo e($isEdit ? t('grc_monitors.update_monitor') : t('grc_monitors.create_monitor')); ?></button>
                    <a href="grc-monitors.php" class="btn btn-outline"><?php echo e(t('grc_monitors.cancel')); ?></a>
                </form>
            </div>

            <?php else: ?>
            <!-- Monitor List -->
            <div style="display:flex;justify-content:flex-end;margin-bottom:20px;">
                <?php if (!$readOnly): ?>
                <a href="grc-monitors.php?new=1" class="btn btn-primary">+ <?php echo e(t('grc_monitors.new_monitor')); ?></a>
                <?php endif; ?>
            </div>

            <table class="grc-table">
                <thead>
                    <tr>
                        <th><?php echo e(t('grc_monitors.col_status')); ?></th>
                        <th><?php echo e(t('grc_monitors.col_name')); ?></th>
                        <th><?php echo e(t('grc_monitors.col_integration')); ?></th>
                        <th><?php echo e(t('grc_monitors.col_check_type')); ?></th>
                        <th><?php echo e(t('grc_monitors.col_frequency')); ?></th>
                        <th><?php echo e(t('grc_monitors.col_last_run')); ?></th>
                        <th><?php echo e(t('grc_monitors.col_last_result')); ?></th>
                        <th><?php echo e(t('grc_monitors.col_enabled')); ?></th>
                        <?php if (!$readOnly): ?><th><?php echo e(t('grc_monitors.col_actions')); ?></th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($monitors)): ?>
                    <tr><td colspan="<?php echo $readOnly ? 8 : 9; ?>" style="text-align:center;color:#6b7280;padding:30px;"><?php echo e(t('grc_monitors.no_monitors')); ?></td></tr>
                    <?php else: ?>
                    <?php foreach ($monitors as $mon): ?>
                    <tr>
                        <td><span class="monitor-dot <?php echo e($mon['last_result'] ?? 'not_run'); ?>"></span></td>
                        <td><a href="grc-monitors.php?view=<?php echo (int)$mon['id']; ?>" style="color:#3b82f6;text-decoration:none;font-weight:500;"><?php echo e($mon['name']); ?></a></td>
                        <td><?php if ($mon['integration_name']): ?><?php echo e($mon['integration_name']); ?><?php else: ?><span style="color:#92400e;"><?php echo e(t('grc_monitors.no_integration')); ?></span><?php endif; ?></td>
                        <td><?php echo e($mon['check_type'] ?? '-'); ?></td>
                        <td><?php echo e($monitorFrequencyLabel($mon['frequency'])); ?></td>
                        <td><?php echo $mon['last_run_at'] ? e(date('M j, g:i A', strtotime($mon['last_run_at']))) : 'Never'; ?></td>
                        <td><span class="history-result <?php echo e($mon['last_result'] ?? 'not_run'); ?>"><?php echo e($monitorResultLabel($mon['last_result'])); ?></span></td>
                        <td><span class="enabled-badge <?php echo $mon['is_enabled'] ? 'on' : 'off'; ?>"><?php echo e($mon['is_enabled'] ? t('grc_monitors.on') : t('grc_monitors.off')); ?></span></td>
                        <?php if (!$readOnly): ?>
                        <td style="white-space:nowrap;">
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="action" value="run_monitor">
                                <input type="hidden" name="monitor_id" value="<?php echo (int)$mon['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-success" title="<?php echo e(t('grc_monitors.run_now_title')); ?>" data-confirm="<?php echo e(t('grc_monitors.confirm_run')); ?>"><?php echo e(t('grc_monitors.run')); ?></button>
                            </form>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="action" value="toggle_monitor">
                                <input type="hidden" name="monitor_id" value="<?php echo (int)$mon['id']; ?>">
                                <input type="hidden" name="is_enabled" value="<?php echo (int)$mon['is_enabled']; ?>">
                                <button type="submit" class="btn btn-sm btn-<?php echo $mon['is_enabled'] ? 'warning' : 'outline'; ?>"><?php echo e($mon['is_enabled'] ? t('grc_monitors.disable') : t('grc_monitors.enable')); ?></button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            <?php endif; ?>

        </main>
    </div>
    <!-- Footer -->
    <footer class="section footer-modern bg-gray-13">
        <div class="footer-modern-body">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                    <?php if (!empty($theme['footer_logo_url'])): ?>
                        <a class="brand" href="index.php">
                            <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="<?php echo e(t('grc_monitors.footer_logo_alt')); ?>" style="max-height: 45px;">
                        </a>
                    <?php endif; ?>
                    <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                </div>
                <p class="rights" style="margin: 0;">
                    <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                    <span class="copyright-year"><?php echo date('Y'); ?></span><span>.&nbsp;</span>
                    <span><?php echo e(t('grc_monitors.all_rights_reserved')); ?></span>
                </p>
            </div>
        </div>
    </footer>
</div>

<?php include __DIR__ . '/includes/scroll_to_top.php'; ?>

<script nonce="<?php echo cspNonce(); ?>">
// Confirm dialogs and disclosure toggles are wired here rather than with inline
// onclick attributes: the CSP is script-src 'self' plus a nonce, with no
// unsafe-inline, so inline event-handler attributes never run at all. As inline
// handlers these confirms silently never fired, and destructive buttons
// submitted on a single click.
document.querySelectorAll('[data-confirm]').forEach(function(el) {
    el.addEventListener('click', function(ev) {
        if (!window.confirm(el.dataset.confirm)) {
            ev.preventDefault();
        }
    });
});
document.querySelectorAll('[data-toggle-target]').forEach(function(el) {
    el.addEventListener('click', function() {
        var t = document.getElementById(el.dataset.toggleTarget);
        if (!t) return;
        var mode = el.dataset.toggleMode || 'toggle';
        t.style.display = (mode === 'hide') ? 'none'
                        : (t.style.display === 'none' ? 'block' : 'none');
    });
});
</script>
</body>
</html>
