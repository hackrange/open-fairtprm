<?php
/**
 * GRC Unified Compliance Engine - Evidence Library
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Evidence library with filters (type, status, expiry), upload evidence files
 * (encrypted BLOB via Encryption class), link evidence to controls, show
 * expiry status, and view/download evidence files.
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

$grc = GRCService::getInstance();
$encryption = new Encryption();
$msg = '';
$msgType = '';

require __DIR__ . '/includes/pages/grc-evidence/download.php';

require __DIR__ . '/includes/pages/grc-evidence/actions.php';

// Generate CSRF token for GET requests (POST handler above generates its own after validation)
if (!isset($csrfToken)) {
    $csrfToken = $security->generateCSRFToken();
}

// evidence_id => control ids of the tests it mirrors (see the POST guard above).
$ctestLocked = [];
foreach ($db->fetchAll('SELECT evidence_id, control_id FROM grc_control_tests WHERE evidence_id IS NOT NULL') as $lk) {
    $ctestLocked[(int)$lk['evidence_id']][] = (int)$lk['control_id'];
}

// Filters
$where = ['1=1'];
$params = [];
if (!empty($_GET['type'])) {
    $where[] = 'e.evidence_type = :type';
    $params[':type'] = $_GET['type'];
}
if (!empty($_GET['status'])) {
    $where[] = 'e.status = :status';
    $params[':status'] = $_GET['status'];
}
if (!empty($_GET['expiry'])) {
    if ($_GET['expiry'] === 'expired') {
        $where[] = 'e.valid_until IS NOT NULL AND e.valid_until < NOW()';
    } elseif ($_GET['expiry'] === 'expiring_30d') {
        $where[] = 'e.valid_until IS NOT NULL AND e.valid_until BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 30 DAY)';
    } elseif ($_GET['expiry'] === 'valid') {
        $where[] = '(e.valid_until IS NULL OR e.valid_until > NOW())';
    }
}

$evidence = $db->fetchAll(
    'SELECT e.*, u.full_name as created_by_name,
            COUNT(DISTINCT ecm.control_id) as linked_controls
     FROM grc_evidence e
     LEFT JOIN users u ON u.id = e.collected_by
     LEFT JOIN grc_evidence_control_map ecm ON ecm.evidence_id = e.id
     WHERE ' . implode(' AND ', $where) . '
     GROUP BY e.id
     ORDER BY e.collected_at DESC',
    $params
);

// Detail view
$viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$evidenceDetail = null;
if ($viewId > 0) {
    $evidenceDetail = $db->fetchOne('SELECT e.*, u.full_name as created_by_name FROM grc_evidence e LEFT JOIN users u ON u.id = e.collected_by WHERE e.id = :id', [':id' => $viewId]);
    if ($evidenceDetail) {
        $evidenceDetail['controls'] = $db->fetchAll(
            'SELECT ic.id, ic.control_ref, ic.title, ic.implementation_status
             FROM grc_internal_controls ic
             JOIN grc_evidence_control_map ecm ON ecm.control_id = ic.id
             WHERE ecm.evidence_id = :eid
             ORDER BY ic.control_ref',
            [':eid' => $viewId]
        );
    }
}

// Get controls for linking
$allControls = $db->fetchAll('SELECT id, control_ref, title FROM grc_internal_controls WHERE is_active = 1 ORDER BY control_ref');

// Flash messages from redirects (e.g., delete)
if (!empty($_SESSION['flash_msg'])) {
    $msg = $_SESSION['flash_msg'];
    $msgType = $_SESSION['flash_type'] ?? 'success';
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

$currentPage = 'grc_evidence';
?>
<!DOCTYPE html>
<html class="wide wow-animation" lang="en">
<head>
    <title>Evidence Library - GRC Compliance Engine</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, height=device-height, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
<?php require __DIR__ . '/includes/pages/grc-evidence/view/styles.php'; ?>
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
            <h1 style="font-size:26px;margin:0 0 6px;color:#333;font-weight:600;"><?php echo e(t('grc-evidence.title')); ?></h1>
            <p style="color:#6b7280;margin:0 0 30px;"><?php echo e(t('grc-evidence.subtitle')); ?></p>

            <?php if ($msg): ?>
            <div class="alert alert-<?php echo e($msgType); ?>"><?php echo e($msg); ?></div>
            <?php endif; ?>

            <?php if ($evidenceDetail): ?>
            <!-- Evidence Detail -->
            <a href="grc-evidence.php" class="back-link">&larr; <?php echo e(t('grc-evidence.back_to_library')); ?></a>

            <div class="detail-card">
                <h3><?php echo e($evidenceDetail['evidence_ref']); ?> - <?php echo e($evidenceDetail['title']); ?></h3>
                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="label"><?php echo e(t('grc-evidence.type')); ?></div>
                        <div class="value"><?php echo e(ucfirst($evidenceDetail['evidence_type'] ?? '-')); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="label"><?php echo e(t('grc-evidence.status')); ?></div>
                        <div class="value">
                            <?php
                            $evStatus = $evidenceDetail['status'] ?? 'current';
                            $isExpired = !empty($evidenceDetail['valid_until']) && strtotime($evidenceDetail['valid_until']) < time();
                            $isExpiring = !empty($evidenceDetail['valid_until']) && !$isExpired && strtotime($evidenceDetail['valid_until']) < strtotime('+30 days');
                            if ($isExpired) $evStatus = 'expired';
                            elseif ($isExpiring) $evStatus = 'expiring';
                            ?>
                            <span class="status-badge status-<?php echo e($evStatus); ?>"><?php echo e(ucfirst($evStatus)); ?></span>
                        </div>
                    </div>
                    <div class="detail-item">
                        <div class="label"><?php echo e(t('grc-evidence.collection_method')); ?></div>
                        <div class="value"><?php echo e(ucfirst($evidenceDetail['collection_method'] ?? '-')); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="label"><?php echo e(t('grc-evidence.collected_at')); ?></div>
                        <div class="value"><?php echo $evidenceDetail['collected_at'] ? e(date('M j, Y g:i A', strtotime($evidenceDetail['collected_at']))) : '-'; ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="label"><?php echo e(t('grc-evidence.valid_until')); ?></div>
                        <div class="value"><?php echo $evidenceDetail['valid_until'] ? e(date('M j, Y', strtotime($evidenceDetail['valid_until']))) : e(t('grc-evidence.no_expiry')); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="label"><?php echo e(t('grc-evidence.uploaded_by')); ?></div>
                        <div class="value"><?php echo e($evidenceDetail['created_by_name'] ?? '-'); ?></div>
                    </div>
                </div>
                <?php if (!empty($evidenceDetail['description'])): ?>
                <p style="font-size:13px;color:#374151;margin:0 0 16px;"><?php echo e($evidenceDetail['description']); ?></p>
                <?php endif; ?>

                <?php if (!empty($evidenceDetail['external_url'])): ?>
                <div style="margin-top:12px;padding:12px 16px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:6px;display:flex;align-items:center;gap:10px;">
                    <span style="font-size:18px;">&#128279;</span>
                    <div style="flex:1;min-width:0;">
                        <a href="<?php echo e($evidenceDetail['external_url']); ?>" target="_blank" rel="noopener" style="font-size:13px;font-weight:500;color:#1e40af;word-break:break-all;"><?php echo e($evidenceDetail['external_url']); ?></a>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($evidenceDetail['file_name'])): ?>
                <div style="margin-top:12px;padding:12px 16px;background:#f3f4f6;border-radius:6px;display:flex;align-items:center;justify-content:space-between;">
                    <div>
                        <strong style="font-size:13px;"><?php echo e($evidenceDetail['file_name']); ?></strong>
                        <span style="font-size:12px;color:#6b7280;margin-left:8px;"><?php echo $evidenceDetail['file_size'] ? e(number_format($evidenceDetail['file_size'] / 1024, 1) . ' KB') : ''; ?></span>
                        <?php if (!empty($evidenceDetail['signature_key_id'])): ?>
                        <div style="font-size:11px;color:#065f46;margin-top:4px;"><?php echo e(t('grc-evidence.signed_by')); ?>: <?php echo e($evidenceDetail['signature_key_id']); ?> &middot; SHA-256 <code><?php echo e($evidenceDetail['content_sha256'] ?? ''); ?></code></div>
                        <?php endif; ?>
                    </div>
                    <div style="display:flex;gap:8px;">
                        <a href="grc-evidence.php?download=<?php echo (int)$evidenceDetail['id']; ?>" class="btn btn-sm btn-outline"><?php echo e(t('grc-evidence.download')); ?></a>
                        <?php if (!$readOnly && isset($ctestLocked[(int)$evidenceDetail['id']])): ?>
                        <span class="ctest-locked" title="<?php echo e(t('grc-evidence.control_test_locked')); ?>"><?php echo e(t('grc-evidence.owned_by_test')); ?></span>
                        <?php elseif (!$readOnly): ?>
                        <form method="post" style="display:inline;" data-confirm="Delete this evidence permanently? This removes all control and assessment links.">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="evidence_id" value="<?php echo (int)$evidenceDetail['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger"><?php echo e(t('grc-evidence.delete')); ?></button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Linked Controls -->
            <div class="detail-card">
                <h3><?php echo e(t('grc-evidence.linked_controls')); ?></h3>
                <?php if (!empty($evidenceDetail['controls'])): ?>
                <table class="grc-table">
                    <thead><tr><th><?php echo e(t('grc-evidence.reference')); ?></th><th><?php echo e(t('grc-evidence.col_title')); ?></th><th><?php echo e(t('grc-evidence.status')); ?></th><?php if (!$readOnly): ?><th><?php echo e(t('grc-evidence.actions')); ?></th><?php endif; ?></tr></thead>
                    <tbody>
                    <?php foreach ($evidenceDetail['controls'] as $ctrl): ?>
                    <tr>
                        <td><a href="grc-controls.php?view=<?php echo (int)$ctrl['id']; ?>" style="color:#3b82f6;text-decoration:none;"><?php echo e($ctrl['control_ref']); ?></a></td>
                        <td><?php echo e($ctrl['title']); ?></td>
                        <td><?php echo e(ucfirst(str_replace('_', ' ', $ctrl['implementation_status']))); ?></td>
                        <?php if (!$readOnly): ?>
                        <td>
                            <?php if (in_array((int)$ctrl['id'], $ctestLocked[(int)$evidenceDetail['id']] ?? [], true)): ?>
                            <span class="ctest-locked"><?php echo e(t('grc-evidence.owned_by_test')); ?></span>
                            <?php else: ?>
                            <form method="post" style="display:inline;" data-confirm="Unlink this control?">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="action" value="unlink_control">
                                <input type="hidden" name="evidence_id" value="<?php echo (int)$evidenceDetail['id']; ?>">
                                <input type="hidden" name="control_id" value="<?php echo (int)$ctrl['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger"><?php echo e(t('grc-evidence.unlink')); ?></button>
                            </form>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p style="color:#6b7280;font-size:13px;"><?php echo e(t('grc-evidence.no_controls_linked')); ?></p>
                <?php endif; ?>

                <?php if (!$readOnly): ?>
                <form method="post" style="display:flex;gap:8px;align-items:flex-end;margin-top:12px;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="link_control">
                    <input type="hidden" name="evidence_id" value="<?php echo (int)$evidenceDetail['id']; ?>">
                    <div style="flex:1;">
                        <label style="font-size:12px;color:#6b7280;"><?php echo e(t('grc-evidence.link_control')); ?></label>
                        <select name="control_id" required style="width:100%;padding:7px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                            <option value=""><?php echo e(t('grc-evidence.select_control')); ?></option>
                            <?php foreach ($allControls as $ac): ?>
                            <option value="<?php echo (int)$ac['id']; ?>"><?php echo e($ac['control_ref']); ?> - <?php echo e($ac['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary"><?php echo e(t('grc-evidence.link')); ?></button>
                </form>
                <?php endif; ?>
            </div>

            <?php elseif (isset($_GET['new']) && !$readOnly): ?>
            <!-- Upload Form -->
            <a href="grc-evidence.php" class="back-link">&larr; <?php echo e(t('grc-evidence.back_to_library')); ?></a>

            <div class="grc-form">
                <h3 style="margin:0 0 16px;font-size:16px;color:#333;"><?php echo e(t('grc-evidence.upload_evidence')); ?></h3>
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="upload">

                    <label for="title"><?php echo e(t('grc-evidence.field_title')); ?></label>
                    <input type="text" id="title" name="title" required placeholder="<?php echo e(t('grc-evidence.title_placeholder')); ?>">

                    <label for="description"><?php echo e(t('grc-evidence.description')); ?></label>
                    <textarea id="description" name="description" placeholder="<?php echo e(t('grc-evidence.description_placeholder')); ?>"></textarea>

                    <div class="form-row">
                        <div>
                            <label for="evidence_type"><?php echo e(t('grc-evidence.evidence_type')); ?></label>
                            <select id="evidence_type" name="evidence_type">
                                <option value="document"><?php echo e(t('grc-evidence.type_document')); ?></option>
                                <option value="screenshot"><?php echo e(t('grc-evidence.type_screenshot')); ?></option>
                                <option value="api_log"><?php echo e(t('grc-evidence.type_api_log')); ?></option>
                                <option value="report"><?php echo e(t('grc-evidence.type_report')); ?></option>
                                <option value="configuration"><?php echo e(t('grc-evidence.type_configuration')); ?></option>
                                <option value="certificate"><?php echo e(t('grc-evidence.type_certificate')); ?></option>
                                <option value="policy"><?php echo e(t('grc-evidence.type_policy')); ?></option>
                                <option value="automated"><?php echo e(t('grc-evidence.type_automated')); ?></option>
                                <option value="manual_upload"><?php echo e(t('grc-evidence.type_manual_upload')); ?></option>
                            </select>
                        </div>
                        <div>
                            <label for="valid_until"><?php echo e(t('grc-evidence.valid_until_optional')); ?></label>
                            <input type="date" id="valid_until" name="valid_until">
                        </div>
                    </div>

                    <label for="external_url"><?php echo e(t('grc-evidence.external_url')); ?></label>
                    <input type="url" id="external_url" name="external_url" placeholder="https://..." style="margin-bottom:12px;">

                    <label for="evidence_file"><?php echo e(t('grc-evidence.evidence_file')); ?></label>
                    <input type="file" id="evidence_file" name="evidence_file" style="padding:6px;">

                    <label><?php echo e(t('grc-evidence.link_to_controls')); ?></label>
                    <div style="border:1px solid #d1d5db;border-radius:6px;max-height:180px;overflow-y:auto;padding:8px 12px;background:#fff;">
                        <?php if (empty($allControls)): ?>
                        <span style="color:#6b7280;font-size:13px;"><?php echo e(t('grc-evidence.no_controls_available')); ?></span>
                        <?php else: ?>
                        <?php foreach ($allControls as $ac): ?>
                        <label style="display:flex;align-items:center;gap:8px;padding:4px 0;font-size:13px;cursor:pointer;font-weight:normal;">
                            <input type="checkbox" name="control_ids[]" value="<?php echo (int)$ac['id']; ?>" style="margin:0;">
                            <span><?php echo e($ac['control_ref']); ?> - <?php echo e($ac['title']); ?></span>
                        </label>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <small style="color:#6b7280;font-size:11px;"><?php echo e(t('grc-evidence.select_controls_hint')); ?></small>

                    <div style="margin-top:8px;">
                        <button type="submit" class="btn btn-primary"><?php echo e(t('grc-evidence.upload_evidence')); ?></button>
                        <a href="grc-evidence.php" class="btn btn-outline"><?php echo e(t('grc-evidence.cancel')); ?></a>
                    </div>
                </form>
            </div>

            <?php else: ?>
            <?php
            // Open control evidence requests that an open-ctem monitor can answer.
            $ctemSvc = new OpenCtemEvidenceService();
            $ctemRequests = [];
            if ($ctemSvc->isConfigured() && ($ctemCtl = $ctemSvc->ctemBackedControlIds())) {
                $ph = implode(',', array_map('intval', $ctemCtl));
                $ctemRequests = $db->fetchAll(
                    "SELECT er.id, er.title, er.status, er.due_date, ic.control_ref
                       FROM grc_evidence_requests er JOIN grc_internal_controls ic ON ic.id = er.control_id
                      WHERE er.status IN ('pending', 'in_progress', 'rejected') AND er.control_id IN ({$ph})
                      ORDER BY er.due_date IS NULL, er.due_date, er.id LIMIT 50");
            }
            ?>
            <?php if ($ctemRequests): ?>
            <div class="detail-card">
                <h3><?php echo e(t('grc-evidence.ctem_requests')); ?></h3>
                <table class="grc-table">
                    <thead><tr><th><?php echo e(t('grc-evidence.ctem_request')); ?></th><th><?php echo e(t('grc-evidence.ctem_control')); ?></th><th><?php echo e(t('grc-evidence.status')); ?></th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($ctemRequests as $cr): ?>
                    <tr>
                        <td><?php echo e($cr['title']); ?><?php if ($cr['due_date']): ?><br><span style="font-size:11px;color:#6b7280;"><?php echo e(date('M j, Y', strtotime($cr['due_date']))); ?></span><?php endif; ?></td>
                        <td><?php echo e($cr['control_ref']); ?></td>
                        <td><?php echo e(ucfirst(str_replace('_', ' ', $cr['status']))); ?></td>
                        <td><?php if (!$readOnly): ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="action" value="ctem_collect_request">
                                <input type="hidden" name="request_id" value="<?php echo (int)$cr['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline"><?php echo e(t('grc-evidence.ctem_collect')); ?></button>
                            </form>
                        <?php endif; ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
            <!-- Evidence List -->
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <form method="get" class="filter-bar">
                    <div>
                        <label><?php echo e(t('grc-evidence.type')); ?></label>
                        <select name="type" class="auto-submit">
                            <option value=""><?php echo e(t('grc-evidence.all_types')); ?></option>
                            <?php foreach (['document', 'screenshot', 'api_log', 'report', 'configuration', 'certificate', 'policy', 'automated', 'manual_upload'] as $t): ?>
                            <option value="<?php echo e($t); ?>" <?php echo ($_GET['type'] ?? '') === $t ? 'selected' : ''; ?>><?php echo e(ucfirst($t)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label><?php echo e(t('grc-evidence.status')); ?></label>
                        <select name="status" class="auto-submit">
                            <option value=""><?php echo e(t('grc-evidence.all_statuses')); ?></option>
                            <option value="current" <?php echo ($_GET['status'] ?? '') === 'current' ? 'selected' : ''; ?>><?php echo e(t('grc-evidence.status_current')); ?></option>
                            <option value="expired" <?php echo ($_GET['status'] ?? '') === 'expired' ? 'selected' : ''; ?>><?php echo e(t('grc-evidence.status_expired')); ?></option>
                            <option value="superseded" <?php echo ($_GET['status'] ?? '') === 'superseded' ? 'selected' : ''; ?>><?php echo e(t('grc-evidence.status_superseded')); ?></option>
                            <option value="draft" <?php echo ($_GET['status'] ?? '') === 'draft' ? 'selected' : ''; ?>><?php echo e(t('grc-evidence.status_draft')); ?></option>
                        </select>
                    </div>
                    <div>
                        <label><?php echo e(t('grc-evidence.expiry')); ?></label>
                        <select name="expiry" class="auto-submit">
                            <option value=""><?php echo e(t('grc-evidence.all')); ?></option>
                            <option value="expired" <?php echo ($_GET['expiry'] ?? '') === 'expired' ? 'selected' : ''; ?>><?php echo e(t('grc-evidence.status_expired')); ?></option>
                            <option value="expiring_30d" <?php echo ($_GET['expiry'] ?? '') === 'expiring_30d' ? 'selected' : ''; ?>><?php echo e(t('grc-evidence.expiring_30')); ?></option>
                            <option value="valid" <?php echo ($_GET['expiry'] ?? '') === 'valid' ? 'selected' : ''; ?>><?php echo e(t('grc-evidence.valid')); ?></option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-outline btn-sm" style="margin-bottom:0;"><?php echo e(t('grc-evidence.filter')); ?></button>
                </form>
                <?php if (!$readOnly): ?>
                <a href="grc-evidence.php?new=1" class="btn btn-primary">+ <?php echo e(t('grc-evidence.upload_evidence')); ?></a>
                <?php endif; ?>
            </div>

            <table class="grc-table">
                <thead>
                    <tr>
                        <th><?php echo e(t('grc-evidence.reference')); ?></th>
                        <th><?php echo e(t('grc-evidence.col_title')); ?></th>
                        <th><?php echo e(t('grc-evidence.type')); ?></th>
                        <th><?php echo e(t('grc-evidence.status')); ?></th>
                        <th><?php echo e(t('grc-evidence.valid_until')); ?></th>
                        <th><?php echo e(t('grc-evidence.controls')); ?></th>
                        <th><?php echo e(t('grc-evidence.collected')); ?></th>
                        <?php if (!$readOnly): ?><th><?php echo e(t('grc-evidence.actions')); ?></th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($evidence)): ?>
                    <tr><td colspan="<?php echo $readOnly ? 7 : 8; ?>" style="text-align:center;color:#6b7280;padding:30px;"><?php echo e(t('grc-evidence.no_evidence')); ?></td></tr>
                    <?php else: ?>
                    <?php foreach ($evidence as $ev):
                        $isExp = !empty($ev['valid_until']) && strtotime($ev['valid_until']) < time();
                        $isExpSoon = !empty($ev['valid_until']) && !$isExp && strtotime($ev['valid_until']) < strtotime('+30 days');
                        $statusClass = $isExp ? 'expired' : ($isExpSoon ? 'expiring' : ($ev['status'] ?? 'current'));
                        $statusText = $isExp ? 'Expired' : ($isExpSoon ? 'Expiring Soon' : ucfirst($ev['status'] ?? 'current'));
                    ?>
                    <tr>
                        <td><a href="grc-evidence.php?view=<?php echo (int)$ev['id']; ?>" style="color:#3b82f6;font-weight:500;"><?php echo e($ev['evidence_ref']); ?></a></td>
                        <td>
                            <?php echo e($ev['title']); ?>
                            <?php if (!empty($ev['external_url'])): ?>
                            <br><a href="<?php echo e($ev['external_url']); ?>" target="_blank" rel="noopener" style="font-size:11px;color:#6b7280;">&#128279; <?php echo e(strlen($ev['external_url']) > 50 ? substr($ev['external_url'], 0, 50) . '...' : $ev['external_url']); ?></a>
                            <?php endif; ?>
                        </td>
                        <td><?php echo e(ucfirst($ev['evidence_type'] ?? '-')); ?></td>
                        <td><span class="status-badge status-<?php echo e($statusClass); ?>"><?php echo e($statusText); ?></span></td>
                        <td><?php echo $ev['valid_until'] ? e(date('M j, Y', strtotime($ev['valid_until']))) : '-'; ?></td>
                        <td style="text-align:center;"><?php echo (int)$ev['linked_controls']; ?></td>
                        <td><?php echo $ev['collected_at'] ? e(date('M j, Y', strtotime($ev['collected_at']))) : '-'; ?></td>
                        <?php if (!$readOnly): ?>
                        <td>
                            <?php if (isset($ctestLocked[(int)$ev['id']])): ?>
                            <span class="ctest-locked"><?php echo e(t('grc-evidence.owned_by_test')); ?></span>
                            <?php else: ?>
                            <form method="post" style="display:inline;" data-confirm="Delete evidence &quot;<?php echo e($ev['evidence_ref']); ?>&quot;? This removes all control and assessment links and cannot be undone.">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="evidence_id" value="<?php echo (int)$ev['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger"><?php echo e(t('grc-evidence.delete')); ?></button>
                            </form>
                            <?php endif; ?>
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
                            <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="Footer Logo" style="max-height: 45px;">
                        </a>
                    <?php endif; ?>
                    <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                </div>
                <p class="rights" style="margin: 0;">
                    <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                    <span class="copyright-year"><?php echo date('Y'); ?></span>
                    <span>.&nbsp;</span>
                    <span><?php echo e(t('grc-evidence.all_rights_reserved')); ?></span>
                </p>
            </div>
        </div>
    </footer>
</div>

<script nonce="<?php echo cspNonce(); ?>">
(function() {
    // Auto-submit filter dropdowns on change
    document.querySelectorAll('.auto-submit').forEach(function(sel) {
        sel.addEventListener('change', function() { this.form.submit(); });
    });

    // Confirm dialogs for forms with data-confirm
    document.addEventListener('submit', function(e) {
        var form = e.target.closest('form[data-confirm]');
        if (form) {
            if (!confirm(form.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        }
    });
})();
</script>
<?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
