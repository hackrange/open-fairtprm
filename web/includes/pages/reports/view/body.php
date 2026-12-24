<?php /*
   reports.php: Top bar, stats, filters, the analyses table and paging. Included in place; runs in the page's scope.
*/ ?>
<body>
    <?php renderImpersonationBanner(); ?>
    <div class="page">
        <!-- Top Bar with User Menu -->
        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($auth->isAdmin()): ?>
                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                <?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <!-- Left Sidebar Navigation -->
            <?php $currentPage = 'reports'; include __DIR__ . '/../../../sidebar_nav.php'; ?>

            <!-- Main Content Area -->
            <main class="main-content">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
                    <h1 class="page-title"><?php echo e(t('reports.heading')); ?></h1>
                    <?php if (!$auth->isAdmin()): ?><p style="margin: 4px 0 0; color: #666; font-size: 14px;"><?php echo e(t('fair_results.own_only')); ?></p><?php endif; ?>
                    <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                        <?php if ($auth->isAdmin() || hasGroup('cyber_tprm')): ?>
                        <div class="vendor-search-container" style="position: relative; min-width: 300px;">
                            <input
                                type="text"
                                id="vendorSearchInput"
                                placeholder="<?php echo e(t('reports.search_vendors_placeholder')); ?>"
                                style="width: 100%; padding: 10px 40px 10px 15px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px; transition: all 0.2s;"
                                class="focus-ring"
                            >
                            <span style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: #000; font-size: 18px; opacity: 0.1; pointer-events: none; filter: grayscale(100%);">🔍</span>
                            <div id="vendorSearchResults" style="display: none; position: absolute; top: 100%; left: 0; right: 0; margin-top: 5px; background: white; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); max-height: 400px; overflow-y: auto; z-index: 1000;"></div>
                        </div>
                        <?php endif; ?>
                        <a href="reports.php?export=csv" class="btn btn-secondary"><?php echo e(t('reports.export_csv')); ?></a>
                    </div>
                </div>

                <?php if (isset($_SESSION['success_message'])): ?>
                <div style="padding: 12px 20px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 6px; margin-bottom: 20px;">
                    <?php echo e($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
                </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                <div style="padding: 12px 20px; background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-radius: 6px; margin-bottom: 20px;">
                    <?php echo e($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
                </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $statsTotal; ?></div>
                        <div class="stat-label"><?php echo e(t('reports.stat_total')); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $completedAnalyses; ?></div>
                        <div class="stat-label"><?php echo e(t('reports.stat_completed')); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $draftAnalyses; ?></div>
                        <div class="stat-label"><?php echo e(t('reports.stat_in_progress')); ?></div>
                    </div>
                </div>

                <!-- Risk Distribution -->
                <?php if ($completedAnalyses > 0): ?>
                <div class="risk-distribution">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <h3><?php echo e(t('reports.risk_distribution')); ?></h3>
                        <?php if (!empty($riskFilter)): ?>
                        <a href="<?php echo buildRiskFilterUrl(''); ?>" style="font-size: 12px; color: #666; text-decoration: none; padding: 4px 8px; border-radius: 4px; background: #f3f4f6;">
                            <?php echo e(t('reports.clear_filter')); ?> ✕
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php
                    $riskColors = [
                        'Very Low' => '#28a745',
                        'Low' => '#5cb85c',
                        'Medium' => '#ffc107',
                        'High' => '#ff9800',
                        'Very High' => '#ff5722',
                        'Critical' => '#dc3545'
                    ];

                    foreach ($riskLevels as $level => $count):
                        $percentage = $completedAnalyses > 0 ? ($count / $completedAnalyses) * 100 : 0;
                        $isActive = $riskFilter === $level;
                    ?>
                        <div class="risk-bar <?php echo $count > 0 ? 'risk-bar-clickable' : ''; ?>"
                             <?php if ($count > 0): ?>data-href="<?php echo buildRiskFilterUrl($level); ?>"<?php endif; ?>
                             style="<?php echo $isActive ? 'border-left: 4px solid ' . $riskColors[$level] . '; padding-left: 8px;' : ''; ?>">
                            <div class="risk-bar-label">
                                <a href="<?php echo $count > 0 ? buildRiskFilterUrl($level) : '#'; ?>"
                                   style="<?php echo $count === 0 ? 'pointer-events: none; opacity: 0.5;' : ''; ?>">
                                    <span><?php echo e($level); ?><?php echo $isActive ? ' (Filtered)' : ''; ?></span>
                                    <span><strong><?php echo $count; ?></strong> (<?php echo number_format($percentage, 1); ?>%)</span>
                                </a>
                            </div>
                            <div class="risk-bar-progress">
                                <div class="risk-bar-fill" style="width: <?php echo $percentage; ?>%; background: <?php echo $riskColors[$level]; ?>;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Search, Status Filter, and Per-Page Controls -->
                <div class="controls-bar">
                    <div class="search-box">
                        <form method="GET" id="searchForm">
                            <?php if ($statusFilter): ?><input type="hidden" name="status" value="<?php echo e($statusFilter); ?>"><?php endif; ?>
                            <?php if ($riskFilter): ?><input type="hidden" name="risk" value="<?php echo e($riskFilter); ?>"><?php endif; ?>
                            <?php if ($sortBy !== 'created_at'): ?><input type="hidden" name="sort" value="<?php echo e($sortBy); ?>"><?php endif; ?>
                            <?php if ($sortOrder !== 'DESC'): ?><input type="hidden" name="order" value="<?php echo e($sortOrder); ?>"><?php endif; ?>
                            <?php if ($perPage !== 25): ?><input type="hidden" name="per_page" value="<?php echo $perPage; ?>"><?php endif; ?>
                            <input type="text" name="search" placeholder="<?php echo e(t('reports.search_placeholder')); ?>" value="<?php echo e($searchQuery); ?>">
                        </form>
                    </div>

                    <div class="filter-group">
                        <label><?php echo e(t('reports.status_label')); ?></label>
                        <select data-action="filterByStatus">
                            <option value=""><?php echo e(t('reports.all_status')); ?></option>
                            <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>><?php echo e(t('reports.opt_completed')); ?></option>
                            <option value="draft" <?php echo $statusFilter === 'draft' ? 'selected' : ''; ?>><?php echo e(t('reports.opt_draft')); ?></option>
                        </select>
                    </div>

                    <?php if (!empty($riskFilter)): ?>
                    <div class="filter-group" style="background: #fef3c7; padding: 6px 12px; border-radius: 6px;">
                        <span style="font-size: 13px; color: #92400e;">
                            <?php echo e(t('reports.risk_label')); ?> <strong><?php echo e($riskFilter); ?></strong>
                        </span>
                        <a href="<?php echo buildRiskFilterUrl(''); ?>" style="color: #92400e; text-decoration: none; margin-left: 8px;">✕</a>
                    </div>
                    <?php endif; ?>

                    <div class="per-page-group">
                        <label><?php echo e(t('reports.show_label')); ?></label>
                        <select data-action="changePerPage">
                            <option value="25" <?php echo $perPage == 25 ? 'selected' : ''; ?>>25</option>
                            <option value="50" <?php echo $perPage == 50 ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo $perPage == 100 ? 'selected' : ''; ?>>100</option>
                            <option value="500" <?php echo $perPage == 500 ? 'selected' : ''; ?>>500</option>
                        </select>
                        <label><?php echo e(t('reports.per_page')); ?></label>
                    </div>
                </div>

                <!-- Analysis Table -->
                <?php if (!empty($paginatedAnalyses)): ?>
                <div class="card">
                    <table>
                        <thead>
                            <tr>
                                <th class="sortable">
                                    <a href="<?php echo getSortUrl('vendor_name', $sortBy, $sortOrder); ?>">
                                        <?php echo e(t('reports.col_vendor_name')); ?><?php echo getSortIndicator('vendor_name', $sortBy, $sortOrder); ?>
                                    </a>
                                </th>
                                <th class="sortable">
                                    <a href="<?php echo getSortUrl('status', $sortBy, $sortOrder); ?>">
                                        <?php echo e(t('reports.col_status')); ?><?php echo getSortIndicator('status', $sortBy, $sortOrder); ?>
                                    </a>
                                </th>
                                <th class="sortable">
                                    <a href="<?php echo getSortUrl('risk_output', $sortBy, $sortOrder); ?>">
                                        <?php echo e(t('reports.col_risk_level')); ?><?php echo getSortIndicator('risk_output', $sortBy, $sortOrder); ?>
                                    </a>
                                </th>
                                <th class="sortable">
                                    <a href="<?php echo getSortUrl('loss_event_frequency', $sortBy, $sortOrder); ?>">
                                        <?php echo e(t('reports.col_lef')); ?><?php echo getSortIndicator('loss_event_frequency', $sortBy, $sortOrder); ?>
                                    </a>
                                </th>
                                <th class="sortable">
                                    <a href="<?php echo getSortUrl('ale', $sortBy, $sortOrder); ?>">
                                        <?php echo e(t('reports.col_ale')); ?><?php echo getSortIndicator('ale', $sortBy, $sortOrder); ?>
                                    </a>
                                </th>
                                <th class="sortable">
                                    <a href="<?php echo getSortUrl('security_score', $sortBy, $sortOrder); ?>">
                                        <?php echo e(t('reports.col_security_score')); ?><?php echo getSortIndicator('security_score', $sortBy, $sortOrder); ?>
                                    </a>
                                </th>
                                <th class="sortable">
                                    <a href="<?php echo getSortUrl('iso_27001_certified', $sortBy, $sortOrder); ?>">
                                        <?php echo e(t('reports.col_iso_27001')); ?><?php echo getSortIndicator('iso_27001_certified', $sortBy, $sortOrder); ?>
                                    </a>
                                </th>
                                <th class="sortable">
                                    <a href="<?php echo getSortUrl('created_at', $sortBy, $sortOrder); ?>">
                                        <?php echo e(t('reports.col_created')); ?><?php echo getSortIndicator('created_at', $sortBy, $sortOrder); ?>
                                    </a>
                                </th>
                                <th><?php echo e(t('reports.col_actions')); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paginatedAnalyses as $analysis): ?>
                                <tr>
                                    <td><strong><?php echo e($analysis['vendor_name']); ?></strong></td>
                                    <td>
                                        <?php if ($analysis['status'] === 'completed'): ?>
                                            <span style="color: #28a745;">✓ <?php echo e(t('reports.status_completed')); ?></span>
                                        <?php else: ?>
                                            <span style="color: #ffc107;">⚠ <?php echo e(t('reports.status_draft')); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($analysis['risk_output'])): ?>
                                            <span style="color: <?php echo $riskColors[$analysis['risk_output']] ?? '#666'; ?>; font-weight: bold;">
                                                <?php echo e($analysis['risk_output']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #999;">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($analysis['loss_event_frequency'])): ?>
                                            <strong><?php echo is_numeric($analysis['loss_event_frequency']) ? formatFrequency($analysis['loss_event_frequency']) : e($analysis['loss_event_frequency']); ?></strong>
                                        <?php else: ?>
                                            <span style="color: #999;">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($analysis['ale'])): ?>
                                            <strong>$<?php echo number_format((float)$analysis['ale'], 2); ?></strong>
                                        <?php else: ?>
                                            <span style="color: #999;">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($analysis['security_score'])): ?>
                                            <?php
                                            $scoreColors = ['A' => '#28a745', 'B' => '#5cb85c', 'C' => '#ffc107', 'D' => '#ff9800', 'F' => '#dc3545'];
                                            $color = $scoreColors[$analysis['security_score']] ?? '#666';
                                            ?>
                                            <span style="color: <?php echo $color; ?>; font-weight: bold;"><?php echo e(t('reports.grade')); ?> <?php echo e($analysis['security_score']); ?></span>
                                        <?php else: ?>
                                            <span style="color: #999;">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($analysis['iso_27001_certified']): ?>
                                            <span style="color: #28a745;">✓ <?php echo e(t('reports.certified')); ?></span>
                                        <?php else: ?>
                                            <span style="color: #999;"><?php echo e(t('reports.no')); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($analysis['created_at'])); ?></td>
                                    <td style="white-space: nowrap;">
                                        <a href="view-result.php?id=<?php echo $analysis['id']; ?>" style="color: #ff6543; text-decoration: none; font-weight: 500; margin-right: 12px;"><?php echo e(t('reports.view')); ?> →</a>
                                        <?php if ($auth->isAdmin() || $analysis['user_id'] == $user['id']): ?>
                                        <form method="POST" style="display: inline;" data-confirm="Are you sure you want to delete this analysis for <?php echo e($analysis['vendor_name']); ?>? This action cannot be undone.">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="delete_id" value="<?php echo $analysis['id']; ?>">
                                            <button type="submit" class="btn-delete"><?php echo e(t('reports.delete')); ?></button>
                                        </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1 || $totalAnalyses > 0): ?>
                    <div class="pagination-bar">
                        <div class="pagination-info">
                            Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $perPage, $totalAnalyses); ?> of <?php echo $totalAnalyses; ?> analyses
                        </div>
                        <?php if ($totalPages > 1): ?>
                        <ul class="pagination">
                            <?php if ($currentPage > 1): ?>
                            <li><a href="<?php echo buildPageUrl(1); ?>">&laquo;</a></li>
                            <li><a href="<?php echo buildPageUrl($currentPage - 1); ?>">&lsaquo;</a></li>
                            <?php else: ?>
                            <li class="disabled"><span>&laquo;</span></li>
                            <li class="disabled"><span>&lsaquo;</span></li>
                            <?php endif; ?>

                            <?php
                            // Show page numbers
                            $startPage = max(1, $currentPage - 2);
                            $endPage = min($totalPages, $currentPage + 2);

                            if ($startPage > 1): ?>
                            <li><a href="<?php echo buildPageUrl(1); ?>">1</a></li>
                            <?php if ($startPage > 2): ?><li class="disabled"><span>...</span></li><?php endif; ?>
                            <?php endif; ?>

                            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <li class="<?php echo $i === $currentPage ? 'active' : ''; ?>">
                                <?php if ($i === $currentPage): ?>
                                <span><?php echo $i; ?></span>
                                <?php else: ?>
                                <a href="<?php echo buildPageUrl($i); ?>"><?php echo $i; ?></a>
                                <?php endif; ?>
                            </li>
                            <?php endfor; ?>

                            <?php if ($endPage < $totalPages): ?>
                            <?php if ($endPage < $totalPages - 1): ?><li class="disabled"><span>...</span></li><?php endif; ?>
                            <li><a href="<?php echo buildPageUrl($totalPages); ?>"><?php echo $totalPages; ?></a></li>
                            <?php endif; ?>

                            <?php if ($currentPage < $totalPages): ?>
                            <li><a href="<?php echo buildPageUrl($currentPage + 1); ?>">&rsaquo;</a></li>
                            <li><a href="<?php echo buildPageUrl($totalPages); ?>">&raquo;</a></li>
                            <?php else: ?>
                            <li class="disabled"><span>&rsaquo;</span></li>
                            <li class="disabled"><span>&raquo;</span></li>
                            <?php endif; ?>
                        </ul>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php elseif ($statsTotal > 0): ?>
                <div class="no-match">
                    <h3><?php echo e(t('reports.no_match')); ?></h3>
                    <a href="reports.php" class="btn btn-secondary"><?php echo e(t('reports.show_all', $statsTotal)); ?></a>
                </div>
                <?php else: ?>
                <div style="text-align: center; padding: 60px 20px; background: white; border-radius: 8px;">
                    <h3 style="color: #666; margin-bottom: 15px;"><?php echo e(t('reports.no_analyses')); ?></h3>
                    <p style="color: #999; margin-bottom: 20px;"><?php echo e(t('reports.no_analyses_desc')); ?></p>
                    <a href="fair-analysis.php" class="btn btn-primary"><?php echo e(t('reports.create_analysis')); ?></a>
                </div>
                <?php endif; ?>

                <div style="margin-top: 30px;">
                    <a href="index.php" style="color: #ff6543; text-decoration: none;">&larr; <?php echo e(t('reports.back_to_dashboard')); ?></a>
                </div>
            </main>
        </div>

        <footer class="section footer-modern bg-gray-13">
            <div class="footer-modern-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                        <?php if (!empty($theme['footer_logo_url'])): ?>
                            <a class="brand" href="index.php">
                                <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="Footer Logo" style="max-height: 45px;">
                            </a>
                        <?php endif; ?>
                        <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                    </div>
                    <p class="rights" style="margin: 0;">
                        <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                        <span class="copyright-year"><?php echo date('Y'); ?></span><span>.&nbsp;</span>
                        <span><?php echo e(t('reports.all_rights_reserved')); ?></span>
                    </p>
                </div>
            </div>
        </footer>
    </div>
    <script src="app/js/vendor-search.js?v=3.1.0"></script>
