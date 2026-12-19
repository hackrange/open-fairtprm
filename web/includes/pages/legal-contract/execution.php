<?php
// legal-contract: execution evidence card, and the review form for an exception.
$ceA = (string)$clmExec['assurance'];
$ceWho = fn($n) => $n !== null && $n !== '' ? $n : t('contracts.exec_someone');
$ceTone = ContractExecutionService::tone($ceA);
?>
<div class="clm-card" id="execution" data-assurance="<?php echo e($ceA); ?>">
    <h2><?php echo e(t('contracts.exec_title')); ?></h2>
    <p><span class="clm-pill <?php echo e($ceTone); ?>" id="execBadge"><?php echo e(t('contracts.exec_a_' . $ceA)); ?></span>
        <span class="clm-small"><?php echo e(t('contracts.exec_s_' . $clmExec['source'])); ?></span></p>
    <p class="clm-small"><?php echo e(t('contracts.exec_help_' . $ceA)); ?></p>
    <table class="clm-table">
        <?php if ($clmExec['version_no'] !== null): ?>
        <tr><th><?php echo e(t('contracts.exec_version')); ?></th><td>v<?php echo (int)$clmExec['version_no']; ?></td></tr>
        <?php endif; ?>
        <?php if (!empty($clmExec['executed_sha256'])): ?>
        <tr><th><?php echo e(t('contracts.exec_sha')); ?></th><td><code><?php echo e($clmExec['executed_sha256']); ?></code></td></tr>
        <?php endif; ?>
        <?php if ($clmExec['source'] !== 'legacy'): ?>
        <tr><th><?php echo e(t('contracts.exec_recorded')); ?></th><td><?php echo e($ceWho($clmExec['recorded_by'] ? $clmExec['recorded_name'] : t('contracts.exec_system'))); ?>, <?php echo e(ContractService::localTime($clmExec['created_at'])); ?></td></tr>
        <?php endif; ?>
        <?php if ($clmExec['reason'] !== ''): ?>
        <tr><th><?php echo e(t($clmExec['source'] === 'exception' ? 'contracts.exec_reason' : 'contracts.exec_override')); ?></th><td id="execReason"><?php echo e($clmExec['reason']); ?></td></tr>
        <?php endif; ?>
        <?php if ($clmExec['reviewed_by']): ?>
        <tr><th><?php echo e(t('contracts.exec_reviewed_by')); ?></th><td id="execReviewed"><?php echo e($ceWho($clmExec['reviewed_name'])); ?>, <?php echo e(ContractService::localTime($clmExec['reviewed_at'])); ?><?php if ($clmExec['review_note'] !== ''): ?>: <?php echo e($clmExec['review_note']); ?><?php endif; ?></td></tr>
        <?php endif; ?>
    </table>
    <?php if (ContractExecutionService::canReview($clmCtx, $clmExec)): ?>
    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-row" id="execReviewForm">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <input type="hidden" name="op" value="exec_review">
        <input type="hidden" name="evidence_id" value="<?php echo (int)$clmExec['id']; ?>">
        <div style="flex:1; min-width:220px;"><label for="ex_note"><?php echo e(t('contracts.exec_review_note')); ?></label><input id="ex_note" name="review_note" maxlength="1000" style="width:100%;"></div>
        <button type="submit" class="clm-btn"><?php echo e(t('contracts.exec_review_btn')); ?></button>
    </form>
    <?php elseif ($ceA === 'exception_pending'): ?>
    <p class="clm-small" id="execReviewWait"><?php echo e(t('contracts.exec_review_wait')); ?></p>
    <?php endif; ?>
</div>
