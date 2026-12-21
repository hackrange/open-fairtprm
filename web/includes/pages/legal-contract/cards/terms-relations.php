<?php
// Legal contract page, effective terms card: how this agreement relates to others (amends, supersedes...). Page scope.
?>
    <h3 style="margin:14px 0 4px; font-size:14px;"><?php echo e(t('contracts.tm_rel_heading')); ?></h3>
    <?php if (!$tmRels): ?>
    <p class="clm-small" id="tmRelNone"><?php echo e(t('contracts.tm_rel_none')); ?></p>
    <?php else: ?>
    <table class="clm-ai-table" id="tmRels">
        <tbody>
        <?php foreach ($tmRels as $rl): $rVoid = $rl['voided_at'] !== null; ?>
        <tr data-relation="<?php echo (int)$rl['id']; ?>" data-kind="<?php echo e($rl['kind']); ?>" data-direction="<?php echo e($rl['direction']); ?>"<?php echo $rVoid ? ' data-voided="1" class="clm-nt-void"' : ''; ?>>
            <td><?php
                $rOther = $rl['hidden'] ? e(t('contracts.tm_hidden')) : '<a href="legal-contract.php?id=' . (int)$rl['other_id'] . '#terms">' . e((string)$rl['other_title']) . '</a>';
                // The sentence is escaped with a marker in place of the agreement, then the (escaped) link goes in.
                echo str_replace("\x01", $rOther, e(t('contracts.tm_rel_' . $rl['direction'] . '_' . $rl['kind'], "\x01")));
                if ($rl['scope_contract_id'] !== null): ?> · <?php echo e(t('contracts.tm_only_for', (string)($rl['sc_title'] ?? t('contracts.tm_hidden')))); endif; ?>
                <?php if ($rl['effective_from'] || $rl['effective_to']): ?><div class="clm-small"><?php echo e(t('contracts.tm_period', (string)($rl['effective_from'] ?: '-'), (string)($rl['effective_to'] ?: '-'))); ?></div><?php endif; ?>
                <?php if ((string)$rl['note'] !== ''): ?><div class="clm-small"><?php echo e($rl['note']); ?></div><?php endif; ?>
                <?php if ($rVoid): ?><div class="clm-small"><span class="clm-rn-pill"><?php echo e(t('contracts.tm_st_voided')); ?></span> <?php echo e((string)$rl['void_reason']); ?></div><?php endif; ?></td>
            <td class="nowrap"><?php if ($clmLegalSide && !$rVoid && !$rl['hidden']): ?>
                <details class="clm-nt-voidf"><summary class="clm-small"><?php echo e(t('contracts.tm_void')); ?></summary>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" data-disable-on-submit>
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="op" value="relation_void"><input type="hidden" name="relation_id" value="<?php echo (int)$rl['id']; ?>">
                        <input name="void_reason" required minlength="<?php echo ContractTermsService::REASON_MIN; ?>" maxlength="500" aria-label="<?php echo e(t('contracts.tm_void_reason')); ?>" placeholder="<?php echo e(t('contracts.tm_void_reason')); ?>">
                        <button type="submit" class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('contracts.tm_void')); ?></button>
                    </form>
                </details>
            <?php endif; ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    <?php if ($clmLegalSide && $tmFamily): ?>
    <details style="margin-top:8px;" id="tmRelAdd">
        <summary class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('contracts.tm_rel_add')); ?></summary>
        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="tmRelForm" data-disable-on-submit style="margin-top:8px;">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="op" value="relation_add">
            <div class="clm-grid">
                <div><label for="tr_kind"><?php echo e(t('contracts.tm_rel_kind')); ?></label><select id="tr_kind" name="kind">
                    <?php foreach (ContractTermsService::KINDS as $rk): ?><option value="<?php echo e($rk); ?>"><?php echo e(t('contracts.tm_kind_' . $rk)); ?></option><?php endforeach; ?>
                </select></div>
                <div><label for="tr_target"><?php echo e(t('contracts.tm_rel_target')); ?></label><select id="tr_target" name="target_contract_id" required>
                    <?php foreach ($tmFamily as $f): ?><option value="<?php echo (int)$f['id']; ?>"<?php echo (int)$f['id'] === (int)$clm['parent_contract_id'] ? ' selected' : ''; ?>><?php echo e($f['title']); ?></option><?php endforeach; ?>
                </select></div>
                <div><label for="tr_scope"><?php echo e(t('contracts.tm_scope')); ?></label><select id="tr_scope" name="scope_contract_id">
                    <option value=""><?php echo e(t('contracts.tm_rel_scope_all')); ?></option>
                    <?php foreach ($tmFamily as $f): ?><option value="<?php echo (int)$f['id']; ?>"><?php echo e($f['title']); ?></option><?php endforeach; ?>
                </select></div>
                <div><label for="tr_from"><?php echo e(t('contracts.tm_from')); ?></label><input id="tr_from" type="date" name="effective_from"></div>
                <div><label for="tr_to"><?php echo e(t('contracts.tm_to')); ?></label><input id="tr_to" type="date" name="effective_to"></div>
                <div class="wide"><label for="tr_note"><?php echo e(t('contracts.tm_rel_note')); ?></label><input id="tr_note" name="note" maxlength="1000"></div>
            </div>
            <div style="margin-top:8px;"><button type="submit" class="clm-btn"><?php echo e(t('contracts.tm_save')); ?></button></div>
        </form>
    </details>
    <?php endif; ?>
