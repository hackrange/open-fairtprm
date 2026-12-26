<?php // Legal contract page, card #timeline: steps with the time each took, and who the contract waits on. Page scope variables.
$tlSvc = new ContractTimeline($db, $clmSvc);
$tl = $tlSvc->history($clm);
$tlWaits = $clmInactive ? [] : ($tlSvc->waits([$clm])[(int)$clmId] ?? []);
$tlPic = new UserPicture($db);
$tlPic->preload(array_column($tlWaits, 'user_id'));
$tlParties = array_unique(array_column($tlWaits, 'party'));
$tlDay = fn(int $ts) => date('Y-m-d', $ts);
$tlStep = function (array $s) use ($tlDay) {
    $long = $s['from'] ? date('Y-m-d H:i', $s['from']) . ($s['to'] ? ' - ' . date('Y-m-d H:i', $s['to']) : '') : ''; ?>
                        <li class="<?php echo $s['live'] ? 'live' : ''; ?>" data-status="<?php echo e($s['status']); ?>" data-seconds="<?php echo (int)$s['seconds']; ?>" title="<?php echo e($long); ?>"<?php echo $s['live'] ? ' aria-current="step"' : ''; ?>>
                            <strong><?php echo e(t('contracts.status_' . $s['status'])); ?><?php if (($s['round'] ?? 0) > 1): ?> <?php echo e(t('contracts.tl_round', (int)$s['round'])); ?><?php endif; ?></strong>
                            <?php echo e($tlDay((int)$s['from'])); ?>
                            <?php if ($s['live']): ?><br><?php echo e(t('contracts.tl_so_far', ContractTimeline::duration($s['seconds']))); ?>
                            <?php elseif ($s['to']): ?><br><?php echo e(ContractTimeline::duration($s['seconds'])); ?><?php endif; ?>
                        </li>
<?php };
$tlOld = count($tl['steps']) > 7 ? array_slice($tl['steps'], 0, -5) : []; ?>
                <div class="clm-card" id="timeline">
                    <div class="clm-tl-head">
                        <h2><?php echo e(t('contracts.tl_heading')); ?></h2>
                        <span class="clm-small" id="tlTotal"><?php if ($tl['imported']): echo e(t('contracts.tl_imported'));
                            else: echo e(t(in_array($clm['status'], ContractService::CLOSED, true) ? 'contracts.tl_took' : 'contracts.tl_open_for', ContractTimeline::duration($tl['total']))); endif; ?></span>
                    </div>
                    <?php if ($tlOld): ?>
                    <details style="margin-bottom:10px;"><summary class="clm-small" style="cursor:pointer;"><?php echo e(t('contracts.tl_earlier', count($tlOld))); ?></summary>
                        <ol class="clm-tl" style="margin-top:10px;"><?php foreach ($tlOld as $s) $tlStep($s); ?></ol></details>
                    <?php endif; ?>
                    <ol class="clm-tl" id="tlSteps">
                        <?php foreach (array_slice($tl['steps'], count($tlOld)) as $s) $tlStep($s); ?>
                        <?php foreach ($tl['ahead'] as $s): ?><li class="ahead" data-status="<?php echo e($s); ?>"><strong><?php echo e(t('contracts.status_' . $s)); ?></strong><?php echo e(t('contracts.tl_ahead')); ?></li><?php endforeach; ?>
                    </ol>
                    <?php if ($tlWaits): ?>
                    <h3 style="font-size:14px; margin:14px 0 6px;" id="tlWaiting" data-party="<?php echo count($tlParties) > 1 ? 'both' : e(reset($tlParties)); ?>"><?php
                        echo e(t(count($tlParties) > 1 ? 'contracts.tl_wait_both' : (reset($tlParties) === 'ours' ? 'contracts.tl_wait_ours' : 'contracts.tl_wait_theirs'))); ?></h3>
                    <ul class="clm-wait">
                        <?php foreach ($tlWaits as $w): ?>
                        <li data-kind="<?php echo e($w['kind']); ?>" data-party="<?php echo e($w['party']); ?>" data-user="<?php echo (int)$w['user_id']; ?>">
                            <span class="who"><?php echo $tlPic->circle((int)$w['user_id'], 32); ?><?php echo e($w['name'] !== '' ? $w['name'] : t('contracts.tl_nobody')); ?></span>
                            <?php if (count($tlParties) > 1): ?><span class="clm-pill"><?php echo e(t($w['party'] === 'ours' ? 'contracts.tl_ours' : 'contracts.tl_theirs')); ?></span><?php endif; ?>
                            <span><?php echo e(t('contracts.tk_' . $w['kind'])); ?></span>
                            <span class="clm-small"><?php echo e(t('contracts.tl_waiting_for', ContractTimeline::duration(max(0, time() - $w['since'])))); ?><?php if ($w['due']): ?> &middot; <?php echo e(t('contracts.tl_until', $tlDay((int)$w['due']))); ?><?php endif; ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
