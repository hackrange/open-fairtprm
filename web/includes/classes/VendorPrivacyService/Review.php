<?php
// VendorPrivacyService: Reviewing a domain, score increases and their alerts, recipients and score facts. A trait of
// VendorPrivacyService: methods only; its constants and properties stay on the class.

trait VendorPrivacyServiceReview
{
    /**
     * Review one domain. Returns ['outcome' => reviewed|unchanged|unknown,
     * 'privacy_risk', 'sharing_risk', 'ai_called' => bool, 'cost' => float].
     */
    public function reviewDomain(string $domain, string $name = '', bool $force = false): array
    {
        $domain = self::normDomain($domain);
        if ($domain === '') throw new InvalidArgumentException('Invalid domain');
        $prev = $this->db->fetchOne("SELECT * FROM vendor_privacy_reviews WHERE domain = :d", [':d' => $domain]);
        $grip = $this->gripData($domain);
        if ($name === '') $name = $grip['name'] ?? ($prev['vendor_name'] ?? $domain);

        // ---- 1-2. Collect policy documents --------------------------------
        $docs = $this->collectDocs($domain, $grip['refs'] ?? []);
        $cost = 0.0; $aiCalled = false;
        $method = $docs ? 'fetch' : 'none';

        // ---- 3. Web search for policy URLs, only when nothing was found ----
        if (!$this->hasPolicyDoc($docs) && $this->canSearch()) {
            $urls = $this->searchPolicyUrls($domain, $name, $cost);
            $aiCalled = true;
            foreach ($urls as $u) {
                if (count($docs) >= self::MAX_DOCS) break;
                $this->addDoc($docs, $u, 'search');
            }
            if ($this->hasPolicyDoc($docs)) $method = 'search';
        }

        // Fingerprint the policy documents only: homepages change constantly and
        // would force a fresh AI read every cycle. Homepage-only vendors fall back to it.
        $hashDocs = array_filter($docs, fn($d) => $d['kind'] !== 'homepage') ?: $docs;
        $hash = $hashDocs ? hash('sha256', implode("\n", array_map(fn($d) => $d['url'] . "\n" . $d['text'], $hashDocs))) : null;
        $now  = date('Y-m-d H:i:s');
        $next = date('Y-m-d H:i:s', time() + $this->intervalDays() * 86400);

        // ---- Unchanged policy: skip the AI read ----------------------------
        if (!$force && $prev && $hash !== null && $prev['policy_hash'] === $hash && $prev['status'] === 'ok'
            && $prev['evaluated_at'] && strtotime($prev['evaluated_at']) > time() - self::RECHECK_AI_DAYS * 86400) {
            $this->db->update('vendor_privacy_reviews', ['checked_at' => $now, 'next_due_at' => $next, 'attempts' => 0, 'last_error' => null], 'domain = :d', [':d' => $domain]);
            return ['outcome' => 'unchanged', 'privacy_risk' => $prev['privacy_risk'], 'sharing_risk' => $prev['sharing_risk'], 'ai_called' => $aiCalled, 'cost' => $cost];
        }

        // ---- 4. Extract facts with verified quotes -------------------------
        $facts = array_fill_keys(array_keys(self::FACTS), 'unknown');
        $evidence = [];
        $summary = '';
        if ($docs) {
            $ex = $this->extractFacts($domain, $name, $docs, $grip['answers'] ?? [], $cost);
            $aiCalled = true;
            [$facts, $evidence] = $this->verifyEvidence($ex['facts'], $ex['evidence'], $docs);
            [$facts, $evidence] = self::mergeProductKnowledge($facts, $evidence, $ex['product_knowledge'] ?? []);
            $summary = $ex['summary'];
        }
        // Grip's own answers fill facts the policy text did not settle.
        [$facts, $evidence] = $this->mergeGrip($facts, $evidence, $grip['answers'] ?? []);
        if ($method === 'none' && array_filter($facts, fn($v) => $v !== 'unknown')) $method = 'grip';

        [$privacy, $sharing] = self::scoreFacts($facts);
        $outcome = ($privacy === 'Unknown' && $sharing === 'Unknown') ? 'unknown' : 'reviewed';
        $cost = round($cost, 6);

        $row = [
            'domain'        => $domain,
            'vendor_name'   => mb_substr($name, 0, 255),
            'status'        => $outcome === 'unknown' ? 'unknown' : 'ok',
            'privacy_risk'  => $privacy,
            'sharing_risk'  => $sharing,
            'facts'         => json_encode($facts),
            'evidence'      => json_encode($evidence, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            'sources'       => json_encode(array_values(array_map(fn($d) => ['url' => $d['url'], 'kind' => $d['kind']], $docs)), JSON_UNESCAPED_SLASHES),
            'summary'       => mb_substr(mb_scrub($summary, 'UTF-8'), 0, 1000),
            'method'        => $method,
            'model'         => $aiCalled ? mb_substr($this->effectiveModel(), 0, 100) : null,
            'policy_hash'   => $hash,
            'evaluated_at'  => $now,
            'checked_at'    => $now,
            'next_due_at'   => $next,
            'attempts'      => 0,
            'last_error'    => null,
            'last_cost_usd' => $cost,
        ];
        $changed = !$prev || $prev['privacy_risk'] !== $privacy || $prev['sharing_risk'] !== $sharing;
        if ($prev) {
            // A rating change is kept so the UI can show what moved.
            if ($changed) {
                $row['previous_privacy_risk'] = $prev['privacy_risk'];
                $row['previous_sharing_risk'] = $prev['sharing_risk'];
                $row['risk_changed_at'] = $now;
                $inc = self::increase($prev, $privacy, $sharing);
                if ($inc) $this->increases[$domain] = $inc + ['domain' => $domain, 'vendor_name' => $name, 'evidence' => $evidence, 'summary' => $summary];
            }
            $this->db->update('vendor_privacy_reviews', $row, 'domain = :d', [':d' => $domain]);
        } else {
            $this->db->insert('vendor_privacy_reviews', $row);
        }
        if ($changed) {
            try {
                if ($this->onRatingChange) {
                    ($this->onRatingChange)($domain);
                } else {
                    $grip = new GripService();
                    if ($grip->writebackEnabled()) foreach ($grip->gripIdsForDomain($domain) as $gid) $grip->applyWriteback((string)$gid);
                }
            } catch (Throwable $e) {
                error_log('Privacy review Grip label update failed for ' . $domain . ': ' . $e->getMessage());
            }
        }
        $this->applyFileSharing($domain, $facts['file_upload']);
        return ['outcome' => $outcome, 'privacy_risk' => $privacy, 'sharing_risk' => $sharing, 'ai_called' => $aiCalled, 'cost' => $cost];
    }

    /**
     * How a re-review moved the ratings up, or null. Only a rise from a KNOWN
     * level counts (Low -> Medium/High, Medium -> High): a first rating, or one
     * out of Unknown, is not an increase, so the first pass never floods mail.
     */
    public static function increase(array $prev, string $privacy, string $sharing): ?array
    {
        $up = function ($old, $new) {
            return isset(self::RISK_RANK[$old], self::RISK_RANK[$new]) && self::RISK_RANK[$new] > self::RISK_RANK[$old];
        };
        $p = $up($prev['privacy_risk'] ?? '', $privacy);
        $s = $up($prev['sharing_risk'] ?? '', $sharing);
        if (!$p && !$s) return null;
        return ['privacy_from' => $prev['privacy_risk'], 'privacy_to' => $privacy, 'privacy_up' => $p,
                'sharing_from' => $prev['sharing_risk'], 'sharing_to' => $sharing, 'sharing_up' => $s];
    }

    /**
     * Email the rating increases to the Shadow SaaS alert recipients (Admin >
     * Email > Shadow SaaS). $trigger 'high' keeps only rises to High. Returns
     * ['sent' => n, 'changes' => n, 'error' => ?string].
     */
    public static function sendIncreaseAlerts(Database $db, array $increases): array
    {
        $out = ['sent' => 0, 'changes' => 0, 'error' => null];
        $cfg = [];
        foreach ($db->fetchAll("SELECT config_key, config_value FROM app_config WHERE config_key LIKE 'shadow_saas_alert_%'") as $r) $cfg[$r['config_key']] = (string)$r['config_value'];
        if (($cfg['shadow_saas_alert_enabled'] ?? '0') !== '1') return $out;
        if (($cfg['shadow_saas_alert_trigger'] ?? 'any') === 'high') {
            $increases = array_filter($increases, fn($c) => ($c['privacy_up'] && $c['privacy_to'] === 'High') || ($c['sharing_up'] && $c['sharing_to'] === 'High'));
        }
        $out['changes'] = count($increases);
        if (!$increases) return $out;
        $to = self::parseRecipients($cfg['shadow_saas_alert_recipients'] ?? '');
        if (!$to) { $out['error'] = 'no recipients'; return $out; }
        require_once __DIR__ . '/../EmailService.php';
        $mail = new EmailService($db, new Encryption());
        foreach ($to as $addr) {
            $r = $mail->sendPrivacyRiskIncrease(array_values($increases), $addr);
            if (!empty($r['success'])) $out['sent']++; else $out['error'] = $r['error'] ?? 'send failed';
        }
        return $out;
    }

    /** Comma/semicolon/newline separated list -> unique valid email addresses. */
    public static function parseRecipients(string $list): array
    {
        $out = [];
        foreach (preg_split('/[\s,;]+/', $list) as $a) {
            $a = strtolower(trim($a));
            if ($a !== '' && filter_var($a, FILTER_VALIDATE_EMAIL)) $out[$a] = true;
        }
        return array_keys($out);
    }

    /** Fixed rating rules over the verified facts: [privacy, sharing]. */
    public static function scoreFacts(array $f): array
    {
        $g = fn($k) => $f[$k] ?? 'unknown';
        if ($g('trains_on_customer_data') === 'yes' || $g('customer_content_license') === 'broad' || $g('sells_or_shares_for_advertising') === 'yes') {
            $privacy = 'High';
        } elseif ($g('trains_on_customer_data') === 'opt_out' || $g('shares_with_third_parties') === 'yes' || $g('retention') === 'indefinite') {
            $privacy = 'Medium';
        } elseif (array_filter(['trains_on_customer_data', 'customer_content_license', 'sells_or_shares_for_advertising', 'shares_with_third_parties', 'retention'], fn($k) => $g($k) !== 'unknown')) {
            $privacy = 'Low';
        } else {
            $privacy = 'Unknown';
        }
        if ($g('file_upload') === 'yes') {
            $sharing = ($g('ai_processes_files') === 'yes' || $g('external_file_sharing') === 'yes') ? 'High' : 'Medium';
        } elseif ($g('file_upload') === 'no') {
            $sharing = 'Low';
        } else {
            $sharing = 'Unknown';
        }
        return [$privacy, $sharing];
    }
}
