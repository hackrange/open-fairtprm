<?php
// ContractSeal: The seal key pair and certificate, whether sealing is available, joining PDFs and page counts. A trait
// of ContractSeal: methods only; its constants and properties stay on the class.

trait ContractSealKeys
{
    private function enc(): Encryption
    {
        return $this->enc ??= new Encryption();
    }

    public static function available(): bool
    {
        // Probe by running it: is_executable() is false under the web server's
        // open_basedir (/usr/bin is outside it), proc_open is not limited by it.
        static $ok = null;
        if ($ok === null) {
            $ok = function_exists('openssl_cms_sign') && function_exists('proc_open')
               && (new self())->run(['/usr/bin/pdfunite', '-v']) === 0;
        }
        return $ok;
    }

    // ------------------------------------------------------------------
    // Seal key
    // ------------------------------------------------------------------

    /** [certificate PEM, private key] of this installation, created on first use. */
    public function keyPair(): array
    {
        $cert = (string)getAppConfig('clm_seal_cert', '');
        $keyEnc = (string)getAppConfig('clm_seal_key', '');
        if ($cert !== '' && $keyEnc !== '') {
            $pem = $this->enc()->decrypt($keyEnc);
            $key = is_string($pem) ? openssl_pkey_get_private($pem) : false;
            if ($key && openssl_x509_check_private_key($cert, $key)) return [$cert, $key];
            throw new RuntimeException('contracts.err_seal_key');
        }
        $key = openssl_pkey_new(['private_key_bits' => 3072, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        if (!$key) throw new RuntimeException('contracts.err_seal_key');
        $company = trim((string)getAppConfig('company_name', '')) ?: 'FairTPRM';
        $dn = ['commonName' => mb_substr($company . ' contract seal', 0, 64), 'organizationName' => mb_substr($company, 0, 64)];
        // Own minimal config: the system openssl.cnf would add its sample
        // subject defaults (ST=Some-State, C=AU) to the certificate.
        $cnf = tempnam(sys_get_temp_dir(), 'seal');
        file_put_contents($cnf, "[req]\ndistinguished_name = dn\nprompt = no\n[dn]\n[v3]\nbasicConstraints = critical,CA:FALSE\nkeyUsage = critical,digitalSignature,nonRepudiation\n");
        try {
            $opt = ['digest_alg' => 'sha256', 'config' => $cnf, 'x509_extensions' => 'v3'];
            $csr = openssl_csr_new($dn, $key, $opt);
            $x509 = $csr ? openssl_csr_sign($csr, null, $key, 3650, $opt, random_int(1, PHP_INT_MAX)) : false;
        } finally {
            @unlink($cnf);
        }
        if (!$x509 || !openssl_x509_export($x509, $certPem) || !openssl_pkey_export($key, $keyPem)) {
            throw new RuntimeException('contracts.err_seal_key');
        }
        // Another request may have created one meanwhile: the first one stored wins.
        $this->db->query("INSERT IGNORE INTO app_config (config_key, config_value) VALUES ('clm_seal_cert', :v)", [':v' => $certPem]);
        $this->db->query("INSERT IGNORE INTO app_config (config_key, config_value) VALUES ('clm_seal_key', :v)", [':v' => $this->enc()->encrypt($keyPem)]);
        $stored = $this->db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'clm_seal_cert'");
        if ($stored && (string)$stored['config_value'] !== $certPem) {
            if (function_exists('clearAppConfigCache')) clearAppConfigCache();
            $row = $this->db->fetchOne("SELECT config_value FROM app_config WHERE config_key = 'clm_seal_key'");
            $pem = $this->enc()->decrypt((string)($row['config_value'] ?? ''));
            $k = is_string($pem) ? openssl_pkey_get_private($pem) : false;
            if (!$k) throw new RuntimeException('contracts.err_seal_key');
            return [(string)$stored['config_value'], $k];
        }
        return [$certPem, $key];
    }

    /** SHA-256 fingerprint of the seal certificate (hex), for the certificate page. */
    public function certFingerprint(): string
    {
        [$cert] = $this->keyPair();
        return (string)openssl_x509_fingerprint($cert, 'sha256');
    }

    // ------------------------------------------------------------------
    // Joining PDFs
    // ------------------------------------------------------------------

    /** Join PDFs (in order) into one normalized PDF. */
    public function unite(array $pdfs): string
    {
        if (!$pdfs) throw new InvalidArgumentException('contracts.err_seal');
        $dir = $this->tmpDir();
        try {
            $args = ['/usr/bin/pdfunite'];
            foreach (array_values($pdfs) as $i => $bytes) {
                if (strncmp($bytes, '%PDF-', 5) !== 0) throw new RuntimeException('contracts.err_sign_pdf');
                $f = $dir . '/in' . $i . '.pdf';
                file_put_contents($f, $bytes);
                $args[] = $f;
            }
            $out = $dir . '/out.pdf';
            $args[] = $out;
            if ($this->run($args) !== 0 || !is_file($out)) throw new RuntimeException('contracts.err_sign_pdf');
            $r = (string)file_get_contents($out);
            if (strncmp($r, '%PDF-', 5) !== 0) throw new RuntimeException('contracts.err_sign_pdf');
            return $r;
        } finally {
            $this->rmDir($dir);
        }
    }

    /** Page count of a PDF (0 when it cannot be read). */
    public function pageCount(string $pdf): int
    {
        try {
            $doc = $this->parse($pdf);
            $root = $this->dictOf($doc, $doc['root']);
            $pages = $this->refIn($root, 'Pages');
            return $pages ? count($this->leafPages($doc, $pages)) : 0;
        } catch (Throwable $e) {
            return 0;
        }
    }
}
