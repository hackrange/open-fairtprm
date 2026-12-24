<?php
// shadow-saas.php: Action: add a Shadow SaaS row by hand. Included in place; runs in the page's scope.
        // Add a single entry manually
        $addName = trim($_POST['add_vendor_name'] ?? '');
        $addDomain = trim($_POST['add_vendor_domain'] ?? '');
        $addRm = trim($_POST['add_relationship_manager'] ?? '');
        $addUsers = trim($_POST['add_number_of_users'] ?? '');
        $addCategory = trim($_POST['add_application_category'] ?? '');
        $addBreaches = trim($_POST['add_breaches_in_three_years'] ?? '');
        $addDl = trim($_POST['add_downloadbytes'] ?? '');
        $addUl = trim($_POST['add_uploadbytes'] ?? '');
        $addFs = (string)shadowSaasYesNo((string)($_POST['add_filesharing'] ?? ''));
        $addMfa = (string)shadowSaasYesNo((string)($_POST['add_mfasupport'] ?? ''));
        $addDesc = trim($_POST['add_description'] ?? '');
        $addRisk = trim($_POST['add_risk_score'] ?? '');
        $addRiskType = trim($_POST['add_risk_type'] ?? '');

        if ($addName === '') {
            $error = t('shadow-saas.vendor_name_required');
        } else {
            // Clean domain
            if ($addDomain !== '') {
                $addDomain = preg_replace('#^https?://#i', '', $addDomain);
                $addDomain = preg_replace('#/.*$#', '', $addDomain);
                $addDomain = strtolower(trim($addDomain));
            }

            // Check for existing vendor with same domain
            if ($addDomain !== '') {
                $existingVendor = $db->fetchOne(
                    "SELECT id FROM vendor_onboarding_requests WHERE vendor_domain = :domain AND status != 'inactive'",
                    [':domain' => $addDomain]
                );
                if ($existingVendor) {
                    $error = t('shadow-saas.active_vendor_exists');
                }
                if (empty($error)) {
                    $existingShadow = $db->fetchOne(
                        "SELECT id FROM shadow_saas WHERE vendor_domain = :domain",
                        [':domain' => $addDomain]
                    );
                    if ($existingShadow) {
                        $error = t('shadow-saas.shadow_entry_exists');
                    }
                }
            }

            if (empty($error)) {
                try {
                    $insertData = [
                        'vendor_name' => $addName,
                        'vendor_domain' => $addDomain ?: null,
                        'description' => $addDesc ?: null,
                        'risk_score' => ($addRisk !== '' && is_numeric($addRisk)) ? (int)$addRisk : null,
                        'risk_type' => $addRiskType ?: null,
                        'relationship_manager' => $addRm ?: null,
                        'number_of_users' => ($addUsers !== '' && is_numeric($addUsers)) ? (int)$addUsers : null,
                        'application_category' => $addCategory ?: null,
                        'breaches_in_three_years' => ($addBreaches !== '' && is_numeric($addBreaches)) ? (int)$addBreaches : null,
                        'downloadbytes' => ($addDl !== '' && is_numeric($addDl)) ? (int)$addDl : null,
                        'uploadbytes' => ($addUl !== '' && is_numeric($addUl)) ? (int)$addUl : null,
                        'filesharing' => $addFs ?: null,
                        'filesharing_source' => $addFs !== '' ? 'manual' : null,
                        'mfasupport' => $addMfa ?: null,
                        'status' => 'pending',
                        'created_by' => $user['id'],
                    ];
                    $db->insert('shadow_saas', $insertData);
                    $auth->audit($user['id'], 'shadow_saas_add', 'shadow_saas', null, [
                        'new' => ['vendor_name' => $addName, 'vendor_domain' => $addDomain]
                    ]);
                    $success = t('shadow-saas.entry_added');
                } catch (Exception $e) {
                    error_log('Shadow SaaS add entry: ' . $e->getMessage());
                    $error = t('shadow-saas.add_failed');
                }
            }
        }
