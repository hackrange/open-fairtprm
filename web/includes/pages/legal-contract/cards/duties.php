<?php
// Legal contract page, card #duties: duties of this contract whose holder can no longer act. The legal side names
// the replacement; nothing is reassigned automatically. Page scope variables; see legal-contract.php.
?>
                <div class="clm-card" id="duties" style="border-left:4px solid #d97706;">
                    <h2><?php echo e(t('contracts.duty_heading')); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.duty_help')); ?></p>
                    <?php foreach ($clmDuties as $dutyKind => $dutyTasks): $dutyCand = $clmDutySvc->candidates($dutyKind); ?>
                    <?php foreach ($dutyTasks as $dt):
                        // An approval: not the requester, and nobody who already has a part in that package.
                        $dutyNot = [(int)$dt['former_user_id']];
                        if ($dutyKind === 'approval') {
                            foreach ($clmApPackages as $dp) {
                                if (!in_array((int)$dt['ref_id'], array_map(fn($a) => (int)$a['id'], $dp['approvers']), true)) continue;
                                $dutyNot[] = (int)$dp['requested_by'];
                                foreach ($dp['approvers'] as $da) $dutyNot[] = (int)$da['user_id'];
                            }
                        } ?>
                    <div class="clm-duty" data-task="<?php echo (int)$dt['id']; ?>" data-kind="<?php echo e($dutyKind); ?>" style="border-top:1px solid #e5e7eb; padding:10px 0;">
                        <div><strong><?php echo e(t('contracts.duty_kind_' . $dutyKind)); ?></strong>: <?php echo e($dt['former_name']); ?>
                            <span class="clm-small">(<?php echo e(t('contracts.duty_cause_' . $dt['cause'])); ?>, <?php echo e(ContractService::localTime($dt['created_at'])); ?>)</span></div>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-row" style="margin-top:6px;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="duty_reassign">
                            <input type="hidden" name="task_id" value="<?php echo (int)$dt['id']; ?>">
                            <?php if ($dutyKind === 'signer'): ?>
                            <div style="flex:1; min-width:240px;"><p class="clm-small" style="margin:0 0 4px;"><?php echo e(t('contracts.duty_signer_help')); ?></p>
                                <label for="duty_note_<?php echo (int)$dt['id']; ?>"><?php echo e(t('contracts.duty_signer_note')); ?></label>
                                <input id="duty_note_<?php echo (int)$dt['id']; ?>" name="note" maxlength="1000" minlength="10" required style="width:100%;"></div>
                            <button type="submit" class="clm-btn"><?php echo e(t('contracts.duty_close_btn')); ?></button>
                            <?php else: ?>
                            <div><label for="duty_user_<?php echo (int)$dt['id']; ?>"><?php echo e(t('contracts.duty_replacement')); ?></label>
                                <select id="duty_user_<?php echo (int)$dt['id']; ?>" name="user_id" required>
                                    <?php foreach ($dutyCand as $dutyUid => $dutyName): if (in_array((int)$dutyUid, $dutyNot, true)) continue; ?>
                                    <option value="<?php echo (int)$dutyUid; ?>"><?php echo e($dutyName); ?></option>
                                    <?php endforeach; ?>
                                </select></div>
                            <button type="submit" class="clm-btn"><?php echo e(t('contracts.duty_assign_btn')); ?></button>
                            <?php endif; ?>
                        </form>
                    </div>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
