<?php /*
   procurement-contracts.php: Page script: status filter pills and the table search. Included in place; runs in the
   page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
    (function() {
        var pills = document.querySelectorAll('.filter-pill');
        var rows = document.querySelectorAll('#contractsTable tbody tr');
        var searchBox = document.getElementById('contractSearch');
        var activeFilter = 'all';

        function applyFilters() {
            var searchTerm = (searchBox ? searchBox.value : '').toLowerCase();

            rows.forEach(function(row) {
                var type = row.getAttribute('data-type');
                var status = row.getAttribute('data-status');
                var expiring = row.getAttribute('data-expiring');
                var searchData = row.getAttribute('data-search');

                var matchesFilter = true;
                if (activeFilter === 'all') {
                    matchesFilter = true;
                } else if (activeFilter.indexOf('type-') === 0) {
                    var filterType = activeFilter.replace('type-', '');
                    matchesFilter = (type === filterType);
                } else if (activeFilter.indexOf('status-') === 0) {
                    var filterStatus = activeFilter.replace('status-', '');
                    matchesFilter = (status === filterStatus);
                } else if (activeFilter === 'expiring') {
                    matchesFilter = (expiring === '1');
                }

                var matchesSearch = !searchTerm || searchData.indexOf(searchTerm) !== -1;

                row.style.display = (matchesFilter && matchesSearch) ? '' : 'none';
            });
        }

        pills.forEach(function(pill) {
            pill.addEventListener('click', function() {
                pills.forEach(function(p) { p.classList.remove('active'); });
                pill.classList.add('active');
                activeFilter = pill.getAttribute('data-filter');
                applyFilters();
            });
        });

        if (searchBox) {
            searchBox.addEventListener('input', applyFilters);
        }

        // Auto-activate filter from URL query parameter (e.g. ?filter=expiring)
        var urlFilter = new URLSearchParams(window.location.search).get('filter');
        if (urlFilter) {
            var target = document.querySelector('.filter-pill[data-filter="' + urlFilter + '"]');
            if (target) {
                pills.forEach(function(p) { p.classList.remove('active'); });
                target.classList.add('active');
                activeFilter = urlFilter;
                applyFilters();
            }
        }
    })();
    </script>
