<?php
// shadow-saas.php: Action: edit a Shadow SaaS row. Included in place; runs in the page's scope.
        // Edit a single entry
        $editId = intval($_POST['edit_id']);
        $editName = trim($_POST['edit_vendor_name'] ?? '');
        $editDomain = trim($_POST['edit_vendor_domain'] ?? '');
        $editRm = trim($_POST['edit_relationship_manager'] ?? '');
        $editUsers = trim($_POST['edit_number_of_users'] ?? '');
        $editCategory = trim($_POST['edit_application_category'] ?? '');
        $editBreaches = trim($_POST['edit_breaches_in_three_years'] ?? '');
        $editDl = trim($_POST['edit_downloadbytes'] ?? '');
        $editUl = trim($_POST['edit_uploadbytes'] ?? '');
        $editFs = trim($_POST['edit_filesharing'] ?? '');
        $editMfa = trim($_POST['edit_mfasupport'] ?? '');
        $editDesc = trim($_POST['edit_description'] ?? '');
        $editRisk = trim($_POST['edit_risk_score'] ?? '');
        $editRiskType = trim($_POST['edit_risk_type'] ?? '');

        if ($editName === '') {
            $error = t('shadow-saas.vendor_name_required');
        } else {
            // Clean domain
            if ($editDomain !== '') {
                $editDomain = preg_replace('#^https?://#i', '', $editDomain);
                $editDomain = preg_replace('#/.*$#', '', $editDomain);
                $editDomain = strtolower(trim($editDomain));
            }
            try {
                $prevFs = $db->fetchOne("SELECT filesharing, mfasupport FROM shadow_saas WHERE id = ?", [$editId]);
                // Yes, No or empty; an older value that is neither stays unless the person picks something else.
                $editFs = shadowSaasYesNo($editFs) ?? (string)($prevFs['filesharing'] ?? '');
                $editMfa = shadowSaasYesNo($editMfa) ?? (string)($prevFs['mfasupport'] ?? '');
                $db->query(
                    "UPDATE shadow_saas SET vendor_name = ?, vendor_domain = ?, description = ?, risk_score = ?, risk_type = ?, relationship_manager = ?, number_of_users = ?, application_category = ?, breaches_in_three_years = ?, downloadbytes = ?, uploadbytes = ?, filesharing = ?, mfasupport = ? WHERE id = ?",
                    [
                        $editName,
                        $editDomain ?: null,
                        $editDesc ?: null,
                        ($editRisk !== '' && is_numeric($editRisk)) ? (int)$editRisk : null,
                        $editRiskType ?: null,
                        $editRm ?: null,
                        ($editUsers !== '' && is_numeric($editUsers)) ? (int)$editUsers : null,
                        $editCategory ?: null,
                        ($editBreaches !== '' && is_numeric($editBreaches)) ? (int)$editBreaches : null,
                        ($editDl !== '' && is_numeric($editDl)) ? (int)$editDl : null,
                        ($editUl !== '' && is_numeric($editUl)) ? (int)$editUl : null,
                        $editFs ?: null,
                        $editMfa ?: null,
                        $editId
                    ]
                );
                // File Sharing changed by hand: it is now the person's value and
                // the AI privacy review leaves it alone. Cleared: AI may fill it.
                if ($prevFs && $editFs !== (string)($prevFs['filesharing'] ?? '')) {
                    $db->query("UPDATE shadow_saas SET filesharing_source = ? WHERE id = ?", [$editFs !== '' ? 'manual' : null, $editId]);
                }
                $success = t('shadow-saas.entry_updated');
            } catch (Exception $e) {
                $error = t('shadow-saas.update_failed');
            }
        }

