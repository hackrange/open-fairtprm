<?php /*
   fair-analysis.php: Data storage warning modal. Included in place; runs in the page's scope.
*/ ?>
    <!-- Data Storage Warning Modal -->
    <?php if (!empty($analysis['_show_data_warning'])): ?>
    <div id="dataWarningModal" style="display: block; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.6);">
        <div style="background-color: #fff; margin: 10% auto; padding: 0; border-radius: 8px; width: 90%; max-width: 500px; box-shadow: 0 4px 20px rgba(0,0,0,0.3);">
            <div style="background: linear-gradient(135deg, #f59e0b, #d97706); color: white; padding: 20px; border-radius: 8px 8px 0 0;">
                <h3 style="margin: 0; display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 24px;">&#9888;</span>
                    <?php echo e(t('fair-analysis.modal_warning_title')); ?>
                </h3>
            </div>
            <div style="padding: 25px;">
                <p style="font-size: 16px; color: #333; margin: 0 0 15px 0;">
                    <strong><?php echo e(t('fair-analysis.modal_warning_strong')); ?></strong>
                </p>
                <p style="color: #666; margin: 0 0 20px 0;">
                    <?php echo e(t('fair-analysis.modal_warning_body')); ?>
                </p>
                <?php if (!empty($analysis['medium_of_data'])): ?>
                <p style="background: #fef3c7; padding: 12px; border-radius: 6px; color: #92400e; margin: 0 0 20px 0;">
                    <strong><?php echo e(t('fair-analysis.modal_data_location')); ?></strong> <?php echo e($analysis['medium_of_data']); ?>
                </p>
                <?php endif; ?>
                <div style="text-align: right;">
                    <button data-close="dataWarningModal"
                            style="background: #f59e0b; color: white; border: none; padding: 12px 24px; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer;">
                        <?php echo e(t('fair-analysis.modal_understand')); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
