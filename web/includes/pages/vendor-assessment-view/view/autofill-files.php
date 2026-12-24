<?php
// vendor-assessment-view.php: files attached to this assessment as sources for Auto-Fill (a saved policy page, a PDF, a
// CSV file): the list, the upload and the remove buttons. Included in place; runs in the page's scope.
if (!$showAiAutofill || !$policyQuestion) return;
$sourceFiles = AssessmentPolicyPage::files($db, (int)$assessment['id']);
$sourceText = array_combine(['remove', 'remove_confirm', 'uploading', 'failed'], array_map(
    fn($k) => t('vendor-assessment-view.source_' . $k), ['remove', 'remove_confirm', 'uploading', 'failed']));
?>
        <div id="aiSources" style="margin: -8px 0 16px; text-align: right; font-size: 13px; color: #374151;">
            <label for="aiSourceFile" class="btn" style="border: 1px solid #d1d5db; border-radius: 6px; background: #ffffff; padding: 7px 14px; font-size: 13px; cursor: pointer; display: inline-block;"><?php echo e(t('vendor-assessment-view.source_attach')); ?></label>
            <input type="file" id="aiSourceFile" accept=".html,.htm,.pdf,.csv" style="position: absolute; width: 1px; height: 1px; opacity: 0;">
            <div style="margin-top: 6px; color: #6b7280;"><?php echo e(t('vendor-assessment-view.source_hint')); ?></div>
            <div id="aiSourceStatus" role="status" style="display: none; margin-top: 6px;"></div>
            <ul id="aiSourceList" style="list-style: none; margin: 6px 0 0; padding: 0;">
                <?php foreach ($sourceFiles as $f): ?>
                <li data-file="<?php echo e($f['file_uuid']); ?>" style="margin-top: 4px;">
                    <a href="api/assessment-source-file.php?file=<?php echo e($f['file_uuid']); ?>"><?php echo e($f['original_filename']); ?></a>
                    <button type="button" class="ai-source-remove btn btn-secondary" style="margin-left: 8px; padding: 2px 10px; font-size: 12px;"><?php echo e($sourceText['remove']); ?></button>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <script nonce="<?php echo cspNonce(); ?>">
        (function () {
            var text = <?php echo json_encode($sourceText, JSON_HEX_TAG | JSON_HEX_AMP); ?>;
            var input = document.getElementById('aiSourceFile'), list = document.getElementById('aiSourceList');
            var note = document.getElementById('aiSourceStatus');
            function say(message, bad) {
                note.style.display = message ? 'block' : 'none';
                note.style.color = bad ? '#dc2626' : '#6b7280';
                note.textContent = message;
            }
            function send(fields, done) {
                var form = new FormData();
                form.append('csrf_token', csrfToken);
                form.append('assessment_id', '<?php echo (int)$assessment['id']; ?>');
                Object.keys(fields).forEach(function (k) { form.append(k, fields[k]); });
                fetch('api/assessment-source-file.php', { method: 'POST', body: form })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        if (d.csrf_token) csrfToken = d.csrf_token;
                        if (d.success) { say(''); done(d); } else say(d.error || text.failed, true);
                    })
                    .catch(function () { say(text.failed, true); })
                    .then(function () { input.disabled = false; });
            }
            input.addEventListener('change', function () {
                if (!input.files.length) return;
                var file = input.files[0];
                say(text.uploading);
                send({ op: 'upload', file: file }, function (d) {
                    var row = document.createElement('li'), link = document.createElement('a'), button = document.createElement('button');
                    row.dataset.file = d.file;
                    row.style.marginTop = '4px';
                    link.href = 'api/assessment-source-file.php?file=' + encodeURIComponent(d.file);
                    link.textContent = d.name;
                    button.type = 'button';
                    button.className = 'ai-source-remove btn btn-secondary';
                    button.style.cssText = 'margin-left: 8px; padding: 2px 10px; font-size: 12px;';
                    button.textContent = text.remove;
                    row.append(link, ' ', button);
                    list.appendChild(row);
                });
                input.value = '';
                input.disabled = true;
            });
            list.addEventListener('click', function (e) {
                var button = e.target.closest('.ai-source-remove');
                if (!button || !confirm(text.remove_confirm)) return;
                var row = button.closest('li');
                send({ op: 'delete', file: row.dataset.file }, function () { row.remove(); });
            });
        })();
        </script>
