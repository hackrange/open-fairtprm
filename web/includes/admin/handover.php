<?php
if (!defined('ADMIN_DISPATCH')) { http_response_code(403); exit('Forbidden'); }
/**
 * Admin Section: Departed users and their unassigned records
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Every person removed in Admin > Users or by SCIM is listed with what they held. Their responsibilities wait here
 * as unassigned until an administrator selects some or all of them and gives them to someone, or closes the ones no
 * longer needed with a note. The ledger keeps who held each record, in which role, and who took it over, for good.
 *
 * Available from admin.php: $db, $auth, $security, $user, $isAdmin, $error, $success, $csrfToken
 */
if (!$isAdmin) {
    echo '<p>' . e(t('admin_handover.err_denied')) . '</p>';
    return;
}
$hoSvc = new UserDepartureService($db);
$hoDep = (int)($_GET['d'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['handover_op'])) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_users.err_invalid_request');
    } else {
        try {
            $ids = is_array($_POST['items'] ?? null) ? $_POST['items'] : [];
            if ($_POST['handover_op'] === 'reassign') {
                $r = $hoSvc->reassign((int)$user['id'], $ids, (int)($_POST['to'] ?? 0), (string)($_POST['note'] ?? ''));
                $success = t('admin_handover.ok_reassigned', $r['done'], $r['changed'], $r['refused']);
            } elseif ($_POST['handover_op'] === 'dismiss') {
                if (empty($_POST['dismiss_ok'])) throw new InvalidArgumentException('admin_handover.err_confirm');
                $success = t('admin_handover.ok_dismissed', $hoSvc->dismiss((int)$user['id'], $ids, (string)($_POST['note'] ?? '')));
            }
        } catch (InvalidArgumentException | RuntimeException $e) {
            $error = t($e->getMessage());
        } catch (Throwable $e) {
            error_log('handover: ' . $e->getMessage());
            $error = t('admin_handover.err_failed');
        }
    }
}

$hoList = $hoSvc->departures();
$hoOne = $hoDep ? $hoSvc->departure($hoDep) : null;
$hoItems = $hoOne ? $hoSvc->ledgerOf($hoDep) : [];
$hoPeople = $hoOne ? $hoSvc->people() : [];
$hoOpen = count(array_filter($hoItems, fn($i) => $i['status'] === 'unassigned'));
$hoWhen = fn($d) => $d ? date('Y-m-d H:i', strtotime((string)$d)) : '';
?>
<div class="page-header-bar">
    <h1 class="page-title"><?php echo e(t('admin_handover.title')); ?></h1>
    <p><?php echo e(t('admin_handover.subtitle')); ?></p>
</div>

<div class="card" id="hoDepartures">
    <?php if (!$hoList): ?>
        <p style="color: #6b7280;" id="hoNone"><?php echo e(t('admin_handover.none')); ?></p>
    <?php else: ?>
    <table>
        <thead><tr><th><?php echo e(t('admin_handover.th_person')); ?></th><th><?php echo e(t('admin_handover.th_removed')); ?></th>
            <th><?php echo e(t('admin_handover.th_by')); ?></th><th><?php echo e(t('admin_handover.th_groups')); ?></th>
            <th><?php echo e(t('admin_handover.th_waiting')); ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($hoList as $d): $g = json_decode((string)$d['groups_held'], true) ?: []; ?>
            <tr data-departure="<?php echo (int)$d['id']; ?>"<?php echo (int)$d['id'] === $hoDep ? ' style="background: #f9fafb;"' : ''; ?>>
                <td><strong><?php echo e($d['former_name']); ?></strong><br><span style="color: #6b7280; font-size: 12px;"><?php echo e($d['former_username']); ?></span></td>
                <td><?php echo e($hoWhen($d['departed_at'])); ?></td>
                <td><?php echo e($d['source'] === 'scim' ? t('admin_handover.by_scim') : (string)($d['departed_by_name'] ?? '')); ?></td>
                <td style="font-size: 12px;"><?php echo e(implode(', ', $g)); ?></td>
                <td><?php if ((int)$d['open_items']): ?><span class="badge badge-warning"><?php echo (int)$d['open_items']; ?></span><?php else: ?>0<?php endif; ?>
                    / <?php echo (int)$d['all_items']; ?></td>
                <td><a class="btn btn-sm btn-secondary" href="admin.php?section=handover&amp;d=<?php echo (int)$d['id']; ?>#hoDetail"><?php echo e(t('admin_handover.open_btn')); ?></a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php if ($hoOne): $sum = json_decode((string)$hoOne['summary'], true) ?: []; ?>
<div class="card" id="hoDetail">
    <h3 style="margin-top: 0;"><?php echo e(t('admin_handover.detail_title', $hoOne['former_name'])); ?></h3>
    <p style="font-size: 13px; color: #374151;"><?php echo e(t('admin_handover.detail_intro', $hoWhen($hoOne['departed_at']),
        $hoOne['source'] === 'scim' ? t('admin_handover.by_scim') : (string)($hoOne['departed_by_name'] ?? ''))); ?></p>
    <p style="font-size: 13px; color: #374151;" id="hoRevoked"><?php echo e(t('admin_handover.revoked_line', (int)($sum['groups'] ?? 0),
        (int)($sum['revoked']['tokens'] ?? 0) + (int)($sum['revoked']['embed_tokens'] ?? 0), (int)($sum['revoked']['sessions'] ?? 0))); ?>
        <?php if (!empty($sum['was_admin']) || !empty($sum['was_super_admin'])): ?> <?php echo e(t('admin_handover.was_admin')); ?><?php endif; ?></p>
    <?php if (!empty($sum['contract_tasks'])): ?>
        <p style="font-size: 13px;" id="hoContracts"><?php echo e(t('admin_handover.contract_tasks', (int)$sum['contract_tasks'])); ?>
            <a href="legal-contracts.php"><?php echo e(t('admin_handover.contract_link')); ?></a></p>
    <?php endif; ?>

    <form method="POST" action="admin.php?section=handover&amp;d=<?php echo (int)$hoDep; ?>#hoDetail" id="hoForm">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <table>
            <thead><tr>
                <th style="width: 28px;"><?php if ($hoOpen): ?><input type="checkbox" id="hoAll" data-select-all="items[]" aria-label="<?php echo e(t('admin_handover.select_all')); ?>"><?php endif; ?></th>
                <th><?php echo e(t('admin_handover.th_area')); ?></th><th><?php echo e(t('admin_handover.th_what')); ?></th>
                <th><?php echo e(t('admin_handover.th_record')); ?></th><th><?php echo e(t('admin_handover.th_status')); ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($hoItems as $i): $open = $i['status'] === 'unassigned'; ?>
                <tr data-item="<?php echo (int)$i['id']; ?>" data-status="<?php echo e($i['status']); ?>">
                    <td><?php if ($open): ?><input type="checkbox" name="items[]" value="<?php echo (int)$i['id']; ?>" aria-label="<?php echo e($i['label']); ?>"><?php endif; ?></td>
                    <td><?php echo e(t('admin_handover.area_' . $i['area'])); ?></td>
                    <td><?php echo e(t('admin_handover.item_' . $i['item'])); ?><?php if ($i['role'] !== '' && $i['item'] !== 'posture_tenant'): ?>
                        <span style="color: #6b7280; font-size: 12px;">(<?php echo e($i['role']); ?>)</span><?php endif; ?></td>
                    <td><?php echo e($i['label']); ?><?php if ($i['record_id'] !== null): ?> <span style="color: #9ca3af; font-size: 12px;">#<?php echo (int)$i['record_id']; ?></span><?php endif; ?></td>
                    <td style="font-size: 12px;"><?php
                        if ($open) echo '<span class="badge badge-warning">' . e(t('admin_handover.st_unassigned')) . '</span>';
                        elseif ($i['status'] === 'reassigned') echo e(t('admin_handover.st_reassigned', (string)$i['to_name'], $hoWhen($i['reassigned_at']), (string)$i['by_name']));
                        elseif ($i['status'] === 'changed') echo e(t('admin_handover.st_changed', $hoWhen($i['reassigned_at'])));
                        elseif ($i['status'] === 'dismissed') echo e(t('admin_handover.st_dismissed', (string)$i['by_name'], $hoWhen($i['reassigned_at'])));
                        else echo e(t('admin_handover.st_revoked'));
                        if (in_array($i['status'], ['reassigned', 'dismissed'], true) && (string)$i['note'] !== '') echo '<br><em>' . e($i['note']) . '</em>';
                    ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($hoOpen): ?>
        <div style="display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; margin-top: 15px;">
            <div>
                <label for="hoTo" style="display: block; font-size: 13px;"><?php echo e(t('admin_handover.to_label')); ?></label>
                <select name="to" id="hoTo" class="form-control">
                    <option value="0"><?php echo e(t('admin_handover.to_choose')); ?></option>
                    <?php foreach ($hoPeople as $p): ?><option value="<?php echo (int)$p['id']; ?>"><?php echo e(($p['full_name'] ?: $p['username']) . ' (' . $p['username'] . ')'); ?></option><?php endforeach; ?>
                </select>
            </div>
            <div style="flex: 1; min-width: 220px;">
                <label for="hoNote" style="display: block; font-size: 13px;"><?php echo e(t('admin_handover.note_label')); ?></label>
                <input type="text" name="note" id="hoNote" class="form-control" maxlength="500">
            </div>
            <button type="submit" name="handover_op" value="reassign" class="btn btn-primary" id="hoReassign"><?php echo e(t('admin_handover.reassign_btn')); ?></button>
        </div>
        <p style="font-size: 12px; color: #6b7280;"><?php echo e(t('admin_handover.reassign_hint')); ?></p>
        <details style="margin-top: 10px;" id="hoDismissBox">
            <summary style="cursor: pointer; font-size: 13px;"><?php echo e(t('admin_handover.dismiss_summary')); ?></summary>
            <p style="font-size: 13px;"><label><input type="checkbox" name="dismiss_ok" value="1" id="hoDismissOk"> <?php echo e(t('admin_handover.dismiss_confirm')); ?></label></p>
            <button type="submit" name="handover_op" value="dismiss" class="btn btn-secondary" id="hoDismiss"><?php echo e(t('admin_handover.dismiss_btn')); ?></button>
        </details>
        <?php else: ?>
        <p style="color: #065f46; font-size: 13px;" id="hoDone"><?php echo e(t('admin_handover.all_done')); ?></p>
        <?php endif; ?>
    </form>
</div>
<script src="app/js/contract-import.js"></script>
<?php endif; ?>
