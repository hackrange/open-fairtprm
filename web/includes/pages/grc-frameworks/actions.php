<?php
// grc-frameworks.php: POST actions on framework requirements. Included in place; runs in the page's scope.
// POST handlers for framework requirement management
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$readOnly) {
    if (!$security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $msg = t('grc_frameworks.invalid_csrf');
        $msgType = 'danger';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'delete_framework') {
            $fwId = (int)($_POST['framework_id'] ?? 0);
            if ($fwId > 0) {
                // Prevent deletion of template-generated frameworks
                $fwCheck = $grc->getFramework($fwId);
                if ($fwCheck && !empty($fwCheck['generated_from'])) {
                    $msg = t('grc_frameworks.template_no_delete');
                    $msgType = 'danger';
                } else {
                    $result = $grc->deleteFramework($fwId);
                    if ($result['success']) {
                        $msg = t('grc_frameworks.msg_framework_deleted_prefix') . e($result['name']) . t('grc_frameworks.msg_framework_deleted_suffix');
                        $msgType = 'success';
                    } else {
                        $msg = e($result['error']);
                        $msgType = 'danger';
                    }
                }
            }
        } elseif ($action === 'regenerate_framework') {
            $fwId = (int)($_POST['framework_id'] ?? 0);
            if ($fwId > 0) {
                $result = $grc->regenerateFramework($fwId);
                if ($result['success']) {
                    $msg = t('grc_frameworks.msg_regenerated_prefix') . (int)$result['count'] . t('grc_frameworks.msg_regenerated_suffix');
                    $msgType = 'success';
                } else {
                    $msg = e($result['error']);
                    $msgType = 'danger';
                }
            }
        } elseif ($action === 'seed_descriptions') {
            // Seed descriptions from catalog data for a specific framework
            $fwId = (int)($_POST['framework_id'] ?? 0);
            if ($fwId > 0) {
                $fw = $grc->getFramework($fwId);
                if ($fw) {
                    $catalogCode = $fw['generated_from'] ?: $fw['code'];
                    $catalogDir = __DIR__ . '/../../data/catalog';
                    $catalogData = null;
                    foreach (glob($catalogDir . '*.php') as $catFile) {
                        $cat = include $catFile;
                        if (is_array($cat) && ($cat['code'] ?? '') === $catalogCode) {
                            $catalogData = $cat;
                            break;
                        }
                    }
                    if ($catalogData && !empty($catalogData['requirements'])) {
                        // Build ref => description lookup from catalog
                        $catalogDescs = [];
                        foreach ($catalogData['requirements'] as $cr) {
                            $ref = trim($cr['ref'] ?? '');
                            $desc = trim($cr['description'] ?? '');
                            if ($ref !== '' && $desc !== '') {
                                $catalogDescs[$ref] = $desc;
                            }
                        }
                        // Update requirements that are missing descriptions
                        $reqs = $grc->getAllRequirements($fwId);
                        $updated = 0;
                        foreach ($reqs as $r) {
                            if (!empty(trim($r['description'] ?? ''))) continue;
                            $ref = $r['requirement_ref'];
                            if (isset($catalogDescs[$ref])) {
                                $db->query(
                                    'UPDATE grc_framework_requirements SET description = :desc, updated_at = NOW() WHERE id = :id',
                                    [':desc' => $catalogDescs[$ref], ':id' => (int)$r['id']]
                                );
                                $updated++;
                            }
                        }
                        if ($updated > 0) {
                            $msg = t('grc_frameworks.msg_seeded_prefix') . $updated . t('grc_frameworks.msg_seeded_suffix');
                            $msgType = 'success';
                        } else {
                            $msg = t('grc_frameworks.catalog_no_descriptions');
                            $msgType = 'warning';
                        }
                    } else {
                        $msg = t('grc_frameworks.msg_no_catalog_prefix') . e($catalogCode) . t('grc_frameworks.msg_no_catalog_suffix');
                        $msgType = 'danger';
                    }
                }
            }
        } elseif ($action === 'add_requirement') {
            $frameworkId = (int)($_POST['framework_id'] ?? 0);
            $parentId = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
            $reqRef = trim($_POST['requirement_ref'] ?? '');
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $sortOrder = (int)($_POST['sort_order'] ?? 0);

            if ($frameworkId > 0 && $reqRef !== '' && $title !== '') {
                $insertData = [
                    'framework_id' => $frameworkId,
                    'requirement_ref' => $reqRef,
                    'title' => $title,
                    'description' => $description !== '' ? $description : null,
                    'sort_order' => $sortOrder,
                ];
                if ($parentId !== null) {
                    $insertData['parent_id'] = $parentId;
                }
                $db->insert('grc_framework_requirements', $insertData);
                $msg = t('grc_frameworks.requirement_added');
                $msgType = 'success';
            } else {
                $msg = t('grc_frameworks.fw_ref_title_required');
                $msgType = 'danger';
            }
        } elseif ($action === 'generate_from_catalog') {
            $catalogCode = trim($_POST['catalog_code'] ?? '');
            $scopeId = !empty($_POST['scope_id']) ? (int)$_POST['scope_id'] : null;
            if ($catalogCode !== '') {
                $result = $grc->generateFromCatalog($catalogCode, $scopeId, $user['id']);
                if ($result['success']) {
                    $msg = t('grc_frameworks.msg_generated_prefix') . (int)$result['count'] . t('grc_frameworks.msg_generated_middle') . '<a href="?framework_id=' . (int)$result['framework_id'] . '">' . t('grc_frameworks.view_requirements') . '</a>';
                    $msgType = 'success';
                } else {
                    $msg = e($result['error']);
                    $msgType = 'danger';
                }
            }
        } elseif ($action === 'edit_requirement') {
            $reqId = (int)($_POST['requirement_id'] ?? 0);
            $reqRef = trim($_POST['requirement_ref'] ?? '');
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $sortOrder = (int)($_POST['sort_order'] ?? 0);

            if ($reqId > 0 && $reqRef !== '' && $title !== '') {
                $db->update('grc_framework_requirements', [
                    'requirement_ref' => $reqRef,
                    'title' => $title,
                    'description' => $description !== '' ? $description : null,
                    'sort_order' => $sortOrder,
                ], 'id = :id', [':id' => $reqId]);
                // PRG redirect back to framework view
                $editedReq = $db->fetchOne('SELECT framework_id FROM grc_framework_requirements WHERE id = :id', [':id' => $reqId]);
                $fwId = $editedReq ? (int)$editedReq['framework_id'] : 0;
                $_SESSION['flash_msg'] = t('grc_frameworks.requirement_updated');
                $_SESSION['flash_type'] = 'success';
                header('Location: grc-frameworks.php?framework_id=' . $fwId);
                exit;
            } else {
                $msg = t('grc_frameworks.ref_title_required');
                $msgType = 'danger';
            }
        }
        $csrfToken = $security->generateCSRFToken();
    }
}

