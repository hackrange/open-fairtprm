<?php
// CLM dashboard: where Legal's and Procurement's expiration dates disagree (read-only, one sync action).
$fdDate = fn($d) => ($d && ($dt = DateTime::createFromFormat('!Y-m-d', (string)$d))) ? $dt->format('M j, Y') : t('contracts.fd_none');
$fdRows = array_merge($dbFiled['linked'], $dbFiled['unlinked']);
$fdSyncable = count(array_filter($dbFiled['linked'], fn($r) => $r['issue'] === 'date_differs'));
?>
                    <section class="db-card db-wide" id="dbFiled">
                        <h2><?php echo e(t('contracts.fd_title')); ?></h2>
                        <p class="help"><?php echo e(t('contracts.fd_help')); ?></p>
                        <?php if ($dbFlash): ?>
                        <div class="clm-banner <?php echo $dbFlash[0] === 'ok' ? 'clm-banner-ok' : 'clm-banner-err'; ?>" id="dbFiledFlash" role="status"><?php echo e(t((string)$dbFlash[1], ...array_slice($dbFlash, 2))); ?></div>
                        <?php endif; ?>
                        <?php if (!$fdRows): ?>
                        <div class="db-empty" id="dbFiledNone"><?php echo e(t('contracts.fd_none_found')); ?></div>
                        <?php else: ?>
                        <table class="db-att" id="dbFiledTable">
                            <thead><tr><th><?php echo e(t('contracts.col_title')); ?></th><th><?php echo e(t('contracts.fd_col_doc')); ?></th>
                                <th><?php echo e(t('contracts.fd_col_clm')); ?></th><th><?php echo e(t('contracts.fd_col_filed')); ?></th><th><?php echo e(t('contracts.db_why')); ?></th></tr></thead>
                            <tbody>
                            <?php foreach ($fdRows as $r): ?>
                                <tr data-contract-id="<?php echo (int)$r['contract_id']; ?>" data-doc-id="<?php echo (int)$r['doc_id']; ?>" data-issue="<?php echo e($r['issue']); ?>">
                                    <td><a href="legal-contract.php?id=<?php echo (int)$r['contract_id']; ?>#renewal"><?php echo e($r['title']); ?></a>
                                        <div class="help"><?php echo e((string)$r['vendor_name']); ?></div></td>
                                    <td><a href="vendor-onboarding.php?id=<?php echo (int)$r['vendor_request_id']; ?>"><?php echo e((string)$r['contract_name']); ?></a></td>
                                    <td class="nowrap"><?php echo e($fdDate($r['clm_exp'])); ?></td>
                                    <td class="nowrap"><?php echo e($fdDate($r['doc_exp'])); ?></td>
                                    <td><span class="clm-rn-pill lvl-<?php echo in_array($r['issue'], ['date_differs', 'unlinked_differs'], true) ? 'urgent' : 'soon'; ?>"><?php echo e(t('contracts.fd_issue_' . $r['issue'])); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php endif; ?>
                        <?php if ($dbLegalSide && $fdSyncable): ?>
                        <form method="post" action="legal-clm-dashboard.php" id="dbFiledSync" data-disable-on-submit style="margin-top:10px;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <input type="hidden" name="op" value="filed_sync">
                            <button type="submit" class="clm-btn"><?php echo e(t('contracts.fd_sync_btn', $fdSyncable)); ?></button>
                            <span class="help"><?php echo e(t('contracts.fd_sync_help')); ?></span>
                        </form>
                        <?php endif; ?>
                    </section>
