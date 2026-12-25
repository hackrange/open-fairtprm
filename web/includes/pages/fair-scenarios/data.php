<?php
// fair-scenarios.php: Which view is shown, and what it shows. Included in place; runs in the page's scope.
$runs = new FairRuns($db, new Encryption());
$claims = new FairClaims($db, new Encryption());
$T = fn(string $k, ...$a): string => e(t('fair-scenarios.' . $k, ...$a));
$usd = fn(int|float|null $cents): string => $cents === null ? '-' : '$' . number_format($cents / 100);
$pct = fn(float $p): string => ($p > 0 && $p < 0.0001 ? '< 0.01' : rtrim(rtrim(number_format($p * 100, 2), '0'), '.')) . '%';
$local = fn(?string $utc): string => $utc ? date('Y-m-d H:i', strtotime($utc . ' UTC')) : '-';
// One line for a refused field or a run that cannot be made: [field or scenario, reason, part of the bill]
$why = function (array $err): string {
    $field = t('fair-scenarios.f_' . $err[0]); $reason = t('fair-scenarios.why_' . $err[1]);
    return (isset($err[2]) ? $err[2] . ', ' : '') . (str_contains($field, 'fair-scenarios.') ? $err[0] : $field) . ': ' . $reason;
};
$fsId = fn(string $k): int => is_scalar($_GET[$k] ?? null) ? max(0, (int)$_GET[$k]) : 0;
$fsView = 'list'; $fsErrors = []; $fields = []; $scenario = $run = null;

$vendorNames = array_column($db->fetchAll("SELECT id, vendor_name FROM vendor_onboarding_requests WHERE COALESCE(status, '') <> 'rejected' ORDER BY vendor_name, id"), 'vendor_name', 'id');
if (isset($_GET['edit'])) {
    $fsView = 'form'; $scenario = $fsId('edit') ? $runs->scenario($fsId('edit')) : null;
    $fields = $scenario['fields'] ?? ['route' => '', 'rate_kind' => 'plain', 'lines' => [[]], 'effects' => [[]]];
} elseif (isset($_GET['id'])) {
    $fsView = 'scenario'; $scenario = $runs->scenario($fsId('id'));
} elseif (isset($_GET['run'])) {
    $fsView = 'run'; $run = $runs->run($fsId('run'), isset($_GET['request']) ? $fsId('request') : null);
} elseif (isset($_GET['evidence'])) {
    $fsView = 'evidence';
} elseif (isset($_GET['contracts'])) {
    $fsView = 'contracts';
    $contracts = $runs->contracts(); $fields = array_column($contracts, 'fields', 'id')[$fsId('copy')] ?? [];
}
$fsGone = ($fsView === 'form' && $fsId('edit') && !$scenario) || ($fsView === 'scenario' && !$scenario) || ($fsView === 'run' && !$run) || ($fsView === 'evidence' && !isset($vendorNames[$fsId('evidence')]));
if ($fsGone) { $_SESSION['error_message'] = t('fair-scenarios.not_found'); redirect('fair-scenarios.php'); }
