<?php /*
   vendor-annual-review.php: Page script. Included in place; runs in the page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
        // ====================================================================
        // STAKEHOLDER REASSIGNMENT TOGGLE
        // Click "Yes" = hide the reassignment section. Click "No" = show it.
        // Simple as that. The hidden input gets cleared when you switch back
        // to "Yes" so we don't accidentally reassign someone.
        // ====================================================================
        const stakeholderYes = document.getElementById('stakeholder_yes');
        const stakeholderNo = document.getElementById('stakeholder_no');
        const reassignSection = document.getElementById('stakeholderReassign');

        stakeholderYes.addEventListener('change', () => {
            if (stakeholderYes.checked) {
                reassignSection.classList.remove('show');
                document.getElementById('new_stakeholder_id').value = '';
            }
        });

        stakeholderNo.addEventListener('change', () => {
            if (stakeholderNo.checked) {
                reassignSection.classList.add('show');
            }
        });

        // ====================================================================
        // STAKEHOLDER AUTOCOMPLETE
        // A homebrew autocomplete that hits the search-users API endpoint.
        // Debounced at 300ms because we don't want to DDoS our own server
        // every time someone types a letter. Supports keyboard navigation
        // (arrow keys + enter) because we're classy like that.
        // ====================================================================
        const searchInput = document.getElementById('new_stakeholder_search');
        const suggestionsBox = document.getElementById('stakeholderSuggestions');
        const selectedBox = document.getElementById('selectedStakeholder');
        const hiddenInput = document.getElementById('new_stakeholder_id');

        let currentResults = [];
        let highlightedIndex = -1;
        let searchTimeout = null;

        // Debounced search -- wait 300ms after the user stops typing
        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.trim();

            if (query.length < <?php echo $userSearchMin; ?>) {
                suggestionsBox.style.display = 'none';
                return;
            }

            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                performSearch(query);
            }, 300);
        });

        // Hit the API to find users matching the search query
        function performSearch(query) {
            suggestionsBox.innerHTML = '<div class="autocomplete-loading">Searching...</div>';
            suggestionsBox.style.display = 'block';

            const requestId = <?= $requestId ?>;
            fetch(`api/search-users.php?q=${encodeURIComponent(query)}&request_id=${requestId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.users.length > 0) {
                        currentResults = data.users;
                        highlightedIndex = -1;
                        renderSuggestions(data.users);
                    } else {
                        suggestionsBox.innerHTML = '<div class="autocomplete-loading">No users found</div>';
                    }
                })
                .catch(err => {
                    console.error('Search error:', err);
                    suggestionsBox.innerHTML = '<div class="autocomplete-loading">Error searching users</div>';
                });
        }

        // Render the dropdown list of user suggestions
        function renderSuggestions(users) {
            suggestionsBox.innerHTML = users.map((user, index) => `
                <div class="autocomplete-suggestion" data-index="${index}">
                    <div class="name">${escapeHtml(user.full_name)}</div>
                    <div class="email">${escapeHtml(user.email)}</div>
                </div>
            `).join('');

            // Attach click handlers to each suggestion
            document.querySelectorAll('.autocomplete-suggestion').forEach(el => {
                el.addEventListener('click', () => {
                    const index = parseInt(el.dataset.index);
                    selectUser(currentResults[index]);
                });
            });
        }

        // User clicked a suggestion -- set the hidden input and show the selection
        function selectUser(user) {
            hiddenInput.value = user.id;
            searchInput.value = '';
            suggestionsBox.style.display = 'none';

            selectedBox.innerHTML = `
                <div class="name">${escapeHtml(user.full_name)}</div>
                <div class="email">${escapeHtml(user.email)}</div>
            `;
            selectedBox.classList.add('show');
        }

        // XSS protection for user-generated content in the autocomplete
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Close the suggestions dropdown when clicking outside of it
        document.addEventListener('click', (e) => {
            if (!searchInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
                suggestionsBox.style.display = 'none';
            }
        });

        // Keyboard navigation for the autocomplete suggestions
        searchInput.addEventListener('keydown', (e) => {
            if (suggestionsBox.style.display === 'none') return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                highlightedIndex = Math.min(highlightedIndex + 1, currentResults.length - 1);
                updateHighlight();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                highlightedIndex = Math.max(highlightedIndex - 1, -1);
                updateHighlight();
            } else if (e.key === 'Enter' && highlightedIndex >= 0) {
                e.preventDefault();
                selectUser(currentResults[highlightedIndex]);
            } else if (e.key === 'Escape') {
                suggestionsBox.style.display = 'none';
            }
        });

        // Visually highlight the currently selected suggestion
        function updateHighlight() {
            document.querySelectorAll('.autocomplete-suggestion').forEach((el, idx) => {
                el.classList.toggle('highlighted', idx === highlightedIndex);
            });
        }

        // ====================================================================
        // FORM SUBMISSION
        // Validates the form, then fires it off to the API via fetch().
        // If the reassignment option is selected but no new stakeholder was
        // picked, we yell at the user. On success, redirect to the list page.
        // ====================================================================
        const reviewForm = document.getElementById('reviewForm');
        const submitBtn = document.getElementById('submitBtn');
        const errorMessage = document.getElementById('errorMessage');

        reviewForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            // Can't say "no" to being the stakeholder and then not pick a replacement
            if (stakeholderNo.checked && !hiddenInput.value) {
                showError('Please select a new stakeholder or choose "Yes, I am still the stakeholder"');
                return;
            }

            // Disable the button to prevent double-submission (the classic footgun)
            submitBtn.disabled = true;
            submitBtn.textContent = 'Submitting...';
            errorMessage.classList.remove('show');

            // Ship the form data off to the API
            const formData = new FormData(reviewForm);

            try {
                const response = await fetch('api/annual-review-submit.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    // Victory lap -- redirect back to the list with a success message
                    window.location.href = 'vendor-annual-reviews-list.php?success=reviewed';
                } else {
                    showError(result.message || 'Failed to submit review. Please try again.');
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Submit Review';
                }
            } catch (err) {
                console.error('Submission error:', err);
                showError('An error occurred while submitting the review. Please try again.');
                submitBtn.disabled = false;
                submitBtn.textContent = 'Submit Review';
            }
        });

        // Display an error message and scroll it into view
        function showError(message) {
            errorMessage.textContent = message;
            errorMessage.classList.add('show');
            errorMessage.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    </script>
