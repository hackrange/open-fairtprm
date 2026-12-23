<?php /*
   includes/admin/users.php: User search and pagination. Included in place; runs in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
// User search and pagination functionality
(function() {
    const searchInput = document.getElementById('userSearchInput');
    const clearBtn = document.getElementById('userSearchClear');
    const tableBody = document.getElementById('usersTableBody');

    if (!searchInput || !tableBody) return;

    const allRows = Array.from(tableBody.querySelectorAll('.user-row'));
    let filteredRows = [...allRows];
    let currentPage = 1;
    let perPage = 25;
    let activeGroupFilter = null;
    let debounceTimer;

    function getFilteredRows() {
        const query = searchInput.value.toLowerCase().trim();

        let rows = allRows;

        // Apply group/status filter first
        if (activeGroupFilter) {
            rows = rows.filter(row => {
                // Handle special filters
                if (activeGroupFilter === '__superadmin__') {
                    return row.dataset.superadmin === '1';
                } else if (activeGroupFilter === '__active__') {
                    return row.dataset.active === '1';
                } else if (activeGroupFilter === '__inactive__') {
                    return row.dataset.active === '0';
                } else {
                    // Regular group filter
                    const groups = row.dataset.groups || '';
                    return groups.includes(activeGroupFilter.toLowerCase());
                }
            });
        }

        // Then apply search filter
        if (query.length > 0) {
            const queryParts = query.split(/\s+/);
            rows = rows.filter(row => {
                const username = row.dataset.username || '';
                const fullname = row.dataset.fullname || '';
                const email = row.dataset.email || '';
                const groups = row.dataset.groups || '';
                const searchText = `${username} ${fullname} ${email} ${groups}`;
                return queryParts.every(part => searchText.includes(part));
            });
        }

        return rows;
    }

    function updateDisplay() {
        filteredRows = getFilteredRows();
        const totalFiltered = filteredRows.length;
        const totalPages = Math.ceil(totalFiltered / perPage) || 1;

        // Ensure current page is valid
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIndex = (currentPage - 1) * perPage;
        const endIndex = Math.min(startIndex + perPage, totalFiltered);

        // Hide all rows first
        allRows.forEach(row => row.style.display = 'none');

        // Show only rows for current page
        for (let i = startIndex; i < endIndex; i++) {
            filteredRows[i].style.display = '';
        }

        // Update showing range
        const showingRange = document.getElementById('userShowingRange');
        const totalCount = document.getElementById('userTotalCount');
        if (showingRange) {
            if (totalFiltered === 0) {
                showingRange.textContent = '0';
            } else {
                showingRange.textContent = `${startIndex + 1}-${endIndex}`;
            }
        }
        if (totalCount) {
            totalCount.textContent = totalFiltered;
        }

        // Update page info
        const pageInfo = document.getElementById('pageInfo');
        if (pageInfo) {
            pageInfo.textContent = <?php echo json_encode(t('admin_users.page_word')); ?> + ' ' + currentPage + ' ' + <?php echo json_encode(t('admin_users.of_word')); ?> + ' ' + totalPages;
        }

        // Update button states
        const pageFirst = document.getElementById('pageFirst');
        const pagePrev = document.getElementById('pagePrev');
        const pageNext = document.getElementById('pageNext');
        const pageLast = document.getElementById('pageLast');

        const disabledStyle = { opacity: '0.5', cursor: 'not-allowed' };
        const enabledStyle = { opacity: '1', cursor: 'pointer' };

        if (pageFirst) Object.assign(pageFirst.style, currentPage === 1 ? disabledStyle : enabledStyle);
        if (pagePrev) Object.assign(pagePrev.style, currentPage === 1 ? disabledStyle : enabledStyle);
        if (pageNext) Object.assign(pageNext.style, currentPage >= totalPages ? disabledStyle : enabledStyle);
        if (pageLast) Object.assign(pageLast.style, currentPage >= totalPages ? disabledStyle : enabledStyle);

        // Show/hide clear button
        const query = searchInput.value.trim();
        if (clearBtn) {
            clearBtn.style.display = (query.length > 0 || activeGroupFilter) ? 'block' : 'none';
        }
    }

    // Expose functions globally
    window.goToPage = function(action) {
        const totalPages = Math.ceil(filteredRows.length / perPage) || 1;
        switch(action) {
            case 'first': currentPage = 1; break;
            case 'prev': if (currentPage > 1) currentPage--; break;
            case 'next': if (currentPage < totalPages) currentPage++; break;
            case 'last': currentPage = totalPages; break;
        }
        updateDisplay();
    };

    window.changePerPage = function(value) {
        perPage = parseInt(value);
        currentPage = 1;
        updateDisplay();
    };

    window.filterByGroup = function(groupName) {
        if (activeGroupFilter === groupName) {
            // Toggle off
            activeGroupFilter = null;
            document.querySelectorAll('.group-filter-tag').forEach(tag => {
                tag.classList.remove('active');
                tag.setAttribute('aria-pressed', 'false');
            });
        } else {
            activeGroupFilter = groupName;
            document.querySelectorAll('.group-filter-tag').forEach(tag => {
                const on = tag.dataset.group === groupName;
                tag.classList.toggle('active', on);
                tag.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
        }
        currentPage = 1;
        updateDisplay();
    };

    window.clearUserSearch = function() {
        searchInput.value = '';
        activeGroupFilter = null;
        document.querySelectorAll('.group-filter-tag').forEach(tag => {
            tag.classList.remove('active');
            tag.setAttribute('aria-pressed', 'false');
        });
        currentPage = 1;
        searchInput.focus();
        updateDisplay();
    };

    // Debounced search
    searchInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function() {
            currentPage = 1;
            updateDisplay();
        }, 150);
    });

    // Immediate search on Enter, clear on Escape
    searchInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            clearTimeout(debounceTimer);
            currentPage = 1;
            updateDisplay();
        }
        if (e.key === 'Escape') {
            clearUserSearch();
        }
    });

    // Initial display
    updateDisplay();
})();
</script>
