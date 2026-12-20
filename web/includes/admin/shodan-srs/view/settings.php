<?php /*
   includes/admin/shodan-srs.php: Settings sub-tab: API key, enable, scoring method and schedule. Included in place;
   runs in the page's scope.
*/ ?>
<div id="shodanSection_settings"<?php echo $shodanSubTab !== 'settings' ? ' style="display: none;"' : ''; ?>>
<div class="card">
    <h3><?php echo e(t('admin_shodan-srs.settings_heading')); ?></h3>
    <form method="POST" action="admin.php?section=srs&amp;srs_tab=shodan">
        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="shodan_enabled" value="1" <?php echo ($shodanConfig['enabled'] ?? '0') === '1' ? 'checked' : ''; ?>>
                <span><?php echo e(t('admin_shodan-srs.enable_label')); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_shodan-srs.enable_help')); ?></div>
        </div>
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="shodan_use_cron" value="1" <?php echo ($shodanConfig['use_cron'] ?? '0') === '1' ? 'checked' : ''; ?>>
                <span><?php echo e(t('admin_shodan-srs.use_cron_label')); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_shodan-srs.use_cron_help')); ?></div>
            <div id="shodan_cron_setup" style="<?php echo ($shodanConfig['use_cron'] ?? '0') === '1' ? '' : 'display: none;'; ?> margin-top: 10px; padding: 12px 16px; background: #f0f4ff; border: 1px solid #c7d2fe; border-radius: 6px;">
                <div style="font-weight: 600; font-size: 13px; color: #374151; margin-bottom: 6px;"><?php echo e(t('admin_shodan-srs.cron_required_heading')); ?></div>
                <p style="font-size: 12px; color: #6b7280; margin: 0 0 8px 0;"><?php echo e(t('admin_shodan-srs.cron_required_intro')); ?></p>
                <div style="background: #1e1e1e; color: #d4d4d4; padding: 8px 12px; border-radius: 4px; font-family: monospace; font-size: 11px; overflow-x: auto;">* * * * * /usr/bin/php <?php echo e($_appRoot); ?>/cron/rescore-queue.php >> /var/log/tprm/rescore-queue.log 2>&1</div>
                <p style="font-size: 11px; color: #9ca3af; margin: 6px 0 0 0;"><?php echo e(t('admin_shodan-srs.cron_required_note')); ?></p>
            </div>
        </div>
        <script nonce="<?php echo cspNonce(); ?>">
        document.querySelector('input[name="shodan_use_cron"]').addEventListener('change', function() {
            document.getElementById('shodan_cron_setup').style.display = this.checked ? '' : 'none';
        });
        </script>
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="shodan_on_demand_scan" value="1" <?php echo ($shodanConfig['on_demand_scan'] ?? '0') === '1' ? 'checked' : ''; ?>>
                <span><?php echo e(t('admin_shodan-srs.on_demand_label')); ?></span>
            </label>
            <div class="form-help"><?php echo e(t('admin_shodan-srs.on_demand_help')); ?></div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="shodan_api_key"><?php echo e(t('admin_shodan-srs.api_key_label')); ?></label>
                <input type="password" id="shodan_api_key" name="shodan_api_key" class="form-control" placeholder="<?php echo !empty($shodanConfig['api_key']) ? '••••••••••••••••' : e(t('admin_shodan-srs.api_key_placeholder')); ?>">
                <div class="form-help"><?php echo t('admin_shodan-srs.api_key_help'); ?></div>
            </div>
            <div class="form-group">
                <label for="shodan_display_name"><?php echo e(t('admin_shodan-srs.display_name_label')); ?></label>
                <input type="text" id="shodan_display_name" name="shodan_display_name" class="form-control" value="<?php echo e($shodanConfig['display_name'] ?? 'Shodan'); ?>" placeholder="Shodan" maxlength="50">
                <div class="form-help"><?php echo e(t('admin_shodan-srs.display_name_help')); ?></div>
            </div>
        </div>

        <h4 style="margin-top: 30px; margin-bottom: 15px; padding-top: 20px; border-top: 1px solid #e5e7eb;"><?php echo e(t('admin_shodan-srs.subdomain_scanning_heading')); ?></h4>
        <div class="form-row">
            <div class="form-group">
                <label for="shodan_max_subdomains"><?php echo e(t('admin_shodan-srs.max_subdomains_label')); ?></label>
                <input type="number" id="shodan_max_subdomains" name="shodan_max_subdomains" class="form-control" value="<?php echo e($shodanConfig['max_subdomains'] ?? '20'); ?>" min="1" max="1000">
                <div class="form-help"><?php echo e(t('admin_shodan-srs.max_subdomains_help')); ?></div>
            </div>
            <div class="form-group">
                <label><?php echo e(t('admin_shodan-srs.subdomain_selection_label')); ?></label>
                <label class="checkbox-label" style="margin-top: 8px;">
                    <input type="checkbox" name="shodan_randomize_subdomains" value="1" <?php echo ($shodanConfig['randomize_subdomains'] ?? '0') === '1' ? 'checked' : ''; ?>>
                    <span><?php echo e(t('admin_shodan-srs.randomize_subdomains_label')); ?></span>
                </label>
                <div class="form-help"><?php echo e(t('admin_shodan-srs.randomize_subdomains_help')); ?></div>
            </div>
        </div>
        <div class="form-group" style="margin-top: 15px;">
            <label for="shodan_excluded_domains"><?php echo e(t('admin_shodan-srs.excluded_domains_label')); ?></label>
            <textarea id="shodan_excluded_domains" name="shodan_excluded_domains" class="form-control" rows="4" placeholder="dev.example.com&#10;staging.example.com&#10;internal.example.com" style="font-family: monospace; font-size: 13px;"><?php echo e($shodanConfig['excluded_domains'] ?? ''); ?></textarea>
            <div class="form-help"><?php echo e(t('admin_shodan-srs.excluded_domains_help')); ?></div>
        </div>

        <h4 style="margin-top: 30px; margin-bottom: 15px; padding-top: 20px; border-top: 1px solid #e5e7eb;"><?php echo e(t('admin_shodan-srs.cve_filtering_heading')); ?></h4>
        <div class="form-group">
            <label for="shodan_min_cve_year"><?php echo e(t('admin_shodan-srs.min_cve_year_label')); ?></label>
            <input type="number" id="shodan_min_cve_year" name="shodan_min_cve_year" class="form-control" value="<?php echo e($shodanConfig['min_cve_year'] ?? '0'); ?>" min="0" max="2099" placeholder="<?php echo e(t('admin_shodan-srs.min_cve_year_placeholder_prefix')); ?><?php echo date('Y') - 5; ?><?php echo e(t('admin_shodan-srs.min_cve_year_placeholder_suffix')); ?>" style="max-width: 200px;">
            <div class="form-help"><?php echo e(t('admin_shodan-srs.min_cve_year_help_prefix')); ?><?php echo date('Y') - 5; ?><?php echo e(t('admin_shodan-srs.min_cve_year_help_suffix')); ?></div>
        </div>

        <h4 style="margin-top: 30px; margin-bottom: 15px; padding-top: 20px; border-top: 1px solid #e5e7eb;"><?php echo e(t('admin_shodan-srs.data_freshness_heading')); ?></h4>
        <div class="form-group">
            <label for="shodan_banner_max_age"><?php echo e(t('admin_shodan-srs.banner_max_age_label')); ?></label>
            <input type="number" id="shodan_banner_max_age" name="shodan_banner_max_age" class="form-control" value="<?php echo e($shodanConfig['banner_max_age'] ?? '7'); ?>" min="0" max="365" style="max-width: 200px;">
            <div class="form-help"><?php echo e(t('admin_shodan-srs.banner_max_age_help')); ?></div>
        </div>
        <div class="form-group">
            <label for="shodan_rescan_cooldown_hours"><?php echo e(t('admin_shodan-srs.rescan_cooldown_label')); ?></label>
            <input type="number" id="shodan_rescan_cooldown_hours" name="shodan_rescan_cooldown_hours" class="form-control" value="<?php echo e($shodanConfig['rescan_cooldown_hours'] ?? '24'); ?>" min="0" max="720" style="max-width: 200px;">
            <div class="form-help"><?php echo e(t('admin_shodan-srs.rescan_cooldown_help')); ?></div>
        </div>

        <h4 style="margin-top: 30px; margin-bottom: 15px; padding-top: 20px; border-top: 1px solid #e5e7eb;">Scan Accuracy</h4>
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="shodan_verify_open_ports" value="1" <?php echo ($shodanConfig['verify_open_ports'] ?? '1') === '1' ? 'checked' : ''; ?>>
                <span>Actively verify open ports (TCP connect)</span>
            </label>
            <div class="form-help">Confirms each Shodan-reported port with a real TCP connection and drops any that are actually filtered/closed, removing false-positive "exposed port" findings. Requires outbound TCP egress from this server. Leave enabled unless this deployment cannot make outbound connections.</div>
        </div>
        <div class="form-group">
            <label class="checkbox-label">
                <input type="checkbox" name="shodan_verify_attribution" value="1" <?php echo ($shodanConfig['verify_attribution'] ?? '1') === '1' ? 'checked' : ''; ?>>
                <span>Cross-check host attribution against live DNS</span>
            </label>
            <div class="form-help">Drops findings on IPs that Shodan attributes to a host but that live authoritative DNS no longer resolves to (stale/cached attributions), reducing misattributed findings.</div>
        </div>

        <h4 style="margin-top: 30px; margin-bottom: 15px; padding-top: 20px; border-top: 1px solid #e5e7eb;"><?php echo e(t('admin_shodan-srs.grade_scoring_heading')); ?></h4>
        <div class="form-row">
            <div class="form-group">
                <label for="shodan_scoring_method"><?php echo e(t('admin_shodan-srs.scoring_method_label')); ?></label>
                <select id="shodan_scoring_method" name="shodan_scoring_method" class="form-control" data-action="toggleShodanScoringMethod">
                    <option value="range" <?php echo ($shodanConfig['scoring_method'] ?? 'range') === 'range' ? 'selected' : ''; ?>><?php echo e(t('admin_shodan-srs.scoring_method_range_option')); ?></option>
                    <option value="percentage" <?php echo ($shodanConfig['scoring_method'] ?? 'range') === 'percentage' ? 'selected' : ''; ?>><?php echo e(t('admin_shodan-srs.scoring_method_percentage_option')); ?></option>
                </select>
                <div class="form-help" id="shodan_scoring_method_help"><?php echo ($shodanConfig['scoring_method'] ?? 'range') === 'percentage' ? e(t('admin_shodan-srs.scoring_help_percentage')) : e(t('admin_shodan-srs.scoring_help_range')); ?></div>
            </div>
            <div class="form-group" id="shodan_max_score_group" style="<?php echo ($shodanConfig['scoring_method'] ?? 'range') === 'percentage' ? '' : 'display: none;'; ?>">
                <label for="shodan_max_score"><?php echo e(t('admin_shodan-srs.max_score_label')); ?></label>
                <input type="number" id="shodan_max_score" name="shodan_max_score" class="form-control" value="<?php echo e($shodanConfig['max_score'] ?? '100'); ?>" min="1" max="10000">
                <div class="form-help"><?php echo e(t('admin_shodan-srs.max_score_help')); ?></div>
            </div>
        </div>

        <div id="shodan_grade_thresholds_label" style="font-weight: 500; margin-bottom: 10px; color: #374151;">
            <?php echo ($shodanConfig['scoring_method'] ?? 'range') === 'percentage' ? e(t('admin_shodan-srs.thresholds_label_percentage')) : e(t('admin_shodan-srs.thresholds_label_score')); ?>
        </div>
        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
            <div class="form-group">
                <label for="shodan_grade_a_min" id="shodan_grade_a_label"><?php echo e(t('admin_shodan-srs.grade_prefix')); ?>A<?php echo ($shodanConfig['scoring_method'] ?? 'range') === 'percentage' ? e(t('admin_shodan-srs.grade_minimum_pct_suffix')) : e(t('admin_shodan-srs.grade_minimum_score_suffix')); ?></label>
                <input type="number" id="shodan_grade_a_min" name="shodan_grade_a_min" class="form-control" value="<?php echo e($shodanConfig['grade_a_min'] ?? '90'); ?>" min="0" placeholder="90">
            </div>
            <div class="form-group">
                <label for="shodan_grade_b_min" id="shodan_grade_b_label"><?php echo e(t('admin_shodan-srs.grade_prefix')); ?>B<?php echo ($shodanConfig['scoring_method'] ?? 'range') === 'percentage' ? e(t('admin_shodan-srs.grade_minimum_pct_suffix')) : e(t('admin_shodan-srs.grade_minimum_score_suffix')); ?></label>
                <input type="number" id="shodan_grade_b_min" name="shodan_grade_b_min" class="form-control" value="<?php echo e($shodanConfig['grade_b_min'] ?? '75'); ?>" min="0" placeholder="75">
            </div>
            <div class="form-group">
                <label for="shodan_grade_c_min" id="shodan_grade_c_label"><?php echo e(t('admin_shodan-srs.grade_prefix')); ?>C<?php echo ($shodanConfig['scoring_method'] ?? 'range') === 'percentage' ? e(t('admin_shodan-srs.grade_minimum_pct_suffix')) : e(t('admin_shodan-srs.grade_minimum_score_suffix')); ?></label>
                <input type="number" id="shodan_grade_c_min" name="shodan_grade_c_min" class="form-control" value="<?php echo e($shodanConfig['grade_c_min'] ?? '60'); ?>" min="0" placeholder="60">
            </div>
            <div class="form-group">
                <label for="shodan_grade_d_min" id="shodan_grade_d_label"><?php echo e(t('admin_shodan-srs.grade_prefix')); ?>D<?php echo ($shodanConfig['scoring_method'] ?? 'range') === 'percentage' ? e(t('admin_shodan-srs.grade_minimum_pct_suffix')) : e(t('admin_shodan-srs.grade_minimum_score_suffix')); ?></label>
                <input type="number" id="shodan_grade_d_min" name="shodan_grade_d_min" class="form-control" value="<?php echo e($shodanConfig['grade_d_min'] ?? '40'); ?>" min="0" placeholder="40">
            </div>
        </div>
        <div class="form-help" id="shodan_grade_f_help" style="margin-top: 5px; color: #666;"><?php echo e(t('admin_shodan-srs.grade_f_prefix')); ?><?php echo e($shodanConfig['grade_d_min'] ?? '40'); ?><?php echo e(t('admin_shodan-srs.grade_f_suffix')); ?></div>

        <div style="display: flex; gap: 10px; margin-top: 20px;">
            <button type="submit" name="update_shodan" class="btn btn-primary"><?php echo e(t('admin_shodan-srs.save_config_button')); ?></button>
            <button type="submit" name="test_shodan_connection" class="btn btn-secondary"><?php echo e(t('admin_shodan-srs.test_connection_button')); ?></button>
        </div>
    </form>
</div>

<script nonce="<?php echo cspNonce(); ?>">
function toggleShodanScoringMethod() {
    const method = document.getElementById('shodan_scoring_method').value;
    const maxScoreGroup = document.getElementById('shodan_max_score_group');
    const isPercentage = method === 'percentage';

    maxScoreGroup.style.display = isPercentage ? '' : 'none';

    const methodHelp = document.getElementById('shodan_scoring_method_help');
    if (methodHelp) {
        methodHelp.textContent = isPercentage
            ? <?php echo json_encode(t('admin_shodan-srs.scoring_help_percentage')); ?>
            : <?php echo json_encode(t('admin_shodan-srs.scoring_help_range')); ?>;
    }

    const thresholdsLabel = document.getElementById('shodan_grade_thresholds_label');
    if (thresholdsLabel) {
        thresholdsLabel.textContent = isPercentage ? <?php echo json_encode(t('admin_shodan-srs.thresholds_label_percentage')); ?> : <?php echo json_encode(t('admin_shodan-srs.thresholds_label_score')); ?>;
    }

    const gradeDefaults = { a: 90, b: 75, c: 60, d: 40 };

    ['a', 'b', 'c', 'd'].forEach(grade => {
        const label = document.getElementById('shodan_grade_' + grade + '_label');
        const input = document.getElementById('shodan_grade_' + grade + '_min');

        if (label) {
            label.textContent = isPercentage
                ? <?php echo json_encode(t('admin_shodan-srs.grade_prefix')); ?> + grade.toUpperCase() + <?php echo json_encode(t('admin_shodan-srs.grade_minimum_pct_suffix')); ?>
                : <?php echo json_encode(t('admin_shodan-srs.grade_prefix')); ?> + grade.toUpperCase() + <?php echo json_encode(t('admin_shodan-srs.grade_minimum_score_suffix')); ?>;
        }
        if (input) {
            input.placeholder = gradeDefaults[grade];
        }
    });

    const fHelp = document.getElementById('shodan_grade_f_help');
    const dMinInput = document.getElementById('shodan_grade_d_min');
    if (fHelp && dMinInput) {
        const dMin = dMinInput.value || '40';
        fHelp.textContent = <?php echo json_encode(t('admin_shodan-srs.grade_f_prefix')); ?> + dMin + (isPercentage ? '% ' : ' ') + <?php echo json_encode(t('admin_shodan-srs.grade_f_suffix_js')); ?>;
    }
}

document.getElementById('shodan_grade_d_min')?.addEventListener('input', function() {
    const method = document.getElementById('shodan_scoring_method').value;
    const isPercentage = method === 'percentage';
    const fHelp = document.getElementById('shodan_grade_f_help');
    if (fHelp) {
        const dMin = this.value || '40';
        fHelp.textContent = <?php echo json_encode(t('admin_shodan-srs.grade_f_prefix')); ?> + dMin + (isPercentage ? '% ' : ' ') + <?php echo json_encode(t('admin_shodan-srs.grade_f_suffix_js')); ?>;
    }
});
</script>
</div><!-- end shodanSection_settings -->
