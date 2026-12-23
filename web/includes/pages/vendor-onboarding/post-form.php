<?php
// vendor-onboarding: onboarding form actions: delete, status changes, approve, submit, vendor fields, custom data.
        $action = $_POST['action'] ?? '';

        // DELETE: The nuclear option. Wipes stakeholder links first, then the request itself.
        // Owners can only delete drafts; admins/cyber_tprm can delete any status.
        if ($action === 'delete' && $canDelete && $editMode && $requestId > 0) {
            if (!$canDeleteAll && $request['status'] !== 'draft') {
                $error = t('vendor-onboarding.err_delete_draft_only');
            } else {
            try {
                $vendorName = $request['vendor_name'] ?? '';
                $auth->audit($user['id'], 'vendor_delete', 'vendor_onboarding_requests', $requestId, [
                    'old' => ['vendor_name' => $vendorName, 'status' => $request['status'] ?? '']
                ]);
                $db->query('DELETE FROM vendor_assessment_responses WHERE assessment_id IN (SELECT id FROM vendor_assessments WHERE vendor_request_id = :rid)', [':rid' => $requestId]);
                $db->delete('vendor_assessments', 'vendor_request_id = :rid', [':rid' => $requestId]);
                $db->delete('vendor_onboarding_stakeholders', 'request_id = :rid', [':rid' => $requestId]);
                $db->delete('vendor_onboarding_requests', 'id = :id', [':id' => $requestId]);
                redirect('vendor-onboarding-list.php?success=deleted');
            } catch (Exception $e) {
                error_log('Delete error: ' . $e->getMessage());
                $error = t('vendor-onboarding.err_delete_request_failed');
            }
            }
        }

        // DEACTIVATE: Soft-delete basically. Marks the request as inactive with a timestamp
        // and who pulled the trigger. The data sticks around for audit purposes.
        if ($action === 'deactivate' && $canDeactivate && $editMode && $requestId > 0) {
            try {
                $db->update('vendor_onboarding_requests', [
                    'status' => 'inactive',
                    'marked_inactive_at' => date('Y-m-d H:i:s'),
                    'marked_inactive_by' => $user['id']
                ], 'id = :id', [':id' => $requestId]);
                $auth->audit($user['id'], 'vendor_deactivate', 'vendor_onboarding_requests', $requestId, [
                    'old' => ['status' => $request['status'] ?? ''],
                    'new' => ['status' => 'inactive', 'vendor_name' => $request['vendor_name'] ?? '']
                ]);
                redirect('vendor-onboarding-list.php?success=deactivated');
            } catch (Exception $e) {
                error_log('Deactivate error: ' . $e->getMessage());
                $error = t('vendor-onboarding.err_deactivate_request_failed');
            }
        }

        // SET IN REVIEW: Moves the status to "in_review" -- the cyber team is now looking at it.
        if ($action === 'set_in_review' && $canApprove && $editMode && $requestId > 0) {
            if (!in_array($request['status'], ['submitted', 'approved', 'inactive'])) {
                $error = t('vendor-onboarding.err_mark_in_review_status');
            } else {
                try {
                    $db->update('vendor_onboarding_requests', [
                        'status' => 'in_review'
                    ], 'id = :id', [':id' => $requestId]);
                    $auth->audit($user['id'], 'vendor_set_in_review', 'vendor_onboarding_requests', $requestId, [
                        'old' => ['status' => $request['status']],
                        'new' => ['status' => 'in_review', 'vendor_name' => $request['vendor_name'] ?? '']
                    ]);
                    redirect('vendor-onboarding-list.php?success=in_review');
                } catch (Exception $e) {
                    error_log('In Review error: ' . $e->getMessage());
                    $error = t('vendor-onboarding.err_mark_in_review_failed');
                }
            }
        }

        // FORCE AI REVIEW: for vendors flagged "Services Use AI", move the request
        // into the ai_review status so the AI-usage review can proceed.
        if ($action === 'force_ai_review' && $canApprove && $editMode && $requestId > 0) {
            if (($request['vendor_use_ai'] ?? '') !== 'yes') {
                $error = t('vendor-onboarding.err_ai_review_requires_ai');
            } elseif (($request['status'] ?? '') === 'ai_review') {
                $error = t('vendor-onboarding.err_already_in_ai_review');
            } else {
                try {
                    $db->update('vendor_onboarding_requests', [
                        'status' => 'ai_review'
                    ], 'id = :id', [':id' => $requestId]);
                    $auth->audit($user['id'], 'vendor_force_ai_review', 'vendor_onboarding_requests', $requestId, [
                        'old' => ['status' => $request['status']],
                        'new' => ['status' => 'ai_review', 'vendor_name' => $request['vendor_name'] ?? '']
                    ]);
                    redirect('vendor-onboarding.php?id=' . $requestId . '&success_ai_review=1');
                } catch (Exception $e) {
                    error_log('Force AI Review error: ' . $e->getMessage());
                    $error = t('vendor-onboarding.err_move_ai_review_failed');
                }
            }
        }

        // SET DRAFT: Reactivates an inactive vendor back to draft status.
        if ($action === 'set_draft' && $canApprove && $editMode && $requestId > 0) {
            if ($request['status'] !== 'inactive') {
                $error = t('vendor-onboarding.err_back_to_draft_status');
            } else {
                try {
                    $db->update('vendor_onboarding_requests', [
                        'status' => 'draft'
                    ], 'id = :id', [':id' => $requestId]);
                    $auth->audit($user['id'], 'vendor_set_draft', 'vendor_onboarding_requests', $requestId, [
                        'old' => ['status' => 'inactive'],
                        'new' => ['status' => 'draft', 'vendor_name' => $request['vendor_name'] ?? '']
                    ]);
                    redirect('vendor-onboarding.php?id=' . $requestId . '&success_reactivated=1');
                } catch (Exception $e) {
                    error_log('Set Draft error: ' . $e->getMessage());
                    $error = t('vendor-onboarding.err_back_to_draft_failed');
                }
            }
        }

        // APPROVE: Sets status to 'approved' and calculates annual review due date.
        if (($action === 'approve' || $action === 'set_approved') && $canApprove && $editMode && $requestId > 0) {
            if (!in_array($request['status'], ['draft', 'submitted', 'in_review', 'inactive'])) {
                $error = t('vendor-onboarding.err_approve_status');
            } else {
                try {
                    $approvalDate = date('Y-m-d H:i:s');
                    $reviewDueDate = date('Y-m-d', strtotime('+365 days'));

                    $updateData = [
                        'status' => 'approved',
                        'submitted_at' => $approvalDate,
                        'last_annual_review_due' => $reviewDueDate
                    ];
                    // If vendor_id is null, assign placeholder vendor_id
                    if (empty($request['vendor_id']) || $request['vendor_id'] === null) {
                        $updateData['vendor_id'] = 99999;
                    }
                    $db->update('vendor_onboarding_requests', $updateData, 'id = :id', [':id' => $requestId]);
                    $auth->audit($user['id'], 'vendor_approve', 'vendor_onboarding_requests', $requestId, [
                        'old' => ['status' => $request['status']],
                        'new' => ['status' => 'approved', 'vendor_name' => $request['vendor_name'] ?? '', 'review_due' => $reviewDueDate]
                    ]);
                    // Workflow rules "When a vendor is approved": create and send their assessments.
                    try {
                        require_once APP_ROOT . '/includes/classes/VendorAssessmentService.php';
                        (new VendorAssessmentService())->processVendorApprovedTriggers($requestId, (int)$user['id']);
                    } catch (Throwable $e) {
                        error_log('Vendor-approved workflow rules failed for vendor ' . $requestId . ': ' . $e->getMessage());
                    }
                    redirect('vendor-onboarding-list.php?success=approved');
                } catch (Exception $e) {
                    error_log('Approve error: ' . $e->getMessage());
                    $error = t('vendor-onboarding.err_approve_failed');
                }
            }
        }

        // SUBMIT FOR REVIEW: Reads VID/VSU status from DB (not POST), validates, sets status=submitted.
        if ($action === 'submit_for_review' && $canEdit && $editMode && $requestId > 0) {
            if ($request['status'] !== 'draft') {
                $error = t('vendor-onboarding.err_submit_draft_only');
            } else {
                $vsuOnboarded = $request['vsu_onboarded'] ?? '';
                $vendorId = $request['vendor_id'] ?? '';

                if ($vsuOnboarded !== 'yes') {
                    $error = t('vendor-onboarding.err_submit_requires_vsu');
                } elseif (empty($vendorId) || !preg_match('/^\d{4,8}$/', $vendorId)) {
                    $error = t('vendor-onboarding.err_submit_requires_vid');
                } else {
                    try {
                        $db->update('vendor_onboarding_requests', [
                            'status' => 'submitted',
                            'submitted_at' => date('Y-m-d H:i:s')
                        ], 'id = :id', [':id' => $requestId]);
                        $auth->audit($user['id'], 'vendor_submit', 'vendor_onboarding_requests', $requestId, [
                            'old' => ['status' => 'draft'],
                            'new' => ['status' => 'submitted', 'vendor_name' => $request['vendor_name'] ?? '']
                        ]);
                        redirect('vendor-onboarding-list.php?success=submitted');
                    } catch (Exception $e) {
                        error_log('Submit for review error: ' . $e->getMessage());
                        $error = t('vendor-onboarding.err_submit_failed');
                    }
                }
            }
        }

        // UPDATE VENDOR FIELDS: Generic handler for inline card editing modals.
        if ($action === 'update_vendor_fields' && ($canEdit || $canEditProcurementFields) && $editMode && $requestId > 0) {
            $allowedFields = [
                'vendor_name', 'vendor_domain', 'vendor_sisterdomains', 'vendor_id', 'vendor_type',
                'vsu_onboarded', 'relationship_manager', 'expected_procurement_date',
                'product_service_description', 'target_user_count',
                'primary_contact_email', 'primary_contact_details',
                'primary_contact_title', 'primary_contact_phone', 'vat_number',
                'nda_in_place', 'vendor_competitors',
                'cost_center', 'project',
                'pii_record_count', 'spii_record_count', 'sox_record_count',
                'business_impact', 'unauthorized_disclosure_impact',
                'unauthorized_disclosure_justification', 'unauthorized_modification_impact',
                'disruption_impact',
                'confidential_info_shared', 'confidential_info_justification',
                'cross_border_transfer', 'cross_border_justification',
                'offsite_data_hosting', 'offsite_data_justification',
                'remote_network_access', 'remote_access_justification',
                'source_code_access', 'source_code_justification',
                'critical_business_function', 'critical_function_justification',
                'saml_sso_support', 'is_saas', 'vendor_use_ai', 'additional_information',
            ];

            // Numeric fields that must be NULL (not empty string) for DECIMAL/INT columns
            $numericFields = [
                'pii_record_count', 'spii_record_count', 'sox_record_count',
                'business_impact', 'target_user_count', 'cost_center',
            ];

            // Human-readable labels for validation messages
            $fieldLabels = [
                'vendor_name' => 'Vendor Name', 'vendor_domain' => 'Vendor Domain',
                'vendor_sisterdomains' => 'Sister/Subdomains', 'vendor_id' => 'Vendor ID',
                'vendor_type' => 'Vendor Type', 'vsu_onboarded' => 'Procurement Onboarding',
                'relationship_manager' => 'Relationship Manager',
                'expected_procurement_date' => 'Expected Procurement Date',
                'product_service_description' => 'Product/Service Description',
                'target_user_count' => 'Target User Count',
                'primary_contact_email' => 'Primary Contact Email',
                'primary_contact_details' => 'Contact Name',
                'primary_contact_title' => 'Contact Title',
                'primary_contact_phone' => 'Contact Phone', 'vat_number' => 'VAT Number',
                'nda_in_place' => 'NDA in Place', 'vendor_competitors' => 'Competitors',
                'pii_record_count' => 'PII Records', 'spii_record_count' => 'SPII Records',
                'sox_record_count' => 'SOX Records', 'business_impact' => 'Business Impact (USD)',
                'unauthorized_disclosure_impact' => 'Disclosure Impact',
                'unauthorized_disclosure_justification' => 'Disclosure Justification',
                'unauthorized_modification_impact' => 'Modification Impact',
                'disruption_impact' => 'Disruption Impact',
                'confidential_info_shared' => 'Confidential Info Shared',
                'confidential_info_justification' => 'Confidential Info Justification',
                'cross_border_transfer' => 'Cross-Border Transfer',
                'cross_border_justification' => 'Cross-Border Justification',
                'offsite_data_hosting' => 'Off-site Data Hosting',
                'offsite_data_justification' => 'Off-site Data Justification',
                'remote_network_access' => 'Remote Network Access',
                'remote_access_justification' => 'Remote Access Justification',
                'source_code_access' => 'Source Code Access',
                'source_code_justification' => 'Source Code Justification',
                'critical_business_function' => 'Critical Business Function',
                'critical_function_justification' => 'Critical Function Justification',
                'saml_sso_support' => 'SAML/SSO Support', 'is_saas' => 'SaaS Product',
                'vendor_use_ai' => 'Services Use AI',
                'cost_center' => 'Cost Center', 'project' => 'Project',
                'additional_information' => 'Additional Information',
            ];

            // Procurement-only users can only edit a limited set of fields
            if ($canEditProcurementFields && !$canEdit) {
                $allowedFields = ['vendor_name', 'vendor_type', 'vendor_id',
                    'primary_contact_details', 'primary_contact_email',
                    'primary_contact_title', 'primary_contact_phone', 'vsu_onboarded'];
            }

            // CCPA scoping answers are editable here like any other vendor field
            // while the CCPA module is on (never by procurement-only users).
            if ($ccpaModuleOn && $canEdit) {
                $allowedFields = array_merge($allowedFields, VendorAssessmentService::CCPA_SCOPING_FIELDS);
            }

            // additional_information also carries the tier change log: only admin/cyber_tprm may edit it
            if (!$canEditTier) {
                $allowedFields = array_diff($allowedFields, ['additional_information']);
            }

            // Date fields that must be valid date format or empty
            $dateFields = ['expected_procurement_date'];

            $updateData = [];
            $validationErrors = [];
            foreach ($allowedFields as $field) {
                if (isset($_POST[$field])) {
                    $val = trim($_POST[$field]);
                    $label = $fieldLabels[$field] ?? $field;

                    // Strip scheme/path from a pasted URL so we store just the domain
                    if ($field === 'vendor_domain') {
                        $val = normalizeVendorDomain($val);
                    }

                    // The tier change log is kept as it is; the form edits only the text before it.
                    if ($field === 'additional_information') {
                        $tierLog = splitTierLog($request['additional_information'] ?? '')[1];
                        $val = splitTierLog($val)[0] . ($tierLog !== '' ? "\n\n" . $tierLog : '');
                    }

                    // Validate numeric fields
                    if (in_array($field, $numericFields)) {
                        if ($val === '') {
                            $val = null;
                        } elseif (!is_numeric($val)) {
                            $validationErrors[] = "$label must be a valid number.";
                            continue;
                        }
                    }

                    // Validate email
                    if ($field === 'primary_contact_email' && $val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
                        $validationErrors[] = "$label must be a valid email address.";
                        continue;
                    }

                    // Canonicalise the phone number to E.164 ("+13144445544") so it
                    // is stored uniformly regardless of how it was typed.
                    if ($field === 'primary_contact_phone') {
                        $val = phone_normalize_e164($val);
                    }

                    if (in_array($field, VendorAssessmentService::CCPA_SCOPING_FIELDS, true)) {
                        $val = strtolower($val);
                        if (!in_array($val, ['', 'yes', 'no'], true)) {
                            $validationErrors[] = "$label must be Yes or No.";
                            continue;
                        }
                    }

                    // Canonicalise the VAT number (uppercase, punctuation stripped).
                    // VIES validity is advisory and handled in the UI; we never block.
                    if ($field === 'vat_number') {
                        $val = vat_normalize($val);
                    }

                    // Validate date fields
                    if (in_array($field, $dateFields)) {
                        if ($val === '') {
                            $val = null;
                        } else {
                            $d = date_create($val);
                            if (!$d) {
                                $validationErrors[] = "$label must be a valid date.";
                                continue;
                            }
                        }
                    }

                    $updateData[$field] = $val;
                }
            }

            if (!empty($validationErrors)) {
                $error = implode(' ', $validationErrors);
                // Preserve the user's input so the form doesn't reset
                foreach ($allowedFields as $f) {
                    if (isset($_POST[$f])) {
                        $request[$f] = $updateData[$f] ?? trim($_POST[$f]);
                    }
                }
            } elseif (!empty($updateData)) {
                try {
                    $db->update('vendor_onboarding_requests', $updateData, 'id = :id', [':id' => $requestId]);
                    $auth->audit($user['id'], 'vendor_fields_update', 'vendor_onboarding_requests', $requestId, [
                        'fields' => array_keys($updateData)
                    ]);
                    if (array_intersect(array_keys($updateData), VendorAssessmentService::CCPA_SCOPING_FIELDS)) {
                        VendorAssessmentService::recomputeCcpaFlag($db, $requestId, (int)$user['id']);
                    }
                    $success = t('vendor-onboarding.ok_vendor_updated');
                    $request = $db->fetchOne('SELECT * FROM vendor_onboarding_requests WHERE id = :id', [':id' => $requestId]);
                } catch (Exception $e) {
                    error_log('Vendor field update error: ' . $e->getMessage());
                    // Build a helpful error with the field names that were being updated
                    $fieldNames = [];
                    foreach (array_keys($updateData) as $f) {
                        $fieldNames[] = $fieldLabels[$f] ?? $f;
                    }
                    $error = t('vendor-onboarding.err_update_fields_prefix') . implode(', ', $fieldNames) . t('vendor-onboarding.err_update_fields_suffix');
                    // Preserve the user's input so the form doesn't reset
                    foreach ($updateData as $f => $v) {
                        $request[$f] = $v;
                    }
                }
            }
        }

        // UPDATE CUSTOM ONBOARDING DATA: persist the editable Custom Data tab.
        // Values land in vendor_assessment_responses via the shared service. We
        // re-derive the viewer's visible custom fields server-side and only write
        // those, so a user who cannot see a role-restricted field cannot set it
        // either (no trusting the posted field list). A holder onboarding
        // assessment is created lazily on first save.
        // Questionnaire respondent (Custom Data tab): who fills in this vendor's
        // questionnaires, and whether assessments go to them by default.
        if ($action === 'update_questionnaire_respondent' && $canEdit && $editMode && $requestId > 0) {
            $qrEmail = strtolower(trim((string)($_POST['questionnaire_respondent_email'] ?? '')));
            $qrDefault = isset($_POST['questionnaire_respondent_default']) ? 1 : 0;
            $qrName = trim(preg_replace('/\s+/u', ' ', (string)($_POST['questionnaire_respondent_name'] ?? '')));
            if (mb_strlen($qrName) > 255) $qrName = mb_substr($qrName, 0, 255);
            if ($qrEmail !== '' && (!filter_var($qrEmail, FILTER_VALIDATE_EMAIL) || strlen($qrEmail) > 255)) {
                $error = t('vendor-onboarding.qr_invalid_email');
            } elseif ($qrDefault === 1 && $qrEmail === '') {
                $error = t('vendor-onboarding.qr_default_needs_email');
            } else {
                $db->update('vendor_onboarding_requests', [
                    'questionnaire_respondent_email'   => $qrEmail !== '' ? $qrEmail : null,
                    'questionnaire_respondent_name'    => $qrName !== '' ? $qrName : null,
                    'questionnaire_respondent_default' => $qrDefault,
                ], 'id = :id', [':id' => $requestId]);
                $auth->audit($user['id'], 'vendor_questionnaire_respondent_update', 'vendor_onboarding_requests', $requestId, [
                    'old' => ['email' => $request['questionnaire_respondent_email'] ?? null, 'name' => $request['questionnaire_respondent_name'] ?? null, 'default' => (int)($request['questionnaire_respondent_default'] ?? 0)],
                    'new' => ['email' => $qrEmail !== '' ? $qrEmail : null, 'name' => $qrName !== '' ? $qrName : null, 'default' => $qrDefault],
                ]);
                redirect('vendor-onboarding.php?id=' . $requestId . '&tab=custom_data&qr_saved=1');
            }
        }

        if ($action === 'update_custom_onboarding' && $canEdit && $editMode && $requestId > 0) {
            if (!isset($vasForExtras)) {
                require_once APP_ROOT . '/includes/classes/VendorAssessmentService.php';
                $vasForExtras = new VendorAssessmentService();
            }
            $editableCustom = $vasForExtras->getOnboardingCustomFields(
                $requestId,
                ['groups' => $acl->getUserGroups(), 'super' => (bool)$session->get('is_super_admin')]
            );
            $postedCustom = $_POST['custom'] ?? [];
            if (!is_array($postedCustom)) $postedCustom = [];
            // Multi-select fields (checkbox / button_group_multi) submit nothing when
            // every option is unchecked, so a hidden marker tells us the field was on
            // the form and an empty selection means "clear it".
            $postedCustomPresent = $_POST['custom_present'] ?? [];
            if (!is_array($postedCustomPresent)) $postedCustomPresent = [];

            if (empty($editableCustom)) {
                $error = t('vendor-onboarding.err_no_custom_fields');
            } else {
                // Only persist fields that were actually submitted AND are visible to
                // this editor. Skip the lazy assessment creation entirely if nothing
                // applies, so we never leave an empty phantom assessment behind.
                $toWrite = [];
                foreach ($editableCustom as $fn => $cf) {
                    // Grant-only: only persist fields this viewer is permitted to EDIT.
                    // can_edit is recomputed server-side from the role grants, so a
                    // view-only user cannot write a field by forging the POST.
                    if (empty($cf['can_edit'])) continue;
                    $cfWriteType = $cf['type'] ?? '';
                    $isMultiSelect = in_array($cfWriteType, ['checkbox', 'button_group_multi'], true);
                    $submitted = array_key_exists($fn, $postedCustom)
                              || ($isMultiSelect && !empty($postedCustomPresent[$fn]));
                    if (!$submitted) continue;

                    if ($isMultiSelect) {
                        // Store the selected options as a JSON array, matching how the
                        // assessment platform persists multi-select answers.
                        $arr = $postedCustom[$fn] ?? [];
                        if (!is_array($arr)) $arr = ($arr === '' || $arr === null) ? [] : [$arr];
                        $arr = array_values(array_filter(array_map('strval', $arr), function ($v) { return $v !== ''; }));
                        $val = empty($arr) ? '' : json_encode($arr);
                    } else {
                        $val = $postedCustom[$fn];
                        if (is_array($val)) $val = implode(', ', array_map('strval', $val));
                        $val = trim((string)$val);
                        // Canonicalise widget-backed types so they store uniformly
                        // regardless of how they were typed (mirrors the standard
                        // contact fields). The phone/VAT widgets already submit a
                        // canonical hidden value; this is the belt-and-suspenders.
                        if ($cfWriteType === 'phone') {
                            $val = phone_normalize_e164($val);
                        } elseif ($cfWriteType === 'vat') {
                            $val = vat_normalize($val);
                        }
                    }
                    $toWrite[$fn] = $val;
                }

                if (empty($toWrite)) {
                    $error = t('vendor-onboarding.err_no_custom_values');
                } else {
                    try {
                        // Each custom field carries the onboarding template that defines it.
                        // Ensure a holder assessment exists for EACH of those templates before
                        // writing. Without this, a vendor with no assessment (or only one for a
                        // different onboarding template) gets a holder created against the
                        // lowest-id onboarding template, which does not contain these questions,
                        // so setCustomOnboardingValue() finds no target and silently writes nothing.
                        $tplIds = [];
                        foreach (array_keys($toWrite) as $fn) {
                            $tid = (int)($editableCustom[$fn]['template_id'] ?? 0);
                            if ($tid > 0) $tplIds[$tid] = true;
                        }
                        if (empty($tplIds)) {
                            $vasForExtras->ensureOnboardingAssessment($requestId, $user['id']);
                        } else {
                            foreach (array_keys($tplIds) as $tid) {
                                $vasForExtras->ensureOnboardingAssessment($requestId, $user['id'], $tid);
                            }
                        }
                        $written = 0;
                        foreach ($toWrite as $fn => $val) {
                            if ($vasForExtras->setCustomOnboardingValue($requestId, $fn, $val)) $written++;
                        }
                        $auth->audit($user['id'], 'vendor_custom_onboarding_update', 'vendor_onboarding_requests', $requestId, [
                            'fields' => array_keys($toWrite)
                        ]);
                        if ($written > 0) {
                            $success = t('vendor-onboarding.ok_custom_data_updated');
                        } else {
                            // Never claim success when nothing persisted.
                            $error = t('vendor-onboarding.err_custom_data_no_field');
                        }
                        // Re-read so the tab reflects the saved values.
                        $customOnboardingData = $vasForExtras->getOnboardingCustomFields(
                            $requestId,
                            ['groups' => $viewerGroups, 'super' => $viewerSuper]
                        );
                    } catch (Exception $e) {
                        error_log('Custom onboarding update error: ' . $e->getMessage());
                        $error = t('vendor-onboarding.err_update_custom_data_failed');
                    }
                }
            }
        }

        // REASSIGN STAKEHOLDER: Change the assigned stakeholder for this vendor.
        if (isset($_POST['reassign_stakeholder']) && $canAssignStakeholders && $editMode && $requestId > 0) {
            $newStakeholderId = intval($_POST['stakeholder_user_id'] ?? 0);
            if ($newStakeholderId > 0) {
                try {
                    // Remove any existing stakeholder role (but not owner/reviewer)
                    $db->query(
                        "DELETE FROM vendor_onboarding_stakeholders WHERE request_id = :rid AND role = 'stakeholder' AND user_id != :uid",
                        [':rid' => $requestId, ':uid' => $newStakeholderId]
                    );

                    // Upsert: if user already has a row (e.g. as owner), update their role to stakeholder
                    $db->query(
                        "INSERT INTO vendor_onboarding_stakeholders (request_id, user_id, role, assigned_by)
                         VALUES (:rid, :uid, 'stakeholder', :aby)
                         ON DUPLICATE KEY UPDATE role = 'stakeholder', assigned_by = VALUES(assigned_by), assigned_at = CURRENT_TIMESTAMP",
                        [':rid' => $requestId, ':uid' => $newStakeholderId, ':aby' => $user['id']]
                    );

                    $newStakeholderInfo = $db->fetchOne(
                        'SELECT id, full_name, username FROM users WHERE id = :id',
                        [':id' => $newStakeholderId]
                    );
                    if ($newStakeholderInfo) {
                        $assignedStakeholder = $newStakeholderInfo;
                        $stakeholderDisplayName = !empty($newStakeholderInfo['full_name'])
                            ? $newStakeholderInfo['full_name'] . ' (' . $newStakeholderInfo['username'] . ')'
                            : $newStakeholderInfo['username'];
                        $stakeholderUserId = $newStakeholderInfo['id'];
                    }

                    $auth->audit($user['id'], 'vendor_reassign_stakeholder', 'vendor_onboarding_requests', $requestId, [
                        'new' => ['stakeholder_user_id' => $newStakeholderId, 'vendor_name' => $request['vendor_name'] ?? '']
                    ]);
                    $success = t('vendor-onboarding.ok_stakeholder_reassigned');
                    // Refresh request data
                    $request = $db->fetchOne('SELECT * FROM vendor_onboarding_requests WHERE id = :id', [':id' => $requestId]);
                } catch (Exception $e) {
                    error_log('Stakeholder reassignment error: ' . $e->getMessage());
                    $error = t('vendor-onboarding.err_reassign_stakeholder_failed');
                }
            } else {
                $error = t('vendor-onboarding.err_select_valid_stakeholder');
            }
        }
