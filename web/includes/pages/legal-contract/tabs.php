<?php // Legal contract page: the tab bar and which cards each tab holds (app/js/contract-tabs.js). Hidden until the script runs.
$clmTabs = [
    'overview' => ['timeline', 'details', 'statusCard', 'hold', 'deletion'],
    'document' => ['versions', 'theirChanges', 'portal', 'comments', 'compare'],
    'risk' => ['aiReview', 'aiDrafts', 'vendorRisk', 'runbooks', 'insurance', 'aiAsk'],
    'sign' => ['finalReview', 'approvals', 'signatures', 'execution'],
    'terms' => ['terms', 'obligations', 'serviceCredits', 'renewal'],
    'access' => ['delegation', 'access', 'activity'],
];
$clmTabWork = ['risk' => count($clmDrafts)]; ?>
                <nav class="clm-tabs" id="clmTabs" hidden aria-label="<?php echo e(t('contracts.tab_nav')); ?>" data-contract="<?php echo (int)$clmId; ?>" data-tabs="<?php echo e((string)json_encode($clmTabs)); ?>">
                    <?php foreach (array_keys($clmTabs) as $tb): ?>
                    <button type="button" data-tab="<?php echo e($tb); ?>"><?php echo e(t('contracts.tab_' . $tb)); ?><?php if (!empty($clmTabWork[$tb])): ?> <span class="clm-pill" title="<?php echo e(t('contracts.tab_drafts', $clmTabWork[$tb])); ?>"><?php echo (int)$clmTabWork[$tb]; ?></span><?php endif; ?></button>
                    <?php endforeach; ?>
                    <button type="button" data-tab="all" class="clm-tab-all"><?php echo e(t('contracts.tab_all')); ?></button>
                </nav>
