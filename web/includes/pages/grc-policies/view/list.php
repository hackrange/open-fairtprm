<?php /*
   grc-policies.php: The policy list with its filters. Included in place; runs in the page's scope.
*/ ?>
            <!-- Policy List -->
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <form method="get" class="filter-bar">
                    <div>
                        <label for="pl-status"><?php echo e(t('grc_policies.filter_status')); ?></label>
                        <select id="pl-status" name="status" class="js-autosubmit">
                            <option value=""><?php echo e(t('grc_policies.all_statuses')); ?></option>
                            <?php foreach (['draft', 'review', 'approved', 'published', 'retired'] as $s): ?>
                            <option value="<?php echo e($s); ?>" <?php echo ($filters['status'] ?? '') === $s ? 'selected' : ''; ?>><?php echo e(GRCService::policyStatusLabel($s)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="pl-category"><?php echo e(t('grc_policies.filter_category')); ?></label>
                        <select id="pl-category" name="category" class="js-autosubmit">
                            <option value=""><?php echo e(t('grc_policies.all_categories')); ?></option>
                            <?php foreach (GRCService::policyCategories() as $cat): ?>
                            <option value="<?php echo e($cat); ?>" <?php echo ($filters['category'] ?? '') === $cat ? 'selected' : ''; ?>><?php echo e(GRCService::policyCategoryLabel($cat)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="pl-search"><?php echo e(t('grc_policies.filter_search')); ?></label>
                        <input id="pl-search" type="text" name="search" value="<?php echo e($filters['search'] ?? ''); ?>" placeholder="<?php echo e(t('grc_policies.search_placeholder')); ?>">
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;">
                        <input type="checkbox" id="show_retired" name="show_retired" value="1" class="js-autosubmit" <?php echo !empty($filters['show_retired']) ? 'checked' : ''; ?>>
                        <label for="show_retired" style="margin:0;"><?php echo e(t('grc_policies.show_retired')); ?></label>
                    </div>
                    <button type="submit" class="btn btn-outline btn-sm" style="margin-bottom:0;"><?php echo e(t('grc_policies.filter_button')); ?></button>
                    <a href="grc-policies.php?needs_review=1" class="btn btn-sm <?php echo !empty($filters['needs_review']) ? 'btn-primary' : 'btn-outline'; ?>" style="margin-bottom:0;"><?php echo e(t('grc_policies.due_for_review')); ?></a>
                </form>
                <?php if (!$readOnly): ?>
                <a href="grc-policies.php?new=1" class="btn btn-primary">+ <?php echo e(t('grc_policies.new_policy')); ?></a>
                <?php endif; ?>
            </div>

            <table class="grc-table">
                <thead>
                    <tr>
                        <th><?php echo e(t('grc_policies.col_reference')); ?></th>
                        <th><?php echo e(t('grc_policies.col_title')); ?></th>
                        <th><?php echo e(t('grc_policies.col_status')); ?></th>
                        <th><?php echo e(t('grc_policies.col_category')); ?></th>
                        <th><?php echo e(t('grc_policies.col_owner')); ?></th>
                        <th><?php echo e(t('grc_policies.col_version')); ?></th>
                        <th><?php echo e(t('grc_policies.col_next_review')); ?></th>
                        <th><?php echo e(t('grc_policies.col_acknowledged')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($policies)): ?>
                    <tr><td colspan="8" style="text-align:center;color:#6b7280;padding:30px;"><?php echo e(t('grc_policies.no_policies')); ?></td></tr>
                    <?php else: ?>
                    <?php foreach ($policies as $p):
                        $isOverdue = !empty($p['next_review_date']) && strtotime($p['next_review_date']) < time();
                        $ackRatio = ((int)($p['total_users'] ?? 0)) > 0
                            ? round(((int)($p['ack_count'] ?? 0) / (int)$p['total_users']) * 100) . '%'
                            : '-';
                    ?>
                    <tr>
                        <td><a href="grc-policies.php?view=<?php echo (int)$p['id']; ?>" style="color:#3b82f6;text-decoration:none;font-weight:500;"><?php echo e($p['policy_ref']); ?></a></td>
                        <td><?php echo e($p['title']); ?></td>
                        <td><span class="status-badge status-<?php echo e($p['status']); ?>"><?php echo e(GRCService::policyStatusLabel($p['status'])); ?></span></td>
                        <td><?php echo e(GRCService::policyCategoryLabel($p['category'] ?? null)); ?></td>
                        <td><?php echo e($p['owner_name'] ?? '-'); ?></td>
                        <td>v<?php echo (int)$p['current_version']; ?></td>
                        <td style="<?php echo $isOverdue ? 'color:#dc3545;font-weight:600;' : ''; ?>">
                            <?php echo $p['next_review_date'] ? e(date('M j, Y', strtotime($p['next_review_date']))) : '-'; ?>
                            <?php if ($isOverdue): ?> (<?php echo e(t('grc_policies.overdue')); ?>)<?php endif; ?>
                        </td>
                        <td><?php echo e($ackRatio); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
