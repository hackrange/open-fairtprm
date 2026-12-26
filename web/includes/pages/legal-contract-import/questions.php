<?php
// Import preview: what the file left open in row $r ($impAsks: the open questions), answered here by the importer.
// Nothing is filled in for them. Page scope; see view.php.
if (!$impAsks) return;
$impO = function (array $opts) { echo '<option value="">-</option>'; foreach ($opts as $v => $k) echo '<option value="' . e((string)$v) . '">' . e(t($k)) . '</option>'; };
?>
                                <form method="post" action="legal-contract-import.php" class="imp-settle" data-settle="<?php echo (int)$r['row_no']; ?>" style="margin-top:6px;">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="op" value="settle">
                                    <input type="hidden" name="batch_id" value="<?php echo (int)$impB['id']; ?>">
                                    <input type="hidden" name="row_id" value="<?php echo (int)$r['id']; ?>">
                                    <?php if (in_array('effective_date', $impAsks, true)): ?>
                                    <label class="clm-small"><?php echo e(t('contracts.f_effective')); ?> <input type="date" name="effective_date"></label>
                                    <?php endif; if (in_array('expiration_date', $impAsks, true)): ?>
                                    <label class="clm-small"><?php echo e(t('contracts.f_expiration')); ?> <input type="date" name="expiration_date"></label>
                                    <?php endif; if (in_array('currency', $impAsks, true)): ?>
                                    <label class="clm-small"><?php echo e(t('contracts.f_currency')); ?> <input name="currency" maxlength="3" size="4" pattern="[A-Za-z]{3}" placeholder="USD"></label>
                                    <?php endif; if (in_array('renewal_type', $impAsks, true)): ?>
                                    <label class="clm-small"><?php echo e(t('contracts.f_renewal_type')); ?> <select name="renewal_type"><?php $impO(['fixed' => 'contracts.rn_type_fixed', 'auto' => 'contracts.rn_type_auto', 'evergreen' => 'contracts.rn_type_evergreen']); ?></select></label>
                                    <?php endif; if (in_array('status', $impAsks, true)): ?>
                                    <label class="clm-small"><?php echo e(t('contracts.imp_col_status')); ?> <select name="status"><?php $impO(['executed' => 'contracts.imp_st_row_executed', 'expired' => 'contracts.imp_st_row_expired', 'terminated' => 'contracts.imp_st_row_terminated']); ?></select></label>
                                    <?php endif; if (in_array('restricted', $impAsks, true)): ?>
                                    <label class="clm-small"><?php echo e(t('contracts.imp_q_access')); ?> <select name="restricted"><?php $impO(['yes' => 'contracts.imp_q_restricted', 'no' => 'contracts.imp_q_open']); ?></select></label>
                                    <?php endif; if (in_array('signed_date', $impAsks, true)): ?>
                                    <label class="clm-small"><?php echo e(t('contracts.ext_signed_on')); ?> <input type="date" name="signed_date" max="<?php echo e(date('Y-m-d')); ?>"></label>
                                    <label class="clm-small"><input type="checkbox" name="signed_unknown" value="1"> <?php echo e(t('contracts.imp_q_signed_unknown')); ?></label>
                                    <?php endif; ?>
                                    <?php if (array_diff($impAsks, ['effective_date', 'expiration_date'])): ?><label class="clm-small" style="display:block;"><input type="checkbox" name="all" value="1"> <?php echo e(t('contracts.imp_q_all')); ?></label><?php endif; ?>
                                    <button type="submit" class="clm-btn clm-btn-outline" style="padding:4px 10px;"><?php echo e(t('contracts.save')); ?></button>
                                </form>
