<?php
// BreachAlertService: AI breach research: batches, progress, retries, queries, prompt and response parsing. A trait of
// BreachAlertService: methods only; its constants and properties stay on the class.

trait BreachAlertServiceResearch
{
    /**
     * Get the configured batch size for breach/OSINT research.
     * Controls how many vendors are sent per AI call (default: 15).
     */
    public function getBatchSize(): int {
        $row = $this->db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'breach_scan_batch_size'");
        $size = (int)($row['config_value'] ?? 15);
        return max(5, min(50, $size));
    }

    /**
     * Update the scan progress message (visible to the UI via polling).
     */
    public function updateScanProgress(string $message): void {
        $this->setConfigValue('breach_scan_result', $message);
    }

    /**
     * Use the configured AI platform to research breaches for monitored entities.
     * Processes vendors in batches for comprehensive coverage with several hundred vendors.
     * Returns an array of structured alert objects or an error.
     *
     * @param callable|null $onProgress  Optional callback: fn(string $message) called between batches
     */
    public function runAIBreachResearch(?callable $onProgress = null): array {
        $aiService = AIPlatformService::getInstance();
        if (!$aiService->isEnabled()) {
            return ['success' => false, 'error' => 'AI platform is not enabled.'];
        }

        $context = $this->gatherMonitoringContext();

        if (empty($context['vendors']) && empty($context['subprocessors']) && empty($context['technologies'])) {
            return ['success' => true, 'alerts' => [], 'message' => 'No entities to monitor.'];
        }

        $batchSize = $this->getBatchSize();
        $vendors = $context['vendors'];
        $batches = array_chunk($vendors, $batchSize);
        $totalBatches = count($batches);
        $allAlerts = [];
        $batchErrors = [];

        // Shared context (subprocessors + technologies) goes in every batch
        $sharedContext = [
            'subprocessors' => $context['subprocessors'],
            'technologies'  => $context['technologies'],
        ];

        foreach ($batches as $batchIndex => $batchVendors) {
            $batchNum = $batchIndex + 1;
            $progressMsg = "Breach research: processing vendor batch {$batchNum}/{$totalBatches} (" . count($batchVendors) . " vendors)...";
            error_log("BreachAlertService: {$progressMsg}");

            if ($onProgress) {
                $onProgress($progressMsg);
            }

            // Build context for this batch
            $batchContext = array_merge($sharedContext, ['vendors' => $batchVendors]);

            // Only include technologies/subprocessors in the first batch to avoid
            // duplicate tech vulnerability alerts; subsequent batches focus on vendors
            if ($batchIndex > 0) {
                $batchContext['subprocessors'] = [];
                $batchContext['technologies']  = [];
            }

            $prompt = $this->buildResearchPrompt($batchContext);
            $searchQueries = $this->buildSearchQueries($batchContext);

            $result = $this->callAIWithRetry($aiService, $prompt, 'breach_research', null, $searchQueries);

            if (!$result['success']) {
                $batchErrors[] = "Batch {$batchNum}/{$totalBatches} failed: " . ($result['error'] ?? 'Unknown');
                error_log("BreachAlertService: Batch {$batchNum} failed — " . ($result['error'] ?? 'Unknown'));
                continue; // Don't abort the entire scan; try remaining batches
            }

            $batchAlerts = $this->parseAIResponse($result['content'], $batchContext);
            $allAlerts = array_merge($allAlerts, $batchAlerts);

            error_log("BreachAlertService: Batch {$batchNum} returned " . count($batchAlerts) . " alert(s)");

            // Brief delay between batches to avoid rate-limiting
            if ($batchNum < $totalBatches) {
                sleep(2);
            }
        }

        if (empty($allAlerts) && !empty($batchErrors)) {
            return ['success' => false, 'error' => 'All batches failed: ' . implode('; ', $batchErrors)];
        }

        return [
            'success'      => true,
            'alerts'       => $allAlerts,
            'batch_count'  => $totalBatches,
            'batch_errors' => $batchErrors,
        ];
    }

    /**
     * Call the AI platform with retry logic. Shared by breach and OSINT research.
     *
     * $searchQueries is forwarded to the active platform via $options. Passing
     * it from the breach path lets the Custom dispatcher (FairTPRM orchestrator)
     * pre-fetch /v1/safe-search hits and prepend them as evidence — matching
     * the way LibreChat agents transparently browse during a chat completion.
     * Other platforms ignore the option, so this is safe to always pass.
     */
    private function callAIWithRetry(AIPlatformService $aiService, string $prompt, string $purpose, ?string $systemPrompt = null, array $searchQueries = []): array {
        if ($systemPrompt === null) {
            $systemPrompt = 'You are a cybersecurity threat intelligence analyst. You ONLY report real, verified, credible security incidents and data breaches. Never fabricate incidents. If you cannot confirm an incident is real, do not include it. Every alert MUST include at least 2 credible source URLs from reputable cybersecurity news outlets, government advisories (CISA, NVD, CERT), or the affected organization\'s official disclosure.';
        }

        // OSINT calls use web search and need a longer timeout (8 min vs 5 min)
        $timeout = ($purpose === 'osint_research') ? 480 : 300;

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $prompt],
        ];
        $options = [
            'temperature' => 0.1,
            'max_tokens'  => 4000,
            'purpose'     => $purpose,
            'timeout'     => $timeout,
        ];
        if (!empty($searchQueries)) {
            $options['search_queries']     = $searchQueries;
            // Match the 7-day window enforced in buildResearchPrompt(). The
            // Custom dispatcher uses this to drop stale hits at the source so
            // the model never sees out-of-window evidence in the first place.
            $options['search_max_age_days'] = 7;
        }

        $maxAttempts = 3;
        $retryDelays = [2, 4];
        $result = null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $result = $aiService->chatCompletion($messages, $options);

            if ($result['success']) {
                break;
            }

            if ($attempt < $maxAttempts && $this->isRetryableError($result['error'] ?? '')) {
                error_log("BreachAlertService [{$purpose}]: Attempt {$attempt}/{$maxAttempts} failed ({$result['error']}), retrying in {$retryDelays[$attempt - 1]}s...");
                sleep($retryDelays[$attempt - 1]);
            } else {
                break;
            }
        }

        return $result;
    }

    /**
     * Build a bounded list of web-search queries for one batch of monitored
     * entities. The Custom platform uses these to pre-fetch evidence via the
     * orchestrator's /v1/safe-search; LibreChat/OpenWebUI ignore them.
     *
     * The cap keeps full-vendor scans within a reasonable time budget — at
     * roughly 1-2s per query, 12 per batch × 18 batches stays under 6 min of
     * search overhead.
     */
    private function buildSearchQueries(array $context): array {
        $queries = [];
        $maxPerBatch = 12;
        $window = date('Y-m'); // current month, for recency hinting in queries

        foreach ($context['technologies'] ?? [] as $t) {
            $name = trim($t['technology_name'] ?? '');
            if ($name !== '') {
                $queries[] = "\"{$name}\" CVE OR vulnerability OR exploited {$window}";
            }
        }
        foreach ($context['subprocessors'] ?? [] as $s) {
            $name = trim($s['subprocessor_name'] ?? '');
            if ($name !== '') {
                $queries[] = "\"{$name}\" data breach OR ransomware OR cyberattack {$window}";
            }
        }
        foreach ($context['vendors'] ?? [] as $v) {
            $name = trim($v['vendor_name'] ?? '');
            if ($name !== '') {
                $queries[] = "\"{$name}\" breach OR ransomware OR cyberattack OR vulnerability {$window}";
            }
        }

        if (count($queries) > $maxPerBatch) {
            $queries = array_slice($queries, 0, $maxPerBatch);
        }
        return $queries;
    }

    private function buildResearchPrompt(array $context): string {
        $vendorList = '';
        foreach ($context['vendors'] as $v) {
            $vendorList .= "  - {$v['vendor_name']} (domain: {$v['vendor_domain']}, tier: {$v['vendor_tier']})\n";
        }

        $subList = '';
        foreach ($context['subprocessors'] as $s) {
            $subList .= "  - {$s['subprocessor_name']}";
            if (!empty($s['subprocessor_domain'])) $subList .= " (domain: {$s['subprocessor_domain']})";
            $subList .= "\n";
        }

        $techList = '';
        foreach ($context['technologies'] as $t) {
            $techList .= "  - {$t['technology_name']} (category: {$t['technology_category']}, used by {$t['vendor_count']} vendor(s))\n";
        }

        $today = date('Y-m-d');

        // Calculate the date window
        $sevenDaysAgo = date('Y-m-d', strtotime('-7 days'));

        // Narratives a reviewer already threw out. Feeding these back stops the
        // model re-proposing the same story against the same vendor every week.
        $dismissedBlock = '';
        $dismissed = $this->getDismissedNarratives(40);
        if (!empty($dismissed)) {
            $lines = '';
            foreach ($dismissed as $d) {
                $lines .= "  - {$d['entity']}: \"{$d['title']}\"\n";
            }
            $dismissedBlock = <<<DISMISSED

PREVIOUSLY REJECTED AS FALSE POSITIVES - DO NOT REPORT THESE AGAIN:
A human analyst reviewed and dismissed each of the following. Do not re-report
any of them unless you have a NEW primary source, published in the date window
below, that names the entity explicitly.
{$lines}
DISMISSED;
        }

        return <<<PROMPT
Research and report any REAL, CREDIBLE, VERIFIED security breaches, data breaches, ransomware attacks, cyber attacks, or critical vulnerability disclosures that affect any of the following entities.

CRITICAL DATE REQUIREMENT: Only report incidents that were FIRST DISCLOSED or DISCOVERED between {$sevenDaysAgo} and {$today}. Do NOT report older incidents, even if they are still being discussed. Check the publication date of your source articles — if the earliest source is older than {$sevenDaysAgo}, do NOT include it. For example, a breach from 2023 or 2024 that appears in search results must be EXCLUDED even if it involves a monitored vendor.

MONITORED VENDORS:
{$vendorList}

MONITORED SUBPROCESSORS (Fourth Parties):
{$subList}

MONITORED TECHNOLOGIES (with vendor impact count):
{$techList}
{$dismissedBlock}
RULES:
1. ONLY report incidents you are confident are REAL and VERIFIED. Do not speculate or fabricate.
2. Each alert MUST have at least 2 credible source URLs (news articles, CVE databases, CISA advisories, vendor disclosures, etc.)
3. ALL source URLs MUST be dated between {$sevenDaysAgo} and {$today}. If you cannot find sources from the last 7 days, the incident is too old — do not include it.
4. Do NOT report vulnerabilities unless they are actively exploited or have a CVSS score >= 7.0
5. For technology vulnerabilities, note how many of our vendors use that technology (vendor_count from the list above)
6. If no credible incidents from the last 7 days are found, return an empty alerts array

SOURCE QUALITY - THIS IS WHERE MOST BAD ALERTS COME FROM:
7. Every source URL MUST be a link to ONE article about THIS specific incident.
   Do NOT cite, and do NOT count toward the 2-source minimum:
     - rolling "data breaches of 2026" / "recent breaches" / "breach roundup" /
       "week in breach" / "updated list" listicle pages. These pages name dozens
       of unrelated companies and are re-dated continuously, so their freshness
       means nothing. Citing one is not evidence that OUR vendor is on it.
     - site homepages or section indexes (https://www.securityweek.com/,
       https://thehackernews.com/, https://www.cisa.gov/news-events/cybersecurity-advisories).
       A homepage proves nothing about a specific incident.
   Each cited article will be fetched and checked. If the page does not name the
   affected entity, the alert is discarded and the scan is recorded as having
   produced a false positive.

NAME COLLISIONS - THE OTHER MAJOR SOURCE OF BAD ALERTS:
8. The monitored list above is NOT a list of companies that were breached. It is
   the list of companies we care about. If your search returns an incident at a
   company with a SIMILAR name, that is NOT a match. Do not report a SonicWall
   advisory against "Sonic Boom Wellness", a "The Miller Group" ransomware post
   against "Miller Safety Consultants", or an "Unlimited Technology Systems"
   breach against "United Data Technologies".
9. "affected_entity" MUST be the exact name of the organization the SOURCE
   ARTICLE says was affected, and that name must also appear in your "title".
   If the source's subject is not one of the monitored entities, omit the alert.

Respond ONLY with valid JSON in this exact format (no markdown, no code fences, no explanation):
{
  "alerts": [
    {
      "title": "Brief descriptive title of the incident",
      "alert_type": "data_breach|cyber_attack|vulnerability|supply_chain|ransomware|other",
      "severity": "critical|high|medium|low",
      "affected_entity": "Name of affected vendor/subprocessor/technology",
      "affected_entity_type": "vendor|subprocessor|technology",
      "summary": "2-3 sentence factual summary of the incident, its impact, and any known scope",
      "source_urls": ["https://credible-source-1.com/article", "https://credible-source-2.com/article"]
    }
  ]
}

If there are no credible incidents to report, respond with: {"alerts": []}
PROMPT;
    }

    private function parseAIResponse(string $content, array $context): array {
        // Strip markdown code fences if present
        $content = preg_replace('/^```(?:json)?\s*/m', '', $content);
        $content = preg_replace('/\s*```\s*$/m', '', $content);
        $content = trim($content);

        $data = json_decode($content, true);

        // If direct decode fails, extract JSON object from surrounding prose
        if (!is_array($data) || !isset($data['alerts'])) {
            $firstBrace = strpos($content, '{');
            $lastBrace  = strrpos($content, '}');
            if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
                $jsonStr = substr($content, $firstBrace, $lastBrace - $firstBrace + 1);
                $data = json_decode($jsonStr, true);
            }
        }

        if (!is_array($data) || !isset($data['alerts'])) {
            return [];
        }

        $alerts = [];
        foreach ($data['alerts'] as $raw) {
            if (empty($raw['title']) || empty($raw['affected_entity'])) continue;

            // Require at least 2 source URLs
            $urls = $raw['source_urls'] ?? [];
            if (!is_array($urls) || count($urls) < 2) continue;

            // Validate alert_type
            $validTypes = ['data_breach', 'cyber_attack', 'vulnerability', 'supply_chain', 'ransomware', 'osint_exposure', 'other'];
            $alertType = in_array($raw['alert_type'] ?? '', $validTypes) ? $raw['alert_type'] : 'other';

            // Validate severity
            $validSeverities = ['critical', 'high', 'medium', 'low'];
            $severity = in_array($raw['severity'] ?? '', $validSeverities) ? $raw['severity'] : 'medium';

            // Validate entity type
            $validEntityTypes = ['vendor', 'subprocessor', 'technology', 'organization'];
            $entityType = in_array($raw['affected_entity_type'] ?? '', $validEntityTypes) ? $raw['affected_entity_type'] : 'vendor';

            // Resolve affected vendor IDs and count
            $vendorIds = [];
            $vendorCount = 0;
            $affectedTech = null;

            if ($entityType === 'technology') {
                $affectedTech = $raw['affected_entity'];
                $affectedVendors = $this->getVendorsByTechnology($raw['affected_entity']);
                foreach ($affectedVendors as $av) {
                    $vendorIds[] = (int)$av['vendor_onboarding_id'];
                }
                $vendorCount = count($vendorIds);
            } elseif ($entityType === 'vendor') {
                $match = $this->findVendorByName($raw['affected_entity']);
                if ($match) {
                    $vendorIds[] = (int)$match['id'];
                    $vendorCount = 1;
                }
            }

            // Build AI analysis with fourth-party context
            $aiAnalysis = $raw['summary'] ?? '';
            if ($entityType === 'technology' && $vendorCount > 0) {
                $vendorNames = array_map(function ($av) { return $av['vendor_name']; }, $affectedVendors ?? []);
                $aiAnalysis .= "\n\nFourth-Party Impact: This technology is used by {$vendorCount} vendor(s) in your supply chain: " . implode(', ', $vendorNames) . '.';
            }

            $alerts[] = [
                'title'                => $this->stripAIMarkup($raw['title']),
                'alert_type'           => $alertType,
                'severity'             => $severity,
                'affected_entity'      => $this->stripAIMarkup($raw['affected_entity']),
                'affected_entity_type' => $entityType,
                'affected_vendor_ids'  => !empty($vendorIds) ? json_encode($vendorIds) : null,
                'affected_technology'  => $affectedTech,
                'vendor_count'         => $vendorCount,
                'source_urls'          => $urls,
                'summary'              => $this->stripAIMarkup($raw['summary'] ?? ''),
                'ai_analysis'          => $this->stripAIMarkup($aiAnalysis),
            ];
        }

        return $alerts;
    }

    /**
     * Determine if an error is retryable (timeouts, rate limits, server errors).
     */
    private function isRetryableError(string $error): bool {
        $error = strtolower($error);
        // Timeouts (cURL timeout, connection timeout)
        if (strpos($error, 'timeout') !== false || strpos($error, 'timed out') !== false) {
            return true;
        }
        // Rate limiting
        if (strpos($error, '429') !== false) {
            return true;
        }
        // Server errors (500, 502, 503, 504)
        if (preg_match('/\b(500|502|503|504)\b/', $error)) {
            return true;
        }
        return false;
    }
}
