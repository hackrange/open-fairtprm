<?php // vendor-onboarding: tab bar and the Vendor tab cards. ?>

                <?php
                // Custom Data tab badge counts only POPULATED fields (a non-empty
                // scalar value or a non-empty multi-select list), not the number of
                // fields defined on the template. When nothing is filled in, no badge.
                $customPopulatedCount = 0;
                foreach ($customOnboardingData as $cf) {
                    $hasVal = isset($cf['value']) && (string)$cf['value'] !== '';
                    $hasList = !empty($cf['value_list']) && is_array($cf['value_list']);
                    if ($hasVal || $hasList) $customPopulatedCount++;
                }
                ?>

                <?php if ($showVendorTabs): ?>
                <!-- Horizontal Tab Navigation -->
                <div style="display: flex; gap: 4px; margin-bottom: 20px; border-bottom: 2px solid #e5e7eb; padding-bottom: 0; flex-wrap: wrap;">
                    <button type="button" data-action="showVendorTab" data-arg="vendor" id="vendorTab_vendor" class="vendor-section-tab"
                        style="padding: 10px 18px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'vendor' ? 'var(--theme-header-color)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'vendor' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'vendor' ? 'var(--theme-header-color)' : '#6b7280'; ?>; margin-bottom: -2px;">
                        <?php echo e(t('vendor-onboarding.tab_vendor')); ?>
                    </button>
                    <?php if ($tabAllowed['saas_data']): ?>
                    <button type="button" data-action="showVendorTab" data-arg="saas_data" id="vendorTab_saas_data" class="vendor-section-tab"
                        style="padding: 10px 18px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'saas_data' ? 'var(--theme-header-color)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'saas_data' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'saas_data' ? 'var(--theme-header-color)' : '#6b7280'; ?>; margin-bottom: -2px;">
                        <?php echo e(t('vendor-onboarding.tab_saas_data')); ?>
                    </button>
                    <?php endif; ?>
                    <?php if ($tabAllowed['custom_data']): ?>
                    <button type="button" data-action="showVendorTab" data-arg="custom_data" id="vendorTab_custom_data" class="vendor-section-tab"
                        style="padding: 10px 18px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'custom_data' ? 'var(--theme-header-color)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'custom_data' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'custom_data' ? 'var(--theme-header-color)' : '#6b7280'; ?>; margin-bottom: -2px;">
                        <?php echo e(t('vendor-onboarding.tab_custom_data')); ?>
                        <?php if ($customPopulatedCount > 0): ?>
                        <span style="background: var(--theme-header-color); color: white; font-size: 10px; padding: 2px 7px; border-radius: 10px; margin-left: 4px;"><?php echo (int)$customPopulatedCount; ?></span>
                        <?php endif; ?>
                    </button>
                    <?php endif; ?>
                    <button type="button" data-action="showVendorTab" data-arg="notes" id="vendorTab_notes" class="vendor-section-tab"
                        style="padding: 10px 18px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'notes' ? 'var(--theme-header-color)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'notes' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'notes' ? 'var(--theme-header-color)' : '#6b7280'; ?>; margin-bottom: -2px;">
                        <?php echo e(t('vendor-onboarding.tab_case_management')); ?>
                        <?php if ($vendorNotesCount > 0): ?>
                            <span style="background: var(--theme-header-color); color: white; font-size: 10px; padding: 2px 7px; border-radius: 10px; margin-left: 4px;"><?php echo $vendorNotesCount; ?></span>
                        <?php endif; ?>
                    </button>
                    <?php if ($tabAllowed['action_plan']): ?>
                    <button type="button" data-action="showVendorTab" data-arg="action_plan" id="vendorTab_action_plan" class="vendor-section-tab"
                        style="padding: 10px 18px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'action_plan' ? 'var(--theme-header-color)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'action_plan' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'action_plan' ? 'var(--theme-header-color)' : '#6b7280'; ?>; margin-bottom: -2px;">
                        <?php echo e(t('vendor-onboarding.tab_action_plan')); ?>
                        <?php if ($scheduledActionsCount > 0): ?>
                            <span style="background: var(--theme-header-color); color: white; font-size: 10px; padding: 2px 7px; border-radius: 10px; margin-left: 4px;"><?php echo $scheduledActionsCount; ?></span>
                        <?php endif; ?>
                    </button>
                    <?php endif; ?>
                    <?php if ($tabAllowed['assessments']): ?>
                    <button type="button" data-action="showVendorTab" data-arg="assessments" id="vendorTab_assessments" class="vendor-section-tab"
                        style="padding: 10px 18px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'assessments' ? 'var(--theme-header-color)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'assessments' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'assessments' ? 'var(--theme-header-color)' : '#6b7280'; ?>; margin-bottom: -2px;">
                        <?php echo e(t('vendor-onboarding.tab_assessments')); ?>
                        <?php if (count($linkedAssessments) > 0): ?>
                            <span style="background: var(--theme-header-color); color: white; font-size: 10px; padding: 2px 7px; border-radius: 10px; margin-left: 4px;"><?php echo count($linkedAssessments); ?></span>
                        <?php endif; ?>
                    </button>
                    <?php endif; ?>
                    <?php if ($tabAllowed['fair']): ?>
                    <button type="button" data-action="showVendorTab" data-arg="fair" id="vendorTab_fair" class="vendor-section-tab"
                        style="padding: 10px 18px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'fair' ? 'var(--theme-header-color)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'fair' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'fair' ? 'var(--theme-header-color)' : '#6b7280'; ?>; margin-bottom: -2px;">
                        <?php echo e(t('vendor-onboarding.tab_fair_assessment')); ?>
                        <span style="background: var(--theme-header-color); color: white; font-size: 10px; padding: 2px 7px; border-radius: 10px; margin-left: 4px;"><?php echo count($vendorFairAnalyses); ?></span>
                    </button>
                    <?php endif; ?>
                    <?php if ($tabAllowed['risks']): ?>
                    <button type="button" data-action="showVendorTab" data-arg="risks" id="vendorTab_risks" class="vendor-section-tab"
                        style="padding: 10px 18px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'risks' ? 'var(--theme-header-color)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'risks' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'risks' ? 'var(--theme-header-color)' : '#6b7280'; ?>; margin-bottom: -2px;">
                        <?php echo e(t('vendor-onboarding.tab_risks')); ?>
                        <?php if ($vendorRisksCount > 0): ?>
                            <span style="background: #dc3545; color: white; font-size: 10px; padding: 2px 7px; border-radius: 10px; margin-left: 4px;"><?php echo $vendorRisksCount; ?></span>
                        <?php endif; ?>
                    </button>
                    <button type="button" data-action="showVendorTab" data-arg="documents" id="vendorTab_documents" class="vendor-section-tab"
                        style="padding: 10px 18px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'documents' ? 'var(--theme-header-color)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'documents' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'documents' ? 'var(--theme-header-color)' : '#6b7280'; ?>; margin-bottom: -2px;">
                        <?php echo e(t('vendor-onboarding.tab_documents')); ?>
                        <?php if ($vendorDocumentsCount > 0): ?>
                            <span style="background: var(--theme-header-color); color: white; font-size: 10px; padding: 2px 7px; border-radius: 10px; margin-left: 4px;"><?php echo $vendorDocumentsCount; ?></span>
                        <?php endif; ?>
                    </button>
                    <button type="button" data-action="showVendorTab" data-arg="subprocessors" id="vendorTab_subprocessors" class="vendor-section-tab"
                        style="padding: 10px 18px; border: none; border-bottom: 2px solid <?php echo $activeTab === 'subprocessors' ? 'var(--theme-header-color)' : 'transparent'; ?>; background: none; cursor: pointer; font-size: 13px; font-weight: <?php echo $activeTab === 'subprocessors' ? '600' : '500'; ?>; color: <?php echo $activeTab === 'subprocessors' ? 'var(--theme-header-color)' : '#6b7280'; ?>; margin-bottom: -2px;">
                        <?php echo e(t('vendor-onboarding.tab_subprocessors')); ?>
                        <?php if ($vendorSubprocessorsCount > 0): ?>
                            <span style="background: #7c3aed; color: white; font-size: 10px; padding: 2px 7px; border-radius: 10px; margin-left: 4px;"><?php echo $vendorSubprocessorsCount; ?></span>
                        <?php endif; ?>
                    </button>
                    <?php endif; ?>
                    <?php if ($hasScoreData && $canOpenScore): ?>
                    <a href="vendor-srs-details.php?id=<?php echo $requestId; ?>" style="margin-left: auto; padding: 8px 16px; border: none; border-bottom: 2px solid transparent; background: none; cursor: pointer; font-size: 13px; font-weight: 500; color: var(--theme-header-color); margin-bottom: -2px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                        <img src="app/icons/graduation-hat-02.svg" alt="" width="16" height="16" style="opacity: 0.7;"> <?php echo t('vendor-onboarding.security_score_details_link'); ?>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Tab: Vendor (Default View) -->
                <div id="vendorTabContent_vendor" style="<?php echo ($showVendorTabs && $activeTab !== 'vendor') ? 'display: none;' : ''; ?>">
                <?php
                // PHP helper functions for card display
                function renderYesNo($val) {
                    if ($val === 'yes') return '<span class="yes-badge">' . e(t('vendor-onboarding.yes')) . '</span>';
                    if ($val === 'no') return '<span class="no-badge">' . e(t('vendor-onboarding.no')) . '</span>';
                    if ($val === 'unknown') return '<span class="unknown-badge">' . e(t('vendor-onboarding.unknown')) . '</span>';
                    return '<span class="vendor-field-value empty">' . e(t('vendor-onboarding.not_provided')) . '</span>';
                }
                function renderSeverity($val) {
                    $map = ['low' => t('vendor-onboarding.sev_low'), 'moderate' => t('vendor-onboarding.sev_moderate'), 'high' => t('vendor-onboarding.sev_high'), 'severe' => t('vendor-onboarding.sev_severe')];
                    if (isset($map[$val])) return '<span class="severity-badge severity-' . $val . '">' . $map[$val] . '</span>';
                    return '<span class="vendor-field-value empty">' . e(t('vendor-onboarding.not_provided')) . '</span>';
                }
                function renderFieldValue($val) {
                    if ($val === '' || $val === null) return '<span class="vendor-field-value empty">' . e(t('vendor-onboarding.not_provided')) . '</span>';
                    return '<span class="vendor-field-value">' . e($val) . '</span>';
                }
                $tierLabels = ['' => t('vendor-onboarding.not_assigned'), '1' => t('vendor-onboarding.tier1'), '2' => t('vendor-onboarding.tier2'), '3' => t('vendor-onboarding.tier3')];
                ?>

                <!-- Stakeholder & Edit Row -->
                <?php if ($editMode): ?>
                <div class="vendor-stakeholder-row">
                    <?php if ($assignedStakeholder): ?>
                    <span style="color: #6b7280;"><?php echo e(t('vendor-onboarding.stakeholder_label')); ?></span>
                    <strong><?php echo e($stakeholderDisplayName); ?></strong>
                    <?php endif; ?>
                    <?php if (!empty($alternateStakeholders)): ?>
                    <span style="color: #6b7280; margin-left: 12px;"><?php echo e(t('vendor-onboarding.alternates_label')); ?></span>
                    <span id="alternateStakeholderNames"><?php echo e(implode(', ', array_map(function ($a) { return (string)($a['full_name'] ?: $a['username']); }, $alternateStakeholders))); ?></span>
                    <?php endif; ?>
                    <div style="margin-left: auto; display: flex; gap: 8px;">
                        <?php if ($canEdit || $canEditProcurementFields): ?>
                            <button type="button" id="toggleEditBtn" class="btn" style="padding: 4px 12px; font-size: 12px; background: var(--theme-header-color); color: white;"><?php echo e(t('vendor-onboarding.btn_edit')); ?></button>
                        <?php endif; ?>
                        <?php if ($canAssignStakeholders): ?>
                            <button type="button" data-action="openReassignModal" class="btn" style="padding: 4px 12px; font-size: 12px; background: #6b7280; color: white;"><?php echo e(t('vendor-onboarding.btn_reassign')); ?></button>
                        <?php endif; ?>
                        <?php if ($canManageAlternates): ?>
                            <button type="button" data-action="openAlternatesModal" class="btn" style="padding: 4px 12px; font-size: 12px; background: #6b7280; color: white;"><?php echo e(t('vendor-onboarding.btn_alternates')); ?></button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Vendor Dashboard Cards -->
                <?php if ($canEdit || $canEditProcurementFields): ?>
                <form method="POST" id="vendorFieldsForm">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="update_vendor_fields">
                <?php endif; ?>

                <div class="vendor-cards-grid">
                    <?php
                    // Fields that procurement-only users are allowed to edit
                    $procurementEditableFields = ['vendor_name', 'vendor_type', 'vendor_id',
                        'primary_contact_details', 'primary_contact_email',
                        'primary_contact_title', 'primary_contact_phone', 'vsu_onboarded',
                        'billing_contact_name', 'billing_contact_email', 'billing_contact_phone'];
                    // Helper: render a dual-mode field (display + edit input)
                    function dualField($request, $field, $label, $type = 'text', $options = []) {
                        global $canEdit, $canEditProcurementFields, $procurementEditableFields, $hiddenOnboardingFields;
                        // Onboarding role visibility: a restricted field the viewer can't see is
                        // omitted entirely (the save handler only updates posted fields, so this
                        // never wipes the value).
                        if (!empty($hiddenOnboardingFields) && isset($hiddenOnboardingFields[strtolower($field)])) return;
                        $val = getFieldValue($request, $field);
                        $fieldEditable = $canEdit || ($canEditProcurementFields && in_array($field, $procurementEditableFields, true));
                        echo '<div class="vendor-field-row">';
                        echo '<span class="vendor-field-label">' . e($label) . '</span>';
                        // Display mode. A field this viewer cannot edit keeps its value on screen in edit mode.
                        echo '<span class="' . ($fieldEditable ? 'vendor-field-display' : 'vendor-field-static') . '">';
                        if ($type === 'yes_no') {
                            echo renderYesNo($val);
                        } elseif ($type === 'yes_no_unknown') {
                            echo renderYesNo($val);
                        } elseif ($type === 'checkbox') {
                            $checked = ($val === 'yes');
                            echo '<span class="vendor-field-value">' . ($checked
                                ? '<span style="display:inline-block;padding:2px 8px;border-radius:10px;font-size:12px;background:#ecfdf5;color:#065f46;">' . t('vendor-onboarding.checkbox_yes_html') . '</span>'
                                : '<span style="color:#9ca3af;">' . e(t('vendor-onboarding.no')) . '</span>') . '</span>';
                        } elseif ($type === 'severity') {
                            echo renderSeverity($val);
                        } elseif ($type === 'email' && $val) {
                            echo '<span class="vendor-field-value"><a href="mailto:' . e($val) . '">' . e($val) . '</a></span>';
                        } elseif ($type === 'domain' && $val) {
                            echo '<span class="vendor-field-value"><a href="https://' . e($val) . '" target="_blank" rel="noopener">' . e($val) . '</a></span>';
                        } elseif ($type === 'phone') {
                            if ($val === '' || $val === null) {
                                echo '<span class="vendor-field-value empty">' . e(t('vendor-onboarding.not_provided')) . '</span>';
                            } else {
                                $disp = phone_display($val);
                                echo '<span class="vendor-field-value"><a href="tel:' . e(phone_normalize_e164($val)) . '">' . e($disp) . '</a></span>';
                            }
                        } elseif ($type === 'vat') {
                            if ($val === '' || $val === null) {
                                $vatEditable = $canEdit || ($canEditProcurementFields && in_array($field, $procurementEditableFields));
                                if ($vatEditable) {
                                    // No VAT on file yet: offer a button that jumps into edit
                                    // mode and focuses the VAT field.
                                    echo '<button type="button" class="vat-add-btn" data-vat-target="' . e('vf_' . $field) . '" style="padding:4px 12px;border:1px solid #2563eb;border-radius:4px;background:#eff6ff;color:#2563eb;font-size:13px;font-weight:500;cursor:pointer;">' . e(t('vendor-onboarding.add_vat')) . '</button>';
                                } else {
                                    echo '<span class="vendor-field-value empty">' . e(t('vendor-onboarding.not_provided')) . '</span>';
                                }
                            } else {
                                $vatVal = vat_normalize($val);
                                echo '<span class="vendor-field-value">' . e($vatVal)
                                   . ' <button type="button" class="vat-info-standalone" data-vat-info="' . e($vatVal) . '" data-vies-endpoint="api/vat-validate.php"'
                                   . ' title="' . e(t('vendor-onboarding.vat_info_title')) . '" aria-label="' . e(t('vendor-onboarding.vat_info_title')) . '"'
                                   . ' style="display:inline-flex; align-items:center; vertical-align:middle; width:20px; height:20px; padding:0; margin-left:4px; border:none; background:none; cursor:pointer; color:#2563eb;">'
                                   . '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>'
                                   . '</button></span>';
                            }
                        } elseif ($type === 'date' && $val) {
                            echo '<span class="vendor-field-value">' . date('M j, Y', strtotime($val)) . '</span>';
                        } elseif ($type === 'number') {
                            if ($val === '' || $val === null) {
                                echo '<span class="vendor-field-value empty">' . e(t('vendor-onboarding.not_provided')) . '</span>';
                            } else {
                                echo '<span class="vendor-field-value">' . number_format(intval($val)) . '</span>';
                            }
                        } elseif ($type === 'integer') {
                            if ($val === '' || $val === null) {
                                echo '<span class="vendor-field-value empty">' . e(t('vendor-onboarding.not_provided')) . '</span>';
                            } else {
                                echo '<span class="vendor-field-value">' . intval($val) . '</span>';
                            }
                        } elseif ($type === 'currency') {
                            echo ($val !== '' && $val !== null) ? '<span class="vendor-field-value">$' . number_format(floatval($val), 2) . '</span>' : '<span class="vendor-field-value empty">' . e(t('vendor-onboarding.not_provided')) . '</span>';
                        } elseif ($type === 'tier') {
                            $tierLabels = ['' => t('vendor-onboarding.not_assigned'), '1' => t('vendor-onboarding.tier1'), '2' => t('vendor-onboarding.tier2'), '3' => t('vendor-onboarding.tier3')];
                            if ($val) {
                                $bg = $val === '1' ? '#fef2f2' : ($val === '3' ? '#f0fdf4' : '#fef3c7');
                                $color = $val === '1' ? '#991b1b' : ($val === '3' ? '#166534' : '#92400e');
                                echo '<span class="vendor-field-value"><span style="padding:2px 8px;border-radius:10px;font-size:12px;background:' . $bg . ';color:' . $color . ';">' . e($tierLabels[$val] ?? $val) . '</span></span>';
                            } else {
                                echo '<span class="vendor-field-value empty">' . e(t('vendor-onboarding.not_assigned')) . '</span>';
                            }
                        } else {
                            echo renderFieldValue($val);
                        }
                        echo '</span>';
                        // Edit mode — only render if this field is editable
                        if ($fieldEditable) {
                        echo '<span class="vendor-field-edit" style="display:none;">';
                        if ($type === 'yes_no') {
                            echo '<select name="' . e($field) . '" style="padding:4px 8px;border:1px solid #ddd;border-radius:4px;font-size:13px;">';
                            echo '<option value="">--</option><option value="yes"' . ($val === 'yes' ? ' selected' : '') . '>' . e(t('vendor-onboarding.yes')) . '</option><option value="no"' . ($val === 'no' ? ' selected' : '') . '>' . e(t('vendor-onboarding.no')) . '</option></select>';
                        } elseif ($type === 'checkbox') {
                            // Hidden sentinel ensures unchecked state submits as "no"
                            echo '<input type="hidden" name="' . e($field) . '" value="no">';
                            echo '<label style="display:inline-flex;align-items:center;gap:6px;font-size:13px;cursor:pointer;">';
                            echo '<input type="checkbox" name="' . e($field) . '" value="yes"' . ($val === 'yes' ? ' checked' : '') . '>';
                            echo e(t('vendor-onboarding.yes')) . '</label>';
                        } elseif ($type === 'yes_no_unknown') {
                            echo '<select name="' . e($field) . '" style="padding:4px 8px;border:1px solid #ddd;border-radius:4px;font-size:13px;">';
                            echo '<option value="">--</option><option value="yes"' . ($val === 'yes' ? ' selected' : '') . '>' . e(t('vendor-onboarding.yes')) . '</option><option value="no"' . ($val === 'no' ? ' selected' : '') . '>' . e(t('vendor-onboarding.no')) . '</option><option value="unknown"' . ($val === 'unknown' ? ' selected' : '') . '>' . e(t('vendor-onboarding.unknown')) . '</option></select>';
                        } elseif ($type === 'severity') {
                            echo '<select name="' . e($field) . '" style="padding:4px 8px;border:1px solid #ddd;border-radius:4px;font-size:13px;">';
                            echo '<option value="">--</option>';
                            foreach (['low' => t('vendor-onboarding.sev_low'), 'moderate' => t('vendor-onboarding.sev_moderate'), 'high' => t('vendor-onboarding.sev_high'), 'severe' => t('vendor-onboarding.sev_severe')] as $k => $v) {
                                echo '<option value="' . $k . '"' . ($val === $k ? ' selected' : '') . '>' . $v . '</option>';
                            }
                            echo '</select>';
                        } elseif ($type === 'select' && !empty($options)) {
                            echo '<select name="' . e($field) . '" style="padding:4px 8px;border:1px solid #ddd;border-radius:4px;font-size:13px;">';
                            echo '<option value="">--</option>';
                            foreach ($options as $k => $v) {
                                echo '<option value="' . e($k) . '"' . ($val === $k ? ' selected' : '') . '>' . e($v) . '</option>';
                            }
                            echo '</select>';
                        } elseif ($type === 'textarea') {
                            echo '<textarea name="' . e($field) . '" style="width:100%;padding:4px 8px;border:1px solid #ddd;border-radius:4px;font-size:13px;font-family:inherit;" rows="2">' . e($val) . '</textarea>';
                        } elseif ($type === 'date') {
                            echo '<input type="date" name="' . e($field) . '" value="' . e($val) . '" style="padding:4px 8px;border:1px solid #ddd;border-radius:4px;font-size:13px;">';
                        } elseif ($type === 'email') {
                            echo '<input type="email" name="' . e($field) . '" value="' . e($val) . '" style="padding:4px 8px;border:1px solid #ddd;border-radius:4px;font-size:13px;width:100%;">';
                        } elseif ($type === 'phone') {
                            echo phone_render_widget($field, $val, ['id' => 'pf_' . $field]);
                        } elseif ($type === 'vat') {
                            echo vat_render_widget($field, $val, ['id' => 'vf_' . $field, 'vies_endpoint' => 'api/vat-validate.php']);
                        } elseif ($type === 'domain') {
                            echo '<input type="text" name="' . e($field) . '" value="' . e($val) . '" data-domain-input autocomplete="off" spellcheck="false" style="padding:4px 8px;border:1px solid #ddd;border-radius:4px;font-size:13px;width:100%;">';
                        } elseif ($type === 'number' || $type === 'currency' || $type === 'integer') {
                            echo '<input type="number" name="' . e($field) . '" value="' . e($val) . '" style="padding:4px 8px;border:1px solid #ddd;border-radius:4px;font-size:13px;width:120px;"' . ($type === 'currency' ? ' step="0.01"' : ($type === 'integer' ? ' step="1"' : '')) . '>';
                        } else {
                            echo '<input type="text" name="' . e($field) . '" value="' . e($val) . '" style="padding:4px 8px;border:1px solid #ddd;border-radius:4px;font-size:13px;width:100%;">';
                        }
                        echo '</span>';
                        } // end if ($fieldEditable)
                        echo '</div>';
                    }
                    // Helper: render justification field (not editable by procurement)
                    function dualJustification($request, $field, $label = '') {
                        global $canEdit, $hiddenOnboardingFields;
                        if (!empty($hiddenOnboardingFields) && isset($hiddenOnboardingFields[strtolower($field)])) return;
                        $val = getFieldValue($request, $field);
                        echo '<div class="vendor-field-justification-wrap">';
                        if ($val) echo '<div class="vendor-field-justification' . ($canEdit ? ' vendor-field-display' : '') . '">' . e($val) . '</div>';
                        if ($canEdit) {
                            echo '<div class="vendor-field-edit" style="display:none;padding:0 0 8px 0;"><textarea name="' . e($field) . '" style="width:100%;padding:4px 8px;border:1px solid #ddd;border-radius:4px;font-size:12px;font-family:inherit;" rows="2" placeholder="' . e(t('vendor-onboarding.justification_placeholder')) . '">' . e($val) . '</textarea></div>';
                        }
                        echo '</div>';
                    }
                    $vendorTypes = ['General Operations' => t('vendor-onboarding.vtype_general_operations'), 'Technology' => t('vendor-onboarding.vtype_technology'), 'Professional Services' => t('vendor-onboarding.vtype_professional_services'), 'Financial Services' => t('vendor-onboarding.vtype_financial_services'), 'Marketing' => t('vendor-onboarding.vtype_marketing'), 'HR/Benefits' => t('vendor-onboarding.vtype_hr_benefits'), 'Facilities' => t('vendor-onboarding.vtype_facilities'), 'Legal' => t('vendor-onboarding.vtype_legal'), 'Other' => t('vendor-onboarding.vtype_other')];
                    ?>

                    <!-- Vendor Information Card -->
                    <div class="vendor-card">
                        <div class="vendor-card-header"><?php echo e(t('vendor-onboarding.card_vendor_info')); ?></div>
                        <div class="vendor-card-body">
                            <?php dualField($request, 'vendor_name', t('vendor-onboarding.field_vendor_name')); ?>
                            <?php dualField($request, 'vendor_domain', t('vendor-onboarding.field_vendor_domain'), 'domain'); ?>
                            <?php dualField($request, 'vendor_sisterdomains', t('vendor-onboarding.field_sister_subdomains'), 'textarea'); ?>
                            <?php dualField($request, 'vendor_type', t('vendor-onboarding.field_vendor_type'), 'select', $vendorTypes); ?>
                            <?php dualField($request, 'vendor_use_ai', t('vendor-onboarding.field_services_use_ai'), 'checkbox'); ?>
                            <?php if ($canApprove && $editMode && ($request['vendor_use_ai'] ?? '') === 'yes' && ($request['status'] ?? '') !== 'ai_review'): ?>
                            <div class="vendor-field-row" style="justify-content: flex-end;">
                                <?php /* Force AI Review must not open its own form element here: vendorFieldsForm
                                          is already open, and a nested one would be flattened by the HTML parser
                                          and prematurely close the outer form, orphaning Save Changes. This button
                                          instead targets the separate forceAiReviewForm (rendered after
                                          vendorFieldsForm closes) via the HTML form= attribute. */ ?>
                                <button type="submit" form="forceAiReviewForm" data-confirm="<?php echo e(t('vendor-onboarding.confirm_force_ai_review')); ?>" style="background: none; border: none; padding: 0; color: #4f46e5; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: underline;"><?php echo e(t('vendor-onboarding.btn_force_ai_review')); ?></button>
                            </div>
                            <?php endif; ?>
                            <?php // Tier is read-only here — managed via SRS details page
                            $tier = getFieldValue($request, 'vendor_tier');
                            echo '<div class="vendor-field-row"><span class="vendor-field-label">' . e(t('vendor-onboarding.field_vendor_tier')) . '</span>';
                            if ($tier) {
                                $bg = $tier === '1' ? '#fef2f2' : ($tier === '3' ? '#f0fdf4' : '#fef3c7');
                                $cl = $tier === '1' ? '#991b1b' : ($tier === '3' ? '#166534' : '#92400e');
                                echo '<span class="vendor-field-value"><span style="padding:2px 8px;border-radius:10px;font-size:12px;background:' . $bg . ';color:' . $cl . ';">' . e($tierLabels[$tier] ?? $tier) . '</span></span>';
                            } else {
                                echo '<span class="vendor-field-value empty">' . e(t('vendor-onboarding.not_assigned')) . '</span>';
                            }
                            echo '</div>'; ?>
                            <?php dualField($request, 'vendor_id', t('vendor-onboarding.field_vendor_id')); ?>
                            <?php dualField($request, 'vat_number', t('vendor-onboarding.field_vat_number'), 'vat'); ?>
                            <?php dualField($request, 'vsu_onboarded', t('vendor-onboarding.field_procurement_onboarding'), 'yes_no'); ?>
                            <?php /* When Procurement Onboarding is not "yes", warn that automated
                                     vendor scoring stays disabled until it is completed. Server-rendered
                                     for the saved value and toggled live by JS when staff change the field. */ ?>
                            <div id="procurementScoringBanner" data-vsu-onboarding-banner
                                 style="display:<?php echo ((getFieldValue($request, 'vsu_onboarded') ?: '') === 'no') ? 'flex' : 'none'; ?>; align-items:flex-start; gap:8px; margin-top:10px; padding:10px 14px; background:#fff3cd; border:1px solid #ffeeba; border-radius:6px; color:#856404; font-size:13px; line-height:1.4;">
                                <span aria-hidden="true">&#9888;</span>
                                <span><?php echo e(t('vendor-onboarding.scoring_disabled_banner')); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Primary Contact Card -->
                    <div class="vendor-card">
                        <div class="vendor-card-header"><?php echo e(t('vendor-onboarding.card_primary_contact')); ?></div>
                        <div class="vendor-card-body">
                            <?php dualField($request, 'primary_contact_details', t('vendor-onboarding.field_contact_name')); ?>
                            <?php dualField($request, 'primary_contact_email', t('vendor-onboarding.field_email'), 'email'); ?>
                            <?php dualField($request, 'primary_contact_title', t('vendor-onboarding.field_title')); ?>
                            <?php dualField($request, 'primary_contact_phone', t('vendor-onboarding.field_phone'), 'phone'); ?>
                            <?php dualField($request, 'billing_contact_name', t('vendor-onboarding.field_billing_name')); ?>
                            <?php dualField($request, 'billing_contact_email', t('vendor-onboarding.field_billing_email'), 'email'); ?>
                            <?php dualField($request, 'billing_contact_phone', t('vendor-onboarding.field_billing_phone'), 'phone'); ?>
                        </div>
                    </div>

                    <!-- Engagement Details Card -->
                    <div class="vendor-card">
                        <div class="vendor-card-header"><?php echo e(t('vendor-onboarding.card_engagement')); ?></div>
                        <div class="vendor-card-body">
                            <?php dualField($request, 'relationship_manager', t('vendor-onboarding.field_relationship_manager')); ?>
                            <?php dualField($request, 'expected_procurement_date', t('vendor-onboarding.field_expected_procurement'), 'date'); ?>
                            <?php dualField($request, 'product_service_description', t('vendor-onboarding.field_product_service'), 'textarea'); ?>
                            <?php dualField($request, 'target_user_count', t('vendor-onboarding.field_target_user_count'), 'number'); ?>
                            <?php dualField($request, 'cost_center', t('vendor-onboarding.field_cost_center'), 'integer'); ?>
                            <?php dualField($request, 'project', t('vendor-onboarding.field_project')); ?>
                            <?php dualField($request, 'nda_in_place', t('vendor-onboarding.field_nda_in_place'), 'yes_no'); ?>
                            <?php dualField($request, 'vendor_competitors', t('vendor-onboarding.field_competitors'), 'textarea'); ?>
                        </div>
                    </div>

                    <!-- Impact Assessment Card -->
                    <div class="vendor-card">
                        <div class="vendor-card-header"><?php echo e(t('vendor-onboarding.card_impact')); ?></div>
                        <div class="vendor-card-body">
                            <?php dualField($request, 'pii_record_count', t('vendor-onboarding.field_pii_records'), 'number'); ?>
                            <?php dualField($request, 'spii_record_count', t('vendor-onboarding.field_spii_records'), 'number'); ?>
                            <?php dualField($request, 'sox_record_count', t('vendor-onboarding.field_sox_records'), 'number'); ?>
                            <?php dualField($request, 'business_impact', t('vendor-onboarding.field_business_impact'), 'currency'); ?>
                            <?php dualField($request, 'unauthorized_disclosure_impact', t('vendor-onboarding.field_disclosure_impact'), 'severity'); ?>
                            <?php dualJustification($request, 'unauthorized_disclosure_justification'); ?>
                            <?php dualField($request, 'unauthorized_modification_impact', t('vendor-onboarding.field_modification_impact'), 'severity'); ?>
                            <?php dualField($request, 'disruption_impact', t('vendor-onboarding.field_disruption_impact'), 'severity'); ?>
                        </div>
                    </div>

                    <!-- Data & Security Card -->
                    <div class="vendor-card">
                        <div class="vendor-card-header"><?php echo e(t('vendor-onboarding.card_data_security')); ?></div>
                        <div class="vendor-card-body">
                            <?php dualField($request, 'confidential_info_shared', t('vendor-onboarding.field_confidential_info_shared'), 'yes_no'); ?>
                            <?php dualJustification($request, 'confidential_info_justification'); ?>
                            <?php dualField($request, 'cross_border_transfer', t('vendor-onboarding.field_cross_border_transfer'), 'yes_no'); ?>
                            <?php dualJustification($request, 'cross_border_justification'); ?>
                            <?php dualField($request, 'offsite_data_hosting', t('vendor-onboarding.field_offsite_data_hosting'), 'yes_no'); ?>
                            <?php dualJustification($request, 'offsite_data_justification'); ?>
                            <?php dualField($request, 'remote_network_access', t('vendor-onboarding.field_remote_network_access'), 'yes_no'); ?>
                            <?php dualJustification($request, 'remote_access_justification'); ?>
                            <?php dualField($request, 'source_code_access', t('vendor-onboarding.field_source_code_access'), 'yes_no'); ?>
                            <?php dualJustification($request, 'source_code_justification'); ?>
                            <?php dualField($request, 'critical_business_function', t('vendor-onboarding.field_critical_business_function'), 'yes_no'); ?>
                            <?php dualJustification($request, 'critical_function_justification'); ?>
                            <?php dualField($request, 'saml_sso_support', t('vendor-onboarding.field_saml_sso_support'), 'yes_no_unknown'); ?>
                            <?php dualField($request, 'is_saas', t('vendor-onboarding.field_saas_product'), 'yes_no'); ?>
                        </div>
                    </div>

                    <?php if (!empty($ccpaModuleOn)):
                        $ccpaIn = (string)($request['ccpa_in_scope'] ?? '');
                        $ccpaRisk = (string)($request['ccpa_risk'] ?? '');
                        $ccpaSrc = (string)($request['ccpa_flag_source'] ?? '');
                        $ccpaScopeView = VendorAssessmentService::ccpaScopeFromAnswers($request);
                        $ccpaRoleNames = ['service_provider' => t('ccpa.role_service_provider'), 'third_party' => t('ccpa.role_third_party'), 'data_source' => t('ccpa.role_data_source')];
                        $ccpaBy = '';
                        if (!empty($request['ccpa_flag_updated_by'])) {
                            $ccpaByRow = $db->fetchOne('SELECT full_name, username FROM users WHERE id = :id', [':id' => (int)$request['ccpa_flag_updated_by']]);
                            $ccpaBy = $ccpaByRow ? ($ccpaByRow['full_name'] ?: $ccpaByRow['username']) : '';
                        }
                        $ccpaWhy = $ccpaSrc === 'manual' ? $db->fetchOne("SELECT new_values FROM audit_log WHERE action = 'vendor_ccpa_update' AND table_name = 'vendor_onboarding_requests' AND record_id = :id ORDER BY id DESC LIMIT 1", [':id' => (int)$request['id']]) : null;
                        $ccpaWhy = trim((string)(json_decode((string)($ccpaWhy['new_values'] ?? ''), true)['reason'] ?? ''));
                    ?>
                    <!-- California Privacy (CCPA) Card (full-width) -->
                    <div class="vendor-card vendor-card-full" id="ccpaCard">
                        <div class="vendor-card-header"><?php echo e(t('ccpa.card_title')); ?></div>
                        <div class="vendor-card-body">
                            <div class="vendor-field-row">
                                <span class="vendor-field-label"><?php echo e(t('ccpa.label_status')); ?></span>
                                <span class="vendor-field-value">
                                    <?php if ($ccpaIn === 'yes'): ?>
                                        <span class="ccpa-badge ccpa-badge-in"><?php echo e(t('ccpa.badge_in_scope')); ?></span>
                                        <?php if ($ccpaRisk === 'high'): ?><span class="ccpa-badge ccpa-badge-high"><?php echo e(t('ccpa.risk_high')); ?></span><?php elseif ($ccpaRisk === 'standard'): ?><span class="ccpa-badge ccpa-badge-std"><?php echo e(t('ccpa.risk_standard')); ?></span><?php endif; ?>
                                    <?php elseif ($ccpaIn === 'no'): ?>
                                        <span class="ccpa-badge ccpa-badge-out"><?php echo e(t('ccpa.badge_not_in_scope')); ?></span>
                                    <?php else: ?>
                                        <span class="vendor-field-value empty"><?php echo e(t('ccpa.badge_not_assessed')); ?></span>
                                    <?php endif; ?>
                                    <span style="display:block;font-size:12px;color:#6b7280;margin-top:4px;">
                                        <?php echo e($ccpaSrc === 'manual' ? t('ccpa.source_manual') : ($ccpaSrc === 'onboarding' ? t('ccpa.source_onboarding') : t('ccpa.source_none'))); ?>
                                        <?php if ($ccpaBy !== '' || !empty($request['ccpa_flag_updated_at'])): ?>
                                            &middot; <?php echo e(trim($ccpaBy . ' ' . (!empty($request['ccpa_flag_updated_at']) ? date('m/d/Y', strtotime($request['ccpa_flag_updated_at'] . ' UTC')) : ''))); ?>
                                        <?php endif; ?>
                                    </span>
                                </span>
                            </div>
                            <?php if ($ccpaWhy !== ''): ?>
                            <div class="vendor-field-row" id="ccpaReason">
                                <span class="vendor-field-label"><?php echo e(t('ccpa.label_reason')); ?></span>
                                <span class="vendor-field-value"><?php echo e($ccpaWhy); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($ccpaScopeView['roles'])): ?>
                            <div class="vendor-field-row">
                                <span class="vendor-field-label"><?php echo e(t('ccpa.label_provisional_role')); ?></span>
                                <span class="vendor-field-value"><?php echo e(implode(', ', array_map(fn($r) => $ccpaRoleNames[$r] ?? $r, $ccpaScopeView['roles']))); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php dualField($request, 'ccpa_q_personal_info', t('ccpa.field_personal_info'), 'yes_no'); ?>
                            <?php dualField($request, 'ccpa_q_adtech', t('ccpa.field_adtech'), 'yes_no'); ?>
                            <?php dualField($request, 'ccpa_q_sensitive', t('ccpa.field_sensitive'), 'yes_no'); ?>
                            <?php dualField($request, 'ccpa_q_data_source', t('ccpa.field_data_source'), 'yes_no'); ?>
                            <?php dualField($request, 'ccpa_q_high_risk', t('ccpa.field_high_risk'), 'yes_no'); ?>
                            <?php if ($canEditTier && $editMode): ?>
                            <details class="ccpa-override" style="margin-top:10px;">
                                <summary style="cursor:pointer;color:#4f46e5;font-size:13px;font-weight:600;"><?php echo e(t('ccpa.btn_set_manually')); ?></summary>
                                <div style="padding:10px 0 4px; display:grid; gap:8px; max-width:560px;">
                                    <p style="margin:0;font-size:12px;color:#6b7280;"><?php echo e(t('ccpa.manual_help')); ?></p>
                                    <label style="font-size:13px;"><?php echo e(t('ccpa.label_status')); ?>
                                        <select name="ccpa_flag" form="ccpaFlagForm" style="margin-left:6px;padding:4px 8px;border:1px solid #ddd;border-radius:4px;">
                                            <option value="yes"<?php echo $ccpaIn === 'yes' && $ccpaSrc === 'manual' ? ' selected' : ''; ?>><?php echo e(t('ccpa.badge_in_scope')); ?></option>
                                            <option value="no"<?php echo $ccpaIn === 'no' && $ccpaSrc === 'manual' ? ' selected' : ''; ?>><?php echo e(t('ccpa.badge_not_in_scope')); ?></option>
                                            <option value="auto"<?php echo $ccpaSrc !== 'manual' ? ' selected' : ''; ?>><?php echo e(t('ccpa.opt_use_answers')); ?></option>
                                        </select>
                                    </label>
                                    <label style="font-size:13px;"><?php echo e(t('ccpa.risk_label')); ?>
                                        <select name="ccpa_risk" form="ccpaFlagForm" style="margin-left:6px;padding:4px 8px;border:1px solid #ddd;border-radius:4px;">
                                            <option value="high"<?php echo $ccpaRisk === 'high' ? ' selected' : ''; ?>><?php echo e(t('ccpa.risk_high')); ?></option>
                                            <option value="standard"<?php echo $ccpaRisk !== 'high' ? ' selected' : ''; ?>><?php echo e(t('ccpa.risk_standard')); ?></option>
                                        </select>
                                    </label>
                                    <textarea name="ccpa_reason" form="ccpaFlagForm" rows="2" maxlength="1000" required placeholder="<?php echo e(t('ccpa.placeholder_reason')); ?>" style="width:100%;padding:6px 8px;border:1px solid #ddd;border-radius:4px;font-size:13px;font-family:inherit;"></textarea>
                                    <div><button type="submit" form="ccpaFlagForm" class="btn" style="background: var(--theme-header-color); color: white; padding: 6px 16px;"><?php echo e(t('ccpa.btn_save_status')); ?></button></div>
                                </div>
                            </details>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

