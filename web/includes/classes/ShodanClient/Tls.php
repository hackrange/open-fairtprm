<?php
// ShodanClient: Category analyzers: TLS and crypto. A trait of ShodanClient: methods only; its constants and properties
// stay on the class.

trait ShodanClientTls
{
    // =========================================================================
    // CATEGORY ANALYZERS
    // =========================================================================

    /**
     * Analyzes TLS/Crypto configuration across all banners.
     * Weight: 25%
     */
    private function analyzeTlsCrypto(array $banners, string $domain): array
    {
        $score = 50;
        $findings = [];

        // Track flags + source info + proof data for each signal
        $flags = [];
        $src = []; // $src['key'] = ['ip' => ..., 'sub' => ..., 'port' => ..., 'proof' => [...]]
        $hasStrongCiphersOnly = true;
        $observedCiphers = [];

        $strongCipherPatterns = ['ECDHE', 'AES', 'GCM', 'CHACHA20', 'POLY1305'];
        $weakCipherPatterns = ['RC4', '3DES', 'DES-CBC', 'NULL', 'EXPORT', 'anon'];

        foreach ($banners as $banner) {
            $ssl = $banner['ssl'] ?? null;
            if (!$ssl) {
                continue;
            }

            $ip = $banner['_ip'] ?? '';
            $port = $banner['port'] ?? 443;
            $hostnames = $banner['_hostnames'] ?? [$domain];
            $subdomain = $hostnames[0] ?? $domain;
            $bi = ['ip' => $ip, 'sub' => $subdomain, 'port' => $port];

            // Helper to record first source + proof for a flag, accumulating subdomains
            $setFlag = function(string $key, array $proof = []) use (&$flags, &$src, $bi) {
                if (empty($flags[$key])) {
                    $flags[$key] = true;
                    $src[$key] = $bi;
                    $src[$key]['proof'] = $proof;
                    $src[$key]['allSubs'] = !empty($bi['sub']) ? [$bi['sub']] : [];
                } else {
                    $sub = $bi['sub'] ?? '';
                    if (!empty($sub) && !in_array($sub, $src[$key]['allSubs'])) {
                        $src[$key]['allSubs'][] = $sub;
                    }
                }
            };

            // Check TLS versions
            // Shodan prefixes disabled protocols with '-' (e.g. "-SSLv2", "-TLSv1")
            // so we must skip entries starting with '-' to avoid false positives.
            $versions = $ssl['versions'] ?? [];
            $versionsStr = implode(', ', $versions);
            foreach ($versions as $ver) {
                // Skip disabled protocols (prefixed with '-')
                if (strpos($ver, '-') === 0) {
                    continue;
                }
                $verLower = strtolower($ver);
                if (strpos($verLower, 'tlsv1.3') !== false || $ver === 'TLSv1.3') {
                    $setFlag('tls13', ['TLS Versions' => $versionsStr]);
                }
                if ($ver === 'TLSv1' || $verLower === 'tlsv1.0' || $verLower === 'tlsv1') {
                    $setFlag('tls10', ['TLS Versions' => $versionsStr]);
                }
                if ($verLower === 'tlsv1.1') {
                    $setFlag('tls11', ['TLS Versions' => $versionsStr]);
                }
                if (stripos($verLower, 'sslv2') !== false || stripos($verLower, 'sslv3') !== false) {
                    $setFlag('sslv2v3', ['TLS Versions' => $versionsStr]);
                }
            }

            // Fallback: detect TLS 1.3 from cipher.version when versions array is empty
            // (happens when server only supports TLS 1.3 and rejects older protocol probes)
            $cipherVersion = strtolower($ssl['cipher']['version'] ?? '');
            if (empty($flags['tls13']) && strpos($cipherVersion, 'tlsv1.3') !== false) {
                $setFlag('tls13', ['TLS Versions' => 'TLS 1.3 (detected from cipher negotiation)']);
            }

            // Check cipher strength
            $cipherName = strtoupper($ssl['cipher']['name'] ?? '');
            if (!empty($cipherName)) {
                $observedCiphers[] = $cipherName;
                foreach ($weakCipherPatterns as $weak) {
                    if (stripos($cipherName, $weak) !== false) {
                        $setFlag('weak_cipher', ['Cipher Suite' => $cipherName]);
                        $hasStrongCiphersOnly = false;
                    }
                }
                $isStrong = false;
                foreach ($strongCipherPatterns as $strong) {
                    if (stripos($cipherName, $strong) !== false) {
                        $isStrong = true;
                        break;
                    }
                }
                if (!$isStrong) {
                    $hasStrongCiphersOnly = false;
                }

                // Check for PQC-ready infrastructure: TLS 1.3 + TLS_AES_256_GCM_SHA384
                if (!empty($flags['tls13']) && $cipherName === 'TLS_AES_256_GCM_SHA384') {
                    $setFlag('pqc_ready', [
                        'TLS Version' => 'TLS 1.3',
                        'Cipher Suite' => $cipherName,
                        'Note' => 'Server supports TLS 1.3 with AES-256-GCM-SHA384, the required cipher suite for PQC hybrid key exchange (X25519 + ML-KEM-768). Actual PQC key exchange cannot be confirmed via Shodan.',
                    ]);
                }
            }

            // Check certificate validity.
            // Shodan scans by IP without SNI, so shared-hosting IPs return the server's
            // default certificate. When the Shodan cert doesn't match our hostname, do a
            // live SNI check ONCE and use the real cert for ALL checks (expiry, self-signed,
            // CA, key length, signature algorithm, hostname match).
            $cert = $ssl['cert'] ?? [];
            if (!empty($cert)) {
                $expires = $cert['expires'] ?? null;
                $issuerO = $cert['issuer']['O'] ?? '';
                $subjectO = $cert['subject']['O'] ?? '';
                $issuerCN = $cert['issuer']['CN'] ?? '';
                $subjectCN = $cert['subject']['CN'] ?? '';
                $keyBits = $cert['pubkey']['bits'] ?? null;
                $keyType = strtolower($cert['pubkey']['type'] ?? 'rsa');
                $sigAlg = strtolower($cert['sig_alg'] ?? '');

                // Quick check: does the Shodan cert CN match any hostname on this IP?
                $shodanCertMatchesHostname = false;
                foreach ($hostnames as $hostname) {
                    if (stripos($subjectCN, $hostname) !== false) {
                        $shodanCertMatchesHostname = true;
                        break;
                    }
                }

                // If Shodan's cert doesn't match, fetch the real cert via SNI.
                // This replaces Shodan's cert data for ALL subsequent checks.
                $sniCertUsed = false;
                $sniHostnameMatch = false;
                if (!$shodanCertMatchesHostname && !empty($subjectCN)) {
                    $sniHost = $subdomain;
                    $ctx = @stream_context_create(['ssl' => [
                        'capture_peer_cert' => true,
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'SNI_enabled' => true,
                        'peer_name' => $sniHost,
                    ]]);
                    $stream = @stream_socket_client(
                        "ssl://{$sniHost}:443",
                        $errno, $errstr, 5,
                        STREAM_CLIENT_CONNECT, $ctx
                    );
                    if ($stream) {
                        $params = stream_context_get_params($stream);
                        $peerCert = $params['options']['ssl']['peer_certificate'] ?? null;
                        if ($peerCert) {
                            $certInfo = openssl_x509_parse($peerCert);
                            $sniCN = $certInfo['subject']['CN'] ?? '';
                            $sniSans = $certInfo['extensions']['subjectAltName'] ?? '';

                            // Verify the SNI cert matches this hostname
                            $sniMatch = stripos($sniCN, $sniHost) !== false || stripos($sniSans, $sniHost) !== false;
                            if (!$sniMatch) {
                                $hostParts = explode('.', $sniHost);
                                if (count($hostParts) >= 3) {
                                    $wildcard = '*.' . implode('.', array_slice($hostParts, 1));
                                    $sniMatch = stripos($sniCN, $wildcard) !== false || stripos($sniSans, $wildcard) !== false;
                                }
                            }

                            if ($sniMatch) {
                                // Replace Shodan cert data with the real SNI cert data
                                $sniCertUsed = true;
                                $sniHostnameMatch = true;
                                $subjectCN = $sniCN;
                                $issuerO = $certInfo['issuer']['O'] ?? '';
                                $subjectO = $certInfo['subject']['O'] ?? '';
                                $issuerCN = $certInfo['issuer']['CN'] ?? '';

                                // Update expiry from live cert
                                $validTo = $certInfo['validTo_time_t'] ?? null;
                                if ($validTo) {
                                    $expires = date('Y-m-d\TH:i:s', $validTo);
                                }

                                // Update key info from live cert
                                $pubKey = openssl_pkey_get_public($peerCert);
                                if ($pubKey) {
                                    $keyDetails = openssl_pkey_get_details($pubKey);
                                    $keyBits = $keyDetails['bits'] ?? $keyBits;
                                    $keyType = match ($keyDetails['type'] ?? -1) {
                                        OPENSSL_KEYTYPE_RSA => 'rsa',
                                        OPENSSL_KEYTYPE_EC  => 'ec',
                                        OPENSSL_KEYTYPE_DSA => 'dsa',
                                        default => $keyType,
                                    };
                                }

                                // Update sig algo from live cert
                                $sigAlg = strtolower($certInfo['signatureTypeSN'] ?? $sigAlg);
                            }
                        }
                        @fclose($stream);
                    }
                }

                // Now run all cert checks using the best available data (SNI cert if available)
                if ($expires) {
                    $expiryTime = strtotime($expires);
                    if ($expiryTime && $expiryTime > time()) {
                        $setFlag('valid_cert', ['Certificate Issuer' => $issuerO, 'Subject' => $subjectCN, 'Expires' => $expires]);
                    } else {
                        $setFlag('expired_cert', ['Certificate Issuer' => $issuerO, 'Subject' => $subjectCN, 'Expired' => $expires]);
                    }
                }

                // Check self-signed
                if (!empty($issuerO) && !empty($subjectO) && $issuerO === $subjectO && $issuerCN === $subjectCN) {
                    $setFlag('self_signed', ['Issuer (O)' => $issuerO, 'Subject (O)' => $subjectO, 'Issuer (CN)' => $issuerCN, 'Subject (CN)' => $subjectCN]);
                }

                // Check reputable CA
                $issuerOrg = strtolower($issuerO);
                foreach (self::REPUTABLE_CAS as $ca) {
                    if (stripos($issuerOrg, $ca) !== false) {
                        $setFlag('reputable_ca', ['Certificate Authority' => $issuerO]);
                        break;
                    }
                }

                // Check hostname match using Shodan's SAN data (or skip if SNI already confirmed).
                $domainMatch = $sniHostnameMatch;
                if (!$domainMatch) {
                    // Parse SANs from Shodan's cert data (DER-encoded)
                    $sansRaw = '';
                    $sansDomains = [];
                    foreach ($cert['extensions'] ?? [] as $ext) {
                        if (is_array($ext) && ($ext['name'] ?? '') === 'subjectAltName') {
                            $sansRaw = $ext['data'] ?? '';
                            $pos = 0;
                            $dataLen = strlen($sansRaw);
                            if ($dataLen > 2 && ord($sansRaw[0]) === 0x30) {
                                $pos = 2;
                            }
                            while ($pos < $dataLen - 1) {
                                $tag = ord($sansRaw[$pos]);
                                $entryLen = ord($sansRaw[$pos + 1]);
                                if ($entryLen === 0 || $pos + 2 + $entryLen > $dataLen) break;
                                if ($tag === 0x82) {
                                    $name = substr($sansRaw, $pos + 2, $entryLen);
                                    if (preg_match('/^[\x21-\x7E]+$/', $name)) {
                                        $sansDomains[] = $name;
                                    }
                                }
                                $pos += 2 + $entryLen;
                            }
                            break;
                        }
                    }
                    $sans = implode(', ', $sansDomains);
                    $certCN = $subjectCN;

                    foreach ($hostnames as $hostname) {
                        if (stripos($certCN, $hostname) !== false) {
                            $domainMatch = true;
                            break;
                        }
                        foreach ($sansDomains as $sanDomain) {
                            if (stripos($sanDomain, $hostname) !== false) {
                                $domainMatch = true;
                                break 2;
                            }
                        }
                        if (!empty($sansRaw) && stripos($sansRaw, $hostname) !== false) {
                            $domainMatch = true;
                            break;
                        }
                        $parts = explode('.', $hostname);
                        if (count($parts) >= 3) {
                            $wildcardDomain = '*.' . implode('.', array_slice($parts, 1));
                            if (stripos($certCN, $wildcardDomain) !== false) {
                                $domainMatch = true;
                                break;
                            }
                            foreach ($sansDomains as $sanDomain) {
                                if (stripos($sanDomain, $wildcardDomain) !== false) {
                                    $domainMatch = true;
                                    break 2;
                                }
                            }
                        }
                    }

                    // Skip hostname mismatch for WAF/CDN proxy certificates
                    $isWafProxyCert = stripos($certCN, 'cloudflare') !== false
                        || stripos($certCN, 'imperva') !== false
                        || stripos($certCN, 'incapsula') !== false
                        || stripos($certCN, 'fastly') !== false
                        || stripos($sans, 'cloudflare') !== false
                        || stripos($sans, 'imperva') !== false
                        || stripos($sans, 'incapsula') !== false
                        || stripos($sans, 'fastly') !== false;
                    if (!$domainMatch && !$isWafProxyCert) {
                        $sanDisplay = strlen($sans) > 200 ? substr($sans, 0, 200) . '...' : $sans;
                        $setFlag('hostname_mismatch', ['Certificate CN' => $certCN, 'Certificate SANs' => $sanDisplay ?: '(none)', 'Expected Domain' => $subdomain]);
                    }
                }

                // Check key length
                if ($keyType === 'rsa' && $keyBits !== null && $keyBits < 2048) {
                    $setFlag('short_key', ['Key Type' => strtoupper($keyType), 'Key Size' => $keyBits . ' bits', 'Minimum Required' => '2048 bits']);
                }

                // Check signature algorithm
                if (strpos($sigAlg, 'sha1') !== false) {
                    $setFlag('sha1_sig', ['Signature Algorithm' => $cert['sig_alg'] ?? $sigAlg]);
                }
            }

            // Check OCSP stapling
            if (!empty($ssl['ocsp'])) {
                $setFlag('ocsp', ['OCSP Stapling' => 'Enabled in SSL handshake']);
            }

            // Check HSTS in HTTP headers
            $lowerHeaders = $this->extractHttpHeaders($banner);
            if (isset($lowerHeaders['strict-transport-security'])) {
                $hstsVal = $lowerHeaders['strict-transport-security'];
                if (is_array($hstsVal)) $hstsVal = implode('; ', $hstsVal);
                $setFlag('hsts', ['Strict-Transport-Security' => $hstsVal]);
            }
        }

        // Post-loop: HSTS detection for active-probe synthetic banners.
        // The main loop above skips non-SSL banners, so synthetic probes aren't
        // touched by cert/cipher analysis. We still want to catch HSTS on them.
        foreach ($banners as $banner) {
            if (empty($banner['_active_probe'])) continue;
            $lowerHeaders = $this->extractHttpHeaders($banner);
            if (!isset($lowerHeaders['strict-transport-security'])) continue;

            $hstsVal = $lowerHeaders['strict-transport-security'];
            if (is_array($hstsVal)) $hstsVal = implode('; ', $hstsVal);

            $sub  = $banner['_hostnames'][0] ?? $domain;
            $ip   = $banner['_ip'] ?? '';
            $port = $banner['port'] ?? 443;

            if (empty($flags['hsts'])) {
                $flags['hsts'] = true;
                $src['hsts'] = [
                    'ip' => $ip, 'sub' => $sub, 'port' => $port,
                    'proof' => ['Strict-Transport-Security' => $hstsVal],
                    'allSubs' => !empty($sub) ? [$sub] : [],
                ];
            } elseif (!empty($sub) && !in_array($sub, $src['hsts']['allSubs'] ?? [])) {
                $src['hsts']['allSubs'][] = $sub;
            }
        }

        // Count unique SSL subdomains for proportional scoring.
        // Active-probe synthetic banners count too — they represent real HTTPS
        // hosts we reached directly, which is the denominator we want for the
        // "X of Y hosts" adoption ratio.
        $sslSubdomains = [];
        foreach ($banners as $b) {
            if (!empty($b['ssl']) || !empty($b['_active_probe'])) {
                $sub = ($b['_hostnames'][0] ?? $domain);
                if (!empty($sub)) $sslSubdomains[$sub] = true;
            }
        }
        $totalSslSubs = count($sslSubdomains);

        // Scale signal points by adoption rate across SSL subdomains
        $adoptionPts = function(string $flagKey, int $basePts) use (&$src, $totalSslSubs) {
            if ($totalSslSubs <= 1) return $basePts;
            $detected = count($src[$flagKey]['allSubs'] ?? []);
            if ($detected <= 0) return $basePts;
            return (int)round($basePts * $detected / $totalSslSubs);
        };

        // Helpers to get source info and proof for a flag
        $s = fn(string $key) => $src[$key] ?? [];
        $prf = function(string $key) use (&$src, $totalSslSubs) {
            $proof = $src[$key]['proof'] ?? null;
            $allSubs = $src[$key]['allSubs'] ?? [];
            $detected = count($allSubs);
            if ($totalSslSubs > 1 && is_array($proof)) {
                if ($detected > 1) {
                    $proof['Observed Subdomains'] = implode(', ', $allSubs);
                }
                $pct = round(100 * $detected / $totalSslSubs);
                $proof['Adoption'] = "{$detected} of {$totalSslSubs} SSL hosts ({$pct}%)";
            } elseif ($detected > 1 && is_array($proof)) {
                $proof['Observed Subdomains'] = implode(', ', $allSubs);
            }
            return $proof;
        };

        // Apply scoring using configurable point values
        $c = 'tls_crypto';

        if (!empty($flags['tls13'])) {
            $p = $adoptionPts('tls13', $this->pts($c, 'tls_1_3_supported'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'tls_1_3_supported', 'positive', $p, 'high', 'TLS 1.3 Supported', 'Server supports TLS 1.3', $s('tls13')['ip'] ?? null, $s('tls13')['port'] ?? null, $s('tls13')['sub'] ?? null, $prf('tls13'));
        }

        if ($hasStrongCiphersOnly && count($banners) > 0) {
            $sslBanners = array_filter($banners, fn($b) => !empty($b['ssl']));
            if (!empty($sslBanners)) {
                $fb = reset($sslBanners);
                $p = $this->pts($c, 'strong_ciphers_only');
                $score += $p;
                $cipherProof = !empty($observedCiphers) ? ['Observed Cipher Suites' => implode(', ', array_unique($observedCiphers))] : null;
                $findings[] = $this->makeFinding($c, 'strong_ciphers_only', 'positive', $p, 'high', 'Strong Ciphers Only', 'Only strong cipher suites detected (ECDHE+AES-GCM/ChaCha20)', $fb['_ip'] ?? null, $fb['port'] ?? null, ($fb['_hostnames'][0] ?? null), $cipherProof);
            }
        }

        if (!empty($flags['valid_cert'])) {
            $p = $adoptionPts('valid_cert', $this->pts($c, 'valid_certificate'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'valid_certificate', 'positive', $p, 'high', 'Valid Certificate', 'SSL/TLS certificate is valid and not expired', $s('valid_cert')['ip'] ?? null, $s('valid_cert')['port'] ?? null, $s('valid_cert')['sub'] ?? null, $prf('valid_cert'));
        }

        if (!empty($flags['reputable_ca'])) {
            $p = $adoptionPts('reputable_ca', $this->pts($c, 'reputable_ca'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'reputable_ca', 'positive', $p, 'high', 'Reputable Certificate Authority', 'Certificate issued by a reputable CA', $s('reputable_ca')['ip'] ?? null, $s('reputable_ca')['port'] ?? null, $s('reputable_ca')['sub'] ?? null, $prf('reputable_ca'));
        }

        if (!empty($flags['hsts'])) {
            $p = $adoptionPts('hsts', $this->pts($c, 'hsts_enabled'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'hsts_enabled', 'positive', $p, 'high', 'HSTS Enabled', 'HTTP Strict Transport Security header present', $s('hsts')['ip'] ?? null, $s('hsts')['port'] ?? null, $s('hsts')['sub'] ?? null, $prf('hsts'));
        }

        if (!empty($flags['ocsp'])) {
            $p = $adoptionPts('ocsp', $this->pts($c, 'ocsp_stapling'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'ocsp_stapling', 'positive', $p, 'high', 'OCSP Stapling', 'OCSP stapling is enabled', $s('ocsp')['ip'] ?? null, $s('ocsp')['port'] ?? null, $s('ocsp')['sub'] ?? null, $prf('ocsp'));
        }

        if (!empty($flags['pqc_ready'])) {
            $p = $adoptionPts('pqc_ready', $this->pts($c, 'pqc_ready'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'pqc_ready', 'positive', $p, 'high', 'PQC-Ready Infrastructure', 'Server supports TLS 1.3 with TLS_AES_256_GCM_SHA384 cipher suite, indicating readiness for post-quantum hybrid key exchange (X25519 + ML-KEM-768)', $s('pqc_ready')['ip'] ?? null, $s('pqc_ready')['port'] ?? null, $s('pqc_ready')['sub'] ?? null, $prf('pqc_ready'));
        }

        // Negative signals (proportional to affected hosts)
        if (!empty($flags['tls10'])) {
            $p = $adoptionPts('tls10', $this->pts($c, 'tls_1_0_enabled'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'tls_1_0_enabled', 'negative', $p, 'high', 'TLS 1.0 Enabled', 'Deprecated TLS 1.0 is still enabled', $s('tls10')['ip'] ?? null, $s('tls10')['port'] ?? null, $s('tls10')['sub'] ?? null, $prf('tls10'));
        }

        if (!empty($flags['tls11'])) {
            $p = $adoptionPts('tls11', $this->pts($c, 'tls_1_1_enabled'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'tls_1_1_enabled', 'negative', $p, 'high', 'TLS 1.1 Enabled', 'Deprecated TLS 1.1 is still enabled', $s('tls11')['ip'] ?? null, $s('tls11')['port'] ?? null, $s('tls11')['sub'] ?? null, $prf('tls11'));
        }

        if (!empty($flags['sslv2v3'])) {
            $p = $adoptionPts('sslv2v3', $this->pts($c, 'sslv2v3_enabled'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'sslv2v3_enabled', 'negative', $p, 'high', 'SSLv2/SSLv3 Enabled', 'Critically insecure SSL protocols are enabled', $s('sslv2v3')['ip'] ?? null, $s('sslv2v3')['port'] ?? null, $s('sslv2v3')['sub'] ?? null, $prf('sslv2v3'));
        }

        if (!empty($flags['weak_cipher'])) {
            $p = $adoptionPts('weak_cipher', $this->pts($c, 'weak_ciphers'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'weak_ciphers', 'negative', $p, 'high', 'Weak Ciphers Detected', 'Weak cipher suites detected (RC4/3DES/NULL/EXPORT)', $s('weak_cipher')['ip'] ?? null, $s('weak_cipher')['port'] ?? null, $s('weak_cipher')['sub'] ?? null, $prf('weak_cipher'));
        }

        if (!empty($flags['expired_cert'])) {
            $p = $adoptionPts('expired_cert', $this->pts($c, 'expired_certificate'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'expired_certificate', 'negative', $p, 'high', 'Expired Certificate', 'SSL/TLS certificate has expired', $s('expired_cert')['ip'] ?? null, $s('expired_cert')['port'] ?? null, $s('expired_cert')['sub'] ?? null, $prf('expired_cert'));
        }

        if (!empty($flags['self_signed'])) {
            $p = $adoptionPts('self_signed', $this->pts($c, 'self_signed_cert'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'self_signed_cert', 'negative', $p, 'high', 'Self-Signed Certificate', 'Certificate is self-signed (not issued by a trusted CA)', $s('self_signed')['ip'] ?? null, $s('self_signed')['port'] ?? null, $s('self_signed')['sub'] ?? null, $prf('self_signed'));
        }

        if (!empty($flags['hostname_mismatch'])) {
            $p = $adoptionPts('hostname_mismatch', $this->pts($c, 'hostname_mismatch'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'hostname_mismatch', 'negative', $p, 'high', 'Certificate Hostname Mismatch', 'Domain not found in certificate Subject Alternative Names', $s('hostname_mismatch')['ip'] ?? null, $s('hostname_mismatch')['port'] ?? null, $s('hostname_mismatch')['sub'] ?? null, $prf('hostname_mismatch'));
        }

        if (!empty($flags['short_key'])) {
            $p = $adoptionPts('short_key', $this->pts($c, 'short_rsa_key'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'short_rsa_key', 'negative', $p, 'high', 'Short RSA Key', 'RSA key length is less than 2048 bits', $s('short_key')['ip'] ?? null, $s('short_key')['port'] ?? null, $s('short_key')['sub'] ?? null, $prf('short_key'));
        }

        if (!empty($flags['sha1_sig'])) {
            $p = $adoptionPts('sha1_sig', $this->pts($c, 'sha1_signature'));
            $score += $p;
            $findings[] = $this->makeFinding($c, 'sha1_signature', 'negative', $p, 'high', 'SHA-1 Signature', 'Certificate uses deprecated SHA-1 signature algorithm', $s('sha1_sig')['ip'] ?? null, $s('sha1_sig')['port'] ?? null, $s('sha1_sig')['sub'] ?? null, $prf('sha1_sig'));
        }

        return ['score' => max(0, min(100, $score)), 'findings' => $findings];
    }
}
