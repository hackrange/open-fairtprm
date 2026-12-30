<?php
// api/generate-detailed-summary.php: Builds the vendor data text for the prompt: scores, FAIR, technologies, evidence
// and documents. Included in place; runs in the page's scope.
// ============================================================================
// Build Comprehensive Prompt
// ============================================================================
$promptParts = [];
$promptParts[] = "=== VENDOR PROFILE ===";
$promptParts[] = "Vendor: {$vendor['vendor_name']}";
$promptParts[] = "Domain: " . ($vendor['vendor_domain'] ?? 'Not specified');
$promptParts[] = "Type: " . ($vendor['vendor_type'] ?? 'Not specified');
$promptParts[] = "Tier: " . ($vendor['vendor_tier'] ? "Tier {$vendor['vendor_tier']}" : 'Not tiered');
$promptParts[] = "Status: " . ucfirst(str_replace('_', ' ', $vendor['status'] ?? 'Unknown'));
if (!empty($vendor['product_service_description'])) {
    $promptParts[] = "Product/Service Description: " . $vendor['product_service_description'];
}

// UpGuard
if ($latestScore) {
    $ugGrade = $srsService->calculateGrade(intval($latestScore['score']));
    $ugNorm = $upguardMaxScore > 0 ? (int)floor(($latestScore['score'] / $upguardMaxScore) * 100) : 0;
    $promptParts[] = "\n=== {$upguardName} SCORES ===";
    $promptParts[] = "Score: {$latestScore['score']} / {$upguardMaxScore} ({$ugNorm}%, Grade: {$ugGrade})";
    $promptParts[] = "Scored: " . date('M j, Y', strtotime($latestScore['scored_at']));
    $promptParts[] = "Risk Counts: Critical={$latestScore['critical_risks']}, High={$latestScore['high_risks']}, Medium={$latestScore['medium_risks']}, Low={$latestScore['low_risks']}, Info={$latestScore['info_risks']}";

    if (!empty($ugCategoryScores)) {
        $parts = [];
        foreach ($ugCategoryScores as $cat => $val) {
            $parts[] = ucwords(str_replace('_', ' ', $cat)) . ": {$val}";
        }
        $promptParts[] = "Categories: " . implode(', ', $parts);
    }

    // Top critical/high risks (limit 5 for prompt size)
    $topRisks = array_filter($risks, fn($r) => in_array($r['severity'] ?? '', ['critical', 'high']));
    $topRisks = array_slice($topRisks, 0, 5);
    if (!empty($topRisks)) {
        $promptParts[] = "Top Critical/High Risks:";
        foreach ($topRisks as $r) {
            $promptParts[] = "  - [{$r['severity']}] {$r['risk_name']}: " . mb_substr($r['description'] ?? '', 0, 80);
        }
    }
}

// Shodan
if ($shodanLatestScore) {
    $shGrade = $shodanService->gradeOf($shodanLatestScore);
    $promptParts[] = "\n=== {$shodanName} SCORES ===";
    $promptParts[] = $shGrade !== null ? "Score: {$shodanLatestScore['score']}% (Grade: {$shGrade})"
        : "NOT ENOUGH EVIDENCE for a score or grade: only {$shodanLatestScore['coverage']}% of the checks (by weight) could be made. Do not state one, and do not call the vendor secure or insecure from it.";
    $promptParts[] = "Traffic Light: " . ($shodanLatestScore['traffic_light'] ?? 'N/A');
    $promptParts[] = "Open Ports: " . intval($shodanLatestScore['open_ports_count'] ?? 0);
    $promptParts[] = "Vulns: " . intval($shodanLatestScore['vuln_count'] ?? 0)
        . " (Critical: " . intval($shodanLatestScore['critical_vulns'] ?? 0)
        . ", High: " . intval($shodanLatestScore['high_vulns'] ?? 0) . ")";

    if (!empty($shCategoryScores)) {
        $parts = [];
        foreach ($shCategoryScores as $cat => $val) {
            $parts[] = ucwords(str_replace('_', ' ', $cat)) . ": {$val}/100";
        }
        $promptParts[] = "Categories: " . implode(', ', $parts);
    }

    // Top negative signals (limit 5)
    $negFindings = array_filter($shodanFindings, fn($f) => ($f['signal_type'] ?? '') === 'negative');
    if (!empty($negFindings)) {
        $promptParts[] = "Key Negative Signals:";
        $count = 0;
        foreach ($negFindings as $f) {
            if ($count >= 5) break;
            $promptParts[] = "  - " . ($f['description'] ?? $f['service_name'] ?? 'Unknown');
            $count++;
        }
    }

    $posFindings = array_filter($shodanFindings, fn($f) => ($f['signal_type'] ?? '') === 'positive');
    $promptParts[] = "Positive Signals: " . count($posFindings) . ", Negative Signals: " . count(array_values($negFindings));

    // High CVEs (limit 5)
    $highCVEs = array_filter($shodanFindings, fn($f) =>
        !empty($f['cve_id']) && ($f['cvss_score'] ?? 0) >= 7.0
    );
    if (!empty($highCVEs)) {
        $promptParts[] = "CVEs (CVSS >= 7.0):";
        $count = 0;
        foreach ($highCVEs as $c) {
            if ($count >= 5) break;
            $promptParts[] = "  - {$c['cve_id']} (CVSS: {$c['cvss_score']})";
            $count++;
        }
    }
}

// Combined Score
if ($combinedScore['score'] !== null) {
    $promptParts[] = "\n=== COMBINED SCORE ===";
    $promptParts[] = "Combined: {$combinedScore['score']}% (Grade: {$combinedScore['grade']}, {$combinedScore['source_count']} sources)";
}

// NIST CSF Scores
$promptParts[] = "\n=== NIST CSF 2.0 COMPUTED SCORES ===";
$promptParts[] = "Identify: {$nistIdentify}/100 (asset management, risk assessment, governance)";
$promptParts[] = "Protect: {$nistProtect}/100 (TLS, app hardening, email security, network security)";
$promptParts[] = "Detect: {$nistDetect}/100 (vulnerability exposure, continuous monitoring)";
$promptParts[] = "Respond: {$nistRespond}/100 (assessments completed, governance answers)";
$promptParts[] = "Recover: {$nistRecover}/100 (insurance adequacy, business continuity)";

// FAIR
if ($fairAnalysis) {
    $promptParts[] = "\n=== FAIR ANALYSIS ===";
    $promptParts[] = "Risk Level: " . ($fairAnalysis['risk_output'] ?? 'N/A');
    $promptParts[] = "Status: " . ucfirst($fairAnalysis['status'] ?? 'Draft');
    if (!empty($fairAnalysis['ale'])) {
        $promptParts[] = "Annual Loss Expectancy (ALE): $" . number_format((float)$fairAnalysis['ale'], 0);
    }
    if (!empty($fairAnalysis['loss_event_frequency'])) {
        $promptParts[] = "Loss Event Frequency: " . $fairAnalysis['loss_event_frequency'] . " events/year";
    }
    if (!empty($fairAnalysis['primary_loss_magnitude'])) {
        $promptParts[] = "Primary Loss Magnitude: $" . number_format((float)$fairAnalysis['primary_loss_magnitude'], 0);
    }
    if (!empty($fairAnalysis['secondary_loss_magnitude'])) {
        $promptParts[] = "Secondary Loss Magnitude: $" . number_format((float)$fairAnalysis['secondary_loss_magnitude'], 0);
    }
    if (!empty($fairAnalysis['recommended_liability'])) {
        $promptParts[] = "Recommended Insurance: $" . number_format((float)$fairAnalysis['recommended_liability'], 0);
    }
    if (!empty($fairAnalysis['vendor_cyber_insurance_coverage'])) {
        $promptParts[] = "Current Insurance: $" . number_format((float)$fairAnalysis['vendor_cyber_insurance_coverage'], 0);
    }
}

// Technologies
if (!empty($technologies)) {
    $promptParts[] = "\n=== TECHNOLOGY INVENTORY ===";
    $promptParts[] = "Total detected: " . count($technologies);
    $techByCat = [];
    foreach ($technologies as $t) {
        $cat = $t['technology_category'] ?? 'other';
        $techByCat[$cat][] = $t['technology_name'];
    }
    foreach ($techByCat as $cat => $names) {
        $promptParts[] = ucwords(str_replace('_', ' ', $cat)) . ": " . implode(', ', array_slice($names, 0, 5));
    }
}

// Vendor Provided Evidence (certifications + assessment data)
$promptParts[] = "\n=== VENDOR PROVIDED EVIDENCE ===";

// Certifications
$certifications = [];
try {
    $certifications = $db->fetchAll(
        "SELECT certification_type, certification_expiration_date
         FROM vendor_documents
         WHERE vendor_request_id = :id AND document_type = 'certification' AND is_active = 1
         ORDER BY certification_expiration_date DESC",
        [':id' => $vendorId]
    );
} catch (Exception $e) {}

if (!empty($certifications)) {
    $promptParts[] = "Active Certifications:";
    foreach ($certifications as $cert) {
        $type = $cert['certification_type'] ?? 'Unknown';
        $expDate = $cert['certification_expiration_date'] ?? null;
        $status = 'Unknown';
        if ($expDate) {
            $daysLeft = (strtotime($expDate) - time()) / 86400;
            $status = $daysLeft < 0 ? 'EXPIRED' : ($daysLeft < 30 ? 'Expiring Soon' : 'Valid');
        }
        $promptParts[] = "  - {$type}: expires " . ($expDate ? date('Y-m-d', strtotime($expDate)) : 'N/A') . " ({$status})";
    }
} else {
    $promptParts[] = "Certifications: None on file";
}

$promptParts[] = "Completed vendor assessments: {$assessmentCount}";
$promptParts[] = "Governance questions answered: {$govAnswered}";

// Assessment section-level stats and key Q&A pairs
require_once __DIR__ . '/../classes/VendorAssessmentService.php';
$assessmentService = new VendorAssessmentService();
try {
    $completedAssessments = $db->fetchAll(
        "SELECT a.id, a.completed_at, t.name as template_name, t.id as template_id
         FROM vendor_assessments a
         JOIN assessment_templates t ON a.template_id = t.id
         WHERE a.vendor_request_id = :id AND a.status = 'completed' AND t.category = 'vendor_assessment'
         ORDER BY a.completed_at DESC LIMIT 3",
        [':id' => $vendorId]
    );
    $keyQA = [];
    foreach ($completedAssessments as $ca) {
        $promptParts[] = "\nAssessment: {$ca['template_name']}";
        $sections = $assessmentService->getSections($ca['template_id']);
        $responses = $assessmentService->getResponses($ca['id']);
        foreach ($sections as $section) {
            $questions = $assessmentService->getQuestions($section['id'], $ca['id']);
            $answered = 0;
            $total = count($questions);
            foreach ($questions as $q) {
                if (isset($responses[$q['id']]) && ($responses[$q['id']]['response_value'] ?? '') !== '') {
                    $answered++;
                    // Collect short answers for key Q&A (only from most recent assessment, limit 15)
                    if (count($keyQA) < 15 && $ca === $completedAssessments[0]) {
                        $val = $responses[$q['id']]['response_value'];
                        if (in_array($q['question_type'] ?? '', ['checkbox', 'button_group_multi'])) {
                            $decoded = json_decode($val, true);
                            if (is_array($decoded)) $val = implode(', ', $decoded);
                        }
                        if (mb_strlen($val) <= 100) {
                            $keyQA[] = ['q' => $q['question_text'] ?? '', 'a' => $val];
                        }
                    }
                }
            }
            $sectionName = $section['name'] ?? 'Section';
            $promptParts[] = "  - {$sectionName}: {$answered}/{$total} answered";
        }
    }
    if (!empty($keyQA)) {
        $promptParts[] = "\nKey Vendor Responses:";
        foreach ($keyQA as $pair) {
            $promptParts[] = "  Q: {$pair['q']} A: {$pair['a']}";
        }
    }
} catch (Exception $e) {}

// VSM: Extract text from vendor-supplied documents for AI context
require_once __DIR__ . '/../classes/DocumentTextExtractor.php';
try {
    $vsmDocs = $db->fetchAll(
        "SELECT id, document_type, certification_type, contract_name,
                original_filename, mime_type, encrypted_data
         FROM vendor_documents
         WHERE vendor_request_id = :id AND is_active = 1
           AND document_type = 'certification'
           AND mime_type IN ('application/pdf', 'text/csv', 'application/vnd.ms-excel',
                             'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
         ORDER BY created_at DESC LIMIT 5",
        [':id' => $vendorId]
    );
    if (!empty($vsmDocs)) {
        $domainKeywords = [
            'tls_crypto'       => ['encrypt', 'tls', 'ssl', 'crypto', 'certificate', 'https'],
            'network_security' => ['firewall', 'network', 'port', 'ids', 'ips', 'intrusion', 'segmentation'],
            'app_hardening'    => ['harden', 'waf', 'application security', 'secure development', 'sdlc', 'code review'],
            'email_security'   => ['email', 'phishing', 'spf', 'dkim', 'dmarc', 'spam'],
            'vuln_exposure'    => ['vulnerab', 'scan', 'patch', 'remediat', 'penetration', 'pentest', 'cve'],
            'certifications'   => ['certif', 'soc', 'iso', 'compliance', 'audit', 'attestation'],
        ];
        $vsmParts = [];
        foreach ($vsmDocs as $doc) {
            try {
                $decrypted = $encryption->decryptRaw($doc['encrypted_data']);
                if (empty($decrypted)) continue;

                $extractedText = DocumentTextExtractor::extract($decrypted, $doc['mime_type'], 5000);
                unset($decrypted);

                if ($extractedText !== null) {
                    $docLabel = $doc['original_filename'];
                    if (!empty($doc['certification_type'])) {
                        $docLabel = $doc['certification_type'];
                    } elseif (!empty($doc['contract_name'])) {
                        $docLabel = $doc['contract_name'];
                    }

                    // Collect keyword-matched excerpts for this document
                    $excerpts = [];
                    $lowerText = strtolower($extractedText);
                    foreach ($domainKeywords as $domain => $keywords) {
                        foreach ($keywords as $kw) {
                            $pos = stripos($lowerText, $kw);
                            if ($pos !== false) {
                                $start = max(0, $pos - 40);
                                $snippet = mb_substr($extractedText, $start, 100);
                                $snippet = trim($snippet);
                                if ($start > 0) $snippet = '...' . $snippet;
                                if ($start + 100 < mb_strlen($extractedText)) $snippet .= '...';
                                $excerpts[] = "  [{$domain}] \"{$snippet}\"";
                                break; // one per domain
                            }
                        }
                    }
                    if (!empty($excerpts)) {
                        $vsmParts[] = "Document: {$docLabel} (type: {$doc['document_type']})";
                        foreach ($excerpts as $exc) {
                            $vsmParts[] = $exc;
                        }
                    }
                }
            } catch (Exception $e2) {
                // Skip this document
            }
        }
        if (!empty($vsmParts)) {
            $promptParts[] = "\n=== VSM DOCUMENT EXCERPTS ===";
            $promptParts[] = "The following excerpts were extracted from vendor-supplied documents.";
            $promptParts[] = "Use these to cross-reference vendor claims in the Reality Check section.";
            foreach ($vsmParts as $part) {
                $promptParts[] = $part;
            }
        }
    }
} catch (Exception $e) {}

$vendorData = implode("\n", $promptParts);
