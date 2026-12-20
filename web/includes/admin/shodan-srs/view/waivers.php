<?php /*
   includes/admin/shodan-srs.php: Waivers sub-tab: accepted findings per vendor. Included in place; runs in the
   page's scope.
*/ ?>
<div id="shodanSection_waivers"<?php echo $shodanSubTab !== 'waivers' ? ' style="display: none;"' : ''; ?>>
<div class="card">
    <h3><?php echo e(t('admin_shodan-srs.waivers_heading')); ?></h3>
    <p style="color: #666; margin-bottom: 15px;">
        <?php echo e(t('admin_shodan-srs.waivers_intro')); ?>
    </p>

    <?php if (empty($waiversByVendor)): ?>
    <div style="text-align: center; padding: 30px 20px; background: #f9fafb; border-radius: 8px; color: #6b7280;">
        <div style="font-size: 24px; margin-bottom: 8px;">&#10003;</div>
        <div style="font-size: 14px; font-weight: 500;"><?php echo e(t('admin_shodan-srs.waivers_empty_title')); ?></div>
        <div style="font-size: 12px; margin-top: 4px;"><?php echo e(t('admin_shodan-srs.waivers_empty_hint')); ?></div>
    </div>
    <?php else: ?>

    <!-- Filter -->
    <div style="margin-bottom: 15px;">
        <input type="text" id="waiverFilter" placeholder="<?php echo e(t('admin_shodan-srs.waiver_filter_placeholder')); ?>" autocomplete="off"
               class="focus-ring-blue"
               style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box;">
    </div>

    <!-- Summary -->
    <div style="margin-bottom: 15px; padding: 10px 14px; background: #f0f4ff; border-radius: 8px; font-size: 13px; color: #374151;">
        <?php echo count($allWaivers); ?> <?php echo count($allWaivers) !== 1 ? e(t('admin_shodan-srs.active_waivers_plural')) : e(t('admin_shodan-srs.active_waiver_singular')); ?> <?php echo e(t('admin_shodan-srs.across')); ?> <?php echo count($waiversByVendor); ?> <?php echo count($waiversByVendor) !== 1 ? e(t('admin_shodan-srs.word_vendors')) : e(t('admin_shodan-srs.word_vendor')); ?>
    </div>

    <!-- Vendor list -->
    <div id="waiverVendorList">
    <?php
    $catLabels = [
        'tls_crypto' => 'TLS / Crypto',
        'network_security' => 'Network Security',
        'app_hardening' => 'App Hardening',
        'vuln_exposure' => 'Vuln Exposure',
        'email_security' => 'Email Security',
    ];
    foreach ($waiversByVendor as $vendorId => $vendorData):
        $vendorName = htmlspecialchars($vendorData['vendor_name']);
        $vendorDomain = htmlspecialchars($vendorData['vendor_domain'] ?? '');
        $waivers = $vendorData['waivers'];
        $waiverCount = count($waivers);
    ?>
    <div class="waiver-vendor-block" data-vendor-name="<?php echo strtolower($vendorName); ?>" data-vendor-domain="<?php echo strtolower($vendorDomain); ?>" style="border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; margin-bottom: 12px;">
        <!-- Vendor header (clickable to expand/collapse) -->
        <div class="waiver-vendor-header" style="padding: 12px 14px; background: #f9fafb; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; cursor: pointer; flex-wrap: wrap; gap: 8px;"
             data-target="waiverDetail-<?php echo (int)$vendorId; ?>">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span class="waiver-chevron" style="display: inline-block; transition: transform 0.15s; font-size: 11px; color: #9ca3af;">&#9654;</span>
                <strong style="color: #374151; font-size: 14px;"><?php echo $vendorName; ?></strong>
                <?php if ($vendorDomain): ?>
                <span style="color: #9ca3af; font-size: 12px;"><?php echo $vendorDomain; ?></span>
                <?php endif; ?>
                <span style="background: #e0e7ff; color: #3730a3; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 600;">
                    <?php echo $waiverCount; ?> <?php echo $waiverCount !== 1 ? e(t('admin_shodan-srs.word_waivers')) : e(t('admin_shodan-srs.word_waiver')); ?>
                </span>
            </div>
            <div style="display: flex; gap: 8px; align-items: center;">
                <a href="vendor-srs-details.php?id=<?php echo (int)$vendorId; ?>" style="padding: 4px 10px; background: #f3f4f6; color: #374151; border: 1px solid #d1d5db; border-radius: 6px; font-size: 11px; font-weight: 500; text-decoration: none;"><?php echo e(t('admin_shodan-srs.view_srs_button')); ?></a>
                <form method="POST" action="admin.php?section=srs&amp;srs_tab=shodan&amp;shodan_tab=waivers" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <input type="hidden" name="vendor_id" value="<?php echo (int)$vendorId; ?>">
                    <input type="hidden" name="remove_all_waivers" value="1">
                    <button type="submit" style="padding: 4px 10px; background: #dc2626; color: white; border: none; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer;"
                            data-confirm="<?php echo e(t('admin_shodan-srs.remove_all_confirm_prefix')); ?> <?php echo $waiverCount; ?> <?php echo $waiverCount !== 1 ? e(t('admin_shodan-srs.word_waivers')) : e(t('admin_shodan-srs.word_waiver')); ?> <?php echo e(t('admin_shodan-srs.remove_all_confirm_for')); ?> <?php echo $vendorName; ?><?php echo e(t('admin_shodan-srs.remove_all_confirm_suffix')); ?>"><?php echo e(t('admin_shodan-srs.remove_all_button')); ?></button>
                </form>
            </div>
        </div>
        <!-- Waiver details (collapsed by default) -->
        <div id="waiverDetail-<?php echo (int)$vendorId; ?>" class="waiver-detail-panel" style="display: none;">
            <table style="font-size: 12px; margin: 0; width: 100%;">
                <thead><tr style="background: #fafafa;">
                    <th style="padding: 6px 10px; text-align: left;"><?php echo e(t('admin_shodan-srs.th_finding')); ?></th>
                    <th style="padding: 6px 10px; text-align: left; width: 100px;"><?php echo e(t('admin_shodan-srs.th_category')); ?></th>
                    <th style="padding: 6px 10px; text-align: left; width: 140px;"><?php echo e(t('admin_shodan-srs.th_subdomain')); ?></th>
                    <th style="padding: 6px 10px; text-align: left;"><?php echo e(t('admin_shodan-srs.th_reason')); ?></th>
                    <th style="padding: 6px 10px; text-align: left; width: 100px;"><?php echo e(t('admin_shodan-srs.th_waived_by')); ?></th>
                    <th style="padding: 6px 10px; text-align: left; width: 90px;"><?php echo e(t('admin_shodan-srs.th_date')); ?></th>
                    <th style="padding: 6px 10px; width: 60px;"></th>
                </tr></thead>
                <tbody>
                <?php foreach ($waivers as $w):
                    $cat = $catLabels[$w['category'] ?? ''] ?? ucwords(str_replace('_', ' ', $w['category'] ?? ''));
                    $dateStr = !empty($w['created_at']) ? date('M j, Y', strtotime($w['created_at'])) : '-';
                ?>
                <tr style="border-top: 1px solid #f3f4f6;">
                    <td style="padding: 6px 10px; color: #374151;"><?php echo htmlspecialchars($w['label'] ?? $w['signal_name'] ?? ''); ?></td>
                    <td style="padding: 6px 10px; font-size: 11px; color: #6b7280;"><?php echo htmlspecialchars($cat); ?></td>
                    <td style="padding: 6px 10px; font-family: monospace; font-size: 11px; color: #555;"><?php echo htmlspecialchars($w['subdomain'] ?? ''); ?></td>
                    <td style="padding: 6px 10px; font-size: 11px; color: #555;"><?php echo htmlspecialchars($w['reason'] ?? '-'); ?></td>
                    <td style="padding: 6px 10px; font-size: 11px; color: #555;"><?php echo htmlspecialchars($w['waived_by'] ?? '-'); ?></td>
                    <td style="padding: 6px 10px; font-size: 11px; color: #9ca3af;"><?php echo $dateStr; ?></td>
                    <td style="padding: 6px 10px; text-align: center;">
                        <form method="POST" style="display: inline;" action="admin.php?section=srs&amp;srs_tab=shodan&amp;shodan_tab=waivers">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                            <input type="hidden" name="waiver_id" value="<?php echo (int)$w['id']; ?>">
                            <input type="hidden" name="remove_waiver" value="1">
                            <button type="submit" style="padding: 2px 8px; background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; border-radius: 4px; font-size: 11px; cursor: pointer;"
                                    data-confirm="<?php echo e(t('admin_shodan-srs.remove_waiver_confirm_prefix')); ?><?php echo htmlspecialchars($w['subdomain'] ?? ''); ?><?php echo e(t('admin_shodan-srs.remove_waiver_confirm_suffix')); ?>"><?php echo e(t('admin_shodan-srs.remove_button')); ?></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endforeach; ?>
    </div>

    <script nonce="<?php echo cspNonce(); ?>">
    (function() {
        // Toggle vendor detail panels
        document.querySelectorAll('.waiver-vendor-header').forEach(function(header) {
            header.addEventListener('click', function(e) {
                if (e.target.closest('form') || e.target.closest('a')) return;
                var targetId = this.getAttribute('data-target');
                var panel = document.getElementById(targetId);
                var chevron = this.querySelector('.waiver-chevron');
                if (panel.style.display === 'none') {
                    panel.style.display = '';
                    chevron.style.transform = 'rotate(90deg)';
                } else {
                    panel.style.display = 'none';
                    chevron.style.transform = 'rotate(0deg)';
                }
            });
        });

        // Client-side filter
        var filterInput = document.getElementById('waiverFilter');
        if (filterInput) {
            filterInput.addEventListener('input', function() {
                var q = this.value.trim().toLowerCase();
                document.querySelectorAll('.waiver-vendor-block').forEach(function(block) {
                    var name = block.getAttribute('data-vendor-name') || '';
                    var domain = block.getAttribute('data-vendor-domain') || '';
                    block.style.display = (!q || name.indexOf(q) !== -1 || domain.indexOf(q) !== -1) ? '' : 'none';
                });
            });
        }
    })();
    </script>

    <?php endif; ?>
</div>
</div><!-- end shodanSection_waivers -->
