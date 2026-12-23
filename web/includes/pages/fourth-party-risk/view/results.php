<?php /*
   fourth-party-risk.php: Fourth-party risk results: vendor technologies, blast radius, CVE impact. Included in
   place; runs in the page's scope.
*/ ?>
                <?php if ($resultType === 'vendor_tech' && !empty($results)): ?>
                <!-- Vendor Technology Results -->
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <h3 style="margin: 0;"><?php echo e(t('fourth-party-risk.results_technologies_for')); ?> &ldquo;<?php echo e($searchQuery); ?>&rdquo; (<?php echo $totalResults; ?>)</h3>
                        <a href="?export=csv&mode=vendor&q=<?php echo urlencode($searchQuery); ?>" style="padding: 6px 14px; background: #6b7280; color: white; border-radius: 6px; text-decoration: none; font-size: 12px;"><?php echo e(t('fourth-party-risk.export_csv')); ?></a>
                    </div>
                    <div style="margin-bottom: 12px;">
                        <input type="text" id="vtResultSearch" placeholder="<?php echo e(t('fourth-party-risk.filter_results')); ?>" style="padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; width: 280px;">
                    </div>
                    <table data-sortable-table="vtResultsBody">
                        <thead>
                            <tr>
                                <th class="sortable" data-sort-col="0"><?php echo e(t('fourth-party-risk.col_technology')); ?></th>
                                <th class="sortable" data-sort-col="1"><?php echo e(t('fourth-party-risk.col_version')); ?></th>
                                <th class="sortable" data-sort-col="2"><?php echo e(t('fourth-party-risk.col_category')); ?></th>
                                <th class="sortable" data-sort-col="3"><?php echo e(t('fourth-party-risk.col_vendor')); ?></th>
                                <th class="sortable" data-sort-col="4"><?php echo e(t('fourth-party-risk.col_detected_on')); ?></th>
                                <th class="sortable" data-sort-col="5"><?php echo e(t('fourth-party-risk.col_port')); ?></th>
                                <th class="sortable" data-sort-col="6"><?php echo e(t('fourth-party-risk.col_confidence')); ?></th>
                                <th><?php echo e(t('fourth-party-risk.col_cves')); ?></th>
                                <th class="sortable" data-sort-col="8"><?php echo e(t('fourth-party-risk.col_last_seen')); ?></th>
                            </tr>
                        </thead>
                        <tbody id="vtResultsBody">
                            <?php
                            $catColors = [
                                'web_server' => '#1e40af', 'cdn_waf' => '#7c3aed', 'cloud_platform' => '#0891b2',
                                'framework' => '#059669', 'js_library' => '#d97706', 'database' => '#dc2626',
                                'email_gateway' => '#9333ea', 'dns_provider' => '#0d9488', 'programming_language' => '#4f46e5',
                                'cms' => '#e11d48', 'ssl_ca' => '#6b7280', 'admin_panel' => '#be123c', 'other' => '#6b7280'
                            ];
                            $confColors = ['high' => ['#166534','#dcfce7'], 'medium' => ['#92400e','#fef3c7'], 'low' => ['#991b1b','#fef2f2']];
                            ?>
                            <?php foreach ($results as $r): ?>
                            <tr class="vt-result-row">
                                <td style="font-weight: 600;"><?php echo e($r['technology_name']); ?></td>
                                <td style="font-family: monospace;"><?php echo e($r['technology_version'] ?? '-'); ?></td>
                                <td><?php
                                    $cc = $catColors[$r['technology_category']] ?? '#6b7280';
                                    $catLabel = ucwords(str_replace('_', ' ', $r['technology_category']));
                                ?><span class="badge" style="background: <?php echo $cc; ?>15; color: <?php echo $cc; ?>;"><?php echo e($catLabel); ?></span></td>
                                <td>
                                    <?php if (!empty($r['vendor_onboarding_id'])): ?>
                                    <a href="vendor-srs-details.php?id=<?php echo (int)$r['vendor_onboarding_id']; ?>" style="color: var(--theme-header-color); text-decoration: none; font-weight: 500;"><?php echo e($r['vendor_name'] ?? $r['vendor_domain']); ?></a>
                                    <?php else: ?>
                                    <?php echo e($r['vendor_name'] ?? $r['vendor_domain']); ?>
                                    <?php endif; ?>
                                </td>
                                <td style="font-family: monospace; font-size: 12px;"><?php echo e($r['detected_on'] ?? '-'); ?></td>
                                <td><?php echo $r['detected_port'] ? e($r['detected_port']) : '-'; ?></td>
                                <td><?php
                                    $conf = $r['detection_confidence'] ?? 'medium';
                                    $confC = $confColors[$conf] ?? ['#6b7280','#f3f4f6'];
                                ?><span class="badge" style="background: <?php echo $confC[1]; ?>; color: <?php echo $confC[0]; ?>;"><?php echo e($conf); ?></span></td>
                                <td><?php echo renderCveBadges($r['cves'] ?? null); ?></td>
                                <td><?php echo !empty($r['last_seen_at']) ? e(date('M j, Y', strtotime($r['last_seen_at']))) : '-'; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if ($fpPg && $fpPg['total_pages'] > 1): ?>
                    <div style="margin-top: 15px;">
                        <?php Pagination::renderControls($fpPg, 'detections'); ?>
                    </div>
                    <?php endif; ?>
                </div>

                <?php elseif ($resultType === 'vendor_tech' && empty($results)): ?>
                <div class="card">
                    <p style="color: #6b7280; text-align: center; padding: 20px;"><?php echo e(t('fourth-party-risk.no_tech_found_prefix')); ?> &ldquo;<?php echo e($searchQuery); ?>&rdquo;<?php echo e(t('fourth-party-risk.no_tech_found_suffix')); ?></p>
                </div>

                <?php elseif ($resultType === 'tech_vendors' && !empty($results)): ?>
                <!-- Technology Blast Radius — grouped by vendor -->
                <?php
                // Group results by vendor
                $vendorGroups = [];
                foreach ($results as $r) {
                    $vid = $r['vendor_onboarding_id'];
                    if (!isset($vendorGroups[$vid])) {
                        $vendorGroups[$vid] = [
                            'vendor_name' => $r['vendor_name'] ?? 'Unknown',
                            'vendor_domain' => $r['vendor_domain'],
                            'vendor_onboarding_id' => $vid,
                            'vendor_status' => $r['vendor_status'] ?? '',
                            'detections' => [],
                        ];
                    }
                    $vendorGroups[$vid]['detections'][] = $r;
                }
                $uniqueVendorCount = count($vendorGroups);

                // PHP-level pagination on vendor groups
                $vendorGroupsList = array_values($vendorGroups);
                $tvPg = Pagination::paginate($uniqueVendorCount, $fpPerPage, $fpCurrentPage);
                $paginatedVendorGroups = array_slice($vendorGroupsList, $tvPg['offset'], $fpPerPage);
                ?>
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <h3 style="margin: 0;"><?php echo e(t('fourth-party-risk.vendors_using')); ?> &ldquo;<?php echo e($searchQuery); ?>&rdquo; (<?php echo $uniqueVendorCount; ?> vendor<?php echo $uniqueVendorCount !== 1 ? 's' : ''; ?>, <?php echo count($results); ?> detection<?php echo count($results) !== 1 ? 's' : ''; ?>)</h3>
                        <a href="?export=csv&mode=technology&q=<?php echo urlencode($searchQuery); ?>" style="padding: 6px 14px; background: #6b7280; color: white; border-radius: 6px; text-decoration: none; font-size: 12px;"><?php echo e(t('fourth-party-risk.export_csv')); ?></a>
                    </div>
                    <div style="background: #fef3c7; border: 1px solid #fcd34d; border-radius: 8px; padding: 12px 16px; margin-bottom: 15px; font-size: 13px; color: #92400e;">
                        <strong>Blast Radius:</strong> If a vulnerability is announced in <?php echo e($searchQuery); ?>, these <?php echo $uniqueVendorCount; ?> vendor(s) in your portfolio may be affected.
                    </div>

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

                    <?php if (!$isAuditor): ?>
                    <!-- Selection toolbar -->
                    <div id="blastSelectionToolbar" style="display: flex; align-items: center; gap: 15px; padding: 10px 16px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 15px;">
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 13px; font-weight: 600; color: #374151; margin: 0; user-select: none;">
                            <input type="checkbox" id="blastSelectAll" style="width: 16px; height: 16px; cursor: pointer;">
                            <?php echo e(t('fourth-party-risk.select_all_visible')); ?>
                        </label>
                        <button type="button" id="blastAssignBtn" disabled style="padding: 8px 18px; background: var(--theme-button-color); color: white; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; opacity: 0.5;">
                            <?php echo e(t('fourth-party-risk.assign_assessment')); ?> (<span id="blastSelectedCount">0</span>)
                        </button>
                    </div>
                    <?php endif; ?>

                    <?php $vgIdx = ($tvPg['offset']); foreach ($paginatedVendorGroups as $vg): $vgIdx++; ?>
                    <div style="border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 10px; overflow: hidden;">
                        <!-- Vendor header row -->
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; background: #f9fafb; cursor: pointer;" data-action="toggleBlastVendor" data-arg="blastVendor<?php echo $vgIdx; ?>">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <?php if (!$isAuditor): ?>
                                <label data-stop-propagation style="display: flex; align-items: center; margin: 0; cursor: pointer;">
                                    <input type="checkbox" class="vendor-select-cb"
                                           value="<?php echo (int)$vg['vendor_onboarding_id']; ?>"
                                           data-vendor-name="<?php echo e($vg['vendor_name']); ?>"
                                           style="width: 16px; height: 16px; cursor: pointer;">
                                </label>
                                <?php endif; ?>
                                <span id="blastArrowblastVendor<?php echo $vgIdx; ?>" style="font-size: 10px; color: #9ca3af; transition: transform 0.2s; display: inline-block;">&#9654;</span>
                                <div>
                                    <?php if (!empty($vg['vendor_onboarding_id'])): ?>
                                    <a href="vendor-srs-details.php?id=<?php echo (int)$vg['vendor_onboarding_id']; ?>" style="color: var(--theme-header-color); text-decoration: none; font-weight: 600; font-size: 14px;" data-stop-propagation><?php echo e($vg['vendor_name']); ?></a>
                                    <?php else: ?>
                                    <span style="font-weight: 600; font-size: 14px;"><?php echo e($vg['vendor_name']); ?></span>
                                    <?php endif; ?>
                                    <span style="font-size: 12px; color: #6b7280; margin-left: 8px; font-family: monospace;"><?php echo e($vg['vendor_domain']); ?></span>
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <?php
                                $vendorCveCount = 0;
                                foreach ($vg['detections'] as $d) {
                                    $dCves = !empty($d['cves']) ? (is_string($d['cves']) ? json_decode($d['cves'], true) : $d['cves']) : [];
                                    $vendorCveCount += is_array($dCves) ? count($dCves) : 0;
                                }
                                if ($vendorCveCount > 0): ?>
                                <span class="badge" style="background: #fef2f2; color: #991b1b; font-weight: 700;"><?php echo $vendorCveCount; ?> CVE<?php echo $vendorCveCount !== 1 ? 's' : ''; ?></span>
                                <?php endif; ?>
                                <span class="badge" style="background: #f3f4f6; color: #6b7280;"><?php echo count($vg['detections']); ?> detection<?php echo count($vg['detections']) !== 1 ? 's' : ''; ?></span>
                            </div>
                        </div>
                        <!-- Expandable detection details -->
                        <div id="blastVendor<?php echo $vgIdx; ?>" style="display: none; border-top: 1px solid #e5e7eb;">
                            <table style="margin: 0;">
                                <thead>
                                    <tr>
                                        <th><?php echo e(t('fourth-party-risk.col_detected_on')); ?></th>
                                        <th><?php echo e(t('fourth-party-risk.col_port')); ?></th>
                                        <th><?php echo e(t('fourth-party-risk.col_version')); ?></th>
                                        <th><?php echo e(t('fourth-party-risk.col_category')); ?></th>
                                        <th><?php echo e(t('fourth-party-risk.col_method')); ?></th>
                                        <th><?php echo e(t('fourth-party-risk.col_confidence')); ?></th>
                                        <th><?php echo e(t('fourth-party-risk.col_cves')); ?></th>
                                        <th><?php echo e(t('fourth-party-risk.col_last_seen')); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($vg['detections'] as $det): ?>
                                    <tr>
                                        <td style="font-family: monospace; font-size: 12px; font-weight: 500;"><?php echo e($det['detected_on'] ?? '-'); ?></td>
                                        <td style="font-size: 12px;"><?php echo $det['detected_port'] ? e($det['detected_port']) : '-'; ?></td>
                                        <td style="font-family: monospace; font-size: 12px;"><?php echo e($det['technology_version'] ?? '-'); ?></td>
                                        <td><?php
                                            $cc2 = $catColors[$det['technology_category']] ?? '#6b7280';
                                            $catLabel2 = ucwords(str_replace('_', ' ', $det['technology_category']));
                                        ?><span class="badge" style="background: <?php echo $cc2; ?>15; color: <?php echo $cc2; ?>;"><?php echo e($catLabel2); ?></span></td>
                                        <td style="font-size: 12px; color: #6b7280;"><?php echo e($det['detection_method'] ?? '-'); ?></td>
                                        <td><?php
                                            $conf2 = $det['detection_confidence'] ?? 'medium';
                                            $confC2 = $confColors[$conf2] ?? ['#6b7280','#f3f4f6'];
                                        ?><span class="badge" style="background: <?php echo $confC2[1]; ?>; color: <?php echo $confC2[0]; ?>;"><?php echo e($conf2); ?></span></td>
                                        <td><?php echo renderCveBadges($det['cves'] ?? null); ?></td>
                                        <td style="font-size: 12px;"><?php echo !empty($det['last_seen_at']) ? e(date('M j, Y', strtotime($det['last_seen_at']))) : '-'; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if ($tvPg['total_pages'] > 1): ?>
                    <div style="margin-top: 15px;">
                        <?php Pagination::renderControls($tvPg, 'vendors'); ?>
                    </div>
                    <?php endif; ?>
                </div>

                <?php elseif ($resultType === 'tech_vendors' && empty($results)): ?>
                <div class="card">
                    <p style="color: #6b7280; text-align: center; padding: 20px;"><?php echo e(t('fourth-party-risk.no_vendors_found_prefix')); ?> &ldquo;<?php echo e($searchQuery); ?>&rdquo;<?php echo e(t('fourth-party-risk.no_vendors_found_suffix')); ?></p>
                </div>

                <?php elseif ($resultType === 'cve_vendors' && !empty($results)): ?>
                <!-- CVE Impact — VIEW-based results with source detection -->
                <?php
                // Detect if results come from the VIEW (have cve_id) or fallback tech search
                $isViewResult = isset($results[0]['cve_id']);

                // Group by vendor for summary
                $cveVendorGroups = [];
                foreach ($results as $r) {
                    $vid = $r['vendor_onboarding_id'];
                    if (!isset($cveVendorGroups[$vid])) {
                        $cveVendorGroups[$vid] = [
                            'vendor_name' => $r['vendor_name'] ?? 'Unknown',
                            'vendor_domain' => $r['vendor_domain'] ?? '',
                            'vendor_onboarding_id' => $vid,
                            'findings' => [],
                        ];
                    }
                    $cveVendorGroups[$vid]['findings'][] = $r;
                }
                $cveUniqueVendors = count($cveVendorGroups);
                ?>
                <div class="card">
                    <?php $isCveId = (bool) preg_match('/^CVE-\d{4}/i', $searchQuery); ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
                        <h3 style="margin: 0;"><?php echo $isCveId ? e(t('fourth-party-risk.cve_impact')) : e(t('fourth-party-risk.cves_for')); ?>: <?php echo e($searchQuery); ?> (<?php echo $cveUniqueVendors; ?> vendor<?php echo $cveUniqueVendors !== 1 ? 's' : ''; ?>, <?php echo count($results); ?> finding<?php echo count($results) !== 1 ? 's' : ''; ?>)</h3>
                        <div style="display: flex; gap: 8px;">
                            <?php if (preg_match('/^CVE-\d{4}-\d+$/i', $searchQuery)): ?>
                            <a href="https://nvd.nist.gov/vuln/detail/<?php echo urlencode($searchQuery); ?>" target="_blank" rel="noopener" style="padding: 6px 14px; background: var(--theme-button-color); color: white; border-radius: 6px; text-decoration: none; font-size: 12px;"><?php echo e(t('fourth-party-risk.view_on_nvd')); ?></a>
                            <?php endif; ?>
                            <a href="?export=csv&mode=cve&q=<?php echo urlencode($searchQuery); ?>" style="padding: 6px 14px; background: #6b7280; color: white; border-radius: 6px; text-decoration: none; font-size: 12px;"><?php echo e(t('fourth-party-risk.export_csv')); ?></a>
                        </div>
                    </div>
                    <?php if ($isCveId): ?>
                    <div style="background: #fef2f2; border: 1px solid #fca5a5; border-radius: 8px; padding: 12px 16px; margin-bottom: 15px; font-size: 13px; color: #991b1b;">
                        <strong>CVE Impact:</strong> <?php echo e($searchQuery); ?> was detected across <?php echo $cveUniqueVendors; ?> vendor(s) in your portfolio on <?php echo count($results); ?> host(s). <?php echo e(t('fourth-party-risk.red_dot_note')); ?>
                    </div>
                    <?php else: ?>
                    <div style="background: #eff6ff; border: 1px solid #93c5fd; border-radius: 8px; padding: 12px 16px; margin-bottom: 15px; font-size: 13px; color: #1e40af;">
                        <strong>Vendor CVEs:</strong> Showing all CVE findings detected across hosts for &ldquo;<?php echo e($searchQuery); ?>&rdquo;. <?php echo e(t('fourth-party-risk.red_dot_note')); ?>
                    </div>
                    <?php endif; ?>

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

                    <?php if ($isViewResult): ?>
                    <?php if (!$isAuditor): ?>
                    <!-- Selection toolbar for CVE results -->
                    <div id="cveSelectionToolbar" style="display: flex; align-items: center; gap: 15px; padding: 10px 16px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 15px;">
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 13px; font-weight: 600; color: #374151; margin: 0; user-select: none;">
                            <input type="checkbox" id="cveSelectAll" style="width: 16px; height: 16px; cursor: pointer;">
                            <?php echo e(t('fourth-party-risk.select_all_visible')); ?>
                        </label>
                        <button type="button" id="cveAssignBtn" disabled style="padding: 8px 18px; background: var(--theme-button-color); color: white; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; opacity: 0.5;">
                            <?php echo e(t('fourth-party-risk.assign_assessment')); ?> (<span id="cveSelectedCount">0</span>)
                        </button>
                    </div>
                    <?php endif; ?>

                    <!-- Severity filter buttons -->
                    <?php
                    $sevCounts = ['critical'=>0,'high'=>0,'medium'=>0,'low'=>0];
                    foreach ($results as $r) {
                        $s = strtolower($r['severity'] ?? 'unknown');
                        if (isset($sevCounts[$s])) $sevCounts[$s]++;
                    }
                    ?>
                    <div style="display: flex; gap: 8px; margin-bottom: 15px; flex-wrap: wrap; align-items: center;">
                        <span style="font-size: 12px; font-weight: 600; color: #6b7280; margin-right: 4px;"><?php echo e(t('fourth-party-risk.filter_label')); ?></span>
                        <button class="sev-filter-btn active" data-sev-filter="all" style="padding: 5px 14px; border-radius: 16px; border: 1px solid #d1d5db; background: #374151; color: #fff; font-size: 12px; font-weight: 600; cursor: pointer;"><?php echo e(t('fourth-party-risk.sev_all', count($results))); ?></button>
                        <?php if ($sevCounts['critical'] > 0): ?>
                        <button class="sev-filter-btn" data-sev-filter="critical" style="padding: 5px 14px; border-radius: 16px; border: 1px solid #fca5a5; background: #fef2f2; color: #991b1b; font-size: 12px; font-weight: 600; cursor: pointer;"><?php echo e(t('fourth-party-risk.sev_critical', $sevCounts['critical'])); ?></button>
                        <?php endif; ?>
                        <?php if ($sevCounts['high'] > 0): ?>
                        <button class="sev-filter-btn" data-sev-filter="high" style="padding: 5px 14px; border-radius: 16px; border: 1px solid #fed7aa; background: #fff7ed; color: #c2410c; font-size: 12px; font-weight: 600; cursor: pointer;"><?php echo e(t('fourth-party-risk.sev_high', $sevCounts['high'])); ?></button>
                        <?php endif; ?>
                        <?php if ($sevCounts['medium'] > 0): ?>
                        <button class="sev-filter-btn" data-sev-filter="medium" style="padding: 5px 14px; border-radius: 16px; border: 1px solid #fcd34d; background: #fffbeb; color: #b45309; font-size: 12px; font-weight: 600; cursor: pointer;"><?php echo e(t('fourth-party-risk.sev_medium', $sevCounts['medium'])); ?></button>
                        <?php endif; ?>
                        <?php if ($sevCounts['low'] > 0): ?>
                        <button class="sev-filter-btn" data-sev-filter="low" style="padding: 5px 14px; border-radius: 16px; border: 1px solid #86efac; background: #f0fdf4; color: #166534; font-size: 12px; font-weight: 600; cursor: pointer;"><?php echo e(t('fourth-party-risk.sev_low', $sevCounts['low'])); ?></button>
                        <?php endif; ?>
                    </div>
                    <!-- VIEW-based results: flat table with source columns -->
                    <div style="overflow-x: auto;">
                        <table data-sortable-table="cveResultsBody">
                            <thead>
                                <tr>
                                    <th style="width: 30px;"></th>
                                    <th class="sortable" data-sort-col="1"><?php echo e(t('fourth-party-risk.col_vendor')); ?></th>
                                    <th class="sortable" data-sort-col="2"><?php echo e(t('fourth-party-risk.col_domain')); ?></th>
                                    <th class="sortable" data-sort-col="3"><?php echo e(t('fourth-party-risk.col_subdomain')); ?></th>
                                    <th class="sortable" data-sort-col="4"><?php echo e(t('fourth-party-risk.col_ip')); ?></th>
                                    <th class="sortable" data-sort-col="5"><?php echo e(t('fourth-party-risk.col_cve')); ?></th>
                                    <th class="sortable" data-sort-col="6" data-sort-type="numeric"><?php echo e(t('fourth-party-risk.col_cvss')); ?></th>
                                    <th class="sortable" data-sort-col="7"><?php echo e(t('fourth-party-risk.col_severity')); ?></th>
                                    <th><?php echo e(t('fourth-party-risk.col_status')); ?></th>
                                    <?php if ($showOutside): ?>
                                    <th style="text-align: center;"><?php echo e($upguardDisplayName); ?></th>
                                    <?php endif; ?>
                                    <th style="text-align: center;"><?php echo e($shodanDisplayName); ?></th>
                                </tr>
                            </thead>
                            <tbody id="cveResultsBody">
                                <?php foreach ($results as $r):
                                    $sev = strtolower($r['severity'] ?? 'unknown');
                                    $sevColors = ['critical'=>['#991b1b','#fef2f2'],'high'=>['#c2410c','#fff7ed'],'medium'=>['#b45309','#fffbeb'],'low'=>['#166534','#f0fdf4'],'positive'=>['#166534','#f0fdf4'],'negative'=>['#991b1b','#fef2f2'],'unknown'=>['#6b7280','#f3f4f6']];
                                    $sc = $sevColors[$sev] ?? $sevColors['unknown'];
                                ?>
                                <tr class="cve-result-row" data-severity="<?php echo e($sev); ?>">
                                    <?php if (!$isAuditor): ?>
                                    <td>
                                        <?php if (!empty($r['vendor_onboarding_id'])): ?>
                                        <input type="checkbox" class="cve-vendor-select-cb"
                                               value="<?php echo (int)$r['vendor_onboarding_id']; ?>"
                                               data-vendor-name="<?php echo e($r['vendor_name']); ?>"
                                               style="width: 16px; height: 16px; cursor: pointer;">
                                        <?php endif; ?>
                                    </td>
                                    <?php endif; ?>
                                    <td>
                                        <?php if (!empty($r['vendor_onboarding_id'])): ?>
                                        <a href="vendor-srs-details.php?id=<?php echo (int)$r['vendor_onboarding_id']; ?>" style="color: var(--theme-header-color); text-decoration: none; font-weight: 600;"><?php echo e($r['vendor_name']); ?></a>
                                        <?php else: ?>
                                        <span style="font-weight: 600;"><?php echo e($r['vendor_name']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-family: monospace; font-size: 12px;"><?php echo e($r['vendor_domain'] ?? '-'); ?></td>
                                    <td style="font-family: monospace; font-size: 12px;"><?php echo e($r['subdomain'] ?? '-'); ?></td>
                                    <td style="font-family: monospace; font-size: 12px;"><?php echo e($r['ip_address'] ?? '-'); ?></td>
                                    <td><a href="https://nvd.nist.gov/vuln/detail/<?php echo urlencode($r['cve_id']); ?>" target="_blank" rel="noopener" style="color: #991b1b; text-decoration: none; font-weight: 600; font-size: 12px;"><?php echo e($r['cve_id']); ?></a></td>
                                    <td style="font-weight: 600;"><?php echo $r['cvss_score'] !== null ? e(number_format((float)$r['cvss_score'], 1)) : '-'; ?></td>
                                    <td><span class="badge" style="background: <?php echo $sc[1]; ?>; color: <?php echo $sc[0]; ?>;"><?php echo e(ucfirst($sev)); ?></span></td>
                                    <td class="cve-status-cell" data-vendor-id="<?php echo (int)$r['vendor_onboarding_id']; ?>" data-cve-id="<?php echo e($r['cve_id']); ?>">
                                        <?php if (!empty($r['waived'])): ?>
                                        <span class="badge" style="background: #ede9fe; color: #7c3aed;" title="<?php echo e(($r['waived_reason'] ?? '') . ($r['waived_by'] ? ' (by ' . $r['waived_by'] . ')' : '')); ?>"><?php echo e(t('fourth-party-risk.waived')); ?></span>
                                        <button type="button" class="cve-unwaive-btn" title="<?php echo e(t('fourth-party-risk.remove_waiver')); ?>" style="background: none; border: none; cursor: pointer; font-size: 14px; padding: 2px 4px; vertical-align: middle; color: #991b1b; opacity: 0.5;" onmouseenter="this.style.opacity='1'" onmouseleave="this.style.opacity='0.5'">&#10005;</button>
                                        <?php else: ?>
                                        <button type="button" class="cve-waive-btn" title="<?php echo e(t('fourth-party-risk.waive_cve_title')); ?>" style="background: none; border: none; cursor: pointer; font-size: 15px; padding: 2px 4px; vertical-align: middle; color: #7c3aed; opacity: 0.4;" onmouseenter="this.style.opacity='1'" onmouseleave="this.style.opacity='0.4'">&#128683;</button>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($showOutside): ?>
                                    <td style="text-align: center;">
                                        <?php if (!empty($r['upguard_detected'])): ?>
                                        <span style="display: inline-block; width: 12px; height: 12px; border-radius: 50%; background: #dc2626;" title="<?php echo e($upguardDisplayName); ?> detected risks on this host"></span>
                                        <?php else: ?>
                                        <span style="display: inline-block; width: 12px; height: 12px; border-radius: 50%; background: #e5e7eb;" title="No <?php echo e($upguardDisplayName); ?> detection on this host"></span>
                                        <?php endif; ?>
                                    </td>
                                    <?php endif; ?>
                                    <td style="text-align: center;">
                                        <?php if (!empty($r['shodan_detected'])): ?>
                                        <span style="display: inline-block; width: 12px; height: 12px; border-radius: 50%; background: #dc2626;" title="<?php echo e($shodanDisplayName); ?> detected this CVE"></span>
                                        <?php else: ?>
                                        <span style="display: inline-block; width: 12px; height: 12px; border-radius: 50%; background: #e5e7eb;" title="No <?php echo e($shodanDisplayName); ?> detection"></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php else: ?>
                    <!-- Fallback: tech-based CVE search (grouped by vendor) -->
                    <?php if (!$isAuditor): ?>
                    <!-- Selection toolbar for CVE grouped fallback -->
                    <div id="cveSelectionToolbar" style="display: flex; align-items: center; gap: 15px; padding: 10px 16px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 15px;">
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 13px; font-weight: 600; color: #374151; margin: 0; user-select: none;">
                            <input type="checkbox" id="cveSelectAll" style="width: 16px; height: 16px; cursor: pointer;">
                            <?php echo e(t('fourth-party-risk.select_all_visible')); ?>
                        </label>
                        <button type="button" id="cveAssignBtn" disabled style="padding: 8px 18px; background: var(--theme-button-color); color: white; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; opacity: 0.5;">
                            <?php echo e(t('fourth-party-risk.assign_assessment')); ?> (<span id="cveSelectedCount">0</span>)
                        </button>
                    </div>
                    <?php endif; ?>
                    <?php $cvIdx = 0; foreach ($cveVendorGroups as $vid => $cvg): $cvIdx++; ?>
                    <div style="border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 10px; overflow: hidden;">
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; background: #f9fafb; cursor: pointer;" data-action="toggleBlastVendor" data-arg="cveVendor<?php echo $cvIdx; ?>">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <?php if (!empty($cvg['vendor_onboarding_id']) && !$isAuditor): ?>
                                <label data-stop-propagation style="display: flex; align-items: center; margin: 0; cursor: pointer;">
                                    <input type="checkbox" class="cve-vendor-select-cb"
                                           value="<?php echo (int)$cvg['vendor_onboarding_id']; ?>"
                                           data-vendor-name="<?php echo e($cvg['vendor_name']); ?>"
                                           style="width: 16px; height: 16px; cursor: pointer;">
                                </label>
                                <?php endif; ?>
                                <span id="blastArrowcveVendor<?php echo $cvIdx; ?>" style="font-size: 10px; color: #9ca3af; transition: transform 0.2s; display: inline-block;">&#9654;</span>
                                <div>
                                    <?php if (!empty($cvg['vendor_onboarding_id'])): ?>
                                    <a href="vendor-srs-details.php?id=<?php echo (int)$cvg['vendor_onboarding_id']; ?>" style="color: var(--theme-header-color); text-decoration: none; font-weight: 600; font-size: 14px;" data-stop-propagation><?php echo e($cvg['vendor_name']); ?></a>
                                    <?php else: ?>
                                    <span style="font-weight: 600; font-size: 14px;"><?php echo e($cvg['vendor_name']); ?></span>
                                    <?php endif; ?>
                                    <span style="font-size: 12px; color: #6b7280; margin-left: 8px; font-family: monospace;"><?php echo e($cvg['vendor_domain']); ?></span>
                                </div>
                            </div>
                            <span class="badge" style="background: #fef2f2; color: #991b1b;"><?php echo count($cvg['findings']); ?> affected tech<?php echo count($cvg['findings']) !== 1 ? 's' : ''; ?></span>
                        </div>
                        <div id="cveVendor<?php echo $cvIdx; ?>" style="display: none; border-top: 1px solid #e5e7eb;">
                            <table style="margin: 0;">
                                <thead>
                                    <tr>
                                        <th><?php echo e(t('fourth-party-risk.col_technology')); ?></th>
                                        <th><?php echo e(t('fourth-party-risk.col_version')); ?></th>
                                        <th><?php echo e(t('fourth-party-risk.col_category')); ?></th>
                                        <th><?php echo e(t('fourth-party-risk.col_detected_on')); ?></th>
                                        <th><?php echo e(t('fourth-party-risk.col_port')); ?></th>
                                        <th><?php echo e(t('fourth-party-risk.col_all_cves')); ?></th>
                                        <th><?php echo e(t('fourth-party-risk.col_last_seen')); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cvg['findings'] as $det): ?>
                                    <tr>
                                        <td style="font-weight: 600; font-size: 13px;"><?php echo e($det['technology_name']); ?></td>
                                        <td style="font-family: monospace; font-size: 12px;"><?php echo e($det['technology_version'] ?? '-'); ?></td>
                                        <td><?php
                                            $cc3 = $catColors[$det['technology_category']] ?? '#6b7280';
                                            $catLabel3 = ucwords(str_replace('_', ' ', $det['technology_category']));
                                        ?><span class="badge" style="background: <?php echo $cc3; ?>15; color: <?php echo $cc3; ?>;"><?php echo e($catLabel3); ?></span></td>
                                        <td style="font-family: monospace; font-size: 12px;"><?php echo e($det['detected_on'] ?? '-'); ?></td>
                                        <td style="font-size: 12px;"><?php echo $det['detected_port'] ? e($det['detected_port']) : '-'; ?></td>
                                        <td><?php echo renderCveBadges($det['cves'] ?? null); ?></td>
                                        <td style="font-size: 12px;"><?php echo !empty($det['last_seen_at']) ? e(date('M j, Y', strtotime($det['last_seen_at']))) : '-'; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <?php elseif ($resultType === 'cve_vendors' && empty($results)): ?>
                <div class="card">
                    <p style="color: #6b7280; text-align: center; padding: 20px;"><?php echo e(t('fourth-party-risk.no_cve_results_prefix')); ?> &ldquo;<?php echo e($searchQuery); ?>&rdquo;. <?php echo preg_match('/^CVE-/i', $searchQuery) ? e(t('fourth-party-risk.no_cve_results_cve_msg')) : e(t('fourth-party-risk.no_cve_results_general_msg')); ?></p>
                </div>
                <?php endif; ?>
