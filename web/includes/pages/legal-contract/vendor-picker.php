<?php
// Vendor type-ahead for the contract forms (app/js/vendor-picker.js, api/contract-vendor-search.php).
// Set before including: $vpId (input id), $vpVendorId (int, 0 = none), $vpVendorName, $vpContract (0 on New contract).
?>
                                <div class="clm-vp" data-vendor-picker<?php echo $vpContract ? ' data-contract="' . (int)$vpContract . '"' : ''; ?>
                                     data-t-linked="<?php echo e(t('contracts.vp_linked')); ?>" data-t-unlinked="<?php echo e(t('contracts.vp_unlinked')); ?>"
                                     data-t-none="<?php echo e(t('contracts.f_vendor_none')); ?>" data-t-nomatch="<?php echo e(t('contracts.vp_no_match')); ?>"
                                     data-t-via="<?php echo e(t('contracts.vp_via_contact')); ?>">
                                    <input type="hidden" name="vendor_request_id" id="<?php echo e($vpId); ?>_id" value="<?php echo $vpVendorId ? (int)$vpVendorId : ''; ?>">
                                    <div class="clm-vp-row">
                                        <input type="text" id="<?php echo e($vpId); ?>" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="<?php echo e($vpId); ?>_list"
                                               aria-describedby="<?php echo e($vpId); ?>_status" autocomplete="off" maxlength="100" value="<?php echo e($vpVendorName); ?>"
                                               placeholder="<?php echo e(t('contracts.vp_placeholder')); ?>">
                                        <button type="button" class="clm-vp-clear" aria-label="<?php echo e(t('contracts.vp_clear')); ?>" title="<?php echo e(t('contracts.vp_clear')); ?>">&times;</button>
                                        <ul class="clm-vp-list" role="listbox" id="<?php echo e($vpId); ?>_list" hidden></ul>
                                    </div>
                                    <div class="clm-small clm-vp-status" id="<?php echo e($vpId); ?>_status" aria-live="polite"></div>
                                </div>
