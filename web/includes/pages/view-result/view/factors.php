<?php
// view-result.php: Which control notes and caps moved the figure, with the words that were counted. Included in
// place; runs in the page's scope. Analyses saved before this was recorded show nothing here.
require_once __DIR__ . '/../../../FairCalculator.php';
$calc = json_decode((string)($analysis['calc_factors'] ?? ''), true);
?>
                    <?php foreach (FairCalculator::recheckReasons($analysis) as $why): ?>
                    <p class="result-warning"><?php echo e(t($why === 'cap' ? 'view-result.old_cap' : 'fair_dashboard.recheck_' . $why)); ?></p>
                    <?php endforeach; ?>
                    <?php if (is_array($calc) && empty($calc['ai'])): ?>
                    <h3><?php echo e(t('view-result.factors_title')); ?></h3>
                    <?php if (!empty($calc['low_exposure_cap'])): ?>
                    <p class="field-note"><?php echo e(t('view-result.low_exposure_cap')); ?></p>
                    <?php endif; ?>
                    <?php if (empty($calc['factors'])): ?>
                    <p class="field-note"><?php echo e(t('view-result.factors_none')); ?></p>
                    <?php else: ?>
                    <ul class="factor-list">
                        <?php foreach ($calc['factors'] as $f): $up = (float)($f['factor'] ?? 1) > 1; $pct = round(abs((float)($f['factor'] ?? 1) - 1) * 100); ?>
                        <li><?php echo e(t('view-result.factor_' . preg_replace('/[^a-z_]/', '', (string)($f['effect'] ?? '')))); ?>:
                            <strong><?php echo e(t('view-result.factor_' . (($f['on'] ?? '') === 'frequency' ? 'attempts_' : 'success_') . ($up ? 'up' : 'down'), $pct)); ?></strong>
                            <span class="field-note"><?php echo e(t('view-result.factor_words', (string)($f['words'] ?? ''))); ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="field-note"><?php echo e(t('view-result.factors_hint')); ?></p>
                    <?php endif; ?>
                    <?php endif; ?>
