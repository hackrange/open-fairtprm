<?php /*
   fourth-party-risk.php: Technology concentration dashboard and the empty states. Included in place; runs in the
   page's scope.
*/ ?>
                <!-- Technology Concentration Dashboard (shown in 4th party risk mode, not CVE mode) -->
                <?php if (!empty($concentrationRaw) && $searchMode !== 'cve'): ?>
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
                        <h3 style="margin: 0;"><?php echo e(t('fourth-party-risk.technology_concentration')); ?></h3>
                        <form method="get" style="display: flex; gap: 8px; align-items: center;">
                            <?php if (!empty($searchMode)): ?><input type="hidden" name="mode" value="<?php echo e($searchMode); ?>"><?php endif; ?>
                            <?php if (!empty($searchQuery)): ?><input type="hidden" name="q" value="<?php echo e($searchQuery); ?>"><?php endif; ?>
                            <select name="c_cat" style="padding: 6px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 12px; cursor: pointer;" data-submit-form>
                                <option value=""><?php echo e(t('fourth-party-risk.all_categories')); ?></option>
                                <?php foreach ($concCategories as $cat): ?>
                                <option value="<?php echo e($cat); ?>" <?php echo $concCatFilter === $cat ? 'selected' : ''; ?>><?php echo e(ucwords(str_replace('_', ' ', $cat))); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="c_q" placeholder="<?php echo e(t('fourth-party-risk.filter_technologies')); ?>" value="<?php echo e($concSearchFilter); ?>" style="padding: 6px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 12px; width: 200px;">
                            <button type="submit" style="padding: 6px 14px; background: var(--theme-button-color); color: white; border: none; border-radius: 6px; font-size: 12px; cursor: pointer;"><?php echo e(t('fourth-party-risk.filter')); ?></button>
                            <?php if ($concCatFilter !== '' || $concSearchFilter !== ''): ?>
                            <a href="?<?php echo !empty($searchMode) ? 'mode=' . urlencode($searchMode) . '&q=' . urlencode($searchQuery) : ''; ?>" style="font-size: 12px; color: #6b7280; text-decoration: none;"><?php echo e(t('fourth-party-risk.clear')); ?></a>
                            <?php endif; ?>
                        </form>
                    </div>
                    <p style="color: #6b7280; font-size: 13px; margin: 0 0 15px 0;"><?php echo e(t('fourth-party-risk.click_tech_hint')); ?></p>
                    <table>
                        <thead>
                            <tr>
                                <th class="sortable <?php echo $concSortCol === 'technology_name' ? ($concSortDir === 'ASC' ? 'sort-asc' : 'sort-desc') : ''; ?>">
                                    <a href="<?php echo Pagination::buildSortUrl('technology_name', $concSortCol, $concSortDir, 'c_'); ?>" style="text-decoration: none; color: inherit;"><?php echo e(t('fourth-party-risk.col_technology')); ?><?php echo Pagination::getSortIndicator('technology_name', $concSortCol, $concSortDir); ?></a>
                                </th>
                                <th class="sortable <?php echo $concSortCol === 'technology_category' ? ($concSortDir === 'ASC' ? 'sort-asc' : 'sort-desc') : ''; ?>">
                                    <a href="<?php echo Pagination::buildSortUrl('technology_category', $concSortCol, $concSortDir, 'c_'); ?>" style="text-decoration: none; color: inherit;"><?php echo e(t('fourth-party-risk.col_category')); ?><?php echo Pagination::getSortIndicator('technology_category', $concSortCol, $concSortDir); ?></a>
                                </th>
                                <th class="sortable <?php echo $concSortCol === 'vendor_count' ? ($concSortDir === 'ASC' ? 'sort-asc' : 'sort-desc') : ''; ?>" style="text-align: right;">
                                    <a href="<?php echo Pagination::buildSortUrl('vendor_count', $concSortCol, $concSortDir, 'c_'); ?>" style="text-decoration: none; color: inherit;"><?php echo e(t('fourth-party-risk.col_vendor_count')); ?><?php echo Pagination::getSortIndicator('vendor_count', $concSortCol, $concSortDir); ?></a>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $catColors = [
                                'cdn' => '#2563eb', 'web-server' => '#059669', 'cms' => '#7c3aed',
                                'javascript' => '#d97706', 'programming-language' => '#dc2626',
                                'analytics' => '#0891b2', 'security' => '#16a34a', 'hosting' => '#9333ea',
                                'cache' => '#ca8a04', 'paas' => '#0d9488', 'dns' => '#4f46e5',
                                'ssl' => '#15803d', 'web-framework' => '#c026d3', 'font' => '#64748b',
                                'marketing' => '#ea580c', 'email' => '#2563eb', 'database' => '#b91c1c',
                            ];
                            foreach ($concentrationPage as $c): ?>
                            <tr class="conc-row" data-action="searchTechConcentration" data-arg="<?php echo e($c['technology_name']); ?>">
                                <td style="font-weight: 600; font-size: 13px;"><?php echo e($c['technology_name']); ?></td>
                                <td><?php
                                    $cats = array_map('trim', explode(',', $c['technology_category']));
                                    $badges = [];
                                    foreach ($cats as $cat) {
                                        $cc = $catColors[$cat] ?? '#6b7280';
                                        $badges[] = '<span class="badge" style="background: ' . $cc . '15; color: ' . $cc . ';">' . e(ucwords(str_replace('_', ' ', $cat))) . '</span>';
                                    }
                                    echo implode(' ', $badges);
                                ?></td>
                                <td style="text-align: right; font-weight: 700; font-size: 15px; color: var(--theme-header-color, #2563eb);"><?php echo (int)$c['vendor_count']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($concentrationPage)): ?>
                            <tr><td colspan="3" style="text-align: center; padding: 20px; color: #9ca3af;"><?php echo e(t('fourth-party-risk.no_technologies_filter')); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <?php Pagination::renderControls($concPg, 'technologies', [25, 50, 100], 'c_'); ?>
                </div>
                <?php endif; ?>

                <?php if ($searchMode !== 'cve'): ?>
                <?php if (!$techTableExists): ?>
                <div class="card" style="text-align: center; padding: 40px;">
                    <p style="font-size: 16px; font-weight: 600; color: #374151; margin: 0 0 8px 0;"><?php echo e(t('fourth-party-risk.no_tech_data_title')); ?></p>
                    <p style="color: #6b7280; margin: 0;"><?php echo t('fourth-party-risk.no_tech_data_desc'); ?></p>
                </div>
                <?php elseif (empty($concentrationRaw) && empty($results)): ?>
                <div class="card" style="text-align: center; padding: 40px;">
                    <p style="font-size: 16px; font-weight: 600; color: #374151; margin: 0 0 8px 0;"><?php echo e(t('fourth-party-risk.no_tech_detected_title')); ?></p>
                    <p style="color: #6b7280; margin: 0;"><?php echo e(t('fourth-party-risk.no_tech_detected_desc')); ?></p>
                </div>
                <?php endif; ?>
                <?php endif; ?>
