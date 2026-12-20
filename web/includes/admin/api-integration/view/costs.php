<?php /*
   includes/admin/api-integration.php: AI pricing, the monthly limit and usage. Included in place; runs in the page's
   scope.
*/ ?>
<?php
    require_once __DIR__ . '/../../../classes/AIPlatformService.php';
    $aiSvc = AIPlatformService::getInstance();
    [$bLimit, $bUnit, $bWarn, $bPauseBg] = $aiSvc->budget();
    $bUsed = $aiSvc->budgetUsedFraction();
    $bFmt = fn($v) => $bUnit === 'usd' ? '$' . number_format((float)$v, 2) : number_format((float)$v) . ' ' . t('admin_api-integration.budget_unit_tokens');
    $bMonth = $aiSvc->monthUsage();
    // Usage trending from ai_usage_log (all AI features).
    $usage = ['month' => null, 'months' => [], 'features' => [], 'days' => []];
    try {
        $mStart = date('Y-m-01 00:00:00');
        $usage['month'] = $db->fetchOne("SELECT COUNT(*) calls, COALESCE(SUM(cost_usd),0) cost, COALESCE(SUM(input_tokens),0) tin, COALESCE(SUM(output_tokens),0) tout, COALESCE(SUM(web_searches),0) srch, SUM(outcome='budget_blocked') blocked FROM ai_usage_log WHERE ran_at >= :m", [':m' => $mStart]);
        $usage['months'] = $db->fetchAll("SELECT DATE_FORMAT(ran_at, '%Y-%m') ym, COUNT(*) calls, SUM(input_tokens) tin, SUM(output_tokens) tout, SUM(web_searches) srch, SUM(cost_usd) cost FROM ai_usage_log WHERE ran_at >= :s GROUP BY ym ORDER BY ym DESC", [':s' => date('Y-m-01 00:00:00', strtotime('-5 months', strtotime(date('Y-m-01'))))]);
        $usage['features'] = $db->fetchAll("SELECT feature, COUNT(*) calls, SUM(input_tokens) tin, SUM(output_tokens) tout, SUM(cost_usd) cost, MAX(estimated) est FROM ai_usage_log WHERE ran_at >= :m GROUP BY feature ORDER BY cost DESC, calls DESC LIMIT 25", [':m' => $mStart]);
        $usage['days'] = $db->fetchAll("SELECT DATE(ran_at) d, COUNT(*) calls, SUM(cost_usd) cost FROM ai_usage_log WHERE ran_at >= :s GROUP BY d ORDER BY d DESC", [':s' => date('Y-m-d 00:00:00', strtotime('-13 days'))]);
    } catch (Throwable $e) { error_log('AI usage load: ' . $e->getMessage()); }
    $mCost = (float)($usage['month']['cost'] ?? 0);
    $dayOfMonth = (int)date('j'); $daysInMonth = (int)date('t');
    $projected = $dayOfMonth > 0 ? $mCost / $dayOfMonth * $daysInMonth : $mCost;
    // One row per platform: the model it is billed as, the admin's rates, and
    // what this month's tokens would cost there (the cost estimator).
    $platformNames = [
        'openwebui' => t('admin_api-integration.openwebui'),
        'librechat' => t('admin_api-integration.librechat'),
        'custom'    => t('admin_api-integration.custom'),
        'anthropic' => 'Anthropic (Claude)',
        'openai'    => 'OpenAI (ChatGPT)',
    ];
    $mIn = (int)($usage['month']['tin'] ?? 0); $mOut = (int)($usage['month']['tout'] ?? 0);
    $mSearch = (int)($usage['month']['srch'] ?? 0); $mCalls = (int)($usage['month']['calls'] ?? 0);
    $rateRows = [];
    foreach (AIPlatformService::PLATFORMS as $plat) {
        $model = $aiSvc->platformBillingModel($plat);
        $prices = $aiSvc->prices($plat, $model);
        $est = AIPlatformService::costOf($mIn, $mOut, $mSearch, $prices);
        $rateRows[$plat] = [
            'model'     => $model,
            'list'      => AIPlatformService::listPrice($model),
            'prices'    => $prices,
            'est'       => $est,
            'projected' => $dayOfMonth > 0 ? $est / $dayOfMonth * $daysInMonth : $est,
            'per_call'  => $mCalls > 0 ? $est / $mCalls : 0.0,
        ];
    }
?>
<div class="card" id="ai-costs-card" style="margin-top:20px;">
    <h3 style="margin:0 0 6px;font-size:15px;font-weight:600;"><?php echo e(t('admin_api-integration.costs_heading')); ?></h3>
    <p style="color:#6b7280;font-size:13px;margin:0 0 14px;"><?php echo e(t('admin_api-integration.costs_intro')); ?></p>
    <?php if ($bLimit > 0 && $bUsed * 100 >= $bWarn): ?>
        <div class="alert <?php echo $bUsed >= 1 ? 'alert-danger' : 'alert-warning'; ?>" id="ai-budget-alert"><?php echo e(t($bUsed >= 1 ? 'admin_api-integration.budget_reached' : 'admin_api-integration.budget_warning', $bFmt($bMonth[$bUnit]), $bFmt($bLimit), AIPlatformService::budgetResetAt())); ?></div>
    <?php endif; ?>
    <form method="POST" action="admin.php?section=<?php echo e($section); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <div style="overflow-x:auto;margin-bottom:6px;">
            <table class="data-table" id="ai-rates-table" style="width:100%;font-size:12px;">
                <thead><tr>
                    <th><?php echo e(t('admin_api-integration.rates_col_platform')); ?></th>
                    <th><?php echo e(t('admin_api-integration.rates_col_model')); ?></th>
                    <th><?php echo e(t('admin_api-integration.price_input_label')); ?></th>
                    <th><?php echo e(t('admin_api-integration.price_output_label')); ?></th>
                    <th><?php echo e(t('admin_api-integration.price_search_label')); ?></th>
                    <th><?php echo e(t('admin_api-integration.rates_col_effective')); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($rateRows as $plat => $r): $pk = 'ai_platform_price_' . $plat . '_'; ?>
                    <tr data-platform="<?php echo e($plat); ?>">
                        <td style="white-space:nowrap;"><?php echo e($platformNames[$plat]); ?><?php if ($plat === $activePlatform): ?> <span class="badge badge-success"><?php echo e(t('admin_api-integration.rates_active')); ?></span><?php endif; ?></td>
                        <td>
                            <?php if (isset(AIPlatformService::COST_MODEL_KEYS[$plat])): $ck = AIPlatformService::COST_MODEL_KEYS[$plat]; ?>
                                <input type="text" name="cost_model[<?php echo e($plat); ?>]" id="<?php echo $plat === 'custom' ? 'custom_model_label' : 'cost_model_' . e($plat); ?>" class="form-control" style="min-width:170px;" value="<?php echo e($aiConfig[$ck] ?? ''); ?>" placeholder="<?php echo e($plat === 'custom' ? 'anthropic.claude-haiku-5-5' : ($r['model'] !== '' ? $r['model'] : 'claude-haiku-5-5')); ?>" aria-label="<?php echo e(t('admin_api-integration.rates_col_model') . ': ' . $platformNames[$plat]); ?>">
                            <?php else: ?>
                                <code><?php echo e($r['model']); ?></code>
                            <?php endif; ?>
                        </td>
                        <?php foreach (['input' => 0, 'output' => 1, 'search' => 2] as $kind => $idx):
                            $ph = $kind === 'search' ? ($plat === 'anthropic' ? number_format(AIPlatformService::ANTHROPIC_SEARCH_PER_1K, 2) : '0') : ($r['list'] ? number_format($r['list'][$idx], 2) : ''); ?>
                        <td><input type="text" inputmode="decimal" name="price[<?php echo e($plat); ?>][<?php echo $kind; ?>]" class="form-control" style="min-width:80px;" value="<?php echo e($aiConfig[$pk . $kind] ?? ''); ?>" placeholder="<?php echo e($ph); ?>" aria-label="<?php echo e($platformNames[$plat] . ' ' . t('admin_api-integration.price_' . $kind . '_label')); ?>"></td>
                        <?php endforeach; ?>
                        <td style="font-size:11px;color:#4b5563;white-space:nowrap;">$<?php echo e(number_format($r['prices'][0], 2)); ?> / $<?php echo e(number_format($r['prices'][1], 2)); ?><br><?php echo e(t('admin_api-integration.price_source_' . $r['prices'][3])); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="form-help" style="margin:0 0 14px;"><?php echo e(t('admin_api-integration.cost_model_help')); ?></div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;">
            <div class="form-group">
                <label for="budget_limit"><?php echo e(t('admin_api-integration.budget_label')); ?></label>
                <input type="text" inputmode="decimal" id="budget_limit" name="budget_limit" class="form-control" value="<?php echo e($aiConfig['ai_platform_budget_limit'] ?? ''); ?>" placeholder="<?php echo e(t('admin_api-integration.budget_none')); ?>">
            </div>
            <div class="form-group">
                <label for="budget_unit"><?php echo e(t('admin_api-integration.budget_unit_label')); ?></label>
                <select id="budget_unit" name="budget_unit" class="form-control">
                    <option value="usd" <?php echo $bUnit === 'usd' ? 'selected' : ''; ?>><?php echo e(t('admin_api-integration.budget_unit_usd')); ?></option>
                    <option value="tokens" <?php echo $bUnit === 'tokens' ? 'selected' : ''; ?>><?php echo e(t('admin_api-integration.budget_unit_tokens')); ?></option>
                </select>
            </div>
            <div class="form-group">
                <label for="budget_warn_pct"><?php echo e(t('admin_api-integration.budget_warn_label')); ?></label>
                <input type="number" min="1" max="100" id="budget_warn_pct" name="budget_warn_pct" class="form-control" value="<?php echo (int)$bWarn; ?>">
            </div>
        </div>
        <div class="form-group">
            <label class="checkbox-label"><input type="checkbox" name="budget_pause_background" value="1" <?php echo $bPauseBg ? 'checked' : ''; ?>> <span><?php echo e(t('admin_api-integration.budget_pause_background')); ?></span></label>
            <div class="form-help"><?php echo e(t('admin_api-integration.budget_help', AIPlatformService::budgetResetAt())); ?></div>
        </div>
        <button type="submit" name="update_ai_costs" class="btn btn-primary"><?php echo e(t('admin_api-integration.costs_save')); ?></button>
    </form>

    <h4 style="margin:22px 0 8px;font-size:14px;"><?php echo e(t('admin_api-integration.estimator_heading')); ?></h4>
    <?php if ($mCalls > 0): ?>
    <p style="font-size:13px;margin:0 0 10px;"><?php echo e(t('admin_api-integration.estimator_intro', number_format($mIn), number_format($mOut), $mSearch, $mCalls)); ?></p>
    <div style="overflow-x:auto;">
        <table class="data-table" id="ai-cost-estimator" style="width:100%;font-size:12px;">
            <thead><tr>
                <th><?php echo e(t('admin_api-integration.rates_col_platform')); ?></th>
                <th><?php echo e(t('admin_api-integration.rates_col_model')); ?></th>
                <th style="text-align:right;"><?php echo e(t('admin_api-integration.est_col_month')); ?></th>
                <th style="text-align:right;"><?php echo e(t('admin_api-integration.est_col_projected')); ?></th>
                <th style="text-align:right;"><?php echo e(t('admin_api-integration.est_col_per_call')); ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($rateRows as $plat => $r): ?>
                <tr data-platform="<?php echo e($plat); ?>"<?php if ($plat === $activePlatform): ?> style="font-weight:600;"<?php endif; ?>>
                    <td><?php echo e($platformNames[$plat]); ?></td>
                    <td><code><?php echo e($r['model'] !== '' ? $r['model'] : '-'); ?></code></td>
                    <?php if ($r['prices'][3] === 'none'): ?>
                    <td colspan="3" style="text-align:right;color:#9ca3af;"><?php echo e(t('admin_api-integration.est_no_rates')); ?></td>
                    <?php else: ?>
                    <td style="text-align:right;">$<?php echo e(number_format($r['est'], 2)); ?></td>
                    <td style="text-align:right;">$<?php echo e(number_format($r['projected'], 2)); ?></td>
                    <td style="text-align:right;">$<?php echo e(number_format($r['per_call'], 4)); ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <p style="font-size:13px;color:#9ca3af;margin:0;" id="ai-cost-estimator-empty"><?php echo e(t('admin_api-integration.est_none')); ?></p>
    <?php endif; ?>

    <h4 style="margin:22px 0 8px;font-size:14px;"><?php echo e(t('admin_api-integration.usage_heading')); ?></h4>
    <p id="ai-usage-summary" style="font-size:13px;margin:0 0 10px;"><?php echo e(t('admin_api-integration.usage_summary', '$' . number_format($mCost, 2), (int)($usage['month']['calls'] ?? 0), '$' . number_format($projected, 2))); ?><?php if ($bLimit > 0): ?> <?php echo e(t('admin_api-integration.usage_vs_budget', $bFmt($bMonth[$bUnit]), $bFmt($bLimit), (int)round(100 * $bUsed), AIPlatformService::budgetResetAt())); ?><?php endif; ?><?php if ((int)($usage['month']['blocked'] ?? 0) > 0): ?> <?php echo e(t('admin_api-integration.usage_blocked', (int)$usage['month']['blocked'])); ?><?php endif; ?></p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;">
        <div style="overflow-x:auto;">
            <table class="data-table" id="ai-usage-features" style="width:100%;font-size:12px;">
                <thead><tr><th><?php echo e(t('admin_api-integration.usage_col_feature')); ?></th><th style="text-align:right;"><?php echo e(t('admin_api-integration.usage_col_calls')); ?></th><th style="text-align:right;"><?php echo e(t('admin_api-integration.usage_col_tokens')); ?></th><th style="text-align:right;"><?php echo e(t('admin_api-integration.usage_col_cost')); ?></th></tr></thead>
                <tbody>
                <?php foreach ($usage['features'] as $f): ?>
                    <tr><td><code><?php echo e($f['feature']); ?></code><?php if ((int)$f['est']): ?> <span title="<?php echo e(t('admin_api-integration.usage_estimated')); ?>">*</span><?php endif; ?></td><td style="text-align:right;"><?php echo number_format((int)$f['calls']); ?></td><td style="text-align:right;"><?php echo number_format((int)$f['tin'] + (int)$f['tout']); ?></td><td style="text-align:right;">$<?php echo number_format((float)$f['cost'], 4); ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$usage['features']): ?><tr><td colspan="4" style="color:#9ca3af;"><?php echo e(t('admin_api-integration.usage_none')); ?></td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <div style="overflow-x:auto;">
            <table class="data-table" id="ai-usage-months" style="width:100%;font-size:12px;">
                <thead><tr><th><?php echo e(t('admin_api-integration.usage_col_month')); ?></th><th style="text-align:right;"><?php echo e(t('admin_api-integration.usage_col_calls')); ?></th><th style="text-align:right;"><?php echo e(t('admin_api-integration.usage_col_in')); ?></th><th style="text-align:right;"><?php echo e(t('admin_api-integration.usage_col_out')); ?></th><th style="text-align:right;"><?php echo e(t('admin_api-integration.usage_col_cost')); ?></th></tr></thead>
                <tbody>
                <?php foreach ($usage['months'] as $m): ?>
                    <tr><td><?php echo e($m['ym']); ?></td><td style="text-align:right;"><?php echo number_format((int)$m['calls']); ?></td><td style="text-align:right;"><?php echo number_format((int)$m['tin']); ?></td><td style="text-align:right;"><?php echo number_format((int)$m['tout']); ?></td><td style="text-align:right;">$<?php echo number_format((float)$m['cost'], 2); ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$usage['months']): ?><tr><td colspan="5" style="color:#9ca3af;"><?php echo e(t('admin_api-integration.usage_none')); ?></td></tr><?php endif; ?>
                </tbody>
            </table>
            <table class="data-table" id="ai-usage-days" style="width:100%;font-size:12px;margin-top:12px;">
                <thead><tr><th><?php echo e(t('admin_api-integration.usage_col_day')); ?></th><th style="text-align:right;"><?php echo e(t('admin_api-integration.usage_col_calls')); ?></th><th style="text-align:right;"><?php echo e(t('admin_api-integration.usage_col_cost')); ?></th></tr></thead>
                <tbody>
                <?php foreach ($usage['days'] as $d): ?>
                    <tr><td><?php echo e($d['d']); ?></td><td style="text-align:right;"><?php echo number_format((int)$d['calls']); ?></td><td style="text-align:right;">$<?php echo number_format((float)$d['cost'], 4); ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <p style="color:#6b7280;font-size:12px;margin-top:8px;"><?php echo e(t('admin_api-integration.usage_footnote')); ?></p>
</div>

<?php if ($activePlatform !== 'disabled'): ?>
<div class="card" style="margin-top:20px;">
    <h3 style="margin:0 0 12px;font-size:15px;font-weight:600;"><?php echo e(t('admin_ai-platform.test_connection')); ?></h3>
    <p style="color:#6b7280;font-size:13px;margin-bottom:12px;"><?php echo e(t('admin_ai-platform.test_connection_desc')); ?></p>
    <div style="display:flex;gap:12px;flex-wrap:wrap;">
        <form method="POST" action="admin.php?section=<?php echo e($section); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <button type="submit" name="test_ai_connection" class="btn" style="background:#6b7280;border-color:#6b7280;color:#fff;"><?php echo e(t('admin_ai-platform.test_active_platform')); ?></button>
        </form>
        <form method="POST" action="admin.php?section=<?php echo e($section); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <button type="submit" name="test_fair_analysis" class="btn btn-primary"><?php echo e(t('admin_ai-platform.test_fair')); ?></button>
        </form>
    </div>
    <p style="color:#6b7280;font-size:12px;margin-top:10px;"><?php echo e(t('admin_ai-platform.test_fair_desc')); ?></p>
</div>
<?php endif; ?>

<style nonce="<?php echo cspNonce(); ?>">
.api-choice {
    display: flex;
    flex-direction: column;
    flex: 1;
    min-width: 140px;
    padding: 14px 18px;
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    cursor: pointer;
    transition: border-color 0.15s, background 0.15s;
}
.api-choice:hover {
    border-color: #9ca3af;
}
.api-choice input[type="radio"] {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
}
.api-choice-active {
    border-color: var(--theme-button-color, #3b82f6);
    background: rgba(53, 160, 163, 0.06);
}
.api-choice-label {
    font-size: 14px;
    font-weight: 600;
    color: #333;
}
.api-choice-desc {
    font-size: 12px;
    color: #6b7280;
    margin-top: 2px;
}
</style>
