<?php /*
   includes/admin/lockdown.php: Learned patterns, whitelist rules and rule import. Included in place; runs in the
   page's scope.
*/ ?>
<!-- Card 2: Learned Patterns -->
<div class="card">
    <h3><?php echo e(t('admin_lockdown.learned_patterns_heading')); ?></h3>

    <!-- IP Filter -->
    <div style="margin-bottom: 15px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        <label for="lp-ip-filter" style="font-size: 12px; color: #666; white-space: nowrap;"><?php echo e(t('admin_lockdown.filter_by_client_ip')); ?></label>
        <select id="lp-ip-filter" style="font-size: 12px; padding: 3px 6px; border: 1px solid #d1d5db; border-radius: 4px;">
            <option value=""><?php echo e(t('admin_lockdown.all_ips')); ?></option>
            <?php foreach ($clientIPs as $cip): ?>
            <option value="<?php echo e($cip['client_ip']); ?>" <?php echo $ipFilter === $cip['client_ip'] ? 'selected' : ''; ?>>
                <?php echo e($cip['client_ip']); ?> <?php echo e(t('admin_lockdown.ip_request_count', number_format((int)$cip['cnt']))); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <?php if ($ipFilter !== ''): ?>
            <a href="admin.php?section=lockdown" style="font-size: 12px; color: #dc2626; text-decoration: none;"><?php echo e(t('admin_lockdown.clear_filter')); ?></a>
        <?php endif; ?>
    </div>

    <?php if (empty($patterns)): ?>
        <p style="color: #999;"><?php echo e(t('admin_lockdown.no_patterns_yet')); ?><?php echo $ipFilter !== '' ? ' ' . e(t('admin_lockdown.for_this_ip')) : ''; ?>. <?php echo e(t('admin_lockdown.start_learning_hint')); ?></p>
    <?php else: ?>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; flex-wrap: wrap; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                <p style="color: #666; margin: 0; font-size: 13px;">
                    <?php echo number_format(count($patterns)); ?> <?php echo e(t('admin_lockdown.patterns_count_suffix')); ?><?php echo $ipFilter !== '' ? ' ' . e(t('admin_lockdown.from_label')) . ' ' . e($ipFilter) : ''; ?>.
                </p>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <label for="lp-page-size" style="font-size: 12px; color: #666; white-space: nowrap;"><?php echo e(t('admin_lockdown.show_label')); ?></label>
                    <select id="lp-page-size" style="font-size: 12px; padding: 3px 6px; border: 1px solid #d1d5db; border-radius: 4px;">
                        <option value="20" selected>20</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="500">500</option>
                    </select>
                </div>
            </div>
            <form method="POST" action="admin.php?section=lockdown" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="waf_action" value="clear_patterns">
                <button type="submit" class="btn btn-sm btn-secondary"
                        data-confirm="Clear all learned patterns? This cannot be undone."
                        data-disable-on-click="<?php echo e(t('admin_lockdown.busy_clearing')); ?>">
                    <?php echo e(t('admin_lockdown.btn_clear_all')); ?>
                </button>
            </form>
        </div>

        <!-- Pagination controls (top) -->
        <div id="lp-pager-top" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; font-size: 13px; color: #666;">
            <span id="lp-info-top"></span>
            <div style="display: flex; gap: 4px;">
                <button type="button" id="lp-prev-top" class="btn btn-sm btn-secondary" style="padding: 3px 10px;">&laquo; <?php echo e(t('admin_lockdown.btn_prev')); ?></button>
                <span id="lp-pages-top" style="display: flex; gap: 2px; align-items: center;"></span>
                <button type="button" id="lp-next-top" class="btn btn-sm btn-secondary" style="padding: 3px 10px;"><?php echo e(t('admin_lockdown.btn_next')); ?> &raquo;</button>
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table id="lp-table">
                <thead>
                    <tr>
                        <th><?php echo e(t('admin_lockdown.col_uri')); ?></th>
                        <th style="width: 70px;"><?php echo e(t('admin_lockdown.col_method')); ?></th>
                        <th><?php echo e(t('admin_lockdown.col_params')); ?></th>
                        <th style="width: 120px;"><?php echo e(t('admin_lockdown.col_content_type')); ?></th>
                        <th style="width: 60px;"><?php echo e(t('admin_lockdown.col_status')); ?></th>
                        <th style="width: 60px;"><?php echo e(t('admin_lockdown.col_freq')); ?></th>
                        <th style="width: 130px;"><?php echo e(t('admin_lockdown.col_last_seen')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patterns as $p): ?>
                    <tr class="lp-row">
                        <td style="font-family: monospace; font-size: 12px; max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            <a href="<?php echo e($lockdownUrl(['detail_uri' => $p['uri'], 'detail_method' => $p['method']])); ?>"
                               style="color: #1e40af; text-decoration: none;" title="<?php echo e(t('admin_lockdown.view_individual_requests')); ?>">
                                <?php echo e($p['uri']); ?>
                            </a>
                        </td>
                        <td><span class="badge badge-blue"><?php echo e($p['method']); ?></span></td>
                        <td style="font-size: 11px; color: #666; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            <a href="<?php echo e($lockdownUrl(['detail_uri' => $p['uri'], 'detail_method' => $p['method']])); ?>"
                               style="color: #4b5563; text-decoration: none;" title="<?php echo e(t('admin_lockdown.view_individual_requests')); ?>">
                            <?php
                            $params = json_decode($p['param_names'] ?? '[]', true);
                            echo e(is_array($params) && !empty($params) ? implode(', ', $params) : '—');
                            ?>
                            </a>
                        </td>
                        <td style="font-size: 11px; color: #666;"><?php echo e($p['content_type'] ?: '—'); ?></td>
                        <td style="text-align: center;"><?php echo (int)$p['response_status']; ?></td>
                        <td style="text-align: center; font-weight: 500;"><?php echo number_format((int)$p['frequency']); ?></td>
                        <td style="font-size: 12px;"><?php echo e(date('M j, g:i A', strtotime($p['last_seen']))); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination controls (bottom) -->
        <div id="lp-pager-bottom" style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; font-size: 13px; color: #666;">
            <span id="lp-info-bottom"></span>
            <div style="display: flex; gap: 4px;">
                <button type="button" id="lp-prev-bottom" class="btn btn-sm btn-secondary" style="padding: 3px 10px;">&laquo; <?php echo e(t('admin_lockdown.btn_prev')); ?></button>
                <span id="lp-pages-bottom" style="display: flex; gap: 2px; align-items: center;"></span>
                <button type="button" id="lp-next-bottom" class="btn btn-sm btn-secondary" style="padding: 3px 10px;"><?php echo e(t('admin_lockdown.btn_next')); ?> &raquo;</button>
            </div>
        </div>

        <script nonce="<?php echo cspNonce(); ?>">
        (function() {
            var rows = document.querySelectorAll('#lp-table .lp-row');
            var total = rows.length;
            var sizeEl = document.getElementById('lp-page-size');
            var page = 1;

            function render() {
                var size = parseInt(sizeEl.value, 10);
                var pages = Math.ceil(total / size);
                if (page > pages) page = pages;
                if (page < 1) page = 1;
                var start = (page - 1) * size;
                var end = Math.min(start + size, total);
                for (var i = 0; i < total; i++) rows[i].style.display = (i >= start && i < end) ? '' : 'none';
                var info = <?php echo json_encode(t('admin_lockdown.js_showing')); ?> + (start + 1) + '\u2013' + end + <?php echo json_encode(t('admin_lockdown.js_of')); ?> + total;
                ['top', 'bottom'].forEach(function(pos) {
                    document.getElementById('lp-info-' + pos).textContent = info;
                    document.getElementById('lp-prev-' + pos).disabled = page <= 1;
                    document.getElementById('lp-next-' + pos).disabled = page >= pages;
                    var pagesEl = document.getElementById('lp-pages-' + pos);
                    pagesEl.innerHTML = '';
                    var maxBtns = 7, sp = Math.max(1, page - 3), ep = Math.min(pages, sp + maxBtns - 1);
                    if (ep - sp < maxBtns - 1) sp = Math.max(1, ep - maxBtns + 1);
                    for (var p = sp; p <= ep; p++) {
                        var btn = document.createElement('button');
                        btn.type = 'button'; btn.textContent = p;
                        btn.className = 'btn btn-sm' + (p === page ? '' : ' btn-secondary');
                        btn.style.cssText = 'padding:3px 8px;min-width:32px;' + (p === page ? 'background:#1e40af;color:#fff;' : '');
                        btn.setAttribute('data-page', p);
                        btn.addEventListener('click', function() { page = parseInt(this.getAttribute('data-page'), 10); render(); });
                        pagesEl.appendChild(btn);
                    }
                });
            }
            sizeEl.addEventListener('change', function() { page = 1; render(); });
            ['top', 'bottom'].forEach(function(pos) {
                document.getElementById('lp-prev-' + pos).addEventListener('click', function() { if (page > 1) { page--; render(); } });
                document.getElementById('lp-next-' + pos).addEventListener('click', function() { page++; render(); });
            });
            render();

            // IP filter
            var ipFilter = document.getElementById('lp-ip-filter');
            if (ipFilter) {
                ipFilter.addEventListener('change', function() {
                    location.href = 'admin.php?section=lockdown' + (this.value ? '&ip=' + encodeURIComponent(this.value) : '');
                });
            }
        })();
        </script>
    <?php endif; ?>
</div>

<!-- Card 3: Whitelist Rules -->
<div class="card">
    <h3><?php echo e(t('admin_lockdown.whitelist_rules_heading')); ?></h3>
    <?php if (empty($rules)): ?>
        <p style="color: #999;"><?php echo e(t('admin_lockdown.no_rules_yet')); ?></p>
    <?php else: ?>
        <p style="color: #666; margin-bottom: 15px; font-size: 13px;">
            <?php echo number_format(count($rules)); ?> <?php echo e(t('admin_lockdown.rules_active_suffix')); ?>
        </p>
        <div style="overflow-x: auto; max-height: 400px; overflow-y: auto;">
            <table>
                <thead>
                    <tr>
                        <th style="width: 70px;"><?php echo e(t('admin_lockdown.col_rule_id')); ?></th>
                        <th><?php echo e(t('admin_lockdown.col_uri_pattern')); ?></th>
                        <th style="width: 70px;"><?php echo e(t('admin_lockdown.col_method')); ?></th>
                        <th><?php echo e(t('admin_lockdown.col_description')); ?></th>
                        <th style="width: 60px;"><?php echo e(t('admin_lockdown.col_type')); ?></th>
                        <th style="width: 70px;"><?php echo e(t('admin_lockdown.col_actions')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rules as $r): ?>
                    <tr class="rule-row" style="cursor: pointer;">
                        <td style="font-family: monospace; font-size: 12px;"><?php echo (int)$r['rule_id']; ?></td>
                        <td style="font-family: monospace; font-size: 12px; max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            <?php echo e($r['uri_pattern']); ?>
                        </td>
                        <td><span class="badge badge-blue"><?php echo e($r['method_pattern']); ?></span></td>
                        <td style="font-size: 12px; color: #666;"><?php echo e($r['description']); ?></td>
                        <td>
                            <?php if ($r['is_auto_generated']): ?>
                                <span class="badge" style="background: #dbeafe; color: #1e40af;"><?php echo e(t('admin_lockdown.type_auto')); ?></span>
                            <?php else: ?>
                                <span class="badge" style="background: #f3e8ff; color: #7c3aed;"><?php echo e(t('admin_lockdown.type_manual')); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" action="admin.php?section=lockdown" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                <input type="hidden" name="waf_action" value="remove_rule">
                                <input type="hidden" name="rule_id" value="<?php echo (int)$r['rule_id']; ?>">
                                <button type="submit" class="btn btn-sm" style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca;"
                                        data-confirm="<?php echo e('Remove rule #' . (int)$r['rule_id'] . '?'); ?>">
                                    <?php echo e(t('admin_lockdown.btn_remove')); ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <tr class="rule-detail-row" style="display: none;">
                        <td colspan="6" style="background: #f8fafc; padding: 12px 20px; border-top: none;">
                            <div style="display: grid; grid-template-columns: 120px 1fr; gap: 6px 16px; font-size: 12px;">
                                <span style="color: #64748b; font-weight: 600;"><?php echo e(t('admin_lockdown.label_rule_text')); ?></span>
                                <pre style="font-family: monospace; font-size: 11px; background: #1e293b; color: #e2e8f0; padding: 8px 12px; border-radius: 4px; overflow-x: auto; margin: 0; white-space: pre-wrap; word-break: break-all;"><?php echo e($r['rule_text']); ?></pre>

                                <span style="color: #64748b; font-weight: 600;"><?php echo e(t('admin_lockdown.col_status')); ?></span>
                                <span><?php echo $r['is_active'] ? '<span class="badge badge-success">' . e(t('admin_lockdown.status_active')) . '</span>' : '<span class="badge badge-danger">' . e(t('admin_lockdown.status_inactive')) . '</span>'; ?></span>

                                <?php if (!empty($r['created_at'])): ?>
                                <span style="color: #64748b; font-weight: 600;"><?php echo e(t('admin_lockdown.label_created')); ?></span>
                                <span><?php echo e(date('M j, Y g:i A', strtotime($r['created_at']))); ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="margin-top: 15px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
            <form method="POST" action="admin.php?section=lockdown" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="waf_action" value="generate_whitelist">
                <button type="submit" class="btn btn-sm" style="background: #1e40af; color: white;"
                        <?php echo !$modSecAvailable ? 'disabled' : ''; ?>
                        data-disable-on-click="<?php echo e(t('admin_lockdown.busy_regenerating')); ?>">
                    <?php echo e(t('admin_lockdown.btn_regenerate_whitelist')); ?>
                </button>
            </form>
            <form method="POST" action="admin.php?section=lockdown" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="waf_action" value="export_rules">
                <button type="submit" class="btn btn-sm btn-secondary"
                        data-disable-on-click="<?php echo e(t('admin_lockdown.busy_exporting')); ?>">
                    <?php echo e(t('admin_lockdown.btn_export_rules')); ?>
                </button>
            </form>
        </div>
    <?php endif; ?>

    <!-- Import Rules (always visible) -->
    <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e5e7eb;">
        <form method="POST" action="admin.php?section=lockdown" enctype="multipart/form-data" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="waf_action" value="import_rules">
            <input type="file" name="import_file" accept=".json" required
                   style="font-size: 13px; border: 1px solid #d1d5db; border-radius: 6px; padding: 4px 8px;">
            <button type="submit" class="btn btn-sm btn-secondary"
                    data-disable-on-click="<?php echo e(t('admin_lockdown.busy_importing')); ?>">
                <?php echo e(t('admin_lockdown.btn_import_rules')); ?>
            </button>
            <span style="font-size: 12px; color: #999;"><?php echo e(t('admin_lockdown.import_hint')); ?></span>
        </form>
    </div>
</div>

