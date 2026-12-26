<?php
// vendor-srs-details.php: administrators mark the vendor's other domains as business-critical. Included in the score card.
$otherDomains = ShodanService::otherDomains($vendor);
if (!$otherDomains || $isStakeholderView || $isAuditor || !$isFullAdmin) return;
$markedDomains = ShodanService::criticalDomains($vendor);
?>
<details style="margin: 8px auto 0; font-size: 12px; text-align: left; max-width: 320px;" id="criticalDomains">
    <summary style="cursor: pointer; text-align: center;"><?php echo e(t('vendor-srs-details.critical_title')); ?></summary>
    <form method="POST" style="margin-top: 6px;">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <p style="margin: 0 0 6px; font-size: 11px; color: #6b7280;"><?php echo e(t('vendor-srs-details.critical_help', ShodanClient::MIN_COVERAGE)); ?></p>
        <?php foreach ($otherDomains as $d): ?>
        <label style="display: block; font-weight: normal; margin: 2px 0;">
            <input type="checkbox" name="critical_domains[]" value="<?php echo e($d); ?>" <?php echo in_array($d, $markedDomains, true) ? 'checked' : ''; ?>> <?php echo e($d); ?>
        </label>
        <?php endforeach; ?>
        <button type="submit" name="update_critical_domains" value="1" class="btn btn-sm btn-primary" style="margin-top: 6px;"><?php echo e(t('vendor-srs-details.critical_save')); ?></button>
    </form>
</details>
