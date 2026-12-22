<?php
// Legal contract page, card #deletion: an inactive import (Activate or Delete, posted to legal-contract-import.php),
// or deleting an active contract: two people, or a super administrator alone (ContractDeletionService). Page scope
// variables; see legal-contract.php.
$clmDelSvc = new ContractDeletionService($db, $clmSvc);
$clmDelReq = $clmInactive ? null : $clmDelSvc->pending($clmId);
$clmDelNow = !$clmInactive && ContractDeletionService::mayDeleteNow($clmCtxFull) && $clmDelSvc->mayRequest($clmCtxFull, $clm);
$clmDelMayAsk = !$clmInactive && !$clmDelReq && !$clmDelNow && $clmDelSvc->mayRequest($clmCtxFull, $clm);
$clmDelMayDecide = $clmDelReq && $clmDelSvc->mayDecide($clmCtxFull, $clmDelReq, $clm);
$clmDelMine = $clmDelReq && (int)$clmDelReq['requested_by'] === (int)$clmCtxFull['uid'];
$clmDelBlock = ($clmDelMayAsk || $clmDelMayDecide || $clmDelNow) ? $clmDelSvc->blocker($clmId) : '';
if ($clmInactive || $clmDelReq || $clmDelMayAsk || $clmDelNow):
?>
                <div class="clm-card" id="deletion" data-inactive="<?php echo $clmInactive ? '1' : '0'; ?>" data-request="<?php echo (int)($clmDelReq['id'] ?? 0); ?>"
                     style="border:1px solid <?php echo $clmInactive || $clmDelReq ? '#fde68a' : '#e5e7eb'; ?>;">
                    <?php if ($clmInactive): ?>
                    <h2><?php echo e(t('contracts.act_inactive')); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.act_page_help')); ?></p>
                    <form method="post" action="legal-contract-import.php" class="clm-row" id="actForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="back" value="contract">
                        <input type="hidden" name="contract_id" value="<?php echo (int)$clmId; ?>">
                        <input type="hidden" name="contracts[]" value="<?php echo (int)$clmId; ?>">
                        <button type="submit" name="op" value="activate" class="clm-btn" id="actBtn"><?php echo e(t('contracts.act_button_one')); ?></button>
                        <details style="margin-top:10px;" id="actDelete">
                            <summary class="clm-small"><?php echo e(t('contracts.del_inactive_summary_one')); ?></summary>
                            <p class="clm-small"><?php echo e(t('contracts.del_inactive_help')); ?></p>
                            <label class="clm-small" style="font-weight:400; display:block; margin-bottom:8px;"><input type="checkbox" name="del_ok" value="1" id="actDelOk"> <?php echo e(t('contracts.del_disclaimer')); ?></label>
                            <button type="submit" name="op" value="delete_inactive" class="clm-btn clm-btn-outline" id="actDelBtn"><?php echo e(t('contracts.del_inactive_button_one')); ?></button>
                        </details>
                    </form>
                    <?php elseif ($clmDelReq): ?>
                    <h2><?php echo e(t('contracts.del_pending_heading')); ?></h2>
                    <p class="clm-small" style="margin-top:0;" id="delPending"><?php echo e(t('contracts.del_pending_text', (string)($clmDelReq['requested_by_name'] ?? '-'),
                        ContractService::localTime((string)$clmDelReq['created_at']), ContractService::localTime((string)$clmDelReq['expires_at']),
                        t($clmDelReq['requester_side'] === 'legal' ? 'contracts.del_side_legal' : 'contracts.del_side_admin'))); ?></p>
                    <p class="clm-small" style="white-space:pre-wrap;"><strong><?php echo e(t('contracts.del_reason')); ?>:</strong> <?php echo e((string)$clmDelReq['reason']); ?></p>
                    <?php if ($clmDelMayDecide): ?>
                    <?php if ($clmDelBlock !== ''): ?><p class="clm-small" id="delBlocked" style="color:#991b1b;"><?php echo e(t($clmDelBlock)); ?></p><?php endif; ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="delDecideForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="contract_id" value="<?php echo (int)$clmId; ?>">
                        <input type="hidden" name="request_id" value="<?php echo (int)$clmDelReq['id']; ?>">
                        <label class="clm-small" for="del_note"><?php echo e(t('contracts.del_note')); ?></label>
                        <textarea id="del_note" name="decision_note" rows="2" maxlength="2000" style="width:100%;"></textarea>
                        <label class="clm-small" style="font-weight:400; display:block; margin:8px 0;"><input type="checkbox" name="del_ok" value="1" id="delApproveOk"> <?php echo e(t('contracts.del_disclaimer')); ?></label>
                        <button type="submit" name="op" value="delete_approve" class="clm-btn" id="delApprove"<?php echo $clmDelBlock !== '' ? ' disabled' : ''; ?>><?php echo e(t('contracts.del_approve')); ?></button>
                        <button type="submit" name="op" value="delete_reject" class="clm-btn clm-btn-outline" id="delReject"><?php echo e(t('contracts.del_reject')); ?></button>
                    </form>
                    <?php elseif ($clmDelMine): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="delCancelForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="contract_id" value="<?php echo (int)$clmId; ?>">
                        <input type="hidden" name="request_id" value="<?php echo (int)$clmDelReq['id']; ?>">
                        <button type="submit" name="op" value="delete_cancel" class="clm-btn clm-btn-outline" id="delCancel"><?php echo e(t('contracts.del_cancel')); ?></button>
                    </form>
                    <?php endif; ?>
                    <?php elseif ($clmDelMayAsk): ?>
                    <details id="delAsk">
                        <summary class="clm-small"><?php echo e(t('contracts.del_ask_summary')); ?></summary>
                        <p class="clm-small"><?php echo e(t(ContractDeletionService::side($clmCtxFull) === 'admin' ? 'contracts.del_ask_help_admin' : 'contracts.del_ask_help_legal', ContractDeletionService::DAYS)); ?></p>
                        <?php if ($clmDelBlock !== ''): ?>
                        <p class="clm-small" id="delBlocked" style="color:#991b1b;"><?php echo e(t($clmDelBlock)); ?></p>
                        <?php else: ?>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="delAskForm">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="contract_id" value="<?php echo (int)$clmId; ?>">
                            <label class="clm-small" for="delete_reason"><?php echo e(t('contracts.del_reason_label', ContractPolicy::REASON_MIN)); ?></label>
                            <textarea id="delete_reason" name="delete_reason" rows="3" maxlength="2000" required minlength="<?php echo ContractPolicy::REASON_MIN; ?>" style="width:100%;"></textarea>
                            <label class="clm-small" style="font-weight:400; display:block; margin:8px 0;"><input type="checkbox" name="del_ok" value="1" required id="delAskOk"> <?php echo e(t('contracts.del_disclaimer')); ?></label>
                            <button type="submit" name="op" value="delete_request" class="clm-btn clm-btn-outline" id="delAskBtn"><?php echo e(t('contracts.del_ask_button')); ?></button>
                        </form>
                        <?php endif; ?>
                    </details>
                    <?php endif; ?>
                    <?php if ($clmDelNow): ?>
                    <details id="delNow"<?php echo $clmDelReq ? ' style="margin-top:10px;"' : ''; ?>>
                        <summary class="clm-small"><?php echo e(t('contracts.del_now_summary')); ?></summary>
                        <p class="clm-small"><?php echo e(t('contracts.del_now_help')); ?></p>
                        <?php if ($clmDelBlock !== ''): ?>
                        <p class="clm-small" id="delNowBlocked" style="color:#991b1b;"><?php echo e(t($clmDelBlock)); ?></p>
                        <?php else: ?>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="delNowForm">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="contract_id" value="<?php echo (int)$clmId; ?>">
                            <label class="clm-small" for="delete_now_reason"><?php echo e(t('contracts.del_reason_label', ContractPolicy::REASON_MIN)); ?></label>
                            <textarea id="delete_now_reason" name="delete_reason" rows="3" maxlength="2000" required minlength="<?php echo ContractPolicy::REASON_MIN; ?>" style="width:100%;"></textarea>
                            <label class="clm-small" style="font-weight:400; display:block; margin:8px 0;"><input type="checkbox" name="del_ok" value="1" required id="delNowOk"> <?php echo e(t('contracts.del_disclaimer')); ?></label>
                            <button type="submit" name="op" value="delete_now" class="clm-btn clm-btn-outline" id="delNowBtn"><?php echo e(t('contracts.del_now_button')); ?></button>
                        </form>
                        <?php endif; ?>
                    </details>
                    <?php endif; ?>
                </div>
<?php endif; ?>
