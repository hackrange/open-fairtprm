<?php /*
   vendor-onboarding-list.php: Expiring contracts view. Included in place; runs in the page's scope.
*/ ?>
                    <!-- Expiring Contracts View -->
                    <?php
                    // Pre-fetch assign-to users once (fix: use group_name not name)
                    $assignUsers = [];
                    try {
                        $assignUsers = $db->fetchAll("SELECT DISTINCT u.id, u.full_name FROM users u JOIN user_acl_groups uag ON u.id = uag.user_id JOIN acl_groups ag ON uag.group_id = ag.id WHERE ag.group_name IN ('procurement','legal','administrator','cyber_tprm') AND u.is_active = 1 ORDER BY u.full_name");
                    } catch (Exception $e) {}

                    // Calculate stats from document data
                    $ecTotal = count($expiringContractCases);
                    $ecExpiringSoon = 0; $ecExpired = 0; $ecAssigned = 0; $ecClosed = 0;
                    foreach ($expiringContractCases as $ec) {
                        if (($ec['case_status'] ?? '') === 'closed') { $ecClosed++; continue; }
                        $d = (int)($ec['days_until_expiry'] ?? 0);
                        if ($d < 0) $ecExpired++;
                        else $ecExpiringSoon++;
                        if (!empty($ec['assigned_to'])) $ecAssigned++;
                    }
                    ?>

                    <?php
                    $msgKey = $_GET['msg'] ?? '';
                    $msgs = ['reassigned' => t('vendor-onboarding-list.case_reassigned_success'), 'closed' => t('vendor-onboarding-list.case_closed'), 'reopened' => t('vendor-onboarding-list.case_reopened')];
                    if (isset($msgs[$msgKey])):
                    ?>
                    <div style="padding: 10px 15px; border-radius: 6px; margin-bottom: 15px; font-size: 13px;
                        <?php if ($msgKey === 'reassigned'): ?>background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0;<?php endif; ?>
                        <?php if ($msgKey === 'closed'): ?>background: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe;<?php endif; ?>
                        <?php if ($msgKey === 'reopened'): ?>background: #fef3c7; color: #92400e; border: 1px solid #fde68a;<?php endif; ?>">
                        <?php echo e($msgs[$msgKey]); ?>
                    </div>
                    <?php endif; ?>

                    <!-- Stat badges -->
                    <div style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap;">
                        <div style="background: #f3f4f6; border-radius: 8px; padding: 12px 18px; min-width: 100px; text-align: center;">
                            <div style="font-size: 22px; font-weight: 700; color: #374151;"><?php echo $ecTotal; ?></div>
                            <div style="font-size: 11px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px;"><?php echo e(t('vendor-onboarding-list.stat_total')); ?></div>
                        </div>
                        <div style="background: #fef3c7; border-radius: 8px; padding: 12px 18px; min-width: 100px; text-align: center;">
                            <div style="font-size: 22px; font-weight: 700; color: #92400e;"><?php echo $ecExpiringSoon; ?></div>
                            <div style="font-size: 11px; color: #92400e; text-transform: uppercase; letter-spacing: 0.5px;"><?php echo e(t('vendor-onboarding-list.stat_expiring_soon')); ?></div>
                        </div>
                        <div style="background: #fee2e2; border-radius: 8px; padding: 12px 18px; min-width: 100px; text-align: center;">
                            <div style="font-size: 22px; font-weight: 700; color: #991b1b;"><?php echo $ecExpired; ?></div>
                            <div style="font-size: 11px; color: #991b1b; text-transform: uppercase; letter-spacing: 0.5px;"><?php echo e(t('vendor-onboarding-list.stat_expired')); ?></div>
                        </div>
                        <div style="background: #dbeafe; border-radius: 8px; padding: 12px 18px; min-width: 100px; text-align: center;">
                            <div style="font-size: 22px; font-weight: 700; color: #1e40af;"><?php echo $ecAssigned; ?></div>
                            <div style="font-size: 11px; color: #1e40af; text-transform: uppercase; letter-spacing: 0.5px;"><?php echo e(t('vendor-onboarding-list.stat_assigned')); ?></div>
                        </div>
                        <div style="background: #d1fae5; border-radius: 8px; padding: 12px 18px; min-width: 100px; text-align: center;">
                            <div style="font-size: 22px; font-weight: 700; color: #065f46;"><?php echo $ecClosed; ?></div>
                            <div style="font-size: 11px; color: #065f46; text-transform: uppercase; letter-spacing: 0.5px;"><?php echo e(t('vendor-onboarding-list.stat_closed')); ?></div>
                        </div>
                    </div>

                    <?php if (empty($expiringContractCases)): ?>
                        <div class="empty-state">
                            <h3><?php echo e(t('vendor-onboarding-list.no_expiring_contracts')); ?></h3>
                            <p><?php echo e(t('vendor-onboarding-list.no_expiring_contracts_desc')); ?></p>
                        </div>
                    <?php else: ?>
                        <!-- Contract cards -->
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                        <?php foreach ($expiringContractCases as $ec):
                            $ecContractName = $ec['contract_name'] ?: t('vendor-onboarding-list.unnamed_contract');
                            $ecContractType = $ec['contract_type'] ?? t('vendor-onboarding-list.na');
                            $ecExpDate = $ec['contract_expiration_date'] ?? '';
                            $ecDaysUntil = (int)($ec['days_until_expiry'] ?? 0);
                            $ecIsExpired = $ecDaysUntil < 0;
                            $ecIsClosed = (($ec['case_status'] ?? '') === 'closed');
                            $ecCaseId = $ec['case_id'] ?? 0;
                        ?>
                        <div style="background: white; border-radius: 8px; border: 1px solid <?php echo $ecIsClosed ? '#d1d5db' : ($ecIsExpired ? '#fca5a5' : '#fde68a'); ?>; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); <?php echo $ecIsClosed ? 'opacity: 0.7;' : ''; ?>">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 10px;">
                                <div style="flex: 1; min-width: 200px;">
                                    <div style="font-weight: 600; font-size: 15px; color: #1f2937; margin-bottom: 4px;">
                                        <?php echo e($ec['vendor_name'] ?? t('vendor-onboarding-list.unknown_vendor')); ?>
                                    </div>
                                    <div style="font-size: 13px; color: #6b7280; margin-bottom: 8px;">
                                        <?php echo e($ecContractName); ?>
                                        <span style="color: #9ca3af;"> &middot; </span>
                                        <?php echo e($ecContractType); ?>
                                    </div>
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                                        <?php if ($ecIsClosed): ?>
                                            <span style="display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; background: #d1fae5; color: #065f46;"><?php echo e(t('vendor-onboarding-list.badge_closed')); ?></span>
                                        <?php elseif ($ecIsExpired): ?>
                                            <span style="display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; background: #fee2e2; color: #991b1b;"><?php echo e(t('vendor-onboarding-list.expired_before')); ?> <?php echo abs($ecDaysUntil); ?> <?php echo e(t('vendor-onboarding-list.days_ago')); ?></span>
                                        <?php elseif ($ecDaysUntil <= 0): ?>
                                            <span style="display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; background: #fee2e2; color: #991b1b;"><?php echo e(t('vendor-onboarding-list.expires_today')); ?></span>
                                        <?php else: ?>
                                            <span style="display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; background: #fef3c7; color: #92400e;"><?php echo e(t('vendor-onboarding-list.expires_in')); ?> <?php echo $ecDaysUntil; ?> <?php echo e(t('vendor-onboarding-list.days')); ?></span>
                                        <?php endif; ?>

                                        <?php if (!empty($ecExpDate)): ?>
                                            <span style="font-size: 12px; color: #9ca3af;"><?php echo date('M j, Y', strtotime($ecExpDate)); ?></span>
                                        <?php endif; ?>

                                        <?php if (!empty($ec['assigned_to_name'])): ?>
                                            <span style="font-size: 12px; color: #6b7280;">&#128100; <?php echo e($ec['assigned_to_name']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                                    <!-- Reassign dropdown -->
                                    <form method="POST" style="display: inline-flex; gap: 4px; align-items: center;">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="case_id" value="<?php echo (int)$ecCaseId; ?>">
                                        <input type="hidden" name="document_id" value="<?php echo (int)$ec['document_id']; ?>">
                                        <select name="new_assignee_id" style="padding: 4px 8px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 12px; max-width: 140px;">
                                            <option value=""><?php echo e(t('vendor-onboarding-list.assign_to')); ?></option>
                                            <?php foreach ($assignUsers as $au): ?>
                                            <option value="<?php echo $au['id']; ?>" <?php echo ($ec['assigned_to'] == $au['id']) ? 'selected' : ''; ?>><?php echo e($au['full_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" name="reassign_contract_case" class="btn btn-outline" style="padding: 4px 10px; font-size: 11px;"><?php echo e(t('vendor-onboarding-list.assign')); ?></button>
                                    </form>

                                    <!-- Close/Reopen -->
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="case_id" value="<?php echo (int)$ecCaseId; ?>">
                                        <input type="hidden" name="document_id" value="<?php echo (int)$ec['document_id']; ?>">
                                        <?php if ($ecIsClosed): ?>
                                            <input type="hidden" name="new_status" value="open">
                                            <button type="submit" name="update_contract_case_status" class="btn btn-outline" style="padding: 4px 10px; font-size: 11px; color: #92400e; border-color: #fde68a;"><?php echo e(t('vendor-onboarding-list.reopen')); ?></button>
                                        <?php else: ?>
                                            <input type="hidden" name="new_status" value="closed">
                                            <button type="submit" name="update_contract_case_status" class="btn btn-outline" style="padding: 4px 10px; font-size: 11px; color: #065f46; border-color: #a7f3d0;"><?php echo e(t('vendor-onboarding-list.close')); ?></button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

