<?php // Legal contract page, card #statusCard. Page scope variables; see legal-contract.php. ?>
                <div class="clm-card" id="statusCard">
                    <h2><?php echo e(t('contracts.change_status')); ?></h2>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-row">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="status">
                        <div><label for="s_to"><?php echo e(t('contracts.move_to')); ?></label>
                            <select id="s_to" name="to_status" required>
                                <?php $clmNext = ContractService::STATUSES[array_search($clm['status'], ContractService::STATUSES, true) + 1] ?? '';
                                      foreach ($clmTransitions as $st): ?><option value="<?php echo e($st); ?>"<?php echo $st === $clmNext ? ' selected' : ''; ?>><?php echo e(t('contracts.status_' . $st)); ?></option><?php endforeach; ?>
                            </select></div>
                        <?php if (in_array('ready_for_signature', $clmTransitions, true) && $clmVersions): ?>
                        <div><label for="s_ver"><?php echo e(t('contracts.signature_version')); ?></label>
                            <select id="s_ver" name="signature_version_id">
                                <?php foreach ($clmVersions as $v): $fi = $clmFinal[(int)$v['id']] ?? []; ?><option value="<?php echo (int)$v['id']; ?>"<?php echo $fi ? ' data-not-final="1"' : ''; ?>>v<?php echo (int)$v['version_no']; ?> - <?php echo e($v['original_filename']); ?><?php if ($fi): ?> (<?php echo e(t('contracts.not_final', implode(', ', array_map('t', $fi)))); ?>)<?php endif; ?><?php if ($clmAiOn && !in_array($clm['status'], ContractService::CLOSED, true)): ?> - <?php echo e(t(!empty($clmFrPass[(int)$v['id']]) ? 'contracts.fr_opt_ready' : 'contracts.fr_opt_none')); ?><?php endif; ?></option><?php endforeach; ?>
                            </select></div>
                        <?php if ($clmFrReq): ?>
                        <div style="flex-basis:100%;"><label for="s_fo"><?php echo e(t('contracts.fr_override_label')); ?></label><input id="s_fo" name="final_override" maxlength="1000" style="width:100%;"></div>
                        <?php endif; ?>
                        <?php endif; ?>
                        <div style="flex:1; min-width:200px;"><label for="s_note"><?php echo e(t('contracts.note')); ?></label><input id="s_note" name="status_note" maxlength="1000" style="width:100%;"></div>
                        <?php if (in_array('executed', $clmTransitions, true)): ?>
                        <div style="flex-basis:100%;"><label for="s_ex"><?php echo e(t('contracts.exec_reason_label')); ?></label><input id="s_ex" name="exec_reason" maxlength="1000" style="width:100%;">
                            <span class="clm-small"><?php echo e(t('contracts.exec_reason_help')); ?></span></div>
                        <?php endif; ?>
                        <button type="submit" class="clm-btn"><?php echo e(t('contracts.apply')); ?></button>
                    </form>
                    <?php if ($clmAiOn && !in_array($clm['status'], ContractService::CLOSED, true) && in_array('ready_for_signature', $clmTransitions, true) && $clmVersions && empty($clmFrPass[$clmFrNewest])): ?>
                    <p class="clm-banner clm-banner-sign" id="frGateWarn" style="margin:8px 0 0;"><?php echo e(t('contracts.fr_gate_warn', (int)$clmVersions[0]['version_no'])); ?> <?php echo e(t($clmFrReq ? 'contracts.fr_gate_required' : 'contracts.fr_gate_optional')); ?> <a href="#finalReview"><?php echo e(t('contracts.fr_gate_link')); ?></a></p>
                    <?php endif; ?>
                    <p class="clm-small" style="margin:8px 0 0;"><?php echo e(t('contracts.status_help')); ?> <?php echo e(t('contracts.final_help')); ?></p>
                </div>
