<?php // fourth-party-risk.php: Subprocessors: on record, or seen in DNS. Runs in the page's scope. ?>
                <nav aria-label="<?php echo e(t('nav.subprocessors')); ?>" style="display: flex; gap: 4px; border-bottom: 1px solid #e5e7eb; margin-bottom: 20px;">
                    <?php foreach (['' => 'fp_tab_record', 'dns' => 'fp_tab_dns'] as $k => $l): ?>
                    <a href="?mode=subprocessors<?php echo $k !== '' ? '&amp;view=dns' : ''; ?>"<?php if ($spView === $k) echo ' aria-current="page"'; ?>
                       style="padding: 10px 16px; font-size: 14px; font-weight: 600; text-decoration: none; border-bottom: 3px solid <?php echo $spView === $k ? 'var(--theme-button-color)' : 'transparent'; ?>; color: <?php echo $spView === $k ? '#1f2937' : '#6b7280'; ?>;"><?php echo e(t('fourth-party-risk.' . $l)); ?></a>
                    <?php endforeach; ?>
                </nav>
