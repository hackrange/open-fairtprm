<?php /*
   fair_dashboard.php: Heading and actions, the summary, and the list of vendors. Included in place; runs in the
   page's scope.
*/ ?>
                <div class="fd-head">
                    <div>
                        <h1 class="page-title"><?php echo e(t('fair_dashboard.heading')); ?></h1>
                        <p class="fd-sub"><?php echo e(t($companyWide ? 'fair_dashboard.subheading_all' : 'fair_dashboard.subheading')); ?></p>
                    </div>
                    <div class="btn-row">
                        <?php if ($isAdmin || hasGroup('cyber_tprm')): ?>
                        <div class="fd-find">
                            <input type="search" id="vendorSearchInput" class="fd-search" autocomplete="off"
                                   placeholder="<?php echo e(t('fair_dashboard.search_placeholder')); ?>"
                                   aria-label="<?php echo e(t('fair_dashboard.search_placeholder')); ?>">
                            <div id="vendorSearchResults" class="fd-found" style="display: none;"></div>
                        </div>
                        <?php endif; ?>
                        <a href="reports.php" class="btn btn-secondary"><?php echo e(t('fair_dashboard.card_reports_title')); ?></a>
                        <?php if ($canCreate): ?>
                        <a href="fair_import-analysis.php" class="btn btn-secondary"><?php echo e(t('fair_dashboard.btn_import_csv')); ?></a>
                        <?php endif; ?>
                        <a href="?export_csv=1" class="btn btn-secondary"><?php echo e(t('fair_dashboard.btn_export_csv')); ?></a>
                        <?php if ($canCreate): ?>
                        <a href="fair-analysis.php" class="btn btn-primary"><?php echo e(t('fair_dashboard.btn_new_analysis')); ?></a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php foreach (['success' => 'success_message', 'error' => 'error_message'] as $kind => $key): ?>
                <?php if (isset($_SESSION[$key])): ?>
                <div class="alert alert-<?php echo $kind; ?>" role="status"><?php echo e($_SESSION[$key]); unset($_SESSION[$key]); ?></div>
                <?php endif; ?>
                <?php endforeach; ?>

<?php require __DIR__ . '/recheck.php'; ?>
                <?php if (!$recentAnalyses): ?>
                <div class="fd-panel fd-empty">
                    <h2><?php echo e(t('fair_dashboard.empty_title')); ?></h2>
                    <p><?php echo e(t('fair_dashboard.empty_desc')); ?></p>
                    <?php if ($canCreate): ?>
                    <a href="fair-analysis.php" class="btn btn-primary"><?php echo e(t('fair_dashboard.btn_new_analysis')); ?></a>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <section class="fd-panel" id="fdSummary">
                    <?php foreach (['active', 'evaluated'] as $stage): $sum = $totals[$stage]; ?>
                    <div class="fd-summary fd-<?php echo $stage; ?>">
                        <div class="fd-loss">
                            <div class="fd-label"><?php echo e(t('fair_dashboard.total_' . $stage)); ?></div>
                            <div class="fd-loss-value">$<?php echo number_format($sum['ale']); ?></div>
                            <div class="fd-note"><?php echo e(t('fair_dashboard.total_' . $stage . '_note', $sum['count'])); ?></div>
                        </div>
                        <div class="fd-mix">
                            <div class="fd-label"><?php echo e(t('fair_dashboard.risk_mix')); ?></div>
                            <?php if (array_sum($sum['mix'])): ?>
                            <div class="fd-bar" aria-hidden="true">
                                <?php foreach ($sum['mix'] as $level => $n): if (!$n) continue; ?>
                                <span class="<?php echo fairRiskClass($level); ?>" style="flex-grow: <?php echo (int)$n; ?>;"></span>
                                <?php endforeach; ?>
                            </div>
                            <ul class="fd-legend">
                                <?php foreach ($sum['mix'] as $level => $n): if (!$n) continue; ?>
                                <li class="risk-mark <?php echo fairRiskClass($level); ?>"><?php echo e($level); ?> <strong><?php echo (int)$n; ?></strong></li>
                                <?php endforeach; ?>
                            </ul>
                            <?php else: ?>
                            <p class="fd-note"><?php echo e(t('fair_dashboard.risk_mix_empty')); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <p class="fd-note fd-counted"><?php echo e(t($companyWide ? 'fair_dashboard.total_scope_all' : 'fair_dashboard.total_scope')); ?>
                        <?php if ($totals['other']['count']) echo e(t('fair_dashboard.total_other', $totals['other']['count'], number_format($totals['other']['ale']))); ?></p>
                </section>

                <section class="fd-panel">
                    <div class="fd-tools">
                        <div class="fd-tabs" id="fdTabs">
                            <?php foreach (['' => ['filter_all', $vendorCount], 'completed' => ['status_completed', $completedCount], 'draft' => ['status_draft', $draftCount]] as $value => [$label, $n]): ?>
                            <button type="button" data-status="<?php echo $value; ?>" aria-pressed="<?php echo $value === '' ? 'true' : 'false'; ?>"><?php echo e(t('fair_dashboard.' . $label)); ?> <span><?php echo (int)$n; ?></span></button>
                            <?php endforeach; ?>
                        </div>
                        <input type="search" id="recentAnalysesSearch" class="fd-search" autocomplete="off"
                               placeholder="<?php echo e(t('fair_dashboard.filter_placeholder')); ?>"
                               aria-label="<?php echo e(t('fair_dashboard.filter_placeholder')); ?>">
                    </div>
                    <div class="fd-scroll">
                    <table class="fd-table" id="fdTable">
                        <thead>
                            <tr>
                                <th><?php echo e(t('fair_dashboard.th_vendor_name')); ?></th>
                                <th><?php echo e(t('fair_dashboard.th_risk_level')); ?></th>
                                <th class="num"><?php echo e(t('fair_dashboard.th_ale')); ?></th>
                                <th><?php echo e(t('fair_dashboard.th_grade')); ?></th>
                                <th><?php echo e(t('fair_dashboard.th_vendor_status')); ?></th>
                                <th><?php echo e(t('fair_dashboard.th_status')); ?></th>
                                <?php if ($companyWide): ?><th><?php echo e(t('fair_dashboard.th_author')); ?></th><?php endif; ?>
                                <th><?php echo e(t('fair_dashboard.th_updated')); ?></th>
                                <th><span class="sr-only"><?php echo e(t('fair_dashboard.th_actions')); ?></span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentAnalyses as $row): $done = $row['status'] === 'completed'; ?>
                            <tr data-status="<?php echo e($row['status']); ?>">
                                <td>
                                    <a class="fd-vendor" href="view-result.php?id=<?php echo (int)$row['id']; ?>"><?php echo e($row['vendor_name']); ?></a>
                                    <?php if (!empty($row['vendor_domain'])): ?><div class="fd-note"><?php echo e($row['vendor_domain']); ?></div><?php endif; ?>
                                </td>
                                <td><?php if ($done && $row['risk_output']): ?><span class="risk-mark <?php echo fairRiskClass($row['risk_output']); ?>"><?php echo e($row['risk_output']); ?></span><?php else: ?><span class="fd-none">-</span><?php endif; ?></td>
                                <td class="num"><?php echo $row['ale_value'] === null ? '<span class="fd-none">-</span>' : '$' . number_format($row['ale_value']); ?></td>
                                <td><?php echo $row['security_score'] ? e($row['security_score']) : '<span class="fd-none">-</span>'; ?></td>
                                <td><?php echo e(match ($row['vendor_status']) { '' => t('fair_dashboard.vendor_none'), 'approved' => t('fair_dashboard.vendor_active'), default => t('vendor-onboarding-list.status_' . $row['vendor_status']) }); ?></td>
                                <td><span class="status-badge status-<?php echo $done ? 'completed' : 'draft'; ?>"><?php echo e(t($done ? 'fair_dashboard.status_completed' : 'fair_dashboard.status_draft')); ?></span></td>
                                <?php if ($companyWide): ?><td><?php echo e((string)$row['author']); ?></td><?php endif; ?>
                                <td class="fd-date"><?php echo date('M j, Y', strtotime($row['updated_at'])); ?></td>
                                <td class="fd-actions">
                                    <?php if ($row['mine']): // others' analyses open read-only ?>
                                    <?php if ($canCreate): ?>
                                    <a href="fair-analysis.php?id=<?php echo (int)$row['id']; ?>"><?php echo e(t('fair_dashboard.edit')); ?></a>
                                    <?php endif; ?>
                                    <form method="POST" data-confirm="<?php echo e(t('fair_dashboard.confirm_delete', $row['vendor_name'])); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="delete_id" value="<?php echo (int)$row['id']; ?>">
                                        <button type="submit" class="link-danger"><?php echo e(t('fair_dashboard.delete')); ?></button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <p class="fd-nomatch" id="fdNoMatch" hidden><?php echo e(t('fair_dashboard.no_match')); ?></p>
                    </div>
                </section>
                <?php endif; ?>
