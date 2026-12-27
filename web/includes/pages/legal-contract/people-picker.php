<?php
// People type-ahead for the contract forms (app/js/people-picker.js, api/contract-people-search.php).
// Set before including: $pp = ['id' => input id, 'name' => posted field, 'role' => ContractPeople role] and, when needed,
// 'contract' => id, 'ref' => rule or duty id, 'value' => chosen user id, 'label' => their name, 'required' => bool,
// 'multi' => most people that can be chosen (posts the field once per person), 'none' => text shown while empty.
$pp += ['contract' => 0, 'ref' => 0, 'value' => 0, 'label' => '', 'required' => false, 'multi' => 0, 'none' => ''];
?>
                                <div class="clm-vp clm-pp" data-people-picker data-role="<?php echo e($pp['role']); ?>" data-field="<?php echo e($pp['name']); ?>"<?php
                                     echo $pp['contract'] ? ' data-contract="' . (int)$pp['contract'] . '"' : '', $pp['ref'] ? ' data-ref="' . (int)$pp['ref'] . '"' : '',
                                          $pp['multi'] ? ' data-multi="' . (int)$pp['multi'] . '"' : '', $pp['required'] ? ' data-required' : ''; ?>
                                     data-t-none="<?php echo e($pp['none']); ?>" data-t-choose="<?php echo e(t('contracts.pp_choose')); ?>" data-t-nomatch="<?php echo e(t('contracts.pp_no_match')); ?>"
                                     data-t-more="<?php echo e(t('contracts.pp_more')); ?>" data-t-remove="<?php echo e(t('contracts.pp_remove', '%s')); ?>" data-t-full="<?php echo e(t('contracts.pp_full', (int)$pp['multi'])); ?>">
                                    <?php if ($pp['multi']): ?><ul class="clm-pp-tags" id="<?php echo e($pp['id']); ?>_chosen" hidden></ul>
                                    <?php else: ?><input type="hidden" name="<?php echo e($pp['name']); ?>" id="<?php echo e($pp['id']); ?>_id" value="<?php echo $pp['value'] ? (int)$pp['value'] : ''; ?>">
                                    <?php endif; ?>
                                    <div class="clm-vp-row">
                                        <input type="text" id="<?php echo e($pp['id']); ?>" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="<?php echo e($pp['id']); ?>_list"
                                               aria-describedby="<?php echo e($pp['id']); ?>_status" autocomplete="off" maxlength="100" value="<?php echo e($pp['label']); ?>"
                                               placeholder="<?php echo e(t('contracts.pp_placeholder')); ?>">
                                        <button type="button" class="clm-vp-clear" aria-label="<?php echo e(t('contracts.pp_clear')); ?>" title="<?php echo e(t('contracts.pp_clear')); ?>">&times;</button>
                                        <ul class="clm-vp-list" role="listbox" id="<?php echo e($pp['id']); ?>_list" hidden></ul>
                                    </div>
                                    <div class="clm-small clm-vp-status" id="<?php echo e($pp['id']); ?>_status" aria-live="polite"></div>
                                </div>
<?php unset($pp); ?>
