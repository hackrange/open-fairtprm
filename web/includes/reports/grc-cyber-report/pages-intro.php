<?php
// api/grc-assessment-report.php: Report styles, the cover page and the scoring methodology page. Included in place;
// runs in the page's scope.
// ─── CSS ────────────────────────────────────────────────────────────────────

$pdfHtml = '<!DOCTYPE html><html><head><meta charset="utf-8">';
$pdfHtml .= '<style>
    @page { size: letter landscape; margin: 50pt 36pt 48pt 36pt; }
    body { font-family: Helvetica, sans-serif; font-size: 9pt; color: #1a1a2e; line-height: 1.4; }
    h2 { font-size: 14pt; color: ' . $brandDark . '; border-bottom: 2pt solid ' . $brandHex . '; padding-bottom: 4pt; margin: 16pt 0 8pt; }
    h3 { font-size: 11pt; color: #374151; margin: 12pt 0 6pt; }
    table { width: 100%; border-collapse: collapse; font-size: 8pt; }
    th { background: ' . $brandDark . '; color: #fff; padding: 5pt 6pt; text-align: left; }
    td { padding: 4pt 6pt; border-bottom: 0.5pt solid #e5e7eb; vertical-align: top; }
    .page-break { page-break-before: always; }
    .page-title { font-size: 18pt; font-weight: bold; color: ' . $brandDark . '; margin: 0 0 12pt; }
    .score-badge { display: inline-block; padding: 2pt 7pt; border-radius: 8pt; color: #fff; font-weight: bold; font-size: 8pt; }
    .bar-outer { background: #e5e7eb; height: 8pt; }
    .bar-inner { height: 8pt; }
    .stat-box { display: inline-block; width: 22%; text-align: center; border: 0.5pt solid #e5e7eb; padding: 10pt 4pt; margin-right: 2%; vertical-align: top; }
    .stat-value { font-size: 22pt; font-weight: bold; }
    .stat-label { font-size: 7pt; text-transform: uppercase; letter-spacing: 0.5pt; color: #6b7280; }
    .gap-row td { background: #fef2f2; }
    .domain-header { padding: 5pt 8pt; color: #fff; font-weight: bold; font-size: 9pt; }
    .tier-box { padding: 10pt; border-top: 3pt solid #ccc; text-align: center; }
    p { margin: 4pt 0 6pt; }
</style></head><body>';

// ─── PAGE 1: COVER ──────────────────────────────────────────────────────────

$pdfHtml .= '<div style="text-align:center;padding-top:100pt;">';
$pdfHtml .= '<div style="font-size:10pt;color:' . $brandHex . ';text-transform:uppercase;letter-spacing:3pt;">CSF Maturity Assessment &middot; Final Report</div>';
$pdfHtml .= '<div style="font-size:32pt;font-weight:bold;color:' . $brandDark . ';margin:12pt 0;">' . $h($orgName) . '</div>';
$pdfHtml .= '<div style="font-size:18pt;color:#374151;">Cyber Report</div>';
$pdfHtml .= '<div style="border-top:3pt solid ' . $brandHex . ';width:100pt;margin:20pt auto;"></div>';

// Metadata table
$pdfHtml .= '<table style="width:400pt;margin:0 auto;font-size:10pt;"><tbody>';
$pdfHtml .= '<tr><td style="text-align:right;width:140pt;color:#6b7280;border:none;padding:4pt 10pt;">Assessment Title</td><td style="text-align:left;font-weight:bold;border:none;padding:4pt 10pt;">' . $h($assessment['title'] ?? '') . '</td></tr>';
$pdfHtml .= '<tr><td style="text-align:right;width:140pt;color:#6b7280;border:none;padding:4pt 10pt;">Reference</td><td style="text-align:left;font-weight:bold;border:none;padding:4pt 10pt;">' . $h($assessment['assessment_ref'] ?? '') . '</td></tr>';
$pdfHtml .= '<tr><td style="text-align:right;width:140pt;color:#6b7280;border:none;padding:4pt 10pt;">Type</td><td style="text-align:left;font-weight:bold;border:none;padding:4pt 10pt;">' . $h(ucfirst(str_replace('_', ' ', $assessment['assessment_type'] ?? ''))) . '</td></tr>';
if (!empty($assessment['lead_auditor_name'])) {
    $pdfHtml .= '<tr><td style="text-align:right;width:140pt;color:#6b7280;border:none;padding:4pt 10pt;">Lead Auditor</td><td style="text-align:left;font-weight:bold;border:none;padding:4pt 10pt;">' . $h($assessment['lead_auditor_name']) . '</td></tr>';
}
$pdfHtml .= '<tr><td style="text-align:right;width:140pt;color:#6b7280;border:none;padding:4pt 10pt;">Report Date</td><td style="text-align:left;font-weight:bold;border:none;padding:4pt 10pt;">' . $h($reportDate) . '</td></tr>';
$pdfHtml .= '<tr><td style="text-align:right;width:140pt;color:#6b7280;border:none;padding:4pt 10pt;">Status</td><td style="text-align:left;font-weight:bold;border:none;padding:4pt 10pt;">' . $h(ucfirst(str_replace('_', ' ', $assessment['status'] ?? ''))) . '</td></tr>';
if (!empty($assessment['scope'])) {
    $pdfHtml .= '<tr><td style="text-align:right;width:140pt;color:#6b7280;border:none;padding:4pt 10pt;">Scope</td><td style="text-align:left;border:none;padding:4pt 10pt;font-size:9pt;">' . $h($assessment['scope']) . '</td></tr>';
}
$pdfHtml .= '</tbody></table>';
$pdfHtml .= '</div>';

// ─── PAGE 2: SCORING METHODOLOGY ────────────────────────────────────────────

$pdfHtml .= '<div class="page-break"></div>';
$pdfHtml .= '<h2>Scoring Methodology</h2>';
$pdfHtml .= '<p style="font-size:9pt;color:#374151;margin-bottom:10pt;">CSF Maturity Components: ' . $domainCount . ' Security Domains &middot; ' . $totalQuestions . ' Unified Questions &middot; ' . count($frameworks) . ' Framework Mappings</p>';

$pdfHtml .= '<table style="width:100%;"><tbody><tr>';

$_mc_rep   = getMaturityConfig();
$_mlabels  = $_mc_rep['labels'];
$_mcount   = $_mc_rep['level_count'];
$_tierData = [
    1 => ['color' => '#dc3545', 'bg' => '#fee2e2',
          'desc'  => 'Ad-hoc and undocumented practices. Security controls are reactive and inconsistently applied. No formal policies or procedures govern cybersecurity activities.'],
    2 => ['color' => '#f59e0b', 'bg' => '#fef3c7',
          'desc'  => 'Partially documented practices with some risk awareness. Policies exist but are not consistently followed. Security activities are partially integrated into organizational processes.'],
    3 => ['color' => '#3b82f6', 'bg' => '#dbeafe',
          'desc'  => 'Documented and consistently implemented controls. Formal policies and procedures are established and followed. Security practices are integrated into business operations.'],
    4 => ['color' => '#059669', 'bg' => '#dcfce7',
          'desc'  => 'Continuously monitored and optimized controls. Organization adapts cybersecurity practices based on threat intelligence, lessons learned, and predictive analytics.'],
    5 => ['color' => '#7c3aed', 'bg' => '#ede9fe',
          'desc'  => 'Continuously improving and institutionalized. Security processes are quantitatively managed, measured against goals, and systematically optimized organization-wide.'],
];
$_colWidth = round(100 / $_mcount) . '%';
for ($__t = 1; $__t <= $_mcount; $__t++) {
    $_td   = $_tierData[$__t];
    $_name = htmlspecialchars($_mlabels[$__t] ?? ('Level ' . $__t), ENT_QUOTES, 'UTF-8');
    $pdfHtml .= '<td style="width:' . $_colWidth . ';vertical-align:top;padding:0 4pt;border:none;">';
    $pdfHtml .= '<div class="tier-box" style="border-top-color:' . $_td['color'] . ';background:' . $_td['bg'] . ';">';
    $pdfHtml .= '<div style="font-size:11pt;font-weight:bold;color:' . $_td['color'] . ';">Tier ' . $__t . '</div>';
    $pdfHtml .= '<div style="font-size:9pt;font-weight:bold;color:#1a1a2e;margin:4pt 0;">' . $_name . '</div>';
    $pdfHtml .= '<div style="font-size:7pt;color:#374151;text-align:left;">' . htmlspecialchars($_td['desc'], ENT_QUOTES, 'UTF-8') . '</div>';
    $pdfHtml .= '</div></td>';
}

$pdfHtml .= '</tr></tbody></table>';

$pdfHtml .= '<p style="font-size:8pt;color:#6b7280;margin-top:14pt;">Each of the ' . $totalQuestions . ' unified security questions is scored on a 1&ndash;' . $_mcount . ' maturity scale. Domain scores represent the average maturity rating across all assessed questions within the domain. The overall CSF Maturity Score is the weighted average across all ' . $domainCount . ' security domains. Question readiness percentages reflect the proportion of mapped questions that are conforming (with partial conformity weighted at 50%).</p>';
