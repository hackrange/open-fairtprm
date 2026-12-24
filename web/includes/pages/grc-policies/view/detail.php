<?php /*
   grc-policies.php: One policy: details, current content, version history and acknowledgment tracking. Included in
   place; runs in the page's scope.
*/ ?>
            <!-- Policy Detail -->
            <a href="grc-policies.php" class="back-link">&larr; <?php echo e(t('grc_policies.back_to_policies')); ?></a>

            <div class="detail-card">
                <h3><?php echo e($policyDetail['policy_ref']); ?> - <?php echo e($policyDetail['title']); ?></h3>
                <div class="detail-grid">
                    <div class="detail-item"><div class="label"><?php echo e(t('grc_policies.label_status')); ?></div><div class="value"><span class="status-badge status-<?php echo e($policyDetail['status']); ?>"><?php echo e(GRCService::policyStatusLabel($policyDetail['status'])); ?></span></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc_policies.label_category')); ?></div><div class="value"><?php echo e(GRCService::policyCategoryLabel($policyDetail['category'] ?? null)); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc_policies.label_owner')); ?></div><div class="value"><?php echo e($policyDetail['owner_name'] ?? '-'); ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc_policies.label_current_version')); ?></div><div class="value">v<?php echo (int)$policyDetail['current_version']; ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc_policies.label_next_review')); ?></div><div class="value"><?php echo $policyDetail['next_review_date'] ? e(date('M j, Y', strtotime($policyDetail['next_review_date']))) : '-'; ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc_policies.review_frequency')); ?></div><div class="value"><?php echo (int)$policyDetail['review_frequency_months']; ?></div></div>
                    <div class="detail-item"><div class="label"><?php echo e(t('grc_policies.label_approver')); ?></div><div class="value"><?php echo e($policyDetail['approver_name'] ?? '-'); ?></div></div>
                </div>
                <?php if (!empty($policyDetail['description'])): ?>
                <p style="font-size:13px;color:#374151;"><?php echo e($policyDetail['description']); ?></p>
                <?php endif; ?>
                <?php if (!$readOnly): ?>
                <?php
                $pid        = (int)$policyDetail['id'];
                $isRetired  = ($policyDetail['status'] ?? '') === 'retired';
                $isSystem   = !empty($policyDetail['is_system']);
                $canDelete  = $policyService->canDeletePolicy($policyDetail);
                $ackCount   = count($policyDetail['acknowledgments'] ?? []);
                // Force delete exists only for the case the normal delete refuses
                // on acknowledgment grounds. A system policy is never destroyable.
                $canForce   = $isAdmin && !$canDelete && !$isSystem && $ackCount > 0;
                ?>
                <div style="margin-top:12px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                    <a href="grc-policies.php?edit=<?php echo $pid; ?>" class="btn btn-sm btn-outline"><?php echo e(t('grc_policies.edit_new_version')); ?></a>

                    <?php if ($canDelete): ?>
                    <form method="post" class="js-confirm-delete" style="display:inline;margin:0;" data-confirm="<?php echo e(t('grc_policies.delete_confirm')); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="policy_id" value="<?php echo $pid; ?>">
                        <button type="submit" class="btn btn-sm btn-danger"><?php echo e(t('grc_policies.delete_policy')); ?></button>
                    </form>
                    <?php elseif ($isSystem): ?>
                    <span class="delete-blocked"><?php echo e(t('grc_policies.cannot_delete_system')); ?></span>
                    <?php else: ?>
                    <span class="delete-blocked"><?php echo e(t('grc_policies.cannot_delete_acknowledged')); ?></span>
                    <?php endif; ?>

                    <?php if ($isRetired): ?>
                    <form method="post" style="display:inline;margin:0;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="action" value="reinstate">
                        <input type="hidden" name="policy_id" value="<?php echo $pid; ?>">
                        <button type="submit" class="btn btn-sm btn-outline"><?php echo e(t('grc_policies.reinstate_policy')); ?></button>
                    </form>
                    <?php else: ?>
                    <form method="post" class="js-confirm-delete" style="display:inline;margin:0;" data-confirm="<?php echo e(t('grc_policies.retire_confirm')); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="action" value="retire">
                        <input type="hidden" name="policy_id" value="<?php echo $pid; ?>">
                        <button type="submit" class="btn btn-sm btn-outline"><?php echo e(t('grc_policies.retire_policy')); ?></button>
                    </form>
                    <?php endif; ?>
                </div>

                <?php if ($canForce): ?>
                <div class="force-delete-zone">
                    <div class="force-delete-banner">
                        <strong><?php echo e(t('grc_policies.force_delete_banner_title')); ?></strong>
                        <p><?php echo e(t('grc_policies.force_delete_banner_body', $ackCount)); ?></p>
                    </div>
                    <form method="post" class="js-confirm-delete" style="display:inline;margin:0;"
                          data-confirm="<?php echo e(t('grc_policies.force_delete_confirm', $policyDetail['policy_ref'], $ackCount)); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="action" value="force_delete">
                        <input type="hidden" name="confirm_force" value="1">
                        <input type="hidden" name="policy_id" value="<?php echo $pid; ?>">
                        <button type="submit" class="btn btn-sm btn-danger"><?php echo e(t('grc_policies.force_delete_policy')); ?></button>
                    </form>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Current Policy Content -->
            <?php
            $currentContent = '';
            foreach ($policyDetail['versions'] as $v) {
                if ($v['status'] === 'published' || ($currentContent === '' && $v['status'] !== 'superseded')) {
                    $currentContent = $v['content_markdown'] ?? '';
                    break;
                }
            }
            if ($currentContent === '' && !empty($policyDetail['versions'])) {
                $currentContent = $policyDetail['versions'][0]['content_markdown'] ?? '';
            }
            ?>
            <?php if ($currentContent): ?>
            <div class="policy-content"><?php echo SafeMarkdown::render($currentContent); // encodes the text itself ?></div>
            <?php endif; ?>

            <!-- Version History -->
            <div class="detail-card">
                <h3><?php echo e(t('grc_policies.version_history')); ?></h3>
                <?php if (!empty($policyDetail['versions'])): ?>
                <ul class="version-list">
                    <?php foreach ($policyDetail['versions'] as $v): ?>
                    <li>
                        <div style="flex:1;">
                            <strong>v<?php echo (int)$v['version_number']; ?></strong>
                            <span class="status-badge status-<?php echo e($v['status']); ?>" style="margin-left:8px;"><?php echo e(GRCService::policyStatusLabel($v['status'])); ?></span>
                            <div style="font-size:12px;color:#6b7280;margin-top:4px;">
                                <?php echo e($v['change_summary'] ?? ''); ?>
                                &middot; <?php echo e(t('grc_policies.version_by', $v['created_by_name'] ?? '-')); ?>
                                <?php if ($v['approved_by_name']): ?>
                                &middot; <?php echo e(t('grc_policies.version_approved_by', $v['approved_by_name'])); ?>
                                <?php endif; ?>
                                <?php if ($v['published_at']): ?>
                                &middot; <?php echo e(t('grc_policies.version_published_on', date('M j, Y', strtotime($v['published_at'])))); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if (!$readOnly): ?>
                        <div style="display:flex;gap:6px;">
                            <?php if ($v['status'] === 'draft'): ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="version_id" value="<?php echo (int)$v['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-success"><?php echo e(t('grc_policies.approve')); ?></button>
                            </form>
                            <?php endif; ?>
                            <?php if ($v['status'] === 'approved'): ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="action" value="publish">
                                <input type="hidden" name="version_id" value="<?php echo (int)$v['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-info"><?php echo e(t('grc_policies.publish')); ?></button>
                            </form>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <p style="color:#6b7280;font-size:13px;"><?php echo e(t('grc_policies.no_versions')); ?></p>
                <?php endif; ?>
            </div>

            <!-- Acknowledgment Tracking -->
            <?php if ($policyDetail['requires_acknowledgment'] ?? false): ?>
            <div class="detail-card">
                <h3><?php echo e(t('grc_policies.acknowledgment_tracking')); ?></h3>
                <?php
                $ackCount = count($policyDetail['acknowledgments'] ?? []);
                // The denominator is the policy's own audience, so the figure
                // reads "of those who have to", not "of everyone on the system".
                $totalUsers = (int)($policyDetail['audience_size'] ?? 0);
                $ackPct = $totalUsers > 0 ? round(($ackCount / $totalUsers) * 100) : 0;
                $ackGroups = $policyDetail['ack_groups'] ?? [];
                ?>
                <div style="font-size:13px;color:#374151;margin-bottom:8px;">
                    <?php echo e(t('grc_policies.users_acknowledged', $ackCount, $totalUsers, $ackPct)); ?>
                </div>
                <div style="font-size:12px;color:#6b7280;margin-bottom:8px;">
                    <?php echo e(t('grc_policies.audience_label')); ?>:
                    <?php if (empty($ackGroups)): ?>
                        <strong><?php echo e(t('grc_policies.audience_all_users')); ?></strong>
                    <?php else: ?>
                        <strong><?php
                            echo e(implode(', ', array_map(
                                fn($g) => $g['display_name'] ?: $g['group_name'],
                                $ackGroups
                            )));
                        ?></strong>
                    <?php endif; ?>
                </div>
                <div class="ack-progress"><div class="ack-progress-fill" style="width:<?php echo $ackPct; ?>%"></div></div>

                <!-- Current user can acknowledge -->
                <?php
                $userHasAcked = false;
                foreach ($policyDetail['acknowledgments'] as $ack) {
                    if ((int)$ack['user_id'] === (int)$user['id']) {
                        $userHasAcked = true;
                        break;
                    }
                }
                ?>
                <?php $userInAudience = $policyService->isInAudience((int)$policyDetail['id'], (int)$user['id']); ?>
                <?php if (!$userHasAcked && $policyDetail['status'] === 'published' && $userInAudience): ?>
                <form method="post" style="margin-top:12px;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="acknowledge">
                    <input type="hidden" name="policy_id" value="<?php echo (int)$policyDetail['id']; ?>">
                    <button type="submit" class="btn btn-success"><?php echo e(t('grc_policies.acknowledge_button')); ?></button>
                </form>
                <?php elseif ($userHasAcked): ?>
                <p style="color:#065f46;font-size:13px;margin-top:8px;"><?php echo e(t('grc_policies.you_acknowledged')); ?></p>
                <?php elseif (!$userInAudience && $policyDetail['status'] === 'published'): ?>
                <p style="color:#6b7280;font-size:13px;margin-top:8px;"><?php echo e(t('grc_policies.not_in_audience')); ?></p>
                <?php endif; ?>

                <?php if (!$readOnly): ?>
                <details style="margin-top:14px;">
                    <summary style="cursor:pointer;font-size:13px;font-weight:500;color:#374151;"><?php echo e(t('grc_policies.change_audience')); ?></summary>
                    <form method="post" style="margin-top:10px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="action" value="set_ack_groups">
                        <input type="hidden" name="policy_id" value="<?php echo (int)$policyDetail['id']; ?>">
                        <p style="font-size:12px;color:#6b7280;margin:0 0 8px;"><?php echo e(t('grc_policies.audience_help')); ?></p>
                        <?php
                        $selectedIds = array_map(fn($g) => (int)$g['id'], $ackGroups);
                        foreach ($policyService->getSelectableGroups() as $g):
                        ?>
                        <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:400;margin-bottom:6px;">
                            <input type="checkbox" name="ack_groups[]" value="<?php echo (int)$g['id']; ?>" style="width:auto;margin:0;"
                                   <?php echo in_array((int)$g['id'], $selectedIds, true) ? 'checked' : ''; ?>>
                            <span><?php echo e($g['display_name'] ?: $g['group_name']); ?>
                                <span style="color:#6b7280;">(<?php echo (int)$g['member_count']; ?>)</span></span>
                        </label>
                        <?php endforeach; ?>
                        <button type="submit" class="btn btn-sm btn-primary" style="margin-top:8px;"><?php echo e(t('grc_policies.save_audience')); ?></button>
                    </form>
                </details>
                <?php endif; ?>

                <?php if (!empty($policyDetail['acknowledgments'])): ?>
                <details style="margin-top:16px;">
                    <summary style="cursor:pointer;font-size:13px;font-weight:500;color:#374151;"><?php echo e(t('grc_policies.view_acknowledgments')); ?></summary>
                    <table class="grc-table" style="margin-top:8px;">
                        <thead><tr><th><?php echo e(t('grc_policies.col_user')); ?></th><th><?php echo e(t('grc_policies.col_email')); ?></th><th><?php echo e(t('grc_policies.col_acknowledged_at')); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($policyDetail['acknowledgments'] as $ack): ?>
                        <tr>
                            <td><?php echo e($ack['full_name']); ?></td>
                            <td><?php echo e($ack['email']); ?></td>
                            <td><?php echo e(date('M j, Y g:i A', strtotime($ack['acknowledged_at']))); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </details>
                <?php endif; ?>

                <?php if (!empty($policyDetail['pending_ack_users'])): ?>
                <details style="margin-top:8px;">
                    <summary style="cursor:pointer;font-size:13px;font-weight:500;color:#374151;"><?php echo e(t('grc_policies.pending_acknowledgments', count($policyDetail['pending_ack_users']))); ?></summary>
                    <table class="grc-table" style="margin-top:8px;">
                        <thead><tr><th><?php echo e(t('grc_policies.col_user')); ?></th><th><?php echo e(t('grc_policies.col_email')); ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($policyDetail['pending_ack_users'] as $pu): ?>
                        <tr>
                            <td><?php echo e($pu['full_name']); ?></td>
                            <td><?php echo e($pu['email']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </details>
                <?php endif; ?>
            </div>
            <?php endif; ?>
