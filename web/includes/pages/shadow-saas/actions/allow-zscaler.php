<?php
// shadow-saas.php: Action: allow an app in Zscaler. Included in place; runs in the page's scope.
        // Allow: onboard the vendor into TPRM (same logic as Onboard Selected)
        // AND, if the domain was Zscaler-blocked, pull it out of the URL Category.
        // Capture domain/is_zscaler_blocked before onboarding because the helper
        // deletes the shadow_saas row on success.
        $allowId = intval($_POST['allow_id']);
        try {
            $entry = $db->fetchOne(
                "SELECT * FROM shadow_saas WHERE id = :id",
                [':id' => $allowId]
            );
            if (!$entry) {
                $error = t('shadow-saas.entry_not_found');
            } else {
                $vendorDomain = $entry['vendor_domain'] ?? '';
                $wasBlocked = !empty($entry['is_zscaler_blocked']);

                $vendorId = onboardShadowSaasRow($db, $entry, (int)$user['id']);
                $auth->audit($user['id'], 'shadow_saas_onboard', 'shadow_saas', $allowId, [
                    'new' => ['vendor_onboarding_id' => $vendorId, 'vendor_name' => $entry['vendor_name']],
                    'via' => 'allow',
                ]);
                $success = t('shadow-saas.vendor_onboarded');
                $gs = sanctionOnboardedInGrip($entry, $vendorId, $user, $auth);
                gripWritebackForRow($entry);
                if ($gs === true) {
                    $success .= ' ' . t('shadow-saas.grip_sanctioned_count', 1);
                } elseif (is_string($gs)) {
                    $error = t('shadow-saas.grip_sanction_failed', $entry['vendor_name']);
                }

                if ($wasBlocked && $vendorDomain !== '') {
                    require_once __DIR__ . '/../../../classes/ZscalerService.php';
                    $zsvc = new ZscalerService();
                    if ($zsvc->isEnabled()) {
                        $result = $zsvc->allowDomain($vendorDomain);
                        if ($result['success']) {
                            $auth->audit($user['id'], 'shadow_saas_zscaler_allow', 'shadow_saas', $allowId, [
                                'domain' => $vendorDomain,
                                'category' => $zsvc->getUrlCategory(),
                            ]);
                            $success .= ' Zscaler: ' . $result['message'];
                        } else {
                            $error = 'Vendor onboarded, but Zscaler allow failed: ' . $result['message'];
                        }
                    } else {
                        $success .= ' Zscaler integration is not enabled; domain not removed from URL Category.';
                    }
                }
            }
        } catch (Exception $e) {
            error_log('Shadow SaaS allow_zscaler error: ' . $e->getMessage());
            $error = 'Failed to allow entry: ' . $e->getMessage();
        }

