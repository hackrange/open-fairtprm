<?php
// vendor-onboarding: data for the embedded procurement summary report.
    if ($isProcurementOnly) {
        // Combined Score
        $combinedScore = $srsService->getCombinedScore($request);

        // Score Trends (1 year)
        $ugTrend = $srsService->getScoreTrend($requestId, 365);
        $shTrend = [];
        try { $shTrend = $shodanService->getScoreTrend($requestId, 365); } catch (Exception $e) {}

        // Full risk details from UpGuard
        $risks = $latestScore ? $srsService->getRisksForScore($latestScore['id']) : [];
        $ugCategoryScores = [];
        if ($latestScore && !empty($latestScore['category_scores'])) {
            $ugCategoryScores = is_string($latestScore['category_scores'])
                ? json_decode($latestScore['category_scores'], true) : $latestScore['category_scores'];
            if (!is_array($ugCategoryScores)) $ugCategoryScores = [];
        }

        // Full findings from Shodan
        $shodanFindings = [];
        if ($shodanLatestScore) {
            try { $shodanFindings = $shodanService->getFindingsForScore($shodanLatestScore['id']); } catch (Exception $e) {}
        }
        $shCategoryScores = [];
        if ($shodanLatestScore && !empty($shodanLatestScore['category_scores'])) {
            $shCategoryScores = is_string($shodanLatestScore['category_scores'])
                ? json_decode($shodanLatestScore['category_scores'], true) : $shodanLatestScore['category_scores'];
            if (!is_array($shCategoryScores)) $shCategoryScores = [];
        }

        // Single latest FAIR Analysis (pick from already-fetched $vendorFairAnalyses)
        $fairAnalysis = null;
        if (!empty($vendorFairAnalyses)) {
            foreach ($vendorFairAnalyses as $fa) {
                if ($fa['status'] === 'completed') { $fairAnalysis = $fa; break; }
            }
            if (!$fairAnalysis) $fairAnalysis = $vendorFairAnalyses[0];
        }

        // Technologies (deduplicated, filter out version-only names)
        $rawTechs = [];
        try {
            $rawTechs = $db->fetchAll(
                'SELECT DISTINCT technology_name, technology_category, technology_version
                 FROM vendor_technologies
                 WHERE vendor_onboarding_id = :id AND is_current = 1
                 ORDER BY technology_category, technology_name',
                [':id' => $requestId]
            );
        } catch (Exception $e) {}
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
            if ($name === '' || preg_match('/^\d[\d.]*$/', $name)) continue;
            $key = strtolower($name);
            if (isset($techAliases[$key])) {
                $name = $techAliases[$key];
                $t['technology_name'] = $name;
                $key = strtolower($name);
            }
            if (isset($techCategoryOverrides[$key])) {
                $t['technology_category'] = $techCategoryOverrides[$key];
            }
            if (isset($seenTechNames[$key])) continue;
            $seenTechNames[$key] = true;
            $technologies[] = $t;
        }

        // Completed Assessments Count
        $assessmentCount = 0;
        try {
            $assessmentRow = $db->fetchOne(
                "SELECT COUNT(*) as cnt FROM vendor_assessments WHERE vendor_request_id = :id AND status = 'completed'",
                [':id' => $requestId]
            );
            $assessmentCount = (int)($assessmentRow['cnt'] ?? 0);
        } catch (Exception $e) {}

        // Certifications
        $certifications = [];
        try {
            $certifications = $db->fetchAll(
                "SELECT certification_type, certification_expiration_date, original_filename
                 FROM vendor_documents
                 WHERE vendor_request_id = :id AND document_type = 'certification' AND is_active = 1
                 ORDER BY certification_expiration_date DESC",
                [':id' => $requestId]
            );
        } catch (Exception $e) {}

        // Assessment Metadata & Vendor Claims
        require_once APP_ROOT . '/includes/classes/VendorAssessmentService.php';
        $procAssessmentService = new VendorAssessmentService();
        $assessmentMeta = [];
        $vendorClaims = [];
        $domainKeywords = [
            'tls_crypto'        => ['encrypt', 'tls', 'ssl', 'crypto', 'certificate', 'https'],
            'network_security'  => ['firewall', 'network', 'port', 'ids', 'ips', 'intrusion', 'segmentation'],
            'app_hardening'     => ['harden', 'waf', 'application security', 'secure development', 'sdlc', 'code review'],
            'email_security'    => ['email', 'phishing', 'spf', 'dkim', 'dmarc', 'spam'],
            'vuln_exposure'     => ['vulnerab', 'scan', 'patch', 'remediat', 'penetration', 'pentest', 'cve'],
            'certifications'    => ['certif', 'soc', 'iso', 'compliance', 'audit', 'attestation'],
        ];
        try {
            $completedAssessments = $db->fetchAll(
                "SELECT a.id, a.completed_at, t.name as template_name, t.id as template_id
                 FROM vendor_assessments a
                 JOIN assessment_templates t ON a.template_id = t.id
                 WHERE a.vendor_request_id = :id AND a.status = 'completed' AND t.category = 'vendor_assessment'
                 ORDER BY a.completed_at DESC LIMIT 5",
                [':id' => $requestId]
            );
            foreach ($completedAssessments as $ca) {
                $sections = $procAssessmentService->getSections($ca['template_id']);
                $responses = $procAssessmentService->getResponses($ca['id']);
                $totalAnswered = 0;
                $totalQuestions = 0;
                $sectionCount = count($sections);
                foreach ($sections as $section) {
                    $questions = $procAssessmentService->getQuestions($section['id'], $ca['id']);
                    $totalQuestions += count($questions);
                    $sectionName = strtolower($section['name'] ?? '');
                    foreach ($questions as $q) {
                        $qId = $q['id'];
                        $hasAnswer = isset($responses[$qId]) && ($responses[$qId]['response_value'] ?? '') !== '';
                        if ($hasAnswer) $totalAnswered++;
                        if (!$hasAnswer) continue;
                        $rawVal = $responses[$qId]['response_value'];
                        if (in_array($q['question_type'] ?? '', ['checkbox', 'button_group_multi'])) {
                            $decoded = json_decode($rawVal, true);
                            if (is_array($decoded)) $rawVal = implode(', ', $decoded);
                        }
                        if (mb_strlen($rawVal) > 100) continue;
                        $qText = strtolower($q['question_text'] ?? '');
                        $searchText = $sectionName . ' ' . $qText;
                        foreach ($domainKeywords as $domain => $keywords) {
                            foreach ($keywords as $kw) {
                                if (stripos($searchText, $kw) !== false) {
                                    if (!isset($vendorClaims[$domain])) {
                                        $vendorClaims[$domain] = [
                                            'answer' => $rawVal,
                                            'question' => $q['question_text'] ?? '',
                                            'source' => 'Assessment',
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

        // NIST CSF 2.0 Score Computation
        $nistIdentify = 0;
        if (count($technologies) > 0) $nistIdentify += 40;
        if ($fairAnalysis) $nistIdentify += 30;
        if (!empty($request['vendor_tier'])) $nistIdentify += 30;

        $nistProtect = 0;
        if (!empty($shCategoryScores)) {
            $protectCats = ['tls_crypto', 'app_hardening', 'email_security', 'network_security'];
            $protectSum = 0; $protectCount = 0;
            foreach ($protectCats as $cat) {
                if (isset($shCategoryScores[$cat])) {
                    $protectSum += (int)$shCategoryScores[$cat];
                    $protectCount++;
                }
            }
            $nistProtect = $protectCount > 0 ? round($protectSum / $protectCount) : 0;
        }

        $detectVuln = (int)($shCategoryScores['vuln_exposure'] ?? ($shCategoryScores ? 50 : 0)); // scanned, but not this area: neutral
        $detectMonitor = $latestScore ? 100 : 0;
        $nistDetect = round($detectVuln * 0.6 + $detectMonitor * 0.4);

        $nistRespond = 0;
        if ($assessmentCount > 0) $nistRespond += 50;
        $govAnswered = 0;
        try {
            $govRow = $db->fetchOne(
                "SELECT COUNT(DISTINCT ar.question_id) as cnt
                 FROM vendor_assessment_responses ar
                 JOIN vendor_assessments a ON ar.assessment_id = a.id
                 JOIN assessment_questions q ON ar.question_id = q.id
                 WHERE a.vendor_request_id = :id AND a.status = 'completed'
                   AND ar.response_value IS NOT NULL AND ar.response_value != ''",
                [':id' => $requestId]
            );
            $govAnswered = (int)($govRow['cnt'] ?? 0);
        } catch (Exception $e) {}
        if ($govAnswered > 0) $nistRespond += 50;

        $nistRecover = 0;
        if ($fairAnalysis) {
            $recommended = (float)($fairAnalysis['recommended_liability'] ?? 0);
            $actual = (float)($fairAnalysis['vendor_cyber_insurance_coverage'] ?? 0);
            if ($recommended > 0 && $actual > 0) {
                $coverageRatio = min(1.0, $actual / $recommended);
                $nistRecover += round($coverageRatio * 50);
            }
            $nistRecover += 50;
        } elseif ($assessmentCount > 0) {
            $nistRecover += 25;
        }

        $nistScores = [
            'Identify' => $nistIdentify, 'Protect' => $nistProtect,
            'Detect' => $nistDetect, 'Respond' => $nistRespond, 'Recover' => $nistRecover,
        ];

        // Severity Distribution (combined)
        $severityCounts = ['critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'info' => 0];
        foreach ($risks as $r) {
            $sev = strtolower($r['severity'] ?? 'info');
            if (isset($severityCounts[$sev])) $severityCounts[$sev]++;
        }
        if ($shodanLatestScore) {
            $severityCounts['critical'] += (int)($shodanLatestScore['critical_vulns'] ?? 0);
            $severityCounts['high'] += (int)($shodanLatestScore['high_vulns'] ?? 0);
            $severityCounts['medium'] += (int)($shodanLatestScore['medium_vulns'] ?? 0);
            $severityCounts['low'] += (int)($shodanLatestScore['low_vulns'] ?? 0);
        }

        // Prepare chart trend data
        $trendLabels = []; $ugTrendData = []; $shTrendData = [];
        $allDates = [];
        foreach ($ugTrend as $t) $allDates[$t['date']] = true;
        foreach ($shTrend as $t) $allDates[$t['date']] = true;
        ksort($allDates);
        $ugTrendMap = [];
        foreach ($ugTrend as $t) {
            $ugTrendMap[$t['date']] = $upguardMaxScore > 0 ? (int)floor(($t['score'] / $upguardMaxScore) * 100) : 0;
        }
        $shTrendMap = [];
        foreach ($shTrend as $t) $shTrendMap[$t['date']] = $t['score'];
        foreach ($allDates as $date => $_) {
            $trendLabels[] = $date;
            $ugTrendData[] = $ugTrendMap[$date] ?? null;
            $shTrendData[] = $shTrendMap[$date] ?? null;
        }

        // Signal filtering
        $negativeSignals = array_values(array_filter($shodanFindings, fn($f) => ($f['signal_type'] ?? '') === 'negative'));
        $positiveSignals = array_values(array_filter($shodanFindings, fn($f) => ($f['signal_type'] ?? '') === 'positive'));
        $highCVEs = array_values(array_filter($shodanFindings, fn($f) =>
            !empty($f['cve_id']) && ($f['cvss_score'] ?? 0) >= 7.0
        ));
        usort($highCVEs, fn($a, $b) => ($b['cvss_score'] ?? 0) <=> ($a['cvss_score'] ?? 0));
        $topRisks = array_values(array_filter($risks, fn($r) => in_array($r['severity'] ?? '', ['critical', 'high'])));

        // Grade helpers
        $ugGrade = $latestScore ? $srsService->calculateGrade(intval($latestScore['score'])) : null;
        $shGrade = $shodanLatestScore ? $shodanService->gradeOf($shodanLatestScore) : null;

        // Report metadata
        $headerColor = $theme['header_color'] ?? '#35a0a3';
        $logoUrl = $theme['logo_url'] ?? '';
        $reportDate = date('F j, Y');
        $reportTime = date('g:i A');

        // Grade color helper
        if (!function_exists('gradeClass')) {
            function gradeClass(string $grade): string {
                $map = ['A' => '#22c55e', 'B' => '#3b82f6', 'C' => '#f59e0b', 'D' => '#f97316', 'F' => '#ef4444'];
                return $map[$grade] ?? '#6b7280';
            }
        }
    }
