<?php // vendor-onboarding: scripts: stakeholder reassignment and field editing. ?>
    <?php if ($editMode && $canAssignStakeholders): ?>
    <!-- Stakeholder Reassign Modal -->
    <div id="reassignModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center;">
        <div style="background: white; padding: 30px; border-radius: 8px; max-width: 500px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.3);">
            <h3 style="margin: 0 0 20px 0; color: #333; font-size: 20px;"><?php echo e(t('vendor-onboarding.modal_reassign_stakeholder')); ?></h3>

            <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>" id="reassignForm">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="reassign_stakeholder" value="1">
                <input type="hidden" name="stakeholder_user_id" id="reassignUserId" value="">

                <div style="margin-bottom: 20px;">
                    <label for="reassignSearch" style="display: block; margin-bottom: 8px; font-weight: 500; color: #333;"><?php echo e(t('vendor-onboarding.label_search_user')); ?></label>
                    <div style="position: relative;">
                        <input type="text" id="reassignSearch" placeholder="<?php echo e(t('vendor-onboarding.placeholder_type_name_username')); ?>" autocomplete="off"
                            style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; font-family: inherit;">
                        <div id="reassignSuggestions" class="autocomplete-suggestions" style="display: none;"></div>
                    </div>
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" data-action="closeReassignModal" style="padding: 10px 20px; border: 1px solid #ddd; background: white; color: #666; border-radius: 4px; cursor: pointer; font-size: 14px;"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></button>
                    <button type="submit" id="reassignSubmitBtn" style="padding: 10px 20px; border: none; background: #6b7280; color: white; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: 500; opacity: 0.5;" disabled><?php echo e(t('vendor-onboarding.btn_reassign')); ?></button>
                </div>
            </form>
        </div>
    </div>

    <script nonce="<?php echo cspNonce(); ?>">
        // Reassign modal
        (function() {
            var modal = document.getElementById('reassignModal');
            var searchInput = document.getElementById('reassignSearch');
            var hiddenInput = document.getElementById('reassignUserId');
            var suggestionsBox = document.getElementById('reassignSuggestions');
            var submitBtn = document.getElementById('reassignSubmitBtn');
            if (!modal) return;

            var debounceTimer = null;
            var highlightedIdx = -1;
            var currentResults = [];

            function openModal() {
                searchInput.value = '';
                hiddenInput.value = '';
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.5';
                if (suggestionsBox) suggestionsBox.style.display = 'none';
                modal.style.display = 'flex';
                searchInput.focus();
            }
            function closeModal() {
                modal.style.display = 'none';
            }

            // Use event delegation for open button
            document.addEventListener('click', function(e) {
                var btn = e.target.closest('[data-action="openReassignModal"]');
                if (btn) openModal();
                var closeBtn = e.target.closest('[data-action="closeReassignModal"]');
                if (closeBtn) closeModal();
                if (e.target === modal) closeModal();
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.style.display === 'flex') closeModal();
            });

            // Typeahead search
            function searchUsers(query) {
                if (query.length < 3) { suggestionsBox.style.display = 'none'; return; }
                suggestionsBox.innerHTML = <?php echo json_encode(t('vendor-onboarding.js_searching_html')); ?>;
                suggestionsBox.style.display = 'block';

                fetch('api/search-users.php?q=' + encodeURIComponent(query) + '&request_id=<?php echo $requestId; ?>')
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data.success && data.users.length > 0) {
                            currentResults = data.users;
                            highlightedIdx = -1;
                            renderSuggestions(data.users);
                        } else {
                            currentResults = [];
                            suggestionsBox.innerHTML = <?php echo json_encode(t('vendor-onboarding.js_no_users_html')); ?>;
                        }
                    })
                    .catch(function() {
                        currentResults = [];
                        suggestionsBox.innerHTML = <?php echo json_encode(t('vendor-onboarding.js_search_error_html')); ?>;
                    });
            }

            function renderSuggestions(users) {
                suggestionsBox.innerHTML = users.map(function(u, i) {
                    var nameDiv = document.createElement('div');
                    nameDiv.textContent = u.display;
                    var emailPart = u.email ? '<div class="user-email">' + escapeHtml(u.email) + '</div>' : '';
                    return '<div class="autocomplete-item" data-user-id="' + u.id + '" data-display="' + escapeHtml(u.display) + '" data-index="' + i + '"><div class="user-name">' + escapeHtml(u.display) + '</div>' + emailPart + '</div>';
                }).join('');
                suggestionsBox.querySelectorAll('.autocomplete-item').forEach(function(item) {
                    item.addEventListener('click', function() { selectUser(item); });
                });
            }

            function selectUser(item) {
                hiddenInput.value = item.dataset.userId;
                searchInput.value = item.dataset.display;
                suggestionsBox.style.display = 'none';
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
                submitBtn.style.background = 'var(--theme-header-color)';
            }

            function escapeHtml(text) {
                var div = document.createElement('div');
                div.textContent = text || '';
                return div.innerHTML;
            }

            searchInput.addEventListener('input', function() {
                hiddenInput.value = '';
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.5';
                submitBtn.style.background = '#6b7280';
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function() { searchUsers(searchInput.value); }, 300);
            });

            searchInput.addEventListener('keydown', function(e) {
                if (suggestionsBox.style.display === 'none') return;
                var items = suggestionsBox.querySelectorAll('.autocomplete-item');
                if (items.length === 0) return;
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    highlightedIdx = Math.min(highlightedIdx + 1, items.length - 1);
                    items.forEach(function(it, i) { it.classList.toggle('highlighted', i === highlightedIdx); });
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    highlightedIdx = Math.max(highlightedIdx - 1, 0);
                    items.forEach(function(it, i) { it.classList.toggle('highlighted', i === highlightedIdx); });
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (highlightedIdx >= 0 && items[highlightedIdx]) selectUser(items[highlightedIdx]);
                } else if (e.key === 'Escape') {
                    suggestionsBox.style.display = 'none';
                }
            });

            document.addEventListener('click', function(e) {
                if (suggestionsBox && !searchInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
                    suggestionsBox.style.display = 'none';
                }
            });

            document.getElementById('reassignForm').addEventListener('submit', function(e) {
                if (!hiddenInput.value) { e.preventDefault(); alert(<?php echo json_encode(t('vendor-onboarding.js_select_user_assign')); ?>); }
            });
        })();
    </script>
    <?php endif; ?>

    <?php if (($canEdit || $canEditProcurementFields) && $editMode): ?>
    <script nonce="<?php echo cspNonce(); ?>">
    (function() {
        var editing = false;
        var toggleBtn = document.getElementById('toggleEditBtn');
        var editActions = document.getElementById('editActions');
        var cancelBtn = document.getElementById('cancelEditBtn');
        if (!toggleBtn) return;

        function setEditMode(on) {
            editing = on;
            document.querySelectorAll('.vendor-field-display').forEach(function(el) { el.style.display = on ? 'none' : ''; });
            document.querySelectorAll('.vendor-field-edit').forEach(function(el) { el.style.display = on ? '' : 'none'; });
            if (editActions) editActions.style.display = on ? 'flex' : 'none';
            toggleBtn.style.display = on ? 'none' : '';
        }

        toggleBtn.addEventListener('click', function() { setEditMode(true); });
        // Cancel loads the page again: that drops every typed value, the phone and VAT widgets included.
        if (cancelBtn) cancelBtn.addEventListener('click', function() {
            window.location.href = 'vendor-onboarding.php?id=<?php echo (int)$requestId; ?>';
        });

        // "Add VAT" buttons (shown when no VAT is on file) jump straight into edit
        // mode and focus the VAT field.
        document.querySelectorAll('.vat-add-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                setEditMode(true);
                var t = btn.getAttribute('data-vat-target');
                var inp = t && document.getElementById(t + '_primary');
                if (inp) { try { inp.focus(); } catch (e) {} }
            });
        });
    })();
    </script>
    <?php endif; ?>

    <script src="app/js/vendor-search.js?v=3.1.0"></script>
    <script src="app/js/mobile-nav.js?v=3"></script>
    <script src="app/js/event-handlers.js?v=3" nonce="<?php echo cspNonce(); ?>"></script>
    <script src="app/js/phone-input.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
    <script src="app/js/vat-input.js?v=2" nonce="<?php echo cspNonce(); ?>"></script>
    <script src="app/js/domain-input.js?v=1" nonce="<?php echo cspNonce(); ?>"></script>
    <script nonce="<?php echo cspNonce(); ?>">
    // Procurement Onboarding -> scoring-disabled banner: toggle live when staff
    // change the Yes/No field in edit mode (server already renders it for the
    // saved value on load).
    (function () {
        var banner = document.getElementById('procurementScoringBanner');
        if (!banner) return;
        function sync() {
            var sel = document.querySelector('select[name="vsu_onboarded"]');
            // In edit mode the select drives it; otherwise keep the server-rendered state.
            if (sel) banner.style.display = (sel.value === 'no') ? 'flex' : 'none';
        }
        document.addEventListener('change', function (e) {
            if (e.target && e.target.name === 'vsu_onboarded') sync();
        });
        sync();
    })();
    </script>

