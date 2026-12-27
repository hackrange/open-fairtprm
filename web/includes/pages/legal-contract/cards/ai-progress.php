<?php // Legal contract page: the window that shows what the AI is doing (app/js/contract-ai-run.js). Page scope variables; see legal-contract.php. ?>
    <dialog id="aiProgress" class="clm-ap" aria-labelledby="apTitle" data-note="<?php echo e(t('contracts.pg_note')); ?>" data-wait="<?php echo e(t('contracts.pg_wait')); ?>"
            data-still="<?php echo e(t('contracts.pg_still')); ?>" data-ready="<?php echo e(t('contracts.pg_ready')); ?>" data-show="<?php echo e(t('contracts.pg_show')); ?>"
            data-swait="<?php echo e(t('contracts.pg_s_wait')); ?>" data-srun="<?php echo e(t('contracts.pg_s_run')); ?>" data-sdone="<?php echo e(t('contracts.pg_s_done')); ?>" data-sfail="<?php echo e(t('contracts.pg_s_fail')); ?>">
        <h2 id="apTitle" data-ap="title"></h2>
        <div class="clm-ap-top"><progress data-ap="bar"></progress> <span class="clm-small" data-ap="count" role="status"></span> <span class="clm-small" data-ap="time"></span></div>
        <ul class="clm-ap-lines" data-ap="lines"></ul>
        <p class="clm-small" data-ap="note"></p>
    </dialog>
    <script src="app/js/contract-ai-run.js?v=4" nonce="<?php echo cspNonce(); ?>"></script>
