<?php // Legal contract page, card #access: restricted or not, and the access list. Page scope variables; see legal-contract.php. ?>
                <div class="clm-card" id="access" data-restricted="<?php echo (int)$clm['restricted']; ?>">
                    <h2><?php echo e(t('contracts.acc_heading')); ?>
                        <?php if ((int)$clm['restricted'] === 1): ?><span class="clm-pill clm-st-terminated" id="accPill"><?php echo e(t('contracts.acc_restricted_pill')); ?></span><?php endif; ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t((int)$clm['restricted'] === 1 ? 'contracts.acc_help_restricted' : 'contracts.acc_help_open')); ?></p>
                    <ul id="accList" style="font-size:13px; padding-left:18px;">
                        <?php if (!empty($clm['legal_owner_id'])): ?><li data-owner="<?php echo (int)$clm['legal_owner_id']; ?>"><?php echo e(t('contracts.acc_owner_row', (string)($clm['owner_name'] ?? '-'))); ?></li><?php endif; ?>
                        <?php foreach ($clmAccList as $ag): ?>
                        <li data-entry="<?php echo (int)$ag['id']; ?>" data-user="<?php echo (int)$ag['user_id']; ?>" data-kind="<?php echo e($ag['kind']); ?>"><?php echo e($ag['full_name'] ?: $ag['username']); ?>
                            <span class="clm-small"><?php echo e($ag['kind'] === 'exceptional'
                                ? t('contracts.acc_exceptional_until', ContractService::localTime($ag['expires_at']))
                                : t('contracts.acc_added_by', (string)($ag['granted_by_name'] ?? '-'), ContractService::localTime($ag['created_at']))); ?></span>
                            <?php if ($ag['reason'] !== ''): ?><span class="clm-small">&middot; <?php echo e($ag['reason']); ?></span><?php endif; ?>
                            <?php if (!empty($ag['ends_with_task'])): ?><span class="clm-pill clm-warn" data-ends-with-task><?php echo e(t('contracts.acc_ends_with_task')); ?></span><?php endif; ?>
                            <?php if ($clmLegalSide && !empty($ag['ends_with_task'])): ?>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="access_keep">
                                <input type="hidden" name="entry_id" value="<?php echo (int)$ag['id']; ?>">
                                <button type="submit" class="clm-btn clm-btn-outline" style="padding:3px 10px;"><?php echo e(t('contracts.acc_keep')); ?></button>
                            </form>
                            <?php endif; ?>
                            <?php if ($clmLegalSide): ?>
                            <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="op" value="access_revoke">
                                <input type="hidden" name="entry_id" value="<?php echo (int)$ag['id']; ?>">
                                <button type="submit" class="clm-btn clm-btn-outline" style="padding:3px 10px;"><?php echo e(t('contracts.acc_remove')); ?></button>
                            </form>
                            <?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if (!$clmAccList && empty($clm['legal_owner_id'])): ?><p class="clm-small" id="accNone"><?php echo e(t('contracts.acc_none')); ?></p><?php endif; ?>
                    <?php if ($clmLegalSide): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-row" id="accAddForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="access_grant">
                        <div><label for="acc_user"><?php echo e(t('contracts.acc_add_label')); ?></label><?php
                            $pp = ['id' => 'acc_user', 'name' => 'user_id', 'role' => 'access', 'contract' => $clmId, 'required' => true];
                            require __DIR__ . '/../people-picker.php'; ?></div>
                        <div style="flex:1; min-width:220px;"><label for="acc_reason"><?php echo e(t('contracts.acc_reason')); ?></label><input id="acc_reason" name="reason" maxlength="1000" required minlength="20" style="width:100%;"></div>
                        <button type="submit" class="clm-btn" id="accAddBtn"><?php echo e(t('contracts.acc_add_btn')); ?></button>
                    </form>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-row" id="accRestrictForm" style="margin-top:12px; border-top:1px solid #e5e7eb; padding-top:12px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="<?php echo (int)$clm['restricted'] === 1 ? 'access_unrestrict' : 'access_restrict'; ?>">
                        <div style="flex:1; min-width:220px;"><label for="acc_r_reason"><?php echo e(t('contracts.acc_reason')); ?></label><input id="acc_r_reason" name="reason" maxlength="1000" required minlength="20" style="width:100%;"></div>
                        <button type="submit" class="clm-btn <?php echo (int)$clm['restricted'] === 1 ? 'clm-btn-outline' : ''; ?>" id="accRestrictBtn"><?php echo e(t((int)$clm['restricted'] === 1 ? 'contracts.acc_unrestrict_btn' : 'contracts.acc_restrict_btn')); ?></button>
                    </form>
                    <?php endif; ?>
<?php require __DIR__ . '/access-read.php'; ?>
                </div>
