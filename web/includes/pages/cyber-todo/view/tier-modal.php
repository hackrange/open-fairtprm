<?php /*
   cyber-todo.php: Tier change modal, assign-to typeahead and their scripts. Included in place; runs in the page's
   scope.
*/ ?>
    <!-- Tier Change Modal -- same behavior as vendor-srs-details.php but
         without having to leave the todo list. Assign a tier, provide a
         justification, and get on with your day. -->
    <div id="tierChangeModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center;">
        <div style="background: white; padding: 30px; border-radius: 8px; max-width: 500px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.3);">
            <h3 style="margin: 0 0 8px 0; color: #333; font-size: 20px;"><?php echo e(t('cyber-todo.assign_vendor_tier_heading')); ?></h3>
            <div id="tierVendorName" style="margin: 0 0 20px 0; color: #666; font-size: 14px;"></div>

            <form method="POST" id="tierChangeForm">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="update_tier" value="1">
                <input type="hidden" name="tier_vendor_id" id="tierVendorId" value="">

                <div style="margin-bottom: 20px;">
                    <label for="new_tier" style="display: block; margin-bottom: 8px; font-weight: 500; color: #333;"><?php echo e(t('cyber-todo.tier_field_label')); ?></label>
                    <select id="new_tier" name="new_tier" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                        <option value=""><?php echo e(t('cyber-todo.tier_not_assigned')); ?></option>
                        <option value="1"><?php echo e(t('cyber-todo.tier_1_option')); ?></option>
                        <option value="2"><?php echo e(t('cyber-todo.tier_2_option')); ?></option>
                        <option value="3"><?php echo e(t('cyber-todo.tier_3_option')); ?></option>
                    </select>
                </div>

                <div style="margin-bottom: 20px;">
                    <label for="tier_justification" style="display: block; margin-bottom: 8px; font-weight: 500; color: #333;"><?php echo e(t('cyber-todo.justification_label')); ?> <span style="color: #dc2626;">*</span></label>
                    <textarea id="tier_justification" name="tier_justification" rows="4" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; font-family: inherit;" placeholder="<?php echo e(t('cyber-todo.justification_placeholder')); ?>" required></textarea>
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" data-action="closeTierModal" style="padding: 10px 20px; border: 1px solid #ddd; background: white; color: #666; border-radius: 4px; cursor: pointer; font-size: 14px;"><?php echo e(t('cyber-todo.cancel_btn')); ?></button>
                    <button type="submit" style="padding: 10px 20px; border: none; background: #dc2626; color: white; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: 500;"><?php echo e(t('cyber-todo.assign_tier_btn')); ?></button>
                </div>
            </form>
        </div>
    </div>

    <script nonce="<?php echo cspNonce(); ?>">
        function openTierModal(vendorId, vendorName) {
            document.getElementById('tierVendorId').value = vendorId;
            document.getElementById('tierVendorName').textContent = vendorName;
            document.getElementById('tier_justification').value = '';
            document.getElementById('new_tier').value = '';
            document.getElementById('tierChangeModal').style.display = 'flex';
            document.getElementById('new_tier').focus();
        }

        function closeTierModal() {
            document.getElementById('tierChangeModal').style.display = 'none';
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeTierModal();
        });

        document.getElementById('tierChangeForm').addEventListener('submit', function(e) {
            if (!document.getElementById('tier_justification').value.trim()) {
                e.preventDefault();
                alert(<?php echo json_encode(t('cyber-todo.justification_alert')); ?>);
                document.getElementById('tier_justification').focus();
            }
        });
    </script>

    <!-- Assign To typeahead -->
    <script nonce="<?php echo cspNonce(); ?>">
    (function() {
        var users = <?php echo json_encode(array_map(function($u) {
            return ['id' => (int)$u['id'], 'name' => $u['full_name'] ?: $u['username'], 'username' => $u['username']];
        }, $activeUsers)); ?>;

        var highlighted = -1;

        document.addEventListener('input', function(e) {
            if (!e.target.classList.contains('assign-to-search')) return;
            var wrapper = e.target.closest('.form-group');
            var dropdown = wrapper.querySelector('.assign-to-dropdown');
            var hiddenInput = wrapper.querySelector('.assign-to-id');
            var query = e.target.value.toLowerCase().trim();

            // Clear selection when user types
            hiddenInput.value = '';
            highlighted = -1;

            if (!query) {
                dropdown.style.display = 'none';
                return;
            }

            var matches = users.filter(function(u) {
                return u.name.toLowerCase().indexOf(query) !== -1 || u.username.toLowerCase().indexOf(query) !== -1;
            });

            // Names come from profiles, SAML and SCIM: build the options as nodes so markup in a name stays text.
            dropdown.textContent = '';
            if (matches.length === 0) {
                var none = document.createElement('div');
                none.className = 'no-results';
                none.textContent = <?php echo json_encode(t('cyber-todo.no_users_found')); ?>;
                dropdown.appendChild(none);
            } else {
                matches.forEach(function(u) {
                    var opt = document.createElement('div');
                    opt.className = 'assign-option';
                    opt.dataset.id = u.id;
                    opt.dataset.name = u.name;
                    opt.appendChild(document.createTextNode(u.name));
                    var handle = document.createElement('span');
                    handle.className = 'assign-username';
                    handle.textContent = '@' + u.username;
                    opt.appendChild(handle);
                    dropdown.appendChild(opt);
                });
            }
            dropdown.style.display = 'block';
        });

        // Click on an option
        document.addEventListener('click', function(e) {
            var option = e.target.closest('.assign-option');
            if (option) {
                var wrapper = option.closest('.form-group');
                wrapper.querySelector('.assign-to-id').value = option.dataset.id;
                wrapper.querySelector('.assign-to-search').value = option.dataset.name;
                wrapper.querySelector('.assign-to-dropdown').style.display = 'none';
                return;
            }
            // Click outside closes all dropdowns
            document.querySelectorAll('.assign-to-dropdown').forEach(function(dd) {
                dd.style.display = 'none';
            });
        });

        // Keyboard navigation
        document.addEventListener('keydown', function(e) {
            if (!e.target.classList.contains('assign-to-search')) return;
            var wrapper = e.target.closest('.form-group');
            var dropdown = wrapper.querySelector('.assign-to-dropdown');
            var options = dropdown.querySelectorAll('.assign-option');
            if (!options.length || dropdown.style.display === 'none') return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                highlighted = Math.min(highlighted + 1, options.length - 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                highlighted = Math.max(highlighted - 1, 0);
            } else if (e.key === 'Enter' && highlighted >= 0) {
                e.preventDefault();
                options[highlighted].click();
                highlighted = -1;
                return;
            } else if (e.key === 'Escape') {
                dropdown.style.display = 'none';
                highlighted = -1;
                return;
            } else {
                return;
            }
            options.forEach(function(o, i) {
                o.classList.toggle('highlighted', i === highlighted);
            });
            options[highlighted].scrollIntoView({block: 'nearest'});
        });

        // Focus shows full list
        document.addEventListener('focusin', function(e) {
            if (!e.target.classList.contains('assign-to-search')) return;
            var wrapper = e.target.closest('.form-group');
            var dropdown = wrapper.querySelector('.assign-to-dropdown');
            var hiddenInput = wrapper.querySelector('.assign-to-id');
            // If already has a selection, don't re-show
            if (hiddenInput.value) return;
            var query = e.target.value.toLowerCase().trim();
            if (query) {
                e.target.dispatchEvent(new Event('input', {bubbles: true}));
            }
        });
    })();
    </script>
