<?php /*
   fair_dashboard.php: Analyses saved under an earlier rule of the calculation, with the reason. Included in place; runs
   in the page's scope.
*/ ?>
                <?php if ($recheck): ?>
                <details class="fd-panel fd-recheck" id="fdRecheck">
                    <summary><?php echo e(t('fair_dashboard.recheck_title', count($recheck))); ?></summary>
                    <p class="fd-note"><?php echo e(t('fair_dashboard.recheck_intro')); ?></p>
                    <ul>
                        <?php foreach ($recheck as $row): ?>
                        <li>
                            <a href="<?php echo $row['may_edit'] && $canCreate ? 'fair-analysis.php' : 'view-result.php'; ?>?id=<?php echo $row['id']; ?>"><?php echo e($row['vendor']); ?></a>
                            <strong>$<?php echo number_format($row['ale']); ?></strong>
                            <span class="fd-note"><?php echo e(implode(' ', array_map(fn($w) => t($w === 'cap' ? 'view-result.old_cap' : 'fair_dashboard.recheck_' . $w), $row['why']))); ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
                <?php endif; ?>
