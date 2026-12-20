<?php /*
   includes/admin/shodan-srs.php: Signals sub-tab: which findings count and how much. Included in place; runs in the
   page's scope.
*/ ?>
<div id="shodanSection_signals"<?php echo $shodanSubTab !== 'signals' ? ' style="display: none;"' : ''; ?>>
<div class="card">
    <h3><?php echo e(t('admin_shodan-srs.signals_heading')); ?></h3>
    <p style="color: #666; margin-bottom: 15px;">
        <?php echo e(t('admin_shodan-srs.signals_intro')); ?>
        <?php if ($hasCustomSignals): ?>
            <span style="color: #b45309; font-weight: 500;"><?php echo e(t('admin_shodan-srs.signals_custom_active')); ?></span>
        <?php endif; ?>
    </p>
    <form method="POST" action="admin.php?section=srs&amp;srs_tab=shodan">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

        <?php foreach ($signalDefaults as $category => $signals): ?>
        <div class="shodan-signal-category" style="margin-bottom: 20px; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden;">
            <div data-action="toggleSignalCategory" data-arg="<?php echo $category; ?>" style="cursor: pointer; padding: 12px 16px; background: #f9fafb; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
                <span style="font-weight: 600; color: #374151;"><?php echo e($categoryLabels[$category] ?? $category); ?></span>
                <span id="arrow_<?php echo $category; ?>" style="color: #9ca3af; transition: transform 0.2s;">&#9660;</span>
            </div>
            <div id="signals_<?php echo $category; ?>" style="display: none; padding: 12px 16px;">
                <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <thead>
                        <tr style="border-bottom: 2px solid #e5e7eb;">
                            <th style="text-align: left; padding: 6px 8px; color: #6b7280; font-weight: 500;"><?php echo e(t('admin_shodan-srs.th_signal')); ?></th>
                            <th style="text-align: center; padding: 6px 8px; color: #6b7280; font-weight: 500; width: 60px;"><?php echo e(t('admin_shodan-srs.th_type')); ?></th>
                            <th style="text-align: center; padding: 6px 8px; color: #6b7280; font-weight: 500; width: 70px;"><?php echo e(t('admin_shodan-srs.th_default')); ?></th>
                            <th style="text-align: center; padding: 6px 8px; color: #6b7280; font-weight: 500; width: 90px;"><?php echo e(t('admin_shodan-srs.th_points')); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($signals as $signal => $defaultVal):
                        $currentVal = $signalCurrent[$category][$signal] ?? $defaultVal;
                        $isCustom = isset($signalCustom[$category][$signal]);
                        $isPositive = $defaultVal > 0;
                        $fieldName = 'sp_' . $category . '_' . $signal;
                        $label = $signalLabels[$category][$signal] ?? $signal;
                    ?>
                        <tr style="border-bottom: 1px solid #f3f4f6;">
                            <td style="padding: 6px 8px; color: #374151;"><?php echo e($label); ?></td>
                            <td style="text-align: center; padding: 6px 8px;">
                                <span style="display: inline-block; padding: 1px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; <?php echo $isPositive ? 'background: #d1fae5; color: #065f46;' : 'background: #fee2e2; color: #991b1b;'; ?>">
                                    <?php echo $isPositive ? '+' : '−'; ?>
                                </span>
                            </td>
                            <td style="text-align: center; padding: 6px 8px; color: #9ca3af; font-size: 12px;"><?php echo $defaultVal > 0 ? '+' . $defaultVal : $defaultVal; ?></td>
                            <td style="text-align: center; padding: 6px 4px;">
                                <input type="number" name="<?php echo e($fieldName); ?>" value="<?php echo $currentVal; ?>"
                                    style="width: 70px; padding: 3px 6px; border: 1px solid <?php echo $isCustom ? '#f59e0b' : '#d1d5db'; ?>; border-radius: 4px; text-align: center; font-size: 13px; <?php echo $isCustom ? 'background: #fffbeb;' : ''; ?>"
                                    <?php echo $isPositive ? 'min="0" max="50"' : 'max="0" min="-50"'; ?>>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endforeach; ?>

        <div style="display: flex; gap: 10px; margin-top: 15px;">
            <button type="submit" name="update_shodan_signals" class="btn btn-primary"><?php echo e(t('admin_shodan-srs.save_signals_button')); ?></button>
            <button type="submit" name="reset_shodan_signals" class="btn btn-secondary" data-confirm="<?php echo e(t('admin_shodan-srs.reset_signals_confirm')); ?>"><?php echo e(t('admin_shodan-srs.reset_to_defaults_button')); ?></button>
        </div>
    </form>
</div>

<script nonce="<?php echo cspNonce(); ?>">
function toggleSignalCategory(category) {
    const el = document.getElementById('signals_' + category);
    const arrow = document.getElementById('arrow_' + category);
    if (el.style.display === 'none') {
        el.style.display = 'block';
        arrow.style.transform = 'rotate(180deg)';
    } else {
        el.style.display = 'none';
        arrow.style.transform = 'rotate(0deg)';
    }
}
</script>
</div><!-- end shodanSection_signals -->
