<?php
// grc-audits.php: GET export: printable audit report. Included in place; runs in the page's scope.
if (isset($_GET['export']) && (int)$_GET['export'] > 0) {
    $exportId = (int)$_GET['export'];
    $exportFormat = ($_GET['format'] ?? 'rtf') === 'pdf' ? 'pdf' : 'rtf';
    $exportAudit = $db->fetchOne(
        'SELECT a.*, f.code as framework_code, f.name as framework_name, u.full_name as lead_auditor_name, gs.name as scope_name
         FROM grc_audits a
         LEFT JOIN grc_frameworks f ON f.id = a.framework_id
         LEFT JOIN users u ON u.id = a.lead_auditor_user_id
         LEFT JOIN grc_scopes gs ON gs.id = a.scope_id
         WHERE a.id = :id',
        [':id' => $exportId]
    );
    if ($exportAudit) {
        $exportFindings = $db->fetchAll(
            'SELECT af.*, ic.control_ref, fr.requirement_ref
             FROM grc_audit_findings af
             LEFT JOIN grc_internal_controls ic ON ic.id = af.control_id
             LEFT JOIN grc_framework_requirements fr ON fr.id = af.requirement_id
             WHERE af.audit_id = :aid
             ORDER BY FIELD(af.severity, "critical", "high", "medium", "low", "informational")',
            [':aid' => $exportId]
        );
        $exportAssessments = $db->fetchAll(
            'SELECT ara.assessment_status, ara.notes, fr.requirement_ref, fr.title as requirement_title, u.full_name as assessor_name, ara.assessed_at
             FROM grc_audit_requirement_assessments ara
             LEFT JOIN grc_framework_requirements fr ON fr.id = ara.requirement_id
             LEFT JOIN users u ON u.id = ara.assessor_user_id
             WHERE ara.audit_id = :aid
             ORDER BY fr.sort_order, fr.requirement_ref',
            [':aid' => $exportId]
        );

        // Helper to escape RTF special chars
        $rtfEsc = function($s) { return str_replace(['\\', '{', '}', "\n", "\r"], ['\\\\', '\\{', '\\}', ' ', ''], (string)$s); };

        if ($exportFormat === 'pdf') {
            // Build HTML for PDF rendering via browser print
            $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Audit Report - ' . htmlspecialchars($exportAudit['audit_ref']) . '</title>';
            $html .= '<style>
                @media print { body { margin: 0; } @page { margin: 20mm; } }
                body { font-family: "Segoe UI", Calibri, Arial, sans-serif; font-size: 12px; color: #333; max-width: 800px; margin: 0 auto; padding: 40px 20px; }
                h1 { font-size: 22px; text-align: center; margin-bottom: 4px; color: #1a1a1a; }
                h2 { font-size: 16px; border-bottom: 2px solid #e5e7eb; padding-bottom: 6px; margin-top: 30px; color: #1a1a1a; }
                .subtitle { text-align: center; font-size: 14px; color: #6b7280; margin-bottom: 30px; }
                .detail-row { display: flex; gap: 30px; flex-wrap: wrap; margin-bottom: 4px; }
                .detail-row .label { font-weight: 600; color: #6b7280; min-width: 110px; }
                table { width: 100%; border-collapse: collapse; margin: 12px 0 20px; font-size: 11px; }
                th { background: #f3f4f6; padding: 8px 10px; text-align: left; font-weight: 600; border: 1px solid #e5e7eb; }
                td { padding: 7px 10px; border: 1px solid #e5e7eb; vertical-align: top; }
                tr:nth-child(even) td { background: #f9fafb; }
                .severity-critical { color: #991b1b; font-weight: 600; }
                .severity-high { color: #dc3545; font-weight: 600; }
                .severity-medium { color: #d97706; }
                .severity-low { color: #3b82f6; }
                .conforming { color: #065f46; } .non_conforming { color: #991b1b; font-weight: 600; }
                .partially_conforming { color: #92400e; } .not_applicable { color: #6b7280; }
                .print-btn { display: block; text-align: center; margin: 20px auto; padding: 10px 30px; background: #3b82f6; color: #fff; border: none; border-radius: 6px; font-size: 14px; cursor: pointer; }
                @media print { .print-btn { display: none; } }
            </style></head><body>';
            // Standalone export document, but served from this same response, so the
            // app CSP applies: no unsafe-inline, hence a nonced handler rather than
            // an inline onclick (which never fired).
            $html .= '<button class="print-btn" id="printBtn">Print / Save as PDF</button>';
            $html .= '<script nonce="' . e(cspNonce()) . '">document.getElementById("printBtn")'
                   . '.addEventListener("click", function () { window.print(); });<\/script>';
            $html .= '<h1>Audit Report</h1>';
            $html .= '<div class="subtitle">' . htmlspecialchars($exportAudit['audit_ref'] . ' - ' . $exportAudit['title']) . '<br>Generated: ' . date('F j, Y') . '</div>';

            $html .= '<h2>Audit Details</h2>';
            $fields = [
                'Status' => ucfirst(str_replace('_', ' ', $exportAudit['status'])),
                'Type' => ucfirst($exportAudit['audit_type'] ?? '-'),
                'Framework' => $exportAudit['framework_name'] ?? ($exportAudit['framework_code'] ?? 'N/A'),
                'Scope' => $exportAudit['scope_name'] ?? '-',
                'Lead Auditor' => $exportAudit['lead_auditor_name'] ?? '-',
                'Planned' => ($exportAudit['planned_start'] ?? '-') . ' to ' . ($exportAudit['planned_end'] ?? '-'),
            ];
            foreach ($fields as $lbl => $val) {
                $html .= '<div class="detail-row"><span class="label">' . $lbl . ':</span> ' . htmlspecialchars($val) . '</div>';
            }

            if (!empty($exportAssessments)) {
                $html .= '<h2>Requirements Assessment</h2><table><thead><tr><th>Ref</th><th>Requirement</th><th>Status</th><th>Notes</th></tr></thead><tbody>';
                foreach ($exportAssessments as $ea) {
                    $sc = str_replace(' ', '_', $ea['assessment_status']);
                    $html .= '<tr><td style="white-space:nowrap;font-weight:500;">' . htmlspecialchars($ea['requirement_ref']) . '</td>';
                    $html .= '<td>' . htmlspecialchars($ea['requirement_title']) . '</td>';
                    $html .= '<td class="' . htmlspecialchars($sc) . '">' . htmlspecialchars(ucfirst(str_replace('_', ' ', $ea['assessment_status']))) . '</td>';
                    $html .= '<td>' . htmlspecialchars($ea['notes'] ?? '') . '</td></tr>';
                }
                $html .= '</tbody></table>';
            }

            if (!empty($exportFindings)) {
                $html .= '<h2>Findings</h2><table><thead><tr><th>Ref</th><th>Title</th><th>Severity</th><th>Status</th><th>Control/Req</th></tr></thead><tbody>';
                foreach ($exportFindings as $ef) {
                    $ref = $ef['control_ref'] ?: ($ef['requirement_ref'] ?: '-');
                    $html .= '<tr><td style="white-space:nowrap;font-weight:500;">' . htmlspecialchars($ef['finding_ref']) . '</td>';
                    $html .= '<td>' . htmlspecialchars($ef['title']) . '</td>';
                    $html .= '<td class="severity-' . htmlspecialchars($ef['severity']) . '">' . htmlspecialchars(ucfirst($ef['severity'])) . '</td>';
                    $html .= '<td>' . htmlspecialchars(ucfirst(str_replace('_', ' ', $ef['status']))) . '</td>';
                    $html .= '<td>' . htmlspecialchars($ref) . '</td></tr>';
                }
                $html .= '</tbody></table>';
            }

            $html .= '</body></html>';
            header('Content-Type: text/html; charset=utf-8');
            echo $html;
            exit;
        }

        // Build RTF
        $rtf = "{\\rtf1\\ansi\\deff0{\\fonttbl{\\f0 Calibri;}{\\f1 Courier New;}}\n";
        $rtf .= "{\\colortbl ;\\red0\\green0\\blue0;\\red220\\green53\\blue69;\\red5\\green150\\blue105;\\red107\\green114\\blue128;}\n";
        $rtf .= "\\f0\\fs24\n";

        $rtf .= "\\pard\\qc\\b\\fs36 Audit Report\\b0\\fs24\\par\n";
        $rtf .= "\\pard\\qc\\fs28 " . $rtfEsc($exportAudit['audit_ref'] . ' - ' . $exportAudit['title']) . "\\fs24\\par\n";
        $rtf .= "\\pard\\qc\\cf4 Generated: " . date('F j, Y') . "\\cf1\\par\\par\n";

        $rtf .= "\\pard\\b\\fs28 Audit Details\\b0\\fs24\\par\n";
        $rtf .= "\\pard Status: " . ucfirst(str_replace('_', ' ', $exportAudit['status'])) . "\\par\n";
        $rtf .= "Type: " . ucfirst($exportAudit['audit_type'] ?? '-') . "\\par\n";
        $rtf .= "Framework: " . $rtfEsc($exportAudit['framework_name'] ?? ($exportAudit['framework_code'] ?? 'N/A')) . "\\par\n";
        $rtf .= "Scope: " . $rtfEsc($exportAudit['scope_name'] ?? '-') . "\\par\n";
        $rtf .= "Lead Auditor: " . $rtfEsc($exportAudit['lead_auditor_name'] ?? '-') . "\\par\n";
        $rtf .= "Planned: " . ($exportAudit['planned_start'] ?? '-') . " to " . ($exportAudit['planned_end'] ?? '-') . "\\par\\par\n";

        if (!empty($exportAssessments)) {
            $rtf .= "\\pard\\b\\fs28 Requirements Assessment\\b0\\fs24\\par\n";
            foreach ($exportAssessments as $ea) {
                $statusLabel = ucfirst(str_replace('_', ' ', $ea['assessment_status']));
                $rtf .= "\\pard\\b " . $rtfEsc($ea['requirement_ref']) . "\\b0  " . $rtfEsc($ea['requirement_title']) . " \\endash  " . $statusLabel;
                if (!empty($ea['notes'])) {
                    $rtf .= " \\endash  " . $rtfEsc($ea['notes']);
                }
                $rtf .= "\\par\n";
            }
            $rtf .= "\\par\n";
        }

        if (!empty($exportFindings)) {
            $rtf .= "\\pard\\b\\fs28 Findings\\b0\\fs24\\par\n";
            foreach ($exportFindings as $ef) {
                $ref = $ef['control_ref'] ?: ($ef['requirement_ref'] ?: '-');
                $rtf .= "\\pard\\b " . $rtfEsc($ef['finding_ref']) . "\\b0  " . $rtfEsc($ef['title']) . "\\par\n";
                $rtf .= "  Severity: " . ucfirst($ef['severity']) . "  |  Status: " . ucfirst(str_replace('_', ' ', $ef['status'])) . "  |  Control/Req: " . $rtfEsc($ref) . "\\par\n";
                if (!empty($ef['description'])) {
                    $rtf .= "  " . $rtfEsc($ef['description']) . "\\par\n";
                }
                $rtf .= "\\par\n";
            }
        }

        $rtf .= "}";

        $filename = $exportAudit['audit_ref'] . '_Report_' . date('Y-m-d') . '.rtf';
        header('Content-Type: application/rtf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($rtf));
        echo $rtf;
        exit;
    }
}
