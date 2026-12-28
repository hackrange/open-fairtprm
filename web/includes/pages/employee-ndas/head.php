<?php // Employee NDAs: form helper, title and message. Page scope variables; see employee-ndas.php.
$enHidden = fn(string $op, int $id = 0): string => '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '"><input type="hidden" name="op" value="' . e($op) . '">' . ($id ? '<input type="hidden" name="id" value="' . $id . '">' : '');
$enModes = fn(string $id, array $modes, string $now): string => '<label for="' . e($id) . '">' . e(t('employee-nda.mode')) . '</label><select id="' . e($id) . '" name="mode">'
    . implode('', array_map(fn($m) => '<option value="' . $m . '"' . ($m === $now ? ' selected' : '') . '>' . e(t('employee-nda.mode_' . $m)) . '</option>', $modes)) . '</select>';
?>
                <h1 class="page-title"><?php echo e(t('employee-nda.feature_title')); ?></h1>
                <?php if ($enFlash): ?>
                <div class="clm-banner <?php echo $enFlash[0] === 'ok' ? 'clm-banner-ok' : 'clm-banner-err'; ?>" id="enFlash" role="<?php echo $enFlash[0] === 'ok' ? 'status' : 'alert'; ?>" data-key="<?php echo e($enFlash[1]); ?>"><?php echo e(t($enFlash[1])); ?>
                    <?php if ($enFlash[2] !== ''): ?><div class="sa-form"><label for="enUrl"><?php echo e(t('nda.link_once')); ?></label><input type="text" id="enUrl" readonly value="<?php echo e($enFlash[2]); ?>"></div><?php endif; ?></div>
                <?php endif; ?>
                <?php if ($enCtx && $enCtx['emergency']): ?><div class="clm-banner clm-banner-err" id="enEmergency"><?php echo e(t('employee-nda.emergency_on')); ?></div><?php endif; ?>
