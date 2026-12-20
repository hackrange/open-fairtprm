<?php
// Legal contract page, renewal card: notices sent to the other party (record, void, proof). Page scope variables.
if (!in_array($clm['status'], ContractService::CLOSED, true)) return;
$ntDecTerminate = $clm['renewal_decision'] === 'terminate';
$ntWarn = null;
if ($clm['status'] === 'executed' && $ntDecTerminate && !$clmNoticeEnding) $ntWarn = 'nt_warn_unsent';
elseif ($clm['status'] === 'executed' && $clmNoticeEnding && !$ntDecTerminate && $clm['renewal_type'] === 'auto') $ntWarn = 'nt_warn_will_renew';
elseif ($clmNoticeEnding && $clmNoticeEnding['on_time'] === false) $ntWarn = 'nt_warn_late';
?>
                    <div id="notices">
                    <h3 style="margin:16px 0 0; font-size:14px;"><?php echo e(t('contracts.nt_heading')); ?>
                        <?php if ($clmNoticeEnding): ?>
                        <span class="clm-rn-pill <?php echo $clmNoticeEnding['on_time'] === false ? 'lvl-overdue' : 'lvl-none'; ?>" id="ntState" data-state="<?php echo $clmNoticeEnding['on_time'] === false ? 'late' : 'sent'; ?>"><?php
                            echo e(t($clmNoticeEnding['on_time'] === false ? 'contracts.nt_state_late' : 'contracts.nt_state_sent', $clmNoticeEnding['sent_on'])); ?></span>
                        <?php elseif ($ntDecTerminate): ?>
                        <span class="clm-rn-pill lvl-urgent" id="ntState" data-state="unsent"><?php echo e(t('contracts.nt_state_unsent')); ?></span>
                        <?php endif; ?></h3>
                    <p class="clm-small" style="margin:4px 0 0;"><?php echo e(t('contracts.nt_help')); ?></p>
                    <?php if ($ntWarn): ?><div class="clm-banner clm-banner-err" id="ntWarn" data-warn="<?php echo e($ntWarn); ?>" style="margin-top:6px;"><?php echo e(t('contracts.' . $ntWarn, (string)($clm['notice_deadline'] ?: $clm['expiration_date']))); ?></div><?php endif; ?>
                    <?php if ($clmNotices): ?>
                    <table class="vendor-table" id="ntList" style="box-shadow:none; margin-top:6px;">
                        <thead><tr><th><?php echo e(t('contracts.nt_col_kind')); ?></th><th><?php echo e(t('contracts.nt_col_sent')); ?></th><th><?php echo e(t('contracts.nt_col_to')); ?></th><th><?php echo e(t('contracts.nt_col_proof')); ?></th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($clmNotices as $n): $nVoid = $n['voided_at'] !== null; ?>
                        <tr data-notice="<?php echo (int)$n['id']; ?>" data-kind="<?php echo e($n['kind']); ?>"<?php echo $nVoid ? ' data-voided="1" class="clm-nt-void"' : ''; ?>>
                            <td><strong><?php echo e(t('contracts.nt_kind_' . $n['kind'])); ?></strong>
                                <?php if ($nVoid): ?><div><span class="clm-rn-pill"><?php echo e(t('contracts.nt_voided_pill')); ?></span></div>
                                <div class="clm-small"><?php echo e(t('contracts.nt_voided_by', $n['voided_name'] ?: '-', $n['void_reason'])); ?></div><?php endif; ?></td>
                            <td class="nowrap"><?php echo e($n['sent_on'] . ($n['sent_time'] ? ' ' . substr((string)$n['sent_time'], 0, 5) : '')); ?> · <?php echo e(t('contracts.nt_m_' . $n['method'])); ?>
                                <?php if ($n['on_time'] !== null): ?><div class="clm-small" data-on-time="<?php echo $n['on_time'] ? '1' : '0'; ?>"><?php echo e(t($n['on_time'] ? 'contracts.nt_on_time' : 'contracts.nt_late', $n['deadline_then'])); ?></div><?php endif; ?>
                                <div class="clm-small"><?php echo e(t('contracts.nt_recorded_by', $n['recorded_name'] ?: '-')); ?></div></td>
                            <td><?php echo e($n['sent_to']); ?><?php if ($n['note']): ?><div class="clm-small"><?php echo e($n['note']); ?></div><?php endif; ?></td>
                            <td><?php if ($n['proof_name']): ?><a href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;notice=<?php echo (int)$n['id']; ?>" class="clm-nt-proof"><?php echo e($n['proof_name']); ?></a>
                                <div class="clm-small" title="SHA-256 <?php echo e((string)$n['proof_sha256']); ?>"><?php echo e(number_format(max(1, (int)ceil((int)$n['proof_size'] / 1024)))); ?> KB</div><?php else: ?><span class="clm-small"><?php echo e(t('contracts.nt_no_proof')); ?></span><?php endif; ?></td>
                            <td><?php if ($clmLegalSide && !$nVoid): ?>
                                <details class="clm-nt-voidf"><summary class="clm-small"><?php echo e(t('contracts.nt_void')); ?></summary>
                                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" data-disable-on-submit>
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="op" value="notice_void">
                                        <input type="hidden" name="notice_id" value="<?php echo (int)$n['id']; ?>">
                                        <input name="void_reason" required minlength="<?php echo ContractNoticeService::VOID_MIN; ?>" maxlength="500" aria-label="<?php echo e(t('contracts.nt_void_reason')); ?>" placeholder="<?php echo e(t('contracts.nt_void_reason')); ?>">
                                        <button type="submit" class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('contracts.nt_void')); ?></button>
                                    </form>
                                </details><?php endif; ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                    <?php require __DIR__ . '/notice-letters.php'; ?>
                    <?php if ($clmLegalSide): ?>
                    <details style="margin-top:8px;" id="ntRecord"<?php echo ($ntWarn === 'nt_warn_unsent') ? ' open' : ''; ?>>
                        <summary class="clm-btn clm-btn-outline clm-btn-sm"><?php echo e(t('contracts.nt_record')); ?></summary>
                        <form method="post" enctype="multipart/form-data" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="ntForm" data-disable-on-submit style="margin-top:8px;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="notice_record">
                            <div class="clm-grid">
                                <div><label for="nt_kind"><?php echo e(t('contracts.nt_col_kind')); ?></label><select id="nt_kind" name="kind">
                                    <?php foreach (ContractNoticeService::KINDS as $nk): ?><option value="<?php echo e($nk); ?>"<?php echo ($ntDecTerminate && $nk === ($clm['renewal_type'] === 'auto' ? 'non_renewal' : 'termination')) ? ' selected' : ''; ?>><?php echo e(t('contracts.nt_kind_' . $nk)); ?></option><?php endforeach; ?>
                                </select></div>
                                <div><label for="nt_on"><?php echo e(t('contracts.nt_sent_on')); ?></label><input id="nt_on" type="date" name="sent_on" required max="<?php echo e(date('Y-m-d')); ?>" value="<?php echo e(date('Y-m-d')); ?>"></div>
                                <div><label for="nt_time"><?php echo e(t('contracts.nt_sent_time_opt')); ?></label><input id="nt_time" type="time" name="sent_time"></div>
                                <div><label for="nt_method"><?php echo e(t('contracts.nt_method')); ?></label><select id="nt_method" name="method">
                                    <?php foreach (ContractNoticeService::METHODS as $nm): ?><option value="<?php echo e($nm); ?>"><?php echo e(t('contracts.nt_m_' . $nm)); ?></option><?php endforeach; ?>
                                </select></div>
                                <div><label for="nt_to"><?php echo e(t('contracts.nt_col_to')); ?></label><input id="nt_to" name="sent_to" required maxlength="255" placeholder="<?php echo e(t('contracts.nt_to_ph')); ?>"></div>
                            </div>
                            <label for="nt_note"><?php echo e(t('contracts.nt_note')); ?></label>
                            <input id="nt_note" name="note" maxlength="1000" style="width:100%;">
                            <label for="nt_proof"><?php echo e(t('contracts.nt_proof')); ?></label>
                            <input id="nt_proof" type="file" name="notice_proof" accept=".pdf,.png,.jpg,.jpeg,.eml,application/pdf,image/png,image/jpeg,message/rfc822">
                            <div class="clm-small"><?php echo e(t('contracts.nt_proof_help')); ?></div>
                            <div style="margin-top:8px;"><button type="submit" class="clm-btn"><?php echo e(t('contracts.nt_save')); ?></button></div>
                        </form>
                    </details>
                    <?php endif; ?>
                    </div>
