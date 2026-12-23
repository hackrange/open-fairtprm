<?php /*
   vendor-srs-details.php: Shodan security signals by category, with waivers and exclusions. Included in place; runs
   in the page's scope.
*/ ?>
            <div class="card" id="shodan-signals">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <h3 style="margin: 0;"><?php echo e($shodanName); ?> Security Signals</h3>
                    <div style="display: flex; gap: 8px; align-items: center;">
                        <?php if (!empty($shodanIPs) && !$isStakeholderView): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                            <button type="submit" name="rescan_all_ips"
                                    style="padding: 6px 14px; background: #0891b2; color: white; border: none; border-radius: 6px; font-size: 12px; cursor: pointer;"
                                    data-confirm="Request Shodan to rescan <?php echo count($shodanIPs); ?> IP<?php echo count($shodanIPs) !== 1 ? 's' : ''; ?>? This uses scan credits."
                                    title="Request Shodan to rescan all <?php echo count($shodanIPs); ?> IP(s) — uses scan credits">
                                &#8635; <?php echo e(t('vendor-srs-details.request_rescan')); ?>
                            </button>
                        </form>
                        <?php endif; ?>
                        <button type="button" data-action="exportShodanSignals" style="padding: 6px 14px; background: #6b7280; color: white; border: none; border-radius: 6px; font-size: 12px; cursor: pointer;"><?php echo e(t('vendor-srs-details.export_csv')); ?></button>
                    </div>
                </div>
                <?php foreach ($categoryNames as $catKey => $catLabel):
                    $catFindings = $groupedFindings[$catKey] ?? [];
                    $catPositive = count(array_filter($catFindings, fn($f) => ($f['signal_type'] ?? '') === 'positive'));
                    $catNegative = count(array_filter($catFindings, fn($f) => ($f['signal_type'] ?? '') === 'negative'));
                    // Compute missing positive signals by diffing detected names against defaults
                    $detectedSignals = [];
                    foreach ($catFindings as $f) {
                        $sn = $f['service_name'] ?? '';
                        if (!empty($sn)) $detectedSignals[$sn] = true;
                    }
                    // Mutually exclusive signal groups: if any member is detected, suppress the rest
                    $exclusiveGroups = [
                        ['no_cves', 'low_cve_count'],
                        ['dmarc_reject', 'dmarc_quarantine', 'dmarc_none'],
                    ];
                    $suppressedSignals = [];
                    foreach ($exclusiveGroups as $group) {
                        foreach ($group as $sig) {
                            if (isset($detectedSignals[$sig])) {
                                foreach ($group as $other) {
                                    if ($other !== $sig) $suppressedSignals[$other] = true;
                                }
                                break;
                            }
                        }
                    }
                    $missingSignals = [];
                    $catDefaults = ShodanClient::DEFAULT_SIGNAL_POINTS[$catKey] ?? [];
                    $catLabels = ShodanClient::SIGNAL_LABELS[$catKey] ?? [];
                    foreach ($catDefaults as $sigName => $sigPts) {
                        if ($sigPts > 0 && !isset($detectedSignals[$sigName]) && !isset($suppressedSignals[$sigName])) {
                            $missingSignals[$sigName] = $catLabels[$sigName] ?? ucwords(str_replace('_', ' ', $sigName));
                        }
                    }
                    $catMissingCount = count($missingSignals);
                    // Collect unique subdomains in this category (including from proof data)
                    $catSubdomains = [];
                    foreach ($catFindings as $f) {
                        $sub = $f['subdomain'] ?? '';
                        if (!empty($sub)) $catSubdomains[] = $sub;
                        $pj = $f['proof'] ?? null;
                        $pd = $pj ? (is_array($pj) ? $pj : json_decode($pj, true)) : null;
                        if (!empty($pd['Observed Subdomains'])) {
                            foreach (explode(', ', $pd['Observed Subdomains']) as $ps) {
                                $ps = trim($ps);
                                if (!empty($ps)) $catSubdomains[] = $ps;
                            }
                        }
                    }
                    $catSubdomains = array_values(array_unique($catSubdomains));
                ?>
                <div id="cat_section_<?php echo $catKey; ?>" style="margin-bottom: 15px;">
                    <div style="display: flex; align-items: center; gap: 8px; padding: 8px 10px; background: #f8f9fa; border-radius: 6px 6px 0 0; border-bottom: 2px solid #e5e7eb; flex-wrap: wrap;">
                        <strong style="font-size: 13px; color: #333;"><?php echo e($catLabel); ?></strong>
                        <?php if ($catPositive > 0): ?>
                        <span style="background: #dcfce7; color: #166534; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600;"><?php echo $catPositive; ?> positive</span>
                        <?php endif; ?>
                        <?php if ($catNegative > 0): ?>
                        <span style="background: #fef2f2; color: #991b1b; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600;"><?php echo $catNegative; ?> negative</span>
                        <?php endif; ?>
                        <?php if ($catMissingCount > 0): ?>
                        <span style="background: #f3f4f6; color: #6b7280; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600;"><?php echo $catMissingCount; ?> not detected</span>
                        <?php endif; ?>
                        <?php if (!empty($catSubdomains)): ?>
                        <span style="margin-left: auto; font-size: 10px; color: #6b7280; cursor: pointer; text-decoration: underline;" data-action="toggleCatSubdomains" data-arg="<?php echo $catKey; ?>" title="Show subdomains in this category"><?php echo count($catSubdomains); ?> subdomain<?php echo count($catSubdomains) !== 1 ? 's' : ''; ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($catSubdomains)): ?>
                    <div id="catSubs_<?php echo $catKey; ?>" style="display: none; padding: 6px 10px; background: #f0f4ff; border-bottom: 1px solid #e5e7eb; font-size: 11px;">
                        <span style="color: #6b7280; font-weight: 600;"><?php echo e(t('vendor-srs-details.subdomains_label')); ?></span>
                        <span style="font-family: monospace; color: #333;"><?php echo e(implode(', ', $catSubdomains)); ?></span>
                    </div>
                    <?php endif; ?>
                    <table style="font-size: 12px;">
                        <thead>
                            <tr>
                                <th style="width: 70px;"><?php echo e(t('vendor-srs-details.col_signal')); ?></th>
                                <th><?php echo e(t('vendor-srs-details.col_finding')); ?></th>
                                <th style="width: 60px;"><?php echo e(t('vendor-srs-details.col_points')); ?></th>
                                <th style="width: 80px;"><?php echo e(t('vendor-srs-details.col_confidence')); ?></th>
                                <th style="width: 100px;"><?php echo e(t('vendor-srs-details.col_ip')); ?></th>
                                <th style="width: 130px;"><?php echo e(t('vendor-srs-details.col_subdomain')); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($catFindings as $fIdx => $finding):
                                $isPositive = ($finding['signal_type'] ?? '') === 'positive';
                                $pointsVal = intval($finding['points'] ?? 0);
                                $proofJson = $finding['proof'] ?? null;
                                $proofData = null;
                                if ($proofJson) {
                                    $proofData = is_array($proofJson) ? $proofJson : json_decode($proofJson, true);
                                }
                                $hasProof = !empty($proofData) && is_array($proofData);
                                $proofId = $catKey . '_' . $fIdx;
                                $signalName = $finding['service_name'] ?? '';
                                $findingSubdomain = $finding['subdomain'] ?? '';
                                $waiverKey = $signalName . ':' . $findingSubdomain;
                                $isWaived = isset($shodanWaiverLookup[$waiverKey]);
                                $waiverInfo = $isWaived ? $shodanWaiverLookup[$waiverKey] : null;
                                $canExpand = $hasProof || (!$isPositive && !empty($signalName) && !empty($findingSubdomain));
                            ?>
                            <tr style="background: <?php echo $isWaived ? '#f9fafb' : ($isPositive ? '#fafff7' : '#fffafa'); ?>; <?php echo $canExpand ? 'cursor: pointer;' : ''; ?> <?php echo $isWaived ? 'opacity: 0.6;' : ''; ?>" <?php if ($canExpand): ?>data-action="toggleProof" data-arg="<?php echo $proofId; ?>" title="Click to view details"<?php endif; ?>>
                                <td>
                                    <?php if ($isWaived): ?>
                                    <span style="background: #e0e7ff; color: #3730a3; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600;">W</span>
                                    <?php elseif ($isPositive): ?>
                                    <span style="background: #dcfce7; color: #166534; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600;">+</span>
                                    <?php else: ?>
                                    <span style="background: #fef2f2; color: #991b1b; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($isWaived): ?><span style="text-decoration: line-through;"><?php endif; ?>
                                    <?php echo linkifyCves($finding['description'] ?? ''); ?>
                                    <?php if ($isWaived): ?></span>
                                    <span style="background: #e0e7ff; color: #3730a3; padding: 1px 6px; border-radius: 8px; font-size: 9px; font-weight: 600; margin-left: 4px;">WAIVED</span>
                                    <?php endif; ?>
                                    <?php if ($canExpand): ?>
                                    <span style="color: #9ca3af; font-size: 10px; margin-left: 4px;" id="proofArrow_<?php echo $proofId; ?>">&#9654;</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center; font-weight: 600; color: <?php echo $isWaived ? '#9ca3af' : ($isPositive ? '#166534' : '#991b1b'); ?>;">
                                    <?php echo $isWaived ? '<s>' . (($pointsVal > 0 ? '+' : '') . $pointsVal) . '</s>' : (($pointsVal > 0 ? '+' : '') . $pointsVal); ?>
                                </td>
                                <td>
                                    <?php
                                    $conf = $finding['confidence'] ?? 'high';
                                    $confColors = ['high' => '#166534', 'medium' => '#92400e', 'low' => '#6b7280'];
                                    $confBg = ['high' => '#dcfce7', 'medium' => '#fef3c7', 'low' => '#f3f4f6'];
                                    ?>
                                    <span style="background: <?php echo $confBg[$conf] ?? '#f3f4f6'; ?>; color: <?php echo $confColors[$conf] ?? '#6b7280'; ?>; padding: 2px 6px; border-radius: 8px; font-size: 10px; font-weight: 500;"><?php echo e(ucfirst($conf)); ?></span>
                                </td>
                                <td style="font-family: monospace; font-size: 11px; color: #666;">
                                    <?php echo e($finding['ip_address'] ?? '-'); ?>
                                </td>
                                <td style="font-family: monospace; font-size: 11px; color: #666;">
                                    <?php
                                    $adoptionText = ($isPositive && $proofData && isset($proofData['Adoption'])) ? $proofData['Adoption'] : null;
                                    echo e($adoptionText ?? $finding['subdomain'] ?? '-');
                                    ?>
                                    <?php if (!empty($findingSubdomain) && !$isPositive && !$isWaived && !$isStakeholderView): ?>
                                    <form method="POST" style="display: inline;" data-stop-propagation>
                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                        <input type="hidden" name="exclude_subdomain" value="<?php echo e($findingSubdomain); ?>">
                                        <button type="submit" style="padding: 1px 5px; background: #ef4444; color: white; border: none; border-radius: 3px; font-size: 9px; cursor: pointer; vertical-align: middle; margin-left: 2px;" data-confirm="Exclude '<?php echo e($findingSubdomain); ?>' from all future Shodan scans? This is a global setting." title="Add to excluded domains list">&#10005;</button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php if ($canExpand): ?>
                            <tr id="proof_<?php echo $proofId; ?>" style="display: none;">
                                <td colspan="6" style="padding: 0;">
                                    <div style="margin: 0 12px 8px 32px; padding: 10px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 11px;">
                                        <?php if ($hasProof): ?>
                                        <div style="font-weight: 600; color: #475569; margin-bottom: 6px; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px;"><?php echo e(t('vendor-srs-details.evidence_from')); ?> <?php echo e($shodanName); ?></div>
                                        <table style="width: 100%; font-size: 11px; border-collapse: collapse; margin: 0;">
                                            <?php foreach ($proofData as $proofLabel => $proofValue): ?>
                                            <tr>
                                                <td style="padding: 3px 10px 3px 0; color: #64748b; font-weight: 600; white-space: nowrap; vertical-align: top; width: 1%; border: none;"><?php echo e($proofLabel); ?></td>
                                                <td style="padding: 3px 0; font-family: monospace; color: #1e293b; word-break: break-all; border: none;"><?php echo linkifyCves($proofValue); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </table>
                                        <?php endif; ?>
                                        <?php
                                        // Per-signal host breakdown: which scanned hosts carry this
                                        // negative signal, and which were scanned but do NOT. Only
                                        // meaningful for host-specific signals (those tied to a
                                        // subdomain); host-agnostic ones (e.g. DNS-level SPF/DMARC)
                                        // are skipped.
                                        $withHosts = [];
                                        if (!empty($findingSubdomain)) { $withHosts[$findingSubdomain] = true; }
                                        if ($hasProof && !empty($proofData['Observed Subdomains'])) {
                                            foreach (explode(', ', $proofData['Observed Subdomains']) as $ps) {
                                                $ps = trim($ps);
                                                if ($ps !== '') { $withHosts[$ps] = true; }
                                            }
                                        }
                                        $withHosts = array_keys($withHosts);
                                        $withoutHosts = array_values(array_diff($allScannedHosts, $withHosts));
                                        if (!$isPositive && !empty($withHosts)):
                                        ?>
                                        <div style="margin-top: <?php echo $hasProof ? '10px; padding-top: 8px; border-top: 1px solid #e2e8f0' : '0'; ?>;">
                                            <div style="margin-bottom: 6px;">
                                                <span style="font-weight: 600; color: #991b1b; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px;">Hosts with this signal (<?php echo count($withHosts); ?>)</span>
                                                <div style="margin-top: 4px; display: flex; flex-wrap: wrap; gap: 4px;">
                                                    <?php foreach ($withHosts as $wh): ?>
                                                    <span style="background: #fef2f2; color: #991b1b; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-family: monospace;"><?php echo e($wh); ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                            <div>
                                                <span style="font-weight: 600; color: #166534; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px;">Hosts scanned without this signal (<?php echo count($withoutHosts); ?>)</span>
                                                <?php if (!empty($withoutHosts)): ?>
                                                <div style="margin-top: 4px; display: flex; flex-wrap: wrap; gap: 4px; max-height: 96px; overflow-y: auto;">
                                                    <?php foreach ($withoutHosts as $woh): ?>
                                                    <span style="background: #dcfce7; color: #166534; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-family: monospace;"><?php echo e($woh); ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                                <?php else: ?>
                                                <div style="margin-top: 4px; font-size: 10px; color: #9ca3af; font-style: italic;">All scanned hosts carry this signal.</div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        <?php
                                        // Show rescan button if we have a valid IP address
                                        $findingIp = $finding['ip_address'] ?? '';
                                        if (!empty($findingIp) && filter_var($findingIp, FILTER_VALIDATE_IP) && !$isStakeholderView):
                                        ?>
                                        <div style="margin-top: <?php echo $hasProof ? '10px; padding-top: 8px; border-top: 1px solid #e2e8f0' : '0'; ?>;">
                                            <form method="POST" data-stop-propagation style="display: inline;">
                                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                                <input type="hidden" name="rescan_ip" value="<?php echo e($findingIp); ?>">
                                                <button type="submit" style="padding: 4px 10px; background: #0891b2; color: white; border: none; border-radius: 4px; font-size: 11px; font-weight: 500; cursor: pointer;" data-confirm="Request Shodan to rescan <?php echo e($findingIp); ?>? This uses scan credits." title="Request fresh scan from Shodan">
                                                    &#8635; <?php echo e(t('vendor-srs-details.request_rescan')); ?>
                                                </button>
                                                <span style="font-size: 10px; color: #6b7280; margin-left: 6px;"><?php echo e(t('vendor-srs-details.stale_data_note')); ?></span>
                                            </form>
                                        </div>
                                        <?php endif; ?>
                                        <?php if ($isWaived): ?>
                                        <div style="margin-top: <?php echo $hasProof ? '10px; padding-top: 8px; border-top: 1px solid #e2e8f0' : '0'; ?>;">
                                            <div style="font-weight: 600; color: #3730a3; margin-bottom: 4px; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px;"><?php echo e(t('vendor-srs-details.waiver_information')); ?></div>
                                            <div style="font-size: 11px; color: #555;">
                                                <strong><?php echo e(t('vendor-srs-details.reason_label')); ?></strong> <?php echo e($waiverInfo['reason'] ?? 'No reason provided'); ?><br>
                                                <strong><?php echo e(t('vendor-srs-details.waived_by_label')); ?></strong> <?php echo e($waiverInfo['waived_by'] ?? 'Unknown'); ?> on <?php echo e(date('M j, Y', strtotime($waiverInfo['created_at'] ?? 'now'))); ?>
                                            </div>
                                            <?php if (!$isStakeholderView): ?>
                                            <form method="POST" style="display: inline; margin-top: 6px;" data-stop-propagation class="scroll-preserve-form">
                                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                                <input type="hidden" name="waiver_id" value="<?php echo intval($waiverInfo['id']); ?>">
                                                <input type="hidden" name="_scroll" value="0">
                                                <button type="submit" name="unwaive_risk" style="margin-top: 6px; padding: 3px 10px; background: #dc2626; color: white; border: none; border-radius: 4px; font-size: 11px; cursor: pointer;" data-confirm="Remove this waiver? The finding will be included in future scoring."><?php echo e(t('vendor-srs-details.remove_waiver')); ?></button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                        <?php elseif (!$isPositive && !empty($signalName) && !empty($findingSubdomain) && !$isStakeholderView): ?>
                                        <div style="margin-top: <?php echo $hasProof ? '10px; padding-top: 8px; border-top: 1px solid #e2e8f0' : '0'; ?>;">
                                            <form method="POST" data-stop-propagation id="waiveForm_<?php echo $proofId; ?>" class="scroll-preserve-form">
                                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                                <input type="hidden" name="waive_signal" value="<?php echo e($signalName); ?>">
                                                <input type="hidden" name="waive_category" value="<?php echo e($finding['category'] ?? ''); ?>">
                                                <input type="hidden" name="waive_subdomain" value="<?php echo e($findingSubdomain); ?>">
                                                <input type="hidden" name="waive_label" value="<?php echo e($finding['description'] ?? ''); ?>">
                                                <input type="hidden" name="_scroll" value="0">
                                                <div style="display: flex; align-items: flex-end; gap: 8px; flex-wrap: wrap;">
                                                    <div style="flex: 1; min-width: 200px;">
                                                        <label style="font-size: 10px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;"><?php echo e(t('vendor-srs-details.justification_for_waiver')); ?></label>
                                                        <input type="text" name="waive_reason" required placeholder="<?php echo e(t('vendor-srs-details.waiver_placeholder')); ?>" style="width: 100%; padding: 5px 8px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 12px; margin-top: 2px;">
                                                    </div>
                                                    <button type="submit" name="waive_risk" style="padding: 5px 12px; background: #4f46e5; color: white; border: none; border-radius: 4px; font-size: 11px; font-weight: 600; cursor: pointer; white-space: nowrap;" title="Waive this risk for <?php echo e($findingSubdomain); ?> only"><?php echo e(t('vendor-srs-details.waive_risk')); ?></button>
                                                </div>
                                                <div style="font-size: 10px; color: #9ca3af; margin-top: 4px;">This waiver applies only to <strong><?php echo e($findingSubdomain); ?></strong>. The finding will be excluded from future scoring for this subdomain.</div>
                                            </form>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                            <?php endforeach; ?>
                            <?php foreach ($missingSignals as $mSigName => $mSigLabel): ?>
                            <tr style="opacity: 0.55; background: #fafafa;">
                                <td>
                                    <span style="background: #f3f4f6; color: #9ca3af; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600;">?</span>
                                </td>
                                <td style="font-style: italic; color: #9ca3af;">
                                    <?php echo e($mSigLabel); ?> &mdash; Not Detected
                                </td>
                                <td style="text-align: center; color: #d1d5db;">&mdash;</td>
                                <td style="color: #d1d5db;">&mdash;</td>
                                <td style="color: #d1d5db;">&mdash;</td>
                                <td style="color: #d1d5db;">&mdash;</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endforeach; ?>
            </div>
            <script nonce="<?php echo cspNonce(); ?>">
            function scrollToCategory(catKey) {
                const el = document.getElementById('cat_section_' + catKey);
                if (!el) return;
                el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                el.style.transition = 'background 0.3s';
                el.style.background = '#fef9c3';
                setTimeout(function() { el.style.background = ''; }, 1200);
            }
            function toggleCatSubdomains(catKey) {
                const el = document.getElementById('catSubs_' + catKey);
                if (el) el.style.display = el.style.display === 'none' ? '' : 'none';
            }
            function toggleProof(proofId) {
                const row = document.getElementById('proof_' + proofId);
                const arrow = document.getElementById('proofArrow_' + proofId);
                if (row) {
                    const showing = row.style.display === 'none';
                    row.style.display = showing ? '' : 'none';
                    if (arrow) arrow.innerHTML = showing ? '&#9660;' : '&#9654;';
                }
            }
            function exportShodanSignals() {
                const allFindings = <?php
                    // Filter out waived findings from export
                    $exportFindings = array_filter($shodanFindings, function($f) use ($shodanWaiverLookup) {
                        $sig = $f['service_name'] ?? '';
                        $sub = $f['subdomain'] ?? '';
                        if (!empty($sig) && !empty($sub) && isset($shodanWaiverLookup[$sig . ':' . $sub])) {
                            return false;
                        }
                        return true;
                    });
                    echo json_encode(array_values(array_map(function($f) {
                    $proofStr = '';
                    if (!empty($f['proof'])) {
                        $p = is_array($f['proof']) ? $f['proof'] : json_decode($f['proof'], true);
                        if (is_array($p)) {
                            $parts = [];
                            foreach ($p as $k => $v) { $parts[] = $k . ': ' . $v; }
                            $proofStr = implode(' | ', $parts);
                        }
                    }
                    return [
                        'category' => $f['category'] ?? '',
                        'finding_type' => $f['finding_type'] ?? '',
                        'signal_type' => $f['signal_type'] ?? '',
                        'description' => $f['description'] ?? '',
                        'points' => $f['points'] ?? '',
                        'confidence' => $f['confidence'] ?? '',
                        'ip_address' => $f['ip_address'] ?? '',
                        'subdomain' => $f['subdomain'] ?? '',
                        'port' => $f['port'] ?? '',
                        'protocol' => $f['protocol'] ?? '',
                        'service_name' => $f['service_name'] ?? '',
                        'cve_id' => $f['cve_id'] ?? '',
                        'cvss_score' => $f['cvss_score'] ?? '',
                        'severity' => $f['severity'] ?? '',
                        'proof' => $proofStr,
                    ];
                }, $exportFindings))); ?>;

                const headers = ['Category','Finding Type','Signal','Description','Points','Confidence','IP Address','Subdomain','Port','Protocol','Service','CVE','CVSS','Severity','Proof'];
                const csvRows = [headers.join(',')];
                allFindings.forEach(f => {
                    csvRows.push([
                        f.category, f.finding_type, f.signal_type,
                        '"' + (f.description || '').replace(/"/g, '""') + '"',
                        f.points, f.confidence, f.ip_address, f.subdomain,
                        f.port, f.protocol, f.service_name, f.cve_id, f.cvss_score, f.severity,
                        '"' + (f.proof || '').replace(/"/g, '""') + '"'
                    ].join(','));
                });

                const blob = new Blob([csvRows.join('\n')], { type: 'text/csv' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = <?php echo json_encode(preg_replace('/[^a-zA-Z0-9_-]/', '_', $vendor['vendor_name']) . '_security_signals_' . date('Y-m-d') . '.csv'); ?>;
                a.click();
                URL.revokeObjectURL(url);
            }
            </script>
