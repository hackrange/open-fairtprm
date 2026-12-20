<?php
require_once __DIR__ . '/ContractSharePoint/Settings.php';
require_once __DIR__ . '/ContractSharePoint/Documents.php';
require_once __DIR__ . '/ContractSharePoint/Graph.php';
require_once __DIR__ . '/ContractSharePoint/Helpers.php';

/**
 * CLM + Microsoft 365: edit a Word version together in Word for the web.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Legal sends a Word version to a SharePoint library (Track Changes switched
 * on in the file), colleagues edit and comment in Word for the web under
 * their own Microsoft accounts, and legal brings the file back as a new
 * internal version based on the one sent, so every check an upload gets runs
 * on it. The vendor never sees SharePoint: the vendor portal is unchanged,
 * and comments that come back are internal until legal shares them.
 *
 * Microsoft Graph, app-only (client credentials, secret or certificate).
 * The tenant admin grants the app Sites.Selected and write on ONE site, so
 * the app can reach nothing else. Requests go only to login.microsoftonline.com,
 * graph.microsoft.com and *.sharepoint.com (Graph's download and upload-session
 * hosts), over HTTPS. Settings: CLM Settings (admins only); the secret and the
 * certificate's private key are stored encrypted and never shown again.
 */
class ContractSharePoint
{
    use ContractSharePointSettings,
        ContractSharePointDocuments,
        ContractSharePointGraph,
        ContractSharePointHelpers;

    const LOGIN = 'https://login.microsoftonline.com';
    const GRAPH = 'https://graph.microsoft.com/v1.0';
    const TIMEOUT = 60;
    const SIMPLE_MAX = 4000000;      // Graph simple upload limit is 4 MB
    const CHUNK = 3276800;           // upload-session chunk, a multiple of 320 KiB
    const CHECK_EVERY = 60;          // seconds between automatic status checks
    const MOCK_FILE = '/tmp/fairtprm-graph-mock';

    /** app_config keys (without the clm_m365_ prefix) => encrypted? */
    const KEYS = ['enabled' => false, 'tenant' => false, 'client_id' => false, 'auth' => false, 'secret' => true,
                  'cert_pem' => false, 'cert_key' => true, 'site_url' => false, 'library' => false, 'folder' => false,
                  'link_scope' => false, 'site_id' => false, 'site_name' => false, 'drive_id' => false,
                  'checked_at' => false, 'check_result' => false];

    private Database $db;
    private array $cfg;
    private ?string $token = null;
    private int $tokenExp = 0;
    private int $timeout = self::TIMEOUT;

    public function __construct(Database $db, ?array $cfg = null)
    {
        $this->db = $db;
        $this->cfg = $cfg ?? self::config();
    }
}

class ContractSharePointException extends RuntimeException
{
    public string $detail;
    public int $status;

    public function __construct(string $key, string $detail = '', int $status = 0)
    {
        parent::__construct($key);
        $this->detail = $detail;
        $this->status = $status;
    }
}
