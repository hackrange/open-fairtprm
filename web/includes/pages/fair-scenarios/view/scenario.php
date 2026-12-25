<?php /*
   fair-scenarios.php: One version of a scenario: its newest result, the inputs, the review, and the other versions and runs.
*/
$fsRuns = $db->fetchAll("SELECT r.id, r.status, r.draws, r.seed, COALESCE(q.as_of, x.asked_for) as_of, q.id request FROM fair_runs r JOIN fair_run_scenarios x ON x.run_id = r.id
    LEFT JOIN fair_run_requests q ON q.run_id = r.id AND q.scenario_id = x.scenario_id
    WHERE x.scenario_id = ? AND r.kind = 'gross' AND r.scenario_id IS NOT NULL ORDER BY as_of DESC, r.id DESC LIMIT 20", [$scenario['id']]);
$run = $fsRuns ? $runs->run((int)$fsRuns[0]['id'], (int)$fsRuns[0]['request']) : null; $def = $scenario['definition'];
$fsVersions = $db->fetchAll('SELECT s.id, s.version, s.status, s.created_at, s.reviewed_at, s.review_reason, s.review_run_id, s.review_request_id, a.full_name author, b.full_name reviewer FROM fair_scenarios s
    LEFT JOIN users a ON a.id = s.created_by LEFT JOIN users b ON b.id = s.reviewed_by WHERE s.chain = ? ORDER BY s.version DESC', [$scenario['chain']]);
$fsBase = null;
foreach ($fsVersions as $v) if ($v['status'] === 'approved' && (int)$v['id'] !== (int)$scenario['id']) $fsBase = $v;
$fsCompare = $fsBase && $run && $run['status'] === 'complete' && ($b = $runs->run((int)$fsBase['review_run_id'])) ? FairRuns::compare($b, $run) : null;
?>
                <div class="fd-head"><div><h1 class="page-title"><?php echo e($scenario['name']); ?> <span class="status-badge status-<?php echo e($scenario['status']); ?>" id="fsStatus"><?php echo $T('status_' . $scenario['status']); ?></span></h1>
                    <p class="fd-sub"><?php echo e($scenario['vendor_name'] . ', ' . $scenario['service']); ?>, <?php echo $T('version_n', (int)$scenario['version']); ?></p></div>
                    <div class="btn-row"><a class="btn btn-secondary" href="fair-scenarios.php"><?php echo $T('back'); ?></a><a class="btn btn-secondary" href="?evidence=<?php echo (int)$scenario['vendor_request_id']; ?>&amp;service=<?php echo e(rawurlencode($scenario['service'])); ?>"><?php echo $T('evidence'); ?></a>
                    <a class="btn btn-primary" href="?edit=<?php echo (int)$scenario['id']; ?>"><?php echo $T('edit'); ?></a></div></div>
                <?php if ($scenario['status'] === 'draft'): ?><p class="fs-warn" style="margin: 0 0 20px;"><?php echo $T('test_only'); ?></p><?php endif; ?>
                <?php if ($fsCompare): ?><section class="fd-panel fs-pad" id="fsCompare"><h2><?php echo $T('compared', (int)$fsBase['version']); ?></h2><p><?php
                    echo $fsCompare['comparable'] ? $T('difference', ($fsCompare['difference'] < 0 ? '-' : '+') . $usd(abs($fsCompare['difference']))) : $T('not_comparable'); ?>
                    <?php echo $fsCompare['changed'] ? $T('changed', implode(', ', array_map(fn($k) => t('fair-scenarios.changed_' . $k), $fsCompare['changed']))) : $T('changed_nothing'); ?></p></section><?php endif; ?>
<?php if ($run) (function () use ($run, $runs, $db, $T, $usd, $pct, $local, $csrfToken) { require __DIR__ . '/result.php'; })(); ?>
                <section class="fd-panel fs-pad"><h2><?php echo $T('inputs'); ?></h2><table class="fs-kv">
                    <?php foreach (['process', 'cause', 'rate_basis', 'rate', 'rate_sd', 'incidents', 'service_years', 'weak_prior', 'weak_rate', 'weak_rate_sd', 'good_rate', 'good_rate_sd', 'loss_probability', 'loss_probability_sd'] as $k):
                        if (!is_scalar($scenario['fields'][$k] ?? null) || trim((string)$scenario['fields'][$k]) === '') continue; ?><tr><th><?php echo $T('f_' . $k); ?></th><td><?php echo nl2br(e($scenario['fields'][$k])); ?></td></tr><?php endforeach; ?>
                    <tr><th><?php echo $T('f_route'); ?></th><td><?php echo $T('route_' . ($def['rate']['route'] ?? 'unknown')); ?></td></tr>
                    <?php foreach ($def['lines'] as $l): $a = $l['amount']; ?><tr><th><?php echo e($l['label']); ?></th><td><?php
                        echo $a['state'] !== 'known' ? $T('kind_unknown') : ($a['kind'] === 'fixed' ? $usd($a['cents']) : $T('between', $usd(exp($a['mu'] - 1.6448536269514722 * $a['sigma'])), $usd(exp($a['mu'] + 1.6448536269514722 * $a['sigma']))));
                        if (isset($l['reaction'])) echo ' <span class="fd-note">' . $T('only_sometimes') . '</span>'; ?></td></tr><?php endforeach; ?></table></section>
                <section class="fd-panel fs-pad"><h2><?php echo $T('run_again'); ?></h2><form method="POST" action="fair-scenarios.php" class="fs-inline">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="action" value="start"><input type="hidden" name="ids[]" value="<?php echo (int)$scenario['id']; ?>">
                    <div class="fs-field"><label><?php echo $T('f_draws'); ?><select name="draws"><?php foreach (FairRuns::DRAWS as $n): ?><option value="<?php echo $n; ?>"<?php echo $n === 100000 ? ' selected' : ''; ?>><?php echo number_format($n); ?></option><?php endforeach; ?></select></label></div>
                    <div class="fs-field"><label><?php echo $T('f_as_of'); ?><input type="datetime-local" name="as_of"></label></div><div class="fs-field"><label><?php echo $T('f_seed'); ?><input name="seed" inputmode="numeric" placeholder="<?php echo FairRuns::DEFAULT_SEED; ?>"></label></div>
                    <button class="btn btn-secondary" id="fsRun"><?php echo $T('run_button'); ?></button></form>
                    <?php if ($fsRuns): ?><ul style="margin-top: 14px;"><?php foreach ($fsRuns as $r): ?><li><a href="?run=<?php echo (int)$r['id']; ?>&amp;request=<?php echo (int)$r['request']; ?>"><?php echo $T('run_line', (int)$r['id'], $local($r['as_of']), number_format((int)$r['draws'])); ?></a></li><?php endforeach; ?></ul><?php endif; ?></section>
                <?php if ($mayApprove && $scenario['status'] === 'draft' && $run && $run['status'] === 'complete'): ?>
                <section class="fd-panel fs-pad"><h2><?php echo $T('review'); ?></h2><p class="fd-note"><?php echo $T('review_help'); ?></p><form method="POST" action="fair-scenarios.php" id="fsReview">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="action" value="review"><input type="hidden" name="scenario" value="<?php echo (int)$scenario['id']; ?>"><input type="hidden" name="run" value="<?php echo (int)$run['id']; ?>"><input type="hidden" name="request" value="<?php echo (int)$run['request']; ?>">
                    <div class="fs-field" style="margin: 10px 0;"><label><?php echo $T('reason'); ?><textarea name="reason" rows="2" maxlength="1000" required></textarea></label></div>
                    <div class="btn-row"><button class="btn btn-primary" name="decision" value="approve"><?php echo $T('approve'); ?></button><button class="btn btn-secondary" name="decision" value="reject"><?php echo $T('reject'); ?></button></div></form></section>
                <?php endif; ?>
                <section class="fd-panel fs-pad"><h2><?php echo $T('versions'); ?></h2><table class="fd-table"><tbody><?php foreach ($fsVersions as $v): ?>
                    <tr><td><a href="?id=<?php echo (int)$v['id']; ?>"><?php echo $T('version_n', (int)$v['version']); ?></a><div class="fd-note"><?php echo e($v['author'] ?? '-'); ?>, <?php echo $local($v['created_at']); ?></div></td>
                        <td><span class="status-badge status-<?php echo e($v['status']); ?>"><?php echo $T('status_' . $v['status']); ?></span></td>
                        <td><?php if ($v['reviewed_at']): ?><?php echo e((string)(new Encryption())->decrypt($v['review_reason'])); ?><div class="fd-note"><?php echo e($v['reviewer'] ?? '-'); ?>, <?php echo $local($v['reviewed_at']); ?><?php if ($v['review_run_id']): ?>, <a href="?run=<?php echo (int)$v['review_run_id'] . '&amp;request=' . (int)$v['review_request_id']; ?>"><?php echo $T('run_n', (int)$v['review_run_id']); ?></a><?php endif; ?></div><?php endif; ?></td></tr>
                <?php endforeach; ?></tbody></table></section>
