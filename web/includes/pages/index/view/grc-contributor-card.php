<?php /*
   index.php: Module card of a GRC contributor, who works from the Task Inbox and has no GRC dashboard. Included in
   place; runs in the page's scope.
*/ ?>
                    <?php if ($isGrcContributor): ?>
                    <a href="grc-tasks.php" class="module-card" id="grc-tasks-card">
                        <div class="icon"><img src="app/icons/calendar-check-01.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('index.grc_tasks')); ?></h3>
                        <p><?php echo e(t('index.grc_tasks_desc')); ?></p>
                        <?php if ($grcMyTaskCount > 0): ?>
                        <span class="tag" style="background: #fef3c7; color: #92400e;"><?php echo e(t('index.grc_tasks_open', $grcMyTaskCount)); ?></span>
                        <?php else: ?>
                        <span class="tag"><?php echo e(t('index.grc_module_tag')); ?></span>
                        <?php endif; ?>
                    </a>
                    <?php endif; ?>
