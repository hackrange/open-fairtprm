<?php
// includes/admin/srs.php: POST handlers for the Bitsight, SecurityScorecard and Black Kite tabs: save settings (and
// which source is active) and test the connection. Included in place; runs in the page's scope.
require_once __DIR__ . '/../../classes/SrsRatingProviders.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['update_rating_provider']) || isset($_POST['test_rating_provider']))) {
    $rpKey = (string)($_POST['rating_provider'] ?? '');
    $rpDef = $rpKey !== 'upguard' ? (SrsRatingProviders::all()[$rpKey] ?? null) : null;
    if ($rpDef !== null) $srsTab = $rpKey;
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('admin_srs.err_invalid_request');
    } elseif ($rpDef === null) {
        $error = t('admin_srs.rp_err_field');
    } elseif (isset($_POST['update_rating_provider'])) {
        // Check every value before anything is written. A blank secret keeps the stored one.
        $rpSet = ['enabled' => isset($_POST['rp_enabled']) ? '1' : '0', 'auto_monitor' => isset($_POST['rp_auto_monitor']) ? '1' : '0',
                  'allow_unmonitor' => isset($_POST['rp_allow_unmonitor']) ? '1' : '0'];
        $rpSecret = [];
        $rpBad = false;
        foreach ($rpDef['fields'] as $rpName => [$rpType, $rpIsSecret]) {
            $rpVal = SrsRatingProviders::clean($rpType, is_string($_POST['rp_' . $rpName] ?? null) ? $_POST['rp_' . $rpName] : '');
            if ($rpVal === null) { $rpBad = true; break; }
            if ($rpIsSecret) { if ($rpVal !== '') $rpSecret[$rpName] = $rpVal; }
            else $rpSet[$rpName] = $rpVal;
        }
        if ($rpBad) {
            $error = t('admin_srs.rp_err_field');
        } else {
            try {
                $db->beginTransaction();
                foreach ($rpSet as $rpName => $rpVal) SrsRatingProviders::put($db, $rpKey . '_' . $rpName, $rpVal);
                if ($rpSecret) {
                    $rpEnc = new Encryption();
                    foreach ($rpSecret as $rpName => $rpVal) SrsRatingProviders::put($db, $rpKey . '_' . $rpName, $rpEnc->encrypt($rpVal), true);
                }
                $rpWas = SrsRatingProviders::active($db);
                if ($rpSet['enabled'] === '1' && $rpWas !== $rpKey) SrsRatingProviders::activate($db, $rpKey);
                elseif ($rpSet['enabled'] === '0' && $rpWas === $rpKey) SrsRatingProviders::activate($db, 'upguard');
                $db->commit();
                $auth->audit($user['id'], 'config_update_srs', 'app_config', null, ['new' => ['rating_provider' => $rpKey] + $rpSet
                    + ['secrets_changed' => array_keys($rpSecret), 'active_source' => SrsRatingProviders::active($db)]]);
                $success = t('admin_srs.rp_saved', $rpDef['label']);
            } catch (Throwable $e) {
                $db->rollback();
                error_log('Error updating rating source config: ' . $e->getMessage());
                $error = t('admin_srs.err_srs_config_failed');
            }
        }
    } else {
        try {
            $rpResult = SrsRatingProviders::client($rpKey)->testConnection();
            if (!empty($rpResult['success'])) $success = t('admin_srs.conn_test_prefix') . $rpResult['message'];
            else $error = t('admin_srs.conn_test_failed_prefix') . $rpResult['message'];
        } catch (Throwable $e) {
            error_log('Rating source connection test: ' . $e->getMessage());
            $error = t('admin_srs.err_conn_test');
        }
    }
}
