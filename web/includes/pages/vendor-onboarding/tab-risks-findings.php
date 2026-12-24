<?php // vendor-onboarding: Risks tab: findings, Shodan results and FAIR analyses. ?>

                        <?php if ($vendorRisksCount === 0 && empty($vendorFairAnalyses) && !$latestScore && !$shodanLatestScore): ?>
                            <p style="color: #999; text-align: center; padding: 30px 0;"><?php echo e(t('vendor-onboarding.no_risk_data')); ?> <?php if (($isAdmin || $isCyberTPRM) && !empty($request['vendor_domain']) && ($upguardAvailable || $shodanAvailable)): ?><?php echo e(t('vendor-onboarding.use_score_button')); ?><?php endif; ?></p>
                        <?php else: ?>

                        <?php
                        $sevColors = ['critical' => '#991b1b', 'high' => '#dc2626', 'medium' => '#ea580c', 'low' => '#ca8a04', 'info' => '#6b7280', 'positive' => '#166534', 'negative' => '#991b1b'];
                        $sevBgs = ['critical' => '#fef2f2', 'high' => '#fef2f2', 'medium' => '#fff7ed', 'low' => '#fefce8', 'info' => '#f9fafb', 'positive' => '#dcfce7', 'negative' => '#fef2f2'];
                        $sevBorders = ['critical' => '#fecaca', 'high' => '#fed7aa', 'medium' => '#fde68a', 'low' => '#fef08a', 'info' => '#e5e7eb', 'positive' => '#bbf7d0', 'negative' => '#fecaca'];
                        // The names used under "Category Scores"
                        $scanCategoryNames = [];
                        foreach (['tls_crypto', 'network_security', 'app_hardening', 'vuln_exposure', 'email_security'] as $c) {
                            $scanCategoryNames[$c] = t('vendor-onboarding.cat_' . $c);
                        }
                        $srsDetailUrl = 'vendor-srs-details.php?id=' . $requestId;
                        ?>

                        <!-- Summary Bar -->
                        <?php if (!empty($vendorSrsRisks) || !empty($vendorShodanFindings)): ?>
                        <div style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap;">
                            <?php if (!empty($vendorSrsRisks)): ?>
                            <div style="flex: 1; min-width: 240px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 10px 14px;">
                                <div style="font-size: 11px; font-weight: 600; color: #6b7280; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;"><?php echo e($upguardDisplayName); ?> <?php echo e(t('vendor-onboarding.risks_suffix')); ?></div>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <?php foreach ($vendorSrsRisks as $risk):
                                        $sev = strtolower($risk['severity']);
                                        $sc = $sevColors[$sev] ?? '#6b7280';
                                        $sb = $sevBgs[$sev] ?? '#f9fafb';
                                        $sbr = $sevBorders[$sev] ?? '#e5e7eb';
                                    ?>
                                    <button type="button" data-filter-severity="<?php echo e($sev); ?>" data-filter-table="srsRiskTable" style="cursor: pointer; display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; background: <?php echo $sb; ?>; border: 1px solid <?php echo $sbr; ?>; border-radius: 12px; font-size: 12px; color: <?php echo $sc; ?>; font-weight: 500; transition: opacity 0.15s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                                        <span style="font-weight: 700;"><?php echo $risk['count']; ?></span>
                                        <?php echo ucfirst($sev); ?>
                                    </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($vendorShodanFindings)): ?>
                            <div style="flex: 1; min-width: 240px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 10px 14px;">
                                <div style="font-size: 11px; font-weight: 600; color: #6b7280; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;"><?php echo e($shodanDisplayName); ?> <?php echo e(t('vendor-onboarding.findings_suffix')); ?></div>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <?php foreach ($vendorShodanFindings as $finding):
                                        $sev = strtolower($finding['severity'] ?? '');
                                        $sc = $sevColors[$sev] ?? '#6b7280';
                                        $sb = $sevBgs[$sev] ?? '#f9fafb';
                                        $sbr = $sevBorders[$sev] ?? '#e5e7eb';
                                    ?>
                                    <button type="button" data-filter-severity="<?php echo e($sev); ?>" data-filter-table="shodanFindingTable" style="cursor: pointer; display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; background: <?php echo $sb; ?>; border: 1px solid <?php echo $sbr; ?>; border-radius: 12px; font-size: 12px; color: <?php echo $sc; ?>; font-weight: 500; transition: opacity 0.15s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                                        <span style="font-weight: 700;"><?php echo $finding['count']; ?></span>
                                        <?php echo ucfirst($sev); ?>
                                    </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($vendorSrsRisks)): ?>
                        <!-- SRS Risks -->
                        <details id="srsRiskDetails" style="margin-bottom: 20px; border: 1px solid #e5e7eb; border-radius: 8px;">
                            <summary style="padding: 12px 16px; cursor: pointer; list-style: none; display: flex; justify-content: space-between; align-items: center; background: #f9fafb; border-radius: 8px; user-select: none;">
                                <h4 style="margin: 0; font-size: 15px; font-weight: 600; color: #333;"><?php echo e($upguardDisplayName); ?> <?php echo e(t('vendor-onboarding.risks_suffix')); ?></h4>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <a href="vendor-srs-details.php?id=<?php echo $requestId; ?>" style="color: var(--theme-header-color); text-decoration: none; font-size: 13px;" data-stop-propagation><?php echo t('vendor-onboarding.view_details_link'); ?></a>
                                    <span style="font-size: 10px; color: #9ca3af; transition: transform 0.2s;" class="details-arrow">&#9654;</span>
                                </div>
                            </summary>
                            <div style="padding: 16px;">
                                <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 15px;">
                                    <?php foreach ($vendorSrsRisks as $risk):
                                        $sev = strtolower($risk['severity']);
                                    ?>
                                    <div data-filter-severity="<?php echo e($sev); ?>" data-filter-table="srsRiskTable" style="background: <?php echo $sevBgs[$sev] ?? '#f9fafb'; ?>; border: 1px solid <?php echo $sevColors[$sev] ?? '#ddd'; ?>33; border-radius: 8px; padding: 12px 18px; text-align: center; min-width: 90px; cursor: pointer; transition: opacity 0.15s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                                        <div style="font-size: 22px; font-weight: 700; color: <?php echo $sevColors[$sev] ?? '#333'; ?>;"><?php echo $risk['count']; ?></div>
                                        <div style="font-size: 11px; color: <?php echo $sevColors[$sev] ?? '#666'; ?>; font-weight: 500; text-transform: uppercase;"><?php echo e(ucfirst($sev)); ?></div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php if (!empty($vendorSrsRiskDetails)): ?>
                                <table id="srsRiskTable" style="width: 100%; border-collapse: collapse; font-size: 13px;">
                                    <thead>
                                        <tr style="background: #f9fafb; border-bottom: 2px solid #e5e7eb;">
                                            <th style="padding: 8px 12px; text-align: left; font-weight: 600; color: #374151;"><?php echo e(t('vendor-onboarding.th_severity')); ?></th>
                                            <th style="padding: 8px 12px; text-align: left; font-weight: 600; color: #374151;"><?php echo e(t('vendor-onboarding.risk_suffix')); ?></th>
                                            <th style="padding: 8px 12px; text-align: left; font-weight: 600; color: #374151;"><?php echo e(t('vendor-onboarding.grip_category')); ?></th>
                                            <th style="padding: 8px 12px; text-align: left; font-weight: 600; color: #374151;"><?php echo e(t('vendor-onboarding.th_first_seen')); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($vendorSrsRiskDetails as $rd):
                                            $rdSev = strtolower($rd['severity'] ?? 'info');
                                        ?>
                                        <tr data-severity="<?php echo e($rdSev); ?>" style="border-bottom: 1px solid #f3f4f6;">
                                            <td style="padding: 8px 12px;">
                                                <span style="display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600; text-transform: uppercase; background: <?php echo $sevBgs[$rdSev] ?? '#f9fafb'; ?>; color: <?php echo $sevColors[$rdSev] ?? '#666'; ?>;"><?php echo e(ucfirst($rdSev)); ?></span>
                                            </td>
                                            <td style="padding: 8px 12px; color: #333;">
                                                <?php echo e($rd['risk_name'] ?: t('vendor-onboarding.unknown')); ?>
                                                <?php if (!empty($rd['description'])): ?>
                                                    <div style="font-size: 11px; color: #999; margin-top: 2px; max-width: 400px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?php echo e($rd['description']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding: 8px 12px; color: #666;"><?php echo e($rd['risk_category'] ?: '-'); ?></td>
                                            <td style="padding: 8px 12px; color: #999;"><?php echo $rd['first_seen'] ? date('M j, Y', strtotime($rd['first_seen'])) : '-'; ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <?php endif; ?>
                            </div>
                        </details>
                        <?php endif; ?>

                        <?php if (!empty($vendorShodanFindings)): ?>
                        <!-- Shodan Findings -->
                        <details id="shodanFindingDetails" style="margin-bottom: 20px; border: 1px solid #e5e7eb; border-radius: 8px;">
                            <summary style="padding: 12px 16px; cursor: pointer; list-style: none; display: flex; justify-content: space-between; align-items: center; background: #f9fafb; border-radius: 8px; user-select: none;">
                                <h4 style="margin: 0; font-size: 15px; font-weight: 600; color: #333;"><?php echo e($shodanDisplayName); ?> <?php echo e(t('vendor-onboarding.findings_suffix')); ?></h4>
                                <span style="font-size: 10px; color: #9ca3af; transition: transform 0.2s;" class="details-arrow">&#9654;</span>
                            </summary>
                            <div style="padding: 16px;">
                                <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 15px;">
                                    <?php foreach ($vendorShodanFindings as $finding):
                                        $sev = strtolower($finding['severity'] ?? '');
                                    ?>
                                    <div data-filter-severity="<?php echo e($sev); ?>" data-filter-table="shodanFindingTable" style="background: <?php echo $sevBgs[$sev] ?? '#f9fafb'; ?>; border: 1px solid <?php echo $sevColors[$sev] ?? '#ddd'; ?>33; border-radius: 8px; padding: 12px 18px; text-align: center; min-width: 90px; cursor: pointer; transition: opacity 0.15s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                                        <div style="font-size: 22px; font-weight: 700; color: <?php echo $sevColors[$sev] ?? '#333'; ?>;"><?php echo $finding['count']; ?></div>
                                        <div style="font-size: 11px; color: <?php echo $sevColors[$sev] ?? '#666'; ?>; font-weight: 500; text-transform: uppercase;"><?php echo e(ucfirst($sev)); ?></div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php if (!empty($vendorShodanFindingDetails)): ?>
                                <table id="shodanFindingTable" style="width: 100%; border-collapse: collapse; font-size: 13px;">
                                    <thead>
                                        <tr style="background: #f9fafb; border-bottom: 2px solid #e5e7eb;">
                                            <th style="padding: 8px 12px; text-align: left; font-weight: 600; color: #374151;"><?php echo e(t('vendor-onboarding.th_severity')); ?></th>
                                            <th style="padding: 8px 12px; text-align: left; font-weight: 600; color: #374151;"><?php echo e(t('vendor-onboarding.th_finding')); ?></th>
                                            <th style="padding: 8px 12px; text-align: left; font-weight: 600; color: #374151;"><?php echo e(t('vendor-onboarding.grip_category')); ?></th>
                                            <th style="padding: 8px 12px; text-align: left; font-weight: 600; color: #374151;"><?php echo e(t('vendor-onboarding.th_target')); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($vendorShodanFindingDetails as $fd):
                                            $fdSev = strtolower($fd['severity'] ?? 'info');
                                            $fdTarget = '';
                                            if (!empty($fd['subdomain'])) $fdTarget = $fd['subdomain'];
                                            if (!empty($fd['ip_address'])) $fdTarget .= ($fdTarget ? ' / ' : '') . $fd['ip_address'];
                                            if (!empty($fd['port'])) $fdTarget .= ':' . $fd['port'];
                                        ?>
                                        <tr data-severity="<?php echo e($fdSev); ?>" style="border-bottom: 1px solid #f3f4f6;">
                                            <td style="padding: 8px 12px;">
                                                <span style="display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600; text-transform: uppercase; background: <?php echo $sevBgs[$fdSev] ?? '#f9fafb'; ?>; color: <?php echo $sevColors[$fdSev] ?? '#666'; ?>;"><?php echo e(ucfirst($fdSev)); ?></span>
                                            </td>
                                            <td style="padding: 8px 12px; color: #333;">
                                                <?php
                                                    // CVE rows were stored with the severity word as their description
                                                    $fdText = trim((string)$fd['description']);
                                                    if (strtolower($fdText) === $fdSev) $fdText = '';
                                                    echo e($fdText !== '' ? $fdText : (!empty($fd['cve_id']) ? t('vendor-onboarding.finding_known_vulnerability') : ucwords(str_replace('_', ' ', $fd['finding_type']))));
                                                ?>
                                                <?php if (!empty($fd['cve_id'])): ?>
                                                    <a href="https://nvd.nist.gov/vuln/detail/<?php echo e(strtolower($fd['cve_id'])); ?>" target="_blank" rel="noopener noreferrer" style="font-size: 11px; color: #dc2626; font-weight: 500; margin-left: 4px; text-decoration: none; border-bottom: 1px dashed #dc2626;"><?php echo e($fd['cve_id']); ?><?php echo $fd['cvss_score'] ? ' (' . $fd['cvss_score'] . ')' : ''; ?></a>
                                                <?php endif; ?>
                                                <?php if (!empty($fd['service_name'])): ?>
                                                    <div style="font-size: 11px; color: #999; margin-top: 2px;"><?php echo e(t('vendor-onboarding.service_prefix')); ?> <?php echo e($fd['service_name']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding: 8px 12px; color: #666;"><?php $fdCat = (string)($fd['category'] ?: $fd['finding_type']); echo e($scanCategoryNames[$fdCat] ?? ucwords(str_replace('_', ' ', $fdCat))); ?></td>
                                            <td style="padding: 8px 12px; color: #999; font-size: 12px;"><?php echo e($fdTarget ?: '-'); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <?php endif; ?>
                            </div>
                        </details>
                        <?php endif; ?>

                        <?php if (!empty($vendorFairAnalyses)): ?>
                        <!-- FAIR Analyses -->
                        <div>
                            <h4 style="margin: 0 0 12px 0; font-size: 15px; font-weight: 600; color: #333;"><?php echo e(t('vendor-onboarding.fair_analyses_heading')); ?></h4>
                            <div style="display: flex; flex-direction: column; gap: 8px;">
                                <?php foreach ($vendorFairAnalyses as $fair):
                                    $fairStatusStyle = $fair['status'] === 'completed' ? 'background: #dcfce7; color: #166534' : 'background: #fef3c7; color: #92400e';
                                ?>
                                <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; background: #f9fafb; border-radius: 8px; border: 1px solid #e5e7eb;">
                                    <div>
                                        <span style="font-weight: 500; color: #333;"><?php echo e($fair['vendor_name'] ?: $fair['vendor_domain']); ?></span>
                                        <span style="padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 500; margin-left: 8px; <?php echo $fairStatusStyle; ?>"><?php echo ucfirst($fair['status']); ?></span>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <span style="font-size: 12px; color: #999;"><?php echo date('M j, Y', strtotime($fair['created_at'])); ?></span>
                                        <a href="view-result.php?id=<?php echo $fair['id']; ?>" style="color: var(--theme-header-color); text-decoration: none; font-size: 13px; font-weight: 500;"><?php echo e(t('vendor-onboarding.btn_view')); ?></a>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php endif; ?>
                    </div>
