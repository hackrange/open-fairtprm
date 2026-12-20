<?php /*
   includes/partials/vendor-tasks-view.php: Task list script: status filters, search and copying an assessment link.
   Included in place; runs in the page's scope.
*/ ?>
<!-- ======================================================================
     JavaScript for client-side filtering, clipboard copy, and UI interactions.
     All functions are global since this is an included partial,
     not a module. Old school but it works.
     ====================================================================== -->
<script nonce="<?php echo cspNonce(); ?>">
/**
 * Handles clicks on the stat badges -- updates the dropdown to match,
 * highlights the clicked badge, and re-runs the filter.
 * This is the "click a number to filter" interaction pattern.
 */
function filterByStatus(status, clickedElement) {
    // Sync the dropdown with the clicked stat badge
    const statusDropdown = document.getElementById('taskStatusFilter');
    if (statusDropdown) {
        statusDropdown.value = status;
    }

    // Swap the active highlight to the clicked badge
    const statItems = document.querySelectorAll('.stat-item');
    statItems.forEach(function(item) {
        item.classList.remove('active');
    });

    if (clickedElement) {
        clickedElement.classList.add('active');
    }

    // Actually apply the filter
    filterTasks();
}

/**
 * Copies the assessment URL to the clipboard.
 * Tries the modern Clipboard API first (navigator.clipboard), falls back
 * to the old-school "create invisible textarea, select, execCommand" hack
 * for browsers that don't support the modern API. Both work, one is just
 * way less hacky than the other.
 */
function copyAssessmentLink(uuid, buttonElement) {
    const baseUrl = window.location.origin;
    const assessmentUrl = baseUrl + '/vendor-assessment.php?token=' + uuid;

    // Try modern clipboard API first
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(assessmentUrl).then(function() {
            showCopySuccess(buttonElement);
        }).catch(function(err) {
            // Modern API failed -- fall back to the textarea trick
            fallbackCopyToClipboard(assessmentUrl, buttonElement);
        });
    } else {
        // Browser too old for Clipboard API -- use the workaround
        fallbackCopyToClipboard(assessmentUrl, buttonElement);
    }
}

/**
 * The "invisible textarea" clipboard hack for older browsers.
 * Creates a hidden textarea, shoves the text in it, selects it,
 * runs document.execCommand('copy'), and cleans up after itself.
 * It's ugly but it's been working since IE9. A true survivor.
 */
function fallbackCopyToClipboard(text, buttonElement) {
    const textArea = document.createElement('textarea');
    textArea.value = text;
    // Position it off-screen so it's invisible but still selectable
    textArea.style.position = 'fixed';
    textArea.style.left = '-999999px';
    textArea.style.top = '-999999px';
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();

    try {
        document.execCommand('copy');
        showCopySuccess(buttonElement);
    } catch (err) {
        console.error('Failed to copy:', err);
        // Last resort -- just show the URL and let them copy manually
        alert('Failed to copy link. Please copy manually: ' + text);
    }

    document.body.removeChild(textArea);
}

/**
 * Visual feedback when copy succeeds -- swaps the button text to "Copied!"
 * with a green background for 2 seconds, then reverts. Satisfying little
 * micro-interaction that confirms the action worked.
 */
function showCopySuccess(buttonElement) {
    const originalText = buttonElement.textContent;
    buttonElement.textContent = '\u2713 Copied!';
    buttonElement.classList.add('copied');

    // Revert after 2 seconds -- enough time to see it, not long enough to be annoying
    setTimeout(function() {
        buttonElement.textContent = originalText;
        buttonElement.classList.remove('copied');
    }, 2000);
}

/**
 * The main filter function -- checks each card against the search term
 * and status dropdown, then shows/hides cards accordingly.
 * Runs on every keystroke and dropdown change. For a few hundred cards,
 * DOM manipulation like this is perfectly fast. If you've got 10,000 cards...
 * maybe consider server-side filtering instead.
 */
function filterTasks() {
    const searchTerm = document.getElementById('taskSearchInput').value.toLowerCase();
    const statusFilter = document.getElementById('taskStatusFilter').value;
    const cards = document.querySelectorAll('.task-card');

    let visibleCount = 0;

    cards.forEach(function(card) {
        const vendorName = card.getAttribute('data-vendor');
        const contactName = card.getAttribute('data-contact');
        const status = card.getAttribute('data-status');

        // Search matches if the term appears in vendor name or contact name
        const searchMatch = !searchTerm ||
            vendorName.includes(searchTerm) ||
            contactName.includes(searchTerm);

        // Status matches if no filter is set or it matches the card's status
        const statusMatch = !statusFilter || status === statusFilter;

        // Show the card only if both conditions pass
        if (searchMatch && statusMatch) {
            card.style.display = 'block';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });

    // Keep the stat badges in sync with the current filter state
    syncStatItemsWithFilter(statusFilter);

    // If filtering resulted in zero visible cards, show an empty state message
    // with a "clear filters" link so users don't think the data is missing
    const tasksGrid = document.getElementById('tasksGrid');
    const emptyState = document.getElementById('filteredEmptyState');
    if (tasksGrid && visibleCount === 0 && cards.length > 0) {
        if (!emptyState) {
            const emptyDiv = document.createElement('div');
            emptyDiv.id = 'filteredEmptyState';
            emptyDiv.className = 'tasks-empty';
            emptyDiv.innerHTML = '<h3>No Matching Tasks</h3><p>No tasks match your current filters. <a href="#" class="clear-filters-link">Clear filters</a></p>';
            emptyDiv.querySelector('.clear-filters-link').addEventListener('click', function(e) { e.preventDefault(); clearFilters(); });
            tasksGrid.parentNode.insertBefore(emptyDiv, tasksGrid.nextSibling);
        }
        emptyState && (emptyState.style.display = 'block');
    } else if (emptyState) {
        emptyState.style.display = 'none';
    }
}

/**
 * Keeps the stat badge "active" state in sync with the current filter.
 * When the dropdown changes, the matching badge gets highlighted.
 */
function syncStatItemsWithFilter(currentFilter) {
    const statItems = document.querySelectorAll('.stat-item');
    statItems.forEach(function(item) {
        const itemFilter = item.getAttribute('data-filter');
        if (itemFilter === currentFilter) {
            item.classList.add('active');
        } else {
            item.classList.remove('active');
        }
    });
}

/**
 * Nuclear option -- clears all filters and shows everything again.
 * Resets the search input, dropdown, and stat badge highlights.
 */
function clearFilters() {
    document.getElementById('taskSearchInput').value = '';
    document.getElementById('taskStatusFilter').value = '';
    filterByStatus('', document.querySelector('.stat-item[data-filter=""]'));
}

// Bind event listeners for stat items, search, filter, and copy buttons
document.querySelectorAll('.stat-item[data-filter]').forEach(function(item) {
    item.addEventListener('click', function() { filterByStatus(this.getAttribute('data-filter'), this); });
});
document.getElementById('taskSearchInput').addEventListener('keyup', filterTasks);
document.getElementById('taskStatusFilter').addEventListener('change', filterTasks);
document.querySelectorAll('[data-copy-uuid]').forEach(function(btn) {
    btn.addEventListener('click', function() { copyAssessmentLink(this.getAttribute('data-copy-uuid'), this); });
});
</script>
