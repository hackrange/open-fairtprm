<?php
// vendor-srs-details.php: Action: queue a rescore (UpGuard, Shodan or both). Included in place; runs in the page's
// scope.
        if (($vendor['status'] ?? '') === 'inactive') {
            $error = t('vendor-srs-details.err_inactive_vendor');
        } elseif (empty($vendor['vendor_domain'])) {
            $error = t('vendor-srs-details.err_no_domain');
        } elseif (!$srsService->isAvailable() && !$shodanAvailable) {
            $error = t('vendor-srs-details.err_no_integration');
        } else {
            $scoreType = 'all';
            if (isset($_POST['rescore_upguard'])) $scoreType = 'upguard';
            elseif (isset($_POST['rescore_shodan'])) $scoreType = 'shodan';

            // Determine if cron mode applies for the service(s) being scored
            $useCron = false;
            if ($scoreType === 'upguard') $useCron = $upguardUseCron;
            elseif ($scoreType === 'shodan') $useCron = $shodanUseCron;
            else $useCron = ($upguardUseCron || $shodanUseCron); // "all": cron if either service uses it

            if ($useCron) {
                // CRON MODE: Queue the job and redirect immediately.
                // The cron/rescore-queue.php worker picks it up within ~1 minute.
                $statusLabel = $scoreType === 'all' ? 'rescoring' : 'rescoring_' . $scoreType;
                $db->query(
                    'UPDATE vendor_onboarding_requests SET rescore_status = ?, rescore_started_at = NOW(), rescore_result = NULL WHERE id = ?',
                    [$statusLabel, $vendorId]
                );
                header('Location: vendor-srs-details.php?id=' . $vendorId);
                exit;
            }

            // REALTIME MODE: Score synchronously in this request
            $domain = $vendor['vendor_domain'];
            $messages = [];
            $scoreErrors = [];

            $scoreUpguard = ($scoreType === 'all' || $scoreType === 'upguard');
            $scoreShodan  = ($scoreType === 'all' || $scoreType === 'shodan');

            if ($scoreUpguard && $srsService->isAvailable()) {
                try {
                    $result = $srsService->scoreVendor($vendorId, $domain, $vendor['vendor_name']);
                    if ($result) {
                        $messages[] = $upguardName . ": {$result['score']} ({$result['grade']})";
                    } else {
                        $scoreErrors[] = $upguardName . ': ' . ($srsService->getLastError() ?? 'Unknown error');
                    }
                } catch (Exception $e) {
                    $scoreErrors[] = $upguardName . ': ' . $e->getMessage();
                    error_log("Rescore UpGuard error for vendor $vendorId: " . $e->getMessage());
                }
            }

            if ($scoreShodan && $shodanAvailable) {
                try {
                    $shodanResult = $shodanService->scoreVendor($vendorId, $domain);
                    if ($shodanResult) {
                        $messages[] = $shodanName . ": {$shodanResult['score']} ({$shodanResult['grade']})";
                    } else {
                        $scoreErrors[] = $shodanName . ': ' . ($shodanService->getLastError() ?? 'Unknown error');
                    }
                } catch (Exception $e) {
                    $scoreErrors[] = $shodanName . ': ' . $e->getMessage();
                    error_log("Rescore Shodan error for vendor $vendorId: " . $e->getMessage());
                }
            }

            // Refresh favicon
            try {
                require_once __DIR__ . '/../../../classes/FaviconService.php';
                $faviconService = new FaviconService();
                $favicon = $faviconService->fetchFavicon($domain);
                if ($favicon) {
                    $db->query(
                        'UPDATE vendor_onboarding_requests SET vendor_favicon = ?, vendor_favicon_mime = ? WHERE id = ?',
                        [$favicon['data'], $favicon['mime'], $vendorId]
                    );
                }
            } catch (Exception $e) {
                // Non-critical
            }

            // Build result
            if (!empty($messages)) {
                $success = implode(' | ', $messages);
            }
            if (!empty($scoreErrors)) {
                $error = 'ERRORS: ' . implode(' | ', $scoreErrors);
            }

            // Audit log
            if (!empty($messages)) {
                try {
                    $auth->audit($user['id'], 'vendor_rescore', 'vendor_onboarding_requests', $vendorId, [
                        'new' => ['results' => implode(' | ', $messages)]
                    ]);
                } catch (Exception $e) { /* non-critical */ }
            }

            // Re-fetch vendor data after scoring
            $vendor = $db->fetchOne('SELECT * FROM vendor_onboarding_requests WHERE id = :id', [':id' => $vendorId]);
        }
