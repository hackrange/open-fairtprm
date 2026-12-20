<?php /*
   vendor-assessment-view.php: Page script: the Import PDF modal. Included in place; runs in the page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
    (function() {
        var modal   = document.getElementById('importPdfModal');
        var btn     = document.getElementById('importPdfBtn');
        var closeX  = document.getElementById('importPdfCloseX');
        var cancel  = document.getElementById('importPdfCancelBtn');
        var form    = document.getElementById('importPdfForm');
        var submit  = document.getElementById('importPdfSubmitBtn');
        var status  = document.getElementById('importPdfStatus');
        if (!modal || !btn || !form) return;

        function open()  { status.style.display = 'none'; form.reset(); modal.style.display = 'flex'; }
        function close() { modal.style.display = 'none'; }

        btn.addEventListener('click', open);
        closeX.addEventListener('click', close);
        cancel.addEventListener('click', close);
        modal.addEventListener('click', function(e) { if (e.target === modal) close(); });

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            submit.disabled = true;
            submit.textContent = 'Importing...';
            status.style.display = 'block';
            status.style.background = '#eff6ff';
            status.style.color = '#1e40af';
            status.textContent = 'Reading the file and matching answers...';

            var data = new FormData(form);
            fetch('api/assessment-import.php', { method: 'POST', body: data, credentials: 'same-origin' })
                .then(function(r) { return r.json(); })
                .then(function(json) {
                    if (json && json.success) {
                        status.style.background = '#f0fdf4';
                        status.style.color = '#166534';
                        status.textContent = json.message || 'Imported successfully.';
                        setTimeout(function() { window.location.reload(); }, 1200);
                    } else {
                        status.style.background = '#fef2f2';
                        status.style.color = '#991b1b';
                        status.textContent = (json && json.message) || 'Import failed.';
                        submit.disabled = false;
                        submit.textContent = 'Import';
                    }
                })
                .catch(function() {
                    status.style.background = '#fef2f2';
                    status.style.color = '#991b1b';
                    status.textContent = 'Network error during import.';
                    submit.disabled = false;
                    submit.textContent = 'Import';
                });
        });
    })();
    </script>
