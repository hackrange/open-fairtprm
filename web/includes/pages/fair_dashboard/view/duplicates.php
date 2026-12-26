<?php /*
   fair_dashboard.php: Vendors with more than one analysis, for administrators to keep one. Included in place; runs in
   the page's scope.
*/ ?>
                <?php if ($duplicates): ?>
                <details class="fd-panel fd-recheck" id="fdDuplicates" open>
                    <summary><?php echo e(t('fair_dashboard.dup_title', count($duplicates))); ?></summary>
                    <p class="fd-note"><?php echo e(t('fair_dashboard.dup_intro')); ?></p>
                    <?php foreach ($duplicates as $group): ?>
                    <ul>
                        <?php foreach ($group as $row): ?>
                        <li>
                            <a href="view-result.php?id=<?php echo (int)$row['id']; ?>"><?php echo e($row['vendor_name']); ?></a>
                            <span class="fd-note"><?php echo e('#' . $row['id'] . ', ' . ucfirst($row['status']) . ', ' . $row['author'] . ', ' . date('M j, Y', strtotime($row['completed_at'] ?: $row['updated_at']))); ?></span>
                            <?php if ($row['status'] === 'completed' || $group[0]['status'] !== 'completed'): ?>
                            <form method="POST" style="display:inline;" data-confirm="<?php echo e(t('fair_dashboard.dup_confirm', $row['vendor_name'], $row['id'])); ?>">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="keep_id" value="<?php echo (int)$row['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-secondary"><?php echo e(t('fair_dashboard.dup_keep')); ?></button>
                            </form>
                            <?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endforeach; ?>
                </details>
                <?php endif; ?>
