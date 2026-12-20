<?php /*
   includes/admin/api-tokens.php: Request logs. Included in place; runs in the page's scope.
*/ ?>
<!-- Request Logs -->
<div class="card">
    <h3 style="margin:0 0 16px;"><?php echo e(t('admin_api-tokens.logs_heading')); ?></h3>
    <table style="width:100%;border-collapse:collapse;">
        <thead><tr style="background:#f9fafb;border-bottom:2px solid #e5e7eb;">
            <th style="padding:10px;text-align:left;font-size:11px;"><?php echo e(t('admin_api-tokens.log_time')); ?></th>
            <th style="padding:10px;text-align:left;font-size:11px;"><?php echo e(t('admin_api-tokens.log_token')); ?></th>
            <th style="padding:10px;text-align:left;font-size:11px;"><?php echo e(t('admin_api-tokens.log_method')); ?></th>
            <th style="padding:10px;text-align:left;font-size:11px;"><?php echo e(t('admin_api-tokens.log_endpoint')); ?></th>
            <th style="padding:10px;text-align:left;font-size:11px;"><?php echo e(t('admin_api-tokens.log_ip')); ?></th>
            <th style="padding:10px;text-align:left;font-size:11px;"><?php echo e(t('admin_api-tokens.log_status')); ?></th>
            <th style="padding:10px;text-align:left;font-size:11px;"><?php echo e(t('admin_api-tokens.log_time_ms')); ?></th>
            <th style="padding:10px;text-align:left;font-size:11px;"><?php echo e(t('admin_api-tokens.log_error')); ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($requestLogs as $log): ?>
        <tr style="border-bottom:1px solid #e5e7eb;">
            <td style="padding:8px;font-size:11px;"><?php echo e(date('M j, g:i:s A', strtotime($log['created_at']))); ?></td>
            <td style="padding:8px;font-size:11px;font-family:monospace;"><?php echo e($log['token_prefix'] ?? 'N/A'); ?></td>
            <td style="padding:8px;font-size:11px;"><span style="font-weight:600;"><?php echo e($log['method']); ?></span></td>
            <td style="padding:8px;font-size:11px;font-family:monospace;"><?php echo e($log['endpoint']); ?></td>
            <td style="padding:8px;font-size:11px;font-family:monospace;"><?php echo e($log['request_ip']); ?></td>
            <td style="padding:8px;font-size:11px;">
                <span style="padding:2px 6px;border-radius:3px;background:<?php echo $log['response_code'] < 400 ? '#dcfce7' : '#fee2e2'; ?>;color:<?php echo $log['response_code'] < 400 ? '#166534' : '#991b1b'; ?>;"><?php echo (int)$log['response_code']; ?></span>
            </td>
            <td style="padding:8px;font-size:11px;"><?php echo $log['response_time_ms'] !== null ? (int)$log['response_time_ms'] : '-'; ?></td>
            <td style="padding:8px;font-size:11px;color:#dc3545;"><?php echo e($log['error_message'] ?? ''); ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($requestLogs)): ?>
        <tr><td colspan="8" style="padding:40px;text-align:center;color:#9ca3af;"><?php echo e(t('admin_api-tokens.no_logs')); ?></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

