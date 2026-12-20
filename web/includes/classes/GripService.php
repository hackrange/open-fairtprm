<?php
require_once __DIR__ . '/GripService/Core.php';
require_once __DIR__ . '/GripService/Sync.php';
require_once __DIR__ . '/GripService/SyncFeeds.php';
require_once __DIR__ . '/GripService/Waivers.php';
require_once __DIR__ . '/GripService/WaiverRequests.php';
require_once __DIR__ . '/GripService/PostureAccess.php';
require_once __DIR__ . '/GripService/Projection.php';
require_once __DIR__ . '/GripService/VendorData.php';
require_once __DIR__ . '/GripService/Sanctions.php';
require_once __DIR__ . '/GripService/Writeback.php';
require_once __DIR__ . '/GripService/AppUsers.php';
require_once __DIR__ . '/GripService/Normalize.php';

/**
 * GripService - Grip Security public API client + Shadow SaaS ingest.
 *
 * Talks to the Grip Security public SaaS API (default base
 * https://tenant.dep.grip.security/public/saas) and hydrates the
 * shadow_saas_grip_* mirror tables, then projects normalized rows into
 * the existing shadow_saas table so the existing UI can render Grip data
 * with no further wiring.
 *
 * Auth: header "access-token: <token>". This is what the working reference
 * Python client uses; Bearer/X-API-Key/Basic all return 401 on this API.
 *
 * Documented endpoints (apidocs.grip.security):
 *   GET  /public/saas                - list SaaS apps (paginated)
 *   GET  /public/saas/{id}           - get one SaaS by Grip id
 *   GET  /public/saas/name/{name}    - find SaaS id by name
 *   GET  /public/users               - list users
 *   GET  /public/alerts              - list alerts
 */

class GripService
{
    use GripServiceCore,
        GripServiceSync,
        GripServiceSyncFeeds,
        GripServiceWaivers,
        GripServiceWaiverRequests,
        GripServicePostureAccess,
        GripServiceProjection,
        GripServiceVendorData,
        GripServiceSanctions,
        GripServiceWriteback,
        GripServiceAppUsers,
        GripServiceNormalize;

    private const DEFAULT_BASE_URL = 'https://tenant.dep.grip.security/public/saas';
    private const PAGE_SIZE = 200;
    // Hard stop for list pagination (200k rows) so an endpoint that ignores
    // offset can never loop forever.
    private const MAX_PAGES = 1000;
    private const REQUEST_TIMEOUT = 30;
    private const CONNECT_TIMEOUT = 10;
    // Transient-failure handling: how many times to retry a timed-out / 429 / 5xx
    // request, and the exponential backoff base (ms). Backoff is capped and jittered.
    private const MAX_RETRIES = 3;
    private const BACKOFF_BASE_MS = 250;
    private const BACKOFF_CAP_MS = 8000;
    // Gentle pacing between per-app roster fetches so a full hydration does not
    // hammer Grip's API. Skipped (delta) apps incur no call and no delay.
    private const ROSTER_THROTTLE_MS = 100;
    // Live mode does not snapshot every app's roster, but newly discovered apps
    // always get one (their rosters are tiny) so the Shadow SaaS "New" tab can
    // name patient zero - the earliest user Grip saw - without per-view calls.
    public const RECENT_ROSTER_DAYS = 90;

    private Database $db;
    private string $baseUrl = '';
    private string $apiToken = '';
    private bool $enabled = false;
    private bool $breachSyncEnabled = false;
    /** TPRM -> Grip write-back (labels, primary contact); opt-in via grip_writeback_enabled. */
    private bool $writebackEnabled = false;
    /** Also write the AI privacy review ratings as labels (grip_writeback_privacy_labels, default on). */
    private bool $privacyLabelsEnabled = true;
    /** Per-run cache of lower-cased email => Grip userId (or '' when not a Grip user). */
    private array $userIdCache = [];
    /** Data source mode: 'live' (query API per view) or 'local' (serve hydrated DB snapshot). */
    private string $dataSource = 'live';
    /** Per-run cache of grip_id => resolved registrable domain. */
    private array $appDomainCache = [];
    /** Lazily-built Encryption helper (keyed from config.php encryption.key). */
    private ?Encryption $enc = null;

    // PII columns stored ENCRYPTED-AT-REST in each Grip mirror table. Encrypted on
    // write (GripService), decrypted on read via decryptGripRow(). These hold
    // personal data (emails, names, org units, manager, and the full raw payload),
    // so they are never persisted in plaintext. The encrypted blob is base64 and
    // larger than the source, so the underlying columns are TEXT (see v2.6.2.sql).
    // NOTE: aggregate/app-level fields (counts, dates, categories, app name/domain)
    // are NOT personal data and stay plaintext so they remain sortable/searchable.
    private const ENCRYPTED_COLUMNS = [
        'shadow_saas_grip_users'     => ['mail', 'full_name', 'display_name', 'organizational_unit', 'manager_email', 'aliases', 'custom_fields', 'raw_payload'],
        'shadow_saas_grip_app_users' => ['mail', 'full_name', 'display_name', 'organizational_unit', 'manager_email'],
        'shadow_saas_grip_apps'      => ['primary_contact_name', 'primary_contact_email', 'primary_contact_user_id', 'business_owner', 'raw_payload'],
        'shadow_saas_grip_alerts'    => ['raw_payload', 'related_identity_mail'],
        // Free-text scan output; can quote user and resource names.
        'shadow_saas_grip_posture_checks' => ['report_details'],
        // ITDR threats: who, and the IPs / countries / events that tripped it.
        'shadow_saas_grip_threats' => ['related_entity_name', 'related_identity_mail', 'unique_fields_data', 'event_logs'],
        // AI agents: the owner, the file names it was given, and who it is shared with.
        'shadow_saas_grip_ai_agents' => ['owner_email', 'knowledge_files', 'identities_permissions'],
    ];

    // ------------------------------------------------------------------
    // Pagination helpers
    // ------------------------------------------------------------------

    // ------------------------------------------------------------------
    // Waivers: posture findings and ITDR threats
    // ------------------------------------------------------------------

    /** posture = a check's findings; threat = an ITDR alert; control = a Compliance Posture control (compensating control). */
    public const WAIVER_KINDS = ['posture', 'threat', 'control'];

    /** Waiver entity key for a compliance control (the control path is free text). */
    public static function controlKey(string $control): string
    {
        return hash('sha256', $control);
    }
    public const WAIVER_JUSTIFICATION_MIN = 10;
    public const WAIVER_JUSTIFICATION_MAX = 2000;
    /** Most findings one check is paged through when checking waiver coverage. */
    private const WAIVER_FINDINGS_CAP = 5000;

    /** Stable key for a posture finding: Grip's entity type + identifier (the finding id is not guaranteed stable). */
    public static function findingKey(array $finding): string
    {
        return hash('sha256', strtolower(trim((string)($finding['entityType'] ?? ''))) . '|' . trim((string)($finding['entityIdentifier'] ?? '')));
    }

    /** SQL fragment: waiver row w is active. */
    private const WAIVER_ACTIVE_SQL = "w.revoked_at IS NULL AND (w.expires_at IS NULL OR w.expires_at >= CURDATE())";

    // ------------------------------------------------------------------
    // Posture waiver requests (Posture Management members propose,
    // administrator / cyber_tprm approve). A request is NOT a waiver: it
    // lives in its own table and never touches shadow_saas_grip_waivers until
    // approved, so a pending request cannot change a score or status.
    // ------------------------------------------------------------------

    public const WAIVER_REQUEST_STATUSES = ['pending', 'approved', 'rejected', 'withdrawn', 'obsolete'];

    // ---------------------------------------------------------------------
    // Posture Management role: per-user access to connected SaaS tenants
    // ---------------------------------------------------------------------

    /** ACL group whose members see Posture Management for their granted tenants only. */
    public const POSTURE_GROUP = 'posture_management';

    /** Groups that already see every tenant's posture (unchanged by the role). */
    public const POSTURE_FULL_GROUPS = ['administrator', 'cyber_tprm', 'auditor'];

    /** ACL permissions (Admin > ACL Group Management, module 'posture'). */
    public const PERM_POSTURE_VIEW    = 'posture.view';
    public const PERM_WAIVER_REQUEST  = 'posture.waiver_request';
    public const PERM_WAIVER_APPROVE  = 'posture.waiver_approve';

    /**
     * Live fetch of a single Grip SaaS app's detail (GET /public/saas/{id}).
     * Returns the raw app record (name, url, gripData, ...) or null. Used to
     * resolve an app's display name/domain when it's absent from local tables
     * (e.g. an onboarded vendor's app, excluded from the Shadow SaaS mirror).
     */
    /** Grip SanctionState (write) => SanctionTag (as read back on gripData.sanctionTag). */
    private const SANCTION_STATES = [
        'Sanctioned'    => 'sanctioned',
        'NotSanctioned' => 'unsanctioned',
        'Tolerated'     => 'tolerated',
        'UnderReview'   => 'under review',
        'New'           => 'new',
    ];

    /**
     * Set an app's sanction state in Grip
     * (POST /public/saas/{id}/sanction_status?new_sanction_state=...).
     * On success the local mirror row is updated to match, so the change shows
     * before the next sync. Returns ['success' => bool, 'error' => string].
     */
    public function setSanctionState(string $gripId, string $state, string $comment = ''): array
    {
        $gripId = trim($gripId);
        if (!$this->isEnabled()) {
            return ['success' => false, 'error' => 'Grip integration is not enabled'];
        }
        if (!isset(self::SANCTION_STATES[$state])) {
            return ['success' => false, 'error' => 'Unknown sanction state'];
        }
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $gripId)) {
            return ['success' => false, 'error' => 'Invalid Grip app id'];
        }
        $query = ['new_sanction_state' => $state];
        $comment = trim($comment);
        if ($comment !== '') $query['comment'] = $this->clip($comment, 500);

        $res = $this->request('/' . rawurlencode($gripId) . '/sanction_status', $query, 'POST');
        if (empty($res['success'])) {
            $why = $res['error'] ?: ('HTTP ' . $res['http_code']);
            error_log("Grip sanction update failed for {$gripId}: {$why}");
            return ['success' => false, 'error' => $why];
        }
        try {
            $this->db->update('shadow_saas_grip_apps', ['sanction_tag' => self::SANCTION_STATES[$state]], 'grip_id = :gid', [':gid' => $gripId]);
            $this->db->update('shadow_saas', ['grip_sanction_tag' => self::SANCTION_STATES[$state]], 'grip_id = :gid', [':gid' => $gripId]);
        } catch (Throwable $e) {
            error_log('Grip sanction mirror update failed for ' . $gripId . ': ' . $e->getMessage());
        }
        return ['success' => true, 'error' => ''];
    }

    // ------------------------------------------------------------------
    // Queued sanction writes (bulk Shadow SaaS actions)
    // ------------------------------------------------------------------

    /** Grip tag each queueable sanction state leaves on the app. */
    private const QUEUEABLE_STATES = ['Tolerated' => 'tolerated', 'UnderReview' => 'under review', 'NotSanctioned' => 'unsanctioned'];

    // ------------------------------------------------------------------
    // Fast discovery of newly detected apps
    // ------------------------------------------------------------------

    /** Most unknown apps one discovery run fetches individually. */
    private const DISCOVERY_CAP = 50;

    /**
     * Pick up apps Grip has just detected without waiting for the full sync.
     * Reads the alert list (a couple of requests), and for every "New
     * Unmanaged App/AI App Detected" alert on an app the mirror does not hold
     * yet, fetches that one app (GET /saas/{id}), mirrors it, projects it into
     * Shadow SaaS and snapshots its roster. Apps Grip discovers without an alert
     * are still picked up by the next full sync. Never deletes anything.
     * @return array{alerts:int, new_apps:int, failed:int}
     */
    public function discoverNewApps(): array
    {
        $out = ['alerts' => 0, 'new_apps' => 0, 'failed' => 0];
        if (!$this->isEnabled()) return $out;
        $alerts = $this->fetchAlerts();
        $out['alerts'] = $this->upsertAlerts($alerts);

        $known = [];
        foreach ($this->db->fetchAll("SELECT grip_id FROM shadow_saas_grip_apps") as $r) $known[strtolower((string)$r['grip_id'])] = true;
        $want = [];
        foreach ($alerts as $a) {
            if (!self::alertIsOnApp($a)) continue;
            if (stripos((string)($a['alertType'] ?? ''), 'New Unmanaged') !== 0) continue;
            $gid = (string)($a['relatedEntityId'] ?? ($a['relatedEntity']['id'] ?? ''));
            if (!self::isGripUuid($gid) || isset($known[strtolower($gid)])) continue;
            $want[$gid] = true;
        }
        $apps = [];
        foreach (array_slice(array_keys($want), 0, self::DISCOVERY_CAP) as $gid) {
            $app = $this->getAppDetail($gid);
            if (is_array($app) && !empty($app['id'])) $apps[] = $app;
            else $out['failed']++;
        }
        if (!$apps) return $out;
        $this->upsertApps($apps);
        $this->projectAppsToShadowSaas($apps, null);
        foreach ($apps as $app) {
            try { $this->syncAppUsers((string)$app['id']); }
            catch (Throwable $e) { error_log('Grip discovery roster fetch failed for ' . $app['id'] . ': ' . $e->getMessage()); }
            try { $this->applyWriteback((string)$app['id']); }
            catch (Throwable $e) { error_log('Grip discovery write-back failed for ' . $app['id'] . ': ' . $e->getMessage()); }
        }
        $out['new_apps'] = count($apps);
        return $out;
    }

    // ------------------------------------------------------------------
    // TPRM -> Grip write-back: labels and primary contact
    // ------------------------------------------------------------------

    /** Every label FairTPRM writes starts with this; no other label is ever touched. */
    public const LABEL_PREFIX = 'FairTPRM: ';
    /** Most Grip writes one sync's reconcile step may make (the rest wait for the next run). */
    private const WRITEBACK_CAP = 300;
    private const WRITEBACK_THROTTLE_MS = 100;

    // ------------------------------------------------------------------
    // Justification requests ("why do you use this app?")
    // ------------------------------------------------------------------

    public const JUSTIFICATION_PLATFORMS = ['Email', 'Slack', 'Microsoft Teams'];
    /** Grip statuses after which a request no longer changes. */
    private const JUSTIFICATION_FINAL = ['Responded', 'Canceled'];

    /**
     * Bucket Grip's 0-100 risk score to the stored 1-5 scale used across Shadow
     * SaaS. Null in -> null out. (Same thresholds the UI historically applied at
     * render; now applied at write so the DB holds 1-5.)
     *   <=0 -> 0, <=20 -> 1, <=40 -> 2, <=60 -> 3, <=80 -> 4, else 5
     */
    /** Grip AI depth levels that mean the app has AI capability, most to least AI. */
    public const AI_DEPTH_LEVELS = ['AI-Native App', 'AI Copilot Experience', 'AI Features/Add-on'];

    /**
     * Grip's AI privacy Q&A (gripData.termsAndConditions.questions, stored as
     * JSON in shadow_saas_grip_apps.terms_questions) keyed by question text:
     * ['Trains on customer data' => ['answer' => 'Yes', 'detail' => '...'], ...].
     */
    public static function aiPrivacyAnswers(?string $termsJson): array
    {
        $out = [];
        $q = json_decode((string)$termsJson, true);
        if (!is_array($q)) return $out;
        foreach ($q as $item) {
            if (!is_array($item) || empty($item['question'])) continue;
            $out[(string)$item['question']] = [
                'answer' => trim((string)($item['answer'] ?? '')),
                'detail' => trim((string)($item['detailedAnswer'] ?? '')),
            ];
        }
        return $out;
    }

    /** Normalize a "Trains on customer data" answer to yes / no / optional / unknown. */
    public static function aiTrainsBucket(?string $answer): string
    {
        $a = strtolower(trim((string)$answer));
        if ($a === '') return 'unknown';
        if (str_starts_with($a, 'yes')) return 'yes';
        if (str_starts_with($a, 'no')) return 'no';
        if (str_starts_with($a, 'optional')) return 'optional';
        return 'unknown';
    }

    /** Grip appClassification values (how the app is used in the organization). */
    public const APP_CLASSIFICATIONS = ['workspace', 'mixed_use'];
    /** Grip mfaStatus values (whether the app actually enforces MFA for its users). */
    public const MFA_STATUSES = ['Enabled', 'Not Enabled', 'Partial', 'Unknown'];

}
