<?php
require_once __DIR__ . '/ContractSeal/Keys.php';
require_once __DIR__ . '/ContractSeal/Stamp.php';
require_once __DIR__ . '/ContractSeal/Signature.php';
require_once __DIR__ . '/ContractSeal/PdfParser.php';
require_once __DIR__ . '/ContractSeal/Process.php';

/**
 * ContractSeal - seals an executed contract PDF with a digital signature.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * The seal makes any change to the executed PDF visible in every PDF reader
 * (Adobe, Preview, pdfsig, ...). It is not a person's signature: the people
 * sign electronically on contract-sign.php, and their record is the
 * certificate of completion appended to the document before sealing.
 *
 * How:
 *   1. pdfunite (poppler-utils, in the image) joins the signed document and
 *      the certificate. Its output always has a classic cross-reference table
 *      and no object streams, whatever produced the input, so the objects
 *      this class needs can be read in plain PHP.
 *   2. An incremental update appends a signature field (on the last page,
 *      invisible), an AcroForm and a /Sig dictionary whose /Contents is a
 *      zero-filled placeholder. The bytes before the update are not touched.
 *   3. The byte ranges around the placeholder are signed (CMS, detached,
 *      SHA-256) with this installation's seal key and written in.
 *   4. With a timestamp authority configured (app_config clm_tsa_url), a
 *      second update adds an RFC 3161 document timestamp over the sealed file.
 *
 * The seal key is a self-signed RSA key generated on first use; the private
 * key is stored encrypted (app_config clm_seal_key). Readers will report the
 * seal as valid but its signer as not trusted unless the certificate is
 * added to their trust list; integrity is what it proves.
 */

class ContractSeal
{
    use ContractSealKeys,
        ContractSealStamp,
        ContractSealSignature,
        ContractSealPdfParser,
        ContractSealProcess;

    const PLACEHOLDER = 32768;     // hex characters reserved for /Contents
    const TOOL_TIMEOUT = 60;
    const TSA_TIMEOUT = 20;
    const TOOL_MEM = 1073741824;    // bytes of address space for pdfunite
    const TOOL_FSIZE = 268435456;   // largest file a tool may write

    /** Tests only (CLI): let the TSA live on a private address. Never set by the web app. */
    public static bool $allowPrivateTsa = false;

    /**
     * Public addresses a TSA URL may be fetched from, or null when it must not
     * be: the host has to resolve, and only to public unicast addresses (no
     * loopback, RFC 1918, link-local such as 169.254.169.254, or reserved).
     */
    public static function tsaTarget(string $url): ?array
    {
        $p = parse_url($url);
        if (!is_array($p) || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || empty($p['host'])
            || isset($p['user']) || isset($p['pass'])) return null;
        $host = trim($p['host'], '[]');
        $port = (int)($p['port'] ?? (strtolower($p['scheme']) === 'https' ? 443 : 80));
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = [$host];
        } else {
            $ips = [];
            foreach ((array)@dns_get_record($host, DNS_A | DNS_AAAA) as $r) {
                if (isset($r['ip'])) $ips[] = $r['ip'];
                if (isset($r['ipv6'])) $ips[] = $r['ipv6'];
            }
            if (!$ips) $ips = (array)@gethostbynamel($host);
        }
        $ips = array_values(array_unique(array_filter($ips)));
        if (!$ips) return null;
        if (!self::$allowPrivateTsa || PHP_SAPI !== 'cli') {
            foreach ($ips as $ip) {
                if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return null;
            }
        }
        return ['host' => $host, 'port' => $port, 'ips' => $ips];
    }

    private Database $db;
    private ?Encryption $enc = null;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    // ------------------------------------------------------------------
    // Sealing
    // ------------------------------------------------------------------

    // ------------------------------------------------------------------
    // Minimal reader for classic-xref PDFs (pdfunite output)
    // ------------------------------------------------------------------

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

}
