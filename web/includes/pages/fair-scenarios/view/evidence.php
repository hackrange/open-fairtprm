<?php /*
   fair-scenarios.php: What is known about a vendor's controls now, which findings count for a service, and why others do not.
*/
$vid = $fsId('evidence'); $service = is_string($_GET['service'] ?? null) ? mb_substr(trim($_GET['service']), 0, 120) : '';
$all = $claims->collect($vid, gmdate('Y-m-d H:i:s'))['claims']; $e = FairClaims::resolve($all, $service, gmdate('Y-m-d H:i:s')); $byId = array_column($all, null, 'id'); $counts = array_flip(array_column($e['used'], 'id'));
$fsName = fn(array $c): string => $T('control_' . $c['control']) . ', ' . $T('family_' . $c['family']);
$fsHidden = '<input type="hidden" name="csrf_token" value="' . e($csrfToken) . '"><input type="hidden" name="action" value="claim"><input type="hidden" name="vendor" value="' . $vid . '"><input type="hidden" name="for_service" value="' . e($service) . '">';
?>
                <div class="fd-head"><div><h1 class="page-title"><?php echo $T('evidence_title', $vendorNames[$vid]); ?></h1><p class="fd-sub"><?php echo $T('evidence_help'); ?></p></div><div class="btn-row"><a class="btn btn-secondary" href="fair-scenarios.php"><?php echo $T('back'); ?></a></div></div>
                <form method="GET" action="fair-scenarios.php" class="fs-inline" style="margin-bottom: 20px;"><input type="hidden" name="evidence" value="<?php echo $vid; ?>"><div class="fs-field"><label><?php echo $T('f_service'); ?><input name="service" value="<?php echo e($service); ?>"></label></div><button class="btn btn-secondary"><?php echo $T('show'); ?></button></form>
                <?php foreach ($e['conflicts'] as $c): if ($c['decided'] !== null) continue; ?>
                <section class="fd-panel fs-pad fs-conflict"><h2><?php echo $T('conflict', t('fair-scenarios.control_' . $c['control'])); ?></h2><form method="POST" action="fair-scenarios.php" class="fs-inline"><?php echo $fsHidden; ?>
                    <input type="hidden" name="relation" value="decision"><input type="hidden" name="control" value="<?php echo e($c['control']); ?>"><input type="hidden" name="about" value="<?php echo e(FairClaims::about($c['claims'])); ?>">
                    <div class="fs-field" style="flex: 1 1 260px;"><label><?php echo $T('reason'); ?><input name="note" maxlength="2000" required></label></div>
                    <button class="btn btn-secondary" name="finding" value="good"><?php echo $T('decide_good'); ?></button><button class="btn btn-secondary" name="finding" value="weak"><?php echo $T('decide_weak'); ?></button></form></section>
                <?php endforeach; ?>
                <section class="fd-panel"><div class="fd-scroll"><table class="fd-table" id="fsClaims"><thead><tr><th><?php echo $T('f_control'); ?></th><th><?php echo $T('f_finding'); ?></th><th><?php echo $T('f_observed_on'); ?></th><th><?php echo $T('counts_q'); ?></th><th></th></tr></thead><tbody>
                <?php foreach (array_reverse($all) as $c): if ($c['event'] !== 'claim') continue; $note = $claims->note($c['id']); $gone = in_array($e['left_out'][$c['id']] ?? '', ['WITHDRAWN', 'CORRECTED'], true); ?>
                    <tr><td><?php echo $fsName($c); ?><?php if ($note !== ''): ?><div class="fd-note"><?php echo nl2br(e($note)); ?></div><?php endif; ?><?php if ($c['service'] !== ''): ?><div class="fd-note"><?php echo e($c['service']); ?></div><?php endif; ?></td>
                        <td><?php echo $T('finding_' . $c['finding']); ?><?php if (isset($c['grade'])): ?> <span class="fd-note"><?php echo e($c['value'] . '/' . $c['max'] . ', ' . $c['grade']); ?></span><?php endif; ?></td><td class="fd-date"><?php echo $local($c['observed_at']); ?></td>
                        <td><?php echo isset($counts[$c['id']]) ? $T('counts') : $T('out_' . ($e['left_out'][$c['id']] ?? 'NO_CLEAR_ANSWER')); ?></td>
                        <td class="fd-actions"><?php if (!$gone): ?><details><summary><?php echo $T('withdraw'); ?></summary><form method="POST" action="fair-scenarios.php" class="fs-inline"><?php echo $fsHidden; ?><input type="hidden" name="relation" value="withdrawal"><input type="hidden" name="about" value="<?php echo e($c['id']); ?>">
                            <div class="fs-field"><label><?php echo $T('reason'); ?><input name="note" maxlength="2000" required></label></div><button class="btn btn-danger btn-sm"><?php echo $T('withdraw'); ?></button></form></details><?php endif; ?></td></tr>
                <?php endforeach; ?></tbody></table></div><?php if (!$all): ?><p class="fd-nomatch"><?php echo $T('no_evidence'); ?></p><?php endif; ?></section>
                <section class="fd-panel fs-pad"><h2><?php echo $T('add_evidence'); ?></h2><form method="POST" action="fair-scenarios.php" id="fsClaim"><?php echo $fsHidden; ?><div class="fs-grid">
                    <?php $fsSelect = function (string $name, string $label, array $options) use ($T) { echo '<div class="fs-field"><label>' . $T($label) . '<select name="' . $name . '">'; foreach ($options as $v => $text) echo '<option value="' . e($v) . '">' . $text . '</option>'; echo '</select></label></div>'; };
                    $fsSelect('control', 'f_control', array_combine(array_keys(FairClaims::CONTROLS), array_map(fn($k) => $T('control_' . $k), array_keys(FairClaims::CONTROLS))));
                    $fsSelect('family', 'f_family', array_combine(array_reverse(FairClaims::FAMILIES), array_map(fn($k) => $T('family_' . $k), array_reverse(FairClaims::FAMILIES)))); $fsSelect('finding', 'f_finding', ['good' => $T('finding_good'), 'weak' => $T('finding_weak')]); ?>
                    <div class="fs-field"><label><?php echo $T('f_service'); ?><input name="service" maxlength="120" value="<?php echo e($service); ?>"></label><p class="fd-note"><?php echo $T('service_empty'); ?></p></div>
                    <?php foreach (['observed_on', 'valid_from', 'valid_until'] as $k): ?><div class="fs-field"><label><?php echo $T('f_' . $k); ?><input type="date" name="<?php echo $k; ?>"></label></div><?php endforeach;
                    $fsSelect('relation', 'f_relation', ['new' => $T('relation_new'), 'copy' => $T('relation_copy'), 'correction' => $T('relation_correction')]);
                    $fsSelect('about', 'f_about', ['' => $T('pick')] + array_map(fn($c) => $fsName($c) . ', ' . $local($c['observed_at']), array_filter($byId, fn($c) => $c['event'] === 'claim'))); ?>
                    <div class="fs-field fs-wide"><label><?php echo $T('f_note'); ?><textarea name="note" rows="2" maxlength="2000"></textarea></label></div>
                    <div class="fs-field fs-wide"><label><input type="checkbox" name="verified" value="1"><?php echo $T('f_verified'); ?></label></div></div><button class="btn btn-primary" style="margin-top: 12px;"><?php echo $T('add_evidence'); ?></button></form></section>
