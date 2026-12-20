<?php
/**
 * Shadow SaaS - Posture - Compliance Posture.
 *
 * Grip's SSPM posture checks rolled up by the compliance frameworks they map to
 * (NIST CSF, NIST 800-53, ISO 27001, SOC 2, CIS, HIPAA, PCI, ...). A control is
 * failing when any mapped check fails and passing when all of them pass. Only
 * what Grip can observe is shown: checks Grip reports as Excluded, Pending or
 * Undetectable are left out, and so is any control left with no observable
 * check. A framework with no passing or failing check (none observable, or all
 * waived) gets no card. The framework score is the share of its observed checks
 * that pass, so one failing check no longer zeroes out a broad control. Opening
 * a framework lists its controls, failing first, with the checks behind each.
 *
 * Read-only, from shadow_saas_grip_posture_checks (refreshed by the Grip sync).
 * Access: administrator / cyber_tprm / auditor.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */

require_once 'includes/init.php';
requireAuth();
require_once __DIR__ . '/includes/classes/GripService.php';
header('Cache-Control: no-cache, no-store, must-revalidate');

$auth     = Auth::getInstance();
$db       = Database::getInstance();
$acl      = ACL::getInstance();
$security = Security::getInstance();
$user     = $auth->getUser();
$theme    = getUserTheme();

$isAdmin     = $acl->hasGroup('administrator');
$isCyberTPRM = $acl->hasGroup('cyber_tprm');
$isAuditor   = $acl->hasGroup('auditor');
if (!$isAdmin && !$isCyberTPRM && !$isAuditor) {
    http_response_code(403);
    die(e(t('shadow-saas.access_denied')));
}
$canManage = $isAdmin || $isCyberTPRM;

$grip        = new GripService();
$gripEnabled = $grip->isEnabled();
$error   = '';
$success = '';

/** "NIST|CSF|1.1" -> "NIST CSF 1.1" */
function cpLabel(string $fw): string { return trim(str_replace('|', ' ', $fw)); }

$cpChecks = [];
if ($gripEnabled) {
    try {
        foreach ($db->fetchAll('SELECT uuid, posture_check_id, description, security_domain, severity, status, tenant_name, compliance, risk_description, mitigation_steps, waived_findings, unwaived_findings FROM shadow_saas_grip_posture_checks') as $r) {
            // A failing check whose findings are all waived (Posture tab) is
            // 'Waived': it no longer makes its controls fail.
            $r['status'] = GripService::effectivePostureStatus($r);
            $cpChecks[$r['uuid']] = $r;
        }
    } catch (Throwable $e) {
        error_log('Compliance posture load failed: ' . $e->getMessage());
        $error = t('shadow-saas-posture.load_failed');
    }
}

// framework => control => ['checks' => [uuid...], 'status' => Fail|Pass|Waived]
// Fail if any mapped check fails; else Pass if any passes; else Waived. Only
// checks Grip actually observed (Pass/Fail, or a Fail we waived) count;
// Excluded/Pending/Undetectable checks are not applicable here. Waived checks
// and controls stay out of the score.
$cpObservable = ['Pass', 'Fail', 'Waived'];
$cpFw = [];
$cpHidden = [];   // framework => controls mapped only to unobservable checks
foreach ($cpChecks as $uuid => $c) {
    $observed = in_array($c['status'], $cpObservable, true);
    $comp = json_decode((string)($c['compliance'] ?? '[]'), true);
    if (!is_array($comp)) continue;
    foreach ($comp as $m) {
        if (!is_array($m) || empty($m['framework'])) continue;
        $fw = (string)$m['framework'];
        $cp = (string)($m['controlPath'] ?? '');
        $ctl = str_starts_with($cp, $fw . '|') ? substr($cp, strlen($fw) + 1) : ($cp !== '' ? $cp : '?');
        if ($observed) $cpFw[$fw][$ctl]['checks'][$uuid] = true;
        else $cpHidden[$fw][$ctl] = true;
    }
}
// Control waivers (compensating controls): a failing control a person has
// accepted, with a justification. Keyed by sha256(framework) then sha256(control).
$cpCtlWaivers = $gripEnabled ? $grip->activeWaivers('control') : [];
function cpFwKey(string $fw): string { return hash('sha256', $fw); }

$cpSummary = [];
foreach ($cpFw as $fw => &$controls) {
    $s = ['controls' => 0, 'fail' => 0, 'pass' => 0, 'waived' => 0, 'checks' => [], 'checks_pass' => 0, 'checks_fail' => 0, 'control_waivers' => 0];
    $fwWaivers = $cpCtlWaivers[cpFwKey($fw)] ?? [];
    foreach ($controls as $ctl => &$info) {
        $st = 'Waived';
        foreach (array_keys($info['checks']) as $u) {
            $cs = $cpChecks[$u]['status'];
            if ($cs === 'Fail') { $st = 'Fail'; break; }
            if ($cs === 'Pass') $st = 'Pass';
        }
        // A failing control covered by a compensating control is Waived.
        $info['waiver'] = null;
        if ($st === 'Fail' && isset($fwWaivers[GripService::controlKey((string)$ctl)])) {
            $st = 'Waived';
            $info['waiver'] = $fwWaivers[GripService::controlKey((string)$ctl)];
            $s['control_waivers']++;
        }
        $info['status'] = $st;
        $s['controls']++;
        $s[strtolower($st)]++;
        foreach (array_keys($info['checks']) as $u) $s['checks'][$u] = $cpChecks[$u]['status'];
    }
    unset($info);
    // A check whose every control in this framework is waived leaves this
    // framework's score (the waiver applies to this framework only).
    foreach (array_keys($s['checks']) as $u) {
        $all = true; $any = false;
        foreach ($controls as $info) {
            if (!isset($info['checks'][$u])) continue;
            $any = true;
            if (empty($info['waiver'])) { $all = false; break; }
        }
        if ($any && $all) $s['checks'][$u] = 'Waived';
    }
    // Score by checks, each counted once even when it maps to several controls.
    $cnt = array_count_values($s['checks']);
    $s['checks_pass'] = $cnt['Pass'] ?? 0;
    $s['checks_fail'] = $cnt['Fail'] ?? 0;
    $ev = $s['checks_pass'] + $s['checks_fail'];
    // Nothing passing or failing (e.g. every observed check waived): no card,
    // unless a person waived controls here - then it stays, scored as "-".
    if ($ev === 0 && $s['control_waivers'] === 0) continue;
    $s['score'] = $ev > 0 ? (int)round(100 * $s['checks_pass'] / $ev) : null;
    $s['checks'] = count($s['checks']);
    $s['hidden'] = count(array_diff_key($cpHidden[$fw] ?? [], $controls));
    $cpSummary[$fw] = $s;
}
unset($controls);
uasort($cpSummary, fn($a, $b) => [$a['score'] ?? 101, $b['fail']] <=> [$b['score'] ?? 101, $a['fail']]);

// ---------------------------------------------------------------------------
// Add a failing control to the GRC risk register.
// Same write rule as grc-risks.php: administrators and cyber_grc only.
// ---------------------------------------------------------------------------
$canRisk = $isAdmin || $acl->hasGroup('cyber_grc');
const CP_RISK_PREFIX = 'SaaS posture gap: ';
/** Grip framework id => FairTPRM grc_frameworks.code values it corresponds to. */
const CP_GRC_CODES = [
    'SOC 2|TSC|2017' => ['SOC2'], 'ISO|27001|2022' => ['ISO27001'], 'NIST|CSF|2.0' => ['NIST-CSF', 'CSF'],
    'CIS|Controls|8' => ['CIS'], 'PCI' => ['PCI-DSS', 'PCI'], 'HIPAA/HITECH' => ['HIPAA'], 'CMMC' => ['CMMC'], 'SOX' => ['SOX'],
];
function cpRiskTitle(string $fw, string $ctl): string { return CP_RISK_PREFIX . cpLabel($fw) . ' ' . str_replace('|', ' ', $ctl); }
/** Plain text from Grip text that may carry HTML. */
function cpPlain(?string $s): string
{
    $s = preg_replace('#<\s*(br|/p|/li|/div)\s*/?\s*>#i', "\n", (string)$s);
    return trim(preg_replace("/\n{3,}/", "\n\n", html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
}

require __DIR__ . '/includes/pages/shadow-saas-compliance/actions.php';
if (($_GET['cpw'] ?? '') === 'waived') $success = t('shadow-saas-cp.control_waived');
elseif (($_GET['cpw'] ?? '') === 'revoked') $success = t('shadow-saas-waiver.revoked');
$csrfToken = $security->generateCSRFToken();

// Open risks already raised from this page, keyed by title.
$cpRisks = [];
try {
    foreach ($db->fetchAll("SELECT id, risk_ref, title FROM grc_risk_register WHERE title LIKE :p AND status != 'closed'", [':p' => CP_RISK_PREFIX . '%']) as $r) {
        $cpRisks[$r['title']] = $r;
    }
} catch (Throwable $e) {
    error_log('Compliance posture risk lookup failed: ' . $e->getMessage());
}

$cpSel = (string)($_GET['framework'] ?? '');
if ($cpSel !== '' && !isset($cpSummary[$cpSel])) $cpSel = '';
$cpRows = [];
if ($cpSel !== '') {
    $order = ['Fail' => 0, 'Pass' => 1, 'Waived' => 2];
    foreach ($cpFw[$cpSel] as $ctl => $info) $cpRows[] = ['control' => $ctl] + $info;
    usort($cpRows, fn($a, $b) => $order[$a['status']] <=> $order[$b['status']] ?: strnatcasecmp($a['control'], $b['control']));
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e(t('shadow-saas-cp.title')); ?> - <?php echo e($theme['system_title'] ?? 'FairTPRM'); ?></title>
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="app/css/bootstrap.css">
    <link rel="stylesheet" href="app/css/fonts.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=2">
<?php require __DIR__ . '/includes/pages/shadow-saas-compliance/view/styles.php'; ?>
</head>
<body>
    <div class="page">
        <?php renderImpersonationBanner(); ?>
        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?><a href="admin.php"><?php echo e(t('chrome.admin')); ?></a><?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <?php $currentPage = 'shadow_saas_compliance'; include __DIR__ . '/includes/sidebar_nav.php'; ?>

            <main class="main-content">
                <?php $ssTab = 'compliance'; include __DIR__ . '/includes/partials/shadow-saas-tabs.php'; ?>
                <?php if ($error): ?><div class="alert alert-danger"><?php echo e($error); ?></div><?php endif; ?>
                <?php if ($success): ?><div class="alert alert-success"><?php echo e($success); ?></div><?php endif; ?>

                <?php if ($cpSel === ''): ?>
                <div class="pp-head">
                    <div>
                        <h1 class="page-title" style="margin:0;"><?php echo e(t('shadow-saas-cp.title')); ?></h1>
                        <p><?php echo e(t('shadow-saas-cp.intro')); ?></p>
                    </div>
                </div>
                <?php if (!$gripEnabled): ?>
                    <div class="pp-empty"><?php echo e(t('shadow-saas-posture.grip_disabled')); ?></div>
                <?php elseif (!$cpSummary): ?>
                    <div class="pp-empty"><?php echo e(t('shadow-saas-cp.no_data')); ?></div>
                <?php else: ?>
                <div class="cp-cards" id="cp-cards">
                    <?php foreach ($cpSummary as $fw => $s): $ev = max(1, $s['checks_pass'] + $s['checks_fail']); ?>
                    <a class="cp-card" href="?<?php echo e(http_build_query(['framework' => $fw])); ?>" data-framework="<?php echo e($fw); ?>">
                        <h3><?php echo e(cpLabel($fw)); ?></h3>
                        <div class="cp-score"><?php echo $s['score'] !== null ? (int)$s['score'] . '%' : '&mdash;'; ?><small><?php echo e(t('shadow-saas-cp.checks_passing', $s['checks_pass'], $s['checks_pass'] + $s['checks_fail'])); ?></small></div>
                        <div class="cp-bar"><span class="p" style="width:<?php echo round(100 * $s['checks_pass'] / $ev, 2); ?>%"></span><span class="f" style="width:<?php echo round(100 * $s['checks_fail'] / $ev, 2); ?>%"></span></div>
                        <div class="cp-meta"><span><b><?php echo (int)$s['fail']; ?></b> <?php echo e(t('shadow-saas-cp.controls_failing')); ?></span><span><b><?php echo (int)$s['pass']; ?></b> <?php echo e(t('shadow-saas-cp.controls_passing_short')); ?></span><?php if ($s['waived'] > 0): ?><span><b><?php echo (int)$s['waived']; ?></b> <?php echo e(t('shadow-saas-cp.waived')); ?></span><?php endif; ?><span><b><?php echo (int)$s['checks']; ?></b> <?php echo e(t('shadow-saas-cp.checks')); ?></span></div>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <?php else: $s = $cpSummary[$cpSel]; ?>
                <div class="pp-head">
                    <div>
                        <h1 class="page-title" style="margin:0;"><?php echo e(cpLabel($cpSel)); ?></h1>
                        <p><?php echo e(t('shadow-saas-cp.framework_summary', $s['score'] !== null ? $s['score'] . '%' : '-', $s['checks_pass'], $s['checks_pass'] + $s['checks_fail'], $s['fail'], $s['pass'])); ?><?php if ($s['hidden'] > 0): ?> <?php echo e(t('shadow-saas-cp.hidden_controls', $s['hidden'])); ?><?php endif; ?><?php if ($s['control_waivers'] > 0): ?> <?php echo e(t('shadow-saas-cp.control_waivers_note', $s['control_waivers'])); ?><?php endif; ?></p>
                    </div>
                    <a class="pp-btn" style="background:#6b7280;" href="shadow-saas-compliance.php">&larr; <?php echo e(t('shadow-saas-cp.all_frameworks')); ?></a>
                </div>
                <div style="overflow-x:auto;">
                <table class="cp-table" id="cp-controls">
                    <thead><tr><th><?php echo e(t('shadow-saas-cp.col_control')); ?></th><th><?php echo e(t('shadow-saas-posture.col_status')); ?></th><th><?php echo e(t('shadow-saas-cp.col_checks')); ?></th><th><?php echo e(t('shadow-saas-cp.col_risk')); ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($cpRows as $row): ?>
                        <tr data-control="<?php echo e($row['control']); ?>">
                            <td style="white-space:nowrap;font-weight:600;"><?php echo e(str_replace('|', ' ', $row['control'])); ?></td>
                            <td style="min-width:200px;">
                                <span class="pp-pill st-<?php echo e($row['status']); ?>"><?php echo e(t('shadow-saas-posture.status_' . strtolower($row['status']))); ?></span>
                                <?php if (!empty($row['waiver'])): $w = $row['waiver']; ?>
                                <div class="cp-waiver" data-waiver-id="<?php echo (int)$w['id']; ?>">
                                    <div class="cp-waiver-label"><?php echo e(t('shadow-saas-cp.compensating_control')); ?></div>
                                    <div class="cp-waiver-text"><?php echo e($w['justification']); ?></div>
                                    <div class="ai-sub"><?php echo e(t('shadow-saas-waiver.by', (string)($w['waived_by_name'] ?? '-'), date('M j, Y', strtotime((string)$w['waived_at'])))); ?><?php if (!empty($w['expires_at'])): ?>, <?php echo e(t('shadow-saas-waiver.until', date('M j, Y', strtotime((string)$w['expires_at'])))); ?><?php endif; ?></div>
                                    <?php if ($canWaive): ?>
                                    <form method="POST" action="?<?php echo e(http_build_query(['framework' => $cpSel])); ?>" class="cp-revoke-form" data-confirm="<?php echo e(t('shadow-saas-waiver.revoke_confirm')); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="action" value="revoke_control_waiver">
                                        <input type="hidden" name="waiver_id" value="<?php echo (int)$w['id']; ?>">
                                        <input type="hidden" name="framework" value="<?php echo e($cpSel); ?>">
                                        <input type="hidden" name="control" value="<?php echo e($row['control']); ?>">
                                        <button type="submit" class="pp-btn" style="padding:3px 8px;font-size:11px;background:#6b7280;"><?php echo e(t('shadow-saas-waiver.revoke')); ?></button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                                <?php elseif ($row['status'] === 'Fail' && $canWaive): ?>
                                <details class="cp-waive">
                                    <summary><?php echo e(t('shadow-saas-cp.waive_control')); ?></summary>
                                    <form method="POST" action="?<?php echo e(http_build_query(['framework' => $cpSel])); ?>" class="cp-waive-form" data-confirm="<?php echo e(t('shadow-saas-cp.waive_confirm')); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="action" value="waive_control">
                                        <input type="hidden" name="framework" value="<?php echo e($cpSel); ?>">
                                        <input type="hidden" name="control" value="<?php echo e($row['control']); ?>">
                                        <label><?php echo e(t('shadow-saas-waiver.justification_label')); ?>
                                            <textarea name="justification" rows="3" required minlength="<?php echo (int)GripService::WAIVER_JUSTIFICATION_MIN; ?>" maxlength="<?php echo (int)GripService::WAIVER_JUSTIFICATION_MAX; ?>" placeholder="<?php echo e(t('shadow-saas-cp.waive_placeholder')); ?>"></textarea>
                                        </label>
                                        <label><?php echo e(t('shadow-saas-waiver.expires_label')); ?>
                                            <input type="date" name="expires_at" value="<?php echo e(date('Y-m-d', strtotime('+1 year'))); ?>" min="<?php echo e(date('Y-m-d')); ?>" max="<?php echo e(date('Y-m-d', strtotime('+3 years'))); ?>">
                                        </label>
                                        <div class="ai-sub"><?php echo e(t('shadow-saas-waiver.expires_help')); ?></div>
                                        <button type="submit" class="pp-btn" style="padding:5px 10px;font-size:12px;background:#7c3aed;"><?php echo e(t('shadow-saas-cp.waive_control')); ?></button>
                                    </form>
                                </details>
                                <?php endif; ?>
                            </td>
                            <td>
                            <?php foreach (array_keys($row['checks']) as $u): $c = $cpChecks[$u]; ?>
                                <div class="cp-check">
                                    <a href="shadow-saas-posture.php?<?php echo e(http_build_query(['status' => 'all', 'q' => (string)$c['posture_check_id']])); ?>"><?php echo e($c['posture_check_id']); ?></a>
                                    <span class="pp-pill st-<?php echo e($c['status']); ?>"><?php echo e($c['status']); ?></span>
                                    <?php if (!empty($c['severity'])): ?><span class="pp-pill sev-<?php echo e($c['severity']); ?>"><?php echo e($c['severity']); ?></span><?php endif; ?>
                                    <span class="ai-sub"><?php echo e($c['description']); ?></span>
                                </div>
                            <?php endforeach; ?>
                            </td>
                            <td class="cp-risk" style="white-space:nowrap;">
                            <?php $rk = $cpRisks[cpRiskTitle($cpSel, $row['control'])] ?? null; ?>
                            <?php if ($rk): ?>
                                <a class="pp-pill st-NA" href="grc-risks.php?view=<?php echo (int)$rk['id']; ?>"><?php echo e($rk['risk_ref']); ?></a>
                            <?php elseif ($row['status'] === 'Fail' && $canRisk): ?>
                                <form method="POST" action="?<?php echo e(http_build_query(['framework' => $cpSel])); ?>" class="cp-risk-form">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="action" value="add_risk">
                                    <input type="hidden" name="framework" value="<?php echo e($cpSel); ?>">
                                    <input type="hidden" name="control" value="<?php echo e($row['control']); ?>">
                                    <button type="submit" class="pp-btn" style="padding:5px 10px;font-size:12px;"><?php echo e(t('shadow-saas-cp.add_risk')); ?></button>
                                </form>
                            <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php endif; ?>
            </main>
        </div>

        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme['footer_logo_url'])): ?>
                            <a class="brand" href="index.php"><img src="<?php echo e($theme['footer_logo_url']); ?>" alt="Footer Logo" style="max-height: 45px;"></a>
                        <?php endif; ?>
                        <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                    </div>
                    <p class="rights" style="margin: 0;">
                        <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                        <span class="copyright-year"><?php echo date('Y'); ?></span>
                        <span>.&nbsp;</span>
                        <span><?php echo e(t('vendor-domains.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
    <?php include __DIR__ . '/includes/scroll_to_top.php'; ?>
</body>
</html>
