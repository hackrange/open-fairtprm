<?php
// cron/ai-queue.php helpers: turn a raw AI reply into the stored result for each job type. Declarations only;
// required by the job after the app boots and before the queue loop runs.

// =============================================================================
// POST-PROCESSING FUNCTIONS
// =============================================================================

/**
 * Post-process the raw AI response based on job type.
 * Each job type has its own parsing/validation logic.
 */
function postProcessResult(string $jobType, string $content, array $context): array
{
    switch ($jobType) {
        case 'fair_analysis':
            return postProcessFairAnalysis($content, $context);
        case 'contract_pricing':
            return postProcessContractPricing($content);
        case 'assessment_autofill':
            return postProcessAssessmentAutofill($content, $context);
        case 'detailed_summary':
            return postProcessDetailedSummary($content);
        case 'grc_assistant':
            return postProcessGrcAssistant($content, $context);
        case 'grc_suggest_control':
            return postProcessGrcSuggestControl($content, $context);
        case 'grc_report':
            return postProcessGrcReport($content);
        case 'grc_requirement_desc':
            return postProcessGrcRequirementDesc($content, $context);
        case 'coi_extract': // a certificate of insurance; stored on the vendor's COI record
            require_once APP_ROOT . '/includes/classes/VendorCoiService.php'; return VendorCoiService::applyAi(Database::getInstance(), $content, $context);
        default:
            throw new Exception("Unknown job type: {$jobType}");
    }
}

/**
 * Parse and validate FAIR analysis AI response.
 * Mirrors the validation logic from generate-fair-ai-analysis.php.
 */
function postProcessFairAnalysis(string $content, array $context): array
{
    // Strip markdown code fences
    $content = preg_replace('/```json\s*/i', '', $content);
    $content = preg_replace('/```\s*$/s', '', $content);
    $content = preg_replace('/```/', '', $content);
    $content = trim($content);

    // Extract JSON if there's extra text
    if ($content[0] !== '{') {
        $jsonStart = strpos($content, '{');
        $jsonEnd = strrpos($content, '}');
        if ($jsonStart !== false && $jsonEnd !== false) {
            $content = substr($content, $jsonStart, $jsonEnd - $jsonStart + 1);
        }
    }

    $aiEstimates = json_decode($content, true);

    if (!$aiEstimates || !isset($aiEstimates['annualized_loss_expectancy'])) {
        throw new Exception('AI returned an invalid response format. Please try again.');
    }

    // Validate and clamp values. TEF and vulnerability are bounded, then LEF is
    // RECOMPUTED server-side as TEF x vulnerability and capped at the real-world ceiling
    // of 1.0 -- we do not trust the model's own multiplication, and an LEF above one
    // material loss event/year for a single vendor is not realistic (published breach
    // base rates put it at ~0.05-0.15, poor-posture vendors ~0.3-0.5). ALE is then
    // recomputed from the capped LEF so the whole result stays internally consistent.
    // This mirrors FairCalculator's LEF_CEILING on the deterministic path.
    $aiEstimates['threat_event_frequency'] = max(0.01, min(6.0, floatval($aiEstimates['threat_event_frequency'] ?? 0.5)));
    $aiEstimates['vulnerability_score'] = max(0.01, min(0.6, floatval($aiEstimates['vulnerability_score'] ?? 0.2)));
    $aiEstimates['primary_loss_magnitude'] = max(0, floatval($aiEstimates['primary_loss_magnitude'] ?? 0));
    $aiEstimates['secondary_loss_magnitude'] = max(0, floatval($aiEstimates['secondary_loss_magnitude'] ?? 0));

    // Hold the loss magnitudes to within 20% of the server's pre-computed values
    // (record costs on the calculator's sublinear scale), as the prompt instructs,
    // then apply the admin's per-incident ceiling, so the AI cannot re-inflate
    // losses with a linear per-record multiplication.
    foreach (['primary_loss_magnitude' => 'expected_primary', 'secondary_loss_magnitude' => 'expected_secondary'] as $k => $ck) {
        if (isset($context[$ck])) {
            $exp = max(0, floatval($context[$ck]));
            $aiEstimates[$k] = max($exp * 0.8, min($exp * 1.2, $aiEstimates[$k]));
        }
    }
    $maxLM = floatval($context['max_loss_magnitude'] ?? 0);
    $lm = $aiEstimates['primary_loss_magnitude'] + $aiEstimates['secondary_loss_magnitude'];
    if ($maxLM > 0 && $lm > $maxLM) {
        $f = $maxLM / $lm;
        $aiEstimates['primary_loss_magnitude'] *= $f;
        $aiEstimates['secondary_loss_magnitude'] *= $f;
        $aiEstimates['incident_cap_applied'] = true;
    }

    $aiEstimates['loss_event_frequency'] = min(1.0, $aiEstimates['threat_event_frequency'] * $aiEstimates['vulnerability_score']);
    $lossMagnitude = $aiEstimates['primary_loss_magnitude'] + $aiEstimates['secondary_loss_magnitude'];
    $aiEstimates['annualized_loss_expectancy'] = $aiEstimates['loss_event_frequency'] * $lossMagnitude;

    $validRiskLevels = ['Very Low', 'Low', 'Medium', 'High', 'Very High', 'Critical'];
    if (!in_array($aiEstimates['risk_level'] ?? '', $validRiskLevels)) {
        $aiEstimates['risk_level'] = 'Medium';
    }

    $validConfidence = ['Low', 'Medium', 'High'];
    if (!in_array($aiEstimates['confidence'] ?? '', $validConfidence)) {
        $aiEstimates['confidence'] = 'Medium';
    }

    $aiEstimates['reasoning'] = strval($aiEstimates['reasoning'] ?? 'No reasoning provided.');

    // Apply revenue cap
    $maxALE = floatval($context['max_ale'] ?? 0);
    if ($maxALE > 0 && $aiEstimates['annualized_loss_expectancy'] > $maxALE) {
        $aiEstimates['annualized_loss_expectancy'] = $maxALE;
        $aiEstimates['revenue_cap_applied'] = true;
    }

    // Enforce low-risk cap
    if (!empty($context['is_low_risk_capped'])) {
        $aiEstimates['primary_loss_magnitude'] = 0;
        $aiEstimates['secondary_loss_magnitude'] = 0;
        $aiEstimates['annualized_loss_expectancy'] = min($aiEstimates['annualized_loss_expectancy'], 1000);
        $aiEstimates['risk_level'] = 'Very Low';
        $aiEstimates['recommended_cyber_insurance'] = min($aiEstimates['recommended_cyber_insurance'], 3000);
        $aiEstimates['low_risk_cap_applied'] = true;
    }

    // Derive insurance and risk level from the FINAL (post-cap) ALE so the headline
    // number, the recommended cover, and the risk label can never disagree. Thresholds
    // mirror FairCalculator::determineRiskLevel.
    $ale = $aiEstimates['annualized_loss_expectancy'];
    if (empty($aiEstimates['low_risk_cap_applied'])) {
        $aiEstimates['recommended_cyber_insurance'] = $ale * 3;
    }
    if      ($ale < 1000)    { $aiEstimates['risk_level'] = 'Very Low'; }
    elseif  ($ale < 10000)   { $aiEstimates['risk_level'] = 'Low'; }
    elseif  ($ale < 50000)   { $aiEstimates['risk_level'] = 'Medium'; }
    elseif  ($ale < 250000)  { $aiEstimates['risk_level'] = 'High'; }
    elseif  ($ale < 1000000) { $aiEstimates['risk_level'] = 'Very High'; }
    else                     { $aiEstimates['risk_level'] = 'Critical'; }

    return ['success' => true, 'ai_estimates' => $aiEstimates];
}

/**
 * Parse and validate contract pricing AI response.
 * Mirrors the validation logic from contract-pricing-ai-extract.php.
 */
function postProcessContractPricing(string $content): array
{
    // Strip markdown fences
    $content = preg_replace('/```json\s*/i', '', $content);
    $content = preg_replace('/```\s*$/s', '', $content);
    $content = preg_replace('/```/', '', $content);
    $content = trim($content);

    $firstBrace = strpos($content, '{');
    $lastBrace = strrpos($content, '}');
    if ($firstBrace === false || $lastBrace === false) {
        throw new Exception('AI returned an invalid response. Please try again.');
    }

    $jsonStr = substr($content, $firstBrace, $lastBrace - $firstBrace + 1);
    $parsed = json_decode($jsonStr, true);

    if (!$parsed || !is_array($parsed)) {
        throw new Exception('AI returned an invalid response. Please try again.');
    }

    // Validate and sanitize fields
    $validFields = [
        'contractId', 'systemOfRecordLink', 'renewalType', 'billingFrequency',
        'renewalNoticeWindow', 'terminationRights', 'annualFee', 'unitPrice',
        'includedUnits', 'overagePrice', 'oneTimeFees', 'priceIncreaseCap', 'renewalUplift'
    ];

    $validRenewalTypes = ['Auto-Renew', 'Manual', 'Evergreen'];
    $validBillingFrequencies = ['Monthly', 'Quarterly', 'Annually'];
    $validRenewalUplift = ['Y', 'N'];
    $numericFields = ['annualFee', 'unitPrice', 'includedUnits', 'overagePrice', 'oneTimeFees', 'priceIncreaseCap'];

    $pricing = [];
    foreach ($validFields as $field) {
        if (!isset($parsed[$field]) || $parsed[$field] === '' || $parsed[$field] === null) {
            continue;
        }

        $val = $parsed[$field];

        if ($field === 'renewalType' && !in_array($val, $validRenewalTypes, true)) continue;
        if ($field === 'billingFrequency' && !in_array($val, $validBillingFrequencies, true)) continue;
        if ($field === 'renewalUplift' && !in_array($val, $validRenewalUplift, true)) continue;

        if (in_array($field, $numericFields)) {
            $val = preg_replace('/[^0-9.\-]/', '', (string)$val);
            if ($val === '' || !is_numeric($val)) continue;
        }

        if (is_string($val)) {
            $val = trim($val);
            if ($val === '' || strtolower($val) === 'n/a' || strtolower($val) === 'not specified') continue;
        }

        $pricing[$field] = (string)$val;
    }

    return ['success' => true, 'pricing' => $pricing, 'filled' => count($pricing)];
}

/**
 * Parse and validate assessment autofill AI response.
 * Mirrors the validation logic from assessment-ai-autofill.php.
 * Note: actual DB saves happen back in the web endpoint after polling.
 */
function postProcessAssessmentAutofill(string $content, array $context): array
{
    // Strip markdown fences
    $content = preg_replace('/```json\s*/i', '', $content);
    $content = preg_replace('/```\s*$/s', '', $content);
    $content = preg_replace('/```/', '', $content);
    $content = trim($content);

    $firstBrace = strpos($content, '{');
    $lastBrace = strrpos($content, '}');
    $parsed = $firstBrace === false || $lastBrace === false ? null
        : json_decode(substr($content, $firstBrace, $lastBrace - $firstBrace + 1), true);
    if (!isset($parsed['answers']) && preg_match_all('/\{\s*"id"\s*:\s*\d+\s*,\s*"value"\s*:\s*(?:"(?:[^"\\\\]|\\\\.)*"|\[[^\[\]]*\]|[\d.]+)\s*(?:,\s*"inferred"\s*:\s*(?:true|false)\s*)?\}/s', $content, $m)) {
        // The answer was cut off at the output limit: the complete entries before the cut are good
        $parsed = ['answers' => array_values(array_filter(array_map(fn($j) => json_decode($j, true), $m[0])))];
    }

    if (!$parsed || !isset($parsed['answers']) || !is_array($parsed['answers'])) {
        throw new Exception('AI returned an invalid response format. Please try again.');
    }

    // Validate answers against the question metadata stored in context
    $unansweredQuestions = $context['unanswered_questions'] ?? [];
    $validatedAnswers = [];
    $skipped = 0;

    foreach ($parsed['answers'] as $answer) {
        $questionId = intval($answer['id'] ?? 0);
        $value = $answer['value'] ?? null;

        if (!$questionId || !isset($unansweredQuestions[$questionId])) {
            $skipped++;
            continue;
        }

        $q = $unansweredQuestions[$questionId];
        $qType = $q['question_type'];

        $validOptions = [];
        if (!empty($q['options']) && is_array($q['options'])) {
            $validOptions = array_map(function($opt) {
                return is_array($opt) ? ($opt['value'] ?? $opt['label'] ?? '') : $opt;
            }, $q['options']);
        }
        // The option as it is spelled in the template: a model may change case, spaces or the kind of quote
        $plain = fn($v) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', strtr((string)$v, ["\u{2019}" => "'", "\u{2018}" => "'", "\u{201C}" => '"', "\u{201D}" => '"', "\u{2013}" => '-']))));
        $asOption = function ($v) use ($validOptions, $plain) {
            foreach ($validOptions as $o) if (is_scalar($v) && $plain($o) === $plain($v)) return $o;
            return null;
        };

        // Skip empty values and non-answers ("Not applicable" is an answer where the question offers it)
        if ($value === null || $value === '') {
            $skipped++;
            continue;
        }
        if (is_string($value) && $asOption($value) === null) {
            $lowerVal = strtolower(trim($value));
            if (in_array($lowerVal, [
                'n/a', 'na', 'not specified', 'not specified in document',
                'not specified in documents', 'not available', 'not provided',
                'not found', 'not found in document', 'not found in documents',
                'not mentioned', 'not mentioned in document', 'not mentioned in documents',
                'unknown', 'none', 'none specified', 'not applicable',
            ]) || preg_match('/^not\s+(specified|provided|found|mentioned|available|stated|indicated)/i', $lowerVal)) {
                $skipped++;
                continue;
            }
        }

        // Validate based on question type
        if (in_array($qType, ['select', 'radio', 'button_group'], true)) {
            if ($validOptions && ($value = $asOption($value)) === null) {
                $skipped++;
                continue;
            }
        } elseif (in_array($qType, ['checkbox', 'button_group_multi'], true)) {
            // One value that is no option does not cost the others
            $value = array_values(array_filter((array)$value, 'is_scalar'));
            if ($validOptions) $value = array_values(array_unique(array_filter(array_map($asOption, $value), fn($v) => $v !== null)));
            if (!$value) {
                $skipped++;
                continue;
            }
            $value = json_encode($value);
        } elseif (is_array($value)) {
            $value = implode("\n", array_filter($value, 'is_scalar'));
            if ($value === '') continue;
        } elseif ($qType === 'number') {
            if (!is_numeric($value)) {
                $skipped++;
                continue;
            }
            $value = (string)$value;
        }

        $validatedAnswers[] = ['id' => $questionId, 'value' => $value] + (!empty($answer['inferred']) ? ['inferred' => true] : []);
    }

    return [
        'success' => true,
        'answers' => $validatedAnswers,
        'filled' => count($validatedAnswers),
        'skipped' => $skipped,
        'total' => intval($context['total_unanswered'] ?? 0),
    ];
}


/**
 * Post-process GRC assistant AI responses.
 * Handles: assistant_guidance, assistant_rewrite, assistant_explain,
 *          assistant_rewrite_and_recommend, refine_notes, requirement_detail.
 */
function postProcessGrcAssistant(string $content, array $context): array
{
    $action = $context['action'] ?? '';

    // Strip markdown fences
    $cleaned = preg_replace('/^```(?:json|html)?\s*/i', '', $content);
    $cleaned = preg_replace('/```\s*$/s', '', $cleaned);
    $cleaned = trim($cleaned);

    if ($action === 'assistant_rewrite_and_recommend') {
        $parsed = json_decode($cleaned, true);
        if ($parsed && isset($parsed['proposed_rewrite'])) {
            return ['success' => true, 'content' => $content, 'parsed' => $parsed];
        }
        return ['success' => true, 'content' => $content, 'parsed' => [
            'proposed_rewrite' => $content,
            'current_maturity' => '',
            'current_conformity' => '',
            'recommendations' => 'Could not parse recommendations. Please try again.'
        ]];
    }

    if ($action === 'refine_notes') {
        return ['success' => true, 'refined' => $cleaned];
    }

    if ($action === 'requirement_detail') {
        // Sanitize HTML
        $cleaned = preg_replace('/<\!DOCTYPE[^>]*>/i', '', $cleaned);
        $cleaned = preg_replace('/<\/?html[^>]*>/i', '', $cleaned);
        $cleaned = preg_replace('/<\/?head[^>]*>/i', '', $cleaned);
        $cleaned = preg_replace('/<\/?body[^>]*>/i', '', $cleaned);
        $cleaned = preg_replace('/<title[^>]*>.*?<\/title>/is', '', $cleaned);
        $allowed = '<h4><h5><p><ul><ol><li><strong><em><b><i><br><table><thead><tbody><tr><th><td>';
        $cleaned = aiHtmlAllowList($cleaned, $allowed);
        return [
            'success' => true,
            'content' => $cleaned,
            'requirement_ref' => $context['requirement_ref'] ?? '',
            'requirement_title' => $context['requirement_title'] ?? '',
            'framework' => $context['framework'] ?? '',
        ];
    }

    // assistant_guidance, assistant_rewrite, assistant_explain
    return ['success' => true, 'content' => $cleaned];
}

/**
 * Post-process GRC suggest control AI response (JSON).
 */
function postProcessGrcSuggestControl(string $content, array $context): array
{
    $content = preg_replace('/^```(?:json)?\s*/i', '', $content);
    $content = preg_replace('/```\s*$/s', '', $content);
    $content = trim($content);

    $suggestion = json_decode($content, true);
    if (!$suggestion || !is_array($suggestion)) {
        throw new Exception('AI returned an invalid response. Please try again.');
    }

    $validTypes = ['preventive', 'detective', 'corrective', 'directive'];
    $validCategories = ['technical', 'administrative', 'physical'];
    $validStatuses = ['planned', 'in_progress', 'implemented', 'not_applicable'];
    $validFrequencies = ['continuous', 'daily', 'weekly', 'monthly', 'quarterly', 'annually', 'ad_hoc'];
    $validRiskLevels = ['low', 'medium', 'high', 'critical'];

    $requirementTitle = $context['requirement_title'] ?? '';

    return ['success' => true, 'suggestion' => [
        'title' => substr(trim($suggestion['title'] ?? $requirementTitle), 0, 500),
        'description' => trim($suggestion['description'] ?? ''),
        'control_type' => in_array($suggestion['control_type'] ?? '', $validTypes) ? $suggestion['control_type'] : 'preventive',
        'control_category' => in_array($suggestion['control_category'] ?? '', $validCategories) ? $suggestion['control_category'] : 'technical',
        'implementation_status' => in_array($suggestion['implementation_status'] ?? '', $validStatuses) ? $suggestion['implementation_status'] : 'planned',
        'frequency' => in_array($suggestion['frequency'] ?? '', $validFrequencies) ? $suggestion['frequency'] : 'ad_hoc',
        'risk_level' => in_array($suggestion['risk_level'] ?? '', $validRiskLevels) ? $suggestion['risk_level'] : 'medium',
    ]];
}

/**
 * Keep only the listed tags in AI-written HTML and drop every attribute from the tags that stay.
 */
function aiHtmlAllowList(string $html, string $allowed): string
{
    $html = strip_tags(trim($html), $allowed);
    return (string)preg_replace('/<(\w+)[^>]*>/', '<$1>', $html);
}

/**
 * Sanitize GRC report sections written by the AI: plain-text titles, allow-listed tags without attributes.
 * Also used when a stored job result is read back, so results saved before this check are covered.
 */
function sanitizeGrcReportSections(array $sections): array
{
    // The formatting the report editor and its PDF export keep; no links, images or styling.
    $allowed = '<h1><h2><h3><h4><h5><h6><p><br><strong><em><b><i><u><ul><ol><li><table><thead><tbody><tr><th><td>'
        . '<blockquote><hr><sub><sup>';
    $clean = [];
    foreach ($sections as $key => $section) {
        if (!is_array($section) || !isset($section['content']) || !is_string($section['content'])) {
            continue;
        }
        $content = aiHtmlAllowList($section['content'], $allowed);
        if ($content === '') {
            continue;
        }
        $title = isset($section['title']) && is_scalar($section['title']) ? trim(strip_tags((string)$section['title'])) : '';
        $clean[$key] = [
            'title' => $title !== '' ? $title : ucfirst(str_replace('_', ' ', strip_tags((string)$key))),
            'content' => $content,
        ];
    }
    return $clean;
}

/**
 * Post-process GRC report AI response (JSON with sections).
 */
function postProcessGrcReport(string $content): array
{
    $content = preg_replace('/^```(?:json)?\s*/i', '', $content);
    $content = preg_replace('/```\s*$/s', '', $content);
    $content = trim($content);

    $parsed = json_decode($content, true);
    $sections = ($parsed && is_array($parsed)) ? sanitizeGrcReportSections($parsed) : [];
    return ['success' => true, 'sections' => $sections];
}

/**
 * Post-process GRC requirement description AI response.
 * Saves the result directly to the database.
 */
function postProcessGrcRequirementDesc(string $content, array $context): array
{
    $raw = trim($content);
    $title = $context['current_title'] ?? '';
    $desc = $raw;
    $reqId = (int)($context['requirement_id'] ?? 0);

    if (preg_match('/^Title:\s*(.+)/mi', $raw, $tm)) {
        $title = trim($tm[1]);
    }
    if (preg_match('/^Description:\s*(.+)/mi', $raw, $dm)) {
        $desc = trim($dm[1]);
    }

    if ($reqId > 0) {
        $db = Database::getInstance();
        $db->query(
            'UPDATE grc_framework_requirements SET title = :title, description = :desc, updated_at = NOW() WHERE id = :id',
            [':title' => $title, ':desc' => $desc, ':id' => $reqId]
        );
    }

    return ['success' => true, 'id' => $reqId, 'title' => $title, 'description' => $desc];
}

/**
 * Parse and sanitize detailed summary AI response (HTML output).
 * Mirrors the validation logic from generate-detailed-summary.php.
 */
function postProcessDetailedSummary(string $content): array
{
    // Clean up markdown fences and stray HTML wrappers
    $content = preg_replace('/```html\s*/i', '', $content);
    $content = preg_replace('/```\s*$/s', '', $content);
    $content = preg_replace('/```/s', '', $content);
    $content = preg_replace('/<\!DOCTYPE[^>]*>/i', '', $content);
    $content = preg_replace('/<\/?html[^>]*>/i', '', $content);
    $content = preg_replace('/<\/?head[^>]*>/i', '', $content);
    $content = preg_replace('/<\/?body[^>]*>/i', '', $content);
    $content = preg_replace('/<title[^>]*>.*?<\/title>/is', '', $content);

    // Sanitize: allow only safe tags
    $allowed = '<h3><h4><h5><p><ul><ol><li><strong><em><b><i><br><table><thead><tbody><tr><th><td>';
    $content = aiHtmlAllowList($content, $allowed);

    return ['success' => true, 'summary' => $content];
}
