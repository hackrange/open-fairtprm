<?php
// Contracts list: the message of the last action (a deleted contract lands here), imported contracts waiting for
// activation, and deletion requests waiting for this user's decision. Page scope; see legal-contracts.php.
$clmLsFlash = $session->get('contracts_flash');
if ($clmLsFlash) $session->set('contracts_flash', null);
$clmWaitN = (new ContractImportService($db))->inactiveCount($clmCtx);
$clmDelQ = (new ContractDeletionService($db, $clmSvc))->toDecide($clmCtx);
?>
                <?php if (is_array($clmLsFlash)): ?>
                <div id="clmListFlash" role="status" style="border-radius:8px; padding:10px 14px; margin-bottom:14px; border:1px solid <?php echo $clmLsFlash[0] === 'ok' ? '#a7f3d0; background:#ecfdf5; color:#065f46' : '#fecaca; background:#fef2f2; color:#991b1b'; ?>;"><?php echo e(t((string)$clmLsFlash[1])); ?></div>
                <?php endif; ?>
                <?php if ($clmWaitN || $clmDelQ): ?>
                <div id="clmWaiting" role="status" style="background:#fffbeb; border:1px solid #fde68a; color:#78350f; border-radius:8px; padding:10px 14px; margin-bottom:14px;">
                    <?php if ($clmWaitN): ?><div><a href="legal-contract-import.php#impWaiting" id="clmWaitLink" data-count="<?php echo (int)$clmWaitN; ?>"><?php echo e(t('contracts.act_list_notice', $clmWaitN)); ?></a></div><?php endif; ?>
                    <?php if ($clmDelQ): ?>
                    <div id="clmDeleteQueue" data-count="<?php echo count($clmDelQ); ?>"><strong><?php echo e(t('contracts.del_queue_heading', count($clmDelQ))); ?></strong>
                        <ul style="margin:6px 0 0; padding-left:18px;">
                            <?php foreach ($clmDelQ as $dq): ?>
                            <li data-request="<?php echo (int)$dq['id']; ?>"><a href="legal-contract.php?id=<?php echo (int)$dq['contract_id']; ?>#deletion"><?php echo e((string)$dq['contract_title']); ?></a>
                                <span class="clm-small"><?php echo e(t('contracts.del_queue_row', (string)($dq['requested_by_name'] ?? '-'), ContractService::localTime((string)$dq['expires_at']))); ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
