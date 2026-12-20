<?php
// vendor-srs-details.php: Action: ask Shodan to rescan all of the vendor's IPs. Included in place; runs in the page's
// scope.
        // Request Shodan to rescan all IPs in a single batch API call,
        // skipping any IP rescanned within the configured cooldown window.
        $latestScore = $shodanService->getLatestScore($vendorId);
        $allIps = [];
        if ($latestScore && !empty($latestScore['ip_addresses'])) {
            $allIps = json_decode($latestScore['ip_addresses'], true) ?: [];
        }
        if (empty($allIps)) {
            $error = t('vendor-srs-details.err_no_ips');
        } else {
            $validIps = array_values(array_filter($allIps, function ($ip) {
                return filter_var($ip, FILTER_VALIDATE_IP);
            }));
            if (empty($validIps)) {
                $error = t('vendor-srs-details.err_no_valid_ips');
            } else {
                $cooldownRow = $db->fetchOne(
                    'SELECT config_value FROM app_config WHERE config_key = ?',
                    ['shodan_rescan_cooldown_hours']
                );
                $cooldownHours = max(0, intval($cooldownRow['config_value'] ?? 24));

                $toScan = $validIps;
                $skipped = [];
                if ($cooldownHours > 0) {
                    $placeholders = implode(',', array_fill(0, count($validIps), '?'));
                    $params = $validIps;
                    $params[] = $cooldownHours;
                    $recentRows = $db->fetchAll(
                        "SELECT DISTINCT ip_address FROM shodan_rescan_log WHERE ip_address IN ($placeholders) AND requested_at > NOW() - INTERVAL ? HOUR",
                        $params
                    );
                    $recentIps = array_column($recentRows, 'ip_address');
                    $skipped = array_values(array_intersect($validIps, $recentIps));
                    $toScan = array_values(array_diff($validIps, $recentIps));
                }

                if (empty($toScan)) {
                    $skipCount = count($skipped);
                    $error = "No rescan requested: all {$skipCount} IP" . ($skipCount > 1 ? 's were' : ' was') . " rescanned within the last {$cooldownHours} hour" . ($cooldownHours !== 1 ? 's' : '') . ".";
                } else {
                    $result = $shodanService->requestRescanBatch($toScan);
                    if ($result['success']) {
                        $scanId = $result['scan_id'] ?? null;
                        $requestedBy = $user['username'] ?? null;
                        foreach ($toScan as $ip) {
                            $db->insert('shodan_rescan_log', [
                                'ip_address' => $ip,
                                'scan_id' => $scanId,
                                'requested_by' => $requestedBy,
                            ]);
                        }
                        $scanCount = count($toScan);
                        $skipCount = count($skipped);
                        $msg = "Rescan requested for {$scanCount} IP" . ($scanCount > 1 ? 's' : '') . ".";
                        if ($skipCount > 0) {
                            $msg .= " {$skipCount} IP" . ($skipCount > 1 ? 's' : '') . " skipped (rescanned within last {$cooldownHours} hour" . ($cooldownHours !== 1 ? 's' : '') . ").";
                        }
                        $msg .= " {$result['message']}";
                        $success = $msg;
                    } else {
                        $error = "Rescan request failed. {$result['message']}";
                    }
                }
            }
        }
