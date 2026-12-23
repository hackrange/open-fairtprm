<?php /*
   grc-frameworks.php: Sidebar, header, compliance overview, the requirement tree and editor, and the heatmap.
   Included in place; runs in the page's scope.
*/ ?>
<body>
<div class="page">
    <div class="top-bar">
        <span style="margin-right:auto;font-size:14px;color:#333;"><?php echo e(t('chrome.welcome')); ?> <?php echo e($user['full_name']); ?></span>
        <div class="user-menu">
            <?php if ($isAdmin): ?><a href="admin.php"><?php echo e(t('chrome.admin')); ?></a><?php endif; ?>
            <a href="profile.php"><?php echo e(t('chrome.profile')); ?></a>
            <a href="logout.php"><?php echo e(t('chrome.logout')); ?></a>
        </div>
    </div>

    <div class="main-layout">
        <?php include __DIR__ . '/../../../sidebar_nav.php'; ?>

        <main class="main-content">
            <h1 style="font-size:26px;margin:0 0 6px;color:#333;font-weight:600;"><?php echo e(t('grc_frameworks.heading')); ?></h1>
            <p style="color:#6b7280;margin:0 0 30px;"><?php echo e(t('grc_frameworks.subheading')); ?></p>

            <?php if ($msg): ?>
            <div class="alert alert-<?php echo e($msgType); ?>"><?php echo $msg; ?></div>
            <?php endif; ?>

            <?php if ($selectedFramework): ?>
            <!-- Requirement Tree View -->
            <a href="grc-frameworks.php" class="back-link">&larr; <?php echo e(t('grc_frameworks.back_to_all')); ?></a>
            <h2 class="section-header"><?php echo e($selectedFramework['name']); ?> (<?php echo e($selectedFramework['code']); ?>)</h2>
            <p style="color:#6b7280;font-size:13px;margin:-10px 0 20px;"><?php echo e($selectedFramework['description'] ?? ''); ?></p>

            <?php if (!$readOnly): ?>
            <!-- Add Requirement Form -->
            <details class="grc-form" <?php echo $editReq ? 'open' : ''; ?>>
                <summary style="cursor:pointer;font-weight:500;font-size:14px;color:#333;">
                    <?php echo e($editReq ? t('grc_frameworks.edit_requirement') : t('grc_frameworks.add_requirement')); ?>
                </summary>
                <form method="post" style="margin-top:16px;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="<?php echo $editReq ? 'edit_requirement' : 'add_requirement'; ?>">
                    <?php if ($editReq): ?>
                    <input type="hidden" name="requirement_id" value="<?php echo (int)$editReq['id']; ?>">
                    <?php else: ?>
                    <input type="hidden" name="framework_id" value="<?php echo (int)$selectedFrameworkId; ?>">
                    <?php endif; ?>

                    <div class="form-row">
                        <div>
                            <label for="requirement_ref"><?php echo e(t('grc_frameworks.requirement_reference')); ?></label>
                            <input type="text" id="requirement_ref" name="requirement_ref" value="<?php echo e($editReq['requirement_ref'] ?? ''); ?>" required placeholder="<?php echo e(t('grc_frameworks.ref_placeholder')); ?>">
                        </div>
                        <div>
                            <label for="sort_order"><?php echo e(t('grc_frameworks.sort_order')); ?></label>
                            <input type="number" id="sort_order" name="sort_order" value="<?php echo (int)($editReq['sort_order'] ?? 0); ?>">
                        </div>
                    </div>

                    <label for="title"><?php echo e(t('grc_frameworks.title')); ?></label>
                    <input type="text" id="title" name="title" value="<?php echo e($editReq['title'] ?? ''); ?>" required placeholder="<?php echo e(t('grc_frameworks.title_placeholder')); ?>">

                    <label for="description"><?php echo e(t('grc_frameworks.description')); ?></label>
                    <textarea id="description" name="description" placeholder="<?php echo e(t('grc_frameworks.description_placeholder')); ?>"><?php echo e($editReq['description'] ?? ''); ?></textarea>

                    <?php if (!$editReq): ?>
                    <label for="parent_id"><?php echo e(t('grc_frameworks.parent_requirement')); ?></label>
                    <select id="parent_id" name="parent_id">
                        <option value="">-- <?php echo e(t('grc_frameworks.top_level')); ?> --</option>
                        <?php foreach ($requirements as $r): ?>
                        <option value="<?php echo (int)$r['id']; ?>"><?php echo e($r['requirement_ref']); ?> - <?php echo e($r['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary"><?php echo e($editReq ? t('grc_frameworks.update_requirement') : t('grc_frameworks.add_requirement')); ?></button>
                    <?php if ($editReq): ?>
                    <a href="grc-frameworks.php?framework_id=<?php echo (int)$selectedFrameworkId; ?>" class="btn btn-outline"><?php echo e(t('grc_frameworks.cancel')); ?></a>
                    <?php endif; ?>
                </form>
            </details>
            <?php endif; ?>

            <?php
            // Count requirements missing descriptions
            $missingDescCount = 0;
            foreach ($requirements as $r) {
                if (empty(trim($r['description'] ?? ''))) $missingDescCount++;
            }
            // Check if catalog exists for this framework
            $hasCatalog = false;
            if ($missingDescCount > 0 && $selectedFramework) {
                $catCode = $selectedFramework['generated_from'] ?: $selectedFramework['code'];
                foreach (glob(__DIR__ . '/../../../data/catalog/*.php') as $cf) {
                    $cd = include $cf;
                    if (is_array($cd) && ($cd['code'] ?? '') === $catCode) { $hasCatalog = true; break; }
                }
            }
            ?>

            <!-- Toolbar above requirements table -->
            <?php if (!$readOnly && !empty($requirements) && $missingDescCount > 0): ?>
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;flex-wrap:wrap;">
                <?php if ($hasCatalog): ?>
                <form method="post" style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="action" value="seed_descriptions">
                    <input type="hidden" name="framework_id" value="<?php echo (int)$selectedFrameworkId; ?>">
                    <button type="submit" class="btn btn-sm btn-primary"><?php echo e(t('grc_frameworks.seed_from_catalog')); ?> (<?php echo $missingDescCount; ?> <?php echo e(t('grc_frameworks.missing_suffix')); ?>)</button>
                </form>
                <?php endif; ?>
                <?php if ($aiEnabled): ?>
                <button type="button" class="btn btn-sm" id="btnGetDescriptions"
                    style="background:#f5f3ff;color:#6d28d9;border:1px solid #8b5cf6;"
                    data-framework-id="<?php echo (int)$selectedFrameworkId; ?>">
                    <?php echo e(t('grc_frameworks.seed_from_assistant')); ?> (<?php echo $missingDescCount; ?> <?php echo e(t('grc_frameworks.missing_suffix')); ?>)
                </button>
                <span id="descProgress" style="font-size:12px;color:#6b7280;display:none;"></span>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Requirements Table -->
            <table class="grc-table">
                <thead>
                    <tr>
                        <th style="width:90px;"><?php echo e(t('grc_frameworks.col_reference')); ?></th>
                        <th style="width:22%;"><?php echo e(t('grc_frameworks.col_title')); ?></th>
                        <th><?php echo e(t('grc_frameworks.col_description')); ?></th>
                        <th style="width:70px;"><?php echo e(t('grc_frameworks.col_controls')); ?></th>
                        <th style="width:120px;"><?php echo e(t('grc_frameworks.col_control_refs')); ?></th>
                        <?php if (!$readOnly): ?><th style="width:60px;"><?php echo e(t('grc_frameworks.col_actions')); ?></th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requirements)): ?>
                    <tr><td colspan="<?php echo $readOnly ? 5 : 6; ?>" style="text-align:center;color:#6b7280;padding:30px;"><?php echo e(t('grc_frameworks.no_requirements')); ?></td></tr>
                    <?php else: ?>
                    <?php
                    // Build a depth map for indentation
                    $depthMap = [];
                    foreach ($requirements as $r) {
                        if (empty($r['parent_id'])) {
                            $depthMap[$r['id']] = 0;
                        } else {
                            $depthMap[$r['id']] = isset($depthMap[$r['parent_id']]) ? $depthMap[$r['parent_id']] + 1 : 1;
                        }
                    }
                    ?>
                    <?php foreach ($requirements as $r):
                        $depth = $depthMap[$r['id']] ?? 0;
                        if ($depth > 3) $depth = 3;
                        $controlCount = (int)$r['mapped_controls'];
                        $desc = trim($r['description'] ?? '');
                    ?>
                    <tr class="req-indent-<?php echo $depth; ?>">
                        <td><?php echo e($r['requirement_ref']); ?></td>
                        <td id="title-<?php echo (int)$r['id']; ?>"><?php echo e($r['title']); ?></td>
                        <td id="desc-<?php echo (int)$r['id']; ?>" style="font-size:12px;color:<?php echo $desc !== '' ? '#374151' : '#9ca3af'; ?>;"><?php echo $desc !== '' ? e($desc) : t('grc_frameworks.no_description'); ?></td>
                        <td>
                            <span class="badge-count <?php echo $controlCount > 0 ? 'has-controls' : ''; ?>">
                                <?php echo $controlCount; ?>
                            </span>
                        </td>
                        <td style="font-size:12px;color:#6b7280;"><?php echo e($r['control_refs'] ?? '-'); ?></td>
                        <?php if (!$readOnly): ?>
                        <td>
                            <a href="grc-frameworks.php?framework_id=<?php echo (int)$selectedFrameworkId; ?>&amp;edit_req=<?php echo (int)$r['id']; ?>" class="btn btn-sm btn-outline"><?php echo e(t('grc_frameworks.edit')); ?></a>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php else: ?>
            <?php
            $currentYear = (int)date('Y');
            $filterYear = isset($_GET['year']) ? (int)$_GET['year'] : $currentYear;
            $scopeLookup = [];
            foreach ($scopes as $s) $scopeLookup[$s['id']] = $s;
            $availableYears = [];
            try {
                $yearRows = $db->fetchAll('SELECT DISTINCT compliance_year FROM grc_frameworks ORDER BY compliance_year DESC');
                foreach ($yearRows as $yr) $availableYears[] = (int)$yr['compliance_year'];
            } catch (Exception $e) { $availableYears = [$currentYear]; }
            if (!in_array($currentYear, $availableYears)) array_unshift($availableYears, $currentYear);
            rsort($availableYears);

            // Filter frameworks by year and compute stats
            $yearFrameworks = [];
            $totalPct = 0; $needAttention = 0;
            foreach ($frameworks as $fw) {
                if ((int)($fw['compliance_year'] ?? $currentYear) !== $filterYear) continue;
                $fs = $frameworkStatus[$fw['id']] ?? [];
                $fw['_status'] = $fs;
                $pct = $fs['compliance_percentage'] ?? 0;
                $fw['_pct'] = $pct;
                $totalPct += $pct;
                if ($pct < 100 && !empty($fs['total_requirements'])) $needAttention++;
                $yearFrameworks[] = $fw;
            }
            $avgPct = count($yearFrameworks) > 0 ? round($totalPct / count($yearFrameworks)) : 0;
            $totalReqs = 0;
            foreach ($yearFrameworks as $fw) $totalReqs += ($fw['_status']['total_requirements'] ?? 0);

            // Filter frameworks: only show those with question mappings
            if ($selectedAssessmentId > 0) {
                // Assessment selected: only frameworks with mapped questions in that assessment
                $mappedFwIds = $db->fetchAll(
                    'SELECT DISTINCT qfm.framework_id FROM grc_question_framework_map qfm
                     JOIN grc_assessment_responses r ON r.question_id = qfm.question_id AND r.assessment_id = :aid',
                    [':aid' => $selectedAssessmentId]
                );
            } else {
                // No assessment: only frameworks that have question mappings at all
                $mappedFwIds = $db->fetchAll(
                    'SELECT DISTINCT framework_id FROM grc_question_framework_map'
                );
            }
            $mappedFwIdSet = array_column($mappedFwIds, 'framework_id');
            $yearFrameworks = array_values(array_filter($yearFrameworks, function($fw) use ($mappedFwIdSet) {
                return in_array($fw['id'], $mappedFwIdSet);
            }));
            // The tiles summarize the figures the cards show: question readiness when the assessment has it
            $totalPct = 0; $needAttention = 0;
            foreach ($yearFrameworks as &$fw) {
                if (isset($assessmentCompliance[$fw['code']])) $fw['_pct'] = (int)($assessmentCompliance[$fw['code']]['compliance_pct'] ?? 0);
                $totalPct += $fw['_pct'];
                if ($fw['_pct'] < 100 && !empty($fw['_status']['total_requirements'])) $needAttention++;
            }
            unset($fw);
            $avgPct = count($yearFrameworks) > 0 ? round($totalPct / count($yearFrameworks)) : 0;
            $totalReqs = 0;
            foreach ($yearFrameworks as $fw) $totalReqs += ($fw['_status']['total_requirements'] ?? 0);

            // Group frameworks by scope (only used when no assessment selected)
            $scopeGroups = [];
            $unscopedFrameworks = [];
            if (!$selectedAssessmentId) {
                foreach ($yearFrameworks as $fw) {
                    $sid = (int)($fw['scope_id'] ?? 0);
                    if ($sid > 0 && isset($scopeLookup[$sid])) {
                        $scopeGroups[$sid][] = $fw;
                    } else {
                        $unscopedFrameworks[] = $fw;
                    }
                }
            }
            ?>

            <!-- Summary Stats Bar -->
            <div class="stats-bar">
                <div class="stat-card accent">
                    <div class="stat-value"><?php echo count($yearFrameworks); ?></div>
                    <div class="stat-label"><?php echo e(t('grc_frameworks.stat_frameworks')); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $avgPct; ?>%</div>
                    <div class="stat-label"><?php echo e(t('grc_frameworks.stat_avg_readiness')); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo number_format($totalReqs); ?></div>
                    <div class="stat-label"><?php echo e(t('grc_frameworks.stat_total_requirements')); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $needAttention; ?></div>
                    <div class="stat-label"><?php echo e(t('grc_frameworks.stat_need_attention')); ?></div>
                </div>
                <div style="display:flex;align-items:center;margin-left:auto;">
                    <div class="year-pills">
                        <?php foreach ($availableYears as $yr): ?>
                        <a href="grc-frameworks.php?year=<?php echo $yr; ?>" class="year-pill <?php echo $filterYear === $yr ? 'active' : ''; ?>"><?php echo $yr; ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <?php if (!empty($allAssessments)): ?>
            <div style="margin-bottom:24px;padding:14px 20px;background:#fff;border:1px solid #e5e7eb;border-radius:8px;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <label style="font-size:13px;font-weight:600;color:#374151;white-space:nowrap;"><?php echo e(t('grc_frameworks.assessment_label')); ?></label>
                    <select id="assessmentSelector" style="flex:1;max-width:500px;padding:7px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:13px;">
                        <option value="">-- <?php echo e(t('grc_frameworks.select_assessment')); ?> --</option>
                        <?php foreach ($allAssessments as $aItem): ?>
                        <option value="<?php echo (int)$aItem['id']; ?>" <?php echo $selectedAssessmentId === (int)$aItem['id'] ? 'selected' : ''; ?>>
                            <?php echo e($aItem['assessment_ref'] . ' — ' . $aItem['title'] . ' (' . GRCService::assessmentStatusLabel($aItem['status']) . ')'); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php
                if ($selectedAssessmentId > 0):
                    $selAssessment = $uas->getAssessment($selectedAssessmentId);
                    $selScopeName = '';
                    if ($selAssessment && !empty($selAssessment['scope_id'])) {
                        $selScope = $db->fetchOne('SELECT name FROM grc_scopes WHERE id = :id', [':id' => $selAssessment['scope_id']]);
                        $selScopeName = $selScope ? $selScope['name'] : '';
                    }
                ?>
                <div style="display:flex;align-items:center;gap:20px;margin-top:10px;padding-top:10px;border-top:1px solid #f3f4f6;font-size:12px;color:#6b7280;flex-wrap:wrap;">
                    <?php if ($selScopeName): ?>
                    <span><strong style="color:#374151;"><?php echo e(t('grc_frameworks.scope')); ?></strong> <?php echo e($selScopeName); ?></span>
                    <?php endif; ?>
                    <span><strong style="color:#374151;"><?php echo e(t('grc_frameworks.status')); ?></strong> <?php echo e(GRCService::assessmentStatusLabel($selAssessment['status'] ?? null)); ?></span>
                    <?php if (!empty($selAssessment['lead_auditor_name'])): ?>
                    <span><strong style="color:#374151;"><?php echo e(t('grc_frameworks.lead_auditor')); ?></strong> <?php echo e($selAssessment['lead_auditor_name']); ?></span>
                    <?php endif; ?>
                    <span style="margin-left:auto;color:#4f46e5;font-weight:500;"><?php echo e(t('grc_frameworks.select_framework_hint')); ?></span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if (empty($yearFrameworks)): ?>
            <div style="text-align:center;padding:60px 20px;color:#6b7280;">
                <div style="font-size:48px;opacity:0.3;margin-bottom:12px;">&#9744;</div>
                <p style="font-size:15px;margin:0;"><?php echo e(t('grc_frameworks.no_frameworks_for')); ?> <?php echo (int)$filterYear; ?>.</p>
                <p style="font-size:13px;margin:6px 0 0;opacity:0.7;"><?php echo e(t('grc_frameworks.template_autopopulated')); ?></p>
            </div>
            <?php else: ?>

            <?php
            // Build catalog code lookup so we know which frameworks can be re-populated
            $catalogCodes = [];
            foreach (glob(__DIR__ . '/../../../data/catalog/*.php') as $_catFile) {
                $_catData = include $_catFile;
                if (is_array($_catData) && !empty($_catData['code'])) {
                    $catalogCodes[] = $_catData['code'];
                }
            }

            // Render a framework card (reusable)
            // Using a closure to avoid repeating card HTML
            $renderCard = function($fw) use ($csrfToken, $readOnly, $currentYear, $catalogCodes, $assessmentCompliance, $selectedAssessmentId) {
                $cardLink = $selectedAssessmentId > 0
                    ? 'grc-framework-report.php?framework_id=' . (int)$fw['id'] . '&assessment_id=' . $selectedAssessmentId
                    : 'grc-frameworks.php?framework_id=' . (int)$fw['id'];

                // Use assessment data if available, otherwise fall back to control-based status
                $afc = $assessmentCompliance[$fw['code']] ?? null;
                if ($afc) {
                    $pct = (int)($afc['compliance_pct'] ?? 0);
                    $conforming = (int)($afc['conforming'] ?? 0);
                    $partial = (int)($afc['partial'] ?? 0);
                    $nonConforming = (int)($afc['non_conforming'] ?? 0);
                    $notApplicable = (int)($afc['not_applicable'] ?? 0);
                    $totalMapped = (int)($afc['total_mapped'] ?? 0);
                    $avgMaturity = $afc['avg_maturity'] ?? null;
                    $maturityCount = (int)($afc['maturity_count'] ?? 0);
                } else {
                    $fs = $fw['_status'];
                    $pct = $fw['_pct'];
                    $conforming = $fs['implemented'] ?? 0;
                    $partial = $fs['partial'] ?? 0;
                    $nonConforming = $fs['no_control'] ?? 0;
                    $notApplicable = 0;
                    $totalMapped = $fs['total_requirements'] ?? 0;
                    $avgMaturity = null;
                    $maturityCount = 0;
                }
                $color = $pct >= 80 ? '#059669' : ($pct >= 50 ? '#d97706' : '#dc2626');
                $circumference = 2 * M_PI * 26;
                $dashOffset = $circumference - ($circumference * $pct / 100);
                ?>
                <div class="fw-card">
                    <a href="<?php echo $cardLink; ?>" class="fw-card-link">
                        <div class="fw-card-top">
                            <div class="fw-donut">
                                <svg viewBox="0 0 64 64">
                                    <circle class="donut-track" cx="32" cy="32" r="26"/>
                                    <circle class="donut-fill" cx="32" cy="32" r="26" stroke="<?php echo $color; ?>" stroke-dasharray="<?php echo round($circumference, 2); ?>" stroke-dashoffset="<?php echo round($dashOffset, 2); ?>"/>
                                </svg>
                                <span class="donut-pct"><?php echo $pct; ?>%</span>
                            </div>
                            <div class="fw-card-info">
                                <div class="fw-card-code"><?php echo e($fw['code']); ?> <?php echo e($fw['version'] ?? ''); ?></div>
                                <div class="fw-card-name"><?php echo e($fw['name']); ?></div>
                                <div class="fw-card-measure"><strong><?php echo e(t($afc ? 'grc_frameworks.question_readiness' : 'grc_frameworks.control_readiness')); ?></strong><?php if ($afc): ?><br><?php echo e(t('grc_frameworks.readiness_base', $conforming, $partial, $totalMapped - $notApplicable)); ?><?php endif; ?></div>
                            </div>
                        </div>
                    </a>
                    <?php if ($avgMaturity !== null): ?>
                    <div class="fw-card-maturity">
                        <span class="maturity-label"><?php echo e(t('grc_frameworks.avg_maturity')); ?></span>
                        <?php $mc_fw = getMaturityConfig(); ?>
                        <span class="maturity-value"><?php echo number_format($avgMaturity, 2); ?> / <?php echo number_format($mc_fw['level_count'], 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($totalMapped > 0): ?>
                    <a href="<?php echo $cardLink; ?>" style="text-decoration:none;color:inherit;">
                    <div class="fw-card-metrics">
                        <div class="fw-metric">
                            <div class="fw-metric-val green"><?php echo $conforming; ?></div>
                            <div class="fw-metric-lbl"><?php echo e(t('grc_frameworks.metric_conforming')); ?></div>
                        </div>
                        <div class="fw-metric">
                            <div class="fw-metric-val amber"><?php echo $partial; ?></div>
                            <div class="fw-metric-lbl"><?php echo e(t('grc_frameworks.metric_partial')); ?></div>
                        </div>
                        <div class="fw-metric">
                            <div class="fw-metric-val <?php echo $nonConforming > 0 ? 'red' : 'gray'; ?>"><?php echo $nonConforming; ?></div>
                            <div class="fw-metric-lbl"><?php echo e(t('grc_frameworks.metric_non_conforming')); ?></div>
                        </div>
                        <div class="fw-metric">
                            <div class="fw-metric-val gray"><?php echo $totalMapped; ?></div>
                            <div class="fw-metric-lbl"><?php echo e(t($afc ? 'grc_frameworks.metric_total_mapped' : 'grc_frameworks.stat_total_requirements')); ?></div>
                        </div>
                    </div>
                    </a>
                    <?php else: ?>
                    <div style="padding:14px 22px;border-top:1px solid #f3f4f6;text-align:center;color:#9ca3af;font-size:12px;"><?php echo e(t('grc_frameworks.no_requirements_loaded')); ?></div>
                    <?php endif; ?>
                </div>
            <?php }; // end $renderCard ?>

            <div class="framework-grid">
                <?php foreach ($yearFrameworks as $fw) { $renderCard($fw); } ?>
            </div>

            <?php endif; // end yearFrameworks check ?>

            <!-- Risk Heatmap -->
            <?php if ($heatmapTotal > 0): ?>
            <div class="heatmap-wrapper">
                <h3><?php echo e(t('grc_frameworks.risk_heatmap')); ?></h3>
                <div style="text-align:center;font-size:11px;color:#6b7280;margin-bottom:4px;"><?php echo e(t('grc_frameworks.impact')); ?> &rarr;</div>
                <div class="heatmap">
                    <?php
                    function getHeatColor($l, $i) {
                        $s = $l * $i;
                        if ($s >= 20) return 'hc-darkred';
                        if ($s >= 12) return 'hc-red';
                        if ($s >= 6) return 'hc-orange';
                        if ($s >= 3) return 'hc-yellow';
                        return 'hc-green';
                    }
                    for ($hl = 5; $hl >= 1; $hl--):
                    ?>
                    <div class="heatmap-label"><?php echo $hl; ?></div>
                    <?php for ($hi = 1; $hi <= 5; $hi++): ?>
                    <div class="heatmap-cell <?php echo getHeatColor($hl, $hi); ?>"><?php echo $heatmapData[$hl][$hi] > 0 ? $heatmapData[$hl][$hi] : ''; ?></div>
                    <?php endfor; ?>
                    <?php endfor; ?>
                    <div class="heatmap-label"></div>
                    <?php for ($hi = 1; $hi <= 5; $hi++): ?>
                    <div class="heatmap-label"><?php echo $hi; ?></div>
                    <?php endfor; ?>
                </div>
                <div style="text-align:left;font-size:11px;color:#6b7280;margin-top:4px;"><?php echo e(t('grc_frameworks.likelihood')); ?> &uarr;</div>
            </div>
            <?php endif; ?>

            <?php endif; ?>

        </main>
    </div>
    <!-- Footer -->
    <footer class="section footer-modern bg-gray-13">
        <div class="footer-modern-body">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div class="footer-modern-brand" style="display: flex; align-items: center; gap: 12px;">
                    <?php if (!empty($theme['footer_logo_url'])): ?>
                        <a class="brand" href="index.php">
                            <img src="<?php echo e($theme['footer_logo_url']); ?>" alt="<?php echo e(t('grc_frameworks.footer_logo_alt')); ?>" style="max-height: 45px;">
                        </a>
                    <?php endif; ?>
                    <span style="color: rgba(255,255,255,0.7); font-size: 13px;"><?php echo e(getAppVersion()); ?></span>
                </div>
                <p class="rights" style="margin: 0;">
                    <span><?php $cn = getAppConfig('company_name', ''); if ($cn) echo e($cn) . ' '; ?>&copy;&nbsp;</span>
                    <span class="copyright-year"><?php echo date('Y'); ?></span>
                    <span>.&nbsp;</span>
                    <span><?php echo e(t('grc_frameworks.all_rights_reserved')); ?></span>
                </p>
            </div>
        </div>
    </footer>
</div>

