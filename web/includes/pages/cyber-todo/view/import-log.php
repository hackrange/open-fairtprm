<?php /*
   cyber-todo.php: Import audit log. Included in place; runs in the page's scope.
*/ ?>
            <!-- Import Audit Log Section -->
            <?php if (!empty($importActivities)): ?>
            <details class="card" style="margin-top: 30px;" id="import-audit-section">
                <summary style="display: flex; align-items: center; gap: 10px; cursor: pointer; margin-bottom: 20px; list-style: none;">
                    <span style="color: #999; font-size: 12px; transition: transform 0.2s; display: inline-block;" class="import-audit-arrow">&#9654;</span>
                    <h2 style="margin: 0; font-size: 18px; font-weight: 600; color: #333;">
                        <span style="margin-right: 8px;">📥</span><?php echo e(t('cyber-todo.import_audit_heading')); ?>
                    </h2>
                    <span style="font-size: 13px; color: #666;">(<?php echo count($importActivities); ?>)</span>
                </summary>

                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8f9fa;">
                            <th style="padding: 12px; text-align: left; font-size: 12px; color: #666; font-weight: 600; border-bottom: 2px solid #e5e7eb;"><?php echo e(t('cyber-todo.th_type')); ?></th>
                            <th style="padding: 12px; text-align: left; font-size: 12px; color: #666; font-weight: 600; border-bottom: 2px solid #e5e7eb;"><?php echo e(t('cyber-todo.th_details')); ?></th>
                            <th style="padding: 12px; text-align: left; font-size: 12px; color: #666; font-weight: 600; border-bottom: 2px solid #e5e7eb;"><?php echo e(t('cyber-todo.th_imported_by')); ?></th>
                            <th style="padding: 12px; text-align: left; font-size: 12px; color: #666; font-weight: 600; border-bottom: 2px solid #e5e7eb;"><?php echo e(t('cyber-todo.th_date')); ?></th>
                            <th style="padding: 12px; text-align: left; font-size: 12px; color: #666; font-weight: 600; border-bottom: 2px solid #e5e7eb;"><?php echo e(t('cyber-todo.status_label')); ?></th>
                            <th style="padding: 12px; text-align: center; font-size: 12px; color: #666; font-weight: 600; border-bottom: 2px solid #e5e7eb;"><?php echo e(t('cyber-todo.th_actions')); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($importActivities as $import):
                            $metadata = json_decode($import['metadata'] ?? '{}', true);
                            $isUserImport = $import['todo_type'] === 'user_import';
                            $isReverted = $import['status'] === 'reverted';
                            $itemCount = $isUserImport ? count($metadata['user_ids'] ?? []) : count($metadata['vendor_ids'] ?? []);
                        ?>
                        <tr style="border-bottom: 1px solid #f3f4f6;">
                            <td style="padding: 12px;">
                                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 15px; font-size: 11px; font-weight: 600; background: <?php echo $isUserImport ? '#dbeafe' : '#dcfce7'; ?>; color: <?php echo $isUserImport ? '#1e40af' : '#166534'; ?>;">
                                    <?php echo $isUserImport ? '👤 ' . e(t('cyber-todo.user_import_label')) : '🏢 ' . e(t('cyber-todo.vendor_import_label')); ?>
                                </span>
                            </td>
                            <td style="padding: 12px;">
                                <div style="font-weight: 500; color: #333; font-size: 13px;"><?php echo e($import['title']); ?></div>
                                <div style="font-size: 11px; color: #666; margin-top: 4px;">
                                    <?php echo e(t('cyber-todo.file_prefix')); ?> <?php echo e($metadata['file_name'] ?? t('cyber-todo.unknown')); ?>
                                    <?php if (!empty($metadata['error_count'])): ?>
                                    <span style="color: #dc2626;"> • <?php echo $metadata['error_count']; ?> <?php echo e(t('cyber-todo.errors_suffix')); ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td style="padding: 12px; font-size: 13px; color: #333;">
                                <?php echo e($import['created_by_name'] ?? t('cyber-todo.unknown')); ?>
                            </td>
                            <td style="padding: 12px; font-size: 12px; color: #666;">
                                <?php echo formatLocalTime($import['created_at']); ?>
                            </td>
                            <td style="padding: 12px;">
                                <?php if ($isReverted): ?>
                                <span style="display: inline-block; padding: 4px 10px; border-radius: 15px; font-size: 11px; font-weight: 600; background: #fef2f2; color: #991b1b;">
                                    <?php echo e(t('cyber-todo.status_reverted')); ?>
                                </span>
                                <?php else: ?>
                                <span style="display: inline-block; padding: 4px 10px; border-radius: 15px; font-size: 11px; font-weight: 600; background: #dcfce7; color: #166534;">
                                    <?php echo e(t('cyber-todo.status_active')); ?>
                                </span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 12px; text-align: center;">
                                <?php if (!$isReverted && $itemCount > 0): ?>
                                <form method="POST" style="display: inline;" data-confirm="Are you sure you want to revert this import? This will permanently delete <?php echo $itemCount; ?> <?php echo $isUserImport ? 'user(s)' : 'vendor(s)'; ?>. This action cannot be undone.">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="activity_id" value="<?php echo $import['id']; ?>">
                                    <button type="submit" name="revert_import" class="btn btn-sm" style="background: #dc2626; color: white; padding: 6px 12px; border: none; border-radius: 4px; font-size: 11px; cursor: pointer;">
                                        ↩ <?php echo e(t('cyber-todo.revert_btn')); ?>
                                    </button>
                                </form>
                                <?php elseif ($isReverted): ?>
                                <span style="font-size: 11px; color: #999;">—</span>
                                <?php else: ?>
                                <span style="font-size: 11px; color: #999;"><?php echo e(t('cyber-todo.no_data_label')); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <!-- Expandable details row -->
                        <tr>
                            <td colspan="6" style="padding: 0;">
                                <details style="background: #f9fafb; border-top: 1px dashed #e5e7eb;">
                                    <summary style="padding: 10px 12px; cursor: pointer; font-size: 12px; color: #666;">
                                        <?php echo e(t('cyber-todo.view_details_prefix')); ?> (<?php echo $itemCount; ?> <?php echo $isUserImport ? e(t('cyber-todo.users_label')) : e(t('cyber-todo.vendors_label')); ?>)
                                    </summary>
                                    <div style="padding: 12px; font-size: 12px; color: #333; line-height: 1.6; white-space: pre-wrap; background: white; border-top: 1px solid #e5e7eb;">
<?php echo e($import['description']); ?>
                                    </div>
                                </details>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </details>
            <?php endif; ?>
