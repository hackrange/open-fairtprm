<?php // Legal contract page: the renewal card (dates, decision, notices sent, related contracts, term edit). Page scope variables. ?>
                <div class="clm-card" id="renewal">
                    <h2><?php echo e(t('contracts.rn_heading')); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.rn_help')); ?></p>
                    <?php if (!$clm['expiration_date'] && $clm['renewal_type'] !== 'evergreen'): ?><p class="clm-small" id="rnNoDates"><?php echo e(t('contracts.rn_no_dates')); ?></p><?php endif; ?>
                    <div class="clm-rn-tiles">
                        <div class="clm-rn-tile lvl-<?php echo e($clm['renewal_decision'] === 'renew' ? 'none' : $clmLevel($clm['notice_deadline'])); ?>" id="rnNotice">
                            <div class="k"><?php echo e(t('contracts.rn_notice')); ?></div>
                            <div class="v"><?php echo e($clm['notice_deadline'] ?: t('contracts.rn_not_set')); ?></div>
                            <div class="s"><?php echo e($clm['notice_deadline'] ? $clmWhen($clm['notice_deadline']) . ' · ' . t('contracts.rn_notice_days', (int)$clm['notice_period_days']) : t('contracts.rn_notice_help')); ?></div>
                        </div>
                        <div class="clm-rn-tile lvl-<?php echo e($clmLevel($clm['expiration_date'])); ?>" id="rnExpiry">
                            <div class="k"><?php echo e(t('contracts.f_expiration')); ?></div>
                            <div class="v"><?php echo e($clm['expiration_date'] ?: ($clm['renewal_type'] === 'evergreen' ? t('contracts.rn_type_evergreen') : t('contracts.rn_not_set'))); ?></div>
                            <div class="s"><?php echo e($clmWhen($clm['expiration_date'])); ?></div>
                        </div>
                        <div class="clm-rn-tile" id="rnType">
                            <div class="k"><?php echo e(t('contracts.f_renewal_type')); ?></div>
                            <div class="v" style="font-size:15px;"><?php echo e(t('contracts.rn_type_' . $clm['renewal_type'])); ?></div>
                            <div class="s"><?php echo e($clm['renewal_type'] === 'auto' && $clm['renewal_term_months'] ? t('contracts.rn_term', (int)$clm['renewal_term_months']) : ''); ?></div>
                        </div>
                        <div class="clm-rn-tile" id="rnOwners">
                            <div class="k"><?php echo e(t('contracts.f_proc_owner')); ?></div>
                            <div class="v" style="font-size:15px;"><?php echo e($clm['procurement_owner_name'] ?: '-'); ?></div>
                            <div class="s"><?php echo e($clm['external_ref'] ? t('contracts.f_external_ref') . ': ' . $clm['external_ref'] : ''); ?></div>
                        </div>
                    </div>

                    <h3 style="margin:16px 0 0; font-size:14px;"><?php echo e(t('contracts.rn_decision')); ?>
                        <span class="clm-rn-pill<?php echo $clm['renewal_decision'] ? ' lvl-later' : ''; ?>" id="rnDecision"><?php echo e($clm['renewal_decision'] ? t('contracts.rn_dec_' . $clm['renewal_decision']) : t('contracts.rn_dec_none')); ?></span></h3>
                    <?php if ($clm['renewal_decision']): ?>
                    <p class="clm-small" style="margin:4px 0 0;"><?php echo e(t('contracts.rn_decided_by', $clm['decided_by_name'] ?: '-', ContractService::localTime($clm['renewal_decided_at']))); ?><?php if ($clm['renewal_decision_note']): ?> · <?php echo e($clm['renewal_decision_note']); ?><?php endif; ?></p>
                    <?php endif; ?>
                    <?php if ($clmRenewCan && $clmRnDecLocked): ?>
                    <p class="clm-small" style="margin:4px 0 0;" id="rnDecLocked"><?php echo e(t('contracts.rn_legal_decided_note')); ?></p>
                    <?php elseif ($clmRenewCan): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="rnDecideForm">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="renewal_decision">
                        <div class="clm-rn-dec">
                            <?php foreach ($clmRnDecisions as $dc): ?>
                            <label class="opt"><input type="radio" name="decision" value="<?php echo e($dc); ?>"<?php echo $clm['renewal_decision'] === $dc ? ' checked' : ''; ?> required> <?php echo e(t('contracts.rn_dec_' . $dc)); ?></label>
                            <?php endforeach; ?>
                            <input name="decision_note" maxlength="1000" placeholder="<?php echo e(t('contracts.rn_dec_note')); ?>" aria-label="<?php echo e(t('contracts.rn_dec_note')); ?>" value="<?php echo e((string)$clm['renewal_decision_note']); ?>" style="flex:1; min-width:200px;">
                            <button type="submit" class="clm-btn"><?php echo e(t('contracts.rn_dec_save')); ?></button>
                        </div>
                    </form>
                    <?php if ($clm['renewal_decision']): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="margin-top:6px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="renewal_decision">
                        <button type="submit" name="clear" value="1" class="clm-btn clm-btn-outline clm-btn-sm" id="rnClear"><?php echo e(t('contracts.rn_dec_clear')); ?></button>
                    </form>
                    <?php endif; ?>
                    <?php if (!$clmRnLegal): ?><p class="clm-small" style="margin:4px 0 0;"><?php echo e(t('contracts.rn_proc_terminate_note')); ?></p><?php endif; ?>
                    <?php endif; ?>

                    <?php require __DIR__ . '/notices.php'; ?>

                    <h3 style="margin:16px 0 0; font-size:14px;"><?php echo e(t('contracts.rn_related')); ?></h3>
                    <?php if (!empty($clmRelated['parent_hidden'])): ?>
                    <p class="clm-small" style="margin:4px 0 0;" id="rnParentHidden"><?php echo e(t('contracts.rn_parent_hidden')); ?></p>
                    <?php endif; ?>
                    <?php if (!$clmRelated['parent'] && !$clmRelated['children']): ?>
                    <p class="clm-small" style="margin:4px 0 0;" id="rnNoRelated"><?php echo e(t('contracts.rn_none_related')); ?></p>
                    <?php else: ?>
                    <ul class="clm-rn-rel" id="rnRelated">
                        <?php if ($clmRelated['parent']): $rp = $clmRelated['parent']; ?>
                        <li data-rel="parent"><span class="clm-rn-pill"><?php echo e(t('contracts.rn_parent')); ?></span>
                            <a href="legal-contract.php?id=<?php echo (int)$rp['id']; ?>"><?php echo e($rp['title']); ?></a>
                            <span class="clm-small"><?php echo e(t('contracts.type_' . $rp['contract_type']) . ' · ' . t('contracts.status_' . $rp['status']) . ($rp['expiration_date'] ? ' · ' . t('contracts.f_expiration') . ' ' . $rp['expiration_date'] : '')); ?></span></li>
                        <?php endif; ?>
                        <?php foreach ($clmRelated['children'] as $rc): ?>
                        <li data-rel="child"><span class="clm-rn-pill"><?php echo e(t('contracts.type_' . $rc['contract_type'])); ?></span>
                            <a href="legal-contract.php?id=<?php echo (int)$rc['id']; ?>"><?php echo e($rc['title']); ?></a>
                            <span class="clm-small"><?php echo e(t('contracts.status_' . $rc['status']) . ($rc['effective_date'] ? ' · ' . t('contracts.f_effective') . ' ' . $rc['effective_date'] : '') . ($rc['expiration_date'] ? ' · ' . t('contracts.f_expiration') . ' ' . $rc['expiration_date'] : '')); ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>

                    <?php if ($clmRenewCan): ?>
                    <details style="margin-top:12px;" id="rnEdit">
                        <summary class="clm-small" style="cursor:pointer;"><?php echo e(t('contracts.rn_edit')); ?></summary>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="rnForm">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="renewal">
                            <div class="clm-grid">
                                <div><label for="rn_type"><?php echo e(t('contracts.f_renewal_type')); ?></label><select id="rn_type" name="renewal_type"<?php echo $clmRnSignedLock ? ' disabled' : ''; ?>>
                                    <?php foreach (ContractRenewalService::RENEWAL_TYPES as $rt): ?><option value="<?php echo e($rt); ?>"<?php echo $clm['renewal_type'] === $rt ? ' selected' : ''; ?>><?php echo e(t('contracts.rn_type_' . $rt)); ?></option><?php endforeach; ?>
                                </select></div>
                                <div><label for="rn_term"><?php echo e(t('contracts.f_renewal_term')); ?></label><input id="rn_term" name="renewal_term_months" type="number" min="1" max="120"<?php echo $clmRnSignedLock ? ' disabled' : ''; ?> value="<?php echo e((string)$clm['renewal_term_months']); ?>"></div>
                                <div><label for="rn_notice"><?php echo e(t('contracts.f_notice_days')); ?></label><input id="rn_notice" name="notice_period_days" type="number" min="1" max="730"<?php echo $clmRnSignedLock ? ' disabled' : ''; ?> value="<?php echo e((string)$clm['notice_period_days']); ?>"></div>
                                <div><label for="rn_powner"><?php echo e(t('contracts.f_proc_owner')); ?></label><select id="rn_powner" name="procurement_owner_id">
                                    <option value=""><?php echo e(t('contracts.f_owner_none')); ?></option>
                                    <?php foreach ($clmProcOwners as $po): ?><option value="<?php echo (int)$po['id']; ?>"<?php echo (int)$clm['procurement_owner_id'] === (int)$po['id'] ? ' selected' : ''; ?>><?php echo e($po['full_name'] ?: $po['username']); ?></option><?php endforeach; ?>
                                </select></div>
                                <div class="wide"><label for="rn_parent"><?php echo e(t('contracts.f_parent')); ?></label><select id="rn_parent" name="parent_contract_id"<?php echo $clmRnSignedLock ? ' disabled' : ''; ?>>
                                    <option value=""><?php echo e(t('contracts.f_parent_none')); ?></option>
                                    <?php foreach ($clmParents as $pp): ?><option value="<?php echo (int)$pp['id']; ?>"<?php echo (int)$clm['parent_contract_id'] === (int)$pp['id'] ? ' selected' : ''; ?>><?php echo e($pp['title'] . ' (' . t('contracts.type_' . $pp['contract_type']) . ($pp['vendor_name'] ? ', ' . $pp['vendor_name'] : '') . ')'); ?></option><?php endforeach; ?>
                                </select></div>
                                <div><label for="rn_ref"><?php echo e(t('contracts.f_external_ref')); ?></label><input id="rn_ref" name="external_ref" maxlength="100" value="<?php echo e((string)$clm['external_ref']); ?>"></div>
                            </div>
                            <p class="clm-small" style="margin:6px 0 0;"><?php echo e(t('contracts.rn_form_help')); ?></p>
                            <?php if ($clmRnSignedLock): ?><p class="clm-small" style="margin:6px 0 0;" id="rnSignedLock"><?php echo e(t('contracts.rn_proc_signed_note')); ?></p><?php endif; ?>
                            <button type="submit" class="clm-btn" style="margin-top:10px;"><?php echo e(t('contracts.save')); ?></button>
                        </form>
                    </details>
                    <?php endif; ?>
                </div>
