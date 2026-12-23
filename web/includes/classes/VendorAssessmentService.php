<?php
require_once __DIR__ . '/VendorAssessment/CompletionHooks.php';
require_once __DIR__ . '/VendorAssessmentService/Roles.php';
require_once __DIR__ . '/VendorAssessmentService/Templates.php';
require_once __DIR__ . '/VendorAssessmentService/Questions.php';
require_once __DIR__ . '/VendorAssessmentService/Assessments.php';
require_once __DIR__ . '/VendorAssessmentService/Triggers.php';
require_once __DIR__ . '/VendorAssessmentService/Sending.php';
require_once __DIR__ . '/VendorAssessmentService/VendorSync.php';
require_once __DIR__ . '/VendorAssessmentService/CcpaFair.php';
require_once __DIR__ . '/VendorAssessmentService/Responses.php';
require_once __DIR__ . '/VendorAssessmentService/CustomOnboarding.php';
require_once __DIR__ . '/VendorAssessmentService/Completion.php';
require_once __DIR__ . '/VendorAssessmentService/Recipients.php';

/**
 * Vendor Assessment Service - The Questionnaire Wrangler
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Manages the entire lifecycle of vendor security assessments -- from creation
 * to completion, with all the fun stuff in between: UUID-based access tokens
 * (so vendors can fill out forms without needing an account), multi-step forms
 * with autosave (because losing 45 minutes of checkbox-clicking is soul-crushing),
 * certificate uploads, and even auto-triggering FAIR analysis when an assessment
 * completes. Think of it as the project manager for vendor questionnaires: it
 * creates them, tracks them, nags about them, and celebrates when they're done.
 */

class VendorAssessmentService {
    use VendorAssessmentServiceRoles,
        VendorAssessmentServiceTemplates,
        VendorAssessmentServiceQuestions,
        VendorAssessmentServiceAssessments,
        VendorAssessmentServiceTriggers,
        VendorAssessmentServiceSending,
        VendorAssessmentServiceVendorSync,
        VendorAssessmentServiceCcpaFair,
        VendorAssessmentServiceResponses,
        VendorAssessmentServiceCustomOnboarding,
        VendorAssessmentServiceCompletion,
        VendorAssessmentServiceRecipients;

    use VendorAssessmentCompletionHooks;

    /** Templates the product ships and other features look up by slug. They can be edited or deactivated, not deleted. */
    public const BUILTIN_TEMPLATE_SLUGS = [
        'iso-27001-2022', 'tier-2-vendor', 'vendor-onboarding', 'ai-usage', 'shadow-saas-personal-use',
        'ccpa-vendor-privacy', 'coi-certificate-of-insurance',
    ];

    private $db;
    /** @var array per-template custom-item maps cache (see getOnboardingCustomMaps) */
    private $customMapsCache = [];

    /**
     * Grab the database singleton and we're off to the races.
     */
    /**
     * The role slugs that can be granted per-section / per-question visibility on
     * ONBOARDING templates. 'super_admin' is the is_super_admin flag (not an ACL
     * group). Empty selection on a section/question = visible to everyone.
     */
    const VISIBILITY_ROLES = ['stakeholder', 'cyber_tprm', 'administrator', 'auditor', 'procurement', 'legal', 'super_admin'];

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /** depends_on_* of one question, cached per request (for walking chains). */
    private $dependsCache = [];
    /** Workflow rule trigger events. */
    const RULE_EVENT_ASSESSMENT_COMPLETED = 'assessment_completed';
    const RULE_EVENT_VENDOR_APPROVED      = 'vendor_approved';

    /** How far up a chain of rule-created assessments the loop guard looks. */
    const RULE_CHAIN_MAX_DEPTH = 50;

    /** Onboarding columns holding the five CCPA scoping answers. */
    const CCPA_SCOPING_FIELDS = [
        'ccpa_q_personal_info', 'ccpa_q_adtech', 'ccpa_q_sensitive', 'ccpa_q_data_source', 'ccpa_q_high_risk',
    ];
    /** vendor_onboarding_stakeholders.role for an alternate stakeholder (read-only access). */
    const ROLE_ALTERNATE = 'alternate';

    /**
     * The vendor's alternate stakeholders, in name order: active users linked with
     * role = 'alternate'. Each row is ['user_id', 'name', 'email'] with email
     * lowercased ('' when the user has no valid address, so the UI can still list
     * them). The send path re-reads this list server-side; it never trusts ids
     * from the browser beyond picking from it.
     */
    public static function alternatesFor(Database $db, int $vendorRequestId): array
    {
        if ($vendorRequestId <= 0) return [];
        try {
            $rows = $db->fetchAll(
                "SELECT u.id, u.full_name, u.username, u.email
                 FROM vendor_onboarding_stakeholders vs
                 JOIN users u ON vs.user_id = u.id
                 WHERE vs.request_id = :rid AND vs.role = 'alternate' AND u.is_active = 1
                 ORDER BY COALESCE(NULLIF(u.full_name, ''), u.username)",
                [':rid' => $vendorRequestId]
            );
        } catch (Throwable $e) {
            error_log('alternatesFor lookup failed: ' . $e->getMessage());
            return [];
        }
        $out = [];
        foreach ($rows as $u) {
            $email = strtolower(trim((string)($u['email'] ?? '')));
            $name = trim((string)($u['full_name'] ?? '')) ?: trim((string)($u['username'] ?? ''));
            $out[] = [
                'user_id' => (int)$u['id'],
                'name'    => $name,
                'email'   => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '',
            ];
        }
        return $out;
    }

    /** Longest "For the Stakeholder" note we accept. */
    const STAKEHOLDER_NOTE_MAX = 5000;

    /** app_config key for the admin-editable default (Admin > Email > Stakeholder). */
    const STAKEHOLDER_NOTE_CONFIG_KEY = 'assessment_stakeholder_default_note';

    /** Built-in default, used until an admin saves their own. */
    const STAKEHOLDER_NOTE_BUILTIN = 'We have sent the below assessment / Request for Information to {vendor_name} - Email address of {vendor_contact_email} - You are receiving this should the vendor reach out directly to you or for your records';

    /**
     * The default "For the Stakeholder" text that prefills the send forms, with
     * its {vendor_name} / {vendor_contact_email} tokens still in place. An admin
     * may save it empty, which makes the stakeholder default to a plain CC.
     */
    public static function defaultStakeholderNote(): string
    {
        $v = getAppConfig(self::STAKEHOLDER_NOTE_CONFIG_KEY, null);
        return $v === null ? self::STAKEHOLDER_NOTE_BUILTIN : (string)$v;
    }

    /**
     * Fill the {vendor_name} / {vendor_contact_email} tokens in a "For the
     * Stakeholder" note. Plain text out; the email layer escapes it.
     */
    public static function renderStakeholderNote(string $note, string $vendorName, string $contactEmail): string
    {
        $note = trim(str_replace(["\r\n", "\r"], "\n", $note));
        if (function_exists('mb_substr')) {
            $note = mb_substr($note, 0, self::STAKEHOLDER_NOTE_MAX);
        } else {
            $note = substr($note, 0, self::STAKEHOLDER_NOTE_MAX);
        }
        // The email templates write {{name}}; a note typed that way works too
        return strtr($note, ['{{vendor_name}}' => $vendorName, '{{vendor_contact_email}}' => $contactEmail,
                             '{vendor_name}' => $vendorName, '{vendor_contact_email}' => $contactEmail]);
    }

    /**
     * Send the assessment to the vendor contact and, when asked, to the vendor's
     * stakeholder and any of its alternate stakeholders. With a note each of them
     * gets their own copy of the same email with the note as a banner on top (the
     * vendor never sees it); with an empty note they are only CC'd on the
     * vendor's email. Copies go out only once the vendor's email has.
     *
     * $alternateUserIds picks alternates by user id; only ids that are alternates
     * on THIS vendor right now are honored (a forged or stale id is dropped).
     *
     * Returns the vendor send result plus
     *   'stakeholder' => 'cc' | 'copy' | 'copy_failed' | null, 'stakeholder_email',
     *   'alternates'  => [['email' => .., 'delivery' => 'cc' | 'copy' | 'copy_failed'], ...].
     */
    public static function sendAssessmentWithStakeholder(
        EmailService $emailService,
        Database $db,
        int $vendorRequestId,
        bool $includeStakeholder,
        string $stakeholderNote,
        string $contactEmail,
        string $vendorName,
        string $assessmentUrl,
        ?string $contactName,
        ?int $templateId,
        ?string $fullName,
        ?string $expiresAt,
        array $alternateUserIds = []
    ): array {
        $contactLc = strtolower(trim($contactEmail));
        $stakeholder = $includeStakeholder ? self::stakeholderFor($db, $vendorRequestId) : null;
        // No point copying the stakeholder on mail addressed to themselves.
        if ($stakeholder && $stakeholder['email'] === $contactLc) {
            $stakeholder = null;
        }

        $alternates = [];
        $wanted = array_flip(array_filter(array_map('intval', $alternateUserIds), fn($i) => $i > 0));
        if ($wanted) {
            $seen = [$contactLc => true];
            if ($stakeholder) $seen[$stakeholder['email']] = true;
            foreach (self::alternatesFor($db, $vendorRequestId) as $alt) {
                if (!isset($wanted[$alt['user_id']]) || $alt['email'] === '' || isset($seen[$alt['email']])) continue;
                $seen[$alt['email']] = true;
                $alternates[] = ['email' => $alt['email'], 'name' => $alt['name'] !== '' ? $alt['name'] : null];
            }
        }

        $copyTo = $stakeholder ? array_merge([$stakeholder], $alternates) : $alternates;
        $note = $copyTo ? self::renderStakeholderNote($stakeholderNote, $vendorName, $contactEmail) : '';

        $opts = ($copyTo && $note === '') ? ['cc' => $copyTo] : [];
        $result = $emailService->sendAssessmentEmail(
            $contactEmail, $vendorName, $assessmentUrl, $contactName, $templateId, $fullName, $expiresAt, null, $opts
        );
        $result['stakeholder'] = null;
        $result['alternates'] = [];
        if (empty($result['success']) || !$copyTo) {
            return $result;
        }

        $deliver = function (array $who) use ($note, $emailService, $vendorName, $assessmentUrl, $contactName, $templateId, $fullName, $expiresAt): string {
            if ($note === '') return 'cc';
            $copy = $emailService->sendAssessmentEmail(
                $who['email'], $vendorName, $assessmentUrl, $contactName, $templateId, $fullName, $expiresAt, null,
                ['stakeholder_note' => $note, 'to_name' => $who['name'] ?? '']
            );
            if (empty($copy['success'])) {
                error_log('Stakeholder copy of assessment email failed: ' . ($copy['message'] ?? 'unknown error'));
                return 'copy_failed';
            }
            return 'copy';
        };

        if ($stakeholder) {
            $result['stakeholder'] = $deliver($stakeholder);
            $result['stakeholder_email'] = $stakeholder['email'];
        }
        foreach ($alternates as $alt) {
            $result['alternates'][] = ['email' => $alt['email'], 'delivery' => $deliver($alt)];
        }
        return $result;
    }
}
