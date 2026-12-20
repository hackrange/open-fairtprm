<?php /*
   vendor-srs-list.php: Add case modal script. Included in place; runs in the page's scope.
*/ ?>
    <?php if ($isAdmin || $isCyberTPRM): ?>
    <script nonce="<?php echo cspNonce(); ?>">
        // Add Case modal
        (function() {
            var modal = document.getElementById('addCaseModal');
            if (!modal) return;

            var cancelBtn = document.getElementById('addCaseCancelBtn');
            var titleInput = document.getElementById('addCaseTitle');
            var descInput = document.getElementById('addCaseDescription');
            var dueDateInput = document.getElementById('addCaseDueDate');
            var assigneeInput = document.getElementById('addCaseAssigneeInput');
            var assigneeHidden = document.getElementById('addCaseAssignedTo');
            var vendorIdInput = document.getElementById('addCaseVendorId');
            var vendorLabel = document.getElementById('addCaseVendorLabel');
            var suggestionsBox = document.getElementById('addCaseAssigneeSuggestions');
            var allowedGroups = 'cyber_tprm,administrator';

            function openAddCaseModal(vendorId, vendorName) {
                vendorIdInput.value = vendorId;
                vendorLabel.textContent = vendorName ? <?php echo json_encode(t('vendor-srs-list.js_vendor_label_prefix')); ?> + vendorName : '';
                titleInput.value = '';
                descInput.value = '';
                dueDateInput.value = '';
                assigneeInput.value = '';
                assigneeHidden.value = '';
                if (suggestionsBox) suggestionsBox.style.display = 'none';
                modal.style.display = 'flex';
                titleInput.focus();
            }

            function closeAddCaseModal() {
                modal.style.display = 'none';
            }

            // Attach click handlers to all "Add Case" links
            document.querySelectorAll('.add-case-link').forEach(function(link) {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    openAddCaseModal(this.dataset.vendorId, this.dataset.vendorName);
                });
            });

            cancelBtn.addEventListener('click', closeAddCaseModal);

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.style.display === 'flex') closeAddCaseModal();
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
                suggestionsBox.innerHTML = '<div class="autocomplete-loading">' + <?php echo json_encode(e(t('vendor-srs-list.js_searching'))); ?> + '</div>';
                suggestionsBox.style.display = 'block';

                var url = 'api/search-users.php?q=' + encodeURIComponent(query);
                if (allowedGroups) url += '&groups=' + encodeURIComponent(allowedGroups);

                fetch(url)
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data.success && data.users.length > 0) {
                            results = data.users;
                            highlightedIdx = -1;
                            renderSuggestions(data.users);
                        } else {
                            results = [];
                            suggestionsBox.innerHTML = '<div class="autocomplete-no-results">' + <?php echo json_encode(e(t('vendor-srs-list.js_no_users_found'))); ?> + '</div>';
                        }
                    })
                    .catch(function() {
                        results = [];
                        suggestionsBox.innerHTML = '<div class="autocomplete-no-results">' + <?php echo json_encode(e(t('vendor-srs-list.js_search_error'))); ?> + '</div>';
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

            document.addEventListener('click', function(e) {
                if (!assigneeInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
                    suggestionsBox.style.display = 'none';
                }
            });
        })();
    </script>
    <?php endif; ?>
