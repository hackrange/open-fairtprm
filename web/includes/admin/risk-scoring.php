<?php
if (!defined('ADMIN_DISPATCH')) { http_response_code(403); exit('Forbidden'); }
/**
 * Admin Section: Risk Scoring Configuration
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Configures risk band thresholds, labels, colors, and axis display names for
 * the GRC risk register and FairScore heatmap. Admin-only. Single-tenant.
 *
 * Available variables from admin.php:
 *   $db, $auth, $security, $config, $user, $theme, $session, $acl,
 *   $section, $isAdmin, $error, $success, $csrfToken
 */

// Valid config keys — strict whitelists, nothing outside these lists is ever written.
const MATURITY_CONFIG_KEYS = [
    'maturity_model_enabled',
    'maturity_level_count',
    'maturity_label_1', 'maturity_label_2', 'maturity_label_3',
    'maturity_label_4', 'maturity_label_5',
];

const RISK_CONFIG_KEYS = [
    'risk_threshold_critical', 'risk_threshold_high', 'risk_threshold_medium',
    'risk_label_critical', 'risk_label_high', 'risk_label_medium', 'risk_label_low',
    'risk_color_critical', 'risk_color_high', 'risk_color_medium', 'risk_color_low',
    'risk_likelihood_rare', 'risk_likelihood_unlikely', 'risk_likelihood_possible',
    'risk_likelihood_likely', 'risk_likelihood_almost_certain',
    'risk_impact_insignificant', 'risk_impact_minor', 'risk_impact_moderate',
    'risk_impact_major', 'risk_impact_catastrophic',
    'risk_category_strategic', 'risk_category_operational', 'risk_category_financial',
    'risk_category_compliance', 'risk_category_reputational', 'risk_category_technology',
    'risk_category_third_party',
];

// ============================================================================
// POST Handler: reset_maturity_config — delete all maturity_* rows
// ============================================================================
require __DIR__ . '/risk-scoring/actions.php';

// ============================================================================
// Load current config for rendering
// ============================================================================
$rc = getRiskConfig();
$mc = getMaturityConfig();

$bandKeys = ['critical', 'high', 'medium', 'low'];
$thresholdDefaults = ['critical' => 20, 'high' => 12, 'medium' => 6];

// Likelihood in ascending order for the form (matches the 1-5 scale)
$likelihoodKeys = ['rare', 'unlikely', 'possible', 'likely', 'almost_certain'];
$impactKeys     = ['insignificant', 'minor', 'moderate', 'major', 'catastrophic'];
$categoryKeys   = ['strategic', 'operational', 'financial', 'compliance', 'reputational', 'technology', 'third_party'];
?>

<?php if (isset($_GET['reset'])): ?>
<div class="alert alert-success" style="margin-bottom:20px;">Risk scoring settings reset to defaults.</div>
<?php endif; ?>
<?php if (isset($_GET['maturity_reset'])): ?>
<div class="alert alert-success" style="margin-bottom:20px;">Maturity model settings reset to defaults.</div>
<?php endif; ?>

<div class="page-header" style="margin-bottom:24px;">
    <h1 class="page-title">Risk Scoring</h1>
    <p style="color:#6b7280;font-size:14px;margin:4px 0 0;">Customize risk band thresholds, labels, colors, and axis definitions for the risk register and heatmap.</p>
</div>

<form method="POST" action="admin.php?section=risk-scoring" id="riskScoringForm">
<input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

<!-- =========================================================
     Section 1: Risk Bands
     ========================================================= -->
<div class="card" style="margin-bottom:24px;">
    <h2 style="font-size:15px;font-weight:600;color:#111;margin:0 0 6px;">Risk Bands</h2>
    <p style="font-size:13px;color:#6b7280;margin:0 0 20px;">A risk score is Likelihood × Impact (range 1–25). Scores at or above a threshold are assigned that band. Thresholds must be in descending order.</p>

    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="font-size:11px;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:0.5px;">
                <th style="padding:8px 12px;text-align:left;border-bottom:2px solid #e5e7eb;">Band</th>
                <th style="padding:8px 12px;text-align:left;border-bottom:2px solid #e5e7eb;">Label</th>
                <th style="padding:8px 12px;text-align:left;border-bottom:2px solid #e5e7eb;">Score Threshold (≥)</th>
                <th style="padding:8px 12px;text-align:left;border-bottom:2px solid #e5e7eb;">Color</th>
                <th style="padding:8px 12px;text-align:left;border-bottom:2px solid #e5e7eb;">Preview</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach (['critical','high','medium'] as $band): ?>
        <tr style="border-bottom:1px solid #f3f4f6;">
            <td style="padding:12px;font-size:13px;color:#6b7280;font-weight:500;text-transform:capitalize;"><?php echo ucfirst($band); ?></td>
            <td style="padding:12px;">
                <input type="text" name="risk_label_<?php echo e($band); ?>"
                       value="<?php echo e($rc['labels'][$band]); ?>"
                       maxlength="60" required
                       style="width:140px;padding:6px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
            </td>
            <td style="padding:12px;">
                <input type="number" name="risk_threshold_<?php echo e($band); ?>"
                       value="<?php echo e($rc['thresholds'][$band]); ?>"
                       min="1" max="25" required
                       style="width:80px;padding:6px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
            </td>
            <td style="padding:12px;">
                <div style="display:flex;gap:8px;align-items:center;">
                    <input type="color" id="color_picker_<?php echo e($band); ?>"
                           name="risk_color_<?php echo e($band); ?>"
                           value="<?php echo e($rc['colors'][$band]); ?>"
                           style="width:50px;height:36px;border:2px solid #ddd;border-radius:4px;cursor:pointer;padding:2px;">
                    <input type="text" id="color_text_<?php echo e($band); ?>"
                           value="<?php echo e($rc['colors'][$band]); ?>"
                           maxlength="7" readonly
                           style="width:90px;padding:6px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                </div>
            </td>
            <td style="padding:12px;">
                <span id="preview_<?php echo e($band); ?>"
                      style="display:inline-block;padding:4px 14px;border-radius:6px;font-weight:700;font-size:13px;color:#fff;background:<?php echo e($rc['colors'][$band]); ?>;">
                    <?php echo e($rc['labels'][$band]); ?>
                </span>
            </td>
        </tr>
        <?php endforeach; ?>
        <!-- Low band: label + color only (no threshold — it's the catch-all) -->
        <tr>
            <td style="padding:12px;font-size:13px;color:#6b7280;font-weight:500;">Low</td>
            <td style="padding:12px;">
                <input type="text" name="risk_label_low"
                       value="<?php echo e($rc['labels']['low']); ?>"
                       maxlength="60" required
                       style="width:140px;padding:6px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
            </td>
            <td style="padding:12px;font-size:13px;color:#6b7280;">&lt; medium threshold</td>
            <td style="padding:12px;">
                <div style="display:flex;gap:8px;align-items:center;">
                    <input type="color" id="color_picker_low"
                           name="risk_color_low"
                           value="<?php echo e($rc['colors']['low']); ?>"
                           style="width:50px;height:36px;border:2px solid #ddd;border-radius:4px;cursor:pointer;padding:2px;">
                    <input type="text" id="color_text_low"
                           value="<?php echo e($rc['colors']['low']); ?>"
                           maxlength="7" readonly
                           style="width:90px;padding:6px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                </div>
            </td>
            <td style="padding:12px;">
                <span id="preview_low"
                      style="display:inline-block;padding:4px 14px;border-radius:6px;font-weight:700;font-size:13px;color:#fff;background:<?php echo e($rc['colors']['low']); ?>;">
                    <?php echo e($rc['labels']['low']); ?>
                </span>
            </td>
        </tr>
        </tbody>
    </table>
</div>

<!-- =========================================================
     Section 2: Likelihood Definitions
     ========================================================= -->
<div class="card" style="margin-bottom:24px;">
    <h2 style="font-size:15px;font-weight:600;color:#111;margin:0 0 6px;">Likelihood Definitions</h2>
    <p style="font-size:13px;color:#6b7280;margin:0 0 20px;">Display labels for the five likelihood levels (ascending: 1=lowest, 5=highest). Internal keys are fixed.</p>
    <div style="display:grid;grid-template-columns:120px 1fr;gap:10px;align-items:center;max-width:480px;">
    <?php foreach ($likelihoodKeys as $idx => $key): ?>
        <label style="font-size:13px;color:#374151;">Level <?php echo $idx + 1; ?> <span style="color:#9ca3af;font-size:11px;">(<?php echo e($key); ?>)</span></label>
        <input type="text" name="risk_likelihood_<?php echo e($key); ?>"
               value="<?php echo e($rc['likelihood_labels'][$key]); ?>"
               maxlength="60" required
               style="padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
    <?php endforeach; ?>
    </div>
</div>

<!-- =========================================================
     Section 3: Consequence / Impact Definitions
     ========================================================= -->
<div class="card" style="margin-bottom:24px;">
    <h2 style="font-size:15px;font-weight:600;color:#111;margin:0 0 6px;">Consequence / Impact Definitions</h2>
    <p style="font-size:13px;color:#6b7280;margin:0 0 20px;">Display labels for the five impact levels (ascending: 1=lowest, 5=highest). Internal keys are fixed.</p>
    <div style="display:grid;grid-template-columns:120px 1fr;gap:10px;align-items:center;max-width:480px;">
    <?php foreach ($impactKeys as $idx => $key): ?>
        <label style="font-size:13px;color:#374151;">Level <?php echo $idx + 1; ?> <span style="color:#9ca3af;font-size:11px;">(<?php echo e($key); ?>)</span></label>
        <input type="text" name="risk_impact_<?php echo e($key); ?>"
               value="<?php echo e($rc['impact_labels'][$key]); ?>"
               maxlength="60" required
               style="padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
    <?php endforeach; ?>
    </div>
</div>

<!-- =========================================================
     Section 4: Risk Category Names
     ========================================================= -->
<div class="card" style="margin-bottom:24px;">
    <h2 style="font-size:15px;font-weight:600;color:#111;margin:0 0 6px;">Risk Category Names</h2>
    <p style="font-size:13px;color:#6b7280;margin:0 0 20px;">Display names for each risk category. Internal keys are fixed.</p>
    <div style="display:grid;grid-template-columns:140px 1fr;gap:10px;align-items:center;max-width:480px;">
    <?php foreach ($categoryKeys as $key): ?>
        <label style="font-size:13px;color:#374151;"><span style="color:#9ca3af;font-size:11px;"><?php echo e($key); ?></span></label>
        <input type="text" name="risk_category_<?php echo e($key); ?>"
               value="<?php echo e($rc['category_labels'][$key]); ?>"
               maxlength="60" required
               style="padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
    <?php endforeach; ?>
    </div>
</div>

<div style="display:flex;gap:12px;align-items:center;margin-bottom:40px;">
    <button type="submit" name="save_risk_config" class="btn btn-primary">Save Settings</button>
    <button type="button" id="resetBtn" class="btn btn-outline" style="color:#991b1b;border-color:#fca5a5;">Reset to Defaults</button>
</div>
</form>

<!-- Reset form (separate POST to avoid CSRF confusion) -->
<form method="POST" action="admin.php?section=risk-scoring" id="resetForm" style="display:none;">
    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
    <input type="hidden" name="reset_risk_config" value="1">
</form>

<!-- ===================================================================== -->
<!-- Maturity Model Configuration                                           -->
<!-- ===================================================================== -->
<h2 style="font-size:18px;font-weight:700;color:#111;margin:40px 0 4px;">Maturity Model</h2>
<p style="font-size:13px;color:#6b7280;margin:0 0 20px;">
    Configure the maturity scale used throughout FairScore assessments. The default
    4-level scale (Initial, Developing, Defined, Managed) requires no changes. Enable
    this section only when your organization uses a different framework vocabulary, such
    as SSE-CMM (5 levels).
</p>

<form method="POST" action="admin.php?section=risk-scoring" id="maturityForm">
    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

<div class="card" style="margin-bottom:24px;">
    <h2 style="font-size:15px;font-weight:600;color:#111;margin:0 0 16px;">Maturity Model Settings</h2>

    <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;padding:14px;background:#f9fafb;border-radius:8px;border:1px solid #e5e7eb;">
        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
            <input type="checkbox" name="maturity_model_enabled" id="maturityEnabled" value="1"
                   <?php echo $mc['enabled'] ? 'checked' : ''; ?>
                   style="width:18px;height:18px;cursor:pointer;"
                   id="maturityEnabled">
            <span style="font-size:14px;font-weight:600;color:#111;">Enable custom maturity model</span>
        </label>
        <span style="font-size:12px;color:#6b7280;">When off, the platform uses the built-in 4-level scale with no changes.</span>
    </div>

    <div id="maturityFields" style="display:<?php echo $mc['enabled'] ? 'block' : 'none'; ?>;">

        <div style="margin-bottom:20px;">
            <span style="font-size:13px;font-weight:600;color:#374151;margin-right:10px;">Presets:</span>
            <button type="button" id="ssecmmPresetBtn"
                    style="padding:6px 14px;background:#7c3aed;color:#fff;border:none;border-radius:6px;font-size:13px;cursor:pointer;margin-right:8px;">
                Apply SSE-CMM (5 levels)
            </button>
            <button type="button" id="defaultPresetBtn"
                    style="padding:6px 14px;background:#6b7280;color:#fff;border:none;border-radius:6px;font-size:13px;cursor:pointer;">
                Reset to Default (4 levels)
            </button>
        </div>

        <div style="margin-bottom:20px;">
            <label style="font-size:13px;font-weight:600;color:#374151;display:block;margin-bottom:8px;">Number of Maturity Levels</label>
            <div style="display:flex;gap:16px;">
                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:13px;">
                    <input type="radio" name="maturity_level_count" value="4" id="ml4"
                           <?php echo $mc['level_count'] === 4 ? 'checked' : ''; ?>>
                    4 levels (default)
                </label>
                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:13px;">
                    <input type="radio" name="maturity_level_count" value="5" id="ml5"
                           <?php echo $mc['level_count'] === 5 ? 'checked' : ''; ?>>
                    5 levels (CMMI / SSE-CMM)
                </label>
            </div>
        </div>

        <table style="width:100%;max-width:560px;border-collapse:collapse;">
            <thead>
                <tr>
                    <th style="text-align:left;font-size:12px;color:#6b7280;padding:4px 8px;width:70px;">Level</th>
                    <th style="text-align:left;font-size:12px;color:#6b7280;padding:4px 8px;">Display Label</th>
                </tr>
            </thead>
            <tbody>
            <?php $mlColors = [1=>'#dc3545',2=>'#f59e0b',3=>'#3b82f6',4=>'#28a745',5=>'#7c3aed']; ?>
            <?php for ($li = 1; $li <= 5; $li++): ?>
            <tr id="mlRow<?php echo $li; ?>"
                style="<?php echo $li <= $mc['level_count'] ? '' : 'display:none;'; ?>">
                <td style="padding:4px 8px;">
                    <span style="display:inline-flex;align-items:center;justify-content:center;
                                 width:28px;height:28px;border-radius:50%;
                                 background:<?php echo $mlColors[$li]; ?>;
                                 color:#fff;font-weight:700;font-size:13px;"><?php echo $li; ?></span>
                </td>
                <td style="padding:4px 8px;">
                    <input type="text" name="maturity_label_<?php echo $li; ?>"
                           id="mlLabel<?php echo $li; ?>"
                           value="<?php echo e($mc['labels'][$li] ?? ''); ?>"
                           maxlength="60"
                           placeholder="<?php echo e(['','Initial','Developing','Defined','Managed','Optimizing'][$li]); ?>"
                           style="width:100%;padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                </td>
            </tr>
            <?php endfor; ?>
            </tbody>
        </table>

    </div><!-- /maturityFields -->
</div>

<div style="display:flex;gap:12px;align-items:center;margin-bottom:40px;">
    <button type="submit" name="save_maturity_config" class="btn btn-primary">Save Maturity Settings</button>
    <button type="button" id="resetMaturityBtn" class="btn btn-outline" style="color:#991b1b;border-color:#fca5a5;">Reset to Defaults</button>
</div>
</form>

<form method="POST" action="admin.php?section=risk-scoring" id="resetMaturityForm" style="display:none;">
    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
    <input type="hidden" name="reset_maturity_config" value="1">
</form>

<script nonce="<?php echo cspNonce(); ?>">
(function() {
    // Sync color pickers with readonly text fields and live-preview badge
    ['critical', 'high', 'medium', 'low'].forEach(function(band) {
        var picker  = document.getElementById('color_picker_' + band);
        var textBox = document.getElementById('color_text_' + band);
        var preview = document.getElementById('preview_' + band);
        if (!picker) return;
        picker.addEventListener('input', function() {
            var hex = this.value.toUpperCase();
            textBox.value = hex;
            if (preview) preview.style.background = hex;
        });
    });

    // Live-update preview label text when label input changes
    ['critical', 'high', 'medium', 'low'].forEach(function(band) {
        var labelInput = document.querySelector('[name="risk_label_' + band + '"]');
        var preview    = document.getElementById('preview_' + band);
        if (!labelInput || !preview) return;
        labelInput.addEventListener('input', function() {
            preview.textContent = this.value || band.charAt(0).toUpperCase() + band.slice(1);
        });
    });

    // Threshold ordering enforcement (client-side hint only; server also enforces)
    var crit = document.querySelector('[name="risk_threshold_critical"]');
    var high = document.querySelector('[name="risk_threshold_high"]');
    var med  = document.querySelector('[name="risk_threshold_medium"]');
    function enforceOrder() {
        if (!crit || !high || !med) return;
        var c = parseInt(crit.value) || 20;
        var h = parseInt(high.value) || 12;
        var m = parseInt(med.value)  || 6;
        if (h >= c) { high.value = c - 1; h = c - 1; }
        if (m >= h) { med.value  = h - 1; }
    }
    [crit, high, med].forEach(function(el) {
        if (el) el.addEventListener('change', enforceOrder);
    });

    // Reset confirmation
    document.getElementById('resetBtn').addEventListener('click', function() {
        if (confirm('Reset all risk scoring settings to factory defaults? This cannot be undone.')) {
            document.getElementById('resetForm').submit();
        }
    });

    // Maturity model reset confirmation
    document.getElementById('resetMaturityBtn').addEventListener('click', function() {
        if (confirm('Reset maturity model to 4-level defaults? This cannot be undone.')) {
            document.getElementById('resetMaturityForm').submit();
        }
    });

    // Wire maturity enable toggle
    var matEnable = document.getElementById('maturityEnabled');
    if (matEnable) {
        matEnable.addEventListener('change', function() {
            document.getElementById('maturityFields').style.display = this.checked ? 'block' : 'none';
        });
    }

    // Wire level-count radios
    ['ml4','ml5'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener('change', function() { updateLevelRows(parseInt(this.value)); });
    });

    // Wire preset buttons
    var ssecmmPreset = {
        count: 5,
        labels: ['', 'Performed Informally', 'Planned and Tracked', 'Well Defined',
                 'Quantitatively Controlled', 'Continuously Improving']
    };
    var defaultPreset = {
        count: 4,
        labels: ['', 'Initial', 'Developing', 'Defined', 'Managed', 'Optimizing']
    };
    function applyPreset(p) {
        var radio = document.querySelector('[name="maturity_level_count"][value="' + p.count + '"]');
        if (radio) radio.checked = true;
        updateLevelRows(p.count);
        for (var i = 1; i <= 5; i++) {
            var inp = document.getElementById('mlLabel' + i);
            if (inp) inp.value = p.labels[i] || '';
        }
    }
    var ssecmmBtn = document.getElementById('ssecmmPresetBtn');
    if (ssecmmBtn) ssecmmBtn.addEventListener('click', function() { applyPreset(ssecmmPreset); });
    var defaultBtn = document.getElementById('defaultPresetBtn');
    if (defaultBtn) defaultBtn.addEventListener('click', function() { applyPreset(defaultPreset); });
})();

function updateLevelRows(count) {
    for (var i = 1; i <= 5; i++) {
        var row = document.getElementById('mlRow' + i);
        if (row) row.style.display = (i <= count) ? '' : 'none';
    }
}
</script>
