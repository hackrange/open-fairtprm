<?php
// How much of the outside scan could be checked, on the score cards. Expects $shodanLatestScore, $shodanGrade and $scanVendor.
if (!isset($shodanLatestScore['coverage'])) return;
$scanDomains = json_decode((string)($shodanLatestScore['domain_coverage'] ?? ''), true) ?: [];
$scanCritical = ShodanService::criticalDomains($scanVendor); $scanUnchecked = ShodanService::uncheckedCritical($scanVendor, $shodanLatestScore);
?>
<div style="font-size: 11px; color: #6b7280; margin-top: 2px;" data-coverage="<?php echo (int)$shodanLatestScore['coverage']; ?>">
    <?php echo e(t('vendor-srs-details.checked_share', (int)$shodanLatestScore['coverage'])); ?>
    <?php if ($shodanGrade === null) echo '<br>' . e(t('vendor-srs-details.not_enough_why', ShodanClient::MIN_COVERAGE)); ?>
    <?php if (count($scanDomains) > 1): ?>
    <br><?php echo e(t('vendor-srs-details.main_domain_counts')); ?>
    <?php foreach ($scanDomains as $scanDomain => $scanShare): ?>
    <br><span data-domain-coverage="<?php echo e((string)$scanDomain); ?>"><?php echo e($scanDomain . ': ' . (int)$scanShare . '%' . (in_array((string)$scanDomain, $scanCritical, true) ? ' (' . t('vendor-srs-details.critical_mark') . ')' : '')); ?></span>
    <?php endforeach; ?>
    <?php endif; ?>
    <?php if ($scanUnchecked): ?><br><strong data-critical-unchecked><?php echo e(t('vendor-srs-details.critical_unchecked', implode(', ', $scanUnchecked))); ?></strong><?php endif; ?>
</div>
