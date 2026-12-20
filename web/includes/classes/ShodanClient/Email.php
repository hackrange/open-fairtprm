<?php
// ShodanClient: Category analyzer: email security. A trait of ShodanClient: methods only; its constants and properties
// stay on the class.

trait ShodanClientEmail
{
    /**
     * Analyzes email security posture via DNS records and port/banner data.
     * Weight: 15%
     *
     * @param bool $allIpsBehindCdn If true, all IPs are behind CDN/WAF (e.g. Cloudflare).
     *                              Skip email findings since CDN providers don't handle email.
     */
    private function analyzeEmailSecurity(array $dnsData, array $ports, array $banners, bool $allIpsBehindCdn = false): array
    {
        $score = 50;
        $findings = [];
        $c = 'email_security';

        if ($allIpsBehindCdn) {
            // CDN providers proxy web traffic only -- they don't handle email.
            // Skip port-based checks (SMTP) but still run DNS-based checks
            // (SPF, DMARC, DKIM, MX, MTA-STS, NS) since those are always relevant.
            $ports = [];
            $banners = [];
        }

        // Determine if Shodan has positive evidence that a mail server is running.
        // Only flag missing SPF/DMARC if we can confirm mail services are present.
        // MX records alone are NOT sufficient -- they're inherited from the apex domain
        // and don't indicate that a specific subdomain actually sends/receives email.
        // We need SMTP ports (25, 587, 465) to be open as positive evidence.
        $hasSmtpPort = in_array(25, $ports) || in_array(587, $ports) || in_array(465, $ports);

        // Only consider it a mail server if SMTP ports are actually open
        $hasMailServerEvidence = $hasSmtpPort;

        // SPF analysis using configurable points
        $spf = $dnsData['spf'] ?? null;
        if ($spf !== null) {
            if (stripos($spf, '+all') !== false) {
                $p = $this->pts($c, 'spf_plus_all');
                $score += $p;
                $findings[] = $this->makeFinding($c, 'spf_plus_all', 'negative', $p, 'high', 'SPF +all (Open Relay)', 'SPF record allows any server to send email for this domain', null, null, null, ['SPF Record' => $spf]);
            } elseif (stripos($spf, '-all') !== false) {
                $p = $this->pts($c, 'spf_hard_fail');
                $score += $p;
                $findings[] = $this->makeFinding($c, 'spf_hard_fail', 'positive', $p, 'high', 'SPF Hard Fail (-all)', 'SPF record with strict enforcement', null, null, null, ['SPF Record' => $spf]);
            } elseif (stripos($spf, '~all') !== false) {
                $p = $this->pts($c, 'spf_soft_fail');
                $score += $p;
                $findings[] = $this->makeFinding($c, 'spf_soft_fail', 'negative', $p, 'medium', 'SPF Soft Fail (~all)', 'SPF record uses soft fail (~all) instead of hard fail (-all) -- mail servers may still accept spoofed email', null, null, null, ['SPF Record' => $spf]);
            }
        } elseif ($hasMailServerEvidence) {
            // Only flag missing SPF if SMTP ports are open (positive evidence subdomain handles mail)
            $p = $this->pts($c, 'no_spf');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'no_spf', 'negative', $p, 'high', 'No SPF Record', 'No SPF record found -- domain vulnerable to email spoofing', null, null, null, ['DNS Query' => 'No TXT record containing v=spf1 found']);
        }

        // DMARC analysis
        $dmarc = $dnsData['dmarc'] ?? null;
        if ($dmarc !== null) {
            if (preg_match('/p\s*=\s*reject/i', $dmarc)) {
                $p = $this->pts($c, 'dmarc_reject');
                $score += $p;
                $findings[] = $this->makeFinding($c, 'dmarc_reject', 'positive', $p, 'high', 'DMARC Reject Policy', 'DMARC policy set to reject unauthenticated email', null, null, null, ['DMARC Record' => $dmarc]);
            } elseif (preg_match('/p\s*=\s*quarantine/i', $dmarc)) {
                $p = $this->pts($c, 'dmarc_quarantine');
                $score += $p;
                $findings[] = $this->makeFinding($c, 'dmarc_quarantine', 'positive', $p, 'high', 'DMARC Quarantine Policy', 'DMARC policy set to quarantine unauthenticated email', null, null, null, ['DMARC Record' => $dmarc]);
            } elseif (preg_match('/p\s*=\s*none/i', $dmarc)) {
                $p = $this->pts($c, 'dmarc_none');
                $score += $p;
                $findings[] = $this->makeFinding($c, 'dmarc_none', 'positive', $p, 'high', 'DMARC Monitor-Only', 'DMARC policy set to none (monitoring only)', null, null, null, ['DMARC Record' => $dmarc]);
            }
        } elseif ($hasMailServerEvidence) {
            // Only flag missing DMARC if SMTP ports are open (positive evidence subdomain handles mail)
            $p = $this->pts($c, 'no_dmarc');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'no_dmarc', 'negative', $p, 'high', 'No DMARC Record', 'No DMARC record found -- domain lacks email authentication policy', null, null, null, ['DNS Query' => 'No TXT record found at _dmarc subdomain']);
        }

        // DKIM
        if ($dnsData['dkim_found'] ?? false) {
            $p = $this->pts($c, 'dkim_found');
            $score += $p;
            $selector = $dnsData['dkim_selector'] ?? 'unknown';
            $findings[] = $this->makeFinding($c, 'dkim_found', 'positive', $p, 'high', 'DKIM Record Found', "DKIM record found (selector: {$selector})", null, null, null, ['DKIM Selector' => $selector, 'Record Found' => 'Yes']);
        }

        // Enterprise email gateway via MX records
        $mxRecords = $dnsData['mx_records'] ?? [];
        $gatewayDetected = false;
        $gatewayName = '';
        foreach ($mxRecords as $mx) {
            $mxLower = strtolower($mx);
            foreach (self::ENTERPRISE_EMAIL_GATEWAYS as $pattern => $name) {
                if (stripos($mxLower, $pattern) !== false) {
                    $gatewayDetected = true;
                    $gatewayName = $name;
                    break 2;
                }
            }
        }
        if ($gatewayDetected) {
            $p = $this->pts($c, 'enterprise_email_gateway');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'enterprise_email_gateway', 'positive', $p, 'high', 'Enterprise Email Gateway', "Email protected by {$gatewayName}", null, null, null, ['MX Records' => implode(', ', $mxRecords)]);
        }

        // MTA-STS
        if ($dnsData['has_mta_sts'] ?? false) {
            $p = $this->pts($c, 'mta_sts');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'mta_sts', 'positive', $p, 'high', 'MTA-STS Present', 'MTA Strict Transport Security is configured', null, null, null, ['MTA-STS Record' => 'Present']);
        }

        // Managed DNS
        $nsRecords = $dnsData['ns_records'] ?? [];
        $managedDns = false;
        $dnsProvider = '';
        foreach ($nsRecords as $ns) {
            $nsLower = strtolower($ns);
            foreach (self::MANAGED_DNS_PROVIDERS as $pattern => $name) {
                if (stripos($nsLower, $pattern) !== false) {
                    $managedDns = true;
                    $dnsProvider = $name;
                    break 2;
                }
            }
        }
        if ($managedDns) {
            $p = $this->pts($c, 'managed_dns');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'managed_dns', 'positive', $p, 'medium', 'Managed DNS Provider', "Using {$dnsProvider}", null, null, null, ['NS Records' => implode(', ', $nsRecords)]);
        }

        // Open SMTP relay (port 25)
        if (in_array(25, $ports)) {
            // Try to find SMTP banner for proof
            $smtpBanner = '';
            foreach ($banners as $banner) {
                if (($banner['port'] ?? 0) === 25) {
                    $smtpBanner = substr($banner['data'] ?? '', 0, 200);
                    break;
                }
            }
            $smtpProof = ['Port' => 25];
            if (!empty($smtpBanner)) {
                $smtpProof['SMTP Banner'] = $smtpBanner;
            }
            $p = $this->pts($c, 'open_smtp');
            $score += $p;
            $findings[] = $this->makeFinding($c, 'open_smtp', 'negative', $p, 'high', 'Open SMTP (Port 25)', 'SMTP port 25 is open -- potential for email relay abuse', null, null, null, $smtpProof);
        }

        return ['score' => max(0, min(100, $score)), 'findings' => $findings];
    }
}
