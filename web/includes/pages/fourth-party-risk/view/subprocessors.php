<?php /*
   fourth-party-risk.php: Subprocessor concentration mode. Included in place; runs in the page's scope.
*/ ?>
                <!-- ============================================================ -->
                <!-- SUBPROCESSOR CONCENTRATION MODE -->
                <!-- ============================================================ -->
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 25px; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <h1 class="page-title" style="margin: 0 0 5px 0;"><?php echo e(t('fourth-party-risk.subprocessor_concentration')); ?></h1>
                        <p style="margin: 0; color: #6b7280; font-size: 14px;"><?php echo e(t('fourth-party-risk.subprocessor_desc')); ?></p>
                    </div>
                </div>

<?php require __DIR__ . '/subprocessor-tabs.php'; ?>
                <?php if (!empty($bulkAssessmentMessage)): ?>
                <div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; padding: 12px 16px; margin-bottom: 15px; font-size: 13px; color: #166534;">
                    <?php echo e($bulkAssessmentMessage); ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($bulkAssessmentError)): ?>
                <div style="background: #fef2f2; border: 1px solid #fca5a5; border-radius: 8px; padding: 12px 16px; margin-bottom: 15px; font-size: 13px; color: #991b1b;">
                    <?php echo e($bulkAssessmentError); ?>
                </div>
                <?php endif; ?>

                <?php if (!empty($spConcentrationRaw)): ?>
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
                        <h3 style="margin: 0; font-size: 16px;"><?php echo e(t('fourth-party-risk.subprocessors_ranked')); ?></h3>
                        <form method="get" style="display: flex; gap: 8px; align-items: center;">
                            <input type="hidden" name="mode" value="subprocessors">
                            <input type="text" name="sp_q" placeholder="<?php echo e(t('fourth-party-risk.filter_subprocessors')); ?>" value="<?php echo e($spSearchFilter); ?>" style="padding: 6px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 12px; width: 200px;">
                            <button type="submit" style="padding: 6px 14px; background: var(--theme-button-color); color: white; border: none; border-radius: 6px; font-size: 12px; cursor: pointer;"><?php echo e(t('fourth-party-risk.filter')); ?></button>
                            <?php if ($spSearchFilter !== ''): ?>
                            <a href="?mode=subprocessors" style="font-size: 12px; color: #6b7280; text-decoration: none;"><?php echo e(t('fourth-party-risk.clear')); ?></a>
                            <?php endif; ?>
                        </form>
                    </div>
                    <p style="color: #6b7280; font-size: 13px; margin: 0 0 15px 0;"><?php echo e(t('fourth-party-risk.subprocessor_risk_note')); ?></p>
                    <table>
                        <thead>
                            <tr>
                                <th class="sortable <?php echo $spSortCol === 'subprocessor_name' ? ($spSortDir === 'ASC' ? 'sort-asc' : 'sort-desc') : ''; ?>">
                                    <a href="<?php echo Pagination::buildSortUrl('subprocessor_name', $spSortCol, $spSortDir, 'sp_'); ?>" style="text-decoration: none; color: inherit;"><?php echo e(t('fourth-party-risk.col_subprocessor')); ?></a>
                                </th>
                                <th><?php echo e(t('fourth-party-risk.col_domain')); ?></th>
                                <th class="sortable <?php echo $spSortCol === 'country' ? ($spSortDir === 'ASC' ? 'sort-asc' : 'sort-desc') : ''; ?>">
                                    <a href="<?php echo Pagination::buildSortUrl('country', $spSortCol, $spSortDir, 'sp_'); ?>" style="text-decoration: none; color: inherit;"><?php echo e(t('fourth-party-risk.col_country')); ?></a>
                                </th>
                                <th class="sortable <?php echo $spSortCol === 'vendor_count' ? ($spSortDir === 'ASC' ? 'sort-asc' : 'sort-desc') : ''; ?>" style="text-align: right;">
                                    <a href="<?php echo Pagination::buildSortUrl('vendor_count', $spSortCol, $spSortDir, 'sp_'); ?>" style="text-decoration: none; color: inherit;"><?php echo e(t('fourth-party-risk.col_vendor_count')); ?></a>
                                </th>
                                <th><?php echo e(t('fourth-party-risk.col_vendors')); ?></th>
                                <?php if (!$isAuditor): ?>
                                <th style="text-align: right;"><?php echo e(t('fourth-party-risk.col_actions')); ?></th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($spConcentrationPage as $sp): ?>
                            <tr>
                                <td style="font-weight: 600; font-size: 13px;">
                                    <?php echo e($sp['subprocessor_name']); ?>
                                    <?php if ($sp['linked_vendor_id']): ?>
                                    <a href="vendor-onboarding.php?id=<?php echo (int)$sp['linked_vendor_id']; ?>" style="background: #dbeafe; color: #1d4ed8; font-size: 10px; padding: 1px 6px; border-radius: 8px; font-weight: 600; text-decoration: none; margin-left: 6px;"><?php echo e(t('fourth-party-risk.direct_vendor')); ?></a>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size: 13px; color: #6b7280;"><?php echo e($sp['subprocessor_domain'] ?? ''); ?></td>
                                <td style="font-size: 13px; color: #6b7280;"><?php echo e($sp['country'] ?? ''); ?></td>
                                <td style="text-align: right; font-weight: 700; font-size: 15px; color: <?php echo (int)$sp['vendor_count'] > 1 ? '#7c3aed' : 'var(--theme-header-color, #2563eb)'; ?>;">
                                    <button type="button" class="sp-count-btn" aria-expanded="false" aria-controls="sp-vendors-<?php echo (int)$sp['id']; ?>"
                                            title="<?php echo e(t('fourth-party-risk.vendors_using') . ' ' . $sp['subprocessor_name']); ?>"
                                            style="background: none; border: none; padding: 4px 6px; font: inherit; color: inherit; cursor: pointer; text-decoration: underline;"><?php echo (int)$sp['vendor_count']; ?></button>
                                </td>
                                <td style="font-size: 12px; color: #6b7280; max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo e($sp['vendor_names']); ?>"><?php echo e($sp['vendor_names']); ?></td>
                                <?php if (!$isAuditor): ?>
                                <td style="text-align: right; white-space: nowrap;">
                                    <button type="button" class="sp-send-assessment-btn"
                                            data-sp-name="<?php echo e($sp['subprocessor_name']); ?>"
                                            data-sp-vendors='<?php echo e(json_encode($spVendorsBySub[(int)$sp['id']] ?? [], JSON_UNESCAPED_UNICODE)); ?>'
                                            style="padding: 6px 12px; background: var(--theme-button-color); color: white; border: none; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;">
                                        <?php echo e(t('fourth-party-risk.send_assessment')); ?>
                                    </button>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <tr id="sp-vendors-<?php echo (int)$sp['id']; ?>" class="sp-vendors-row" hidden>
                                <td colspan="<?php echo $isAuditor ? 5 : 6; ?>" style="padding: 12px 16px;">
                                    <div style="font-size: 13px; font-weight: 600; margin-bottom: 8px;"><?php echo e(t('fourth-party-risk.vendors_using') . ' ' . $sp['subprocessor_name']); ?></div>
                                    <ul style="list-style: none; margin: 0; padding: 0; max-height: 360px; overflow-y: auto;">
                                        <?php foreach ($spVendorsBySub[(int)$sp['id']] ?? [] as $spVendor): $spService = $spServices[(int)$sp['id']][$spVendor['id']] ?? ''; ?>
                                        <li style="padding: 6px 0; font-size: 13px;">
                                            <a href="vendor-onboarding.php?id=<?php echo $spVendor['id']; ?>" style="font-weight: 600;"><?php echo e($spVendor['name']); ?></a>
                                            <?php if ($spService !== ''): ?>
                                            <div style="font-size: 12px; color: #6b7280; white-space: pre-line; overflow-wrap: anywhere;"><?php echo e($spService); ?></div>
                                            <?php endif; ?>
                                        </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($spConcentrationPage)): ?>
                            <tr><td colspan="<?php echo $isAuditor ? 5 : 6; ?>" style="text-align: center; padding: 20px; color: #9ca3af;"><?php echo e(t('fourth-party-risk.no_subprocessors_filter')); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <?php Pagination::renderControls($spConcPg, 'subprocessors', [25, 50, 100], 'sp_'); ?>
                </div>
                <?php else: ?>
                <div class="card" style="text-align: center; padding: 40px;">
                    <p style="font-size: 16px; font-weight: 600; color: #374151; margin: 0 0 8px 0;"><?php echo e(t('fourth-party-risk.no_subprocessors_tracked')); ?></p>
                    <p style="color: #6b7280; margin: 0;"><?php echo e(t('fourth-party-risk.no_subprocessors_tracked_desc')); ?></p>
                </div>
                <?php endif; ?>
