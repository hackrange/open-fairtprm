<?php /*
   vendor-onboarding-list.php: Cases view (open, closed, assigned to me). Included in place; runs in the page's
   scope.
*/ ?>
                    <!-- Cases View -->
                    <?php if (empty($casesList)): ?>
                        <div class="empty-state">
                            <?php
                            $viewLabels = ['open_cases' => 'open', 'closed_cases' => 'closed', 'assigned_to_me' => 'assigned to you'];
                            $viewLabel = $viewLabels[$currentView] ?? $currentView;
                            ?>
                            <h3>No <?php echo $viewLabel; ?> cases found</h3>
                            <p>There are no <?php echo $viewLabel; ?> cases<?php echo $currentView !== 'assigned_to_me' ? ' for your vendors' : ''; ?>.</p>
                        </div>
                    <?php else: ?>
                        <div style="margin-bottom: 15px;">
                            <input type="text" id="casesSearch" placeholder="<?php echo e(t('vendor-onboarding-list.cases_search_placeholder')); ?>" autocomplete="off"
                                   style="width: 100%; max-width: 400px; padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 13px;">
                        </div>
                        <table class="requests-table" id="casesTable">
                            <thead>
                                <tr>
                                    <th><?php echo e(t('vendor-onboarding-list.col_vendor')); ?></th>
                                    <th><?php echo e(t('vendor-onboarding-list.col_title')); ?></th>
                                    <th><?php echo e(t('vendor-onboarding-list.col_opened_by')); ?></th>
                                    <th><?php echo e(t('vendor-onboarding-list.col_assigned_to')); ?></th>
                                    <th><?php echo e(t('vendor-onboarding-list.col_due_date')); ?></th>
                                    <th><?php echo e(t('vendor-onboarding-list.col_status')); ?></th>
                                    <th><?php echo e(t('vendor-onboarding-list.col_created')); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($casesList as $case):
                                    $caseStatusColors = [
                                        'open' => 'background: #dbeafe; color: #1e40af',
                                        'in_progress' => 'background: #fef3c7; color: #92400e',
                                        'closed' => 'background: #dcfce7; color: #166534',
                                        'deferred' => 'background: #f3f4f6; color: #6b7280',
                                    ];
                                    $caseStyle = $caseStatusColors[$case['status']] ?? 'background: #f3f4f6; color: #333';
                                    $isOverdue = !empty($case['due_date']) && $case['status'] !== 'closed' && strtotime($case['due_date']) < strtotime('today');
                                ?>
                                <tr>
                                    <td class="vendor-name">
                                        <a href="vendor-onboarding.php?id=<?php echo intval($case['vendor_id']); ?>&tab=notes">
                                            <?php echo e($case['vendor_name'] ?: t('vendor-onboarding-list.unknown_vendor')); ?>
                                        </a>
                                    </td>
                                    <td><?php echo e($case['title']); ?></td>
                                    <td><?php echo e($case['created_by_name'] ?: t('vendor-onboarding-list.unknown')); ?></td>
                                    <td><?php echo e($case['assigned_to_name'] ?: '-'); ?></td>
                                    <td>
                                        <?php if (!empty($case['due_date'])): ?>
                                            <?php echo date('M j, Y', strtotime($case['due_date'])); ?>
                                            <?php if ($isOverdue): ?>
                                                <span style="color: #dc2626; font-weight: 500; font-size: 11px;"><?php echo e(t('vendor-onboarding-list.overdue_paren')); ?></span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span style="padding: 3px 10px; border-radius: 10px; font-size: 11px; font-weight: 500; <?php echo $caseStyle; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $case['status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="meta-info">
                                            <?php echo date('M j, Y', strtotime($case['created_at'])); ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>

