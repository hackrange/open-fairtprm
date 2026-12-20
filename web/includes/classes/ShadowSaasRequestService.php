<?php
/**
 * Shadow SaaS Requests - FairTPRM's own "why do you use this app?" flow.
 *
 * Admin > Shadow SaaS picks the request method. "grip" keeps Grip's built-in
 * justification (email/Slack/Teams sent by Grip). "fairtprm" sends our own
 * email: each recipient (an app user) gets a one-time link with one button per
 * configured choice (Admin > Email > Shadow SaaS, e.g. Personal Use / Business
 * Use). A choice opens an assessment form through the normal public wizard
 * (vendor-assessment.php):
 *
 *   - a "User Request" template (category user_request) -> a standalone form
 *     ending in an attestation (first name, last name, I attest) that records
 *     the IP address, user agent and time; the email address is the one the
 *     request was sent to, never one the submitter types.
 *   - an "Onboarding" template -> a draft vendor_onboarding_requests row and an
 *     onboarding assessment, i.e. the usual vendor onboarding flow. On submit
 *     the vendor leaves Shadow SaaS for onboarding review.
 *
 * When a form is submitted the reviewers listed on Admin > Email > Shadow SaaS
 * are emailed, and the request waits on Shadow SaaS > Requests for a decision.
 *
 * Only a SHA-256 of the link token is stored; the token itself exists only in
 * the email. The public page never changes state on GET (mail link scanners
 * prefetch links), so a choice is always a POST.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */

require_once __DIR__ . '/VendorAssessmentService.php';
require_once __DIR__ . '/EmailService.php';
require_once __DIR__ . '/ShadowSaasRequestService/Config.php';
require_once __DIR__ . '/ShadowSaasRequestService/Requests.php';
require_once __DIR__ . '/ShadowSaasRequestService/Respond.php';
require_once __DIR__ . '/ShadowSaasRequestService/Review.php';


class ShadowSaasRequestService
{
    use ShadowSaasRequestServiceConfig,
        ShadowSaasRequestServiceRequests,
        ShadowSaasRequestServiceRespond,
        ShadowSaasRequestServiceReview;

    public const METHOD_GRIP = 'grip';
    public const METHOD_FAIRTPRM = 'fairtprm';

    /** Template categories a choice may open, and the flow each runs. */
    public const CHOICE_KINDS = ['user_request' => 'personal', 'onboarding' => 'business'];

    public const MAX_CHOICES = 4;
    public const MAX_RECIPIENTS = 50;

    public const OPEN_STATUSES = ['sent', 'opened', 'in_progress'];
    public const CLOSED_STATUSES = ['approved', 'denied', 'cancelled'];

    public const DEFAULT_PERSONAL_SLUG = 'shadow-saas-personal-use';
    public const DEFAULT_BUSINESS_SLUG = 'vendor-onboarding';

    private $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db ?: Database::getInstance();
    }
}
