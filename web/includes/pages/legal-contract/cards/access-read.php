<?php // Legal contract page, card #access: temporary read access (ContractAccessRead). Page scope variables; see legal-contract.php. ?>
                    <?php if ($clmReadOnly): ?>
                    <p class="clm-small" id="xrMine" style="padding:8px 10px; border:1px solid #d1d5db; border-radius:6px;"><?php echo e(t('contracts.xr_you_read',
                        (string)($clmReadMine['granted_by_name'] ?? '-'), $clmReadMine ? ContractService::localTime($clmReadMine['expires_at']) : '-')); ?></p>
                    <?php endif; ?>
                    <?php if ($clmReadRequests): ?>
                    <h3 style="font-size:14px; margin:14px 0 4px;"><?php echo e(t('contracts.xq_heading')); ?></h3>
                    <ul id="xqList" style="font-size:13px; padding-left:18px;">
                        <?php foreach ($clmReadRequests as $rq): ?>
                        <li data-request="<?php echo (int)$rq['id']; ?>" data-user="<?php echo (int)$rq['user_id']; ?>" style="margin-bottom:10px;">
                            <?php echo e(t('contracts.xq_row', (string)($rq['full_name'] ?: $rq['username']), ContractService::localTime($rq['created_at']), (string)$rq['reason'])); ?>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-row xq-give" data-disable-on-submit>
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="access_read_answer">
                                <input type="hidden" name="answer" value="give">
                                <input type="hidden" name="request_id" value="<?php echo (int)$rq['id']; ?>">
                                <div><label for="xq_until_<?php echo (int)$rq['id']; ?>"><?php echo e(t('contracts.xr_until')); ?></label><input type="date" id="xq_until_<?php echo (int)$rq['id']; ?>" name="until" required
                                    min="<?php echo e(date('Y-m-d')); ?>" max="<?php echo e(ContractAccessService::readMaxDate()); ?>" value="<?php echo e(date('Y-m-d', strtotime('+7 days'))); ?>"></div>
                                <button type="submit" class="clm-btn"><?php echo e(t('contracts.xq_give')); ?></button>
                            </form>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-row xq-decline" data-disable-on-submit>
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="access_read_answer">
                                <input type="hidden" name="answer" value="decline">
                                <input type="hidden" name="request_id" value="<?php echo (int)$rq['id']; ?>">
                                <div style="flex:1; min-width:220px;"><label for="xq_note_<?php echo (int)$rq['id']; ?>"><?php echo e(t('contracts.xq_note')); ?></label><input id="xq_note_<?php echo (int)$rq['id']; ?>" name="note" maxlength="1000"></div>
                                <button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.xq_decline')); ?></button>
                            </form>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                    <?php if ($clmReadList || $clmMayGiveRead): ?>
                    <h3 style="font-size:14px; margin:14px 0 4px;"><?php echo e(t('contracts.xr_heading')); ?></h3>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.xr_help', ContractPolicy::READ_MAX_DAYS)); ?></p>
                    <?php endif; ?>
                    <?php if ($clmReadList): ?>
                    <ul id="xrList" style="font-size:13px; padding-left:18px;">
                        <?php foreach ($clmReadList as $rg): ?>
                        <li data-entry="<?php echo (int)$rg['id']; ?>" data-user="<?php echo (int)$rg['user_id']; ?>"><?php echo e($rg['full_name'] ?: $rg['username']); ?>
                            <span class="clm-small"><?php echo e(t('contracts.xr_row', (string)($rg['granted_by_name'] ?? '-'), ContractService::localTime($rg['expires_at']))); ?></span>
                            <?php if ($rg['reason'] !== ''): ?><span class="clm-small">&middot; <?php echo e($rg['reason']); ?></span><?php endif; ?>
                            <?php if (!$clmReadOnly && (((int)$rg['granted_by'] === (int)$clmCtx['uid'] && $clmMayGiveRead) || $clmLegalSide)): ?>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="access_read_end">
                                <input type="hidden" name="entry_id" value="<?php echo (int)$rg['id']; ?>">
                                <button type="submit" class="clm-btn clm-btn-outline" style="padding:3px 10px;"><?php echo e(t('contracts.xr_end')); ?></button>
                            </form>
                            <?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                    <?php if ($clmMayGiveRead): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-row" id="xrForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="access_read_give">
                        <div><label for="xr_user"><?php echo e(t('contracts.xr_user')); ?></label><select id="xr_user" name="user_id">
                            <?php foreach ($clmReadCandidates as $u): ?><option value="<?php echo (int)$u['id']; ?>"><?php echo e($u['full_name'] ?: $u['username']); ?></option><?php endforeach; ?>
                        </select></div>
                        <div><label for="xr_until"><?php echo e(t('contracts.xr_until')); ?></label><input type="date" id="xr_until" name="until" required
                            min="<?php echo e(date('Y-m-d')); ?>" max="<?php echo e(ContractAccessService::readMaxDate()); ?>" value="<?php echo e(date('Y-m-d', strtotime('+7 days'))); ?>"></div>
                        <div style="flex:1; min-width:220px;"><label for="xr_reason"><?php echo e(t('contracts.acc_reason')); ?></label><input id="xr_reason" name="reason" maxlength="1000" required minlength="<?php echo (int)ContractPolicy::REASON_MIN; ?>" style="width:100%;"></div>
                        <button type="submit" class="clm-btn" id="xrBtn"><?php echo e(t('contracts.xr_give')); ?></button>
                    </form>
                    <?php endif; ?>
