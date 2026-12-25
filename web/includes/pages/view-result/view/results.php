<?php require_once __DIR__ . '/../../../FairCalculator.php';
/*
   view-result.php: The calculated results, with how they are worked out. Included in place; runs in the page's scope.
*/ ?>
                <?php if (!empty($analysis['ale']) || !empty($analysis['loss_event_frequency'])): ?>
                <section class="result-card">
                    <h2><?php echo e(t('view-result.fair_results_title')); ?></h2>
                    <p class="field-note"><?php echo e(t('view-result.fair_results_subtitle')); ?></p>
                    <div class="result-figures">
                    <?php
                    $fairFields = [
                        'loss_event_frequency' => ['Loss Event Frequency (LEF)', 'Expected number of successful attacks per year'],
                        'loss_magnitude' => ['Total Loss Magnitude', 'Expected financial impact per security event'],
                        'primary_loss_magnitude' => ['Primary Loss Magnitude', 'Direct costs (response, recovery, replacement)'],
                        'secondary_loss_magnitude' => ['Secondary Loss Magnitude', 'Indirect costs (fines, reputation)'],
                        'ale' => ['Annualized Loss Expectancy (ALE)', 'Expected annual financial loss from cyber risk'],
                        'recommended_liability' => ['Recommended Cyber Insurance Coverage', t('download-pdf.recommended_coverage_desc')],
                        'risk_output' => ['Overall Risk Level', 'Risk classification based on ALE']
                    ];
                    $riskColors = ['Very Low' => '#28a745', 'Low' => '#5cb85c', 'Medium' => '#b45309', 'High' => '#ea580c', 'Very High' => '#dc2626', 'Critical' => '#dc2626'];
                    // An earlier version shows the figures it was saved with, today's rule applies to the current one only
                    $shownFigures = $shownVersion ? $analysis : FairCalculator::withInsurance($analysis);
                    foreach ($fairFields as $field => [$label, $description]):
                        $value = $shownFigures[$field] ?? '';
                        if (empty($value)) continue;
                        if (is_numeric($value)) {
                            $value = $field === 'loss_event_frequency' ? formatFrequency($value) . ' events/year' : '$' . number_format((float)$value, 2);
                        }
                    ?>
                        <div class="result-figure">
                            <div class="field-label"><?php echo e($label); ?></div>
                            <div class="figure-value"<?php if ($field === 'risk_output'): ?> style="color: <?php echo $riskColors[$value] ?? '#6b7280'; ?>;"<?php endif; ?>><?php echo e($value); ?></div>
                            <div class="field-note"><?php echo e($description); ?></div>
                        </div>
                    <?php endforeach; ?>
                    </div>
                    <?php $savedCover = $analysis['recommended_liability'] ?? ''; if (!$shownVersion && is_numeric($savedCover) && abs((float)$savedCover - (float)$shownFigures['recommended_liability']) >= 1): ?>
                    <p class="field-note" id="coverAsSaved"><?php echo e(t('view-result.cover_as_saved', '$' . number_format((float)$savedCover))); ?></p>
                    <?php endif; ?>
<?php require __DIR__ . '/factors.php'; ?>
                    <h3><?php echo e(t('view-result.fair_methodology')); ?></h3>
                    <p class="field-note">
                        <strong>Risk = Loss Event Frequency (LEF) × Loss Magnitude (LM)</strong><br>
                        • LEF = Threat Event Frequency × Vulnerability (probability of successful attack)<br>
                        • LM = Primary Loss + Secondary Loss<br>
                        • ALE (Annualized Loss Expectancy) represents the expected annual financial impact<br>
                        • Risk modifiers applied based on ISO 27001 certification and security rating<br>
                        <em>Reference: <a href="https://www.fairinstitute.org/" target="_blank">FAIR Institute</a></em>
                    </p>
                </section>
                <?php endif; ?>
