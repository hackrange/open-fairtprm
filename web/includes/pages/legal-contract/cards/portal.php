<?php // Legal contract page, card #portal. Page scope variables; see legal-contract.php. ?>
                <div class="clm-card" id="portal">
                    <h2><?php echo e(t('contracts.portal_heading')); ?></h2>
                    <p class="clm-small"><?php echo e(t('contracts.portal_help')); ?></p>
                    <?php if ($clmM365Open && $clmM365Open['status'] === 'open'): ?><p class="clm-banner" id="m365PortalWarn" style="background:#fffbeb; border-color:#fcd34d; color:#92400e;"><?php echo e(t('contracts.m365_portal_warn', (int)$clmM365Open['version_no'])); ?></p><?php endif; ?>
                    <?php if ($clmPortalNew): ?>
                    <div class="clm-banner" id="portalNewLink" data-link="<?php echo (int)$clmPortalNew['id']; ?>" style="background:#ecfdf5; border-color:#10b981; color:#065f46;">
                        <div><?php echo e(t(!empty($clmPortalNew['revealed']) ? 'contracts.portal_reveal_copy' : ($clmPortalNew['emailed'] ? 'contracts.portal_new_emailed' : 'contracts.portal_new_copy'))); ?></div>
                        <input type="text" readonly id="portalNewUrl" value="<?php echo e($clmPortalNew['url']); ?>" style="width:100%; margin-top:6px; font-family:monospace; font-size:12px;" aria-label="<?php echo e(t('contracts.portal_link_label')); ?>">
                    </div>
                    <?php endif; ?>
                    <?php if ($clmPortalMsgs): ?>
                    <h3 style="font-size:14px; margin:14px 0 6px;"><?php echo e(t('contracts.portal_msgs_heading')); ?></h3>
                    <ul class="clm-portal-msgs" style="list-style:none; padding:0; margin:0;">
                        <?php foreach ($clmPortalMsgs as $pm): ?>
                        <li class="clm-portal-msg" data-portal-msg="<?php echo (int)$pm['id']; ?>" data-kind="<?php echo e($pm['kind']); ?>" style="border-top:1px solid #eee; padding:8px 0; font-size:13px;">
                            <strong><?php echo e($pm['recipient_name'] ?: $pm['recipient_email']); ?></strong>
                            <span class="clm-small"><?php echo e(ContractService::localTime($pm['created_at'])); ?></span>
                            <?php if ($pm['kind'] === 'agreed'): ?><span class="clm-pill clm-st-approval"><?php echo e(t('contracts.portal_agreed_pill', (int)$pm['version_no'])); ?></span><?php endif; ?>
                            <?php if ($pm['body'] !== ''): ?><div style="white-space:pre-wrap; margin-top:4px;"><?php echo e($pm['body']); ?></div><?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                    <?php if ($clmPortalLinks): ?>
                    <table class="vendor-table" style="box-shadow:none; margin:12px 0;">
                        <thead><tr><th><?php echo e(t('contracts.portal_col_to')); ?></th><th><?php echo e(t('contracts.col_version')); ?></th><th><?php echo e(t('contracts.portal_col_state')); ?></th><th><?php echo e(t('contracts.portal_col_activity')); ?></th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($clmPortalLinks as $pl): ?>
                        <tr data-portal-link="<?php echo (int)$pl['id']; ?>" data-state="<?php echo e($pl['state']); ?>">
                            <td><?php echo e($pl['recipient_name'] !== '' ? $pl['recipient_name'] . ' <' . $pl['recipient_email'] . '>' : $pl['recipient_email']); ?>
                                <div class="clm-small"><?php echo e(t('contracts.portal_sent_by', (string)($pl['created_by_name'] ?? '-'), ContractService::localTime($pl['created_at']))); ?></div></td>
                            <td>v<?php echo (int)$pl['version_no']; ?><?php if (!(int)$pl['allow_upload']): ?><div class="clm-small"><?php echo e(t('contracts.portal_no_upload')); ?></div><?php endif; ?>
                                <?php if ((int)$pl['allow_upload'] && $pl['state'] === 'open' && $clmPortalCan): ?>
                                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" class="clm-portal-mode" style="margin-top:4px;" data-disable-on-submit>
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="op" value="portal_mode">
                                    <input type="hidden" name="link_id" value="<?php echo (int)$pl['id']; ?>">
                                    <select name="edit_mode" aria-label="<?php echo e(t('contracts.portal_f_edit')); ?>"><?php foreach (['redline', 'comment', 'none'] as $pm): ?><option value="<?php echo e($pm); ?>"<?php echo $pl['edit_mode'] === $pm ? ' selected' : ''; ?>><?php echo e(t('contracts.portal_mode_' . $pm)); ?></option><?php endforeach; ?></select>
                                    <button type="submit" class="clm-btn clm-btn-sm clm-btn-outline"><?php echo e(t('contracts.portal_mode_save')); ?></button>
                                </form>
                                <?php endif; ?></td>
                            <td><span class="clm-pill"><?php echo e(t('contracts.portal_state_' . $pl['state'])); ?></span>
                                <div class="clm-small"><?php echo e(t('contracts.portal_expires', ContractService::localTime($pl['expires_at']))); ?></div></td>
                            <td class="clm-small"><?php echo e(t('contracts.portal_activity', (int)$pl['open_count'], (int)$pl['upload_count'])); ?>
                                <?php if ($pl['last_opened_at']): ?><div><?php echo e(t('contracts.portal_last_opened', ContractService::localTime($pl['last_opened_at']))); ?></div><?php endif; ?></td>
                            <td><?php if ($clmPortalCanRevoke && $pl['state'] === 'open'): ?>
                                <?php if ((int)$pl['can_reveal']): ?>
                                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="op" value="portal_reveal">
                                    <input type="hidden" name="link_id" value="<?php echo (int)$pl['id']; ?>">
                                    <button type="submit" class="clm-btn clm-btn-outline clm-portal-reveal" style="padding:3px 10px;"><?php echo e(t('contracts.portal_reveal')); ?></button>
                                </form>
                                <?php else: ?><span class="clm-small clm-portal-noreveal"><?php echo e(t('contracts.portal_reveal_old')); ?></span><?php endif; ?>
                                <?php endif; ?>
                                <?php if ($clmPortalCanRevoke && in_array($pl['state'], ['open', 'closed'], true)): ?>
                                <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="op" value="portal_revoke">
                                    <input type="hidden" name="link_id" value="<?php echo (int)$pl['id']; ?>">
                                    <button type="submit" class="clm-btn clm-btn-outline clm-portal-revoke" style="padding:3px 10px;"><?php echo e(t('contracts.revoke')); ?></button>
                                </form><?php endif; ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                    <?php if ($clmPortalCan && $clmVersions): ?>
                    <details id="portalShare"<?php echo !$clmPortalLinks ? ' open' : ''; ?> style="margin-top:10px;">
                        <summary style="cursor:pointer; font-weight:600; font-size:14px;"><?php echo e(t('contracts.portal_share_heading')); ?></summary>
                        <form method="post" action="legal-contract.php?id=<?php echo (int)$clmId; ?>" id="portalForm" data-disable-on-submit>
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="portal_create">
                            <div class="clm-grid">
                                <div><label for="p_email"><?php echo e(t('contracts.portal_f_email')); ?></label><input id="p_email" name="recipient_email" type="email" maxlength="254" required></div>
                                <div><label for="p_name"><?php echo e(t('contracts.portal_f_name')); ?></label><input id="p_name" name="recipient_name" maxlength="200"></div>
                                <div><label for="p_ver"><?php echo e(t('contracts.portal_f_version')); ?></label><select id="p_ver" name="version_id">
                                    <?php foreach ($clmVersions as $v): ?><option value="<?php echo (int)$v['id']; ?>"<?php echo (int)$v['id'] === ($clmLatestOurs ?: (int)$clmVersions[0]['id']) ? ' selected' : ''; ?>>v<?php echo (int)$v['version_no']; ?> - <?php echo e($v['original_filename']); ?> (<?php echo e(t('contracts.source_' . $v['source'])); ?>)</option><?php endforeach; ?>
                                </select></div>
                                <div><label for="p_days"><?php echo e(t('contracts.portal_f_days')); ?></label><input id="p_days" name="days" type="number" min="<?php echo ContractPortalService::MIN_DAYS; ?>" max="<?php echo ContractPortalService::MAX_DAYS; ?>" value="<?php echo ContractPortalService::DEFAULT_DAYS; ?>" required></div>
                                <div class="wide"><label for="p_msg"><?php echo e(t('contracts.portal_f_message')); ?></label><textarea id="p_msg" name="message" rows="3" maxlength="<?php echo ContractPortalService::MESSAGE_MAX; ?>"></textarea></div>
                                <div class="wide">
                                    <label style="font-weight:normal;"><input type="checkbox" name="allow_upload" value="1" id="p_upload" checked> <?php echo e(t('contracts.portal_f_upload')); ?></label>
                                    <label for="p_edit" style="margin-top:6px;"><?php echo e(t('contracts.portal_f_edit')); ?></label>
                                    <select id="p_edit" name="edit_mode"><?php foreach (['redline', 'comment', 'none'] as $pm): ?><option value="<?php echo e($pm); ?>"><?php echo e(t('contracts.portal_mode_' . $pm)); ?></option><?php endforeach; ?></select>
                                    <p class="clm-small"><?php echo e(t('contracts.portal_f_edit_help')); ?></p>
                                    <label style="font-weight:normal;"><input type="checkbox" name="send_email" value="1" id="p_send" checked> <?php echo e(t('contracts.portal_f_send')); ?></label>
                                </div>
                            </div>
                            <p class="clm-small" style="margin:8px 0;"><?php echo e(t('contracts.portal_share_help')); ?></p>
                            <?php $frPv = $clmLatestOurs ?: (int)$clmVersions[0]['id']; if ($clmAiOn && empty($clmFrPass[$frPv])): ?>
                            <p class="clm-small" id="frPortalWarn" style="margin:8px 0; color:#92400e;"><?php echo e(t('contracts.fr_portal_warn', (int)$clmById[$frPv]['version_no'])); ?> <a href="#finalReview"><?php echo e(t('contracts.fr_gate_link')); ?></a></p>
                            <?php endif; ?>
                            <button type="submit" class="clm-btn" id="portalSubmit"><?php echo e(t('contracts.portal_share_btn')); ?></button>
                        </form>
                    </details>
                    <?php elseif (!$clmPortalLinks): ?>
                    <p class="clm-small" id="portalNone"><?php echo e(t(in_array($clm['status'], ContractService::CLOSED, true) ? 'contracts.portal_closed' : ($clmVersions ? 'contracts.portal_none' : 'contracts.portal_no_versions'))); ?></p>
                    <?php endif; ?>
                </div>
