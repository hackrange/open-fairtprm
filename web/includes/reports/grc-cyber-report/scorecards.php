<?php
// api/grc-assessment-report.php: The scorecards divider and one scorecard page per domain. Included in place; runs in
// the page's scope.
// ─── PAGE 11: SCORECARDS DIVIDER ────────────────────────────────────────────

$pdfHtml .= '<div class="page-break"></div>';
$pdfHtml .= '<div style="text-align:center;padding-top:160pt;">';
$pdfHtml .= '<div style="font-size:28pt;font-weight:bold;color:' . $brandDark . ';">Domain Scorecards</div>';
$pdfHtml .= '<div style="font-size:12pt;color:#374151;margin-top:10pt;">Detailed Question Responses by Security Domain</div>';
$pdfHtml .= '<div style="border-top:3pt solid ' . $brandHex . ';width:120pt;margin:24pt auto;"></div>';
$pdfHtml .= '</div>';

// ─── PAGES 12+: PER-DOMAIN SCORECARDS ───────────────────────────────────────

// If domainData is empty but we have responses, build domain list from responses
$scorecardDomains = $domainData;
if (empty($scorecardDomains) && !empty($responsesByDomain)) {
    foreach ($responsesByDomain as $dCode => $dResps) {
        $dSum = 0; $dCnt = 0;
        foreach ($dResps as $dr) {
            if (!empty($dr['maturity_rating'])) { $dSum += (int)$dr['maturity_rating']; $dCnt++; }
        }
        $scorecardDomains[] = [
            'code' => $dCode,
            'name' => $dResps[0]['domain_name'] ?? $dCode,
            'score' => $dCnt > 0 ? round($dSum / $dCnt, 2) : 0,
        ];
    }
}

if (!empty($scorecardDomains)) {
    $sortedForCards = $scorecardDomains;
    usort($sortedForCards, function($a, $b) { return strcmp($a['code'], $b['code']); });

    foreach ($sortedForCards as $d) {
        $dCode = $d['code'];
        $dName = $d['name'];
        $dScore = $d['score'];
        $bgColor = scoreColor($dScore);

        $pdfHtml .= '<div class="page-break"></div>';

        // Domain header bar
        $pdfHtml .= '<table style="width:100%;margin-bottom:10pt;"><tbody>';
        $pdfHtml .= '<tr><td style="background:' . $bgColor . ';color:#fff;font-weight:bold;font-size:11pt;padding:8pt 12pt;border:none;">';
        $pdfHtml .= $h($dCode) . ' &mdash; ' . $h($dName);
        $pdfHtml .= '<span style="float:right;font-size:10pt;">CSF Maturity Score: ' . number_format($dScore, 1) . '</span>';
        $pdfHtml .= '</td></tr></tbody></table>';

        // Questions table
        $domainResponses = $responsesByDomain[$dCode] ?? [];

        if (!empty($domainResponses)) {
            $pdfHtml .= '<table><thead><tr>';
            $pdfHtml .= '<th style="width:55pt;">Ref</th>';
            $pdfHtml .= '<th>Question Text</th>';
            $pdfHtml .= '<th style="width:55pt;">Maturity</th>';
            $pdfHtml .= '<th style="width:70pt;">Conformity</th>';
            $pdfHtml .= '<th style="width:170pt;">Notes</th>';
            $pdfHtml .= '</tr></thead><tbody>';

            foreach ($domainResponses as $r) {
                $mr = (int)($r['maturity_rating'] ?? 0);
                $conf = $r['conformity_status'] ?? 'not_assessed';
                $confLabel = ucfirst(str_replace('_', ' ', $conf));
                $confColor = '#9ca3af';
                if ($conf === 'conforming') $confColor = '#059669';
                elseif ($conf === 'partial') $confColor = '#f59e0b';
                elseif ($conf === 'non_conforming') $confColor = '#dc3545';

                $badgeColor = $mr > 0 ? scoreColor((float)$mr) : '#9ca3af';

                // Truncate notes to 150 chars
                $notes = $r['notes'] ?? '';
                if (strlen($notes) > 150) {
                    $notes = substr($notes, 0, 147) . '...';
                }
                // Strip HTML attributes from any user content in notes
                $notes = preg_replace('/<(\w+)\s+[^>]*>/', '<$1>', $notes);

                $pdfHtml .= '<tr>';
                $pdfHtml .= '<td><strong>' . $h($r['question_ref'] ?? '') . '</strong></td>';
                $pdfHtml .= '<td style="font-size:8pt;">' . $h($r['question_text'] ?? '') . '</td>';
                $pdfHtml .= '<td style="text-align:center;"><span class="score-badge" style="background:' . $badgeColor . ';">' . ($mr > 0 ? $mr : '&mdash;') . '</span></td>';
                $pdfHtml .= '<td><span class="score-badge" style="background:' . $confColor . ';font-size:7pt;">' . $h($confLabel) . '</span></td>';
                $pdfHtml .= '<td style="font-size:7pt;font-style:italic;color:#4b5563;">' . $h($notes) . '</td>';
                $pdfHtml .= '</tr>';
            }

            $pdfHtml .= '</tbody></table>';
        } else {
            $pdfHtml .= '<p style="color:#6b7280;text-align:center;">No responses recorded for this domain.</p>';
        }
    }
}
