<?php
// shadow-saas.php: POST actions: import, onboard, dismiss/restore, Zscaler deny/allow, scan, privacy review, edit, add,
// delete. Included in place; runs in the page's scope.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tableExists && !$canManage) {
    http_response_code(403);
    $error = t('shadow-saas.access_denied');
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $tableExists) {
    if (!isset($_POST['csrf_token']) || !$security->validateCSRFToken($_POST['csrf_token'])) {
        $error = t('shadow-saas.invalid_request');

    } elseif (isset($_POST['action']) && $_POST['action'] === 'import_csv' && isset($_FILES['csv_file'])) {
        require __DIR__ . '/actions/import-csv.php';
    } elseif (isset($_POST['action']) && $_POST['action'] === 'onboard_selected' && !empty($_POST['selected'])) {
        // Onboard selected entries
        $selectedIds = array_map('intval', (array)$_POST['selected']);
        $onboarded = 0;
        $failedOnboard = 0;
        $gripSanctioned = 0;
        $gripFailed = [];

        foreach ($selectedIds as $sid) {
            $entry = $db->fetchOne(
                "SELECT * FROM shadow_saas WHERE id = :id AND status = 'pending'",
                [':id' => $sid]
            );
            if (!$entry) continue;

            try {
                $vendorId = onboardShadowSaasRow($db, $entry, (int)$user['id']);
                $auth->audit($user['id'], 'shadow_saas_onboard', 'shadow_saas', $sid, [
                    'new' => ['vendor_onboarding_id' => $vendorId, 'vendor_name' => $entry['vendor_name']]
                ]);
                $onboarded++;
                $gs = sanctionOnboardedInGrip($entry, $vendorId, $user, $auth);
                gripWritebackForRow($entry);
                if ($gs === true) {
                    $gripSanctioned++;
                } elseif (is_string($gs)) {
                    $gripFailed[] = $entry['vendor_name'];
                }
            } catch (Exception $e) {
                error_log("Shadow SaaS onboard #{$sid}: " . $e->getMessage());
                $failedOnboard++;
            }
        }

        if ($onboarded > 0) {
            $success = "{$onboarded} vendor(s) onboarded successfully. Background scoring will begin shortly.";
            if ($gripSanctioned > 0) {
                $success .= ' ' . t('shadow-saas.grip_sanctioned_count', $gripSanctioned);
            }
        }
        $errors = [];
        if ($failedOnboard > 0) {
            $errors[] = "{$failedOnboard} vendor(s) failed to onboard.";
        }
        if ($gripFailed) {
            $errors[] = t('shadow-saas.grip_sanction_failed', implode(', ', $gripFailed));
        }
        if ($errors) {
            $error = implode(' ', $errors);
        }

    } elseif (isset($_POST['action']) && $_POST['action'] === 'dismiss' && !empty($_POST['dismiss_id'])) {
        // Dismiss a single entry
        $dismissId = intval($_POST['dismiss_id']);
        try {
            $entry = $db->fetchOne("SELECT * FROM shadow_saas WHERE id = :id", [':id' => $dismissId]);
            $changed = $db->query(
                "UPDATE shadow_saas SET status = 'dismissed' WHERE id = ? AND status IN ('pending', 'unsanctioned')",
                [$dismissId]
            )->rowCount();
            $auth->audit($user['id'], 'shadow_saas_dismiss', 'shadow_saas', $dismissId, []);
            $success = t('shadow-saas.entry_' . $dkd);
            // Also re-asserts Tolerated for a row that was already dismissed
            // (for example before Grip sync existed) but is not Tolerated in Grip.
            if ($entry && ($changed > 0 || ($entry['status'] ?? '') === 'dismissed')) {
                $gt = setGripSanctionForRow($entry, 'Tolerated', 'Dismissed in FairTPRM Shadow SaaS', $user, $auth);
                gripWritebackForRow($entry);
                if ($gt === true) {
                    $success .= ' ' . t('shadow-saas.grip_tolerated_count', 1);
                } elseif (is_string($gt)) {
                    $error = t('shadow-saas.grip_tolerate_failed', $entry['vendor_name']);
                }
            }
        } catch (Exception $e) {
            $error = t('shadow-saas.' . $dk . '_failed');
        }

    } elseif (isset($_POST['action']) && $_POST['action'] === 'deny_zscaler' && !empty($_POST['deny_id'])) {
        require __DIR__ . '/actions/deny-zscaler.php';
    } elseif (isset($_POST['action']) && in_array($_POST['action'], ['deny_zscaler_oneoff', 'allow_zscaler_oneoff'], true)) {
        // One-off domain push/pull against the Zscaler URL Category — not tied to a shadow_saas row.
        $oneoffDomain = trim((string)($_POST['oneoff_domain'] ?? ''));
        $isDeny = ($_POST['action'] === 'deny_zscaler_oneoff');
        if ($oneoffDomain === '') {
            $error = t('shadow-saas.domain_required');
        } else {
            try {
                require_once __DIR__ . '/../../classes/ZscalerService.php';
                $zsvc = new ZscalerService();
                if (!$zsvc->isEnabled()) {
                    $error = t('shadow-saas.zscaler_not_enabled_config');
                } else {
                    $result = $isDeny ? $zsvc->denyDomain($oneoffDomain) : $zsvc->allowDomain($oneoffDomain);
                    if ($result['success']) {
                        $auth->audit($user['id'], $isDeny ? 'shadow_saas_zscaler_deny_oneoff' : 'shadow_saas_zscaler_allow_oneoff', 'shadow_saas', null, [
                            'domain' => $oneoffDomain,
                            'category' => $zsvc->getUrlCategory(),
                        ]);
                        $success = 'Zscaler: ' . $result['message'];
                    } else {
                        $error = 'Zscaler ' . ($isDeny ? 'deny' : 'allow') . ' failed: ' . $result['message'];
                    }
                }
            } catch (Exception $e) {
                error_log('Shadow SaaS one-off Zscaler error: ' . $e->getMessage());
                $error = 'Failed to update Zscaler: ' . $e->getMessage();
            }
        }

    } elseif (isset($_POST['action']) && $_POST['action'] === 'allow_zscaler' && !empty($_POST['allow_id'])) {
        require __DIR__ . '/actions/allow-zscaler.php';
    } elseif (isset($_POST['action']) && $_POST['action'] === 'undismiss' && !empty($_POST['undismiss_id'])) {
        // Restore a dismissed entry
        $undismissId = intval($_POST['undismiss_id']);
        try {
            $entry = $db->fetchOne("SELECT * FROM shadow_saas WHERE id = :id", [':id' => $undismissId]);
            $changed = $db->query(
                "UPDATE shadow_saas SET status = 'pending' WHERE id = ? AND status = 'dismissed'",
                [$undismissId]
            )->rowCount();
            $success = t('shadow-saas.entry_restored');
            if ($changed > 0 && $entry) {
                $gt = setGripSanctionForRow($entry, 'UnderReview', 'Restored for review in FairTPRM Shadow SaaS', $user, $auth);
                gripWritebackForRow($entry);
                if ($gt === true) {
                    $success .= ' ' . t('shadow-saas.grip_review_count', 1);
                } elseif (is_string($gt)) {
                    $error = t('shadow-saas.grip_review_failed', $entry['vendor_name']);
                }
            }
        } catch (Exception $e) {
            $error = t('shadow-saas.restore_failed');
        }

    } elseif (isset($_POST['action']) && $_POST['action'] === 'scan_selected' && !empty($_POST['selected'])) {
        // Scan selected entries (queue for rescore)
        $selectedIds = array_map('intval', (array)$_POST['selected']);
        $queued = 0;
        $skippedNoDomain = 0;
        $skippedAlready = 0;
        foreach ($selectedIds as $sid) {
            $entry = $db->fetchOne(
                "SELECT id, vendor_domain, rescore_status FROM shadow_saas WHERE id = :id AND status = 'pending'",
                [':id' => $sid]
            );
            if (!$entry) continue;
            if (empty($entry['vendor_domain'])) {
                $skippedNoDomain++;
                continue;
            }
            if (!empty($entry['rescore_status']) && in_array($entry['rescore_status'], ['rescoring', 'processing'])) {
                $skippedAlready++;
                continue;
            }
            try {
                $db->query(
                    "UPDATE shadow_saas SET rescore_status = 'rescoring', rescore_started_at = NOW() WHERE id = ?",
                    [$sid]
                );
                $queued++;
            } catch (Exception $e) {
                error_log("Shadow SaaS scan #{$sid}: " . $e->getMessage());
            }
        }
        if ($queued > 0) {
            $auth->audit($user['id'], 'shadow_saas_scan', 'shadow_saas', null, [
                'new' => ['queued_count' => $queued, 'ids' => $selectedIds]
            ]);
            $success = "{$queued} entry(ies) queued for scanning. Background scoring will begin shortly.";
        }
        if ($skippedNoDomain > 0) {
            $success .= " {$skippedNoDomain} skipped (no domain).";
        }
        if ($skippedAlready > 0) {
            $success .= " {$skippedAlready} already scanning.";
        }

    } elseif (isset($_POST['action']) && $_POST['action'] === 'privacy_review_selected' && !empty($_POST['selected'])) {
        // Force an AI privacy review of the selected rows (background, capped).
        $selectedIds = array_slice(array_values(array_unique(array_map('intval', (array)$_POST['selected']))), 0, 500);
        $items = [];
        $noDomain = 0;
        foreach ($selectedIds as $sid) {
            $r = $db->fetchOne("SELECT vendor_name, vendor_domain FROM shadow_saas WHERE id = :id", [':id' => $sid]);
            if (!$r) continue;
            $d = VendorPrivacyService::normDomain($r['vendor_domain'] ?? '');
            if ($d === '') { $noDomain++; continue; }
            $items[$d] = (string)$r['vendor_name'];
        }
        $over = max(0, count($items) - VendorPrivacyService::MANUAL_MAX);
        [$queued, $why] = VendorPrivacyService::requestReview($db, $items, (int)$user['id']);
        if ($queued > 0) {
            $auth->audit($user['id'], 'vendor_privacy_review_requested', 'shadow_saas', null, ['new' => ['domains' => array_slice(array_keys($items), 0, VendorPrivacyService::MANUAL_MAX)]]);
        }
        if ($why !== null && $queued === 0) {
            $error = t('vendor-privacy.' . $why);
        } else {
            $success = t('vendor-privacy.queued', $queued);
            if ($over > 0) $success .= ' ' . t('vendor-privacy.queued_over', VendorPrivacyService::MANUAL_MAX, $over);
            if ($noDomain > 0) $success .= ' ' . t('vendor-privacy.queued_no_domain', $noDomain);
            if ($why !== null) $error = t('vendor-privacy.' . $why);
        }

    } elseif (isset($_POST['action']) && $_POST['action'] === 'dismiss_selected' && !empty($_POST['selected'])) {
        // Dismiss selected entries
        $selectedIds = array_map('intval', (array)$_POST['selected']);
        $dismissed = 0;
        $gripTolerated = 0;
        $gripQueued = 0;
        $gripFailed = [];
        $inlineLeft = SHADOW_SAAS_GRIP_INLINE_WRITES;
        foreach ($selectedIds as $sid) {
            try {
                $entry = $db->fetchOne("SELECT * FROM shadow_saas WHERE id = :id", [':id' => $sid]);
                if (!$entry) continue;
                $changed = $db->query("UPDATE shadow_saas SET status = 'dismissed' WHERE id = ? AND status IN ('pending', 'unsanctioned')", [$sid])->rowCount();
                // Rows already dismissed are re-asserted in Grip too.
                if ($changed > 0 || ($entry['status'] ?? '') === 'dismissed') {
                    $dismissed++;
                    if ($inlineLeft > 0) {
                        $gt = setGripSanctionForRow($entry, 'Tolerated', 'Dismissed in FairTPRM Shadow SaaS', $user, $auth);
                        gripWritebackForRow($entry);
                        if ($gt !== null) $inlineLeft--;
                        if ($gt === true) {
                            $gripTolerated++;
                        } elseif (is_string($gt)) {
                            $gripFailed[] = $entry['vendor_name'];
                        }
                    } elseif (shadowSaasGrip()->isEnabled() && shadowSaasGrip()->queueSanction($entry, 'Tolerated', (int)$user['id'])) {
                        $gripQueued++;
                    }
                }
            } catch (Exception $e) {
                error_log("Shadow SaaS dismiss #{$sid}: " . $e->getMessage());
            }
        }
        if ($dismissed > 0) {
            $auth->audit($user['id'], 'shadow_saas_dismiss_selected', 'shadow_saas', null, [
                'new' => ['dismissed_count' => $dismissed, 'ids' => $selectedIds]
            ]);
            $success = t('shadow-saas.bulk_' . $dkd, $dismissed);
            if ($gripTolerated > 0) {
                $success .= ' ' . t('shadow-saas.grip_tolerated_count', $gripTolerated);
            }
            if ($gripQueued > 0) {
                $success .= ' ' . t('shadow-saas.grip_queued', $gripQueued);
            }
        }
        if ($gripFailed) {
            $error = t('shadow-saas.grip_tolerate_failed', implode(', ', $gripFailed));
        }

    } elseif (isset($_POST['action']) && $_POST['action'] === 'restore_selected' && !empty($_POST['selected'])) {
        // Restore selected dismissed entries
        $selectedIds = array_map('intval', (array)$_POST['selected']);
        $restored = 0;
        $gripReviewed = 0;
        $gripQueued = 0;
        $gripFailed = [];
        $inlineLeft = SHADOW_SAAS_GRIP_INLINE_WRITES;
        foreach ($selectedIds as $sid) {
            try {
                $entry = $db->fetchOne("SELECT * FROM shadow_saas WHERE id = :id", [':id' => $sid]);
                if (!$entry) continue;
                $changed = $db->query("UPDATE shadow_saas SET status = 'pending' WHERE id = ? AND status = 'dismissed'", [$sid])->rowCount();
                if ($changed > 0) {
                    $restored++;
                    if ($inlineLeft > 0) {
                        $gt = setGripSanctionForRow($entry, 'UnderReview', 'Restored for review in FairTPRM Shadow SaaS', $user, $auth);
                        gripWritebackForRow($entry);
                        if ($gt !== null) $inlineLeft--;
                        if ($gt === true) {
                            $gripReviewed++;
                        } elseif (is_string($gt)) {
                            $gripFailed[] = $entry['vendor_name'];
                        }
                    } elseif (shadowSaasGrip()->isEnabled() && shadowSaasGrip()->queueSanction($entry, 'UnderReview', (int)$user['id'])) {
                        $gripQueued++;
                    }
                }
            } catch (Exception $e) {
                error_log("Shadow SaaS restore #{$sid}: " . $e->getMessage());
            }
        }
        if ($restored > 0) {
            $auth->audit($user['id'], 'shadow_saas_restore_selected', 'shadow_saas', null, [
                'new' => ['restored_count' => $restored, 'ids' => $selectedIds]
            ]);
            $success = "{$restored} entry(ies) restored to pending.";
            if ($gripReviewed > 0) {
                $success .= ' ' . t('shadow-saas.grip_review_count', $gripReviewed);
            }
            if ($gripQueued > 0) {
                $success .= ' ' . t('shadow-saas.grip_queued', $gripQueued);
            }
        }
        if ($gripFailed) {
            $error = t('shadow-saas.grip_review_failed', implode(', ', $gripFailed));
        }

    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_selected' && !empty($_POST['selected'])) {
        // Delete selected entries
        $selectedIds = array_map('intval', (array)$_POST['selected']);
        $deleted = 0;
        foreach ($selectedIds as $sid) {
            try {
                $db->query("DELETE FROM shadow_saas WHERE id = ? AND status IN ('pending', 'dismissed', 'unsanctioned')", [$sid]);
                $deleted++;
            } catch (Exception $e) {
                error_log("Shadow SaaS delete #{$sid}: " . $e->getMessage());
            }
        }
        if ($deleted > 0) {
            $auth->audit($user['id'], 'shadow_saas_delete', 'shadow_saas', null, [
                'new' => ['deleted_count' => $deleted, 'ids' => $selectedIds]
            ]);
            $success = "{$deleted} entry(ies) deleted.";
        }

    } elseif (isset($_POST['action']) && $_POST['action'] === 'edit_entry' && !empty($_POST['edit_id'])) {
        require __DIR__ . '/actions/edit-entry.php';
    } elseif (isset($_POST['action']) && $_POST['action'] === 'add_entry') {
        require __DIR__ . '/actions/add-entry.php';
    }
}
