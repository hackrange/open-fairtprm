<?php /*
   vendor-assessments.php: Sidebar, header, filters and the assessments table. Included in place; runs in the page's
   scope.
*/ ?>
<body>
    <div class="page">
        <?php renderImpersonationBanner(); ?>

        <div class="top-bar">
            <span style="color: #666; margin-right: 15px;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
            <div class="user-menu">
                <?php if ($isAdmin): ?>
                    <a href="admin.php"><?php echo e(t('chrome.admin')); ?></a>
                <?php endif; ?>
                <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
                <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
            </div>
        </div>

        <div class="main-layout">
            <?php
            $_statusMap = [
                'pending' => 'assessments_pending',
                'in_progress' => 'assessments_in_progress',
                'completed' => 'assessments_completed',
            ];
            $_savedPageNum = $currentPage; $currentPage = $_statusMap[$statusFilter ?? ''] ?? 'assessments';
            include __DIR__ . '/../../../sidebar_nav.php'; $currentPage = $_savedPageNum;
            ?>

            <main class="main-content">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>
                <?php if ($success || $successHtml): ?>
                    <div class="alert alert-success"><?php echo $successHtml ? $successHtml : e($success); ?></div>
                <?php endif; ?>

                <div class="page-header">
                    <div>
                        <h1><?php echo e(t('vendor-assessments.heading')); ?></h1>
                        <?php if ($canStartAssessment): ?>
                        <button class="btn btn-primary" style="margin-top: 10px;" data-toggle="createModal">
                            + <?php echo ($isStakeholder && !$isAdmin && !$isCyberTPRM) ? e(t('vendor-assessments.new_vendor_request')) : e(t('vendor-assessments.new_assessment')); ?>
                        </button>
                        <?php endif; ?>
                    </div>
                    <div class="vendor-search-container" style="position: relative; min-width: 300px;">
                        <input
                            type="text"
                            id="vendorSearchInput"
                            placeholder="<?php echo e(t('vendor-assessments.search_vendors_placeholder')); ?>"
                            style="width: 100%; padding: 10px 40px 10px 15px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px; transition: all 0.2s;"
                            class="focus-ring"
                        >
                        <span style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: #000; font-size: 18px; opacity: 0.1; pointer-events: none; filter: grayscale(100%);">&#128269;</span>
                        <div id="vendorSearchResults" style="display: none; position: absolute; top: 100%; left: 0; right: 0; margin-top: 5px; background: white; border: 1px solid #e5e7eb; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); max-height: 400px; overflow-y: auto; z-index: 1000;"></div>
                    </div>
                </div>

                <!-- Status Filters -->
                <div class="status-filters">
                    <a href="vendor-assessments.php<?php echo $typeFilter ? '?type=' . $typeFilter : ''; ?>" class="<?php echo empty($statusFilter) ? 'active' : ''; ?>"><?php echo e(t('vendor-assessments.filter_all')); ?></a>
                    <a href="vendor-assessments.php?status=pending<?php echo $typeFilter ? '&type=' . $typeFilter : ''; ?>" class="<?php echo $statusFilter === 'pending' ? 'active' : ''; ?>"><?php echo e(t('vendor-assessments.filter_pending')); ?></a>
                    <a href="vendor-assessments.php?status=in_progress<?php echo $typeFilter ? '&type=' . $typeFilter : ''; ?>" class="<?php echo $statusFilter === 'in_progress' ? 'active' : ''; ?>"><?php echo e(t('vendor-assessments.filter_in_progress')); ?></a>
                    <a href="vendor-assessments.php?status=completed<?php echo $typeFilter ? '&type=' . $typeFilter : ''; ?>" class="<?php echo $statusFilter === 'completed' ? 'active' : ''; ?>"><?php echo e(t('vendor-assessments.filter_completed')); ?></a>
                </div>

                <!-- Search, Type Filter, and Per-Page Controls -->
                <div class="controls-bar">
                    <div class="search-box">
                        <form method="GET" id="searchForm">
                            <?php if ($statusFilter): ?><input type="hidden" name="status" value="<?php echo e($statusFilter); ?>"><?php endif; ?>
                            <?php if ($typeFilter): ?><input type="hidden" name="type" value="<?php echo $typeFilter; ?>"><?php endif; ?>
                            <?php if ($sortColumn !== 'created_at'): ?><input type="hidden" name="sort" value="<?php echo e($sortColumn); ?>"><?php endif; ?>
                            <?php if ($sortOrder !== 'DESC'): ?><input type="hidden" name="order" value="<?php echo e($sortOrder); ?>"><?php endif; ?>
                            <?php if ($perPage !== 25): ?><input type="hidden" name="per_page" value="<?php echo $perPage; ?>"><?php endif; ?>
                            <input type="text" name="search" placeholder="<?php echo e(t('vendor-assessments.search_placeholder')); ?>" value="<?php echo e($searchQuery); ?>">
                        </form>
                    </div>

                    <div class="filter-group">
                        <label><?php echo e(t('vendor-assessments.label_type')); ?></label>
                        <select data-action="filterByType">
                            <option value=""><?php echo e(t('vendor-assessments.all_types')); ?></option>
                            <?php foreach ($templates as $t): ?>
                            <option value="<?php echo $t['id']; ?>" <?php echo $typeFilter == $t['id'] ? 'selected' : ''; ?>><?php echo e($t['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="per-page-group">
                        <label><?php echo e(t('vendor-assessments.label_show')); ?></label>
                        <select data-action="changePerPage">
                            <option value="25" <?php echo $perPage == 25 ? 'selected' : ''; ?>>25</option>
                            <option value="50" <?php echo $perPage == 50 ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo $perPage == 100 ? 'selected' : ''; ?>>100</option>
                        </select>
                        <label><?php echo e(t('vendor-assessments.per_page')); ?></label>
                    </div>
                </div>

                <!-- Assessments List -->
                <div class="card">
                    <?php if (empty($assessments)): ?>
                    <div class="empty-state">
                        <div class="icon"><img src="app/icons/file-shield-02.svg" alt="" width="32" height="32"></div>
                        <h3><?php echo e(t('vendor-assessments.no_assessments_found')); ?></h3>
                        <p><?php echo e(t('vendor-assessments.no_assessments_hint')); ?></p>
                    </div>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th class="sortable <?php echo $sortColumn === 'vendor_name' ? 'active' : ''; ?>">
                                    <a href="<?php echo buildSortUrl('vendor_name', $sortColumn, $sortOrder); ?>" style="color:inherit;text-decoration:none;">
                                        <?php echo e(t('vendor-assessments.col_assessment')); ?><span class="sort-icon"><?php echo getSortIndicator('vendor_name', $sortColumn, $sortOrder); ?></span>
                                    </a>
                                </th>
                                <th class="sortable <?php echo $sortColumn === 'template_name' ? 'active' : ''; ?>">
                                    <a href="<?php echo buildSortUrl('template_name', $sortColumn, $sortOrder); ?>" style="color:inherit;text-decoration:none;">
                                        <?php echo e(t('vendor-assessments.col_type')); ?><span class="sort-icon"><?php echo getSortIndicator('template_name', $sortColumn, $sortOrder); ?></span>
                                    </a>
                                </th>
                                <th class="sortable <?php echo $sortColumn === 'status' ? 'active' : ''; ?>">
                                    <a href="<?php echo buildSortUrl('status', $sortColumn, $sortOrder); ?>" style="color:inherit;text-decoration:none;">
                                        <?php echo e(t('vendor-assessments.col_status')); ?><span class="sort-icon"><?php echo getSortIndicator('status', $sortColumn, $sortOrder); ?></span>
                                    </a>
                                </th>
                                <th><?php echo e(t('vendor-assessments.col_progress')); ?></th>
                                <th class="sortable <?php echo $sortColumn === 'created_at' ? 'active' : ''; ?>">
                                    <a href="<?php echo buildSortUrl('created_at', $sortColumn, $sortOrder); ?>" style="color:inherit;text-decoration:none;">
                                        <?php echo e(t('vendor-assessments.col_created')); ?><span class="sort-icon"><?php echo getSortIndicator('created_at', $sortColumn, $sortOrder); ?></span>
                                    </a>
                                </th>
                                <th class="sortable <?php echo $sortColumn === 'expires_at' ? 'active' : ''; ?>">
                                    <a href="<?php echo buildSortUrl('expires_at', $sortColumn, $sortOrder); ?>" style="color:inherit;text-decoration:none;">
                                        <?php echo e(t('vendor-assessments.col_expires')); ?><span class="sort-icon"><?php echo getSortIndicator('expires_at', $sortColumn, $sortOrder); ?></span>
                                    </a>
                                </th>
                                <th><?php echo e(t('vendor-assessments.col_actions')); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assessments as $a): ?>
                            <?php
                                $isExpired = $a['expires_at'] && strtotime($a['expires_at']) < time() && $a['status'] !== 'completed';
                                $displayStatus = $isExpired ? 'expired' : $a['status'];
                                $completion = $assessmentService->getCompletionStatus($a['id']);
                                $assessmentName = $a['vendor_name'] . ' - ' . date('M j, Y', strtotime($a['created_at']));
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo e($assessmentName); ?></strong><br>
                                    <small style="color: #666;"><?php echo e($a['vendor_email']); ?></small>
                                </td>
                                <td><?php echo e($a['template_name']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $displayStatus; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $displayStatus)); ?>
                                    </span>
                                    <?php if ($a['certificate_uploaded']): ?>
                                    <br><small style="color: #22c55e;"><?php echo e(t('vendor-assessments.certificate_uploaded')); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!$a['certificate_uploaded']): ?>
                                    <div style="width: 80px; height: 6px; background: #e5e7eb; border-radius: 3px; overflow: hidden;">
                                        <div style="width: <?php echo $completion['percentage']; ?>%; height: 100%; background: <?php echo $completion['percentage'] == 100 ? '#22c55e' : '#3b82f6'; ?>;"></div>
                                    </div>
                                    <small><?php echo $completion['percentage']; ?>%</small>
                                    <?php else: ?>
                                    <span style="color: #22c55e;">100%</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($a['created_at'])); ?>
                                    <?php if ($a['created_by_name']): ?>
                                    <br><small style="color: #666;"><?php echo e(t('vendor-assessments.created_by_prefix')); ?> <?php echo e($a['created_by_name']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($a['expires_at']): ?>
                                    <?php echo date('M j, Y', strtotime($a['expires_at'])); ?>
                                    <?php if ($isExpired): ?>
                                    <br><small style="color: #ef4444;"><?php echo e(t('vendor-assessments.expired')); ?></small>
                                    <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td style="white-space: nowrap;">
                                    <a href="vendor-assessment-view.php?id=<?php echo (int)$a['id']; ?>" class="btn btn-sm btn-secondary" target="_blank"><?php echo e(t('vendor-assessments.btn_view')); ?></a>
                                    <?php if (!$isExpired): ?>
                                    <a href="api/assessment-download-pdf.php?assessment_id=<?php echo (int)$a['id']; ?>" class="btn btn-sm" style="background:#b91c1c;color:white;" title="<?php echo e(t('vendor-assessments.btn_pdf_title')); ?>">PDF</a>
                                    <a href="api/assessment-download-xlsx.php?assessment_id=<?php echo (int)$a['id']; ?>" class="btn btn-sm" style="background:#15803d;color:white;" title="<?php echo e(t('vendor-assessments.btn_excel_title')); ?>">Excel</a>
                                    <?php endif; ?>
                                    <?php if (!$isAuditor): ?>
                                    <?php if ($a['status'] !== 'completed' && !empty($a['uuid'])): ?>
                                    <button class="btn btn-sm" style="background:#3b82f6;color:white;" data-action="copyLink" data-arg="<?php echo e($a['uuid']); ?>"><?php echo e(t('vendor-assessments.btn_copy')); ?></button>
                                    <button class="btn btn-sm" style="background:#10b981;color:white;" data-action="emailLink" data-args="<?php echo e(json_encode([$a['uuid'], $a['vendor_name'], $a['vendor_contact_email']])); ?>"><?php echo e(t('vendor-assessments.btn_email')); ?></button>
                                    <?php endif; ?>
                                    <?php if ($isExpired || $a['status'] === 'pending'): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="assessment_id" value="<?php echo (int)$a['id']; ?>">
                                        <button type="submit" name="resend_assessment" class="btn btn-sm" style="background:#f59e0b;color:white;"><?php echo e(t('vendor-assessments.btn_resend')); ?></button>
                                    </form>
                                    <?php endif; ?>
                                    <form method="POST" style="display:inline;" data-confirm="<?php echo e(t('vendor-assessments.confirm_delete')); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="assessment_id" value="<?php echo (int)$a['id']; ?>">
                                        <button type="submit" name="delete_assessment" class="btn btn-sm btn-danger"><?php echo e(t('vendor-assessments.btn_delete')); ?></button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1 || $totalAssessments > 0): ?>
                    <div class="pagination-bar">
                        <div class="pagination-info">
                            <?php echo e(t('vendor-assessments.showing_prefix')); ?> <?php echo $offset + 1; ?>-<?php echo min($offset + $perPage, $totalAssessments); ?> <?php echo e(t('vendor-assessments.showing_of')); ?> <?php echo $totalAssessments; ?> <?php echo e(t('vendor-assessments.showing_suffix')); ?>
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
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

