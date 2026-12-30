<?php /*
   fourth-party-risk.php: Subprocessors > Seen in DNS. Included in place; runs in the page's scope.
*/
$fpMayEdit = $isAdmin || $isCyberTPRM || $isSuperAdmin; ?>
                <h1 class="page-title" style="margin: 0 0 5px 0;"><?php echo e(t('fourth-party-risk.fp_heading')); ?></h1>
                <p style="margin: 0 0 20px 0; color: #6b7280; font-size: 14px;"><?php echo e(t('fourth-party-risk.fp_intro')); ?></p>
<?php require __DIR__ . '/subprocessor-tabs.php'; ?>
                <?php echo fpDnsMessage($_GET); ?>
                <?php if (!$fpStatus['enabled']): ?>
                <div style="background: #fffbeb; border: 1px solid #fcd34d; border-radius: 8px; padding: 12px 16px; margin-bottom: 15px; font-size: 13px; color: #92400e;">
                    <?php echo e(t('fourth-party-risk.fp_off')); ?>
                    <?php if ($isAdmin): ?><a href="admin.php?section=scheduler" style="color: #92400e; font-weight: 600;"><?php echo e(t('fourth-party-risk.fp_off_link')); ?></a><?php endif; ?>
                </div>
                <?php endif; ?>
                <div class="card">
                    <form method="get" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-bottom: 12px;">
                        <input type="hidden" name="mode" value="subprocessors"><input type="hidden" name="view" value="dns">
                        <input type="text" name="d_q" maxlength="100" aria-label="<?php echo e(t('fourth-party-risk.fp_search')); ?>" placeholder="<?php echo e(t('fourth-party-risk.fp_search')); ?>" value="<?php echo e($fpFilter['d_q']); ?>" style="padding: 6px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; width: 260px;">
                        <select name="d_s" aria-label="<?php echo e(t('fourth-party-risk.fp_status')); ?>" style="padding: 6px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                            <?php foreach (['open', 'listed', 'dismissed', 'all'] as $o): ?><option value="<?php echo $o; ?>"<?php if ($fpFilter['d_s'] === $o) echo ' selected'; ?>><?php echo e(t('fourth-party-risk.fp_s_' . $o)); ?></option><?php endforeach; ?>
                        </select>
                        <select name="d_c" aria-label="<?php echo e(t('fourth-party-risk.fp_confidence')); ?>" style="padding: 6px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px;">
                            <?php foreach (['usual', 'high', 'all'] as $o): ?><option value="<?php echo $o; ?>"<?php if ($fpFilter['d_c'] === $o) echo ' selected'; ?>><?php echo e(t('fourth-party-risk.fp_c_' . $o)); ?></option><?php endforeach; ?>
                        </select>
                        <label style="font-size: 13px; display: inline-flex; gap: 5px; align-items: center;"><input type="checkbox" name="d_t" value="1"<?php if ($fpFilter['d_t'] === '1') echo ' checked'; ?>> <?php echo e(t('fourth-party-risk.fp_tier1')); ?></label>
                        <button type="submit" style="padding: 6px 14px; background: var(--theme-button-color); color: white; border: none; border-radius: 6px; font-size: 13px; cursor: pointer;"><?php echo e(t('fourth-party-risk.filter')); ?></button>
                        <a href="?mode=subprocessors&amp;view=dns" style="font-size: 12px; color: #6b7280; text-decoration: none;"><?php echo e(t('fourth-party-risk.clear')); ?></a>
                    </form>
                    <p style="color: #6b7280; font-size: 13px; margin: 0 0 15px 0;"><?php echo e(t('fourth-party-risk.fp_note')); ?>
                        <?php if ($fpStatus['last']) echo e(t('fourth-party-risk.fp_last', $fpStatus['checked'], $fpStatus['last'])); ?></p>
                    <?php if (!$fpPage): ?>
                    <p style="text-align: center; padding: 20px; color: #6b7280;"><?php echo e(t($fpStatus['checked'] ? 'fourth-party-risk.fp_empty_filter' : 'fourth-party-risk.fp_empty')); ?></p>
                    <?php else: ?>
                    <table id="fpDnsTable">
                        <thead><tr>
                            <th><?php echo e(t('fourth-party-risk.fp_col_service')); ?></th>
                            <th><?php echo e(t('fourth-party-risk.fp_col_company')); ?></th>
                            <th style="text-align: right;"><?php echo e(t('fourth-party-risk.fp_col_high')); ?></th>
                            <th style="text-align: right;"><?php echo e(t('fourth-party-risk.col_vendor_count')); ?></th>
                            <?php if ($fpMayEdit): ?><th style="text-align: right;"><?php echo e(t('fourth-party-risk.col_actions')); ?></th><?php endif; ?>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($fpPage as $s): $fpN = count($s['rows']); $fpId = 'fp-' . $s['key']; ?>
                            <tr>
                                <td style="font-weight: 600; font-size: 13px;"><?php echo e($s['service']); ?>
                                    <div style="font-weight: 400; font-size: 12px; color: #6b7280;"><?php echo e($s['domain']); ?> &middot; <?php echo e($s['category']); ?></div></td>
                                <td style="font-size: 13px; color: #6b7280;"><?php echo e($s['company'] !== '' ? $s['company'] : t('fourth-party-risk.fp_not_recorded')); ?></td>
                                <td style="text-align: right; font-size: 13px;"><?php echo (int)$s['high']; ?></td>
                                <td style="text-align: right; font-weight: 700; font-size: 15px;">
                                    <button type="button" class="sp-count-btn" aria-expanded="false" aria-controls="<?php echo e($fpId); ?>" title="<?php echo e(t('fourth-party-risk.vendors_using') . ' ' . $s['service']); ?>"
                                            style="background: none; border: none; padding: 4px 6px; font: inherit; color: inherit; cursor: pointer; text-decoration: underline;"><?php echo $fpN; ?></button></td>
                                <?php if ($fpMayEdit): ?>
                                <td style="text-align: right; white-space: nowrap;">
                                    <button type="button" class="sp-send-assessment-btn" data-sp-name="<?php echo e($s['service']); ?>"
                                            data-sp-vendors='<?php echo e(json_encode(array_map(fn($f) => ['id' => $f['vendor_id'], 'name' => $f['vendor_name']], $s['rows']), JSON_UNESCAPED_UNICODE)); ?>'
                                            style="padding: 6px 12px; background: var(--theme-button-color); color: white; border: none; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;"><?php echo e(t('fourth-party-risk.send_assessment')); ?></button></td>
                                <?php endif; ?>
                            </tr>
                            <tr id="<?php echo e($fpId); ?>" class="sp-vendors-row" hidden>
                                <td colspan="<?php echo $fpMayEdit ? 5 : 4; ?>" style="padding: 12px 16px;">
                                    <form method="post" action="fourth-party-risk.php">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="action" value="fp_dns">
                                        <?php foreach ($fpFilter as $k => $x): ?><input type="hidden" name="<?php echo e($k); ?>" value="<?php echo e($x); ?>"><?php endforeach; ?>
                                        <?php if ($fpMayEdit): ?>
                                        <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-bottom: 8px;">
                                            <label style="font-size: 13px; display: inline-flex; gap: 5px; align-items: center;"><input type="checkbox" class="fp-all"> <?php echo e(t('fourth-party-risk.fp_all')); ?></label>
                                            <?php if ($fpFilter['d_s'] !== 'listed'): ?>
                                            <button type="submit" name="do" value="add" style="padding: 6px 12px; background: var(--theme-button-color); color: white; border: none; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;"><?php echo e(t('fourth-party-risk.fp_add')); ?></button>
                                            <button type="submit" name="do" value="<?php echo $fpFilter['d_s'] === 'dismissed' ? 'restore' : 'dismiss'; ?>" style="padding: 6px 12px; background: white; color: #374151; border: 1px solid #d1d5db; border-radius: 6px; font-size: 12px; cursor: pointer;"><?php echo e(t($fpFilter['d_s'] === 'dismissed' ? 'fourth-party-risk.fp_restore' : 'fourth-party-risk.fp_dismiss')); ?></button>
                                            <?php endif; ?>
                                        </div>
                                        <?php endif; ?>
                                        <ul style="list-style: none; margin: 0; padding: 0; max-height: 420px; overflow-y: auto;">
                                        <?php foreach ($s['rows'] as $f): ?>
                                            <li style="padding: 8px 0; font-size: 13px; display: flex; gap: 10px; align-items: flex-start;">
                                                <?php if ($fpMayEdit): ?><input type="checkbox" name="ids[]" value="<?php echo $f['id']; ?>" aria-label="<?php echo e($f['vendor_name']); ?>"<?php if ($f['state'] === 'listed') echo ' disabled'; ?>><?php endif; ?>
                                                <div style="min-width: 0;">
                                                    <a href="vendor-onboarding.php?id=<?php echo $f['vendor_id']; ?>&amp;tab=subprocessors" style="font-weight: 600;"><?php echo e($f['vendor_name']); ?></a>
                                                    <?php echo fpDnsBadge($f['confidence']); ?>
                                                    <?php if ($f['state'] !== 'open'): ?><span style="font-size: 12px; color: #6b7280;"><?php echo e(t('fourth-party-risk.fp_s_' . $f['state'])); ?></span><?php endif; ?>
                                                    <?php echo fpDnsEvidence($f['evidence']); ?>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                        </ul>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php Pagination::renderControls($fpPgInfo, 'services', [25, 50, 100], 'd_'); ?>
                    <?php endif; ?>
                </div>
                <script nonce="<?php echo cspNonce(); ?>">
                document.querySelectorAll('.fp-all').forEach(function(all) {
                    all.addEventListener('change', function() {
                        all.form.querySelectorAll('input[name="ids[]"]:not(:disabled)').forEach(function(b) { b.checked = all.checked; });
                    });
                });
                </script>
