<?php /*
   includes/admin/shodan-srs.php: Weights sub-tab: the scoring category weights. Included in place; runs in the
   page's scope.
*/ ?>
<div id="shodanSection_weights"<?php echo $shodanSubTab !== 'weights' ? ' style="display: none;"' : ''; ?>>
<div class="card">
    <h3><?php echo e(t('admin_shodan-srs.weights_heading')); ?></h3>
    <p style="color: #666; margin-bottom: 15px;">
        <?php echo e(t('admin_shodan-srs.weights_intro')); ?>
        <?php if ($hasCustomWeights): ?>
            <span style="color: #b45309; font-weight: 500;"><?php echo e(t('admin_shodan-srs.weights_custom_active')); ?></span>
        <?php endif; ?>
    </p>
    <form method="POST" action="admin.php?section=srs&amp;srs_tab=shodan">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

        <table style="width: 100%; max-width: 600px; border-collapse: collapse; font-size: 14px;">
            <thead>
                <tr style="border-bottom: 2px solid #e5e7eb;">
                    <th style="text-align: left; padding: 8px 10px; color: #6b7280; font-weight: 500;"><?php echo e(t('admin_shodan-srs.th_category')); ?></th>
                    <th style="text-align: center; padding: 8px 10px; color: #6b7280; font-weight: 500; width: 80px;"><?php echo e(t('admin_shodan-srs.th_default')); ?></th>
                    <th style="text-align: center; padding: 8px 10px; color: #6b7280; font-weight: 500; width: 110px;"><?php echo e(t('admin_shodan-srs.th_weight_pct')); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($weightDefaults as $cat => $defaultWeight):
                $currentWeight = $weightCurrent[$cat] ?? $defaultWeight;
                $isCustomWeight = isset($weightCustom[$cat]);
            ?>
                <tr style="border-bottom: 1px solid #f3f4f6;">
                    <td style="padding: 8px 10px; color: #374151; font-weight: 500;"><?php echo e($weightCatLabels[$cat] ?? $cat); ?></td>
                    <td style="text-align: center; padding: 8px 10px; color: #9ca3af; font-size: 13px;"><?php echo $defaultWeight; ?>%</td>
                    <td style="text-align: center; padding: 8px 6px;">
                        <input type="number" name="cw_<?php echo e($cat); ?>" value="<?php echo $currentWeight; ?>"
                            min="0" max="100" step="1"
                            style="width: 80px; padding: 5px 8px; border: 1px solid <?php echo $isCustomWeight ? '#f59e0b' : '#d1d5db'; ?>; border-radius: 4px; text-align: center; font-size: 14px; <?php echo $isCustomWeight ? 'background: #fffbeb;' : ''; ?>"
                            data-action="updateWeightTotal">
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="border-top: 2px solid #e5e7eb;">
                    <td style="padding: 8px 10px; font-weight: 600; color: #374151;"><?php echo e(t('admin_shodan-srs.th_total')); ?></td>
                    <td style="text-align: center; padding: 8px 10px; color: #9ca3af; font-size: 13px;">100%</td>
                    <td style="text-align: center; padding: 8px 10px;">
                        <span id="weightTotal" style="font-weight: 700; font-size: 14px;"><?php echo array_sum($weightCurrent); ?></span><span style="color: #6b7280;">%</span>
                    </td>
                </tr>
            </tfoot>
        </table>
        <p id="weightWarning" style="display: none; margin-top: 8px; padding: 8px 12px; background: #fef3c7; border-left: 4px solid #f59e0b; border-radius: 4px; font-size: 13px; color: #92400e;">
            <?php echo e(t('admin_shodan-srs.weights_warning')); ?>
        </p>

        <div style="display: flex; gap: 10px; margin-top: 15px;">
            <button type="submit" name="update_shodan_weights" class="btn btn-primary"><?php echo e(t('admin_shodan-srs.save_weights_button')); ?></button>
            <button type="submit" name="reset_shodan_weights" class="btn btn-secondary" data-confirm="<?php echo e(t('admin_shodan-srs.reset_weights_confirm')); ?>"><?php echo e(t('admin_shodan-srs.reset_to_defaults_button')); ?></button>
        </div>
    </form>
</div>

<script nonce="<?php echo cspNonce(); ?>">
function updateWeightTotal() {
    const categories = <?php echo json_encode(array_keys($weightDefaults)); ?>;
    let total = 0;
    categories.forEach(cat => {
        const input = document.querySelector('input[name="cw_' + cat + '"]');
        if (input) total += parseInt(input.value) || 0;
    });
    const totalEl = document.getElementById('weightTotal');
    const warningEl = document.getElementById('weightWarning');
    if (totalEl) {
        totalEl.textContent = total;
        totalEl.style.color = total === 100 ? '#16a34a' : (total === 0 ? '#dc2626' : '#b45309');
    }
    if (warningEl) {
        warningEl.style.display = (total !== 100 && total > 0) ? 'block' : 'none';
    }
}
updateWeightTotal();
</script>
</div><!-- end shodanSection_weights -->
