<?php // Legal contract page, card #approvals. Page scope variables; see legal-contract.php. ?>
                <div class="clm-card" id="approvals">
                    <h2><?php echo e(t('contracts.ap_heading')); ?></h2>
                    <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.ap_help')); ?></p>
                    <?php if ($clmApCurrent && $clmApNewest): ?>
                    <?php if ($clmApStanding !== ''): ?>
                    <div class="clm-banner clm-banner-err" id="apState" data-state="<?php echo ['contracts.err_ap_stale_terms' => 'stale-terms', 'contracts.err_ap_stale_risk' => 'stale-risk'][$clmApStanding] ?? 'rule-gap'; ?>"><?php
                        echo e(t(['contracts.err_ap_stale_terms' => 'contracts.ap_state_stale_terms', 'contracts.err_ap_stale_risk' => 'contracts.ap_state_stale_risk'][$clmApStanding] ?? 'contracts.ap_state_rule_gap')); ?></div>
                    <?php elseif ($clmApCurrent['status'] === 'approved' && (int)$clmApCurrent['version_id'] === (int)$clmApNewest['id']): ?>
                    <div class="clm-banner clm-banner-ok" id="apState" data-state="approved"><?php echo e(t('contracts.ap_state_approved', (int)$clmApCurrent['version_no'])); ?></div>
                    <?php elseif ($clmApCurrent['status'] === 'approved'): ?>
                    <div class="clm-banner clm-banner-sign" id="apState" data-state="stale"><?php echo e(t('contracts.ap_state_stale', (int)$clmApCurrent['version_no'], (int)$clmApNewest['version_no'])); ?></div>
                    <?php elseif ($clmApCurrent['status'] === 'rejected'): ?>
                    <div class="clm-banner clm-banner-err" id="apState" data-state="rejected"><?php echo e(t('contracts.ap_state_rejected', (int)$clmApCurrent['version_no'])); ?></div>
                    <?php elseif ((int)$clmApCurrent['version_id'] !== (int)$clmApNewest['id']): ?>
                    <div class="clm-banner clm-banner-sign" id="apState" data-state="stale"><?php echo e(t('contracts.ap_state_open_stale', (int)$clmApCurrent['version_no'], (int)$clmApNewest['version_no'])); ?></div>
                    <?php else: ?>
                    <div class="clm-banner clm-banner-sign" id="apState" data-state="open"><?php echo e(t('contracts.ap_state_open', (int)$clmApCurrent['version_no'])); ?></div>
                    <?php endif; ?>
                    <?php else: ?>
                    <p class="clm-small" id="apNone"><?php echo e(t('contracts.ap_none')); ?></p>
                    <?php if ($clmApNeed): ?><div class="clm-banner clm-banner-sign" id="apRulesNeed"><?php echo e(t('contracts.ap_rules_need')); ?></div><?php endif; ?>
                    <?php endif; ?>

                    <?php foreach ($clmApPackages as $ap): $apMine = null;
                          foreach ($ap['approvers'] as $apA) if ((int)$apA['user_id'] === (int)$clmCtx['uid'] && $apA['status'] === 'pending'
                                                                && (int)$apA['step_no'] <= (int)$ap['active_step']) $apMine = $apA; ?>
                    <div class="clm-ap-pack" data-package="<?php echo (int)$ap['id']; ?>" data-status="<?php echo e($ap['status']); ?>" style="border-top:1px solid #e5e7eb; padding:12px 0;">
                        <div><strong><?php echo e(t('contracts.ap_pack_title', (int)$ap['version_no'])); ?></strong>
                            <span class="clm-pill clm-ap-<?php echo e($ap['status']); ?>"><?php echo e(t('contracts.ap_status_' . $ap['status'])); ?></span>
                            <span class="clm-small"><?php echo e(t('contracts.ap_requested_by', $ap['requested_by_name'] ?: '-', ContractService::localTime($ap['created_at']))); ?></span></div>
                        <div class="clm-small clm-mono" title="SHA-256"><?php echo e(substr((string)$ap['sha256'], 0, 16)); ?>&hellip;</div>
                        <?php if ($ap['note'] !== ''): ?><div class="clm-small" style="margin-top:4px;"><?php echo nl2br(e($ap['note'])); ?></div><?php endif; ?>
                        <?php if ($ap['status'] === 'withdrawn'): ?>
                        <div class="clm-small" style="margin-top:4px;"><?php echo e(t('contracts.ap_withdrawn_by', $ap['closed_by_name'] ?: '-', ContractService::localTime($ap['closed_at']), (string)$ap['withdraw_reason'])); ?></div>
                        <?php endif; ?>
                        <ul style="font-size:13px; padding-left:18px; margin:8px 0;">
                            <?php foreach ($ap['approvers'] as $apA): ?>
                            <li data-approver="<?php echo (int)$apA['user_id']; ?>" data-decision="<?php echo e($apA['status']); ?>" data-step="<?php echo (int)$apA['step_no']; ?>"
                                data-waiting="<?php echo ($ap['status'] === 'open' && $apA['status'] === 'pending' && (int)$apA['step_no'] > (int)$ap['active_step']) ? 1 : 0; ?>"><?php
                                if ($ap['steps'] > 1): ?><span class="clm-small"><?php echo e(t('contracts.ap_step_label', (int)$apA['step_no'])); ?></span> <?php endif; ?><?php echo e(($apA['full_name'] ?: $apA['username']) ?: ('#' . (int)$apA['user_id'])); ?>:
                                <strong><?php echo e(t('contracts.ap_decision_' . $apA['status'])); ?></strong>
                                <?php if ($ap['status'] === 'open' && $apA['status'] === 'pending' && (int)$apA['step_no'] > (int)$ap['active_step']): ?><span class="clm-small">(<?php echo e(t('contracts.ap_step_waiting')); ?>)</span><?php endif; ?>
                                <?php if ($apA['status'] === 'reassigned'): ?><span class="clm-small" data-replaced="<?php echo $apA['replaced_by'] ? 1 : 0; ?>"><?php echo e($apA['replaced_by']
                                    ? t('contracts.ap_replaced_by', (string)($apA['replaced_by_name'] ?? '-')) : t('contracts.ap_waiting_replacement')); ?></span><?php endif; ?>
                                <?php if ($apA['decided_at']): ?><span class="clm-small"><?php echo e(ContractService::localTime($apA['decided_at'])); ?></span><?php endif; ?>
                                <?php if ((string)$apA['comment'] !== ''): ?><div class="clm-small"><?php echo nl2br(e($apA['comment'])); ?></div><?php endif; ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if ($apMine && $ap['status'] === 'open'): ?>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-ap-decide" style="background:#f9fafb; padding:10px 12px; border-radius:6px;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="approval_decide">
                            <input type="hidden" name="package_id" value="<?php echo (int)$ap['id']; ?>">
                            <p class="clm-small" style="margin-top:0;"><?php echo e(t('contracts.ap_decide_help', (int)$ap['version_no'])); ?>
                                <?php if (($clmById[(int)$ap['version_id']]['mime_type'] ?? '') === ContractDocx::MIME): ?><a class="clm-btn clm-btn-sm" data-ap-view href="legal-contract-view.php?id=<?php echo (int)$clmId; ?>&amp;version_id=<?php echo (int)$ap['version_id']; ?>"><?php echo e(t('contracts.rv_open')); ?></a><?php endif; ?>
                                <a href="api/contract-file.php?contract_id=<?php echo (int)$clmId; ?>&amp;version_id=<?php echo (int)$ap['version_id']; ?>"><?php echo e(t('contracts.ap_download', (int)$ap['version_no'])); ?></a></p>
                            <label for="ap_comment_<?php echo (int)$ap['id']; ?>" style="display:block; font-size:12px; font-weight:600; color:#555;"><?php echo e(t('contracts.ap_comment')); ?></label>
                            <textarea id="ap_comment_<?php echo (int)$ap['id']; ?>" name="comment" maxlength="1000" rows="2" style="width:100%; margin-bottom:8px;"></textarea>
                            <button type="submit" name="decision" value="approved" class="clm-btn"><?php echo e(t('contracts.ap_approve')); ?></button>
                            <button type="submit" name="decision" value="rejected" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.ap_reject')); ?></button>
                        </form>
                        <?php endif; ?>
                        <?php if ($clmApCanManage && $clmApCurrent && (int)$clmApCurrent['id'] === (int)$ap['id']): ?>
                        <details style="margin-top:8px;"><summary class="clm-small" style="cursor:pointer;"><?php echo e(t('contracts.ap_withdraw')); ?></summary>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-row clm-ap-withdraw" style="margin-top:6px;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="approval_withdraw">
                            <input type="hidden" name="package_id" value="<?php echo (int)$ap['id']; ?>">
                            <div style="flex:1; min-width:240px;"><label for="ap_wr_<?php echo (int)$ap['id']; ?>"><?php echo e(t('contracts.ap_withdraw_reason')); ?></label>
                                <input id="ap_wr_<?php echo (int)$ap['id']; ?>" name="reason" maxlength="1000" required minlength="10" style="width:100%;"></div>
                            <button type="submit" class="clm-btn clm-btn-outline"><?php echo e(t('contracts.ap_withdraw_btn')); ?></button>
                        </form>
                        <p class="clm-small"><?php echo e(t('contracts.ap_withdraw_help')); ?></p></details>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>

                    <?php if ($clmApCanManage && $clmApNewest && (!$clmApCurrent || $clmApCurrent['status'] !== 'open')): ?>
                    <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="apRequestForm" style="border-top:1px solid #e5e7eb; padding-top:12px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="op" value="approval_request">
                        <h3 style="margin:0 0 6px; font-size:14px;"><?php echo e(t('contracts.ap_request_heading', (int)$clmApNewest['version_no'])); ?></h3>
                        <?php if ($clmApRules): ?>
                        <div id="apRules" style="margin:0 0 10px;"><strong style="font-size:13px;"><?php echo e(t('contracts.ap_rules_heading')); ?></strong>
                            <?php foreach ($clmApRules as $apR): ?>
                            <div class="clm-ap-rule" data-rule="<?php echo (int)$apR['id']; ?>" data-step="<?php echo (int)$apR['step_no']; ?>" style="margin:6px 0; font-size:13px;">
                                <div><?php echo e(t('contracts.ap_rule_line', (int)$apR['step_no'], (string)$apR['name'])); ?></div>
                                <?php if ($apR['approver_user_id'] !== null): ?>
                                <div class="clm-small"><?php echo e($apR['eligible'] ? t('contracts.ap_rule_named', (string)($apR['eligible'][0]['full_name'] ?: $apR['eligible'][0]['username'])) : t('contracts.ap_rule_nobody')); ?></div>
                                <?php elseif (!$apR['eligible']): ?>
                                <div class="clm-small clm-ap-rule-nobody"><?php echo e(t('contracts.ap_rule_nobody')); ?></div>
                                <?php else: ?>
                                <label class="clm-small" for="ap_rule_<?php echo (int)$apR['id']; ?>"><?php echo e(t('contracts.ap_rule_pick')); ?></label>
                                <?php
                            $pp = ['id' => 'ap_rule_' . (int)$apR['id'], 'name' => 'rule_pick[' . (int)$apR['id'] . ']', 'role' => 'rule', 'contract' => $clmId, 'ref' => (int)$apR['id'], 'required' => true];
                            require __DIR__ . '/../people-picker.php'; ?>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($clmPeople->any($clmCtx, 'approver', $clm)): ?>
                        <div style="margin:0 0 8px; max-width:520px;"><label class="clm-small" for="ap_people"><?php echo e(t($clmApRules ? 'contracts.ap_extra_pick' : 'contracts.ap_pick')); ?></label>
                            <?php $pp = ['id' => 'ap_people', 'name' => 'approvers[]', 'role' => 'approver', 'contract' => $clmId, 'multi' => ContractApprovalService::MAX_APPROVERS, 'required' => !$clmApRules];
                            require __DIR__ . '/../people-picker.php'; ?>
                            <p class="clm-small" id="apNamed"><?php echo e(t('contracts.ap_pick_named')); ?></p>
                            <label class="clm-small"><input type="checkbox" name="keep_access" value="1" id="apKeep"> <?php echo e(t('contracts.ap_keep_access')); ?></label></div>
                        <label for="ap_note" style="display:block; font-size:12px; font-weight:600; color:#555;"><?php echo e(t('contracts.ap_note')); ?></label>
                        <textarea id="ap_note" name="note" maxlength="1000" rows="2" style="width:100%; margin-bottom:8px;"></textarea>
                        <button type="submit" class="clm-btn" id="apRequestBtn"><?php echo e(t('contracts.ap_request_btn')); ?></button>
                        <?php else: ?>
                        <p class="clm-small" id="apNoCandidates"><?php echo e(t('contracts.ap_no_candidates')); ?></p>
                        <?php endif; ?>
                    </form>
                    <?php endif; ?>
                </div>
