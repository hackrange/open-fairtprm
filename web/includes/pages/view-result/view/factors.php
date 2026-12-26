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
                    <?php if (is_numeric($calc['ale_before_rules'] ?? null) && abs((float)$calc['ale_before_rules'] - (float)($analysis['ale'] ?? 0)) >= 0.01): ?>
                    <p class="field-note" id="aleBeforeRules"><?php echo e(t('view-result.before_rules', '$' . number_format((float)$calc['ale_before_rules']))); ?>
                        <?php if ((float)($calc['tier_factor'] ?? 1) < 1) echo e(t('view-result.tier_rule', round((float)$calc['tier_factor'] * 100))); ?></p>
                    <?php endif; ?>
                    <?php if (($calc['impact_given'] ?? null) === false): ?><p class="result-warning"><?php echo e(t('view-result.impact_missing')); ?></p><?php endif; ?>
                    <?php if (!empty($calc['grade_on_file']) && !empty($calc['grade_used']) && $calc['grade_on_file'] !== $calc['grade_used']): ?>
                    <p class="result-warning"><?php echo e(t('view-result.grade_differs', (string)$calc['grade_used'], (string)$calc['grade_on_file'])); ?></p>
                    <?php if (!empty($calc['grade_reason']['text'])): $why = $calc['grade_reason']; ?>
                    <p class="field-note" id="gradeReason"><?php echo e(t('view-result.grade_reason', (string)$why['text'], (string)$why['by'], date('M j, Y', strtotime($why['at'] . ' UTC')))); ?></p>
                    <?php endif; ?>
                    <?php endif; ?>
                    <?php $conflicts = array_filter($calc['factors'] ?? [], fn($f) => !empty($f['conflict'])); $calc['factors'] = array_udiff($calc['factors'] ?? [], $conflicts, fn($a, $b) => strcmp($a['effect'] ?? '', $b['effect'] ?? ''));
                    foreach ($conflicts as $f): ?>
                    <p class="result-warning" data-conflict="<?php echo e((string)$f['effect']); ?>"><?php echo e(t('view-result.note_conflict', t('view-result.factor_' . preg_replace('/[^a-z_]/', '', (string)$f['effect'])), (string)$f['words'], (string)$f['conflict'])); ?></p>
                    <?php endforeach; ?>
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
