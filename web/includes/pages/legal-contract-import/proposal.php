<?php
// Import page: the Auto Attribution proposal of one row ($impProp: an import row or a waiting contract, with proposal,
// proposed_vendor_id, proposed_name, proposed_status). Page scope; see legal-contract-import.php.
$impP = $impProp['proposal'] ?? null;
if (is_array($impP)):
    $impPs = trim(ucfirst(str_replace('_', ' ', (string)($impProp['proposed_status'] ?? ''))));
?>
<div class="imp-proposal clm-small" data-proposed="<?php echo (int)($impProp['proposed_vendor_id'] ?? 0); ?>" data-accepted="<?php echo !empty($impP['accepted_at']) ? '1' : '0'; ?>">
<?php if (!empty($impP['accepted_at'])): ?>
    <span class="clm-pill clm-good"><?php echo e(t('contracts.att_was_accepted')); ?></span>
<?php elseif (!empty($impProp['proposed_vendor_id'])): ?>
    <span class="clm-pill clm-warn"><?php echo e(t('contracts.att_proposed_pill')); ?></span>
    <strong><?php echo e((string)($impProp['proposed_name'] ?? '')); ?></strong><?php if ($impPs !== ''): ?> (<?php echo e($impPs); ?>)<?php endif; ?>
    &middot; <?php echo e(t('contracts.att_conf_' . (in_array($impP['confidence'] ?? '', ['high', 'medium', 'low'], true) ? $impP['confidence'] : 'low'))); ?>
<?php else: ?>
    <span class="clm-pill"><?php echo e(t('contracts.att_no_match')); ?></span>
<?php endif; ?>
<?php if ((string)($impP['reason'] ?? '') !== '' && empty($impP['accepted_at'])): ?><div><?php echo e((string)$impP['reason']); ?></div><?php endif; ?>
</div>
<?php endif; ?>
