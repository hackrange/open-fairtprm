<?php /*
   view-result.php: The saved states of the analysis, newest first. Included in place; runs in the page's scope.
*/ ?>
                <?php if ($versionRows): ?>
                <section class="result-card no-print" id="fairVersions">
                    <h2><?php echo e(t('view-result.versions_title')); ?></h2>
                    <p class="field-note"><?php echo e(t('view-result.versions_note')); ?></p>
                    <div class="version-scroll">
                    <table class="version-table">
                        <thead><tr><th><?php echo e(t('view-result.version_saved')); ?></th><th><?php echo e(t('view-result.version_by')); ?></th>
                            <th><?php echo e(t('fair_dashboard.th_status')); ?></th><th>ALE</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($versionRows as $v): ?>
                        <tr>
                            <td><?php echo date('M d, Y H:i', strtotime($v['saved_at'])); ?>
                                <span class="field-note"><?php echo e(t('view-result.version_' . preg_replace('/[^a-z]/', '', $v['event']))); ?></span></td>
                            <td><?php echo e((string)$v['full_name']); ?></td>
                            <td><?php echo e(ucfirst($v['status'])); ?></td>
                            <td><?php if ($v['ale'] !== null) echo '$' . number_format($v['ale']) . ' ' . e($v['risk']); ?></td>
                            <td><a href="view-result.php?id=<?php echo $analysisId; ?>&amp;version=<?php echo (int)$v['id']; ?>"><?php echo e(t('view-result.version_open')); ?></a></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                </section>
                <?php endif; ?>
