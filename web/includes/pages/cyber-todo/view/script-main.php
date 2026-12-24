<?php /*
   cyber-todo.php: Page script: filters, activities and actions. Included in place; runs in the page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
        // Bind onblur for completed search hint
        (function() {
            var el = document.getElementById('completedActionsSearch');
            if (el) el.addEventListener('blur', function() { setTimeout(function() { document.getElementById('completedSearchHint').style.display = 'none'; }, 200); });
        })();

        // One action form at a time: opening one closes the others of the same item
        document.addEventListener('click', function(e) {
            var btn = e.target.closest('.todo-actions [data-toggle]');
            if (!btn) return;
            btn.closest('.todo-actions').querySelectorAll('[data-toggle]').forEach(function(other) {
                var form = other === btn ? null : document.getElementById(other.dataset.toggle);
                if (form) form.style.display = 'none';
            });
        });

        function toggleTodo(index) {
            const header = document.getElementById('header-' + index);
            const body = document.getElementById('body-' + index);

            header.classList.toggle('expanded');
            body.classList.toggle('show');
        }

        // Toggle Completed Action Details
        function toggleCompletedAction(index) {
            const row = document.getElementById('completed-row-' + index);
            const detailsRow = document.getElementById('completed-details-' + index);
            const expandIcon = row.querySelector('.expand-icon');

            // Check if currently expanded by looking at the class
            if (row.classList.contains('expanded')) {
                // Collapse
                detailsRow.style.display = 'none';
                row.classList.remove('expanded');
                row.style.background = '';
                if (expandIcon) expandIcon.style.transform = '';
            } else {
                // Expand
                detailsRow.style.display = 'table-row';
                row.classList.add('expanded');
                row.style.background = '#f9fafb';
                if (expandIcon) expandIcon.style.transform = 'rotate(180deg)';
            }
        }

        // Scroll to completed section if hash is present
        if (window.location.hash === '#completed-section') {
            setTimeout(function() {
                document.getElementById('completed-section')?.scrollIntoView({ behavior: 'smooth' });
            }, 100);
        }

        // Type-ahead filtering for completed actions (only active when viewing last 30 days)
        const isSearchingAllHistory = <?php echo $searchingAllHistory ? 'true' : 'false'; ?>;

        function filterCompletedActions() {
            // Don't do client-side filtering if we're already viewing all-history server results
            if (isSearchingAllHistory) {
                return;
            }

            const searchInput = document.getElementById('completedActionsSearch');
            const table = document.getElementById('completedActionsTable');
            const hint = document.getElementById('completedSearchHint');
            const filterCount = document.getElementById('completedFilterCount');
            const clearBtn = document.getElementById('clearCompletedSearch');

            if (!searchInput || !table) return;

            const query = searchInput.value.toLowerCase().trim();
            const rows = table.querySelectorAll('tbody tr');
            let visibleCount = 0;

            rows.forEach(function(row) {
                // Skip detail rows
                if (row.id && row.id.startsWith('completed-details-')) {
                    return;
                }

                const vendorName = (row.getAttribute('data-vendor') || '').toLowerCase();
                const domain = (row.getAttribute('data-domain') || '').toLowerCase();
                const stakeholderName = (row.getAttribute('data-stakeholder') || '').toLowerCase();
                const stakeholderEmail = (row.getAttribute('data-stakeholder-email') || '').toLowerCase();

                const matches = query === '' ||
                              vendorName.includes(query) ||
                              domain.includes(query) ||
                              stakeholderName.includes(query) ||
                              stakeholderEmail.includes(query);

                if (matches) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                    // Also hide the corresponding details row
                    const rowId = row.id;
                    if (rowId) {
                        const index = rowId.replace('completed-row-', '');
                        const detailsRow = document.getElementById('completed-details-' + index);
                        if (detailsRow) {
                            detailsRow.style.display = 'none';
                        }
                    }
                }
            });

            // Show/hide hint and update count
            if (query !== '') {
                hint.style.display = 'block';
                filterCount.textContent = visibleCount;
            } else {
                hint.style.display = 'none';
            }

            // Show/hide clear button (only when not searching all history)
            if (clearBtn) {
                clearBtn.style.display = 'none'; // Clear button only shows when searching all history
            }

            // Show/hide no results message
            const noResultsMsg = document.getElementById('noResultsMessage');
            if (noResultsMsg) {
                noResultsMsg.style.display = (visibleCount === 0 && query !== '') ? 'block' : 'none';
            }
        }

        // Attach event listener only when viewing last 30 days
        const completedSearchInput = document.getElementById('completedActionsSearch');
        if (completedSearchInput && !isSearchingAllHistory) {
            completedSearchInput.addEventListener('input', filterCompletedActions);
        }

    </script>
