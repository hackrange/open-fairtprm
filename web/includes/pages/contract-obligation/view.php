<?php
// Obligation page: what is to be done, the proof, and the forms this person may use. Page scope variables; see contract-obligation.php.
$obT = fn(?string $utc): string => $utc ? ContractService::localTime($utc) : '-';
$obForm = function (string $op) use ($csrfToken, $obId): void {
    echo '<form method="post" enctype="multipart/form-data" action="contract-obligation.php?id=', $obId, '" class="sa-form" id="ob_', $op, '" data-disable-on-submit>',
         '<input type="hidden" name="csrf_token" value="', e($csrfToken), '"><input type="hidden" name="op" value="', $op, '">';
};
$obLast = $obI['proofs'][0] ?? null;
$obNow = date('Y-m-d\TH:i');
?>
                <h1 class="page-title"><?php echo e($obI['title']); ?></h1>
                <?php if ($obFlash): ?><div class="clm-banner clm-banner-<?php echo $obFlash[0] === 'ok' ? 'ok' : 'err'; ?>" id="obFlash" role="status"><?php echo e(t($obFlash[1])); ?></div><?php endif; ?>
                <div class="sa-card" id="obItem" data-state="<?php echo e($obI['state']); ?>" data-overdue="<?php echo $obView['overdue'] ? 1 : 0; ?>">
                    <table class="sa-table">
                        <tr><th><?php echo e(t('contracts.tk_col_contract')); ?></th><td><?php if ($obView['opens']): ?><a href="legal-contract.php?id=<?php echo (int)$obView['contract']['id']; ?>#obligations"><?php echo e($obView['contract']['title']); ?></a><?php else: echo e($obView['contract']['title']); endif; ?></td></tr>
                        <tr><th><?php echo e(t('contracts.ob_who')); ?></th><td><?php echo e(t('contracts.ob_who_' . $obI['who'])); ?></td></tr>
                        <tr><th><?php echo e(t('contracts.ob_due')); ?></th><td><strong<?php echo $obView['overdue'] ? ' style="color:#b91c1c;"' : ''; ?>><?php echo e($obI['due_at'] ? $obT($obI['due_at']) : t($obI['unclear'] ? 'contracts.ob_due_unclear' : 'contracts.ob_due_unknown')); ?></strong>
                            <?php if ($obView['overdue']): ?><?php echo e(t('contracts.ob_overdue')); ?><?php endif; ?>
                            <?php if ($obI['unclear'] && $obI['due_at']): ?><div class="sa-muted"><?php echo e(t('contracts.ob_due_unclear')); ?></div><?php endif; ?></td></tr>
                        <?php if ($obI['kind'] === 'event'): ?><tr><th><?php echo e(t('contracts.ob_event')); ?></th><td><?php echo e($obI['item_key']); ?>, <?php echo e($obT($obI['trigger_at'])); ?></td></tr><?php endif; ?>
                        <tr><th><?php echo e(t('contracts.ob_state')); ?></th><td><?php echo e(t('contracts.ob_st_' . $obI['state'])); ?><?php if ($obI['state'] === 'waived') echo ' ', e((string)$obI['waived_until']); ?><?php if ($obI['late']): ?>, <?php echo e(t('contracts.ob_late')); ?><?php endif; ?></td></tr>
                        <tr><th><?php echo e(t('contracts.ob_owner')); ?></th><td><?php echo e((string)($obI['owner_name'] ?? '-')); ?><?php if ($obI['backup_name']): ?> <span class="sa-muted">(<?php echo e(t('contracts.ob_backup')); ?>: <?php echo e($obI['backup_name']); ?>)</span><?php endif; ?></td></tr>
                        <?php if ($obI['performed_at']): ?><tr><th><?php echo e(t('contracts.ob_performed')); ?></th><td><?php echo e($obT($obI['performed_at'])); ?> <span class="sa-muted"><?php echo e(t('contracts.ob_sent_by', (string)($obI['sent_name'] ?? '-'), $obT($obI['sent_at']))); ?></span></td></tr><?php endif; ?>
                        <?php if ($obI['checked_at']): ?><tr><th><?php echo e(t('contracts.ob_checked')); ?></th><td><?php echo e((string)($obI['checked_name'] ?? '-')); ?>, <?php echo e($obT($obI['checked_at'])); ?></td></tr><?php endif; ?>
                        <?php if ($obI['note'] !== ''): ?><tr><th><?php echo e(t('contracts.ob_note')); ?></th><td><?php echo nl2br(e($obI['note'])); ?></td></tr><?php endif; ?>
                    </table>
                </div>
                <?php if ($obView['opens'] && $obI['source_quote'] !== ''): ?>
                <div class="sa-card" id="obSource"><h2><?php echo e(t('contracts.tm_quote')); ?></h2><div class="sa-muted"><?php echo e($obI['source_locator']); ?></div><blockquote class="sa-msg"><?php echo nl2br(e($obI['source_quote'])); ?></blockquote></div>
                <?php endif; ?>
                <?php if ($obI['proofs']): ?>
                <div class="sa-card" id="obProofs"><h2><?php echo e(t('contracts.ob_proofs')); ?></h2>
                    <?php foreach ($obI['proofs'] as $p): ?>
                    <div class="sa-msg" data-proof="<?php echo e($p['status']); ?>"><a href="contract-obligation.php?id=<?php echo $obId; ?>&amp;proof=<?php echo (int)$p['id']; ?>"><?php echo e($p['proof_name']); ?></a>,
                        <?php echo e($obT($p['sent_at'])); ?>, <?php echo e(t('contracts.ob_pr_' . $p['status'])); ?><?php if ($p['valid_to']): ?>, <?php echo e(t('contracts.ob_valid_to')); ?> <?php echo e($p['valid_to']); ?><?php endif; ?>
                        <?php if ($p['reason'] !== ''): ?><br><?php echo e($p['reason']); ?><?php endif; ?></div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php if ($obView['as'] === 'legal' && $obI['state'] === 'open' && $obI['kind'] === 'event'): ?>
                <div class="sa-card"><h2><?php echo e(t($obI['trigger_at'] ? 'contracts.ob_start_change' : 'contracts.ob_start_set')); ?></h2>
                    <?php $obForm('start'); ?>
                        <label for="ob_trigger"><?php echo e(t('contracts.ob_event_at')); ?></label><input type="datetime-local" id="ob_trigger" name="trigger_at" required max="<?php echo e($obNow); ?>">
                        <p><button type="submit" class="clm-btn"><?php echo e(t('contracts.save')); ?></button></p>
                    </form>
                </div>
                <?php endif; ?>
                <?php if ($obView['may_report'] && ($obI['kind'] !== 'event' || $obI['trigger_at'])): ?>
                <div class="sa-card"><h2><?php echo e(t('contracts.ob_report')); ?></h2>
                    <p class="sa-muted"><?php echo e(t($obI['proof_needed'] ? 'contracts.ob_report_help_proof' : 'contracts.ob_report_help')); ?></p>
                    <?php $obForm('report'); ?>
                        <label for="ob_at"><?php echo e(t('contracts.ob_performed')); ?></label><input type="datetime-local" id="ob_at" name="performed_at" required max="<?php echo e($obNow); ?>">
                        <label for="ob_file"><?php echo e(t($obI['proof_needed'] ? 'contracts.ob_file' : 'contracts.ob_file_optional')); ?></label><input type="file" id="ob_file" name="proof" accept=".pdf,.png,.jpg,.jpeg,.eml"<?php echo $obI['proof_needed'] ? ' required' : ''; ?>>
                        <label for="ob_valid"><?php echo e(t('contracts.ob_valid_to_field')); ?></label><input type="date" id="ob_valid" name="valid_to">
                        <label for="ob_note"><?php echo e(t('contracts.ob_note')); ?></label><textarea id="ob_note" name="note" rows="3" maxlength="2000"></textarea>
                        <p><button type="submit" class="clm-btn"><?php echo e(t('contracts.ob_report_btn')); ?></button></p>
                    </form>
                </div>
                <?php endif; ?>
                <?php if ($obView['may_check'] && $obLast && $obLast['status'] === 'sent'): ?>
                <div class="sa-card"><h2><?php echo e(t('contracts.ob_check')); ?></h2>
                    <p class="sa-muted"><?php echo e(t('contracts.ob_check_help')); ?></p>
                    <?php $obForm('accept'); ?><input type="hidden" name="sha" value="<?php echo e($obLast['proof_sha256']); ?>"><button type="submit" class="clm-btn"><?php echo e(t('contracts.ob_accept')); ?></button></form>
                    <?php $obForm('refuse'); ?><input type="hidden" name="sha" value="<?php echo e($obLast['proof_sha256']); ?>">
                        <label for="ob_why"><?php echo e(t('contracts.ob_refuse_why')); ?></label><input type="text" id="ob_why" name="reason" required minlength="<?php echo ContractObligations::REASON_MIN; ?>" maxlength="500">
                        <p><button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.ob_refuse')); ?></button></p></form>
                </div>
                <?php elseif ($obI['state'] === 'sent' && $obView['as'] !== 'reader'): ?><p class="sa-muted" id="obWaits"><?php echo e(t('contracts.ob_waits')); ?></p>
                <?php endif; ?>
                <?php if ($obI['state'] === 'open' && $obView['as'] !== 'reader' && !$obView['may_report']): ?><p class="sa-muted" id="obAsOther"><?php echo e(t('contracts.err_ob_impersonated')); ?></p><?php endif; ?>
                <?php if ($obView['as'] === 'legal' && $obI['state'] === 'open'): ?>
                <details class="sa-decline"><summary><?php echo e(t('contracts.ob_waive')); ?></summary>
                    <?php $obForm('waive'); ?>
                        <label for="ob_until"><?php echo e(t('contracts.ob_waive_until')); ?></label><input type="date" id="ob_until" name="until" required min="<?php echo e(date('Y-m-d')); ?>">
                        <label for="ob_wwhy"><?php echo e(t('contracts.ob_reason')); ?></label><input type="text" id="ob_wwhy" name="reason" required minlength="<?php echo ContractObligations::REASON_MIN; ?>" maxlength="500">
                        <p><button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.ob_waive')); ?></button></p></form>
                </details>
                <?php endif; ?>
