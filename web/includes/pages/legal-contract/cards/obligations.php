<?php
// Legal contract page, card #obligations: what has to be done under this signed contract, by whom and by when.
// Page scope variables; see legal-contract.php. One item is worked on in contract-obligation.php.
if (in_array($clm['status'], ContractService::CLOSED, true)):
$obRules = (new ContractObligations($db, $clmSvc))->forContract($clmCtx, $clmId);
$obWhen = function (array $o): string {
    if ($o['kind'] === 'event' ? !$o['term_key'] && $o['offset_n'] === null : !$o['first_due']) return t('contracts.ob_when_missing');
    if ($o['kind'] === 'once') return (string)$o['first_due'];
    if ($o['kind'] === 'repeat') return t('contracts.ob_when_repeat', (int)$o['every_months'], (string)$o['first_due']);
    return $o['term_key'] ? t('contracts.ob_when_term', t('contracts.tm_k_' . $o['term_key'])) : t('contracts.ob_when_event', (int)$o['offset_n'], t('contracts.ob_u_' . $o['offset_unit']));
};
$obPost = function (string $op, int $id = 0) use ($clmId, $csrfToken): void {
    echo '<form method="post" action="legal-contract.php?id=', (int)$clmId, '" data-disable-on-submit style="margin:6px 0;"><input type="hidden" name="csrf_token" value="', e($csrfToken),
         '"><input type="hidden" name="op" value="', $op, '"><input type="hidden" name="obligation_id" value="', $id, '">';
};
$obReason = fn(int $id): string => '<div class="wide"><input name="reason" required minlength="' . ContractObligations::REASON_MIN . '" maxlength="500" aria-label="' . e(t('contracts.ob_reason')) . '" placeholder="' . e(t('contracts.ob_reason')) . '"></div>';
$obTone = ['done' => 'lvl-later', 'waived' => 'lvl-later', 'sent' => 'lvl-soon', 'open' => 'lvl-soon'];
?>
<div class="clm-card" id="obligations">
    <h2><?php echo e(t('contracts.ob_heading')); ?></h2>
    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.ob_help')); ?></p>
    <?php if (!$obRules): ?><p class="clm-small" id="obNone"><?php echo e(t('contracts.ob_none')); ?></p><?php endif; ?>
    <?php foreach ($obRules as $ob): $obRid = (int)$ob['id']; ?>
    <div class="clm-ob" data-obligation="<?php echo $obRid; ?>" data-status="<?php echo e($ob['status']); ?>" style="border-top:1px solid #e5e7eb; padding:10px 0;">
        <strong><?php echo e($ob['title']); ?></strong> <span class="clm-rn-pill <?php echo $ob['status'] === 'confirmed' ? 'lvl-later' : 'lvl-soon'; ?>"><?php echo e(t('contracts.ob_rule_' . $ob['status'])); ?></span><?php if ($ob['method'] === 'ai'): ?> <span class="clm-small"><?php echo e(t('contracts.ob_by_ai')); ?></span><?php endif; ?>
        <div class="clm-small"><?php echo e(t('contracts.ob_who_' . $ob['who'])); ?> · <?php echo e($obWhen($ob)); ?> · <?php echo e(t('contracts.ob_owner')); ?>: <?php echo e((string)($ob['owner_name'] ?? '-')); ?><?php if ($ob['owner_id'] && !$ob['owner_active']): ?> (<?php echo e(t('contracts.ob_inactive')); ?>)<?php endif; ?><?php if ($ob['source_locator'] !== ''): ?> · <?php echo e($ob['source_locator']); ?><?php endif; ?></div>
        <?php if ($ob['source_quote'] !== ''): ?><details class="clm-small"><summary><?php echo e(t('contracts.tm_quote')); ?></summary><blockquote style="margin:4px 0;"><?php echo nl2br(e($ob['source_quote'])); ?></blockquote></details><?php endif; ?>
        <?php if ($ob['close_reason'] !== ''): ?><div class="clm-small"><?php echo e($ob['close_reason']); ?></div><?php endif; ?>
        <?php if ($ob['items']): ?>
        <table class="clm-ai-table" style="margin-top:6px;"><tbody>
            <?php foreach (array_slice($ob['items'], 0, 12) as $it): ?>
            <tr data-item="<?php echo (int)$it['id']; ?>" data-state="<?php echo e($it['state']); ?>">
                <td><a href="contract-obligation.php?id=<?php echo (int)$it['id']; ?>"><?php echo e($ob['kind'] === 'event' ? $it['item_key'] : t('contracts.ob_due')); ?></a></td>
                <td<?php echo $it['overdue'] ? ' style="color:#b91c1c;"' : ''; ?>><?php echo e($it['due_at'] ? ContractService::localTime($it['due_at']) : t($it['unclear'] ? 'contracts.ob_due_unclear' : 'contracts.ob_due_unknown')); ?><?php if ($it['overdue']): ?> <?php echo e(t('contracts.ob_overdue')); ?><?php endif; ?></td>
                <td><span class="clm-rn-pill <?php echo $obTone[$it['state']] ?? 'lvl-soon'; ?>"><?php echo e(t('contracts.ob_st_' . $it['state'])); ?></span><?php if ($it['late']): ?> <?php echo e(t('contracts.ob_late')); ?><?php endif; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody></table>
        <?php if (count($ob['items']) > 12): ?><div class="clm-small"><?php echo e(t('contracts.ob_more', count($ob['items']) - 12)); ?></div><?php endif; ?>
        <?php endif; ?>
        <?php if ($clmLegalSide && $ob['status'] === 'proposed'): ?>
        <details class="clm-small" data-ob-confirm><summary class="clm-btn clm-btn-sm" style="margin-top:6px;"><?php echo e(t('contracts.ob_look')); ?></summary>
            <?php $obPost('obligation_confirm', $obRid); $obKey = $obRid; require __DIR__ . '/obligation-form.php'; ?>
            <button type="submit" class="clm-btn clm-btn-sm" style="margin-top:6px;"><?php echo e(t('contracts.ob_confirm')); ?></button></form>
            <?php $obPost('obligation_dismiss', $obRid); ?><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('contracts.ob_dismiss')); ?></button></form></details>
        <?php elseif ($clmLegalSide && $ob['status'] === 'confirmed'): ?>
            <?php if ($ob['kind'] === 'event'): ?>
            <details class="clm-small" data-ob-event><summary><?php echo e(t('contracts.ob_event_add')); ?></summary>
                <?php $obPost('obligation_event', $obRid); ?><div class="clm-grid">
                    <div><label for="obe_<?php echo $obRid; ?>"><?php echo e(t('contracts.ob_event_ref')); ?></label><input id="obe_<?php echo $obRid; ?>" name="ref" required maxlength="80"></div>
                    <div><label for="obt_<?php echo $obRid; ?>"><?php echo e(t('contracts.ob_event_at')); ?></label><input id="obt_<?php echo $obRid; ?>" type="datetime-local" name="trigger_at" max="<?php echo e(date('Y-m-d\TH:i')); ?>"></div></div>
                    <div><?php echo e(t('contracts.ob_event_help')); ?></div>
                    <button type="submit" class="clm-btn clm-btn-sm"><?php echo e(t('contracts.save')); ?></button></form></details>
            <?php endif; ?>
            <details class="clm-small" data-ob-change><summary><?php echo e(t('contracts.ob_change')); ?></summary>
                <p><?php echo e(t('contracts.ob_change_help')); ?></p>
                <?php $obPost('obligation_replace', $obRid); $obKey = $obRid; require __DIR__ . '/obligation-form.php'; echo $obReason($obRid); ?>
                <button type="submit" class="clm-btn clm-btn-sm" style="margin-top:6px;"><?php echo e(t('contracts.ob_change_save')); ?></button></form></details>
            <details class="clm-small" data-ob-close><summary><?php echo e(t('contracts.ob_close')); ?></summary>
                <?php $obPost('obligation_close', $obRid); echo $obReason($obRid); ?><button type="submit" class="clm-btn clm-btn-outline clm-btn-sm" style="margin-top:6px;"><?php echo e(t('contracts.ob_close')); ?></button></form></details>
        <?php elseif ($clmLegalSide && array_intersect(['open', 'sent', 'waived'], array_column($ob['items'], 'state'))): ?>
            <details class="clm-small" data-ob-reassign><summary><?php echo e(t('contracts.ob_reassign')); ?></summary>
                <?php $obPost('obligation_reassign', $obRid); ?><div class="clm-grid">
                    <?php foreach (['owner', 'backup'] as $obP): ?><div><label for="obr<?php echo $obRid . '_' . $obP; ?>"><?php echo e(t('contracts.ob_' . $obP)); ?></label>
                    <?php $pp = ['id' => 'obr' . $obRid . '_' . $obP, 'name' => $obP . '_id', 'role' => 'obligation', 'contract' => $clmId,
                        'value' => (int)$ob[$obP . '_id'], 'label' => (string)$ob[$obP . '_name']]; require __DIR__ . '/../people-picker.php'; ?></div><?php endforeach; ?></div>
                <button type="submit" class="clm-btn clm-btn-sm" style="margin-top:6px;"><?php echo e(t('contracts.save')); ?></button></form></details>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php if ($clmLegalSide && (new ContractReviewService($db))->enabled()): ?>
    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="obFind" data-disable-on-submit data-ai-run="<?php echo e(t('contracts.ob_find')); ?>" style="margin:8px 0;">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="obligation_find">
        <button type="submit" class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('contracts.ob_find')); ?></button> <span class="clm-small"><?php echo e(t('contracts.ob_find_help')); ?></span>
    </form>
    <?php endif; ?>
    <?php if ($clmLegalSide): ?>
    <details style="margin-top:8px;" id="obAdd"><summary class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('contracts.ob_add')); ?></summary>
        <?php $obPost('obligation_add'); $ob = []; $obKey = 'n'; require __DIR__ . '/obligation-form.php'; ?>
        <div class="clm-small"><?php echo e(t('contracts.ob_add_help')); ?></div>
        <button type="submit" class="clm-btn" style="margin-top:8px;"><?php echo e(t('contracts.ob_add')); ?></button></form>
    </details>
    <?php endif; ?>
</div>
<script src="app/js/contract-obligations.js?v=1" nonce="<?php echo cspNonce(); ?>" defer></script>
<?php endif; ?>
