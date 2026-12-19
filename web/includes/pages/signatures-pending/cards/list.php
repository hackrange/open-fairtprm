<?php // Pending Signatures: contracts waiting for this user's signature. Page scope variables. ?>
                <section class="sa-card" id="saList">
                    <h2><?php echo e(t('contracts.sa_list_heading')); ?> <span class="sa-count" id="saCount"><?php echo count($saPending); ?></span></h2>
                    <?php if (!$saPending): ?>
                    <p class="sa-muted" id="saNone"><?php echo e(t('contracts.sa_none')); ?></p>
                    <?php else: ?>
                    <table class="sa-table">
                        <thead><tr><th><?php echo e(t('contracts.sa_col_contract')); ?></th><th><?php echo e(t('contracts.sa_col_party')); ?></th>
                            <th><?php echo e(t('contracts.sa_col_sent')); ?></th><th><?php echo e(t('contracts.sa_col_due')); ?></th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($saPending as $p): ?>
                        <tr data-signer="<?php echo (int)$p['signer_id']; ?>"<?php echo $saView && (int)$saView['signer_id'] === (int)$p['signer_id'] ? ' class="sa-current"' : ''; ?>>
                            <td><strong><?php echo e($p['title']); ?></strong><div class="sa-muted"><?php echo e(t('contracts.type_' . $p['contract_type'])); ?></div></td>
                            <td><?php echo e((string)$p['party']); ?></td>
                            <td class="nowrap"><?php echo e(ContractService::localTime((string)$p['sent_at'])); ?><div class="sa-muted"><?php echo e(t('contracts.sa_sent_by', (string)($p['sent_by'] ?? '-'))); ?></div></td>
                            <td class="nowrap"><?php echo e(ContractService::localTime((string)$p['expires_at'])); ?></td>
                            <td><a class="clm-btn clm-btn-sm" href="signatures-pending.php?s=<?php echo (int)$p['signer_id']; ?>#saSign"><?php echo e(t('contracts.sa_review_sign')); ?></a></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </section>
