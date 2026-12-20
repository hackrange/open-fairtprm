<?php /*
   cyber-todo.php: Create todo modal and its scripts. Included in place; runs in the page's scope.
*/ ?>
    <?php if ($isAdmin || $isCyberTPRM): ?>
    <!-- Create Todo Modal -->
    <div id="createTodoModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 12px; width: 100%; max-width: 500px; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 50px rgba(0,0,0,0.3);">
            <div style="padding: 20px 25px; border-bottom: 1px solid #e5e7eb; display: flex; align-items: center; justify-content: space-between;">
                <h3 style="margin: 0; font-size: 18px; font-weight: 600; color: #333;"><?php echo e(t('cyber-todo.create_custom_todo_heading')); ?></h3>
                <button type="button" id="closeTodoModal" style="background: none; border: none; font-size: 24px; color: #666; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
            </div>
            <form id="createTodoForm" method="POST" action="cyber-todo.php" style="padding: 25px;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="add_activity" value="1">
                <input type="hidden" name="todo_type" value="custom">
                <input type="hidden" name="activity_type" value="action">
                <input type="hidden" id="hiddenReferenceType" name="reference_type" value="vendor_onboarding_requests">
                <input type="hidden" id="hiddenReferenceId" name="reference_id" value="0">

                <div style="margin-bottom: 20px; position: relative;">
                    <label style="display: block; font-size: 14px; font-weight: 500; color: #333; margin-bottom: 6px;"><?php echo e(t('cyber-todo.related_vendor_label')); ?> <span style="color: #dc2626;">*</span></label>
                    <input type="text" id="vendorTypeahead" autocomplete="off" style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px;" placeholder="<?php echo e(t('cyber-todo.type_search_vendors_placeholder')); ?>">
                    <div id="vendorTypeaheadResults" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #ddd; border-top: none; border-radius: 0 0 6px 6px; max-height: 200px; overflow-y: auto; z-index: 10000; box-shadow: 0 4px 12px rgba(0,0,0,0.15);"></div>
                    <div id="selectedVendorDisplay" style="display: none; margin-top: 8px; padding: 8px 12px; background: #e7f5ff; border: 1px solid #339af0; border-radius: 6px; font-size: 13px; color: #1864ab;">
                        <span id="selectedVendorName"></span>
                        <button type="button" id="clearVendorBtn" style="float: right; background: none; border: none; color: #1864ab; cursor: pointer; font-size: 16px; line-height: 1;">&times;</button>
                    </div>
                    <div id="vendorError" style="display: none; font-size: 12px; color: #dc2626; margin-top: 4px;"><?php echo e(t('cyber-todo.please_select_vendor')); ?></div>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 14px; font-weight: 500; color: #333; margin-bottom: 6px;"><?php echo e(t('cyber-todo.title_label')); ?> <span style="color: #dc2626;">*</span></label>
                    <select name="activity_title" id="todoTitleSelect" required style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; background: white;">
                        <option value="">-- <?php echo e(t('cyber-todo.select_title_option')); ?> --</option>
                        <option value="Contact Vendor"><?php echo e(t('cyber-todo.opt_contact_vendor')); ?></option>
                        <option value="Contact Stakeholder"><?php echo e(t('cyber-todo.opt_contact_stakeholder')); ?></option>
                        <option value="Send Assessment"><?php echo e(t('cyber-todo.opt_send_assessment')); ?></option>
                        <option value="Force Annual Review"><?php echo e(t('cyber-todo.opt_force_annual_review')); ?></option>
                    </select>
                </div>

                <div style="margin-bottom: 20px; display: none;" id="todoAssessmentGroup">
                    <label style="display: block; font-size: 14px; font-weight: 500; color: #333; margin-bottom: 6px;"><?php echo e(t('cyber-todo.vendor_assessment_label')); ?> <span style="color: #dc2626;">*</span></label>
                    <select name="assessment_template_id" id="todoAssessmentSelect" style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; background: white;">
                        <option value="">-- <?php echo e(t('cyber-todo.select_assessment_option')); ?> --</option>
                        <?php foreach ($vendorAssessmentTemplates as $tpl): ?>
                        <option value="<?php echo (int)$tpl['id']; ?>"><?php echo e($tpl['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 14px; font-weight: 500; color: #333; margin-bottom: 6px;"><?php echo e(t('cyber-todo.description_label')); ?> <span style="color: #dc2626;">*</span></label>
                    <textarea name="activity_description" required rows="4" style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; resize: vertical;" placeholder="<?php echo e(t('cyber-todo.describe_todo_placeholder')); ?>"></textarea>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 14px; font-weight: 500; color: #333; margin-bottom: 6px;"><?php echo e(t('cyber-todo.due_date_optional_caps_label')); ?></label>
                    <input type="date" name="activity_due_date" style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px;">
                </div>

                <div style="display: flex; gap: 12px; justify-content: flex-end; padding-top: 15px; border-top: 1px solid #e5e7eb;">
                    <button type="button" id="cancelTodoBtn" style="padding: 10px 20px; background: #6b7280; color: white; border: none; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer;"><?php echo e(t('cyber-todo.cancel_btn')); ?></button>
                    <button type="submit" style="padding: 10px 20px; background: var(--theme-button-color); color: white; border: none; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer;"><?php echo e(t('cyber-todo.create_todo_btn')); ?></button>
                </div>
            </form>
        </div>
    </div>

    <script nonce="<?php echo cspNonce(); ?>">
        // Show the Vendor Assessment picker only for the "Send Assessment" title.
        document.addEventListener('DOMContentLoaded', function() {
            var titleSelect = document.getElementById('todoTitleSelect');
            var assessmentGroup = document.getElementById('todoAssessmentGroup');
            var assessmentSelect = document.getElementById('todoAssessmentSelect');
            if (titleSelect && assessmentGroup && assessmentSelect) {
                titleSelect.addEventListener('change', function() {
                    var isSend = titleSelect.value === 'Send Assessment';
                    assessmentGroup.style.display = isSend ? 'block' : 'none';
                    assessmentSelect.required = isSend;
                    if (!isSend) assessmentSelect.value = '';
                });
            }
        });
    </script>

    <script nonce="<?php echo cspNonce(); ?>">
        // AJAX vendor typeahead (uses api/search-vendors.php instead of inline JSON)
        let vendorSearchTimeout = null;

        document.addEventListener('DOMContentLoaded', function() {
            const createTodoBtn = document.getElementById('createTodoBtn');
            const createTodoModal = document.getElementById('createTodoModal');
            const closeTodoModal = document.getElementById('closeTodoModal');
            const cancelTodoBtn = document.getElementById('cancelTodoBtn');
            const hiddenReferenceType = document.getElementById('hiddenReferenceType');
            const hiddenReferenceId = document.getElementById('hiddenReferenceId');
            const vendorTypeahead = document.getElementById('vendorTypeahead');
            const vendorResults = document.getElementById('vendorTypeaheadResults');
            const selectedVendorDisplay = document.getElementById('selectedVendorDisplay');
            const selectedVendorName = document.getElementById('selectedVendorName');
            const clearVendorBtn = document.getElementById('clearVendorBtn');

            if (createTodoBtn && createTodoModal) {
                // Open modal
                createTodoBtn.addEventListener('click', function() {
                    createTodoModal.style.display = 'flex';
                });

                // Close modal
                closeTodoModal.addEventListener('click', function() {
                    createTodoModal.style.display = 'none';
                    resetVendorSelection();
                });

                cancelTodoBtn.addEventListener('click', function() {
                    createTodoModal.style.display = 'none';
                    resetVendorSelection();
                });

                createTodoModal.addEventListener('click', function(e) {
                    if (e.target === createTodoModal) {
                        createTodoModal.style.display = 'none';
                        resetVendorSelection();
                    }
                });

                // AJAX vendor typeahead with 300ms debounce
                vendorTypeahead.addEventListener('input', function() {
                    const query = this.value.trim();
                    if (query.length < 2) {
                        vendorResults.style.display = 'none';
                        return;
                    }

                    clearTimeout(vendorSearchTimeout);
                    vendorSearchTimeout = setTimeout(function() {
                        fetch('api/search-vendors.php?q=' + encodeURIComponent(query))
                            .then(r => r.json())
                            .then(data => {
                                const matches = data.vendors || data.results || [];
                                if (matches.length === 0) {
                                    vendorResults.innerHTML = '<div style="padding: 10px 12px; color: #666; font-size: 13px;">' + <?php echo json_encode(t('cyber-todo.no_vendors_found')); ?> + '</div>';
                                } else {
                                    vendorResults.innerHTML = matches.map(v =>
                                        `<div class="vendor-option" data-id="${v.id}" data-name="${escapeHtml(v.vendor_name || v.name)}" style="padding: 10px 12px; cursor: pointer; font-size: 14px; border-bottom: 1px solid #f0f0f0;">${escapeHtml(v.vendor_name || v.name)}</div>`
                                    ).join('');

                                    vendorResults.querySelectorAll('.vendor-option').forEach(opt => {
                                        opt.addEventListener('mouseenter', function() { this.style.background = '#f5f5f5'; });
                                        opt.addEventListener('mouseleave', function() { this.style.background = 'white'; });
                                        opt.addEventListener('click', function() {
                                            selectVendor(this.dataset.id, this.dataset.name);
                                        });
                                    });
                                }
                                vendorResults.style.display = 'block';
                            })
                            .catch(() => {
                                vendorResults.innerHTML = '<div style="padding: 10px 12px; color: #dc2626; font-size: 13px;">' + <?php echo json_encode(t('cyber-todo.search_error')); ?> + '</div>';
                                vendorResults.style.display = 'block';
                            });
                    }, 300);
                });

                // Hide results when clicking outside
                document.addEventListener('click', function(e) {
                    if (!vendorTypeahead.contains(e.target) && !vendorResults.contains(e.target)) {
                        vendorResults.style.display = 'none';
                    }
                });

                // Clear vendor selection
                clearVendorBtn.addEventListener('click', function() {
                    resetVendorSelection();
                });

                function selectVendor(id, name) {
                    hiddenReferenceType.value = 'vendor_onboarding_requests';
                    hiddenReferenceId.value = id;
                    vendorTypeahead.value = '';
                    vendorTypeahead.style.display = 'none';
                    vendorResults.style.display = 'none';
                    selectedVendorName.textContent = name;
                    selectedVendorDisplay.style.display = 'block';
                    // Hide error message when vendor is selected
                    document.getElementById('vendorError').style.display = 'none';
                }

                function resetVendorSelection() {
                    hiddenReferenceType.value = 'custom';
                    hiddenReferenceId.value = '0';
                    vendorTypeahead.value = '';
                    vendorTypeahead.style.display = 'block';
                    vendorResults.style.display = 'none';
                    selectedVendorDisplay.style.display = 'none';
                }

                function escapeHtml(text) {
                    const div = document.createElement('div');
                    div.textContent = text;
                    // The result also goes inside data-name="...": quotes must not end the attribute.
                    return div.innerHTML.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
                }

                // Form validation - require vendor selection
                const todoForm = document.getElementById('createTodoForm');
                if (todoForm) {
                    todoForm.addEventListener('submit', function(e) {
                        const vendorError = document.getElementById('vendorError');
                        // Check if a vendor has been selected (reference_id > 0)
                        if (hiddenReferenceId.value === '0' || hiddenReferenceId.value === '') {
                            e.preventDefault();
                            vendorError.style.display = 'block';
                            vendorTypeahead.focus();
                            return false;
                        }
                        vendorError.style.display = 'none';
                        return true;
                    });
                }
            }
        });
    </script>
    <?php endif; ?>
