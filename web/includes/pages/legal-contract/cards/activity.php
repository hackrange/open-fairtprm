<?php // Legal contract page, card #activity. Page scope variables; see legal-contract.php. ?>
                <div class="clm-card" id="activity">
                    <h2><?php echo e(t('contracts.activity_heading')); ?></h2>
                    <p class="clm-small" id="chainStatus">
                        <?php if ($clmChain['ok']): ?>
                        <span class="clm-chain-ok"><?php echo e(t('contracts.chain_ok', (int)$clmChain['count'])); ?></span>
                        <?php else: ?>
                        <span class="clm-chain-bad"><?php echo e(t('contracts.chain_broken', (int)$clmChain['broken_at'])); ?></span>
                        <?php endif; ?>
                    </p>
                    <table class="vendor-table" style="box-shadow:none;">
                        <thead><tr><th><?php echo e(t('contracts.col_when')); ?></th><th><?php echo e(t('contracts.col_who')); ?></th><th><?php echo e(t('contracts.col_what')); ?></th><th>IP</th></tr></thead>
                        <tbody>
                        <?php foreach ($clmEvents as $ev): ?>
                        <tr data-event="<?php echo e($ev['event']); ?>">
                            <td style="white-space:nowrap;"><?php echo e(ContractService::localTime($ev['created_at'])); ?></td>
                            <td><?php echo e($ev['user_name'] ?: '-'); ?></td>
                            <td><?php echo e(clmEventText($ev, $userNames)); ?></td>
                            <td class="clm-mono"><?php echo e($ev['ip_address']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
