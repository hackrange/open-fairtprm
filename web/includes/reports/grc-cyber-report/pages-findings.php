<?php
// api/grc-assessment-report.php: Control performance, gap analysis, recommendations and the optional conclusion.
// Included in place; runs in the page's scope.
// ─── PAGE 8: CONTROL PERFORMANCE OVERVIEW ───────────────────────────────────

$pdfHtml .= '<div class="page-break"></div>';
$pdfHtml .= '<h2>Control Performance Overview</h2>';
$pdfHtml .= '<p style="font-size:8pt;color:#374151;">Questions grouped by their assigned maturity tier rating, providing a quick view of control maturity distribution.</p>';

$_mc_perf    = getMaturityConfig();
$_perfColors = [1 => '#dc3545', 2 => '#f59e0b', 3 => '#3b82f6', 4 => '#059669', 5 => '#7c3aed'];
$_perfBgs    = [1 => '#fee2e2', 2 => '#fef3c7', 3 => '#dbeafe', 4 => '#dcfce7', 5 => '#ede9fe'];
$tierLabels  = [];
for ($_pi = 1; $_pi <= $_mc_perf['level_count']; $_pi++) {
    $_plabel        = $_mc_perf['labels'][$_pi] ?? ('Level ' . $_pi);
    $tierLabels[$_pi] = [
        'name'  => $_plabel . ' (Tier ' . $_pi . ')',
        'color' => $_perfColors[$_pi] ?? '#6b7280',
        'bg'    => $_perfBgs[$_pi]    ?? '#f3f4f6',
    ];
}

$pdfHtml .= '<table style="width:100%;"><tbody><tr>';
foreach ($tierLabels as $tier => $meta) {
    $tierCount = count($byTier[$tier]);
    $pdfHtml .= '<td style="width:25%;vertical-align:top;border:none;padding:0 3pt;">';
    $pdfHtml .= '<table style="width:100%;margin:0;"><tbody>';
    $pdfHtml .= '<tr><th style="background:' . $meta['color'] . ';font-size:8pt;text-align:center;">' . $meta['name'] . ' &mdash; ' . $tierCount . ' questions</th></tr>';
    $pdfHtml .= '<tr><td style="background:' . $meta['bg'] . ';font-size:7pt;padding:6pt;">';
    if ($tierCount > 0) {
        $refs = [];
        foreach ($byTier[$tier] as $r) {
            $refs[] = $h($r['question_ref'] ?? '');
        }
        $pdfHtml .= implode(', ', $refs);
    } else {
        $pdfHtml .= '<span style="color:#9ca3af;">None</span>';
    }
    $pdfHtml .= '</td></tr>';
    $pdfHtml .= '</tbody></table>';
    $pdfHtml .= '</td>';
}
$pdfHtml .= '</tr></tbody></table>';

// ─── PAGE 9: GAP ANALYSIS ───────────────────────────────────────────────────

$pdfHtml .= '<div class="page-break"></div>';
$pdfHtml .= '<h2>Gap Analysis</h2>';

if (!empty($gaps)) {
    $pdfHtml .= '<p style="font-size:8pt;color:#374151;">' . $gapCount . ' gap(s) identified &mdash; questions where the conformity status is Non-Conforming or Partial.</p>';
    $pdfHtml .= '<table><thead><tr><th style="width:50pt;">Ref</th><th>Question</th><th style="width:65pt;">Conformity</th><th style="width:40pt;">Score</th><th style="width:140pt;">Affected Frameworks</th></tr></thead><tbody>';

    foreach ($gaps as $gap) {
        $gapStatus = $gap['conformity_status'] ?? 'partial';
        $statusLabel = ucfirst(str_replace('_', ' ', $gapStatus));
        $statusColor = $gapStatus === 'non_conforming' ? '#dc3545' : '#f59e0b';

        // Build affected frameworks string
        $affectedFw = '';
        if (!empty($gap['framework_impact']) && is_array($gap['framework_impact'])) {
            $fwCodes = [];
            foreach ($gap['framework_impact'] as $fwMap) {
                $fwCodes[] = $h($fwMap['framework_code'] ?? '');
            }
            $affectedFw = implode(', ', array_unique($fwCodes));
        } elseif (!empty($gap['affected_frameworks'])) {
            $affectedFw = $h(is_array($gap['affected_frameworks']) ? implode(', ', $gap['affected_frameworks']) : $gap['affected_frameworks']);
        } elseif (!empty($gap['frameworks'])) {
            $affectedFw = $h(is_array($gap['frameworks']) ? implode(', ', $gap['frameworks']) : $gap['frameworks']);
        }

        $pdfHtml .= '<tr class="gap-row">';
        $pdfHtml .= '<td><strong>' . $h($gap['question_ref'] ?? '') . '</strong></td>';
        $pdfHtml .= '<td style="font-size:8pt;">' . $h($gap['question_text'] ?? '') . '</td>';
        $pdfHtml .= '<td><span class="score-badge" style="background:' . $statusColor . ';">' . $h($statusLabel) . '</span></td>';
        $pdfHtml .= '<td style="text-align:center;">' . ($gap['maturity_rating'] ?? '&mdash;') . '</td>';
        $pdfHtml .= '<td style="font-size:7pt;">' . $affectedFw . '</td>';
        $pdfHtml .= '</tr>';
    }
    $pdfHtml .= '</tbody></table>';
} else {
    $pdfHtml .= '<p style="color:#059669;font-size:10pt;text-align:center;margin-top:40pt;"><strong>No gaps identified.</strong> All assessed questions are conforming or not applicable.</p>';
}

// ─── PAGE 10: RECOMMENDATIONS ───────────────────────────────────────────────

$pdfHtml .= '<div class="page-break"></div>';
$pdfHtml .= '<h2>Improvement Opportunities &amp; Recommendations</h2>';

if ($recommendations !== '') {
    foreach (explode("\n\n", $recommendations) as $para) {
        $para = trim($para);
        if ($para !== '') $pdfHtml .= '<p style="font-size:9pt;">' . $h($para) . '</p>';
    }
} elseif (!empty($domainData)) {
    $sortedRec = $domainData;
    usort($sortedRec, function($a, $b) { return $a['score'] <=> $b['score']; });
    $weakDomains = array_filter($sortedRec, function($d) { return $d['score'] < 3.0; });

    if (!empty($weakDomains)) {
        $pdfHtml .= '<p style="font-size:8pt;color:#374151;">Based on the assessment results, the following domains require attention to improve the overall cybersecurity posture. Domains are listed in priority order (lowest scores first).</p>';
        $pdfHtml .= '<table><thead><tr><th style="width:40pt;">Priority</th><th>Domain</th><th style="width:60pt;">Score</th><th>Recommendation</th></tr></thead><tbody>';

        $priority = 1;
        foreach (array_slice(array_values($weakDomains), 0, 14) as $wd) {
            $wds = $wd['score'];
            if ($wds < 1.5) {
                $rec = 'Critical: Establish foundational controls and formalize policies immediately. Implement basic security measures and begin documenting procedures.';
            } elseif ($wds < 2.5) {
                $rec = 'High: Document and standardize existing practices. Implement consistent processes and establish formal security procedures across the organization.';
            } else {
                $rec = 'Medium: Optimize and automate existing controls. Establish metrics, KPIs, and continuous monitoring capabilities for ongoing improvement.';
            }
            $pdfHtml .= '<tr>';
            $pdfHtml .= '<td style="text-align:center;font-weight:bold;">' . $priority++ . '</td>';
            $pdfHtml .= '<td><strong>' . $h($wd['code']) . '</strong> &mdash; ' . $h($wd['name']) . '</td>';
            $pdfHtml .= '<td style="text-align:center;"><span class="score-badge" style="background:' . scoreColor($wds) . ';">' . number_format($wds, 1) . '</span></td>';
            $pdfHtml .= '<td style="font-size:8pt;">' . $rec . '</td>';
            $pdfHtml .= '</tr>';
        }
        $pdfHtml .= '</tbody></table>';
    } else {
        $pdfHtml .= '<p style="color:#059669;font-size:10pt;text-align:center;margin-top:40pt;"><strong>All domains score 3.0 or above.</strong> Continue maintaining and optimizing current cybersecurity practices.</p>';
    }
} else {
    $pdfHtml .= '<p style="color:#6b7280;">Run "Recalculate" in the assessment to generate domain scores before producing recommendations.</p>';
}

// ─── CONCLUSION (optional, before scorecards) ───────────────────────────────

if ($conclusion !== '') {
    $pdfHtml .= '<div class="page-break"></div>';
    $pdfHtml .= '<h2>Conclusion</h2>';
    foreach (explode("\n\n", $conclusion) as $para) {
        $para = trim($para);
        if ($para !== '') $pdfHtml .= '<p style="font-size:9pt;">' . $h($para) . '</p>';
    }
}
