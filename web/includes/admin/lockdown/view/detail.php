<?php /*
   includes/admin/lockdown.php: Detail view: requests for one pattern, with the IP filter. Included in place; runs in
   the page's scope.
*/ ?>
<!-- ======================================================================= -->
<!-- DETAIL VIEW: Individual requests for a pattern                          -->
<!-- ======================================================================= -->
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
        <div>
            <h3 style="margin: 0;"><?php echo e(t('admin_lockdown.request_detail_heading')); ?></h3>
            <p style="color: #666; margin: 5px 0 0; font-size: 13px;">
                <?php echo t('admin_lockdown.individual_requests_for', e($detailMethod), e($detailUri)); ?>
                <?php if ($ipFilter !== ''): ?>
                    <?php echo t('admin_lockdown.from_ip_detail', e($ipFilter)); ?>
                <?php endif; ?>
            </p>
        </div>
        <a href="<?php echo e($lockdownUrl()); ?>" class="btn btn-secondary">&laquo; <?php echo e(t('admin_lockdown.back_to_patterns')); ?></a>
    </div>

    <!-- IP Filter for detail view -->
    <div style="margin-bottom: 15px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        <label for="detail-ip-filter" style="font-size: 12px; color: #666; white-space: nowrap;"><?php echo e(t('admin_lockdown.filter_by_ip')); ?></label>
        <select id="detail-ip-filter" style="font-size: 12px; padding: 3px 6px; border: 1px solid #d1d5db; border-radius: 4px;"
                data-url-with-ip="<?php echo e($lockdownUrl(['detail_uri' => $detailUri, 'detail_method' => $detailMethod])); ?>&ip="
                data-url-no-ip="<?php echo e('admin.php?' . http_build_query(['section' => 'lockdown', 'detail_uri' => $detailUri, 'detail_method' => $detailMethod])); ?>">
            <option value=""><?php echo e(t('admin_lockdown.all_ips')); ?></option>
            <?php foreach ($clientIPs as $cip): ?>
            <option value="<?php echo e($cip['client_ip']); ?>" <?php echo $ipFilter === $cip['client_ip'] ? 'selected' : ''; ?>>
                <?php echo e($cip['client_ip']); ?> (<?php echo number_format((int)$cip['cnt']); ?>)
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <?php if (empty($detailRequests)): ?>
        <p style="color: #999;"><?php echo e(t('admin_lockdown.no_individual_requests')); ?></p>
    <?php else: ?>
        <p style="color: #666; margin-bottom: 10px; font-size: 13px;"><?php echo e(t('admin_lockdown.requests_recorded', number_format(count($detailRequests)))); ?></p>

        <!-- Pagination controls (top) -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; flex-wrap: wrap; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 6px;">
                <label for="dr-page-size" style="font-size: 12px; color: #666; white-space: nowrap;"><?php echo e(t('admin_lockdown.show_label')); ?></label>
                <select id="dr-page-size" style="font-size: 12px; padding: 3px 6px; border: 1px solid #d1d5db; border-radius: 4px;">
                    <option value="20" selected>20</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                    <option value="500">500</option>
                </select>
            </div>
            <div id="dr-pager-top" style="display: flex; align-items: center; gap: 4px; font-size: 13px; color: #666;">
                <span id="dr-info-top"></span>
                <button type="button" id="dr-prev-top" class="btn btn-sm btn-secondary" style="padding: 3px 10px;">&laquo; <?php echo e(t('admin_lockdown.btn_prev')); ?></button>
                <span id="dr-pages-top" style="display: flex; gap: 2px; align-items: center;"></span>
                <button type="button" id="dr-next-top" class="btn btn-sm btn-secondary" style="padding: 3px 10px;"><?php echo e(t('admin_lockdown.btn_next')); ?> &raquo;</button>
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table id="dr-table">
                <thead>
                    <tr>
                        <th style="width: 140px;"><?php echo e(t('admin_lockdown.col_timestamp')); ?></th>
                        <th style="width: 120px;"><?php echo e(t('admin_lockdown.col_client_ip')); ?></th>
                        <th><?php echo e(t('admin_lockdown.col_user_agent')); ?></th>
                        <th><?php echo e(t('admin_lockdown.col_query_string')); ?></th>
                        <th style="width: 100px;"><?php echo e(t('admin_lockdown.col_content_type')); ?></th>
                        <th style="width: 60px;"><?php echo e(t('admin_lockdown.col_status')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detailRequests as $req): ?>
                    <tr class="dr-row">
                        <td style="font-size: 12px; white-space: nowrap;"><?php echo e(date('M j, g:i:s A', strtotime($req['request_at']))); ?></td>
                        <td style="font-family: monospace; font-size: 12px;">
                            <a href="<?php echo e($lockdownUrl(['ip' => $req['client_ip']])); ?>" style="color: #1e40af; text-decoration: none;" title="<?php echo e(t('admin_lockdown.filter_patterns_by_ip')); ?>">
                                <?php echo e($req['client_ip']); ?>
                            </a>
                        </td>
                        <td style="font-size: 11px; color: #666; max-width: 350px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo e($req['user_agent']); ?>">
                            <?php echo e($req['user_agent'] ?: '—'); ?>
                        </td>
                        <td style="font-family: monospace; font-size: 11px; color: #666; max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo e($req['query_string'] ?? ''); ?>">
                            <?php echo e($req['query_string'] ?: '—'); ?>
                        </td>
                        <td style="font-size: 11px; color: #666;"><?php echo e($req['content_type'] ?: '—'); ?></td>
                        <td style="text-align: center;"><?php echo (int)$req['response_status']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination controls (bottom) -->
        <div id="dr-pager-bottom" style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; font-size: 13px; color: #666;">
            <span id="dr-info-bottom"></span>
            <div style="display: flex; gap: 4px;">
                <button type="button" id="dr-prev-bottom" class="btn btn-sm btn-secondary" style="padding: 3px 10px;">&laquo; <?php echo e(t('admin_lockdown.btn_prev')); ?></button>
                <span id="dr-pages-bottom" style="display: flex; gap: 2px; align-items: center;"></span>
                <button type="button" id="dr-next-bottom" class="btn btn-sm btn-secondary" style="padding: 3px 10px;"><?php echo e(t('admin_lockdown.btn_next')); ?> &raquo;</button>
            </div>
        </div>

        <script nonce="<?php echo cspNonce(); ?>">
        (function() {
            var rows = document.querySelectorAll('#dr-table .dr-row');
            var total = rows.length;
            var sizeEl = document.getElementById('dr-page-size');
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
                    document.getElementById('dr-info-' + pos).textContent = info;
                    document.getElementById('dr-prev-' + pos).disabled = page <= 1;
                    document.getElementById('dr-next-' + pos).disabled = page >= pages;
                    var pagesEl = document.getElementById('dr-pages-' + pos);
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
                document.getElementById('dr-prev-' + pos).addEventListener('click', function() { if (page > 1) { page--; render(); } });
                document.getElementById('dr-next-' + pos).addEventListener('click', function() { page++; render(); });
            });
            render();

            // Detail view IP filter
            var detailIpFilter = document.getElementById('detail-ip-filter');
            if (detailIpFilter) {
                detailIpFilter.addEventListener('change', function() {
                    if (this.value) {
                        location.href = this.getAttribute('data-url-with-ip') + encodeURIComponent(this.value);
                    } else {
                        location.href = this.getAttribute('data-url-no-ip');
                    }
                });
            }
        })();
        </script>
    <?php endif; ?>
</div>
