<?php // Pending Signatures: every contract this user signed, with its final copy. Page scope variables. ?>
                <section class="sa-card" id="saSigned">
                    <h2><?php echo e(t('contracts.sa_signed_heading')); ?> <span class="sa-count"><?php echo count($saSigned); ?></span></h2>
                    <?php if (!$saSigned): ?>
                    <p class="sa-muted"><?php echo e(t('contracts.sa_signed_none')); ?></p>
                    <?php else: ?>
                    <div style="overflow-x:auto;"><table class="sa-table">
                        <thead><tr><th><?php echo e(t('contracts.sa_col_contract')); ?></th><th><?php echo e(t('contracts.sa_col_party')); ?></th>
                            <th><?php echo e(t('contracts.sa_col_signed')); ?></th><th><?php echo e(t('contracts.sa_col_result')); ?></th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($saSigned as $p): $file = 'api/signature-pending-file.php?s=' . (int)$p['signer_id'] . '&signed='; ?>
                        <tr data-signer="<?php echo (int)$p['signer_id']; ?>" data-result="<?php echo e($p['request_status']); ?>">
                            <td><strong><?php echo e($p['title']); ?></strong><div class="sa-muted"><?php echo e(t('contracts.type_' . $p['contract_type'])); ?></div></td>
                            <td><?php echo e((string)$p['party']); ?></td>
                            <td class="nowrap"><?php echo e(ContractService::localTime((string)$p['signed_at'])); ?></td>
                            <td><?php echo e(t(['completed' => 'contracts.sa_r_completed', 'out' => 'contracts.sa_r_out'][$p['request_status']] ?? 'contracts.sa_r_ended')); ?></td>
                            <td class="nowrap"><a class="clm-btn clm-btn-sm" href="<?php echo e($file . '1'); ?>" target="_blank" rel="noopener"><?php echo e(t('contracts.sa_open_signed')); ?></a>
                                <?php if ($p['has_certificate']): ?><a class="clm-btn clm-btn-sm clm-btn-outline" href="<?php echo e($file . 'certificate'); ?>" target="_blank" rel="noopener"><?php echo e(t('contracts.sa_open_cert')); ?></a><?php endif; ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                    <?php endif; ?>
                </section>
