<?php // vendor-onboarding: Subprocessors tab: import from a CSV file (button and dialog). Included for people who may add one. ?>
                        <button type="button" id="importSpBtn"
                                style="padding: 8px 16px; margin: 0 8px 0 auto; background: white; color: #7c3aed; border: 1px solid #7c3aed; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; white-space: nowrap;">
                            <?php echo e(t('vendor-onboarding.spi_button')); ?>
                        </button>
                        <div id="importSpModal" role="dialog" aria-modal="true" aria-labelledby="importSpTitle" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
                            <div style="background: white; border-radius: 12px; width: 95%; max-width: 560px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.25);">
                                <div style="padding: 20px 24px; border-bottom: 1px solid #e5e7eb;">
                                    <h3 id="importSpTitle" style="margin: 0; font-size: 18px; color: #1f2937;"><?php echo e(t('vendor-onboarding.spi_title')); ?></h3>
                                </div>
                                <div style="padding: 24px;">
                                    <p style="margin: 0 0 12px; font-size: 13px; color: #374151;"><?php echo e(t('vendor-onboarding.spi_help', SubprocessorImport::MAX_ROWS)); ?></p>
                                    <p style="margin: 0 0 16px; font-size: 13px;"><a id="importSpTemplate" href="api/vendor-subprocessor-import.php" download="subprocessors-template.csv"><?php echo e(t('vendor-onboarding.spi_template')); ?></a></p>
                                    <label for="importSpFile" style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;"><?php echo e(t('vendor-onboarding.spi_file')); ?></label>
                                    <input type="file" id="importSpFile" accept=".csv,text/csv" style="font-size: 13px; margin-bottom: 16px;">
                                    <div id="importSpResult" role="status" style="font-size: 13px; color: #374151; margin-bottom: 16px;"></div>
                                    <div style="display: flex; justify-content: flex-end; gap: 10px;">
                                        <button type="button" id="importSpClose" style="padding: 10px 20px; background: #f3f4f6; color: #374151; border: none; border-radius: 8px; font-size: 14px; cursor: pointer;"><?php echo e(t('vendor-onboarding.spi_close')); ?></button>
                                        <button type="button" id="importSpSubmit" style="padding: 10px 20px; background: #7c3aed; color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer;"><?php echo e(t('vendor-onboarding.spi_import')); ?></button>
                                    </div>
                                </div>
                            </div>
                        </div>
