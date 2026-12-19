<?php // vendor-onboarding: scripts: assignee type-ahead, tier and alternates. ?>
        <?php if ($canAddNotes): ?>
        // Case note modal and assignee type-ahead
        (function() {
            var modal = document.getElementById('caseNoteModal');
            var openBtn = document.getElementById('createCaseNoteBtn');
            var cancelBtn = document.getElementById('caseNoteCancelBtn');
            if (!modal || !openBtn) return;

            var titleInput = document.getElementById('caseNoteTitle');
            var descInput = document.getElementById('caseNoteDescription');
            var dueDateInput = document.getElementById('caseNoteDueDate');
            var assigneeInput = document.getElementById('caseNoteAssigneeInput');
            var assigneeHidden = document.getElementById('caseNoteAssignedTo');
            var suggestionsBox = document.getElementById('caseNoteAssigneeSuggestions');
            var allowedGroups = <?php echo json_encode($allowedNoteGroups); ?>;

            function openModal() {
                titleInput.value = '';
                descInput.value = '';
                dueDateInput.value = '';
                assigneeInput.value = '';
                assigneeHidden.value = '';
                if (suggestionsBox) suggestionsBox.style.display = 'none';
                modal.style.display = 'flex';
                titleInput.focus();
            }

            function closeModal() {
                modal.style.display = 'none';
            }

            openBtn.addEventListener('click', openModal);
            cancelBtn.addEventListener('click', closeModal);

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.style.display === 'flex') closeModal();
            });

            // Assignee type-ahead
            if (!assigneeInput || !suggestionsBox) return;

            var debounceTimer = null;
            var highlightedIdx = -1;
            var results = [];

            function escapeHtml(text) {
                var div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            function searchAssignees(query) {
                if (query.length < 2) {
                    suggestionsBox.style.display = 'none';
                    return;
                }
                suggestionsBox.innerHTML = <?php echo json_encode(t('vendor-onboarding.js_searching_html')); ?>;
                suggestionsBox.style.display = 'block';

                var url = 'api/search-users.php?q=' + encodeURIComponent(query);
                if (allowedGroups) url += '&groups=' + encodeURIComponent(allowedGroups);
                var requestId = <?php echo $requestId ?: 0; ?>;
                if (requestId) url += '&request_id=' + requestId;

                fetch(url)
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data.success && data.users.length > 0) {
                            results = data.users;
                            highlightedIdx = -1;
                            renderSuggestions(data.users);
                        } else {
                            results = [];
                            suggestionsBox.innerHTML = <?php echo json_encode(t('vendor-onboarding.js_no_users_html')); ?>;
                        }
                    })
                    .catch(function() {
                        results = [];
                        suggestionsBox.innerHTML = <?php echo json_encode(t('vendor-onboarding.js_search_error_html')); ?>;
                    });
            }

            function renderSuggestions(users) {
                suggestionsBox.innerHTML = users.map(function(u, i) {
                    return '<div class="autocomplete-item" data-user-id="' + u.id + '" data-display="' + escapeHtml(u.display) + '" data-index="' + i + '">' +
                        '<div class="user-name">' + escapeHtml(u.display) + '</div>' +
                        (u.email ? '<div class="user-email">' + escapeHtml(u.email) + '</div>' : '') +
                        '</div>';
                }).join('');

                suggestionsBox.querySelectorAll('.autocomplete-item').forEach(function(item) {
                    item.addEventListener('click', function() { selectAssignee(item); });
                });
            }

            function selectAssignee(item) {
                assigneeHidden.value = item.dataset.userId;
                assigneeInput.value = item.dataset.display;
                suggestionsBox.style.display = 'none';
                results = [];
                highlightedIdx = -1;
            }

            function updateHighlight() {
                var items = suggestionsBox.querySelectorAll('.autocomplete-item');
                items.forEach(function(item, i) {
                    item.classList.toggle('highlighted', i === highlightedIdx);
                });
            }

            assigneeInput.addEventListener('input', function() {
                // Clear hidden ID when user changes text (invalidates stale selection)
                assigneeHidden.value = '';
                clearTimeout(debounceTimer);
                var val = this.value;
                debounceTimer = setTimeout(function() { searchAssignees(val); }, 300);
            });

            assigneeInput.addEventListener('keydown', function(e) {
                if (suggestionsBox.style.display === 'none') return;
                var items = suggestionsBox.querySelectorAll('.autocomplete-item');
                if (items.length === 0) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    highlightedIdx = Math.min(highlightedIdx + 1, items.length - 1);
                    updateHighlight();
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    highlightedIdx = Math.max(highlightedIdx - 1, 0);
                    updateHighlight();
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (highlightedIdx >= 0 && items[highlightedIdx]) {
                        selectAssignee(items[highlightedIdx]);
                    }
                } else if (e.key === 'Escape') {
                    suggestionsBox.style.display = 'none';
                }
            });

            // Click outside suggestions to dismiss (not the modal)
            document.addEventListener('click', function(e) {
                if (!assigneeInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
                    suggestionsBox.style.display = 'none';
                }
            });
        })();

        // Case reassignment modal and type-ahead
        (function() {
            var modal = document.getElementById('caseReassignModal');
            if (!modal) return;

            var searchInput = document.getElementById('caseReassignSearch');
            var hiddenCaseId = document.getElementById('caseReassignCaseId');
            var hiddenUserId = document.getElementById('caseReassignUserId');
            var suggestionsBox = document.getElementById('caseReassignSuggestions');
            var submitBtn = document.getElementById('caseReassignSubmitBtn');
            var cancelBtn = document.getElementById('caseReassignCancelBtn');
            var allowedGroups = <?php echo json_encode($allowedNoteGroups); ?>;

            var debounceTimer = null;
            var highlightedIdx = -1;

            function escapeHtml(text) {
                var div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            function openModal(caseId) {
                hiddenCaseId.value = caseId;
                hiddenUserId.value = '';
                searchInput.value = '';
                if (suggestionsBox) suggestionsBox.style.display = 'none';
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.5';
                modal.style.display = 'flex';
                searchInput.focus();
            }

            function closeModal() {
                modal.style.display = 'none';
            }

            // Open via data-action buttons on case cards
            document.addEventListener('click', function(e) {
                var btn = e.target.closest('[data-action="openCaseReassignModal"]');
                if (btn) {
                    openModal(btn.dataset.caseId);
                    return;
                }
            });

            cancelBtn.addEventListener('click', closeModal);

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.style.display === 'flex') closeModal();
            });

            function searchUsers(query) {
                if (query.length < 2) {
                    suggestionsBox.style.display = 'none';
                    return;
                }
                suggestionsBox.innerHTML = <?php echo json_encode(t('vendor-onboarding.js_searching_html')); ?>;
                suggestionsBox.style.display = 'block';

                var url = 'api/search-users.php?q=' + encodeURIComponent(query);
                if (allowedGroups) url += '&groups=' + encodeURIComponent(allowedGroups);
                var requestId = <?php echo $requestId ?: 0; ?>;
                if (requestId) url += '&request_id=' + requestId;

                fetch(url)
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data.success && data.users.length > 0) {
                            highlightedIdx = -1;
                            suggestionsBox.innerHTML = data.users.map(function(u, i) {
                                return '<div class="autocomplete-item" data-user-id="' + u.id + '" data-display="' + escapeHtml(u.display) + '" data-index="' + i + '">' +
                                    '<div class="user-name">' + escapeHtml(u.display) + '</div>' +
                                    (u.email ? '<div class="user-email">' + escapeHtml(u.email) + '</div>' : '') +
                                    '</div>';
                            }).join('');
                            suggestionsBox.querySelectorAll('.autocomplete-item').forEach(function(item) {
                                item.addEventListener('click', function() { selectUser(item); });
                            });
                        } else {
                            suggestionsBox.innerHTML = <?php echo json_encode(t('vendor-onboarding.js_no_users_html')); ?>;
                        }
                    })
                    .catch(function() {
                        suggestionsBox.innerHTML = <?php echo json_encode(t('vendor-onboarding.js_search_error_html')); ?>;
                    });
            }

            function selectUser(item) {
                hiddenUserId.value = item.dataset.userId;
                searchInput.value = item.dataset.display;
                suggestionsBox.style.display = 'none';
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
                highlightedIdx = -1;
            }

            searchInput.addEventListener('input', function() {
                hiddenUserId.value = '';
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.5';
                clearTimeout(debounceTimer);
                var val = this.value;
                debounceTimer = setTimeout(function() { searchUsers(val); }, 300);
            });

            searchInput.addEventListener('keydown', function(e) {
                if (suggestionsBox.style.display === 'none') return;
                var items = suggestionsBox.querySelectorAll('.autocomplete-item');
                if (items.length === 0) return;
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    highlightedIdx = Math.min(highlightedIdx + 1, items.length - 1);
                    items.forEach(function(item, i) { item.classList.toggle('highlighted', i === highlightedIdx); });
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    highlightedIdx = Math.max(highlightedIdx - 1, 0);
                    items.forEach(function(item, i) { item.classList.toggle('highlighted', i === highlightedIdx); });
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (highlightedIdx >= 0 && items[highlightedIdx]) selectUser(items[highlightedIdx]);
                } else if (e.key === 'Escape') {
                    suggestionsBox.style.display = 'none';
                }
            });

            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
                    suggestionsBox.style.display = 'none';
                }
            });

            document.getElementById('caseReassignForm').addEventListener('submit', function(e) {
                if (!hiddenUserId.value) { e.preventDefault(); alert(<?php echo json_encode(t('vendor-onboarding.js_select_user_assign')); ?>); }
            });
        })();
        <?php endif; ?>

    </script>

    <?php if ($editMode && $canEditTier): ?>
    <!-- Tier Change Modal -- assign or reassign vendor risk tier without
         leaving the onboarding page. Justification required because compliance. -->
    <div id="tierChangeModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center;">
        <div style="background: white; padding: 30px; border-radius: 8px; max-width: 500px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.3);">
            <h3 style="margin: 0 0 20px 0; color: #333; font-size: 20px;"><?php echo empty($request['vendor_tier']) ? t('vendor-onboarding.tier_assign') : t('vendor-onboarding.tier_change'); ?> <?php echo e(t('vendor-onboarding.vendor_risk_tier_suffix')); ?></h3>

            <form method="POST" action="vendor-onboarding.php?id=<?php echo $requestId; ?>" id="tierChangeForm">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="update_tier" value="1">

                <div style="margin-bottom: 20px;">
                    <label for="new_tier" style="display: block; margin-bottom: 8px; font-weight: 500; color: #333;"><?php echo e(t('vendor-onboarding.label_tier_colon')); ?></label>
                    <select id="new_tier" name="new_tier" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                        <option value=""><?php echo e(t('vendor-onboarding.not_assigned')); ?></option>
                        <option value="1" <?php echo ($request['vendor_tier'] ?? '') === '1' ? 'selected' : ''; ?>><?php echo e(t('vendor-onboarding.tier1_full')); ?></option>
                        <option value="2" <?php echo ($request['vendor_tier'] ?? '') === '2' ? 'selected' : ''; ?>><?php echo e(t('vendor-onboarding.tier2_full')); ?></option>
                        <option value="3" <?php echo ($request['vendor_tier'] ?? '') === '3' ? 'selected' : ''; ?>><?php echo e(t('vendor-onboarding.tier3_full')); ?></option>
                    </select>
                </div>

                <div style="margin-bottom: 20px;">
                    <label for="tier_justification" style="display: block; margin-bottom: 8px; font-weight: 500; color: #333;"><?php echo e(t('vendor-onboarding.label_justification_colon')); ?> <span style="color: #dc2626;">*</span></label>
                    <textarea id="tier_justification" name="tier_justification" rows="4" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; font-family: inherit;" placeholder="<?php echo e(t('vendor-onboarding.tier_reason_prefix')); ?> <?php echo empty($request['vendor_tier']) ? t('vendor-onboarding.word_assignment') : t('vendor-onboarding.word_change'); ?>..." required></textarea>
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" data-action="closeTierModal" style="padding: 10px 20px; border: 1px solid #ddd; background: white; color: #666; border-radius: 4px; cursor: pointer; font-size: 14px;"><?php echo e(t('vendor-onboarding.btn_cancel')); ?></button>
                    <button type="submit" style="padding: 10px 20px; border: none; background: <?php echo empty($request['vendor_tier']) ? '#dc2626' : '#f59e0b'; ?>; color: white; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: 500;">
                        <?php echo empty($request['vendor_tier']) ? t('vendor-onboarding.btn_assign_tier') : t('vendor-onboarding.btn_update_tier'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script nonce="<?php echo cspNonce(); ?>">
        function openTierModal() {
            document.getElementById('tier_justification').value = '';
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
                alert(<?php echo json_encode(t('vendor-onboarding.js_tier_justification')); ?>);
                document.getElementById('tier_justification').focus();
            }
        });
    </script>
    <?php endif; ?>

    <?php if ($canManageAlternates): ?>
    <!-- Alternate Stakeholders Modal -->
    <div id="alternatesModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center;">
        <div style="background: white; padding: 30px; border-radius: 8px; max-width: 520px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.3);">
            <h3 style="margin: 0 0 8px 0; color: #333; font-size: 20px;"><?php echo e(t('vendor-onboarding.modal_alternates')); ?></h3>
            <p style="margin: 0 0 16px 0; color: #6b7280; font-size: 13px;"><?php echo e(t('vendor-onboarding.help_alternates')); ?></p>

            <div id="alternatesCurrent" style="margin-bottom: 18px;">
                <?php if (empty($alternateStakeholders)): ?>
                    <div style="color: #9ca3af; font-size: 13px;"><?php echo e(t('vendor-onboarding.no_alternates')); ?></div>
                <?php else: foreach ($alternateStakeholders as $alt): ?>
                    <form method="POST" action="vendor-onboarding.php?id=<?php echo (int)$requestId; ?>" style="display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 6px 0; border-bottom: 1px solid #f3f4f6;">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                        <input type="hidden" name="alternate_action" value="remove">
                        <input type="hidden" name="alternate_user_id" value="<?php echo (int)$alt['id']; ?>">
                        <span>
                            <strong><?php echo e($alt['full_name'] ?: $alt['username']); ?></strong>
                            <span style="color: #6b7280; font-size: 12px;"><?php echo e($alt['email'] ?? ''); ?></span>
                        </span>
                        <button type="submit" class="btn" style="padding: 3px 10px; font-size: 12px; background: #fee2e2; color: #991b1b; border: 1px solid #fecaca;"><?php echo e(t('vendor-onboarding.btn_remove')); ?></button>
                    </form>
                <?php endforeach; endif; ?>
            </div>

            <form method="POST" action="vendor-onboarding.php?id=<?php echo (int)$requestId; ?>" id="alternateAddForm">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="alternate_action" value="add">
                <input type="hidden" name="alternate_user_id" id="alternateUserId" value="">
                <label for="alternateSearch" style="display: block; margin-bottom: 8px; font-weight: 500; color: #333;"><?php echo e(t('vendor-onboarding.label_add_alternate')); ?></label>
                <div style="position: relative; margin-bottom: 20px;">
                    <input type="text" id="alternateSearch" placeholder="<?php echo e(t('vendor-onboarding.placeholder_type_name_username')); ?>" autocomplete="off"
                        style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; font-family: inherit; box-sizing: border-box;">
                    <div id="alternateSuggestions" class="autocomplete-suggestions" style="display: none;"></div>
                </div>
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" data-action="closeAlternatesModal" style="padding: 10px 20px; border: 1px solid #ddd; background: white; color: #666; border-radius: 4px; cursor: pointer; font-size: 14px;"><?php echo e(t('vendor-onboarding.btn_close')); ?></button>
                    <button type="submit" id="alternateAddBtn" style="padding: 10px 20px; border: none; background: #6b7280; color: white; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: 500; opacity: 0.5;"><?php echo e(t('vendor-onboarding.btn_add_alternate')); ?></button>
                </div>
            </form>
        </div>
    </div>
    <script nonce="<?php echo cspNonce(); ?>">
        // Alternate stakeholders modal: type-ahead over api/search-users.php (the
        // same endpoint and request_id scope as the Reassign modal). The server
        // re-validates the picked user; the client only fills a hidden id.
        (function() {
            var modal = document.getElementById('alternatesModal');
            if (!modal) return;
            var input = document.getElementById('alternateSearch');
            var hidden = document.getElementById('alternateUserId');
            var box = document.getElementById('alternateSuggestions');
            var addBtn = document.getElementById('alternateAddBtn');
            var form = document.getElementById('alternateAddForm');
            var timer = null, hl = -1;
            var msgs = {
                searching: <?php echo json_encode(t('vendor-onboarding.js_searching_html'), JSON_HEX_TAG | JSON_HEX_AMP); ?>,
                none: <?php echo json_encode(t('vendor-onboarding.js_no_users_html'), JSON_HEX_TAG | JSON_HEX_AMP); ?>,
                error: <?php echo json_encode(t('vendor-onboarding.js_search_error_html'), JSON_HEX_TAG | JSON_HEX_AMP); ?>
            };

            function setReady(ready) {
                addBtn.style.opacity = ready ? '1' : '0.5';
                addBtn.style.background = ready ? 'var(--theme-header-color)' : '#6b7280';
            }
            function open() { input.value = ''; hidden.value = ''; setReady(false); box.style.display = 'none'; modal.style.display = 'flex'; input.focus(); }
            function close() { modal.style.display = 'none'; }

            document.addEventListener('click', function(e) {
                if (e.target.closest('[data-action="openAlternatesModal"]')) open();
                if (e.target.closest('[data-action="closeAlternatesModal"]')) close();
                if (e.target === modal) close();
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.style.display === 'flex') close();
            });

            function pick(item) {
                hidden.value = item.getAttribute('data-user-id');
                input.value = item.getAttribute('data-display');
                box.style.display = 'none';
                setReady(true);
            }
            function render(users) {
                box.textContent = '';
                users.forEach(function(u) {
                    var item = document.createElement('div');
                    item.className = 'autocomplete-item';
                    item.setAttribute('data-user-id', String(u.id));
                    item.setAttribute('data-display', u.display || '');
                    var n = document.createElement('div'); n.className = 'user-name'; n.textContent = u.display || '';
                    item.appendChild(n);
                    if (u.email) { var m = document.createElement('div'); m.className = 'user-email'; m.textContent = u.email; item.appendChild(m); }
                    item.addEventListener('click', function() { pick(item); });
                    box.appendChild(item);
                });
            }
            function search(q) {
                if (q.length < 2) { box.style.display = 'none'; return; }
                box.innerHTML = msgs.searching; box.style.display = 'block';
                fetch('api/search-users.php?q=' + encodeURIComponent(q) + '&request_id=<?php echo (int)$requestId; ?>', { credentials: 'same-origin' })
                    .then(function(r) { return r.json(); })
                    .then(function(d) {
                        if (input.value.trim() !== q) return; // a newer keystroke owns the box
                        hl = -1;
                        if (d.success && d.users && d.users.length) render(d.users); else box.innerHTML = msgs.none;
                    })
                    .catch(function() { box.innerHTML = msgs.error; });
            }
            input.addEventListener('input', function() {
                hidden.value = ''; setReady(false);
                clearTimeout(timer);
                var q = input.value.trim();
                timer = setTimeout(function() { search(q); }, 300);
            });
            input.addEventListener('keydown', function(e) {
                var items = box.querySelectorAll('.autocomplete-item');
                if (box.style.display === 'none' || !items.length) return;
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    hl = e.key === 'ArrowDown' ? Math.min(hl + 1, items.length - 1) : Math.max(hl - 1, 0);
                    items.forEach(function(it, i) { it.classList.toggle('highlighted', i === hl); });
                } else if (e.key === 'Enter' && hl >= 0) {
                    e.preventDefault(); pick(items[hl]);
                }
            });
            // Never post without a picked user. The button stays enabled (a disabled
            // control drops out of the submission); the guard lives here instead.
            form.addEventListener('submit', function(e) {
                if (!hidden.value) { e.preventDefault(); input.focus(); }
            });
        })();
    </script>
    <?php endif; ?>

