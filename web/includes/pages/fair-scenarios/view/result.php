<?php /*
   fair-scenarios.php: The result of one run ($run): figures, what an event costs, the rules on top, evidence and origin.
*/
$res = $run['result']; $sim = $res['simulated'] ?? null; $snap = $run['snapshot'];
?>
                <?php if ($run['status'] !== 'complete'): ?>
                <section class="fd-panel fs-pad"><h2><?php echo $T('run_n', (int)$run['id']); ?></h2><p id="fsWaiting"><?php echo $T('run_' . $run['status']); ?></p></section>
                <?php return; endif; ?>
                <section class="fd-panel fs-pad" id="fsResult">
                    <h2><?php echo $T($run['kind'] === 'net' ? 'result_net' : 'result'); ?></h2>
                    <?php if ($sim): ?>
                    <div class="fs-figures">
                        <div class="fs-figure"><span class="fd-label"><?php echo $T('average_year'); ?></span><strong id="fsMean"><?php echo $usd($sim['mean']); ?></strong><span class="fd-note"><?php echo $T('give_or_take', $usd(1.96 * $sim['mean_error'])); ?></span></div>
                        <div class="fs-figure"><span class="fd-label"><?php echo $T('any_loss'); ?></span><strong><?php echo $pct($sim['p_loss']); ?></strong></div>
                        <?php foreach (['p50', 'p90', 'p95', 'p99'] as $q): ?><div class="fs-figure"><span class="fd-label"><?php echo $T($q); ?></span><strong><?php echo $usd($sim[$q]); ?></strong></div><?php endforeach; ?>
                        <?php if ($run['kind'] === 'net'): ?><div class="fs-figure"><span class="fd-label"><?php echo $T('paid_back'); ?></span><strong id="fsBack"><?php echo $usd($res['recovered']); ?></strong></div><?php endif; ?>
                    </div>
                    <p class="fd-note" style="margin-top: 12px;"><?php echo $T('median_note'); ?></p>
                    <?php if ($sim['provisional']): ?><p class="fs-warn"><?php echo $T('provisional'); ?></p><?php endif; ?>
                    <?php if (isset($res['agrees']) && !$res['agrees']): ?><p class="fs-warn"><?php echo $T('disagrees', $usd($res['exact']['mean'])); ?></p>
                    <?php elseif (isset($res['exact'])): ?><p class="fd-note"><?php echo $T('exact', $usd($res['exact']['mean'])); ?></p><?php endif; ?>
                    <?php else: ?><p class="fs-warn" id="fsState"><?php echo $T('why_' . $res['state']); ?></p><?php endif; ?>
                    <?php foreach (count($snap['scenarios']) > 1 ? $snap['left_out'] : [] as $x): ?><p class="fs-warn"><?php echo $T('left_out_of_set', $x[0], t('fair-scenarios.state_' . $x[1])); ?></p><?php endforeach; ?>
                    <h3><?php echo $T('one_event'); ?></h3>
                    <div class="fd-scroll"><table class="fd-table" id="fsEvents"><thead><tr><th><?php echo $T('f_cause'); ?></th><th><?php echo $T('bill'); ?></th><th class="num"><?php echo $T('always'); ?></th><th class="num"><?php echo $T('on_average'); ?></th></tr></thead><tbody>
                    <?php foreach ($snap['set']['causes'] as $i => $c): $x = $res['event'][$i]; ?>
                        <tr><td><?php echo e(str_replace('|', ', ', preg_replace('/^(own|shared):/', '', $c['key']))); ?></td>
                            <td><?php foreach ($c['lines'] as $l): ?><div><?php echo e(explode('|', $l['id'], 2)[1]); ?><?php if (count($l['vendors']) > 1): ?> <span class="fd-note"><?php echo $T('counted_once', implode(', ', $l['vendors'])); ?></span><?php endif; ?></div><?php endforeach; ?></td>
                            <td class="num"><?php echo $usd($x['always']); ?></td><td class="num"><?php echo $x['complete'] ? $usd($x['mean']) : $T('at_least', $usd($x['mean'])); ?></td></tr>
                    <?php endforeach; ?></tbody></table></div>
                </section>
                <?php if ($sim && $run['kind'] === 'gross'):
                    $fsTier = count($snap['scenarios']) === 1 ? $db->fetchOne('SELECT v.vendor_tier t FROM fair_scenarios s JOIN vendor_onboarding_requests v ON v.id = s.vendor_request_id WHERE s.id = ?', [$snap['scenarios'][0]]) : null;
                    $d = $runs->decide((int)$run['id'], FairRuns::rules($fsTier['t'] ?? null)); ?>
                <section class="fd-panel fs-pad"><h2><?php echo $T('our_rules'); ?></h2><p class="fd-note"><?php echo $T('our_rules_help'); ?></p><table class="fs-kv">
                    <?php if ($d['rules']['tier_factor'] != 1.0): ?><tr><th><?php echo $T('by_tier', (string)$fsTier['t']); ?></th><td><?php echo $usd($d['by_tier']); ?> <span class="fd-note"><?php echo $T('by_tier_note', $pct($d['rules']['tier_factor'])); ?></span></td></tr><?php endif; ?>
                    <tr><th><?php echo $T('limit'); ?></th><td id="fsLimit"><?php echo isset($d['above']) ? $T($d['within'] ? 'within' : 'not_within', $pct($d['above']['p']), $usd($d['rules']['limit']), $pct($d['rules']['chance'])) : $T('limit_none', t('admin.nav_fair_defaults')); ?></td></tr></table>
                    <form method="POST" action="fair-scenarios.php" style="margin-top: 12px;"><input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="action" value="net"><input type="hidden" name="run" value="<?php echo (int)$run['id']; ?>">
                        <button class="btn btn-secondary btn-sm" id="fsNet"><?php echo $T('apply_contracts'); ?></button></form></section>
                <?php endif; ?>
                <?php if ($run['kind'] === 'net'): ?><p><a href="?run=<?php echo (int)$run['parent_run_id']; ?>"><?php echo $T('to_gross'); ?></a></p>
                <section class="fd-panel fs-pad"><h2><?php echo $T('our_contracts'); ?></h2><ul><?php foreach ($run['contracts'] as $c) echo '<li>' . e($c['name']) . '</li>'; ?></ul></section><?php endif; ?>
                <?php foreach ($snap['evidence'] as $ev): if (!$ev['weights']) continue; ?>
                <section class="fd-panel fs-pad"><h2><?php echo $T('evidence'); ?></h2><p><?php echo $T('weak_from_to', $pct($ev['weights']['prior']), $pct($ev['weights']['weak'])); ?></p>
                    <?php foreach ($ev['conflicts'] as $c): if ($c['decided'] === null): ?><p class="fs-warn"><?php echo $T('conflict', t('fair-scenarios.control_' . $c['control'])); ?></p><?php endif; endforeach; ?>
                    <table class="fd-table"><thead><tr><th><?php echo $T('f_control'); ?></th><th><?php echo $T('f_finding'); ?></th><th><?php echo $T('f_ratio'); ?></th><th></th></tr></thead><tbody><?php foreach ($ev['weights']['effects'] as $x): ?>
                        <tr><td><?php echo $T('control_' . $x['control']); ?></td><td><?php echo $T('family_' . $x['family']) . ', ' . $T('finding_' . $x['finding']); ?></td><td><?php echo e($x['ratio']); ?></td><td><?php echo $T($x['applies'] ? 'counts' : 'does_not_apply'); ?></td></tr><?php endforeach; ?></tbody></table></section>
                <?php endforeach; ?>
                <details class="fd-panel fs-pad"><summary><?php echo $T('origin'); ?></summary><table class="fs-kv" style="margin-top: 10px;">
                    <tr><th><?php echo $T('run'); ?></th><td><?php echo (int)$run['id']; ?>, <?php echo $local($run['completed_at']); ?></td></tr><tr><th><?php echo $T('f_as_of'); ?></th><td><?php echo $local($run['as_of']); ?></td></tr>
                    <tr><th><?php echo $T('f_draws'); ?></th><td><?php echo number_format((int)$run['draws']); ?></td></tr><tr><th><?php echo $T('f_seed'); ?></th><td><?php echo e($run['seed']); ?></td></tr>
                    <tr><th><?php echo $T('method'); ?></th><td><?php echo e($run['engine'] . ', ' . $run['random_version'] . ', ' . $snap['map']); ?></td></tr><tr><th><?php echo $T('fingerprint'); ?></th><td style="overflow-wrap: anywhere;"><?php echo e($run['run_key']); ?></td></tr></table></details>
