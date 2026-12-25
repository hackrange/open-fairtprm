<?php /*
   fair-scenarios.php: The newest version of every scenario, to open or to look at several together, and the latest runs.
*/
$fsRows = $db->fetchAll("SELECT s.id, s.chain, s.version, s.name, s.service, s.status, s.created_at, v.vendor_name,
        (SELECT a.id FROM fair_scenarios a WHERE a.chain = s.chain AND a.status = 'approved' ORDER BY a.version DESC LIMIT 1) AS approved_id
    FROM fair_scenarios s JOIN (SELECT MAX(id) id FROM fair_scenarios GROUP BY chain) m ON m.id = s.id JOIN vendor_onboarding_requests v ON v.id = s.vendor_request_id
    ORDER BY v.vendor_name, s.service, s.name");
$fsLast = [];
foreach ($fsRows as $r) if ($x = $db->fetchOne("SELECT r.id FROM fair_runs r JOIN fair_run_scenarios x ON x.run_id = r.id
    WHERE x.scenario_id = ? AND r.kind = 'gross' AND r.status = 'complete' AND r.scenario_id IS NOT NULL ORDER BY x.asked_for DESC, r.id DESC LIMIT 1", [$r['id']])) $fsLast[$r['id']] = $runs->run((int)$x['id']);
$fsSets = $db->fetchAll("SELECT r.id, r.status, r.created_at, r.kind, COUNT(x.scenario_id) n FROM fair_runs r JOIN fair_run_scenarios x ON x.run_id = r.id WHERE r.scenario_id IS NULL AND r.kind = 'gross' GROUP BY r.id ORDER BY r.id DESC LIMIT 10");
?>
                <div class="fd-head">
                    <div><h1 class="page-title"><?php echo $T('title'); ?></h1><p class="fd-sub"><?php echo $T('intro'); ?></p></div>
                    <div class="btn-row">
                        <a class="btn btn-secondary" href="?contracts=1"><?php echo $T('our_contracts'); ?></a>
                        <?php if ($fsRows): ?><a class="btn btn-secondary" href="?csv=all"><?php echo $T('export'); ?></a><?php endif; ?>
                        <a class="btn btn-primary" href="?edit=0" id="fsNew"><?php echo $T('new'); ?></a>
                    </div>
                </div>
                <?php if (!$fsRows): ?>
                <section class="fd-panel fd-empty"><h2><?php echo $T('empty_title'); ?></h2><p><?php echo $T('empty_text'); ?></p></section>
                <?php else: ?>
                <form method="POST" action="fair-scenarios.php" class="fd-panel" id="fsList">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="action" value="start">
                    <div class="fd-scroll"><table class="fd-table">
                        <thead><tr><th><span class="sr-only"><?php echo $T('choose'); ?></span></th><th><?php echo $T('f_vendor'); ?></th><th><?php echo $T('f_name'); ?></th><th><?php echo $T('status'); ?></th>
                            <th class="num"><?php echo $T('average_year'); ?></th><th class="num"><?php echo $T('p95'); ?></th><th></th></tr></thead>
                        <tbody><?php foreach ($fsRows as $r): $res = $fsLast[$r['id']]['result'] ?? null; $sim = $res['simulated'] ?? null; ?>
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="<?php echo (int)$r['id']; ?>" aria-label="<?php echo e($r['vendor_name'] . ', ' . $r['name']); ?>"></td>
                                <td><?php echo e($r['vendor_name']); ?><div class="fd-note"><?php echo e($r['service']); ?></div></td>
                                <td><a class="fd-vendor" href="?id=<?php echo (int)$r['id']; ?>"><?php echo e($r['name']); ?></a><div class="fd-note"><?php echo $T('version_n', (int)$r['version']); ?></div></td>
                                <td><span class="status-badge status-<?php echo e($r['status']); ?>"><?php echo $T('status_' . $r['status']); ?></span>
                                    <?php if ($r['approved_id'] && $r['status'] !== 'approved'): ?><div class="fd-note"><a href="?id=<?php echo (int)$r['approved_id']; ?>"><?php echo $T('approved_before'); ?></a></div><?php endif; ?></td>
                                <td class="num"><?php echo $sim ? $usd($sim['mean']) : '<span class="fd-none">' . ($res ? $T('state_' . $res['state']) : '-') . '</span>'; ?></td>
                                <td class="num"><?php echo $sim ? $usd($sim['p95']) : '-'; ?></td>
                                <td class="fd-actions"><a href="?edit=<?php echo (int)$r['id']; ?>"><?php echo $T('edit'); ?></a></td>
                            </tr><?php endforeach; ?></tbody>
                    </table></div>
                    <div class="fs-pad"><button class="btn btn-secondary" id="fsTogether"><?php echo $T('together'); ?></button> <span class="fd-note"><?php echo $T('together_help'); ?></span></div>
                </form>
                <?php if ($fsSets): ?>
                <section class="fd-panel fs-pad"><h2><?php echo $T('sets'); ?></h2><ul><?php foreach ($fsSets as $r): ?>
                    <li><a href="?run=<?php echo (int)$r['id']; ?>"><?php echo $T('set_line', (int)$r['n'], $local($r['created_at'])); ?></a></li><?php endforeach; ?></ul></section>
                <?php endif; endif; ?>
                <section class="fd-panel fs-pad">
                    <h2><?php echo $T('import'); ?></h2><p class="fd-note"><?php echo $T('import_help'); ?> <a href="?csv=empty"><?php echo $T('import_template'); ?></a></p>
                    <form method="POST" action="fair-scenarios.php" enctype="multipart/form-data" class="fs-inline" style="margin-top: 12px;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="action" value="import">
                        <div class="fs-field"><input type="file" name="csv_file" accept=".csv,text/csv" required aria-label="<?php echo $T('import'); ?>"></div><button class="btn btn-secondary"><?php echo $T('import'); ?></button>
                    </form>
                </section>
