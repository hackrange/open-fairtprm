<?php /*
   grc-framework-report.php: Page script: filters, stats bar and print. Included in place; runs in the page's scope.
*/ ?>
<script nonce="<?php echo cspNonce(); ?>">
(function() {
    document.getElementById('printReportBtn').addEventListener('click', function() { window.print(); });

    var activeFilter = 'all';
    var statsBar = document.getElementById('statsBar');
    var cards = document.querySelectorAll('.req-card[data-req-status]');
    var statCards = statsBar.querySelectorAll('.stat-card[data-filter]');

    function applyFilter(filter) {
        activeFilter = filter;
        statCards.forEach(function(sc) {
            sc.classList.toggle('active-filter', sc.getAttribute('data-filter') === filter);
        });
        cards.forEach(function(card) {
            if (filter === 'all') {
                card.classList.remove('filter-hidden');
            } else {
                card.classList.toggle('filter-hidden', card.getAttribute('data-req-status') !== filter);
            }
        });
    }

    statCards.forEach(function(sc) {
        sc.addEventListener('click', function() {
            var f = this.getAttribute('data-filter');
            applyFilter(f === activeFilter ? 'all' : f);
        });
    });
})();
</script>
