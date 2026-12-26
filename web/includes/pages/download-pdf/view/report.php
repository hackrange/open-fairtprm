<?php require_once __DIR__ . '/../../../FairCalculator.php';
/*
   download-pdf.php: The action bar and the report sheet. Included in place; runs in the page's scope.
*/
$money = fn($v): string => is_numeric($v) ? '$' . number_format((float)$v) : '-';
$figures = [
    ['lef', $decryptedResult['loss_event_frequency'] !== '' ? formatFrequency($decryptedResult['loss_event_frequency']) : ''],
    ['primary_loss', $decryptedResult['primary_loss_magnitude']],
    ['secondary_loss', $decryptedResult['secondary_loss_magnitude']],
    ['recommended_coverage', FairCalculator::withInsurance($decryptedResult)['recommended_liability']],
];
$scope = trim((string)$decryptedResult['scope_of_work']);
$riskLevel = (string)$decryptedResult['risk_output'];
?>
                <div class="rp-bar no-print">
                    <a class="rp-back" href="view-result.php?id=<?php echo $id; ?>">&larr; <?php echo e(t('download-pdf.back_to_analysis')); ?></a>
                    <div class="btn-row">
                        <?php if (FairAnalysisAccess::mayEdit((int)($analysis['user_id'] ?? 0), (int)$user['id'])): ?><a href="fair-analysis.php?id=<?php echo $id; ?>" class="btn btn-secondary"><?php echo e(t('download-pdf.edit_fair_form')); ?></a><?php endif; ?>
                        <?php if ($aiConfigured): ?>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <button type="submit" name="generate_summary" class="btn btn-secondary"><?php echo e(empty($executiveSummary) ? t('download-pdf.generate_summary') : t('download-pdf.regenerate_summary')); ?></button>
                        </form>
                        <?php endif; ?>
                        <button type="button" class="btn btn-primary" data-print><?php echo e(t('download-pdf.print_save')); ?></button>
                    </div>
                </div>

                <?php if (isset($success)): ?><div class="rp-message rp-ok no-print" role="status"><?php echo e($success); ?></div><?php endif; ?>
                <?php if (isset($error)): ?><div class="rp-message rp-bad no-print" role="alert"><?php echo e($error); ?></div><?php endif; ?>

                <article class="rp-sheet">
                    <header class="rp-head">
                        <img src="<?php echo e($logoUrl); ?>" alt="" class="rp-logo" data-hide-on-error>
                        <div class="rp-stamp"><?php echo e(t('download-pdf.report_title')); ?><br><?php echo e($reportStamp); ?></div>
                    </header>

                    <h1><?php echo e($decryptedResult['vendor_name']); ?></h1>
                    <p class="rp-sub"><?php echo e(t('download-pdf.tprm_assessment')); ?><?php if ($decryptedResult['vendor_domain']): ?> &middot; <?php echo e($decryptedResult['vendor_domain']); ?><?php endif; ?></p>

                    <section class="rp-lead">
                        <div>
                            <div class="rp-label"><?php echo e(t('download-pdf.ale_label')); ?></div>
                            <div class="rp-big"><?php echo e($money($decryptedResult['ale'])); ?></div>
                            <div class="rp-note"><?php echo e(t('download-pdf.ale_desc')); ?></div>
                        </div>
                        <div>
                            <div class="rp-label"><?php echo e(t('download-pdf.risk_level')); ?></div>
                            <div class="rp-big risk-mark <?php echo fairRiskClass($riskLevel); ?>"><?php echo e($riskLevel ?: t('download-pdf.not_available')); ?></div>
                        </div>
                    </section>

                    <h2><?php echo e(t('download-pdf.how_worked_out')); ?></h2>
                    <table class="rp-table">
                        <?php foreach ($figures as [$name, $value]): if ($value === '' || $value === null) continue; ?>
                        <tr>
                            <th scope="row"><?php echo e(t("download-pdf.{$name}_label")); ?><span><?php echo e(t("download-pdf.{$name}_desc")); ?></span></th>
                            <td><?php echo e($name === 'lef' ? $value : $money($value)); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>

                    <h2><?php echo e(t('download-pdf.vendor_profile')); ?></h2>
                    <table class="rp-table">
                        <?php if (!empty($decryptedResult['security_score'])): ?>
                        <tr><th scope="row"><?php echo e(t('download-pdf.security_score')); ?></th><td><?php echo e(t('download-pdf.grade')); ?> <?php echo e($decryptedResult['security_score']); ?></td></tr>
                        <?php endif; ?>
                        <tr><th scope="row"><?php echo e(t('download-pdf.iso_certification')); ?></th><td><?php echo e($decryptedResult['iso_27001_certified'] ? t('download-pdf.certified') : t('download-pdf.not_certified')); ?></td></tr>
                        <?php foreach (['pii', 'spii', 'sox'] as $kind): if ((int)$decryptedResult[$kind . '_record_count'] < 1) continue; ?>
                        <tr><th scope="row"><?php echo e(preg_replace('/^\d+\.\s*/', '', t("fair-analysis.lbl_{$kind}_records"))); ?></th><td><?php echo number_format((int)$decryptedResult[$kind . '_record_count']); ?></td></tr>
                        <?php endforeach; ?>
                    </table>
                    <?php if ($scope !== ''): ?>
                    <div class="rp-scope">
                        <div class="rp-label"><?php echo e(t('download-pdf.scope_of_work')); ?></div>
                        <p><?php echo e(mb_strimwidth($scope, 0, 600, '...', 'UTF-8')); ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($executiveSummary)): ?>
                    <section class="rp-summary">
                        <h2><?php echo e(t('download-pdf.executive_summary')); ?></h2>
                        <?php echo sanitizeExecutiveSummaryHtml($executiveSummary); ?>
                    </section>
                    <?php elseif ($aiConfigured): ?>
                    <p class="rp-hint no-print"><?php echo e(t('download-pdf.summary_not_generated_hint')); ?></p>
                    <?php endif; ?>

                    <footer class="rp-foot">
                        <?php echo e(t('download-pdf.confidential_notice')); ?><br>
                        <?php echo e(t('download-pdf.methodology_note')); ?>
                    </footer>
                </article>
