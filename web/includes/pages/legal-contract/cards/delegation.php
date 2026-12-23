<?php // Legal contract page, card #delegation. Page scope variables; see legal-contract.php. ?>
                <div class="clm-card" id="delegation">
                    <h2><?php echo e(t('contracts.delegation_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.delegation_help')); ?></p>
                    <?php if ($clmDelegates): ?>
                    <ul style="font-size:13px; padding-left:18px;">
                        <?php foreach ($clmDelegates as $dg): ?>
                        <li data-delegate="<?php echo (int)$dg['user_id']; ?>"><?php echo e($dg['full_name'] ?: $dg['username']); ?>
                            <span class="clm-small"><?php echo e(t('contracts.delegated_by', (string)($dg['granted_by_name'] ?? '-'), ContractService::localTime($dg['granted_at']))); ?></span>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="revoke">
                                <input type="hidden" name="user_id" value="<?php echo (int)$dg['user_id']; ?>">
                                <button type="submit" class="clm-btn clm-btn-outline" style="padding:3px 10px;"><?php echo e(t('contracts.revoke')); ?></button>
                            </form>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                    <?php $delegatedIds = array_map(fn($d) => (int)$d['user_id'], $clmDelegates);
                          $grantable = array_filter($clmProcurement, fn($u) => !in_array((int)$u['id'], $delegatedIds, true)); ?>
                    <?php if (in_array($clm['status'], ContractService::CLOSED, true)): ?>
                    <p class="clm-small" id="delegationClosed"><?php echo e(t('contracts.err_delegate_closed')); ?></p>
                    <?php elseif ($grantable): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-row">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="delegate">
                        <div><label for="g_user"><?php echo e(t('contracts.delegate_to')); ?></label><select id="g_user" name="user_id">
                            <?php foreach ($grantable as $u): ?><option value="<?php echo (int)$u['id']; ?>"><?php echo e($u['full_name'] ?: $u['username']); ?></option><?php endforeach; ?>
                        </select></div>
                        <button type="submit" class="clm-btn"><?php echo e(t('contracts.delegate_btn')); ?></button>
                    </form>
                    <?php elseif (!$clmProcurement): ?>
                    <p class="clm-small"><?php echo e(t('contracts.no_procurement')); ?></p>
                    <?php endif; ?>
                </div>
