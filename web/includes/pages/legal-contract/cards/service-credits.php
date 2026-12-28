<?php
// Legal contract page, card #serviceCredits: the uptime this signed contract promises and the credits for missing it.
// Page scope variables; see legal-contract.php. Downtime, months and money are worked on in contract-sla.php.
if (in_array($clm['status'], ContractService::CLOSED, true)):
$slSvc = new ContractSla($db, $clmSvc);
$slAll = $slSvc->forContract($clmCtx, $clmId);
$slPost = function (string $step, int $id = 0) use ($clmId, $csrfToken): void {
    echo '<form method="post" action="legal-contract.php?id=', (int)$clmId, '" data-disable-on-submit data-sla-step="', $step, '" style="margin:6px 0;"><input type="hidden" name="csrf_token" value="', e($csrfToken),
         '"><input type="hidden" name="op" value="sla"><input type="hidden" name="step" value="', $step, '"><input type="hidden" name="sla_id" value="', $id, '">';
};
$slWhy = '<div class="wide"><input name="reason" required minlength="' . ContractSla::REASON_MIN . '" maxlength="500" aria-label="' . e(t('contracts.ob_reason')) . '" placeholder="' . e(t('contracts.ob_reason')) . '"></div>';
?>
<div class="clm-card" id="serviceCredits">
    <h2><?php echo e(t('contracts.sl_heading')); ?></h2>
    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.sl_help')); ?></p>
    <?php if (!$slAll): ?><p class="clm-small" id="slNone"><?php echo e(t('contracts.sl_none')); ?></p><?php endif; ?>
    <?php foreach ($slAll as $sc): $sl = $sc['rule']; $slId = (int)$sl['id']; $slOther = $clmLegalSide && $sl['status'] !== 'closed' ? $slSvc->otherTarget($clmCtx, $clmId, (int)$sl['target']) : null; ?>
    <div data-sla="<?php echo (int)$sc['chain']; ?>" data-status="<?php echo e($sl['status']); ?>" style="border-top:1px solid #e5e7eb; padding:10px 0;">
        <?php if ($sl['status'] === 'proposed'): ?><strong><?php echo e($sl['title']); ?></strong><?php else: ?><a href="contract-sla.php?id=<?php echo (int)$sc['chain']; ?>"><strong><?php echo e($sl['title']); ?></strong></a><?php endif; ?>
        <span class="clm-rn-pill <?php echo $sl['status'] === 'confirmed' ? 'lvl-later' : 'lvl-soon'; ?>"><?php echo e(t('contracts.ob_rule_' . $sl['status'])); ?></span>
        <div class="clm-small"><?php require __DIR__ . '/../../contract-sla/rule.php'; ?></div>
        <div class="clm-small"><?php echo e(t('contracts.ob_owner')); ?>: <?php echo e((string)($sl['owner_name'] ?? '-')); ?><?php if ($sl['owner_id'] && !$sl['owner_active']): ?> (<?php echo e(t('contracts.ob_inactive')); ?>)<?php endif; ?><?php if ($sl['backup_name']): ?> · <?php echo e(t('contracts.ob_backup')); ?>: <?php echo e($sl['backup_name']); ?><?php endif; ?></div>
        <?php if ($slOther !== null): ?><div class="clm-banner clm-banner-err" style="margin:6px 0;" data-sla-other><?php echo e(t('contracts.sl_other_target', $slOther)); ?></div><?php endif; ?>
        <?php if ($sl['source_quote'] !== ''): ?><details class="clm-small"><summary><?php echo e(t('contracts.tm_quote')); ?></summary><blockquote style="margin:4px 0;"><?php echo nl2br(e($sl['source_quote'])); ?></blockquote></details><?php endif; ?>
        <?php if ($sl['close_reason'] !== ''): ?><div class="clm-small"><?php echo e($sl['close_reason']); ?></div><?php endif; ?>
        <?php if ($sc['waiting']): ?><p class="clm-small" data-sla-waiting><a href="contract-sla.php?id=<?php echo (int)$sc['chain']; ?>"><?php echo e(t('contracts.sl_waiting', count($sc['waiting']))); ?></a></p><?php endif; ?>
        <?php if ($sc['months']): ?>
        <table class="clm-ai-table clm-sl-table"><thead><tr><th><?php echo e(t('contracts.sl_month')); ?></th><th><?php echo e(t('contracts.sl_uptime')); ?></th><th><?php echo e(t('contracts.sl_credit')); ?></th><th><?php echo e(t('contracts.sl_owed')); ?></th></tr></thead><tbody>
            <?php foreach (array_slice($sc['months'], 0, 12) as $sx): ?>
            <tr data-month="<?php echo e($sx['month']); ?>" data-state="<?php echo e($sx['state']); ?>"><td><?php echo e($sx['month']); ?></td>
                <td><?php echo $sx['eligible_s'] !== null ? e(ContractSlaMath::shown((int)$sx['eligible_s'], (int)$sx['down_s'])) . '% · ' : ''; ?><?php echo e(t('contracts.sl_st_' . $sx['state'])); ?></td>
                <td><?php echo $sx['state'] === 'missed' ? e(ContractSla::money((int)$sx['credit_minor'], $sx['currency'])) : '-'; ?></td>
                <td><?php echo $sx['state'] === 'missed' ? e(ContractSla::money((int)$sx['owed'], $sx['currency'])) . ' · ' . e(t('contracts.sl_c_' . $sx['claim'])) : '-'; ?></td></tr>
            <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
        <?php if ($sc['repeated']): ?>
        <div class="clm-banner clm-banner-err" style="margin:6px 0;" data-sla-repeated><?php echo e(t('contracts.sl_repeated', $sc['repeated'][1], $sc['repeated'][0])); ?>
            <?php if ($clmLegalSide): $slPost('seen', (int)$sc['chain']); ?><input type="hidden" name="month" value="<?php echo e($sc['repeated'][0]); ?>"><?php echo $slWhy; ?><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm" style="margin-top:6px;"><?php echo e(t('contracts.sl_seen')); ?></button></form><?php endif; ?></div>
        <?php endif; ?>
        <?php if ($clmLegalSide && $sl['status'] === 'proposed'): ?>
            <div class="clm-row"><?php $slPost('confirm', $slId); ?><button type="submit" class="clm-btn clm-btn-sm"><?php echo e(t('contracts.ob_confirm')); ?></button></form>
            <?php $slPost('dismiss', $slId); ?><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('contracts.ob_dismiss')); ?></button></form></div>
        <?php elseif ($clmLegalSide): ?>
            <?php if ($sl['status'] === 'confirmed'): ?>
            <details class="clm-small" data-sla-change><summary><?php echo e(t('contracts.ob_change')); ?></summary><p><?php echo e(t('contracts.sl_change_help')); ?></p>
                <?php $slPost('replace', $slId); $slKey = $slId; require __DIR__ . '/sla-form.php'; echo $slWhy; ?>
                <button type="submit" class="clm-btn clm-btn-sm" style="margin-top:6px;"><?php echo e(t('contracts.ob_change_save')); ?></button></form></details>
            <details class="clm-small" data-sla-close><summary><?php echo e(t('contracts.sl_close')); ?></summary>
                <?php $slPost('close', $slId); ?><label for="slc_<?php echo $slId; ?>"><?php echo e(t('contracts.sl_f_last')); ?></label><input id="slc_<?php echo $slId; ?>" name="last_month" type="month" required placeholder="2027-12" pattern="20[0-9][0-9]-[0-9][0-9]"><?php echo $slWhy; ?>
                <button type="submit" class="clm-btn clm-btn-outline clm-btn-sm" style="margin-top:6px;"><?php echo e(t('contracts.sl_close')); ?></button></form></details>
            <?php endif; ?>
            <?php if ($sl['status'] === 'confirmed' || $sc['waiting']): ?>
            <details class="clm-small" data-sla-reassign><summary><?php echo e(t('contracts.ob_reassign')); ?></summary>
                <?php $slPost('reassign', (int)$sc['chain']); ?><div class="clm-grid">
                    <?php foreach (['owner', 'backup'] as $slP): ?><div><label for="slr<?php echo $slId . '_' . $slP; ?>"><?php echo e(t('contracts.ob_' . $slP)); ?></label>
                    <?php $pp = ['id' => 'slr' . $slId . '_' . $slP, 'name' => $slP . '_id', 'role' => 'obligation', 'contract' => $clmId,
                        'value' => (int)$sl[$slP . '_id'], 'label' => (string)$sl[$slP . '_name']]; require __DIR__ . '/../people-picker.php'; ?></div><?php endforeach; ?></div>
                <button type="submit" class="clm-btn clm-btn-sm" style="margin-top:6px;"><?php echo e(t('contracts.save')); ?></button></form></details>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php if ($clmLegalSide): ?>
    <datalist id="slZones"><?php foreach (DateTimeZone::listIdentifiers() as $z): ?><option value="<?php echo e($z); ?>"><?php endforeach; ?></datalist>
    <details style="margin-top:8px;" id="slAdd"><summary class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('contracts.sl_add')); ?></summary>
        <?php $slPost('add'); $sl = []; $slKey = 'n'; require __DIR__ . '/sla-form.php'; ?>
        <div class="clm-small"><?php echo e(t('contracts.sl_add_help')); ?></div>
        <button type="submit" class="clm-btn" style="margin-top:8px;"><?php echo e(t('contracts.sl_add')); ?></button></form>
    </details>
    <?php endif; ?>
</div>
<?php endif; ?>
