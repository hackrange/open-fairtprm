<?php
// shadow-saas.php: Action: deny an app in Zscaler. Included in place; runs in the page's scope.
        // Deny: always flips the shadow_saas row to status='unsanctioned' (the
        // local equivalent of Grip's Unsanctioned sanctionTag). Also offered on
        // rows Grip already tags unsanctioned, so the block can be enforced here.
        // When Zscaler is configured, also push the domain into the URL Category
        // and stamp is_zscaler_blocked = 1 so the Allow button renders.
        $denyId = intval($_POST['deny_id']);
        try {
            $entry = $db->fetchOne(
                "SELECT * FROM shadow_saas WHERE id = :id",
                [':id' => $denyId]
            );
            if (!$entry) {
                $error = t('shadow-saas.entry_not_found');
            } else {
                $db->query(
                    "UPDATE shadow_saas SET status = 'unsanctioned' WHERE id = ?",
                    [$denyId]
                );
                $auth->audit($user['id'], 'shadow_saas_unsanction', 'shadow_saas', $denyId, [
                    'vendor_name' => $entry['vendor_name'],
                ]);
                // Deny is Unsanctioned in Grip too; then refresh FairTPRM's labels.
                $gripDeny = setGripSanctionForRow($entry, 'NotSanctioned', 'Denied in FairTPRM Shadow SaaS', $user, $auth);
                gripWritebackForRow($entry);

                require_once __DIR__ . '/../../../classes/ZscalerService.php';
                $zsvc = new ZscalerService();
                if (empty($entry['vendor_domain'])) {
                    $success = t('shadow-saas.unsanctioned_no_domain');
                } elseif (!$zsvc->isEnabled()) {
                    $success = t('shadow-saas.unsanctioned_zscaler_off');
                } else {
                    $result = $zsvc->denyDomain($entry['vendor_domain']);
                    if ($result['success']) {
                        $db->query(
                            "UPDATE shadow_saas SET is_zscaler_blocked = 1, zscaler_blocked_at = NOW() WHERE id = ?",
                            [$denyId]
                        );
                        $auth->audit($user['id'], 'shadow_saas_zscaler_deny', 'shadow_saas', $denyId, [
                            'domain' => $entry['vendor_domain'],
                            'category' => $zsvc->getUrlCategory(),
                        ]);
                        $success = 'Marked unsanctioned. Zscaler: ' . $result['message'];
                    } else {
                        $error = 'Marked unsanctioned, but Zscaler deny failed: ' . $result['message'];
                    }
                }
            }
            if (isset($gripDeny) && $gripDeny === true) {
                $success = trim(($success ?? '') . ' ' . t('shadow-saas.grip_denied_count', 1));
            } elseif (isset($gripDeny) && is_string($gripDeny)) {
                $error = trim(($error ?? '') . ' ' . t('shadow-saas.grip_deny_failed', $entry['vendor_name']));
            }
        } catch (Exception $e) {
            error_log('Shadow SaaS deny_zscaler error: ' . $e->getMessage());
            $error = 'Failed to deny entry: ' . $e->getMessage();
        }

