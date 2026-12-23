<?php
// Contract page, inside the Signatures card: agreements sent through the Acrobat Sign connector.
// Page scope ($db, $clmSvc, $clmId, $clmVersions, $clmSigCan, $csrfToken).
$clmAsRows = (new ContractAdobeSignService($db, $clmSvc))->forContract($clmId);
$clmVersionNo = array_column($clmVersions, 'version_no', 'id');
if ($clmAsRows):
?>
                    <div id="asAgreements" style="margin-top:10px;">
                        <strong style="font-size:14px;"><?php echo e(t('contracts.as_card_heading')); ?></strong>
                        <?php foreach ($clmAsRows as $ae): $aeOpen = in_array($ae['status'], ContractAdobeSignService::OPEN, true); ?>
                        <div class="clm-ver clm-as-agr" data-as-row="<?php echo (int)$ae['id']; ?>" data-as-status="<?php echo e($ae['status']); ?>" style="margin-top:8px;">
                            <div><span class="clm-pill clm-as-status"><?php echo e(t('contracts.as_status_' . $ae['status'])); ?></span>
                                <span class="clm-as-id"><?php echo e($ae['agreement_id'] ? t('contracts.as_agreement', (string)$ae['agreement_id']) : t('contracts.as_agreement_pending')); ?></span></div>
                            <div class="clm-small"><?php echo e(t('contracts.ds_sent_by', ContractService::localTime($ae['sent_at'] ?: $ae['created_at']), (string)($ae['created_by_name'] ?? ''), (int)($clmVersionNo[(int)$ae['version_id']] ?? 0))); ?></div>
                            <?php if ($ae['checked_at']): ?><div class="clm-small"><?php echo e(t('contracts.as_checked', ContractService::localTime($ae['checked_at']))); ?></div><?php endif; ?>
                            <?php if ($ae['close_reason'] !== ''): ?><div class="clm-small clm-as-reason"><?php echo e(t('contracts.ds_reason', $ae['close_reason'] === 'declined' ? t('contracts.as_reason_declined') : ($ae['close_reason'] === 'cancelled' ? t('contracts.as_reason_cancelled') : (string)$ae['close_reason']))); ?></div><?php endif; ?>
                            <?php if ($ae['error'] !== '' && !$ae['request_id']): ?><div class="clm-small clm-as-error"><?php echo e(t('contracts.ds_error', preg_match('/^(contracts\.[a-z0-9_]+)\s*(.*)$/', (string)$ae['error'], $am) ? t($am[1]) . ($am[2] !== '' ? ' (' . $am[2] . ')' : '') : (string)$ae['error'])); ?></div><?php endif; ?>
                            <?php if ($ae['status'] === 'completed' && $ae['request_id']): ?><div class="clm-small"><?php echo e(t('contracts.as_completed_note')); ?></div><?php endif; ?>
                            <table class="vendor-table" style="box-shadow:none; margin-top:6px;">
                                <tbody>
                                <?php foreach ($ae['signers'] as $ag): ?>
                                <tr><td><?php echo e((string)($ag['name'] ?? '')); ?><div class="clm-small"><?php echo e((string)($ag['email'] ?? '')); ?></div></td>
                                    <td class="clm-small clm-as-signer"><?php echo e(t('contracts.as_signer_status', $ae['status'] === 'completed' ? t('contracts.as_status_completed') : (string)($ag['status'] ?? ''))); ?></td></tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php if ($clmSigCan && $aeOpen): ?>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>#signatures" class="clm-as-check" style="margin-top:6px;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="as_check">
                                <input type="hidden" name="row_id" value="<?php echo (int)$ae['id']; ?>">
                                <button type="submit" class="clm-btn clm-btn-outline" id="asCheck<?php echo (int)$ae['id']; ?>"><?php echo e(t('contracts.ds_check_btn')); ?></button>
                            </form>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>#signatures" class="clm-as-cancel" style="margin-top:6px;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="as_cancel">
                                <input type="hidden" name="row_id" value="<?php echo (int)$ae['id']; ?>">
                                <label for="as_cancel_<?php echo (int)$ae['id']; ?>"><?php echo e(t('contracts.as_cancel_label')); ?></label>
                                <input id="as_cancel_<?php echo (int)$ae['id']; ?>" name="reason" minlength="5" maxlength="200" required style="width:100%;">
                                <button type="submit" class="clm-btn clm-btn-danger" id="asCancel<?php echo (int)$ae['id']; ?>" style="margin-top:6px;"><?php echo e(t('contracts.as_cancel_btn')); ?></button>
                            </form>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
<?php endif; ?>
