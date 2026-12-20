<?php
// includes/admin/shodan-srs.php: Shodan settings, scoring weights and signals, waivers and the active sub-tab. Included
// in place; runs in the page's scope.
// ============================================================================
// Data Loading: Shodan configuration
// ============================================================================
$shodanConfig = [];
$encryption = new Encryption();
$shodanRows = $db->fetchAll('SELECT config_key, config_value, is_encrypted FROM app_config WHERE config_key LIKE ?', ['shodan_%']);
foreach ($shodanRows as $row) {
    $key = str_replace('shodan_', '', $row['config_key']);
    if ($row['is_encrypted'] && !empty($row['config_value'])) {
        $shodanConfig[$key] = $encryption->decrypt($row['config_value']);
    } else {
        $shodanConfig[$key] = $row['config_value'];
    }
}
if (!isset($shodanConfig['enabled'])) $shodanConfig['enabled'] = '0';
if (!isset($shodanConfig['api_key'])) $shodanConfig['api_key'] = '';

// Load signal points configuration
require_once __DIR__ . '/../../classes/ShodanClient.php';
$signalDefaults = ShodanClient::DEFAULT_SIGNAL_POINTS;
$signalLabels = ShodanClient::SIGNAL_LABELS;

// Load custom overrides from app_config
$signalCustom = [];
$spRow = $db->fetchOne(
    'SELECT config_value FROM app_config WHERE config_key = :key',
    [':key' => 'shodan_signal_points']
);
if ($spRow && !empty($spRow['config_value'])) {
    $decoded = json_decode($spRow['config_value'], true);
    if (is_array($decoded)) {
        $signalCustom = $decoded;
    }
}

// Merge: custom overrides on top of defaults
$signalCurrent = $signalDefaults;
foreach ($signalCustom as $cat => $signals) {
    if (isset($signalCurrent[$cat]) && is_array($signals)) {
        foreach ($signals as $sig => $val) {
            if (array_key_exists($sig, $signalCurrent[$cat])) {
                $signalCurrent[$cat][$sig] = (int)$val;
            }
        }
    }
}

$hasCustomSignals = !empty($signalCustom);

// Load category weights configuration
$weightDefaults = ShodanClient::DEFAULT_CATEGORY_WEIGHTS;
$weightCatLabels = ShodanClient::CATEGORY_LABELS;
$weightCustom = [];
$cwRow = $db->fetchOne(
    'SELECT config_value FROM app_config WHERE config_key = :key',
    [':key' => 'shodan_category_weights']
);
if ($cwRow && !empty($cwRow['config_value'])) {
    $decoded = json_decode($cwRow['config_value'], true);
    if (is_array($decoded)) {
        $weightCustom = $decoded;
    }
}

$weightCurrent = $weightDefaults;
foreach ($weightCustom as $cat => $val) {
    if (array_key_exists($cat, $weightCurrent)) {
        $weightCurrent[$cat] = (int)$val;
    }
}
$hasCustomWeights = !empty($weightCustom);

// Build category labels with current weight percentages
$categoryLabels = [];
foreach ($weightCurrent as $cat => $weight) {
    $categoryLabels[$cat] = ($weightCatLabels[$cat] ?? ucwords(str_replace('_', ' ', $cat))) . ' (' . $weight . '%)';
}

// Load all active waivers for the management section
require_once __DIR__ . '/../../classes/ShodanService.php';
$waiverService = new ShodanService();
$allWaivers = $waiverService->getAllWaivers();

// Group waivers by vendor
$waiversByVendor = [];
foreach ($allWaivers as $w) {
    $vendorKey = $w['vendor_onboarding_id'];
    if (!isset($waiversByVendor[$vendorKey])) {
        $waiversByVendor[$vendorKey] = [
            'vendor_name' => $w['vendor_name'],
            'vendor_domain' => $w['vendor_domain'],
            'waivers' => []
        ];
    }
    $waiversByVendor[$vendorKey]['waivers'][] = $w;
}

// ============================================================================
// HTML: Shodan Settings Form
// ============================================================================
$shodanSubTab = $_GET['shodan_tab'] ?? 'settings';
if (!in_array($shodanSubTab, ['settings', 'weights', 'signals', 'waivers', 'about'], true)) {
    $shodanSubTab = 'settings';
}
