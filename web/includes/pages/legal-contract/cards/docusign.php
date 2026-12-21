<?php
// Contract page, inside the Signatures card: envelopes sent through the DocuSign connector.
// Page scope ($db, $clmSvc, $clmId, $clmVersions, $clmSigCan, $csrfToken).
$clmDsRows = (new ContractDocuSignService($db, $clmSvc))->forContract($clmId);
$clmVersionNo = array_column($clmVersions, 'version_no', 'id');
if ($clmDsRows):
?>
                    <div id="dsEnvelopes" style="margin-top:10px;">
                        <strong style="font-size:14px;"><?php echo e(t('contracts.ds_card_heading')); ?></strong>
                        <?php foreach ($clmDsRows as $de): $deOpen = in_array($de['status'], ContractDocuSignService::OPEN, true); ?>
                        <div class="clm-ver clm-ds-env" data-ds-row="<?php echo (int)$de['id']; ?>" data-ds-status="<?php echo e($de['status']); ?>" style="margin-top:8px;">
                            <div><span class="clm-pill clm-ds-status"><?php echo e(t('contracts.ds_status_' . $de['status'])); ?></span>
                                <span class="clm-ds-id"><?php echo e($de['envelope_id'] ? t('contracts.ds_envelope', (string)$de['envelope_id']) : t('contracts.ds_envelope_pending')); ?></span></div>
                            <div class="clm-small"><?php echo e(t('contracts.ds_sent_by', ContractService::localTime($de['sent_at'] ?: $de['created_at']), (string)($de['created_by_name'] ?? ''), (int)($clmVersionNo[(int)$de['version_id']] ?? 0))); ?></div>
                            <?php if ($de['checked_at']): ?><div class="clm-small"><?php echo e(t('contracts.ds_checked', ContractService::localTime($de['checked_at']))); ?></div><?php endif; ?>
                            <?php if ($de['void_reason'] !== ''): ?><div class="clm-small clm-ds-reason"><?php echo e(t('contracts.ds_reason', (string)$de['void_reason'])); ?></div><?php endif; ?>
                            <?php if ($de['error'] !== '' && !$de['request_id']): ?><div class="clm-small clm-ds-error"><?php echo e(t('contracts.ds_error', preg_match('/^(contracts\.[a-z0-9_]+)\s*(.*)$/', (string)$de['error'], $dm) ? t($dm[1]) . ($dm[2] !== '' ? ' (' . $dm[2] . ')' : '') : (string)$de['error'])); ?></div><?php endif; ?>
                            <?php if ($de['status'] === 'completed' && $de['request_id']): ?><div class="clm-small"><?php echo e(t('contracts.ds_completed_note')); ?></div><?php endif; ?>
                            <table class="vendor-table" style="box-shadow:none; margin-top:6px;">
                                <tbody>
                                <?php foreach ($de['signers'] as $dg): ?>
                                <tr><td><?php echo e((string)($dg['name'] ?? '')); ?><div class="clm-small"><?php echo e((string)($dg['email'] ?? '')); ?></div></td>
                                    <td class="clm-small clm-ds-signer"><?php echo e(t('contracts.ds_signer_status', (string)($dg['status'] ?? ''))); ?></td></tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php if ($clmSigCan && $deOpen): ?>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>#signatures" class="clm-ds-check" style="margin-top:6px;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="ds_check">
                                <input type="hidden" name="row_id" value="<?php echo (int)$de['id']; ?>">
                                <button type="submit" class="clm-btn clm-btn-outline" id="dsCheck<?php echo (int)$de['id']; ?>"><?php echo e(t('contracts.ds_check_btn')); ?></button>
                            </form>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>#signatures" class="clm-ds-void" style="margin-top:6px;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="ds_void">
                                <input type="hidden" name="row_id" value="<?php echo (int)$de['id']; ?>">
                                <label for="ds_void_<?php echo (int)$de['id']; ?>"><?php echo e(t('contracts.ds_void_label')); ?></label>
                                <input id="ds_void_<?php echo (int)$de['id']; ?>" name="reason" minlength="5" maxlength="200" required style="width:100%;">
                                <button type="submit" class="clm-btn clm-btn-danger" id="dsVoid<?php echo (int)$de['id']; ?>" style="margin-top:6px;"><?php echo e(t('contracts.ds_void_btn')); ?></button>
                            </form>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
<?php endif; ?>
