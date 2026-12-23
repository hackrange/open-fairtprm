<?php
// api/grc-assessment-report.php: Domain score table, framework compliance and category detail pages. Included in place;
// runs in the page's scope.
// ─── PAGE 4: DETAILED DOMAIN SCORES TABLE ────────────────────────────────────

$pdfHtml .= '<div class="page-break"></div>';

// 4 stat boxes at top of page
$pdfHtml .= '<div style="margin-bottom:12pt;">';
$pdfHtml .= '<div class="stat-box"><div class="stat-label">CSF Maturity</div><div class="stat-value" style="color:' . scoreColor($sc) . ';">' . $h($overallScore) . '</div><div class="stat-label">' . $h(scoreTier($sc)) . '</div></div>';
$pdfHtml .= '<div class="stat-box"><div class="stat-label">Compliance</div><div class="stat-value" style="color:#3b82f6;">' . $compliancePct . '%</div><div class="stat-label">Overall Rate</div></div>';
$pdfHtml .= '<div class="stat-box"><div class="stat-label">Questions</div><div class="stat-value" style="color:#374151;">' . $answered . '/' . $totalQuestions . '</div><div class="stat-label">Answered</div></div>';
$pdfHtml .= '<div class="stat-box"><div class="stat-label">Gaps Found</div><div class="stat-value" style="color:' . ($gapCount > 0 ? '#dc3545' : '#059669') . ';">' . $gapCount . '</div><div class="stat-label">Partial or Non-Conforming</div></div>';
$pdfHtml .= '</div>';

$pdfHtml .= '<h2>Security Domain Scores</h2>';
$_mc_dom = getMaturityConfig();
$pdfHtml .= '<p style="font-size:8pt;color:#374151;">The following table shows the maturity score for each of the ' . $domainCount . ' unified security domains, scored on a 1&ndash;' . $_mc_dom['level_count'] . ' maturity scale.</p>';

$pdfHtml .= '<table><thead><tr><th style="width:50pt;">Code</th><th>Domain Name</th><th style="width:45pt;">Score</th><th style="width:100pt;">Tier</th><th style="width:130pt;">Bar</th></tr></thead><tbody>';

if (!empty($domainData)) {
    $sortedDomains2 = $domainData;
    usort($sortedDomains2, function($a, $b) { return strcmp($a['code'], $b['code']); });
    foreach ($sortedDomains2 as $d) {
        $ds = $d['score'];
        $dCode = $d['code'];
        $rowColor = $domainColors[$dCode] ?? scoreColor($ds);
        $barWidth = max(1, ($ds / $_mc_dom['level_count']) * 100);
        $pdfHtml .= '<tr>';
        $pdfHtml .= '<td><span style="display:inline-block;width:6pt;height:6pt;background:' . $rowColor . ';margin-right:3pt;"></span><strong>' . $h($dCode) . '</strong></td>';
        $pdfHtml .= '<td>' . $h($d['name']) . '</td>';
        $pdfHtml .= '<td><span class="score-badge" style="background:' . $rowColor . ';">' . number_format($ds, 1) . '</span></td>';
        $pdfHtml .= '<td style="font-size:7pt;">' . $h(scoreTier($ds)) . '</td>';
        $pdfHtml .= '<td><div class="bar-outer"><div class="bar-inner" style="width:' . $barWidth . '%;background:' . $rowColor . ';"></div></div></td>';
        $pdfHtml .= '</tr>';
    }
} else {
    $pdfHtml .= '<tr><td colspan="5" style="text-align:center;color:#6b7280;">No domain scores calculated yet.</td></tr>';
}

$pdfHtml .= '</tbody></table>';

// ─── PAGE 5: FRAMEWORK COMPLIANCE ───────────────────────────────────────────

$pdfHtml .= '<div class="page-break"></div>';
$pdfHtml .= '<h2>Framework Compliance</h2>';
$pdfHtml .= '<p style="font-size:8pt;color:#374151;">The unified assessment maps each security question to specific framework requirements. Question readiness below is the proportion of mapped questions that have been satisfied (conforming, with partial conformity weighted at 50%).</p>';

if (!empty($frameworks)) {
    $pdfHtml .= '<table><thead><tr><th>Framework</th><th style="width:90pt;">Mapped Questions</th><th style="width:80pt;">Conforming</th><th style="width:80pt;">Question Readiness</th><th style="width:130pt;">Bar</th></tr></thead><tbody>';
    foreach ($frameworks as $fw) {
        $fwPct = (int)($fw['compliance_pct'] ?? 0);
        $barColor = $fwPct >= 80 ? '#059669' : ($fwPct >= 50 ? '#f59e0b' : '#dc3545');
        $fwCode = $h($fw['framework_code'] ?? $fw['code'] ?? '');
        $fwName = $h($fw['framework_name'] ?? $fw['name'] ?? '');
        $totalMapped = (int)($fw['total_mapped'] ?? $fw['total_requirements'] ?? $fw['total'] ?? 0);
        $conformingCount = (int)($fw['conforming'] ?? 0);
        $pdfHtml .= '<tr>';
        $pdfHtml .= '<td><strong>' . $fwCode . '</strong> ' . $fwName . '</td>';
        $pdfHtml .= '<td style="text-align:center;">' . $totalMapped . '</td>';
        $pdfHtml .= '<td style="text-align:center;">' . $conformingCount . '</td>';
        $pdfHtml .= '<td style="text-align:center;"><strong>' . $fwPct . '%</strong></td>';
        $pdfHtml .= '<td><div class="bar-outer"><div class="bar-inner" style="width:' . max(1, $fwPct) . '%;background:' . $barColor . ';"></div></div></td>';
        $pdfHtml .= '</tr>';
    }
    $pdfHtml .= '</tbody></table>';
} else {
    $pdfHtml .= '<p style="color:#6b7280;">No framework compliance data available.</p>';
}

// ─── PAGE 6-7: CATEGORY DETAIL ──────────────────────────────────────────────

$pdfHtml .= '<div class="page-break"></div>';
$pdfHtml .= '<h2>Category Detail &mdash; Question Scores</h2>';
$pdfHtml .= '<p style="font-size:8pt;color:#374151;">Compact view of all assessed questions grouped by security domain, showing individual question references and maturity scores.</p>';

if (!empty($domainData)) {
    // Split domains into two halves
    $sortedDD = $domainData;
    usort($sortedDD, function($a, $b) { return strcmp($a['code'], $b['code']); });
    $firstHalf = array_slice($sortedDD, 0, 7);
    $secondHalf = array_slice($sortedDD, 7);

    // Render domain cards in a 3-column table layout
    $renderDomainCards = function(array $domainsSubset) use ($responsesByDomain, $h) {
        $html = '<table style="width:100%;border:none;"><tbody><tr>';
        $col = 0;
        foreach ($domainsSubset as $idx => $d) {
            if ($col > 0 && $col % 3 === 0) {
                $html .= '</tr><tr>';
            }
            $dCode = $d['code'];
            $dScore = $d['score'];
            $bgColor = scoreColor($dScore);

            $html .= '<td style="width:33%;vertical-align:top;border:none;padding:3pt;">';
            // Domain card
            $html .= '<table style="width:100%;margin:0;"><tbody>';
            // Header
            $html .= '<tr><td colspan="2" class="domain-header" style="background:' . $bgColor . ';">' . $h($dCode) . ' &mdash; ' . $h($d['name']) . ' <span style="float:right;">' . number_format($dScore, 1) . '</span></td></tr>';

            // Questions
            $domainResponses = $responsesByDomain[$dCode] ?? [];
            if (!empty($domainResponses)) {
                foreach ($domainResponses as $r) {
                    $mr = (int)($r['maturity_rating'] ?? 0);
                    $qRef = $h($r['question_ref'] ?? '');
                    $badgeColor = $mr > 0 ? scoreColor((float)$mr) : '#9ca3af';
                    $html .= '<tr><td style="font-size:7pt;padding:2pt 4pt;border-bottom:0.5pt solid #f3f4f6;">' . $qRef . '</td>';
                    $html .= '<td style="width:30pt;text-align:right;padding:2pt 4pt;border-bottom:0.5pt solid #f3f4f6;"><span class="score-badge" style="background:' . $badgeColor . ';font-size:7pt;padding:1pt 5pt;">' . ($mr > 0 ? $mr : '&mdash;') . '</span></td></tr>';
                }
            } else {
                $html .= '<tr><td colspan="2" style="font-size:7pt;color:#9ca3af;padding:3pt 4pt;">No responses</td></tr>';
            }

            $html .= '</tbody></table>';
            $html .= '</td>';
            $col++;
        }
        // Close remaining cells
        while ($col % 3 !== 0) {
            $html .= '<td style="border:none;"></td>';
            $col++;
        }
        $html .= '</tr></tbody></table>';
        return $html;
    };

    $pdfHtml .= $renderDomainCards($firstHalf);

    // Page 7 - second half
    if (!empty($secondHalf)) {
        $pdfHtml .= '<div class="page-break"></div>';
        $pdfHtml .= '<h2>Category Detail &mdash; Question Scores (cont.)</h2>';
        $pdfHtml .= $renderDomainCards($secondHalf);
    }
} else {
    $pdfHtml .= '<p style="color:#6b7280;">No domain data available for category detail.</p>';
}
