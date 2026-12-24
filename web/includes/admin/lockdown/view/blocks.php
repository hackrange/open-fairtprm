<?php /*
   includes/admin/lockdown.php: Block log and page script. Included in place; runs in the page's scope.
*/ ?>
<!-- Card 4: Block Log -->
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
        <h3 style="margin: 0;"><?php echo e(t('admin_lockdown.block_log_heading')); ?></h3>
        <?php if (!empty($blocks)): ?>
        <div style="display: flex; gap: 8px;">
            <form method="POST" action="admin.php?section=lockdown" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="waf_action" value="export_block_log">
                <button type="submit" class="btn btn-sm btn-secondary" style="font-size: 12px;">
                    <?php echo e(t('admin_lockdown.btn_export_csv')); ?>
                </button>
            </form>
            <form method="POST" action="admin.php?section=lockdown" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="waf_action" value="clear_block_log">
                <button type="submit" class="btn btn-sm" style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; font-size: 12px;"
                        data-confirm="Clear all block log entries? This cannot be undone.">
                    <?php echo e(t('admin_lockdown.btn_clear_block_log')); ?>
                </button>
            </form>
        </div>
        <?php endif; ?>
    </div>
    <?php if (empty($blocks)): ?>
        <p style="color: #999;"><?php echo e(t('admin_lockdown.no_blocks')); ?></p>
    <?php else: ?>
        <p style="color: #666; margin-bottom: 15px; font-size: 13px;"><?php echo number_format(count($blocks)); ?> <?php echo e(t('admin_lockdown.block_events_suffix')); ?></p>
        <div style="overflow-x: auto; max-height: 400px; overflow-y: auto;">
            <table>
                <thead>
                    <tr>
                        <th style="width: 140px;"><?php echo e(t('admin_lockdown.col_blocked_at')); ?></th>
                        <th style="width: 110px;"><?php echo e(t('admin_lockdown.col_client_ip')); ?></th>
                        <th><?php echo e(t('admin_lockdown.col_uri')); ?></th>
                        <th style="width: 70px;"><?php echo e(t('admin_lockdown.col_method')); ?></th>
                        <th style="width: 70px;"><?php echo e(t('admin_lockdown.col_rule_id')); ?></th>
                        <th style="width: 60px;"><?php echo e(t('admin_lockdown.col_status')); ?></th>
                        <th style="width: 100px;"><?php echo e(t('admin_lockdown.col_actions')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($blocks as $b):
                        $details = json_decode($b['request_headers'] ?? '{}', true) ?: [];
                    ?>
                    <tr class="block-row" style="cursor: pointer;">
                        <td style="font-size: 12px; white-space: nowrap;"><?php echo e(formatLocalTime((string)$b['blocked_at'], 'M j, g:i A')); ?></td>
                        <td style="font-family: monospace; font-size: 12px;"><?php echo e($b['client_ip']); ?></td>
                        <td style="font-family: monospace; font-size: 12px; max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            <?php echo e($b['uri']); ?>
                        </td>
                        <td><span class="badge badge-blue"><?php echo e($b['method']); ?></span></td>
                        <td style="font-family: monospace; font-size: 12px;"><?php echo (int)$b['rule_id']; ?></td>
                        <td>
                            <?php if ($b['resolved']): ?>
                                <span class="badge badge-success"><?php echo e(t('admin_lockdown.status_resolved')); ?></span>
                            <?php else: ?>
                                <span class="badge badge-danger"><?php echo e(t('admin_lockdown.status_blocked')); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!$b['resolved']): ?>
                            <form method="POST" action="admin.php?section=lockdown" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="waf_action" value="add_exception">
                                <input type="hidden" name="exception_uri" value="<?php echo e($b['uri']); ?>">
                                <input type="hidden" name="exception_method" value="<?php echo e($b['method']); ?>">
                                <button type="submit" class="btn btn-sm" style="background: #dcfce7; color: #166534; border: 1px solid #bbf7d0;"
                                        data-confirm="<?php echo e('Add exception for ' . $b['method'] . ' ' . $b['uri'] . '?'); ?>">
                                    <?php echo e(t('admin_lockdown.btn_allow')); ?>
                                </button>
                            </form>
                            <?php else: ?>
                                <span style="color: #999; font-size: 12px;">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr class="block-detail-row" style="display: none;">
                        <td colspan="7" style="background: #f8fafc; padding: 12px 20px; border-top: none;">
                            <div style="display: grid; grid-template-columns: 120px 1fr; gap: 6px 16px; font-size: 12px;">
                                <span style="color: #64748b; font-weight: 600;"><?php echo e(t('admin_lockdown.label_rule_message')); ?></span>
                                <span style="font-family: monospace; color: #dc2626;"><?php echo e($b['rule_message'] ?: '—'); ?></span>

                                <?php if (!empty($details['match_detail'])): ?>
                                <span style="color: #64748b; font-weight: 600;"><?php echo e(t('admin_lockdown.label_match_detail')); ?></span>
                                <span style="font-family: monospace; word-break: break-all;"><?php echo e($details['match_detail']); ?></span>
                                <?php endif; ?>

                                <?php if (!empty($details['tag'])): ?>
                                <span style="color: #64748b; font-weight: 600;"><?php echo e(t('admin_lockdown.label_tag')); ?></span>
                                <span><span class="badge" style="background: #e0e7ff; color: #3730a3;"><?php echo e($details['tag']); ?></span></span>
                                <?php endif; ?>

                                <?php if (!empty($details['file'])): ?>
                                <span style="color: #64748b; font-weight: 600;"><?php echo e(t('admin_lockdown.label_rule_file')); ?></span>
                                <span style="font-family: monospace; font-size: 11px;"><?php echo e($details['file']); ?></span>
                                <?php endif; ?>

                                <?php if (!empty($details['hostname'])): ?>
                                <span style="color: #64748b; font-weight: 600;"><?php echo e(t('admin_lockdown.label_hostname')); ?></span>
                                <span style="font-family: monospace;"><?php echo e($details['hostname']); ?></span>
                                <?php endif; ?>

                                <?php if (!empty($b['user_agent'])): ?>
                                <span style="color: #64748b; font-weight: 600;"><?php echo e(t('admin_lockdown.col_user_agent')); ?></span>
                                <span style="font-family: monospace; word-break: break-all;"><?php echo e($b['user_agent']); ?></span>
                                <?php endif; ?>

                                <?php if (!empty($details['unique_id'])): ?>
                                <span style="color: #64748b; font-weight: 600;"><?php echo e(t('admin_lockdown.label_unique_id')); ?></span>
                                <span style="font-family: monospace; font-size: 11px; color: #64748b;"><?php echo e($details['unique_id']); ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script nonce="<?php echo cspNonce(); ?>">
document.addEventListener('DOMContentLoaded', function() {
    function bindExpandableRows(rowClass, detailClass) {
        document.querySelectorAll('tr.' + rowClass).forEach(function(row) {
            row.addEventListener('click', function(e) {
                if (e.target.closest('form') || e.target.closest('button')) return;
                var detail = row.nextElementSibling;
                if (detail && detail.classList.contains(detailClass)) {
                    detail.style.display = detail.style.display === 'none' ? 'table-row' : 'none';
                    row.style.background = detail.style.display === 'none' ? '' : '#f1f5f9';
                }
            });
        });
    }
    bindExpandableRows('block-row', 'block-detail-row');
    bindExpandableRows('rule-row', 'rule-detail-row');
});
</script>
