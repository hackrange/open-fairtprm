<?php /*
   vendor-srs-details.php: Shodan findings: security signals, raw findings, or the older layout. Included in place;
   runs in the page's scope.
*/ ?>
            <?php if (!empty($shodanFindings)):
                // Check if enhanced findings exist (have category/signal_type columns populated)
                $hasEnhancedFindings = false;
                foreach ($shodanFindings as $f) {
                    if (!empty($f['category']) || !empty($f['signal_type'])) {
                        $hasEnhancedFindings = true;
                        break;
                    }
                }

                if ($hasEnhancedFindings):
                    // Group findings by category for enhanced display
                    $categoryNames = [
                        'tls_crypto' => 'TLS / Crypto',
                        'network_security' => 'Network Security',
                        'app_hardening' => 'App Hardening',
                        'email_security' => 'Email Security',
                        'vuln_exposure' => 'Vulnerability Exposure',
                    ];
                    $groupedFindings = [];
                    $legacyFindings = [];
                    foreach ($shodanFindings as $f) {
                        $cat = $f['category'] ?? null;
                        $sigType = $f['signal_type'] ?? null;
                        // Only group category signal findings, not raw port/service/vuln rows
                        if ($cat && $sigType && in_array($f['finding_type'], ['tls_crypto', 'network_security', 'app_hardening', 'email_security', 'positive_signal', 'negative_signal'])) {
                            // Skip waived signals entirely
                            $fSignal = $f['service_name'] ?? '';
                            $fSub = $f['subdomain'] ?? '';
                            $wKey = $fSignal . ':' . $fSub;
                            if (!empty($fSignal) && !empty($fSub) && isset($shodanWaiverLookup[$wKey])) {
                                continue;
                            }
                            $groupedFindings[$cat][] = $f;
                        } else {
                            $legacyFindings[] = $f;
                        }
                    }
                    // Full set of scanned hosts, used to show, per negative signal, which
                    // hosts carry it (WITH) and which were scanned but do not (WITHOUT).
                    $allScannedHosts = [];
                    foreach ($shodanSubdomains as $s) {
                        $s = trim((string)$s);
                        if ($s !== '') { $allScannedHosts[$s] = true; }
                    }
                    foreach ($vendorSubdomains as $vs) {
                        $s = trim((string)($vs['subdomain'] ?? ''));
                        if ($s !== '') { $allScannedHosts[$s] = true; }
                    }
                    $allScannedHosts = array_keys($allScannedHosts);
            ?>
<?php require __DIR__ . '/findings/signals.php'; ?>

<?php require __DIR__ . '/findings/raw.php'; ?>

            <?php else: ?>
            <!-- Backward compatible: old-style findings without enhanced columns -->
<?php require __DIR__ . '/findings/legacy.php'; ?>
            <?php endif; ?>
            <?php endif; ?>
