<?php
require_once __DIR__ . '/../../FairCalculator.php';
// vendor-detailed-summary.php: Loading the vendor, scores, findings, FAIR, assessments and technologies for the report.
// Included in place; runs in the page's scope.
// ============================================================================
// Data Collection — Pull everything we need from all sources
// ============================================================================

require_once __DIR__ . '/../../classes/SRSService.php';
require_once __DIR__ . '/../../classes/ShodanService.php';

$srsService = new SRSService();
$shodanService = new ShodanService();
$encryption = new Encryption();

$ugConfig = $srsService->getScoringConfig();
$shConfig = $shodanService->getScoringConfig();
$upguardName = $ugConfig['display_name'] ?? t('common.outside_rating');
$shodanName = $shConfig['display_name'] ?? 'Shodan';
$upguardMaxScore = (int)($ugConfig['max_score'] ?? 950);
$upguardDisplayMode = $ugConfig['display_mode'] ?? 'raw';

// --- UpGuard ---
$latestScore = $srsService->getLatestScore($vendorId);
$risks = $latestScore ? $srsService->getRisksForScore($latestScore['id']) : [];
$ugCategoryScores = [];
if ($latestScore && !empty($latestScore['category_scores'])) {
    $ugCategoryScores = is_string($latestScore['category_scores'])
        ? json_decode($latestScore['category_scores'], true) : $latestScore['category_scores'];
    if (!is_array($ugCategoryScores)) $ugCategoryScores = [];
}

// --- Shodan ---
$shodanLatestScore = null;
$shodanFindings = [];
try {
    $shodanLatestScore = $shodanService->getLatestScore($vendorId);
    if ($shodanLatestScore) {
        $shodanFindings = $shodanService->getFindingsForScore($shodanLatestScore['id']);
    }
} catch (Exception $e) {}

// Build waiver lookup to exclude waived Shodan risks from the report
$shodanWaiverLookup = [];
try {
    $waivers = $shodanService->getWaiversForVendor($vendorId);
    foreach ($waivers as $w) {
        $shodanWaiverLookup[($w['signal_name'] ?? '') . ':' . ($w['subdomain'] ?? '')] = true;
    }
} catch (Exception $e) {}

$shCategoryScores = [];
if ($shodanLatestScore && !empty($shodanLatestScore['category_scores'])) {
    $shCategoryScores = is_string($shodanLatestScore['category_scores'])
        ? json_decode($shodanLatestScore['category_scores'], true) : $shodanLatestScore['category_scores'];
    if (!is_array($shCategoryScores)) $shCategoryScores = [];
}

// --- Combined Score ---
$combinedScore = $srsService->getCombinedScore($vendor);

// --- Score Trends (1 year) ---
$ugTrend = $srsService->getScoreTrend($vendorId, 365);
$shTrend = [];
try {
    $shTrend = $shodanService->getScoreTrend($vendorId, 365);
} catch (Exception $e) {}

// --- FAIR Analysis ---
// SECURITY (OPE-037): the FAIR lookup matches on the (mutable, user-chosen)
// vendor_name only, so a stakeholder who named their own onboarding request after
// another vendor could read that vendor's confidential FAIR financials here. FAIR
// results are not stakeholder-facing data, so suppress the panel entirely for
// stakeholder-scoped viewers; privileged roles (admin/cyber_tprm/auditor/super
// admin) already have authorized visibility of every vendor's FAIR analysis.
$fairAnalysis = null;
if (!$isStakeholderAccess && !empty($vendor['vendor_name'])) {
    $fairRow = $db->fetchOne(
        "SELECT status, risk_output, loss_event_frequency, ale,
                primary_loss_magnitude, secondary_loss_magnitude, loss_magnitude, recommended_liability,
                vendor_cyber_insurance_coverage, scope_of_work
         FROM tprm_results
         WHERE vendor_name = :vendor_name
         ORDER BY created_at DESC LIMIT 1",
        [':vendor_name' => $vendor['vendor_name']]
    );
    if ($fairRow) {
        $fairEncFields = ['loss_event_frequency', 'ale', 'primary_loss_magnitude',
            'secondary_loss_magnitude', 'loss_magnitude', 'recommended_liability', 'vendor_cyber_insurance_coverage', 'scope_of_work'];
        foreach ($fairEncFields as $field) {
            if (!empty($fairRow[$field])) {
                $fairRow[$field] = $encryption->decrypt($fairRow[$field]);
            }
        }
        $fairAnalysis = FairCalculator::withInsurance($fairRow);
    }
}

// --- Technologies (deduplicated, filter out version-only names like "1.2.28") ---
$rawTechs = $db->fetchAll(
    'SELECT DISTINCT technology_name, technology_category, technology_version
     FROM vendor_technologies
     WHERE vendor_onboarding_id = :id AND is_current = 1
     ORDER BY technology_category, technology_name',
    [':id' => $vendorId]
);
// Normalize aliases so "Google Cloud" and "GCP" don't both appear
$techAliases = [
    'gcp' => 'Google Cloud', 'google cloud platform' => 'Google Cloud',
    'aws' => 'Amazon Web Services', 'msft' => 'Microsoft',
    'ms azure' => 'Microsoft Azure', 'azure' => 'Microsoft Azure',
    'letsencrypt' => "Let's Encrypt", "let's encrypt" => "Let's Encrypt",
    'cloudflare cdn' => 'Cloudflare', 'cloudflare dns' => 'Cloudflare',
    'bigip' => 'F5 BIG-IP', 'big-ip' => 'F5 BIG-IP', 'f5 big-ip' => 'F5 BIG-IP',
    'akamaighost' => 'Akamai', 'akamai ghost' => 'Akamai',
    'amazon elb' => 'AWS ELB', 'awselb' => 'AWS ELB',
];
// Override category for known CDN/WAF products stored as "other"
$techCategoryOverrides = [
    'f5 big-ip' => 'cdn_waf', 'akamai' => 'cdn_waf', 'aws elb' => 'cdn_waf',
    'cloudflare' => 'cdn_waf', 'cloudfront' => 'cdn_waf', 'fastly' => 'cdn_waf',
    'imperva' => 'cdn_waf', 'incapsula' => 'cdn_waf', 'sucuri' => 'cdn_waf',
    'stackpath' => 'cdn_waf',
];
$technologies = [];
$seenTechNames = [];
foreach ($rawTechs as $t) {
    $name = trim($t['technology_name'] ?? '');
    // Skip entries that are just version numbers (digits and dots only)
    if ($name === '' || preg_match('/^\d[\d.]*$/', $name)) continue;
    // Normalize via alias map
    $key = strtolower($name);
    if (isset($techAliases[$key])) {
        $name = $techAliases[$key];
        $t['technology_name'] = $name;
        $key = strtolower($name);
    }
    // Fix miscategorized CDN/WAF products
    if (isset($techCategoryOverrides[$key])) {
        $t['technology_category'] = $techCategoryOverrides[$key];
    }
    // Deduplicate by name (case-insensitive)
    if (isset($seenTechNames[$key])) continue;
    $seenTechNames[$key] = true;
    $technologies[] = $t;
}

// --- Completed Assessments Count ---
$assessmentCount = 0;
try {
    $assessmentRow = $db->fetchOne(
        "SELECT COUNT(*) as cnt FROM vendor_assessments WHERE vendor_request_id = :id AND status = 'completed'",
        [':id' => $vendorId]
    );
    $assessmentCount = (int)($assessmentRow['cnt'] ?? 0);
} catch (Exception $e) {}

// Documents and assessment answers follow the vendor page tabs: a stakeholder has neither tab, so the report holds
// no document name, no text taken from a file and no answer for that reader.
$showVendorEvidence = !$isStakeholderAccess;

// --- Certifications ---
$certifications = [];
if ($showVendorEvidence) try {
    $certifications = $db->fetchAll(
        "SELECT certification_type, certification_expiration_date, original_filename
         FROM vendor_documents
         WHERE vendor_request_id = :id AND document_type = 'certification' AND is_active = 1
         ORDER BY certification_expiration_date DESC",
        [':id' => $vendorId]
    );
} catch (Exception $e) {}

// --- Completed Assessment Metadata + Vendor Claims for Reality Check ---
require_once __DIR__ . '/../../classes/VendorAssessmentService.php';
$assessmentService = new VendorAssessmentService();
$assessmentMeta = [];
$vendorClaims = []; // keyword → ['answer' => ..., 'source' => ...]
// Keywords mapped to security domains (matches Shodan category score keys)
$domainKeywords = [
    'tls_crypto'        => ['encrypt', 'tls', 'ssl', 'crypto', 'certificate', 'https'],
    'network_security'  => ['firewall', 'network', 'port', 'ids', 'ips', 'intrusion', 'segmentation'],
    'app_hardening'     => ['harden', 'waf', 'application security', 'secure development', 'sdlc', 'code review'],
    'email_security'    => ['email', 'phishing', 'spf', 'dkim', 'dmarc', 'spam'],
    'vuln_exposure'     => ['vulnerab', 'scan', 'patch', 'remediat', 'penetration', 'pentest', 'cve'],
    'certifications'    => ['certif', 'soc', 'iso', 'compliance', 'audit', 'attestation'],
];
if ($showVendorEvidence) try {
    $completedAssessments = $db->fetchAll(
        "SELECT a.id, a.completed_at, t.name as template_name, t.id as template_id
         FROM vendor_assessments a
         JOIN assessment_templates t ON a.template_id = t.id
         WHERE a.vendor_request_id = :id AND a.status = 'completed' AND t.category = 'vendor_assessment'
         ORDER BY a.completed_at DESC LIMIT 5",
        [':id' => $vendorId]
    );
    // Onboarding role visibility: don't surface restricted answers in this report.
    $dsViewerGroups = $acl->getUserGroups();
    $dsViewerSuper = (bool)$session->get('is_super_admin');
    foreach ($completedAssessments as $ca) {
        $sections = $assessmentService->getSections($ca['template_id']);
        $responses = $assessmentService->getResponses($ca['id']);
        $dsCustomMaps = $assessmentService->getOnboardingCustomMaps($ca['template_id']);
        $totalAnswered = 0;
        $totalQuestions = 0;
        $sectionCount = count($sections);
        foreach ($sections as $section) {
            if (!VendorAssessmentService::roleCanSee($section['visible_roles'] ?? null, $section['editable_roles'] ?? null, $dsViewerGroups, $dsViewerSuper, isset($dsCustomMaps['sections'][(int)$section['id']]))) continue;
            $questions = $assessmentService->getQuestions($section['id'], $ca['id']);
            $totalQuestions += count($questions);
            $sectionName = strtolower($section['name'] ?? '');
            foreach ($questions as $q) {
                if (!VendorAssessmentService::roleCanSee($q['visible_roles'] ?? null, $q['editable_roles'] ?? null, $dsViewerGroups, $dsViewerSuper, isset($dsCustomMaps['questions'][(int)$q['id']]))) continue;
                $qId = $q['id'];
                $hasAnswer = isset($responses[$qId]) && ($responses[$qId]['response_value'] ?? '') !== '';
                if ($hasAnswer) $totalAnswered++;
                if (!$hasAnswer) continue;
                $rawVal = $responses[$qId]['response_value'];
                if (in_array($q['question_type'] ?? '', ['checkbox', 'button_group_multi'])) {
                    $decoded = json_decode($rawVal, true);
                    if (is_array($decoded)) $rawVal = implode(', ', $decoded);
                }
                // Only collect short answers for keyword matching
                if (mb_strlen($rawVal) > 100) continue;
                $qText = strtolower($q['question_text'] ?? '');
                $searchText = $sectionName . ' ' . $qText;
                foreach ($domainKeywords as $domain => $keywords) {
                    foreach ($keywords as $kw) {
                        if (stripos($searchText, $kw) !== false) {
                            // Keep first match per domain (most relevant)
                            if (!isset($vendorClaims[$domain])) {
                                $vendorClaims[$domain] = [
                                    'answer' => $rawVal,
                                    'question' => $q['question_text'] ?? '',
                                ];
                            }
                            break 2;
                        }
                    }
                }
            }
        }
        $assessmentMeta[] = [
            'template_name' => $ca['template_name'],
            'completed_at'  => $ca['completed_at'],
            'sections'      => $sectionCount,
            'answered'      => $totalAnswered,
            'total'         => $totalQuestions,
        ];
    }
} catch (Exception $e) {}

// --- VSM: Extract text from vendor-supplied PDF documents ---
$vsmExcerpts = []; // ['doc_name' => ..., 'doc_type' => ..., 'text' => ...]
if ($showVendorEvidence) try {
    $vsmDocs = $db->fetchAll(
        "SELECT id, document_type, certification_type, contract_name, description,
                original_filename, mime_type, encrypted_data
         FROM vendor_documents
         WHERE vendor_request_id = :id AND is_active = 1
           AND mime_type = 'application/pdf'
           AND document_type <> 'contract' -- agreements and signature records say nothing about security
         ORDER BY created_at DESC LIMIT 5",
        [':id' => $vendorId]
    );
    foreach ($vsmDocs as $doc) {
        $tmpFile = null;
        $tmpOut = null;
        try {
            $decrypted = $encryption->decryptRaw($doc['encrypted_data']);
            if (empty($decrypted)) continue;

            $tmpFile = tempnam(sys_get_temp_dir(), 'vsm_');
            file_put_contents($tmpFile, $decrypted);
            unset($decrypted); // free memory

            $tmpOut = $tmpFile . '.txt';
            // Use proc_open (exec is disabled in php-hardening.ini). Pipes only:
            // under Apache, open_basedir refuses a ['file', '/dev/null'] descriptor,
            // so proc_open failed and every excerpt was silently empty. The timeout
            // stops a hostile PDF from hanging the page.
            $cmd = ['/usr/bin/timeout', '-k', '5', '30', '/usr/bin/pdftotext', '-l', '5', '-enc', 'UTF-8', $tmpFile, $tmpOut];
            $desc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
            $proc = proc_open($cmd, $desc, $pipes);
            $retCode = 1;
            if (is_resource($proc)) {
                fclose($pipes[0]);
                stream_get_contents($pipes[1]); fclose($pipes[1]);
                stream_get_contents($pipes[2]); fclose($pipes[2]);
                $retCode = proc_close($proc);
            }

            if ($retCode === 0 && file_exists($tmpOut)) {
                $extractedText = file_get_contents($tmpOut);
                $extractedText = mb_substr($extractedText, 0, 5000);
                $extractedText = preg_replace('/\s+/', ' ', trim($extractedText));

                if (mb_strlen($extractedText) > 50) {
                    // Determine document label
                    $docLabel = $doc['original_filename'];
                    if (!empty($doc['certification_type'])) {
                        $docLabel = $doc['certification_type'];
                    } elseif (!empty($doc['contract_name'])) {
                        $docLabel = $doc['contract_name'];
                    }

                    $vsmExcerpts[] = [
                        'doc_name' => $docLabel,
                        'doc_type' => $doc['document_type'],
                        'text'     => $extractedText,
                    ];

                    // Keyword-match extracted text against security domains
                    $lowerText = strtolower($extractedText);
                    foreach ($domainKeywords as $domain => $keywords) {
                        foreach ($keywords as $kw) {
                            $pos = stripos($lowerText, $kw);
                            if ($pos !== false) {
                                // Extract ~100 char snippet around keyword
                                $start = max(0, $pos - 40);
                                $snippet = mb_substr($extractedText, $start, 100);
                                $snippet = trim($snippet);
                                if ($start > 0) $snippet = '...' . $snippet;
                                if ($start + 100 < mb_strlen($extractedText)) $snippet .= '...';

                                // Only set VSM if not already set for this domain
                                if (!isset($vendorClaims[$domain]['vsm_answer'])) {
                                    if (!isset($vendorClaims[$domain])) {
                                        $vendorClaims[$domain] = [
                                            'answer'   => '',
                                            'question' => '',
                                            'source'   => 'VSM',
                                        ];
                                    }
                                    $vendorClaims[$domain]['vsm_answer'] = $snippet;
                                    $vendorClaims[$domain]['vsm_source'] = $docLabel;
                                }
                                break; // one match per domain per document is enough
                            }
                        }
                    }
                }
            }
        } catch (Exception $e2) {
            // Skip this document on error
        } finally {
            if ($tmpFile && file_exists($tmpFile)) @unlink($tmpFile);
            if ($tmpOut && file_exists($tmpOut)) @unlink($tmpOut);
        }
    }
} catch (Exception $e) {}

// Tag existing assessment claims with source
foreach ($vendorClaims as $domain => &$claim) {
    if (!isset($claim['source'])) {
        $claim['source'] = 'Assessment';
    }
}
unset($claim);

// --- AI Enabled Check (supports OpenWebUI or LibreChat) ---
$aiEnabled = false;
try {
    $aiEnabled = AIPlatformService::getInstance()->isEnabled();
} catch (Exception $e) {}

