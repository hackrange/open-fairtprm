<?php
// Import page: imported contracts waiting for activation ($impWaiting), with Activate, Delete and Auto Attribution
// for the selected ones. Page scope; see legal-contract-import.php.
if ($impWaiting):
?>
                <div class="imp-card" id="impWaiting">
                    <h2><?php echo e(t('contracts.act_heading', count($impWaiting))); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.act_help')); ?></p>
                    <form method="post" action="legal-contract-import.php" id="impWaitForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="back" value="waiting">
                        <table class="imp-table">
                            <thead><tr><th><input type="checkbox" data-select-all="contracts[]" id="impAllWaiting" aria-label="<?php echo e(t('contracts.att_select_all')); ?>"></th>
                                <th><?php echo e(t('contracts.imp_col_contract')); ?></th><th><?php echo e(t('contracts.imp_col_vendor')); ?></th>
                                <th><?php echo e(t('contracts.act_col_import')); ?></th></tr></thead>
                            <tbody>
                            <?php foreach ($impWaiting as $w): ?>
                            <tr data-contract="<?php echo (int)$w['id']; ?>">
                                <td><input type="checkbox" name="contracts[]" value="<?php echo (int)$w['id']; ?>" aria-label="<?php echo e(t('contracts.act_select', (string)$w['title'])); ?>"></td>
                                <td><a href="legal-contract.php?id=<?php echo (int)$w['id']; ?>"><?php echo e((string)$w['title']); ?></a>
                                    <div class="clm-small"><?php echo e(t('contracts.type_' . (in_array($w['contract_type'], ContractService::TYPES, true) ? $w['contract_type'] : 'other'))); ?>
                                        &middot; <?php echo e(t('contracts.imp_st_row_' . (in_array($w['status'], ContractImportService::STATUSES, true) ? $w['status'] : 'executed'))); ?>
                                        <?php if ((string)$w['external_ref'] !== ''): ?>&middot; <?php echo e((string)$w['external_ref']); ?><?php endif; ?>
                                        <?php if ((int)$w['restricted'] === 1): ?>&middot; <?php echo e(t('contracts.acc_restricted_pill')); ?><?php endif; ?></div>
                                    <?php if ($w['parent_contract_id']): ?><div class="clm-small"><?php echo e(t('contracts.act_under', (string)($w['parent_title'] ?? ''))); ?><?php if ((int)$w['parent_inactive'] === 1): ?> (<?php echo e(t('contracts.act_inactive')); ?>)<?php endif; ?></div><?php endif; ?></td>
                                <td><?php if ($w['vendor_request_id']): ?><?php echo e((string)$w['vendor_name']); ?><?php if ((string)$w['vendor_status'] !== ''): ?> <span class="clm-small">(<?php echo e(ucfirst(str_replace('_', ' ', (string)$w['vendor_status']))); ?>)</span><?php endif; ?>
                                    <?php else: ?><span class="clm-small"><?php echo e(t('contracts.imp_no_vendor')); ?></span><?php if ((string)$w['counterparty_name'] !== ''): ?><div><?php echo e((string)$w['counterparty_name']); ?></div><?php endif; ?><?php endif; ?>
                                    <?php $impProp = $w; require __DIR__ . '/proposal.php'; ?></td>
                                <td class="clm-small"><?php if ($w['batch_id']): ?>#<?php echo (int)$w['batch_id']; ?>, <?php echo e(t('contracts.imp_col_row')); ?> <?php echo (int)$w['row_no']; ?><?php endif; ?>
                                    <div><?php echo e((string)($w['imported_by_name'] ?? '-')); ?></div></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        <div class="imp-row" style="margin-top:12px;">
                            <span class="clm-small"><?php echo e(t('contracts.att_selected_contracts')); ?></span>
                            <button type="submit" name="op" value="activate" class="clm-btn" id="impActivate"><?php echo e(t('contracts.act_button')); ?></button>
                            <?php if ($impAttOn): ?>
                            <button type="submit" name="op" value="propose" class="clm-btn clm-btn-outline" id="impWaitPropose"><?php echo e(t('contracts.att_button')); ?></button>
                            <button type="submit" name="op" value="accept" class="clm-btn clm-btn-outline" id="impWaitAccept"><?php echo e(t('contracts.att_accept')); ?></button>
                            <?php endif; ?>
                        </div>
                        <details class="imp-delete" style="margin-top:12px;">
                            <summary class="clm-small"><?php echo e(t('contracts.del_inactive_summary')); ?></summary>
                            <p class="clm-small"><?php echo e(t('contracts.del_inactive_help')); ?></p>
                            <label class="clm-small" style="font-weight:400;display:block;margin-bottom:8px;"><input type="checkbox" name="del_ok" value="1" id="impDelOk"> <?php echo e(t('contracts.del_disclaimer')); ?></label>
                            <button type="submit" name="op" value="delete_inactive" class="clm-btn clm-btn-outline" id="impDelete"><?php echo e(t('contracts.del_inactive_button')); ?></button>
                        </details>
                    </form>
                </div>
<?php endif; ?>
