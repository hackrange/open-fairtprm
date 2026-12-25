<?php /*
   fair-scenarios.php: The form of a scenario, new or the next version of an existing one. Nothing is filled in for the user.
*/
$fsText = fn(array $from, string $k): string => is_scalar($from[$k] ?? null) ? (string)$from[$k] : '';
$fsField = function (string $k, string $type = 'text', string $help = '') use ($T, $fields, $fsText) {
    echo '<div class="fs-field"><label for="fs_' . $k . '">' . $T('f_' . $k) . '</label><input id="fs_' . $k . '" name="' . $k . '" type="' . $type . '" maxlength="500" value="' . e($fsText($fields, $k)) . '"' . ($type === 'text' ? ' autocomplete="off"' : '') . '>'
        . ($help ? '<p class="fd-note">' . $T($help) . '</p>' : '') . '</div>';
};
$fsPick = function (string $name, array $options, string $chosen, string $label, string $class = '') use ($T) {
    echo '<div class="fs-field"><label>' . $T($label) . '<select name="' . $name . '" class="' . $class . '"><option value="">' . $T('pick') . '</option>';
    foreach ($options as $v => $text) echo '<option value="' . e($v) . '"' . ((string)$v === $chosen ? ' selected' : '') . '>' . $text . '</option>';
    echo '</select></label></div>';
};
$fsParts = ['fixed' => ['amount'], 'range' => ['low', 'high'], 'records' => ['records', 'sensitive', 'share', 'cost_each', 'sensitive_extra'], 'outage' => ['hours', 'fallback', 'value_hour', 'lost_share', 'response'], 'unknown' => []];
$fsLine = function (int|string $i, array $l) use ($T, $fsText, $fsPick, $fsParts) { $kind = $fsText($l, 'kind'); ?>
                    <div class="fs-row fs-line">
                        <?php if (($l['id'] ?? '') !== ''): ?><input type="hidden" name="lines[<?php echo $i; ?>][id]" value="<?php echo e($fsText($l, 'id')); ?>"><?php endif; ?>
                        <div class="fs-grid">
                            <div class="fs-field"><label><?php echo $T('f_label'); ?><input name="lines[<?php echo $i; ?>][label]" maxlength="80" value="<?php echo e($fsText($l, 'label')); ?>"></label></div>
                            <?php $fsPick("lines[$i][kind]", array_combine(array_keys($fsParts), array_map(fn($k) => $T('kind_' . $k), array_keys($fsParts))), $kind, 'f_kind', 'fs-kind');
                            foreach ($fsParts as $k => $names): ?>
                            <?php if ($k === 'records'): ?><div class="fs-for" data-kind="records"<?php echo $kind === 'records' ? '' : ' hidden'; ?>><?php $fsPick("lines[$i][records_are]", ['held' => $T('records_held'), 'affected' => $T('records_affected')], $fsText($l, 'records_are'), 'f_records_are'); ?></div><?php endif; ?>
                            <?php foreach ($names as $n): ?>
                            <div class="fs-field fs-for" data-kind="<?php echo $k; ?>"<?php echo $kind === $k ? '' : ' hidden'; ?>><label><?php echo $T('f_' . $n); ?><input name="lines[<?php echo $i; ?>][<?php echo $n; ?>]" inputmode="decimal" autocomplete="off" value="<?php echo e($fsText($l, $n)); ?>"></label></div>
                            <?php endforeach; endforeach; ?>
                            <?php foreach (['reaction_probability', 'reaction_probability_sd', 'reaction'] as $n): ?>
                            <div class="fs-field"><label><?php echo $T('f_' . $n); ?><input name="lines[<?php echo $i; ?>][<?php echo $n; ?>]" autocomplete="off" value="<?php echo e($fsText($l, $n)); ?>"></label></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
<?php };
$fsEffect = function (int|string $i, array $l) use ($T, $fsText, $fsPick) { ?>
                    <div class="fs-row"><div class="fs-grid">
                        <?php $fsPick("effects[$i][control]", array_combine(array_keys(FairClaims::CONTROLS), array_map(fn($k) => $T('control_' . $k), array_keys(FairClaims::CONTROLS))), $fsText($l, 'control'), 'f_control');
                        $fsPick("effects[$i][family]", array_combine(FairClaims::FAMILIES, array_map(fn($k) => $T('family_' . $k), FairClaims::FAMILIES)), $fsText($l, 'family'), 'f_family');
                        $fsPick("effects[$i][finding]", ['good' => $T('finding_good'), 'weak' => $T('finding_weak')], $fsText($l, 'finding'), 'f_finding'); ?>
                        <div class="fs-field"><label><?php echo $T('f_ratio'); ?><input name="effects[<?php echo $i; ?>][ratio]" inputmode="decimal" autocomplete="off" value="<?php echo e($fsText($l, 'ratio')); ?>"></label></div>
                    </div></div>
<?php };
$fsRowsOf = fn(string $k): array => array_values(array_filter(is_array($fields[$k] ?? null) ? $fields[$k] : [], 'is_array')) ?: [[]];
$route = $fsText($fields, 'route'); $rateKind = $fsText($fields, 'rate_kind') ?: 'plain';
?>
                <div class="fd-head"><div><h1 class="page-title"><?php echo $scenario ? $T('edit_title', $scenario['name']) : $T('new'); ?></h1><p class="fd-sub"><?php echo $T('form_intro'); ?></p></div></div>
                <form method="POST" action="fair-scenarios.php" id="fsForm">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="scenario" value="<?php echo (int)($scenario['id'] ?? 0); ?>">
                    <section class="fd-panel fs-pad"><h2><?php echo $T('what'); ?></h2><div class="fs-grid">
                        <?php if ($scenario): ?><div class="fs-field"><label><?php echo $T('f_vendor'); ?></label><div><?php echo e($scenario['vendor_name']); ?></div></div>
                        <?php else: $fsPick('vendor', array_map('e', $vendorNames), $fsText($fields, 'vendor') ?: (string)$fsId('vendor'), 'f_vendor'); endif;
                        $fsField('service'); $fsField('name', 'text', 'name_help'); $fsField('process', 'text', 'process_help'); $fsField('cause', 'text', 'cause_help'); ?>
                    </div></section>
                    <section class="fd-panel fs-pad"><h2><?php echo $T('how_often'); ?></h2><div class="fs-grid">
                        <fieldset class="fs-field fs-radio fs-wide"><legend><?php echo $T('f_route'); ?></legend><?php foreach (['direct', 'opportunity', 'unknown'] as $v): ?>
                            <label><input type="radio" name="route" value="<?php echo $v; ?>"<?php echo $route === $v ? ' checked' : ''; ?>><?php echo $T('route_' . $v); ?></label><?php endforeach; ?></fieldset>
                        <div class="fs-field fs-wide fs-known"><label for="fs_rate_basis"><?php echo $T('f_rate_basis'); ?></label><textarea id="fs_rate_basis" name="rate_basis" rows="2" maxlength="500"><?php echo e($fsText($fields, 'rate_basis')); ?></textarea><p class="fd-note"><?php echo $T('basis_help'); ?></p></div>
                        <fieldset class="fs-field fs-radio fs-wide fs-known"><legend><?php echo $T('f_rate_kind'); ?></legend><?php foreach (['plain', 'evidence'] as $v): ?>
                            <label><input type="radio" name="rate_kind" value="<?php echo $v; ?>"<?php echo $rateKind === $v ? ' checked' : ''; ?>><?php echo $T('rate_' . $v); ?></label><?php endforeach; ?></fieldset></div>
                        <div class="fs-grid fs-known fs-plain" style="margin-top: 14px;"><?php $fsField('rate', 'text', 'rate_help'); $fsField('rate_sd', 'text', 'spread_help'); $fsField('incidents', 'text', 'incidents_help'); $fsField('service_years', 'text', 'years_help'); ?></div>
                        <div class="fs-known fs-evidence" style="margin-top: 14px;"><div class="fs-grid"><?php $fsField('weak_prior', 'text', 'prior_help'); $fsField('weak_rate'); $fsField('weak_rate_sd'); $fsField('good_rate'); $fsField('good_rate_sd'); ?></div>
                            <h3><?php echo $T('effects'); ?></h3><p class="fd-note" style="margin-bottom: 10px;"><?php echo $T('effects_help'); ?></p>
                            <div id="fsEffects"><?php foreach ($fsRowsOf('effects') as $i => $l) $fsEffect($i, $l); ?></div><button type="button" class="btn btn-secondary btn-sm" data-fs-add="fsEffects"><?php echo $T('add_effect'); ?></button></div>
                        <div class="fs-grid fs-known fs-tries" style="margin-top: 14px;"><?php $fsField('loss_probability', 'text', 'chance_help'); $fsField('loss_probability_sd'); ?></div>
                    </section>
                    <section class="fd-panel fs-pad"><h2><?php echo $T('what_cost'); ?></h2><p class="fd-note" style="margin-bottom: 12px;"><?php echo $T('cost_help'); ?></p>
                        <div id="fsLines"><?php foreach ($fsRowsOf('lines') as $i => $l) $fsLine($i, $l); ?></div>
                        <button type="button" class="btn btn-secondary btn-sm" data-fs-add="fsLines"><?php echo $T('add_line'); ?></button></section>
                    <div class="btn-row"><button class="btn btn-primary" id="fsSave"><?php echo $T('save'); ?></button> <a class="btn btn-secondary" href="fair-scenarios.php<?php echo $scenario ? '?id=' . (int)$scenario['id'] : ''; ?>"><?php echo $T('cancel'); ?></a></div>
                </form>
                <template id="fsLinesRow"><?php $fsLine('__I__', []); ?></template><template id="fsEffectsRow"><?php $fsEffect('__I__', []); ?></template>
